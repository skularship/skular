{{--
    Material companion inside the Praktik step:
    1. Embedded YouTube video when present (or a compact note when absent).
    2. Quick-scan Kata Pengantar and Poin Penting (insights) so mentees grasp the context fast.
    3. Collapsible "Contekan Materi & Teori Lengkap" (<details>) holding Ringkasan and Inti Materi
       (with table of contents and part markers), collapsed by default when practice forms exist so
       mentees reach the form right away, and open by default when there are no practice forms.
--}}
@php
    $insights = collect(is_array($module->insights) ? $module->insights : [])
        ->filter(fn (mixed $insight): bool => is_string($insight) && filled($insight))
        ->values();

    $core_sections = $module->filledCoreSections();
    $has_core = $core_sections->isNotEmpty() || filled($module->inti_material);
    $core_count = $core_sections->count();

    $core_words = $core_sections->isNotEmpty()
        ? $core_sections->sum(fn (\App\Models\ModuleCoreSection $section): int => str_word_count(strip_tags((string) $section->body)))
        : str_word_count(strip_tags((string) $module->inti_material));
    $summary_words = str_word_count(strip_tags((string) $module->summary_material));
    $reading_minutes = max(1, (int) round(($core_words + $summary_words) / 200));

    $has_theory_sheet = $has_core || filled($module->summary_material);
    $has_any_material = $has_theory_sheet || $insights->isNotEmpty();
    $default_open_theory = $forms->isEmpty();
@endphp

<div class="flex flex-col gap-4" data-test="practice-material">
    @if ($module->hasVideo())
        <x-ui.card padding="none" class="overflow-hidden" data-test="module-video">
            <div class="flex items-center justify-between gap-2 border-b border-brand-teal/10 bg-zinc-900 px-4 py-2.5 text-xs font-semibold text-white/90">
                <span class="inline-flex items-center gap-1.5">
                    <x-icons.app-icon name="play" class="size-3.5 text-brand-amber" />
                    {{ __('Video Materi Singkat') }}
                </span>
                <span class="text-white/60">{{ __('Tonton dulu atau sambil kerjain latihan') }}</span>
            </div>
            <div class="relative aspect-video w-full bg-zinc-900">
                <iframe
                    class="absolute inset-0 h-full w-full"
                    src="{{ $module->videoEmbedUrl() }}"
                    title="{{ __('Video materi — :title', ['title' => $module->title]) }}"
                    loading="lazy"
                    allowfullscreen
                    referrerpolicy="strict-origin-when-cross-origin"
                    allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen"
                ></iframe>
            </div>
        </x-ui.card>
    @else
        <div
            class="inline-flex w-fit items-center gap-2 rounded-full border border-dashed border-zinc-300 bg-zinc-50/90 px-3.5 py-1.5 text-xs font-medium text-zinc-500"
            data-test="module-video-empty"
        >
            <x-icons.app-icon name="video-camera-slash" class="size-4 shrink-0 text-zinc-400" />
            {{ __('Tidak ada materi video di modul ini') }}
        </div>
    @endif

    @if (filled($module->introduction))
        @include('livewire.learning.partials.module-introduction', ['variant' => 'practice'])
    @endif

    @if ($insights->isNotEmpty())
        <x-ui.card padding="md" class="flex flex-col gap-3 border-brand-amber/35 bg-brand-amber/8">
            <div class="flex items-center justify-between gap-2">
                <h3 class="inline-flex items-center gap-2 text-sm font-extrabold text-zinc-900">
                    <x-icons.app-icon name="light-bulb" class="size-4 text-brand-orange" />
                    {{ __('Poin Penting (Intip Cepat!)') }}
                </h3>
                <span class="text-xs font-medium text-zinc-500">{{ __(':count poin kunci', ['count' => $insights->count()]) }}</span>
            </div>

            <ul class="grid gap-2.5 sm:grid-cols-2">
                @foreach ($insights as $insight)
                    <li class="flex items-start gap-2.5 rounded-2xl border border-brand-amber/30 bg-white/85 px-3.5 py-2.5 text-sm text-zinc-700">
                        <span class="flex size-5 shrink-0 items-center justify-center rounded-full brand-gradient text-[0.6875rem] font-bold text-brand-ink">{{ $loop->iteration }}</span>
                        <span>{{ $insight }}</span>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif

    @if ($has_theory_sheet)
        <details
            wire:ignore.self
            @if ($default_open_theory) open @endif
            class="group overflow-hidden rounded-3xl border border-brand-teal/20 bg-white shadow-soft"
            data-test="material-accordion"
        >
            <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 bg-linear-to-r from-brand-teal/8 via-white to-brand-amber/10 px-5 py-3.5 transition hover:from-brand-teal/12 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-teal [&::-webkit-details-marker]:hidden">
                <span class="flex min-w-0 items-center gap-3">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-2xl bg-brand-teal text-white shadow-sm">
                        <x-icons.app-icon name="book-open-text" class="size-4" />
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-extrabold text-zinc-900">
                            {{ __('Contekan Materi & Teori Lengkap') }}
                        </span>
                        <span class="block text-xs text-zinc-500">
                            {{ __('Butuh contoh atau penjelasan detail? Klik buat baca sambil ngerjain (± :minutes menit baca)', ['minutes' => $reading_minutes]) }}
                        </span>
                    </span>
                </span>

                <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-brand-teal/25 bg-white px-3 py-1 text-xs font-bold text-brand-teal">
                    <span class="group-open:hidden">{{ __('Buka materi') }}</span>
                    <span class="hidden group-open:inline">{{ __('Tutup materi') }}</span>
                    <x-icons.app-icon name="chevron-down" class="size-3.5 transition duration-200 group-open:rotate-180" />
                </span>
            </summary>

            <div class="flex flex-col gap-6 border-t border-brand-teal/12 p-5 sm:p-7">
                @if (filled($module->summary_material))
                    <section class="flex flex-col gap-2.5 rounded-2xl border border-brand-amber/30 bg-brand-amber/8 p-4 sm:p-5">
                        <h3 class="inline-flex items-center gap-2 text-sm font-extrabold text-zinc-900">
                            <x-icons.app-icon name="document-text" class="size-4 text-brand-teal" />
                            {{ __('Ringkasan Cepat') }}
                        </h3>

                        <div class="border-s-4 border-brand-amber/70 ps-3.5">
                            <x-learning.rich-content :content="$module->summary_material" :level="4" />
                        </div>
                    </section>
                @endif

                @if ($has_core)
                    <section
                        class="flex flex-col gap-4 xl:grid xl:grid-cols-[11.5rem_minmax(0,1fr)] xl:items-start xl:gap-8"
                        data-test="inti-materi"
                        aria-labelledby="inti-materi-heading"
                        @if ($core_count > 1)
                            x-data="{
                                active: @js('inti-'.$core_sections->first()->id),
                                observer: null,
                                init() {
                                    const parts = [...this.$el.querySelectorAll('[data-inti-part]')];
                                    this.observer = new IntersectionObserver((entries) => {
                                        const visible = entries.filter((entry) => entry.isIntersecting)
                                            .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
                                        if (visible.length) { this.active = visible[0].target.id; }
                                    }, { rootMargin: '-15% 0px -65% 0px' });
                                    parts.forEach((part) => this.observer.observe(part));
                                },
                                destroy() { this.observer?.disconnect(); },
                            }"
                        @endif
                    >
                        @if ($core_count > 1)
                            <nav
                                aria-label="{{ __('Daftar inti materi') }}"
                                class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 lg:sticky lg:top-3 lg:z-10 lg:mx-0 lg:rounded-2xl lg:border lg:border-zinc-200/80 lg:bg-white/95 lg:p-2 lg:shadow-sm lg:backdrop-blur xl:top-6 xl:order-first xl:flex-col xl:gap-1 xl:overflow-visible xl:border-0 xl:bg-transparent xl:p-0 xl:shadow-none xl:backdrop-blur-none"
                                data-test="inti-materi-daftar-isi"
                            >
                                <p class="hidden px-3 pb-2 text-[0.6875rem] font-bold tracking-widest text-zinc-500 uppercase xl:block">{{ __('Daftar isi') }}</p>
                                @foreach ($core_sections as $core_section)
                                    <a
                                        href="#inti-{{ $core_section->id }}"
                                        x-on:click="active = @js('inti-'.$core_section->id)"
                                        x-bind:aria-current="active === @js('inti-'.$core_section->id) ? 'true' : null"
                                        x-bind:class="active === @js('inti-'.$core_section->id) ? 'border-brand-teal bg-brand-teal/10 text-brand-teal-deep xl:bg-brand-teal/10' : 'border-zinc-200 text-zinc-600'"
                                        class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-full border bg-white px-3.5 py-2 text-xs font-semibold transition hover:border-brand-teal hover:text-brand-teal focus-visible:ring-2 focus-visible:ring-brand-teal focus-visible:outline-hidden xl:min-h-0 xl:w-full xl:items-start xl:rounded-xl xl:border-0 xl:border-s-2 xl:bg-transparent xl:px-3 xl:py-2 xl:text-[0.8125rem] xl:leading-snug"
                                    >
                                        <span class="text-[0.6875rem] font-bold tabular-nums text-brand-teal xl:pt-px">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                        <span class="xl:hidden">{{ \Illuminate\Support\Str::limit($core_section->subtitle, 40) }}</span>
                                        <span class="hidden min-w-0 wrap-break-word xl:inline">{{ $core_section->subtitle }}</span>
                                    </a>
                                @endforeach
                            </nav>
                        @endif

                        <article class="min-w-0 rounded-2xl border border-zinc-200/80 bg-zinc-50/40 px-4 py-6 sm:px-8 sm:py-8">
                            <div class="mx-auto max-w-[68ch]">
                                <header class="border-b border-zinc-200 pb-5">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-bold tracking-widest text-brand-teal uppercase">
                                        <x-icons.app-icon name="bolt" class="size-4" />
                                        {{ __('Inti Materi') }}
                                    </span>
                                    <h3 id="inti-materi-heading" class="mt-1.5 text-xl font-extrabold tracking-tight text-zinc-900 sm:text-2xl">{{ $module->title }}</h3>
                                    <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-zinc-500">
                                        @if ($core_count > 1)
                                            <span class="inline-flex items-center gap-1.5">
                                                <x-icons.app-icon name="list-bullet" class="size-4" />
                                                {{ __(':count bagian', ['count' => $core_count]) }}
                                            </span>
                                        @endif
                                        <span class="inline-flex items-center gap-1.5">
                                            <x-icons.app-icon name="clock" class="size-4" />
                                            {{ __('± :minutes menit baca', ['minutes' => $reading_minutes]) }}
                                        </span>
                                    </p>
                                </header>

                                @if ($core_sections->isNotEmpty())
                                    <ol class="list-none">
                                        @foreach ($core_sections as $core_section)
                                            <li
                                                id="inti-{{ $core_section->id }}"
                                                class="scroll-mt-24 pt-8 [&+&]:mt-10 [&+&]:border-t [&+&]:border-zinc-200 [&+&]:pt-10"
                                                data-test="inti-materi-kolom"
                                                data-inti-part
                                            >
                                                @if ($core_count > 1)
                                                    <p class="text-xs font-semibold tracking-widest text-zinc-500 uppercase">{{ __('Bagian :current dari :total', ['current' => $loop->iteration, 'total' => $core_count]) }}</p>
                                                @endif
                                                <h4 class="mt-1.5 text-xl leading-tight font-extrabold tracking-tight wrap-break-word text-brand-teal-deep">{{ $core_section->subtitle }}</h4>

                                                <x-learning.rich-content :content="$core_section->body" :format="$core_section->body_format" :level="5" class="mt-4" />
                                            </li>
                                        @endforeach
                                    </ol>
                                @else
                                    <x-learning.rich-content :content="$module->inti_material" :level="4" class="pt-6" />
                                @endif

                                <div class="mt-10 flex items-start gap-3 rounded-2xl bg-brand-teal/8 px-4 py-3.5" data-test="inti-materi-selesai">
                                    <x-icons.app-icon name="check-circle" class="mt-0.5 size-5 text-brand-teal" />
                                    <div class="text-sm">
                                        <p class="font-semibold text-zinc-900">{{ __('Sip, kamu udah sampai di ujung materi!') }}</p>
                                        <p class="mt-0.5 text-zinc-600">
                                            {{ $forms->isNotEmpty() ? __('Yuk langsung tuangin idemu di form latihan di bawah.') : __('Klik Lanjut kalau kamu udah siap ke langkah berikutnya.') }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </section>
                @endif
            </div>
        </details>
    @elseif (! $has_any_material && ! $module->hasVideo())
        <x-ui.empty-state
            size="sm"
            icon="book-open-text"
            :title="__('Materi belum tersedia')"
            :description="__('Tim Skular belum nambahin bacaan di modul ini. Kamu bisa langsung lanjut ngerjain latihan di bawah!')"
        />
    @endif
</div>
