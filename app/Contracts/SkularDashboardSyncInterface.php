<?php

namespace App\Contracts;

/**
 * Sends Skular's mentee behaviour to the team dashboard at dashboard.skularship.com (revisi 2026-12-06), following
 * the ingest contract of the skular-dashboard repo: visit (a new visit), signup (a mentee account), activated (the
 * first profiling finished or scholarship picked), purchase (a paid order) and a daily snapshot (mentees, active
 * Pro, buyers, weekly active), plus the upsert reports behavior_day, issues and retention. Events carry hashed ids
 * only, never name, email or phone. Runs from `php artisan dashboard:sync`.
 */
interface SkularDashboardSyncInterface
{
    /**
     * Whether the dashboard URL and key are set.
     */
    public function isConfigured(): bool;

    /**
     * Send every event since each type's cursor (the first run sends the whole history).
     *
     * @return array<string, int|string> Events sent per type, or the error text of a type that failed.
     */
    public function sync(): array;

    /**
     * Send today's snapshot (total mentees, active Pro, buyers, weekly active mentees) and the retention cohorts.
     *
     * @return bool Whether the dashboard accepted it.
     */
    public function snapshot(): bool;
}
