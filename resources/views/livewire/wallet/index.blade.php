{{-- Diamond page (App\Livewire\Wallet\Index, revisi 2026-12-08): balance, the ways to earn Diamond with today's missions (one list, EXP hidden since 2026-12-09), the Diamond shop for
     extra services and the top-up link. Diamond prices only, never a rupiah rate. Data: $summary, $missions, $items,
     $history, $can_top_up. --}}
<div class="mx-auto flex w-full max-w-4xl flex-col gap-6">
    <section class="relative overflow-hidden rounded-[28px] bg-navy p-6 text-white" data-test="diamond-hero">
        {{-- QC mobile 2026-12-06: the balance keeps its width on phones; the level/EXP card drops to its own row. --}}
        <div class="flex flex-wrap items-center gap-x-5 gap-y-4">
            <x-icons.diamond class="size-16 sk-diamond--float sm:size-20" />
            <div class="min-w-[10rem] flex-1">
                <p class="font-display text-xs font-black tracking-wide text-gold">{{ __('DIAMOND SKULAR') }}</p>
                <p class="num font-display text-5xl leading-none font-black" data-test="diamond-balance">{{ number_format($summary['diamonds'], 0, ',', '.') }}</p>
                <p class="mt-2 text-sm text-white/75">{{ __('Kumpulkan dari usaha dan misi.') }}</p>
            </div>
        </div>
        @if ($can_top_up)
            <x-actions.link-button :href="route('premium').'#diamond'" wire:navigate icon="plus" class="mt-5" data-test="diamond-top-up">{{ __('Isi Diamond') }}</x-actions.link-button>
        @endif
    </section>


    @if (config('pricing.enabled'))
        <livewire:wallet.coin-shop />
    @endif

    <section id="cara-dapat">
        {{-- Revisi 2026-12-09 (Farhan): missions and the ways to earn Diamond are one clickable list, no EXP. --}}
        <x-wallet.earn-ways :ways="$earn_ways" :missions="$missions" />
    </section>

    <section data-test="diamond-shop">
        <h2 class="font-display text-xl font-black text-brand-ink">{{ __('Tukar Diamond') }}</h2>
        <p class="text-sm text-zinc-500">{{ __('Layanan tambahan buat persiapanmu.') }}</p>
        <div class="mt-4 grid gap-4 sm:grid-cols-3">
            @foreach ($items as $item)
                <article wire:key="shop-{{ $item['key'] }}" class="sk-card flex flex-col gap-2 p-5" x-reveal:up="{{ $loop->index }}" data-test="shop-item-{{ $item['key'] }}">
                    <span class="grid size-11 place-items-center rounded-2xl sk-grad-ocean text-white"><x-icons.app-icon :name="$item['icon']" variant="s" class="size-5" /></span>
                    <h3 class="font-display text-base font-black text-brand-ink">{{ $item['title'] }}</h3>
                    <p class="text-sm text-zinc-600">{{ $item['description'] }}</p>
                    {{-- Keputusan Farhan 2026-12-09: limited seats (shop_stocks) show the batch and the real seats left. --}}
                    @if (($item['label'] ?? null) || ($item['event_url'] ?? null))
                        <p class="text-xs font-semibold text-sky-ink">
                            @if ($item['event_url'] ?? null)
                                <a href="{{ $item['event_url'] }}" wire:navigate class="underline underline-offset-2">{{ $item['label'] ?: __('Lihat event') }}</a>
                            @else
                                {{ $item['label'] }}
                            @endif
                        </p>
                    @endif
                    @if (($item['stock'] ?? null) !== null && ! ($item['sold_out'] ?? false))
                        <span class="inline-flex w-fit items-center gap-1 rounded-full bg-coral-soft px-2.5 py-0.5 font-display text-xs font-black text-coral-ink" data-test="shop-stock-{{ $item['key'] }}">
                            <x-icons.app-icon name="fire" variant="s" class="size-3.5" />{{ __('Sisa :n kursi', ['n' => $item['stock']]) }}
                        </span>
                    @endif
                    @if ($item['sold_out'] ?? false)
                        <span class="mt-auto inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-brand-cream px-4 py-2.5 font-display text-sm font-extrabold text-zinc-500" data-test="shop-sold-out-{{ $item['key'] }}">
                            {{ __('Habis, tunggu batch berikutnya') }}
                        </span>
                    @elseif ($item['locked'] ?? false)
                        {{-- Revisi 2026-12-06 malam (Farhan): locked items show a padlock and cannot be bought. --}}
                        <span class="mt-auto inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-brand-cream px-4 py-2.5 font-display text-sm font-extrabold text-zinc-500" data-test="shop-locked-{{ $item['key'] }}">
                            <x-icons.app-icon name="lock-closed" variant="s" class="size-4" />{{ __('Segera hadir') }}
                        </span>
                    @elseif ($summary['diamonds'] < $item['cost'])
                        {{-- Revisi 2026-12-06: not enough Diamond opens the top-up sheet right here (Wallet\TopUpSheet). --}}
                        <x-actions.button type="button" variant="teal" x-on:click="Livewire.dispatch('diamond-short', { need: {{ (int) $item['cost'] }} })" data-sfx="select" class="mt-auto w-full justify-center" data-test="shop-redeem-{{ $item['key'] }}">
                            <span class="grid size-6 place-items-center rounded-full bg-white"><x-icons.diamond class="size-4" :glint="false" /></span>
                            <span class="num">{{ number_format($item['cost'], 0, ',', '.') }}</span>
                        </x-actions.button>
                    @else
                        <x-actions.button type="button" variant="teal" wire:click="redeem('{{ $item['key'] }}')" wire:loading.attr="disabled" wire:confirm="{{ __('Tukar :cost Diamond untuk :item?', ['cost' => number_format($item['cost'], 0, ',', '.'), 'item' => $item['title']]) }}"
                            data-sfx="none" class="mt-auto w-full justify-center" data-test="shop-redeem-{{ $item['key'] }}">
                            <span class="grid size-6 place-items-center rounded-full bg-white"><x-icons.diamond class="size-4" :glint="false" /></span>
                            <span class="num">{{ number_format($item['cost'], 0, ',', '.') }}</span>
                        </x-actions.button>
                    @endif
                    @if (! ($item['locked'] ?? false) && $summary['diamonds'] < $item['cost'])
                        <p class="text-center text-xs text-zinc-500">{{ __('Kurang :n Diamond lagi', ['n' => number_format($item['cost'] - $summary['diamonds'], 0, ',', '.')]) }}</p>
                    @endif
                </article>
            @endforeach
        </div>
    </section>

    @if ($history->isNotEmpty())
        <section class="sk-card p-5" data-test="diamond-history">
            <h2 class="font-display text-base font-black text-brand-ink">{{ __('Riwayat tukar') }}</h2>
            <ul class="mt-2 divide-y divide-brand-line">
                @foreach ($history as $row)
                    <li wire:key="history-{{ $row->id }}" class="flex items-center justify-between gap-3 py-2 text-sm">
                        <span class="text-brand-ink">{{ $row->itemTitle() }}</span>
                        <span class="text-zinc-500">{{ match ($row->status) { 'done' => __('Selesai'), 'cancelled' => __('Dibatalkan'), default => __('Diproses tim') } }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
