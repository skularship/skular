{{-- Latihan catalog of optional cross-scholarship modules (App\Livewire\Learning\Library). --}}
@php
    $tones = ['teal', 'amber', 'peach', 'mint'];
@endphp

<div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
    <x-ui.section-heading
        hero="peach"
        :eyebrow="__('Latihan')"
        eyebrow-icon="book-open"
        level="1"
        :title="__('Latihan Ekstra')"
        :description="__('Asah skill tambahan lintas beasiswa kayak TOEFL, Academic Writing, sampai Public Speaking. Bebas kamu akses kapan aja tanpa ngunci jalur utama.')"
    />

    @if ($modules->isEmpty())
        <x-ui.empty-state
            icon="book-open"
            :title="__('Belum ada modul latihan')"
            :description="__('Tim Skular lagi nyiapin modul latihan tambahan buat kamu. Cek lagi nanti ya.')"
        />
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($modules as $entry)
                @php
                    $module = $entry['module'];
                    $checkpoint = $entry['checkpoint'];
                    $completed = $checkpoint?->isCompleted() ?? false;
                    $tone = $tones[$loop->index % count($tones)];
                @endphp

                <x-ui.card wire:key="library-module-{{ $module->id }}" :variant="$completed ? 'mint' : 'plain'" hover class="flex h-full flex-col gap-4">
                    <div class="flex items-center justify-between gap-2">
                        <x-ui.icon-badge icon="book-open" :tone="$tone" solid />

                        @if ($completed)
                            <x-ui.pill variant="success" icon="check-badge">{{ __('Selesai') }}</x-ui.pill>
                        @endif
                    </div>

                    <div class="flex-1">
                        <h3 class="text-base font-bold text-zinc-900">{{ $module->title }}</h3>
                        @if (filled($module->summary_material))
                            <p class="mt-1 line-clamp-3 text-sm text-zinc-500">{{ $module->summary_material }}</p>
                        @endif
                    </div>

                    <div class="flex items-center justify-between gap-2 border-t border-brand-teal/10 pt-3">
                        @if ($module->duration)
                            <span class="inline-flex items-center gap-1 text-xs font-medium text-zinc-500">
                                <x-icons.app-icon name="clock" class="size-3.5" />
                                {{ __(':minutes menit', ['minutes' => $module->duration]) }}
                            </span>
                        @else
                            <span class="text-xs text-zinc-400">{{ __('Latihan mandiri') }}</span>
                        @endif

                        <x-actions.link-button :href="route('modules.show', $module)" wire:navigate size="sm" variant="outline" iconTrailing="arrow-right">
                            {{ $completed ? __('Coba lagi') : __('Gas latihan') }}
                        </x-actions.link-button>
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    @endif
</div>
