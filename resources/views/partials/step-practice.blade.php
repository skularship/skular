{{-- Latihan bareng Skular (revisi 2026-12-10, Farhan): a selection test step leads with practice in Skular (Try Out,
     Tes IQ) as its main button, then the official place to take the real certificate. Links from
     App\Support\PracticeLinks::forStep(). Needs $step_key and $scholarship. --}}
@php $practice_links = \App\Support\PracticeLinks::forStep($step_key, $scholarship ?? null); @endphp
@if ($practice_links !== null)
    <div class="mt-4 rounded-[22px] border-2 border-brand-teal/25 bg-brand-teal-soft/50 p-4" data-test="step-practice-{{ $step_key }}">
        <p class="flex items-center gap-1.5 font-display text-sm font-black text-brand-ink">
            <x-icons.app-icon name="bolt" class="size-4 text-brand-teal-deep" />{{ __('Latihan bareng Skular') }}
        </p>
        <div class="mt-3 grid gap-2 sm:grid-cols-2">
            @foreach ($practice_links['practice'] as $link)
                <x-actions.link-button :href="$link['url']" wire:navigate :variant="$loop->first ? 'primary' : 'outline'" :icon="$link['icon']" class="w-full justify-center" data-sfx="next" data-test="step-practice-link">
                    {{ $link['label'] }}
                </x-actions.link-button>
            @endforeach
        </div>
        @if ($practice_links['official'] !== [])
            <p class="mt-3 font-display text-xs font-extrabold text-zinc-600">{{ __('Ambil sertifikat resminya') }}</p>
            <div class="mt-1.5 flex flex-wrap gap-1.5">
                @foreach ($practice_links['official'] as $link)
                    <a href="{{ $link['url'] }}" target="_blank" rel="noopener nofollow" class="inline-flex min-h-8 items-center gap-1 rounded-full border-2 border-brand-line bg-white px-3 font-display text-xs font-extrabold text-brand-ink hover:border-brand-teal" data-test="step-official-test">
                        {{ $link['label'] }}<x-icons.app-icon name="arrow-top-right-on-square" class="size-3.5 text-zinc-400" />
                    </a>
                @endforeach
            </div>
            <p class="mt-2 text-[11px] text-zinc-500">{{ __('Tautan ke situs resmi penyelenggara tes. Skular tidak berafiliasi.') }}</p>
        @endif
    </div>
@endif
