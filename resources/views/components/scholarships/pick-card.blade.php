{{-- One scholarship card of the Beasiswa page (revisi 2026-12-04 malam). The round check on the right moves the
     card into "Pilihanku" (or back out): Alpine plays the "out" animation, then calls toggle() on the page component;
     the card pops in at its new place (sk-card-in) because the server marks it as just moved. Recommended cards get a
     gradient border and their match label (never a numeric score).
     Revisi 2026-12-05: the line under the name is the benefit/funding (Scholarship::benefitLine()), and hovering the
     name (desktop) or pressing and holding it (phone) opens a small preview without leaving the page.
     Props: scholarship (Scholarship model), selected, disabled (cap reached or closed), recommended (tier label or
     null), tier-variant, primary (bool, only in Pilihanku), just-moved. Slot: extra actions in the footer. --}}
@props([
    'scholarship',
    'selected' => false,
    'disabled' => false,
    'recommended' => null,
    'tierVariant' => 'sky',
    'primary' => false,
    'justMoved' => false,
])

@php
    $is_open = $scholarship->isOpen();
    $days = $scholarship->daysRemaining();
    $urgent = $is_open && $days !== null && $days <= 14;
    $benefit = $scholarship->benefitLine();
    $requirements = array_slice($scholarship->requirements(), 0, 5);
@endphp

<li
    wire:key="pick-{{ $selected ? 'mine' : ($recommended ? 'rec' : 'all') }}-{{ $scholarship->id }}"
    @class(['h-full', 'sk-card-in' => $justMoved])
    data-pick-card
    data-test="scholarship-card"
>
    <div @class([
        'h-full rounded-[24px]',
        'sk-grad-sunrise p-[2.5px] shadow-[0_5px_0_var(--color-brand-gold-edge)]' => $recommended !== null,
        'border-2 border-leaf/50 shadow-[0_5px_0_var(--color-leaf-soft)]' => $selected && $recommended === null,
        'border-2 border-brand-line shadow-[0_5px_0_var(--color-brand-line)]' => ! $selected && $recommended === null,
    ])>
        <article class="relative flex h-full flex-col gap-3 rounded-[22px] bg-white p-4">
            <div class="flex items-start gap-3">
                <div class="size-16 shrink-0 overflow-hidden rounded-2xl">
                    <x-scholarship.card-image :url="$scholarship->image_url" :muted="! $is_open" />
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-1.5">
                        @if ($recommended !== null)
                            <x-ui.pill :variant="$tierVariant" icon="sparkles" data-test="match-tier">{{ $recommended }}</x-ui.pill>
                        @endif
                        @if ($primary)
                            <span class="inline-flex items-center gap-1.5 font-display text-xs font-bold text-brand-orange"><span class="sk-mark" aria-hidden="true"></span>{{ __('Utama') }}</span>
                        @endif
                        @if (! $is_open)
                            <x-ui.pill variant="warning">{{ __('Ditutup') }}</x-ui.pill>
                        @elseif ($urgent)
                            <x-ui.pill variant="danger" icon="fire">{{ $days > 0 ? __(':days hari lagi', ['days' => $days]) : __('Tutup hari ini') }}</x-ui.pill>
                        @endif
                    </div>

                    <div
                        class="relative"
                        x-data="{ peek: false, timer: null, held: false }"
                        x-on:mouseenter="timer = setTimeout(() => peek = true, 350)"
                        x-on:mouseleave="clearTimeout(timer); peek = false"
                        x-on:touchstart.passive="held = false; timer = setTimeout(() => { peek = true; held = true }, 450)"
                        x-on:touchend="clearTimeout(timer)"
                        x-on:touchmove.passive="clearTimeout(timer)"
                        x-on:click.outside="peek = false"
                        x-on:keydown.escape.window="peek = false"
                    >
                        <h3 class="mt-1 font-display text-base leading-snug font-extrabold break-words text-brand-ink">
                            <a
                                href="{{ route('scholarships.show', $scholarship) }}"
                                wire:navigate
                                class="select-none hover:underline [-webkit-touch-callout:none]"
                                x-on:click="if (held) { $event.preventDefault(); held = false }"
                                x-on:contextmenu="if (held) $event.preventDefault()"
                            >{{ $scholarship->scholarship_name }}</a>
                        </h3>
                        <p class="flex items-center gap-1 truncate text-[0.8125rem] font-semibold text-leaf-ink" data-test="card-benefit">
                            @if ($benefit)
                                <x-icons.app-icon name="gift" class="size-3.5" /><span class="truncate">{{ $benefit }}</span>
                            @else
                                <span class="truncate font-normal text-zinc-500">{{ collect([$scholarship->level->label(), $scholarship->location])->filter()->implode(' · ') }}</span>
                            @endif
                        </p>

                        {{-- Preview: a short look at the scholarship without leaving the page. --}}
                        <div x-show="peek" x-cloak class="sk-pop-in absolute top-full left-0 z-30 mt-2 w-[min(18rem,80vw)] overflow-hidden rounded-[20px] border-2 border-brand-line bg-white text-start shadow-[0_6px_0_var(--color-brand-line),0_24px_50px_-20px_rgb(9_9_11/0.35)]" data-test="card-preview">
                            <div class="h-24 overflow-hidden">
                                <x-scholarship.card-image :url="$scholarship->image_url" :muted="! $is_open" />
                            </div>
                            <div class="p-3.5">
                                <p class="font-display text-sm leading-snug font-extrabold text-brand-ink">{{ $scholarship->scholarship_name }}</p>
                                @if ($benefit)
                                    <p class="mt-0.5 font-display text-sm font-bold text-leaf-ink">{{ $benefit }}</p>
                                @endif
                                <dl class="mt-2 grid grid-cols-3 gap-1.5 text-center">
                                    <div class="rounded-xl bg-brand-cream px-1.5 py-1"><dt class="text-[0.6875rem] text-zinc-500">{{ __('Jenjang') }}</dt><dd class="font-display text-xs font-extrabold text-brand-ink">{{ $scholarship->level->label() }}</dd></div>
                                    <div class="rounded-xl bg-brand-cream px-1.5 py-1"><dt class="text-[0.6875rem] text-zinc-500">{{ __('Cakupan') }}</dt><dd class="truncate font-display text-xs font-extrabold text-brand-ink">{{ $scholarship->scope?->isStudyDestination() ? $scholarship->scope->label() : '-' }}</dd></div>
                                    <div class="rounded-xl bg-brand-cream px-1.5 py-1"><dt class="text-[0.6875rem] text-zinc-500">{{ __('Sisa') }}</dt><dd class="num font-display text-xs font-extrabold text-brand-ink">{{ $days === null ? '-' : __(':d hari', ['d' => $days]) }}</dd></div>
                                </dl>
                                @if ($requirements !== [])
                                    <div class="mt-2 flex flex-wrap gap-1">
                                        @foreach ($requirements as $requirement)
                                            <span class="rounded-full bg-sky-soft px-2 py-0.5 font-display text-[0.6875rem] font-bold text-sky-ink">{{ $requirement->label() }}</span>
                                        @endforeach
                                    </div>
                                @endif
                                @foreach (array_slice($scholarship->keyBenefits(), 0, 2) as $key_benefit)
                                    <p class="mt-1.5 flex gap-1.5 text-xs text-zinc-700"><x-icons.app-icon name="check" class="mt-0.5 size-3.5 text-leaf" />{{ $key_benefit }}</p>
                                @endforeach
                                <a href="{{ route('scholarships.show', $scholarship) }}" wire:navigate class="mt-3 inline-flex items-center gap-1 font-display text-sm font-extrabold text-brand-teal-deep hover:underline">{{ __('Lihat detail') }}<x-icons.app-icon name="arrow-right" class="size-3.5" /></a>
                            </div>
                        </div>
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

            <div class="mt-auto flex items-center justify-between gap-2 border-t border-brand-line pt-3 text-xs">
                <p class="text-zinc-500">
                    {{ __('Tutup') }}
                    <span class="font-display font-bold text-brand-ink">{{ $scholarship->closing_date?->translatedFormat('d M Y') ?? __('belum ditentukan') }}</span>
                </p>

                {{ $slot }}
            </div>
        </article>
    </div>
</li>
