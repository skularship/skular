(function () {
    const arcade = window.SkularArcade.create('skular-bird');
    const sfx = arcade.sfx;

    const canvas = document.getElementById('game-canvas');
    const ctx = canvas.getContext('2d');

    const elDiamonds = document.getElementById('hud-diamonds');
    const elBest = document.getElementById('hud-best');
    const elScoreBanner = document.getElementById('score-banner');
    const elScoreNum = document.getElementById('score-num');
    const elScoreSub = document.getElementById('score-sub');
    const elMenu = document.getElementById('menu-overlay');
    const elMenuBoosters = document.getElementById('menu-boosters');
    const elGo = document.getElementById('gameover-overlay');
    const elMute = document.getElementById('btn-mute');

    let W = 0, H = 0, DPR = 1;
    function resize() {
        DPR = window.SkularArcade?.gfx ? window.SkularArcade.gfx.maxDpr() : Math.min(window.devicePixelRatio || 1, 2);
        W = window.innerWidth;
        H = window.innerHeight;
        canvas.width = Math.floor(W * DPR);
        canvas.height = Math.floor(H * DPR);
        ctx.setTransform(DPR, 0, 0, DPR, 0, 0);
    }
    window.addEventListener('resize', resize);
    resize();

    // Adaptive Procedural Music Engine (strictly 20% soft warm ambient, intensifies smoothly!)
    const Music = (function () {
        const AC = window.AudioContext || window.webkitAudioContext;
        let ac = null, lp = null, timer = null, step = 0;
        const MELODY = [523.25, 659.25, 783.99, 659.25, 880, 783.99, 659.25, 587.33, 523.25, 587.33, 659.25, 783.99, 1046.5, 880, 783.99, 659.25];
        const BASS = [130.81, 130.81, 164.81, 164.81, 174.61, 174.61, 196, 196];
        function note(freq, dur, type, vol) {
            if (!ac || !lp || sfx.isMuted()) return;
            const now = ac.currentTime;
            const o = ac.createOscillator(), g = ac.createGain();
            o.type = type; o.frequency.setValueAtTime(freq, now);
            g.gain.setValueAtTime(0.0001, now);
            g.gain.exponentialRampToValueAtTime(vol, now + 0.015);
            g.gain.exponentialRampToValueAtTime(0.0001, now + dur);
            o.connect(g).connect(lp);
            o.start(now); o.stop(now + dur + 0.02);
        }
        function tick() {
            if (mode !== 'play' || sfx.isMuted()) return;
            if (!ac && AC) {
                ac = new AC();
                lp = ac.createBiquadFilter();
                lp.type = 'lowpass';
                lp.frequency.value = 1800;
                lp.connect(ac.destination);
            }
            if (!ac) return;
            if (ac.state === 'suspended') ac.resume().catch(() => {});

            const intensity = rainbowTimer > 0 ? 3 : (score >= 20 ? 2 : (score >= 8 ? 1 : 0));
            const bpm = intensity === 3 ? 156 : (intensity === 2 ? 140 : (intensity === 1 ? 128 : 114));
            const interval = (60 / bpm / 2) * 1000;

            const m = MELODY[step % MELODY.length] * (intensity === 3 ? 1.5 : 1);
            note(m, 0.14, intensity >= 2 ? 'triangle' : 'sine', 0.013);
            if (step % 2 === 0) {
                note(BASS[Math.floor(step / 2) % BASS.length], 0.22, 'triangle', 0.015);
            }
            if (intensity >= 1 && step % 2 === 1) {
                note(1600 + (step % 4) * 180, 0.028, 'triangle', 0.004);
            }
            if (intensity >= 2 && step % 4 === 0) {
                note(92, 0.09, 'sine', 0.022);
            }
            step++;
            timer = setTimeout(tick, interval);
        }
        return {
            start() { clearTimeout(timer); step = 0; timer = setTimeout(tick, 120); },
            stop() { clearTimeout(timer); },
        };
    })();

    const armed = { boost_shield: false, boost_slowmo: false };

    function renderHUD(st) {
        elDiamonds.textContent = `💎 ${Number(st.diamonds || 0).toLocaleString('id-ID')}`;
        elBest.textContent = `🏆 ${Number(st.best_score || 0).toLocaleString('id-ID')}`;
        elMute.textContent = sfx.isMuted() ? '🔇' : '🔊';

        elMenuBoosters.innerHTML = ['boost_shield', 'boost_slowmo'].map((key) => {
            const item = st.inventory?.[key];
            if (!item) return '';
            const qty = item.quantity || 0;
            if (qty <= 0) armed[key] = false;
            const on = armed[key] && qty > 0;
            return `<button type="button" class="arc-boost-chip ${on ? 'on' : ''}" data-boost="${key}">
                ${key === 'boost_shield' ? '🫧' : '🪶'} ${item.name} (${qty})
            </button>`;
        }).join('');
        elMenuBoosters.querySelectorAll('[data-boost]').forEach((btn) => {
            btn.onclick = () => {
                const key = btn.dataset.boost;
                if (arcade.qty(key) <= 0) { arcade.toast('Stok habis — beli di Toko Diamond!'); arcade.openShop(); return; }
                armed[key] = !armed[key];
                sfx.play('lane');
                renderHUD(arcade.getState());
            };
        });
    }
    arcade.onChange(renderHUD);
    arcade.load();

    const DIFFS = {
        easy: { label: 'Santai', gravity: 640, flap: -300, baseSpeed: 108, maxSpeed: 160, speedRamp: 0.6, gapBonus: 64, minGap: 196, moveAt: 30, mult: 1.0, spacing: 335 },
        normal: { label: 'Normal', gravity: 900, flap: -368, baseSpeed: 154, maxSpeed: 235, speedRamp: 1.15, gapBonus: 18, minGap: 152, moveAt: 12, mult: 1.25, spacing: 300 },
        pro: { label: 'Pro', gravity: 1100, flap: -415, baseSpeed: 188, maxSpeed: 282, speedRamp: 1.55, gapBonus: -4, minGap: 132, moveAt: 6, mult: 1.6, spacing: 272 },
    };
    let difficulty = 'easy';
    const curDiff = () => DIFFS[difficulty] || DIFFS.easy;
    document.querySelectorAll('#menu-diff [data-diff]').forEach((btn) => {
        btn.onclick = () => {
            difficulty = btn.dataset.diff;
            document.querySelectorAll('#menu-diff [data-diff]').forEach((b) => b.classList.toggle('active', b === btn));
            sfx.play('lane');
        };
    });

    let mode = 'menu', score = 0, streak = 0, quizCorrect = 0, usedFreeRevive = false;
    let shieldActive = false, slowmoActive = false, rainbowTimer = 0, invulnTimer = 0, shake = 0, pipeCount = 0, t = 0;
    let scorePop = 0;

    const bird = {
        x: 0, y: 0, vy: 0, r: 18, rot: 0, wing: 0, squashX: 1, squashY: 1,
        blinkTimer: 2.5, blinking: 0, tasselAng: 0, trail: [],
    };
    const pipes = [], rings = [], particles = [], feathers = [], popups = [], shockwaves = [];
    const clouds = Array.from({ length: 8 }, (_, i) => ({ x: (i * 230) % 1500, y: 55 + (i % 4) * 56, s: 0.65 + (i % 3) * 0.3, v: 12 + (i % 3) * 8, layer: i % 2 }));
    const balloons = Array.from({ length: 3 }, (_, i) => ({ x: 180 + i * 380, y: 110 + i * 48, col: ['#ff6b6b', '#ffd166', '#4ecdc4'][i], p: i * 2 }));
    const petals = Array.from({ length: 18 }, (_, i) => ({ x: (i * 97) % 1200, y: (i * 63) % 600, vx: -35 - (i % 4) * 10, vy: 22 + (i % 3) * 12, r: 3 + (i % 3), p: i }));
    const stars = Array.from({ length: 42 }, (_, i) => ({ x: ((i * 173) % 1000) / 1000, y: ((i * 97) % 520) / 1000, r: 1 + (i % 2), p: i * 0.7 }));

    function spawnShockwave(x, y, color = '#ffd166', maxR = 64) {
        shockwaves.push({ x, y, r: 10, maxR, life: 0.45, maxLife: 0.45, color });
    }

    function spawnParticles(x, y, color, count = 14, speed = 220) {
        for (let i = 0; i < count; i++) {
            const ang = (Math.PI * 2 * i) / count + Math.random() * 0.4;
            const sp = speed * (0.4 + Math.random() * 0.75);
            particles.push({ x, y, vx: Math.cos(ang) * sp, vy: Math.sin(ang) * sp, r: 2.5 + Math.random() * 3.5, life: 0.55 + Math.random() * 0.3, maxLife: 0.85, color });
        }
    }

    function spawnFeathers(x, y, color, count = 3) {
        for (let i = 0; i < count; i++) {
            feathers.push({
                x, y,
                vx: -60 - Math.random() * 70,
                vy: -20 + Math.random() * 50,
                rot: Math.random() * Math.PI * 2,
                vr: (Math.random() - 0.5) * 6,
                life: 0.9,
                color,
            });
        }
    }

    function addPopup(x, y, text, color = '#ffd166') {
        popups.push({ x, y, text, color, life: 0.85, scale: 1.25 });
    }

    function addScore(pts, label = null, color = '#ffd166') {
        const mult = curDiff().mult * (arcade.equipped() === 'garuda_emas' ? 1.2 : 1);
        const gained = Math.max(1, Math.round(pts * mult));
        score += gained;
        scorePop = 1;
        elScoreNum.textContent = String(score);
        arcade.progress(score);
        if (label) addPopup(bird.x + 22, bird.y - 26, label, color);
    }

    function spawnPipe(startX) {
        pipeCount++;
        const d = curDiff();
        const isQuiz = pipeCount % 8 === 0;
        if (isQuiz) {
            const q = arcade.nextQuestion();
            const bandH = Math.max(134, Math.min(168, H * 0.25));
            pipes.push({ x: startX, w: 84, isQuiz: true, q, topGapY: H * 0.31, botGapY: H * 0.68, gapH: bandH, passed: false });
            return;
        }
        const gapH = Math.max(d.minGap, Math.min(220, H * 0.28 + d.gapBonus) - Math.min(28, score * 0.35));
        const margin = 92;
        const gapY = margin + gapH / 2 + Math.random() * Math.max(40, H - margin * 2 - gapH - 60);
        const moving = score >= d.moveAt && pipeCount % 3 === 0;
        pipes.push({ x: startX, w: 74, isQuiz: false, gapY, baseGapY: gapY, gapH, passed: false, moving, phase: Math.random() * 6.28, amp: moving ? 30 : 0, colorIdx: pipeCount % 4 });
        if (Math.random() < 0.6) {
            rings.push({ x: startX + 37, y: gapY + (Math.random() - 0.5) * (gapH * 0.24), r: 16, taken: false, spin: Math.random() * 6 });
        }
    }

    function setDifficulty(key) {
        if (!DIFFS[key]) return;
        difficulty = key;
        document.querySelectorAll('#menu-diff [data-diff]').forEach((b) => b.classList.toggle('active', b.dataset.diff === key));
    }

    /** resume: a snapshot from arcade.pendingRun() to continue a paused run (score kept, fresh pipes, tap to go). */
    async function startGame(resume = null) {
        elMenu.classList.add('hidden');
        elGo.classList.add('hidden');
        elScoreBanner.style.display = 'block';
        arcade.clearRun();

        shieldActive = false; slowmoActive = false;
        if (resume) {
            setDifficulty(resume.difficulty);
            shieldActive = !!resume.shield; slowmoActive = !!resume.slowmo;
        } else {
            if (armed.boost_shield && arcade.qty('boost_shield') > 0 && await arcade.consume('boost_shield')) { shieldActive = true; sfx.play('shield'); }
            armed.boost_shield = false;
            if (armed.boost_slowmo && arcade.qty('boost_slowmo') > 0 && await arcade.consume('boost_slowmo')) slowmoActive = true;
            armed.boost_slowmo = false;
        }

        score = 0; streak = 0; quizCorrect = 0; usedFreeRevive = false; rainbowTimer = 0; invulnTimer = 0; pipeCount = 0;
        if (resume) {
            score = Number(resume.score) || 0; streak = Number(resume.streak) || 0; quizCorrect = Number(resume.quiz_correct) || 0;
            usedFreeRevive = !!resume.used_free_revive; pipeCount = Number(resume.pipe_count) || 0;
        }
        pipes.length = 0; rings.length = 0; particles.length = 0; feathers.length = 0; popups.length = 0; shockwaves.length = 0;
        bird.x = Math.min(W * 0.28, 220); bird.y = H * 0.46; bird.vy = 0; bird.rot = 0; bird.trail = [];
        bird.squashX = 1; bird.squashY = 1;
        bird.r = arcade.equipped() === 'hantu_bijak' ? 15 : 17;
        elScoreNum.textContent = String(score); elScoreSub.style.display = 'none';
        const sp = Math.max(curDiff().spacing, Math.min(350, W * 0.46));
        for (let i = 0; i < 4; i++) spawnPipe(W + 220 + i * sp);
        mode = 'ready';
    }

    function flap() {
        if (mode === 'ready') {
            mode = 'play';
            Music.start();
        }
        if (mode !== 'play') return;
        bird.vy = curDiff().flap;
        bird.wing = 1;
        bird.squashX = 0.84;
        bird.squashY = 1.22;
        sfx.play('flap');
        const skin = arcade.equipped();
        const col = skin === 'garuda_emas' ? '#ffd166' : (skin === 'hantu_bijak' ? '#c4b5fd' : '#7bf0ec');
        spawnFeathers(bird.x - 10, bird.y + 4, col, 2);
        spawnParticles(bird.x - 12, bird.y + 6, col, 5, 95);
    }

    async function handleCrash() {
        if (invulnTimer > 0 || rainbowTimer > 0) return;
        if (shieldActive) {
            shieldActive = false; invulnTimer = 1.6; bird.vy = -310; shake = 12; sfx.play('shield');
            spawnShockwave(bird.x, bird.y, '#7bf0ec', 82);
            spawnParticles(bird.x, bird.y, '#7bf0ec', 26, 280);
            addPopup(bird.x, bird.y - 26, '🫧', '#7bf0ec');
            return;
        }
        shake = 16; sfx.play('hit'); spawnParticles(bird.x, bird.y, '#ff5e6c', 22, 260);
        Music.stop();
        arcade.clearRun();

        if (score >= 3 && !usedFreeRevive) {
            mode = 'quiz';
            const outcome = await arcade.askQuiz({ badge: 'NYAWA KEDUA · JAWAB CEPAT!', allowDiamondRevive: true, seconds: 7 });
            if (outcome === 'correct' || outcome === 'diamond') {
                if (outcome === 'correct') { usedFreeRevive = true; quizCorrect++; }
                bird.y = H * 0.44; bird.vy = -230; invulnTimer = 2.6; mode = 'play';
                Music.start(); sfx.play('revive');
                spawnShockwave(bird.x, bird.y, '#ffd166', 90);
                addPopup(bird.x, bird.y - 26, outcome === 'diamond' ? '💎' : '✨', '#ffd166');
                return;
            }
        }
        mode = 'over'; sfx.play('gameover');
        arcade.clearRun();
        const res = await arcade.finishRun(score, { quiz_correct: quizCorrect, streak });
        document.getElementById('go-score').textContent = String(score);
        document.getElementById('go-best').textContent = String(res.best_score ?? Math.max(score, arcade.getState().best_score || 0));
        document.getElementById('go-badge').style.display = res.is_new_best ? 'inline-block' : 'none';
        const rewards = [];
        if (res.xp_added > 0) rewards.push(`+${res.xp_added} EXP`);
        if (res.diamonds_added > 0) rewards.push(`+${res.diamonds_added} 💎`);
        document.getElementById('go-rewards').textContent = rewards.length ? `Hadiah: ${rewards.join(' · ')}` : 'Gas lagi buat salip Top 10!';
        elGo.classList.remove('hidden');
    }

    const BIOMES = [
        { name: 'Pagi Kampus', top: [24, 134, 176], mid: [82, 188, 206], bot: [254, 219, 149], sun: '#fff3b0', stars: 0, aurora: false, petals: false },
        { name: 'Senja Sakura', top: [78, 43, 118], mid: [188, 86, 122], bot: [255, 165, 118], sun: '#ffd166', stars: 0.35, aurora: false, petals: true },
        { name: 'Malam Aurora', top: [9, 20, 44], mid: [17, 52, 82], bot: [32, 92, 108], sun: '#e0f7fa', stars: 1, aurora: true, petals: false },
        { name: 'Langit Cyber', top: [28, 18, 68], mid: [72, 38, 128], bot: [255, 112, 146], sun: '#ff9f1c', stars: 0.7, aurora: false, petals: false },
    ];
    const lerp = (a, b, f) => a + (b - a) * f;

    function drawSky() {
        const idx = Math.floor(score / 10) % BIOMES.length;
        const next = (idx + 1) % BIOMES.length;
        const f = Math.max(0, ((score % 10) - 6) / 4);
        const a = BIOMES[idx], b = BIOMES[next];
        const rgb = (k) => `rgb(${Math.round(lerp(a[k][0], b[k][0], f))},${Math.round(lerp(a[k][1], b[k][1], f))},${Math.round(lerp(a[k][2], b[k][2], f))})`;

        const grad = ctx.createLinearGradient(0, 0, 0, H);
        grad.addColorStop(0, rgb('top'));
        grad.addColorStop(0.55, rgb('mid'));
        grad.addColorStop(1, rgb('bot'));
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, W, H);

        // Twinkling Stars
        const starAlpha = lerp(a.stars, b.stars, f);
        if (starAlpha > 0.05) {
            stars.forEach((st) => {
                ctx.fillStyle = `rgba(255,255,255,${starAlpha * (0.4 + 0.6 * Math.sin(t * 3 + st.p))})`;
                ctx.beginPath(); ctx.arc(st.x * W, st.y * H, st.r, 0, Math.PI * 2); ctx.fill();
            });
        }

        // Aurora Borealis Ribbon in Night Biome
        if (a.aurora) {
            ctx.save();
            const ag = ctx.createLinearGradient(0, H * 0.08, W, H * 0.35);
            ag.addColorStop(0, 'rgba(53,235,190,0)');
            ag.addColorStop(0.35, 'rgba(53,235,190,0.28)');
            ag.addColorStop(0.7, 'rgba(123,240,236,0.22)');
            ag.addColorStop(1, 'rgba(167,139,250,0)');
            ctx.fillStyle = ag;
            ctx.beginPath();
            ctx.moveTo(0, H * 0.25);
            for (let x = 0; x <= W; x += 60) {
                ctx.lineTo(x, H * 0.18 + Math.sin(x * 0.008 + t * 1.4) * 28);
            }
            ctx.lineTo(W, H * 0.36); ctx.lineTo(0, H * 0.36); ctx.closePath(); ctx.fill();
            ctx.restore();
        }

        // Sun / Moon with soft halo
        const sx = W * 0.8, sy = H * 0.2;
        const glow = ctx.createRadialGradient(sx, sy, 10, sx, sy, 105);
        glow.addColorStop(0, a.sun);
        glow.addColorStop(0.35, 'rgba(255,230,150,0.35)');
        glow.addColorStop(1, 'rgba(255,230,150,0)');
        ctx.fillStyle = glow;
        ctx.beginPath(); ctx.arc(sx, sy, 105, 0, Math.PI * 2); ctx.fill();

        // Distant Hot Air Balloons (Morning & Sunset)
        if (idx <= 1) {
            balloons.forEach((bl) => {
                const bx = ((bl.x - t * 9) % (W + 220) + (W + 220)) % (W + 220) - 80;
                const by = bl.y + Math.sin(t * 1.2 + bl.p) * 10;
                ctx.save(); ctx.translate(bx, by); ctx.globalAlpha = 0.72;
                ctx.fillStyle = bl.col; ctx.beginPath(); ctx.arc(0, 0, 14, 0, Math.PI * 2); ctx.fill();
                ctx.fillStyle = '#334155'; ctx.fillRect(-4, 17, 8, 6);
                ctx.strokeStyle = 'rgba(255,255,255,0.5)'; ctx.lineWidth = 1;
                ctx.beginPath(); ctx.moveTo(-6, 11); ctx.lineTo(-3, 17); ctx.moveTo(6, 11); ctx.lineTo(3, 17); ctx.stroke();
                ctx.restore();
            });
        }

        // Layered Volumetric Clouds
        clouds.forEach((c) => {
            ctx.save(); ctx.translate(c.x, c.y); ctx.scale(c.s, c.s);
            ctx.fillStyle = c.layer === 0 ? 'rgba(255,255,255,0.28)' : 'rgba(255,255,255,0.16)';
            ctx.beginPath();
            ctx.arc(0, 0, 28, 0, Math.PI * 2); ctx.arc(26, -10, 36, 0, Math.PI * 2);
            ctx.arc(58, -4, 30, 0, Math.PI * 2); ctx.arc(82, 4, 22, 0, Math.PI * 2);
            ctx.fill(); ctx.restore();
        });

        // Distant Rolling Campus Hills + Clocktower Silhouettes
        ctx.fillStyle = 'rgba(12, 32, 48, 0.22)';
        const base = H - 52;
        ctx.beginPath(); ctx.moveTo(0, base);
        for (let x = 0; x <= W + 80; x += 80) {
            ctx.lineTo(x, base - 34 - Math.sin((x + t * 14) * 0.012) * 18);
        }
        ctx.lineTo(W, base); ctx.closePath(); ctx.fill();

        ctx.fillStyle = 'rgba(10, 25, 38, 0.34)';
        for (let i = 0; i < Math.ceil(W / 160) + 2; i++) {
            const bx = i * 160 - ((t * 24) % 160);
            const bh = 42 + ((i * 41) % 52);
            ctx.fillRect(bx, base - bh, 74, bh);
            ctx.beginPath(); ctx.moveTo(bx - 6, base - bh); ctx.lineTo(bx + 37, base - bh - 24); ctx.lineTo(bx + 80, base - bh); ctx.fill();
            // Warm glowing library windows
            ctx.fillStyle = 'rgba(255,209,102,0.55)';
            ctx.fillRect(bx + 14, base - bh + 12, 10, 14);
            ctx.fillRect(bx + 46, base - bh + 12, 10, 14);
            ctx.fillStyle = 'rgba(10, 25, 38, 0.34)';
        }

        // Drifting Sakura Petals in Sunset Biome
        if (a.petals) {
            ctx.fillStyle = 'rgba(255, 200, 220, 0.78)';
            petals.forEach((pt) => {
                ctx.save(); ctx.translate(pt.x, pt.y); ctx.rotate(t * 2 + pt.p);
                ctx.beginPath(); ctx.ellipse(0, 0, pt.r * 1.6, pt.r * 0.8, 0, 0, Math.PI * 2); ctx.fill();
                ctx.restore();
            });
        }
    }

    const BOOK_COLORS = [
        ['#1c7c8c', '#125360', '#ffd166'],
        ['#e05a6d', '#9e2a3b', '#ffe082'],
        ['#4f6d9a', '#2c4163', '#7bf0ec'],
        ['#2e8b57', '#1a5c38', '#ffd166'],
    ];

    function drawBookStack(x, y, w, h, colorIdx, isTop) {
        if (h <= 0) return;
        const [main, dark, gold] = BOOK_COLORS[colorIdx % BOOK_COLORS.length];
        const bookH = 26, count = Math.ceil(h / bookH);
        ctx.save(); ctx.beginPath(); ctx.rect(x - 4, y, w + 8, h); ctx.clip();
        for (let i = 0; i < count; i++) {
            const by = isTop ? (y + h - (i + 1) * bookH) : (y + i * bookH);
            const shift = ((i % 3) - 1) * 2;
            const g = ctx.createLinearGradient(x, by, x + w, by);
            g.addColorStop(0, dark); g.addColorStop(0.25, main); g.addColorStop(0.85, main); g.addColorStop(1, dark);
            ctx.fillStyle = g; ctx.fillRect(x + shift, by + 1, w, bookH - 2);
            ctx.fillStyle = gold; ctx.fillRect(x + shift + 8, by + 6, w - 16, 3);
            ctx.fillStyle = 'rgba(255,255,255,0.22)'; ctx.fillRect(x + shift + 4, by + 2, 6, bookH - 4);
        }
        ctx.restore();
        const capY = isTop ? y + h - 14 : y;
        ctx.fillStyle = gold; ctx.fillRect(x - 5, capY, w + 10, 14);
        ctx.fillStyle = 'rgba(10,25,38,0.25)'; ctx.fillRect(x - 5, capY + 10, w + 10, 4);
    }

    function drawBird() {
        const skin = arcade.equipped();
        // Smooth ribbon trail
        for (let i = 0; i < bird.trail.length; i++) {
            const pt = bird.trail[i], ratio = i / bird.trail.length;
            ctx.fillStyle = rainbowTimer > 0
                ? `hsla(${(t * 360 + i * 24) % 360}, 95%, 65%, ${ratio * 0.7})`
                : (skin === 'garuda_emas' ? `rgba(255,209,102,${ratio * 0.6})` : `rgba(123,240,236,${ratio * 0.35})`);
            ctx.beginPath(); ctx.arc(pt.x, pt.y, bird.r * 0.56 * ratio, 0, Math.PI * 2); ctx.fill();
        }

        ctx.save();
        ctx.translate(bird.x, bird.y);
        ctx.rotate(bird.rot);
        ctx.scale(bird.squashX, bird.squashY);
        if (invulnTimer > 0 && Math.floor(t * 14) % 2 === 0) ctx.globalAlpha = 0.55;

        const r = bird.r;
        const bodyMain = skin === 'garuda_emas' ? '#f59e0b' : (skin === 'hantu_bijak' ? '#6366f1' : '#2bb5b2');
        const bodyBelly = skin === 'garuda_emas' ? '#fef08a' : (skin === 'hantu_bijak' ? '#e0e7ff' : '#fef3c7');
        const wingCol = skin === 'garuda_emas' ? '#fbbf24' : (skin === 'hantu_bijak' ? '#4338ca' : '#177e89');

        // Back Wing (depth layer)
        const wingAng = Math.sin(t * 16) * 0.35 - bird.wing * 0.95;
        ctx.save(); ctx.translate(4, -3); ctx.rotate(wingAng * 0.7 - 0.3);
        ctx.fillStyle = wingCol; ctx.beginPath(); ctx.ellipse(-2, 0, r * 0.55, r * 0.3, 0, 0, Math.PI * 2); ctx.fill();
        ctx.restore();

        // Dangling animated little feet
        ctx.strokeStyle = '#ff9f1c'; ctx.lineWidth = 2.5; ctx.lineCap = 'round';
        ctx.beginPath();
        ctx.moveTo(-4, r * 0.8); ctx.lineTo(-8, r * 1.18 + Math.sin(t * 12) * 2);
        ctx.moveTo(3, r * 0.82); ctx.lineTo(-1, r * 1.18 - Math.sin(t * 12) * 2);
        ctx.stroke();

        // Tail feathers (3 splayed feathers)
        ctx.fillStyle = wingCol;
        [-0.3, 0, 0.3].forEach((a) => {
            ctx.save(); ctx.translate(-r + 2, 1); ctx.rotate(a + Math.sin(t * 10) * 0.08);
            ctx.beginPath(); ctx.ellipse(-7, 0, 9, 3.5, 0, 0, Math.PI * 2); ctx.fill();
            ctx.restore();
        });

        // Glossy 3D-shaded Body
        const bg = ctx.createRadialGradient(-4, -6, 2, 0, 0, r * 1.25);
        bg.addColorStop(0, '#fff'); bg.addColorStop(0.24, bodyMain); bg.addColorStop(1, wingCol);
        ctx.fillStyle = bg; ctx.beginPath(); ctx.ellipse(0, 0, r * 1.18, r * 0.96, 0, 0, Math.PI * 2); ctx.fill();

        // Soft Belly + rosy cheek
        ctx.fillStyle = bodyBelly; ctx.beginPath(); ctx.ellipse(4, r * 0.28, r * 0.74, r * 0.52, 0, 0, Math.PI * 2); ctx.fill();
        ctx.fillStyle = 'rgba(255, 118, 130, 0.45)'; ctx.beginPath(); ctx.ellipse(r * 0.32, r * 0.14, 4.5, 3, 0, 0, Math.PI * 2); ctx.fill();

        // Articulated Front Wing with 3 layered feather tips
        ctx.save(); ctx.translate(-4, 2); ctx.rotate(wingAng);
        ctx.fillStyle = wingCol; ctx.beginPath(); ctx.ellipse(-3, 0, r * 0.74, r * 0.42, -0.2, 0, Math.PI * 2); ctx.fill();
        ctx.fillStyle = '#ffd166'; ctx.beginPath(); ctx.ellipse(-7, 1, r * 0.4, r * 0.22, -0.2, 0, Math.PI * 2); ctx.fill();
        ctx.restore();

        // Beak (top + bottom mandible)
        ctx.fillStyle = '#ff9f1c'; ctx.beginPath(); ctx.moveTo(r * 0.9, -4); ctx.lineTo(r * 1.68, 1); ctx.lineTo(r * 0.9, 5); ctx.closePath(); ctx.fill();
        ctx.fillStyle = '#e67e22'; ctx.beginPath(); ctx.moveTo(r * 0.9, 4); ctx.lineTo(r * 1.45, 5); ctx.lineTo(r * 0.9, 8); ctx.closePath(); ctx.fill();

        // Expressive Blinking Eye
        if (bird.blinking > 0) {
            ctx.strokeStyle = '#0f2532'; ctx.lineWidth = 2.5;
            ctx.beginPath(); ctx.arc(r * 0.45, -r * 0.18, r * 0.22, 0.1, Math.PI - 0.1); ctx.stroke();
        } else {
            ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.arc(r * 0.45, -r * 0.22, r * 0.35, 0, Math.PI * 2); ctx.fill();
            ctx.fillStyle = '#0f2532'; ctx.beginPath(); ctx.arc(r * 0.55, -r * 0.22, r * 0.18, 0, Math.PI * 2); ctx.fill();
            ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.arc(r * 0.62, -r * 0.31, r * 0.08, 0, Math.PI * 2); ctx.fill();
        }

        // Graduation Cap with physics-swaying gold tassel
        ctx.fillStyle = '#16242f';
        ctx.beginPath(); ctx.moveTo(-r * 0.72, -r * 0.85); ctx.lineTo(r * 0.1, -r * 1.34); ctx.lineTo(r * 0.86, -r * 0.85); ctx.lineTo(r * 0.1, -r * 0.55); ctx.closePath(); ctx.fill();
        ctx.strokeStyle = '#ffd166'; ctx.lineWidth = 2.2;
        ctx.beginPath(); ctx.moveTo(r * 0.1, -r * 0.95); ctx.lineTo(-r * 0.6, -r * 0.62 + bird.tasselAng * 8); ctx.stroke();
        ctx.fillStyle = '#ffd166'; ctx.beginPath(); ctx.arc(-r * 0.6, -r * 0.62 + bird.tasselAng * 8, 3, 0, Math.PI * 2); ctx.fill();

        // Shield / Rainbow Aura
        if (shieldActive || rainbowTimer > 0) {
            ctx.strokeStyle = rainbowTimer > 0 ? `hsl(${(t * 360) % 360}, 95%, 65%)` : '#7bf0ec';
            ctx.lineWidth = 3;
            ctx.fillStyle = rainbowTimer > 0 ? 'rgba(255,209,102,0.16)' : 'rgba(123,240,236,0.18)';
            ctx.beginPath(); ctx.arc(0, 0, r * 1.58, 0, Math.PI * 2); ctx.fill(); ctx.stroke();
        }
        ctx.restore();
    }

    let last = performance.now();
    function loop(now) {
        const dt = Math.min(0.033, (now - last) / 1000);
        last = now; t += dt;

        clouds.forEach((c) => { c.x -= c.v * dt; if (c.x < -140) c.x = W + 100; });
        petals.forEach((pt) => { pt.x += pt.vx * dt; pt.y += pt.vy * dt; if (pt.x < -20) pt.x = W + 20; if (pt.y > H) pt.y = -20; });

        // Smooth squash-and-stretch spring recovery + natural blink
        bird.squashX += (1 - bird.squashX) * Math.min(1, dt * 11);
        bird.squashY += (1 - bird.squashY) * Math.min(1, dt * 11);
        bird.tasselAng += (Math.sin(t * 8) * 0.4 + bird.vy * 0.0012 - bird.tasselAng) * Math.min(1, dt * 10);
        bird.blinkTimer -= dt;
        if (bird.blinkTimer <= 0) { bird.blinking = 0.14; bird.blinkTimer = 2.4 + Math.random() * 2.5; }
        if (bird.blinking > 0) bird.blinking -= dt;
        if (scorePop > 0) {
            scorePop = Math.max(0, scorePop - dt * 5);
            elScoreNum.style.transform = `scale(${1 + scorePop * 0.22})`;
        }

        if (mode === 'ready') {
            bird.y = H * 0.46 + Math.sin(t * 5) * 10;
            bird.rot = Math.sin(t * 5) * 0.08;
        } else if (mode === 'play') {
            bird.wing = Math.max(0, bird.wing - dt * 4.5);
            if (invulnTimer > 0) invulnTimer -= dt;
            if (rainbowTimer > 0) {
                rainbowTimer -= dt;
                elScoreSub.style.display = 'inline-block';
                elScoreSub.textContent = `🌈 ${Math.ceil(rainbowTimer)}s`;
            } else if (streak >= 2) {
                elScoreSub.style.display = 'inline-block';
                elScoreSub.textContent = `🔥 x${streak}`;
            } else {
                elScoreSub.style.display = 'none';
            }

            const d = curDiff();
            bird.vy += d.gravity * dt;
            bird.y += bird.vy * dt;
            bird.rot = Math.max(-0.48, Math.min(1.05, bird.vy / 520));
            bird.trail.push({ x: bird.x - 10, y: bird.y });
            if (bird.trail.length > 16) bird.trail.shift();

            const speed = (Math.min(d.maxSpeed, d.baseSpeed + score * d.speedRamp) * (slowmoActive ? 0.85 : 1)) * (rainbowTimer > 0 ? 1.45 : 1);
            if (bird.y + bird.r >= H - 52) { bird.y = H - 52 - bird.r; handleCrash(); }
            if (bird.y - bird.r < 0) { bird.y = bird.r; bird.vy = 40; }

            for (let i = pipes.length - 1; i >= 0; i--) {
                const p = pipes[i]; p.x -= speed * dt;
                if (p.moving) p.gapY = p.baseGapY + Math.sin(t * 2.1 + p.phase) * p.amp;
                if (bird.x + bird.r * 0.8 > p.x && bird.x - bird.r * 0.8 < p.x + p.w) {
                    if (p.isQuiz) {
                        const inTop = bird.y > p.topGapY - p.gapH / 2 && bird.y < p.topGapY + p.gapH / 2;
                        const inBot = bird.y > p.botGapY - p.gapH / 2 && bird.y < p.botGapY + p.gapH / 2;
                        if (!inTop && !inBot) handleCrash();
                        else if (!p.passed && bird.x > p.x + p.w * 0.45) {
                            p.passed = true;
                            if ((inTop ? 'a' : 'b') === p.q.ans) {
                                quizCorrect++;
                                rainbowTimer = 5 + arcade.level('upg_fever_dur');
                                addScore(5, '+5 🌈', '#7bf0ec');
                                sfx.play('quiz_ok');
                                spawnShockwave(bird.x, bird.y, '#ffd166', 96);
                                spawnParticles(bird.x, bird.y, '#ffd166', 28, 320);
                            } else {
                                addScore(1, '+1', '#ff9f1c');
                                sfx.play('quiz_no');
                            }
                        }
                    } else if (bird.y - bird.r * 0.76 < p.gapY - p.gapH / 2 || bird.y + bird.r * 0.76 > p.gapY + p.gapH / 2) {
                        if (rainbowTimer > 0) { p.passed = true; shake = 8; sfx.play('boom'); spawnShockwave(p.x + p.w / 2, bird.y, '#ffd166', 74); spawnParticles(p.x + p.w / 2, bird.y, '#ffd166', 18, 280); }
                        else handleCrash();
                    }
                }
                if (!p.isQuiz && !p.passed && p.x + p.w < bird.x) { p.passed = true; addScore(1); sfx.play('coin'); }
                if (p.x + p.w < -40) {
                    pipes.splice(i, 1);
                    const rightmost = pipes.reduce((m, item) => Math.max(m, item.x), W);
                    spawnPipe(rightmost + Math.max(d.spacing, Math.min(350, W * 0.46)));
                }
            }

            const magRadius = 40 + arcade.level('upg_ring_magnet') * 22;
            for (let i = rings.length - 1; i >= 0; i--) {
                const rg = rings[i]; rg.x -= speed * dt; rg.spin += dt * 4;
                const dx = bird.x - rg.x, dy = bird.y - rg.y, d = Math.hypot(dx, dy);
                if (!rg.taken && d < magRadius + 40 && d > 1) { rg.x += (dx / d) * 240 * dt; rg.y += (dy / d) * 240 * dt; }
                if (!rg.taken && d < bird.r + rg.r + 6) {
                    rg.taken = true; streak++;
                    addScore(3, `+3 ★`, '#ffd166');
                    sfx.play('ring');
                    spawnShockwave(rg.x, rg.y, '#ffd166', 54);
                    spawnParticles(rg.x, rg.y, '#ffd166', 18, 220);
                }
                if (rg.x < -30 || rg.taken) rings.splice(i, 1);
            }
        }

        for (let i = particles.length - 1; i >= 0; i--) { const pt = particles[i]; pt.x += pt.vx * dt; pt.y += pt.vy * dt; pt.vy += 320 * dt; pt.life -= dt; if (pt.life <= 0) particles.splice(i, 1); }
        for (let i = feathers.length - 1; i >= 0; i--) { const f = feathers[i]; f.x += f.vx * dt; f.y += f.vy * dt; f.vy += 60 * dt; f.rot += f.vr * dt; f.life -= dt; if (f.life <= 0) feathers.splice(i, 1); }
        for (let i = shockwaves.length - 1; i >= 0; i--) {
            const sw = shockwaves[i];
            sw.life -= dt;
            sw.r = 10 + (1 - sw.life / sw.maxLife) * sw.maxR;
            if (sw.life <= 0) shockwaves.splice(i, 1);
        }
        for (let i = popups.length - 1; i >= 0; i--) { popups[i].y -= 48 * dt; popups[i].life -= dt; popups[i].scale += (1 - popups[i].scale) * Math.min(1, dt * 8); if (popups[i].life <= 0) popups.splice(i, 1); }

        ctx.save();
        if (shake > 0.3) { ctx.translate((Math.random() - 0.5) * shake, (Math.random() - 0.5) * shake); shake *= 0.86; }
        drawSky();

        // Rainbow Dash cinematic speed streaks
        if (rainbowTimer > 0 && mode === 'play') {
            ctx.save();
            ctx.strokeStyle = `hsla(${(t * 280) % 360}, 95%, 70%, 0.28)`;
            ctx.lineWidth = 2.5;
            for (let i = 0; i < 8; i++) {
                const sy = ((i * 97 + t * 40) % (H - 80)) + 20;
                const sx = W - ((t * 950 + i * 210) % (W + 180));
                ctx.beginPath(); ctx.moveTo(sx, sy); ctx.lineTo(sx + 90, sy); ctx.stroke();
            }
            ctx.restore();
        }

        let activeQuiz = null;
        pipes.forEach((p) => {
            if (p.isQuiz) {
                if (!p.passed && p.x < W + 60 && p.x + p.w > bird.x - 20) activeQuiz = p;
                drawBookStack(p.x, 0, p.w, p.topGapY - p.gapH / 2, 0, true);
                drawBookStack(p.x, p.topGapY + p.gapH / 2, p.w, Math.max(0, (p.botGapY - p.gapH / 2) - (p.topGapY + p.gapH / 2)), 1, false);
                drawBookStack(p.x, p.botGapY + p.gapH / 2, p.w, H - 52 - (p.botGapY + p.gapH / 2), 2, false);
                ctx.fillStyle = 'rgba(53,181,178,0.28)'; ctx.fillRect(p.x + 8, p.topGapY - p.gapH / 2, p.w - 16, p.gapH);
                ctx.fillStyle = 'rgba(247,183,49,0.28)'; ctx.fillRect(p.x + 8, p.botGapY - p.gapH / 2, p.w - 16, p.gapH);
                ctx.fillStyle = '#fff'; ctx.font = '800 18px "Plus Jakarta Sans", system-ui, sans-serif'; ctx.textAlign = 'center';
                ctx.fillText('A', p.x + p.w / 2, p.topGapY + 6); ctx.fillText('B', p.x + p.w / 2, p.botGapY + 6);
            } else {
                drawBookStack(p.x, 0, p.w, p.gapY - p.gapH / 2, p.colorIdx, true);
                drawBookStack(p.x, p.gapY + p.gapH / 2, p.w, H - 52 - (p.gapY + p.gapH / 2), p.colorIdx, false);
            }
        });

        rings.forEach((rg) => {
            ctx.save(); ctx.translate(rg.x, rg.y); ctx.scale(0.55 + Math.abs(Math.cos(rg.spin)) * 0.45, 1);
            ctx.shadowColor = '#ffd166'; ctx.shadowBlur = 12;
            ctx.strokeStyle = '#f59e0b'; ctx.lineWidth = 6; ctx.beginPath(); ctx.arc(0, 0, rg.r, 0, Math.PI * 2); ctx.stroke();
            ctx.strokeStyle = '#fef08a'; ctx.lineWidth = 2.5; ctx.beginPath(); ctx.arc(0, 0, rg.r, 0, Math.PI * 2); ctx.stroke();
            ctx.restore();
        });

        ctx.fillStyle = '#1b4332'; ctx.fillRect(0, H - 52, W, 52);
        ctx.fillStyle = '#40916c'; ctx.fillRect(0, H - 52, W, 12);
        ctx.fillStyle = '#ffd166';
        for (let i = -1; i < Math.ceil(W / 44) + 2; i++) ctx.fillRect(i * 44 - ((t * 170) % 44), H - 40, 20, 4);

        // Drifting Shed Feathers
        feathers.forEach((f) => {
            ctx.save(); ctx.globalAlpha = Math.max(0, f.life); ctx.translate(f.x, f.y); ctx.rotate(f.rot);
            ctx.fillStyle = f.color; ctx.beginPath(); ctx.ellipse(0, 0, 6, 2.5, 0, 0, Math.PI * 2); ctx.fill();
            ctx.restore();
        });
        ctx.globalAlpha = 1;

        if (mode !== 'menu') drawBird();

        // Expanding Shockwave Rings
        shockwaves.forEach((sw) => {
            ctx.save();
            ctx.globalAlpha = Math.max(0, sw.life / sw.maxLife);
            ctx.strokeStyle = sw.color;
            ctx.lineWidth = 3.5;
            ctx.beginPath(); ctx.arc(sw.x, sw.y, sw.r, 0, Math.PI * 2); ctx.stroke();
            ctx.restore();
        });

        if (activeQuiz && mode === 'play') {
            elScoreSub.style.display = 'none';
            const bw = Math.min(W - 28, 490), bx = (W - bw) / 2, by = 126;
            const qbg = ctx.createLinearGradient(0, by, 0, by + 76);
            qbg.addColorStop(0, 'rgba(18, 46, 68, 0.94)'); qbg.addColorStop(1, 'rgba(10, 25, 38, 0.96)');
            ctx.fillStyle = qbg; ctx.strokeStyle = '#ffd166'; ctx.lineWidth = 2.5;
            ctx.beginPath(); ctx.roundRect(bx, by, bw, 76, 20); ctx.fill(); ctx.stroke();
            arcade.drawText(ctx, `⚡ ${activeQuiz.q.q}`, W / 2, by + 25, { size: 15, color: '#fff7cc', colorBottom: '#ffd166', strokeWidth: 4 });
            arcade.drawText(ctx, `⬆ A: ${activeQuiz.q.a}   ·   ⬇ B: ${activeQuiz.q.b}`, W / 2, by + 54, { size: 13, color: '#e0f7fa', colorBottom: '#7bf0ec', strokeWidth: 3 });
        }

        particles.forEach((pt) => { ctx.globalAlpha = Math.max(0, pt.life / pt.maxLife); ctx.fillStyle = pt.color; ctx.beginPath(); ctx.arc(pt.x, pt.y, pt.r, 0, Math.PI * 2); ctx.fill(); });
        ctx.globalAlpha = 1;
        popups.forEach((pp) => {
            arcade.drawText(ctx, pp.text, pp.x, pp.y, {
                size: 20, color: '#fff', colorBottom: pp.color, scale: pp.scale, alpha: Math.min(1, pp.life * 1.5), tilt: -0.04,
            });
        });

        if (mode === 'ready') {
            const bob = Math.sin(t * 6) * 6;
            ctx.save();
            ctx.translate(W / 2, H * 0.65 + bob);
            ctx.fillStyle = 'rgba(15, 37, 50, 0.72)';
            ctx.strokeStyle = '#ffd166'; ctx.lineWidth = 2.5;
            ctx.beginPath(); ctx.roundRect(-84, -22, 168, 44, 22); ctx.fill(); ctx.stroke();
            arcade.drawText(ctx, '▲ TAP / SPASI', 0, 2, { size: 16, color: '#fff7cc', colorBottom: '#f59e0b', strokeWidth: 4 });
            ctx.restore();
        }

        ctx.restore();
        requestAnimationFrame(loop);
    }
    requestAnimationFrame(loop);

    canvas.addEventListener('pointerdown', (e) => { e.preventDefault(); flap(); });
    window.addEventListener('keydown', (e) => {
        if ((e.code === 'Space' || e.code === 'ArrowUp' || e.key.toLowerCase() === 'w') && (mode === 'ready' || mode === 'play')) {
            e.preventDefault(); flap();
        }
    });
    document.getElementById('btn-play').onclick = () => startGame();
    document.getElementById('btn-again').onclick = () => startGame();
    // Beranda game (revisi 2026-12-10): selesai satu sesi, kembali ke layar awal dulu, bukan langsung main lagi.
    document.getElementById('btn-go-home').onclick = () => { mode = 'menu'; elGo.classList.add('hidden'); elScoreBanner.style.display = 'none'; elMenu.classList.remove('hidden'); };

    // Resume (revisi 2026-12-05): keep the run while it is playable; offer it back after a sudden exit.
    arcade.trackRun(() => ((mode === 'play' || mode === 'ready') && score > 0 ? {
        score, streak, quiz_correct: quizCorrect, used_free_revive: usedFreeRevive, pipe_count: pipeCount,
        difficulty, shield: shieldActive, slowmo: slowmoActive,
    } : null));
    const pending = arcade.pendingRun();
    if (pending) {
        arcade.askResume({ text: `Skor ${pending.score} (${(DIFFS[pending.difficulty] || DIFFS.easy).label}) masih tersimpan. Lanjut dari situ atau mulai dari awal?` })
            .then((keep) => { if (keep) startGame(pending); });
    }
    document.getElementById('btn-shop').onclick = document.getElementById('btn-menu-shop').onclick = document.getElementById('btn-go-shop').onclick = () => arcade.openShop();
    document.getElementById('btn-lb').onclick = document.getElementById('btn-menu-lb').onclick = document.getElementById('btn-go-lb').onclick = () => arcade.openLeaderboard();
    elMute.onclick = () => { sfx.toggleMute(); renderHUD(arcade.getState()); };
    // Revisi 2026-12-10: menang = lewati 5 pilar; pilihan kesulitan terbuka setelah menang pertama.
    arcade.goal(5, 'lewati 5 pilar');
})();
