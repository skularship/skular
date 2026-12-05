{{-- Small rotating testimonial card for the payment moments (Toko price card, Paket dan Tagihan). It only receives
     quotes from PremiumShowcaseServiceInterface::testimonials(), i.e. active rows with the owner's permission, and
     renders nothing while there are none. One quote at a time, changing every 6 seconds (opacity/transform only; under
     reduced motion it still changes, without the slide). The internal source note is never shown. --}}
@props(['items' => [], 'title' => null])

@if ($items !== [])
    @php
        $items = array_values(array_map(fn (array $item): array => [
            'name' => $item['name'],
            'context' => $item['context'] ?? null,
            'quote' => \Illuminate\Support\Str::limit($item['quote'], 220),
        ], $items));
    @endphp
    <figure
        {{ $attributes->class('relative overflow-hidden rounded-2xl border-2 border-brand-line bg-white p-4') }}
        x-data="{
            items: @js($items),
            index: 0,
            timer: null,
            init() {
                if (this.items.length < 2) { return; }
                this.timer = setInterval(() => { this.index = (this.index + 1) % this.items.length; }, 6000);
            },
            destroy() { clearInterval(this.timer); },
        }"
        data-test="testimonial-rotator"
    >
        <p class="sk-label flex items-center gap-1.5 text-xs text-zinc-500">
            <x-icons.app-icon name="chat-bubble-left-right" variant="s" class="size-4 text-brand-orange" />
            {{ $title ?? __('Kata pejuang beasiswa lain') }}
        </p>
        <template x-for="(item, position) in items" :key="position">
            <div x-show="position === index" x-transition:enter="transition duration-500 ease-out motion-reduce:transition-none" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="mt-2">
                <blockquote class="text-sm leading-relaxed text-zinc-700"><span class="font-display text-xl leading-none font-black text-brand-orange">&ldquo;</span><span x-text="item.quote"></span></blockquote>
                <figcaption class="mt-2 text-xs">
                    <span class="font-bold text-zinc-900" x-text="item.name"></span>
                    <span class="text-zinc-500" x-show="item.context" x-text="' · ' + item.context"></span>
                </figcaption>
            </div>
        </template>
        {{-- First quote rendered on the server too, so it is readable before Alpine starts and for crawlers. --}}
        <noscript>
            <blockquote class="mt-2 text-sm text-zinc-700">&ldquo;{{ $items[0]['quote'] }}</blockquote>
            <p class="mt-1 text-xs font-bold text-zinc-900">{{ $items[0]['name'] }}</p>
        </noscript>
        @if (count($items) > 1)
            <div class="mt-3 flex gap-1" aria-hidden="true">
                <template x-for="(item, position) in items" :key="'dot' + position">
                    <span class="h-1.5 rounded-full transition-all" x-bind:class="position === index ? 'w-4 bg-brand-orange' : 'w-1.5 bg-brand-line'"></span>
                </template>
            </div>
        @endif
    </figure>
@endif
