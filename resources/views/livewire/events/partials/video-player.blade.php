{{-- Click-to-play YouTube/Drive player for an event (live stream or recording). The iframe is only
     created after the mentee presses play, so nothing from YouTube/Google loads before that (Kebijakan Cookie).
     Expects $src (player URL from App\Support\VideoEmbed), $label (button text), $test (data-test hook). --}}
<div x-data="{ playing: false }" class="overflow-hidden rounded-2xl bg-zinc-900" data-test="{{ $test }}">
    <div class="relative aspect-video w-full">
        <template x-if="playing">
            <iframe src="{{ $src }}" class="absolute inset-0 size-full" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin" title="{{ $label }}"></iframe>
        </template>
        <button type="button" x-show="! playing" x-on:click="playing = true" data-sfx="select"
            class="absolute inset-0 flex flex-col items-center justify-center gap-3 text-white">
            <span class="flex size-16 items-center justify-center rounded-full bg-white/15 ring-2 ring-white/60">
                <x-icons.app-icon name="play" class="size-8" />
            </span>
            <span class="font-display text-base font-bold">{{ $label }}</span>
        </button>
    </div>
</div>
