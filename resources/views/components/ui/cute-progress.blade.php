{{-- Cute step progress bar (revisi 2026-12-06): no number on screen, only a soft gradient fill with a glossy line,
     milestone dots and a little star knob riding the tip (a check once full). The value stays for screen readers.
     Props: value (0-100), tone (leaf/sunrise/ocean), size (sm/md), on_dark (track on a dark card), label. --}}
@props([
    'value' => 0,
    'tone' => 'leaf',
    'size' => 'md',
    'onDark' => false,
    'label' => null,
])

@php
    $percentage = max(0, min(100, (int) $value));
    $full = $percentage >= 100;
    $grad = match ($tone) {
        'sunrise' => 'sk-grad-sunrise',
        'ocean' => 'sk-grad-ocean',
        default => 'sk-grad-leaf',
    };
    $small = $size === 'sm';
@endphp

<div
    {{ $attributes->class(['sk-cute-bar relative', 'is-sm' => $small, 'is-dark' => $onDark]) }}
    role="progressbar"
    aria-valuenow="{{ $percentage }}"
    aria-valuemin="0"
    aria-valuemax="100"
    aria-label="{{ $label ?: __('Progres langkah') }}"
    style="--sk-cute: {{ $percentage / 100 }}"
>
    <span class="sk-cute-track">
        @foreach ([25, 50, 75] as $tick)
            <span @class(['sk-cute-tick', 'is-passed' => $percentage >= $tick]) style="left: {{ $tick }}%" aria-hidden="true"></span>
        @endforeach
        <span class="sk-cute-fill {{ $grad }}" aria-hidden="true"></span>
    </span>
    @if ($percentage > 0)
        <span @class(['sk-cute-knob', 'is-full' => $full]) aria-hidden="true">
            <x-icons.app-icon :name="$full ? 'check' : 'star'" variant="s" @class(['size-2.5' => $small, 'size-3' => ! $small]) />
        </span>
    @endif
</div>
