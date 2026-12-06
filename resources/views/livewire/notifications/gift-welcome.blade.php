{{-- Gift welcome (App\Livewire\Notifications\GiftWelcome): full-screen celebration of a team gift (Pro / Diamond),
     then the Pro tour once it closes. Renders nothing visible on its own; never shows a score. --}}
<div
    x-data="{
        celebration: @js($celebration),
        proTour: @js($pro_tour),
        startTour() {
            if (! this.proTour) { return; }
            this.proTour = false;
            window.setTimeout(() => window.dispatchEvent(new CustomEvent('product-tour:start', { detail: 'pro' })), 400);
        },
        init() {
            if (! this.celebration && ! this.proTour) { return; }
            window.addEventListener('skular:celebrate-closed', () => this.startTour(), { once: true });
            window.setTimeout(() => {
                if (this.celebration && window.skularCelebrate) {
                    window.skularCelebrate(this.celebration);
                } else if (document.querySelector('.sk-celebrate') === null) {
                    this.startTour();
                }
            }, 700);
        },
    }"
    data-test="gift-welcome"
>
    @if ($pro_tour || request()->query('tour') === 'pro')
        <livewire:onboarding.product-tour tour="pro" :key="'tour-pro'" />
    @endif
</div>
