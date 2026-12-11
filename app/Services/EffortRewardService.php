<?php

namespace App\Services;

use App\Contracts\CoinServiceInterface;
use App\Contracts\EffortRewardServiceInterface;
use App\Models\CoinTransaction;
use App\Models\JourneyExperience;
use App\Models\User;
use App\Support\DiamondEarned;

/**
 * Effort rewards (EffortRewardServiceInterface): quality of experience stories and one-time milestones, from
 * config('coins.effort'). Credits go through CoinService (once per reference, under the user row lock).
 */
class EffortRewardService implements EffortRewardServiceInterface
{
    /**
     * Milestones paid once per account without a scope (shown as done once paid).
     */
    private const array ONE_TIME = ['profiling', 'jagoan', 'step_l2', 'step_l3a', 'step_l3b', 'profile'];

    /**
     * Milestones a mentee can claim later when reached before the reward existed.
     */
    private const array CLAIMABLE = ['profiling'];

    /**
     * Ledger reason of an effort reward.
     */
    public const REASON = 'effort';

    /**
     * Build the service.
     */
    public function __construct(private readonly CoinServiceInterface $coins) {}

    /**
     * {@inheritDoc}
     */
    public function rewardExperience(User $user, JourneyExperience $experience): int
    {
        if (! $this->enabled()) {
            return 0;
        }

        $level = $this->experienceLevel($experience);

        if ($level === 'none') {
            return 0;
        }

        $config = (array) config('coins.effort.experience', []);
        $good_ref = 'effort:experience:'.$experience->id.':good';
        $already_paid = CoinTransaction::query()->where('user_id', $user->id)->where('reference', $good_ref)->exists();

        // Scarcity: only the first stories pay.
        if (! $already_paid && $this->paidStories($user) >= (int) ($config['max_experiences'] ?? 7)) {
            return 0;
        }

        $added = $this->coins->credit($user, (int) ($config['good'] ?? 0), self::REASON, $good_ref);

        if ($level === 'great') {
            $added += $this->coins->credit($user, (int) ($config['great'] ?? 0), self::REASON, 'effort:experience:'.$experience->id.':great');
        }

        DiamondEarned::record($added);

        return $added;
    }

    /**
     * {@inheritDoc}
     */
    public function rewardMilestone(User $user, string $key, ?string $scope = null): int
    {
        $milestone = config('coins.effort.milestones.'.$key);

        if (! $this->enabled() || ! is_array($milestone)) {
            return 0;
        }

        $added = $this->coins->credit($user, (int) ($milestone['diamond'] ?? 0), self::REASON, 'effort:'.$key.($scope !== null ? ':'.$scope : ''));
        DiamondEarned::record($added);

        return $added;
    }

    /**
     * {@inheritDoc}
     */
    public function claimMilestone(User $user, string $key): int
    {
        if (! in_array($key, self::CLAIMABLE, true) || ! $this->reached($user, $key)) {
            return 0;
        }

        return $this->rewardMilestone($user, $key);
    }

    /**
     * {@inheritDoc}
     */
    public function experienceLevel(JourneyExperience $experience): string
    {
        $config = (array) config('coins.effort.experience', []);
        $words = array_map(
            fn (string $part): int => str_word_count(preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $experience->part($part)) ?? ''),
            array_keys(JourneyExperience::PART_COLUMNS),
        );

        if (min($words) < (int) ($config['good_words'] ?? 15)) {
            return 'none';
        }

        $detail = preg_match('/\d/', $experience->part('aksi').' '.$experience->part('hasil')) === 1;
        $own = collect((array) ($experience->assist ?? []))
            ->every(fn (array $assist): bool => (int) ($assist['originality'] ?? 100) >= (int) ($config['own_percent'] ?? 60));

        return min($words) >= (int) ($config['great_words'] ?? 35) && $detail && $own ? 'great' : 'good';
    }

    /**
     * {@inheritDoc}
     */
    public function ways(?User $user = null): array
    {
        if (! $this->enabled()) {
            return [];
        }

        $config = (array) config('coins.effort.experience', []);
        $max = (int) ($config['max_experiences'] ?? 7);
        $left = $user instanceof User ? max(0, $max - $this->paidStories($user)) : $max;

        $paid = $user instanceof User
            ? CoinTransaction::query()->where('user_id', $user->id)->where('reference', 'like', 'effort:%')->pluck('reference')->all()
            : [];

        // Revisi 2026-12-09 (Farhan): every way is clickable and leads straight to where it is earned.
        $ways = [[
            'key' => 'experience',
            'state' => 'open',
            'title' => (string) __('Cerita pengalaman lengkap dan detail'),
            'reward' => (int) ($config['good'] ?? 0) + (int) ($config['great'] ?? 0),
            'note' => (string) __('Semua bagian terisi, pakai angka/hasil nyata, kata-katamu sendiri. Sisa :n cerita berhadiah.', ['n' => $left]),
            'url' => route('journey.experience.new', absolute: false),
            'action' => null,
        ]];

        foreach ((array) config('coins.effort.milestones', []) as $key => $milestone) {
            if (is_array($milestone) && (int) ($milestone['diamond'] ?? 0) > 0) {
                $ways[] = [
                    'key' => (string) $key,
                    // Revisi 2026-12-10: one-time milestones show as paid, or as claimable when already reached.
                    'state' => match (true) {
                        ! in_array($key, self::ONE_TIME, true) => 'open',
                        in_array('effort:'.$key, $paid, true) => 'done',
                        $user instanceof User && in_array($key, self::CLAIMABLE, true) && $this->reached($user, (string) $key) => 'claimable',
                        default => 'open',
                    },
                    'title' => (string) __((string) ($milestone['title'] ?? '')),
                    'reward' => (int) $milestone['diamond'],
                    'note' => null,
                    'url' => is_string($milestone['url'] ?? null) && $milestone['url'] !== '' ? $milestone['url'] : null,
                    // The mentor feedback is earned in the floating Live Mentor, opened in place.
                    'action' => $key === 'mentor_feedback' ? 'mentor' : null,
                ];
            }
        }

        usort($ways, fn (array $a, array $b): int => [$a['state'] === 'done', $b['reward']] <=> [$b['state'] === 'done', $a['reward']]);

        return $ways;
    }

    /**
     * Whether the mentee already reached a claimable milestone.
     */
    private function reached(User $user, string $key): bool
    {
        return match ($key) {
            'profiling' => $user->hasCompletedProfile(),
            default => false,
        };
    }

    /**
     * Whether effort rewards are on.
     */
    private function enabled(): bool
    {
        return (bool) config('coins.effort.enabled', true);
    }

    /**
     * How many stories already paid.
     */
    private function paidStories(User $user): int
    {
        return CoinTransaction::query()->where('user_id', $user->id)->where('reference', 'like', 'effort:experience:%:good')->count();
    }
}
