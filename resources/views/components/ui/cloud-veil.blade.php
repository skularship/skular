{{-- Thick cloud veil (revisi 2026-12-06): visible, puffy clouds that rise and fade in over the bottom of a "coming
     soon" or locked preview. Place it inside a `relative overflow-hidden` box. Props: full (cover the whole box). --}}
@props(['full' => false])

<span {{ $attributes->class(['sk-veil', 'sk-veil--full' => $full]) }} aria-hidden="true">
    <span class="sk-veil__puff"></span>
    <span class="sk-veil__puff"></span>
    <span class="sk-veil__puff"></span>
    <span class="sk-veil__puff"></span>
    <span class="sk-veil__puff"></span>
    <span class="sk-veil__puff"></span>
</span>
