{{-- "Profil Diri ala Skular" (App\Livewire\Journey\StoryBankDocument, revisi 2026-12-11, Farhan "unik, lucu, dan
     elegan"): one A4 sheet built only from the mentee's saved story bank. A sunrise banner with the name and initials,
     the kalimat arah as a quote, then benang merah, peta diri, kekuatan & arah, cerita jagoan (STAR+L chips),
     pengalaman lainnya and the contribution plan. Empty parts are left out. Saved as PDF through window.print(). --}}
@php
    $tiles = ['bg-coral-soft text-coral-ink', 'bg-sky-soft text-sky-ink', 'bg-honey-soft text-honey-ink', 'bg-leaf-soft text-leaf-ink'];
    $section = 0;
    $is_empty = $profile['direction'] === '' && $profile['thread'] === [] && $profile['ikigai'] === [] && $profile['strengths'] === []
        && $profile['champions'] === [] && $profile['others'] === [] && $profile['contribution'] === null;
@endphp

<div class="sk-doc-wrap px-3 py-5 sm:px-6 sm:py-8 print:p-0" data-test="story-bank-document">
    {{-- Toolbar (screen only). --}}
    <div class="mx-auto mb-4 flex max-w-[210mm] flex-wrap items-center justify-between gap-2 print:hidden">
        <a href="{{ route('story-bank') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white px-3.5 py-2 font-display text-sm font-extrabold text-brand-ink ring-1 ring-brand-line hover:bg-brand-amber-soft" data-test="story-doc-back">
            <x-icons.app-icon name="arrow-left" class="size-4" />{{ __('Bank cerita') }}
        </a>
        <div class="flex items-center gap-2">
            <x-ui.hint>{{ __('Di jendela cetak, pilih "Simpan sebagai PDF".') }}</x-ui.hint>
            <x-actions.button type="button" icon="printer" x-on:click="window.print()" data-sfx="success" data-test="story-doc-print">{{ __('Simpan PDF') }}</x-actions.button>
        </div>
    </div>

    <article class="sk-doc mx-auto w-full max-w-[210mm] overflow-hidden bg-white shadow-[0_18px_40px_-18px_rgb(27_27_24/0.25)] sm:rounded-[28px] print:max-w-none print:rounded-none print:shadow-none">
        {{-- Banner --}}
        <header class="sk-grad-sunrise relative overflow-hidden px-7 pt-7 pb-14 sm:px-10">
            <span class="absolute -top-10 -right-8 size-40 rounded-full bg-white/20" aria-hidden="true"></span>
            <span class="absolute top-10 right-24 size-10 rounded-full bg-white/25" aria-hidden="true"></span>
            <span class="absolute -bottom-16 left-1/3 size-36 rounded-full bg-brand-orange/25" aria-hidden="true"></span>
            <svg viewBox="0 0 24 24" class="absolute top-6 right-10 size-6 text-white/80" aria-hidden="true"><path fill="currentColor" d="M12 2l2.2 6.6L21 11l-6.8 2.4L12 20l-2.2-6.6L3 11l6.8-2.4Z" /></svg>
            <p class="relative font-display text-xs font-black tracking-wide text-brand-ink/70">{{ __('Profil Diri') }} &middot; <span class="text-white">Skular</span></p>
        </header>

        <div class="relative px-7 sm:px-10">
            <div class="-mt-11 flex flex-wrap items-end gap-4">
                <span class="grid size-[5.5rem] shrink-0 place-items-center rounded-full bg-white p-1.5 shadow-[0_6px_16px_-6px_rgb(27_27_24/0.3)]">
                    <span class="sk-grad-ocean grid size-full place-items-center rounded-full font-display text-2xl font-black text-white">{{ $profile['initials'] }}</span>
                </span>
                <div class="min-w-0 flex-1 pb-1">
                    <h1 class="font-display text-[1.75rem] leading-tight font-black text-brand-ink" data-test="story-doc-name">{{ $profile['name'] }}</h1>
                </div>
            </div>

            @if ($profile['tags'] !== [])
                <div class="mt-3 flex flex-wrap gap-1.5">
                    @foreach ($profile['tags'] as $tag)
                        <span class="rounded-full bg-brand-cream px-2.5 py-1 font-display text-[0.6875rem] font-extrabold text-zinc-700 ring-1 ring-brand-line">{{ $tag }}</span>
                    @endforeach
                </div>
            @endif

            @if ($profile['direction'] !== '')
                <blockquote class="sk-doc-avoid relative mt-6 rounded-[22px] bg-brand-amber-soft/60 px-6 py-5">
                    <span class="absolute -top-4 left-4 font-display text-6xl leading-none font-black text-brand-gold" aria-hidden="true">&ldquo;</span>
                    <p class="font-display text-lg leading-snug font-extrabold text-brand-ink" data-test="story-doc-direction">{{ $profile['direction'] }}</p>
                    <p class="mt-1.5 text-xs font-bold text-honey-ink">{{ __('Kalimat arahku') }}</p>
                </blockquote>
            @endif
        </div>

        <div class="grid gap-7 px-7 pt-7 pb-8 sm:px-10">
            @if ($is_empty)
                <p class="rounded-2xl border-2 border-dashed border-brand-line p-6 text-center text-sm text-zinc-500" data-test="story-doc-empty">{{ __('Belum ada cerita yang tersimpan. Isi bank ceritamu dulu, nanti halaman ini terisi sendiri.') }}</p>
            @endif

            @if ($profile['thread'] !== [])
                <section class="sk-doc-avoid">
                    @php($section++)
                    <x-journey.doc-heading :number="$section" :title="__('Benang merahku')" />
                    <div class="relative mt-3 grid gap-3 sm:grid-cols-3">
                        <span class="absolute top-5 right-[16%] left-[16%] hidden border-t-[3px] border-dotted border-brand-gold/60 sm:block print:block" aria-hidden="true"></span>
                        @foreach ($profile['thread'] as $part)
                            <div class="relative rounded-2xl bg-white p-3 text-center ring-1 ring-brand-line">
                                <span class="mx-auto grid size-8 place-items-center rounded-full bg-brand-gold font-display text-xs font-black text-white">{{ $loop->iteration }}</span>
                                <p class="mt-1.5 font-display text-xs font-black text-brand-teal-deep">{{ $part['label'] }}</p>
                                <p class="mt-1 text-[0.8125rem] leading-snug text-zinc-700">{{ $part['text'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($profile['ikigai'] !== [])
                <section class="sk-doc-avoid">
                    @php($section++)
                    <x-journey.doc-heading :number="$section" :title="__('Peta diriku')" />
                    <div class="mt-3 grid gap-2.5 sm:grid-cols-2">
                        @foreach ($profile['ikigai'] as $tile)
                            <div class="rounded-2xl p-3.5 {{ $tiles[$loop->index % 4] }}">
                                <p class="font-display text-xs font-black">{{ $tile['label'] }}</p>
                                <p class="mt-1 text-[0.8125rem] leading-snug text-zinc-800">{{ $tile['text'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($profile['strengths'] !== [])
                <section class="sk-doc-avoid">
                    @php($section++)
                    <x-journey.doc-heading :number="$section" :title="__('Kekuatan & arahku')" />
                    <dl class="mt-3 grid gap-2">
                        @foreach ($profile['strengths'] as $row)
                            <div class="grid gap-1 rounded-2xl bg-brand-cream/70 px-4 py-3 sm:grid-cols-[9rem_1fr] sm:gap-3">
                                <dt class="font-display text-xs font-black text-brand-teal-deep">{{ $row['label'] }}</dt>
                                <dd class="text-[0.8125rem] leading-snug text-zinc-800">{{ $row['text'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endif

            @if ($profile['champions'] !== [])
                <section>
                    @php($section++)
                    <x-journey.doc-heading :number="$section" :title="__('Cerita jagoanku')" />
                    <div class="mt-3 grid gap-3">
                        @foreach ($profile['champions'] as $story)
                            <div class="sk-doc-avoid rounded-[20px] p-4 ring-1 ring-brand-line" data-test="story-doc-champion">
                                <div class="flex items-start gap-3">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-brand-amber-soft text-brand-gold-edge">
                                        <x-icons.app-icon name="trophy" class="size-5" />
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="font-display text-[0.9375rem] leading-tight font-black text-brand-ink">{{ $story['title'] }}</p>
                                        <p class="mt-0.5 text-xs text-zinc-500">{{ implode(' · ', array_filter([$story['category'], $story['meta']])) }}</p>
                                    </div>
                                </div>
                                <div class="mt-3 grid gap-1.5">
                                    @foreach ([['S', __('Situasi'), $story['situation'], 'bg-coral'], ['A', __('Aksi'), $story['action'], 'bg-sky'], ['R', __('Hasil'), $story['result'], 'bg-leaf'], ['L', __('Pelajaran'), $story['lesson'], 'bg-honey']] as [$letter, $label, $text, $chip])
                                        @if ($text !== '')
                                            <div class="flex gap-2.5">
                                                <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full font-display text-[0.625rem] font-black text-white {{ $chip }}" title="{{ $label }}">{{ $letter }}</span>
                                                <p class="text-[0.8125rem] leading-snug text-zinc-700"><span class="font-display font-extrabold text-brand-ink">{{ $label }}.</span> {{ $text }}</p>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($profile['others'] !== [])
                <section class="sk-doc-avoid">
                    @php($section++)
                    <x-journey.doc-heading :number="$section" :title="__('Pengalaman lainnya')" />
                    <ul class="mt-3 grid gap-1.5 sm:grid-cols-2">
                        @foreach ($profile['others'] as $other)
                            <li class="flex items-start gap-2 rounded-xl bg-brand-cream/60 px-3 py-2">
                                <span class="mt-1.5 size-2 shrink-0 rounded-full bg-coral" aria-hidden="true"></span>
                                <span class="min-w-0">
                                    <span class="block font-display text-[0.8125rem] font-extrabold text-brand-ink">{{ $other['title'] }}</span>
                                    @if ($other['meta'] !== '')
                                        <span class="block text-[0.6875rem] text-zinc-500">{{ $other['meta'] }}</span>
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($profile['contribution'] !== null)
                <section class="sk-doc-avoid">
                    @php($section++)
                    <x-journey.doc-heading :number="$section" :title="__('Rencana kontribusiku')" />
                    <div class="mt-3 rounded-[20px] bg-leaf-soft p-4">
                        <p class="font-display text-[0.9375rem] leading-snug font-extrabold text-brand-ink">{{ $profile['contribution']['solution'] }}</p>
                        @if ($profile['contribution']['smart'] !== [])
                            <div class="mt-3 grid gap-1.5">
                                @foreach ($profile['contribution']['smart'] as $part)
                                    <p class="flex gap-2 text-[0.8125rem] leading-snug text-zinc-700">
                                        <span class="grid size-5 shrink-0 place-items-center rounded-md bg-leaf font-display text-[0.625rem] font-black text-white">{{ $part['label'] }}</span>
                                        <span>{{ $part['text'] }}</span>
                                    </p>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
            @endif
        </div>

        <footer class="flex items-center justify-between gap-3 border-t border-dashed border-brand-line px-7 py-4 sm:px-10">
            <span class="flex items-center gap-1.5 font-display text-xs font-black text-brand-teal-deep">
                <svg viewBox="0 0 24 24" class="size-3.5 text-brand-gold" aria-hidden="true"><path fill="currentColor" d="M12 2l2.2 6.6L21 11l-6.8 2.4L12 20l-2.2-6.6L3 11l6.8-2.4Z" /></svg>
                {{ __('Disusun dari ceritaku sendiri di Skular') }}
            </span>
            <span class="num text-[0.6875rem] text-zinc-500">{{ $profile['date'] }}</span>
        </footer>
    </article>
</div>
