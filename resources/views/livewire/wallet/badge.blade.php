{{-- Diamond + EXP badge (App\Livewire\Wallet\Badge, revisi 2026-12-08): always visible at the top of the mentee app.
     Tapping it opens today's missions (Klaim) and links to the Diamond shop. When the numbers grow, a small "+n"
     bubble floats up from the badge (.sk-wallet-gain). The browser reports small actions with
     window.dispatchEvent(new CustomEvent('skular:mission', { detail: 'browse' | 'game' })); only the visible badge
     sends them, and the server caps them. Data: $summary (diamonds, xp, level, claimable), $missions. --}}
<div class="relative" data-test="wallet-badge"
    x-data="{
        panel: false,
        gains: [],
        gain(amount, unit) {
            if (amount <= 0) return;
            const id = Date.now() + Math.random();
            this.gains.push({ id, text: '+' + amount + ' ' + unit });
            setTimeout(() => this.gains = this.gains.filter((g) => g.id !== id), 1600);
            const rect = this.$el.getBoundingClientRect();
            window.skularParticles?.burst?.({
                x: rect.left + rect.width / 2,
                y: rect.top + rect.height / 2,
                count: unit === 'Diamond' ? 26 : 16,
                speed: 320,
                life: 1.4,
                colors: unit === 'Diamond'
                    ? ['--color-brand-teal-light', '--color-brand-teal', '#fff']
                    : ['--color-brand-amber', '--color-brand-orange', '--color-brand-gold'],
                shapes: ['diamond', 'circle'],
            });
        },
    }"
    x-init="
        $watch('$wire.xp', (now, before) => gain(now - before, 'EXP'));
        $watch('$wire.diamonds', (now, before) => gain(now - before, 'Diamond'));
    "
    x-on:keydown.escape.window="panel = false"
    x-on:click.outside="panel = false"
    x-on:small-win.window.debounce.400ms="$wire.$refresh()"
    x-on:skular:mission.window="if ($el.offsetParent !== null) $wire.report($event.detail)"
>
    <button type="button" x-on:click="panel = ! panel; if (panel) $wire.open()"
        class="relative flex h-10 items-center gap-2.5 rounded-xl border border-brand-line bg-white px-3 font-display max-[400px]:gap-1.5 max-[400px]:px-2 text-sm font-black text-brand-ink transition hover:bg-brand-cream"
        aria-label="{{ __(':d Diamond, :x EXP. Buka misi harian', ['d' => $summary['diamonds'], 'x' => $summary['xp']]) }}"
        x-bind:aria-expanded="panel ? 'true' : 'false'" data-sfx="select" data-test="wallet-badge-button">
        <span class="flex items-center gap-1"><x-icons.diamond class="size-5" :glint="false" /><span class="num" data-test="wallet-diamonds">{{ number_format($summary['diamonds'], 0, ',', '.') }}</span></span>
        <span class="h-4 w-px bg-brand-line max-[359px]:hidden" aria-hidden="true"></span>
        <span class="flex items-center gap-1 max-[359px]:hidden"><x-icons.app-icon name="bolt" variant="s" class="size-4 text-brand-orange" /><span class="num" data-test="wallet-xp">{{ number_format($summary['xp'], 0, ',', '.') }}</span><span class="hidden text-xs text-zinc-500 sm:inline">EXP</span></span>
        @if ($summary['claimable'] > 0)
            <span class="absolute -top-1.5 -right-1.5 grid size-5 place-items-center rounded-full bg-coral font-display text-[0.6875rem] font-black text-white ring-2 ring-white" data-test="wallet-claimable">{{ $summary['claimable'] }}</span>
        @endif
    </button>

    <template x-for="item in gains" :key="item.id">
        <span class="sk-wallet-gain pointer-events-none absolute top-0 left-1/2 rounded-full bg-brand-ink px-2 py-0.5 font-display text-xs font-black whitespace-nowrap text-white" x-text="item.text" aria-hidden="true"></span>
    </template>

    <div x-show="panel" x-cloak
        class="sk-pop-in fixed inset-x-3 top-20 z-50 max-h-[75vh] overflow-y-auto rounded-[22px] border-2 border-brand-line bg-white p-4 shadow-[0_6px_0_var(--color-brand-line),0_24px_60px_-20px_rgb(9_9_11/0.4)] sm:absolute sm:inset-x-auto sm:top-[calc(100%+10px)] sm:right-0 sm:w-[360px]"
        role="dialog" aria-label="{{ __('Diamond dan misi harian') }}" data-test="wallet-panel">
        <div class="flex items-center gap-3 rounded-2xl bg-navy p-3 text-white">
            <x-icons.diamond class="size-10" />
            <div class="min-w-0 flex-1">
                <p class="font-display text-xs font-black text-white/70">{{ __('Diamond kamu') }}</p>
                <p class="num font-display text-2xl leading-none font-black">{{ number_format($summary['diamonds'], 0, ',', '.') }}</p>
            </div>
            <div class="text-right">
                <p class="font-display text-xs font-black text-white/70">{{ $summary['level'] }}</p>
                <p class="num font-display text-base font-black text-gold">{{ number_format($summary['xp'], 0, ',', '.') }} EXP</p>
            </div>
        </div>

        <x-wallet.earn-ways :ways="$earn_ways" compact class="mt-4" />

        {{-- Free Diamond events the team placed here (Event Diamond gratis). --}}
        <livewire:wallet.diamond-events place="wallet" :compact="true" />

        <p class="mt-4 mb-2 font-display text-base font-black text-brand-ink">{{ __('Misi hari ini') }}</p>
        <div wire:loading.flex wire:target="open" class="sk-dot-wave items-center justify-center gap-1.5 py-6" aria-hidden="true">
            <span class="size-2 rounded-full bg-brand-teal"></span><span class="size-2 rounded-full bg-brand-orange"></span><span class="size-2 rounded-full bg-brand-gold"></span>
        </div>
        <ul wire:loading.remove wire:target="open" class="flex flex-col gap-2">
            @foreach ($missions as $mission)
                <li wire:key="mission-{{ $mission['key'] }}" @class(['flex items-center gap-3 rounded-2xl border-2 p-2.5', 'border-leaf/30 bg-leaf-soft/50' => $mission['claimed'], 'border-brand-line' => ! $mission['claimed']]) data-test="mission-{{ $mission['key'] }}">
                    <span @class(['grid size-9 shrink-0 place-items-center rounded-xl', 'bg-leaf text-white' => $mission['done'], 'bg-brand-cream text-zinc-400' => ! $mission['done']])>
                        <x-icons.app-icon :name="$mission['done'] ? 'check' : 'flag'" variant="s" class="size-4" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="font-display text-sm leading-snug font-extrabold text-brand-ink">{{ $mission['title'] }}</p>
                        <p class="text-xs text-zinc-500">{{ $mission['hint'] }}</p>
                    </div>
                    @if ($mission['claimed'])
                        <span class="font-display text-xs font-black text-leaf-ink">{{ __('Beres') }}</span>
                    @elseif ($mission['done'])
                        <button type="button" wire:click="claim('{{ $mission['key'] }}')" wire:loading.attr="disabled" data-sfx="none" class="rounded-xl sk-btn-3d sk-btn--primary px-3 py-1.5 text-xs" data-test="mission-claim-{{ $mission['key'] }}">{{ __('Klaim +:xp', ['xp' => $mission['xp']]) }}</button>
                    @else
                        <a href="{{ $mission['url'] }}" wire:navigate class="shrink-0 font-display text-xs font-black text-brand-teal hover:underline">{{ __('Gas') }}</a>
                    @endif
                </li>
            @endforeach
        </ul>
        <p class="mt-2 text-xs text-zinc-500">{{ __('Beresin semua misi, pasti dapat Diamond.') }}</p>

        <a href="{{ route('diamond.index') }}" wire:navigate class="mt-3 flex items-center justify-between rounded-2xl bg-brand-cream p-3 font-display text-sm font-black text-brand-ink transition hover:bg-brand-cream-deep" data-test="wallet-shop-link">
            <span class="flex items-center gap-2"><x-icons.diamond class="size-5" :glint="false" />{{ __('Tukar Diamond') }}</span>
            <x-icons.app-icon name="arrow-right" class="size-4" />
        </a>
    </div>
</div>
