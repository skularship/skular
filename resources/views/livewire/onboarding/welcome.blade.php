{{-- "Welcome to Skular" (App\Livewire\Onboarding\Welcome, keputusan Farhan 2026-12-08): three short screens for a new
     account, replacing the first long tour. 1 hello + promise, 2 how applying with Skular works (six steps), 3 the
     first step (Profil Diri). "Lewati" and the last button both mark it done. Light: no animation library, no images. --}}
<div>
    @if ($show)
        @php
            $steps = [
                __('Pilih beasiswa yang cocok'),
                __('Baca syarat & alur seleksi'),
                __('Isi berkas bareng Skular'),
                __('Latihan bareng Skular'),
                __('Export berkas & daftar'),
                __('Daftar lagi, tinggal isi yang beda'),
            ];
        @endphp
        <div
            x-data="{ open: true, step: 0, finish(go) { this.open = false; $wire.done(); if (go && ! {{ request()->routeIs('profiling') ? 'true' : 'false' }}) { Livewire.navigate(@js(route('profiling'))) } } }"
            x-show="open"
            x-cloak
            class="fixed inset-0 z-[60] flex items-end justify-center bg-brand-ink/50 sm:items-center sm:p-6"
            role="dialog"
            aria-modal="true"
            aria-label="{{ __('Selamat datang di Skular') }}"
            data-test="welcome-onboarding"
        >
            <div class="relative w-full max-w-md rounded-t-[26px] bg-white p-6 shadow-xl sm:rounded-[26px]">
                <button type="button" x-on:click="finish(false)" class="absolute end-4 top-4 rounded-full px-3 py-1.5 font-display text-xs font-extrabold text-zinc-500 hover:bg-brand-cream" data-sfx="skip" data-test="welcome-skip">{{ __('Lewati') }}</button>

                {{-- 1. Hello --}}
                <section x-show="step === 0" data-test="welcome-step-1">
                    <span class="sk-grad-sunrise grid size-14 place-items-center rounded-2xl text-brand-ink"><x-icons.app-icon name="academic-cap" class="size-7" /></span>
                    <h2 class="mt-4 font-display text-2xl font-black text-brand-ink">{{ $first_name !== '' ? __('Halo, :name!', ['name' => $first_name]) : __('Halo!') }}</h2>
                    <p class="mt-2 text-[0.9375rem] text-zinc-700">{{ __('Selamat datang di Skular. Daftar banyak beasiswa dalam satu website, lebih cepat, lebih tepat.') }}</p>
                </section>

                {{-- 2. How it works --}}
                <section x-show="step === 1" x-cloak data-test="welcome-step-2">
                    <h2 class="font-display text-xl font-black text-brand-ink">{{ __('Cara daftar beasiswa pakai Skular') }}</h2>
                    <ol class="mt-3 space-y-2">
                        @foreach ($steps as $index => $label)
                            <li class="flex items-center gap-3">
                                <span class="num grid size-7 shrink-0 place-items-center rounded-full bg-brand-ink font-display text-xs font-black text-white">{{ $index + 1 }}</span>
                                <span class="font-display text-sm font-bold text-brand-ink">{{ $label }}</span>
                            </li>
                        @endforeach
                    </ol>
                    <p class="mt-3 text-xs text-zinc-500">{{ __('Kamu tetap daftar sendiri di situs resmi. Data yang sudah diisi kepakai lagi.') }}</p>
                </section>

                {{-- 3. First step --}}
                <section x-show="step === 2" x-cloak data-test="welcome-step-3">
                    <span class="sk-grad-leaf grid size-14 place-items-center rounded-2xl text-white"><x-icons.app-icon name="user" class="size-7" /></span>
                    <h2 class="mt-4 font-display text-xl font-black text-brand-ink">{{ __('Langkah pertamamu: isi Profil Diri') }}</h2>
                    <p class="mt-2 text-[0.9375rem] text-zinc-700">{{ __('Sekitar 2 menit. Dari sini Skular nyariin beasiswa yang cocok buat kamu.') }}</p>
                    @if ($diamonds > 0)
                        <p class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-sky-soft px-3 py-1 font-display text-xs font-extrabold text-sky-ink">💎 {{ __('+:n Diamond setelah selesai', ['n' => $diamonds]) }}</p>
                    @endif
                </section>

                <div class="mt-6 flex items-center justify-between gap-3">
                    <div class="flex gap-1.5" aria-hidden="true">
                        @foreach ([0, 1, 2] as $dot)
                            <span class="h-2 rounded-full transition-all" x-bind:class="step === {{ $dot }} ? 'w-6 bg-brand-orange' : 'w-2 bg-brand-line'"></span>
                        @endforeach
                    </div>
                    <x-actions.button type="button" x-show="step < 2" x-on:click="step++" iconTrailing="arrow-right" data-sfx="next" data-test="welcome-next">{{ __('Lanjut') }}</x-actions.button>
                    <x-actions.button type="button" x-show="step === 2" x-cloak x-on:click="finish(true)" icon="check" data-sfx="success" data-test="welcome-start">{{ __('Mulai isi profil') }}</x-actions.button>
                </div>
            </div>
        </div>
    @endif
</div>
