{{-- Button (<x-actions.button>). Props: variant (primary/teal/dark/outline/filled/ghost/danger), size (xs/sm/base|md/lg), icon, iconTrailing, type, loading (config/loading.php copy key), loadingText, loadingTarget. Raised 3D shape for primary/teal/dark/outline/danger; shows a loading label while its wire:click target runs. --}}
@props([
    'variant' => 'primary',
    'size' => 'base',
    'icon' => null,
    'iconVariant' => 'm',
    'iconTrailing' => null,
    'type' => 'button',
    'loading' => null,
    'loadingText' => null,
    'loadingTarget' => null,
])

@php
    // Loading copy can come from an explicit `loading-text`, or from a shared
    // key in config/loading.php so every save/send/AI action reads the same.
    if (blank($loadingText) && filled($loading)) {
        // Literal keys such as `ai.mentor` must not go through dot notation.
        $copy = config('loading.copy', [])[$loading] ?? null;

        $loadingText = filled($copy) ? __($copy) : null;
    }

    $wireClick = $attributes->whereStartsWith('wire:click')->first();
    $target = $loadingTarget ?? $wireClick;
    $hasStaticDisabled = $attributes->has('disabled');
    $showsLoading = ($type === 'submit' && ! $hasStaticDisabled) || filled($wireClick);

    // A form submit has no single action to target, so it swaps on any request
    // inside its component (auth and wizard forms only ever run one at a time).
    $swapsLabel = $showsLoading && filled($loadingText) && ($type === 'submit' || filled($target));

    $square = $slot->isEmpty() && ! $iconTrailing;

    // ESTAFET sizes: h-8 / h-10 / h-11 / h-14, radius 12px for the small ones, 16px above.
    $sizeClasses = match ($size) {
        'xs' => $square ? 'size-8 rounded-xl text-[13px]' : 'h-8 rounded-xl px-3 text-[13px]',
        'sm' => $square ? 'size-10 rounded-xl text-sm' : 'h-10 rounded-xl px-4 text-sm',
        'lg' => $square ? 'size-14 rounded-2xl text-base' : 'h-14 rounded-2xl px-6 text-base',
        default => $square ? 'size-11 rounded-2xl text-[15px]' : 'h-11 rounded-2xl px-5 text-[15px]',
    };

    $variantClasses = match ($variant) {
        'teal' => 'sk-btn-3d sk-btn--teal',
        'dark' => 'sk-btn-3d sk-btn--dark',
        'outline' => 'sk-btn-3d sk-btn--outline',
        'filled' => 'bg-brand-cream-deep text-brand-ink hover:bg-brand-sand/70',
        'ghost' => 'bg-transparent text-zinc-800 hover:bg-brand-cream-deep/80',
        'danger' => 'sk-btn-3d sk-btn--danger',
        default => 'sk-btn-3d sk-btn--primary',
    };

    $iconSize = $square ? 'size-5' : 'size-4';

    $loadingAttributes = $showsLoading ? ['wire:loading.attr' => 'disabled'] : [];
@endphp

<button
    {{ $attributes->class([
        'relative inline-flex select-none items-center justify-center gap-2 whitespace-nowrap font-display font-extrabold',
        'disabled:pointer-events-none disabled:cursor-default disabled:opacity-50 disabled:shadow-none',
        $sizeClasses,
        $variantClasses,
    ])->merge(['type' => $type])->merge($loadingAttributes) }}
>
    @if (filled($icon))
        @if ($swapsLabel)
            <span class="inline-flex shrink-0" wire:loading.remove @if (filled($target)) wire:target="{{ $target }}" @endif>
                <x-icons.app-icon :name="$icon" :variant="$iconVariant" class="{{ $iconSize }}" />
            </span>
        @else
            <x-icons.app-icon :name="$icon" :variant="$iconVariant" class="{{ $iconSize }}" />
        @endif
    @endif

    @if ($swapsLabel)
        <span wire:loading.remove @if (filled($target)) wire:target="{{ $target }}" @endif>{{ $slot }}</span>
        <span wire:loading aria-hidden="true" @if (filled($target)) wire:target="{{ $target }}" @endif>{{ $loadingText }}</span>
    @else
        {{-- display: contents (app.css): no layout of its own, except inside a CTA bar where it ellipsizes. --}}
        <span class="sk-btn-label">{{ $slot }}</span>
    @endif

    @if (filled($iconTrailing))
        @if ($swapsLabel)
            <span class="inline-flex shrink-0" wire:loading.remove @if (filled($target)) wire:target="{{ $target }}" @endif>
                <x-icons.app-icon :name="$iconTrailing" :variant="$iconVariant" class="{{ $iconSize }}" />
            </span>
        @else
            <x-icons.app-icon :name="$iconTrailing" :variant="$iconVariant" class="{{ $iconSize }}" />
        @endif
    @endif

    @if ($showsLoading)
        <span
            class="hidden shrink-0"
            wire:loading.class.remove="hidden"
            @if (filled($target)) wire:target="{{ $target }}" @endif
            aria-hidden="true"
        >
            <x-icons.spinner class="{{ $iconSize }}" />
        </span>

        {{-- A single live region per button keeps screen readers informed without
             announcing the visible label swap twice. --}}
        <span
            class="sr-only"
            role="status"
            aria-live="polite"
            wire:loading
            @if (filled($target)) wire:target="{{ $target }}" @endif
        >{{ $loadingText ?? __('Lagi diproses…') }}</span>
    @endif
</button>
