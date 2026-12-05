{{-- Try Out review (App\Livewire\Tryout\Review), like a "review jawaban" screen. Pro: subtest tabs, a number grid
     per subtest coloured by result (tap = jump to the card), result filters (benar/salah/tidak dijawab), then one card
     per question of every subtest (unanswered and never-reached ones too) with the chosen option vs the key, the
     explanation (open for wrong/blank), and "Tanya mentor soal ini". The passage / audio + script / map of a block is
     shown once above its first question. Writing/Speaking show the mentee's text (folded) and the answer outline.
     Gratis: locked card with the Pro CTA; no key, explanation or transcript is rendered.
     Data: attempt, locked, items, total, counts (benar/salah/kosong), grid (skill => label + chips), skills. --}}
<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    <a href="{{ route('tryout.result', $attempt) }}" wire:navigate class="inline-flex w-fit items-center gap-1.5 text-sm font-semibold text-zinc-500 hover:text-brand-teal">
        <x-icons.app-icon name="arrow-left" class="size-4" />
        {{ __('Kembali ke hasil') }}
    </a>

    <x-ui.section-heading :eyebrow="__('Pembahasan')" eyebrow-icon="light-bulb" level="1" :title="$attempt->tryout->title" :description="__('Lihat kunci, pembahasan, dan tanya mentor AI untuk soal yang masih bikin bingung.')" />

    @unless ($locked)
        <x-premium.unlocked key="tryout-review" :title="__('Pembahasan + mentor AI Try Out')" class="-mt-3" />
    @endunless

    @if ($locked)
        <x-ui.card variant="peach" padding="lg" class="flex flex-col items-center gap-4 text-center" data-test="review-locked">
            <span class="flex size-14 items-center justify-center rounded-2xl bg-white text-brand-orange shadow-card">
                <x-icons.app-icon name="lock-closed" class="size-7" />
            </span>
            <h2 class="text-xl font-extrabold text-zinc-900">{{ __('Pembahasan tersedia untuk paket Pro') }}</h2>
            <p class="max-w-lg text-sm text-zinc-600">{{ __('Dengan Pro kamu bisa melihat kunci jawaban, pembahasan tiap soal, teori IELTS, bertanya ke mentor AI, dan mengulang Try Out.') }}</p>
            @if (config('pricing.enabled'))
                <x-actions.link-button :href="route('premium')" variant="primary" size="lg" icon="star">{{ __('Lihat paket Pro') }}</x-actions.link-button>
            @endif
        </x-ui.card>
    @else
        @php
            $status_style = [
                'benar' => 'bg-brand-mint-soft text-emerald-800 ring-emerald-600/20',
                'salah' => 'bg-brand-rose-soft text-red-800 ring-red-600/20',
                'kosong' => 'bg-zinc-100 text-zinc-500 ring-zinc-300',
                'esai' => 'bg-brand-teal-soft text-brand-teal-deep ring-brand-teal/20',
            ];
            $filters = ['' => __('Semua'), 'benar' => __('Benar'), 'salah' => __('Salah'), 'kosong' => __('Tidak dijawab')];
            $previous_unit = null;
        @endphp
        <div class="grid gap-6 lg:grid-cols-[1fr_24rem]">
            <div class="flex flex-col gap-4">
                {{-- Subtest tabs --}}
                @if (count($skills) > 1)
                    <div class="flex flex-wrap items-center gap-2" data-test="filter-skill">
                        @foreach (['' => __('Semua subtes')] + $skills as $value => $label)
                            <button type="button" wire:click="$set('skill', '{{ $value }}')" data-sfx="select" @class(['h-10 rounded-full px-4 text-sm font-bold', 'bg-brand-teal text-white' => $skill === $value, 'bg-zinc-100 text-zinc-700 hover:bg-zinc-200' => $skill !== $value])>
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                @endif

                {{-- Number grid: one chip per question, coloured by result; tap = jump to the card --}}
                <x-ui.card padding="md" class="flex flex-col gap-4" data-test="review-grid">
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach ($filters as $value => $label)
                            <button type="button" wire:click="$set('show', '{{ $value }}')" data-sfx="select" data-test="filter-{{ $value === '' ? 'all' : $value }}" @class(['h-9 rounded-full px-3.5 text-sm font-bold', 'bg-brand-teal-soft text-brand-teal-deep ring-2 ring-brand-teal/30' => $show === $value, 'bg-zinc-100 text-zinc-700 hover:bg-zinc-200' => $show !== $value])>
                                {{ $label }}@if ($value !== '') <span class="num">({{ $counts[$value] }})</span>@endif
                            </button>
                        @endforeach
                        <span class="ms-auto text-sm text-zinc-500">{{ __(':n soal', ['n' => $total]) }}</span>
                    </div>

                    @foreach ($grid as $grid_skill => $group)
                        <div wire:key="grid-{{ $grid_skill }}">
                            <p class="sk-label mb-2 text-zinc-500">{{ $group['label'] }}</p>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($group['items'] as $chip)
                                    <button
                                        type="button"
                                        x-on:click="$wire.jump().then(() => document.getElementById(@js($chip['anchor']))?.scrollIntoView({ behavior: 'smooth', block: 'start' }))"
                                        @class(['num grid size-9 place-items-center rounded-xl text-sm font-extrabold ring-1 ring-inset transition-transform hover:-translate-y-0.5', $status_style[$chip['status']]])
                                        aria-label="{{ __('Soal :n', ['n' => $chip['sequence']]) }}"
                                        data-test="grid-{{ $chip['status'] }}"
                                    >{{ $chip['sequence'] }}</button>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-zinc-500">
                        <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-brand-mint-soft ring-1 ring-emerald-600/20"></span>{{ __('Benar') }}</span>
                        <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-brand-rose-soft ring-1 ring-red-600/20"></span>{{ __('Salah') }}</span>
                        <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-zinc-100 ring-1 ring-zinc-300"></span>{{ __('Tidak dijawab') }}</span>
                        <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded bg-brand-teal-soft ring-1 ring-brand-teal/20"></span>{{ __('Writing/Speaking') }}</span>
                    </div>
                </x-ui.card>

                @forelse ($items as $item)
                    @php
                        $label = ($item->skill_label ?: ucfirst($item->skill)).' · '.($item->is_productive ? \App\Enums\TryoutSkill::from($item->skill)->itemLabel($item->sequence) : __('Soal').' '.$item->sequence);
                        $status = \App\Livewire\Tryout\Review::statusOf($item);
                        $new_unit = $item->unit_code !== null && $item->unit_code !== $previous_unit;
                        $previous_unit = $item->unit_code;
                    @endphp

                    @include('livewire.tryout.partials.review-item', ['study' => false])
                @empty
                    @php
                        $empty_text = match ($show) {
                            'salah' => __('Tidak ada jawaban yang salah di sini. Mantap!'),
                            'kosong' => __('Semua soal di sini sudah kamu jawab.'),
                            'benar' => __('Belum ada jawaban benar di sini. Cek pembahasan soal lainnya, ya.'),
                            default => __('Soal Try Out ini belum tersedia untuk dibahas.'),
                        };
                    @endphp
                    <x-ui.empty-state icon="check-badge" :title="__('Tidak ada soal di filter ini')" :description="$empty_text" />
                @endforelse
            </div>

            <aside id="tryout-mentor" class="lg:sticky lg:top-6 lg:self-start">
                <livewire:tryout.mentor-chat :attempt_id="$attempt->id" />
            </aside>
        </div>
    @endif

    <x-tryout.disclaimer />
</div>
