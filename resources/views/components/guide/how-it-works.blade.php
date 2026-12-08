{{-- "Cara daftar beasiswa pakai Skular" (revisi 2026-12-06 malam, masukan mentee: "kak, cara daftarnya gimana?";
     keputusan Farhan 2026-12-08: new names and every stop is a link to its page). Six stops as one flowing line:
     pilih → baca syarat & alur → isi berkas → latihan → export & daftar → daftar lagi (bahan dipakai ulang). Links
     follow the mentee's main scholarship when there is one; guests go to sign up. A soft highlight walks the line
     (transform/opacity only, off with reduced motion). Phones: vertical rail; sm+: horizontal row.
     Props: current (1-6, shows "Kamu di sini"), title (show the heading), application (the scholarship application
     the caller already holds, null = none; left out = the mentee's main one is looked up). --}}
@props([
    'current' => null,
    'title' => true,
    'application' => false,
])

@php
    $viewer = auth()->user();
    $primary = $application !== false
        ? $application
        : ($viewer instanceof \App\Models\User ? $viewer->primaryApplication()->first() : null);
    $guest_url = \Illuminate\Support\Facades\Route::has('register') ? route('register') : url('/');
    $link = fn (string $url): string => $viewer === null ? $guest_url : $url;
    $list_url = $link(route('scholarships.index').'#rekomendasi');
    $lane = fn (string $key): string => $primary === null ? $list_url : $link(route('dashboard', ['jalur' => $primary->id]).'#langkah-'.$key);
    $stops = [
        ['icon' => 'academic-cap', 'tone' => 'sunrise', 'title' => __('Pilih beasiswa yang cocok'), 'sub' => __('sesuai profilmu'), 'url' => $list_url],
        ['icon' => 'clipboard-document-check', 'tone' => 'ocean', 'title' => __('Baca syarat & alur seleksi'), 'sub' => __('cocok nggak sama kamu?'), 'url' => $lane('syarat')],
        ['icon' => 'document-text', 'tone' => 'coral', 'title' => __('Isi berkas bareng Skular'), 'sub' => __('centang & simpan sekali'), 'url' => $lane('berkas')],
        ['icon' => 'sparkles', 'tone' => 'leaf', 'title' => __('Latihan bareng Skular'), 'chips' => [__('Wawancara'), __('IELTS'), __('SAT'), __('Skolastik')], 'url' => $link(route('practice.index'))],
        ['icon' => 'arrow-down-tray', 'tone' => 'dawn', 'title' => __('Export berkas & daftar'), 'sub' => __('yang kamu buat pakai Skular'), 'url' => $primary === null ? $list_url : $link(route('jalur.paket', $primary))],
        ['icon' => 'arrow-path', 'tone' => 'mist', 'title' => __('Daftar lagi'), 'sub' => __('tinggal isi berkas yang beda'), 'loop' => true, 'url' => $list_url],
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
            <li class="relative" data-test="how-step-{{ $index + 1 }}">
                <a href="{{ $stop['url'] }}" @if ($viewer !== null) wire:navigate @endif class="group flex items-center gap-3 rounded-2xl p-1 transition hover:bg-brand-cream/70 sm:flex-col sm:items-center sm:gap-2 sm:text-center" data-sfx="next" data-test="how-link-{{ $index + 1 }}">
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
                    <span class="block font-display text-sm leading-tight font-black text-brand-ink group-hover:text-brand-teal-deep">{{ $stop['title'] }}</span>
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
                </a>
            </li>
        @endforeach
    </ol>

    <p class="mt-4 flex items-center gap-1.5 text-xs text-zinc-500">
        <x-icons.app-icon name="shield-check" class="size-4 shrink-0 text-brand-teal" />
        {{ __('Skular nggak daftarin atas namamu. Pendaftarannya tetap di situs resmi.') }}
    </p>
</div>
