{{-- Feedback nudge (keputusan Farhan 2026-12-10, "lebih dorong user mengisi feedback kalau sudah lama/sering"): wraps
     a short feedback row (Jelas / Bingung, rating). Once the mentee has looked at it for `seconds` (only while it is
     visible) or opened it `visits` times (per browser), an unanswered row lights up with a short ask. No server calls.
     Props: store (localStorage id), answered, seconds, visits, ask (the line shown when lit). --}}
@props([
    'store',
    'answered' => false,
    'seconds' => 25,
    'visits' => 3,
    'ask' => null,
])

<div
    x-data="{
        lit: false,
        seen: 0,
        shown: false,
        init() {
            if (@js((bool) $answered)) { return; }
            const store = 'skular.fb.' + @js((string) $store);
            const tick = () => {
                const visible = this.$el.offsetParent !== null;
                if (visible && ! this.shown) {
                    this.shown = true;
                    const count = (parseInt(localStorage.getItem(store) || '0', 10) || 0) + 1;
                    localStorage.setItem(store, String(count));
                    if (count >= {{ (int) $visits }}) { this.lit = true; }
                }
                if (! visible) { this.shown = false; return; }
                this.seen += 2;
                if (this.seen >= {{ (int) $seconds }}) { this.lit = true; }
            };
            tick();
            const timer = setInterval(() => { this.lit ? clearInterval(timer) : tick() }, 2000);
        },
    }"
    x-bind:class="lit && 'sk-fb-nudge'"
    {{ $attributes->class(['relative rounded-2xl transition']) }}
>
    @unless ($answered)
        <p x-show="lit" x-cloak x-transition.opacity class="mb-1.5 flex items-center justify-center gap-1 text-center font-display text-xs font-extrabold text-brand-orange" data-test="feedback-nudge">
            <x-icons.app-icon name="hand-raised" class="size-4" />{{ $ask ?? __('Udah dibaca? Satu ketukan bantu kami bikin ini lebih jelas.') }}
        </p>
    @endunless
    {{ $slot }}
</div>
