{{-- Learning videos and classes of one Daftar step (keputusan Farhan 2026-12-09, Filament "Video langkah & Kelas").
     Folded by default; each video is a click-to-play YouTube/Drive player like event recordings. A Pro video shows
     only its title with a lock and a link to Toko for non-Pro mentees (no link reaches the page).
     Revisi 2026-12-10: a step without a video shows one "segera tayang" class frame (config journey.videos).
     Expects $step_key. --}}
@php
    $video_service = app(\App\Contracts\StepVideoServiceInterface::class);
    $video_groups = auth()->check() ? $video_service->forStep(auth()->user(), $step_key) : [];
    $video_placeholder = $video_groups === [] ? $video_service->placeholderFor($step_key) : null;
@endphp

@if ($video_placeholder)
    {{-- Revisi 2026-12-10: a class frame for a step without a video yet, so every step has its lesson slot. --}}
    <div class="mt-4 flex items-center gap-3 rounded-2xl border border-brand-teal/15 bg-white p-2.5" data-test="step-video-placeholder-{{ $step_key }}">
        <span class="relative grid aspect-video w-28 shrink-0 place-items-center overflow-hidden rounded-xl sk-grad-ocean text-white sm:w-36" aria-hidden="true">
            <span class="grid size-9 place-items-center rounded-full bg-white/25 ring-2 ring-white/60"><x-icons.app-icon name="play" variant="s" class="size-4" /></span>
        </span>
        <span class="flex min-w-0 flex-col gap-0.5">
            <span class="font-display text-[11px] font-black text-brand-teal-deep">{{ __('Video kelas · segera tayang') }}</span>
            <span class="font-display text-sm leading-snug font-bold text-brand-ink">{{ $video_placeholder }}</span>
        </span>
    </div>
@endif

@foreach ($video_groups as $group)
    <x-ui.fold :title="$group['series'] ?? __('Video pembelajaran')" icon="play-circle" tone="ocean" class="mt-4" data-test="step-videos-{{ $step_key }}">
        <ol class="flex flex-col gap-4">
            @foreach ($group['videos'] as $index => $video)
                <li class="flex flex-col gap-2" data-test="step-video-{{ $video['id'] }}">
                    <p class="font-display text-sm font-bold text-brand-ink">{{ $index + 1 }}. {{ $video['title'] }}</p>
                    @if ($video['description'])
                        <p class="text-sm text-zinc-600">{{ $video['description'] }}</p>
                    @endif

                    @if ($video['locked'])
                        {{-- Revisi 2026-12-10: a video-shaped frame under the Pro cloud; no link to the video reaches the page. --}}
                        <a href="{{ route('premium') }}" wire:navigate class="group relative flex aspect-video items-center justify-center overflow-hidden rounded-2xl bg-brand-teal-deep text-white" data-sfx="unlock" data-test="step-video-locked">
                            <span class="absolute inset-0 sk-grad-ocean opacity-80" aria-hidden="true"></span>
                            <x-ui.cloud-veil class="opacity-90" />
                            <span class="relative z-10 flex flex-col items-center gap-2">
                                <span class="sk-prolock__lock"><x-icons.app-icon name="lock-closed" class="size-6" /></span>
                                <span class="rounded-full bg-white px-3 py-1 font-display text-xs font-black text-brand-ink shadow-card">{{ __('Kelas Pro · buka di Toko') }}</span>
                            </span>
                        </a>
                    @elseif ($video['embed'])
                        @include('livewire.events.partials.video-player', ['src' => $video['embed'], 'label' => __('Putar video'), 'test' => 'step-video-player'])
                    @else
                        <a href="{{ $video['url'] }}" target="_blank" rel="noopener" class="font-semibold text-brand-teal hover:underline">{{ __('Tonton video') }}</a>
                    @endif
                </li>
            @endforeach
        </ol>
    </x-ui.fold>
@endforeach
