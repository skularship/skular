{{-- One berkas of the read-only list on the scholarship info page (livewire/scholarships/show), used for the sure
     berkas and inside the folded "opsional / dugaan kami" list (keputusan Farhan 2026-12-08). Needs $document and
     $research_status from the parent. --}}
<li wire:key="doc-{{ $document['key'] }}" x-data="{ source: false, example: false, visual: false }" class="rounded-[18px] border-2 border-brand-line bg-white">
    <div class="flex items-start gap-3 p-3">
        <x-icons.app-icon name="document-text" class="mt-0.5 size-5 shrink-0 text-brand-teal" />
        <div class="min-w-0 flex-1">
            <p class="flex flex-wrap items-center gap-2 font-display text-[0.9375rem] font-extrabold text-brand-ink">
                <span>{{ $document['name'] }}</span>
                <span @class(['rounded-full px-2 py-0.5 text-[0.6875rem] font-extrabold', 'bg-coral-soft text-coral-ink' => $document['required'], 'bg-zinc-100 text-zinc-500' => ! $document['required']])>{{ $document['required'] ? __('Wajib') : __('Opsional') }}</span>
            </p>
            @if (filled($document['detail']))
                <p class="mt-0.5 text-sm text-zinc-600">{{ $document['detail'] }}</p>
            @endif
            <div class="mt-1.5 flex flex-wrap gap-1.5">
                @if ($document['visual'] ?? null)
                    <button type="button" x-on:click="visual = ! visual" data-sfx="select" class="inline-flex items-center gap-1 rounded-full bg-sky-soft px-2.5 py-0.5 font-display text-[0.6875rem] font-extrabold text-sky-ink" data-test="document-visual-toggle">
                        <x-icons.app-icon name="photo" class="size-3.5" />{{ __('Lihat contoh') }}
                    </button>
                @endif
                @if (filled($document['example']))
                    <button type="button" x-on:click="example = ! example" data-sfx="select" class="inline-flex items-center gap-1 rounded-full bg-honey-soft px-2.5 py-0.5 font-display text-[0.6875rem] font-extrabold text-honey-ink">
                        <x-icons.app-icon name="light-bulb" class="size-3.5" />{{ __('Contoh') }}
                    </button>
                @endif
                <button type="button" x-on:click="source = ! source" data-sfx="select" class="inline-flex items-center gap-1 rounded-full bg-zinc-100 px-2.5 py-0.5 font-display text-[0.6875rem] font-extrabold text-zinc-600 hover:text-brand-ink" data-test="check-source">
                    <x-icons.app-icon name="magnifying-glass" class="size-3.5" />{{ __('Cek sumber') }}
                </button>
            </div>
            @if ($document['visual'] ?? null)
                <figure x-cloak x-show="visual" x-transition.opacity class="mt-2 overflow-hidden rounded-xl border border-brand-line bg-zinc-50 p-2" data-test="document-visual">
                    <a href="{{ $document['visual']['image_url'] }}" target="_blank" rel="noopener">
                        <img src="{{ $document['visual']['image_url'] }}" alt="{{ $document['visual']['alt'] }}" loading="lazy" class="mx-auto max-h-72 w-auto rounded-lg">
                    </a>
                    <figcaption class="mt-1.5 text-xs text-zinc-600">
                        <span class="font-bold">{{ __('Contoh :title (fiktif)', ['title' => $document['visual']['title']]) }}.</span>
                        {{ $document['visual']['note'] }}
                    </figcaption>
                </figure>
            @endif
            <p x-cloak x-show="example" x-transition.opacity class="mt-2 rounded-xl bg-honey-soft/60 px-3 py-2 text-sm text-zinc-700">{{ $document['example'] }}</p>
            <p x-cloak x-show="source" x-transition.opacity class="mt-2 rounded-xl bg-zinc-50 px-3 py-2 text-xs text-zinc-600">
                @if (($document['verified'] ?? false) || $research_status === 'admin')
                    <span class="font-bold text-leaf-ink" data-test="document-verified">{{ __('Dicek tim Skular.') }}</span>
                @endif
                @if (filled($document['source_url']))
                    {{ __('Ketemu di sumber resmi penyelenggara.') }}
                    @if (filled($document['source_quote'] ?? null))
                        <span class="mt-1 block italic text-zinc-700" data-test="source-quote">"{{ $document['source_quote'] }}"</span>
                    @endif
                    <a href="{{ $document['source_url'] }}" target="_blank" rel="noopener noreferrer" class="font-bold text-brand-teal-deep underline">{{ __('Buka sumbernya') }}</a>
                @else
                    {{ __('Lazim diminta. Cek situs resminya.') }}
                @endif
            </p>
        </div>
    </div>
</li>
