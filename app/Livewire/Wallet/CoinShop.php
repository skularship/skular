<?php

namespace App\Livewire\Wallet;

use App\Contracts\ActivityTrackerInterface;
use App\Contracts\PaymentGatewayInterface;
use App\Contracts\PremiumShowcaseServiceInterface;
use App\Contracts\PricingServiceInterface;
use App\Contracts\ReferralServiceInterface;
use App\Contracts\VoucherServiceInterface;
use App\Livewire\Premium\Index;
use Illuminate\Contracts\View\View;

/**
 * Buy Diamond straight from /diamond (revisi 2026-12-06 malam, Farhan): the same packs, "Isi sesukamu", referral and
 * Lucky Draw discounts as Toko, reusing the Toko component's purchase actions (the server prices every order again).
 */
class CoinShop extends Index
{
    /**
     * Only the Diamond part of Toko is shown here; no Toko page view is tracked.
     */
    public function mount(ActivityTrackerInterface $tracker): void
    {
        abort_unless(config('pricing.enabled'), 404);
    }

    /**
     * Render the Diamond packs with the Toko data.
     *
     * @return View The livewire.wallet.coin-shop view.
     */
    public function render(PricingServiceInterface $pricing, PaymentGatewayInterface $gateway, ReferralServiceInterface $referrals, PremiumShowcaseServiceInterface $showcase, VoucherServiceInterface $vouchers): View
    {
        return view('livewire.wallet.coin-shop', parent::render($pricing, $gateway, $referrals, $showcase, $vouchers)->getData());
    }
}
