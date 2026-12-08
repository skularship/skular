<?php

namespace App\Services;

use App\Contracts\SkularDashboardReportsInterface;
use App\Contracts\StepFeedbackServiceInterface;
use App\Enums\AdminRole;
use App\Enums\OrderStatus;
use App\Enums\ReportStatus;
use App\Enums\SupportTicketCategory;
use App\Enums\SupportTicketStatus;
use App\Models\DiamondRedemption;
use App\Models\LiveMentorFeedback;
use App\Models\LiveMentorMessage;
use App\Models\MatchFeedback;
use App\Models\Order;
use App\Models\PageView;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipInfoReport;
use App\Models\SupportTicket;
use App\Models\User;
use App\Support\TextRedactor;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Aggregates mentee behaviour, retention and the complaint/need list for the team dashboard (revisi 2026-12-06).
 * Days follow WIB like the dashboard. Admin page views are left out. Free text from tickets and reports is
 * redacted (email, phone, links) and shortened; items carry an admin link, never a user id.
 */
class SkularDashboardReports implements SkularDashboardReportsInterface
{
    private const TIMEZONE = 'Asia/Jakarta';

    /**
     * Friendly names for common pages; anything else shows its path.
     *
     * @var array<string, string>
     */
    public const PAGE_LABELS = [
        '/' => 'Landing',
        '/register' => 'Daftar akun',
        '/login' => 'Masuk',
        '/dashboard' => 'Daftar (jalan persiapan)',
        '/scholarships' => 'Beasiswa',
        '/scholarships/{id}' => 'Detail beasiswa',
        '/profiling' => 'Profil Diri',
        '/kenali-diri' => 'Kenali Diri: cerita',
        '/jalur/{id}/esai' => 'Tulis esai',
        '/premium' => 'Toko',
        '/tryout' => 'Try Out',
        '/latihan' => 'Latihan',
        '/game' => 'Game',
        '/game/arena' => 'Skular Arena',
        '/tes-iq' => 'Tes IQ',
        '/diamond' => 'Tukar Diamond',
        '/pengaturan' => 'Pengaturan',
        '/vault' => 'Setoran Berkas',
        '/bantuan' => 'Bantuan',
    ];

    /**
     * Live Mentor page kinds as shown in the dashboard.
     *
     * @var array<string, string>
     */
    private const MENTOR_TOPICS = [
        'umum' => 'Umum', 'langkah' => 'Langkah persiapan & esai', 'soal' => 'Soal latihan', 'tryout' => 'Try Out',
        'beasiswa' => 'Beasiswa', 'modul' => 'Modul', 'iq' => 'Tes IQ', 'game' => 'Game',
    ];

    /**
     * Live Mentor feedback tags that are praise, not complaints.
     *
     * @var list<string>
     */
    private const POSITIVE_TAGS = ['pas', 'contoh_membantu'];

    /**
     * One behavior_day report per WIB date from $from to $to (inclusive).
     *
     * @param  CarbonImmutable  $from  First date (any time on that day).
     * @param  CarbonImmutable  $to  Last date (any time on that day).
     * @return list<array<string, mixed>>
     */
    public function behaviorDays(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $reports = [];
        $day = $from->setTimezone(self::TIMEZONE)->startOfDay();
        $last = $to->setTimezone(self::TIMEZONE)->startOfDay();

        for ($guard = 0; $day->lessThanOrEqualTo($last) && $guard < 400; $guard++, $day = $day->addDay()) {
            $report = $this->behaviorDay($day);

            if ($report !== null) {
                $reports[] = $report;
            }
        }

        return $reports;
    }

    /**
     * Weekly sign-up cohorts with the share of each cohort that opened Skular in week 0, 1, 2, ... after sign-up.
     *
     * @param  int  $weeks  Number of cohorts (max 12).
     * @return array{type: string, cohorts: list<array{week: string, size: int, weeks: list<int|null>}>}
     */
    public function retention(int $weeks = 12): array
    {
        $weeks = max(1, min(12, $weeks));
        $now = CarbonImmutable::now(self::TIMEZONE);
        $start = $now->startOfWeek()->subWeeks($weeks - 1);
        $users = $this->mentees()->where('created_at', '>=', $start->utc())->get(['id', 'created_at']);

        /** @var array<int, array<string, true>> $active_days */
        $active_days = [];

        foreach ($users->pluck('id')->chunk(1000) as $ids) {
            PageView::query()->whereIn('user_id', $ids->all())->where('viewed_at', '>=', $start->utc())
                ->select(['user_id', 'viewed_at'])->toBase()->orderBy('id')
                ->each(function (object $row) use (&$active_days): void {
                    $active_days[(int) $row->user_id][CarbonImmutable::parse((string) $row->viewed_at, 'UTC')->setTimezone(self::TIMEZONE)->format('Y-m-d')] = true;
                }, 5000);
        }

        /** @var array<string, array{size: int, active: array<int, array<int, true>>}> $cohorts */
        $cohorts = [];

        foreach ($users as $user) {
            $signed_up = CarbonImmutable::parse($user->created_at)->setTimezone(self::TIMEZONE)->startOfDay();
            $key = $signed_up->startOfWeek()->format('Y-m-d');
            $cohorts[$key] ??= ['size' => 0, 'active' => []];
            $cohorts[$key]['size']++;

            foreach (array_keys($active_days[$user->id] ?? []) as $day) {
                $week = intdiv((int) $signed_up->diffInDays(CarbonImmutable::parse($day, self::TIMEZONE)), 7);

                if ($week >= 0 && $week < 12) {
                    $cohorts[$key]['active'][$week][$user->id] = true;
                }
            }
        }

        ksort($cohorts);
        $rows = [];

        foreach ($cohorts as $week_start => $cohort) {
            $elapsed = intdiv((int) CarbonImmutable::parse($week_start, self::TIMEZONE)->diffInDays($now), 7);
            $cells = [];

            for ($week = 0; $week <= min(11, $elapsed); $week++) {
                $cells[] = (int) round(count($cohort['active'][$week] ?? []) / max(1, $cohort['size']) * 100);
            }

            $rows[] = ['week' => (string) $week_start, 'size' => $cohort['size'], 'weeks' => $cells];
        }

        return ['type' => 'retention', 'cohorts' => $rows];
    }

    /**
     * The current list of complaints (keluhan) and needs (kebutuhan), newest data, at most 500 items.
     *
     * @return array{type: string, items: list<array<string, mixed>>}
     */
    public function issues(): array
    {
        $items = [
            ...$this->tickets(),
            ...$this->infoReports(),
            ...$this->mentorComplaints(),
            ...$this->matchComplaints(),
            ...$this->stepConfusion(),
            ...$this->mentorFailures(),
            ...$this->mentorTopics(),
            ...$this->unpaidCheckouts(),
            ...$this->redemptionRequests(),
            ...$this->popularScholarships(),
        ];

        return ['type' => 'issues', 'items' => array_slice($items, 0, 500)];
    }

    /**
     * Mentees who paid at least once, and mentees who opened Skular in the last 7 days.
     *
     * @return array{buyers: int, wau: int}
     */
    public function totals(): array
    {
        $mentees = $this->mentees()->select('id');

        return [
            'buyers' => (int) Order::query()->where('status', OrderStatus::Paid)->whereIn('user_id', $mentees)->distinct()->count('user_id'),
            'wau' => (int) PageView::query()->where('viewed_at', '>=', now()->subDays(7))->whereIn('user_id', $this->mentees()->select('id'))->distinct()->count('user_id'),
        ];
    }

    /**
     * Aggregate one WIB day of page views, or null when nobody visited.
     *
     * @return array<string, mixed>|null
     */
    private function behaviorDay(CarbonImmutable $day): ?array
    {
        $admins = User::query()->whereHas('roles', fn (Builder $query) => $query->whereIn('name', AdminRole::values()))->select('id');

        /** @var array<string, list<object{id: int, user_id: int|null, visit_key: string, path: string, source: string|null, device: string|null, duration_seconds: int|null, viewed_at: string}>> $visits */
        $visits = [];
        $users = [];
        $pageviews = 0;
        $mobile = 0;

        PageView::query()
            ->whereBetween('viewed_at', [$day->utc(), $day->endOfDay()->utc()])
            ->where(fn (Builder $query) => $query->whereNull('user_id')->orWhereNotIn('user_id', $admins))
            ->select(['id', 'user_id', 'visit_key', 'path', 'source', 'device', 'duration_seconds', 'viewed_at'])
            ->toBase()
            ->orderBy('id')
            ->each(function (object $view) use (&$visits, &$users, &$pageviews, &$mobile): void {
                $visits[(string) $view->visit_key][] = $view;
                $pageviews++;
                $mobile += $view->device === 'mobile' ? 1 : 0;

                if ($view->user_id !== null) {
                    $users[(int) $view->user_id] = true;
                }
            }, 5000);

        if ($pageviews === 0) {
            return null;
        }

        /** @var array<string, array{views: int, visits: array<string, true>, seconds: int, timed: int, entries: int, exits: int}> $pages */
        $pages = [];
        $flows = [];
        $paths = [];
        $sources = [];
        $hours = array_fill(0, 24, 0);

        foreach ($visits as $key => $views) {
            $source = (string) ($views[0]->source ?? '') ?: 'langsung';
            $sources[$source] = ($sources[$source] ?? 0) + 1;
            $hours[(int) CarbonImmutable::parse((string) $views[0]->viewed_at, 'UTC')->setTimezone(self::TIMEZONE)->format('G')]++;
            $steps = [];
            $previous = null;

            foreach ($views as $index => $view) {
                $page = $this->normalise((string) $view->path);
                $pages[$page] ??= ['views' => 0, 'visits' => [], 'seconds' => 0, 'timed' => 0, 'entries' => 0, 'exits' => 0];
                $pages[$page]['views']++;
                $pages[$page]['visits'][$key] = true;
                $pages[$page]['entries'] += $index === 0 ? 1 : 0;
                $pages[$page]['exits'] += $index === count($views) - 1 ? 1 : 0;

                if ($view->duration_seconds !== null) {
                    $pages[$page]['seconds'] += (int) $view->duration_seconds;
                    $pages[$page]['timed']++;
                }

                if ($previous !== null && $previous !== $page) {
                    $flow = $previous."\0".$page;
                    $flows[$flow] = ($flows[$flow] ?? 0) + 1;
                }

                if ($previous !== $page && count($steps) < 5) {
                    $steps[] = $page;
                }

                $previous = $page;
            }

            $path = implode("\0", $steps);
            $paths[$path] = ($paths[$path] ?? 0) + 1;
        }

        uasort($pages, fn (array $a, array $b): int => $b['views'] <=> $a['views']);
        arsort($flows);
        arsort($paths);
        arsort($sources);

        $page_rows = [];

        foreach (array_slice($pages, 0, 80, true) as $page => $data) {
            $page_rows[] = [
                'page' => (string) $page, 'label' => self::PAGE_LABELS[$page] ?? (string) $page,
                'views' => $data['views'], 'visits' => count($data['visits']), 'seconds' => $data['seconds'], 'timed' => $data['timed'],
                'entries' => $data['entries'], 'exits' => $data['exits'],
            ];
        }

        $flow_rows = [];

        foreach (array_slice($flows, 0, 200, true) as $flow => $count) {
            [$from, $to] = explode("\0", (string) $flow, 2);
            $flow_rows[] = ['from' => $from, 'to' => $to, 'count' => $count];
        }

        $path_rows = [];

        foreach (array_slice($paths, 0, 120, true) as $path => $count) {
            $path_rows[] = ['steps' => explode("\0", (string) $path), 'count' => $count];
        }

        $source_rows = [];

        foreach (array_slice($sources, 0, 30, true) as $source => $count) {
            $source_rows[] = ['source' => (string) $source, 'visits' => $count];
        }

        return [
            'type' => 'behavior_day',
            'date' => $day->format('Y-m-d'),
            'dau' => count($users),
            'visits' => count($visits),
            'pageviews' => $pageviews,
            'mobile' => $mobile,
            'pages' => $page_rows,
            'flows' => $flow_rows,
            'paths' => $path_rows,
            'sources' => $source_rows,
            'hours' => $hours,
        ];
    }

    /**
     * Open help tickets, plus the ones fixed in the last 14 days (status diperbaiki).
     *
     * @return list<array<string, mixed>>
     */
    private function tickets(): array
    {
        $severity = [
            SupportTicketCategory::Bug->value => 'tinggi', SupportTicketCategory::Error->value => 'tinggi', SupportTicketCategory::Account->value => 'tinggi',
            SupportTicketCategory::Ai->value => 'sedang', SupportTicketCategory::Scholarship->value => 'sedang', SupportTicketCategory::Confusing->value => 'sedang',
            SupportTicketCategory::Learning->value => 'sedang',
        ];

        $tickets = SupportTicket::query()
            ->where(fn (Builder $query) => $query
                ->whereIn('status', [SupportTicketStatus::New, SupportTicketStatus::InProgress])
                ->orWhere(fn (Builder $inner) => $inner->whereIn('status', [SupportTicketStatus::Resolved, SupportTicketStatus::Closed])->where('updated_at', '>=', now()->subDays(14))))
            ->latest('id')
            ->limit(200)
            ->get();

        // Feedback T2: a report repeated by other mentees is one item with a higher count.
        $repeats = $tickets->whereNotNull('duplicate_of_id')->countBy('duplicate_of_id');
        $listed = $tickets->pluck('id')->flip();
        $proof = ['terbukti' => 'Terbukti: ', 'pola' => 'Banyak mentee: ', 'diteruskan' => 'Diteruskan ke AI riset: ', 'ragu' => 'Kurang jelas: '];

        return array_values($tickets
            ->reject(fn (SupportTicket $ticket): bool => $ticket->duplicate_of_id !== null && $listed->has($ticket->duplicate_of_id))
            ->map(fn (SupportTicket $ticket): array => [
                'id' => 'ticket-'.$ticket->id,
                'kind' => 'keluhan',
                'source' => 'Laporan mentee',
                'category' => $ticket->category->getLabel(),
                'title' => $this->redact(filled($ticket->triage_summary) ? $ticket->triage_summary : $ticket->subject, 150),
                'detail' => $this->redact(($proof[$ticket->verification] ?? '').(filled($ticket->verification_note) ? $ticket->verification_note.' ' : '').$ticket->description, 500),
                'count' => 1 + (int) ($repeats[$ticket->id] ?? 0),
                'status' => match ($ticket->status) {
                    SupportTicketStatus::New => 'baru',
                    SupportTicketStatus::InProgress => 'dikerjakan',
                    default => 'diperbaiki',
                },
                'severity' => in_array($ticket->triage_severity, ['tinggi', 'sedang', 'rendah'], true) ? $ticket->triage_severity : ($severity[$ticket->category->value] ?? 'rendah'),
                'page' => $ticket->page_url === null ? '' : $this->normalise((string) (parse_url($ticket->page_url, PHP_URL_PATH) ?: '')),
                'at' => $this->iso($ticket->created_at),
                'link' => $this->adminLink('support-tickets'),
            ])->all());
    }

    /**
     * Undecided reports of wrong scholarship info, grouped per scholarship and field.
     *
     * @return list<array<string, mixed>>
     */
    private function infoReports(): array
    {
        $groups = ScholarshipInfoReport::query()
            ->with('scholarship:id,scholarship_name')
            ->whereIn('status', [ReportStatus::New, ReportStatus::InReview])
            ->latest('id')
            ->limit(500)
            ->get()
            ->groupBy(fn (ScholarshipInfoReport $report): string => $report->scholarship_id.'-'.$report->field->value);

        $items = [];

        foreach ($groups as $key => $reports) {
            /** @var ScholarshipInfoReport $latest */
            $latest = $reports->first();
            $items[] = [
                'id' => 'report-'.$key,
                'kind' => 'keluhan',
                'source' => 'Aduan info beasiswa',
                'category' => $latest->field->getLabel(),
                'title' => mb_substr($latest->field->getLabel().' '.$latest->scholarship->scholarship_name.' dilaporkan salah', 0, 150),
                'detail' => 'Usulan mentee: '.$this->redact($latest->suggested_value, 300),
                'count' => $reports->count(),
                'status' => $reports->contains(fn (ScholarshipInfoReport $report): bool => $report->status === ReportStatus::InReview) ? 'dikerjakan' : 'baru',
                'severity' => $reports->count() >= 2 ? 'tinggi' : 'sedang',
                'page' => '/scholarships/{id}',
                'at' => $this->iso($latest->created_at),
                'link' => $this->adminLink('scholarship-info-reports'),
            ];
        }

        return $items;
    }

    /**
     * Live Mentor sessions rated "kurang" in the last 30 days, one item per complaint tag.
     *
     * @return list<array<string, mixed>>
     */
    private function mentorComplaints(): array
    {
        $tags = [];
        $latest = [];

        foreach (LiveMentorFeedback::query()->where('rating', 'kurang')->where('created_at', '>=', now()->subDays(30))->get(['tags', 'created_at']) as $feedback) {
            foreach ($feedback->tags ?: ['lainnya'] as $tag) {
                if (in_array($tag, self::POSITIVE_TAGS, true)) {
                    continue;
                }

                $tags[$tag] = ($tags[$tag] ?? 0) + 1;
                $latest[$tag] = $feedback->created_at;
            }
        }

        $items = [];

        foreach ($tags as $tag => $count) {
            $label = (string) config("live_mentor.feedback_tags.{$tag}.label", 'Kurang membantu');
            $items[] = [
                'id' => 'mentor-tag-'.$tag, 'kind' => 'keluhan', 'source' => 'Masukan Live Mentor', 'category' => $label,
                'title' => 'Jawaban Live Mentor: '.mb_strtolower($label),
                'detail' => $count.' sesi ditandai "'.$label.'" dalam 30 hari.',
                'count' => $count, 'status' => 'baru', 'severity' => $count >= 10 ? 'tinggi' : ($count >= 3 ? 'sedang' : 'rendah'),
                'page' => '', 'at' => $this->iso($latest[$tag] ?? null), 'link' => '',
            ];
        }

        return $items;
    }

    /**
     * Low (1-2) match ratings in the last 30 days, per context.
     *
     * @return list<array<string, mixed>>
     */
    private function matchComplaints(): array
    {
        $items = [];
        $rows = MatchFeedback::query()->where('rating', '<=', 2)->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('context, COUNT(*) as total, MAX(created_at) as latest')->groupBy('context')->toBase()->get();

        foreach ($rows as $row) {
            $count = (int) $row->total;
            $items[] = [
                'id' => 'match-low-'.$row->context, 'kind' => 'keluhan', 'source' => 'Rating kecocokan', 'category' => 'Rekomendasi',
                'title' => $row->context === 'beasiswa' ? 'Hasil kecocokan beasiswa dinilai kurang cocok' : 'Rekomendasi beasiswa dinilai kurang cocok',
                'detail' => $count.' penilaian 1-2 bintang dalam 30 hari.',
                'count' => $count, 'status' => 'baru', 'severity' => $count >= 10 ? 'tinggi' : 'sedang',
                'page' => '/scholarships', 'at' => $this->iso($row->latest), 'link' => '',
            ];
        }

        return $items;
    }

    /**
     * Daftar steps mentees marked "Bingung" in the last 14 days (Feedback T1, revisi 2026-12-08), one item per step.
     *
     * @return list<array<string, mixed>>
     */
    private function stepConfusion(): array
    {
        $items = [];

        foreach (app(StepFeedbackServiceInterface::class)->confusingSteps(14) as $step) {
            $items[] = [
                'id' => 'step-confused-'.$step['step'], 'kind' => 'keluhan', 'source' => 'Langkah membingungkan', 'category' => 'Daftar',
                'title' => 'Langkah "'.$step['title'].'" dinilai membingungkan',
                'detail' => $step['confused'].' mentee bingung, '.$step['clear'].' bilang jelas (14 hari).',
                'count' => $step['confused'], 'status' => 'baru', 'severity' => $step['confused'] >= 3 ? 'tinggi' : 'sedang',
                'page' => '/dashboard', 'at' => $this->iso($step['last_at']), 'link' => '',
            ];
        }

        return $items;
    }

    /**
     * Live Mentor questions that failed (Diamond refunded) in the last 7 days.
     *
     * @return list<array<string, mixed>>
     */
    private function mentorFailures(): array
    {
        $failed = LiveMentorMessage::query()->where('status', 'failed')->where('created_at', '>=', now()->subDays(7));
        $count = (clone $failed)->count();

        if ($count === 0) {
            return [];
        }

        return [[
            'id' => 'mentor-failed', 'kind' => 'keluhan', 'source' => 'Sistem', 'category' => 'AI gagal',
            'title' => 'Live Mentor gagal menjawab (Diamond dikembalikan)', 'detail' => $count.' pertanyaan gagal dalam 7 hari terakhir.',
            'count' => $count, 'status' => 'baru', 'severity' => $count >= 20 ? 'tinggi' : ($count >= 5 ? 'sedang' : 'rendah'),
            'page' => '', 'at' => $this->iso($failed->max('created_at')), 'link' => '',
        ]];
    }

    /**
     * What mentees ask Live Mentor about most (page kinds, last 30 days).
     *
     * @return list<array<string, mixed>>
     */
    private function mentorTopics(): array
    {
        $rows = LiveMentorMessage::query()->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('context_type, COUNT(*) as total, MAX(created_at) as latest')->groupBy('context_type')
            ->orderByDesc('total')->limit(6)->toBase()->get();
        $top = (int) ($rows->first()->total ?? 0);
        $items = [];

        foreach ($rows as $row) {
            $label = self::MENTOR_TOPICS[(string) $row->context_type] ?? (string) $row->context_type;
            $count = (int) $row->total;
            $items[] = [
                'id' => 'mentor-topic-'.$row->context_type, 'kind' => 'kebutuhan', 'source' => 'Pertanyaan Live Mentor', 'category' => $label,
                'title' => 'Banyak bertanya soal '.mb_strtolower($label), 'detail' => $count.' pertanyaan ke Live Mentor dalam 30 hari.',
                'count' => $count, 'status' => 'baru', 'severity' => $count === $top ? 'tinggi' : 'sedang',
                'page' => '', 'at' => $this->iso($row->latest), 'link' => '',
            ];
        }

        return $items;
    }

    /**
     * Mentees who opened a payment in the last 30 days and have not paid since.
     *
     * @return list<array<string, mixed>>
     */
    private function unpaidCheckouts(): array
    {
        $count = Order::query()
            ->where('created_at', '>=', now()->subDays(30))
            ->where('status', '!=', OrderStatus::Paid)
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')->from('orders as paid')
                    ->whereColumn('paid.user_id', 'orders.user_id')
                    ->where('paid.status', OrderStatus::Paid->value)
                    ->whereColumn('paid.created_at', '>=', 'orders.created_at');
            })
            ->distinct()
            ->count('user_id');

        if ($count === 0) {
            return [];
        }

        return [[
            'id' => 'checkout-unpaid', 'kind' => 'kebutuhan', 'source' => 'Checkout belum bayar', 'category' => 'Pembayaran',
            'title' => 'Mau beli tapi belum menyelesaikan pembayaran', 'detail' => $count.' mentee membuka pembayaran dalam 30 hari tanpa menyelesaikannya.',
            'count' => $count, 'status' => 'baru', 'severity' => $count >= 10 ? 'tinggi' : 'sedang',
            'page' => '/premium', 'at' => $this->iso(now()), 'link' => $this->adminLink('perilaku-pengguna'),
        ]];
    }

    /**
     * Pending Tukar Diamond requests (events, coaching), per item.
     *
     * @return list<array<string, mixed>>
     */
    private function redemptionRequests(): array
    {
        $rows = DiamondRedemption::query()->where('status', 'pending')
            ->selectRaw('item, COUNT(*) as total, MAX(created_at) as latest')->groupBy('item')->toBase()->get();
        $items = [];

        foreach ($rows as $row) {
            $label = (string) config('coins.shop.'.$row->item.'.label', (string) $row->item);
            $count = (int) $row->total;
            $items[] = [
                'id' => 'redeem-'.$row->item, 'kind' => 'kebutuhan', 'source' => 'Tukar Diamond', 'category' => $label,
                'title' => 'Minta '.mb_strtolower($label), 'detail' => $count.' permintaan menunggu ditangani tim.',
                'count' => $count, 'status' => 'baru', 'severity' => 'sedang',
                'page' => '/diamond', 'at' => $this->iso($row->latest), 'link' => $this->adminLink('diamond-redemptions'),
            ];
        }

        return $items;
    }

    /**
     * The five scholarships picked by the most mentees: where materials and examples matter most.
     *
     * @return list<array<string, mixed>>
     */
    private function popularScholarships(): array
    {
        $rows = ScholarshipApplication::query()->selectRaw('scholarship_id, COUNT(*) as total, MAX(created_at) as latest')
            ->groupBy('scholarship_id')->orderByDesc('total')->limit(5)->toBase()->get();
        $names = Scholarship::query()->whereIn('id', $rows->pluck('scholarship_id'))->pluck('scholarship_name', 'id');
        $items = [];

        foreach ($rows as $row) {
            $count = (int) $row->total;
            $items[] = [
                'id' => 'pick-'.$row->scholarship_id, 'kind' => 'kebutuhan', 'source' => 'Pilihan beasiswa', 'category' => 'Beasiswa',
                'title' => mb_substr('Paling banyak dipilih: '.($names[$row->scholarship_id] ?? 'beasiswa'), 0, 150),
                'detail' => $count.' mentee mencentang beasiswa ini; materi, contoh berkas, dan info syaratnya perlu paling lengkap.',
                'count' => $count, 'status' => 'baru', 'severity' => 'sedang',
                'page' => '/scholarships/{id}', 'at' => $this->iso($row->latest), 'link' => '',
            ];
        }

        return $items;
    }

    /**
     * Strip email addresses, phone numbers and links from mentee text, then shorten it.
     */
    private function redact(?string $text, int $limit): string
    {
        return TextRedactor::redact($text, $limit);
    }

    /**
     * Group pages of the same kind: numeric and long id segments become {id}.
     */
    private function normalise(string $path): string
    {
        return self::normalisePath($path);
    }

    /**
     * Group pages of the same kind (shared with the CEO dashboard): numeric and long id segments become {id}.
     *
     * @param  string  $path  A URL path.
     * @return string The grouped path, at most 120 characters.
     */
    public static function normalisePath(string $path): string
    {
        $path = '/'.ltrim($path, '/');
        $segments = array_map(
            fn (string $segment): string => preg_match('/^(\d+|[0-9a-f-]{20,}|[A-Za-z0-9]{24,})$/', $segment) === 1 ? '{id}' : $segment,
            explode('/', $path),
        );

        return mb_substr(implode('/', $segments), 0, 120);
    }

    /**
     * Absolute https link into the Filament admin, or empty when the app URL is not https.
     */
    private function adminLink(string $slug): string
    {
        $base = rtrim((string) config('app.url'), '/');

        return str_starts_with($base, 'https://') ? $base.'/admin/'.$slug : '';
    }

    /**
     * ISO 8601 timestamp, or empty.
     */
    private function iso(mixed $moment): string
    {
        if ($moment === null || $moment === '') {
            return '';
        }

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
}
