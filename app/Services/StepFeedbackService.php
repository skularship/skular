<?php

namespace App\Services;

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
     */
    public function confusingSteps(int $days = 14): array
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
            ->filter(fn (array $step): bool => $step['confused'] > 0)
            ->sortByDesc('confused')
            ->all());
    }
}
