<!DOCTYPE html>
{{-- Document layout (#[Layout('layouts.document')], revisi 2026-12-11): a quiet cream page that holds one printable
     A4 sheet (Profil Diri ala Skular), no app chrome. Cookie banner, behavior tracking and legal links are kept
     (AGENTS: every layout) and hidden when printing. Data: optional $title. --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-density="{{ \App\Enums\UiDensity::forUser(auth()->user()) }}" class="bg-brand-cream print:bg-white">
    <head>
        @include('partials.head', ['robots' => 'noindex, nofollow', 'title' => $title ?? null])
    </head>
    <body x-data class="min-h-screen bg-brand-cream text-brand-ink antialiased print:bg-white">
        <div class="print:hidden">
            @include('partials.cookie-consent')
        </div>
        @include('partials.behavior')

        {{ $slot }}

        <x-legal.links class="mx-auto max-w-[210mm] justify-center px-4 pb-8 text-[11px] print:hidden" link-class="text-zinc-500 transition hover:text-brand-ink" />
    </body>
</html>
