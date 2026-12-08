<!DOCTYPE html>
{{-- Full-screen layout (#[Layout('layouts.fullscreen')], revisi 2026-12-07): no sidebar, header, or bottom
     navigation; the page fills the whole viewport (Skular Arena). Cookie banner and legal links are kept (AGENTS:
     every layout), the links as a tiny line in the corner. Data: optional $title. --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-density="{{ \App\Enums\UiDensity::forUser(auth()->user()) }}" class="h-full bg-navy">
    <head>
        @include('partials.head', ['robots' => 'noindex, nofollow', 'title' => $title ?? null])
    </head>
    <body x-data class="h-full overflow-hidden bg-navy text-white antialiased">
        @include('partials.cookie-consent')
        @include('partials.behavior')

        {{ $slot }}

        <x-legal.links data-game-legal class="pointer-events-auto fixed end-2 bottom-1 z-[90] gap-x-2 text-[9px] opacity-40 hover:opacity-90" link-class="text-white/80 hover:text-white" />

        @persist('toast')
            @include('partials.toast')
        @endpersist
    </body>
</html>
