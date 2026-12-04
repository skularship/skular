{{-- Berkas checklist of one track (App\Livewire\Track\Berkas), port of the ESTAFET BerkasView. --}}
@php
    $tones = [
        'otomatis' => ['text-leaf-ink', 'bg-leaf-soft text-leaf'],
        'unggah' => ['text-tangerine-ink', 'bg-tangerine-soft text-tangerine'],
        'khusus' => ['text-sky-ink', 'bg-sky-soft text-sky'],
    ];
    $total = max(1, count($items));
@endphp

<div class="mx-auto w-full max-w-[760px]">
    <x-ui.page-hero tone="gold" :back="route('jalur.show', $application)" :center="$application->scholarship->scholarship_name" :xp="10" :title="__('Checklist berkas')" data-tour="ring">
        <div class="mt-4 flex items-center gap-4">
            <x-ui.ring-progress :value="(int) round($ready / $total * 100)" :size="72" :stroke="8" tone="teal" :label="__('Berkas siap')">{{ $ready }}/{{ count($items) }}</x-ui.ring-progress>
            <p class="font-display text-[15px] font-bold text-honey-ink">
                {{ $others > 0 ? __(':ready berkas ini juga siap untuk :others jalur lain', ['ready' => $ready, 'others' => $others]) : __('Sekali unggah, dipakai di semua jalur') }}
            </p>
        </div>
    </x-ui.page-hero>

    @foreach ($groups as $group)
        <section class="sk-rise mt-6">
            <p class="mb-2 font-display text-[13px] font-bold {{ $tones[$group['type']][0] ?? 'text-muted' }}">{{ $group['title'] }} · {{ count($group['items']) }}</p>
            @if ($group['type'] === 'unggah' && $group['items'] === [])
                <div class="flex flex-wrap items-center gap-3 rounded-[20px] border-2 border-dashed border-sand bg-white p-4">
                    <p class="min-w-0 flex-1 text-sm text-body">
                        {{ $is_pro ? __('Belum ada dokumen yang perlu diunggah untuk jalur ini.') : __('Daftar dokumen yang perlu diunggah per beasiswa ada di checklist Pro.') }}
                    </p>
                    @if ($is_pro)
                        <x-actions.link-button size="sm" variant="outline" :href="route('checklist.show', $application)" wire:navigate>{{ __('Buka checklist') }}</x-actions.link-button>
                    @else
                        <x-actions.link-button size="sm" variant="outline" :href="route('premium')" wire:navigate>{{ __('Lihat Pro') }}</x-actions.link-button>
                    @endif
                </div>
            @else
                <ul class="space-y-2">
                    @foreach ($group['items'] as $item)
                        <li class="flex items-center gap-3 rounded-[20px] border border-line bg-white p-3.5" data-test="berkas-item">
                            <span @class([
                                'grid size-11 shrink-0 place-items-center rounded-xl',
                                'border-2 border-dashed border-tangerine/50 text-tangerine' => $item['type'] === 'unggah' && $item['status'] !== 'siap',
                                $tones[$group['type']][1] ?? '' => ! ($item['type'] === 'unggah' && $item['status'] !== 'siap'),
                            ])>
                                <x-icons.app-icon name="document-text" class="size-5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-display text-[15px] font-bold text-ink">{{ $item['label'] }}</p>
                                <p class="truncate text-xs text-muted">{{ $item['source'] }}</p>
                            </div>
                            @if ($item['status'] === 'siap')
                                <span class="sk-pop grid size-9 place-items-center rounded-full bg-leaf text-white"><x-icons.app-icon name="check" variant="m" class="size-[18px]" /><span class="sr-only">{{ __('Siap') }}</span></span>
                            @elseif ($item['type'] === 'unggah')
                                <x-actions.link-button size="sm" :href="route('checklist.show', $application)" wire:navigate data-sfx="upload">{{ __('Unggah') }}</x-actions.link-button>
                            @elseif ($item['step'])
                                <a href="{{ route('jalur.'.$item['step'], $application) }}" wire:navigate class="grid size-9 place-items-center rounded-xl bg-background text-ink hover:bg-gold" aria-label="{{ __('Siapkan :label', ['label' => $item['label']]) }}"><x-icons.app-icon name="arrow-right" class="size-[18px]" /></a>
                            @else
                                <x-ui.pill variant="honey">{{ __('Menunggu') }}</x-ui.pill>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endforeach

    <x-ui.cta-bar>
        <x-actions.link-button size="lg" class="flex-1" icon-trailing="arrow-right" :href="route('jalur.esai', $application)" wire:navigate>{{ __('Lanjut ke esai') }}</x-actions.link-button>
    </x-ui.cta-bar>
</div>
