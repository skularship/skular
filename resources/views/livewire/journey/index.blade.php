{{-- Langkah 1 on one page (App\Livewire\Journey\Index, revisi 2026-12-07): navy hero with the 5-experience stepper,
     the experience list (Jagoan picked on the cards, remove with confirm), category collection, and a sticky CTA:
     "Tambah pengalaman" stays primary, slim previous/next step buttons appear once Langkah 1 is done. --}}
@php
    $done = min($snapshot->complete_count, $min);
    $can_pick = (bool) $snapshot->unlocked['jagoan'];
    $picked = count($selected);
@endphp

<div class="space-y-5">
    <x-ui.page-hero tone="navy" :back="route('dashboard')" :eyebrow="__('Bahan cerita 1 dari 3 · buat esai & wawancara')" :badge="__(':xp XP', ['xp' => $snapshot->xp])" data-tour="hero">
        <x-slot:decor><span class="absolute -top-20 -right-16 size-60 rounded-full bg-white/5"></span></x-slot:decor>

        <h1 class="mt-1 text-[26px] leading-[1.15] font-bold sm:text-[30px]">
            <x-edit.text key="ui:journey.index.title" :default="__('Peta pengalamanku')" :label="__('Judul Kenali diri')" />
        </h1>

        <div class="mt-6 flex items-center" aria-hidden="true">
            @for ($i = 0; $i < $min; $i++)
                @php $state = $i < $done ? 'done' : ($i === $done ? 'now' : 'todo'); @endphp
                <span @class([
                    'grid size-9 shrink-0 place-items-center rounded-full font-display text-sm font-bold',
                    'bg-gold text-ink' => $state === 'done',
                    'border-2 border-dashed border-gold text-gold' => $state === 'now',
                    'bg-white/10 text-white/60' => $state === 'todo',
                ])>
                    @if ($state === 'done')
                        <x-icons.app-icon name="check" variant="m" class="size-4" />
                    @else
                        {{ $i + 1 }}
                    @endif
                </span>
                <div class="min-w-0 flex-1 px-0.5"><x-journey.wavy-line :progress="$state === 'done' ? 100 : 0" track="rgb(255 255 255 / 0.22)" :waves="1" :amp="5" /></div>
            @endfor
            <span @class(['grid size-11 shrink-0 place-items-center rounded-2xl', 'bg-gold text-ink' => $can_pick, 'bg-tangerine text-white' => ! $can_pick])>
                <x-icons.app-icon name="trophy" class="size-5" />
            </span>
        </div>
        <div class="mt-2 flex justify-between font-display text-xs font-bold text-white/65">
            <span class="num">{{ __(':done dari :min pengalaman', ['done' => $done, 'min' => $min]) }}</span>
            <span>{{ $can_pick ? __('Jagoan terbuka') : __(':left lagi pilih jagoan', ['left' => $min - $done]) }}</span>
        </div>
    </x-ui.page-hero>

    <x-journey.why step="cerita" />
    @include('partials.step-videos', ['step_key' => 'cerita'])

    @if ($can_pick)
        <section id="jagoan" class="sk-rise scroll-mt-24 rounded-[24px] bg-honey-soft p-4 sm:p-5" data-tour="jagoan" data-test="jagoan-panel">
            <div class="flex flex-wrap items-center gap-3">
                <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-white text-honey-ink"><x-icons.app-icon name="trophy" class="size-5" /></span>
                <div class="min-w-[11rem] flex-1">
                    <h2 class="text-[17px] font-bold text-ink"><x-edit.text key="ui:journey.jagoan.title" :default="__('Pilih 3-6 jagoanmu')" :label="__('Judul pilih jagoan')" /></h2>
                    <p class="text-[13px] text-honey-ink/80"><x-edit.text key="ui:journey.jagoan.sub" :default="__('Ketuk piala di kartu pengalaman. Cerita utama untuk esai dan wawancara.')" :label="__('Penjelasan pilih jagoan')" /></p>
                </div>
                <div class="flex items-center gap-2">
                    <x-actions.button variant="outline" size="sm" icon="sparkles" wire:click="suggest" data-tour="ai">{{ __('Bantu pilih') }}</x-actions.button>
                    <x-actions.button size="sm" icon="check" wire:click="saveJagoan" :disabled="$picked < $jagoan_min || ! $jagoan_dirty" loading="save" data-test="save-jagoan">
                        {{ $jagoan_dirty || $snapshot->champions->isEmpty() ? __('Kunci jagoan') : __('Terkunci') }}
                    </x-actions.button>
                </div>
            </div>
            <div class="mt-3 flex items-center gap-1.5" aria-hidden="true">
                @for ($n = 1; $n <= $jagoan_max; $n++)
                    <span @class(['h-2 flex-1 rounded-full transition-colors duration-300', 'bg-tangerine' => $n <= $picked, 'bg-white' => $n > $picked && $n <= $jagoan_min, 'bg-white/60' => $n > $picked && $n > $jagoan_min])></span>
                @endfor
                <span class="num ml-2 font-display text-xs font-bold text-honey-ink">{{ __(':count dari :max', ['count' => $picked, 'max' => $jagoan_max]) }}</span>
            </div>
            @error('jagoan') <p class="mt-3 rounded-xl bg-coral-soft px-3 py-2 text-sm font-semibold text-coral-ink" role="alert">{{ $message }}</p> @enderror
        </section>
    @endif

    <section class="sk-rise sk-rise-1 space-y-2.5" data-tour="experiences">
        <div class="flex items-baseline justify-between">
            <h2 class="text-[17px] font-bold text-ink">{{ __('Pengalamanmu') }}</h2>
            <p class="num text-[13px] font-semibold text-muted">{{ __(':count cerita', ['count' => $snapshot->experiences->count()]) }}</p>
        </div>
        @forelse ($snapshot->experiences as $experience)
            @php
                $complete = $experience->isComplete();
                $is_on = in_array($experience->id, $selected, true);
            @endphp
            <div
                wire:key="experience-{{ $experience->id }}"
                data-test="experience-card"
                @class([
                    'group flex w-full items-center gap-2 rounded-[20px] border-2 bg-white p-2 pr-3 transition-[transform,border-color] duration-200 hover:-translate-y-0.5',
                    'border-tangerine' => $is_on,
                    'border-line hover:border-sand' => ! $is_on,
                ])
            >
                <a href="{{ route('journey.experience', ['experience' => $experience->id, 'part' => $experience->nextPart()]) }}" wire:navigate class="flex min-w-0 flex-1 items-center gap-3 rounded-2xl p-2">
                    <div class="min-w-0 flex-1">
                        <p class="line-clamp-2 font-display text-[15px] leading-snug font-bold break-words text-ink sm:truncate">{{ $experience->name ?: __('Pengalaman baru') }}</p>
                        <p class="mt-0.5 truncate text-xs text-muted">{{ $category_labels[$experience->category] ?? __('Baru') }}@if ($experience->year) · {{ $experience->year }}@endif</p>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <x-journey.starl-strip :experience="$experience" size="sm" />
                            {{-- QC mobile 2026-12-06: on phones the status pill joins this row so the title gets the width. --}}
                            <x-ui.pill class="sm:hidden" :variant="$complete ? 'leaf' : 'gold'">{{ $complete ? __('Lengkap') : __('Lanjut') }}</x-ui.pill>
                            @if (in_array($experience->id, $suggested, true))
                                <span class="inline-flex h-6 items-center gap-1 rounded-full bg-sky-soft px-2 font-display text-[11px] font-bold text-sky-ink"><x-icons.app-icon name="sparkles" class="size-3" /> {{ __('Saran') }}</span>
                            @endif
                            @foreach ($reasons[$experience->id] ?? [] as $reason)
                                <span class="inline-flex h-6 items-center gap-1 rounded-full bg-honey-soft px-2 font-display text-[11px] font-bold text-honey-ink" data-test="jagoan-reason"><x-icons.app-icon name="star" class="size-3" /> {{ $reason }}</span>
                            @endforeach
                        </div>
                    </div>
                    <x-ui.pill class="max-sm:hidden" :variant="$complete ? 'leaf' : 'gold'">{{ $complete ? __('Lengkap') : __('Lanjut') }}</x-ui.pill>
                </a>

                @if ($can_pick && $complete)
                    <button
                        type="button"
                        wire:click="toggleJagoan({{ $experience->id }})"
                        aria-pressed="{{ $is_on ? 'true' : 'false' }}"
                        aria-label="{{ $is_on ? __('Lepas dari jagoan') : __('Jadikan jagoan') }}"
                        title="{{ $is_on ? __('Lepas dari jagoan') : __('Jadikan jagoan') }}"
                        data-sfx="none"
                        data-test="jagoan-option"
                        @class(['grid size-11 shrink-0 place-items-center rounded-2xl transition-[background-color,transform] duration-200', 'sk-pop bg-tangerine text-white' => $is_on, 'border-2 border-dashed border-sand text-muted hover:text-tangerine' => ! $is_on])
                    >
                        <x-icons.app-icon name="trophy" class="size-5" />
                    </button>
                @endif

                <button
                    type="button"
                    wire:click="deleteExperience({{ $experience->id }})"
                    wire:confirm="{{ $experience->is_champion ? __('Ini jagoanmu. Tetap hapus?') : __('Hapus pengalaman ini dari daftar?') }}"
                    aria-label="{{ __('Hapus pengalaman') }}"
                    title="{{ __('Hapus pengalaman') }}"
                    data-sfx="none"
                    data-test="delete-experience"
                    class="grid size-11 shrink-0 place-items-center rounded-2xl text-muted transition-colors hover:bg-coral-soft hover:text-coral-ink"
                >
                    <x-icons.app-icon name="trash" class="size-[18px]" />
                </button>
            </div>
        @empty
            <div class="rounded-[20px] border-2 border-dashed border-sand bg-white p-5 text-sm text-body">
                {{ __('Mulai dari pengalaman yang paling kamu ingat.') }}
            </div>
        @endforelse
    </section>

    <section class="sk-rise sk-rise-2 space-y-3" data-tour="collection">
        <div class="flex items-baseline justify-between">
            <h2 class="text-[17px] font-bold text-ink">{{ __('Koleksi kategori') }}</h2>
            <p class="num text-[13px] font-semibold text-muted">{{ __(':count dari :total', ['count' => count($collected), 'total' => count($categories)]) }}</p>
        </div>
        <div class="grid grid-cols-4 gap-2 sm:grid-cols-8">
            @foreach ($categories as $category)
                @php $has = in_array($category['key'], $collected, true); @endphp
                <div @class([
                    'flex aspect-square flex-col items-center justify-center gap-1.5 rounded-2xl border text-center transition-colors',
                    'border-sky/30 bg-white' => $has,
                    'border-dashed border-sand' => ! $has,
                ])>
                    <span @class(['grid size-9 place-items-center rounded-xl', 'bg-sky-soft text-sky' => $has, 'text-muted/60' => ! $has])>
                        <x-icons.app-icon :name="$category['icon']" class="size-[18px]" />
                    </span>
                    <span @class(['px-1 font-display text-[11px] leading-tight font-bold', 'text-ink' => $has, 'text-muted' => ! $has])>{{ \Illuminate\Support\Str::before($category['label'], ' ') }}</span>
                </div>
            @endforeach
        </div>
        @if ($missing_category)
            <div class="flex items-center gap-3 rounded-[20px] bg-tangerine-soft p-4">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white text-tangerine"><x-icons.app-icon name="flag" class="size-[18px]" /></span>
                <div class="min-w-0">
                    <p class="font-display text-sm font-bold text-tangerine-ink">{{ __('Misi kecil: isi 1 :category', ['category' => $missing_category['label']]) }}</p>
                    <p class="text-xs text-tangerine-ink/80">{{ __('Koleksi kategori makin lengkap, ceritamu makin beragam.') }}</p>
                </div>
            </div>
        @endif
    </section>

    <x-ui.cta-bar data-tour="cta">
        @if ($snapshot->l1_done)
            <a href="{{ route('dashboard') }}" wire:navigate data-sfx="back" data-test="step-prev" class="flex min-h-11 min-w-10 shrink-0 items-center gap-1.5 rounded-2xl px-2 py-1.5 text-left text-muted transition-colors hover:bg-sand/40 hover:text-ink">
                <x-icons.app-icon name="arrow-left" class="size-4" />
                <span class="hidden leading-tight sm:block">
                    <span class="block font-display text-[13px] font-bold">{{ __('Sebelumnya') }}</span>
                    <span class="block text-[11px]">{{ __('Daftar') }}</span>
                </span>
            </a>
        @endif

        <x-actions.link-button size="lg" class="flex-1" icon="plus" :href="route('journey.experience.new')" wire:navigate data-test="add-experience"><span class="sm:hidden">{{ __('Tambah') }}</span><span class="hidden sm:inline">{{ __('Tambah pengalaman') }}</span></x-actions.link-button>

        @if ($snapshot->l1_done)
            <a href="{{ $next['url'] }}" wire:navigate data-sfx="next" data-test="step-next" class="flex min-h-11 shrink-0 items-center gap-1.5 rounded-2xl px-2 py-1.5 text-right text-ink transition-colors hover:bg-sand/40">
                <span class="leading-tight">
                    <span class="block font-display text-[13px] font-bold">{{ __('Lanjut') }}</span>
                    <span class="hidden max-w-[9rem] truncate text-[11px] text-muted sm:block">{{ __('Bahan cerita 2 · :title', ['title' => $next['title']]) }}</span>
                </span>
                <x-icons.app-icon name="arrow-right" class="size-4" />
            </a>
        @endif
    </x-ui.cta-bar>

    <livewire:onboarding.product-tour tour="kenali_diri" />
</div>
