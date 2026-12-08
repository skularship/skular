{{-- The scholarship's own stages of one Daftar step (team or AI, shown the same). Data: own_steps. --}}
<ol class="mt-2 space-y-2">
    @foreach ($own_steps as $own)
        <li class="rounded-2xl border border-brand-line p-3">
            <p class="font-display text-sm font-extrabold text-brand-ink">{{ $own->title }}@if ($own->timing) <span class="font-sans text-xs font-normal text-zinc-500">· {{ $own->timing }}</span>@endif</p>
            @if ($own->body)
                <x-ui.more :text="$own->body" class="mt-0.5 text-sm text-zinc-700" />
            @endif
        </li>
    @endforeach
</ol>
