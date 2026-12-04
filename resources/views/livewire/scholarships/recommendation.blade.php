{{--
    Recommendation page after profiling, ESTAFET style: a sky hero with the "x/5 jalur" badge, then one wide
    card per match (select checkbox, small image, match label (never the numeric score), up to 4 reason chips,
    deadline, "Jadikan utama" and a "Situs resmi" link). The whole card title opens the detail page.
    The 5-scholarship cap is enforced server-side. Matches are paginated (6 per page); selections persist
    across pages in $wire.selected. Cards pop in one by one and, only right after profiling (one-time
    sessionStorage flag set by the wizard), a light confetti rain without sound.
--}}
<div
    class="relative mx-auto flex w-full max-w-6xl flex-col gap-6"
    x-data="{
        celebrate: false,
        init() {
            try {
                this.celebrate = window.sessionStorage.getItem('skular.profiling.celebrate') === '1';
                window.sessionStorage.removeItem('skular.profiling.celebrate');
            } catch (error) {
                this.celebrate = false;
            }
        },
    }"
>
        <template x-if="celebrate">
            <x-ui.confetti />
        </template>

        <x-scholarships.tabs active="recommendation" />

        <x-ui.page-hero
            tone="sky"
            :eyebrow="__('Pilih beasiswa')"
            :title="__('Beasiswa yang cocok untukmu')"
            :sub="__('Dicocokin dari Profil Diri, IPK, usia, dan target studimu. Pilih sampai :count, satu persiapan untuk semuanya.', ['count' => $max_selections])"
        >
            <x-slot:decor>
                <span class="absolute -top-10 right-10 size-28 rounded-full bg-sky/25"></span>
                <span class="absolute top-6 -right-8 size-24 rounded-full bg-gold/50"></span>
            </x-slot:decor>

            <x-slot:actions>
                <span class="num inline-flex min-h-8 items-center rounded-full bg-white px-3 font-display text-sm font-extrabold text-ink" aria-live="polite">
                    <span x-text="($wire.selected ?? []).length">{{ count($selected) }}</span>/{{ $max_selections }}&nbsp;{{ __('jalur') }}
                </span>
                <x-actions.link-button :href="route('profiling')" wire:navigate variant="outline" icon="pencil-square" size="sm">
                    {{ __('Ubah Profil Diri') }}
                </x-actions.link-button>
            </x-slot:actions>
        </x-ui.page-hero>

        @error('selected')
            <x-feedback.callout variant="warning" :heading="__('Pilih beasiswa dulu')">
                {{ $message }}
            </x-feedback.callout>
        @enderror

        @if ($matches->isEmpty())
            <x-ui.empty-state
                icon="academic-cap"
                :title="__('Belum menemukan beasiswa yang cocok')"
                :description="__('Belum ada beasiswa aktif yang sesuai dengan jenjang dan preferensi lokasimu. Coba perbarui profilmu atau kembali lagi setelah periode pendaftaran berikutnya dibuka.')"
                :action-label="__('Perbarui profil')"
                :action-url="route('profiling')"
                action-icon="pencil-square"
                :secondary-action-label="__('Kembali ke dashboard')"
                :secondary-action-url="route('dashboard')"
                data-test="recommendation-empty"
            />
        @else
            {{-- Selection state lives in $wire.selected so highlights and the counter react instantly;
                 confirmSelection() re-validates everything on the server. --}}
            <ul
                class="flex flex-col gap-3"
                x-data="{ max: {{ $max_selections }}, isSelected(id) { return ($wire.selected ?? []).map(Number).includes(id) }, isFull() { return ($wire.selected ?? []).length >= this.max } }"
                data-test="recommendation-grid"
                data-tour="list"
            >
                @foreach ($matches as $match)
                    @php
                        $scholarship = $match->scholarship;
                        $is_primary = $primary === $scholarship->id;
                        $tier_variant = match ($match->tier->getColor()) {
                            'success' => 'leaf',
                            'warning' => 'honey',
                            default => 'sky',
                        };
                        $urgent = $scholarship->is_open && $scholarship->days_remaining !== null && $scholarship->days_remaining <= 14;
                        $checkbox_id = 'pilih-beasiswa-'.$scholarship->id;
                        $reason_chips = array_slice([...$match->passedReasons(), ...$match->warnings()], 0, 4);
                        $closing = $scholarship->closing_date !== null ? \Carbon\CarbonImmutable::parse($scholarship->closing_date)->locale('id') : null;
                    @endphp

                    <li wire:key="recommendation-{{ $scholarship->id }}" class="sk-pop" style="animation-delay: {{ $loop->index * 70 }}ms">
                        <article
                            class="group relative overflow-hidden rounded-[24px] border-2 border-brand-line bg-white transition-colors focus-within:ring-2 focus-within:ring-navy/30"
                            x-bind:class="isSelected({{ $scholarship->id }}) && 'border-gold!'"
                            data-test="scholarship-card"
                        >
                            <div class="flex flex-col gap-4 p-4 sm:flex-row sm:items-start sm:p-5">
                                <div class="flex items-start gap-3 sm:contents">
                                    {{-- Select control: a real checkbox with a visible label, above the stretched title link. --}}
                                    <label
                                        for="{{ $checkbox_id }}"
                                        @class([
                                            'relative z-10 inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-xl border-2 border-brand-sand bg-white py-1.5 ps-2 pe-3 font-display text-xs font-bold text-ink sm:order-none',
                                            'cursor-pointer hover:border-gold' => $scholarship->is_open,
                                            'cursor-not-allowed text-zinc-500' => ! $scholarship->is_open,
                                        ])
                                        x-bind:class="isSelected({{ $scholarship->id }}) && 'border-gold! bg-gold!'"
                                    >
                                        <input
                                            id="{{ $checkbox_id }}"
                                            type="checkbox"
                                            wire:model="selected"
                                            value="{{ $scholarship->id }}"
                                            @disabled(! $scholarship->is_open)
                                            x-bind:disabled="{{ $scholarship->is_open ? 'false' : 'true' }} || (isFull() && ! isSelected({{ $scholarship->id }}))"
                                            class="size-4 rounded border-zinc-300 text-navy focus:ring-navy disabled:cursor-not-allowed disabled:opacity-50"
                                            aria-label="{{ __('Pilih :name', ['name' => $scholarship->scholarship_name]) }}"
                                            data-sfx="select"
                                        >
                                        <span aria-hidden="true">
                                            @if ($scholarship->is_open)
                                                <span x-text="isSelected({{ $scholarship->id }}) ? '{{ __('Dipilih') }}' : '{{ __('Pilih') }}'">{{ __('Pilih') }}</span>
                                            @else
                                                {{ __('Ditutup') }}
                                            @endif
                                        </span>
                                    </label>

                                    <div class="size-16 shrink-0 overflow-hidden rounded-2xl sm:size-20">
                                        <x-scholarship.card-image :url="$scholarship->image_url" :muted="! $scholarship->is_open" />
                                    </div>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-ui.pill :variant="$tier_variant" data-test="match-tier">{{ $match->tier->label() }}</x-ui.pill>
                                        @if ($is_primary)
                                            <span class="inline-flex items-center gap-1.5 font-display text-xs font-bold text-gold-deep"><span class="sk-mark" aria-hidden="true"></span>{{ __('Utama') }}</span>
                                        @endif
                                    </div>

                                    <h2 class="mt-2 font-display text-[1.1875rem] leading-snug font-extrabold break-words text-ink">
                                        <a href="{{ route('scholarships.show', $scholarship->id) }}" wire:navigate class="after:absolute after:inset-0 after:z-0 focus-visible:outline-hidden">
                                            {{ $scholarship->scholarship_name }}
                                            <span class="sr-only">{{ __(', lihat detail') }}</span>
                                        </a>
                                    </h2>
                                    <p class="mt-0.5 text-[0.8125rem] text-zinc-500">
                                        {{ collect([$scholarship->institution, $scholarship->level->label(), $scholarship->location])->filter()->implode(' · ') }}
                                    </p>
                                    <p class="mt-1 inline-flex items-center gap-1 font-display text-xs font-bold text-navy-light group-hover:underline" aria-hidden="true">
                                        {{ __('Lihat detail') }}
                                        <x-icons.app-icon name="arrow-right" class="size-3" />
                                    </p>

                                    @if ($reason_chips !== [])
                                        <ul class="mt-3 flex flex-wrap gap-1.5" aria-label="{{ __('Alasan kecocokan') }}">
                                            @foreach ($reason_chips as $reason)
                                                <li
                                                    title="{{ $reason->detail }}"
                                                    @class([
                                                        'inline-flex h-7 items-center gap-1 rounded-full px-2.5 font-display text-xs font-bold',
                                                        'bg-leaf-soft text-leaf-ink' => $reason->satisfied,
                                                        'bg-honey-soft text-honey-ink' => ! $reason->satisfied,
                                                    ])
                                                >
                                                    <x-icons.app-icon :name="$reason->satisfied ? 'check' : 'information-circle'" class="size-3.5" />
                                                    {{ $reason->label }}
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>

                                <div class="relative z-10 flex shrink-0 flex-wrap items-center gap-2 border-t border-brand-line pt-3 sm:w-44 sm:flex-col sm:items-stretch sm:border-t-0 sm:border-l sm:pt-0 sm:pl-4">
                                    <div class="me-auto sm:me-0">
                                        @if (! $scholarship->is_open)
                                            <p class="font-display text-sm font-bold text-red-600">{{ __('Pendaftaran ditutup') }}</p>
                                        @elseif ($closing)
                                            <p class="text-xs text-zinc-500">{{ __('Tutup') }}</p>
                                            <p class="num font-display text-sm font-bold text-ink">{{ $closing->translatedFormat('j M Y') }}</p>
                                            @if ($scholarship->days_remaining !== null)
                                                <p @class(['num text-xs', 'font-bold text-brand-orange' => $urgent, 'text-zinc-500' => ! $urgent])>
                                                    {{ __(':days hari lagi', ['days' => $scholarship->days_remaining]) }}
                                                </p>
                                            @endif
                                        @endif
                                    </div>

                                    @if ($scholarship->is_open)
                                        <button
                                            type="button"
                                            wire:click="makePrimary({{ $scholarship->id }})"
                                            @class([
                                                'inline-flex min-h-9 items-center justify-center gap-1.5 rounded-xl px-3 font-display text-xs font-bold transition focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-navy',
                                                'bg-gold-light text-gold-deep' => $is_primary,
                                                'border-2 border-brand-line bg-white text-ink hover:border-gold' => ! $is_primary,
                                            ])
                                            aria-pressed="{{ $is_primary ? 'true' : 'false' }}"
                                            aria-label="{{ $is_primary ? __(':name adalah beasiswa utama', ['name' => $scholarship->scholarship_name]) : __('Jadikan :name beasiswa utama', ['name' => $scholarship->scholarship_name]) }}"
                                            data-test="make-primary"
                                        >
                                            <x-icons.app-icon name="star" :variant="$is_primary ? 's' : 'o'" class="size-4" />
                                            {{ $is_primary ? __('Beasiswa utama') : __('Jadikan utama') }}
                                        </button>
                                    @endif

                                    @if (filled($scholarship->link))
                                        <a href="{{ $scholarship->link }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-9 items-center justify-center gap-1 rounded-xl px-3 font-display text-xs font-bold text-navy-light hover:text-navy">
                                            {{ __('Situs resmi') }}
                                            <x-icons.app-icon name="arrow-top-right-on-square" class="size-3.5" />
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>

            @if ($matches->hasPages())
                <div data-test="recommendation-pagination">
                    {{ $matches->links() }}
                </div>
            @endif

            {{-- Sit above the fixed mobile tab bar; `bottom-4` would hide the
                 save action behind it until the page is scrolled further. --}}
            <div class="sticky bottom-20 z-20 lg:bottom-4">
                <x-ui.card class="flex flex-col gap-4 rounded-[24px] border border-brand-line bg-white sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="font-display text-sm font-bold text-zinc-900" aria-live="polite">
                            <span x-text="($wire.selected ?? []).length">{{ count($selected) }}</span>
                            {{ __('dari :max beasiswa dipilih', ['max' => $max_selections]) }}
                        </p>
                        <p class="text-xs text-zinc-500">
                            {{ __('Tekan "Jadikan utama" untuk memilih beasiswa utama. Beasiswa utama tampil di Beranda dan bisa kamu ubah kapan saja.') }}
                        </p>
                    </div>

                    <x-actions.button
                        type="button"
                        iconTrailing="arrow-right"
                        wire:click="confirmSelection"
                        loading="scholarship.save"
                        data-test="confirm-selection"
                    >
                        {{ __('Simpan dan mulai belajar') }}
                    </x-actions.button>
                </x-ui.card>
            </div>
            <p class="text-center text-xs leading-relaxed text-zinc-500">{{ __('Skular adalah platform persiapan beasiswa dan tidak berafiliasi dengan penyelenggara beasiswa mana pun. Pendaftaran selalu dilakukan di situs resmi penyelenggaranya.') }}</p>
        @endif

    {{-- Onboarding coach marks for this page (opens once; replay from /panduan). --}}
    <livewire:onboarding.product-tour tour="recommendation" />
</div>
