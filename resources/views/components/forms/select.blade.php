{{-- Select input. Props: name, label, hint. --}}
@props([
    'name' => null,
    'label' => null,
    'hint' => null,
])

@php
    $name ??= $attributes->whereStartsWith('wire:model')->first();

    $fieldId = $attributes->get('id') ?? uniqid('select-');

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

    <select
        {{ $attributes->merge($extraAttributes)->merge(['id' => $fieldId])->class([
            'sk-field block h-11 appearance-none px-3.5 py-2 text-base leading-[1.375rem] sm:text-[0.9375rem]',
            $hasError ? 'sk-field--error' : '',
        ]) }}
    >
        {{ $slot }}
    </select>

    @if ($hasError)
        <p class="mt-1.5 text-sm text-red-600" data-test="error-{{ $name }}">
            {{ $errors->first($name) }}
        </p>
    @elseif (filled($hint))
        <p class="mt-1.5 text-sm text-zinc-500 dark:text-zinc-400">{{ $hint }}</p>
    @endif
</div>
