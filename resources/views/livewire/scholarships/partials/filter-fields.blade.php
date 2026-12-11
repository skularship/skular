{{-- Shared filter fields of the Beasiswa list and the Kalender Beasiswa (revisi 2026-12-10, Farhan: the calendar
     filters exactly like the list). Needs the Livewire properties level, scope, funding, semester, lacking, location
     and the actions toggleRequirement/checkAllRequirements, plus levels, scopes, fundings, requirement_groups and
     locations from the view data. --}}
<fieldset class="mt-4">
    <legend class="sk-label">{{ __('Jenjang') }}</legend>
    <div class="mt-2 flex flex-wrap gap-2">
        @foreach ($levels as $option)
            <button type="button" wire:click="$set('level', '{{ $level === $option->value ? '' : $option->value }}')" @class(['rounded-full border-2 px-3.5 py-1.5 font-display text-sm font-bold transition', 'border-brand-teal bg-brand-teal text-white' => $level === $option->value, 'border-brand-line bg-white text-brand-ink hover:border-brand-teal/50' => $level !== $option->value]) data-sfx="select">{{ $option->label() }}</button>
        @endforeach
    </div>
</fieldset>

<fieldset class="mt-4">
    <legend class="sk-label">{{ __('Cakupan') }}</legend>
    <div class="mt-2 flex flex-wrap gap-2">
        @foreach ($scopes as $option)
            <button type="button" wire:click="$set('scope', '{{ $scope === $option->value ? '' : $option->value }}')" @class(['rounded-full border-2 px-3.5 py-1.5 font-display text-sm font-bold transition', 'border-brand-teal bg-brand-teal text-white' => $scope === $option->value, 'border-brand-line bg-white text-brand-ink hover:border-brand-teal/50' => $scope !== $option->value]) data-sfx="select">{{ $option->label() }}</button>
        @endforeach
    </div>
</fieldset>

<fieldset class="mt-4">
    <legend class="sk-label">{{ __('Pendanaan') }}</legend>
    <div class="mt-2 flex flex-wrap gap-2">
        @foreach ($fundings as $option)
            <button type="button" wire:click="$set('funding', '{{ $funding === $option->value ? '' : $option->value }}')" @class(['rounded-full border-2 px-3.5 py-1.5 font-display text-sm font-bold transition', 'border-leaf bg-leaf text-white' => $funding === $option->value, 'border-brand-line bg-white text-brand-ink hover:border-leaf/50' => $funding !== $option->value]) data-sfx="select" data-test="funding-{{ $option->value }}">{{ $option->label() }}</button>
        @endforeach
    </div>
</fieldset>

<div class="mt-4 flex items-center gap-3">
    <label for="filter-semester" class="sk-label">{{ __('Semestermu') }}</label>
    <select id="filter-semester" wire:model.live="semester" class="sk-field h-10 w-32 px-3" data-test="semester-filter">
        <option value="">{{ __('Semua') }}</option>
        @foreach (range(1, 14) as $option)
            <option value="{{ $option }}">{{ $option }}</option>
        @endforeach
    </select>
</div>

<fieldset class="mt-4" data-test="requirement-filter">
    <div class="flex items-center justify-between gap-2">
        <legend class="sk-label">{{ __('Syarat yang kamu punya') }}</legend>
        @if ($lacking !== [])
            <button type="button" wire:click="checkAllRequirements" class="font-display text-xs font-extrabold text-brand-teal-deep hover:underline" data-test="check-all-requirements">{{ __('Centang semua') }}</button>
        @endif
    </div>
    <p class="text-xs text-zinc-500">{{ __('Hapus centang syarat yang belum kamu punya.') }}</p>
    @foreach ($requirement_groups as $group => $tags)
        <p class="mt-2.5 font-display text-xs font-bold text-zinc-500">{{ $group }}</p>
        <div class="mt-1 flex flex-wrap gap-1.5">
            @foreach ($tags as $tag)
                @php $have = ! in_array($tag->value, $lacking, true); @endphp
                <button type="button" role="checkbox" aria-checked="{{ $have ? 'true' : 'false' }}" wire:click="toggleRequirement('{{ $tag->value }}')" @class(['inline-flex items-center gap-1 rounded-full border-2 px-3 py-1 font-display text-[0.8125rem] font-bold transition', 'border-sky bg-sky text-white' => $have, 'border-brand-line bg-white text-zinc-400 line-through hover:border-sky/50' => ! $have]) data-sfx="select" data-test="req-{{ $tag->value }}">
                    <x-icons.app-icon :name="$have ? 'check' : 'x-mark'" class="size-3.5" />{{ $tag->label() }}
                </button>
            @endforeach
        </div>
    @endforeach
</fieldset>

<label class="mt-4 block">
    <span class="sk-label">{{ __('Lokasi') }}</span>
    <select wire:model.live="location" class="sk-field mt-2 block h-11 w-full font-sans font-normal">
        <option value="">{{ __('Semua lokasi') }}</option>
        @foreach ($locations as $option)
            <option value="{{ $option }}">{{ $option }}</option>
        @endforeach
    </select>
</label>

{{-- Permintaan Farhan 2026-12-11: scholarships for one country, one province, or for students with a disability / that
     may be held with another scholarship (Scholarship::applyAudienceFilters()). --}}
<div class="mt-4 grid gap-3 sm:grid-cols-2">
    <label class="block">
        <span class="sk-label">{{ __('Negara tujuan') }}</span>
        <select wire:model.live="country" class="sk-field mt-2 block h-11 w-full font-sans font-normal" data-test="country-filter">
            <option value="">{{ __('Semua negara') }}</option>
            @foreach ($countries as $option)
                <option value="{{ $option }}">{{ $option }}</option>
            @endforeach
        </select>
    </label>
    <label class="block">
        <span class="sk-label">{{ __('Beasiswa daerah') }}</span>
        <select wire:model.live="province" class="sk-field mt-2 block h-11 w-full font-sans font-normal" data-test="province-filter">
            <option value="">{{ __('Semua provinsi') }}</option>
            @foreach ($provinces as $option)
                <option value="{{ $option }}">{{ __('Khusus warga :province', ['province' => $option]) }}</option>
            @endforeach
        </select>
    </label>
</div>

<fieldset class="mt-4">
    <legend class="sk-label">{{ __('Khusus') }}</legend>
    <div class="mt-2 flex flex-wrap gap-2">
        @foreach ($specials as $value => $label)
            <button type="button" wire:click="$set('special', '{{ $special === $value ? '' : $value }}')" @class(['rounded-full border-2 px-3.5 py-1.5 font-display text-sm font-bold transition', 'border-brand-teal bg-brand-teal text-white' => $special === $value, 'border-brand-line bg-white text-brand-ink hover:border-brand-teal/50' => $special !== $value]) data-sfx="select" data-test="special-{{ $value }}">{{ __($label) }}</button>
        @endforeach
    </div>
</fieldset>
