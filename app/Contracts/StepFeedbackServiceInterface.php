<?php

namespace App\Contracts;

use App\Models\ScholarshipApplication;
use App\Models\User;

/**
 * One-tap "Jelas / Bingung" per step on Daftar (Feedback T1, keputusan Farhan 2026-12-08): the mentee says whether a
 * step was clear, and the team sees which steps confuse mentees most (admin issues and the team dashboard).
 */
interface StepFeedbackServiceInterface
{
    /**
     * Allowed answers.
     */
    public const VERDICTS = ['clear', 'confused'];

    /**
     * Save the mentee's answer for one step; a new answer replaces the old one.
     *
     * @param  User  $user  The signed-in mentee.
     * @param  ScholarshipApplication  $application  One of the mentee's own chosen scholarships.
     * @param  string  $step_key  A key of config('journey.path').
     * @param  string  $verdict  One of VERDICTS.
     *
     * @throws \InvalidArgumentException When the step, answer or scholarship is not allowed.
     */
    public function record(User $user, ScholarshipApplication $application, string $step_key, string $verdict): void;

    /**
     * The mentee's answers for one chosen scholarship, keyed by step.
     *
     * @param  User  $user  The signed-in mentee.
     * @param  int  $application_id  The chosen scholarship.
     * @return array<string, string> step_key => verdict.
     */
    public function verdictsFor(User $user, int $application_id): array;

    /**
     * Steps answered "Bingung" in the last days, most confusing first.
     *
     * @param  int  $days  Window in days.
     * @return list<array{step: string, title: string, confused: int, clear: int, last_at: string|null}>
     */
    public function confusingSteps(int $days = 14): array;

    /**
     * Every step answered in the last days with its Jelas/Bingung counts, most confusing share first (admin summary,
     * keputusan Farhan 2026-12-10). Aggregate only, no mentee names.
     *
     * @param  int  $days  Window in days.
     * @return list<array{step: string, title: string, confused: int, clear: int, confused_percent: int}>
     */
    public function summary(int $days = 30): array;
}
