{{-- Free-access commitment (App\Livewire\Learning\FeedbackCommitment): one goal, one large "Saya setuju" button (unlock sound).
     Modules stay closed until the mentee agrees. --}}
<div class="mx-auto flex w-full max-w-2xl flex-col gap-6 py-4 sm:py-10">
    <section class="sk-pop rounded-[28px] border-2 border-brand-line bg-white p-6 shadow-card sm:p-10" data-test="feedback-commitment">
        <x-ui.icon-badge icon="sparkles" tone="amber" size="lg" solid />

        <h1 class="mt-5 text-2xl font-extrabold text-zinc-900 sm:text-3xl">
            {{ __('Kamu masuk program akses gratis Skular') }}
        </h1>

        <div class="mt-4 flex flex-col gap-3 text-lg leading-relaxed text-zinc-700">
            <p>{{ __('Akses belajarmu gratis! Gantinya simpel banget: cukup kasih masukan jujur di akhir tiap modul yang kamu kerjain.') }}</p>
            <p>{{ __('Cerita dan saranmu langsung kami pakai buat bikin Skular makin nyaman dipelajari.') }}</p>
        </div>

        <ul class="mt-6 flex flex-col gap-3 rounded-[22px] bg-brand-mint-soft p-5 text-base text-zinc-700">
            <li class="flex items-start gap-3">
                <x-icons.app-icon name="check-circle" class="mt-0.5 size-6 shrink-0 text-brand-teal" />
                {{ __('Cuma butuh 1–2 menit di akhir tiap modul, nggak ribet.') }}
            </li>
            <li class="flex items-start gap-3">
                <x-icons.app-icon name="check-circle" class="mt-0.5 size-6 shrink-0 text-brand-teal" />
                {{ __('Modul berikutnya langsung kebuka begitu masukanmu terkirim.') }}
            </li>
        </ul>

        <div class="mt-8 flex flex-col gap-3">
            <x-actions.button
                type="button"
                size="lg"
                icon="hand-thumb-up"
                wire:click="accept"
                class="w-full"
                data-sfx="unlock"
                data-test="accept-commitment"
            >
                {{ __('Oke, aku setuju!') }}
            </x-actions.button>

            <a href="{{ $later_url }}" wire:navigate class="flex min-h-11 items-center justify-center text-base font-semibold text-zinc-600 underline-offset-4 hover:underline">
                {{ __('Nanti dulu deh') }}
            </a>
        </div>
    </section>
</div>
