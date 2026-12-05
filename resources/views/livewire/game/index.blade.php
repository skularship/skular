{{-- "Game" (App\Livewire\Game\Index): the original quiz game "Benar atau Mitos?". Everything runs in Alpine:
     a round of shuffled statements, a timer bar (transform only), three hearts, combo streak, level every five
     correct answers, the reason after each answer, and the best round in localStorage (skular.game.best). A new
     best opens the full-screen celebration (resources/js/celebrate.js). Keys: B = Benar, M = Mitos, Enter = lanjut.
     Two modes: "Benar atau Mitos?" (tips) and "Kuis Beasiswa" (built from the scholarship data, only when there is
     enough); each keeps its own best round. Revisi 2026-12-07: the page opens as a gallery where every game (Skular
     Arena, Benar atau Mitos?, Kuis Beasiswa) has a looping preview in front; the board shows once a round starts.
     Revisi 2026-12-05: more game juice: 3-2-1 countdown, BENAR/MITOS stamp on the card, floating points, breaking
     heart, low-time pulse, level-up banner with burst, combo ring, and a result screen with stars and a rolling score
     (all CSS transform/opacity, off under prefers-reduced-motion). Revisi 2026-12-05 (lanjutkan ronde): a round in
     progress is kept in localStorage (skular.game.run, 24 jam) after each question, so a mentee who leaves suddenly
     sees "Ronde tadi masih terjeda" and can continue (the question that was on screen is skipped) or start new. --}}
<div
    class="mx-auto flex w-full max-w-4xl flex-col gap-5"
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
        lastChoice: null,
        countdown: 0,
        gained: 0,
        fx: 0,
        levelFx: 0,
        lostHeart: 0,
        shownScore: 0,
        stars: 0,
        reduce: window.matchMedia('(prefers-reduced-motion: reduce)').matches,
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
        saved: null,
        init() {
            try {
                const s = JSON.parse(localStorage.getItem('skular.game.run') || 'null');
                if (s && Array.isArray(s.deck) && s.deck.length && Date.now() - Number(s.saved_at || 0) < 86400000) { this.saved = s; }
                else { localStorage.removeItem('skular.game.run'); }
            } catch (e) { localStorage.removeItem('skular.game.run'); }
        },
        save() {
            if (this.phase !== 'play' || ! this.deck.length) { return; }
            try {
                localStorage.setItem('skular.game.run', JSON.stringify({
                    saved_at: Date.now(), mode: this.mode, deck: this.deck, index: this.index, hearts: this.hearts,
                    score: this.score, combo: this.combo, bestCombo: this.bestCombo, correct: this.correct,
                }));
            } catch (e) {}
        },
        dropSaved() {
            localStorage.removeItem('skular.game.run');
            this.saved = null;
        },
        resume() {
            const s = this.saved;
            if (! s) { return; }
            this.dropSaved();
            this.mode = s.mode === 'kuis' ? 'kuis' : 'mitos';
            this.best = Number(localStorage.getItem(this.bestKey) || 0);
            this.deck = s.deck; this.index = Number(s.index) || 0; this.hearts = Math.max(0, Number(s.hearts) || 0);
            this.score = Number(s.score) || 0; this.combo = Number(s.combo) || 0; this.bestCombo = Number(s.bestCombo) || 0;
            this.correct = Number(s.correct) || 0;
            this.newBest = false; this.phase = 'play'; this.lostHeart = 0; this.stars = 0; this.levelFx = 0; this.verdict = null;
            {{-- The question that was on screen when the round paused was already seen: go on with the next one. --}}
            if (this.hearts <= 0 || this.index + 1 >= this.deck.length) { this.finish(); return; }
            this.index++;
            this.go();
        },
        start() {
            this.dropSaved();
            this.deck = [...this.all].sort(() => Math.random() - 0.5).slice(0, this.roundSize);
            this.index = 0; this.hearts = this.maxHearts; this.score = 0; this.combo = 0; this.bestCombo = 0;
            this.correct = 0; this.newBest = false; this.phase = 'play'; this.lostHeart = 0; this.stars = 0; this.levelFx = 0;
            this.verdict = null;
            this.go();
        },
        go() {
            this.left = this.limit;
            clearInterval(this.timer);
            if (this.reduce) { this.$sfx('next'); this.ask(); return; }
            {{-- A short 3-2-1 so the first statement never catches the mentee off guard. --}}
            this.countdown = 3;
            this.$sfx('tap');
            this.timer = setInterval(() => {
                this.countdown--;
                if (this.countdown > 0) { this.$sfx('tap'); return; }
                clearInterval(this.timer);
                this.$sfx('next');
                this.ask();
            }, 550);
        },
        ask() {
            this.verdict = null;
            this.lastChoice = null;
            this.left = this.limit;
            clearInterval(this.timer);
            this.timer = setInterval(() => {
                this.left = Math.max(0, this.left - 0.1);
                if (this.left <= 0) { this.answer(null); }
            }, 100);
            this.save();
        },
        answer(choice) {
            if (this.verdict !== null || ! this.current) { return; }
            clearInterval(this.timer);
            this.lastChoice = choice;
            const right = choice === this.current.answer;
            this.verdict = right ? 'right' : (choice === null ? 'late' : 'wrong');
            this.fx++;
            if (right) {
                const levelBefore = this.level;
                this.combo++; this.correct++;
                this.bestCombo = Math.max(this.bestCombo, this.combo);
                this.gained = 10 + Math.round(this.left) + Math.min(this.combo - 1, 5) * 5;
                this.score += this.gained;
                if (this.level > levelBefore) {
                    this.levelFx++;
                    setTimeout(() => this.$sfx('unlock'), 260);
                    window.skularParticles?.burst?.({ count: 40, speed: 520, colors: ['--color-brand-amber', '--color-brand-teal-light', '--color-coral', '#fff'], shapes: ['diamond', 'rect'] });
                }
                this.line = this.praise[Math.floor(Math.random() * this.praise.length)];
                this.$sfx(this.combo >= 3 ? 'star' : 'check');
                if (this.combo >= 3) {
                    window.skularParticles?.burst?.({ count: 24, speed: 420, colors: ['--color-brand-amber', '--color-brand-orange', '--color-leaf'] });
                }
            } else {
                this.combo = 0; this.lostHeart = this.hearts; this.hearts--;
                this.line = choice === null ? 'Waktunya habis!' : this.oops[Math.floor(Math.random() * this.oops.length)];
                this.$sfx('uncheck');
            }
            this.save();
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
            this.dropSaved();
            const ratio = this.deck.length ? this.correct / this.deck.length : 0;
            this.stars = ratio >= 0.9 ? 3 : (ratio >= 0.6 ? 2 : (ratio > 0 ? 1 : 0));
            {{-- The final score rolls up from zero. --}}
            this.shownScore = this.reduce ? this.score : 0;
            if (! this.reduce) {
                const target = this.score;
                const begin = performance.now();
                const roll = (now) => {
                    const p = Math.min(1, (now - begin) / 900);
                    this.shownScore = Math.round(target * (1 - Math.pow(1 - p, 3)));
                    if (p < 1) { requestAnimationFrame(roll); }
                };
                requestAnimationFrame(roll);
            }
            // Revisi 2026-12-08: a finished round counts for the daily mission and gives a little EXP (capped on the server).
            window.dispatchEvent(new CustomEvent('skular:mission', { detail: 'game' }));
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
            if (this.phase !== 'play' || this.countdown > 0) { return; }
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
    {{-- Gallery (revisi 2026-12-07): every game has a looping preview in front, like a game launcher. Arena plays a
         recorded gameplay clip (muted, loops only while visible); the quiz games run small CSS scenes. --}}
    <div x-show="phase === 'start'" class="flex flex-col gap-4" data-test="game-start">
        <h1 class="font-display text-3xl font-black text-brand-ink">{{ __('Game') }}</h1>

        {{-- A round left halfway (closed tab, sudden exit) waits here, paused. --}}
        <template x-if="saved">
            <div class="sk-card flex flex-col gap-3 border-2 border-brand-amber/40 bg-honey-soft p-4 sm:flex-row sm:items-center sm:justify-between" data-test="game-resume">
                <div class="flex items-center gap-3">
                    <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-white text-brand-amber shadow-sm"><x-icons.app-icon name="pause" variant="s" class="size-6" /></span>
                    <div>
                        <p class="font-display text-base font-black text-brand-ink">{{ __('Ronde tadi masih terjeda') }}</p>
                        <p class="text-sm text-zinc-600">
                            <span x-text="saved.mode === 'kuis' ? @js(__('Kuis Beasiswa')) : @js(__('Benar atau Mitos?'))"></span>
                            · {{ __('soal') }} <span class="num" x-text="(Number(saved.index) + 1) + '/' + saved.deck.length"></span>
                            · {{ __('skor') }} <span class="num" x-text="saved.score"></span>
                            · <span class="num" x-text="saved.hearts"></span> {{ __('nyawa') }}
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-actions.button type="button" x-on:click="resume()" data-sfx="next" data-test="game-resume-continue">{{ __('Lanjutkan') }}</x-actions.button>
                    <x-actions.button type="button" variant="outline" x-on:click="dropSaved()" data-sfx="back" data-test="game-resume-new">{{ __('Mulai baru') }}</x-actions.button>
                </div>
            </div>
        </template>

        <div class="grid gap-4 sm:grid-cols-2">
            {{-- Skular Arena --}}
            <a href="{{ route('game.arena') }}" x-data x-tilt="3.5" class="sk-card group overflow-hidden border-2 border-brand-line bg-white sm:col-span-2" data-test="arena-card" data-sfx="next">
                <div class="sk-gp bg-navy" x-data="{ seen: false }" x-intersect:enter="seen = true; $refs.clip.play().catch(() => {})" x-intersect:leave="$refs.clip.pause()">
                    <video x-ref="clip" class="absolute inset-0 size-full object-cover" src="{{ asset('games/previews/arena.mp4') }}" poster="{{ asset('games/previews/arena.jpg') }}" muted loop playsinline preload="none" aria-hidden="true" data-test="arena-preview"></video>
                    <span class="pointer-events-none absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-navy/75 to-transparent" aria-hidden="true"></span>
                    <span class="absolute start-3 top-3 rounded-full bg-navy/70 px-2.5 py-1 font-display text-[11px] font-black text-gold backdrop-blur-xs">{{ __('BARU · GAME 3D') }}</span>
                    <span class="absolute start-3 bottom-3 inline-flex items-center gap-1.5 rounded-full bg-navy/75 px-2.5 py-1 font-display text-[11px] font-extrabold text-white/95 backdrop-blur-xs">{{ __('5v5 War · Wanara & Gardu') }}</span>
                    <span class="absolute end-3 top-3 grid size-8 place-items-center rounded-full bg-navy/70 text-white backdrop-blur-xs" aria-hidden="true"><x-icons.app-icon name="play" variant="s" class="size-4" /></span>
                </div>
                <div class="flex items-center gap-3 p-4">
                    <div class="min-w-0 flex-1">
                        <p class="font-display text-lg font-black text-brand-ink">{{ __('Skular Arena') }}</p>
                        <p class="text-sm text-zinc-500">{{ __('Battle arena 5 lawan 5 dengan hero orisinal. Menang dapat EXP Skular, skin pakai Diamond.') }}</p>
                    </div>
                    <span class="sk-btn-3d sk-btn--primary inline-flex h-10 shrink-0 items-center rounded-2xl px-5 font-display text-sm font-black">{{ __('Main') }}</span>
                </div>
            </a>

            {{-- Playable Skular Arcade Games: Skular Bird, Skular Run, Skular vs Zombie --}}
            @foreach ($arcade_games as $ag)
                @php
                    $ag_slug = $ag['slug'];
                    $ag_best = $personal_bests[$ag_slug] ?? 0;
                @endphp
                <a
                    href="{{ route($ag['route']) }}"
                    x-data
                    x-tilt="4"
                    class="sk-card group flex flex-col overflow-hidden border-2 border-brand-line bg-white"
                    data-test="arcade-card-{{ $ag_slug }}"
                    data-sfx="next"
                >
                    <div
                        class="sk-gp sk-coming-stage relative bg-navy"
                        x-data="{ active: true }"
                        x-intersect:enter="active = true"
                        x-intersect:leave="active = false"
                        x-bind:data-active="active ? '1' : '0'"
                        aria-hidden="true"
                    >
                        <img
                            src="{{ asset($ag['image']) }}"
                            alt=""
                            width="720"
                            height="405"
                            loading="lazy"
                            decoding="async"
                            class="sk-coming-bg absolute inset-0 size-full object-cover"
                        />
                        <span class="pointer-events-none absolute inset-0 bg-gradient-to-t from-brand-ink/75 via-brand-ink/10 to-brand-ink/25"></span>

                        @if ($ag_slug === 'skular-run')
                            <span class="sk-cg-speedline" style="--y: 24%; --d: 0.1s"></span>
                            <span class="sk-cg-speedline" style="--y: 56%; --d: 0.45s"></span>
                            <span class="sk-cg-coin absolute top-[46%] left-1/2 grid size-7 place-items-center rounded-full sk-grad-sunrise font-display text-xs font-black text-brand-ink shadow-md">◆</span>
                        @elseif ($ag_slug === 'skular-vs-zombie')
                            <span class="sk-cg-plasma absolute top-[54%] left-[18%] size-3.5 rounded-full bg-brand-amber shadow-[0_0_16px_var(--color-brand-amber)]"></span>
                            <span class="sk-cg-plasma absolute top-[36%] left-[18%] size-3.5 rounded-full bg-brand-teal-light shadow-[0_0_14px_var(--color-brand-teal-light)]" style="animation-delay: 0.75s"></span>
                        @else
                            <span class="sk-cg-coin absolute top-[44%] left-1/2 grid size-7 place-items-center rounded-full sk-grad-sunrise font-display text-xs font-black text-brand-ink shadow-md">★</span>
                        @endif

                        <span class="absolute start-3 top-3 inline-flex items-center gap-1 rounded-full bg-leaf/90 px-2.5 py-1 font-display text-[10px] font-black tracking-wide text-white shadow-xs">
                            {{ __('BARU · BISA MAIN') }}
                        </span>
                        <span class="absolute end-3 top-3 grid size-8 place-items-center rounded-full bg-navy/70 text-white backdrop-blur-xs">
                            <x-icons.app-icon name="play" variant="s" class="size-4" />
                        </span>
                        <span class="absolute start-3 bottom-3 rounded-lg bg-brand-ink/75 px-2 py-0.5 font-display text-[10px] font-black text-brand-amber backdrop-blur-xs">
                            {{ $ag_best > 0 ? __('Rekor: :score', ['score' => number_format($ag_best, 0, ',', '.')]) : __('💎 Diamond · Top 10') }}
                        </span>
                    </div>
                    <div class="flex flex-1 items-center gap-3 p-4">
                        <div class="min-w-0 flex-1">
                            <p class="font-display text-lg font-black text-brand-ink">{{ $ag['title'] }}</p>
                            <p class="mt-0.5 text-sm text-zinc-500">{{ $ag['tagline'] }}</p>
                        </div>
                        <span class="sk-btn-3d sk-btn--primary inline-flex h-10 shrink-0 items-center rounded-2xl px-4 font-display text-sm font-black">{{ __('Main') }}</span>
                    </div>
                </a>
            @endforeach

            {{-- Benar atau Mitos? --}}
            <button type="button" x-on:click="pick('mitos'); start()" data-sfx="none" data-test="game-play" class="sk-card group overflow-hidden border-2 border-brand-line bg-white text-left transition-transform duration-200 hover:-translate-y-1">
                <div class="sk-gp sk-grad-coral" aria-hidden="true">
                    <span class="sk-gp__float absolute start-[8%] top-[18%] grid size-10 place-items-center rounded-2xl bg-white/25 font-display text-lg font-black text-white" style="--i: 0">?</span>
                    <span class="sk-gp__float absolute end-[9%] bottom-[16%] grid size-9 place-items-center rounded-2xl bg-white/25 font-display font-black text-white" style="--i: 1">!</span>
                    <div class="absolute inset-x-0 top-3 flex items-center justify-between px-4">
                        <span class="flex gap-1">
                            @for ($h = 0; $h < 3; $h++)
                                <x-icons.app-icon name="heart" variant="s" @class(['sk-gp__heart size-4', 'text-white' => $h < 2, 'text-white/40' => $h === 2]) />
                            @endfor
                        </span>
                        <span class="rounded-full bg-white/30 px-2 py-0.5 font-display text-[11px] font-black text-white">{{ __('Level 2') }}</span>
                    </div>
                    <div class="sk-gp__card absolute inset-x-[14%] top-[24%] rounded-2xl bg-white p-3 shadow-lg">
                        <span class="block h-2 w-11/12 rounded-full bg-brand-line"></span>
                        <span class="mt-1.5 block h-2 w-8/12 rounded-full bg-brand-line"></span>
                        <span class="mt-1.5 block h-2 w-10/12 rounded-full bg-brand-line"></span>
                        <span class="mt-3 block h-1.5 overflow-hidden rounded-full bg-brand-line"><span class="sk-gp__timer block h-full rounded-full sk-grad-leaf"></span></span>
                        <span class="sk-gp__stamp sk-gp__stamp--true absolute end-3 -top-3 rounded-lg border-2 border-leaf bg-leaf-soft px-2 font-display text-sm font-black text-leaf-ink">{{ __('BENAR') }}</span>
                        <span class="sk-gp__stamp sk-gp__stamp--myth absolute end-3 -top-3 rounded-lg border-2 border-coral bg-coral-soft px-2 font-display text-sm font-black text-coral-ink">{{ __('MITOS') }}</span>
                    </div>
                    <div class="absolute inset-x-[14%] bottom-3 grid grid-cols-2 gap-2">
                        <span class="h-6 rounded-xl bg-white/90"></span>
                        <span class="h-6 rounded-xl bg-white/55"></span>
                    </div>
                </div>
                <div class="flex items-center gap-3 p-4">
                    <div class="min-w-0 flex-1">
                        <p class="font-display text-lg font-black text-brand-ink">{{ __('Benar atau Mitos?') }}</p>
                        <p class="text-sm text-zinc-500">{{ __('Tebak fakta seputar beasiswa, alasannya langsung keluar.') }}</p>
                        <p class="font-display text-xs font-bold text-zinc-500" x-show="Number(localStorage.getItem('skular.game.best') || 0) > 0" x-cloak>{{ __('Rekor:') }} <span class="num" x-text="localStorage.getItem('skular.game.best')"></span></p>
                    </div>
                    <span class="sk-btn-3d sk-btn--teal inline-flex h-10 shrink-0 items-center rounded-2xl px-5 font-display text-sm font-black">{{ __('Main') }}</span>
                </div>
            </button>

            {{-- Kuis Beasiswa --}}
            @if ($quiz !== [])
                <button type="button" x-on:click="pick('kuis'); start()" data-sfx="none" data-test="game-mode-kuis" class="sk-card group overflow-hidden border-2 border-brand-line bg-white text-left transition-transform duration-200 hover:-translate-y-1">
                    <div class="sk-gp sk-grad-ocean" aria-hidden="true">
                        <span class="sk-gp__float absolute end-[7%] top-[14%] grid size-10 place-items-center rounded-2xl bg-white/25 text-white" style="--i: 2"><x-icons.app-icon name="academic-cap" variant="s" class="size-6" /></span>
                        <div class="absolute inset-x-[10%] top-[12%] rounded-2xl bg-white/95 p-2.5 shadow">
                            <span class="block h-2 w-10/12 rounded-full bg-brand-line"></span>
                            <span class="mt-1.5 block h-2 w-6/12 rounded-full bg-brand-line"></span>
                        </div>
                        <div class="absolute inset-x-[10%] top-[42%] grid grid-cols-2 gap-1.5">
                            @foreach ([0, 1, 2, 3] as $opt)
                                <span @class(['sk-gp__opt relative flex h-7 items-center rounded-xl px-2', 'sk-gp__opt--right bg-leaf-soft ring-2 ring-leaf' => $opt === 2, 'bg-white/85' => $opt !== 2]) style="--i: {{ $opt }}">
                                    <span class="h-1.5 w-8/12 rounded-full bg-brand-line"></span>
                                    @if ($opt === 2)
                                        <span class="sk-gp__check absolute end-1.5 grid size-5 place-items-center rounded-full bg-leaf text-white"><x-icons.app-icon name="check" variant="m" class="size-3.5" /></span>
                                    @endif
                                </span>
                            @endforeach
                        </div>
                        <span class="sk-gp__combo absolute start-[10%] bottom-3 rounded-full bg-tangerine px-2.5 py-0.5 font-display text-xs font-black text-white">{{ __('Kombo 3x') }}</span>
                    </div>
                    <div class="flex items-center gap-3 p-4">
                        <div class="min-w-0 flex-1">
                            <p class="font-display text-lg font-black text-brand-ink">{{ __('Kuis Beasiswa') }} <span class="ms-1 rounded-full bg-tangerine-soft px-2 py-0.5 align-middle font-display text-[11px] font-black text-tangerine-ink">{{ __('Update otomatis') }}</span></p>
                            <p class="text-sm text-zinc-500">{{ __('Seberapa kenal kamu sama beasiswanya?') }}</p>
                        </div>
                        <span class="sk-btn-3d sk-btn--primary inline-flex h-10 shrink-0 items-center rounded-2xl px-5 font-display text-sm font-black">{{ __('Main') }}</span>
                    </div>
                </button>
            @endif
        </div>
        <p class="text-center text-xs text-zinc-400">{{ __('Tombol keyboard saat main: B = Benar, M = Mitos, Enter = lanjut') }}</p>

        {{-- Coming Soon Games Gallery + Dynamic Previews + Real Database Wishlist Voting --}}
        @if (! empty($upcoming))
            <section class="mt-4 flex flex-col gap-4" data-test="upcoming-games">
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <p class="font-display text-xs font-black tracking-wide text-brand-orange uppercase">{{ __('Segera Hadir · Vote Game Berikutnya') }}</p>
                        <h2 class="font-display text-2xl font-black text-brand-ink">{{ __('Game Skular yang Lagi Dirancang') }}</h2>
                        <p class="mt-0.5 text-sm text-zinc-600">{{ __('Klik Daftar Wishlist di game yang paling kamu tunggu. Yang paling banyak ditunggu bakal kita garap duluan!') }}</p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($upcoming as $item)
                        @php
                            $slug = $item['slug'];
                            $is_wished = in_array($slug, $wishlisted, true);
                            $wait_count = $wishlist_counts[$slug] ?? 0;
                        @endphp
                        <article
                            wire:key="upcoming-{{ $slug }}"
                            class="sk-card group relative flex flex-col overflow-hidden border-2 border-brand-line bg-white"
                            x-data
                            x-tilt="4"
                            data-test="upcoming-card-{{ $slug }}"
                        >
                            {{-- Dynamic 3D Gameplay Preview Stage (paused automatically when scrolled off-screen) --}}
                            <div
                                class="sk-gp sk-coming-stage relative bg-navy"
                                x-data="{ active: true }"
                                x-intersect:enter="active = true"
                                x-intersect:leave="active = false"
                                x-bind:data-active="active ? '1' : '0'"
                                aria-hidden="true"
                            >
                                <img
                                    src="{{ asset($item['image']) }}"
                                    alt=""
                                    width="720"
                                    height="405"
                                    loading="lazy"
                                    decoding="async"
                                    class="sk-coming-bg absolute inset-0 size-full object-cover"
                                />
                                <span class="pointer-events-none absolute inset-0 bg-gradient-to-t from-brand-ink/75 via-brand-ink/10 to-brand-ink/30"></span>

                                {{-- Live game-specific animated HUD / action teaser --}}
                                @switch($item['scene'])
                                    @case('gts')
                                        <span class="sk-cg-speedline" style="--y: 28%; --d: 0s"></span>
                                        <span class="sk-cg-speedline" style="--y: 62%; --d: 0.45s"></span>
                                        <span class="sk-cg-radar absolute end-3 bottom-3 grid size-11 place-items-center rounded-full border-2 border-brand-teal-light/70 bg-brand-ink/70">
                                            <span class="sk-cg-radar__sweep"></span>
                                            <span class="size-1.5 rounded-full bg-brand-amber"></span>
                                        </span>
                                        <span class="absolute start-3 bottom-3 rounded-lg bg-brand-ink/70 px-2 py-0.5 font-display text-[10px] font-black tracking-wide text-brand-amber backdrop-blur-xs">MISI KOTA · 128 KM/H</span>
                                        @break
                                    @case('shooting')
                                        <span class="sk-cg-crosshair absolute top-1/2 left-1/2 grid size-12 place-items-center rounded-full border-2 border-coral/90">
                                            <span class="size-2 rounded-full bg-brand-amber shadow-[0_0_12px_var(--color-brand-amber)]"></span>
                                        </span>
                                        <span class="sk-cg-hitmark absolute top-[34%] left-[48%] font-display text-xs font-black text-brand-amber">+100 HEADSHOT!</span>
                                        <span class="absolute start-3 bottom-3 rounded-lg bg-brand-ink/70 px-2 py-0.5 font-display text-[10px] font-black text-brand-teal-light">AMMO 24/30</span>
                                        @break
                                    @case('run')
                                        <span class="sk-cg-speedline" style="--y: 20%; --d: 0.1s"></span>
                                        <span class="sk-cg-speedline" style="--y: 50%; --d: 0.4s"></span>
                                        <span class="sk-cg-speedline" style="--y: 78%; --d: 0.7s"></span>
                                        <span class="sk-cg-coin absolute top-[46%] left-1/2 grid size-7 place-items-center rounded-full sk-grad-sunrise font-display text-xs font-black text-brand-ink shadow-md">◆</span>
                                        <span class="absolute start-3 bottom-3 rounded-lg bg-brand-ink/70 px-2 py-0.5 font-display text-[10px] font-black text-brand-amber">SPEED x2.4 · 1,420M</span>
                                        @break
                                    @case('zombie')
                                        <span class="sk-cg-plasma absolute top-[54%] left-[18%] size-3.5 rounded-full bg-brand-amber shadow-[0_0_16px_var(--color-brand-amber)]"></span>
                                        <span class="sk-cg-plasma absolute top-[36%] left-[18%] size-3.5 rounded-full bg-brand-teal-light shadow-[0_0_14px_var(--color-brand-teal-light)]" style="animation-delay: 0.75s"></span>
                                        <span class="absolute start-3 bottom-3 rounded-lg bg-coral/85 px-2 py-0.5 font-display text-[10px] font-black text-white">WAVE 5 · PERTAHANKAN!</span>
                                        @break
                                    @case('openworld')
                                        <span class="sk-cg-ping absolute top-[34%] left-[24%] rounded-full bg-white/95 px-2 py-0.5 font-display text-[9px] font-black text-brand-teal-deep shadow">Nadia · Online</span>
                                        <span class="sk-cg-ping absolute top-[52%] right-[16%] rounded-full bg-brand-amber px-2 py-0.5 font-display text-[9px] font-black text-brand-ink shadow" style="animation-delay: 0.9s">Party 4/4</span>
                                        <span class="absolute start-3 bottom-3 flex items-center gap-1.5 rounded-lg bg-brand-ink/70 px-2 py-0.5 font-display text-[10px] font-black text-leaf-soft"><span class="size-2 animate-pulse rounded-full bg-leaf"></span>CO-OP WORLD</span>
                                        @break
                                    @case('combat')
                                        <div class="absolute inset-x-3 top-10 flex items-center gap-2">
                                            <span class="h-2 flex-1 overflow-hidden rounded-full bg-white/25"><span class="sk-cg-hp-l block h-full origin-left rounded-full bg-brand-teal-light"></span></span>
                                            <span class="font-display text-[10px] font-black text-brand-amber">KO</span>
                                            <span class="h-2 flex-1 overflow-hidden rounded-full bg-white/25"><span class="sk-cg-hp-r block h-full origin-right rounded-full bg-coral"></span></span>
                                        </div>
                                        <span class="sk-cg-clash absolute top-1/2 left-1/2 size-14 rounded-full border-2 border-brand-amber/90"></span>
                                        <span class="absolute start-3 bottom-3 rounded-lg bg-brand-ink/75 px-2 py-0.5 font-display text-[10px] font-black text-brand-amber">12 HIT COMBO!</span>
                                        @break
                                    @case('skocer')
                                        <span class="sk-cg-ball absolute bottom-[28%] left-[18%] grid size-6 place-items-center rounded-full bg-white font-display text-[10px] shadow-[0_0_16px_var(--color-brand-amber)]">⚽</span>
                                        <span class="sk-cg-goal absolute top-[26%] right-[14%] rounded-lg bg-brand-amber px-2 py-0.5 font-display text-xs font-black text-brand-ink shadow">GOOOAL!</span>
                                        <span class="absolute start-3 bottom-3 rounded-lg bg-brand-ink/70 px-2 py-0.5 font-display text-[10px] font-black text-white">3v3 STREET</span>
                                        @break
                                @endswitch

                                {{-- Top badges --}}
                                <span class="absolute start-3 top-3 inline-flex items-center gap-1 rounded-full bg-brand-ink/75 px-2.5 py-1 font-display text-[10px] font-black tracking-wide text-brand-amber backdrop-blur-xs">
                                    <x-icons.app-icon name="clock" variant="s" class="size-3" /> {{ __('COMING SOON') }}
                                </span>
                                <span class="absolute end-3 top-3 rounded-full bg-white/90 px-2.5 py-0.5 font-display text-[10px] font-black text-brand-ink shadow-xs">
                                    {{ $item['genre'] }}
                                </span>
                            </div>

                            {{-- Card Body + Wishlist Action + Real Waitlist Counter --}}
                            <div class="sk-z-1 flex flex-1 flex-col justify-between gap-3 p-4">
                                <div>
                                    <h3 class="font-display text-lg leading-snug font-black text-brand-ink">{{ $item['title'] }}</h3>
                                    <p class="mt-1 text-sm leading-relaxed text-zinc-600">{{ $item['tagline'] }}</p>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-brand-line/70 pt-3">
                                    <p class="flex items-center gap-1.5 font-display text-xs font-extrabold text-zinc-600" data-test="wishlist-count-{{ $slug }}">
                                        <span class="inline-flex size-2 rounded-full {{ $wait_count > 0 ? 'bg-leaf animate-pulse' : 'bg-zinc-300' }}" aria-hidden="true"></span>
                                        <span class="num text-sm font-black text-brand-ink">{{ number_format($wait_count, 0, ',', '.') }}</span>
                                        {{ __('menunggu') }}
                                    </p>

                                    <button
                                        type="button"
                                        wire:click="toggleWishlist('{{ $slug }}')"
                                        wire:loading.attr="disabled"
                                        x-on:click="if (! {{ $is_wished ? 'true' : 'false' }}) { const r = $el.getBoundingClientRect(); window.skularParticles?.burst?.({ x: r.left + r.width / 2, y: r.top + r.height / 2, count: 18, speed: 300, life: 1.1, colors: ['--color-brand-amber', '--color-coral', '--color-leaf'], shapes: ['diamond', 'circle'] }); }"
                                        data-sfx="none"
                                        data-test="wishlist-btn-{{ $slug }}"
                                        @class([
                                            'sk-btn-3d inline-flex h-10 items-center gap-1.5 rounded-2xl px-4 font-display text-xs font-black transition',
                                            'sk-btn--teal' => $is_wished,
                                            'sk-btn--primary' => ! $is_wished,
                                        ])
                                    >
                                        <x-icons.app-icon :name="$is_wished ? 'check' : 'heart'" variant="s" class="size-4" />
                                        {{ $is_wished ? __('Di Wishlist') : __('Daftar Wishlist') }}
                                    </button>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <section
        x-show="phase !== 'start'"
        x-cloak
        class="sk-card relative mx-auto w-full max-w-2xl overflow-hidden border-2 border-brand-line bg-white p-5 sm:p-7"
        x-bind:class="{ 'sk-game-shake': verdict === 'wrong' || verdict === 'late' }"
        data-tour="game-board"
    >
        <button type="button" x-show="phase === 'end'" x-on:click="phase = 'start'" data-sfx="back" class="mb-3 inline-flex items-center gap-1 font-display text-sm font-bold text-zinc-500 hover:text-brand-ink">
            <x-icons.app-icon name="arrow-left" class="size-4" /> {{ __('Semua game') }}
        </button>
        {{-- Play --}}
        <div x-show="phase === 'play'" x-cloak class="flex flex-col gap-5" data-test="game-play-board">
            <div class="flex items-center justify-between gap-3 font-display text-sm font-extrabold">
                <span class="flex items-center gap-1" aria-label="{{ __('Nyawa') }}">
                    <template x-for="i in maxHearts" :key="i">
                        <span class="inline-grid">
                            <x-icons.app-icon name="heart" variant="s" class="size-6 transition-all duration-300" x-bind:class="[i <= hearts ? 'scale-100 text-coral' : 'scale-75 text-zinc-200', i === lostHeart && i > hearts ? 'sk-game-heart-break' : '']" />
                        </span>
                    </template>
                </span>
                <span class="sk-glass-pill rounded-full px-3 py-1 text-brand-ink">{{ __('Level') }} <span class="num" x-text="level"></span></span>
                <span class="text-brand-ink"><span class="num" x-text="score"></span> {{ __('poin') }}</span>
            </div>

            <div class="h-2.5 overflow-hidden rounded-full bg-brand-line" aria-hidden="true">
                <div class="h-full origin-left rounded-full transition-transform duration-100 ease-linear" x-bind:class="left / limit < 0.3 && verdict === null ? 'sk-grad-coral sk-game-timer-low' : 'sk-grad-leaf'" x-bind:style="'transform: scaleX(' + (left / limit) + ')'"></div>
            </div>

            <div class="relative">
            {{-- 3-2-1 before the first statement. --}}
            <div x-show="countdown > 0" x-cloak class="absolute inset-0 z-20 grid place-items-center rounded-2xl bg-white/90" aria-live="polite" data-test="game-countdown">
                <template x-for="n in [countdown]" :key="n">
                    <span class="sk-game-count num font-display text-7xl font-black text-brand-ink" x-text="n"></span>
                </template>
            </div>
            {{-- Stamp and floating points, re-mounted on every answer so the animation plays again. --}}
            <template x-for="k in (verdict !== null ? [fx] : [])" :key="'stamp' + k">
                <span
                    class="sk-game-stamp pointer-events-none absolute end-2 top-1 z-10 rounded-xl border-[3px] px-3 py-0.5 font-display text-lg font-black tracking-wide"
                    x-bind:class="current?.answer ? 'border-leaf bg-leaf-soft text-leaf-ink' : 'border-coral bg-coral-soft text-coral-ink'"
                    x-text="current?.answer ? @js(__('BENAR')) : @js(__('MITOS'))"
                    data-test="game-stamp"
                ></span>
            </template>
            <template x-for="k in (verdict === 'right' ? [fx] : [])" :key="'pts' + k">
                <span class="sk-game-float pointer-events-none absolute top-1/2 left-1/2 z-10 num font-display text-3xl font-black text-leaf-ink" x-text="'+' + gained"></span>
            </template>
            <template x-for="k in (levelFx > 0 ? [levelFx] : [])" :key="'lv' + k">
                <span class="sk-game-levelup pointer-events-none absolute top-2 left-1/2 z-20 rounded-full sk-grad-sunrise px-4 py-1.5 font-display text-base font-black whitespace-nowrap text-brand-ink shadow-lg" data-test="game-levelup">
                    {{ __('Level naik!') }} <span class="num" x-text="'Lv. ' + level"></span>
                </span>
            </template>
            <div
                class="flex min-h-40 flex-col justify-center gap-2 rounded-2xl p-3 text-center transition-transform"
                x-bind:class="{
                    'sk-game-combo-ring': combo >= 3 && verdict === null,
                    'sk-game-swipe-right': verdict !== null && lastChoice === true,
                    'sk-game-swipe-left': verdict !== null && lastChoice === false,
                    'sk-game-card-in': verdict === null,
                }"
            >
                <p class="font-display text-xs font-bold text-zinc-400"><span class="num" x-text="index + 1"></span> / <span class="num" x-text="deck.length"></span></p>
                <p class="text-xl leading-snug font-semibold text-brand-ink sm:text-2xl" x-text="current?.text" data-test="game-statement"></p>
                <p x-show="combo >= 2" x-cloak class="sk-pop-in font-display text-sm font-black text-tangerine-ink" x-bind:class="{ 'sk-combo-fire': combo >= 3 }">{{ __('Kombo') }} <span class="num" x-text="combo"></span>x</p>
            </div>
            </div>

            <div x-show="verdict === null" class="grid grid-cols-2 gap-3" x-bind:class="countdown > 0 && 'pointer-events-none opacity-60'">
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
            <div class="flex items-end gap-2" aria-label="{{ __('Bintang ronde') }}" data-test="game-stars">
                <template x-for="i in 3" :key="'star' + i + '-' + stars + '-' + score">
                    <x-icons.app-icon
                        name="star"
                        variant="s"
                        class="sk-game-star"
                        x-bind:class="[i <= stars ? 'text-brand-amber' : 'text-zinc-200', i === 2 ? 'size-14' : 'size-10']"
                        x-bind:style="'--star-delay: ' + (i * 160) + 'ms'"
                    />
                </template>
            </div>
            <p class="num font-display text-6xl font-black text-brand-ink" x-text="shownScore"></p>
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
