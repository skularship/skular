{{-- Kata Pengantar card. Prop: variant (quiz | practice) changes the title and hint. --}}
@props([
    'variant' => 'practice',
])

@php
    [$title, $subtitle, $section_icon] = match ($variant) {
        'quiz' => [__('Pemanasan Sebelum Kuis'), __('Baca arahan singkat ini sebelum ngecek pemahamanmu.'), 'clipboard-document-check'],
        default => [__('Konteks Singkat Sebelum Praktik'), __('Pegang poin ini biar jawaban latihanmu makin tepat sasaran.'), 'beaker'],
    };
@endphp

<section
    class="relative overflow-hidden rounded-2xl border border-brand-orange/30 bg-linear-135 from-brand-amber/20 via-brand-amber/10 to-brand-orange/10 p-5 sm:p-6"
    data-test="module-introduction"
>
    <div class="flex flex-col gap-3">
        <div class="flex items-center gap-2">
            <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-xl bg-brand-orange text-white shadow-sm">
                <x-icons.app-icon :name="$section_icon" class="size-4" />
            </span>

            <div>
                <p class="text-xs font-semibold tracking-wide text-brand-teal uppercase">
                    {{ __('Kata Pengantar') }}
                </p>
                <p class="text-base font-bold text-zinc-900">{{ $title }}</p>
            </div>
        </div>

        <x-learning.rich-content :content="$module->introduction" :level="4" />

        <p class="flex items-center gap-1.5 text-xs text-zinc-500">
            <x-icons.app-icon name="arrow-right" class="size-3.5 text-brand-orange" />
            {{ $subtitle }}
        </p>
    </div>
</section>
