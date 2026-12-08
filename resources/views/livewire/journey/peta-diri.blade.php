{{-- Result of Langkah 2 (App\Livewire\Journey\PetaDiri), port of the ESTAFET PetaDiriView. --}}
@php
    $swot = [
        ['swot.s', __('Kekuatan'), 'arrow-trending-up', 'bg-leaf-soft text-leaf-ink', 'bg-leaf'],
        ['swot.w', __('Kelemahan'), 'exclamation-triangle', 'bg-coral-soft text-coral-ink', 'bg-coral'],
        ['swot.o', __('Peluang'), 'map', 'bg-sky-soft text-sky-ink', 'bg-sky'],
        ['swot.t', __('Tantangan'), 'shield-check', 'bg-honey-soft text-honey-ink', 'bg-honey'],
    ];
    $ikigai = [
        [__('Suka'), 'ikigai.suka', 'bg-tangerine'],
        [__('Kuasai'), 'ikigai.kuasai', 'bg-sky'],
        [__('Dibutuhkan'), 'ikigai.butuh', 'bg-gold'],
    ];
@endphp

<div class="mx-auto w-full max-w-[920px] space-y-5">
    <x-ui.page-hero tone="navy" :back="route('journey.index')" :center="__('Hasil langkah 2')" :badge="__('Kompas diri terbuka')" data-tour="ikigai">
        <div class="grid grid-cols-1 items-center gap-4 pt-2 sm:grid-cols-[minmax(0,340px)_1fr]">
            <svg viewBox="0 0 320 280" class="w-full" role="img" aria-label="{{ __('Ikigai: suka, kuasai, dibutuhkan') }}">
                <circle cx="118" cy="110" r="88" fill="var(--color-tangerine)" fill-opacity="0.9" />
                <circle cx="202" cy="110" r="88" fill="var(--color-sky)" fill-opacity="0.75" />
                <circle cx="160" cy="180" r="88" fill="var(--color-gold)" fill-opacity="0.8" />
                <circle cx="160" cy="140" r="22" fill="#fff" />
                <path d="M160 127 l6 13 -6 13 -6 -13z" fill="var(--color-navy)" />
                <text x="62" y="80" font-size="13" font-weight="700" fill="var(--color-tangerine-ink)">{{ __('Suka') }}</text>
                <text x="222" y="80" font-size="13" font-weight="700" fill="#fff">{{ __('Kuasai') }}</text>
                <text x="140" y="246" font-size="13" font-weight="700" fill="var(--color-honey-ink)">{{ __('Butuh') }}</text>
            </svg>
            <div class="space-y-2.5">
                @foreach ($ikigai as $position => [$label, $key, $dot])
                    <div class="sk-rise sk-rise-{{ $position + 1 }} flex gap-3 rounded-2xl bg-white/8 p-3">
                        <span class="mt-1 size-3 shrink-0 rounded-full {{ $dot }}"></span>
                        <div>
                            <p class="font-display text-xs font-bold text-white/60">{{ $label }}</p>
                            <p class="text-sm leading-snug text-white">{{ $snapshot->answer($key) ?: __('Belum diisi') }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </x-ui.page-hero>

    <x-journey.why step="nyambung" />

    <section class="sk-rise sk-rise-1 rounded-[28px] border-2 border-gold bg-white p-6">
        <p class="font-display text-[13px] font-bold text-gold-deep">{{ __('Titik temu') }}</p>
        <p class="mt-1 text-[22px] leading-snug font-bold text-ink">{{ $snapshot->answer('ikigai.titik_temu') ?: __('Belum diisi') }}</p>
        <p class="mt-3 inline-block rounded-xl bg-tangerine-soft px-3 py-2 font-display text-[13px] font-bold text-tangerine-ink">{{ __('Kompas untuk esai dan wawancara') }}</p>
    </section>

    <div class="grid gap-5 lg:grid-cols-2" data-tour="swot">
        <section class="grid grid-cols-2 gap-3">
            @foreach ($swot as $position => [$key, $label, $icon, $tile, $chip])
                <div class="sk-rise sk-rise-{{ $position + 1 }} rounded-[22px] p-4 {{ $tile }}">
                    <span class="grid size-8 place-items-center rounded-xl text-white {{ $chip }}"><x-icons.app-icon :name="$icon" class="size-4" /></span>
                    <p class="mt-3 font-display text-sm font-bold">{{ $label }}</p>
                    <p class="mt-1 line-clamp-3 text-[13px] leading-snug text-ink/80">{{ $snapshot->answer($key) ?: __('Belum diisi') }}</p>
                </div>
            @endforeach
        </section>

        <section class="sk-rise sk-rise-2 relative overflow-hidden rounded-[28px] bg-navy p-6 text-white">
            <span class="absolute -top-6 -right-6 size-24 rounded-full bg-gold" aria-hidden="true"></span>
            <span class="absolute top-10 -right-10 size-20 rounded-full bg-sky/70" aria-hidden="true"></span>
            <p class="relative text-[13px] font-semibold text-white/60">{{ __('Benang merahmu') }}</p>
            <ol class="relative mt-4 space-y-4">
                @foreach ($snapshot->thread() as $position => $part)
                    <li class="flex gap-3">
                        <span @class(['mt-0.5 grid size-7 shrink-0 place-items-center rounded-full font-display text-xs font-bold', 'bg-gold text-ink' => $position === 2, 'bg-white text-navy' => $position !== 2])>{{ $position + 1 }}</span>
                        <div>
                            <p class="font-display text-xs font-bold text-white/60">{{ $part['label'] }}</p>
                            <p class="text-[15px] leading-snug font-semibold">{{ $part['text'] ?: __('Belum diisi') }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    </div>

    <x-ui.cta-bar>
        <x-actions.link-button size="lg" class="flex-1" icon-trailing="arrow-right" :href="$snapshot->l3a_done ? route('profile.self') : route('journey.question', ['key' => 'arah.keresahan'])" wire:navigate>
            {{ $snapshot->l3a_done ? __('Lihat profil diri') : __('Lanjut ke arah') }}
        </x-actions.link-button>
    </x-ui.cta-bar>
</div>
