{{-- Text input with optional label and password visibility toggle. Props: name, label, type, value, viewable. Shows the validation error border for name. --}}
@props([
    'name' => null,
    'label' => null,
    'type' => 'text',
    'value' => null,
    'viewable' => false,
])

@php
    $name ??= $attributes->whereStartsWith('wire:model')->first();

    $fieldId = $attributes->get('id') ?? uniqid('input-');

    $hasError = filled($name) && $errors->has($name);

    $extraAttributes = array_filter([
        'name' => $name,
    ], fn ($attribute) => filled($attribute));
@endphp

<div class="w-full">
    @if (filled($label))
        <label for="{{ $fieldId }}" class="mb-1.5 block font-display text-sm font-bold text-zinc-800">
            {{ $label }}
        </label>
    @endif

    <div @if ($viewable) x-data="{ visible: false }" @endif class="relative">
        <input
            {{ $attributes->merge($extraAttributes)->merge(['id' => $fieldId])->class([
                'sk-field block h-11 appearance-none py-2 ps-3.5 pe-3.5 text-base leading-[1.375rem] sm:text-[0.9375rem]',
                $viewable ? 'pe-11' : '',
                $hasError ? 'sk-field--error' : '',
            ]) }}
            @if ($viewable)
                :type="visible ? 'text' : '{{ $type }}'"
            @else
                type="{{ $type }}"
            @endif
            @if ($value !== null) value="{{ $value }}" @endif
        />

        @if ($viewable)
            <button
                type="button"
                x-on:click="visible = ! visible"
                x-bind:aria-label="visible ? '{{ __('Hide') }}' : '{{ __('Show') }}'"
                class="absolute end-1.5 top-1/2 flex size-8 -translate-y-1/2 items-center justify-center rounded-lg text-zinc-400 transition hover:bg-brand-cream-deep hover:text-zinc-700"
            >
                <x-icons.app-icon name="eye" class="size-4" x-show="! visible" />
                <x-icons.app-icon name="eye-slash" class="size-4" x-show="visible" x-cloak />
            </button>
        @endif
    </div>

    @if ($hasError)
        <p class="mt-1.5 text-sm text-red-600" data-test="error-{{ $name }}">
            {{ $errors->first($name) }}
        </p>
    @endif
</div>
