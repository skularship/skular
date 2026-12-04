{{-- Mentee dashboard (App\Livewire\Dashboard): progress summary, AI result label (never the numeric score) and a compact roadmap card linking to /roadmap. --}}
@php
    $first_name = \Illuminate\Support\Str::before($user->name, ' ');

    $quick_links = [
        ['label' => __('Semua Beasiswa'), 'url' => route('scholarships.index'), 'icon' => 'magnifying-glass', 'tone' => 'teal'],
        ['label' => __('Beasiswa Saya'), 'url' => route('scholarships.tracker'), 'icon' => 'document-arrow-up', 'tone' => 'peach'],
        ['label' => __('Latihan'), 'url' => route('library.index'), 'icon' => 'book-open', 'tone' => 'mint'],
        ['label' => __('Profil Diri & CV'), 'url' => route('profiling', ['tab' => 'cv']), 'icon' => 'user-circle', 'tone' => 'amber'],
    ];
@endphp

<div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
    {{-- A. ESTAFET hero: navy "Lintasan" panel with XP, badge and the 5-step relay lane. --}}
    <x-ui.page-hero tone="navy" :eyebrow="now()->locale('id')->translatedFormat('l, j F')" :title="__('Lintasan :name', ['name' => $first_name])" data-tour="dashboard-hero">
        <x-slot:decor>
            <span class="absolute -top-16 -right-10 size-56 rounded-full bg-white/5" aria-hidden="true"></span>
            <span class="absolute -right-4 -bottom-24 size-48 rounded-full bg-gold/15" aria-hidden="true"></span>
        </x-slot:decor>

        <p class="mt-2 max-w-xl text-[0.9375rem] leading-relaxed text-white/80">
            @if ($path_completed && $next_application)
                {{ __('Jalur :done udah beres! Fondasi Inti-mu tetap aman tersimpan, sekarang yuk gas ke :next.', ['done' => $active_application->scholarship?->scholarship_name ?? __('beasiswa ini'), 'next' => $next_application->scholarship?->scholarship_name ?? __('beasiswa berikutnya')]) }}
            @elseif ($path_completed || ($completed_paths->isNotEmpty() && ! $active_application))
                {{ __('Semua jalur beasiswa pilihanmu udah tuntas! Seluruh progres dan draf jawabanmu tetap aman tersimpan.') }}
            @elseif ($active_application)
                {{ __('Sekarang kamu lagi fokus nyiapin :name. Yuk cicil lagi hari ini.', ['name' => $active_application->scholarship?->scholarship_name ?? __('sebuah beasiswa')]) }}
            @else
                {{ __('Yuk mulai cicil persiapan beasiswa impianmu hari ini. Pelan-pelan asal konsisten.') }}
            @endif
        </p>

        <div class="mt-3 flex flex-wrap gap-2">
            <x-ui.pill variant="gold" icon="arrow-trending-up"><span class="num">{{ $journey->xp }}</span> XP</x-ui.pill>
            <x-ui.pill variant="white" icon="trophy">{{ $journey->badge }}</x-ui.pill>
            @if ($journey->streak > 0)
                <x-ui.pill variant="white" icon="fire">{{ __(':count hari beruntun', ['count' => $journey->streak]) }}</x-ui.pill>
            @endif
        </div>

        <div class="mt-6 overflow-x-auto rounded-[22px] bg-white/8 px-3 py-4 sm:px-5" data-tour="lane" data-test="relay-lane">
            <x-journey.relay-lane :legs="$journey->legs" :current="$journey->current_leg" dark />
        </div>
    </x-ui.page-hero>

    {{-- A2. One next step (gold) + four tiles. --}}
    <div class="grid gap-5 lg:grid-cols-[1.25fr_1fr]">
        <section class="relative overflow-hidden rounded-[28px] bg-gold p-6 sm:p-7" x-reveal:up data-tour="next" data-test="journey-next">
            <span class="absolute -right-10 -bottom-10 size-44 rounded-full bg-white/25" aria-hidden="true"></span>
            <span class="absolute right-10 bottom-10 size-16 rounded-full bg-white/30" aria-hidden="true"></span>

            <div class="relative flex items-start gap-4">
                <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-navy text-gold">
                    <x-icons.app-icon :name="$journey->next_action['icon'] ?: 'arrow-right'" class="size-6" />
                </span>
                <div class="min-w-0">
                    <p class="font-display text-[0.8125rem] font-bold text-honey-ink">{{ __('Langkah berikutnya') }}</p>
                    <h2 class="mt-1 font-display text-2xl leading-tight font-extrabold text-ink">{{ $journey->next_action['title'] }}</h2>
                    @if (filled($journey->next_action['note']))
                        <p class="mt-1.5 text-sm leading-relaxed text-ink/75">{{ $journey->next_action['note'] }}</p>
                    @endif
                </div>
            </div>

            <x-actions.link-button :href="$journey->next_action['url']" wire:navigate variant="dark" iconTrailing="arrow-right" class="relative mt-6" data-sfx="next">
                {{ $journey->next_action['label'] ?: __('Lanjutkan') }}
            </x-actions.link-button>
        </section>

        @php
            $tiles = [
                ['label' => __('Pengalaman'), 'value' => $journey->complete_count, 'icon' => 'book-open', 'surface' => 'bg-sky-soft text-sky-ink', 'chip' => 'bg-sky', 'url' => route('journey.index')],
                ['label' => __('Jagoan'), 'value' => $journey->champions->count(), 'icon' => 'star', 'surface' => 'bg-coral-soft text-coral-ink', 'chip' => 'bg-coral', 'url' => route('journey.jagoan')],
                ['label' => __('Jalur beasiswa'), 'value' => $queue->count(), 'icon' => 'flag', 'surface' => 'bg-leaf-soft text-leaf-ink', 'chip' => 'bg-leaf', 'url' => route('scholarships.tracker')],
                ['label' => __('Kenali diri'), 'value' => $journey->kenali_diri_percent.'%', 'icon' => 'light-bulb', 'surface' => 'bg-honey-soft text-honey-ink', 'chip' => 'bg-honey', 'url' => route('journey.index')],
            ];
        @endphp

        <section class="grid grid-cols-2 gap-3" data-test="journey-tiles">
            @foreach ($tiles as $tile)
                <a href="{{ $tile['url'] }}" wire:navigate class="flex flex-col justify-between rounded-[22px] p-4 transition hover:-translate-y-0.5 motion-reduce:transition-none {{ $tile['surface'] }}" x-reveal:up="{{ $loop->iteration }}">
                    <span class="grid size-9 place-items-center rounded-xl text-white {{ $tile['chip'] }}">
                        <x-icons.app-icon :name="$tile['icon']" class="size-[1.125rem]" />
                    </span>
                    <span class="mt-4 block">
                        <span class="num block font-display text-[1.875rem] leading-none font-extrabold">{{ $tile['value'] }}</span>
                        <span class="mt-1 block text-[0.8125rem] font-semibold opacity-80">{{ $tile['label'] }}</span>
                    </span>
                </a>
            @endforeach
        </section>
    </div>

    {{-- A3. Scholarship tickets: one card per chosen scholarship, opening its Jalur. --}}
    @if ($queue->isNotEmpty())
        <section data-tour="tracks" data-test="track-tickets">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="font-display text-lg font-extrabold text-ink">{{ __('Jalur beasiswa') }}</h2>
                <a href="{{ route('scholarships.tracker') }}" wire:navigate class="font-display text-sm font-bold text-navy-light hover:text-navy">{{ __('Kelola') }}</a>
            </div>

            <div class="grid gap-3 md:grid-cols-2">
                @foreach ($queue as $application)
                    @php
                        $ticket_scholarship = $application->scholarship;
                        $ticket_days = $ticket_scholarship?->daysRemaining();
                        $ticket_progress = $track_progress[$application->id] ?? 0;
                        $ticket_submitted = in_array($application->status, [\App\Enums\ApplicationStatus::Submitted, \App\Enums\ApplicationStatus::ResultReported], true);
                    @endphp

                    <a href="{{ route('jalur.show', $application) }}" wire:navigate class="group overflow-hidden rounded-[24px] border border-brand-line bg-white" x-reveal:up="{{ $loop->iteration }}">
                        <div @class(['flex items-start justify-between gap-3 px-5 py-4', 'bg-tangerine' => $application->is_primary, 'bg-sky-soft' => ! $application->is_primary])>
                            <div class="min-w-0">
                                <p @class(['font-display text-xs font-bold', 'text-tangerine-ink' => $application->is_primary, 'text-sky-ink' => ! $application->is_primary])>
                                    {{ $application->is_primary ? __('Jalur utama') : __('Jalur antre') }}
                                </p>
                                <p class="mt-0.5 truncate font-display text-[1.1875rem] font-extrabold text-ink">{{ $ticket_scholarship?->scholarship_name }}</p>
                            </div>
                            <x-ui.pill :variant="$application->is_primary ? 'navy' : 'white'">{{ $application->status->label() }}</x-ui.pill>
                        </div>

                        <div class="relative border-t-2 border-dashed border-brand-line px-5 py-4">
                            <span class="absolute -top-2.5 -left-2.5 size-5 rounded-full bg-brand-cream" aria-hidden="true"></span>
                            <span class="absolute -top-2.5 -right-2.5 size-5 rounded-full bg-brand-cream" aria-hidden="true"></span>

                            <div class="flex items-center gap-4">
                                <x-ui.ring-progress :value="$ticket_submitted ? 100 : $ticket_progress" :size="52" :tone="$ticket_submitted ? 'leaf' : 'brand'">{{ $ticket_submitted ? __('OK') : $ticket_progress.'%' }}</x-ui.ring-progress>

                                <div class="min-w-0 flex-1">
                                    @if ($ticket_days !== null)
                                        <p class="num font-display text-[0.9375rem] font-bold text-ink">
                                            {{ $ticket_days > 0 ? __(':count hari lagi', ['count' => $ticket_days]) : __('Tutup hari ini atau sudah lewat') }}
                                        </p>
                                    @endif
                                    @if ($ticket_scholarship?->closing_date)
                                        <p class="num text-[0.8125rem] text-zinc-500">{{ __('Tutup :date', ['date' => $ticket_scholarship->closing_date->locale('id')->translatedFormat('j M Y')]) }}</p>
                                    @endif
                                </div>

                                <span class="grid size-10 place-items-center rounded-xl bg-brand-cream text-ink transition-colors group-hover:bg-gold">
                                    <x-icons.app-icon name="arrow-right" class="size-[1.125rem]" />
                                </span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Learning progress (old modules) stays below the ESTAFET part. --}}
    <section class="sk-card flex flex-col gap-5 p-5 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-4">
            <x-ui.ring-progress :value="$summary->percentage" :size="88" :caption="__('Belajar')" />
            <div class="min-w-0">
                <p class="sk-label">{{ __('Progress belajar') }}</p>
                <p class="num mt-0.5 font-display text-lg font-extrabold text-zinc-900">
                    {{ __(':done / :total modul', ['done' => $summary->completed_modules, 'total' => $summary->total_modules]) }}
                </p>
                @if ($summary->current_module_title)
                    <p class="mt-1 text-xs leading-snug text-zinc-500">{{ __('Sedang di: :module', ['module' => $summary->current_module_title]) }}</p>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap gap-3">
            @if ($next_action['url'])
                <x-actions.link-button :href="$next_action['url']" wire:navigate iconTrailing="arrow-right">
                    {{ $next_action['label'] }}
                </x-actions.link-button>
            @endif

            <x-actions.link-button :href="route('scholarships.index')" wire:navigate variant="outline" icon="magnifying-glass">
                {{ __('Jelajahi beasiswa') }}
            </x-actions.link-button>
        </div>
    </section>

    @if (! $user->hasCompletedProfile())
        <x-ui.empty-state
            icon="sparkles"
            :title="__('Cari beasiswa yang cocok untukmu')"
            :description="__('Jawab beberapa pertanyaan singkat, nanti Skular carikan beasiswa yang paling cocok untukmu.')"
            :action-label="__('Mulai')"
            :action-url="route('profiling')"
            action-icon-trailing="arrow-right"
            data-test="profile-empty"
        />
    @endif

    {{-- B. Progress overview --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" data-test="progress-overview">
        <x-ui.stat
            icon="chart-bar"
            tone="amber"
            :label="__('Progress belajar')"
            :value="$summary->percentage.'%'"
            :hint="__(':done dari :total modul selesai', ['done' => $summary->completed_modules, 'total' => $summary->total_modules])"
        />

        <x-ui.stat
            icon="check-badge"
            tone="mint"
            :label="__('Modul selesai')"
            :value="$summary->completed_modules"
            :hint="__('Inti :core/:core_total · Template :template/:template_total', [
                'core' => $summary->core_completed_modules,
                'core_total' => $summary->core_total_modules,
                'template' => $summary->template_completed_modules,
                'template_total' => $summary->template_total_modules,
            ])"
        />

        <x-ui.stat
            icon="sparkles"
            tone="teal"
            :label="__('Hasil penilaian AI')"
            :value="$summary->average_score > 0 ? \App\Enums\AiScoreLabel::fromScore($summary->average_score)->label() : '—'"
            :hint="__('Rata-rata dari feedback AI')"
        />

        <x-ui.stat
            icon="academic-cap"
            tone="peach"
            :label="__('Beasiswa dipilih')"
            :value="__(':count/:max', ['count' => $selected_count, 'max' => $max_selections])"
            :hint="$active_application?->scholarship?->scholarship_name ?? __('Belum ada')"
        />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="flex flex-col gap-6 lg:col-span-2">
            {{-- C. Current scholarship spotlight --}}
            <section class="flex flex-col gap-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-bold tracking-tight text-zinc-900">{{ __('Beasiswa yang sedang disiapkan') }}</h2>
                    <a href="{{ route('scholarships.tracker') }}" wire:navigate class="text-sm font-semibold text-brand-teal transition hover:underline">
                        {{ __('Kelola semua') }}
                    </a>
                </div>

                @if ($active_application)
                    @php
                        $scholarship = $active_application->scholarship;
                        $days = $scholarship?->daysRemaining();
                        $urgent = $days !== null && $days <= 14;
                    @endphp

                    <div class="spotlight relative overflow-hidden rounded-[28px] bg-brand-teal p-6 text-white shadow-card sm:p-7" data-test="active-scholarship">

                        <div class="relative z-10 flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-2.5 py-1 text-xs font-semibold text-white backdrop-blur-sm">
                                    <x-icons.app-icon name="star" class="size-3.5 text-brand-amber" />
                                    {{ __('Beasiswa aktif') }}
                                </span>

                                <p class="mt-3 text-xl font-bold sm:text-2xl">{{ $scholarship?->scholarship_name }}</p>
                                <p class="text-sm text-white/80">{{ $scholarship?->institution }}</p>

                                <div class="mt-4 flex flex-wrap items-center gap-2">
                                    <span @class([
                                        'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold',
                                        'bg-red-400/90 text-red-950' => $urgent,
                                        'bg-white/15 text-white' => ! $urgent,
                                    ])>
                                        <x-icons.app-icon name="calendar-days" class="size-3.5" />
                                        {{ $scholarship?->closing_date?->translatedFormat('d M Y') ?? __('Belum ditentukan') }}
                                    </span>

                                    @if ($days !== null)
                                        <span @class([
                                            'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold',
                                            'bg-red-400/90 text-red-950' => $urgent,
                                            'bg-brand-amber text-brand-ink' => ! $urgent,
                                        ])>
                                            {{ trans_choice(':count hari lagi|:count hari lagi', $days, ['count' => $days]) }}
                                        </span>
                                    @endif

                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-white">
                                        <x-icons.app-icon name="document-check" class="size-3.5" />
                                        {{ $active_application->status->label() }}
                                    </span>
                                </div>
                            </div>

                            <div class="shrink-0">
                                <x-ui.ring-progress :value="$summary->percentage" :size="120" :caption="__('Siap')" tone="mint" />
                            </div>
                        </div>

                        <div class="relative z-10 mt-6 grid gap-3 sm:grid-cols-3">
                            <div class="rounded-2xl bg-white/10 px-4 py-3 backdrop-blur-sm">
                                <p class="text-[0.6875rem] font-semibold text-white/70">{{ __('Status') }}</p>
                                <p class="mt-0.5 text-sm font-bold text-white">{{ $active_application->status->label() }}</p>
                            </div>
                            <div class="rounded-2xl bg-white/10 px-4 py-3 backdrop-blur-sm">
                                <p class="text-[0.6875rem] font-semibold text-white/70">{{ __('Progress belajar') }}</p>
                                <p class="mt-0.5 text-sm font-bold text-white">
                                    {{ __(':done dari :total modul', ['done' => $summary->completed_modules, 'total' => $summary->total_modules]) }}
                                </p>
                            </div>
                            <div class="rounded-2xl bg-white/10 px-4 py-3 backdrop-blur-sm">
                                <p class="text-[0.6875rem] font-semibold text-white/70">{{ __('Hasil') }}</p>
                                <p class="mt-0.5 text-sm font-bold text-white">{{ $active_application->result?->label() ?? '—' }}</p>
                            </div>
                        </div>

                        <div class="relative z-10 mt-6 flex flex-wrap gap-3">
                            @if ($summary->current_module_id)
                                <x-actions.link-button :href="route('modules.show', $summary->current_module_id)" wire:navigate iconTrailing="arrow-right">
                                    {{ __('Lanjutkan Persiapan') }}
                                </x-actions.link-button>
                            @endif

                            @if ($scholarship)
                                <x-actions.link-button :href="route('scholarships.show', $scholarship)" wire:navigate>
                                    {{ __('Detail beasiswa') }}
                                </x-actions.link-button>
                            @endif
                        </div>
                    </div>
                @else
                    <x-ui.empty-state
                        icon="academic-cap"
                        :title="__('Belum ada beasiswa yang kamu pilih')"
                        :description="__('Pilih maksimal :count beasiswa supaya jalur belajarmu bisa disusun.', ['count' => $max_selections])"
                        :action-label="__('Jelajahi beasiswa')"
                        :action-url="route('scholarships.index')"
                        action-icon-trailing="arrow-right"
                        data-test="dashboard-scholarship-empty"
                    />
                @endif

                {{-- D. Next best action --}}
                <div class="relative overflow-hidden rounded-3xl border border-brand-amber/45 bg-brand-amber/12 p-5 shadow-card" data-test="next-best-action">
                    <div class="flex items-start gap-4">
                        <x-ui.icon-badge :icon="$next_action['icon']" tone="amber" size="lg" solid />

                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-bold text-brand-gold">{{ __('Langkah berikutnya') }}</p>
                            <p class="mt-1 text-base font-bold text-zinc-900">{{ $next_action['title'] }}</p>
                            <p class="mt-1 text-sm text-zinc-600">{{ $next_action['description'] }}</p>

                            @if ($next_action['action'] === 'advance')
                                <x-actions.button
                                    type="button"
                                    iconTrailing="arrow-right"
                                    class="mt-4"
                                    wire:click="advanceToNextScholarship"
                                    loading="dashboard.advance"
                                    data-test="advance-path"
                                >
                                    {{ $next_action['label'] }}
                                </x-actions.button>

                                <x-loading.inline loading="dashboard.advance" target="advanceToNextScholarship" class="mt-2" />

                                @error('transition')
                                    <p class="mt-2 text-xs font-semibold text-red-600">{{ $message }}</p>
                                @enderror
                            @elseif ($next_action['url'])
                                <x-actions.link-button :href="$next_action['url']" wire:navigate iconTrailing="arrow-right" class="mt-4">
                                    {{ $next_action['label'] }}
                                </x-actions.link-button>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- D2. Path transition summary --}}
                @if ($path_completed)
                    <div class="rounded-3xl border border-brand-teal/20 bg-white p-5 shadow-card" data-test="path-transition">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-brand-teal">{{ __('Jalur selesai') }}</p>
                                <p class="mt-1 text-base font-bold text-zinc-900">
                                    {{ __('Persiapan :name tuntas.', ['name' => $active_application->scholarship?->scholarship_name ?? __('beasiswa ini')]) }}
                                </p>
                                <p class="mt-1 text-sm text-zinc-600">
                                    {{ __(':core Modul Inti yang sudah kamu selesaikan tetap selesai dan dipakai bersama. Kamu tidak perlu mengulanginya.', ['core' => $summary->core_completed_modules]) }}
                                </p>
                            </div>

                            <div class="shrink-0 rounded-2xl bg-brand-mint-soft/70 px-4 py-3 text-center">
                                <p class="text-2xl font-extrabold text-brand-teal">100%</p>
                                <p class="text-[0.625rem] font-semibold text-zinc-500">{{ __('Jalur ini') }}</p>
                            </div>
                        </div>

                        @if ($next_application)
                            <div class="mt-4 rounded-2xl border border-brand-teal/15 bg-brand-teal/5 p-4">
                                <p class="text-sm font-bold text-zinc-900">
                                    {{ __('Berikutnya: :name', ['name' => $next_application->scholarship?->scholarship_name ?? __('beasiswa berikutnya')]) }}
                                </p>
                                <p class="mt-1 text-xs text-zinc-500">
                                    @if ($next_template_count === 0)
                                        {{ __('Belum ada modul Template untuk beasiswa ini. Tim Skular sedang menyiapkannya.') }}
                                    @else
                                        {{ __(':count modul Template khusus menunggumu. Isinya terbuka saat jalurnya dimulai.', ['count' => $next_template_count]) }}
                                    @endif
                                </p>
                            </div>
                        @else
                            <p class="mt-4 rounded-2xl bg-zinc-50 px-4 py-3 text-sm text-zinc-600">
                                {{ __('Tidak ada beasiswa lain di antreanmu saat ini. Riwayat dan fondasi belajarmu tetap tersimpan.') }}
                            </p>
                        @endif
                    </div>
                @endif

                {{-- Next event for the mentee (App\Services\EventService::nextFor). --}}
                @if ($next_event)
                    <x-ui.card class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between" data-test="dashboard-next-event">
                        <div class="flex items-start gap-4">
                            <x-ui.icon-badge :icon="$next_event->type->icon()" tone="teal" size="lg" />
                            <div>
                                <p class="text-sm font-bold text-brand-teal">{{ __('Acara berikutnya untukmu') }}</p>
                                <p class="mt-1 text-lg font-extrabold text-zinc-900">{{ $next_event->title }}</p>
                                <p class="mt-1 text-base text-zinc-700">{{ $next_event->startsAtLabel() }}</p>
                            </div>
                        </div>

                        <x-actions.link-button :href="route('events.show', $next_event)" wire:navigate size="lg" iconTrailing="arrow-right" class="shrink-0">
                            {{ __('Lihat acara') }}
                        </x-actions.link-button>
                    </x-ui.card>
                @endif

                {{-- E. Scholarship queue --}}
                @if ($queue->count() > 1)
                    <x-ui.card padding="none" class="overflow-hidden" data-test="scholarship-queue">
                        <div class="flex items-center justify-between gap-3 border-b border-brand-teal/10 px-5 py-4">
                            <p class="text-sm font-bold text-zinc-900">{{ __('Antrean beasiswamu') }}</p>
                            <span class="text-xs font-medium text-zinc-500">{{ __('Diurutkan deadline terdekat') }}</span>
                        </div>

                        <ol class="flex flex-col divide-y divide-brand-teal/8">
                            @foreach ($queue as $index => $application)
                                @php $is_active = $active_application && $application->id === $active_application->id; @endphp

                                <li class="flex flex-wrap items-center gap-3 px-5 py-3.5" data-test="queue-item">
                                    <span @class([
                                        'flex size-8 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                                        'bg-brand-gold text-brand-ink shadow-card' => $is_active,
                                        'bg-zinc-100 text-zinc-500' => ! $is_active,
                                    ])>{{ $index + 1 }}</span>

                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-semibold break-words text-zinc-800">
                                            {{ $application->scholarship?->scholarship_name }}
                                        </p>
                                        <p class="text-xs text-zinc-500">
                                            {{ __('Tutup') }} {{ $application->scholarship?->closing_date?->translatedFormat('d M Y') ?? '—' }}
                                        </p>
                                    </div>

                                    @php
                                        $learning_state = $learning_states[$application->id] ?? 'queued';
                                        $learning_variant = $learning_state === 'completed' ? 'success' : ($learning_state === 'active' ? 'info' : 'neutral');
                                        $learning_label = $learning_state === 'completed' ? __('Jalur selesai') : ($learning_state === 'active' ? __('Sedang dipelajari') : __('Antre'));
                                    @endphp

                                    <x-ui.pill :variant="$learning_variant">{{ $learning_label }}</x-ui.pill>

                                    <x-ui.pill :variant="$application->status->getColor()">{{ $application->status->label() }}</x-ui.pill>
                                </li>
                            @endforeach
                        </ol>
                    </x-ui.card>
                @endif

                {{-- F. Daftar modul summary; the full list lives on /roadmap (App\Livewire\Roadmap). --}}
                <x-ui.card class="flex flex-col gap-4" data-test="dashboard-roadmap">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <x-ui.icon-badge icon="map" tone="teal" />
                            <h2 class="text-lg font-bold tracking-tight text-zinc-900">{{ __('Daftar modul belajar') }}</h2>
                        </div>
                        <x-ui.pill variant="brand" icon="flag">{{ __(':percentage% selesai', ['percentage' => $summary->percentage]) }}</x-ui.pill>
                    </div>

                    @if ($roadmap_focus->active)
                        <div class="rounded-2xl bg-brand-teal/5 px-4 py-3">
                            <p class="text-xs font-bold text-brand-teal">{{ __('Fase aktif') }}</p>
                            <p class="mt-0.5 text-sm font-bold break-words text-zinc-900">{{ $roadmap_focus->active->title }}</p>
                            <div class="mt-2 flex items-center gap-3">
                                <x-ui.progress :value="$roadmap_focus->active->percentage" :showValue="false" size="sm" class="flex-1" />
                                <span class="shrink-0 text-xs font-semibold text-zinc-600">
                                    {{ __(':done/:total modul', ['done' => $roadmap_focus->active->completed_modules, 'total' => $roadmap_focus->active->total_modules]) }}
                                </span>
                            </div>
                            @if ($roadmap_focus->upcoming)
                                <p class="mt-2 inline-flex items-center gap-1 text-xs text-zinc-500">
                                    <x-icons.app-icon name="lock-closed" class="size-3.5" />
                                    {{ __('Berikutnya: :fase', ['fase' => $roadmap_focus->upcoming->title]) }}
                                </p>
                            @endif
                        </div>
                    @elseif ($roadmap_focus->isFinished())
                        <p class="rounded-2xl bg-brand-mint-soft/70 px-4 py-3 text-sm font-medium text-zinc-700">
                            {{ __('Semua fase di jalur ini udah kelar! Kamu tetap bebas buka ulang modulnya kapan aja.') }}
                        </p>
                    @else
                        <p class="rounded-2xl bg-zinc-50 px-4 py-3 text-sm text-zinc-600" data-test="roadmap-empty">
                            {{ __('Daftar modul belum tersedia. Pilih beasiswa dulu atau tunggu tim Skular nambahin modul ya.') }}
                        </p>
                    @endif

                    <x-actions.link-button :href="route('roadmap.show')" wire:navigate variant="outline" iconTrailing="arrow-right" class="justify-center sm:self-start" data-test="open-roadmap">
                        {{ __('Buka Daftar lengkap') }}
                    </x-actions.link-button>
                </x-ui.card>
            </section>
        </div>

        {{-- Right rail --}}
        <aside class="flex flex-col gap-4">
            {{-- Paket kamu: only while Premium is switched on (config/pricing.php). --}}
            @if ($premium)
                <x-ui.card class="flex flex-col gap-3" data-test="dashboard-premium">
                    @if ($premium['has_pro'])
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.pill variant="success" icon="check">{{ __('Pro aktif') }}</x-ui.pill>
                        </div>
                        <p class="text-sm text-zinc-600">
                            {{ __('Pro aktif sampai :date.', ['date' => $premium['active_until']->translatedFormat('j F Y')]) }}
                        </p>

                        @if ($premium['days_left'] !== null && $premium['days_left'] <= 7)
                            <p class="rounded-2xl bg-brand-peach-soft/70 px-3 py-2 text-sm font-semibold text-zinc-800">
                                {{ $premium['days_left'] <= 1 ? __('Pro kamu berakhir besok. Perpanjang supaya fitur Pro tetap terbuka.') : __('Pro kamu berakhir :days hari lagi. Perpanjang supaya fitur Pro tetap terbuka.', ['days' => $premium['days_left']]) }}
                            </p>
                        @endif

                        <x-actions.link-button :href="route('premium')" wire:navigate variant="outline" class="justify-center">
                            {{ __('Perpanjang') }}
                        </x-actions.link-button>
                    @else
                        <p class="font-bold text-zinc-900">{{ __('Paket Gratis') }}</p>
                        <p class="text-sm text-zinc-600">
                            @if ($premium['active_until'])
                                {{ __('Pro kamu sudah berakhir. Datamu aman, fitur Pro terkunci sampai kamu aktifkan lagi.') }}
                            @else
                                {{ __('Info beasiswa tetap gratis. Pro menambah alat untuk menyiapkan banyak beasiswa sekaligus.') }}
                            @endif
                        </p>

                        @if ($premium['quote']?->is_launching && $premium['quote']->launching_until)
                            <p class="text-sm font-semibold text-brand-orange">
                                {{ __('Promo launching sampai :date: Pro :months bulan :price', ['date' => $premium['quote']->launching_until->translatedFormat('j F Y'), 'months' => $premium['quote']->months, 'price' => \App\Support\Rupiah::format($premium['quote']->amount)]) }}
                            </p>
                        @endif

                        <x-actions.link-button :href="route('premium')" wire:navigate iconTrailing="arrow-right" class="justify-center">
                            {{ $premium['active_until'] ? __('Aktifkan lagi') : __('Lihat paket Pro') }}
                        </x-actions.link-button>
                    @endif

                    <a href="{{ route('payment.index') }}" wire:navigate class="text-center text-xs font-semibold text-brand-teal hover:underline">
                        {{ __('Paket dan Tagihan') }}
                    </a>
                </x-ui.card>
            @endif

            {{-- Quick access --}}
            <section class="flex flex-col gap-3">
                <h2 class="text-sm font-bold text-zinc-500">{{ __('Akses cepat') }}</h2>

                <div class="grid grid-cols-2 gap-3">
                    @foreach ($quick_links as $link)
                        <a
                            href="{{ $link['url'] }}"
                            wire:navigate
                            class="sk-lift group flex flex-col gap-3 rounded-3xl border border-brand-teal/10 bg-white p-4 shadow-card"
                        >
                            <x-ui.icon-badge :icon="$link['icon']" :tone="$link['tone']" />
                            <span class="text-sm font-semibold text-zinc-800 group-hover:text-brand-teal">
                                {{ $link['label'] }}
                            </span>
                        </a>
                    @endforeach
                </div>

                <x-actions.link-button :href="route('profile.edit')" wire:navigate variant="outline" icon="cog" class="justify-center">
                    {{ __('Pengaturan Akun') }}
                </x-actions.link-button>
            </section>

            @if ($completed_paths->isNotEmpty())
                <x-ui.card class="flex flex-col gap-2" data-test="completed-paths">
                    <p class="text-sm font-bold text-zinc-900">{{ __('Riwayat jalur belajar') }}</p>
                    <p class="text-xs text-zinc-500">{{ __('Jalur yang sudah selesai tetap tersimpan beserta jawaban dan feedback-nya.') }}</p>

                    <ul class="flex flex-col divide-y divide-brand-teal/8">
                        @foreach ($completed_paths as $application)
                            <li class="flex items-center justify-between gap-2 py-2.5">
                                <div class="min-w-0 flex-1">
                                    <p class="break-words text-sm text-zinc-700">{{ $application->scholarship?->scholarship_name }}</p>
                                    <p class="text-xs text-zinc-500">{{ $application->learning_completed_at?->translatedFormat('d M Y') }}</p>
                                </div>
                                <x-ui.pill variant="success" icon="check">{{ __('Selesai') }}</x-ui.pill>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif

            @if ($completed_applications->isNotEmpty())
                <x-ui.card class="flex flex-col gap-2" data-test="completed-applications">
                    <p class="text-sm font-bold text-zinc-900">{{ __('Sudah selesai diproses') }}</p>

                    <ul class="flex flex-col divide-y divide-brand-teal/8">
                        @foreach ($completed_applications as $application)
                            <li class="flex items-center justify-between gap-2 py-2.5">
                                <div class="min-w-0 flex-1">
                                    <p class="break-words text-sm text-zinc-700">{{ $application->scholarship?->scholarship_name }}</p>
                                    <p class="text-xs text-zinc-500">{{ $application->result_reported_at?->translatedFormat('d M Y') }}</p>
                                </div>
                                <x-ui.pill :variant="($application->result?->getColor() ?? 'neutral')">
                                    {{ $application->result?->label() ?? '—' }}
                                </x-ui.pill>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif
        </aside>
    </div>

    {{-- Onboarding coach marks for this page (opens once; replay from /panduan). --}}
    <livewire:onboarding.product-tour tour="dashboard" />
</div>
