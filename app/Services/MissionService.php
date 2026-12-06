<?php

namespace App\Services;

use App\Contracts\CoinServiceInterface;
use App\Contracts\EffortRewardServiceInterface;
use App\Contracts\MissionServiceInterface;
use App\Contracts\XpServiceInterface;
use App\Models\User;
use App\Models\XpEvent;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

/**
 * Daily missions and the small XP the browser may report (revisi 2026-12-08).
 *
 * Idempotency comes from the stores themselves: a claim is the XP event "mission:{key}:{date}" (unique per mentee)
 * and its Diamond carry the same ledger reference, so a double click or two tabs can never pay twice. Diamond from
 * missions are rare on purpose (config('coins.mission_diamond')); claiming every mission of the day always adds a
 * small sure bonus.
 */
class MissionService implements MissionServiceInterface
{
    /**
     * @param  XpServiceInterface  $xp  XP events.
     * @param  CoinServiceInterface  $coins  Diamond wallet.
     */
    public function __construct(
        private readonly XpServiceInterface $xp,
        private readonly CoinServiceInterface $coins,
    ) {}

    /**
     * Per-request memo (the service is bound scoped: the badge renders twice per page, phone and desktop).
     *
     * @var array<int, array{today?: list<string>, xp?: int, diamonds?: int}>
     */
    private array $memo = [];

    /**
     * {@inheritDoc}
     */
    public function missions(User $user): array
    {
        $today = $this->todaySources($user);
        $date = $this->date();
        $missions = [];

        foreach ($this->definitions() as $key => $mission) {
            $done = false;

            foreach ($mission['sources'] as $prefix) {
                foreach ($today as $source) {
                    if (str_starts_with($source, $prefix)) {
                        $done = true;
                        break 2;
                    }
                }
            }

            $missions[] = [
                'key' => $key,
                'title' => $mission['title'],
                'hint' => $mission['hint'],
                'xp' => $mission['xp'],
                'diamond' => $mission['diamond'],
                'url' => route($mission['route']),
                'done' => $done,
                'claimed' => in_array('mission:'.$key.':'.$date, $today, true),
            ];
        }

        return $missions;
    }

    /**
     * {@inheritDoc}
     */
    public function claim(User $user, string $key): array
    {
        unset($this->memo[$user->id]);
        $mission = collect($this->missions($user))->firstWhere('key', $key);

        if ($mission === null) {
            throw ValidationException::withMessages(['mission' => __('Misi ini nggak ada.')]);
        }

        if (! $mission['done']) {
            throw ValidationException::withMessages(['mission' => __('Selesaikan dulu misinya, baru klaim ya.')]);
        }

        $date = $this->date();
        $xp = $this->xp->award($user, 'mission:'.$key.':'.$date, $mission['xp']);
        unset($this->memo[$user->id]);

        if ($xp === 0) {
            return ['xp' => 0, 'diamonds' => 0, 'bonus' => 0];
        }

        // Revisi 2026-12-06: a mission can also carry a sure Diamond reward set by the team (Pengaturan Situs).
        $diamonds = $mission['diamond'] > 0
            ? $this->coins->credit($user, $mission['diamond'], 'mission', 'mission:'.$key.':'.$date.':fixed')
            : 0;
        /** @var array{chance?: int, min?: int, max?: int} $rare */
        $rare = (array) config('coins.mission_diamond', []);

        if (random_int(1, 100) <= (int) ($rare['chance'] ?? 0)) {
            $diamonds += $this->coins->credit($user, $this->roll($rare), 'mission', 'mission:'.$key.':'.$date);
        }

        $bonus = 0;
        $all = collect($this->missions($user))->every(fn (array $row): bool => $row['claimed']);

        if ($all) {
            $bonus = $this->coins->credit($user, $this->roll((array) config('coins.all_missions_bonus', [])), 'mission', 'mission:all:'.$date);
        }

        unset($this->memo[$user->id]);

        return ['xp' => $xp, 'diamonds' => $diamonds, 'bonus' => $bonus];
    }

    /**
     * {@inheritDoc}
     */
    public function record(User $user, string $kind): int
    {
        $date = $this->date();
        unset($this->memo[$user->id]);

        return match ($kind) {
            'browse' => $this->xp->award($user, 'browse:'.$date, (int) config('coins.xp.browse', 5)),
            'game' => $this->gameRound($user, $date),
            default => 0,
        };
    }

    /**
     * {@inheritDoc}
     */
    public function diamondWays(): array
    {
        // Revisi 2026-12-06 malam (Farhan): real effort first, biggest reward first; games and missions stay small.
        $ways = array_map(
            fn (array $way): array => ['title' => $way['title'], 'reward' => __('+:n Diamond', ['n' => $way['reward']])],
            app(EffortRewardServiceInterface::class)->ways(),
        );

        foreach ($this->definitions() as $mission) {
            if ($mission['diamond'] > 0) {
                $ways[] = ['title' => $mission['title'], 'reward' => __('+:n Diamond', ['n' => $mission['diamond']])];
            }
        }

        $rare = (array) config('coins.mission_diamond', []);
        if ((int) ($rare['chance'] ?? 0) > 0 && (int) ($rare['max'] ?? 0) > 0) {
            $ways[] = ['title' => __('Klaim misi harian'), 'reward' => __('Kadang dapat Diamond')];
        }

        $all = (array) config('coins.all_missions_bonus', []);
        if ((int) ($all['max'] ?? 0) > 0) {
            $ways[] = ['title' => __('Klaim semua misi hari ini'), 'reward' => __('Bonus Diamond pasti')];
        }

        if ((int) config('coins.arena.daily_free_coins', 0) > 0) {
            $ways[] = ['title' => __('Main Skular Arena'), 'reward' => __('Sampai :n Diamond per hari', ['n' => (int) config('coins.arena.daily_free_coins')])];
        }

        if ((int) config('coins.report_fixed_reward', 0) > 0) {
            $ways[] = ['title' => __('Laporkan masalah yang lalu diperbaiki tim'), 'reward' => __('+:n Diamond', ['n' => (int) config('coins.report_fixed_reward')])];
        }

        return $ways;
    }

    /**
     * {@inheritDoc}
     */
    public function summary(User $user): array
    {
        $this->memo[$user->id]['diamonds'] ??= $this->coins->balance($user);
        $xp = $this->memo[$user->id]['xp'] ??= $this->xp->total($user);

        return [
            'diamonds' => $this->memo[$user->id]['diamonds'],
            'xp' => $xp,
            'level' => $this->xp->badge($xp),
            'claimable' => collect($this->missions($user))->filter(fn (array $row): bool => $row['done'] && ! $row['claimed'])->count(),
        ];
    }

    /**
     * XP for a finished quiz round, at most config('coins.xp.game_rounds_per_day') a day.
     */
    private function gameRound(User $user, string $date): int
    {
        $limit = max(0, (int) config('coins.xp.game_rounds_per_day', 3));

        for ($round = 1; $round <= $limit; $round++) {
            $added = $this->xp->award($user, 'game:'.$date.':'.$round, (int) config('coins.xp.game_round', 5));

            if ($added > 0) {
                return $added;
            }
        }

        return 0;
    }

    /**
     * Sources of today's XP events.
     *
     * @return list<string>
     */
    private function todaySources(User $user): array
    {
        return $this->memo[$user->id]['today'] ??= array_values(XpEvent::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', CarbonImmutable::now()->startOfDay())
            ->pluck('source')
            ->map(fn (mixed $source): string => (string) $source)
            ->all());
    }

    /**
     * Mission definitions from config.
     *
     * @return array<string, array{title: string, hint: string, xp: int, diamond: int, route: string, sources: list<string>}>
     */
    private function definitions(): array
    {
        $definitions = [];

        foreach ((array) config('coins.missions', []) as $key => $mission) {
            if (! is_array($mission)) {
                continue;
            }

            $definitions[(string) $key] = [
                'title' => __((string) ($mission['title'] ?? $key)),
                'hint' => __((string) ($mission['hint'] ?? '')),
                'xp' => max(0, (int) ($mission['xp'] ?? 0)),
                'diamond' => max(0, (int) ($mission['diamond'] ?? 0)),
                'route' => (string) ($mission['route'] ?? 'dashboard'),
                'sources' => array_values(array_map('strval', (array) ($mission['sources'] ?? []))),
            ];
        }

        return $definitions;
    }

    /**
     * Random amount between min and max of a config range.
     *
     * @param  array<array-key, mixed>  $range
     */
    private function roll(array $range): int
    {
        $min = max(0, (int) ($range['min'] ?? 0));
        $max = max($min, (int) ($range['max'] ?? $min));

        return $max === 0 ? 0 : random_int($min, $max);
    }

    /**
     * Today's date key.
     */
    private function date(): string
    {
        return CarbonImmutable::now()->toDateString();
    }
}
