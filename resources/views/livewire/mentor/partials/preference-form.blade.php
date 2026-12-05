{{-- Live Mentor AI answer-style form (revisi 2026-12-05), shared by the mentor's setup screen and Pengaturan.
     Vars: options (config live_mentor.preferences), prefix (wire:model path, e.g. "prefs"). --}}
<div class="flex flex-col gap-3" data-test="mentor-pref-form">
    @foreach (['length' => __('Panjang jawaban'), 'tone' => __('Nada'), 'format' => __('Bentuk'), 'examples' => __('Contoh')] as $field => $label)
        <fieldset>
            <legend class="sk-label mb-1.5 text-xs">{{ $label }}</legend>
            <div class="flex flex-wrap gap-1.5">
                @foreach ((array) ($options[$field] ?? []) as $value => $text)
                    <label class="cursor-pointer">
                        <input type="radio" class="peer sr-only" value="{{ $value }}" wire:model="{{ $prefix }}.{{ $field }}" data-test="mentor-pref-{{ $field }}-{{ $value }}">
                        <span class="inline-flex min-h-9 items-center rounded-full border-2 border-brand-line px-3 font-display text-xs font-extrabold text-zinc-600 transition peer-checked:border-brand-teal peer-checked:bg-brand-teal-soft peer-checked:text-brand-teal-deep peer-focus-visible:ring-2 peer-focus-visible:ring-brand-teal" data-sfx="select">{{ $text }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>
    @endforeach
    <label class="flex flex-col gap-1.5">
        <span class="sk-label text-xs">{{ __('Catatan buat mentor (opsional)') }}</span>
        <input type="text" wire:model="{{ $prefix }}.note" maxlength="{{ (int) ($options['note_max'] ?? 200) }}" placeholder="{{ __('Misal: aku anak IPA, jelasin pakai analogi sehari-hari') }}" class="sk-field text-sm" data-test="mentor-pref-note">
    </label>
</div>
