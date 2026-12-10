{{-- Red dot on the main menu item of the LAST feature change (App\Support\FeatureUpdate, revisi 2026-12-10). Hidden
     once this browser has seen the change key (opening that menu marks it). Props: nav (MainNavigation key). --}}
@props(['nav'])

@php $update = \App\Support\FeatureUpdate::forNav($nav); @endphp

@if ($update !== null)
    <span
        x-data="{ seen: (() => { try { return window.localStorage.getItem('skular.feature.seen') === @js($update['key']) } catch (e) { return false } })() }"
        x-on:skular-feature-seen.window="seen = true"
        x-show="! seen"
        x-cloak
        {{ $attributes->class(['pointer-events-none relative flex size-2.5 shrink-0']) }}
        title="{{ $update['title'] }}"
        data-test="feature-dot"
        data-feature="{{ $update['key'] }}"
    >
        <span class="absolute inline-flex size-full animate-ping rounded-full bg-coral opacity-60 motion-reduce:animate-none"></span>
        <span class="relative inline-flex size-2.5 rounded-full bg-coral ring-2 ring-white"></span>
        <span class="sr-only">{{ $update['title'] }}</span>
    </span>
@endif
