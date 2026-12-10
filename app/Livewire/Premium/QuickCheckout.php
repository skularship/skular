<?php

namespace App\Livewire\Premium;

use App\Contracts\CheckoutServiceInterface;
use App\Contracts\ConsentServiceInterface;
use App\Contracts\EntitlementServiceInterface;
use App\Contracts\PaymentGatewayInterface;
use App\Contracts\PricingServiceInterface;
use App\Contracts\VoucherServiceInterface;
use App\Data\PriceQuote;
use App\Enums\ConsentSource;
use App\Enums\LegalDocument;
use App\Exceptions\PaymentException;
use App\Models\User;
use App\Models\UserVoucher;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Pro checkout pop-up (revisi 2026-12-10 malam, Farhan: "langsung pop up premium checkout, tanpa harus ke Toko").
 * A Pro cloud lock (<x-premium.cloud-lock>) dispatches "pro-checkout"; the mentee picks a plan, the best claimed
 * voucher and Lucky Draw win are applied the same way as Toko (CheckoutService::start(), floor included), consent is
 * recorded, and Snap opens on this page. Referral codes stay in Toko.
 */
class QuickCheckout extends Component
{
    /**
     * Whether the pop-up is open.
     */
    public bool $open = false;

    /**
     * Picked plan code.
     */
    public string $selected = '';

    /**
     * Message from the last checkout attempt.
     */
    public ?string $error = null;

    /**
     * Open the pop-up (mentees without Pro, Toko on).
     */
    #[On('pro-checkout')]
    public function show(EntitlementServiceInterface $entitlements): void
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $entitlements->premiumEnabled() || $user->hasPro()) {
            $this->skipRender();

            return;
        }

        $this->selected = $this->selected !== '' ? $this->selected : (string) config('pricing.default_plan');
        $this->error = null;
        $this->open = true;
        $this->dispatch('sfx', name: 'unlock');
    }

    /**
     * Close the pop-up.
     */
    public function close(): void
    {
        $this->open = false;
    }

    /**
     * Pick a plan.
     */
    public function pick(string $code, PricingServiceInterface $pricing): void
    {
        if ($pricing->quote($code) instanceof PriceQuote) {
            $this->selected = $code;
        }
    }

    /**
     * Start the order with the best discounts and open Snap here.
     */
    public function pay(CheckoutServiceInterface $checkout, ConsentServiceInterface $consents, VoucherServiceInterface $vouchers, PricingServiceInterface $pricing): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);
        $this->error = null;

        if (! $user->hasVerifiedEmail()) {
            $this->redirect(route('verification.notice'));

            return;
        }

        if (! $pricing->quote($this->selected) instanceof PriceQuote) {
            $this->selected = (string) config('pricing.default_plan');
        }

        try {
            $order = $checkout->start(
                $user,
                $this->selected,
                null,
                voucher_id: $vouchers->usable($user)->first()?->id,
                boost_id: $vouchers->bestBoost($user)?->id,
            );
        } catch (PaymentException $exception) {
            $this->error = $exception->getMessage();

            return;
        }

        $consents->record($user, [LegalDocument::Terms, LegalDocument::Refund], ConsentSource::Checkout);
        $this->dispatch('pro-snap', token: $order->snap_token, finish_url: route('payment.status', $order));
    }

    /**
     * Render the pop-up (empty until opened).
     *
     * @return View The livewire.premium.quick-checkout view.
     */
    public function render(PricingServiceInterface $pricing, VoucherServiceInterface $vouchers, PaymentGatewayInterface $gateway): View
    {
        $user = Auth::user();
        $plans = [];

        if ($this->open && $user instanceof User) {
            $voucher = $vouchers->usable($user)->first();
            $boost = $vouchers->bestBoost($user);

            foreach ($pricing->quotes() as $quote) {
                $plans[] = ['quote' => $quote, 'total' => $this->totalFor($quote, $voucher, $boost, $pricing, $vouchers)];
            }
        }

        return view('livewire.premium.quick-checkout', [
            'plans' => $plans,
            'voucher' => $this->open && $user instanceof User ? $vouchers->usable($user)->first() : null,
            'boost' => $this->open && $user instanceof User ? $vouchers->bestBoost($user) : null,
            'snap' => $this->open ? $gateway->clientConfig() : null,
        ]);
    }

    /**
     * What the plan costs after the voucher and the Lucky Draw win, with the same floor as CheckoutService::start().
     */
    private function totalFor(PriceQuote $quote, ?UserVoucher $voucher, ?UserVoucher $boost, PricingServiceInterface $pricing, VoucherServiceInterface $vouchers): int
    {
        $base = $quote->amount;
        $voucher_discount = $voucher instanceof UserVoucher ? $vouchers->discount($voucher, $base) : 0;
        $after_first = max(0, $base - $voucher_discount);
        $boost_discount = $boost instanceof UserVoucher ? $vouchers->discount($boost, $after_first) : 0;

        // The discounts give way before the order goes under the Pro floor (keputusan Farhan 2026-12-08).
        return max($after_first - $boost_discount, $pricing->proFloor($base));
    }
}
