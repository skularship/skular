<?php

namespace App\Services;

use App\Contracts\CeoDashboardServiceInterface;
use App\Contracts\SkularDashboardReportsInterface;
use App\Enums\AdminRole;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\PageView;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * Builds the CEO dashboard numbers (revisi 2026-12-06, malam): one pass over the page views of a window gives daily
 * active mentees and visits, pages, flows, exits, sources and active hours (WIB); sign-ups and purchases come from
 * users and paid orders. Admin page views are left out. Results are cached for a few minutes.
 */
class CeoDashboardService implements CeoDashboardServiceInterface
{
    private const CACHE_SECONDS = 300;

    private const TIMEZONE = 'Asia/Jakarta';

    private const MAX_DAYS = 366;

    public function __construct(private SkularDashboardReportsInterface $reports) {}

    /**
     * One row per WIB date from $from to $to (inclusive).
     *
     * @param  bool  $with_money  Include purchases (null otherwise).
     * @param  string|null  $from  First WIB date (Y-m-d); null = 29 days before $to.
     * @param  string|null  $to  Last WIB date (Y-m-d); null = today.
     * @return list<array{date: string, signups: int, dau: int, purchases: int|null, visits: int}>
     */
    public function daily(bool $with_money, ?string $from = null, ?string $to = null): array
    {
        [$from, $to] = $this->range($from, $to, 29);

        /** @var list<array{date: string, signups: int, dau: int, purchases: int, visits: int}> $rows */
        $rows = Cache::remember("dashboard:ceo:daily:{$from}:{$to}", self::CACHE_SECONDS, function () use ($from, $to): array {
            $start = $this->startOf($from);
            $end = $this->endOf($to);
            $days = [];

            for ($day = CarbonImmutable::parse($from, self::TIMEZONE); $day->toDateString() <= $to; $day = $day->addDay()) {
                $days[$day->toDateString()] = ['signups' => 0, 'users' => [], 'purchases' => 0, 'visits' => []];
            }

            $this->mentees()->whereBetween('created_at', [$start, $end])->toBase()->select('created_at')->orderBy('id')
                ->each(function (object $row) use (&$days): void {
                    $date = $this->wib($row->created_at)->toDateString();

                    if (isset($days[$date])) {
                        $days[$date]['signups']++;
                    }
                }, 5000);

            Order::query()->where('status', OrderStatus::Paid)->whereBetween('paid_at', [$start, $end])->toBase()->select('paid_at')->orderBy('id')
                ->each(function (object $row) use (&$days): void {
                    $date = $this->wib($row->paid_at)->toDateString();

                    if (isset($days[$date])) {
                        $days[$date]['purchases']++;
                    }
                }, 5000);

            $this->views($start, $end)->select(['id', 'user_id', 'visit_key', 'viewed_at'])
                ->each(function (object $row) use (&$days): void {
                    $date = $this->wib($row->viewed_at)->toDateString();

                    if (! isset($days[$date])) {
                        return;
                    }

                    $days[$date]['visits'][(string) $row->visit_key] = true;

                    if ($row->user_id !== null) {
                        $days[$date]['users'][(int) $row->user_id] = true;
                    }
                }, 5000);

            // Revisi 2026-12-10 (Farhan): "pengguna aktif" = unique mentees, not the ones who signed up that same day.
            $joined = $this->joinedDates(array_merge(...array_map(fn (array $day): array => array_keys($day['users']), array_values($days))));
            $rows = [];

            foreach ($days as $date => $day) {
                $returning = array_filter(array_keys($day['users']), fn (int $id): bool => ($joined[$id] ?? null) !== $date);
                $rows[] = ['date' => (string) $date, 'signups' => $day['signups'], 'dau' => count($returning), 'purchases' => $day['purchases'], 'visits' => count($day['visits'])];
            }

            return $rows;
        });

        return array_map(fn (array $row): array => [...$row, 'purchases' => $with_money ? $row['purchases'] : null], $rows);
    }

    /**
     * Behaviour of one WIB date (the chart drill-down): top pages, sources, and visits per hour.
     *
     * @param  string  $date  WIB date (Y-m-d).
     * @return array{date: string, pages: list<array{page: string, label: string, views: int, avg_seconds: int|null, exit_pct: int}>, sources: list<array{source: string, visits: int}>, hours: list<int>}
     */
    public function day(string $date): array
    {
        [$date] = $this->range($date, $date, 0);

        return Cache::remember("dashboard:ceo:day:{$date}", self::CACHE_SECONDS, function () use ($date): array {
            $scan = $this->scan($this->startOf($date), $this->endOf($date));

            return [
                'date' => $date,
                'pages' => array_map(fn (array $page): array => [
                    'page' => $page['page'], 'label' => $page['label'], 'views' => $page['views'],
                    'avg_seconds' => $page['avg_seconds'], 'exit_pct' => $page['exit_pct'],
                ], array_slice($scan['pages'], 0, 8)),
                'sources' => array_slice($scan['sources'], 0, 6),
                'hours' => $scan['hours'],
            ];
        });
    }

    /**
     * {@inheritDoc}
     */
    public function activeUnique(string $from, string $to): int
    {
        [$from, $to] = $this->range($from, $to, 29);

        return (int) Cache::remember("dashboard:ceo:active-unique:{$from}:{$to}", self::CACHE_SECONDS, function () use ($from, $to): int {
            $seen = [];

            $this->views($this->startOf($from), $this->endOf($to))->whereNotNull('user_id')->select(['id', 'user_id', 'viewed_at'])
                ->each(function (object $row) use (&$seen): void {
                    $seen[(int) $row->user_id][$this->wib($row->viewed_at)->toDateString()] = true;
                }, 5000);

            $joined = $this->joinedDates(array_keys($seen));

            return count(array_filter($seen, fn (array $dates, int $id): bool => array_diff(array_keys($dates), [$joined[$id] ?? '']) !== [], ARRAY_FILTER_USE_BOTH));
        });
    }

    /**
     * {@inheritDoc}
     */
    public function activeHours(?string $from, ?string $to): array
    {
        $all_time = $this->validDate($from) === null && $this->validDate($to) === null;
        [$from, $to] = $all_time ? [null, CarbonImmutable::now(self::TIMEZONE)->toDateString()] : $this->range($from, $to, 29);
        $key = 'dashboard:ceo:active-hours:'.($from ?? 'all').':'.$to.':'.CarbonImmutable::now(self::TIMEZONE)->format('Y-m-d-H');

        return Cache::remember($key, self::CACHE_SECONDS, function () use ($from, $to): array {
            $hours = array_fill(0, 24, 0);
            $weekdays = array_fill(0, 7, array_fill(0, 24, 0));
            $visits = 0;
            $start = $from === null ? CarbonImmutable::create(2000, 1, 1, 0, 0, 0, 'UTC') : $this->startOf($from);
            $start = $start ?? CarbonImmutable::now()->subYears(30);

            // One row per visit (its first page view), so a long visit counts once, like the rest of "Perilaku".
            foreach ($this->views($start, $this->endOf($to))->reorder()->selectRaw('visit_key, min(viewed_at) as first_at')->groupBy('visit_key')->cursor() as $row) {
                $moment = $this->wibStamp($row->first_at ?? null);
                $hour = (int) gmdate('G', $moment);
                $hours[$hour]++;
                $weekdays[(int) gmdate('N', $moment) - 1][$hour]++;
                $visits++;
            }

            return ['from' => $from, 'to' => $to, 'visits' => $visits, 'hours' => array_values($hours), 'weekdays' => array_values(array_map(array_values(...), $weekdays))];
        });
    }

    /**
     * {@inheritDoc}
     */
    public function metricDay(string $metric, string $date, bool $with_money): array
    {
        [$date] = $this->range($date, $date, 0);
        $metric = in_array($metric, ['signups', 'active', 'purchases'], true) ? $metric : 'signups';

        if ($metric === 'purchases' && ! $with_money) {
            $metric = 'signups';
        }

        $start = $this->startOf($date);
        $end = $this->endOf($date);
        $hours = array_fill(0, 24, 0);
        $users = [];

        if ($metric === 'signups') {
            foreach ($this->mentees()->whereBetween('created_at', [$start, $end])->orderBy('created_at')->get(['id', 'name', 'email', 'created_at', 'acquisition_source', 'profile_completed_at']) as $user) {
                $at = $this->wib($user->created_at);
                $hours[(int) $at->format('G')]++;
                $users[] = ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'at' => $at->format('H.i'), 'note' => ($user->acquisition_source ?: 'langsung').($user->profile_completed_at !== null ? ' · sudah profiling' : ' · belum profiling')];
            }
        } elseif ($metric === 'purchases') {
            foreach (Order::query()->where('status', OrderStatus::Paid)->whereBetween('paid_at', [$start, $end])->with(['user:id,name,email', 'product:id,name'])->orderBy('paid_at')->get() as $order) {
                $at = $this->wib($order->paid_at);
                $hours[(int) $at->format('G')]++;
                $users[] = ['id' => $order->user_id, 'name' => $order->user->name ?? '—', 'email' => $order->user->email ?? '', 'at' => $at->format('H.i'), 'note' => ($order->product->name ?? 'Produk').' · Rp'.number_format($order->amount, 0, ',', '.')];
            }
        } else {
            $per_user = [];

            $this->views($start, $end)->whereNotNull('user_id')->select(['id', 'user_id', 'viewed_at', 'duration_seconds'])
                ->each(function (object $row) use (&$per_user): void {
                    $id = (int) $row->user_id;
                    $per_user[$id] ??= ['first' => $this->wib($row->viewed_at), 'pages' => 0, 'seconds' => 0];
                    $per_user[$id]['pages']++;
                    $per_user[$id]['seconds'] += (int) ($row->duration_seconds ?? 0);
                }, 5000);

            $joined = $this->joinedDates(array_keys($per_user));
            $per_user = array_filter($per_user, fn (array $row, int $id): bool => ($joined[$id] ?? null) !== $date, ARRAY_FILTER_USE_BOTH);
            $names = User::query()->whereIn('id', array_keys($per_user))->get(['id', 'name', 'email'])->keyBy('id');

            uasort($per_user, fn (array $a, array $b): int => $a['first'] <=> $b['first']);

            foreach ($per_user as $id => $row) {
                $hours[(int) $row['first']->format('G')]++;
                $users[] = ['id' => $id, 'name' => $names[$id]->name ?? '—', 'email' => $names[$id]->email ?? '', 'at' => $row['first']->format('H.i'), 'note' => $row['pages'].' halaman · '.(int) round($row['seconds'] / 60).' menit'];
            }
        }

        return ['metric' => $metric, 'date' => $date, 'total' => count($users), 'hours' => $hours, 'users' => array_slice($users, 0, 300)];
    }

    /**
     * Behaviour over the last $days WIB days up to today.
     *
     * @param  int  $days  7, 30 or 90 (anything else = 30).
     * @return array{days: int, visits: int, pageviews: int, dau_avg: int, pages_per_visit: float, mobile_pct: int, minutes_per_visit: float, hours: list<int>, weekdays: list<list<int>>, pages: list<array{page: string, label: string, views: int, visits: int, avg_seconds: int|null, exit_pct: int, entries: int}>, flows: list<array{from: string, to: string, count: int}>, exits: list<array{page: string, count: int}>, sources: list<array{source: string, visits: int}>, retention: list<array{week: string, size: int, weeks: list<int|null>}>}
     */
    public function behavior(int $days): array
    {
        $days = in_array($days, [7, 30, 90], true) ? $days : 30;

        return Cache::remember("dashboard:ceo:behavior:{$days}:".CarbonImmutable::now(self::TIMEZONE)->format('Y-m-d-H'), self::CACHE_SECONDS, function () use ($days): array {
            $today = CarbonImmutable::now(self::TIMEZONE)->toDateString();
            $from = CarbonImmutable::parse($today, self::TIMEZONE)->subDays($days - 1)->toDateString();
            $scan = $this->scan($this->startOf($from), $this->endOf($today));

            return [
                'days' => $days,
                'visits' => $scan['visits'],
                'pageviews' => $scan['pageviews'],
                'dau_avg' => (int) round($scan['user_days'] / $days),
                'pages_per_visit' => $scan['visits'] > 0 ? round($scan['pageviews'] / $scan['visits'], 1) : 0.0,
                'mobile_pct' => $scan['pageviews'] > 0 ? (int) round($scan['mobile'] / $scan['pageviews'] * 100) : 0,
                'minutes_per_visit' => $scan['visits'] > 0 ? round($scan['seconds'] / $scan['visits'] / 60, 1) : 0.0,
                'hours' => $scan['hours'],
                'weekdays' => $scan['weekdays'],
                'pages' => array_slice($scan['pages'], 0, 40),
                'flows' => array_slice($scan['flows'], 0, 400),
                'exits' => $scan['exits'],
                'sources' => array_slice($scan['sources'], 0, 12),
                'retention' => $this->reports->retention(8)['cohorts'],
            ];
        });
    }

    /**
     * {@inheritDoc}
     */
    public function scholarshipInterest(int $days): array
    {
        $days = in_array($days, [0, 7, 30, 90], true) ? $days : 30;

        return Cache::remember("dashboard:ceo:scholarship-interest:{$days}", self::CACHE_SECONDS, function () use ($days): array {
            $today = CarbonImmutable::now(self::TIMEZONE)->toDateString();
            $start = $days === 0 ? CarbonImmutable::create(2000, 1, 1, 0, 0, 0, 'UTC') : $this->startOf(CarbonImmutable::parse($today, self::TIMEZONE)->subDays($days - 1)->toDateString());
            $start = $start ?? CarbonImmutable::now()->subYears(30);
            $end = $this->endOf($today);

            /** @var array<int, array{views: int, visits: array<string, true>}> $seen */
            $seen = [];

            foreach ($this->views($start, $end)->where('path', 'like', '/scholarships/%')->select(['path', 'visit_key'])->cursor() as $row) {
                if (! preg_match('#^/scholarships/(\d+)/?$#', (string) ($row->path ?? ''), $match)) {
                    continue;
                }

                $id = (int) $match[1];
                $seen[$id] ??= ['views' => 0, 'visits' => []];
                $seen[$id]['views']++;
                $seen[$id]['visits'][(string) ($row->visit_key ?? '')] = true;
            }

            $mentees = $this->mentees()->select('id');
            $checked = ScholarshipApplication::query()->whereIn('user_id', $mentees)
                ->selectRaw('scholarship_id, count(*) as total, sum(case when created_at >= ? then 1 else 0 end) as fresh', [$start])
                ->groupBy('scholarship_id')->get()->keyBy('scholarship_id');

            $ids = array_values(array_unique([...array_keys($seen), ...$checked->keys()->map(fn (mixed $id): int => (int) $id)->all()]));
            $rows = [];

            foreach (Scholarship::query()->whereIn('id', $ids)->get(['id', 'scholarship_name', 'level']) as $scholarship) {
                $visitors = count($seen[$scholarship->id]['visits'] ?? []);
                // Bug 2026-12-09: a scholarship that was only visited (never ticked) has no row in $checked.
                $ticks = $checked->get($scholarship->id);
                $total = (int) ($ticks?->getAttribute('total') ?? 0);
                $fresh = (int) ($ticks?->getAttribute('fresh') ?? 0);
                $rows[] = [
                    'id' => $scholarship->id,
                    'name' => (string) $scholarship->scholarship_name,
                    'level' => (string) $scholarship->level->getLabel(),
                    'views' => $seen[$scholarship->id]['views'] ?? 0,
                    'visitors' => $visitors,
                    'checked' => $total,
                    'checked_new' => $fresh,
                    'conversion_pct' => $visitors > 0 ? (int) round(min(100, $fresh / $visitors * 100)) : null,
                ];
            }

            usort($rows, fn (array $a, array $b): int => [$b['checked'], $b['visitors']] <=> [$a['checked'], $a['visitors']]);

            return $rows;
        });
    }

    /**
     * Complaints (keluhan) and needs (kebutuhan) the CEO acts on, highest severity and count first.
     *
     * @return array{keluhan: list<array<string, mixed>>, kebutuhan: list<array<string, mixed>>}
     */
    public function issues(): array
    {
        $items = array_values(array_filter($this->allIssues(), fn (array $item): bool => ($item['source'] ?? '') !== 'Sistem'));

        return [
            'keluhan' => array_values(array_filter($items, fn (array $item): bool => ($item['kind'] ?? '') === 'keluhan')),
            'kebutuhan' => array_values(array_filter($items, fn (array $item): bool => ($item['kind'] ?? '') === 'kebutuhan')),
        ];
    }

    /**
     * Technical items for the Teknis page (source "Sistem", e.g. AI failures).
     *
     * @return list<array<string, mixed>>
     */
    public function technicalIssues(): array
    {
        return array_values(array_filter($this->allIssues(), fn (array $item): bool => ($item['source'] ?? '') === 'Sistem'));
    }

    /**
     * Every open item from the dashboard reports, highest severity, then count, first.
     *
     * @return list<array<string, mixed>>
     */
    private function allIssues(): array
    {
        /** @var list<array<string, mixed>> $items */
        $items = Cache::remember('dashboard:ceo:issues', self::CACHE_SECONDS, fn (): array => $this->reports->issues()['items']);
        $rank = ['tinggi' => 0, 'sedang' => 1, 'rendah' => 2];

        usort($items, fn (array $a, array $b): int => [$rank[$a['severity'] ?? 'sedang'] ?? 1, -(int) ($a['count'] ?? 0)] <=> [$rank[$b['severity'] ?? 'sedang'] ?? 1, -(int) ($b['count'] ?? 0)]);

        return $items;
    }

    /**
     * One pass over the mentee page views of a window.
     *
     * @return array{visits: int, pageviews: int, user_days: int, mobile: int, seconds: int, hours: list<int>, weekdays: list<list<int>>, pages: list<array{page: string, label: string, views: int, visits: int, avg_seconds: int|null, exit_pct: int, entries: int}>, flows: list<array{from: string, to: string, count: int}>, exits: list<array{page: string, count: int}>, sources: list<array{source: string, visits: int}>}
     */
    private function scan(CarbonImmutable $start, CarbonImmutable $end): array
    {
        // Bug 2026-12-10 (Farhan: "perilaku pengguna tidak bisa saya buka"): keeping every row object of a busy month
        // in memory broke the lazy widget on staging. Each visit now keeps only compact tuples: page index + seconds.
        /** @var array<string, array{first: int, source: string, views: list<array{0: int, 1: int|null}>}> $visits */
        $visits = [];
        /** @var array<string, int> $page_ids */
        $page_ids = [];
        $user_days = [];
        $pageviews = 0;
        $mobile = 0;

        $this->views($start, $end)->select(['id', 'user_id', 'visit_key', 'path', 'source', 'device', 'duration_seconds', 'viewed_at'])
            ->each(function (object $row) use (&$visits, &$page_ids, &$user_days, &$pageviews, &$mobile): void {
                $moment = $this->wibStamp($row->viewed_at);
                $key = (string) $row->visit_key;
                $page = SkularDashboardReports::normalisePath((string) $row->path);
                $page_ids[$page] ??= count($page_ids);
                $visits[$key] ??= ['first' => $moment, 'source' => (string) ($row->source ?? ''), 'views' => []];
                $visits[$key]['views'][] = [$page_ids[$page], $row->duration_seconds === null ? null : (int) $row->duration_seconds];
                $pageviews++;
                $mobile += $row->device === 'mobile' ? 1 : 0;

                if ($row->user_id !== null) {
                    $user_days[$row->user_id.'|'.gmdate('Y-m-d', $moment)] = true;
                }
            }, 5000);

        $page_names = array_flip($page_ids);
        $hours = array_fill(0, 24, 0);
        $weekdays = array_fill(0, 7, array_fill(0, 24, 0));
        /** @var array<string, array{views: int, visits: array<string, true>, seconds: int, timed: int, entries: int, exits: int}> $pages */
        $pages = [];
        $flows = [];
        $sources = [];
        $seconds = 0;

        foreach ($visits as $key => $visit) {
            $hour = (int) gmdate('G', $visit['first']);
            $hours[$hour]++;
            $weekdays[(int) gmdate('N', $visit['first']) - 1][$hour]++;
            $source = $visit['source'] !== '' ? $visit['source'] : 'langsung';
            $sources[$source] = ($sources[$source] ?? 0) + 1;
            $previous = null;
            $last = count($visit['views']) - 1;

            foreach ($visit['views'] as $index => [$page_id, $duration]) {
                $page = $page_names[$page_id];
                $pages[$page] ??= ['views' => 0, 'visits' => [], 'seconds' => 0, 'timed' => 0, 'entries' => 0, 'exits' => 0];
                $pages[$page]['views']++;
                $pages[$page]['visits'][$key] = true;
                $pages[$page]['entries'] += $index === 0 ? 1 : 0;
                $pages[$page]['exits'] += $index === $last ? 1 : 0;

                if ($duration !== null) {
                    $pages[$page]['seconds'] += $duration;
                    $pages[$page]['timed']++;
                    $seconds += $duration;
                }

                if ($previous !== null && $previous !== $page) {
                    $flows[$previous."\0".$page] = ($flows[$previous."\0".$page] ?? 0) + 1;
                }

                $previous = $page;
            }

            $flows[$previous."\0"] = ($flows[$previous."\0"] ?? 0) + 1;
        }

        uasort($pages, fn (array $a, array $b): int => $b['views'] <=> $a['views']);
        arsort($flows);
        arsort($sources);

        $page_rows = [];

        foreach ($pages as $page => $data) {
            $visit_count = count($data['visits']);
            $page_rows[] = [
                'page' => (string) $page,
                'label' => SkularDashboardReports::PAGE_LABELS[$page] ?? (string) $page,
                'views' => $data['views'],
                'visits' => $visit_count,
                'avg_seconds' => $data['timed'] > 0 ? (int) round($data['seconds'] / $data['timed']) : null,
                'exit_pct' => $visit_count > 0 ? (int) round($data['exits'] / $visit_count * 100) : 0,
                'entries' => $data['entries'],
            ];
        }

        $flow_rows = [];
        $exit_rows = [];

        foreach ($flows as $flow => $count) {
            [$from, $to] = explode("\0", (string) $flow, 2);

            if ($to === '') {
                $exit_rows[] = ['page' => $from, 'count' => $count];
            } else {
                $flow_rows[] = ['from' => $from, 'to' => $to, 'count' => $count];
            }
        }

        $source_rows = [];

        foreach ($sources as $source => $count) {
            $source_rows[] = ['source' => (string) $source, 'visits' => $count];
        }

        return [
            'visits' => count($visits),
            'pageviews' => $pageviews,
            'user_days' => count($user_days),
            'mobile' => $mobile,
            'seconds' => $seconds,
            'hours' => array_values($hours),
            'weekdays' => array_values(array_map(array_values(...), $weekdays)),
            'pages' => $page_rows,
            'flows' => $flow_rows,
            'exits' => $exit_rows,
            'sources' => $source_rows,
        ];
    }

    /**
     * Mentee (and guest) page views in a window, admins left out, oldest first, as plain rows.
     */
    private function views(CarbonImmutable $start, CarbonImmutable $end): \Illuminate\Database\Query\Builder
    {
        $admins = User::query()->whereHas('roles', fn (Builder $query) => $query->whereIn('name', AdminRole::values()))->select('id');

        return PageView::query()
            ->whereBetween('viewed_at', [$start, $end])
            ->where(fn (Builder $query) => $query->whereNull('user_id')->orWhereNotIn('user_id', $admins))
            ->toBase()
            ->orderBy('id');
    }

    /**
     * Clamp a WIB range: valid dates, not after today, at most a year; missing $from = $default_days before $to.
     *
     * @return array{0: string, 1: string}
     */
    private function range(?string $from, ?string $to, int $default_days): array
    {
        $today = CarbonImmutable::now(self::TIMEZONE)->toDateString();
        $to = $this->validDate($to) ?? $today;
        $to = min($to, $today);
        $from = $this->validDate($from) ?? CarbonImmutable::parse($to, self::TIMEZONE)->subDays($default_days)->toDateString();
        $from = max(min($from, $to), CarbonImmutable::parse($to, self::TIMEZONE)->subDays(self::MAX_DAYS - 1)->toDateString());

        return [$from, $to];
    }

    /**
     * The date when $value is a real Y-m-d date, else null.
     */
    private function validDate(?string $value): ?string
    {
        if ($value === null || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));

        return checkdate($month, $day, $year) ? $value : null;
    }

    /**
     * Start of a WIB date, in UTC like the stored timestamps.
     */
    private function startOf(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date, self::TIMEZONE)->startOfDay()->utc();
    }

    /**
     * End of a WIB date (or now, for today), in UTC like the stored timestamps.
     */
    private function endOf(string $date): CarbonImmutable
    {
        return min(CarbonImmutable::parse($date, self::TIMEZONE)->endOfDay()->utc(), CarbonImmutable::now()->utc());
    }

    /**
     * A stored UTC timestamp as a "WIB epoch": read it with gmdate() to get the WIB wall clock. Much faster than Carbon
     * for the hundred thousand rows of a busy month.
     */
    private function wibStamp(mixed $moment): int
    {
        $stamp = strtotime((string) $moment.' UTC');

        return ($stamp === false ? 0 : $stamp) + 7 * 3600;
    }

    /**
     * A stored UTC timestamp as WIB.
     */
    private function wib(mixed $moment): CarbonImmutable
    {
        return CarbonImmutable::parse((string) $moment, 'UTC')->setTimezone(self::TIMEZONE);
    }

    /**
     * WIB sign-up date per user id.
     *
     * @param  list<int>  $ids
     * @return array<int, string>
     */
    private function joinedDates(array $ids): array
    {
        $joined = [];

        foreach (array_chunk(array_values(array_unique($ids)), 1000) as $chunk) {
            User::query()->whereIn('id', $chunk)->toBase()->select(['id', 'created_at'])->get()
                ->each(function (object $row) use (&$joined): void {
                    $joined[(int) $row->id] = $row->created_at === null ? '' : $this->wib($row->created_at)->toDateString();
                });
        }

        return $joined;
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
}
