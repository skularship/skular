<?php

namespace App\Livewire\Notifications;

use App\Contracts\EntitlementServiceInterface;
use App\Contracts\ProductTourServiceInterface;
use App\Enums\ProductTour;
use App\Models\AdminGrant;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Gift welcome of the mentee app (revisi 2026-12-06): the first page after the team sent Pro (Terbatas) or Diamond
 * opens the full-screen celebration ("Kamu dikirimi 100 Diamond"), once per gift (users.gifts_seen_at). Whenever the
 * mentee has Pro (bought or given) and has not seen the Pro tour yet, the tour starts after the celebration closes.
 */
class GiftWelcome extends Component
{
    /**
     * Celebration to show on this page, or null.
     *
     * @var array{title: string, lines: list<string>, badge: string, cta: string}|null
     */
    public ?array $celebration = null;

    /**
     * Whether the Pro tour should start on this page.
     */
    public bool $pro_tour = false;

    /**
     * Read the unseen gifts once and mark them as seen.
     */
    public function mount(EntitlementServiceInterface $entitlements, ProductTourServiceInterface $tours): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $this->pro_tour = $entitlements->isPro($user) && $tours->shouldAutoStart($user, ProductTour::Pro);
        $grants = AdminGrant::query()
            ->where('user_id', $user->id)
            ->whereIn('type', [AdminGrant::TYPE_PRO_GRANT, AdminGrant::TYPE_DIAMOND])
            ->when($user->gifts_seen_at !== null, fn ($query) => $query->where('created_at', '>', $user->gifts_seen_at))
            ->where('created_at', '>=', now()->subDays(30))
            ->get(['type', 'amount', 'pro_until_after']);

        if ($grants->isEmpty()) {
            return;
        }

        $user->forceFill(['gifts_seen_at' => now()])->save();
        $diamond = (int) $grants->where('type', AdminGrant::TYPE_DIAMOND)->sum('amount');
        $pro = $grants->where('type', AdminGrant::TYPE_PRO_GRANT)->sortByDesc('pro_until_after')->first();
        $lines = [];

        if ($pro !== null && $entitlements->isPro($user)) {
            $until = $user->proSubscription?->active_until->settings(['locale' => 'id'])->translatedFormat('j F Y');
            $lines[] = $entitlements->isLimitedPro($user)
                ? __('Kamu dapat Pro Terbatas sampai :date', ['date' => $until])
                : __('Pro aktif sampai :date', ['date' => $until]);
        }

        if ($diamond > 0) {
            $lines[] = __('+:n Diamond masuk ke saldomu 💎', ['n' => number_format($diamond, 0, ',', '.')]);
        }

        if ($lines === []) {
            return;
        }

        $this->celebration = [
            'title' => $pro !== null && $entitlements->isPro($user)
                ? __('Paket Pro sudah dikirim ke akunmu!')
                : __('Kamu dikirimi :n Diamond!', ['n' => number_format($diamond, 0, ',', '.')]),
            'lines' => [...$lines, __('Hadiah dari tim Skular. Selamat ya!')],
            'badge' => 'gift',
            'cta' => $this->pro_tour ? __('Lihat yang kebuka') : __('Mantap!'),
        ];
    }

    /**
     * Render the hidden trigger (and the Pro tour when due).
     *
     * @return View The livewire.notifications.gift-welcome view.
     */
    public function render(): View
    {
        return view('livewire.notifications.gift-welcome');
    }
}
