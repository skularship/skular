{{-- Opening step: concise module context, estimated time, expected output, and quick jump straight to Praktik. --}}
@php
    $ai_evaluated = (bool) ($module->is_ai_evaluated ?? true);
    $mission_tiles = [
        ['icon' => 'flag', 'tone' => 'peach', 'title' => __('Target modul ini'), 'body' => filled($module->goal) ? $module->goal : __('Tujuan modul ini lagi disiapin tim.')],
        ['icon' => 'clock', 'tone' => 'teal', 'title' => __('Estimasi waktu'), 'body' => $module->duration ? __('Cuma sekitar :minutes menit, bisa dicicil santai.', ['minutes' => $module->duration]) : __('Atur sesuai ritme belajarmu sendiri.')],
        ['icon' => 'book-open-text', 'tone' => 'mint', 'title' => __('Gambaran singkat'), 'body' => filled($module->summary_material) ? \Illuminate\Support\Str::limit(strip_tags($module->summary_material), 180) : __('Poin materi udah disiapin langsung di halaman praktik.')],
    ];

    $flow_steps = [
        __('Langsung masuk Praktik: tonton video (kalau ada) dan intip contekan materi singkat.'),
        $ai_evaluated
            ? __('Kerjakan latihan dengan versimu sendiri, lalu dapetin feedback dari AI.')
            : __('Kerjakan latihan dengan versimu sendiri, jawabanmu auto tersimpan aman.'),
    ];

    if ($questions->isNotEmpty()) {
        $flow_steps[] = __('Jawab Quick Question singkat buat ngecek pemahamanmu.');
    }

    $flow_steps[] = __('Isi masukan singkat di Checkpoint buat lanjut ke modul berikutnya.');
@endphp

<div class="sk-rise flex flex-col gap-6">
    <div class="relative overflow-hidden rounded-4xl brand-gradient-warm p-6 text-brand-ink shadow-pop sm:p-8">
        <div class="pointer-events-none absolute -top-16 -right-10 size-48 rounded-full bg-white/30 blur-3xl" aria-hidden="true"></div>

        <div class="relative z-10 flex flex-col gap-3">
            <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-brand-ink/10 px-3 py-1 text-xs font-bold tracking-wide text-brand-ink uppercase">
                <x-icons.app-icon name="play" class="size-3.5" />
                {{ __('Pembukaan modul') }}
            </span>

            <h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl">{{ __('Cek konteks bentar, langsung gas praktik!') }}</h2>

            <p class="max-w-2xl text-sm leading-relaxed text-brand-ink/80">
                {{ __('Nggak perlu baca teori panjang di awal. Di modul ini kamu bisa langsung nyoba praktik sambil buka contekan materi kapan aja kamu butuh.') }}
            </p>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        @foreach ($mission_tiles as $tile)
            <x-ui.card class="flex items-start gap-4">
                <x-ui.icon-badge :icon="$tile['icon']" :tone="$tile['tone']" />
                <div class="min-w-0">
                    <p class="text-sm font-bold text-zinc-900">{{ $tile['title'] }}</p>
                    <p class="mt-1 text-sm text-zinc-600">{{ $tile['body'] }}</p>
                </div>
            </x-ui.card>
        @endforeach

        <x-ui.card class="flex items-start gap-4">
            <x-ui.icon-badge icon="clipboard-document-check" tone="amber" />
            <div class="min-w-0">
                <p class="text-sm font-bold text-zinc-900">{{ __('Output yang bakal kamu buat') }}</p>

                @if ($forms->isNotEmpty())
                    <ul class="mt-2 flex flex-col gap-1.5 text-sm text-zinc-600">
                        @foreach ($forms as $form)
                            <li class="inline-flex items-start gap-2">
                                <x-icons.app-icon name="check-circle" class="mt-0.5 size-4 shrink-0 text-emerald-500" />
                                <span>{{ $form->title }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-1 text-sm text-zinc-600">{{ __('Belum ada latihan tertulis di modul ini, cukup simak materinya aja.') }}</p>
                @endif
            </div>
        </x-ui.card>
    </div>

    <x-ui.card variant="teal" class="flex flex-col gap-3">
        <p class="flex items-center gap-2 text-sm font-bold text-zinc-900">
            <x-icons.app-icon name="bolt" class="size-4 text-brand-teal" />
            {{ __('Alur cepat di modul ini') }}
        </p>

        <ol class="grid gap-3 sm:grid-cols-2">
            @foreach ($flow_steps as $index => $step)
                <li class="flex items-start gap-3 rounded-2xl bg-white/70 px-3 py-2.5 text-sm text-zinc-700">
                    <span class="flex size-6 shrink-0 items-center justify-center rounded-full brand-gradient text-[0.6875rem] font-bold text-brand-ink">{{ $index + 1 }}</span>
                    <span>{{ $step }}</span>
                </li>
            @endforeach
        </ol>
    </x-ui.card>

    <div class="flex flex-wrap items-center gap-3 border-t border-brand-teal/10 pt-5">
        <x-actions.button
            type="button"
            size="lg"
            iconTrailing="arrow-right"
            wire:click="start"
            loading="module.open"
            data-test="start-module"
        >
            {{ __('Mulai Praktik') }}
        </x-actions.button>

        <x-actions.link-button :href="route('dashboard')" wire:navigate variant="outline">
            {{ __('Balik ke Beranda') }}
        </x-actions.link-button>
    </div>
</div>
