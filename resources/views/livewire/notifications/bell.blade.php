{{-- Notification bell (App\Livewire\Notifications\Bell): a round button with the unread badge; the panel lists
     Event, Promo, "Coba fitur baru" and Info. The list loads on open (wire:click="open"). --}}
<div class="relative" x-data="{ panel: false }" x-on:keydown.escape.window="panel = false" x-on:click.outside="panel = false" data-test="notice-bell">
    <button
        type="button"
        x-on:click="panel = ! panel; if (panel) $wire.open()"
        class="relative grid size-10 place-items-center rounded-xl border border-brand-line bg-white text-brand-ink transition hover:bg-brand-cream"
        aria-label="{{ $unread > 0 ? __('Notifikasi, :count baru', ['count' => $unread]) : __('Notifikasi') }}"
        x-bind:aria-expanded="panel ? 'true' : 'false'"
        data-sfx="select"
        data-test="notice-bell-button"
    >
        <x-icons.app-icon name="bell" class="size-5" />
        @if ($unread > 0)
            <span class="num absolute -top-1.5 -right-1.5 grid min-w-5 place-items-center rounded-full bg-coral px-1 font-display text-[0.6875rem] font-black text-white ring-2 ring-white" data-test="notice-badge">{{ $unread > 9 ? '9+' : $unread }}</span>
        @endif
    </button>

    <div
        x-show="panel"
        x-cloak
        class="sk-pop-in fixed inset-x-3 top-20 z-50 max-h-[70vh] overflow-y-auto rounded-[22px] border-2 border-brand-line bg-white p-3 shadow-[0_6px_0_var(--color-brand-line),0_24px_60px_-20px_rgb(9_9_11/0.4)] sm:absolute sm:inset-x-auto sm:top-[calc(100%+10px)] sm:right-0 sm:w-[360px]"
        role="dialog"
        aria-label="{{ __('Notifikasi') }}"
        data-test="notice-panel"
    >
        <p class="px-2 pt-1 pb-2 font-display text-base font-black text-brand-ink">{{ __('Kabar buat kamu') }}</p>

        <div wire:loading.flex wire:target="open" class="items-center justify-center gap-1.5 py-6 sk-dot-wave" aria-hidden="true">
            <span class="size-2 rounded-full bg-brand-teal"></span><span class="size-2 rounded-full bg-brand-orange"></span><span class="size-2 rounded-full bg-brand-gold"></span>
        </div>

        @if ($promos !== [])
            <div wire:loading.remove wire:target="open" class="-mx-1 mb-2 flex snap-x gap-2 overflow-x-auto px-1 pb-1" data-test="notice-promos">
                @foreach ($promos as $promo)
                    @php $promo_tag = $promo['url'] ? 'a' : 'div'; @endphp
                    <{{ $promo_tag }} @if ($promo['url']) href="{{ $promo['url'] }}" @if ($promo['kind'] !== 'arena') wire:navigate @endif @endif
                        @class(['relative flex w-60 shrink-0 snap-start flex-col justify-end overflow-hidden rounded-2xl p-3 min-h-28', $promo['grad'], 'text-white' => $promo['grad'] !== 'sk-grad-sunrise', 'text-brand-ink' => $promo['grad'] === 'sk-grad-sunrise'])
                        wire:key="promo-{{ $promo['id'] }}">
                        @if ($promo['image'])
                            <img src="{{ $promo['image'] }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover" />
                            <span class="absolute inset-0 bg-navy/55"></span>
                        @endif
                        <span class="relative font-display text-[0.6875rem] font-black uppercase opacity-80">{{ $promo['label'] }}</span>
                        <span class="relative font-display text-sm leading-snug font-black">{{ $promo['title'] }}</span>
                        @if ($promo['url'])
                            <span class="relative mt-1 inline-flex items-center gap-1 font-display text-xs font-extrabold">{{ $promo['cta'] }}<x-icons.app-icon name="arrow-right" class="size-3" /></span>
                        @endif
                    </{{ $promo_tag }}>
                @endforeach
            </div>
        @endif

        {{-- Free Diamond events the team placed in the bell (Event Diamond gratis). --}}
        <livewire:wallet.diamond-events place="lonceng" :compact="true" />

        <ul wire:loading.remove wire:target="open" class="flex flex-col gap-1.5">
            @forelse ($items as $item)
                <li wire:key="{{ $item['id'] }}">
                    @php $tag = $item['url'] ? 'a' : 'div'; @endphp
                    <{{ $tag }} @if ($item['url']) href="{{ $item['url'] }}" @if (str_starts_with($item['url'], url('/'))) wire:navigate @else target="_blank" rel="noopener noreferrer" @endif @endif class="flex gap-3 rounded-2xl p-2.5 transition hover:bg-brand-cream/70">
                        <span @class(['grid size-10 shrink-0 place-items-center rounded-xl', $item['grad'], 'text-white' => $item['grad'] !== 'sk-grad-sunrise', 'text-brand-ink' => $item['grad'] === 'sk-grad-sunrise'])>
                            <x-icons.app-icon :name="$item['icon']" variant="s" class="size-5" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-1.5 font-display text-xs font-bold text-zinc-500">
                                {{ $item['label'] }}
                                @if ($item['unread'])
                                    <span class="size-2 rounded-full bg-coral" aria-label="{{ __('baru') }}"></span>
                                @endif
                                @if ($item['at'])
                                    <span class="font-normal">· {{ $item['at'] }}</span>
                                @endif
                            </span>
                            <span class="block font-display text-[0.9375rem] leading-snug font-extrabold text-brand-ink">{{ $item['title'] }}</span>
                            @if ($item['body'])
                                <span class="mt-0.5 block text-sm text-zinc-600">{{ $item['body'] }}</span>
                            @endif
                            @if ($item['url'] && $item['cta'])
                                <span class="mt-1 inline-flex items-center gap-1 font-display text-xs font-extrabold text-brand-teal-deep">{{ $item['cta'] }}<x-icons.app-icon name="arrow-right" class="size-3" /></span>
                            @endif
                        </span>
                    </{{ $tag }}>
                </li>
            @empty
                <li class="px-2 py-6 text-center text-sm text-zinc-500" data-test="notice-empty">{{ __('Belum ada kabar baru. Nanti event, promo, dan fitur baru muncul di sini.') }}</li>
            @endforelse
        </ul>
    </div>
</div>
