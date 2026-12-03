{{-- Decorative backdrop behind the glass chrome: four soft brand blobs (amber, teal, peach, mint) fixed on the cream
     page, so the sidebar and bars read as glass. Each blob is a radial fade of its text color (no CSS filter, which was
     too heavy on low-end phones). Hidden from assistive tech and never interactive. Pass ['local' => true] to pin
     it to the nearest positioned parent instead of the viewport (landing hero: a fixed layer was too costly there). --}}
<div @class(['sk-backdrop', 'sk-backdrop--local' => $local ?? false]) aria-hidden="true">
    <span class="-top-48 -left-40 size-[560px] text-brand-amber/40"></span>
    <span class="top-1/4 -left-56 size-[520px] text-brand-teal-light/25"></span>
    <span class="-bottom-40 left-8 size-[500px] text-brand-peach/40"></span>
    <span class="top-1/2 -right-48 size-[460px] text-brand-mint-soft"></span>
</div>
