{{-- In-app notice board (App\Livewire\Notifications\Billboard): one open notice at a time in a colourful box that
     slides to the next one every few seconds (fx.js skBillboard, pauses on hover), with dots to jump and a close
     button that hides it for this browser session. Empty when there is nothing to show. --}}
<div x-data="{ hidden: sessionStorage.getItem('skular.billboard.hidden') === '1' }">
    @if ($items->isNotEmpty())
        <section
            x-data="skBillboard({{ $items->count() }}, 5200, 'notices')"
            x-show="! hidden"
            x-on:mouseenter="paused = true"
            x-on:mouseleave="paused = false"
            class="sk-pop-in relative mb-5 overflow-hidden rounded-[24px] sk-grad-ocean text-white shadow-[0_5px_0_var(--color-brand-teal-edge)]"
            aria-roledescription="carousel"
            aria-label="{{ __('Kabar buat kamu') }}"
            data-no-reveal
            data-test="notice-billboard"
        >
            <div class="relative min-h-[5.5rem]">
                @foreach ($items as $item)
                    @php $tag = $item['url'] ? 'a' : 'div'; @endphp
                    <{{ $tag }}
                        @if ($item['url']) href="{{ $item['url'] }}" @if (str_starts_with($item['url'], url('/'))) wire:navigate @else target="_blank" rel="noopener noreferrer" @endif @endif
                        class="sk-billboard__slide absolute inset-0 flex items-center gap-4 px-5 py-4 pe-14"
                        x-bind:data-pos="pos({{ $loop->index }})"
                        data-pos="{{ $loop->first ? 'now' : 'next' }}"
                        x-bind:aria-hidden="now === {{ $loop->index }} ? 'false' : 'true'"
                        wire:key="billboard-{{ $item['id'] }}"
                    >
                        <span @class(['grid size-12 shrink-0 place-items-center rounded-2xl ring-2 ring-white/40', $item['grad'], 'text-white' => $item['grad'] !== 'sk-grad-sunrise', 'text-brand-ink' => $item['grad'] === 'sk-grad-sunrise'])>
                            <x-icons.app-icon :name="$item['icon']" variant="s" class="size-6" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="font-display text-[0.6875rem] font-black tracking-wide text-brand-amber uppercase">{{ $item['label'] }}</span>
                            <span class="block truncate font-display text-base leading-snug font-black text-white sm:text-lg">{{ $item['title'] }}</span>
                            @if ($item['body'])
                                <span class="block truncate text-sm text-white/85">{{ $item['body'] }}</span>
                            @endif
                        </span>
                        @if ($item['url'])
                            <span class="hidden shrink-0 items-center gap-1 rounded-full bg-white px-3.5 py-1.5 font-display text-sm font-extrabold text-brand-teal-deep sm:inline-flex">{{ $item['cta'] ?: __('Cek') }}<x-icons.app-icon name="arrow-right" class="size-4" /></span>
                        @endif
                    </{{ $tag }}>
                @endforeach
            </div>

            <button type="button" x-on:click="hidden = true; sessionStorage.setItem('skular.billboard.hidden', '1')" class="absolute top-2.5 right-2.5 grid size-8 place-items-center rounded-full bg-white/15 text-white hover:bg-white/25" aria-label="{{ __('Sembunyikan papan kabar') }}" data-sfx="back" data-fx="none">
                <x-icons.app-icon name="x-mark" class="size-4" />
            </button>

            @if ($items->count() > 1)
                <div class="absolute right-4 bottom-2.5 flex gap-1.5" data-fx="none">
                    @foreach ($items as $item)
                        <button type="button" x-on:click="go({{ $loop->index }})" class="h-1.5 rounded-full transition-all" x-bind:class="now === {{ $loop->index }} ? 'w-5 bg-white' : 'w-1.5 bg-white/45'" aria-label="{{ __('Kabar ke-:n', ['n' => $loop->iteration]) }}" data-sfx="none"></button>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
</div>
