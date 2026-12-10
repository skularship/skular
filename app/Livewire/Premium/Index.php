<?php

namespace App\Livewire\Premium;

use App\Contracts\ActivityTrackerInterface;
use App\Contracts\CheckoutServiceInterface;
use App\Contracts\ConsentServiceInterface;
use App\Contracts\PaymentGatewayInterface;
use App\Contracts\PremiumShowcaseServiceInterface;
use App\Contracts\PricingServiceInterface;
use App\Contracts\ReferralServiceInterface;
use App\Contracts\VoucherServiceInterface;
use App\Enums\ActivityName;
use App\Enums\ConsentSource;
use App\Enums\LegalDocument;
use App\Exceptions\PaymentException;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Models\ChecklistItem;
use App\Models\EssayBlock;
use App\Models\JourneyExperience;
use App\Models\User;
use App\Models\UserVoucher;
use App\Services\ReferralService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The Toko page (/premium): price card, what Pro gives, Free vs Pro, real testimonials and FAQ.
 * Revisi 2026-12-06: vouchers (claim a code, or 3 gacha / mini game chances a day for a random 5-15% voucher that
 * lasts 3 hours; the draw happens on the server), "Apa yang sudah kamu kerjakan di Skular?" from the mentee's own
 * progress, and the plan caps (Gratis 2, Pro 7, Max 12 coming soon).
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
    use CelebratesSmallWins;

    #[Url(as: 'paket', except: 'pro_12bln')]
    public string $selected = 'pro_12bln';

    public ?string $error = null;

    /** Error of a Diamond purchase, shown inside the Diamond section. */
    public ?string $coin_error = null;

    #[Url(as: 'kode', except: '')]
    public string $promo = '';

    /** Revisi 2026-12-06: referral code typed in the Diamond section (Diamond has its own one use). */
    public string $coin_promo = '';

    /**
     * Code typed in "Klaim voucher".
     */
    public string $voucher_code = '';

    /**
     * The voucher picked for this checkout (re-checked on the server at checkout).
     */
    public ?int $voucher_id = null;

    /**
     * Revisi 2026-12-10 (Farhan: "jangan tampilkan terlalu banyak voucher"): the best voucher is picked by itself
     * until the mentee lets go of it.
     */
    public bool $voucher_auto = true;

    /**
     * Last spin result for the animation: null = not spun, 0 = zonk, otherwise the won percent.
     */
    public ?int $spin_result = null;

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
            $order = $checkout->start(
                $user,
                $this->selected,
                $this->promo,
                reuse_pending: ! $this->needs_fresh_order,
                voucher_id: $this->voucher_id,
                boost_id: app(VoucherServiceInterface::class)->bestBoost($user)?->id,
            );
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
     * Buy a Koin Skular pack (revisi 2026-12-06): same Snap flow, the webhook credits the wallet.
     */
    public function buyCoins(string $code, CheckoutServiceInterface $checkout, ConsentServiceInterface $consents): void
    {
        $this->coin_error = null;
        $user = $this->signedIn();

        if (! $user->hasVerifiedEmail()) {
            $this->redirect(route('verification.notice'));

            return;
        }

        try {
            $order = $checkout->startCoins($user, $code, ! $this->needs_fresh_order, $this->coin_promo, app(VoucherServiceInterface::class)->bestDiamondBoost($user)?->id);
        } catch (PaymentException $exception) {
            $this->coin_error = $exception->getMessage();

            return;
        }

        $this->needs_fresh_order = false;
        $consents->record($user, [LegalDocument::Terms, LegalDocument::Refund], ConsentSource::Checkout);

        $this->dispatch('open-snap', token: $order->snap_token, finish_url: route('payment.status', $order));
    }

    /**
     * Buy a hand-picked amount of Diamond (revisi 2026-12-05): the slider only sends the amount; the server prices it
     * with the volume discount and the webhook credits exactly that amount.
     */
    public function buyCustomCoins(int $diamonds, CheckoutServiceInterface $checkout, ConsentServiceInterface $consents): void
    {
        $this->coin_error = null;
        $user = $this->signedIn();

        if (! $user->hasVerifiedEmail()) {
            $this->redirect(route('verification.notice'));

            return;
        }

        try {
            $order = $checkout->startCustomCoins($user, $diamonds, ! $this->needs_fresh_order, $this->coin_promo, app(VoucherServiceInterface::class)->bestDiamondBoost($user)?->id);
        } catch (PaymentException $exception) {
            $this->coin_error = $exception->getMessage();

            return;
        }

        $this->needs_fresh_order = false;
        $consents->record($user, [LegalDocument::Terms, LegalDocument::Refund], ConsentSource::Checkout);

        $this->dispatch('open-snap', token: $order->snap_token, finish_url: route('payment.status', $order));
    }

    /**
     * Claim a published voucher code; the new voucher is picked right away.
     */
    public function claimVoucher(VoucherServiceInterface $vouchers): void
    {
        $user = $this->signedIn();

        try {
            $voucher = $vouchers->claim($user, $this->voucher_code);
        } catch (ValidationException $exception) {
            $this->addError('voucher', (string) collect($exception->errors())->flatten()->first());

            return;
        }

        $this->voucher_code = '';
        $this->voucher_id = $voucher->id;
        $this->promo = '';
        $this->dispatch('sfx', name: 'unlock');
        $this->smallWin(__('Voucher :percent% masuk dompetmu!', ['percent' => $voucher->percent]));
    }

    /**
     * One gacha / mini game chance. The browser only plays the animation; the result comes from the server.
     * Revisi 2026-12-06: two separate draws, one for the Pro plan and one for Diamond (own tickets, own discount).
     *
     * @param  string  $game  gacha | tebak | tap | hold | timing
     * @param  string  $target  pro | diamond
     */
    public function spin(VoucherServiceInterface $vouchers, string $game = 'gacha', string $target = VoucherServiceInterface::TARGET_PRO): void
    {
        $user = $this->signedIn();
        $target = $target === VoucherServiceInterface::TARGET_DIAMOND ? $target : VoucherServiceInterface::TARGET_PRO;

        try {
            ['voucher' => $voucher] = $vouchers->spin($user, $game, $target);
        } catch (ValidationException $exception) {
            $this->spin_result = null;
            $this->addError($target === VoucherServiceInterface::TARGET_DIAMOND ? 'spin_diamond' : 'spin', (string) collect($exception->errors())->flatten()->first());

            return;
        }

        // Revisi 2026-12-06: no re-render while the gacha stage plays (a morph mid-animation made it flicker);
        // the browser refreshes once when the stage closes.
        $this->skipRender();

        // A gacha win is an extra discount: it stacks with the voucher and the referral code and the best one
        // still valid is applied by itself, so nothing else is unpicked here.
        $this->spin_result = $voucher->percent ?? 0;
    }

    /**
     * Revisi 2026-12-06: the first tap on the "where do I get a code" info brings one surprise voucher (once per
     * account, server-side). It is picked for this checkout right away and announced as a pop-in notification.
     */
    public function surpriseVoucher(VoucherServiceInterface $vouchers): void
    {
        $voucher = $vouchers->surprise($this->signedIn());

        if ($voucher === null) {
            $this->skipRender();

            return;
        }

        $this->voucher_id = $voucher->id;
        $this->dispatch('voucher-arrived', percent: $voucher->percent, code: $voucher->code);
    }

    /**
     * Pick a voucher for this checkout, or none.
     */
    public function useVoucher(?int $voucher_id = null): void
    {
        $this->voucher_id = $voucher_id;
        $this->voucher_auto = $voucher_id !== null;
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
    public function render(PricingServiceInterface $pricing, PaymentGatewayInterface $gateway, ReferralServiceInterface $referrals, PremiumShowcaseServiceInterface $showcase, VoucherServiceInterface $vouchers): View
    {
        $user = Auth::user();
        $wallet = $user instanceof User ? $vouchers->usable($user) : collect();
        $picked = $wallet->firstWhere('id', $this->voucher_id);

        if ($this->voucher_id !== null && $picked === null) {
            $this->voucher_id = null;
        }

        // The wallet is sorted best first, so the auto pick is the biggest discount.
        $best = $wallet->first();

        if ($picked === null && $this->voucher_auto && $best instanceof UserVoucher) {
            $picked = $best;
            $this->voucher_id = $best->id;
        }

        $promo_discount = 0;
        $promo_error = null;
        $boost = $user instanceof User ? $vouchers->bestBoost($user) : null;

        if ($user !== null && trim($this->promo) !== '') {
            $quote = $pricing->quote($this->selected);

            try {
                $promo_discount = $quote === null ? 0 : $referrals->apply($user, $this->promo, $quote)['discount'];
            } catch (PaymentException $exception) {
                $promo_error = $exception->getMessage();
            }
        }

        // Revisi 2026-12-06: the Diamond section shows the referral and Lucky Draw percent that stack on its prices.
        $coin_promo_error = null;
        $coin_referral_percent = 0;

        if ($user !== null && trim($this->coin_promo) !== '') {
            try {
                $referrals->applyToDiamond($user, $this->coin_promo, 0);
                $coin_referral_percent = ReferralService::PERCENT;
            } catch (PaymentException $exception) {
                $coin_promo_error = $exception->getMessage();
            }
        }

        // Discounts stack in the same order as CheckoutService::start(): referral, then the voucher, then the gacha
        // boost, each on what is left.
        $base_amount = $pricing->quote($this->selected)->amount ?? 0;
        $after_referral = max(0, $base_amount - $promo_discount);
        $voucher_discount = $picked instanceof UserVoucher ? $vouchers->discount($picked, $after_referral) : 0;
        $after_first = max(0, $after_referral - $voucher_discount);
        $boost_discount = $boost instanceof UserVoucher ? $vouchers->discount($boost, $after_first) : 0;
        // Same floor as CheckoutService::start() (keputusan Farhan 2026-12-08): the last discount gives way first.
        $floor = $pricing->proFloor($base_amount);

        if ($after_first - $boost_discount < $floor) {
            $boost_discount = max(0, $after_first - $floor);

            if ($after_first < $floor) {
                $voucher_discount = max(0, $after_referral - $floor);
                $after_first = $after_referral - $voucher_discount;
                $boost_discount = 0;
            }
        }

        $diamond_boost = $user instanceof User ? $vouchers->bestDiamondBoost($user) : null;

        $view = view('livewire.premium.index', [
            'in_app' => $user !== null,
            'testimonials' => $showcase->testimonials(),
            'mentee_count' => $showcase->menteeCount(),
            'quotes' => $pricing->quotes(),
            'snap' => $gateway->clientConfig(),
            'promo_discount' => $promo_discount,
            'promo_error' => $promo_error,
            'has_pro' => $user?->hasPro() ?? false,
            'wallet' => $wallet,
            'picked_voucher' => $picked,
            'voucher_discount' => $voucher_discount,
            'boost' => $boost,
            'boost_discount' => $boost_discount,
            'final_total' => $after_first - $boost_discount,
            'spins_left' => $user instanceof User ? $vouchers->spinsLeft($user) : 0,
            'effort' => $user instanceof User ? $this->effort($user) : null,
            'pitch' => $user instanceof User && ! $user->hasPro() ? $this->pitch($user) : null,
            'limits' => [
                'free' => (int) config('plans.free.max_scholarships', 2),
                'pro' => (int) config('plans.pro.max_scholarships', 7),
                'max' => (int) config('plans.max.max_scholarships', 12),
            ],
            'pro_until' => $user?->proSubscription?->active_until,
            'coin_packs' => $pricing->coinPacks(),
            'coin_custom' => $pricing->coinCustomSettings(),
            'coin_balance' => $user instanceof User ? (int) $user->coin_balance : 0,
            'coin_referral_percent' => $coin_referral_percent,
            'coin_promo_error' => $coin_promo_error,
            'coin_boost_percent' => (int) $diamond_boost?->percent,
            'diamond_boost' => $diamond_boost,
            'diamond_spins_left' => $user instanceof User ? $vouchers->spinsLeft($user, VoucherServiceInterface::TARGET_DIAMOND) : 0,
        ]);

        // Picked here, not with #[Layout]: the attribute would override the choice made in render().
        return $view->layout($user !== null ? 'layouts::app' : 'layouts.public');
    }

    /**
     * What the mentee already did in Skular and what is still open (loss aversion, always real numbers).
     *
     * @return array{items: array<int, array{icon: string, label: string, value: int}>, open: int, nearest: array{name: string, left: int, url: string}|null, days: int}
     */
    private function effort(User $user): array
    {
        $application_ids = $user->scholarshipApplications()->pluck('id');
        $essay_needed = $user->scholarshipApplications()->with('scholarship')->get()
            ->filter(fn ($application): bool => $application->scholarship->selectionNeeds()['esai'])->count()
            * count((array) config('journey.essay.blocks', []));
        $essay_done = EssayBlock::query()->whereIn('scholarship_application_id', $application_ids)->where('is_done', true)->count();
        $berkas_done = ChecklistItem::query()->whereIn('scholarship_application_id', $application_ids)->where(fn ($query) => $query->where('is_done', true)->orWhereNotNull('vault_document_id'))->count();
        $berkas_open = ChecklistItem::query()->whereIn('scholarship_application_id', $application_ids)->where('is_done', false)->whereNull('vault_document_id')->count();

        return [
            'items' => [
                ['icon' => 'academic-cap', 'label' => __('beasiswa dipilih'), 'value' => $application_ids->count()],
                ['icon' => 'trophy', 'label' => __('pengalaman ditulis'), 'value' => JourneyExperience::query()->where('user_id', $user->id)->count()],
                ['icon' => 'pencil-square', 'label' => __('blok esai beres'), 'value' => $essay_done],
                ['icon' => 'clipboard-document-check', 'label' => __('berkas siap'), 'value' => $berkas_done],
                ['icon' => 'bolt', 'label' => __('Try Out dikerjakan'), 'value' => $user->tryoutAttempts()->count()],
            ],
            'open' => $berkas_open + max(0, $essay_needed - $essay_done),
            'nearest' => $this->nearestScholarship($user),
            'days' => max(1, (int) $user->created_at?->diffInDays(now())),
        ];
    }

    /**
     * One strong message for this mentee (revisi 2026-12-10, Farhan: "satu pesan kuat yang paling sesuai perilaku dan
     * kebutuhan user"): the Pro benefit that matches what they did last, always from features that exist.
     *
     * @return array{icon: string, title: string, text: string}
     */
    private function pitch(User $user): array
    {
        $free_max = (int) config('plans.free.max_scholarships', 2);
        $pro_max = (int) config('plans.pro.max_scholarships', 7);
        $selected = $user->scholarshipApplications()->count();

        if ($selected >= $free_max) {
            return [
                'icon' => 'academic-cap',
                'title' => __('Kamu sudah pilih :n beasiswa. Kejar sampai :pro sekaligus.', ['n' => $selected, 'pro' => $pro_max]),
                'text' => __('Data, esai, dan berkasmu dipakai ulang di semua beasiswa pilihan.'),
            ];
        }

        $nearest = $this->nearestScholarship($user);

        if ($nearest !== null) {
            return [
                'icon' => 'pencil-square',
                'title' => __(':name tinggal :n langkah lagi.', ['name' => $nearest['name'], 'n' => $nearest['left']]),
                'text' => __('Pro membuka contoh esai, format berkas, dan Paket Daftar biar cepat beres.'),
            ];
        }

        if ($user->tryoutAttempts()->exists()) {
            return [
                'icon' => 'chart-bar',
                'title' => __('Hasil Try Out-mu sudah menunggu.'),
                'text' => __('Pro membuka skor, pembahasan tiap soal, dan mode Pelajari soal.'),
            ];
        }

        return [
            'icon' => 'rocket-launch',
            'title' => __('Daftar :pro beasiswa sekaligus, sekali isi.', ['pro' => $pro_max]),
            'text' => __('Esai, berkas, dan Paket Daftar rapi untuk tiap beasiswa.'),
        ];
    }

    /**
     * The picked scholarship closest to done (revisi 2026-12-06 malam, Farhan: "Tinggal 34 langkah" felt like too
     * much, so only the one that is almost finished is named), with a link to its first open part.
     *
     * @return array{name: string, left: int, url: string}|null
     */
    private function nearestScholarship(User $user): ?array
    {
        $blocks = count((array) config('journey.essay.blocks', []));
        $best = null;

        foreach ($user->scholarshipApplications()->with('scholarship')->get() as $application) {
            $berkas = ChecklistItem::query()->where('scholarship_application_id', $application->id)->where('is_done', false)->whereNull('vault_document_id')->count();
            $essay = $application->scholarship->selectionNeeds()['esai']
                ? max(0, $blocks - EssayBlock::query()->where('scholarship_application_id', $application->id)->where('is_done', true)->count())
                : 0;
            $left = $berkas + $essay;

            if ($left > 0 && ($best === null || $left < $best['left'])) {
                $best = [
                    'name' => (string) $application->scholarship->scholarship_name,
                    'left' => $left,
                    'url' => $berkas > 0 ? route('dashboard', ['jalur' => $application->id]).'#langkah-berkas' : route('jalur.esai', $application),
                ];
            }
        }

        return $best;
    }

    /**
     * The signed-in mentee (voucher actions need an account).
     */
    private function signedIn(): User
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }
}
