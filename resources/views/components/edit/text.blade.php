{{--
    Editable text for Admin Product (<x-edit.text>). Renders the text as `as` (span by default). When an
    Admin Product or Super Admin has the edit mode on, a small pencil opens the content editor side panel
    (App\Livewire\AdminProduct\ContentEditor) with a signed payload; mentees never see the pencil.

    Props: key (override key, "ui:<name>" or "journey.<type>:<id>:<field>"), value (already resolved text, e.g.
    from JourneyContentService), default (code text; for journey keys the server reads the config default),
    label (shown in the panel and in the change log), as (tag), multiline.
--}}
@props([
    'key',
    'value' => null,
    'default' => '',
    'label' => null,
    'as' => 'span',
    'multiline' => false,
])

@php
    $overrides = app(\App\Contracts\ContentOverrideServiceInterface::class);
    $shown = $value ?? $overrides->get($key, (string) $default);
    $editing = $overrides->isEditing(auth()->user());
    $token = $editing
        ? encrypt([
            'key' => $key,
            'default' => (string) $default,
            'label' => $label ?? $key,
            'page' => request()->route()?->getName(),
            'multiline' => (bool) $multiline,
        ])
        : null;
@endphp

<{{ $as }} {{ $attributes->class(['relative' => $editing, 'outline-dashed outline-2 outline-offset-4 outline-gold/70 rounded-md' => $editing]) }}>{{ $shown }}@if ($editing)<button
        type="button"
        class="ml-1.5 inline-grid size-6 translate-y-[-2px] place-items-center rounded-full bg-gold align-middle text-ink shadow-[0_2px_0_var(--color-brand-gold-edge)] print:hidden"
        aria-label="{{ __('Ubah teks: :label', ['label' => $label ?? $key]) }}"
        data-sfx="select"
        data-test="edit-pencil"
        x-data
        x-on:click.prevent.stop="$dispatch('content-editor-open', { token: @js($token) })"
    ><x-icons.app-icon name="pencil" variant="m" class="size-3.5" /></button>@endif</{{ $as }}>
