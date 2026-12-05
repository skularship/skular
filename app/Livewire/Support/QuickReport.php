<?php

namespace App\Livewire\Support;

use App\Contracts\SupportTicketServiceInterface;
use App\Enums\SupportTicketCategory;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Floating "Laporkan" button on every app page (revisi 2026-12-05, Farhan): one tap opens a small sheet, the mentee
 * picks what is wrong (error, kurang menarik, terlalu ribet, lainnya) and may add a sentence or two. The system fills
 * the rest: subject, page, page title, screen size and the last browser errors, so a report takes seconds. It is stored
 * as a SupportTicket through SupportTicketServiceInterface (same daily limit) and shows in Filament under
 * Pemantauan Mentee > Aduan & tiket bantuan.
 */
class QuickReport extends Component
{
    use CelebratesSmallWins;

    /**
     * Chip keys shown to the mentee, mapped to ticket categories.
     *
     * @var array<string, SupportTicketCategory>
     */
    public const KINDS = [
        'error' => SupportTicketCategory::Error,
        'design' => SupportTicketCategory::Design,
        'confusing' => SupportTicketCategory::Confusing,
        'other' => SupportTicketCategory::Other,
    ];

    /**
     * Whether the gentle "Ada masalah? Laporkan!" hint pops up every minute (revisi 2026-12-05). Off in the Try Out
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

        $facts = array_filter([
            'Halaman' => $title,
            'Layar' => is_string($context['screen'] ?? null) ? Str::limit($context['screen'], 40, '') : null,
            'Error di browser' => is_array($context['errors'] ?? null)
                ? Str::limit(implode(' | ', array_map(fn (mixed $error): string => Str::limit((string) (is_scalar($error) ? $error : ''), 200, ''), array_slice($context['errors'], -3))), 600, '')
                : null,
        ], fn (?string $value): bool => filled($value));

        $lines = [$note !== '' ? $note : __('(Tanpa catatan, laporan cepat lewat tombol Laporkan.)'), '', __('Konteks otomatis:')];

        foreach ($facts as $label => $value) {
            $lines[] = "- {$label}: {$value}";
        }

        $url = is_string($context['url'] ?? null) ? $context['url'] : null;

        $tickets = app(SupportTicketServiceInterface::class);

        try {
            $ticket = $tickets->submit($user, [
                'category' => $category->value,
                'subject' => Str::limit(__('Laporan cepat: :kind', ['kind' => $category->getLabel()]).($title !== '' ? ' · '.$title : ''), 150, ''),
                'description' => implode("\n", $lines),
                'page_url' => $url !== null && str_starts_with($url, (string) config('app.url')) ? $url : null,
            ], null, request()->userAgent());
        } catch (ValidationException $exception) {
            $this->addError('report', (string) collect($exception->errors())->flatten()->first());

            return false;
        }

        $this->resetErrorBag();
        $this->urgent_url = $tickets->urgentWhatsappUrl($user, $ticket);
        $this->smallWin(__('Makasih! Laporanmu sudah sampai ke tim.'));

        return true;
    }

    /**
     * Render the floating button.
     *
     * @return View The livewire.support.quick-report view.
     */
    public function render(): View
    {
        return view('livewire.support.quick-report');
    }
}
