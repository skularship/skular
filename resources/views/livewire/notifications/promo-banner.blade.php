{{-- Running promo banner (App\Livewire\Notifications\PromoBanner, revisi 2026-12-07). Slides rotate with the
     skBillboard helper (fx.js, pauses on hover and when the tab is hidden).
     - variant "top": a slim pill next to the notification bell (desktop).
     - variant "sidebar": a card above the account, with a picture area and a close button (hidden for the session).
     Data: $slides (PromoBannerService), $variant.
     Keputusan Farhan 2026-12-08 ("rapikan tampilan monetisasi"): hidden on step pages ([data-step-page]: Daftar,
     Kenali Diri, Jalur), so a mentee there only sees the steps, Pro and Diamond. Checked again after wire:navigate
     because the banner is persisted across pages. --}}
<div
    x-data="{ step_page: !! document.querySelector('[data-step-page]') }"
    x-on:livewire:navigated.document="step_page = !! document.querySelector('[data-step-page]')"
    x-show="! step_page"
>
    @if ($slides !== [])
        @if ($variant === 'sidebar')
            <div x-data="{ hidden: sessionStorage.getItem('skular.promo.sidebar') === '1' }" x-show="! hidden">
            <section
                x-data="skBillboard({{ count($slides) }}, 5600, 'promo-sidebar')"
                x-on:mouseenter="paused = true"
                x-on:mouseleave="paused = false"
                class="relative mb-3 overflow-hidden rounded-[22px] bg-navy text-white shadow-[0_4px_0_var(--color-brand-line)]"
                aria-roledescription="carousel"
                aria-label="{{ __('Promo buat kamu') }}"
                data-test="promo-sidebar"
            >
                <div class="relative h-[8.5rem]">
                    @foreach ($slides as $slide)
                        @php $tag = $slide['url'] ? 'a' : 'div'; @endphp
                        <{{ $tag }}
                            @if ($slide['url']) href="{{ $slide['url'] }}" @if ($slide['kind'] !== 'arena') wire:navigate @endif @endif
                            class="sk-billboard__slide absolute inset-0 flex flex-col justify-end overflow-hidden p-3.5"
                            x-bind:data-pos="pos({{ $loop->index }})"
                            data-pos="{{ $loop->first ? 'now' : 'next' }}"
                            x-bind:aria-hidden="now === {{ $loop->index }} ? 'false' : 'true'"
                            x-on:click="$store.sidebar.open = false"
                            data-sfx="next"
                            data-test="promo-slide-{{ $slide['kind'] }}"
                        >
                            @if ($slide['image'])
                                <img src="{{ $slide['image'] }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover opacity-70" />
                                <span class="absolute inset-0 bg-navy/50"></span>
                            @else
                                <span @class(['absolute inset-0 opacity-90', $slide['grad']])></span>
                                <span class="absolute -end-4 -top-4 grid size-20 place-items-center rounded-full bg-white/15">
                                    <x-icons.app-icon :name="$slide['icon']" variant="s" class="size-9 text-white/90" />
                                </span>
                            @endif
                            <span class="relative sk-text-lift font-display text-[0.6875rem] font-black tracking-wide text-white/90 uppercase">{{ $slide['label'] }}</span>
                            <span @class(['relative font-display leading-tight font-black', 'text-[0.8125rem]' => $slide['kind'] === 'testimoni', 'text-[1.0625rem]' => $slide['kind'] !== 'testimoni'])>{{ $slide['title'] }}</span>
                            @if ($slide['body'])
                                <span class="relative mt-0.5 truncate text-[0.6875rem] text-white/80">{{ $slide['body'] }}</span>
                            @endif
                        </{{ $tag }}>
                    @endforeach
                </div>

                <button type="button" x-on:click="hidden = true; sessionStorage.setItem('skular.promo.sidebar', '1')" class="absolute start-2 top-2 grid size-7 place-items-center rounded-full bg-navy/45 text-white hover:bg-navy/70" aria-label="{{ __('Tutup promo') }}" data-sfx="back" data-fx="none">
                    <x-icons.app-icon name="x-mark" class="size-3.5" />
                </button>
                @if (count($slides) > 1)
                    <div class="absolute end-3 bottom-2 flex gap-1" data-fx="none">
                        @foreach ($slides as $slide)
                            <button type="button" x-on:click="go({{ $loop->index }})" class="h-1 rounded-full transition-all" x-bind:class="now === {{ $loop->index }} ? 'w-4 bg-white' : 'w-1 bg-white/45'" aria-label="{{ __('Promo ke-:n', ['n' => $loop->iteration]) }}" data-sfx="none"></button>
                        @endforeach
                    </div>
                @endif
            </section>
            </div>
        @else
            <section
                x-data="skBillboard({{ count($slides) }}, 4800, 'promo-top')"
                x-on:mouseenter="paused = true"
                x-on:mouseleave="paused = false"
                class="relative h-10 w-[22rem] max-w-full overflow-hidden rounded-xl border border-brand-line bg-white"
                aria-roledescription="carousel"
                aria-label="{{ __('Promo buat kamu') }}"
                data-test="promo-top"
            >
                @foreach ($slides as $slide)
                    @php $tag = $slide['url'] ? 'a' : 'div'; @endphp
                    <{{ $tag }}
                        @if ($slide['url']) href="{{ $slide['url'] }}" @if ($slide['kind'] !== 'arena') wire:navigate @endif @endif
                        class="sk-billboard__slide absolute inset-0 flex items-center gap-2 ps-1 pe-3"
                        x-bind:data-pos="pos({{ $loop->index }})"
                        data-pos="{{ $loop->first ? 'now' : 'next' }}"
                        x-bind:aria-hidden="now === {{ $loop->index }} ? 'false' : 'true'"
                        data-sfx="next"
                    >
                        <span @class(['grid size-8 shrink-0 place-items-center rounded-lg', $slide['grad'], 'text-white' => $slide['grad'] !== 'sk-grad-sunrise', 'text-brand-ink' => $slide['grad'] === 'sk-grad-sunrise'])>
                            <x-icons.app-icon :name="$slide['icon']" variant="s" class="size-4" />
                        </span>
                        <span class="min-w-0 flex-1 truncate font-display text-[0.8125rem] font-extrabold text-brand-ink">{{ $slide['title'] }}</span>
                        @if ($slide['url'])
                            <span class="shrink-0 font-display text-xs font-black text-brand-teal-deep">{{ $slide['cta'] }}</span>
                        @endif
                    </{{ $tag }}>
                @endforeach
            </section>
        @endif
    @endif
</div>
