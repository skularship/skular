{{-- Content of the glass sidebar panel (desktop and phone drawer), Duolingo style: logo, the main menus (revisi
     2026-12-05: Daftar, Beasiswa, Latihan, Game, Toko, Pengaturan; App\Support\MainNavigation),
     profile reminder card, admin link, user menu and sound toggle. Data: optional $mobile. --}}
@php
    $mobile = $mobile ?? false;

    $user = auth()->user();
    $groups = [['links' => \App\Support\MainNavigation::links()]];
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

<nav class="sk-no-scrollbar mt-8 flex flex-1 flex-col gap-6 overflow-y-auto overscroll-contain pb-4" aria-label="{{ __('Navigasi utama') }}" data-tour="main-nav">
    @foreach ($groups as $group)
        <div>
            <ul class="flex min-w-0 flex-col gap-1.5">
                @foreach ($group['links'] as $link)
                    @php $is_active = request()->routeIs($link['pattern']); @endphp

                    <li>
                        <a
                            href="{{ route($link['route']) }}"
                            wire:navigate
                            x-on:click="$store.sidebar.open = false"
                            @if ($is_active) aria-current="page" @endif
                            @class([
                                'flex h-14 w-full items-center gap-3.5 rounded-2xl border-2 px-3 font-display text-[1rem] transition-colors',
                                'border-brand-teal/35 bg-brand-teal-soft/70 font-black text-brand-teal-deep' => $is_active,
                                'border-transparent font-extrabold text-zinc-600 hover:bg-white/55 hover:text-brand-ink' => ! $is_active,
                            ])
                            data-test="main-nav-{{ $link['key'] }}"
                        >
                            <span @class([
                                'grid size-9 shrink-0 place-items-center rounded-xl text-white',
                                $link['grad'],
                                'opacity-70' => ! $is_active,
                            ])>
                                <x-icons.app-icon :name="$link['icon']" variant="s" class="size-[1.125rem]" />
                            </span>

                            <span class="min-w-0 flex-1 truncate">{{ $link['label'] }}</span>
                            <x-ui.feature-dot :nav="$link['key']" class="me-1" />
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

{{-- Revisi 2026-12-07: running promo card right above the account (Lucky Draw, testimonials, Skular Arena). --}}
{{-- Revisi 2026-12-05: persisted across wire:navigate so the card does not restart on every page. --}}
@persist($mobile ? 'promo-sidebar-mobile' : 'promo-sidebar')
    <livewire:notifications.promo-banner variant="sidebar" :key="$mobile ? 'promo-sidebar-mobile' : 'promo-sidebar'" />
@endpersist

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
