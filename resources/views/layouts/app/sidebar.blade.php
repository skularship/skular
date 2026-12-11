<!DOCTYPE html>
{{-- Main mentee layout: floating glass sidebar on desktop with a slim top row (notification bell), glass top bar
     + drawer and a floating bottom navigation (Daftar, Beasiswa, Latihan, Game, Pengaturan) on phones, blob backdrop, page transition root (data-page-root) with auto-reveal, toast area.
     Data: optional $title. --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-density="{{ \App\Enums\UiDensity::forUser(auth()->user()) }}">
    <head>
        {{-- Every page behind this shell requires a session: crawling is
             allowed so the noindex directive is readable, indexing is not. --}}
        @include('partials.head', ['robots' => 'noindex, nofollow'])
    </head>
    {{-- The empty x-data root is required: the sidebar toggle and its x-show
         panel live outside any component, and Alpine only evaluates directives
         that sit inside an Alpine scope. --}}
    <body x-data class="min-h-screen bg-brand-cream text-zinc-800 antialiased">
        @include('partials.cookie-consent')
        @include('partials.behavior')
        @include('partials.celebrate-flash')

        @include('partials.backdrop')

        <div class="flex min-h-screen">
            <!-- Desktop Sidebar: a glass panel floating 12px from the edges -->
            <div class="sticky top-0 hidden h-dvh shrink-0 p-3 pe-0 lg:block">
                <aside class="sk-glass flex h-full w-[264px] flex-col rounded-[30px] px-3 pt-5 pb-4">
                    @include('partials.sidebar-nav')
                </aside>
            </div>

            <!-- Mobile Sidebar Backdrop -->
            <div
                x-cloak
                x-show="$store.sidebar.open"
                x-transition.opacity
                x-on:click="$store.sidebar.open = false"
                class="fixed inset-0 z-40 bg-brand-ink/35 lg:hidden"
            ></div>

            <!-- Mobile Sidebar: the same glass panel in a drawer -->
            <div
                x-cloak
                x-show="$store.sidebar.open"
                x-on:keydown.escape.window="$store.sidebar.open = false"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="-translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="-translate-x-full"
                class="fixed inset-y-0 start-0 z-50 flex max-w-[86vw] p-2 lg:hidden"
            >
                <aside class="sk-glass flex h-full w-[264px] max-w-full flex-col rounded-[30px] px-3 pt-4 pb-4">
                    @include('partials.sidebar-nav', ['mobile' => true])
                </aside>
            </div>

            <div class="flex min-w-0 flex-1 flex-col">
                <!-- Mobile Header -->
                <header class="sk-app-header sk-glass sticky top-0 z-30 flex min-h-16 items-center gap-2 rounded-b-[22px] px-4 py-3 max-[400px]:gap-1.5 max-[400px]:px-3 lg:hidden">
                    <button
                        type="button"
                        x-on:click="$store.sidebar.open = true"
                        aria-label="{{ __('Toggle sidebar') }}"
                        class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-brand-line bg-white text-brand-ink transition hover:bg-brand-cream"
                    >
                        <x-icons.app-icon name="bars-2" class="size-5" />
                    </button>

                    <div class="flex min-w-0 flex-1 justify-center max-[400px]:hidden">
                        <x-brand.app-logo href="{{ route('dashboard') }}" wire:navigate />
                    </div>

                    <livewire:wallet.badge :key="'wallet-mobile'" />
                    <livewire:notifications.bell />

                    <x-navigation.user-menu :show-name="false" />
                </header>

                <main data-page-root data-auto-reveal class="min-w-0 flex-1 overflow-x-clip px-4 pt-6 pb-28 sm:px-6 lg:p-8 lg:pt-5">
                    @if (request()->routeIs('dashboard', 'journey.*', 'jalur.*'))
                        {{-- Step page (keputusan Farhan 2026-12-08): only the steps, Pro and Diamond here; the promo
                             banners (Lucky Draw, Arena, ...) step aside (promo-banner view). --}}
                        <span hidden data-step-page></span>
                    @endif
                    @if (request()->routeIs('journey.*', 'jalur.*'))
                        {{-- Ambience zone (revisi 2026-12-05): the calm music only plays inside the langkah pages. --}}
                        <span hidden data-ambient-zone></span>
                    @endif
                    {{-- Desktop top row (revisi 2026-12-05): notifications at the top right, like a small inbox;
                         revisi 2026-12-07: a running promo banner next to the bell. --}}
                    <div class="mb-4 hidden items-center justify-end gap-2 lg:flex" data-no-reveal>
                        @persist('promo-top')
                            <livewire:notifications.promo-banner variant="top" />
                        @endpersist
                        <livewire:wallet.badge :key="'wallet-desktop'" />
                        <livewire:notifications.bell />
                    </div>

                    {{-- Keputusan Farhan 2026-12-08: no billboard across the top any more; notices live in the bell (top
                         right) and the small promo card above the account (bottom left). --}}
                    {{ $slot }}

                    {{-- The desktop sidebar carries these links; phones get them under the page. --}}
                    <x-legal.links class="mt-10 justify-center gap-x-3 gap-y-1 text-xs lg:hidden" link-class="text-zinc-500 hover:text-brand-teal" />
                </main>
            </div>
        </div>

        <!-- Mobile primary navigation: floating glass bar with the main menus (five, six with Toko) (App\Support\MainNavigation::phoneLinks) -->
        <nav
            class="sk-glass fixed inset-x-3 bottom-[max(0.75rem,env(safe-area-inset-bottom))] z-30 rounded-[24px] lg:hidden"
            aria-label="{{ __('Navigasi cepat') }}"
            data-test="bottom-nav"
        >
            @php $phone_links = \App\Support\MainNavigation::phoneLinks(); @endphp
            <ul @class(['mx-auto grid h-[4.25rem] max-w-md gap-0.5 px-1.5', 'grid-cols-6' => count($phone_links) > 5, 'grid-cols-5' => count($phone_links) <= 5])>
                @foreach ($phone_links as $link)
                    @php $is_active = request()->routeIs($link['pattern']); @endphp

                    <li class="py-1.5">
                        <a
                            href="{{ route($link['route']) }}"
                            wire:navigate
                            @if ($is_active) aria-current="page" @endif
                            @class([
                                'relative flex h-full flex-col items-center justify-center gap-0.5 rounded-[18px] border-2 font-display text-[0.6875rem] transition-colors',
                                'border-brand-teal/30 bg-brand-teal-soft/70 font-black text-brand-teal-deep' => $is_active,
                                'border-transparent font-extrabold text-zinc-500 hover:text-zinc-800' => ! $is_active,
                            ])
                        >
                            <span @class(['grid size-7 place-items-center rounded-lg text-white', $link['grad'], 'opacity-60' => ! $is_active])>
                                <x-icons.app-icon :name="$link['icon']" variant="s" class="size-4" />
                            </span>
                            <x-ui.feature-dot :nav="$link['key']" class="absolute! top-1.5 right-2" />
                            <span class="max-w-full truncate px-0.5">{{ $link['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        {{-- Revisi 2026-12-10: opening the menu of the last feature change marks its red dot as seen in this browser. --}}
        @php $feature_seen = \App\Support\FeatureUpdate::seenHere(); @endphp
        @if ($feature_seen !== null)
            <span hidden x-data x-init="(() => { try { window.localStorage.setItem('skular.feature.seen', @js($feature_seen['key'])) } catch (e) {} })(); $dispatch('skular-feature-seen')"></span>
        @endif

        {{-- Admin Product: in-place copy editor (pencils + side panel). Only for accounts that may edit. --}}
        @if (app(\App\Contracts\ContentOverrideServiceInterface::class)->canEdit(auth()->user()))
            <livewire:admin-product.content-editor />
        @endif

        {{-- Revisi 2026-12-07: personal Pro discount pop-up for non-Pro mentees (every few minutes + after a step). --}}
        <livewire:notifications.pro-nudge />
        <livewire:notifications.gift-welcome />
        {{-- Keputusan Farhan 2026-12-08: short "Welcome to Skular" for a new account (replaces the first long tour). --}}
        <livewire:onboarding.welcome />

        @persist('toast')
            @include('partials.toast', ['above_mobile_nav' => true])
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
