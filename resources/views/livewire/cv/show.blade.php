{{-- CV Saya entry point (App\Livewire\Cv\Show): renders the unified Profil Diri page with the CV tab active. --}}
<div class="mx-auto flex w-full max-w-4xl flex-col gap-6 print:gap-4">
    @include('livewire.profiling.partials.header-tabs', ['activeTab' => 'cv'])

    @include('livewire.profiling.partials.cv-tab', [
        'profile' => $profile,
        'sections' => $sections,
    ])
</div>
