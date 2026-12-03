{{-- Landing "Cara kerja" illustration: one mock screen per stage (0 Profil Diri, 1 Informasi Beasiswa,
     2 Step-by-step Daftar, 3 Beasiswa Saya). Illustration only, never user data; mentee-facing results are labels.
     Expects $index (0..3) and optional $compact (smaller card inside the phone/tablet list); reads $veryGood,
     $good, $moduleSteps and $scoreLabels from the landing page. --}}
@php
    $compact = $compact ?? false;
@endphp

<div @class([
    'sk-card w-full text-start',
    'p-4' => $compact,
    'max-w-md p-6' => ! $compact,
]) aria-hidden="true">
    @switch($index)
        @case(0)
            <div class="flex items-center justify-between gap-3">
                <p class="font-display text-sm font-extrabold">{{ __('Profil Diri') }}</p>
                <span class="num font-display text-xs font-bold text-zinc-500">3/8</span>
            </div>
            <div class="mt-3 h-2 overflow-hidden rounded-full bg-brand-cream-deep"><div class="h-full w-3/8 rounded-full bg-brand-gold"></div></div>
            <div class="mt-4 flex items-start gap-2.5">
                <span class="flex size-8 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white ring-1 ring-brand-line"><img src="/icon-192.png" alt="" width="192" height="192" class="size-7" loading="lazy" decoding="async" /></span>
                <p class="rounded-2xl rounded-tl-md bg-brand-cream px-3 py-2.5 text-sm">{{ __('Kamu sekarang di jenjang apa?') }}</p>
            </div>
            <div @class(['mt-3 grid gap-2', 'grid-cols-2' => $compact, 'grid-cols-1' => ! $compact])>
                @foreach (['SMA/SMK', 'S1', 'S2'] as $option)
                    <span @class([
                        'flex min-h-10 items-center rounded-2xl border-2 px-3 font-display text-sm font-bold',
                        'border-brand-gold bg-brand-amber-soft shadow-[0_3px_0_var(--color-brand-gold-edge)]' => $option === 'S1',
                        'border-brand-line bg-white text-zinc-600' => $option !== 'S1',
                        'hidden' => $compact && $option === 'S2',
                    ])>{{ $option }}</span>
                @endforeach
            </div>
            @break

        @case(1)
            <div class="flex items-center justify-between gap-3">
                <p class="font-display text-sm font-extrabold">{{ __('Rekomendasi') }}</p>
                <span class="rounded-full bg-brand-cream px-2.5 py-1 font-display text-xs font-bold text-zinc-600">{{ __('2 dari 5 dipilih') }}</span>
            </div>
            <ul class="mt-3 flex flex-col gap-2.5">
                @foreach ([[__('Beasiswa S2 luar negeri'), $veryGood, true], [__('Beasiswa prestasi S1'), $good, false]] as [$name, $tier, $open])
                    <li @class(['rounded-2xl border-2 border-brand-line bg-white p-3', 'hidden' => $compact && ! $open])>
                        <div class="flex items-start justify-between gap-3">
                            <p class="font-display text-sm leading-snug font-extrabold">{{ $name }}</p>
                            <span @class([
                                'shrink-0 rounded-full px-2.5 py-1 font-display text-xs font-bold',
                                'bg-brand-mint-soft text-emerald-800' => $open,
                                'bg-brand-teal-soft text-brand-teal-deep' => ! $open,
                            ])>{{ $tier }}</span>
                        </div>
                        @if ($open)
                            <p class="mt-2 font-display text-xs font-bold text-zinc-600">{{ __('Kenapa cocok') }}</p>
                            <p class="mt-1 flex gap-1.5 text-xs text-zinc-700">
                                <x-icons.app-icon name="check-circle" class="size-4 shrink-0 text-emerald-700" />
                                {{ __('IPK dan jenjangmu sesuai syarat') }}
                            </p>
                        @endif
                    </li>
                @endforeach
            </ul>
            @break

        @case(2)
            <p class="font-display text-sm font-extrabold">{{ __('Modul: Esai motivasi') }}</p>
            <ol @class(['mt-3 grid gap-1.5', 'grid-cols-2' => ! $compact])>
                @foreach ($moduleSteps as $step)
                    <li @class([
                        'flex items-center gap-2 rounded-xl px-2.5 py-1.5 font-display text-xs font-bold',
                        'bg-brand-teal-soft text-brand-teal-deep' => $step['state'] === 'done',
                        'bg-brand-gold text-brand-ink' => $step['state'] === 'current',
                        'bg-brand-cream text-zinc-500' => $step['state'] === 'locked',
                        'hidden' => $compact && $step['state'] === 'locked',
                    ])>
                        <x-icons.app-icon :name="match ($step['state']) { 'done' => 'check-circle', 'current' => 'pencil-square', default => 'lock-closed' }" class="size-4" />
                        {{ __($step['label']) }}
                    </li>
                @endforeach
            </ol>
            <p class="mt-4 font-display text-xs font-bold text-zinc-600">{{ __('Masukan untuk latihanmu') }}</p>
            <div class="mt-2 flex flex-wrap gap-1.5">
                @foreach ($scoreLabels as $item)
                    <span @class([
                        'rounded-full px-2.5 py-1 font-display text-xs font-bold',
                        'bg-brand-gold text-brand-ink' => $item['current'],
                        'bg-brand-cream text-zinc-500' => ! $item['current'],
                        'hidden' => $compact && ! $item['current'],
                    ])>{{ __($item['label']) }}</span>
                @endforeach
            </div>
            @foreach ($scoreLabels as $item)
                @if ($item['current'])
                    <p class="mt-2 text-xs leading-relaxed text-zinc-700">{{ __($item['hint']) }}</p>
                @endif
            @endforeach
            @break

        @default
            <p class="font-display text-sm font-extrabold">{{ __('Beasiswa Saya') }}</p>
            <ul class="mt-3 flex flex-col gap-2">
                @foreach ([[__('Beasiswa S2 luar negeri'), __('Sudah Submit'), 'bg-brand-amber-soft'], [__('Beasiswa prestasi S1'), __('Sedang disiapkan'), 'bg-brand-teal-soft']] as $row => [$name, $status, $tint])
                    <li @class(['flex items-center justify-between gap-3 rounded-2xl border-2 border-brand-line bg-white px-3 py-2.5', 'hidden' => $compact && $row > 0])>
                        <span class="font-display text-sm font-extrabold">{{ $name }}</span>
                        <span class="shrink-0 rounded-full px-2.5 py-1 font-display text-xs font-bold {{ $tint }}">{{ $status }}</span>
                    </li>
                @endforeach
            </ul>
            <p class="mt-3 flex items-center gap-1 font-display text-xs font-bold text-brand-teal-deep">
                {{ __('Situs resmi') }} <x-icons.app-icon name="arrow-top-right-on-square" class="size-3.5" />
            </p>
    @endswitch
</div>
