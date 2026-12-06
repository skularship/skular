<?php

namespace App\Services;

use App\Contracts\SkularDashboardReportsInterface;
use App\Contracts\SkularDashboardSyncInterface;
use App\Enums\AdminRole;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\PageView;
use App\Models\ScholarshipApplication;
use App\Models\Subscription;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Pushes visit, signup, activated and purchase events plus a daily snapshot to dashboard.skularship.com
 * (revisi 2026-12-06). Each type keeps a cursor in dashboard_sync_cursors and only moves it after the dashboard
 * accepted every batch, so a failed run is simply repeated next time; ids are stable and the dashboard ignores
 * duplicates. No personal data leaves Skular: ids are salted SHA-256, sources are the first-touch labels.
 * Upsert reports from SkularDashboardReportsInterface ride along: behavior_day (today and yesterday are rebuilt
 * every run, older days once), issues every run, retention with the daily snapshot.
 */
class SkularDashboardSync implements SkularDashboardSyncInterface
{
    /**
     * Event types in send order.
     *
     * @var list<string>
     */
    public const TYPES = ['visit', 'signup', 'activated', 'purchase'];

    /**
     * Days of behaviour sent on the very first run.
     */
    private const FIRST_BEHAVIOR_DAYS = 120;

    /**
     * Behaviour reports per request (each day is up to ~100 KB).
     */
    private const BEHAVIOR_BATCH = 10;

    public function __construct(private readonly SkularDashboardReportsInterface $reports) {}

    /**
     * Whether the dashboard URL and key are set.
     */
    public function isConfigured(): bool
    {
        return config('skular_dashboard.url') !== '' && config('skular_dashboard.key') !== '';
    }

    /**
     * Send every event since each type's cursor (the first run sends the whole history).
     *
     * @return array<string, int|string> Events sent per type, or the error text of a type that failed.
     */
    public function sync(): array
    {
        $result = [];
        $until = CarbonImmutable::now()->subMinute();

        foreach (self::TYPES as $type) {
            $cursor = DB::table('dashboard_sync_cursors')->where('type', $type)->value('synced_until');
            $from = $cursor === null ? null : CarbonImmutable::parse((string) $cursor)->subMinutes((int) config('skular_dashboard.overlap_minutes', 15));

            try {
                $events = match ($type) {
                    'visit' => $this->visits($from, $until),
                    'signup' => $this->signups($from, $until),
                    'activated' => $this->activations($from, $until),
                    default => $this->purchases($from, $until),
                };

                foreach (array_chunk($events, max(1, (int) config('skular_dashboard.batch_size', 500))) as $batch) {
                    $this->send($batch);
                }

                $this->saveCursor($type, $until, count($events), null);
                $result[$type] = count($events);
            } catch (Throwable $exception) {
                $this->saveCursor($type, null, 0, $exception->getMessage());
                Log::warning('Sinkron dashboard gagal', ['type' => $type, 'reason' => $exception->getMessage()]);
                $result[$type] = 'gagal: '.$exception->getMessage();
            }
        }

        $result['behavior_day'] = $this->syncBehavior();
        $result['issues'] = $this->syncIssues();

        return $result;
    }

    /**
     * Send behaviour reports from the day before the cursor up to today (WIB), then move the cursor.
     *
     * @return int|string Days sent, or the error text.
     */
    private function syncBehavior(): int|string
    {
        $cursor = DB::table('dashboard_sync_cursors')->where('type', 'behavior_day')->value('synced_until');
        $to = CarbonImmutable::now();
        // Yesterday is rebuilt too: late visible-time beacons and visits crossing midnight still change it.
        $from = $cursor === null ? $to->subDays(self::FIRST_BEHAVIOR_DAYS - 1) : CarbonImmutable::parse((string) $cursor)->subDay();

        try {
            $sent = 0;

            for ($start = $from; $start->lessThanOrEqualTo($to); $start = $start->addDays(self::BEHAVIOR_BATCH)) {
                $end = $start->addDays(self::BEHAVIOR_BATCH - 1);
                $days = $this->reports->behaviorDays($start, $end->greaterThan($to) ? $to : $end);
                $this->send($days);
                $sent += count($days);
            }

            $this->saveCursor('behavior_day', $to, $sent, null);

            return $sent;
        } catch (Throwable $exception) {
            $this->saveCursor('behavior_day', null, 0, $exception->getMessage());
            Log::warning('Sinkron perilaku ke dashboard gagal', ['reason' => $exception->getMessage()]);

            return 'gagal: '.$exception->getMessage();
        }
    }

    /**
     * Replace the dashboard's complaint and need list with the current one.
     *
     * @return int|string Items sent, or the error text.
     */
    private function syncIssues(): int|string
    {
        try {
            $issues = $this->reports->issues();
            $this->send([$issues]);
            $this->saveCursor('issues', CarbonImmutable::now(), count($issues['items']), null);

            return count($issues['items']);
        } catch (Throwable $exception) {
            $this->saveCursor('issues', null, 0, $exception->getMessage());
            Log::warning('Sinkron keluhan ke dashboard gagal', ['reason' => $exception->getMessage()]);

            return 'gagal: '.$exception->getMessage();
        }
    }

    /**
     * Send today's snapshot (total mentees, active Pro, buyers, weekly active mentees) and the retention cohorts.
     *
     * @return bool Whether the dashboard accepted it.
     */
    public function snapshot(): bool
    {
        try {
            $totals = $this->reports->totals();
            $this->send([[
                'type' => 'snapshot',
                'users' => $this->mentees()->count(),
                'proActive' => Subscription::query()->where('active_until', '>', now())->count(),
                'buyers' => $totals['buyers'],
                'wau' => $totals['wau'],
            ], $this->reports->retention()]);

            return true;
        } catch (Throwable $exception) {
            Log::warning('Snapshot dashboard gagal', ['reason' => $exception->getMessage()]);

            return false;
        }
    }

    /**
     * New visits (first page view of a visit id), by guests and mentees.
     *
     * @return list<array<string, mixed>>
     */
    private function visits(?CarbonImmutable $from, CarbonImmutable $until): array
    {
        $admins = $this->admins()->select('id');

        return PageView::query()
            ->where(fn (Builder $query) => $query->whereNull('user_id')->orWhereNotIn('user_id', $admins))
            ->selectRaw('visit_key, MIN(viewed_at) as started_at, MAX(source) as source')
            ->groupBy('visit_key')
            ->havingRaw('MIN(viewed_at) <= ?', [$until])
            ->when($from !== null, fn (Builder $query) => $query->havingRaw('MIN(viewed_at) > ?', [$from]))
            ->orderBy('started_at')
            ->toBase()
            ->get()
            ->map(fn (object $row): array => [
                'type' => 'visit',
                'id' => 'visit_'.$this->anon('visit:'.$row->visit_key),
                'ts' => $this->iso($row->started_at),
                'source' => (string) ($row->source ?? ''),
            ])
            ->values()
            ->all();
    }

    /**
     * Mentee accounts created in the window.
     *
     * @return list<array<string, mixed>>
     */
    private function signups(?CarbonImmutable $from, CarbonImmutable $until): array
    {
        return $this->mentees()
            ->when($from !== null, fn (Builder $query) => $query->where('created_at', '>', $from))
            ->where('created_at', '<=', $until)
            ->orderBy('created_at')
            ->get(['id', 'created_at', 'acquisition_source'])
            ->map(fn (User $user): array => [
                'type' => 'signup',
                'id' => 'signup_'.$this->anon((string) $user->id),
                'ts' => $this->iso($user->created_at),
                'source' => (string) $user->acquisition_source,
            ])
            ->values()
            ->all();
    }

    /**
     * Mentees whose first valuable action (profiling finished or a scholarship picked) falls in the window.
     *
     * @return list<array<string, mixed>>
     */
    private function activations(?CarbonImmutable $from, CarbonImmutable $until): array
    {
        $in_window = fn (Builder $query, string $column) => $query
            ->when($from !== null, fn (Builder $inner) => $inner->where($column, '>', $from))
            ->where($column, '<=', $until);

        $first_pick = ScholarshipApplication::query()->selectRaw('user_id, MIN(created_at) as picked_at')->groupBy('user_id');

        $candidates = $this->mentees()
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $inner) => $in_window($inner, 'profile_completed_at'))
                ->orWhereHas('scholarshipApplications', fn (Builder $inner) => $in_window($inner, 'created_at')))
            ->get(['id', 'profile_completed_at', 'acquisition_source']);

        $picks = $first_pick->whereIn('user_id', $candidates->pluck('id'))->toBase()->pluck('picked_at', 'user_id');
        $events = [];

        foreach ($candidates as $user) {
            $moments = array_filter([
                $user->profile_completed_at === null ? null : CarbonImmutable::parse($user->profile_completed_at),
                isset($picks[$user->id]) ? CarbonImmutable::parse((string) $picks[$user->id]) : null,
            ]);
            $first = collect($moments)->min();

            // Only the first valuable action counts; a later one inside the window is not an activation.
            if (! $first instanceof CarbonImmutable || $first->greaterThan($until) || ($from !== null && $first->lessThanOrEqualTo($from))) {
                continue;
            }

            $events[] = [
                'type' => 'activated',
                'id' => 'act_'.$this->anon((string) $user->id),
                'ts' => $this->iso($first),
                'source' => (string) $user->acquisition_source,
            ];
        }

        return $events;
    }

    /**
     * Paid orders (Pro and Diamond) in the window; plan is the product code (Pro 12 bulan = pro_12bln).
     *
     * @return list<array<string, mixed>>
     */
    private function purchases(?CarbonImmutable $from, CarbonImmutable $until): array
    {
        return Order::query()
            ->with(['product:id,code', 'user:id,acquisition_source'])
            ->where('status', OrderStatus::Paid)
            ->whereNotNull('paid_at')
            ->when($from !== null, fn (Builder $query) => $query->where('paid_at', '>', $from))
            ->where('paid_at', '<=', $until)
            ->orderBy('paid_at')
            ->get()
            ->map(fn (Order $order): array => [
                'type' => 'purchase',
                'id' => 'order_'.$order->order_id,
                'ts' => $this->iso($order->paid_at),
                'amount' => $order->amount,
                'plan' => (string) ($order->product->code ?? ''),
                'source' => (string) ($order->user->acquisition_source ?? ''),
            ])
            ->values()
            ->all();
    }

    /**
     * POST one batch to /api/ingest; retries only on connection errors.
     *
     * @param  list<array<string, mixed>>  $events
     *
     * @throws \RuntimeException When the dashboard is not configured or refuses the batch.
     */
    private function send(array $events): void
    {
        if ($events === []) {
            return;
        }

        if (! $this->isConfigured()) {
            throw new \RuntimeException('SKULAR_DASHBOARD_URL / SKULAR_DASHBOARD_KEY belum diisi.');
        }

        $response = Http::withToken((string) config('skular_dashboard.key'))
            ->acceptJson()
            ->timeout((int) config('skular_dashboard.timeout_seconds', 8))
            ->retry(3, 1000, fn (Throwable $exception): bool => $exception instanceof ConnectionException, throw: false)
            ->post((string) config('skular_dashboard.url').'/api/ingest', ['events' => $events]);

        if (! $response->successful()) {
            throw new \RuntimeException('Dashboard menolak kiriman (HTTP '.$response->status().'): '.mb_substr((string) $response->json('error', ''), 0, 120));
        }
    }

    /**
     * Move a type's cursor forward (only on success) and keep the last outcome.
     */
    private function saveCursor(string $type, ?CarbonImmutable $until, int $sent, ?string $error): void
    {
        $row = DB::table('dashboard_sync_cursors')->where('type', $type)->first();
        $values = [
            'last_error' => $error === null ? null : mb_substr($error, 0, 191),
            'updated_at' => now(),
        ];

        if ($until !== null) {
            $values['synced_until'] = $until;
            $values['last_success_at'] = now();
            $values['sent_total'] = (int) ($row->sent_total ?? 0) + $sent;
        }

        if ($row === null) {
            DB::table('dashboard_sync_cursors')->insert(['type' => $type, 'created_at' => now(), ...$values]);

            return;
        }

        DB::table('dashboard_sync_cursors')->where('type', $type)->update($values);
    }

    /**
     * Salted one-way hash so real ids never leave Skular.
     */
    private function anon(string $value): string
    {
        return substr(hash('sha256', (string) config('skular_dashboard.hash_salt').':'.$value), 0, 24);
    }

    /**
     * ISO 8601 timestamp with offset.
     */
    private function iso(mixed $moment): string
    {
        return CarbonImmutable::parse($moment instanceof \DateTimeInterface ? $moment : (string) $moment)->toIso8601String();
    }

    /**
     * Users without an admin role.
     *
     * @return Builder<User>
     */
    private function mentees(): Builder
    {
        return User::query()->whereDoesntHave('roles', fn (Builder $query) => $query->whereIn('name', AdminRole::values()));
    }

    /**
     * Users with an admin role.
     *
     * @return Builder<User>
     */
    private function admins(): Builder
    {
        return User::query()->whereHas('roles', fn (Builder $query) => $query->whereIn('name', AdminRole::values()));
    }
}
