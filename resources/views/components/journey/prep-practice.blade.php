{{-- "Latihan bareng Skular" (revisi 2026-12-10, keputusan Farhan): every selection shows that the mentee can prepare
     with Skular. Buttons go straight to the Try Out / Tes IQ that fits (App\Support\PrepPractice), and a closed fold
     lists the official sites where the real certificate (IELTS, Duolingo, TOEFL, ...) is booked.
     Props: scholarship (nullable), focus (bahasa = Tes Bahasa step, potensi = Tes & Tahap Lain, semua = Info beasiswa),
     certificates (show the official certificate fold). --}}
@props([
    'scholarship' => null,
    'focus' => 'semua',
    'certificates' => true,
])

@php
    $practices = \App\Support\PrepPractice::practices($scholarship, $focus);
    $certificate_rows = $certificates && $focus !== 'potensi' ? \App\Support\PrepPractice::certificates($scholarship) : [];
    $heading = match ($focus) {
        'bahasa' => __('Latihan tes bahasa bareng Skular'),
        'potensi' => __('Latihan tes seleksi bareng Skular'),
        default => __('Siapkan seleksinya bareng Skular'),
    };
@endphp

@if ($practices !== [] || $certificate_rows !== [])
    <div {{ $attributes->class(['rounded-[22px] border-2 border-leaf/30 bg-leaf-soft/50 p-4']) }} data-test="prep-practice-{{ $focus }}">
        <p class="flex items-center gap-2 font-display text-[0.9375rem] font-extrabold text-brand-ink">
            <x-icons.app-icon name="rocket-launch" class="size-5 text-leaf-ink" />
            {{ $heading }}
        </p>

        @if ($practices !== [])
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($practices as $practice)
                    <x-actions.link-button size="sm" :variant="$loop->first ? 'teal' : 'outline'" :icon="$practice['icon']" :href="$practice['url']" wire:navigate data-sfx="next" data-test="prep-{{ $practice['key'] }}">
                        {{ $practice['label'] }}
                    </x-actions.link-button>
                @endforeach
            </div>
        @endif

        @if ($certificate_rows !== [])
            <x-ui.fold :title="__('Ambil sertifikat aslinya')" icon="check-badge" tone="leaf" class="mt-3" data-test="prep-certificates">
                <ul class="flex flex-col gap-1.5">
                    @foreach ($certificate_rows as $certificate)
                        <li>
                            <a href="{{ $certificate['url'] }}" target="_blank" rel="noopener noreferrer" class="flex items-center justify-between gap-3 rounded-2xl border border-brand-line bg-white px-3 py-2 hover:border-brand-teal" data-test="certificate-{{ $certificate['key'] }}">
                                <span class="min-w-0">
                                    <span class="font-display text-sm font-extrabold text-brand-ink">{{ $certificate['label'] }}</span>
                                    @if ($certificate['asked'])
                                        <span class="ms-1 rounded-full bg-honey-soft px-2 py-0.5 font-display text-[0.6875rem] font-extrabold text-honey-ink">{{ __('Diminta beasiswa ini') }}</span>
                                    @endif
                                    <span class="block text-xs text-zinc-500">{{ __('Situs resmi: :host', ['host' => $certificate['host']]) }}</span>
                                </span>
                                <x-icons.app-icon name="arrow-top-right-on-square" class="size-4 shrink-0 text-brand-teal-deep" />
                            </a>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-2 text-xs text-zinc-500">{{ __('Daftar dan bayar tesnya langsung di situs penyelenggara. Skular tidak menjual tes ini.') }}</p>
            </x-ui.fold>
        @endif
    </div>
@endif
