{{-- "Daftar lagi tanpa nulis ulang" (revisi 2026-12-06 malam): what carries over to the next scholarship (left, ticked)
     and what is left to fill (right), joined by a looping arrow, plus the button to pick another scholarship.
     Prop bare: no card and title (used inside a fold). --}}
@props(['bare' => false])

<section {{ $attributes->class(['sk-card border-2 border-dashed border-brand-teal/40 bg-white p-5' => ! $bare]) }} data-test="reuse-card">
    @if ($bare)
        <p class="text-sm text-zinc-600">{{ __('Nggak mulai dari nol.') }}</p>
    @else
        <p class="flex items-center gap-2 font-display text-base font-black text-brand-ink">
            <x-icons.app-icon name="arrow-path" class="size-5 text-brand-teal" />{{ __('Daftar lagi ke beasiswa lain? Nggak mulai dari nol.') }}
        </p>
    @endif

    <div @class(['grid grid-cols-1 items-center gap-3 sm:grid-cols-[1fr_auto_1fr]', 'mt-4' => ! $bare, 'mt-3' => $bare])>
        <div class="rounded-2xl bg-leaf-soft/70 p-4">
            <p class="font-display text-xs font-extrabold text-leaf-ink">{{ __('Udah siap, kepakai lagi') }}</p>
            <ul class="mt-2 flex flex-wrap gap-1.5">
                @foreach ([__('Cerita jagoan'), __('Benang merah'), __('Arah & kontribusi'), __('Berkas umum'), __('Jawaban wawancara')] as $item)
                    <li class="inline-flex items-center gap-1 rounded-full bg-white px-2.5 py-1 font-display text-xs font-bold text-leaf-ink"><x-icons.app-icon name="check" class="size-3.5" />{{ $item }}</li>
                @endforeach
            </ul>
        </div>
        <span class="sk-how__stop mx-auto grid size-12 place-items-center rounded-full bg-brand-teal text-white" style="--sk-how-i: 0" aria-hidden="true">
            <x-icons.app-icon name="arrow-right" class="size-6 rotate-90 sm:rotate-0" />
        </span>
        <div class="rounded-2xl bg-honey-soft/70 p-4">
            <p class="font-display text-xs font-extrabold text-honey-ink">{{ __('Tinggal isi yang kurang') }}</p>
            <ul class="mt-2 flex flex-wrap gap-1.5">
                @foreach ([__('Sesuaikan esai'), __('Berkas khusus'), __('Skor tes (kalau diminta)')] as $item)
                    <li class="inline-flex items-center gap-1 rounded-full bg-white px-2.5 py-1 font-display text-xs font-bold text-honey-ink"><x-icons.app-icon name="plus" class="size-3.5" />{{ $item }}</li>
                @endforeach
            </ul>
        </div>
    </div>

    <x-actions.link-button :href="route('scholarships.index')" wire:navigate variant="outline" icon="magnifying-glass" class="mt-4" data-sfx="next" data-test="reuse-pick">{{ __('Pilih beasiswa lain') }}</x-actions.link-button>
</section>
