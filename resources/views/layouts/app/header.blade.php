<!DOCTYPE html>
{{-- Header-style variant of the app layout from the starter kit. Not referenced at the time of writing. --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-density="{{ \App\Enums\UiDensity::forUser(auth()->user()) }}">
    <head>
        @include('partials.head', ['robots' => 'noindex, follow'])
    </head>
    <body x-data class="min-h-screen bg-white">
        @include('partials.cookie-consent')
        @include('partials.behavior')
        @include('partials.celebrate-flash')

        <header class="sticky top-0 z-30 flex min-h-14 items-center border-b border-zinc-200 bg-zinc-50 px-6 lg:px-8">
            <button
                type="button"
                x-on:click="$store.sidebar.open = true"
                aria-label="{{ __('Toggle sidebar') }}"
                class="-ms-1 me-2 flex size-8 shrink-0 items-center justify-center rounded-lg text-zinc-500 transition hover:bg-zinc-800/5 hover:text-zinc-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent lg:hidden"
            >
                <x-icons.app-icon name="bars-2" class="size-5" />
            </button>

            <x-brand.app-logo href="{{ route('dashboard') }}" wire:navigate />

            <nav class="-mb-px hidden items-center gap-0.5 lg:flex">
                <a
                    href="{{ route('dashboard') }}"
                    wire:navigate
                    @class([
                        'flex items-center gap-2 rounded-lg border-b-2 px-3 py-2 text-sm font-medium',
                        'border-[var(--color-accent)] text-[var(--color-accent-content)]' => request()->routeIs('dashboard'),
                        'border-transparent text-zinc-500 hover:text-zinc-800' => ! request()->routeIs('dashboard'),
                    ])
                >
                    <x-icons.app-icon name="layout-grid" class="size-4" />
                    {{ __('Dashboard') }}
                </a>
            </nav>

            <div class="flex-1"></div>

            <nav class="flex items-center gap-0.5">
                <button
                    type="button"
                    title="{{ __('Search') }}"
                    aria-label="{{ __('Search') }}"
                    class="flex size-10 items-center justify-center rounded-lg text-zinc-500 transition hover:bg-zinc-800/5 hover:text-zinc-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent"
                >
                    <x-icons.app-icon name="magnifying-glass" class="size-5" />
                </button>

                <a
                    href="https://github.com/laravel/livewire-starter-kit"
                    target="_blank"
                    rel="noreferrer"
                    title="{{ __('Repository') }}"
                    aria-label="{{ __('Repository') }}"
                    class="hidden size-10 items-center justify-center rounded-lg text-zinc-500 transition hover:bg-zinc-800/5 hover:text-zinc-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent lg:flex"
                >
                    <x-icons.app-icon name="folder-git-2" class="size-5" />
                </a>

                <a
                    href="https://laravel.com/docs/starter-kits#livewire"
                    target="_blank"
                    rel="noreferrer"
                    title="{{ __('Documentation') }}"
                    aria-label="{{ __('Documentation') }}"
                    class="hidden size-10 items-center justify-center rounded-lg text-zinc-500 transition hover:bg-zinc-800/5 hover:text-zinc-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-accent lg:flex"
                >
                    <x-icons.app-icon name="book-open-text" class="size-5" />
                </a>
            </nav>

            <div class="ms-2">
                <x-navigation.user-menu :show-name="false" />
            </div>
        </header>

        <!-- Mobile Sidebar Backdrop -->
        <div
            x-cloak
            x-show="$store.sidebar.open"
            x-transition.opacity
            x-on:click="$store.sidebar.open = false"
            class="fixed inset-0 z-40 bg-zinc-950/50 backdrop-blur-sm lg:hidden"
        ></div>

        <!-- Mobile Sidebar -->
        <aside
            x-cloak
            x-show="$store.sidebar.open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="-translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="-translate-x-full"
            class="fixed inset-y-0 start-0 z-50 flex w-72 max-w-[80vw] flex-col gap-4 overflow-y-auto overscroll-contain border-e border-zinc-200 bg-zinc-50 p-4 lg:hidden"
        >
            @include('partials.sidebar-nav', ['mobile' => true])
        </aside>

        <main class="min-w-0 flex-1 p-6 lg:p-8">
            {{ $slot }}
        </main>

        @persist('toast')
            @include('partials.toast')
        @endpersist
        {{-- Floating "Laporkan" button on every page for signed-in users (revisi 2026-12-05). --}}
        @auth
            <livewire:support.quick-report />
        @endauth
        {{-- Live Mentor AI (revisi 2026-12-05): floating mentor chat above "Laporkan", knows the page and question in view. --}}
        @auth
            <livewire:mentor.live-chat />
            {{-- Revisi 2026-12-06: Diamond top-up sheet, opens when a Diamond payment fails for lack of balance. --}}
            <livewire:wallet.top-up-sheet />
            <livewire:premium.quick-checkout />
        @endauth
    </body>
</html>
