{{-- Bank cerita (App\Livewire\Journey\StoryBank, revisi 2026-12-11, Farhan "tampilan seperti beranda dulu"):
     the story steps in order on a dotted road (pengalaman + jagoan, benang merah, arah, kontribusi), each with its
     status, a count, and a short look at the mentee's own words; then the "Profil Diri ala Skular" export card.
     Labels only, never scores. --}}
<div class="mx-auto flex w-full max-w-2xl flex-col gap-5" data-test="story-bank">
    <x-ui.page-hero
        tone="coral"
        :back="route('data.home')"
        :back-label="__('Kembali ke Rumah Data')"
        :eyebrow="__('Rumah Data')"
        :title="__('Bank cerita')"
        :sub="__('Isi sekali, comot di esai dan wawancara semua beasiswamu.')"
        data-test="story-bank-hero"
    >
        <div class="mt-4 flex items-center gap-3">
            <x-ui.cute-progress :value="$bank['percent']" class="flex-1" :label="__('Progres bank cerita')" />
            <span class="num shrink-0 font-display text-sm font-black">{{ __(':done/:total', ['done' => $bank['done'], 'total' => $bank['total']]) }}</span>
        </div>
    </x-ui.page-hero>

    <ol class="relative grid gap-4" data-test="story-bank-steps">
        <span class="absolute top-6 bottom-6 left-[1.375rem] w-0 border-l-[3px] border-dotted border-brand-line" aria-hidden="true"></span>

        @foreach ($bank['steps'] as $step)
            @php
                $state = match (true) {
                    $step['done'] => 'done',
                    $step['started'] => 'started',
                    $step['optional'] => 'optional',
                    default => 'todo',
                };
            @endphp
            <li class="relative flex gap-3.5" wire:key="story-step-{{ $step['key'] }}" x-reveal:up="{{ $loop->index }}" data-test="story-step-{{ $step['key'] }}" data-state="{{ $state }}">
                <span @class([
                    'relative z-10 grid size-11 shrink-0 place-items-center rounded-full font-display text-base font-black ring-4 ring-brand-cream',
                    'sk-grad-leaf text-white shadow-[0_3px_0_var(--color-leaf-ink)]' => $state === 'done',
                    'sk-grad-sunrise text-white shadow-[0_3px_0_var(--color-brand-gold-edge)]' => $state === 'started',
                    'border-2 border-dashed border-brand-line bg-white text-zinc-400' => in_array($state, ['todo', 'optional'], true),
                ])>
                    @if ($state === 'done')
                        <x-icons.app-icon name="check" class="size-5" />
                    @else
                        <span class="num">{{ $step['number'] }}</span>
                    @endif
                </span>

                <div @class(['sk-card min-w-0 flex-1 border bg-white p-4 sm:p-5', 'border-brand-gold/60 shadow-[0_6px_0_var(--color-brand-line)]' => $state === 'started', 'border-brand-line' => $state !== 'started'])>
                    <div class="flex items-start gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="font-display text-[1.0625rem] leading-tight font-extrabold text-brand-ink">{{ $step['title'] }}</h2>
                                <x-ui.pill :variant="match ($state) { 'done' => 'leaf', 'started' => 'honey', default => 'neutral' }">
                                    {{ match ($state) { 'done' => __('Selesai'), 'started' => __('Lagi jalan'), 'optional' => __('Opsional'), default => __('Belum mulai') } }}
                                </x-ui.pill>
                            </div>
                            <p class="mt-0.5 text-[0.8125rem] text-zinc-500">{{ $step['subtitle'] }}</p>
                        </div>
                        <span class="grid size-10 shrink-0 place-items-center rounded-2xl bg-brand-cream text-brand-teal-deep">
                            <x-icons.app-icon :name="$step['icon']" class="size-5" />
                        </span>
                    </div>

                    <p class="num mt-2 text-xs font-bold text-zinc-500">{{ $step['meta'] }}</p>

                    @if ($step['key'] === 'pengalaman' && $bank['champions'] !== [])
                        <ul class="mt-3 grid gap-1.5" data-test="story-bank-champions">
                            @foreach ($bank['champions'] as $champion)
                                <li class="flex items-center gap-2.5 rounded-xl bg-brand-cream/70 px-3 py-2">
                                    <x-icons.app-icon name="trophy" class="size-4 shrink-0 text-brand-gold" />
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-display text-sm font-extrabold text-brand-ink">{{ $champion['name'] }}</span>
                                        @if ($champion['meta'] !== '')
                                            <span class="block truncate text-xs text-zinc-500">{{ $champion['meta'] }}</span>
                                        @endif
                                    </span>
                                    <x-journey.starl-strip :experience="$champion['experience']" size="sm" class="hidden sm:flex" />
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($step['preview'] !== [])
                        <div class="mt-3 grid gap-2">
                            @foreach ($step['preview'] as $line)
                                <blockquote class="rounded-xl border-l-4 border-brand-gold/70 bg-brand-amber-soft/40 px-3 py-2">
                                    <p class="font-display text-[0.6875rem] font-extrabold text-honey-ink">{{ $line['label'] }}</p>
                                    <p class="mt-0.5 line-clamp-3 text-sm text-zinc-700">{{ $line['text'] }}</p>
                                </blockquote>
                            @endforeach
                        </div>
                    @endif

                    <div class="mt-3.5 flex justify-end">
                        <x-actions.link-button :href="$step['url']" wire:navigate size="sm" :variant="$state === 'done' ? 'outline' : 'primary'" icon-trailing="arrow-right" data-test="story-step-{{ $step['key'] }}-go">{{ $step['cta'] }}</x-actions.link-button>
                    </div>
                </div>
            </li>
        @endforeach
    </ol>

    {{-- Export: the printable "Profil Diri ala Skular". --}}
    <section class="sk-card relative overflow-hidden border border-brand-line bg-white p-5 sm:p-6" data-test="story-bank-export">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
            <div aria-hidden="true" class="sk-profile-thumb relative mx-auto h-36 w-28 shrink-0 rotate-[-4deg] rounded-xl bg-white p-2.5 ring-1 ring-brand-line sm:mx-0">
                <span class="sk-grad-sunrise block h-7 rounded-lg"></span>
                <span class="-mt-3.5 ml-2 block size-7 rounded-full border-2 border-white bg-brand-teal-soft"></span>
                <span class="mt-1.5 block h-1.5 w-16 rounded-full bg-brand-ink/70"></span>
                <span class="mt-1 block h-1 w-12 rounded-full bg-zinc-300"></span>
                <span class="mt-2.5 grid grid-cols-3 gap-1">
                    <span class="h-4 rounded bg-coral-soft"></span><span class="h-4 rounded bg-sky-soft"></span><span class="h-4 rounded bg-leaf-soft"></span>
                </span>
                <span class="mt-2 block h-1 w-full rounded-full bg-zinc-200"></span>
                <span class="mt-1 block h-1 w-5/6 rounded-full bg-zinc-200"></span>
                <span class="mt-1 block h-1 w-4/6 rounded-full bg-zinc-200"></span>
                <span class="absolute -top-2 -right-3 rotate-12 rounded-full bg-coral px-1.5 py-0.5 font-display text-[0.5625rem] font-black text-white shadow">{{ __('PDF') }}</span>
            </div>
            <div class="min-w-0 flex-1 text-center sm:text-left">
                <p class="sk-label text-coral-ink">{{ __('Ekspor') }}</p>
                <h2 class="font-display text-lg font-extrabold text-brand-ink">{{ __('Profil Diri ala Skular') }}</h2>
                <p class="mt-1 text-sm text-zinc-600">{{ __('Satu halaman rapi dari ceritamu sendiri. Simpan sebagai PDF, kirim ke mentor atau pakai buat latihan wawancara.') }}</p>
                @unless ($bank['has_content'])
                    <p class="mt-2 text-xs font-bold text-tangerine-ink">{{ __('Masih kosong. Isi satu pengalaman dulu, ya.') }}</p>
                @endunless
                <div class="mt-4 flex justify-center sm:justify-start">
                    <x-actions.link-button :href="route('story-bank.document')" icon="document-text" data-sfx="select" data-test="story-bank-export-open">{{ __('Lihat & simpan PDF') }}</x-actions.link-button>
                </div>
            </div>
        </div>
    </section>
</div>
