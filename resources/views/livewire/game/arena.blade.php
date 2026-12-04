{{-- Skular Arena (App\Livewire\Game\Arena): the 3D battle game from public/games/arena in a frame. The game reads and
     changes Koin Skular only through ArenaWalletController (session auth); this page shows the wallet, a full-screen
     button and the link to top up in Toko. --}}
@use('App\Support\Rupiah')

<div class="mx-auto flex w-full max-w-6xl flex-col gap-3" data-test="arena-page" x-data="{ full: false }">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <x-actions.link-button :href="route('game.index')" wire:navigate variant="outline" icon="arrow-left" data-sfx="back">{{ __('Game') }}</x-actions.link-button>
            <h1 class="font-display text-xl font-black text-brand-ink">{{ __('Skular Arena') }}</h1>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="sk-glass-pill inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 font-display text-sm font-black text-brand-ink" data-test="arena-coins">
                <x-icons.app-icon name="currency-dollar" variant="s" class="size-4 text-honey" />
                <span class="num">{{ number_format($state['coins'], 0, ',', '.') }}</span> {{ __('Koin') }}
            </span>
            <span class="sk-glass-pill inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 font-display text-sm font-black text-brand-ink">
                <x-icons.app-icon name="bolt" variant="s" class="size-4 text-tangerine" />
                <span class="num">{{ number_format($state['xp'], 0, ',', '.') }}</span> XP
            </span>
            @if (config('pricing.enabled'))
                <x-actions.link-button :href="route('premium').'#koin'" icon="plus" data-test="arena-topup">{{ __('Isi Koin') }}</x-actions.link-button>
            @endif
        </div>
    </div>

    <div class="relative overflow-hidden rounded-[22px] border-2 border-brand-line bg-navy" x-bind:class="full ? 'fixed inset-0 z-50 rounded-none border-0' : ''">
        <iframe
            src="{{ asset('games/arena/index.html') }}"
            title="{{ __('Skular Arena') }}"
            class="block h-[calc(100dvh-11rem)] min-h-[26rem] w-full"
            x-bind:class="full ? 'h-dvh' : ''"
            allow="fullscreen; autoplay"
            data-sfx="none"
            data-test="arena-frame"
        ></iframe>
        <button type="button" x-on:click="full = ! full" data-sfx="none"
            class="sk-glass-dark absolute end-3 bottom-3 rounded-full px-3 py-1.5 font-display text-xs font-black text-white"
            x-text="full ? @js(__('Tutup layar penuh')) : @js(__('Layar penuh'))"></button>
    </div>

    <p class="text-xs text-zinc-500">
        {{ __('1 Koin = :rp. Koin dipakai untuk skin, peti, dan pass di Arena. Main sampai selesai dapat XP Skular (maks :n match per hari). Hadiah Koin gratis dari game maks :free Koin per hari.', [
            'rp' => Rupiah::format($rupiah_per_coin),
            'n' => (int) config('coins.arena.xp_matches_per_day', 5),
            'free' => (int) config('coins.arena.daily_free_coins', 60),
        ]) }}
    </p>
</div>
