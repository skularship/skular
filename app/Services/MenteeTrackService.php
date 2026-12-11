<?php

namespace App\Services;

use App\Contracts\MenteeTrackServiceInterface;
use App\Models\CoinTransaction;
use App\Models\Order;
use App\Models\PageView;
use App\Models\ScholarshipApplication;
use App\Models\StepFeedback;
use App\Models\SupportTicket;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Builds the "Jejak mentee" admin page (permintaan Farhan 2026-12-10) from data stored per user id: profiling
 * answers, scholarship choices and their step progress, "Bingung" answers, page views (visits, pages, hours,
 * sources, a recent timeline), paid orders, the Diamond ledger and Tanya / lapor tickets. Times are WIB.
 */
class MenteeTrackService implements MenteeTrackServiceInterface
{
    private const TIMEZONE = 'Asia/Jakarta';

    private const TIMELINE = 60;

    /**
     * {@inheritDoc}
     */
    public function profile(User $user): array
    {
        return [
            'identity' => $this->identity($user),
            'preferences' => $this->preferences($user),
            'scholarships' => $this->scholarships($user),
            'behavior' => $this->behavior($user),
            'money' => $this->money($user),
            'support' => array_values(SupportTicket::query()->where('user_id', $user->id)->latest('id')->limit(20)->get()
                ->map(fn (SupportTicket $ticket): array => [
                    'at' => $this->when($ticket->created_at) ?? '',
                    'subject' => $ticket->subject,
                    'status' => $ticket->status->getLabel(),
                    'kind' => $ticket->triage_kind,
                ])->all()),
        ];
    }

    /**
     * Who the mentee is and how they arrived.
     *
     * @return array<string, string|int|bool|null>
     */
    private function identity(User $user): array
    {
        $until = $user->proSubscription?->active_until;

        return [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'joined' => $this->when($user->created_at),
            'verified' => $user->email_verified_at !== null,
            'profiled' => $this->when($user->profile_completed_at),
            'pro_until' => $until !== null && $until->isFuture() ? $this->when($until) : null,
            'diamond' => $user->coin_balance,
            'source' => $user->acquisition_source,
            'campaign' => $user->acquisition_campaign,
            'landing' => $user->acquisition_landing,
        ];
    }

    /**
     * Profiling answers and app preferences as label/value rows (empty answers left out).
     *
     * @return list<array{label: string, value: string}>
     */
    private function preferences(User $user): array
    {
        $rows = [
            'Cari beasiswa' => $user->desired_level?->getLabel(),
            'Tujuan kuliah' => $user->desired_location?->getLabel(),
            'Jenjang sekarang' => $user->level?->getLabel(),
            'Kelas' => $user->school_grade !== null ? (string) $user->school_grade : null,
            'Semester' => $user->current_semester !== null ? (string) $user->current_semester : null,
            'Tahun lulus' => $user->graduation_year !== null ? (string) $user->graduation_year : null,
            'IPK' => $user->gpa,
            'Rata-rata rapor' => $user->report_average,
            'Skor bahasa' => $user->language_score,
            'Rumpun jurusan' => $user->study_field?->getLabel(),
            'Kampus' => trim(($user->campus_type?->getLabel() ?? '').' '.($user->campus_name ?? '')) ?: null,
            'Sekolah' => $user->school_name,
            'Jurusan' => $user->major,
            'Provinsi' => $user->province,
            'Usia' => $user->age !== null ? (string) $user->age : null,
            'Jenis kelamin' => $user->gender?->getLabel(),
            'SKTM' => $user->has_sktm === null ? null : ($user->has_sktm ? 'Punya' : 'Tidak'),
            'Gaya Mentor AI' => is_string($user->mentor_preferences['tone'] ?? null) ? $user->mentor_preferences['tone'] : null,
            'Tampilan Daftar' => $user->daftar_view,
            'Ukuran tampilan' => $user->ui_density,
        ];

        $out = [];

        foreach ($rows as $label => $value) {
            if ($value !== null && $value !== '') {
                $out[] = ['label' => $label, 'value' => (string) $value];
            }
        }

        return $out;
    }

    /**
     * Chosen scholarships with how far each one got and which steps the mentee found confusing.
     *
     * @return list<array{id: int, name: string, level: string, status: string, primary: bool, selected_at: string|null, checked: bool, documents: bool, exported: bool, submitted: bool, result: string|null, confused: list<string>}>
     */
    private function scholarships(User $user): array
    {
        $confused = StepFeedback::query()->where('user_id', $user->id)->where('verdict', 'confused')->get()
            ->groupBy('scholarship_application_id');

        return array_values(ScholarshipApplication::query()->where('user_id', $user->id)->with('scholarship')->orderByDesc('is_primary')->orderBy('id')->get()
            ->map(fn (ScholarshipApplication $application): array => [
                'id' => $application->scholarship_id,
                'name' => (string) $application->scholarship->scholarship_name,
                'level' => $application->scholarship->level->getLabel(),
                'status' => $application->status->getLabel(),
                'primary' => $application->is_primary,
                'selected_at' => $this->when($application->selected_at ?? $application->created_at),
                'checked' => $application->requirements_read_at !== null,
                'documents' => $application->documents_confirmed_at !== null,
                'exported' => $application->exported_at !== null,
                'submitted' => $application->submitted_at !== null,
                'result' => $application->result?->getLabel(),
                'confused' => array_values(($confused[$application->id] ?? collect())
                    ->map(fn (StepFeedback $feedback): string => (string) config("journey.path.{$feedback->step_key}.title", $feedback->step_key))
                    ->all()),
            ])->all());
    }

    /**
     * Visits, pages, hours, sources and the latest page views of the mentee.
     *
     * @return array{visits: int, pageviews: int, minutes: int, active_days: int, first_seen: string|null, last_seen: string|null, mobile_pct: int, hours: list<int>, pages: list<array{label: string, views: int, avg_seconds: int|null}>, sources: list<array{source: string, visits: int}>, timeline: list<array{at: string, label: string, seconds: int|null, source: string|null}>}
     */
    private function behavior(User $user): array
    {
        $visits = [];
        $days = [];
        $hours = array_fill(0, 24, 0);
        $pages = [];
        $sources = [];
        $pageviews = 0;
        $mobile = 0;
        $seconds = 0;
        $first = null;
        $last = null;

        PageView::query()->where('user_id', $user->id)->toBase()->orderBy('id')
            ->select(['visit_key', 'path', 'source', 'device', 'duration_seconds', 'viewed_at'])
            ->each(function (object $view) use (&$visits, &$days, &$hours, &$pages, &$sources, &$pageviews, &$mobile, &$seconds, &$first, &$last): void {
                $at = $this->wib($view->viewed_at);
                $pageviews++;
                $mobile += $view->device === 'mobile' ? 1 : 0;
                $days[$at->toDateString()] = true;
                $first ??= $at;
                $last = $at;

                if (! isset($visits[(string) $view->visit_key])) {
                    $visits[(string) $view->visit_key] = true;
                    $hours[(int) $at->format('G')]++;
                    $source = (string) ($view->source ?? '') ?: 'langsung';
                    $sources[$source] = ($sources[$source] ?? 0) + 1;
                }

                $label = $this->pageLabel((string) $view->path);
                $pages[$label] ??= ['views' => 0, 'seconds' => 0, 'timed' => 0];
                $pages[$label]['views']++;

                if ($view->duration_seconds !== null) {
                    $pages[$label]['seconds'] += (int) $view->duration_seconds;
                    $pages[$label]['timed']++;
                    $seconds += (int) $view->duration_seconds;
                }
            }, 2000);

        uasort($pages, fn (array $a, array $b): int => $b['views'] <=> $a['views']);
        arsort($sources);

        $page_rows = [];

        foreach (array_slice($pages, 0, 10, true) as $label => $page) {
            $page_rows[] = ['label' => (string) $label, 'views' => $page['views'], 'avg_seconds' => $page['timed'] > 0 ? (int) round($page['seconds'] / $page['timed']) : null];
        }

        $source_rows = [];

        foreach ($sources as $source => $count) {
            $source_rows[] = ['source' => (string) $source, 'visits' => $count];
        }

        $timeline = array_values(PageView::query()->where('user_id', $user->id)->latest('id')->limit(self::TIMELINE)->get(['path', 'source', 'duration_seconds', 'viewed_at'])
            ->map(fn (PageView $view): array => [
                'at' => $this->when($view->viewed_at) ?? '',
                'label' => $this->pageLabel($view->path),
                'seconds' => $view->duration_seconds,
                'source' => $view->source,
            ])->all());

        return [
            'visits' => count($visits),
            'pageviews' => $pageviews,
            'minutes' => (int) round($seconds / 60),
            'active_days' => count($days),
            'first_seen' => $first?->settings(['locale' => 'id'])->translatedFormat('j M Y H.i'),
            'last_seen' => $last?->settings(['locale' => 'id'])->translatedFormat('j M Y H.i'),
            'mobile_pct' => $pageviews > 0 ? (int) round($mobile / $pageviews * 100) : 0,
            'hours' => $hours,
            'pages' => $page_rows,
            'sources' => $source_rows,
            'timeline' => $timeline,
        ];
    }

    /**
     * Orders and the latest Diamond ledger lines.
     *
     * @return array{orders: list<array{at: string, product: string, amount: int, status: string}>, diamonds: list<array{at: string, amount: int, reason: string, balance: int}>}
     */
    private function money(User $user): array
    {
        return [
            'orders' => array_values(Order::query()->where('user_id', $user->id)->with('product')->latest('id')->limit(20)->get()
                ->map(fn (Order $order): array => [
                    'at' => $this->when($order->paid_at ?? $order->created_at) ?? '',
                    'product' => $order->product->name ?? '—',
                    'amount' => $order->amount,
                    'status' => $order->status->getLabel(),
                ])->all()),
            'diamonds' => array_values(CoinTransaction::query()->where('user_id', $user->id)->latest('id')->limit(20)->get()
                ->map(fn (CoinTransaction $line): array => [
                    'at' => $this->when($line->created_at) ?? '',
                    'amount' => $line->amount,
                    'reason' => (string) ($line->reference ?? $line->reason),
                    'balance' => $line->balance_after,
                ])->all()),
        ];
    }

    /**
     * Readable name of a page path, e.g. "Beasiswa" or "/scholarships/{id}".
     */
    private function pageLabel(string $path): string
    {
        $page = SkularDashboardReports::normalisePath($path);

        return SkularDashboardReports::PAGE_LABELS[$page] ?? $page;
    }

    /**
     * A stored UTC timestamp as WIB.
     */
    private function wib(mixed $moment): CarbonImmutable
    {
        return CarbonImmutable::parse((string) $moment, 'UTC')->setTimezone(self::TIMEZONE);
    }

    /**
     * WIB date and time, e.g. "10 Des 2026 09.15", or null.
     */
    private function when(mixed $moment): ?string
    {
        return $moment === null ? null : CarbonImmutable::instance($moment)->setTimezone(self::TIMEZONE)->settings(['locale' => 'id'])->translatedFormat('j M Y H.i');
    }
}
