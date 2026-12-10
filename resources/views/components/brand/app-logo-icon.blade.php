{{-- Skular wordmark. It sits above the fold in every layout, so it is
     intentionally not lazy loaded, and its intrinsic size is declared to
     reserve space before the file arrives. Revisi 2026-12-09 (logo gepeng di HP): it never shrinks in a flex row
     and keeps its proportions (object-contain) when the row is narrow. --}}
<img src="/skular-logo.png" alt="{{ config('seo.site_name') }}" width="530" height="222" class="h-10 w-auto max-w-full shrink-0 object-contain" />
