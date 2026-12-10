{{-- Wheel picker (revisi 2026-12-10, Farhan "box swipe yang lucu"): a swipeable box for ordered choices. The chosen
     option sits in the middle, its neighbours fan out above and below and blur the further away they are. Swipe, drag,
     scroll, arrow keys or tap; a tiny hint on touch screens until the first swipe. Logic: resources/js/wheel-picker.js.
     Props: model (Alpine path, e.g. answers.semester), options (value => label, first entry may be the empty value),
     label (accessible name), id, test (data-test). --}}
@props([
    'model',
    'options' => [],
    'label' => '',
    'id' => null,
    'test' => null,
])

@php
    $items = collect($options)->map(fn ($text, $value): array => ['v' => (string) $value, 'l' => (string) $text])->values()->all();
@endphp

<div
    x-data="skWheel(@js($items))"
    x-modelable="value"
    x-model="{{ $model }}"
    {{ $attributes->class(['sk-wheel']) }}
    @if ($test) data-test="{{ $test }}" @endif
>
    <div
        @if ($id) id="{{ $id }}" @endif
        class="sk-wheel__box"
        role="listbox"
        tabindex="0"
        aria-label="{{ $label }}"
        x-bind:aria-activedescendant="'{{ $id ?? 'wheel' }}-opt-' + index"
        x-on:keydown.arrow-up.prevent="move(-1)"
        x-on:keydown.arrow-down.prevent="move(1)"
        x-on:keydown.home.prevent="settle(0)"
        x-on:keydown.end.prevent="settle(items.length - 1)"
        x-on:pointerdown="grab($event)"
        x-on:pointermove="drag($event)"
        x-on:pointerup="release()"
        x-on:pointercancel="release()"
        x-on:wheel.prevent="scroll($event)"
        x-bind:class="dragging && 'is-dragging'"
        data-sfx="none"
    >
        <span class="sk-wheel__lens" aria-hidden="true"></span>
        <template x-for="(item, i) in items" :key="item.v">
            <button
                type="button"
                tabindex="-1"
                role="option"
                class="sk-wheel__item"
                x-bind:id="'{{ $id ?? 'wheel' }}-opt-' + i"
                x-bind:aria-selected="i === index ? 'true' : 'false'"
                x-bind:class="i === index && 'is-on'"
                x-bind:style="styleFor(i)"
                x-on:click="pick(i)"
                x-text="item.l"
                data-sfx="none"
            ></button>
        </template>
    </div>
    <p class="sk-wheel__hint" x-show="touch && ! swiped" x-cloak aria-hidden="true">
        <x-icons.app-icon name="arrows-up-down" class="size-3.5" /> {{ __('geser') }}
    </p>
</div>
