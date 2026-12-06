{{-- Shared Profil Diri header and tab switcher (Profil diri from Kenali Diri | Profiling | CV Saya). Hidden when printing PDF.
     activeTab: self | profil | cv. --}}
@props([
    'activeTab' => 'profil',
])

<div class="flex flex-col gap-4 print:hidden">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <x-ui.pill variant="brand" icon="user-circle">{{ __('Profil Diri') }}</x-ui.pill>
            <h1 class="mt-3 text-2xl font-extrabold text-zinc-900 sm:text-3xl">{{ __('Profil Diri') }}</h1>
            <p class="mt-1 max-w-2xl text-sm text-zinc-500">
                {{ __('Data diri dan CV-mu.') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if (in_array($activeTab, ['cv', 'self'], true))
                <x-actions.button type="button" variant="outline" size="sm" icon="printer" x-on:click="window.print()">
                    {{ __('Cetak / simpan PDF') }}
                </x-actions.button>
            @endif

            <x-actions.link-button :href="route('profile.edit')" wire:navigate variant="outline" size="sm" icon="cog">
                {{ __('Pengaturan Akun') }}
            </x-actions.link-button>
        </div>
    </header>

    <nav
        aria-label="{{ __('Bagian Profil Diri') }}"
        class="inline-flex w-full gap-1.5 rounded-2xl border-2 border-brand-line bg-white p-1.5 sm:w-fit"
        data-test="profil-diri-tabs"
    >
        <a
            href="{{ route('profile.self') }}"
            wire:navigate
            data-test="tab-self"
            @if ($activeTab === 'self') aria-current="page" @endif
            @class([
                'inline-flex min-h-10 flex-1 items-center justify-center gap-1.5 whitespace-nowrap rounded-xl px-2 py-2 font-display text-xs font-bold transition sm:flex-none sm:gap-2 sm:px-4 sm:text-sm',
                'bg-brand-gold text-brand-ink shadow-[0_3px_0_var(--color-brand-gold-edge)]' => $activeTab === 'self',
                'text-zinc-600 hover:bg-brand-cream hover:text-brand-teal' => $activeTab !== 'self',
            ])
        >
            <x-icons.app-icon name="user-circle" class="size-4" />
            {{ __('Profil diri') }}
        </a>

        <a
            href="{{ route('profiling') }}"
            wire:navigate
            data-test="tab-profil"
            @if ($activeTab === 'profil') aria-current="page" @endif
            @class([
                'inline-flex min-h-10 flex-1 items-center justify-center gap-1.5 whitespace-nowrap rounded-xl px-2 py-2 font-display text-xs font-bold transition sm:flex-none sm:gap-2 sm:px-4 sm:text-sm',
                'bg-brand-gold text-brand-ink shadow-[0_3px_0_var(--color-brand-gold-edge)]' => $activeTab === 'profil',
                'text-zinc-600 hover:bg-brand-cream hover:text-brand-teal' => $activeTab !== 'profil',
            ])
        >
            <x-icons.app-icon name="identification" class="size-4" />
            {{ __('Profiling') }}
        </a>

        <a
            href="{{ route('profiling', ['tab' => 'cv']) }}"
            wire:navigate
            data-test="tab-cv"
            @if ($activeTab === 'cv') aria-current="page" @endif
            @class([
                'inline-flex min-h-10 flex-1 items-center justify-center gap-1.5 whitespace-nowrap rounded-xl px-2 py-2 font-display text-xs font-bold transition sm:flex-none sm:gap-2 sm:px-4 sm:text-sm',
                'bg-brand-gold text-brand-ink shadow-[0_3px_0_var(--color-brand-gold-edge)]' => $activeTab === 'cv',
                'text-zinc-600 hover:bg-brand-cream hover:text-brand-teal' => $activeTab !== 'cv',
            ])
        >
            <x-icons.app-icon name="document-text" class="size-4" />
            {{ __('CV Saya') }}
        </a>
    </nav>
</div>
