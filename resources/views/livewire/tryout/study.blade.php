{{-- Try Out study mode (App\Livewire\Tryout\Study). Pro: subtest tabs, then every published question of the package
     with the key, the explanation (folded, so the mentee can think first) and the passage / audio + script of its
     block, through the shared review card (partials/review-item, study = true). Gratis: locked card with the Pro CTA;
     no key, explanation or transcript is rendered. Data: tryout, locked, skills (value => label), items. --}}
<div class="mx-auto flex w-full max-w-4xl flex-col gap-6">
    <a href="{{ route('tryout.show', $tryout) }}" wire:navigate class="inline-flex w-fit items-center gap-1.5 text-sm font-semibold text-zinc-500 hover:text-brand-teal">
        <x-icons.app-icon name="arrow-left" class="size-4" />
        {{ __('Kembali ke paket') }}
    </a>

    <x-ui.section-heading :eyebrow="__('Pelajari soal')" eyebrow-icon="book-open" level="1" :title="$tryout->title" :description="__('Baca soal, kunci, dan pembahasannya tanpa harus tes dulu. Coba jawab di kepala, baru buka pembahasannya.')" />

    @if ($locked)
        <x-ui.card variant="peach" padding="lg" class="flex flex-col items-center gap-4 text-center" data-test="study-locked">
            <span class="flex size-14 items-center justify-center rounded-2xl bg-white text-brand-orange shadow-card">
                <x-icons.app-icon name="lock-closed" class="size-7" />
            </span>
            <h2 class="text-xl font-extrabold text-zinc-900">{{ __('Mode Pelajari soal tersedia untuk paket Pro') }}</h2>
            <p class="max-w-lg text-sm text-zinc-600">{{ __('Dengan Pro kamu bisa langsung mempelajari semua soal, kunci, dan pembahasan, lalu mengerjakan Try Out-nya kapan pun kamu siap.') }}</p>
            @if (config('pricing.enabled'))
                <x-actions.link-button :href="route('premium')" variant="primary" size="lg" icon="star">{{ __('Lihat paket Pro') }}</x-actions.link-button>
            @endif
        </x-ui.card>
    @else
        <x-premium.unlocked key="tryout-study" :title="__('Pelajari soal Try Out')" class="-mt-3" />

        @if (count($skills) > 1)
            <div class="flex flex-wrap items-center gap-2">
                @foreach (['' => __('Semua subtes')] + $skills as $value => $label)
                    <button type="button" wire:click="$set('skill', '{{ $value }}')" data-sfx="select" @class(['h-10 rounded-full px-4 text-sm font-bold', 'bg-brand-teal text-white' => $skill === $value, 'bg-zinc-100 text-zinc-700 hover:bg-zinc-200' => $skill !== $value])>
                        {{ $label }}
                    </button>
                @endforeach
                <span class="ms-auto text-sm text-zinc-500">{{ __(':n soal', ['n' => $items->count()]) }}</span>
            </div>
        @endif

        @php
            $status_style = ['esai' => 'bg-brand-teal-soft text-brand-teal-deep ring-brand-teal/20', 'kosong' => 'bg-zinc-100 text-zinc-500 ring-zinc-300'];
            $previous_unit = null;
        @endphp

        @forelse ($items as $item)
            @php
                $label = ($item->skill_label ?: ucfirst($item->skill)).' · '.($item->is_productive ? \App\Enums\TryoutSkill::from($item->skill)->itemLabel($item->sequence) : __('Soal').' '.$item->sequence);
                $status = $item->is_productive ? 'esai' : 'kosong';
                $new_unit = $item->unit_code !== null && $item->unit_code !== $previous_unit;
                $previous_unit = $item->unit_code;
            @endphp
            @include('livewire.tryout.partials.review-item', ['study' => true])
        @empty
            <x-ui.empty-state icon="book-open" :title="__('Belum ada soal di paket ini')" :description="__('Soal paket ini sedang disiapkan tim.')" />
        @endforelse
    @endif

    <x-tryout.disclaimer />
</div>
