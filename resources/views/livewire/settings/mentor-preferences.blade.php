{{-- "Gaya jawaban Mentor AI" card (App\Livewire\Settings\MentorPreferences, revisi 2026-12-05) in Pengaturan: how the
     Live Mentor answers (shared form partial with the mentor's first-open setup). --}}
<div>
    @unless ($hidden)
        <section class="sk-card flex flex-col gap-4 border border-brand-line bg-white px-4 py-4" id="mentor-ai" data-test="settings-mentor-preferences">
            <div class="flex items-start gap-3">
                <span class="sk-grad-ocean grid size-10 shrink-0 place-items-center rounded-2xl text-white"><x-icons.app-icon name="sparkles" variant="s" class="size-5" /></span>
                <h2 class="self-center font-display text-[0.9375rem] font-extrabold text-brand-ink">{{ __('Gaya jawaban Mentor AI') }}</h2>
            </div>

            @include('livewire.mentor.partials.preference-form', ['options' => $options, 'prefix' => 'prefs'])

            <x-actions.button type="button" wire:click="save" class="self-start" data-test="settings-mentor-save">{{ __('Simpan gaya jawaban') }}</x-actions.button>
        </section>
    @endunless
</div>
