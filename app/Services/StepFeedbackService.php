<?php

namespace App\Services;

use App\Contracts\EffortRewardServiceInterface;
use App\Contracts\StepFeedbackServiceInterface;
use App\Models\ScholarshipApplication;
use App\Models\StepFeedback;
use App\Models\User;
use InvalidArgumentException;

/**
 * Stores "Jelas / Bingung" answers per step in step_feedbacks and counts the confusing steps for the team.
 */
class StepFeedbackService implements StepFeedbackServiceInterface
{
    /**
     * {@inheritDoc}
     */
    public function record(User $user, ScholarshipApplication $application, string $step_key, string $verdict): void
    {
        if ($application->user_id !== $user->id
            || ! in_array($verdict, self::VERDICTS, true)
            || ! is_array(config('journey.path.'.$step_key))) {
            throw new InvalidArgumentException('Unknown step feedback.');
        }

        StepFeedback::query()->updateOrCreate(
            ['user_id' => $user->id, 'scholarship_application_id' => $application->id, 'step_key' => $step_key],
            ['verdict' => $verdict],
        );

        // Keputusan Farhan 2026-12-10: thanks with 1 Diamond, once per step key (the ledger reference is unique).
        app(EffortRewardServiceInterface::class)->rewardMilestone($user, 'step_feedback', $step_key);
    }

    /**
     * {@inheritDoc}
     */
    public function verdictsFor(User $user, int $application_id): array
    {
        /** @var array<string, string> $verdicts */
        $verdicts = StepFeedback::query()
            ->where('user_id', $user->id)
            ->where('scholarship_application_id', $application_id)
            ->pluck('verdict', 'step_key')
            ->all();

        return $verdicts;
    }

    /**
     * {@inheritDoc}
     *
     * @param  bool  $include_clear  Also keep steps nobody answered "Bingung" (the admin summary).
     */
    public function confusingSteps(int $days = 14, bool $include_clear = false): array
    {
        $rows = StepFeedback::query()
            ->where('updated_at', '>=', now()->subDays($days))
            ->select('step_key')
            ->selectRaw("sum(case when verdict = 'confused' then 1 else 0 end) as confused")
            ->selectRaw("sum(case when verdict = 'clear' then 1 else 0 end) as clear")
            ->selectRaw('max(updated_at) as last_at')
            ->groupBy('step_key')
            ->get();

        return array_values($rows
            ->map(fn (StepFeedback $row): array => [
                'step' => (string) $row->step_key,
                'title' => (string) (config('journey.path.'.$row->step_key.'.title') ?? $row->step_key),
                'confused' => (int) $row->getAttribute('confused'),
                'clear' => (int) $row->getAttribute('clear'),
                'last_at' => $row->getAttribute('last_at') === null ? null : (string) $row->getAttribute('last_at'),
            ])
            ->filter(fn (array $step): bool => $include_clear || $step['confused'] > 0)
            ->sortByDesc('confused')
            ->all());
    }

    /**
     * {@inheritDoc}
     */
    public function summary(int $days = 30): array
    {
        return array_values(collect($this->confusingSteps($days, true))
            ->map(fn (array $step): array => [
                'step' => $step['step'],
                'title' => $step['title'],
                'confused' => $step['confused'],
                'clear' => $step['clear'],
                'confused_percent' => (int) round($step['confused'] / max(1, $step['confused'] + $step['clear']) * 100),
            ])
            ->sortByDesc(fn (array $step): int => $step['confused_percent'] * 10000 + $step['confused'])
            ->all());
    }
}
