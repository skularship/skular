<?php

namespace App\Livewire\Premium;

use App\Contracts\ActivityTrackerInterface;
use App\Contracts\CheckoutServiceInterface;
use App\Contracts\ConsentServiceInterface;
use App\Contracts\PaymentGatewayInterface;
use App\Contracts\PremiumShowcaseServiceInterface;
use App\Contracts\PricingServiceInterface;
use App\Contracts\ReferralServiceInterface;
use App\Enums\ActivityName;
use App\Enums\ConsentSource;
use App\Enums\LegalDocument;
use App\Exceptions\PaymentException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The Toko page (/premium): price card, what Pro gives, Free vs Pro, real testimonials and FAQ.
 *
 * Guests see it in the public layout; signed-in mentees see it inside the app shell (menu Toko), so buying never
 * leaves the app.
 * Visitors can read everything; paying needs an account. The browser only sends
 * the plan code, the price is recalculated on the server, and Pro is activated
 * later by the Midtrans webhook, never by this page.
 */
#[Title('Harga Pro Skular')]
class Index extends Component
{
    #[Url(as: 'paket', except: 'pro_12bln')]
    public string $selected = 'pro_12bln';

    public ?string $error = null;

    #[Url(as: 'kode', except: '')]
    public string $promo = '';

    /**
     * True after Snap reported an error: the next checkout starts a fresh order instead of reusing the failed session.
     */
    public bool $needs_fresh_order = false;

    /**
     * Hide the page completely while Premium is switched off.
     */
    public function mount(ActivityTrackerInterface $tracker): void
    {
        abort_unless(config('pricing.enabled'), 404);

        $tracker->track(ActivityName::PremiumViewed);
    }

    /**
     * Choose a plan on the price card.
     */
    public function select(string $code, PricingServiceInterface $pricing): void
    {
        if ($pricing->quote($code) !== null) {
            $this->selected = $code;
            $this->error = null;
        }
    }

    /**
     * Start the payment for the selected plan, or send a visitor to register first.
     *
     * Paying means accepting the Terms and the Refund Policy shown next to the
     * button, so a started order logs that consent (source checkout).
     */
    public function checkout(CheckoutServiceInterface $checkout, PricingServiceInterface $pricing, ConsentServiceInterface $consents): void
    {
        $this->error = null;

        if ($pricing->quote($this->selected) === null) {
            $this->selected = (string) config('pricing.default_plan');
        }

        $user = Auth::user();

        if ($user === null) {
            session()->put('url.intended', route('premium', ['paket' => $this->selected]));
            $this->redirect(route('register'));

            return;
        }

        if (! $user->hasVerifiedEmail()) {
            $this->redirect(route('verification.notice'));

            return;
        }

        try {
            $order = $checkout->start($user, $this->selected, $this->promo, reuse_pending: ! $this->needs_fresh_order);
        } catch (PaymentException $exception) {
            $this->error = $exception->getMessage();

            return;
        }

        $this->needs_fresh_order = false;
        $consents->record($user, [LegalDocument::Terms, LegalDocument::Refund], ConsentSource::Checkout);

        $this->dispatch(
            'open-snap',
            token: $order->snap_token,
            finish_url: route('payment.status', $order),
        );
    }

    /**
     * Snap reported an error (for example a declined card). Stay on this page with a
     * clear message instead of showing a "waiting" status, and start a fresh order on
     * the next try. The order itself is changed only by Midtrans.
     */
    public function paymentFailed(): void
    {
        $this->needs_fresh_order = true;
        $this->error = __('Pembayaran belum berhasil. Coba lagi atau pilih metode pembayaran lain.');
    }

    /**
     * The Midtrans Snap script could not be loaded or opened in the browser.
     */
    public function snapUnavailable(): void
    {
        Log::warning('Midtrans Snap could not be opened in the browser.', ['user_id' => Auth::id()]);

        $this->error = __('Halaman pembayaran gagal dimuat. Periksa koneksi internetmu, lalu coba lagi.');
    }

    /**
     * Render the Premium page.
     *
     * @return View The livewire.premium.index view.
     */
    public function render(PricingServiceInterface $pricing, PaymentGatewayInterface $gateway, ReferralServiceInterface $referrals, PremiumShowcaseServiceInterface $showcase): View
    {
        $user = Auth::user();
        $promo_discount = 0;
        $promo_error = null;

        if ($user !== null && trim($this->promo) !== '') {
            $quote = $pricing->quote($this->selected);

            try {
                $promo_discount = $quote === null ? 0 : $referrals->apply($user, $this->promo, $quote)['discount'];
            } catch (PaymentException $exception) {
                $promo_error = $exception->getMessage();
            }
        }

        $view = view('livewire.premium.index', [
            'in_app' => $user !== null,
            'testimonials' => $showcase->testimonials(),
            'mentee_count' => $showcase->menteeCount(),
            'quotes' => $pricing->quotes(),
            'snap' => $gateway->clientConfig(),
            'promo_discount' => $promo_discount,
            'promo_error' => $promo_error,
            'has_pro' => $user?->hasPro() ?? false,
            'pro_until' => $user?->proSubscription?->active_until,
        ]);

        // Picked here, not with #[Layout]: the attribute would override the choice made in render().
        return $view->layout($user !== null ? 'layouts::app' : 'layouts.public');
    }
}
