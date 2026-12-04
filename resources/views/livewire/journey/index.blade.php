{{-- Kenali diri hub (App\Livewire\Journey\Index), port of the ESTAFET KenaliDiriView: navy hero with the
     5-experience stepper, category collection, experiences with STAR+L, Langkah 2/3 cards, sticky CTA. --}}
@php
    $done = min($snapshot->complete_count, $min);
    $can_pick = (bool) $snapshot->unlocked['jagoan'];
@endphp

<div class="space-y-5">
    <x-ui.page-hero tone="navy" :eyebrow="__('Langkah 1-3 · Profil sekali, dipakai untuk semua beasiswa')" :badge="__(':xp XP', ['xp' => $snapshot->xp])" data-tour="hero">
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

    <div class="grid gap-5 lg:grid-cols-[1fr_1.35fr]">
        <section class="sk-rise sk-rise-1 space-y-3" data-tour="collection">
            <div class="flex items-baseline justify-between">
                <h2 class="text-[17px] font-bold text-ink">{{ __('Koleksi kategori') }}</h2>
                <p class="num text-[13px] font-semibold text-muted">{{ __(':count dari :total', ['count' => count($collected), 'total' => count($categories)]) }}</p>
            </div>
            <div class="grid grid-cols-4 gap-2">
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

        <section class="sk-rise sk-rise-2 space-y-2.5" data-tour="experiences">
            <h2 class="text-[17px] font-bold text-ink">{{ __('Pengalamanmu') }}</h2>
            @forelse ($snapshot->experiences as $experience)
                <a
                    href="{{ route('journey.experience', ['experience' => $experience->id, 'part' => $experience->nextPart()]) }}"
                    wire:navigate
                    data-test="experience-card"
                    @class([
                        'group flex w-full items-center gap-3 rounded-[20px] border bg-white p-4 text-left transition-[transform,border-color] duration-200 hover:-translate-y-0.5',
                        'border-gold' => $experience->is_champion,
                        'border-line hover:border-sand' => ! $experience->is_champion,
                    ])
                >
                    <div class="min-w-0 flex-1">
                        <p class="flex items-center gap-2 truncate font-display text-[15px] font-bold text-ink">
                            {{ $experience->name ?: __('Pengalaman baru') }}
                            @if ($experience->is_champion)
                                <span class="grid size-5 shrink-0 place-items-center rounded-md bg-gold text-ink"><x-icons.app-icon name="trophy" variant="m" class="size-3" /></span>
                            @endif
                        </p>
                        <p class="mt-0.5 truncate text-xs text-muted">{{ $category_labels[$experience->category] ?? __('Baru') }}@if ($experience->year) · {{ $experience->year }}@endif</p>
                        <x-journey.starl-strip class="mt-2" :experience="$experience" size="sm" />
                    </div>
                    <x-ui.pill :variant="$experience->isComplete() ? 'leaf' : 'gold'">{{ $experience->isComplete() ? __('Lengkap') : __('Lanjut') }}</x-ui.pill>
                </a>
            @empty
                <div class="rounded-[20px] border-2 border-dashed border-sand bg-white p-5 text-sm text-body">
                    {{ __('Belum ada pengalaman. Mulai dari yang paling kamu ingat: organisasi, lomba, kerja, atau proyek kecil.') }}
                </div>
            @endforelse
        </section>
    </div>

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" data-tour="steps">
        @foreach ($steps as $position => $step)
            @php $tag = $step['open'] ? 'a' : 'div'; @endphp
            <{{ $tag }}
                @if ($step['open']) href="{{ $step['url'] }}" wire:navigate @endif
                data-test="step-card-{{ $step['key'] }}"
                @class([
                    'sk-rise relative flex items-center gap-4 overflow-hidden rounded-[24px] p-5 transition-transform duration-200',
                    $step['tone']['bg'].' hover:-translate-y-0.5' => $step['open'],
                    'border border-dashed border-sand bg-white/60' => ! $step['open'],
                    'sk-rise-'.min(4, $position + 2),
                ])
            >
                <x-ui.ring-progress :value="$step['percent']" :size="58" :stroke="6" :tone="$step['tone']['ring']" :label="$step['title']">
                    <x-icons.app-icon :name="$step['open'] ? $step['tone']['icon'] : 'lock-closed'" @class(['size-[18px]', $step['tone']['ink'] => $step['open'], 'text-muted' => ! $step['open']]) />
                </x-ui.ring-progress>
                <div class="min-w-0">
                    <p @class(['font-display text-xs font-bold', $step['tone']['ink'] => $step['open'], 'text-muted' => ! $step['open']])>{{ __('Langkah :number · :subtitle', ['number' => $step['number'], 'subtitle' => $step['subtitle']]) }}</p>
                    <p @class(['font-display text-[17px] font-bold', 'text-ink' => $step['open'], 'text-muted' => ! $step['open']])>{{ $step['title'] }}</p>
                    <p class="num text-xs font-semibold text-muted">{{ $step['open'] ? __(':done/:total jawaban', ['done' => $step['progress']['done'], 'total' => $step['progress']['total']]) : __('Terkunci') }}</p>
                </div>
            </{{ $tag }}>
        @endforeach
    </section>

    <x-ui.cta-bar data-tour="cta">
        @if ($can_pick)
            <x-actions.link-button variant="outline" size="lg" icon="trophy" :href="route('journey.jagoan')" wire:navigate>{{ __('Jagoan :count', ['count' => $snapshot->champions->count()]) }}</x-actions.link-button>
        @else
            <x-actions.button variant="outline" size="lg" icon="trophy" disabled>{{ __('Jagoan :count', ['count' => $snapshot->champions->count()]) }}</x-actions.button>
        @endif
        <x-actions.link-button size="lg" class="flex-1" icon="plus" :href="route('journey.experience.new')" wire:navigate data-test="add-experience">{{ __('Tambah pengalaman') }}</x-actions.link-button>
    </x-ui.cta-bar>

    <livewire:onboarding.product-tour tour="kenali_diri" />
</div>
