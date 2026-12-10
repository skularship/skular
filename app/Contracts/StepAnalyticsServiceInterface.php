<?php

namespace App\Contracts;

use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Measures the Daftar steps (P1 2026-12-08, objektif 3 "iterasi harian"): records step events, writes the daily
 * completion snapshot, and ranks the steps that need fixing first. Aggregates only reach the admin.
 */
interface StepAnalyticsServiceInterface
{
    /**
     * Events the mentee's browser or server actions may record.
     */
    public const EVENTS = ['open', 'export', 'official_link'];

    /**
     * Record one step event. Unknown steps/events, applications of another mentee, and repeats of the same event within
     * journey.analytics.dedupe_minutes are ignored silently (tracking never breaks the page).
     *
     * @param  User  $user  The mentee.
     * @param  int|null  $application_id  The chosen scholarship, or null for the scholarship detail page.
     * @param  string  $step_key  Path key, or "info".
     * @param  string  $event  One of EVENTS.
     * @return bool Whether a row was written.
     */
    public function record(User $user, ?int $application_id, string $step_key, string $event): bool;

    /**
     * Write (or rewrite) the snapshot of one WIB date for every step.
     *
     * @param  CarbonInterface  $date  The WIB date.
     * @return int Number of step rows written.
     */
    public function snapshot(CarbonInterface $date): int;

    /**
     * The steps to fix first, from the latest snapshot: lowest completion, most stuck, most "Bingung".
     *
     * @param  int  $limit  How many steps.
     * @return array<int, array{key: string, title: string, on_path: int, done: int, done_percent: int, stuck: int, confused: int, opened: int, score: int}>
     */
    public function worstSteps(int $limit = 5): array;

    /**
     * Completion percent per day of every step, oldest first, for a small trend chart.
     *
     * @param  int  $days  How many days back.
     * @return array<string, array<string, int>> Date (Y-m-d) => [step key => done percent].
     */
    public function trend(int $days = 14): array;

    /**
     * Per-scholarship completion of every Daftar step from the latest snapshot (2026-12-09): how many mentees chose
     * each scholarship, how many finished every step, and done/on-path per step in path order. Most chosen first.
     *
     * @param  int  $limit  Maximum scholarships returned.
     * @return array{date: string|null, rows: array<int, array{id: int, name: string, level: string, chosen: int, finished: int, finished_percent: int, steps: array<int, array{key: string, title: string, on_path: int, done: int, current: int, done_percent: int}>}>}
     */
    public function scholarshipCompletion(int $limit = 30): array;
}
