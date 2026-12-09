{{-- Learning videos and classes of one Daftar step (keputusan Farhan 2026-12-09, Filament "Video langkah & Kelas").
     Folded by default; each video is a click-to-play YouTube/Drive player like event recordings. A Pro video shows
     only its title with a lock and a link to Toko for non-Pro mentees (no link reaches the page).
     Expects $step_key. --}}
@php
    $video_groups = auth()->check() ? app(\App\Contracts\StepVideoServiceInterface::class)->forStep(auth()->user(), $step_key) : [];
@endphp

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
                        <a href="{{ route('premium') }}" wire:navigate class="flex items-center gap-2 rounded-2xl bg-brand-cream px-4 py-3 font-display text-sm font-bold text-brand-ink" data-test="step-video-locked">
                            <x-icons.app-icon name="lock-closed" class="size-4 text-zinc-400" />
                            {{ __('Khusus Pro. Buka di Toko') }}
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
