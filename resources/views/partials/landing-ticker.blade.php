{{-- Announcement bar at the very top of the landing page (pattern from pelajarin.ai): sticky, 40px, the admin's
     messages (Filament > Konten Publik > Pengumuman landing, LandingAnnouncementService) cross-fade every 5 seconds
     and pause while hovered or focused. "Tutup" hides it for the rest of the browser session; the height is shared
     with the navbar through --sk-ticker-h on <html>. Renders nothing while there is no active message. --}}
@inject('announcements', 'App\Contracts\LandingAnnouncementServiceInterface')

@php
    $ticker_items = $announcements->current();
    // A new set of messages shows the bar again even after an earlier "Tutup".
    $ticker_key = 'skular.ticker.'.substr(md5(json_encode(array_column($ticker_items, 'message')) ?: ''), 0, 10);
@endphp

@if ($ticker_items !== [])
    {{-- Server default so the navbar sits below the bar from the first paint; Alpine sets 0px after "Tutup". --}}
    <style>:root { --sk-ticker-h: 40px; }</style>

    <div
        x-data="{
            index: 0,
            total: {{ count($ticker_items) }},
            paused: false,
            closed: false,
            init() {
                try { this.closed = sessionStorage.getItem(@js($ticker_key)) === '1' } catch (error) {}
                this.sync();
                if (this.total > 1 && ! window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    setInterval(() => { if (! this.paused) this.index = (this.index + 1) % this.total }, 5000);
                }
            },
            close() {
                this.closed = true;
                try { sessionStorage.setItem(@js($ticker_key), '1') } catch (error) {}
                this.sync();
            },
            sync() {
                document.documentElement.style.setProperty('--sk-ticker-h', this.closed ? '0px' : '40px');
            },
        }"
        x-show="! closed"
        @mouseenter="paused = true"
        @mouseleave="paused = false"
        @focusin="paused = true"
        @focusout="paused = false"
        class="sk-grad-ocean sticky top-0 z-[60] h-10 text-white"
        role="region"
        aria-label="{{ __('Pengumuman') }}"
        data-test="landing-ticker"
    >
        <div class="mx-auto grid h-full w-full max-w-6xl items-center ps-4 pe-11 text-[13px] sm:text-sm">
            @foreach ($ticker_items as $index => $item)
                @php $is_first = $index === 0; @endphp
                <p
                    class="col-start-1 row-start-1 flex min-w-0 items-center justify-center gap-2 transition-opacity duration-500 ease-in-out motion-reduce:transition-none"
                    :class="{ 'pointer-events-none': index !== {{ $index }} }"
                    :style="{ opacity: index === {{ $index }} ? 1 : 0 }"
                    :aria-hidden="index === {{ $index }} ? 'false' : 'true'"
                    @if (! $is_first) style="opacity: 0" aria-hidden="true" @endif
                >
                    <span class="truncate font-display font-extrabold">{{ $item['message'] }}</span>

                    @if ($item['link_url'] !== null)
                        <a
                            href="{{ $item['link_url'] }}"
                            @if (str_starts_with($item['link_url'], 'http')) target="_blank" rel="noopener" @endif
                            :tabindex="index === {{ $index }} ? 0 : -1"
                            @if (! $is_first) tabindex="-1" @endif
                            class="shrink-0 rounded-full bg-white/20 px-2.5 py-0.5 font-display font-black whitespace-nowrap text-white underline-offset-2 hover:bg-white/30 hover:underline"
                        >
                            {{ $item['link_label'] ?? __('Lihat') }}
                        </a>
                    @endif
                </p>
            @endforeach
        </div>

        <button
            type="button"
            @click="close()"
            class="absolute end-1 top-0 grid size-10 place-items-center rounded-full text-white/80 hover:text-white"
            data-sfx="back"
        >
            <span class="sr-only">{{ __('Tutup pengumuman') }}</span>
            <x-icons.app-icon name="x-mark" class="size-4" />
        </button>
    </div>
@endif
