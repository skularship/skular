<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The days a mentee was active in Skular, from every table the mentee writes to (page views, activity log, XP,
 * stories, answers, picks, Try Out, games, Live Mentor, Diamond...). Used by both retention reports
 * (SkularDashboardReports and BehaviorAnalyticsService) so a mentee who works without new page views still counts.
 */
final class MenteeActivity
{
    private const TIMEZONE = 'Asia/Jakarta';

    /**
     * Where a mentee left a trace, for retention (revisi 2026-12-09: page views alone started in December, so older
     * cohorts read 0%). Table => timestamp columns written by the mentee's own actions; missing tables are skipped.
     */
    public const SOURCES = [
        'page_views' => ['viewed_at'],
        'activity_logs' => ['created_at'],
        'xp_events' => ['created_at'],
        'journey_answers' => ['created_at', 'updated_at'],
        'journey_experiences' => ['created_at', 'updated_at'],
        'journey_ai_usages' => ['created_at', 'updated_at'],
        'scholarship_applications' => ['created_at', 'submitted_at'],
        'checkpoints' => ['started_at', 'completed_at'],
        'user_practice_responses' => ['created_at', 'updated_at'],
        'tryout_attempts' => ['started_at', 'completed_at'],
        'iq_attempts' => ['started_at', 'completed_at'],
        'coin_transactions' => ['created_at'],
        'live_mentor_messages' => ['created_at'],
        'game_scores' => ['created_at', 'updated_at'],
        'match_feedbacks' => ['created_at'],
        'support_tickets' => ['created_at'],
        'event_registrations' => ['created_at'],
        'voucher_spins' => ['created_at'],
        'orders' => ['created_at'],
    ];

    /**
     * WIB days on which each mentee did something, from every activity source since $start.
     *
     * @param  list<int>  $user_ids  Mentees.
     * @return array<int, array<string, true>> User id => set of Y-m-d (WIB).
     */
    public static function days(array $user_ids, CarbonImmutable $start): array
    {
        $days = [];
        $from = $start->utc();

        foreach (self::SOURCES as $table => $columns) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'id')) {
                continue;
            }

            foreach ($columns as $column) {
                if (! Schema::hasColumn($table, $column)) {
                    continue;
                }

                foreach (array_chunk($user_ids, 1000) as $ids) {
                    DB::table($table)->whereIn('user_id', $ids)->where($column, '>=', $from)
                        ->select(['id', 'user_id', $column.' as at'])
                        ->lazyById(5000)->each(function (object $row) use (&$days): void {
                            if ($row->at === null) {
                                return;
                            }

                            $days[(int) $row->user_id][CarbonImmutable::parse((string) $row->at, 'UTC')->setTimezone(self::TIMEZONE)->format('Y-m-d')] = true;
                        });
                }
            }
        }

        return $days;
    }
}
