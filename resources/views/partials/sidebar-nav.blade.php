{{-- Content of the glass sidebar panel (desktop and phone drawer): logo, grouped links (Lintasan, Beasiswa,
     Lainnya), profile reminder card, admin link, user menu, sound toggle and legal links. Data: optional $mobile. --}}
@php
    $mobile = $mobile ?? false;

    $user = auth()->user();

    // Grouped the ESTAFET way: the relay (Lintasan) first, then scholarships, then everything else.
    $groups = [
        [
            'label' => __('Lintasan'),
            'links' => [
                ['route' => 'dashboard', 'label' => __('Beranda'), 'icon' => 'home', 'pattern' => 'dashboard'],
                ['route' => 'journey.index', 'label' => __('Kenali diri'), 'icon' => 'light-bulb', 'pattern' => 'journey.*'],
                ['route' => 'profile.self', 'label' => __('Profil diri'), 'icon' => 'user-circle', 'pattern' => ['profile.self', 'profiling', 'cv.show']],
                ['route' => 'roadmap.show', 'label' => __('Daftar'), 'icon' => 'map', 'pattern' => 'roadmap.show'],
            ],
        ],
        [
            'label' => __('Beasiswa'),
            'links' => [
                ['route' => 'profiling.recommendation', 'label' => __('Rekomendasi'), 'icon' => 'sparkles', 'pattern' => 'profiling.recommendation'],
                ['route' => 'scholarships.index', 'label' => __('Semua Beasiswa'), 'icon' => 'magnifying-glass', 'pattern' => 'scholarships.index'],
                ['route' => 'scholarships.tracker', 'label' => __('Beasiswa Saya'), 'icon' => 'document-arrow-up', 'pattern' => ['scholarships.tracker', 'jalur.*']],
            ],
        ],
        [
            'label' => __('Lainnya'),
            'links' => [
                ['route' => 'library.index', 'label' => __('Latihan'), 'icon' => 'book-open', 'pattern' => 'library.*'],
                ['route' => 'events.index', 'label' => __('Event'), 'icon' => 'video-camera', 'pattern' => 'events.*'],
                ['route' => 'tryout.index', 'label' => __('Try Out IELTS'), 'icon' => 'academic-cap', 'pattern' => 'tryout.*'],
                ['route' => 'iq.index', 'label' => __('Tes IQ Latihan'), 'icon' => 'puzzle-piece', 'pattern' => 'iq.*'],
                ['route' => 'guide.index', 'label' => __('Panduan'), 'icon' => 'question-mark-circle', 'pattern' => 'guide.index'],
                ['route' => 'support.index', 'label' => __('Bantuan'), 'icon' => 'lifebuoy', 'pattern' => 'support.index'],
            ],
        ],
    ];

    // Premium entry only while Premium is switched on (config/pricing.php).
    if (config('pricing.enabled')) {
        array_splice($groups[2]['links'], 4, 0, [
            ['route' => 'vault.index', 'label' => __('Vault Dokumen'), 'icon' => 'document-text', 'pattern' => ['vault.*', 'checklist.*']],
            ['route' => 'payment.index', 'label' => __('Paket dan Tagihan'), 'icon' => 'star', 'pattern' => 'payment.*'],
        ]);
    }
@endphp

<div class="flex min-h-10 items-center justify-between gap-2 px-2">
    <x-brand.app-logo href="{{ route('dashboard') }}" wire:navigate />

    @if ($mobile)
        <button
            type="button"
            x-on:click="$store.sidebar.open = false"
            aria-label="{{ __('Close sidebar') }}"
            class="flex size-10 shrink-0 items-center justify-center rounded-xl text-zinc-500 transition hover:bg-white/60 hover:text-zinc-800"
        >
            <x-icons.app-icon name="x-mark" class="size-5" />
        </button>
    @endif
</div>

<nav class="sk-no-scrollbar mt-6 flex flex-1 flex-col gap-6 overflow-y-auto overscroll-contain pb-4" aria-label="{{ __('Navigasi utama') }}" data-tour="main-nav">
    @foreach ($groups as $group)
        <div>
            <p class="sk-label mb-2 flex items-center gap-2 px-3">
                @if ($loop->first)
                    <span class="sk-mark" aria-hidden="true"></span>
                @endif
                {{ $group['label'] }}
            </p>

            <ul class="flex min-w-0 flex-col gap-0.5">
                @foreach ($group['links'] as $link)
                    @php $is_active = request()->routeIs($link['pattern']); @endphp

                    <li>
                        <a
                            href="{{ route($link['route']) }}"
                            wire:navigate
                            x-on:click="$store.sidebar.open = false"
                            @if ($is_active) aria-current="page" @endif
                            @class([
                                'flex h-10 w-full items-center gap-2.5 rounded-xl px-3 font-display text-[0.875rem] transition-colors',
                                'sk-glass-pill font-extrabold text-brand-ink' => $is_active,
                                'font-semibold text-zinc-600 hover:bg-white/45 hover:text-brand-ink' => ! $is_active,
                            ])
                        >
                            <x-icons.app-icon :name="$link['icon']" @class([
                                'size-4',
                                'text-brand-orange' => $is_active,
                                'text-zinc-400' => ! $is_active,
                            ]) />

                            <span class="min-w-0 flex-1 truncate">{{ $link['label'] }}</span>

                            @if ($is_active)
                                {{-- Small gold marker for "you are here". --}}
                                <span class="h-1.5 w-3 shrink-0 rounded-full bg-brand-gold" aria-hidden="true"></span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</nav>

@if (! $user?->hasCompletedProfile())
    <a
        href="{{ route('profiling') }}"
        wire:navigate
        x-on:click="$store.sidebar.open = false"
        class="mb-2 flex items-center gap-3 rounded-2xl bg-brand-amber-soft p-3 text-start transition-colors hover:bg-brand-amber/45"
    >
        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-brand-gold text-brand-ink" aria-hidden="true">
            <x-icons.app-icon name="sparkles" class="size-4" />
        </span>

        <span class="min-w-0">
            <span class="block font-display text-[0.8125rem] leading-tight font-extrabold text-brand-ink">{{ __('Profil Diri belum lengkap') }}</span>
            <span class="mt-0.5 block text-xs leading-snug text-zinc-600">{{ __('Lengkapi dulu yuk biar rekomendasi beasiswamu langsung keluar.') }}</span>
            <span class="mt-1 block font-display text-xs font-bold text-brand-teal-deep">{{ __('Lengkapi Profil Diri') }}</span>
        </span>
    </a>
@endif

<div class="border-t border-brand-line pt-3">
    @if ($user?->canAccessPanel(filament()->getPanel('admin')))
        <a
            href="{{ route('filament.admin.pages.dashboard') }}"
            x-on:click="$store.sidebar.open = false"
            class="mb-1 flex h-10 w-full items-center gap-2.5 rounded-xl px-3 font-display text-[0.875rem] font-semibold text-zinc-600 transition-colors hover:bg-white/45 hover:text-brand-ink"
        >
            <x-icons.app-icon name="shield-check" class="size-4 text-zinc-400" />
            {{ __('Panel Admin') }}
        </a>
    @endif

    <x-navigation.user-menu :show-name="true" />

    <div class="mt-2 flex items-center justify-between gap-2 px-1">
        <x-ui.sound-toggle />
    </div>

    @unless ($mobile)
        <x-legal.links class="mt-2 gap-x-3 gap-y-1 px-2 text-[0.6875rem]" link-class="text-zinc-500 hover:text-brand-teal" />
    @endunless
</div>
