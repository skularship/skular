{{-- Clickable choice card ("opt" shape: border-2, radius 20px, icon in a rounded square, popping check) bound to an Alpine path (profiling wizard, Profiling Kilat). Props: model, value, title, description, icon, disabled, compact, grouped (single=radio, multi=checkbox), change, name. --}}
@props([
    'model',
    'value' => null,
    'title' => null,
    'description' => null,
    'icon' => null,
    'disabled' => false,
    'compact' => false,
    'grouped' => 'single',
    'change' => null,
    'name' => null,
])

@php
    /**
     * Interactive choice card for Profiling Kilat and the profiling wizard.
     *
     * `model` is an Alpine path holding the answer (for example
     * `answers.level`). `grouped="single"` renders a real radio input bound to
     * that path, so the browser itself guarantees one active card per question
     * and keyboard arrows move the selection natively. `grouped="multi"`
     * renders a checkbox derived from the same value.
     *
     * The selected look is driven by `data-selected` on the label plus
     * `group-data-[selected=true]:` variants on its children. Tailwind's
     * attribute selector wins over the default classes, so the state can never
     * flicker between two competing utilities, and the card keeps the same
     * border width and padding in every state (nothing in the grid moves).
     */
    $is_disabled = (bool) $disabled;
    $is_compact = (bool) $compact;
    $is_multi = $grouped === 'multi';
    $string_value = (string) $value;
    $json_value = json_encode($string_value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    $base_classes = $is_compact
        ? 'group relative flex w-full cursor-pointer items-center gap-2.5 rounded-2xl border-2 p-3 text-left select-none transition-[transform,background-color,border-color,box-shadow] duration-200 ease-out motion-reduce:transition-none'
        : 'group relative flex min-h-16 w-full cursor-pointer items-center gap-3.5 rounded-[20px] border-2 p-4 text-left select-none transition-[transform,background-color,border-color,box-shadow] duration-200 ease-out motion-reduce:transition-none';

    // Hover is gated by Tailwind v4 itself, which only applies it on devices
    // whose primary input can hover. Touch devices get the selected state only.
    // ESTAFET "opt" card: 2px warm border, soft amber fill and gold border when chosen.
    $interactive_classes = 'border-brand-line bg-white shadow-[0_2px_0_0_var(--color-brand-line)] hover:-translate-y-0.5 hover:border-brand-gold/60 hover:bg-brand-cream has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-brand-teal active:translate-y-0 data-[selected=true]:translate-y-0 data-[selected=true]:border-brand-gold data-[selected=true]:bg-brand-amber-soft data-[selected=true]:shadow-[0_3px_0_0_var(--color-brand-gold-edge)]';

    $disabled_classes = 'cursor-not-allowed border-dashed border-zinc-300 bg-zinc-100/80 opacity-70';

    $wrapper_classes = $base_classes.' '.($is_disabled ? $disabled_classes : $interactive_classes);

    $icon_classes = 'flex shrink-0 items-center justify-center rounded-xl bg-brand-cream-deep text-brand-teal transition duration-200 ease-out group-data-[selected=true]:bg-brand-gold group-data-[selected=true]:text-brand-ink motion-reduce:transition-none';

    $title_classes = 'block break-words font-display text-[0.9375rem] leading-snug font-bold text-zinc-800 transition-colors duration-200 group-data-[selected=true]:text-brand-ink';

    $description_classes = 'mt-0.5 block text-xs leading-relaxed text-zinc-500 transition-colors duration-200 group-data-[selected=true]:text-brand-ink/75';

    $indicator_classes = ($is_multi ? 'rounded-md' : 'rounded-full').' flex size-6 shrink-0 items-center justify-center border-2 border-brand-sand bg-white transition-[background-color,border-color] duration-200 ease-out group-data-[selected=true]:border-brand-gold-edge group-data-[selected=true]:bg-brand-gold motion-reduce:transition-none';

    $checked_expression = $is_multi
        ? '(Array.isArray('.$model.') ? '.$model.' : []).includes('.$json_value.')'
        : 'String(('.$model.') ?? \'\') === '.$json_value;
@endphp

<label
    {{ $attributes->merge(['class' => $wrapper_classes]) }}
    @unless ($is_multi) data-sfx="select" @endunless
    @if (! $is_disabled)
        x-bind:data-selected="{{ $checked_expression }} ? 'true' : 'false'"
    @endif
    @if ($is_disabled) aria-disabled="true" @endif
>
    <input
        type="{{ $is_multi ? 'checkbox' : 'radio' }}"
        value="{{ $string_value }}"
        name="{{ $name ?? $model }}"
        {{-- The label's click is re-dispatched on this input; single choices keep the "select" sound,
             multi choices fall back to check/uncheck. --}}
        @unless ($is_multi) data-sfx="select" @endunless
        @if ($is_multi)
            x-bind:checked="{{ $checked_expression }}"
            @if (filled($change))
                x-on:change="{{ $change }}({{ $json_value }})"
            @endif
        @else
            x-model="{{ $model }}"
        @endif
        @disabled($is_disabled)
        class="sr-only"
    />

    @if (filled($icon))
        <span
            class="{{ $icon_classes.' '.($is_compact ? 'size-8' : 'size-9') }}"
            aria-hidden="true"
        >
            <x-icons.app-icon :name="$icon" :class="$is_compact ? 'size-3.5' : 'size-4'" />
        </span>
    @endif

    <span class="min-w-0 flex-1">
        <span class="{{ $title_classes }}">{{ $title ?? $slot }}</span>

        @if (filled($description))
            <span class="{{ $description_classes }}">{{ $description }}</span>
        @endif
    </span>

    <span
        class="{{ $indicator_classes.' '.($is_compact ? 'mt-0' : 'mt-0.5') }}"
        aria-hidden="true"
    >
        {{-- Check mark "pops": a springy overshoot when the card becomes selected. --}}
        <span class="flex scale-50 opacity-0 transition-[opacity,transform] duration-300 ease-[cubic-bezier(0.34,1.56,0.64,1)] group-data-[selected=true]:scale-100 group-data-[selected=true]:opacity-100 motion-reduce:transition-none">
            <x-icons.app-icon name="check" variant="m" class="size-3.5 text-brand-ink" />
        </span>
    </span>
</label>
