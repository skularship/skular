{{-- Renders one admin-defined practice form field (App\Data\PracticeFieldData) bound to a Livewire path. Props: field, model (e.g. "answers.{form}.{field}"). Checkbox/radio options get unique ids; checkbox models must be arrays (seeded by ModulePlayer). --}}
@props([
    'field',
    'model',
])

@php
    /** @var \App\Data\PracticeFieldData $field */
    $fieldId = 'field-'.str_replace(['.', ' '], '-', $model);
    $hasError = $errors->has($model);
    $errorMessage = $errors->first($model);
    $helpText = $field->help_text;
    $type = $field->type->value;
    $selected = data_get($this, $model);
    $isGroup = in_array($type, ['radio', 'checkbox'], true);
    $selectedList = is_array($selected) ? $selected : [];
@endphp

<div class="w-full" data-field="{{ $field->name }}">
    <div class="mb-1.5 flex flex-wrap items-baseline gap-1.5">
        @if ($isGroup)
            {{-- An option group has no single control to point at, so the
                 question text names the group through aria-labelledby. --}}
            <span id="{{ $fieldId }}-label" class="block text-sm font-medium text-zinc-700">
                {{ $field->label }}
            </span>
        @else
            <label for="{{ $fieldId }}" class="block text-sm font-medium text-zinc-700">
                {{ $field->label }}
            </label>
        @endif

        @if ($field->required)
            <span class="text-xs font-medium text-red-500">{{ __('wajib') }}</span>
        @endif
    </div>

    @if ($type === 'textarea')
        <div x-data="{ count: {{ mb_strlen((string) ($selected ?? '')) }} }">
            <textarea
                id="{{ $fieldId }}"
                wire:model="{{ $model }}"
                rows="6"
                placeholder="{{ $field->placeholder }}"
                x-on:input="count = $event.target.value.length"
                @class([
                    'block w-full rounded-xl border bg-white px-3.5 py-3 text-base leading-relaxed shadow-none transition sm:text-sm',
                    'text-zinc-700 placeholder:text-zinc-400',
                    'focus:outline-hidden focus:ring-2 focus:ring-offset-2 focus:ring-accent focus:ring-offset-accent-foreground',
                    'border-red-500 focus:ring-red-500' => $hasError,
                    'border-zinc-200' => ! $hasError,
                ])
            ></textarea>

            <p class="mt-1 text-end text-[0.6875rem] font-medium text-zinc-400">
                <span x-text="count">{{ mb_strlen((string) ($selected ?? '')) }}</span> {{ __('karakter') }}
            </p>
        </div>

    @elseif ($type === 'number')
        <x-forms.input
            id="{{ $fieldId }}"
            wire:model="{{ $model }}"
            type="number"
            step="any"
            :placeholder="$field->placeholder"
        />

    @elseif ($type === 'date')
        <x-forms.input
            id="{{ $fieldId }}"
            wire:model="{{ $model }}"
            type="date"
        />

    @elseif ($type === 'url')
        <x-forms.input
            id="{{ $fieldId }}"
            wire:model="{{ $model }}"
            type="url"
            placeholder="{{ $field->placeholder ?? 'https://...' }}"
        />

    @elseif ($type === 'select')
        <x-forms.select id="{{ $fieldId }}" wire:model="{{ $model }}">
            <option value="">{{ $field->placeholder ?? __('Pilih salah satu') }}</option>
            @foreach ($field->options as $option)
                <option value="{{ $option }}" @selected($selected === $option)>{{ $option }}</option>
            @endforeach
        </x-forms.select>

    @elseif ($type === 'radio')
        <div class="flex flex-col gap-2" id="{{ $fieldId }}" role="radiogroup" aria-labelledby="{{ $fieldId }}-label">
            @foreach ($field->options as $option)
                @php $optionId = $fieldId.'-option-'.$loop->index; @endphp

                <label for="{{ $optionId }}" @class([
                    'flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border px-4 py-2.5 text-sm font-medium transition has-focus-visible:ring-2 has-focus-visible:ring-brand-teal',
                    'border-brand-teal bg-brand-teal/5 text-brand-teal' => $selected === $option,
                    'border-zinc-200 text-zinc-600 hover:border-zinc-300' => $selected !== $option,
                ])>
                    <input
                        type="radio"
                        id="{{ $optionId }}"
                        name="{{ $fieldId }}"
                        wire:model="{{ $model }}"
                        value="{{ $option }}"
                        class="size-4 border-zinc-300 text-brand-teal focus:ring-brand-teal"
                    >
                    {{ $option }}
                </label>
            @endforeach
        </div>

    @elseif ($type === 'checkbox')
        {{-- Each option is its own control: a unique id, a matching label and
             an array name. The Livewire model is always an array (seeded by
             ModulePlayer), so ticking one option never ticks the others. --}}
        <div class="flex flex-col gap-2" id="{{ $fieldId }}" role="group" aria-labelledby="{{ $fieldId }}-label" data-test="checkbox-group">
            @foreach ($field->options as $option)
                @php $optionId = $fieldId.'-option-'.$loop->index; @endphp

                <label for="{{ $optionId }}" class="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border border-zinc-200 px-4 py-2.5 text-sm font-medium text-zinc-600 transition hover:border-zinc-300 has-checked:border-brand-teal has-checked:bg-brand-teal/5 has-checked:text-brand-teal has-focus-visible:ring-2 has-focus-visible:ring-brand-teal">
                    <input
                        type="checkbox"
                        id="{{ $optionId }}"
                        name="{{ $fieldId }}[]"
                        wire:model="{{ $model }}"
                        value="{{ $option }}"
                        @checked(in_array($option, $selectedList, true))
                        class="size-4 rounded border-zinc-300 text-brand-teal focus:ring-brand-teal"
                    >
                    {{ $option }}
                </label>
            @endforeach
        </div>

    @elseif ($type === 'file')
        <div class="flex flex-col gap-2">
            <input
                id="{{ $fieldId }}"
                type="file"
                wire:model="{{ $model }}"
                class="block w-full cursor-pointer rounded-lg border border-dashed border-zinc-300 bg-zinc-50 px-4 py-3 text-sm text-zinc-600 file:mr-3 file:rounded-md file:border-0 file:bg-white file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-zinc-700 hover:border-brand-teal"
            >
            <x-loading.inline loading="upload" :target="$model" tone="teal" />
        </div>

    @else
        <x-forms.input
            id="{{ $fieldId }}"
            wire:model="{{ $model }}"
            type="text"
            :placeholder="$field->placeholder"
        />
    @endif

    @if ($hasError)
        <p class="mt-1.5 text-sm text-red-600">{{ $errorMessage }}</p>
    @elseif (filled($helpText))
        <p class="mt-1.5 text-sm text-zinc-500">{{ $helpText }}</p>
    @endif
</div>
