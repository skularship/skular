{{-- Plan badge (revisi 2026-12-06): Pro and Gratis look clearly different. Pro = gold star pill, Gratis = plain
     outline pill. Hidden while Premium is switched off. Props: user, size (xs | sm). --}}
@props([
    'user' => null,
    'size' => 'xs',
])

@if ($user && config('pricing.enabled'))
    @if ($user->hasPro())
        <span {{ $attributes->class(['inline-flex shrink-0 items-center gap-0.5 rounded-full sk-grad-sunrise font-display font-black text-brand-ink shadow-[0_2px_0_var(--color-brand-gold-edge)]', 'px-1.5 py-0.5 text-[0.625rem]' => $size === 'xs', 'px-2.5 py-1 text-xs' => $size !== 'xs']) }} data-test="plan-badge-pro">
            <x-icons.app-icon name="star" variant="s" class="size-3" />PRO
        </span>
    @else
        <span {{ $attributes->class(['inline-flex shrink-0 items-center rounded-full border border-zinc-300 bg-white font-display font-extrabold text-zinc-500', 'px-1.5 py-0.5 text-[0.625rem]' => $size === 'xs', 'px-2.5 py-1 text-xs' => $size !== 'xs']) }} data-test="plan-badge-free">
            {{ __('Gratis') }}
        </span>
    @endif
@endif
