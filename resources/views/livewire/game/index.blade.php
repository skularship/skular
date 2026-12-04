{{-- "Game" (App\Livewire\Game\Index): the original quiz game "Benar atau Mitos?". Everything runs in Alpine:
     a round of shuffled statements, a timer bar (transform only), three hearts, combo streak, level every five
     correct answers, the reason after each answer, and the best round in localStorage (skular.game.best). A new
     best opens the full-screen celebration (resources/js/celebrate.js). Keys: B = Benar, M = Mitos, Enter = lanjut.
     Two modes: "Benar atau Mitos?" (tips) and "Kuis Beasiswa" (built from the scholarship data, only when there is
     enough); each keeps its own best round. --}}
<div
    class="mx-auto flex w-full max-w-2xl flex-col gap-5"
    x-data="{
        decks: { mitos: @js($statements), kuis: @js($quiz) },
        mode: 'mitos',
        get all() { return this.decks[this.mode] ?? [] },
        get bestKey() { return this.mode === 'kuis' ? 'skular.game.best.kuis' : 'skular.game.best' },
        seconds: {{ $seconds }},
        maxHearts: {{ $hearts }},
        roundSize: {{ $round_size }},
        phase: 'start',
        deck: [],
        index: 0,
        hearts: 0,
        score: 0,
        combo: 0,
        bestCombo: 0,
        correct: 0,
        left: 0,
        timer: null,
        verdict: null,
        best: Number(localStorage.getItem('skular.game.best') || 0),
        pick(mode) {
            this.mode = mode;
            this.best = Number(localStorage.getItem(this.bestKey) || 0);
            this.$sfx('select');
        },
        newBest: false,
        praise: ['Mantap!', 'Anjay, bener!', 'Gas terus!', 'Jago juga kamu!', 'Asek, tepat!', 'Bhap, kena!'],
        oops: ['Hampir!', 'Yah, meleset dikit.', 'Nggak apa, catat alasannya.', 'Santai, lanjut!'],
        line: '',
        get current() { return this.deck[this.index] ?? null },
        get level() { return 1 + Math.floor(this.correct / 5) },
        get limit() { return Math.max(5, this.seconds - (this.level - 1)) },
        start() {
            this.deck = [...this.all].sort(() => Math.random() - 0.5).slice(0, this.roundSize);
            this.index = 0; this.hearts = this.maxHearts; this.score = 0; this.combo = 0; this.bestCombo = 0;
            this.correct = 0; this.newBest = false; this.phase = 'play';
            this.$sfx('next');
            this.ask();
        },
        ask() {
            this.verdict = null;
            this.left = this.limit;
            clearInterval(this.timer);
            this.timer = setInterval(() => {
                this.left = Math.max(0, this.left - 0.1);
                if (this.left <= 0) { this.answer(null); }
            }, 100);
        },
        answer(choice) {
            if (this.verdict !== null || ! this.current) { return; }
            clearInterval(this.timer);
            const right = choice === this.current.answer;
            this.verdict = right ? 'right' : (choice === null ? 'late' : 'wrong');
            if (right) {
                this.combo++; this.correct++;
                this.bestCombo = Math.max(this.bestCombo, this.combo);
                this.score += 10 + Math.round(this.left) + Math.min(this.combo - 1, 5) * 5;
                this.line = this.praise[Math.floor(Math.random() * this.praise.length)];
                this.$sfx(this.combo >= 3 ? 'star' : 'check');
            } else {
                this.combo = 0; this.hearts--;
                this.line = choice === null ? 'Waktunya habis!' : this.oops[Math.floor(Math.random() * this.oops.length)];
                this.$sfx('uncheck');
            }
        },
        next() {
            if (this.hearts <= 0 || this.index + 1 >= this.deck.length) { this.finish(); return; }
            this.index++;
            this.$sfx('tap');
            this.ask();
        },
        finish() {
            clearInterval(this.timer);
            this.phase = 'end';
            if (this.score > this.best) {
                this.newBest = this.best > 0 || this.score > 0;
                this.best = this.score;
                localStorage.setItem(this.bestKey, String(this.score));
            }
            if (this.newBest && window.skularCelebrate) {
                window.skularCelebrate({ title: 'Rekor baru: ' + this.score + '!', lines: ['Kombo terpanjangmu ' + this.bestCombo + '. Jujur, keren banget.'], badge: 'trophy', cta: 'Main lagi nanti' });
            } else {
                this.$sfx('success');
            }
        },
        key(event) {
            if (this.phase !== 'play') { return; }
            const k = event.key.toLowerCase();
            if (this.verdict === null && k === 'b') { this.answer(true); }
            if (this.verdict === null && k === 'm') { this.answer(false); }
            if (this.verdict !== null && k === 'enter') { this.next(); }
        },
    }"
    x-on:keydown.window="key($event)"
    x-on:livewire:navigating.window="clearInterval(timer)"
    data-test="game-page"
>
    <x-ui.page-hero tone="tangerine" :title="__('Benar atau Mitos?')" :sub="__('Tebak fakta seputar beasiswa. Satu ronde cuma dua menit, alasannya langsung keluar.')" />

    {{-- Skular Arena (revisi 2026-12-06): the 3D battle game with Koin Skular and XP. --}}
    <a href="{{ route('game.arena') }}" class="sk-card group relative flex items-center gap-4 overflow-hidden bg-navy p-5 text-white" data-test="arena-card" data-sfx="next">
        <span class="sk-gacha-rays pointer-events-none absolute -end-16 -top-16 size-56 opacity-40" aria-hidden="true"></span>
        <span class="relative grid size-14 shrink-0 place-items-center rounded-2xl sk-grad-sunrise" aria-hidden="true">
            <x-icons.app-icon name="fire" variant="s" class="size-8 text-white" />
        </span>
        <span class="relative flex min-w-0 flex-1 flex-col">
            <span class="font-display text-xs font-black tracking-wide text-gold">{{ __('BARU · GAME 3D') }}</span>
            <span class="font-display text-lg font-black">{{ __('Skular Arena') }}</span>
            <span class="text-sm text-white/75">{{ __('Battle arena dengan hero orisinal, kuis beasiswa di tiap jeda. Menang dapat XP Skular, skin pakai Koin.') }}</span>
        </span>
        <x-icons.app-icon name="arrow-right" class="relative size-6 shrink-0 transition group-hover:translate-x-1" />
    </a>

    <section class="sk-card relative overflow-hidden border-2 border-brand-line bg-white p-5 sm:p-7" data-tour="game-board">
        {{-- Start --}}
        <div x-show="phase === 'start'" class="flex flex-col items-center gap-4 py-4 text-center" data-test="game-start">
            <span class="sk-float grid size-20 place-items-center rounded-3xl text-white sk-grad-dawn" aria-hidden="true">
                <x-icons.app-icon name="puzzle-piece" variant="s" class="size-10" />
            </span>
            @if ($quiz !== [])
                <div class="grid w-full max-w-md grid-cols-2 gap-2" role="radiogroup" aria-label="{{ __('Pilih mode') }}" data-test="game-modes">
                    @foreach ([['mitos', __('Benar atau Mitos?'), __('Tips persiapan')], ['kuis', __('Kuis Beasiswa'), __('Seberapa kenal kamu sama beasiswanya?')]] as [$mode_key, $mode_title, $mode_sub])
                        <button type="button" role="radio" x-on:click="pick('{{ $mode_key }}')" x-bind:aria-checked="mode === '{{ $mode_key }}'" data-sfx="none" data-test="game-mode-{{ $mode_key }}"
                            class="rounded-2xl border-2 p-3 text-left transition"
                            x-bind:class="mode === '{{ $mode_key }}' ? 'border-brand-teal bg-brand-teal-soft/60' : 'border-brand-line bg-white'">
                            <span class="block font-display text-sm font-black text-brand-ink">{{ $mode_title }}</span>
                            <span class="block text-xs text-zinc-500">{{ $mode_sub }}</span>
                            @if ($mode_key === 'kuis')
                                <span class="mt-1 inline-block rounded-full bg-tangerine-soft px-2 py-0.5 font-display text-[0.6875rem] font-black text-tangerine-ink">{{ __('Baru! Update otomatis') }}</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            @endif
            <p class="max-w-sm text-[0.9375rem] text-zinc-600">{{ __('Baca kalimatnya, lalu pilih Benar atau Mitos sebelum waktunya habis. Kamu punya tiga nyawa.') }}</p>
            <p class="font-display text-sm font-bold text-zinc-500" x-show="best > 0" x-cloak>{{ __('Rekor kamu:') }} <span class="num font-black text-brand-ink" x-text="best"></span></p>
            <x-actions.button type="button" x-on:click="start()" class="min-w-48 justify-center" data-sfx="none" data-test="game-play">{{ __('Main sekarang') }}</x-actions.button>
            <p class="text-xs text-zinc-400">{{ __('Tombol keyboard: B = Benar, M = Mitos, Enter = lanjut') }}</p>
        </div>

        {{-- Play --}}
        <div x-show="phase === 'play'" x-cloak class="flex flex-col gap-5" data-test="game-play-board">
            <div class="flex items-center justify-between gap-3 font-display text-sm font-extrabold">
                <span class="flex items-center gap-1" aria-label="{{ __('Nyawa') }}">
                    <template x-for="i in maxHearts" :key="i">
                        <x-icons.app-icon name="heart" variant="s" class="size-6 transition" x-bind:class="i <= hearts ? 'text-coral' : 'text-zinc-200'" />
                    </template>
                </span>
                <span class="sk-glass-pill rounded-full px-3 py-1 text-brand-ink">{{ __('Level') }} <span class="num" x-text="level"></span></span>
                <span class="text-brand-ink"><span class="num" x-text="score"></span> {{ __('poin') }}</span>
            </div>

            <div class="h-2.5 overflow-hidden rounded-full bg-brand-line" aria-hidden="true">
                <div class="h-full origin-left rounded-full sk-grad-leaf transition-transform duration-100 ease-linear" x-bind:style="'transform: scaleX(' + (left / limit) + ')'"></div>
            </div>

            <div class="flex min-h-40 flex-col justify-center gap-2 text-center">
                <p class="font-display text-xs font-bold text-zinc-400"><span class="num" x-text="index + 1"></span> / <span class="num" x-text="deck.length"></span></p>
                <p class="text-xl leading-snug font-semibold text-brand-ink sm:text-2xl" x-text="current?.text" data-test="game-statement"></p>
                <p x-show="combo >= 2" x-cloak class="sk-pop-in font-display text-sm font-black text-tangerine-ink">{{ __('Kombo') }} <span class="num" x-text="combo"></span>x</p>
            </div>

            <div x-show="verdict === null" class="grid grid-cols-2 gap-3">
                <button type="button" x-on:click="answer(true)" data-sfx="none" class="sk-btn-3d sk-btn--teal flex min-h-16 items-center justify-center rounded-2xl font-display text-lg font-black" data-test="game-true">{{ __('Benar') }}</button>
                <button type="button" x-on:click="answer(false)" data-sfx="none" class="sk-btn-3d sk-btn--danger flex min-h-16 items-center justify-center rounded-2xl font-display text-lg font-black" data-test="game-myth">{{ __('Mitos') }}</button>
            </div>

            <div x-show="verdict !== null" x-cloak class="sk-pop-in flex flex-col gap-3 rounded-2xl p-4" x-bind:class="verdict === 'right' ? 'bg-leaf-soft' : 'bg-coral-soft'">
                <p class="font-display text-lg font-black" x-bind:class="verdict === 'right' ? 'text-leaf-ink' : 'text-coral-ink'">
                    <span x-text="line"></span>
                    <span class="text-sm font-extrabold">· <span x-text="current?.answer ? 'Ini benar' : 'Ini mitos'"></span></span>
                </p>
                <p class="text-[0.9375rem] text-zinc-700" x-text="current?.why"></p>
                <x-actions.button type="button" x-on:click="next()" class="justify-center" data-sfx="none" data-test="game-next">{{ __('Lanjut') }}</x-actions.button>
            </div>
        </div>

        {{-- End --}}
        <div x-show="phase === 'end'" x-cloak class="flex flex-col items-center gap-3 py-4 text-center" data-test="game-end">
            <p class="font-display text-sm font-extrabold text-zinc-500" x-text="hearts > 0 ? 'Ronde selesai!' : 'Nyawamu habis!'"></p>
            <p class="num font-display text-6xl font-black text-brand-ink" x-text="score"></p>
            <p class="text-[0.9375rem] text-zinc-600">
                <span class="num" x-text="correct"></span> {{ __('benar dari') }} <span class="num" x-text="index + 1"></span> {{ __('kalimat') }} ·
                {{ __('kombo terpanjang') }} <span class="num" x-text="bestCombo"></span>
            </p>
            <p class="font-display text-sm font-bold text-zinc-500">{{ __('Rekor kamu:') }} <span class="num font-black text-brand-ink" x-text="best"></span></p>
            <div class="mt-2 flex flex-wrap justify-center gap-2">
                <x-actions.button type="button" x-on:click="start()" data-sfx="none" data-test="game-again">{{ __('Main lagi') }}</x-actions.button>
                <x-actions.link-button :href="route('practice.index')" variant="outline" wire:navigate>{{ __('Latihan lain') }}</x-actions.link-button>
            </div>
        </div>
    </section>

    <p class="text-center text-xs text-zinc-400">{{ __('Ini game latihan santai. Syarat tiap beasiswa bisa berbeda, selalu cek situs resminya.') }}</p>

    <livewire:onboarding.product-tour tour="game" />
</div>
