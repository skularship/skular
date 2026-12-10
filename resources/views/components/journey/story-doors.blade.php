{{-- "Sangat dianjurkan" story doors (keputusan Farhan 2026-12-10, economic moat): the essay and the interview are
     built from the mentee's own material, so these three are recommended first: Pengalaman (masa lalu + sekarang),
     Benang merah (Ikigai), Masa depan. Each door earns Diamond once. Never a lock.
     Props: parts (list of {key, label, hint, done, url, icon}), percent, for (esai | wawancara). --}}
@props([
    'parts' => [],
    'percent' => 0,
    'for' => 'esai',
])

@php $all_done = collect($parts)->every(fn (array $part): bool => (bool) $part['done']); @endphp

@if ($all_done)
    <p {{ $attributes->class(['flex items-center gap-1.5 rounded-2xl bg-leaf-soft px-3 py-2 text-xs font-semibold text-leaf-ink']) }} data-test="story-ready-{{ $for }}">
        <x-icons.app-icon name="check-circle" variant="s" class="size-4" />{{ __('Bahan ceritamu siap: pengalaman, benang merah, dan masa depanmu. Pakai di sini ya.') }}
    </p>
@else
    <div {{ $attributes->class(['rounded-2xl border-2 border-brand-gold/60 bg-honey-soft/60 p-3']) }} data-test="story-helper-{{ $for }}">
        <p class="flex items-center gap-1.5 font-display text-sm font-extrabold text-brand-ink">
            <x-icons.app-icon name="star" variant="s" class="size-4 text-brand-orange" />
            {{ $for === 'wawancara' ? __('Sangat dianjurkan: latihan dari bahan ceritamu') : __('Sangat dianjurkan: susun esai dari bahan ceritamu') }}
        </p>
        <p class="mt-0.5 text-xs text-zinc-600">{{ __('Isi sekali, kepakai di semua beasiswa. Tiap bagian selesai dapat Diamond.') }}</p>
        <div class="mt-2.5 grid grid-cols-3 gap-1.5">
            @foreach ($parts as $part)
                <a href="{{ $part['url'] }}" wire:navigate @class([
                    'flex flex-col items-center gap-1 rounded-xl px-1.5 py-2 text-center transition active:scale-[0.97]',
                    'bg-leaf-soft text-leaf-ink' => $part['done'],
                    'bg-white text-brand-ink ring-1 ring-brand-line hover:ring-brand-teal' => ! $part['done'],
                ]) data-sfx="next" data-test="story-part-{{ $part['key'] }}">
                    <x-icons.app-icon :name="$part['done'] ? 'check-circle' : $part['icon']" :variant="$part['done'] ? 's' : 'o'" class="size-5" />
                    <span class="font-display text-xs leading-tight font-extrabold">{{ $part['label'] }}</span>
                    <span class="text-[0.65rem] leading-tight text-zinc-500">{{ $part['hint'] }}</span>
                </a>
            @endforeach
        </div>
        @if ($percent > 0)
            <x-ui.cute-progress :value="$percent" size="sm" class="mt-2" :label="__('Progres bahan cerita')" />
        @endif
    </div>
@endif
