{{-- Profil diri (App\Livewire\Journey\ProfilDiri), port of the ESTAFET ProfilDiriView: identity card with the
     kalimat arah and benang merah line, missing parts, "Tampilkan untuk", Jagoan, rencana kontribusi, CTA. --}}
<div class="mx-auto flex w-full max-w-[920px] flex-col gap-5">
    @include('livewire.profiling.partials.header-tabs', ['activeTab' => 'self'])

    <section class="sk-rise relative overflow-hidden rounded-[32px] bg-white p-6 sm:p-8" data-tour="hero" data-test="profil-diri-card">
        <p class="relative mb-4 font-display text-[13px] font-bold text-gold-deep"><x-edit.text key="ui:profil.eyebrow" :default="__('Satu profil, dipakai ulang untuk semua beasiswa')" :label="__('Keterangan Profil diri')" /></p>
        <span class="absolute -top-20 -right-16 size-64 rounded-full bg-gold-light" aria-hidden="true"></span>
        <span class="absolute top-16 -right-6 size-24 rounded-full bg-sky-soft" aria-hidden="true"></span>
        <div class="relative flex flex-wrap items-start gap-5">
            <span class="grid size-20 shrink-0 place-items-center rounded-full bg-gold font-display text-[26px] font-bold text-ink shadow-[0_5px_0_0_var(--color-brand-gold-edge)]">{{ $user->initials() }}</span>
            <div class="min-w-0 flex-1">
                <h1 class="text-[28px] leading-tight font-bold text-ink">{{ $user->name }}</h1>
                @if ($user->cluster)
                    <p class="text-sm text-muted">{{ $user->cluster->label }}</p>
                @endif
                <div class="mt-2 flex flex-wrap gap-2">
                    <x-ui.pill variant="navysoft" icon="trophy">{{ $snapshot->badge }}</x-ui.pill>
                    @if ($user->gpa)
                        <x-ui.pill>{{ __('IPK :gpa', ['gpa' => $user->gpa]) }}</x-ui.pill>
                    @endif
                    @if ($user->desired_level)
                        <x-ui.pill>{{ __('Target :level', ['level' => $user->desired_level->getLabel()]) }}</x-ui.pill>
                    @endif
                </div>
            </div>
        </div>
        @if ($snapshot->answer('arah.kalimat') !== '')
            <p class="relative mt-6 text-xl leading-snug font-bold text-ink">"{{ $snapshot->answer('arah.kalimat') }}"</p>
        @endif

        <div class="relative mt-6" data-tour="thread">
            <div class="absolute top-[6px] right-[16%] left-[16%]"><x-journey.wavy-line :progress="100" color="var(--color-navy)" :waves="2" :amp="5" /></div>
            <div class="relative grid grid-cols-3 gap-3">
                @foreach ($snapshot->thread() as $position => $part)
                    <div class="text-center">
                        <span @class(['mx-auto block size-7 rounded-full border-[5px] bg-white', 'border-gold' => $position === 2, 'border-navy' => $position !== 2])></span>
                        <p class="mt-2 font-display text-[13px] font-bold text-navy">{{ $part['label'] }}</p>
                        <p class="mt-1 line-clamp-3 text-xs leading-snug text-muted">{{ $part['text'] ?: '-' }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @if ($missing !== [])
        <div class="flex flex-wrap items-center gap-2 rounded-[22px] bg-tangerine-soft p-4 print:hidden" data-test="profil-missing">
            <x-icons.app-icon name="exclamation-triangle" class="size-[18px] text-tangerine" />
            <span class="font-display text-sm font-bold text-tangerine-ink">{{ __('Belum lengkap:') }}</span>
            @foreach ($missing as $item)
                <x-ui.pill variant="white">{{ $item }}</x-ui.pill>
            @endforeach
            <x-actions.link-button :href="route('journey.index')" wire:navigate size="xs" variant="outline" class="ml-auto">{{ __('Lengkapi') }}</x-actions.link-button>
        </div>
    @endif

    @if ($applications->isNotEmpty())
        <section class="print:hidden">
            <p class="mb-2 font-display text-[13px] font-bold text-muted">{{ __('Tampilkan untuk') }}</p>
            <div class="sk-no-scrollbar flex gap-1 overflow-x-auto rounded-[20px] bg-surface-alt p-1.5">
                <button type="button" wire:click="showFor(null)" @class(['h-11 shrink-0 rounded-2xl px-4 font-display text-sm font-bold transition-colors', 'bg-navy text-white' => $for_application === null, 'text-body hover:text-ink' => $for_application !== null])>{{ __('Umum') }}</button>
                @foreach ($applications as $application)
                    <button type="button" wire:click="showFor({{ $application->id }})" @class(['h-11 shrink-0 rounded-2xl px-4 font-display text-sm font-bold transition-colors', 'bg-navy text-white' => $for_application === $application->id, 'text-body hover:text-ink' => $for_application !== $application->id])>{{ $application->scholarship->scholarship_name }}</button>
                @endforeach
            </div>
        </section>
    @endif

    <section>
        <div class="mb-2 flex items-baseline justify-between">
            <h2 class="text-lg font-bold text-ink">{{ __('Jagoan') }}</h2>
            <a href="{{ route('journey.jagoan') }}" wire:navigate class="font-display text-[13px] font-bold text-navy-light hover:text-navy print:hidden">{{ __('Ubah') }}</a>
        </div>
        @if ($snapshot->champions->isEmpty())
            <p class="rounded-[22px] border-2 border-dashed border-sand bg-white p-4 text-sm text-body">{{ __('Belum ada jagoan. Lengkapi 5 pengalaman, lalu pilih 3-6 yang paling ingin kamu ceritakan.') }}</p>
        @else
            <ol class="space-y-2.5">
                @foreach ($snapshot->champions as $position => $experience)
                    <li class="sk-rise sk-rise-{{ ($position % 4) + 1 }} flex items-center gap-3 rounded-[22px] border border-line bg-white p-4">
                        <span class="num grid size-9 shrink-0 place-items-center rounded-xl bg-gold-light font-display text-sm font-bold text-gold-deep">{{ $position + 1 }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-display text-[15px] font-bold text-ink">{{ $experience->name }}</p>
                            <p class="truncate text-xs text-muted">{{ $labels[$experience->category] ?? '' }} · {{ $experience->level }} · {{ $experience->year }}</p>
                        </div>
                        <x-journey.starl-strip :experience="$experience" size="sm" />
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    @if ($show_contribution)
        <section class="sk-rise rounded-[28px] bg-leaf-soft p-6">
            <p class="font-display text-[13px] font-bold text-leaf-ink">{{ __('Rencana kontribusi') }}</p>
            <p class="mt-1 text-lg leading-snug font-bold text-ink">{{ $snapshot->answer('kontribusi.solusi') }}</p>
            <div class="mt-4 grid gap-2 sm:grid-cols-5">
                @php $chips = ['bg-coral', 'bg-tangerine', 'bg-sky', 'bg-leaf', 'bg-honey']; @endphp
                @foreach ($snapshot->smart() as $position => $part)
                    <div class="rounded-2xl bg-white p-3">
                        <span class="grid size-8 place-items-center rounded-lg font-display text-[15px] font-bold text-white {{ $chips[$position] }}">{{ $part['label'] }}</span>
                        <p class="mt-2 text-xs leading-snug text-body">{{ $part['text'] ?: '-' }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <x-ui.cta-bar class="print:hidden">
        @if ($snapshot->profile_complete)
            <x-actions.link-button size="lg" class="flex-1" icon-trailing="arrow-right" :href="$primary ? route('jalur.show', $primary) : route('scholarships.index').'#rekomendasi'" wire:navigate>{{ __('Lanjut ke jalur beasiswa') }}</x-actions.link-button>
        @else
            <x-actions.link-button size="lg" class="flex-1" icon-trailing="arrow-right" :href="$snapshot->next_action['url']" wire:navigate>{{ __('Lengkapi: :title', ['title' => $snapshot->next_action['title']]) }}</x-actions.link-button>
        @endif
    </x-ui.cta-bar>
</div>
