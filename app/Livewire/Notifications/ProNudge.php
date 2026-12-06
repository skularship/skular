<?php

namespace App\Livewire\Notifications;

use App\Contracts\EntitlementServiceInterface;
use App\Contracts\VoucherServiceInterface;
use App\Models\User;
use App\Models\UserVoucher;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Pro nudge (revisi 2026-12-07): a small pop-up for non-Pro mentees with a personal discount code, every
 * config('voucher.nudge.interval_minutes') minutes of use and after a finished step (when a full-screen celebration
 * closes). The code and its percent are drawn on the server (VoucherServiceInterface::nudge()); the browser only
 * keeps the clock (localStorage, so the interval survives page changes). The copy line and the Pro benefit shown are
 * picked at random from true lines (features that exist in config/plans.php).
 */
class ProNudge extends Component
{
    /**
     * Pages where the pop-up never shows (QC 2026-12-05): first-time profiling and timed test runners, where a sales
     * pop-up would cover the form or the clock.
     *
     * @var list<string>
     */
    private const QUIET_ROUTES = ['profiling', 'tryout.runner', 'iq.runner'];

    /**
     * The code shown, with its percent and expiry, or null while hidden.
     *
     * @var array{code: string, percent: int, expires: string|null, fresh: bool, line: string, benefit: array{icon: string, text: string}}|null
     */
    public ?array $offer = null;

    /**
     * Ask the server for a code and show it.
     *
     * @param  string  $trigger  timer | step.
     */
    public function nudge(VoucherServiceInterface $vouchers, string $trigger = 'timer'): void
    {
        $user = Auth::user();

        if (! $user instanceof User || $user->promo_banner_enabled === false) {
            return;
        }

        $result = $vouchers->nudge($user, $trigger === 'step' ? 'step' : 'timer');

        if ($result === null) {
            $this->offer = null;

            return;
        }

        $voucher = $result['voucher'];
        $lines = $trigger === 'step' ? $this->stepLines() : $this->timerLines();
        $benefits = $this->benefits();

        $this->offer = [
            'code' => $voucher->code,
            'percent' => $voucher->percent,
            'expires' => $voucher->expires_at?->settings(['locale' => 'id'])->diffForHumans(['parts' => 1]),
            'fresh' => $result['fresh'],
            'line' => str_replace(':p', (string) $voucher->percent, $lines[array_rand($lines)]),
            'benefit' => $benefits[array_rand($benefits)],
        ];

        $this->dispatch('sfx', name: 'unlock');
    }

    /**
     * Hide the pop-up.
     */
    public function dismiss(): void
    {
        $this->offer = null;
    }

    /**
     * Copy lines for the timer nudge.
     *
     * @return array<int, string>
     */
    private function timerLines(): array
    {
        return [
            __('Psst, ada diskon :p% nyangkut buat kamu.'),
            __('Lagi rajin nih. Nih, voucher :p% biar makin gas.'),
            __('Jangan bilang siapa-siapa: kode :p% khusus akunmu.'),
            __('Rezeki anak rajin: potongan :p% buat Pro.'),
            __('Upgrade sekarang, hemat :p%. Kodenya berlaku 24 jam.'),
            __('Bonus buat yang konsisten: diskon :p% ke Pro.'),
        ];
    }

    /**
     * Copy lines after a finished step.
     *
     * @return array<int, string>
     */
    private function stepLines(): array
    {
        return [
            __('Satu langkah beres! Hadiahnya: diskon :p% ke Pro.'),
            __('Mantap, progres naik. Sekalian klaim potongan :p% ya.'),
            __('Langkahmu keren. Biar makin ngebut, pakai voucher :p% ini.'),
            __('Kerja bagus! Kode :p% ini buat kamu yang nggak setengah-setengah.'),
        ];
    }

    /**
     * Pro benefits that exist today (config/plans.php), for the sneak peek.
     *
     * @return array<int, array{icon: string, text: string}>
     */
    private function benefits(): array
    {
        $pro = (array) config('plans.pro', []);
        $free = (array) config('plans.free', []);
        $list = [];

        if (($pro['max_scholarships'] ?? 0) > ($free['max_scholarships'] ?? 0)) {
            $list[] = ['icon' => 'academic-cap', 'text' => __('Daftar sampai :n beasiswa sekaligus (Gratis cuma :f).', ['n' => $pro['max_scholarships'], 'f' => $free['max_scholarships'] ?? 0])];
        }

        if ($pro['tryout_review'] ?? false) {
            $list[] = ['icon' => 'document-check', 'text' => __('Pembahasan lengkap tiap soal Try Out + teori.')];
        }

        if ($pro['iq_premium'] ?? false) {
            $list[] = ['icon' => 'light-bulb', 'text' => __('Skor, kategori, dan pembahasan Tes IQ Latihan.')];
        }

        if ($pro['vault'] ?? false) {
            $list[] = ['icon' => 'folder', 'text' => __('Setoran Berkas: semua dokumen beasiswa di satu tempat.')];
        }

        if ($pro['checklist'] ?? false) {
            $list[] = ['icon' => 'bell-alert', 'text' => __('Checklist berkas + pengingat tenggat lewat email.')];
        }

        return $list !== [] ? $list : [['icon' => 'sparkles', 'text' => __('Semua fitur Pro terbuka.')]];
    }

    /**
     * Render the pop-up (empty markup for Pro accounts or while premium is off).
     *
     * @return View The livewire.notifications.pro-nudge view.
     */
    public function render(EntitlementServiceInterface $entitlements): View
    {
        $user = Auth::user();
        $active = $user instanceof User && $user->promo_banner_enabled !== false && $entitlements->premiumEnabled() && ! $entitlements->isPro($user) && ! request()->routeIs('premium*', ...self::QUIET_ROUTES);
        // Revisi 2026-12-06 malam (Farhan): the best live code stays on the right edge as a small FLASH SALE tab.
        $flash = $active
            ? UserVoucher::query()->where('user_id', $user->id)->where('source', 'nudge')->usable()->orderByDesc('percent')->orderBy('expires_at')->first()
            : null;

        return view('livewire.notifications.pro-nudge', [
            'active' => $active,
            'flash' => $flash instanceof UserVoucher && $flash->expires_at !== null
                ? ['code' => $flash->code, 'percent' => $flash->percent, 'ends_ms' => $flash->expires_at->getTimestampMs()]
                : null,
            'interval_ms' => max(1, (int) config('voucher.nudge.interval_minutes', 7)) * 60 * 1000,
        ]);
    }
}
