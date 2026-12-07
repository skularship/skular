{{-- "Cara daftar beasiswa pakai Skular" (revisi 2026-12-06 malam, masukan mentee: "kak, cara daftarnya gimana?").
     Six stops as one flowing line, visual first and two-to-five words each: pilih → cek kecocokan → penuhi bareng
     Skular → export → daftar sendiri di situs resmi → daftar lagi (bahan dipakai ulang). A soft highlight walks the
     line (transform/opacity only, off with reduced motion). Phones: vertical rail; sm+: horizontal row.
     Props: current (1-6, shows "Kamu di sini"), title (show the heading). --}}
@props([
    'current' => null,
    'title' => true,
])

@php
    $stops = [
        ['icon' => 'academic-cap', 'tone' => 'sunrise', 'title' => __('Pilih beasiswa'), 'sub' => __('yang cocok sama profilmu')],
        ['icon' => 'clipboard-document-check', 'tone' => 'ocean', 'title' => __('Cek kecocokan'), 'sub' => __('syarat & benefitnya pas?')],
        ['icon' => 'sparkles', 'tone' => 'coral', 'title' => __('Penuhi bareng Skular'), 'chips' => [__('Berkas'), __('Tes'), __('Esai'), __('Wawancara')]],
        ['icon' => 'arrow-down-tray', 'tone' => 'leaf', 'title' => __('Export hasilnya'), 'sub' => __('salin atau simpan PDF')],
        ['icon' => 'paper-airplane', 'tone' => 'dawn', 'title' => __('Daftar di situs resmi'), 'sub' => __('kamu sendiri yang kirim')],
        ['icon' => 'arrow-path', 'tone' => 'mist', 'title' => __('Daftar lagi'), 'sub' => __('tinggal isi yang kurang'), 'loop' => true],
    ];
    $dark_text = ['sunrise', 'dawn', 'mist'];
@endphp

<div {{ $attributes->class(['sk-how']) }} data-test="how-it-works">
    @if ($title)
        <p class="font-display text-base font-black text-brand-ink sm:text-lg">{{ __('Cara daftar beasiswa pakai Skular') }}</p>
    @endif

    <ol class="relative mt-4 grid gap-5 sm:grid-cols-6 sm:gap-2">
        {{-- The line every stop sits on. --}}
        <span class="sk-how__rail" aria-hidden="true"><span class="sk-how__flow"></span></span>

        @foreach ($stops as $index => $stop)
            @php $here = $current === $index + 1; @endphp
            <li class="relative flex items-center gap-3 sm:flex-col sm:items-center sm:gap-2 sm:text-center" data-test="how-step-{{ $index + 1 }}">
                <span class="relative shrink-0">
                    <span
                        @class([
                            'sk-how__stop relative z-10 grid size-14 place-items-center rounded-full ring-4 ring-white shadow-[0_5px_0_var(--color-brand-line)] sm:size-16',
                            'sk-grad-'.$stop['tone'],
                            'text-brand-ink' => in_array($stop['tone'], $dark_text, true),
                            'text-white' => ! in_array($stop['tone'], $dark_text, true),
                            'is-here' => $here,
                        ])
                        style="--sk-how-i: {{ $index }}"
                    >
                        <x-icons.app-icon :name="$stop['icon']" class="size-7" />
                    </span>
                    <span class="num absolute -end-1 -top-1 z-20 grid size-6 place-items-center rounded-full bg-brand-ink font-display text-[0.6875rem] font-black text-white ring-2 ring-white">{{ $index + 1 }}</span>
                </span>

                <span class="min-w-0">
                    @if ($here)
                        <span class="mb-1 inline-flex rounded-full bg-brand-orange px-2 py-0.5 font-display text-[0.625rem] font-black tracking-wide text-white uppercase" data-test="how-here">{{ __('Kamu di sini') }}</span>
                    @endif
                    <span class="block font-display text-sm leading-tight font-black text-brand-ink">{{ $stop['title'] }}</span>
                    @isset($stop['chips'])
                        <span class="mt-1 flex flex-wrap gap-1 sm:justify-center">
                            @foreach ($stop['chips'] as $chip)
                                <span class="rounded-full bg-coral-soft px-1.5 py-0.5 font-display text-[0.625rem] font-extrabold text-coral-ink">{{ $chip }}</span>
                            @endforeach
                        </span>
                    @else
                        <span class="mt-0.5 block text-xs text-zinc-500">{{ $stop['sub'] }}</span>
                    @endisset
                    @if ($stop['loop'] ?? false)
                        <span class="mt-1 inline-flex items-center gap-1 font-display text-[0.625rem] font-extrabold text-brand-teal-deep">
                            <x-icons.app-icon name="check-circle" variant="s" class="size-3" />{{ __('data & berkas kepakai lagi') }}
                        </span>
                    @endif
                </span>
            </li>
        @endforeach
    </ol>

    <p class="mt-4 flex items-center gap-1.5 text-xs text-zinc-500">
        <x-icons.app-icon name="shield-check" class="size-4 shrink-0 text-brand-teal" />
        {{ __('Skular nggak daftarin atas namamu. Pendaftarannya tetap di situs resmi.') }}
    </p>
</div>
