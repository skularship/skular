<?php

namespace App\Services;

use App\Contracts\DashboardInsightsServiceInterface;
use App\Enums\AdminRole;
use App\Enums\ApplicationStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\PageView;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * Numbers for the top of the admin dashboard (revisi 2026-12-06): totals as of a date (mentees, buyers, weekly
 * active), headline KPIs for a picked WIB date range against the same-length range before with a trend inside it,
 * the current mentee path (profiling → Beasiswa → Langkah v2 steps: cek kecocokan, berkas, Paket Daftar → kirim
 * pendaftaran → bayar) of mentees who signed up in the range with its biggest drop, and an auto headline. Replaces
 * the old module-era cards (total modul, progres checkpoint, funnel "modul pertama") and the story steps that no
 * longer gate the path. Counts only; cached for a few minutes.
 */
class DashboardInsightsService implements DashboardInsightsServiceInterface
{
    private const CACHE_SECONDS = 300;

    private const TIMEZONE = 'Asia/Jakarta';

    private const MAX_BUCKETS = 14;

    private const MAX_DAYS = 366;

    private const EARLIEST_DATE = '2024-01-01';

    /**
     * Headline numbers for a WIB date range, the same-length range before it, and a trend inside the range.
     *
     * @param  bool  $with_money  Include buyers and revenue (only for admins who may read orders while Toko is on).
     * @param  string|null  $from  First WIB date (Y-m-d); null = 6 days before $to.
     * @param  string|null  $to  Last WIB date (Y-m-d); null = today.
     * @return list<array{key: string, label: string, hint: string, money: bool, value: int, previous: int, change: int|null, trend: list<array{label: string, value: int}>}>
     */
    public function kpis(bool $with_money, ?string $from = null, ?string $to = null): array
    {
        [$from, $to] = $this->range($from, $to);

        /** @var list<array{key: string, label: string, hint: string, money: bool, value: int, previous: int, change: int|null, trend: list<array{label: string, value: int}>}> $all */
        $all = Cache::remember("dashboard:insights:kpis:{$from}:{$to}", self::CACHE_SECONDS, function () use ($from, $to): array {
            $definitions = [
                'signups' => ['Pendaftar baru', 'Akun mentee baru', false, fn (CarbonImmutable $start, CarbonImmutable $end): int => $this->mentees()->whereBetween('created_at', [$start, $end])->count()],
                'active' => ['Mentee aktif', 'Membuka aplikasi minimal sekali', false, fn (CarbonImmutable $start, CarbonImmutable $end): int => $this->activeMentees($start, $end)],
                'buyers' => ['Pembeli', 'Mentee yang bayar (Pro atau Diamond)', true, fn (CarbonImmutable $start, CarbonImmutable $end): int => (int) $this->paidOrders($start, $end)->distinct()->count('user_id')],
                'revenue' => ['Pendapatan', 'Sebelum biaya Midtrans', true, fn (CarbonImmutable $start, CarbonImmutable $end): int => (int) $this->paidOrders($start, $end)->sum('amount')],
            ];

            $start = $this->startOf($from);
            $end = $this->endOf($to);
            $days = $this->days($from, $to);
            $previous_end = $start->subSecond();
            $previous_start = $start->subDays($days);
            $buckets = $this->buckets($from, $to);
            $rows = [];

            foreach ($definitions as $key => [$label, $hint, $money, $count]) {
                $value = $count($start, $end);
                $previous = $count($previous_start, $previous_end);

                $rows[] = [
                    'key' => $key,
                    'label' => $label,
                    'hint' => $hint,
                    'money' => $money,
                    'value' => $value,
                    'previous' => $previous,
                    'change' => $previous > 0 ? (int) round(($value - $previous) / $previous * 100) : null,
                    'trend' => array_map(fn (array $bucket): array => ['label' => $bucket['label'], 'value' => $count($bucket['start'], $bucket['end'])], $buckets),
                ];
            }

            return $rows;
        });

        return array_values(array_filter($all, fn (array $kpi): bool => $with_money || ! $kpi['money']));
    }

    /**
     * Totals as of the end of a WIB date: all mentees, mentees who ever paid, and mentees active in the 7 days up to it.
     *
     * @param  bool  $with_money  Include buyers (null otherwise).
     * @param  string|null  $at  WIB date (Y-m-d); null = today.
     * @return array{users: int, buyers: int|null, wau: int}
     */
    public function totals(bool $with_money, ?string $at = null): array
    {
        [, $at] = $this->range($at, $at);

        /** @var array{users: int, buyers: int, wau: int} $totals */
        $totals = Cache::remember("dashboard:insights:totals:{$at}", self::CACHE_SECONDS, function () use ($at): array {
            $end = $this->endOf($at);

            return [
                'users' => $this->mentees()->where('created_at', '<=', $end)->count(),
                'buyers' => (int) Order::query()->where('status', OrderStatus::Paid)->where('paid_at', '<=', $end)
                    ->whereIn('user_id', $this->mentees()->select('id'))->distinct()->count('user_id'),
                'wau' => $this->activeMentees($this->startOf($at)->subDays(6), $end),
            ];
        });

        return [...$totals, 'buyers' => $with_money ? $totals['buyers'] : null];
    }

    /**
     * Clamp a picked WIB range: valid Y-m-d dates, not after today, not before the earliest date, at most a year
     * long, start before end. Missing values give the last 7 days.
     *
     * @param  string|null  $from  First date (Y-m-d).
     * @param  string|null  $to  Last date (Y-m-d).
     * @return array{0: string, 1: string} The clamped first and last date.
     */
    public function range(?string $from, ?string $to): array
    {
        $today = CarbonImmutable::now(self::TIMEZONE)->toDateString();
        $to = $this->validDate($to) ?? $today;
        $to = max(min($to, $today), self::EARLIEST_DATE);
        $from = $this->validDate($from) ?? CarbonImmutable::parse($to, self::TIMEZONE)->subDays(6)->toDateString();
        $from = max(min($from, $to), self::EARLIEST_DATE, CarbonImmutable::parse($to, self::TIMEZONE)->subDays(self::MAX_DAYS - 1)->toDateString());

        return [$from, $to];
    }

    /**
     * The current mentee path for mentees who signed up in a WIB date range.
     *
     * @param  bool  $with_money  Add the "Bayar" step.
     * @param  string|null  $from  First WIB date (Y-m-d); null = 29 days before $to.
     * @param  string|null  $to  Last WIB date (Y-m-d); null = today.
     * @return array{steps: list<array{key: string, label: string, hint: string, count: int, of_previous: int|null, of_first: int|null}>, bottleneck: string|null}
     */
    public function path(bool $with_money, ?string $from = null, ?string $to = null): array
    {
        if ($from === null) {
            [, $end] = $this->range(null, $to);
            $from = CarbonImmutable::parse($end, self::TIMEZONE)->subDays(29)->toDateString();
        }

        [$from, $to] = $this->range($from, $to);

        /** @var array<string, array{label: string, hint: string, count: int}> $counts */
        $counts = Cache::remember("dashboard:insights:path:{$from}:{$to}", self::CACHE_SECONDS, function () use ($from, $to): array {
            $ids = $this->mentees()->whereBetween('created_at', [$this->startOf($from), $this->endOf($to)])->pluck('id')->all();
            $applications = fn (): Builder => ScholarshipApplication::query()->whereIn('user_id', $ids);

            return [
                'signup' => ['label' => 'Daftar akun', 'hint' => 'Mentee baru di rentang ini', 'count' => count($ids)],
                'profiling' => ['label' => 'Profiling selesai', 'hint' => '8 langkah Profil Diri', 'count' => User::query()->whereIn('id', $ids)->whereNotNull('profile_completed_at')->count()],
                'scholarship' => ['label' => 'Pilih beasiswa', 'hint' => 'Centang minimal 1 di menu Beasiswa', 'count' => (int) $applications()->distinct()->count('user_id')],
                // Langkah v2 (North Star = completion of the application steps): the steps every scholarship path has.
                'match' => ['label' => 'Cek kecocokan', 'hint' => 'Langkah pertama di Daftar selesai', 'count' => (int) $applications()->whereNotNull('requirements_read_at')->distinct()->count('user_id')],
                'berkas' => ['label' => 'Mulai siapkan berkas', 'hint' => 'Checklist berkas disimpan, atau minimal 1 berkas dicentang/dilampirkan', 'count' => (int) $applications()
                    ->where(fn (Builder $query) => $query->whereNotNull('documents_confirmed_at')
                        ->orWhereHas('checklistItems', fn (Builder $items) => $items->where('is_done', true)->orWhereNotNull('vault_document_id')))
                    ->distinct()->count('user_id')],
                'export' => ['label' => 'Ambil Paket Daftar', 'hint' => 'Salin, unduh, atau cetak paket untuk situs resmi', 'count' => (int) $applications()->whereNotNull('exported_at')->distinct()->count('user_id')],
                'submitted' => ['label' => 'Kirim pendaftaran', 'hint' => 'Mentee mencatat sudah submit ke beasiswa', 'count' => (int) $applications()
                    ->where(fn (Builder $query) => $query->whereNotNull('submitted_at')->orWhereIn('status', [ApplicationStatus::Submitted->value, ApplicationStatus::ResultReported->value]))
                    ->distinct()->count('user_id')],
                'paid' => ['label' => 'Bayar', 'hint' => 'Pro atau Diamond, kapan pun', 'count' => (int) Order::query()->whereIn('user_id', $ids)->where('status', OrderStatus::Paid)->distinct()->count('user_id')],
            ];
        });

        if (! $with_money) {
            unset($counts['paid']);
        }

        $steps = [];
        $first = null;
        $previous = null;
        $bottleneck = null;
        $lowest = null;

        foreach ($counts as $key => $step) {
            $count = $step['count'];
            // Later steps can be reached without the one before, so shares above 100% are not shown and do not
            // count as a drop. "Bayar" is not a step of the path itself: only its share of sign-ups is shown.
            $of_previous = $key === 'paid' || $previous === null || $previous === 0 || $count > $previous ? null : (int) round($count / $previous * 100);

            if ($of_previous !== null && ($lowest === null || $of_previous < $lowest)) {
                $lowest = $of_previous;
                $bottleneck = $key;
            }

            $steps[] = [
                'key' => $key,
                'label' => $step['label'],
                'hint' => $step['hint'],
                'count' => $count,
                'of_previous' => $of_previous,
                'of_first' => $first === null ? null : ($first > 0 ? min(100, (int) round($count / $first * 100)) : 0),
            ];

            $first ??= $count;
            $previous = $key === 'paid' ? $previous : $count;
        }

        return ['steps' => $steps, 'bottleneck' => ($first ?? 0) > 0 ? $bottleneck : null];
    }

    /**
     * One plain sentence that sums up the range, built from kpis() and path().
     *
     * @param  list<array{key: string, label: string, hint: string, money: bool, value: int, previous: int, change: int|null, trend: list<array{label: string, value: int}>}>  $kpis
     * @param  array{steps: list<array{key: string, label: string, hint: string, count: int, of_previous: int|null, of_first: int|null}>, bottleneck: string|null}  $path
     * @param  string  $period  How the range is named in the sentence ("minggu ini", "di rentang ini").
     * @return string The headline.
     */
    public function headline(array $kpis, array $path, string $period = 'minggu ini'): string
    {
        $by_key = [];

        foreach ($kpis as $kpi) {
            $by_key[$kpi['key']] = $kpi;
        }

        $parts = [];
        $signups = $by_key['signups'] ?? null;

        if ($signups !== null) {
            $parts[] = $signups['value'].' pendaftar baru '.$period.$this->changeText($signups, $period === 'minggu ini' ? 'minggu lalu' : 'periode sebelumnya');
        }

        if (isset($by_key['buyers']) && $by_key['buyers']['value'] > 0) {
            $parts[] = $by_key['buyers']['value'].' mentee membayar';
        }

        $sentence = $parts === [] ? 'Belum ada data '.$period : ucfirst(implode(', ', $parts));

        if ($path['bottleneck'] !== null) {
            $index = array_search($path['bottleneck'], array_column($path['steps'], 'key'), true);

            if (is_int($index) && $index > 0) {
                $from = $path['steps'][$index - 1];
                $to = $path['steps'][$index];

                return $sentence.'. Paling banyak berhenti di "'.$from['label'].'" → "'.$to['label'].'": hanya '.($to['of_previous'] ?? 0).'% yang lanjut.';
            }
        }

        return $sentence.'.';
    }

    /**
     * {@inheritDoc}
     */
    public function summary(array $kpis, array $path, string $period = 'minggu ini'): array
    {
        $by_key = [];

        foreach ($kpis as $kpi) {
            $by_key[$kpi['key']] = $kpi;
        }

        $before = $period === 'minggu ini' ? 'minggu lalu' : 'periode sebelumnya';
        $signups = $by_key['signups'] ?? null;
        $active = $by_key['active'] ?? null;
        $buyers = $by_key['buyers'] ?? null;

        if ($signups === null || ($signups['value'] === 0 && ($active['value'] ?? 0) === 0)) {
            return [[['text' => 'Belum ada pendaftar atau mentee aktif '.$period.'.', 'flag' => false]], [['text' => 'Kesimpulannya, belum ada yang bisa dibaca dari rentang ini.', 'flag' => false]]];
        }

        // Sentence 1: what happened, with the unusual change flagged.
        $first = [['text' => ucfirst($period).' ada '.number_format($signups['value'], 0, ',', '.').' pendaftar baru', 'flag' => false]];
        $change = $signups['change'];

        if ($change !== null && $change !== 0) {
            $first[] = [
                'text' => $change > 0
                    ? ($change >= 100 ? ', '.$this->times($signups['value'], $signups['previous']).' '.$before : ', naik '.$change.'% dari '.$before)
                    : ', turun '.abs($change).'% dari '.$before,
                'flag' => $change >= 50 || $change <= -30,
            ];
        }

        if ($active !== null) {
            $first[] = ['text' => ', '.number_format($active['value'], 0, ',', '.').' mentee aktif', 'flag' => false];
        }

        if ($buyers !== null) {
            $rate = $signups['value'] > 0 ? $buyers['value'] / $signups['value'] * 100 : null;
            $first[] = ['text' => ', dan '.($buyers['value'] === 0 ? 'belum ada yang membayar' : number_format($buyers['value'], 0, ',', '.').' yang membayar'), 'flag' => $buyers['value'] === 0 || ($rate !== null && $rate < 1)];
        }

        $first[] = ['text' => '.', 'flag' => false];

        // Sentence 2: the conclusion, i.e. where to act first.
        $second = [];
        $index = $path['bottleneck'] !== null ? array_search($path['bottleneck'], array_column($path['steps'], 'key'), true) : false;

        if (is_int($index) && $index > 0) {
            $from = $path['steps'][$index - 1];
            $to = $path['steps'][$index];
            $kept = (int) ($to['of_previous'] ?? 0);
            $second[] = ['text' => 'Kesimpulannya, yang paling perlu dibenahi dulu adalah ', 'flag' => false];
            $second[] = ['text' => 'langkah "'.$from['label'].'" ke "'.$to['label'].'", karena hanya '.$kept.'% yang lanjut', 'flag' => $kept < 20];
            $second[] = ['text' => '.', 'flag' => false];
        } elseif ($buyers !== null && $buyers['value'] === 0) {
            $second[] = ['text' => 'Kesimpulannya, mentee sudah datang tapi belum ada yang membayar, jadi ajakan Pro yang perlu dicek dulu.', 'flag' => false];
        } else {
            $second[] = ['text' => 'Kesimpulannya, belum ada titik macet yang menonjol, jadi jaga yang sudah jalan.', 'flag' => false];
        }

        return [$first, $second];
    }

    /**
     * "5x lipat" style wording for a big rise.
     */
    private function times(int $value, int $previous): string
    {
        if ($previous <= 0) {
            return 'naik tajam dari';
        }

        $ratio = round($value / $previous, $value / $previous >= 10 ? 0 : 1);

        // "5x", not "5,0x".
        return number_format($ratio, fmod($ratio, 1.0) === 0.0 ? 0 : 1, ',', '.').'x lipat';
    }

    /**
     * " (naik 20% dari minggu lalu)" or an empty string when there is nothing to compare.
     *
     * @param  array{change: int|null, previous: int, value: int}  $kpi
     * @param  string  $before  Name of the previous range.
     */
    private function changeText(array $kpi, string $before): string
    {
        return match (true) {
            $kpi['change'] === null => '',
            $kpi['change'] > 0 => ' (naik '.$kpi['change'].'% dari '.$before.')',
            $kpi['change'] < 0 => ' (turun '.abs($kpi['change']).'% dari '.$before.')',
            default => ' (sama dengan '.$before.')',
        };
    }

    /**
     * Trend buckets inside the range, oldest first: per day up to 14 days, per 7 days up to 98 days, else per
     * 30 days, at most 14 buckets counted back from the last date (the oldest one may start before $from).
     *
     * @return list<array{label: string, start: CarbonImmutable, end: CarbonImmutable}>
     */
    private function buckets(string $from, string $to): array
    {
        $days = $this->days($from, $to);
        $size = match (true) {
            $days <= 14 => 1,
            $days <= 98 => 7,
            default => 30,
        };
        $count = min(self::MAX_BUCKETS, (int) ceil($days / $size));
        $last = CarbonImmutable::parse($to, self::TIMEZONE);
        $buckets = [];

        for ($back = $count - 1; $back >= 0; $back--) {
            $last_day = $last->subDays($back * $size);
            $first_day = $last_day->subDays($size - 1);
            $buckets[] = [
                'label' => match ($size) {
                    1 => $last_day->format('j/n'),
                    7 => $first_day->format('j/n'),
                    default => $first_day->format('j/n').'–'.$last_day->format('j/n'),
                },
                'start' => $this->startOf($first_day->toDateString()),
                'end' => $this->endOf($last_day->toDateString()),
            ];
        }

        return $buckets;
    }

    /**
     * Number of days from $from to $to, both included.
     */
    private function days(string $from, string $to): int
    {
        return (int) CarbonImmutable::parse($from, self::TIMEZONE)->diffInDays(CarbonImmutable::parse($to, self::TIMEZONE)) + 1;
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
     * Users without an admin role.
     *
     * @return Builder<User>
     */
    private function mentees(): Builder
    {
        return User::query()->whereDoesntHave('roles', fn (Builder $query) => $query->whereIn('name', AdminRole::values()));
    }

    /**
     * Mentees with at least one page view in the window.
     */
    private function activeMentees(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return (int) PageView::query()
            ->whereBetween('viewed_at', [$from, $to])
            ->whereNotNull('user_id')
            ->whereIn('user_id', $this->mentees()->select('id'))
            ->distinct()
            ->count('user_id');
    }

    /**
     * Paid orders in the window.
     *
     * @return Builder<Order>
     */
    private function paidOrders(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return Order::query()->where('status', OrderStatus::Paid)->whereBetween('paid_at', [$from, $to]);
    }
}
