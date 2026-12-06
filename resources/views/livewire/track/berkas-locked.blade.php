{{-- Checklist Berkas for a mentee without Pro or a Diamond unlock of this scholarship (App\Livewire\Track\Berkas,
     revisi 2026-12-06 malam, Farhan). Shows a SAMPLE checklist under the cloud and the two direct solutions; no
     mentee data and toggles are refused on the server. Data: application. --}}
<div class="mx-auto w-full max-w-[760px]" data-test="berkas-pro-locked">
    <x-ui.page-hero tone="honey" :back="route('jalur.show', $application)" :center="$application->scholarship->scholarship_name" :title="__('Persiapkan berkasnya')">
        <p class="mt-1 text-sm font-semibold text-honey-ink/80">{{ __('Checklist berkas khusus beasiswa ini.') }}</p>
    </x-ui.page-hero>

    <div class="mt-5">
        <x-journey.why step="berkas" />
    </div>

    <x-premium.cloud-lock
        class="relative mt-5 min-h-[18rem] overflow-hidden"
        :title="__('Checklist berkas ada di Pro')"
        :text="__('Daftar berkas, contoh, dan format tiap berkas.')"
        :cta="__('Buka Pro')"
    >
        {{-- Sample only. --}}
        <ul class="space-y-2 text-sm text-body">
            <li>✓ {{ __('Contoh · KTP dan Kartu Keluarga') }}</li>
            <li>✓ {{ __('Contoh · Transkrip nilai terlegalisir') }}</li>
            <li>○ {{ __('Contoh · Surat rekomendasi dosen') }}</li>
            <li>○ {{ __('Contoh · Sertifikat bahasa') }}</li>
        </ul>
    </x-premium.cloud-lock>

    <livewire:track.unlock-application :application="$application" :return_url="route('jalur.berkas', $application)" />

    <div class="mt-6">
        <x-actions.link-button variant="outline" :href="route('jalur.show', $application)" wire:navigate>{{ __('Kembali ke ringkasan jalur') }}</x-actions.link-button>
    </div>
</div>
