{{-- Behaviour tracking (revisi 2026-12-05): hands the page view token to resources/js/behavior.js, which sends the
     visible time back once. Rendered only when TrackPageView recorded this page. --}}
@if (request()->attributes->has('skular_view'))
    <span hidden data-skular-view="{{ request()->attributes->get('skular_view') }}" data-skular-view-csrf="{{ csrf_token() }}" data-skular-view-url="{{ route('behavior.duration') }}"></span>
@endif
