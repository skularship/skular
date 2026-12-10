{{-- One scholarship card of the Beasiswa page (revisi 2026-12-04 malam). The round check on the right moves the
     card into "Pilihanku" (or back out): Alpine plays the "out" animation, then calls toggle() on the page component;
     the card pops in at its new place (sk-card-in) because the server marks it as just moved. Recommended cards get a
     gradient border and their match label (never a numeric score).
     Revisi 2026-12-05: the line under the name is the benefit/funding (Scholarship::benefitLine()), and hovering the
     name (desktop) or pressing and holding it (phone) opens a small preview without leaving the page.
     Revisi 2026-12-06: the preview is the card itself growing into a bigger card with more info (fx.js skPeek,
     teleported to <body> so nothing clips it) when the pointer rests on the name OR the logo, and shrinking back
     when it leaves. Scholarships with the same name show as one card with a badge per jenjang (variants).
     Props: scholarship (Scholarship model), selected, disabled (cap reached or not selectable), recommended (tier label or
     null), tier-variant, primary (bool, only in Pilihanku), just-moved, variants (same-name scholarships, other
     jenjang, each with its own detail link and check). Slot: extra actions in the footer. --}}
@props([
    'scholarship',
    'selected' => false,
    'disabled' => false,
    'recommended' => null,
    'tierVariant' => 'sky',
    'primary' => false,
    'justMoved' => false,
    'variants' => [],
    'selectedIds' => [],
])

@php
    $is_open = $scholarship->isOpen();
    // Keputusan Farhan 2026-12-09: only "Sedang buka" is bright; "Belum dibuka" and "Belum ada kabar" are greyed.
    $is_lit = $scholarship->windowState()['state'] === 'open';
    $days = $scholarship->daysRemaining();
    $urgent = $is_open && $days !== null && $days <= 14;
    $benefit = $scholarship->benefitLine();
    $requirements = array_slice($scholarship->requirements(), 0, 6);
    $variants = collect($variants)->reject(fn ($variant): bool => $variant->id === $scholarship->id)->sortBy(fn ($variant): string => $variant->level->value)->values();
@endphp

<li
    wire:key="pick-{{ $selected ? 'mine' : ($recommended ? 'rec' : 'all') }}-{{ $scholarship->id }}"
    @class(['h-full min-w-0', 'sk-card-in' => $justMoved])
    data-pick-card
    data-test="scholarship-card"
>
    <div @class([
        'h-full rounded-[24px]',
        'sk-grad-sunrise p-[2.5px] shadow-[0_5px_0_var(--color-brand-gold-edge)]' => $recommended !== null,
        'border-2 border-leaf/50 shadow-[0_5px_0_var(--color-leaf-soft)]' => $selected && $recommended === null,
        'border-2 border-brand-line shadow-[0_5px_0_var(--color-brand-line)]' => ! $selected && $recommended === null,
    ])>
        <article class="relative flex h-full flex-col gap-3 rounded-[22px] bg-white p-4" data-peek-card x-data="skPeek()" x-on:keydown.escape.window="hide()">
            <div class="flex items-start gap-3">
                <div
                    class="size-16 shrink-0 cursor-zoom-in overflow-hidden rounded-2xl"
                    x-on:pointerenter="enter($event)"
                    x-on:touchstart.passive="press($event)"
                    x-on:touchend="cancelPress()" x-on:touchcancel="cancelPress()" x-on:contextmenu="if (held || ! matchMedia('(pointer: fine)').matches) $event.preventDefault()"
                    x-on:touchmove.passive="movePress($event)"
                    data-test="card-logo"
                >
                    <x-scholarship.card-image :url="$scholarship->image_url" :logo="$scholarship->logo_url" :alt="$scholarship->scholarship_name" :muted="! $is_lit" />
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-1.5">
                        @if ($recommended !== null)
                            <x-ui.pill :variant="$tierVariant" icon="sparkles" class="sk-congrats-target" data-test="match-tier">{{ $recommended }}</x-ui.pill>
                        @endif
                        @if ($primary)
                            <span class="inline-flex items-center gap-1.5 font-display text-xs font-bold text-brand-orange"><span class="sk-mark" aria-hidden="true"></span>{{ __('Utama') }}</span>
                        @endif
                        @if ($scholarship->status === \App\Enums\ScholarshipStatus::Closed)
                            <x-ui.pill variant="warning">{{ __('Ditutup') }}</x-ui.pill>
                        @elseif ($urgent)
                            <x-ui.pill variant="danger" icon="fire">{{ $days > 0 ? __(':days hari lagi', ['days' => $days]) : __('Tutup hari ini') }}</x-ui.pill>
                        @endif
                    </div>

                    <div class="relative">
                        <h3 class="mt-1 font-display text-base leading-snug font-extrabold break-words text-brand-ink">
                            <a
                                href="{{ route('scholarships.show', $scholarship) }}"
                                wire:navigate
                                class="select-none hover:underline [-webkit-touch-callout:none]"
                                x-on:pointerenter="enter($event)"
                                x-on:touchstart.passive="press($event)"
                                x-on:touchend="cancelPress()" x-on:touchcancel="cancelPress()"
                                x-on:touchmove.passive="movePress($event)"
                                x-on:click="if (held) { $event.preventDefault(); held = false }"
                                x-on:contextmenu="if (held || ! matchMedia('(pointer: fine)').matches) $event.preventDefault()"
                            >{{ $scholarship->scholarship_name }}</a>
                        </h3>
                        <p class="flex items-center gap-1 truncate text-[0.8125rem] font-semibold text-leaf-ink" data-test="card-benefit">
                            @if ($benefit)
                                <x-icons.app-icon name="gift" class="size-3.5" /><span class="truncate">{{ $benefit }}</span>
                            @else
                                <span class="truncate font-normal text-zinc-500">{{ collect([$scholarship->level->label(), $scholarship->location])->filter()->implode(' · ') }}</span>
                            @endif
                        </p>

                        {{-- Jenjang badges: same-name scholarships live in one card (revisi 2026-12-06). --}}
                        @if ($variants->isNotEmpty())
                            <div class="mt-1.5 flex flex-wrap items-center gap-1" data-test="level-badges">
                                <span class="rounded-full bg-brand-teal px-2 py-0.5 font-display text-[0.6875rem] font-black text-white">{{ $scholarship->level->label() }}</span>
                                @foreach ($variants as $variant)
                                    <a href="{{ route('scholarships.show', $variant) }}" wire:navigate @class(['rounded-full px-2 py-0.5 font-display text-[0.6875rem] font-black transition', 'bg-leaf-soft text-leaf-ink ring-1 ring-leaf/40' => in_array($variant->id, $selectedIds, true), 'bg-sky-soft text-sky-ink hover:bg-brand-teal hover:text-white' => ! in_array($variant->id, $selectedIds, true)]) data-test="level-badge-{{ $variant->id }}">{{ $variant->level->label() }}</a>
                                @endforeach
                            </div>
                        @endif

                        {{-- Preview (revisi 2026-12-08): the card zooms out in place into a bigger twin, following the pointer (fx.js skPeek). --}}
                        <template x-teleport="body">
                            <div
                                x-show="open"
                                x-cloak
                                class="sk-peek overflow-hidden rounded-[26px] border-2 border-brand-line bg-white text-start shadow-[0_8px_0_var(--color-brand-line),0_30px_70px_-24px_rgb(9_9_11/0.45)]"
                                x-bind:style="style"
                                x-bind:data-peek-id="uid"
                                x-on:click.outside="hide()"
                                data-test="card-preview"
                            >
                                <div class="relative h-32 overflow-hidden">
                                    <x-scholarship.card-image :url="$scholarship->image_url" :logo="$scholarship->logo_url" :alt="$scholarship->scholarship_name" :muted="! $is_lit" />
                                    <span class="absolute inset-0 bg-brand-ink/35" aria-hidden="true"></span>
                                    <p class="absolute inset-x-4 bottom-2.5 font-display text-lg leading-snug font-black text-white">{{ $scholarship->scholarship_name }}</p>
                                </div>
                                <div class="p-4">
                                    @if (filled($scholarship->institution))
                                        <p class="text-xs text-zinc-500">{{ $scholarship->institution }}</p>
                                    @endif
                                    @if ($benefit)
                                        <p class="mt-1 inline-flex items-center gap-1.5 rounded-xl bg-leaf-soft px-2.5 py-1 font-display text-sm font-extrabold text-leaf-ink"><x-icons.app-icon name="gift" class="size-4" />{{ $benefit }}</p>
                                    @endif
                                    <dl class="mt-3 grid grid-cols-3 gap-1.5 text-center">
                                        <div class="rounded-xl bg-brand-cream px-1.5 py-1.5"><dt class="text-[0.6875rem] text-zinc-500">{{ __('Jenjang') }}</dt><dd class="font-display text-xs font-extrabold text-brand-ink">{{ collect([$scholarship, ...$variants])->map(fn ($item) => $item->level->label())->unique()->implode(' · ') }}</dd></div>
                                        <div class="rounded-xl bg-brand-cream px-1.5 py-1.5"><dt class="text-[0.6875rem] text-zinc-500">{{ __('Cakupan') }}</dt><dd class="truncate font-display text-xs font-extrabold text-brand-ink">{{ $scholarship->scope?->isStudyDestination() ? $scholarship->scope->label() : '-' }}</dd></div>
                                        <div class="rounded-xl bg-brand-cream px-1.5 py-1.5"><dt class="text-[0.6875rem] text-zinc-500">{{ __('Sisa') }}</dt><dd class="num font-display text-xs font-extrabold text-brand-ink">{{ $days === null ? '-' : __(':d hari', ['d' => $days]) }}</dd></div>
                                    </dl>
                                    <dl class="mt-1.5 grid grid-cols-2 gap-1.5 text-center">
                                        <div class="rounded-xl bg-brand-cream px-1.5 py-1.5"><dt class="text-[0.6875rem] text-zinc-500">{{ __('IPK minimum') }}</dt><dd class="num font-display text-xs font-extrabold text-brand-ink">{{ $scholarship->minimumGpa() === null ? __('Tidak ada') : number_format($scholarship->minimumGpa(), 2) }}</dd></div>
                                        <div class="rounded-xl bg-brand-cream px-1.5 py-1.5"><dt class="text-[0.6875rem] text-zinc-500">{{ __('Usia maksimal') }}</dt><dd class="num font-display text-xs font-extrabold text-brand-ink">{{ $scholarship->maximum_age === null ? __('Tidak ada') : __(':age th', ['age' => $scholarship->maximum_age]) }}</dd></div>
                                    </dl>
                                    @if ($requirements !== [])
                                        <p class="mt-3 font-display text-xs font-bold text-zinc-500">{{ __('Syarat utama') }}</p>
                                        <div class="mt-1 flex flex-wrap gap-1">
                                            @foreach ($requirements as $requirement)
                                                <span class="rounded-full bg-sky-soft px-2 py-0.5 font-display text-[0.6875rem] font-bold text-sky-ink">{{ $requirement->label() }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                    @foreach (array_slice($scholarship->keyBenefits(), 0, 3) as $key_benefit)
                                        <p class="mt-1.5 flex gap-1.5 text-xs text-zinc-700"><x-icons.app-icon name="check" class="mt-0.5 size-3.5 text-leaf" />{{ $key_benefit }}</p>
                                    @endforeach
                                    <div class="mt-3 flex items-center justify-between gap-2 border-t border-brand-line pt-3">
                                        <x-scholarships.window :scholarship="$scholarship" />
                                        <a href="{{ route('scholarships.show', $scholarship) }}" wire:navigate class="inline-flex items-center gap-1 font-display text-sm font-extrabold text-brand-teal-deep hover:underline">{{ __('Lihat detail') }}<x-icons.app-icon name="arrow-right" class="size-3.5" /></a>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <button
                    type="button"
                    @disabled($disabled && ! $selected)
                    x-data
                    x-on:click="$root.closest('[data-pick-card]').classList.add('sk-card-out'); setTimeout(() => $wire.toggle({{ $scholarship->id }}), 220)"
                    @class([
                        'grid size-11 shrink-0 place-items-center rounded-full transition disabled:cursor-not-allowed disabled:opacity-40',
                        'sk-grad-leaf text-white shadow-[0_4px_0_var(--color-leaf-ink)]' => $selected,
                        'border-2 border-brand-line bg-white text-zinc-400 shadow-[0_4px_0_var(--color-brand-line)] hover:border-leaf hover:text-leaf' => ! $selected,
                    ])
                    aria-pressed="{{ $selected ? 'true' : 'false' }}"
                    aria-label="{{ $selected ? __('Lepas :name dari Pilihanku', ['name' => $scholarship->scholarship_name]) : __('Masukkan :name ke Pilihanku', ['name' => $scholarship->scholarship_name]) }}"
                    data-sfx="none"
                    data-test="pick-{{ $scholarship->id }}"
                >
                    <x-icons.app-icon :name="$selected ? 'check' : 'plus'" variant="{{ $selected ? 'm' : 'o' }}" class="size-5" />
                </button>
            </div>

            <div class="mt-auto flex flex-wrap items-center justify-between gap-x-2 gap-y-1 border-t border-brand-line pt-3 text-xs">
                {{-- Keputusan Farhan 2026-12-08: the window (opens - closes), not only the closing date. --}}
                <x-scholarships.window :scholarship="$scholarship" />

                {{ $slot }}
            </div>
        </article>
    </div>
</li>
