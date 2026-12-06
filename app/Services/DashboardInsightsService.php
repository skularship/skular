<?php

namespace App\Services;

use App\Contracts\DashboardInsightsServiceInterface;
use App\Enums\AdminRole;
use App\Enums\ApplicationStatus;
use App\Enums\OrderStatus;
use App\Models\JourneyExperience;
use App\Models\Order;
use App\Models\PageView;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * Numbers for the top of the admin dashboard (revisi 2026-12-06): headline KPIs over rolling 7-day windows, the
 * current mentee path (profiling → Beasiswa → Daftar → kirim pendaftaran → bayar) of recent sign-ups with its
 * biggest drop, and an auto headline. Replaces the old module-era cards (total modul, progres checkpoint, funnel
 * "modul pertama") that no longer match what mentees do. Counts only; cached for a few minutes.
 */
class DashboardInsightsService implements DashboardInsightsServiceInterface
{
    private const CACHE_SECONDS = 300;

    private const TREND_WEEKS = 8;

    /**
     * Headline numbers with their previous window and weekly trend.
     *
     * @param  bool  $with_money  Include buyers and revenue (only for admins who may read orders while Toko is on).
     * @return list<array{key: string, label: string, hint: string, money: bool, value: int, previous: int, change: int|null, trend: list<array{label: string, value: int}>}>
     */
    public function kpis(bool $with_money): array
    {
        /** @var list<array{key: string, label: string, hint: string, money: bool, value: int, previous: int, change: int|null, trend: list<array{label: string, value: int}>}> $all */
        $all = Cache::remember('dashboard:insights:kpis', self::CACHE_SECONDS, function (): array {
            $definitions = [
                'signups' => ['Pendaftar baru', 'Akun mentee baru', false, fn (CarbonImmutable $from, CarbonImmutable $to): int => $this->mentees()->whereBetween('created_at', [$from, $to])->count()],
                'active' => ['Mentee aktif', 'Membuka aplikasi minimal sekali', false, fn (CarbonImmutable $from, CarbonImmutable $to): int => $this->activeMentees($from, $to)],
                'buyers' => ['Pembeli', 'Mentee yang bayar (Pro atau Diamond)', true, fn (CarbonImmutable $from, CarbonImmutable $to): int => (int) $this->paidOrders($from, $to)->distinct()->count('user_id')],
                'revenue' => ['Pendapatan', 'Sebelum biaya Midtrans', true, fn (CarbonImmutable $from, CarbonImmutable $to): int => (int) $this->paidOrders($from, $to)->sum('amount')],
            ];

            $rows = [];

            foreach ($definitions as $key => [$label, $hint, $money, $count]) {
                $trend = [];

                // Rolling 7-day windows ending now, oldest first; the last one is "7 hari terakhir".
                for ($weeks_back = self::TREND_WEEKS - 1; $weeks_back >= 0; $weeks_back--) {
                    $to = CarbonImmutable::now()->subDays(7 * $weeks_back);
                    $from = $to->subDays(7);
                    $trend[] = [
                        'label' => $weeks_back === 0 ? 'Minggu ini' : $from->addDay()->format('j/n'),
                        'value' => $count($from, $to),
                    ];
                }

                $value = $trend[self::TREND_WEEKS - 1]['value'];
                $previous = $trend[self::TREND_WEEKS - 2]['value'];

                $rows[] = [
                    'key' => $key,
                    'label' => $label,
                    'hint' => $hint,
                    'money' => $money,
                    'value' => $value,
                    'previous' => $previous,
                    'change' => $previous > 0 ? (int) round(($value - $previous) / $previous * 100) : null,
                    'trend' => $trend,
                ];
            }

            return $rows;
        });

        return array_values(array_filter($all, fn (array $kpi): bool => $with_money || ! $kpi['money']));
    }

    /**
     * The current mentee path for mentees who signed up in the last $days days.
     *
     * @param  int  $days  Sign-up window.
     * @param  bool  $with_money  Add the "Bayar" step.
     * @return array{steps: list<array{key: string, label: string, hint: string, count: int, of_previous: int|null, of_first: int|null}>, bottleneck: string|null}
     */
    public function path(int $days, bool $with_money): array
    {
        $days = max(1, $days);

        /** @var array<string, array{label: string, hint: string, count: int}> $counts */
        $counts = Cache::remember("dashboard:insights:path:{$days}", self::CACHE_SECONDS, function () use ($days): array {
            $ids = $this->mentees()->where('created_at', '>=', CarbonImmutable::now()->subDays($days))->pluck('id')->all();
            $applications = fn (): Builder => ScholarshipApplication::query()->whereIn('user_id', $ids);

            return [
                'signup' => ['label' => 'Daftar akun', 'hint' => 'Mentee baru di rentang ini', 'count' => count($ids)],
                'profiling' => ['label' => 'Profiling selesai', 'hint' => '8 langkah Profil Diri', 'count' => User::query()->whereIn('id', $ids)->whereNotNull('profile_completed_at')->count()],
                'scholarship' => ['label' => 'Pilih beasiswa', 'hint' => 'Centang minimal 1 di menu Beasiswa', 'count' => (int) $applications()->distinct()->count('user_id')],
                'story' => ['label' => 'Tulis 1 cerita pengalaman', 'hint' => 'Langkah 1 Daftar: Situasi, Tugas, Aksi terisi', 'count' => (int) JourneyExperience::query()->whereIn('user_id', $ids)
                    ->whereNotNull('situation')->where('situation', '!=', '')
                    ->whereNotNull('task')->where('task', '!=', '')
                    ->whereNotNull('action')->where('action', '!=', '')
                    ->distinct()->count('user_id')],
                'champion' => ['label' => 'Pilih jagoan', 'hint' => 'Langkah 1 Daftar selesai', 'count' => (int) JourneyExperience::query()->whereIn('user_id', $ids)->where('is_champion', true)->distinct()->count('user_id')],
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
     * One plain sentence that sums up the week, built from kpis() and path().
     *
     * @param  list<array{key: string, label: string, hint: string, money: bool, value: int, previous: int, change: int|null, trend: list<array{label: string, value: int}>}>  $kpis
     * @param  array{steps: list<array{key: string, label: string, hint: string, count: int, of_previous: int|null, of_first: int|null}>, bottleneck: string|null}  $path
     * @return string The headline.
     */
    public function headline(array $kpis, array $path): string
    {
        $by_key = [];

        foreach ($kpis as $kpi) {
            $by_key[$kpi['key']] = $kpi;
        }

        $parts = [];
        $signups = $by_key['signups'] ?? null;

        if ($signups !== null) {
            $parts[] = $signups['value'].' pendaftar baru minggu ini'.$this->changeText($signups);
        }

        if (isset($by_key['buyers']) && $by_key['buyers']['value'] > 0) {
            $parts[] = $by_key['buyers']['value'].' mentee membayar';
        }

        $sentence = $parts === [] ? 'Belum ada data minggu ini' : ucfirst(implode(', ', $parts));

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
     * " (naik 20% dari minggu lalu)" or an empty string when there is nothing to compare.
     *
     * @param  array{change: int|null, previous: int, value: int}  $kpi
     */
    private function changeText(array $kpi): string
    {
        return match (true) {
            $kpi['change'] === null => '',
            $kpi['change'] > 0 => ' (naik '.$kpi['change'].'% dari minggu lalu)',
            $kpi['change'] < 0 => ' (turun '.abs($kpi['change']).'% dari minggu lalu)',
            default => ' (sama dengan minggu lalu)',
        };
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
