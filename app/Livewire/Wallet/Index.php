<?php

namespace App\Livewire\Wallet;

use App\Contracts\DiamondShopServiceInterface;
use App\Contracts\EffortRewardServiceInterface;
use App\Contracts\EntitlementServiceInterface;
use App\Contracts\MissionServiceInterface;
use App\Contracts\PricingServiceInterface;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Models\DiamondRedemption;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * "Diamond" page (route diamond.index, revisi 2026-12-08): the balance, today's missions, the Diamond shop for extra
 * services (config('coins.shop')) and a link to the packs in Toko. Prices come from config on the server; the page
 * never shows a rupiah rate per Diamond.
 */
#[Title('Diamond')]
class Index extends Component
{
    use CelebratesSmallWins;

    /**
     * Claim a finished mission from the "Cara dapat Diamond" list (revisi 2026-12-09: missions live in that list).
     */
    public function claim(string $key, MissionServiceInterface $missions): void
    {
        try {
            $result = $missions->claim($this->user(), $key);
        } catch (ValidationException $exception) {
            $this->dispatch('toast', variant: 'info', text: (string) collect($exception->errors())->flatten()->first());

            return;
        }

        $found = $result['diamonds'] + $result['bonus'];
        $this->dispatch('sfx', name: $found > 0 ? 'unlock' : 'success');
        $this->dispatch('wallet-updated');
        $this->smallWin($found > 0 ? __('+:n Diamond', ['n' => $found]) : __('Misi beres!'));
    }

    /**
     * Claim a reached one-time milestone (revisi 2026-12-10: profiling done before the gift existed).
     */
    public function claimWay(string $key): void
    {
        $added = app(EffortRewardServiceInterface::class)->claimMilestone($this->user(), $key);

        if ($added > 0) {
            $this->dispatch('sfx', name: 'unlock');
            $this->dispatch('wallet-updated');
            $this->smallWin(__('+:n Diamond, mantap!', ['n' => $added]));
        }
    }

    /**
     * Buy one shop item.
     */
    public function redeem(string $key, DiamondShopServiceInterface $shop): void
    {
        try {
            $redemption = $shop->redeem($this->user(), $key);
        } catch (ValidationException $exception) {
            $this->dispatch('toast', variant: 'warning', text: (string) collect($exception->errors())->flatten()->first());

            return;
        }

        $this->dispatch('wallet-updated');
        $this->dispatch('sfx', name: 'unlock');

        if ($redemption->status === DiamondRedemption::STATUS_DONE) {
            $this->smallWin(__(':item aktif!', ['item' => $redemption->itemTitle()]));

            return;
        }

        $this->celebrate(
            title: __(':item kamu tercatat!', ['item' => $redemption->itemTitle()]),
            lines: [__('Tim Skular akan menghubungimu lewat email untuk jadwalnya.')],
            badge: 'gift',
            cta: __('Siap'),
        );
    }

    /**
     * Render the page.
     *
     * @return View The livewire.wallet.index view.
     */
    public function render(MissionServiceInterface $missions, DiamondShopServiceInterface $shop, PricingServiceInterface $pricing): View
    {
        $user = $this->user();
        $entitlements = app(EntitlementServiceInterface::class);

        return view('livewire.wallet.index', [
            'summary' => $missions->summary($user),
            'missions' => $missions->missions($user),
            'earn_ways' => app(EffortRewardServiceInterface::class)->ways($user),
            // Revisi 2026-12-06: the price this mentee pays (Pro pays less).
            'items' => array_map(fn (array $item): array => ['cost' => $entitlements->diamondPrice($user, $item['cost']), 'base_cost' => $item['cost']] + $item, $shop->items()),
            'history' => $shop->history($user),
            'can_top_up' => (bool) config('pricing.enabled') && $pricing->coinPacks()->isNotEmpty(),
        ]);
    }

    /**
     * The signed-in mentee.
     */
    private function user(): User
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }
}
