<?php

namespace App\Services;

use App\Contracts\IssueDrillServiceInterface;
use App\Enums\OrderStatus;
use App\Enums\ReportedField;
use App\Enums\ReportStatus;
use App\Models\DiamondRedemption;
use App\Models\LiveMentorFeedback;
use App\Models\LiveMentorMessage;
use App\Models\MatchFeedback;
use App\Models\Order;
use App\Models\PageView;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipInfoReport;
use App\Models\StepFeedback;
use App\Models\SupportTicket;
use App\Models\User;
use App\Support\TextRedactor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Builds the drill-down of one "Keluhan & kebutuhan" item (revisi 2026-12-10): facts, a breakdown the admin clicks to
 * filter the rows, a funnel for journey items (a popular scholarship, unpaid checkouts) with the biggest drop marked
 * as the bottleneck, the reporter's last pages before a ticket, and the rows with the mentee behind each one. Mentee
 * free text is passed through TextRedactor (no emails, phone numbers or links); names stay, the reader is the Super
 * Admin who can open the mentee's Jejak page anyway.
 *
 * @phpstan-type Drill array{title: string, summary: string, facts: list<array{label: string, value: string}>, group_label: string, groups: list<array{key: string, label: string, count: int, pct: int}>, funnel: list<array{label: string, count: int, pct: int, drop: int, key: string}>, trail: list<array{at: string, label: string, seconds: int|null}>, rows: list<array{group: string, at: string, user_id: int|null, who: string, text: string, meta: string}>}
 */
class IssueDrillService implements IssueDrillServiceInterface
{
    private const TIMEZONE = 'Asia/Jakarta';

    /**
     * Most rows sent to the browser per item.
     */
    private const MAX_ROWS = 150;

    /**
     * {@inheritDoc}
     */
    public function drill(string $id): ?array
    {
        return match (true) {
            preg_match('/^ticket-(\d+)$/', $id, $m) === 1 => $this->ticket((int) $m[1]),
            preg_match('/^report-(\d+)-([a-z_]+)$/', $id, $m) === 1 => $this->infoReport((int) $m[1], $m[2]),
            preg_match('/^mentor-tag-([a-z_]+)$/', $id, $m) === 1 => $this->mentorTag($m[1]),
            preg_match('/^match-low-([a-z_]+)$/', $id, $m) === 1 => $this->matchLow($m[1]),
            preg_match('/^step-confused-([a-z0-9_]+)$/', $id, $m) === 1 => $this->stepConfused($m[1]),
            preg_match('/^mentor-topic-([a-z_]+)$/', $id, $m) === 1 => $this->mentorTopic($m[1], 30, false),
            $id === 'mentor-failed' => $this->mentorTopic(null, 7, true),
            $id === 'checkout-unpaid' => $this->unpaidCheckouts(),
            preg_match('/^redeem-([a-z0-9_]+)$/', $id, $m) === 1 => $this->redemptions($m[1]),
            preg_match('/^pick-(\d+)$/', $id, $m) === 1 => $this->scholarshipFunnel((int) $m[1]),
            default => null,
        };
    }

    /**
     * One ticket with its repeats, the automatic checks, and where the reporter was just before.
     *
     * @return Drill|null
     */
    private function ticket(int $id): ?array
    {
        $ticket = SupportTicket::query()->find($id);

        if (! $ticket instanceof SupportTicket) {
            return null;
        }

        $all = collect([$ticket])->merge(SupportTicket::query()->where('duplicate_of_id', $ticket->id)->latest('id')->limit(self::MAX_ROWS)->get());
        $names = $this->names($all->pluck('user_id')->filter()->all());
        $evidence = $ticket->evidence ?? [];
        $pages = $all->groupBy(fn (SupportTicket $row): string => $this->pageLabel((string) (parse_url((string) $row->page_url, PHP_URL_PATH) ?: '')));

        $facts = array_values(array_filter([
            ['label' => 'Kategori', 'value' => $ticket->category->getLabel()],
            ['label' => 'Status', 'value' => $ticket->status->getLabel()],
            ['label' => 'Pelapor', 'value' => $all->pluck('user_id')->filter()->unique()->count().' mentee'],
            ['label' => 'Bukti otomatis', 'value' => trim(($ticket->verification ?? 'belum').' '.($ticket->verification_note ?? ''))],
            ! empty($evidence['step']) ? ['label' => 'Langkah', 'value' => (string) config('journey.path.'.$evidence['step'].'.title', $evidence['step'])] : null,
            ! empty($evidence['errors']) ? ['label' => 'Error di browser', 'value' => TextRedactor::redact(implode(' | ', array_slice($evidence['errors'], 0, 3)), 300)] : null,
            ! empty($evidence['failed']) ? ['label' => 'Request gagal', 'value' => TextRedactor::redact(implode(' | ', array_slice($evidence['failed'], 0, 3)), 300)] : null,
            $ticket->agent_status !== null ? ['label' => 'Agent malam', 'value' => trim($ticket->agent_status.' '.($ticket->agent_ref ?? ''))] : null,
            ['label' => 'Balasan', 'value' => $ticket->reply === null ? 'Belum dibalas' : ($ticket->reply_source === 'admin' ? 'Dibalas tim' : 'Dibalas AI')],
            ['label' => 'Browser', 'value' => $this->device((string) $ticket->user_agent)],
        ]));

        return [
            'title' => TextRedactor::redact(filled($ticket->triage_summary) ? $ticket->triage_summary : $ticket->subject, 160),
            'summary' => $all->count() > 1
                ? $all->count().' laporan soal hal yang sama, paling banyak dari halaman '.$pages->sortByDesc(fn (Collection $rows): int => $rows->count())->keys()->first().'.'
                : 'Satu laporan. Lihat jejak pelapor sebelum melapor di bawah untuk menemukan titik macetnya.',
            'facts' => $facts,
            'group_label' => 'Per halaman',
            'groups' => $this->groups($pages->map(fn (Collection $rows): int => $rows->count())->all()),
            'funnel' => [],
            'trail' => $this->trail($ticket->user_id, $ticket->created_at),
            'rows' => array_values($all->map(fn (SupportTicket $row): array => [
                'group' => $this->pageLabel((string) (parse_url((string) $row->page_url, PHP_URL_PATH) ?: '')),
                'at' => $this->when($row->created_at),
                'user_id' => $row->user_id,
                'who' => $names[$row->user_id] ?? 'Akun terhapus',
                'text' => TextRedactor::redact($row->description, 600),
                'meta' => $row->subject,
            ])->all()),
        ];
    }

    /**
     * Open reports of one scholarship field, grouped by what the mentees suggest.
     *
     * @return Drill|null
     */
    private function infoReport(int $scholarship_id, string $field): ?array
    {
        $scholarship = Scholarship::query()->find($scholarship_id);
        $field_enum = ReportedField::tryFrom($field);

        if (! $scholarship instanceof Scholarship || $field_enum === null) {
            return null;
        }

        $reports = ScholarshipInfoReport::query()->where('scholarship_id', $scholarship_id)->where('field', $field)
            ->whereIn('status', [ReportStatus::New, ReportStatus::InReview])->latest('id')->limit(self::MAX_ROWS)->get();
        $names = $this->names($reports->pluck('user_id')->filter()->all());
        $suggestions = $reports->groupBy(fn (ScholarshipInfoReport $report): string => mb_strtolower(trim(TextRedactor::redact($report->suggested_value, 80))));
        $top = $suggestions->sortByDesc(fn (Collection $rows): int => $rows->count())->keys()->first();
        $current = $field_enum === ReportedField::Other || $field_enum === ReportedField::Requirements ? null : $scholarship->getAttribute($field);

        return [
            'title' => $field_enum->getLabel().' '.$scholarship->scholarship_name.' dilaporkan salah',
            'summary' => $top !== null && ($suggestions[$top] ?? collect())->count() >= 2
                ? ($suggestions[$top] ?? collect())->count().' mentee mengusulkan hal yang sama: "'.$top.'". Cocokkan dengan situs resmi lalu perbaiki.'
                : 'Usulan mentee belum seragam. Cek situs resmi dulu sebelum mengubah data.',
            'facts' => [
                ['label' => 'Beasiswa', 'value' => (string) $scholarship->scholarship_name],
                ['label' => 'Bagian', 'value' => $field_enum->getLabel()],
                ['label' => 'Data sekarang', 'value' => $current === null ? '-' : ($current instanceof \DateTimeInterface ? CarbonImmutable::instance($current)->settings(['locale' => 'id'])->translatedFormat('j M Y') : TextRedactor::redact(is_scalar($current) ? (string) $current : '', 120))],
                ['label' => 'Sudah dibaca AI riset', 'value' => $reports->whereNotNull('ai_read_at')->count().' dari '.$reports->count()],
                ['label' => 'Diteruskan ke tim', 'value' => (string) $reports->whereNotNull('escalated_at')->count()],
            ],
            'group_label' => 'Usulan mentee',
            'groups' => $this->groups($suggestions->map(fn (Collection $rows): int => $rows->count())->all()),
            'funnel' => [],
            'trail' => [],
            'rows' => array_values($reports->map(fn (ScholarshipInfoReport $report): array => [
                'group' => mb_strtolower(trim(TextRedactor::redact($report->suggested_value, 80))),
                'at' => $this->when($report->created_at),
                'user_id' => $report->user_id,
                'who' => $names[$report->user_id] ?? 'Akun terhapus',
                'text' => TextRedactor::redact($report->suggested_value, 400),
                'meta' => trim(TextRedactor::redact($report->note, 200).($report->source_url !== null ? ' · ada tautan bukti' : '')),
            ])->all()),
        ];
    }

    /**
     * Live Mentor sessions rated "kurang" with one tag in the last 30 days, per page kind.
     *
     * @return Drill|null
     */
    private function mentorTag(string $tag): ?array
    {
        $feedback = LiveMentorFeedback::query()->where('rating', 'kurang')->where('created_at', '>=', now()->subDays(30))->latest('id')->get()
            ->filter(fn (LiveMentorFeedback $row): bool => in_array($tag, $row->tags ?: ['lainnya'], true))->values();

        if ($feedback->isEmpty()) {
            return null;
        }

        $label = (string) config("live_mentor.feedback_tags.{$tag}.label", 'Kurang membantu');
        $names = $this->names($feedback->pluck('user_id')->all());
        $contexts = $feedback->groupBy(fn (LiveMentorFeedback $row): string => SkularDashboardReports::MENTOR_TOPICS[(string) $row->context_type] ?? 'Umum');
        $top = $contexts->sortByDesc(fn (Collection $rows): int => $rows->count())->keys()->first();

        return [
            'title' => 'Jawaban Live Mentor: '.mb_strtolower($label),
            'summary' => 'Paling banyak terjadi saat mentee bertanya di '.mb_strtolower((string) $top).' ('.($contexts[$top] ?? collect())->count().' dari '.$feedback->count().' sesi). Baca catatan mereka di bawah.',
            'facts' => [
                ['label' => 'Sesi dinilai kurang', 'value' => (string) $feedback->count()],
                ['label' => 'Mentee', 'value' => (string) $feedback->pluck('user_id')->unique()->count()],
                ['label' => 'Rata-rata jawaban per sesi', 'value' => number_format((float) $feedback->avg('answers_count'), 1, ',', '.')],
                ['label' => 'Dengan catatan', 'value' => (string) $feedback->filter(fn (LiveMentorFeedback $row): bool => filled($row->note))->count()],
            ],
            'group_label' => 'Ditanya di',
            'groups' => $this->groups($contexts->map(fn (Collection $rows): int => $rows->count())->all()),
            'funnel' => [],
            'trail' => [],
            'rows' => array_values($feedback->take(self::MAX_ROWS)->map(fn (LiveMentorFeedback $row): array => [
                'group' => SkularDashboardReports::MENTOR_TOPICS[(string) $row->context_type] ?? 'Umum',
                'at' => $this->when($row->created_at),
                'user_id' => $row->user_id,
                'who' => $names[$row->user_id] ?? 'Akun terhapus',
                'text' => filled($row->note) ? TextRedactor::redact($row->note, 400) : '(tanpa catatan)',
                'meta' => $row->answers_count.' jawaban · '.collect($row->tags ?: [])->map(fn (string $key): string => (string) config("live_mentor.feedback_tags.{$key}.label", $key))->implode(', '),
            ])->all()),
        ];
    }

    /**
     * Low match ratings: per scholarship (beasiswa) or per target level of the mentee (rekomendasi), with each
     * mentee's profile so a mismatch in the matching rules stands out.
     *
     * @return Drill|null
     */
    private function matchLow(string $context): ?array
    {
        $ratings = MatchFeedback::query()->where('context', $context)->where('rating', '<=', 2)->where('created_at', '>=', now()->subDays(30))
            ->latest('id')->limit(self::MAX_ROWS)->get();

        if ($ratings->isEmpty()) {
            return null;
        }

        $users = User::query()->whereIn('id', $ratings->pluck('user_id')->unique())->get()->keyBy('id');
        $scholarships = Scholarship::query()->whereIn('id', $ratings->pluck('scholarship_id')->filter()->unique())->pluck('scholarship_name', 'id');
        $group = function (MatchFeedback $row) use ($context, $users, $scholarships): string {
            if ($context === 'beasiswa') {
                return (string) ($scholarships[$row->scholarship_id] ?? 'Beasiswa lain');
            }

            $user = $users->get($row->user_id);

            return 'Tujuan '.($user instanceof User && $user->desired_level !== null ? $user->desired_level->getLabel() : 'belum diisi');
        };
        $groups = $ratings->groupBy($group);
        $top = $groups->sortByDesc(fn (Collection $rows): int => $rows->count())->keys()->first();

        return [
            'title' => $context === 'beasiswa' ? 'Hasil kecocokan beasiswa dinilai kurang cocok' : 'Rekomendasi beasiswa dinilai kurang cocok',
            'summary' => 'Paling banyak di '.$top.' ('.($groups[$top] ?? collect())->count().' dari '.$ratings->count().'). Bandingkan profil mentee di bawah dengan syarat beasiswanya.',
            'facts' => [
                ['label' => 'Penilaian 1-2 bintang', 'value' => (string) $ratings->count()],
                ['label' => 'Rata-rata', 'value' => number_format((float) $ratings->avg('rating'), 1, ',', '.').' ★'],
                ['label' => 'Mentee', 'value' => (string) $ratings->pluck('user_id')->unique()->count()],
            ],
            'group_label' => $context === 'beasiswa' ? 'Per beasiswa' : 'Per tujuan jenjang',
            'groups' => $this->groups($groups->map(fn (Collection $rows): int => $rows->count())->all()),
            'funnel' => [],
            'trail' => [],
            'rows' => array_values($ratings->map(function (MatchFeedback $row) use ($users, $scholarships, $group): array {
                $user = $users->get($row->user_id);

                return [
                    'group' => $group($row),
                    'at' => $this->when($row->created_at),
                    'user_id' => $row->user_id,
                    'who' => $user instanceof User ? (string) $user->name : 'Akun terhapus',
                    'text' => str_repeat('★', $row->rating).str_repeat('☆', 5 - $row->rating).($row->scholarship_id !== null ? ' · '.($scholarships[$row->scholarship_id] ?? '') : ''),
                    'meta' => $user instanceof User ? $this->profileLine($user) : '',
                ];
            })->all()),
        ];
    }

    /**
     * Mentees who marked one Daftar step "Bingung" in 14 days: per scholarship, and how far each got afterwards.
     *
     * @return Drill|null
     */
    private function stepConfused(string $step): ?array
    {
        $rows = StepFeedback::query()->where('step_key', $step)->where('updated_at', '>=', now()->subDays(14))
            ->with('application.scholarship')->latest('updated_at')->get();
        $confused = $rows->where('verdict', 'confused')->values();

        if ($confused->isEmpty()) {
            return null;
        }

        $title = (string) config("journey.path.{$step}.title", $step);
        $names = $this->names($confused->pluck('user_id')->all());
        $scholarship = fn (StepFeedback $row): string => (string) ($row->application?->scholarship->scholarship_name ?? 'Beasiswa lain');
        $groups = $confused->groupBy($scholarship);
        $top = $groups->sortByDesc(fn (Collection $items): int => $items->count())->keys()->first();
        $stuck = $confused->filter(fn (StepFeedback $row): bool => $row->application->submitted_at === null && $row->application->exported_at === null)->count();

        return [
            'title' => 'Langkah "'.$title.'" dinilai membingungkan',
            'summary' => $confused->count().' mentee bingung, '.$rows->where('verdict', 'clear')->count().' bilang jelas. Paling banyak di '.$top.'; '.$stuck.' dari mereka belum sampai Paket Daftar.',
            'facts' => [
                ['label' => 'Bingung', 'value' => (string) $confused->count()],
                ['label' => 'Jelas', 'value' => (string) $rows->where('verdict', 'clear')->count()],
                ['label' => 'Bingung lalu macet', 'value' => $stuck.' mentee'],
            ],
            'group_label' => 'Per beasiswa',
            'groups' => $this->groups($groups->map(fn (Collection $items): int => $items->count())->all()),
            'funnel' => [],
            'trail' => [],
            'rows' => array_values($confused->take(self::MAX_ROWS)->map(fn (StepFeedback $row): array => [
                'group' => $scholarship($row),
                'at' => $this->when($row->updated_at),
                'user_id' => $row->user_id,
                'who' => $names[$row->user_id] ?? 'Akun terhapus',
                'text' => $scholarship($row),
                'meta' => 'Sampai: '.$this->stage($row->application),
            ])->all()),
        ];
    }

    /**
     * Live Mentor questions of one page kind (or the failed ones): what exactly was open on screen.
     *
     * @return Drill|null
     */
    private function mentorTopic(?string $context, int $days, bool $failed_only): ?array
    {
        $messages = LiveMentorMessage::query()->where('created_at', '>=', now()->subDays($days))
            ->when($context !== null, fn ($query) => $query->where('context_type', $context))
            ->when($failed_only, fn ($query) => $query->where('status', 'failed'))
            ->latest('id')->limit(1000)->get();

        if ($messages->isEmpty()) {
            return null;
        }

        $names = $this->names($messages->pluck('user_id')->all());
        $ref = fn (LiveMentorMessage $row): string => $failed_only
            ? (SkularDashboardReports::MENTOR_TOPICS[$row->context_type] ?? $row->context_type)
            : (filled($row->context_ref) ? (string) $row->context_ref : (filled($row->template_key) ? 'Saran: '.$row->template_key : 'Pertanyaan bebas'));
        $groups = $messages->groupBy($ref);
        $top = $groups->sortByDesc(fn (Collection $rows): int => $rows->count())->keys()->first();
        $failed = $messages->where('status', 'failed')->count();
        $latency = $messages->whereNotNull('latency_ms')->avg('latency_ms');

        return [
            'title' => $failed_only ? 'Live Mentor gagal menjawab' : 'Pertanyaan Live Mentor: '.(SkularDashboardReports::MENTOR_TOPICS[(string) $context] ?? $context),
            'summary' => 'Paling sering: '.$top.' ('.($groups[$top] ?? collect())->count().' dari '.$messages->count().').'.($failed > 0 && ! $failed_only ? ' '.$failed.' gagal dijawab.' : ''),
            'facts' => [
                ['label' => 'Pertanyaan', 'value' => (string) $messages->count()],
                ['label' => 'Mentee', 'value' => (string) $messages->pluck('user_id')->unique()->count()],
                ['label' => 'Gagal', 'value' => $failed.' ('.(int) round($failed / max(1, $messages->count()) * 100).'%)'],
                ['label' => 'Waktu jawab rata-rata', 'value' => $latency === null ? '-' : number_format((float) $latency / 1000, 1, ',', '.').' dtk'],
                ['label' => 'Pakai profil', 'value' => (int) round($messages->where('used_profile', true)->count() / max(1, $messages->count()) * 100).'%'],
            ],
            'group_label' => $failed_only ? 'Per halaman' : 'Yang sedang dibuka',
            'groups' => array_slice($this->groups($groups->map(fn (Collection $rows): int => $rows->count())->all()), 0, 20),
            'funnel' => [],
            'trail' => [],
            'rows' => array_values($messages->take(self::MAX_ROWS)->map(fn (LiveMentorMessage $row): array => [
                'group' => $ref($row),
                'at' => $this->when($row->created_at),
                'user_id' => $row->user_id,
                'who' => $names[$row->user_id] ?? 'Akun terhapus',
                'text' => $ref($row),
                'meta' => match ($row->status) {
                    'failed' => 'gagal, Diamond kembali',
                    'answered' => 'terjawab'.($row->latency_ms !== null ? ' · '.number_format($row->latency_ms / 1000, 1, ',', '.').' dtk' : ''),
                    default => 'menunggu',
                }.' · '.$row->question_chars.' huruf',
            ])->all()),
        ];
    }

    /**
     * Mentees who opened a payment in 30 days without paying: per product, where they stopped (pending, expired,
     * failed) and whether they came back to the Toko.
     *
     * @return Drill|null
     */
    private function unpaidCheckouts(): ?array
    {
        $orders = Order::query()->with('product:id,name')
            ->where('created_at', '>=', now()->subDays(30))->where('status', '!=', OrderStatus::Paid)
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')->from('orders as paid')
                    ->whereColumn('paid.user_id', 'orders.user_id')
                    ->where('paid.status', OrderStatus::Paid->value)
                    ->whereColumn('paid.created_at', '>=', 'orders.created_at');
            })
            ->latest('id')->get()->unique('user_id')->values();

        if ($orders->isEmpty()) {
            return null;
        }

        $names = $this->names($orders->pluck('user_id')->all());
        $ids = $orders->pluck('user_id')->all();
        $toko = PageView::query()->whereIn('user_id', $ids)->where('path', 'like', '/premium%')->where('viewed_at', '>=', now()->subDays(30))
            ->selectRaw('user_id, count(*) as total')->groupBy('user_id')->pluck('total', 'user_id');
        $last_seen = PageView::query()->whereIn('user_id', $ids)->selectRaw('user_id, max(viewed_at) as last_at')->groupBy('user_id')->pluck('last_at', 'user_id');
        $by_status = $orders->groupBy(fn (Order $order): string => $order->status->getLabel());
        $top = $by_status->sortByDesc(fn (Collection $rows): int => $rows->count())->keys()->first();
        $with_discount = $orders->filter(fn (Order $order): bool => $order->discount_amount > 0)->count();
        $by_product = $orders->groupBy(fn (Order $order): string => (string) ($order->product->name ?? 'Produk'));

        return [
            'title' => 'Mau beli tapi belum menyelesaikan pembayaran',
            'summary' => 'Paling banyak berhenti di status "'.$top.'" ('.($by_status[$top] ?? collect())->count().' dari '.$orders->count().' mentee). '.$with_discount.' di antaranya sudah dapat diskon.',
            'facts' => [
                ['label' => 'Mentee', 'value' => (string) $orders->count()],
                ['label' => 'Nilai tertahan', 'value' => 'Rp'.number_format((int) $orders->sum(fn (Order $order): int => max(0, $order->amount - $order->discount_amount)), 0, ',', '.')],
                ['label' => 'Pakai diskon', 'value' => (string) $with_discount],
                ['label' => 'Produk terbanyak', 'value' => (string) $by_product->sortByDesc(fn (Collection $rows): int => $rows->count())->keys()->first()],
                ['label' => 'Metode terakhir', 'value' => (string) ($orders->pluck('payment_type')->filter()->countBy()->sortDesc()->keys()->first() ?? 'belum memilih')],
            ],
            'group_label' => 'Berhenti di',
            'groups' => $this->groups($by_status->map(fn (Collection $rows): int => $rows->count())->all()),
            'funnel' => [],
            'trail' => [],
            'rows' => array_values($orders->take(self::MAX_ROWS)->map(fn (Order $order): array => [
                'group' => $order->status->getLabel(),
                'at' => $this->when($order->created_at),
                'user_id' => $order->user_id,
                'who' => $names[$order->user_id] ?? 'Akun terhapus',
                'text' => ($order->product->name ?? 'Produk').' · Rp'.number_format(max(0, $order->amount - $order->discount_amount), 0, ',', '.').($order->discount_amount > 0 ? ' (diskon Rp'.number_format($order->discount_amount, 0, ',', '.').')' : ''),
                'meta' => trim(($order->payment_type !== null ? $order->payment_type.' · ' : '').'buka Toko '.(int) ($toko[$order->user_id] ?? 0).'× · terakhir aktif '.$this->when($last_seen[$order->user_id] ?? null)),
            ])->all()),
        ];
    }

    /**
     * Pending Tukar Diamond requests of one item.
     *
     * @return Drill|null
     */
    private function redemptions(string $item): ?array
    {
        $rows = DiamondRedemption::query()->where('item', $item)->where('status', 'pending')->oldest('id')->limit(self::MAX_ROWS)->get();

        if ($rows->isEmpty()) {
            return null;
        }

        $names = $this->names($rows->pluck('user_id')->all());
        $label = (string) config('coins.shop.'.$item.'.label', $item);
        $oldest = $rows->first()->created_at ?? null;

        return [
            'title' => 'Minta '.mb_strtolower($label),
            'summary' => $rows->count().' permintaan menunggu; yang paling lama sejak '.$this->when($oldest).'.',
            'facts' => [
                ['label' => 'Menunggu', 'value' => (string) $rows->count()],
                ['label' => 'Diamond terpakai', 'value' => number_format((int) $rows->sum('cost'), 0, ',', '.')],
            ],
            'group_label' => '',
            'groups' => [],
            'funnel' => [],
            'trail' => [],
            'rows' => array_values($rows->map(fn (DiamondRedemption $row): array => [
                'group' => '',
                'at' => $this->when($row->created_at),
                'user_id' => $row->user_id,
                'who' => $names[$row->user_id] ?? 'Akun terhapus',
                'text' => $label.' · '.$row->cost.' Diamond',
                'meta' => TextRedactor::redact($row->note, 200),
            ])->all()),
        ];
    }

    /**
     * Where the mentees who picked one scholarship stopped: the funnel with its biggest drop, and who stopped where.
     *
     * @return Drill|null
     */
    private function scholarshipFunnel(int $scholarship_id): ?array
    {
        $scholarship = Scholarship::query()->find($scholarship_id);

        if (! $scholarship instanceof Scholarship) {
            return null;
        }

        $applications = ScholarshipApplication::query()->where('scholarship_id', $scholarship_id)->latest('id')->get();

        if ($applications->isEmpty()) {
            return null;
        }

        $stages = [
            'dipilih' => ['Dipilih', fn (ScholarshipApplication $row): bool => true],
            'syarat' => ['Cek syarat', fn (ScholarshipApplication $row): bool => $row->requirements_read_at !== null],
            'berkas' => ['Siapkan berkas', fn (ScholarshipApplication $row): bool => $row->documents_confirmed_at !== null],
            'paket' => ['Ambil Paket Daftar', fn (ScholarshipApplication $row): bool => $row->exported_at !== null],
            'kirim' => ['Kirim pendaftaran', fn (ScholarshipApplication $row): bool => $row->submitted_at !== null],
            'hasil' => ['Catat hasil', fn (ScholarshipApplication $row): bool => $row->result !== null],
        ];
        $funnel = [];
        $previous = null;
        $worst = null;

        foreach ($stages as $key => [$label, $test]) {
            $count = $applications->filter($test)->count();
            $drop = $previous === null ? 0 : max(0, $previous - $count);
            $funnel[] = ['key' => $key, 'label' => $label, 'count' => $count, 'pct' => (int) round($count / $applications->count() * 100), 'drop' => $drop];

            if ($previous !== null && ($worst === null || $drop > $worst['drop'])) {
                $worst = ['from' => $funnel[count($funnel) - 2]['label'], 'to' => $label, 'drop' => $drop, 'pct' => $previous > 0 ? (int) round($count / $previous * 100) : 0];
            }

            $previous = $count;
        }

        $confused = StepFeedback::query()->whereIn('scholarship_application_id', $applications->pluck('id'))->where('verdict', 'confused')->get()
            ->groupBy('scholarship_application_id');
        $names = $this->names($applications->pluck('user_id')->all());
        // The first stage the mentee has not reached yet: where they got stuck.
        $stopped = function (ScholarshipApplication $row) use ($stages): string {
            foreach ($stages as [$label, $test]) {
                if (! $test($row)) {
                    return $label;
                }
            }

            return 'Sudah sampai akhir';
        };

        return [
            'title' => 'Perjalanan mentee di '.$scholarship->scholarship_name,
            'summary' => $worst !== null && $worst['drop'] > 0
                ? 'Bottleneck: dari "'.$worst['from'].'" ke "'.$worst['to'].'" hanya '.$worst['pct'].'% yang lanjut ('.$worst['drop'].' mentee berhenti).'
                : 'Belum ada titik macet yang jelas.',
            'facts' => [
                ['label' => 'Dipilih', 'value' => $applications->count().' mentee'],
                ['label' => 'Beasiswa utama', 'value' => $applications->where('is_primary', true)->count().' mentee'],
                ['label' => 'Pernah bingung di langkahnya', 'value' => $confused->count().' mentee'],
                ['label' => 'Jenjang', 'value' => $scholarship->level->getLabel()],
            ],
            'group_label' => 'Macet sebelum',
            'groups' => $this->groups($applications->groupBy($stopped)->map(fn (Collection $rows): int => $rows->count())->all()),
            'funnel' => $funnel,
            'trail' => [],
            'rows' => array_values($applications->take(self::MAX_ROWS)->map(fn (ScholarshipApplication $row): array => [
                'group' => $stopped($row),
                'at' => $this->when($row->created_at),
                'user_id' => $row->user_id,
                'who' => $names[$row->user_id] ?? 'Akun terhapus',
                'text' => 'Macet sebelum: '.$stopped($row),
                'meta' => ($confused->has($row->id)
                    ? 'bingung di '.($confused[$row->id] ?? collect())->map(fn (StepFeedback $feedback): string => (string) config("journey.path.{$feedback->step_key}.title", $feedback->step_key))->implode(', ').' · '
                    : '').'terakhir diubah '.$this->when($row->updated_at),
            ])->all()),
        ];
    }

    /**
     * The mentee's last pages before a moment (a ticket), oldest first.
     *
     * @return list<array{at: string, label: string, seconds: int|null}>
     */
    private function trail(?int $user_id, mixed $before): array
    {
        if ($user_id === null || $before === null) {
            return [];
        }

        return array_values(PageView::query()->where('user_id', $user_id)->where('viewed_at', '<=', $before)->latest('viewed_at')->limit(10)->get(['path', 'viewed_at', 'duration_seconds'])
            ->reverse()
            ->map(fn (PageView $view): array => [
                'at' => $this->when($view->viewed_at),
                'label' => $this->pageLabel((string) $view->path),
                'seconds' => $view->duration_seconds === null ? null : (int) $view->duration_seconds,
            ])->all());
    }

    /**
     * Breakdown rows from counts, biggest first.
     *
     * @param  array<array-key, int>  $counts
     * @return list<array{key: string, label: string, count: int, pct: int}>
     */
    private function groups(array $counts): array
    {
        arsort($counts);
        $total = max(1, array_sum($counts));
        $rows = [];

        foreach ($counts as $label => $count) {
            $rows[] = ['key' => (string) $label, 'label' => (string) $label !== '' ? (string) $label : '-', 'count' => $count, 'pct' => (int) round($count / $total * 100)];
        }

        return $rows;
    }

    /**
     * Names of users by id.
     *
     * @param  array<array-key, mixed>  $ids
     * @return array<int, string>
     */
    private function names(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if ($ids === []) {
            return [];
        }

        /** @var array<int, string> $names */
        $names = User::query()->whereIn('id', $ids)->pluck('name', 'id')->map(fn (mixed $name): string => (string) $name)->all();

        return $names;
    }

    /**
     * Readable page name.
     */
    private function pageLabel(string $path): string
    {
        $page = SkularDashboardReports::normalisePath($path !== '' ? $path : '/');

        return SkularDashboardReports::PAGE_LABELS[$page] ?? $page;
    }

    /**
     * How far one application got, as the label of its last reached stage.
     */
    private function stage(?ScholarshipApplication $application): string
    {
        return match (true) {
            $application === null => '-',
            $application->result !== null => 'Catat hasil',
            $application->submitted_at !== null => 'Kirim pendaftaran',
            $application->exported_at !== null => 'Paket Daftar',
            $application->documents_confirmed_at !== null => 'Siapkan berkas',
            $application->requirements_read_at !== null => 'Cek syarat',
            default => 'baru dipilih',
        };
    }

    /**
     * Short profile line for matching complaints: current level, grade, target, province.
     */
    private function profileLine(User $user): string
    {
        return collect([
            $user->level?->getLabel(),
            $user->current_semester !== null ? 'smt '.$user->current_semester : ($user->school_grade !== null ? 'kelas '.$user->school_grade : null),
            filled($user->gpa) ? 'IPK '.$user->gpa : (filled($user->report_average) ? 'rapor '.$user->report_average : null),
            $user->desired_level !== null ? 'cari '.$user->desired_level->getLabel() : null,
            $user->province,
        ])->filter()->implode(' · ');
    }

    /**
     * Phone or computer, from a user agent.
     */
    private function device(string $agent): string
    {
        if ($agent === '') {
            return '-';
        }

        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'Browser lain',
        };

        return $browser.(preg_match('/Mobile|Android|iPhone/i', $agent) === 1 ? ' · HP' : ' · komputer');
    }

    /**
     * A stored moment as WIB "9 Des 2026 14.05", or "-".
     */
    private function when(mixed $moment): string
    {
        if ($moment === null || $moment === '') {
            return '-';
        }

        $time = $moment instanceof \DateTimeInterface ? CarbonImmutable::instance($moment) : CarbonImmutable::parse((string) $moment, 'UTC');

        return $time->setTimezone(self::TIMEZONE)->settings(['locale' => 'id'])->translatedFormat('j M Y H.i');
    }
}
