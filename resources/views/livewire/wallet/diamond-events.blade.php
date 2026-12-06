{{-- Free Diamond event cards for one place (Wallet\DiamondEvents, revisi 2026-12-06 malam). Set by the team in
     Filament (Event Diamond gratis). Empty when no live event targets this place.
     Data: items (list of {event, claimed, full}), place, compact. --}}
<div>
    @if ($items->isNotEmpty())
        <div @class(['grid gap-2', 'mt-3' => $compact]) data-test="diamond-events-{{ $place }}">
            @foreach ($items as $item)
                @php($event = $item['event'])
                <div wire:key="diamond-event-{{ $place }}-{{ $event->id }}" @class([
                    'flex items-center gap-3 rounded-2xl border border-sky/30 bg-sky-soft/60',
                    'px-3 py-2' => $compact,
                    'px-4 py-3' => ! $compact,
                ])>
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-white shadow-sm">
                        <x-icons.diamond class="size-5" :glint="! $item['claimed']" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="font-display text-sm font-extrabold text-zinc-900">{{ $event->title }}</p>
                        @if ($event->body && ! $compact)
                            <p class="text-xs text-zinc-600">{{ $event->body }}</p>
                        @endif
                    </div>
                    @if ($item['claimed'])
                        <span class="shrink-0 rounded-full bg-white px-3 py-1 font-display text-xs font-extrabold text-leaf-ink">{{ __('Sudah diklaim') }}</span>
                    @else
                        <button type="button" wire:click="claim({{ $event->id }})" wire:loading.attr="disabled" data-sfx="none"
                            class="rounded-xl sk-btn-3d sk-btn--teal shrink-0 px-3 py-1.5 text-xs" data-test="diamond-event-claim-{{ $event->id }}">
                            {{ __('Klaim +:n', ['n' => $event->reward]) }}
                        </button>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
