<?php

namespace App\Livewire\Support;

use App\Contracts\SupportTicketServiceInterface;
use App\Contracts\SupportTriageServiceInterface;
use App\Enums\SupportTicketCategory;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Floating "Tanya / lapor" button on every app page (revisi 2026-12-05, Farhan; Feedback T1 2026-12-08: framed as
 * asking the team, with "Aku bingung" first and "Info beasiswa salah"): one tap opens a small sheet, the mentee picks
 * what is going on and may add a sentence or two. After sending, WhatsApp opens with the report number, because mentees
 * already chat with the team there; the report itself is stored first so it can be checked and fixed automatically. The system fills
 * the rest: subject, page, page title, screen size and the last browser errors, so a report takes seconds. It is stored
 * as a SupportTicket through SupportTicketServiceInterface (same daily limit) and shows in Filament under
 * Pemantauan Mentee > Aduan & tiket bantuan.
 */
class QuickReport extends Component
{
    use CelebratesSmallWins;
    use WithFileUploads;

    /**
     * Optional screenshot (revisi 2026-12-07): captured in the browser (screen share of this tab), pasted or picked.
     *
     * @var TemporaryUploadedFile|string|null
     */
    public $shot;

    /**
     * Chip keys shown to the mentee, mapped to ticket categories.
     *
     * @var array<string, SupportTicketCategory>
     */
    public const KINDS = [
        'confusing' => SupportTicketCategory::Confusing,
        'error' => SupportTicketCategory::Error,
        'scholarship' => SupportTicketCategory::Scholarship,
        'other' => SupportTicketCategory::Other,
        // Kept for reports sent from an older page (the chip is merged into "Saran / lainnya" since 2026-12-08).
        'design' => SupportTicketCategory::Design,
    ];

    /**
     * Whether the gentle "Bingung? Tanya tim!" hint pops up every minute (revisi 2026-12-05). Off in the Try Out
     * runner so a test is never interrupted.
     */
    #[Locked]
    public bool $hint = true;

    /**
     * WhatsApp link naming the ticket just sent, for an urgent problem (revisi 2026-12-05).
     */
    #[Locked]
    public ?string $urgent_url = null;

    /**
     * The mentee's latest reports and answers, loaded only when they open "Laporanmu" (Feedback T2).
     *
     * @var list<array{id: int, kind: string, status: string, tone: string, at: string, reply: string|null, from_ai: bool}>
     */
    #[Locked]
    public array $inbox = [];

    /**
     * Whether "Laporanmu" was loaded in this page view.
     */
    #[Locked]
    public bool $inbox_loaded = false;

    /**
     * Store one quick report.
     *
     * @param  string  $kind  One of KINDS.
     * @param  string  $note  Optional words of the mentee (untrusted).
     * @param  array<string, mixed>  $context  Page facts collected by the browser (untrusted, plain text only).
     * @return bool True when stored.
     */
    public function send(string $kind, string $note = '', array $context = []): bool
    {
        $user = Auth::user();

        if (! $user instanceof User || ! isset(self::KINDS[$kind])) {
            return false;
        }

        $category = self::KINDS[$kind];
        $title = Str::limit(trim((string) ($context['title'] ?? '')), 60, '');
        $note = Str::limit(trim($note), 1200, '');

        $text = fn (string $key, int $max): ?string => is_scalar($context[$key] ?? null) ? Str::limit(trim((string) $context[$key]), $max, '') : null;
        $url = $this->ownUrl($text('url', 2048));
        $referrer = $this->ownUrl($text('referrer', 2048));

        // Revisi 2026-12-07: richer context so the team sees exactly where and what the mentee was doing.
        $facts = array_filter([
            'Halaman' => $title,
            'Alamat' => $url,
            'Dari halaman' => $referrer,
            'Bagian yang dilihat' => $text('focus', 120),
            'Posisi scroll' => $text('scroll', 40),
            'Layar' => $text('screen', 40),
            'Perangkat' => $text('device', 120),
            'Jaringan' => $text('network', 40),
            'Lama di halaman' => $text('stay', 40),
            'Request gagal' => is_array($context['failed'] ?? null)
                ? Str::limit(implode(' | ', array_map(fn (mixed $failed): string => Str::limit((string) (is_scalar($failed) ? $failed : ''), 120, ''), array_slice($context['failed'], -3))), 400, '')
                : null,
            'Waktu (WIB)' => now()->setTimezone('Asia/Jakarta')->translatedFormat('d M Y H:i'),
            'Error di browser' => is_array($context['errors'] ?? null)
                ? Str::limit(implode(' | ', array_map(fn (mixed $error): string => Str::limit((string) (is_scalar($error) ? $error : ''), 200, ''), array_slice($context['errors'], -3))), 600, '')
                : null,
        ], fn (?string $value): bool => filled($value));

        $lines = [$note !== '' ? $note : __('(Tanpa catatan, laporan cepat lewat tombol Tanya / lapor.)'), '', __('Konteks otomatis:')];

        foreach ($facts as $label => $value) {
            $lines[] = "- {$label}: {$value}";
        }

        $shot = null;

        if ($this->shot instanceof TemporaryUploadedFile) {
            $this->validate(['shot' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.SupportTicketServiceInterface::MAX_SCREENSHOT_KB]], [], ['shot' => __('tangkapan layar')]);
            $shot = $this->shot;
        }

        $tickets = app(SupportTicketServiceInterface::class);

        try {
            $ticket = $tickets->submit($user, [
                'category' => $category->value,
                'subject' => Str::limit(__('Laporan cepat: :kind', ['kind' => $category->getLabel()]).($title !== '' ? ' · '.$title : ''), 150, ''),
                'description' => implode("\n", $lines),
                'page_url' => $url,
                // Feedback T2: the same facts kept structured for the automatic check (cleaned in the service).
                'evidence' => [
                    'errors' => $context['errors'] ?? null,
                    'failed' => $context['failed'] ?? null,
                    'step' => $context['step'] ?? null,
                    'scholarship_id' => $context['scholarship'] ?? null,
                ],
            ], $shot, request()->userAgent());
        } catch (ValidationException $exception) {
            $this->addError('report', (string) collect($exception->errors())->flatten()->first());

            return false;
        }

        $this->reset('shot');
        $this->resetErrorBag();
        $this->urgent_url = $tickets->urgentWhatsappUrl($user, $ticket);
        app(SupportTriageServiceInterface::class)->triageAfterResponse($ticket);
        $this->smallWin(__('Makasih! Pesanmu sudah sampai ke tim.'));

        return true;
    }

    /**
     * Load the mentee's latest reports with their status and answer ("Laporanmu", Feedback T2) and clear the
     * unread-answer dot.
     */
    public function loadInbox(SupportTicketServiceInterface $tickets): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $this->inbox = $tickets->inbox($user);
        $this->inbox_loaded = true;
        $tickets->markRepliesRead($user);
    }

    /**
     * Keep a browser-sent address only when it points at this site (app.url or the host serving this request), so
     * the admin link always opens a Skular page.
     *
     * @param  string|null  $url  Address from the browser (untrusted).
     * @return string|null The address, or null when foreign or invalid.
     */
    private function ownUrl(?string $url): ?string
    {
        if ($url === null || ! preg_match('#^https?://#i', $url)) {
            return null;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $own = array_filter([
            strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)),
            strtolower(request()->getHost()),
        ]);
        $bare = fn (string $value): string => preg_replace('/^www\./', '', $value) ?? $value;

        return in_array($bare($host), array_map($bare, $own), true) ? $url : null;
    }

    /**
     * Render the floating button.
     *
     * @return View The livewire.support.quick-report view.
     */
    public function render(): View
    {
        $user = Auth::user();

        // Read from the signed-in user, so the dot costs no query on every page.
        return view('livewire.support.quick-report', [
            'unread' => $user instanceof User && $user->support_reply_unread_at !== null,
        ]);
    }
}
