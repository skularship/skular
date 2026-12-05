{{-- Toko: sneak peek scene of one Pro feature (revisi 2026-12-05), played when its card is hovered or tapped. Same CSS
     scene engine as the Game gallery (.sk-gp, app.css). Sample content only: never a real mentee's data, key, or score.
     Variable: $scene (tracker | video-live | tryout-ielts | tes-iq). --}}
@switch($scene)
    @case('tracker')
        <div class="sk-gp size-full sk-grad-mist">
            <div class="sk-gp__card absolute inset-x-[10%] top-[12%] rounded-2xl bg-white p-3 shadow-lg">
                <p class="font-display text-[11px] font-black text-brand-teal-deep">{{ __('Checklist berkas · Beasiswa S2') }}</p>
                @foreach ([__('Ijazah dan transkrip'), __('Sertifikat bahasa'), __('Surat rekomendasi')] as $i => $item)
                    <div class="sk-gp__opt mt-1.5 flex items-center gap-2 rounded-lg bg-zinc-50 px-2 py-1 text-[11px] font-semibold text-zinc-700" style="--i: {{ $i }}">
                        <span class="relative grid size-4 place-items-center rounded-full border-2 border-brand-teal/40">
                            <span class="sk-gp__check absolute inset-0 grid place-items-center rounded-full bg-leaf text-white" style="animation-delay: {{ $i * 0.35 }}s"><x-icons.app-icon name="check" class="size-2.5" /></span>
                        </span>
                        {{ $item }}
                    </div>
                @endforeach
            </div>
            <span class="sk-gp__combo absolute end-[8%] bottom-[10%] inline-flex items-center gap-1 rounded-full bg-brand-orange px-2.5 py-1 font-display text-[11px] font-black text-white shadow-md">
                <x-icons.app-icon name="bell-alert" class="size-3.5" />{{ __('Pengingat H-3 terkirim') }}
            </span>
        </div>
        @break

    @case('video-live')
        <div class="sk-gp size-full bg-navy">
            <span class="absolute start-3 top-3 inline-flex items-center gap-1.5 rounded-full bg-coral px-2.5 py-1 font-display text-[11px] font-black text-white">
                <span class="sk-gp__heart size-2 rounded-full bg-white"></span>{{ __('LIVE') }}
            </span>
            <div class="sk-gp__card absolute inset-x-[16%] top-[20%] bottom-[26%] grid place-items-center rounded-2xl bg-white/10 ring-1 ring-white/20">
                <span class="grid size-12 place-items-center rounded-full bg-white/90 text-navy shadow-lg"><x-icons.app-icon name="play" variant="s" class="size-6" /></span>
            </div>
            @foreach ([['start-[6%] bottom-[30%]', 'sk-grad-sunrise'], ['end-[6%] top-[22%]', 'sk-grad-ocean'], ['end-[10%] bottom-[28%]', 'sk-grad-leaf']] as $i => [$where, $tone])
                <span class="sk-gp__float absolute {{ $where }} size-8 rounded-full border-2 border-white/80 {{ $tone }}" style="--i: {{ $i }}"></span>
            @endforeach
            <span class="absolute inset-x-[16%] bottom-[14%] block h-1.5 overflow-hidden rounded-full bg-white/20"><span class="sk-gp__timer block h-full rounded-full bg-gold" style="animation-direction: reverse; animation-duration: 6s"></span></span>
        </div>
        @break

    @case('tryout-ielts')
        <div class="sk-gp size-full sk-grad-ocean">
            <div class="sk-gp__card absolute inset-x-[10%] top-[10%] rounded-2xl bg-white p-3 shadow-lg">
                <p class="font-display text-[11px] font-black text-zinc-500">{{ __('Reading · Soal 7') }}</p>
                @foreach (['A' => false, 'B' => true, 'C' => false] as $letter => $right)
                    <div @class(['sk-gp__opt mt-1.5 flex items-center gap-2 rounded-lg border px-2 py-1 text-[11px] font-semibold', 'sk-gp__opt--right border-leaf bg-leaf-soft text-leaf-ink' => $right, 'border-zinc-200 text-zinc-600' => ! $right]) style="--i: {{ $loop->index }}">
                        <span class="font-display font-black">{{ $letter }}</span><span class="block h-1.5 flex-1 rounded-full bg-current opacity-20"></span>
                    </div>
                @endforeach
                <p class="sk-gp__combo mt-2 rounded-lg bg-honey-soft px-2 py-1 text-[11px] font-semibold text-honey-ink">{{ __('Pembahasan: jawabannya ada di paragraf 3, kalimat kedua.') }}</p>
            </div>
            <span class="sk-gp__float absolute end-[6%] bottom-[8%] rounded-xl bg-white px-2.5 py-1 font-display text-[11px] font-black text-brand-teal-deep shadow-md" style="--i: 1">{{ __('Mentor AI siap bantu') }}</span>
        </div>
        @break

    @default
        <div class="sk-gp size-full sk-grad-dawn">
            <div class="sk-gp__card absolute inset-x-[10%] top-[12%] rounded-2xl bg-white p-3 shadow-lg">
                <p class="font-display text-[11px] font-black text-zinc-500">{{ __('Hasil per subtes (contoh)') }}</p>
                @foreach ([__('Verbal') => 0.78, __('Numerik') => 0.6, __('Logika') => 0.86, __('Spasial') => 0.52] as $label => $fill)
                    <div class="mt-1.5 flex items-center gap-2 text-[11px] font-semibold text-zinc-600">
                        <span class="w-14 shrink-0">{{ $label }}</span>
                        <span class="block h-2 flex-1 overflow-hidden rounded-full bg-zinc-100"><span class="sk-gp__bar block h-full rounded-full sk-grad-leaf" style="--fill: {{ $fill }}; --i: {{ $loop->index }}"></span></span>
                    </div>
                @endforeach
            </div>
            <span class="sk-gp__combo absolute end-[8%] bottom-[10%] rounded-full bg-white px-2.5 py-1 font-display text-[11px] font-black text-leaf-ink shadow-md">{{ __('Kategori + pembahasan') }}</span>
        </div>
@endswitch
