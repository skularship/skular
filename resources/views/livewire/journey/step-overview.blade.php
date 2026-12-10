{{-- Overview before a Kenali Diri step (App\Livewire\Journey\StepOverview, revisi 2026-12-05): first a picture of what
     the mentee will build (Langkah 2: Ikigai + SWOT, Langkah 3: arah and the SMART plan, Langkah 5: interview cards),
     then the sub-steps (each one opens directly, answered ones are ticked), then "Mulai!". Visuals are illustrations
     with labels only, never someone else's answers. --}}
@php
    $tone = match ($step) {
        'l2' => 'sky',
        'l3a' => 'coral',
        'l3b' => 'leaf',
        'l5' => 'navy',
        default => 'sky',
    };
    $done_count = collect($keys)->filter(fn ($key) => $snapshot->answer($key) !== '')->count();
@endphp

<div class="mx-auto w-full max-w-[760px]" data-test="step-overview">
    <x-ui.page-hero :tone="$tone" :back="route('dashboard')" :center="__('Langkah :number', ['number' => $info['number']])" :eyebrow="$info['subtitle'] ?? null">
        <h1 class="mt-1 text-[28px] leading-[1.15] font-bold text-balance sm:text-[32px]">{{ $info['title'] }}</h1>
        @if (filled($info['description'] ?? null))
            <p class="mt-1.5 max-w-xl text-[15px] leading-relaxed opacity-85">{{ $info['description'] }}</p>
        @endif
    </x-ui.page-hero>

    {{-- What you will make --}}
    <section class="sk-card mt-5 overflow-hidden border border-brand-line bg-white p-5 sm:p-6" x-reveal:up data-test="step-overview-visual">
        <p class="sk-label">{{ __('Yang akan kamu hasilkan') }}</p>

        @if ($step === 'l2')
            <div class="mt-4 grid items-center gap-6 sm:grid-cols-2">
                {{-- Ikigai: three circles meeting in the middle --}}
                <div class="relative mx-auto aspect-square w-full max-w-[15rem]" aria-label="{{ __('Ikigai: suka, kuasai, dibutuhkan, dan titik temunya') }}" role="img">
                    <span class="sk-ov-pop absolute top-0 left-[14%] grid size-[58%] place-items-start justify-center rounded-full bg-tangerine/45 pt-[18%] font-display text-xs font-black text-ink" style="--i: 0">{{ __('Suka') }}</span>
                    <span class="sk-ov-pop absolute top-0 right-[0%] grid size-[58%] place-items-start justify-center rounded-full bg-sky/45 pt-[18%] font-display text-xs font-black text-ink" style="--i: 1">{{ __('Kuasai') }}</span>
                    <span class="sk-ov-pop absolute bottom-0 left-[24%] grid size-[58%] place-items-end justify-center rounded-full bg-honey/50 pb-[16%] font-display text-xs font-black text-ink" style="--i: 2">{{ __('Dibutuhkan') }}</span>
                    <span class="sk-ov-pop absolute top-[44%] left-[47%] grid size-12 -translate-x-1/2 -translate-y-1/2 place-items-center rounded-full bg-white font-display text-[10px] leading-tight font-black text-ink shadow-md ring-2 ring-gold" style="--i: 3">{{ __('Titik temu') }}</span>
                </div>
                {{-- SWOT grid --}}
                <div class="grid grid-cols-2 gap-2" role="img" aria-label="{{ __('SWOT: kekuatan, kelemahan, peluang, tantangan') }}">
                    @foreach ([['S', __('Kekuatan'), 'bg-leaf-soft text-leaf-ink'], ['W', __('Kelemahan'), 'bg-coral-soft text-coral-ink'], ['O', __('Peluang'), 'bg-sky-soft text-sky-ink'], ['T', __('Tantangan'), 'bg-honey-soft text-honey-ink']] as $i => [$letter, $label, $classes])
                        <div class="sk-ov-pop rounded-2xl p-3 {{ $classes }}" style="--i: {{ $i + 4 }}">
                            <p class="font-display text-2xl font-black">{{ $letter }}</p>
                            <p class="text-xs font-semibold">{{ $label }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
            <p class="mt-4 rounded-2xl bg-gold-light px-4 py-3 text-sm font-semibold text-honey-ink">{{ __('Ujungnya satu kalimat benang merah yang mengikat semua ceritamu.') }}</p>
        @elseif ($step === 'l3a')
            <ol class="mt-4 grid gap-2 sm:grid-cols-5" role="img" aria-label="{{ __('Arah: keresahan, alasan, masa depan, langkah, kalimat arah') }}">
                @foreach ([__('Resah'), __('Alasan'), __('10 tahun lagi'), __('Langkah tahun ini'), __('Kalimat arah')] as $i => $label)
                    <li class="sk-ov-pop flex items-center gap-2 rounded-2xl bg-coral-soft px-3 py-3 font-display text-sm font-extrabold text-coral-ink sm:flex-col sm:text-center" style="--i: {{ $i }}">
                        <span class="grid size-7 shrink-0 place-items-center rounded-full bg-white text-xs">{{ $i + 1 }}</span>{{ $label }}
                    </li>
                @endforeach
            </ol>
        @elseif ($step === 'l3b')
            <div class="mt-4 grid grid-cols-5 gap-2" role="img" aria-label="{{ __('Rencana SMART') }}">
                @foreach ([['S', __('Spesifik')], ['M', __('Terukur')], ['A', __('Bisa dicapai')], ['R', __('Relevan')], ['T', __('Ada waktunya')]] as $i => [$letter, $label])
                    <div class="sk-ov-pop rounded-2xl bg-leaf-soft p-3 text-center text-leaf-ink" style="--i: {{ $i }}">
                        <p class="font-display text-2xl font-black">{{ $letter }}</p>
                        <p class="text-[11px] font-semibold">{{ $label }}</p>
                    </div>
                @endforeach
            </div>
            <p class="mt-4 rounded-2xl bg-gold-light px-4 py-3 text-sm font-semibold text-honey-ink">{{ __('Masalah, akar masalah, lalu rencana kontribusi yang punya nama, angka, dan waktu.') }}</p>
        @else
            <div class="mt-4 grid gap-2 sm:grid-cols-2">
                @foreach (array_slice($keys, 0, 4) as $i => $key)
                    <div class="sk-ov-pop flex items-start gap-3 rounded-2xl bg-navy-soft p-3 text-navy" style="--i: {{ $i }}">
                        <x-icons.app-icon name="chat-bubble-left-right" class="mt-0.5 size-5 shrink-0" />
                        <p class="text-sm font-semibold">{{ $info['questions'][$key]['title'] }}</p>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Sub-steps: tap any to jump there --}}
    <section class="mt-5" x-reveal:up>
        <div class="flex items-center justify-between gap-3">
            <p class="sk-label">{{ __(':n bagian, boleh loncat-loncat', ['n' => count($keys)]) }}</p>
            <span class="num font-display text-sm font-extrabold text-muted">{{ $done_count }}/{{ count($keys) }}</span>
        </div>
        <ol class="mt-3 grid gap-2" data-test="step-overview-parts">
            @foreach ($keys as $i => $key)
                @php $answered = $snapshot->answer($key) !== ''; @endphp
                <li>
                    <a
                        @if ($open) href="{{ route('journey.question', ['key' => $key]) }}" wire:navigate @else aria-disabled="true" @endif
                        data-sfx="select"
                        @class([
                            'flex items-center gap-3 rounded-2xl border bg-white px-4 py-3 transition',
                            'border-leaf/40' => $answered,
                            'border-brand-line hover:border-brand-teal/50' => ! $answered && $open,
                            'border-brand-line opacity-60' => ! $open,
                        ])
                    >
                        <span @class(['grid size-8 shrink-0 place-items-center rounded-full font-display text-sm font-black', 'bg-leaf text-white' => $answered, 'bg-surface-alt text-muted' => ! $answered])>
                            @if ($answered)
                                <x-icons.app-icon name="check" class="size-4" />
                            @else
                                {{ $i + 1 }}
                            @endif
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-xs font-semibold text-muted">{{ $info['questions'][$key]['group'] ?? '' }}</span>
                            <span class="block font-display text-[15px] font-bold text-ink">{{ $info['questions'][$key]['title'] }}</span>
                        </span>
                        <x-icons.app-icon name="chevron-right" class="size-4 text-muted" />
                    </a>
                </li>
            @endforeach
        </ol>
    </section>

    @if ($step === 'l5')
        {{-- Keputusan Farhan 2026-12-10: interview answers are built from the mentee's own story, strongly recommended first. --}}
        <x-journey.story-doors :parts="$snapshot->storyDoors()" for="wawancara" class="mt-5" />
    @endif

    @if ($path_step !== null)
        <x-journey.why :step="$path_step" class="mt-5" />
        @include('partials.step-videos', ['step_key' => $path_step])
    @endif

    <x-ui.cta-bar>
        @if ($open)
            <x-actions.link-button size="lg" class="flex-1" :href="$start_url" wire:navigate icon-trailing="arrow-right" data-sfx="next" data-test="step-overview-start">
                {{ $started ? __('Lanjutkan') : __('Mulai!') }}
            </x-actions.link-button>
        @else
            <x-actions.link-button size="lg" variant="outline" class="flex-1" :href="$unlock_url" wire:navigate icon-trailing="arrow-right" data-test="step-locked">
                {{ __('Selesaikan langkah sebelumnya dulu') }}
            </x-actions.link-button>
        @endif
    </x-ui.cta-bar>
</div>
