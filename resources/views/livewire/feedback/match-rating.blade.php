{{-- "Seberapa cocok sama dirimu?" (App\Livewire\Feedback\MatchRating, revisi 2026-12-06): one quiet line with five
     emoji chips; the picked one stays lit and can be changed. No score is shown to the mentee. --}}
{{-- Revisi 2026-12-10: lights up after a long or repeated look while unrated (x-feedback.nudge). --}}
<div>
<x-feedback.nudge :store="'match.'.$context.'.'.($scholarship_id ?? 0)" :answered="$rating !== null" :ask="__('Udah lihat-lihat? Kasih nilai cocoknya, dapat 1 Diamond.')">
<div class="flex flex-wrap items-center justify-center gap-x-3 gap-y-2 rounded-2xl border border-brand-line bg-white/80 px-3 py-2.5 sm:justify-between" data-test="match-rating" data-context="{{ $context }}">
    <p class="font-display text-sm font-extrabold text-brand-ink">
        {{ $rating === null ? __('Seberapa cocok sama dirimu?') : __('Makasih! Mau ganti?') }}
    </p>
    <div class="flex items-center gap-1" role="radiogroup" aria-label="{{ __('Seberapa cocok sama dirimu?') }}">
        @foreach ($options as $value => $option)
            <button
                type="button"
                role="radio"
                aria-checked="{{ $rating === $value ? 'true' : 'false' }}"
                aria-label="{{ $option['label'] }}"
                title="{{ $option['label'] }}"
                wire:click="rate({{ $value }})"
                data-sfx="select"
                @class([
                    'grid size-9 place-items-center rounded-full text-lg leading-none transition active:scale-90',
                    'bg-brand-amber-soft ring-2 ring-brand-gold scale-110' => $rating === $value,
                    'grayscale-[60%] hover:scale-110 hover:bg-brand-cream hover:grayscale-0' => $rating !== $value,
                ])
                data-test="match-rating-{{ $value }}"
            >{{ $option['emoji'] }}</button>
        @endforeach
    </div>
</div>
</x-feedback.nudge>
</div>
