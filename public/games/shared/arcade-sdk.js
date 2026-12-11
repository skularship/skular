/**
 * Skular Arcade Shared SDK:
 * - Server-synced universal Diamond wallet, persistent inventory, weekly leaderboard, and fast quiz bank
 * - Zero-file Web Audio arcade synth SFX engine
 * - Reusable glossy Shop, Leaderboard, Quiz Revive / Overdrive, and Game Over UI modals
 * - Graphics level (revisi 2026-12-06, Farhan): "Ringan" by default on phones (1x pixels, no canvas glow),
 *   "Sedang" or "Tinggi" from the HUD button; stored per device (localStorage skular.arcade.gfx).
 */
window.SkularArcade = (function () {
    // Inside Skular (iframe): tell the parent page about the first tap so it can ask for full screen
    // (browsers only allow that after a user gesture), and that the game has loaded.
    if (window.self !== window.top) {
        const post = (type) => { try { window.parent.postMessage({ type }, window.location.origin); } catch {} };
        const gesture = () => post('skular:game-gesture');
        window.addEventListener('pointerdown', gesture, { once: true, capture: true });
        window.addEventListener('keydown', gesture, { once: true, capture: true });
        if (document.readyState === 'complete') { post('skular:game-ready'); } else { window.addEventListener('load', () => post('skular:game-ready'), { once: true }); }
    }

    // Anti squash (revisi 2026-12-10): some phones fire resize before full screen or rotation settles, so the
    // size is re-checked a few times a second and a fresh resize event goes out when it changed.
    (function watchSize() {
        let w = window.innerWidth, h = window.innerHeight;
        window.addEventListener('resize', () => { w = window.innerWidth; h = window.innerHeight; });
        setInterval(() => {
            if (window.innerWidth !== w || window.innerHeight !== h) {
                w = window.innerWidth; h = window.innerHeight;
                window.dispatchEvent(new Event('resize'));
            }
        }, 300);
    })();

    const GFX_LEVELS = ['ringan', 'sedang', 'tinggi'];
    const GFX_LABELS = { ringan: 'Ringan', sedang: 'Sedang', tinggi: 'Tinggi' };
    const GFX_DPR = { ringan: 1, sedang: 1.5, tinggi: 2 };
    let gfxLevel = 'tinggi';
    try {
        const saved = localStorage.getItem('skular.arcade.gfx');
        const phone = window.matchMedia('(pointer: coarse)').matches;
        // Revisi 2026-12-10 (Farhan: "game sangat ringan"): weak devices start on Ringan too, desktops on Sedang.
        const weak = (navigator.deviceMemory || 8) <= 4 || (navigator.hardwareConcurrency || 8) <= 4 || navigator.connection?.saveData === true;
        gfxLevel = GFX_LEVELS.includes(saved) ? saved : (phone || weak ? 'ringan' : 'sedang');
    } catch {}

    // Ringan: canvas glow (shadowBlur) is the most expensive 2D effect on phones, so it is ignored.
    try {
        const proto = CanvasRenderingContext2D.prototype;
        const blur = Object.getOwnPropertyDescriptor(proto, 'shadowBlur');
        if (blur && blur.set) {
            Object.defineProperty(proto, 'shadowBlur', {
                configurable: true,
                get() { return blur.get.call(this); },
                set(value) { blur.set.call(this, gfxLevel === 'ringan' ? 0 : value); },
            });
        }
    } catch {}

    const gfx = {
        level: () => gfxLevel,
        label: () => GFX_LABELS[gfxLevel],
        maxDpr: () => Math.min(window.devicePixelRatio || 1, GFX_DPR[gfxLevel]),
        cycle() {
            gfxLevel = GFX_LEVELS[(GFX_LEVELS.indexOf(gfxLevel) + 1) % GFX_LEVELS.length];
            try { localStorage.setItem('skular.arcade.gfx', gfxLevel); } catch {}
            window.dispatchEvent(new Event('resize'));
            return gfxLevel;
        },
    };

    function bindGfxButton() {
        const button = document.getElementById('btn-gfx');
        if (!button) return;
        const paint = () => {
            const label = button.querySelector('[data-gfx-label]');
            if (label) label.textContent = gfx.label();
            button.title = 'Grafik: ' + gfx.label();
        };
        paint();
        button.addEventListener('click', () => { gfx.cycle(); paint(); });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindGfxButton);
    } else {
        bindGfxButton();
    }

    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    let ctx = null;
    let muted = false;

    try {
        muted = localStorage.getItem('skular.arcade.muted') === '1';
    } catch {}

    function ensureAudio() {
        if (muted || !AudioCtx) return null;
        if (!ctx) ctx = new AudioCtx();
        if (ctx.state === 'suspended') ctx.resume().catch(() => {});
        return ctx;
    }

    function tone(freq, dur = 0.12, type = 'sine', vol = 0.16, slideTo = null, delay = 0) {
        const c = ensureAudio();
        if (!c) return;
        const t = c.currentTime + delay;
        const osc = c.createOscillator();
        const g = c.createGain();
        osc.type = type;
        osc.frequency.setValueAtTime(freq, t);
        if (slideTo) osc.frequency.exponentialRampToValueAtTime(Math.max(40, slideTo), t + dur);
        g.gain.setValueAtTime(0.0001, t);
        g.gain.exponentialRampToValueAtTime(vol, t + 0.01);
        g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
        osc.connect(g).connect(c.destination);
        osc.start(t);
        osc.stop(t + dur + 0.02);
    }

    function noise(dur = 0.18, vol = 0.14, freq = 1200) {
        const c = ensureAudio();
        if (!c) return;
        const len = Math.floor(c.sampleRate * dur);
        const buf = c.createBuffer(1, len, c.sampleRate);
        const data = buf.getChannelData(0);
        for (let i = 0; i < len; i++) data[i] = Math.random() * 2 - 1;
        const src = c.createBufferSource();
        src.buffer = buf;
        const filter = c.createBiquadFilter();
        filter.type = 'bandpass';
        filter.frequency.value = freq;
        const g = c.createGain();
        g.gain.setValueAtTime(vol, c.currentTime);
        g.gain.exponentialRampToValueAtTime(0.0001, c.currentTime + dur);
        src.connect(filter).connect(g).connect(c.destination);
        src.start();
    }

    const jit = (f, amt = 0.07) => f * (1 + (Math.random() * 2 - 1) * amt);

    /**
     * Studio-grade outlined 3D game typography renderer for Canvas (Brawl Stars / Subway Surfers / PvZ style).
     */
    function drawGameText(ctx, text, x, y, opts = {}) {
        const {
            size = 20,
            color = '#ffd166',
            colorBottom = null,
            stroke = '#0b1e2e',
            strokeWidth = Math.max(4, Math.round(size * 0.22)),
            align = 'center',
            tilt = 0,
            scale = 1,
            alpha = 1,
        } = opts;
        ctx.save();
        ctx.globalAlpha = Math.max(0, Math.min(1, alpha));
        ctx.translate(x, y);
        if (tilt) ctx.rotate(tilt);
        if (scale !== 1) ctx.scale(scale, scale);
        ctx.font = `900 ${size}px 'Fredoka', 'Nunito', 'Plus Jakarta Sans', system-ui, sans-serif`;
        ctx.textAlign = align;
        ctx.textBaseline = 'middle';
        ctx.lineJoin = 'round';
        ctx.miterLimit = 2;

        // 3D Extruded Bottom Shadow
        ctx.lineWidth = strokeWidth;
        ctx.strokeStyle = 'rgba(5, 14, 22, 0.72)';
        ctx.strokeText(text, 0, Math.max(2, size * 0.12));

        // Crisp Outer Cartoon Stroke
        ctx.strokeStyle = stroke;
        ctx.strokeText(text, 0, 0);

        // Glossy Vertical Gradient Fill
        if (colorBottom) {
            const g = ctx.createLinearGradient(0, -size * 0.55, 0, size * 0.5);
            g.addColorStop(0, color);
            g.addColorStop(1, colorBottom);
            ctx.fillStyle = g;
        } else {
            ctx.fillStyle = color;
        }
        ctx.fillText(text, 0, 0);
        ctx.restore();
    }

    // Soft master gain + warm low-pass filter so SFX always sound pleasant & never harsh
    let sfxBus = null;
    function getBus() {
        const c = ensureAudio();
        if (!c) return null;
        if (!sfxBus) {
            const lp = c.createBiquadFilter();
            lp.type = 'lowpass';
            lp.frequency.value = 3800;
            const g = c.createGain();
            g.gain.value = 0.55; // Gentle, comfortable SFX level
            lp.connect(g).connect(c.destination);
            sfxBus = lp;
        }
        return sfxBus;
    }

    function softTone(freq, dur = 0.11, type = 'sine', vol = 0.14, slideTo = null, delay = 0) {
        const c = ensureAudio();
        const bus = getBus();
        if (!c || !bus) return;
        const t = c.currentTime + delay;
        const osc = c.createOscillator();
        const g = c.createGain();
        osc.type = type;
        osc.frequency.setValueAtTime(freq, t);
        if (slideTo) osc.frequency.exponentialRampToValueAtTime(Math.max(45, slideTo), t + dur);
        g.gain.setValueAtTime(0.0001, t);
        g.gain.exponentialRampToValueAtTime(vol, t + 0.012);
        g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
        osc.connect(g).connect(bus);
        osc.start(t);
        osc.stop(t + dur + 0.025);
    }

    function softNoise(dur = 0.14, vol = 0.09, freq = 900, q = 1.2) {
        const c = ensureAudio();
        const bus = getBus();
        if (!c || !bus) return;
        const len = Math.max(64, Math.floor(c.sampleRate * dur));
        const buf = c.createBuffer(1, len, c.sampleRate);
        const data = buf.getChannelData(0);
        for (let i = 0; i < len; i++) data[i] = Math.random() * 2 - 1;
        const src = c.createBufferSource();
        src.buffer = buf;
        const f = c.createBiquadFilter();
        f.type = 'bandpass';
        f.frequency.value = freq;
        f.Q.value = q;
        const g = c.createGain();
        g.gain.setValueAtTime(vol, c.currentTime);
        g.gain.exponentialRampToValueAtTime(0.0001, c.currentTime + dur);
        src.connect(f).connect(g).connect(bus);
        src.start();
    }

    const pick = (arr) => arr[Math.floor(Math.random() * arr.length)];

    const sfx = {
        isMuted: () => muted,
        toggleMute() {
            muted = !muted;
            try { localStorage.setItem('skular.arcade.muted', muted ? '1' : '0'); } catch {}
            return muted;
        },
        play(name) {
            if (muted) return;
            switch (name) {
                case 'flap': {
                    const base = pick([290, 320, 355, 380]);
                    softTone(base, 0.085, 'triangle', 0.13, base * 1.65);
                    softNoise(0.05, 0.04, jit(1100, 0.2), 1.5);
                    break;
                }
                case 'jump': {
                    const b = pick([220, 245, 270]);
                    softTone(b, 0.13, 'triangle', 0.14, b * 2.1);
                    break;
                }
                case 'vault': {
                    const b = pick([300, 335, 370]);
                    softTone(b, 0.11, 'triangle', 0.13, b * 2.2);
                    softTone(b * 1.6, 0.12, 'sine', 0.1, b * 2.6, 0.04);
                    break;
                }
                case 'land':
                    softTone(pick([115, 130, 145]), 0.075, 'sine', 0.13, 55);
                    softNoise(0.055, 0.05, jit(380, 0.2), 0.9);
                    break;
                case 'footstep':
                    softNoise(0.03, 0.025, pick([460, 540, 620, 700]), 1.8);
                    break;
                case 'slide':
                case 'roll':
                    softNoise(0.15, 0.08, jit(680, 0.18), 1.1);
                    softTone(jit(210), 0.11, 'sine', 0.08, 105);
                    break;
                case 'lane': {
                    const f = pick([392, 440, 494, 523]);
                    softTone(f, 0.055, 'sine', 0.09, f * 1.35);
                    break;
                }
                case 'stumble':
                    softTone(210, 0.13, 'triangle', 0.13, 125);
                    softTone(1180, 0.12, 'sine', 0.08, 1420, 0.06);
                    break;
                case 'coin': {
                    const n = pick([784, 880, 987, 1046]);
                    softTone(n, 0.08, 'sine', 0.1, n * 1.45);
                    break;
                }
                case 'sun_pop': {
                    const chord = pick([[659, 987], [740, 1108], [784, 1174], [880, 1318]]);
                    softTone(chord[0], 0.1, 'sine', 0.11, chord[0] * 1.15);
                    softTone(chord[1], 0.15, 'triangle', 0.1, chord[1] * 1.1, 0.045);
                    break;
                }
                case 'plant': {
                    const p = pick([150, 175, 195]);
                    softTone(p, 0.09, 'sine', 0.15, 85);
                    softNoise(0.07, 0.07, jit(520, 0.2), 1.0);
                    softTone(p * 2.5, 0.08, 'triangle', 0.09, p * 3.2, 0.035);
                    break;
                }
                case 'dig':
                    softNoise(0.11, 0.09, jit(460, 0.18), 0.9);
                    softTone(jit(165), 0.09, 'triangle', 0.1, 95);
                    break;
                case 'cancel':
                    softTone(310, 0.055, 'sine', 0.07, 210);
                    break;
                case 'chomp': {
                    const c = pick([130, 155, 180]);
                    softNoise(0.065, 0.075, pick([720, 880, 1050]), 1.6);
                    softTone(c, 0.06, 'triangle', 0.07, 70);
                    break;
                }
                case 'shoot': {
                    const s = pick([420, 470, 520, 570]);
                    softTone(s, 0.055, 'sine', 0.075, s * 0.48);
                    break;
                }
                case 'splat': {
                    const sp = pick([240, 290, 340]);
                    softNoise(0.055, 0.065, pick([1100, 1450, 1800]), 1.4);
                    softTone(sp, 0.05, 'triangle', 0.07, 110);
                    break;
                }
                case 'freeze': {
                    const f = pick([1180, 1320, 1480]);
                    softTone(f, 0.1, 'sine', 0.085, f * 1.32);
                    softNoise(0.07, 0.05, 2600, 2.0);
                    break;
                }
                case 'armor_break':
                    softTone(pick([520, 610, 690]), 0.1, 'triangle', 0.1, 240);
                    softNoise(0.09, 0.08, 1800, 1.4);
                    break;
                case 'wave_horn':
                    softTone(196, 0.36, 'triangle', 0.11, 185);
                    softTone(293.66, 0.42, 'sine', 0.11, 277, 0.08);
                    break;
                case 'ring': {
                    const r = pick([587, 659, 740]);
                    softTone(r, 0.09, 'triangle', 0.12, r * 1.5);
                    softTone(r * 1.5, 0.14, 'sine', 0.11, r * 2, 0.06);
                    break;
                }
                case 'nearmiss':
                    softTone(jit(490, 0.12), 0.085, 'triangle', 0.09, jit(920, 0.12));
                    break;
                case 'hit':
                    softTone(pick([160, 185, 210]), 0.065, 'triangle', 0.1, 88);
                    break;
                case 'boom':
                    softNoise(0.28, 0.15, 240, 0.7);
                    softTone(110, 0.24, 'triangle', 0.14, 38);
                    break;
                case 'shield':
                    softTone(310, 0.16, 'sine', 0.12, 720);
                    softNoise(0.1, 0.06, 2000, 1.5);
                    break;
                case 'levelup':
                    [523, 659, 784, 1046].forEach((f, i) => softTone(f, 0.14, 'triangle', 0.12, null, i * 0.065));
                    break;
                case 'quiz_ok':
                    [587, 880, 1174].forEach((f, i) => softTone(f, 0.15, 'triangle', 0.13, null, i * 0.07));
                    break;
                case 'quiz_no':
                    softTone(230, 0.14, 'triangle', 0.11, 155);
                    softTone(165, 0.18, 'triangle', 0.11, 110, 0.09);
                    break;
                case 'buy':
                    softTone(659, 0.08, 'triangle', 0.12, 987);
                    softTone(1174, 0.15, 'sine', 0.12, 1568, 0.07);
                    break;
                case 'revive':
                    [440, 554, 659, 880].forEach((f, i) => softTone(f, 0.16, 'sine', 0.12, null, i * 0.06));
                    break;
                case 'gameover':
                    softTone(330, 0.18, 'triangle', 0.12, 210);
                    softTone(196, 0.28, 'triangle', 0.11, 98, 0.15);
                    break;
            }
        },
    };

    function create(gameSlug) {
        const apiBase = `/game/arcade/${gameSlug}`;
        let state = {
            game: gameSlug,
            title: gameSlug,
            diamonds: 0,
            xp: 0,
            best_score: 0,
            revive_cost: 5,
            equipped: '',
            inventory: {},
            leaderboard: [],
            questions: [],
            csrf: '',
        };
        let qIndex = 0;
        let toastTimer = null;
        let shopTab = 'character';
        const listeners = new Set();

        function notify() {
            listeners.forEach((fn) => fn(state));
            // Sync live wallet to parent Livewire fullscreen wrapper
            try {
                window.parent?.postMessage({ type: 'skular:arcade-wallet', diamonds: state.diamonds, xp: state.xp }, window.location.origin);
            } catch {}
        }

        function resolveCsrf() {
            if (state.csrf) return state.csrf;
            try {
                const meta = window.parent?.document?.querySelector?.('meta[name="csrf-token"]');
                if (meta && meta.content) return meta.content;
            } catch {}
            try {
                const m = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
                if (m) return decodeURIComponent(m[1]);
            } catch {}
            return '';
        }

        async function req(method, path, body = null, retried = false) {
            const headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
            if (method === 'POST') {
                headers['Content-Type'] = 'application/json';
                const token = resolveCsrf();
                if (token) headers['X-CSRF-TOKEN'] = token;
            }
            const res = await fetch(apiBase + path, {
                method,
                headers,
                credentials: 'same-origin',
                body: body ? JSON.stringify(body) : undefined,
            });
            if (res.status === 419 && method === 'POST' && !retried) {
                await req('GET', '/state', null, true);
                return req(method, path, body, true);
            }
            const data = await res.json().catch(() => ({}));
            if (data && typeof data.diamonds === 'number') {
                state = { ...state, ...data };
                notify();
            }
            if (!res.ok || data?.error || data?.ok === false) {
                throw new Error(data?.error || data?.message || 'Gagal menghubungi server.');
            }
            return data;
        }

        // Revisi 2026-12-10 (Farhan: "game sangat mudah, cepat dimenangkan agar dapat small win, lalu ketika menang
        // baru berikan pilihan kesulitan"): until the first win the menu hides #menu-diff and plays the easiest
        // level; reaching the game's goal (or a stage victory) counts as a win, celebrates in the Skular page, and
        // opens the difficulty choice for good (localStorage per game).
        const WIN_KEY = `skular.arcade.won.${gameSlug}`;
        let goalTarget = 0;
        let goalLabel = '';
        let goalDone = false;
        let lastProgress = 0;

        function hasWon() {
            try { return window.localStorage.getItem(WIN_KEY) === '1'; } catch { return false; }
        }

        function lockDifficulty() {
            const row = document.getElementById('menu-diff');
            if (!row || hasWon()) return;
            row.querySelector('[data-diff]')?.click();
            row.hidden = true;
            if (!document.getElementById('arc-goal-hint')) {
                const hint = document.createElement('p');
                hint.id = 'arc-goal-hint';
                hint.className = 'arc-goal-hint';
                hint.textContent = `🏆 Target menang: ${goalLabel || goalTarget.toLocaleString('id-ID')}. Menang sekali, pilihan kesulitan terbuka.`;
                row.after(hint);
            }
        }

        function win(text = 'MENANG! 🎉') {
            const first = !hasWon();
            try { window.localStorage.setItem(WIN_KEY, '1'); } catch {}
            const row = document.getElementById('menu-diff');
            if (row) row.hidden = false;
            document.getElementById('arc-goal-hint')?.remove();
            sfx.play('levelup');
            toast(first ? `${text} Pilihan kesulitan terbuka di menu.` : text);
            try { window.parent?.skularSmallWin?.(first ? 'Menang! Kesulitan baru terbuka' : 'Menang lagi!'); } catch {}
        }

        function goal(target, label = '') {
            goalTarget = Number(target) || 0;
            goalLabel = label;
            lockDifficulty();
        }

        function progress(value) {
            const v = Number(value) || 0;
            if (v < lastProgress) goalDone = false;
            lastProgress = v;
            if (goalTarget <= 0 || goalDone || v < goalTarget) return false;
            goalDone = true;
            win(`${(goalLabel || goalTarget.toLocaleString('id-ID')).toUpperCase()} BERHASIL! 🎉`);
            return true;
        }

        function toast(msg) {
            let el = document.getElementById('arc-toast');
            if (!el) {
                el = document.createElement('div');
                el.id = 'arc-toast';
                el.className = 'arc-toast hidden';
                document.body.appendChild(el);
            }
            el.textContent = msg;
            el.classList.remove('hidden');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => el.classList.add('hidden'), 2400);
        }

        function nextQuestion() {
            if (!state.questions || state.questions.length === 0) {
                return { q: 'Skor maksimal IELTS Band adalah?', a: '9.0', b: '10.0', ans: 'a' };
            }
            const q = state.questions[qIndex % state.questions.length];
            qIndex++;
            return q;
        }

        function esc(str) {
            return String(str).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        }

        // Build shared Shop + Leaderboard + Quiz modals once inside document.body
        function ensureModals() {
            if (document.getElementById('arc-shop-modal')) return;
            const wrap = document.createElement('div');
            wrap.innerHTML = `
                <div id="arc-shop-modal" class="arc-overlay hidden">
                    <div class="arc-card">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px">
                            <div>
                                <h2 class="arc-title">Toko Diamond</h2>
                                <p class="arc-sub">Upgrade permanen & karakter aktif di semua perangkatmu.</p>
                            </div>
                            <button type="button" class="arc-btn arc-btn--ghost" id="arc-shop-close">Tutup</button>
                        </div>
                        <div style="margin-top:10px;display:flex;align-items:center;justify-content:space-between;padding:8px 12px;border-radius:12px;background:rgba(247,183,49,0.14);border:1px solid rgba(247,183,49,0.35)">
                            <span style="font-size:12px;font-weight:800;color:#ffd166">Saldo Diamond Skular</span>
                            <span id="arc-shop-bal" style="font-size:16px;font-weight:900;color:#fff">💎 0</span>
                        </div>
                        <div class="arc-tabs" id="arc-shop-tabs">
                            <button type="button" class="arc-tab active" data-tab="character">Karakter</button>
                            <button type="button" class="arc-tab" data-tab="upgrade">Upgrade</button>
                            <button type="button" class="arc-tab" data-tab="booster">Booster</button>
                        </div>
                        <div class="arc-list" id="arc-shop-list"></div>
                    </div>
                </div>

                <div id="arc-lb-modal" class="arc-overlay hidden">
                    <div class="arc-card">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px">
                            <div>
                                <h2 class="arc-title">Top 10 Minggu Ini</h2>
                                <p class="arc-sub">Salip skor temanmu & rebut mahkota mingguan!</p>
                            </div>
                            <button type="button" class="arc-btn arc-btn--ghost" id="arc-lb-close">Tutup</button>
                        </div>
                        <div class="arc-list" id="arc-lb-list" style="margin-top:14px"></div>
                    </div>
                </div>

                <div id="arc-quiz-modal" class="arc-overlay hidden">
                    <div class="arc-card" style="text-align:center">
                        <span id="arc-quiz-badge" class="arc-item__perk" style="font-size:12px;padding:4px 12px">SOAL KILAT · 7 DETIK</span>
                        <div class="arc-quiz-bar"><div class="arc-quiz-fill" id="arc-quiz-fill"></div></div>
                        <p class="arc-quiz-q" id="arc-quiz-q"></p>
                        <div class="arc-quiz-opts">
                            <button type="button" class="arc-btn arc-btn--teal" id="arc-quiz-a"></button>
                            <button type="button" class="arc-btn arc-btn--primary" id="arc-quiz-b"></button>
                        </div>
                        <div id="arc-quiz-alt" style="margin-top:14px;padding-top:12px;border-top:1px solid rgba(255,255,255,0.14);display:none">
                            <button type="button" class="arc-btn arc-btn--ghost" id="arc-quiz-diamond" style="width:100%"></button>
                        </div>
                    </div>
                </div>
            `;
            document.body.appendChild(wrap);

            document.getElementById('arc-shop-close').onclick = () => document.getElementById('arc-shop-modal').classList.add('hidden');
            document.getElementById('arc-lb-close').onclick = () => document.getElementById('arc-lb-modal').classList.add('hidden');
            document.querySelectorAll('#arc-shop-tabs .arc-tab').forEach((btn) => {
                btn.onclick = () => {
                    shopTab = btn.dataset.tab;
                    document.querySelectorAll('#arc-shop-tabs .arc-tab').forEach((b) => b.classList.toggle('active', b === btn));
                    renderShop();
                };
            });
        }

        function renderShop() {
            const bal = document.getElementById('arc-shop-bal');
            if (bal) bal.textContent = `💎 ${Number(state.diamonds).toLocaleString('id-ID')}`;
            const list = document.getElementById('arc-shop-list');
            if (!list) return;
            const items = Object.values(state.inventory || {}).filter((i) => i.type === shopTab);
            list.innerHTML = '';

            items.forEach((item) => {
                const row = document.createElement('div');
                row.className = 'arc-item' + (item.equipped ? ' equipped' : '');
                let badge = esc(item.perk);
                if (item.type === 'upgrade') badge = `Lv.${item.level}/${item.max_level} · ${badge}`;
                if (item.type === 'booster') badge = `Stok: ${item.quantity} · ${badge}`;

                let actionLabel = `💎 ${item.price}`;
                let actionClass = 'arc-btn--primary';
                let disabled = false;

                if (item.type === 'character') {
                    if (item.equipped) { actionLabel = 'Dipakai'; actionClass = 'arc-btn--ghost'; disabled = true; }
                    else if (item.owned) { actionLabel = 'Pakai'; actionClass = 'arc-btn--teal'; }
                } else if (item.type === 'upgrade' && item.level >= item.max_level) {
                    actionLabel = 'MAX'; actionClass = 'arc-btn--ghost'; disabled = true;
                }

                row.innerHTML = `
                    <div style="min-width:0;flex:1">
                        <div class="arc-item__name">${esc(item.name)}</div>
                        <span class="arc-item__perk">${badge}</span>
                        <p class="arc-item__desc">${esc(item.desc)}</p>
                    </div>
                    <button type="button" class="arc-btn ${actionClass}" style="padding:9px 14px;font-size:12px;border-radius:12px;flex-shrink:0" ${disabled ? 'disabled' : ''}>${actionLabel}</button>
                `;

                const btn = row.querySelector('button');
                if (!disabled) {
                    btn.onclick = async () => {
                        btn.disabled = true;
                        try {
                            if (item.type === 'character' && item.owned) {
                                await req('POST', '/equip', { item: item.key });
                                sfx.play('buy');
                                toast(`${item.name} dipakai!`);
                            } else {
                                await req('POST', '/buy', { item: item.key });
                                sfx.play('buy');
                                toast(`${item.name} berhasil dibeli!`);
                            }
                            renderShop();
                        } catch (err) {
                            sfx.play('quiz_no');
                            toast(err.message || 'Diamond belum cukup.');
                            btn.disabled = false;
                        }
                    };
                }
                list.appendChild(row);
            });
        }

        function openShop() {
            ensureModals();
            renderShop();
            document.getElementById('arc-shop-modal').classList.remove('hidden');
        }

        function openLeaderboard() {
            ensureModals();
            const list = document.getElementById('arc-lb-list');
            const rows = state.leaderboard || [];
            if (rows.length === 0) {
                list.innerHTML = '<p class="arc-sub" style="text-align:center;padding:18px 0">Belum ada skor minggu ini. Jadilah #1 pertama!</p>';
            } else {
                const medals = ['👑', '🥈', '🥉'];
                list.innerHTML = rows.map((r) => `
                    <div class="arc-lb-row ${r.is_me ? 'me' : ''}">
                        <span>${medals[r.rank - 1] || `#${r.rank}`} ${esc(r.name)} ${r.is_me ? '(Kamu)' : ''}</span>
                        <span style="color:#ffd166;font-variant-numeric:tabular-nums">${Number(r.score).toLocaleString('id-ID')}</span>
                    </div>
                `).join('');
            }
            // Own place this week, shown under the Top 10 when the mentee is not in it.
            const me = state.leaderboard_me;
            if (me && !rows.some((r) => r.is_me)) {
                list.innerHTML += `
                    <div class="arc-lb-row me" style="margin-top:8px;border-top:1px dashed rgba(255,255,255,.25)">
                        <span>Posisimu #${Number(me.rank).toLocaleString('id-ID')}</span>
                        <span style="color:#ffd166;font-variant-numeric:tabular-nums">${Number(me.score).toLocaleString('id-ID')}</span>
                    </div>`;
            }
            document.getElementById('arc-lb-modal').classList.remove('hidden');
        }

        /**
         * Open a fast 2-choice micro-learning quiz (for Free Revive or Airdrop Power-Up).
         * Returns Promise<'correct' | 'diamond' | 'wrong' | 'timeout'>.
         */
        function askQuiz({ badge = 'SOAL KILAT · 7 DETIK', allowDiamondRevive = false, seconds = 7 } = {}) {
            ensureModals();
            return new Promise((resolve) => {
                const modal = document.getElementById('arc-quiz-modal');
                const fill = document.getElementById('arc-quiz-fill');
                const q = nextQuestion();
                document.getElementById('arc-quiz-badge').textContent = badge;
                document.getElementById('arc-quiz-q').textContent = q.q;
                const btnA = document.getElementById('arc-quiz-a');
                const btnB = document.getElementById('arc-quiz-b');
                const alt = document.getElementById('arc-quiz-alt');
                const btnD = document.getElementById('arc-quiz-diamond');

                btnA.textContent = `A. ${q.a}`;
                btnB.textContent = `B. ${q.b}`;
                alt.style.display = allowDiamondRevive ? 'block' : 'none';
                btnD.textContent = `💎 Revive Instan (${state.revive_cost} Diamond · Saldo ${state.diamonds})`;
                btnD.disabled = false;

                modal.classList.remove('hidden');
                const start = performance.now();
                const totalMs = seconds * 1000;
                let done = false;
                let raf = 0;

                const finish = (outcome) => {
                    if (done) return;
                    done = true;
                    cancelAnimationFrame(raf);
                    window.removeEventListener('keydown', onKey);
                    modal.classList.add('hidden');
                    resolve(outcome);
                };

                const choose = (pick) => {
                    if (pick === q.ans) {
                        sfx.play('quiz_ok');
                        finish('correct');
                    } else {
                        sfx.play('quiz_no');
                        finish('wrong');
                    }
                };

                btnA.onclick = () => choose('a');
                btnB.onclick = () => choose('b');
                btnD.onclick = async () => {
                    btnD.disabled = true;
                    try {
                        await req('POST', '/buy', { item: 'revive' });
                        sfx.play('revive');
                        finish('diamond');
                    } catch (err) {
                        toast(err.message || 'Diamond belum cukup.');
                        btnD.disabled = false;
                    }
                };

                const onKey = (e) => {
                    if (e.key === '1' || e.key.toLowerCase() === 'a') choose('a');
                    if (e.key === '2' || e.key.toLowerCase() === 'b') choose('b');
                };
                window.addEventListener('keydown', onKey);

                const tick = (now) => {
                    if (done) return;
                    const left = Math.max(0, 1 - (now - start) / totalMs);
                    fill.style.transform = `scaleX(${left})`;
                    if (left <= 0) {
                        sfx.play('quiz_no');
                        finish('timeout');
                        return;
                    }
                    raf = requestAnimationFrame(tick);
                };
                raf = requestAnimationFrame(tick);
            });
        }

        // Resume (revisi 2026-12-05): a run in progress is kept on this device so a mentee who leaves suddenly
        // (closes the tab, taps Keluar, switches app) can pick it up again, paused, or start a new game.
        // The snapshot is local only: rewards still come from finishRun(), which the server caps.
        const RUN_KEY = `skular-arcade-run:${gameSlug}`;
        const RUN_TTL_MS = 24 * 60 * 60 * 1000;
        let snapshotFn = null;
        let lastSaved = 0;

        function saveRun() {
            if (!snapshotFn) return;
            let data = null;
            try { data = snapshotFn(); } catch { data = null; }
            if (!data) return;
            try {
                localStorage.setItem(RUN_KEY, JSON.stringify({ v: 1, saved_at: Date.now(), data }));
                lastSaved = Date.now();
            } catch {}
        }

        function clearRun() {
            try { localStorage.removeItem(RUN_KEY); } catch {}
        }

        function pendingRun() {
            try {
                const raw = JSON.parse(localStorage.getItem(RUN_KEY) || 'null');
                if (!raw || !raw.data || Date.now() - Number(raw.saved_at || 0) > RUN_TTL_MS) { clearRun(); return null; }
                return raw.data;
            } catch {
                clearRun();
                return null;
            }
        }

        /**
         * Keep a snapshot of the run while it is playable. fn returns a plain object, or null when there is
         * nothing worth resuming (menu, game over, a revive question after a crash).
         */
        function trackRun(fn) {
            snapshotFn = fn;
            setInterval(() => { if (Date.now() - lastSaved > 1200) saveRun(); }, 1500);
            window.addEventListener('pagehide', saveRun);
            document.addEventListener('visibilitychange', () => { if (document.hidden) saveRun(); });
        }

        function ensureResumeModal() {
            if (document.getElementById('arc-resume-modal')) return;
            const wrap = document.createElement('div');
            wrap.innerHTML = `
                <div id="arc-resume-modal" class="arc-overlay hidden">
                    <div class="arc-card" style="text-align:center">
                        <span class="arc-item__perk" style="font-size:12px;padding:4px 12px">PERMAINAN TERJEDA</span>
                        <h2 class="arc-title" id="arc-resume-title" style="margin-top:12px">Lanjut main yang tadi?</h2>
                        <p class="arc-sub" id="arc-resume-text"></p>
                        <div class="arc-quiz-opts" style="margin-top:16px">
                            <button type="button" class="arc-btn arc-btn--primary" id="arc-resume-yes">Lanjutkan</button>
                            <button type="button" class="arc-btn arc-btn--ghost" id="arc-resume-no">Main baru</button>
                        </div>
                    </div>
                </div>
                <div id="arc-count" class="arc-countdown hidden"></div>
            `;
            document.body.appendChild(wrap);
        }

        /** Ask whether to continue the paused run. Resolves true (continue) or false (new game). */
        function askResume({ title = 'Lanjut main yang tadi?', text = '' } = {}) {
            ensureResumeModal();
            const modal = document.getElementById('arc-resume-modal');
            document.getElementById('arc-resume-title').textContent = title;
            document.getElementById('arc-resume-text').textContent = text;
            modal.classList.remove('hidden');
            return new Promise((resolve) => {
                const done = (keep) => {
                    modal.classList.add('hidden');
                    sfx.play(keep ? 'buy' : 'lane');
                    if (!keep) clearRun();
                    resolve(keep);
                };
                document.getElementById('arc-resume-yes').onclick = () => done(true);
                document.getElementById('arc-resume-no').onclick = () => done(false);
            });
        }

        /** Big 3-2-1 before a paused run moves again, so the mentee is ready. */
        function countdown(from = 3) {
            ensureResumeModal();
            const el = document.getElementById('arc-count');
            el.classList.remove('hidden');
            return new Promise((resolve) => {
                let n = from;
                const step = () => {
                    if (n <= 0) { el.classList.add('hidden'); resolve(); return; }
                    el.textContent = String(n);
                    el.classList.remove('pop'); void el.offsetWidth; el.classList.add('pop');
                    sfx.play('lane');
                    n--;
                    setTimeout(step, 700);
                };
                step();
            });
        }

        return {
            goal,
            progress,
            win,
            hasWon,
            trackRun,
            saveRun,
            clearRun,
            pendingRun,
            askResume,
            countdown,
            sfx,
            drawText: drawGameText,
            toast,
            nextQuestion,
            openShop,
            openLeaderboard,
            askQuiz,
            getState: () => state,
            onChange(fn) { listeners.add(fn); return () => listeners.delete(fn); },
            level(key) { return Number(state.inventory?.[key]?.level || 0); },
            qty(key) { return Number(state.inventory?.[key]?.quantity || 0); },
            equipped: () => state.equipped,
            async load() {
                try {
                    await req('GET', '/state');
                } catch {}
                return state;
            },
            async consume(itemKey) {
                try {
                    const data = await req('POST', '/consume', { item: itemKey });
                    return Boolean(data.consumed);
                } catch {
                    return false;
                }
            },
            async finishRun(score, meta = {}) {
                const run_id = `${Date.now()}_${Math.random().toString(36).slice(2, 8)}`;
                try {
                    return await req('POST', '/finish', { score: Math.floor(score), meta, run_id });
                } catch {
                    return { is_new_best: false, xp_added: 0, diamonds_added: 0 };
                }
            },
        };
    }

    return { create, sfx, gfx, drawText: drawGameText };
})();
