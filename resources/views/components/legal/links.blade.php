{{-- Links to the four legal pages plus the "Pengaturan cookie" button that reopens the cookie banner (<x-legal.links>).
     Props: linkClass (classes for each link), cookieSettings (show the cookie settings button), dropdown (fold everything
     into one "Legal & privasi" menu, used in the app sidebar), direction (up|down, where the dropdown panel opens).
     The dropdown keeps every link in the HTML (x-show only), so crawlers and tests still see them. --}}
@props([
    'linkClass' => 'text-zinc-300 transition hover:text-brand-amber',
    'cookieSettings' => true,
    'dropdown' => false,
    'direction' => 'up',
])

@php
    $legal_icons = [
        'privacy' => 'shield-check',
        'terms' => 'document-text',
        'cookies' => 'finger-print',
        'refund' => 'receipt-refund',
    ];
@endphp

@if ($dropdown)
    <nav
        x-data="{ open: false }"
        x-on:click.outside="open = false"
        x-on:keydown.escape.window="open = false"
        {{ $attributes->merge(['class' => 'relative text-sm']) }}
        aria-label="{{ __('Informasi legal') }}"
        data-test="legal-links"
    >
        <button
            type="button"
            x-on:click="open = ! open"
            x-bind:aria-expanded="open.toString()"
            aria-haspopup="true"
            data-sfx="select"
            class="group flex h-9 w-full cursor-pointer items-center gap-2 rounded-xl px-2 font-display font-semibold text-zinc-500 transition-colors hover:bg-white/45 hover:text-brand-ink"
            x-bind:class="open && 'bg-white/60 text-brand-ink'"
        >
            <span class="grid size-6 place-items-center rounded-lg bg-brand-teal/10 text-brand-teal">
                <x-icons.app-icon name="scale" class="size-3.5" />
            </span>
            <span class="flex-1 text-start">{{ __('Legal & privasi') }}</span>
            <x-icons.app-icon
                name="chevron-up"
                class="size-3.5 text-zinc-400 transition-transform duration-200 {{ $direction === 'down' ? 'rotate-180' : '' }}"
                x-bind:class="open && '{{ $direction === 'down' ? '!rotate-0' : 'rotate-180' }}'"
            />
        </button>

        <div
            x-cloak
            x-show="open"
            x-transition:enter="transition duration-200 ease-out"
            x-transition:enter-start="opacity-0 {{ $direction === 'down' ? '-translate-y-1' : 'translate-y-1' }} scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition duration-150 ease-in"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="absolute inset-x-0 z-40 {{ $direction === 'down' ? 'top-full mt-1.5 origin-top' : 'bottom-full mb-1.5 origin-bottom' }} overflow-hidden rounded-2xl border border-brand-line bg-white p-1.5 shadow-xl shadow-brand-ink/10"
        >
            @foreach (\App\Enums\LegalDocument::cases() as $legalDocument)
                <a
                    href="{{ route($legalDocument->routeName()) }}"
                    class="flex min-h-9 items-center gap-2.5 rounded-xl px-2.5 py-1.5 text-[0.8125rem] leading-snug text-zinc-600 transition-colors hover:bg-brand-teal/8 hover:text-brand-ink"
                >
                    <x-icons.app-icon :name="$legal_icons[$legalDocument->value] ?? 'document-text'" class="size-4 text-zinc-400" />
                    {{ $legalDocument->label() }}
                </a>
            @endforeach

            @if ($cookieSettings)
                <div class="my-1 border-t border-brand-line"></div>
                <button
                    type="button"
                    data-cookie-settings
                    x-on:click="open = false"
                    class="flex min-h-9 w-full cursor-pointer items-center gap-2.5 rounded-xl px-2.5 text-start text-[0.8125rem] text-zinc-600 transition-colors hover:bg-brand-teal/8 hover:text-brand-ink"
                >
                    <x-icons.app-icon name="adjustments-horizontal" class="size-4 text-zinc-400" />
                    {{ __('Pengaturan cookie') }}
                </button>
            @endif
        </div>
    </nav>
@else
    <nav {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-x-5 gap-y-2 text-sm']) }} aria-label="{{ __('Informasi legal') }}" data-test="legal-links">
        @foreach (\App\Enums\LegalDocument::cases() as $legalDocument)
            <a href="{{ route($legalDocument->routeName()) }}" class="inline-flex min-h-8 items-center {{ $linkClass }}">{{ $legalDocument->label() }}</a>
        @endforeach

        @if ($cookieSettings)
            <button type="button" data-cookie-settings class="inline-flex min-h-8 items-center {{ $linkClass }} cursor-pointer text-start">{{ __('Pengaturan cookie') }}</button>
        @endif
    </nav>
@endif
