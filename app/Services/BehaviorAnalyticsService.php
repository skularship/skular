<?php

namespace App\Services;

use App\Contracts\BehaviorAnalyticsServiceInterface;
use App\Enums\OrderStatus;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\PageView;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Behaviour analytics for the Super Admin "Perilaku Pengguna" page (revisi 2026-12-05). Reads page_views
 * (first-party tracking), users, orders, scholarship_applications and activity_logs. Paths are normalised
 * (numbers and ids become {id}) so pages of the same kind are counted together.
 */
class BehaviorAnalyticsService implements BehaviorAnalyticsServiceInterface
{
    private const CACHE_SECONDS = 300;

    /**
     * Headline numbers for the last $days days.
     *
     * @param  int  $days  Window size.
     * @return array{visits: int, page_views: int, signups: int, paid_users: int, revenue: int, average_seconds: int|null, mobile_share: int|null}
     */
    public function overview(int $days): array
    {
        return Cache::remember("behavior:overview:{$days}", self::CACHE_SECONDS, function () use ($days): array {
            $since = $this->since($days);
            $views = PageView::query()->where('viewed_at', '>=', $since);
            $total = (clone $views)->count();
            $mobile = (clone $views)->where('device', 'mobile')->count();
            $average = (clone $views)->whereNotNull('duration_seconds')->avg('duration_seconds');
            $paid = Order::query()->where('status', OrderStatus::Paid)->where('paid_at', '>=', $since);

            return [
                'visits' => (int) (clone $views)->distinct()->count('visit_key'),
                'page_views' => $total,
                'signups' => $this->mentees()->where('created_at', '>=', $since)->count(),
                'paid_users' => (int) (clone $paid)->distinct()->count('user_id'),
                'revenue' => (int) (clone $paid)->sum('amount'),
                'average_seconds' => $average === null ? null : (int) round((float) $average),
                'mobile_share' => $total > 0 ? (int) round($mobile / $total * 100) : null,
            ];
        });
    }

    /**
     * Funnel of visits and of the mentees who signed up in the window.
     *
     * @param  int  $days  Window size.
     * @return list<array{label: string, count: int, of_previous: int|null, of_first: int|null}>
     */
    public function funnel(int $days): array
    {
        return Cache::remember("behavior:funnel:{$days}", self::CACHE_SECONDS, function () use ($days): array {
            $since = $this->since($days);
            $cohort = $this->mentees()->where('created_at', '>=', $since)->pluck('id');
            $ids = array_values($cohort->map(fn ($id): int => (int) $id)->all());
            $purchase_ids = $this->purchaseViews()->whereIn('user_id', $ids)->distinct()->pluck('user_id')->all();
            $returned = $this->returnedAfterDays($ids, 7);

            $counts = [
                'Kunjungan' => (int) PageView::query()->where('viewed_at', '>=', $since)->distinct()->count('visit_key'),
                'Daftar akun' => count($ids),
                'Profiling selesai' => User::query()->whereIn('id', $ids)->whereNotNull('profile_completed_at')->count(),
                'Pilih beasiswa' => (int) DB::table('scholarship_applications')->whereIn('user_id', $ids)->distinct()->count('user_id'),
                'Buka Toko' => count($purchase_ids),
                'Klik bayar' => (int) Order::query()->whereIn('user_id', $ids)->distinct()->count('user_id'),
                'Bayar' => (int) Order::query()->whereIn('user_id', $ids)->where('status', OrderStatus::Paid)->distinct()->count('user_id'),
                'Kembali lagi setelah 7 hari' => $returned,
            ];

            $rows = [];
            $previous = null;
            $first = null;

            foreach ($counts as $label => $count) {
                $rows[] = [
                    'label' => $label,
                    'count' => $count,
                    // Accounts can come from visits before tracking started; a share above 100% is not shown.
                    'of_previous' => $previous === null || $count > $previous ? null : ($previous > 0 ? (int) round($count / $previous * 100) : 0),
                    'of_first' => $first === null ? null : ($first > 0 ? (int) round($count / $first * 100) : 0),
                ];
                $previous = $count;
                // Shares after the visit step are taken from the sign-up cohort, not from visits.
                $first = $label === 'Kunjungan' ? null : ($first ?? $count);
            }

            return $rows;
        });
    }

    /**
     * Traffic sources: visits, sign-ups (first touch), paying mentees and conversion.
     *
     * @param  int  $days  Window size.
     * @return list<array{source: string, visits: int, signups: int, paid: int, conversion: float|null}>
     */
    public function sources(int $days): array
    {
        return Cache::remember("behavior:sources:{$days}", self::CACHE_SECONDS, function () use ($days): array {
            $since = $this->since($days);
            $visits = PageView::query()->where('viewed_at', '>=', $since)
                ->selectRaw('source, COUNT(DISTINCT visit_key) as visits')
                ->groupBy('source')->pluck('visits', 'source');
            $signups = $this->mentees()->where('created_at', '>=', $since)
                ->selectRaw("COALESCE(acquisition_source, 'belum tercatat') as src, COUNT(*) as n")
                ->groupBy('src')->pluck('n', 'src');
            $paid = User::query()
                ->join('orders', 'orders.user_id', '=', 'users.id')
                ->where('orders.status', OrderStatus::Paid->value)
                ->where('orders.paid_at', '>=', $since)
                ->selectRaw("COALESCE(users.acquisition_source, 'belum tercatat') as src, COUNT(DISTINCT users.id) as n")
                ->groupBy('src')->pluck('n', 'src');

            $rows = [];

            foreach (collect($visits->keys())->merge($signups->keys())->merge($paid->keys())->unique() as $source) {
                $visit_count = (int) ($visits[$source] ?? 0);
                $signup_count = (int) ($signups[$source] ?? 0);
                $rows[] = [
                    'source' => (string) $source,
                    'visits' => $visit_count,
                    'signups' => $signup_count,
                    'paid' => (int) ($paid[$source] ?? 0),
                    'conversion' => $visit_count > 0 ? round($signup_count / $visit_count * 100, 1) : null,
                ];
            }

            usort($rows, fn (array $a, array $b): int => [$b['visits'], $b['signups']] <=> [$a['visits'], $a['signups']]);

            return $rows;
        });
    }

    /**
     * Most viewed pages with unique visits and average visible time.
     *
     * @param  int  $days  Window size.
     * @return list<array{page: string, views: int, visits: int, average_seconds: int|null}>
     */
    public function topPages(int $days): array
    {
        return Cache::remember("behavior:pages:{$days}", self::CACHE_SECONDS, function () use ($days): array {
            /** @var array<string, array{views: int, visits: array<string, true>, seconds: int, timed: int}> $pages */
            $pages = [];

            PageView::query()->where('viewed_at', '>=', $this->since($days))
                ->select(['id', 'path', 'visit_key', 'duration_seconds'])
                ->chunkById(2000, function ($chunk) use (&$pages): void {
                    foreach ($chunk as $view) {
                        $page = $this->normalise($view->path);
                        $pages[$page] ??= ['views' => 0, 'visits' => [], 'seconds' => 0, 'timed' => 0];
                        $pages[$page]['views']++;
                        $pages[$page]['visits'][$view->visit_key] = true;

                        if ($view->duration_seconds !== null) {
                            $pages[$page]['seconds'] += $view->duration_seconds;
                            $pages[$page]['timed']++;
                        }
                    }
                });

            $rows = [];

            foreach ($pages as $page => $data) {
                $rows[] = [
                    'page' => $page,
                    'views' => $data['views'],
                    'visits' => count($data['visits']),
                    'average_seconds' => $data['timed'] > 0 ? (int) round($data['seconds'] / $data['timed']) : null,
                ];
            }

            usort($rows, fn (array $a, array $b): int => $b['views'] <=> $a['views']);

            return array_slice($rows, 0, 20);
        });
    }

    /**
     * Most common page-to-page moves in a visit, and the pages visits start on.
     *
     * @param  int  $days  Window size.
     * @return array{flows: list<array{from: string, to: string, count: int}>, landings: list<array{page: string, count: int}>, exits: list<array{page: string, count: int}>}
     */
    public function flows(int $days): array
    {
        return Cache::remember("behavior:flows:{$days}", self::CACHE_SECONDS, function () use ($days): array {
            $since = $this->since($days);
            $flows = [];
            $landings = [];

            PageView::query()->where('viewed_at', '>=', $since)
                ->select(['id', 'path', 'previous_path'])
                ->chunkById(2000, function ($chunk) use (&$flows, &$landings): void {
                    foreach ($chunk as $view) {
                        $to = $this->normalise($view->path);

                        if ($view->previous_path === null) {
                            $landings[$to] = ($landings[$to] ?? 0) + 1;

                            continue;
                        }

                        $from = $this->normalise($view->previous_path);

                        if ($from !== $to) {
                            $key = $from.'|'.$to;
                            $flows[$key] = ($flows[$key] ?? 0) + 1;
                        }
                    }
                });

            $last_ids = PageView::query()->where('viewed_at', '>=', $since)->selectRaw('MAX(id) as id')->groupBy('visit_key');
            $exits = [];

            foreach (PageView::query()->whereIn('id', $last_ids)->pluck('path') as $path) {
                $page = $this->normalise((string) $path);
                $exits[$page] = ($exits[$page] ?? 0) + 1;
            }

            arsort($flows);
            arsort($landings);
            arsort($exits);

            return [
                'flows' => array_map(function (string $key, int $count): array {
                    [$from, $to] = explode('|', $key, 2);

                    return ['from' => $from, 'to' => $to, 'count' => $count];
                }, array_keys(array_slice($flows, 0, 20, true)), array_values(array_slice($flows, 0, 20, true))),
                'landings' => $this->ranked($landings, 10),
                'exits' => $this->ranked($exits, 10),
            ];
        });
    }

    /**
     * Purchase page (Toko, Pembayaran): visits, views, average and median visible time.
     *
     * @param  int  $days  Window size.
     * @return array{visits: int, views: int, signed_in: int, average_seconds: int|null, median_seconds: int|null}
     */
    public function purchase(int $days): array
    {
        return Cache::remember("behavior:purchase:{$days}", self::CACHE_SECONDS, function () use ($days): array {
            $views = $this->purchaseViews()->where('viewed_at', '>=', $this->since($days));
            $durations = (clone $views)->whereNotNull('duration_seconds')->orderBy('duration_seconds')->limit(20000)->pluck('duration_seconds')->map(fn ($value): int => (int) $value)->all();
            $count = count($durations);

            return [
                'visits' => (int) (clone $views)->distinct()->count('visit_key'),
                'views' => (clone $views)->count(),
                'signed_in' => (int) (clone $views)->whereNotNull('user_id')->distinct()->count('user_id'),
                'average_seconds' => $count > 0 ? (int) round(array_sum($durations) / $count) : null,
                'median_seconds' => $count > 0 ? $durations[intdiv($count, 2)] : null,
            ];
        });
    }

    /**
     * Mentees who started a payment in the window and have not paid since (latest unpaid order each).
     *
     * @param  int  $days  Window size.
     * @return list<array{order_id: int, user_id: int, name: string, email: string, phone: string|null, product: string, amount: int, status: string, created_at: string, source: string|null}>
     */
    public function unpaidCheckouts(int $days): array
    {
        $orders = Order::query()
            ->with(['user:id,name,email,phone,acquisition_source', 'product:id,name'])
            ->where('created_at', '>=', $this->since($days))
            ->where('status', '!=', OrderStatus::Paid)
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')->from('orders as paid')
                    ->whereColumn('paid.user_id', 'orders.user_id')
                    ->where('paid.status', OrderStatus::Paid->value)
                    ->whereColumn('paid.created_at', '>=', 'orders.created_at');
            })
            ->latest('id')
            ->limit(300)
            ->get()
            ->unique('user_id')
            ->take(100);

        return array_values($orders->map(fn (Order $order): array => [
            'order_id' => $order->id,
            'user_id' => $order->user_id,
            'name' => (string) $order->user->name,
            'email' => (string) $order->user->email,
            'phone' => $order->user->phone,
            'product' => (string) $order->product->name,
            'amount' => $order->amount,
            'status' => $order->status->value,
            'created_at' => (string) $order->created_at?->translatedFormat('d M Y H:i'),
            'source' => $order->user->acquisition_source,
        ])->all());
    }

    /**
     * Paid orders in the window, newest first.
     *
     * @param  int  $days  Window size.
     * @return list<array{order_id: int, user_id: int, name: string, email: string, product: string, amount: int, paid_at: string, days_to_pay: int|null, source: string|null}>
     */
    public function paidOrders(int $days): array
    {
        return array_values(Order::query()
            ->with(['user:id,name,email,created_at,acquisition_source', 'product:id,name'])
            ->where('status', OrderStatus::Paid)
            ->where('paid_at', '>=', $this->since($days))
            ->latest('paid_at')
            ->limit(100)
            ->get()
            ->map(fn (Order $order): array => [
                'order_id' => $order->id,
                'user_id' => $order->user_id,
                'name' => (string) $order->user->name,
                'email' => (string) $order->user->email,
                'product' => (string) $order->product->name,
                'amount' => $order->amount,
                'paid_at' => (string) $order->paid_at?->translatedFormat('d M Y H:i'),
                'days_to_pay' => $order->user->created_at !== null && $order->paid_at !== null
                    ? (int) $order->user->created_at->diffInDays($order->paid_at)
                    : null,
                'source' => $order->user->acquisition_source,
            ])->all());
    }

    /**
     * Weekly sign-up cohorts (last $weeks weeks) and the share active in each later week.
     *
     * @param  int  $weeks  Number of cohorts.
     * @return list<array{cohort: string, size: int, weeks: list<int|null>}>
     */
    public function retention(int $weeks = 8): array
    {
        return Cache::remember("behavior:retention:{$weeks}", self::CACHE_SECONDS, function () use ($weeks): array {
            $now = CarbonImmutable::now();
            $start = $now->startOfWeek()->subWeeks($weeks - 1);
            $users = $this->mentees()->where('created_at', '>=', $start)->get(['id', 'created_at']);
            $active = $this->activeDays(array_values($users->pluck('id')->map(fn ($id): int => (int) $id)->all()), $start);
            $cohorts = [];

            foreach ($users as $user) {
                $cohort_start = CarbonImmutable::parse($user->created_at)->startOfWeek();
                $key = $cohort_start->format('Y-m-d');
                $cohorts[$key] ??= ['start' => $cohort_start, 'size' => 0, 'active' => []];
                $cohorts[$key]['size']++;

                foreach ($active[$user->id] ?? [] as $day) {
                    $week = intdiv((int) CarbonImmutable::parse($user->created_at)->startOfDay()->diffInDays(CarbonImmutable::parse($day)), 7);

                    if ($week >= 1) {
                        $cohorts[$key]['active'][$week][$user->id] = true;
                    }
                }
            }

            ksort($cohorts);
            $rows = [];

            foreach ($cohorts as $cohort) {
                $elapsed = intdiv((int) $cohort['start']->diffInDays($now), 7);
                $cells = [];

                for ($week = 1; $week < $weeks; $week++) {
                    $cells[] = $week > $elapsed ? null : (int) round(count($cohort['active'][$week] ?? []) / max(1, $cohort['size']) * 100);
                }

                $rows[] = [
                    'cohort' => $cohort['start']->translatedFormat('d M'),
                    'size' => $cohort['size'],
                    'weeks' => $cells,
                ];
            }

            return $rows;
        });
    }

    /**
     * Mentee accounts (no admin role).
     *
     * @return Builder<User>
     */
    private function mentees(): Builder
    {
        return User::query()->whereDoesntHave('roles');
    }

    /**
     * Page views of the purchase pages.
     *
     * @return Builder<PageView>
     */
    private function purchaseViews(): Builder
    {
        return PageView::query()->where(function (Builder $query): void {
            foreach ((array) config('behavior.purchase_routes', []) as $route) {
                $query->orWhere('route_name', 'like', $route.'%');
            }
        });
    }

    /**
     * How many of these users were active again at least $days days after signing up.
     *
     * @param  list<int>  $ids  User ids.
     * @param  int  $days  Days after sign-up.
     */
    private function returnedAfterDays(array $ids, int $days): int
    {
        if ($ids === []) {
            return 0;
        }

        $created = User::query()->whereIn('id', $ids)->pluck('created_at', 'id');
        $count = 0;

        foreach ($this->activeDays($ids, null) as $user_id => $active_days) {
            $joined = CarbonImmutable::parse($created[$user_id] ?? null)->startOfDay();

            foreach ($active_days as $day) {
                if ($joined->diffInDays(CarbonImmutable::parse($day)) >= $days) {
                    $count++;

                    break;
                }
            }
        }

        return $count;
    }

    /**
     * Days on which each user viewed a page or did a tracked action.
     *
     * @param  list<int>  $ids  User ids.
     * @param  CarbonImmutable|null  $since  Earliest day, or null for all.
     * @return array<int, list<string>> Dates (Y-m-d) per user id.
     */
    private function activeDays(array $ids, ?CarbonImmutable $since): array
    {
        $days = [];

        foreach (array_chunk($ids, 500) as $chunk) {
            $views = PageView::query()->whereIn('user_id', $chunk)
                ->when($since !== null, fn (Builder $query) => $query->where('viewed_at', '>=', $since))
                ->selectRaw('user_id, DATE(viewed_at) as day')->distinct()->get();
            $logs = ActivityLog::query()->whereIn('user_id', $chunk)
                ->when($since !== null, fn (Builder $query) => $query->where('created_at', '>=', $since))
                ->selectRaw('user_id, DATE(created_at) as day')->distinct()->get();

            foreach ($views->concat($logs) as $row) {
                $days[(int) $row->getAttribute('user_id')][(string) $row->getAttribute('day')] = true;
            }
        }

        return array_map(fn (array $set): array => array_keys($set), $days);
    }

    /**
     * Group pages of the same kind: numeric and long id segments become {id}.
     *
     * @param  string  $path  Stored path.
     */
    private function normalise(string $path): string
    {
        $segments = array_map(
            fn (string $segment): string => preg_match('/^(\d+|[0-9a-f-]{20,}|[A-Za-z0-9]{24,})$/', $segment) === 1 ? '{id}' : $segment,
            explode('/', $path),
        );

        return implode('/', $segments);
    }

    /**
     * Top entries of a count map.
     *
     * @param  array<string, int>  $counts  Sorted counts.
     * @param  int  $limit  How many.
     * @return list<array{page: string, count: int}>
     */
    private function ranked(array $counts, int $limit): array
    {
        $rows = [];

        foreach (array_slice($counts, 0, $limit, true) as $page => $count) {
            $rows[] = ['page' => (string) $page, 'count' => $count];
        }

        return $rows;
    }

    /**
     * Start of the window.
     *
     * @param  int  $days  Window size.
     */
    private function since(int $days): CarbonImmutable
    {
        return CarbonImmutable::now()->subDays(max(1, $days))->startOfDay();
    }
}
