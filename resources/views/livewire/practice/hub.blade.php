{{-- "Latihan" (App\Livewire\Practice\Hub): big practice cards (Try Out, Tes IQ, game, tests per scholarship that
     come later). Each card carries one line about the practice and one example of the result. --}}
<div class="mx-auto flex w-full max-w-4xl flex-col gap-6">
    <x-ui.page-hero tone="leaf" :title="__('Latihan')" :sub="__('Pilih satu, kerjain sampai selesai. Hasilnya bantu kamu tahu harus latihan apa lagi.')" />

    <ul class="grid gap-4 sm:grid-cols-2" data-tour="practice-cards">
        @foreach ($cards as $card)
            <li wire:key="practice-{{ $card['key'] }}" x-reveal:up="{{ $loop->index }}">
                @php $tag = $card['url'] ? 'a' : 'div'; @endphp
                <{{ $tag }}
                    @if ($card['url']) href="{{ $card['url'] }}" wire:navigate data-sfx="next" @endif
                    @class([
                        'sk-card group flex h-full flex-col gap-4 border-2 border-brand-line bg-white p-5',
                        'transition hover:-translate-y-0.5 hover:border-brand-teal/40' => $card['url'],
                        'opacity-80' => ! $card['url'],
                    ])
                    data-test="practice-{{ $card['key'] }}"
                >
                    <div class="flex items-start justify-between gap-3">
                        <span class="grid size-14 shrink-0 place-items-center rounded-2xl text-white {{ $card['grad'] }}">
                            <x-icons.app-icon :name="$card['icon']" variant="s" class="size-7" />
                        </span>
                        <span @class([
                            'sk-glass-pill rounded-full px-3 py-1 font-display text-xs font-extrabold',
                            'text-brand-teal-deep' => $card['url'],
                            'text-zinc-500' => ! $card['url'],
                        ])>{{ $card['tag'] }}</span>
                    </div>

                    <div class="min-w-0 flex-1">
                        <h2 class="text-xl font-black text-brand-ink">{{ $card['title'] }}</h2>
                        <p class="mt-1 text-[0.9375rem] text-zinc-600">{{ $card['note'] }}</p>
                    </div>

                    <p class="rounded-2xl bg-brand-cream px-3.5 py-2.5 text-sm text-zinc-700">{{ $card['example'] }}</p>

                    @if ($card['url'])
                        <span class="inline-flex items-center gap-1.5 font-display text-sm font-black text-brand-teal-deep">
                            {{ __('Mulai') }}
                            <x-icons.app-icon name="arrow-right" class="size-4 transition group-hover:translate-x-0.5" />
                        </span>
                    @endif
                </{{ $tag }}>
            </li>
        @endforeach
    </ul>

    @unless ($has_review)
        <p class="text-center text-sm text-zinc-500">{{ __('Pembahasan lengkap dan mentor AI tiap latihan terbuka di paket Pro.') }}</p>
    @endunless

    <livewire:onboarding.product-tour tour="practice" />
</div>
