<?php

namespace App\Livewire\Wallet;

use App\Contracts\CheckoutServiceInterface;
use App\Contracts\ConsentServiceInterface;
use App\Contracts\EntitlementServiceInterface;
use App\Contracts\PaymentGatewayInterface;
use App\Contracts\PricingServiceInterface;
use App\Contracts\VoucherServiceInterface;
use App\Enums\ConsentSource;
use App\Enums\LegalDocument;
use App\Exceptions\PaymentException;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Diamond top-up sheet (revisi 2026-12-06, Farhan). When a Diamond payment fails for lack of balance anywhere,
 * the browser gets "diamond-short" (AppServiceProvider::bootDiamondShortfall()) and this sheet slides up on that page:
 * the Diamond packs with a real time-limited discount (VoucherServiceInterface::diamondRescue()), pay right here
 * with Midtrans Snap, or a small "Pergi ke Toko". Prices are computed again on the server at checkout.
 */
class TopUpSheet extends Component
{
    /**
     * Whether the sheet is open.
     */
    public bool $open = false;

    /**
     * The Diamond price that could not be paid.
     */
    public int $need = 0;

    /**
     * A message from the last checkout attempt.
     */
    public ?string $error = null;

    /**
     * Open the sheet after a failed Diamond payment (and prepare the rescue discount).
     */
    #[On('diamond-short')]
    public function show(VoucherServiceInterface $vouchers, EntitlementServiceInterface $entitlements, int $need = 0): void
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $entitlements->premiumEnabled()) {
            $this->skipRender();

            return;
        }

        $vouchers->diamondRescue($user);
        $this->need = max(0, $need);
        $this->error = null;
        $this->open = true;
        $this->dispatch('sfx', name: 'unlock');
    }

    /**
     * Close the sheet.
     */
    public function close(): void
    {
        $this->open = false;
    }

    /**
     * Buy a pack with the best Diamond discount still valid, then open Snap on this page.
     */
    public function buy(string $code, CheckoutServiceInterface $checkout, ConsentServiceInterface $consents, VoucherServiceInterface $vouchers): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);
        $this->error = null;

        if (! $user->hasVerifiedEmail()) {
            $this->redirect(route('verification.notice'));

            return;
        }

        try {
            $order = $checkout->startCoins($user, $code, true, null, $vouchers->bestDiamondBoost($user)?->id);
        } catch (PaymentException $exception) {
            $this->error = $exception->getMessage();

            return;
        }

        $consents->record($user, [LegalDocument::Terms, LegalDocument::Refund], ConsentSource::Checkout);
        $this->dispatch('top-up-snap', token: $order->snap_token, finish_url: route('payment.status', $order));
    }

    /**
     * Render the sheet (empty until it is opened).
     *
     * @return View The livewire.wallet.top-up-sheet view.
     */
    public function render(PricingServiceInterface $pricing, VoucherServiceInterface $vouchers, PaymentGatewayInterface $gateway): View
    {
        $user = Auth::user();
        $boost = $this->open && $user instanceof User ? $vouchers->bestDiamondBoost($user) : null;

        return view('livewire.wallet.top-up-sheet', [
            'packs' => $this->open ? $pricing->coinPacks() : collect(),
            'boost' => $boost,
            'balance' => $user instanceof User ? (int) $user->coin_balance : 0,
            'snap' => $this->open ? $gateway->clientConfig() : null,
        ]);
    }
}
