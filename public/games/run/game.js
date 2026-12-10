(function () {
    const arcade = window.SkularArcade.create('skular-run');
    const sfx = arcade.sfx;

    const canvas = document.getElementById('game-canvas');
    const ctx = canvas.getContext('2d');

    const elDiamonds = document.getElementById('hud-diamonds');
    const elBest = document.getElementById('hud-best');
    const elScoreBanner = document.getElementById('score-banner');
    const elScoreNum = document.getElementById('score-num');
    const elScoreSub = document.getElementById('score-sub');
    const elBoardBtn = document.getElementById('btn-board');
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

    // Difficulty Presets (Santai / Normal / Pro — genuinely comfortable & progressive!)
    const DIFFS = {
        easy: { label: 'Santai', baseSpeed: 7, maxSpeed: 12, ramp: 0.0035, gapMin: 21, gapBase: 27, stumbles: 3, mult: 1.0 },
        normal: { label: 'Normal', baseSpeed: 10.8, maxSpeed: 18.5, ramp: 0.007, gapMin: 16, gapBase: 21, stumbles: 1, mult: 1.3 },
        pro: { label: 'Pro', baseSpeed: 14.2, maxSpeed: 24.5, ramp: 0.01, gapMin: 14, gapBase: 18, stumbles: 0, mult: 1.75 },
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

    // Adaptive Driving Synth Groove (strictly 20% soft warm background)
    const Music = (function () {
        const AC = window.AudioContext || window.webkitAudioContext;
        let ac = null, lp = null, timer = null, step = 0;
        const BASS = [110, 110, 130.81, 146.83, 164.81, 146.83, 130.81, 98];
        const LEAD = [440, 523.25, 659.25, 587.33, 523.25, 440, 392, 440];
        function note(f, d, type, v) {
            if (!ac || !lp || sfx.isMuted()) return;
            const now = ac.currentTime, o = ac.createOscillator(), g = ac.createGain();
            o.type = type; o.frequency.setValueAtTime(f, now);
            g.gain.setValueAtTime(0.0001, now);
            g.gain.exponentialRampToValueAtTime(v, now + 0.012);
            g.gain.exponentialRampToValueAtTime(0.0001, now + d);
            o.connect(g).connect(lp); o.start(now); o.stop(now + d + 0.02);
        }
        function tick() {
            if (mode !== 'play' || sfx.isMuted()) return;
            if (!ac && AC) {
                ac = new AC();
                lp = ac.createBiquadFilter();
                lp.type = 'lowpass';
                lp.frequency.value = 1650;
                lp.connect(ac.destination);
            }
            if (!ac) return;
            if (ac.state === 'suspended') ac.resume().catch(() => {});
            const bpm = Math.min(150, 114 + Math.floor(distance / 90) * 4 + (jetpackTimer > 0 ? 16 : 0));
            const intMs = (60 / bpm / 2) * 1000;
            note(BASS[step % BASS.length], 0.14, 'triangle', 0.012);
            if (step % 2 === 0) note(88, 0.08, 'sine', 0.018);
            if (step % 2 === 1) note(1500, 0.025, 'triangle', 0.004);
            if (distance > 90 || jetpackTimer > 0) note(LEAD[step % LEAD.length] * (jetpackTimer > 0 ? 1.5 : 1), 0.11, 'sine', 0.012);
            step++;
            timer = setTimeout(tick, intMs);
        }
        return { start() { clearTimeout(timer); step = 0; timer = setTimeout(tick, 100); }, stop() { clearTimeout(timer); } };
    })();

    const armed = { boost_board: false, boost_headstart: false };

    function renderHUD(st) {
        elDiamonds.textContent = `💎 ${Number(st.diamonds || 0).toLocaleString('id-ID')}`;
        elBest.textContent = `🏆 ${Number(st.best_score || 0).toLocaleString('id-ID')}`;
        elMute.textContent = sfx.isMuted() ? '🔇' : '🔊';
        elBoardBtn.textContent = `🛹 Hoverboard (${arcade.qty('boost_board')})`;

        elMenuBoosters.innerHTML = ['boost_board', 'boost_headstart'].map((key) => {
            const item = st.inventory?.[key];
            if (!item) return '';
            const qty = item.quantity || 0;
            if (qty <= 0) armed[key] = false;
            const on = armed[key] && qty > 0;
            return `<button type="button" class="arc-boost-chip ${on ? 'on' : ''}" data-boost="${key}">
                ${key === 'boost_board' ? '🛹' : '🚀'} ${item.name} (${qty})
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

    // True 3D Perspective Camera (Subway Surfers close-up framing!)
    let camTilt = 0;
    let camY = 0;
    function project(laneX, worldY, z) {
        const focal = 4.9;
        const depth = Math.max(0.65, z + focal);
        const scale = focal / depth;
        const horizonY = H * 0.25 + camY * 22;
        const groundBase = H * 0.88 + camY * 42;
        const roadHalf = Math.min(W * 0.46, 300);
        const px = W * 0.5 + laneX * (roadHalf * 0.68) * scale + camTilt * (1 - scale) * 24;
        const py = horizonY + (groundBase - horizonY) * scale - worldY * 155 * scale;
        return { x: px, y: py, s: scale };
    }

    // Helper: draw extruded 3D Box in world space (lane center X, bottom Y, zNear -> zFar, width in lanes, height in worldY)
    function drawBox3D(cx, yBot, zNear, zFar, halfW, height, colors) {
        const zn = Math.max(-0.5, zNear);
        const zf = Math.min(54, zFar);
        if (zf <= zn) return;

        const nBL = project(cx - halfW, yBot, zn);
        const nBR = project(cx + halfW, yBot, zn);
        const nTL = project(cx - halfW, yBot + height, zn);
        const nTR = project(cx + halfW, yBot + height, zn);

        const fBL = project(cx - halfW, yBot, zf);
        const fBR = project(cx + halfW, yBot, zf);
        const fTL = project(cx - halfW, yBot + height, zf);
        const fTR = project(cx + halfW, yBot + height, zf);

        // Visible side wall (left if object is right of camera, right if left of camera)
        if (cx > 0.05) {
            ctx.fillStyle = colors.side;
            ctx.beginPath();
            ctx.moveTo(nBL.x, nBL.y); ctx.lineTo(fBL.x, fBL.y); ctx.lineTo(fTL.x, fTL.y); ctx.lineTo(nTL.x, nTL.y);
            ctx.closePath(); ctx.fill();
            if (colors.sideWindows) {
                for (let w = 0; w < 3; w++) {
                    const t0 = 0.14 + w * 0.28, t1 = t0 + 0.18;
                    const z0 = zn + (zf - zn) * t0, z1 = zn + (zf - zn) * t1;
                    const a = project(cx - halfW, yBot + height * 0.42, z0);
                    const b = project(cx - halfW, yBot + height * 0.42, z1);
                    const c = project(cx - halfW, yBot + height * 0.78, z1);
                    const d = project(cx - halfW, yBot + height * 0.78, z0);
                    ctx.fillStyle = colors.sideWindows;
                    ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(b.x, b.y); ctx.lineTo(c.x, c.y); ctx.lineTo(d.x, d.y); ctx.closePath(); ctx.fill();
                }
            }
        } else if (cx < -0.05) {
            ctx.fillStyle = colors.side;
            ctx.beginPath();
            ctx.moveTo(nBR.x, nBR.y); ctx.lineTo(fBR.x, fBR.y); ctx.lineTo(fTR.x, fTR.y); ctx.lineTo(nTR.x, nTR.y);
            ctx.closePath(); ctx.fill();
            if (colors.sideWindows) {
                for (let w = 0; w < 3; w++) {
                    const t0 = 0.14 + w * 0.28, t1 = t0 + 0.18;
                    const z0 = zn + (zf - zn) * t0, z1 = zn + (zf - zn) * t1;
                    const a = project(cx + halfW, yBot + height * 0.42, z0);
                    const b = project(cx + halfW, yBot + height * 0.42, z1);
                    const c = project(cx + halfW, yBot + height * 0.78, z1);
                    const d = project(cx + halfW, yBot + height * 0.78, z0);
                    ctx.fillStyle = colors.sideWindows;
                    ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(b.x, b.y); ctx.lineTo(c.x, c.y); ctx.lineTo(d.x, d.y); ctx.closePath(); ctx.fill();
                }
            }
        }

        // Top Roof Face
        ctx.fillStyle = colors.top;
        ctx.beginPath();
        ctx.moveTo(nTL.x, nTL.y); ctx.lineTo(nTR.x, nTR.y); ctx.lineTo(fTR.x, fTR.y); ctx.lineTo(fTL.x, fTL.y);
        ctx.closePath(); ctx.fill();
        if (colors.roofAccent) {
            ctx.strokeStyle = colors.roofAccent;
            ctx.lineWidth = Math.max(1, 2 * nTL.s);
            ctx.stroke();
        }

        // Front Face (if in front of camera)
        if (zNear > -0.45) {
            const g = ctx.createLinearGradient(nTL.x, nTL.y, nBR.x, nBR.y);
            g.addColorStop(0, colors.frontLight || colors.front);
            g.addColorStop(1, colors.front);
            ctx.fillStyle = g;
            ctx.beginPath();
            ctx.moveTo(nTL.x, nTL.y); ctx.lineTo(nTR.x, nTR.y); ctx.lineTo(nBR.x, nBR.y); ctx.lineTo(nBL.x, nBL.y);
            ctx.closePath(); ctx.fill();
        }
        return { nBL, nBR, nTL, nTR, fTL, fTR };
    }

    let mode = 'menu', score = 0, distance = 0, coinsRun = 0, quizCorrect = 0, t = 0, shake = 0;
    let usedFreeRevive = false, nextSpawnZ = 18, nextQuizDist = 200;
    let invuln = 0, magnetTimer = 0, jetpackTimer = 0, feverTimer = 0, boardTimer = 0;
    let chaserDist = 0, stumblesLeft = 2, stepDustTimer = 0;

    const player = {
        lane: 0, x: 0, y: 0, vy: 0, groundY: 0, slide: 0,
        flip: 0, squashX: 1, squashY: 1, stumbleAnim: 0, laneHop: 0,
        wasAirborne: false, stepPhase: 0, lastStepSign: 1,
    };
    const entities = [], props = [], arches = [], particles = [], popups = [], shockwaves = [];
    const clouds = Array.from({ length: 6 }, (_, i) => ({ x: (i * 270) % 1400, y: 38 + (i % 3) * 28, s: 0.6 + (i % 3) * 0.25 }));

    function spawnShockwave(x, y, color = '#7bf0ec', maxR = 85) {
        shockwaves.push({ x, y, r: 12, maxR, life: 0.42, maxLife: 0.42, color });
    }
    function spawnBurst(x, y, color, count = 16) {
        for (let i = 0; i < count; i++) {
            const a = (Math.PI * 2 * i) / count + Math.random() * 0.4;
            const sp = 110 + Math.random() * 190;
            particles.push({ x, y, vx: Math.cos(a) * sp, vy: Math.sin(a) * sp - 40, r: 3 + Math.random() * 3, life: 0.65, color });
        }
    }
    function addPopup(text, color = '#ffd166') {
        popups.push({ x: W * 0.5, y: H * 0.52, text, color, life: 0.85, scale: 1.35, tilt: (Math.random() - 0.5) * 0.08 });
    }
    function baseMultiplier() {
        let m = (1 + arcade.level('upg_mult') * 0.25) * curDiff().mult;
        if (arcade.equipped() === 'wanara_dash') m += 0.15;
        if (feverTimer > 0) m *= 2;
        return m;
    }

    function seedEnvironment() {
        props.length = 0;
        arches.length = 0;
        for (let z = 3; z <= 54; z += 7.5) {
            [-1, 1].forEach((side) => {
                props.push({
                    side, z,
                    kind: Math.random() < 0.62 ? 'building' : 'tree',
                    h: 1.6 + Math.random() * 2.2,
                    palette: [
                        { front: '#1c4d68', frontLight: '#286c8f', side: '#123346', top: '#3585a8', win: 'rgba(255,219,115,0.68)' },
                        { front: '#2f5266', frontLight: '#426e85', side: '#1e3745', top: '#548aa3', win: 'rgba(123,240,236,0.58)' },
                        { front: '#7c3a4c', frontLight: '#9e4c62', side: '#522431', top: '#b86379', win: 'rgba(255,232,163,0.68)' },
                    ][Math.floor(Math.random() * 3)],
                });
            });
        }
        for (let z = 14; z <= 56; z += 18) arches.push({ z });
    }

    function spawnPattern(z) {
        const d = curDiff();
        if (distance >= nextQuizDist) {
            nextQuizDist = distance + 250;
            entities.push({ kind: 'quiz_gate', z: z + 10, q: arcade.nextQuestion(), resolved: false });
            return z + 28;
        }

        const lanes = [-1, 0, 1];
        const openLane = lanes[Math.floor(Math.random() * 3)];

        lanes.forEach((ln) => {
            if (ln === openLane) {
                for (let c = 0; c < 4; c++) {
                    entities.push({ kind: 'coin', lane: ln, y: 0.25, z: z + c * 2.3, taken: false });
                }
                if (Math.random() < 0.2) {
                    entities.push({ kind: Math.random() < 0.58 ? 'magnet' : 'jetpack', lane: ln, y: 0.45, z: z + 10.2, taken: false });
                }
                return;
            }
            const roll = Math.random();
            if (roll < (difficulty === 'easy' ? 0.24 : 0.35)) {
                const hasRamp = Math.random() < 0.58;
                const trainLen = 8.5;
                if (hasRamp) {
                    entities.push({ kind: 'ramp', lane: ln, z: z - 3.6, len: 3.6 });
                    for (let c = 0; c < 3; c++) entities.push({ kind: 'coin', lane: ln, y: 1.72, z: z + 1 + c * 2.3, taken: false });
                }
                entities.push({
                    kind: 'train', lane: ln, z, len: trainLen, hit: false, near: false, hasRamp,
                    theme: Math.random() < 0.5 ? 'teal' : 'coral',
                });
            } else if (roll < 0.68) {
                entities.push({ kind: 'barrier', lane: ln, z, hit: false, near: false });
                entities.push({ kind: 'coin', lane: ln, y: 0.95, z: z - 1.1, taken: false });
                entities.push({ kind: 'coin', lane: ln, y: 1.22, z, taken: false });
                entities.push({ kind: 'coin', lane: ln, y: 0.95, z: z + 1.1, taken: false });
            } else {
                entities.push({ kind: 'gate', lane: ln, z, hit: false, near: false });
                entities.push({ kind: 'coin', lane: ln, y: 0.2, z, taken: false });
            }
        });

        return z + Math.max(d.gapMin, d.gapBase - Math.min(4.5, distance / 380));
    }

    function setDifficulty(key) {
        if (!DIFFS[key]) return;
        difficulty = key;
        document.querySelectorAll('#menu-diff [data-diff]').forEach((b) => b.classList.toggle('active', b.dataset.diff === key));
    }

    /** resume: a snapshot from arcade.pendingRun() to continue a paused run (progress kept, fresh track, 3-2-1). */
    async function startGame(resume = null) {
        elMenu.classList.add('hidden');
        elGo.classList.add('hidden');
        elScoreBanner.style.display = 'block';
        elBoardBtn.style.display = 'inline-flex';
        arcade.clearRun();

        boardTimer = arcade.equipped() === 'cyber_scholar' ? 18 : 0;
        jetpackTimer = 0; feverTimer = 0;
        if (resume) {
            setDifficulty(resume.difficulty);
            boardTimer = Number(resume.board) || 0; feverTimer = Number(resume.fever) || 0;
        } else {
            if (armed.boost_board && arcade.qty('boost_board') > 0 && await arcade.consume('boost_board')) { boardTimer = 22; sfx.play('shield'); }
            armed.boost_board = false;
            if (armed.boost_headstart && arcade.qty('boost_headstart') > 0 && await arcade.consume('boost_headstart')) { jetpackTimer = 6.5; feverTimer = 6.5; sfx.play('levelup'); }
            armed.boost_headstart = false;
        }

        score = 0; distance = 0; coinsRun = 0; quizCorrect = 0;
        usedFreeRevive = false; invuln = 0; magnetTimer = 0;
        chaserDist = 3.2; stumblesLeft = curDiff().stumbles;
        nextQuizDist = 190;
        if (resume) {
            score = Number(resume.score) || 0; distance = Number(resume.distance) || 0; coinsRun = Number(resume.coins) || 0;
            quizCorrect = Number(resume.quiz_correct) || 0; usedFreeRevive = !!resume.used_free_revive;
            stumblesLeft = Number.isFinite(resume.stumbles) ? resume.stumbles : stumblesLeft;
            nextQuizDist = Math.max(distance + 60, Number(resume.next_quiz) || 0);
            magnetTimer = Number(resume.magnet) || 0;
        }
        entities.length = 0; particles.length = 0; popups.length = 0; shockwaves.length = 0;
        seedEnvironment();

        player.lane = 0; player.x = 0; player.y = jetpackTimer > 0 ? 1.9 : 0; player.vy = 0; player.groundY = 0;
        player.slide = 0; player.flip = 0; player.squashX = 1; player.squashY = 1; player.stumbleAnim = 0; player.laneHop = 0;
        let z = 20;
        for (let i = 0; i < 5; i++) z = spawnPattern(z);
        nextSpawnZ = z;
        if (resume) {
            mode = 'paused';
            renderHUD(arcade.getState());
            await arcade.countdown();
            invuln = 1.5;
        }
        mode = 'play';
        Music.start();
        renderHUD(arcade.getState());
    }

    async function activateBoard() {
        if (mode !== 'play' || boardTimer > 0) return;
        if (arcade.qty('boost_board') <= 0) { arcade.toast('Beli Hoverboard di Toko Diamond!'); return; }
        if (await arcade.consume('boost_board')) {
            boardTimer = 20; sfx.play('shield');
            spawnShockwave(W * 0.5, H * 0.78, '#7bf0ec', 92);
            addPopup('🛹', '#7bf0ec');
            spawnBurst(W * 0.5, H * 0.8, '#7bf0ec', 20);
        }
    }

    async function handleCrash(ent, canStumble = false) {
        if (invuln > 0 || jetpackTimer > 0) return;
        ent.hit = true;

        if (boardTimer > 0) {
            boardTimer = 0; invuln = 1.8; shake = 14; sfx.play('boom');
            spawnShockwave(W * 0.5, H * 0.78, '#7bf0ec', 110);
            spawnBurst(W * 0.5, H * 0.78, '#7bf0ec', 26);
            addPopup('💥', '#7bf0ec');
            return;
        }
        if (canStumble && stumblesLeft > 0) {
            stumblesLeft--;
            chaserDist = 5.5; invuln = 1.2; player.stumbleAnim = 0.65; shake = 10; sfx.play('stumble');
            spawnShockwave(W * 0.5, H * 0.8, '#ff9f1c', 70);
            addPopup('⚠️', '#ff9f1c');
            return;
        }

        shake = 18; sfx.play('hit'); spawnBurst(W * 0.5, H * 0.78, '#ff5e6c', 26);
        Music.stop();
        arcade.clearRun();

        if (score >= 80 && !usedFreeRevive) {
            mode = 'quiz';
            const outcome = await arcade.askQuiz({ badge: 'BANGKIT LAGI · JAWAB CEPAT!', allowDiamondRevive: true, seconds: 7 });
            if (outcome === 'correct' || outcome === 'diamond') {
                if (outcome === 'correct') { usedFreeRevive = true; quizCorrect++; }
                invuln = 2.6; chaserDist = 0; stumblesLeft = Math.max(1, curDiff().stumbles);
                entities.forEach((e) => { if (e.z < 15 && e.kind !== 'coin') e.hit = true; });
                mode = 'play'; Music.start(); sfx.play('revive');
                spawnShockwave(W * 0.5, H * 0.75, '#ffd166', 115);
                addPopup(outcome === 'diamond' ? '💎' : '✨', '#ffd166');
                return;
            }
        }

        mode = 'over'; elBoardBtn.style.display = 'none'; sfx.play('gameover');
        arcade.clearRun();
        const finalScore = Math.floor(score);
        const res = await arcade.finishRun(finalScore, { distance: Math.floor(distance), coins: coinsRun, quiz_correct: quizCorrect, diff: difficulty });
        document.getElementById('go-score').textContent = finalScore.toLocaleString('id-ID');
        document.getElementById('go-best').textContent = Number(res.best_score ?? Math.max(finalScore, arcade.getState().best_score || 0)).toLocaleString('id-ID');
        document.getElementById('go-badge').style.display = res.is_new_best ? 'inline-block' : 'none';
        const rewards = [];
        if (res.xp_added > 0) rewards.push(`+${res.xp_added} EXP`);
        if (res.diamonds_added > 0) rewards.push(`+${res.diamonds_added} 💎`);
        document.getElementById('go-rewards').textContent = rewards.length ? `Hadiah: ${rewards.join(' · ')}` : `Mode ${curDiff().label} · ${Math.floor(distance)}m`;
        elGo.classList.remove('hidden');
    }

    function moveLeft() {
        if (mode === 'play' && player.lane > -1) {
            player.lane--; player.laneHop = 1; sfx.play('lane');
            const fp = project(player.x, player.y, 0.35);
            spawnBurst(fp.x + 12, fp.y - 20, 'rgba(123,240,236,0.65)', 5);
        }
    }
    function moveRight() {
        if (mode === 'play' && player.lane < 1) {
            player.lane++; player.laneHop = 1; sfx.play('lane');
            const fp = project(player.x, player.y, 0.35);
            spawnBurst(fp.x - 12, fp.y - 20, 'rgba(123,240,236,0.65)', 5);
        }
    }
    function jump() {
        if (mode !== 'play' || jetpackTimer > 0) return;
        if (player.y <= player.groundY + 0.06) {
            const onRoof = player.groundY > 0.5;
            player.vy = 7.1; player.slide = 0;
            player.squashX = 0.82; player.squashY = 1.24;
            player.flip = onRoof || Math.random() < 0.45 ? 1 : 0; // Parkour front-flip variety!
            sfx.play(player.flip ? 'vault' : 'jump');
        }
    }
    function slide() {
        if (mode !== 'play' || jetpackTimer > 0) return;
        if (player.y > player.groundY + 0.1) player.vy = -14.5;
        player.slide = 0.68;
        player.squashX = 1.24; player.squashY = 0.65;
        sfx.play('roll');
    }

    // Realistic Multi-Joint 3D Character (2-segment bent knees, elbows, 6 distinct poses!)
    function drawCharacter3D(xLane, yPos, zPos, isGuard = false) {
        const p = project(xLane, yPos, zPos);
        const sh = project(xLane, isGuard ? 0 : player.groundY, zPos);
        const s = p.s * 1.34;
        const airborne = !isGuard && (yPos > player.groundY + 0.12) && jetpackTimer <= 0;
        const sliding = !isGuard && player.slide > 0 && !airborne;
        const surfing = !isGuard && boardTimer > 0 && !sliding && jetpackTimer <= 0;
        const flying = !isGuard && jetpackTimer > 0;
        const stumbling = !isGuard && player.stumbleAnim > 0;

        // Soft volumetric ground shadow
        ctx.fillStyle = `rgba(0,0,0,${Math.max(0.14, 0.45 - (yPos - (isGuard ? 0 : player.groundY)) * 0.14)})`;
        ctx.beginPath(); ctx.ellipse(sh.x, sh.y + 6, 33 * sh.s, 10 * sh.s, 0, 0, Math.PI * 2); ctx.fill();

        if (isGuard) {
            const fg = ctx.createRadialGradient(p.x, p.y - 36 * s, 4, p.x, p.y - 115 * s, 98 * s);
            fg.addColorStop(0, 'rgba(255, 240, 160, 0.38)'); fg.addColorStop(1, 'rgba(255, 240, 160, 0)');
            ctx.fillStyle = fg;
            ctx.beginPath(); ctx.moveTo(p.x + 12 * s, p.y - 40 * s); ctx.lineTo(p.x - 45 * s, p.y - 165 * s); ctx.lineTo(p.x + 70 * s, p.y - 165 * s); ctx.closePath(); ctx.fill();
        }

        const stride = isGuard ? Math.sin(t * 11 + 1.5) : Math.sin(player.stepPhase);
        const bodyBob = (!airborne && !sliding && !flying) ? Math.abs(stride) * 5.5 * s : 0;

        ctx.save();
        ctx.translate(p.x, p.y - bodyBob);
        if (!isGuard && invuln > 0 && Math.floor(t * 14) % 2 === 0) ctx.globalAlpha = 0.55;

        // Dynamic banking, stumble wobble, or mid-air parkour front-flip!
        let tilt = isGuard ? Math.sin(t * 10) * 0.06 : (player.lane - player.x) * 0.26;
        if (stumbling) tilt += Math.sin(t * 42) * 0.24;
        if (flying) tilt += Math.sin(t * 6) * 0.08;
        ctx.rotate(tilt);

        if (!isGuard) {
            ctx.scale(player.squashX, player.squashY);
            if (airborne && player.flip > 0) {
                ctx.translate(0, -40 * s);
                ctx.rotate((1 - player.flip) * Math.PI * 2);
                ctx.translate(0, 40 * s);
            }
        }

        // Hoverboard Deck & Plasma Glow
        if (surfing) {
            ctx.save();
            ctx.rotate(Math.sin(t * 8) * 0.05);
            const bg = ctx.createLinearGradient(-34 * s, 0, 34 * s, 0);
            bg.addColorStop(0, '#35b5b2'); bg.addColorStop(0.5, '#ffd166'); bg.addColorStop(1, '#ff5e6c');
            ctx.fillStyle = bg; ctx.beginPath(); ctx.roundRect(-34 * s, -6 * s, 68 * s, 12 * s, 6 * s); ctx.fill();
            ctx.fillStyle = '#7bf0ec'; ctx.beginPath(); ctx.ellipse(0, 9 * s, 22 * s, 4.5 * s, 0, 0, Math.PI * 2); ctx.fill();
            ctx.restore();
        }

        // Jetpack Twin Flames
        if (flying) {
            ctx.fillStyle = '#ff9f1c';
            ctx.beginPath();
            ctx.ellipse(-12 * s, -12 * s, 8 * s, 24 * s + Math.random() * 10, 0, 0, Math.PI * 2);
            ctx.ellipse(12 * s, -12 * s, 8 * s, 24 * s + Math.random() * 10, 0, 0, Math.PI * 2);
            ctx.fill();
            ctx.fillStyle = '#fef08a';
            ctx.beginPath();
            ctx.ellipse(-12 * s, -18 * s, 4 * s, 12 * s, 0, 0, Math.PI * 2);
            ctx.ellipse(12 * s, -18 * s, 4 * s, 12 * s, 0, 0, Math.PI * 2);
            ctx.fill();
        }

        const skin = arcade.equipped();
        const jLight = isGuard ? '#475569' : (skin === 'wanara_dash' ? '#fbbf24' : (skin === 'cyber_scholar' ? '#818cf8' : '#35b5b2'));
        const jDark = isGuard ? '#1e293b' : (skin === 'wanara_dash' ? '#b45309' : (skin === 'cyber_scholar' ? '#4338ca' : '#125360'));
        const accent = isGuard ? '#ef4444' : (skin === 'wanara_dash' ? '#ef4444' : (skin === 'cyber_scholar' ? '#38bdf8' : '#ffd166'));

        // Helper: 2-segment articulated leg (hip -> bent knee -> sneaker)
        const drawArticulatedLeg = (side, phase) => {
            const hipX = side * 8 * s, hipY = sliding ? -18 * s : -28 * s;
            let kneeX, kneeY, footX, footY;
            if (sliding) {
                kneeX = side * 14 * s; kneeY = -10 * s;
                footX = side === 1 ? 26 * s : -14 * s; footY = -4 * s;
            } else if (surfing) {
                kneeX = side * 14 * s; kneeY = -16 * s;
                footX = side * 15 * s; footY = -6 * s;
            } else if (flying) {
                kneeX = side * 9 * s; kneeY = -14 * s + Math.sin(t * 10 + side) * 3 * s;
                footX = side * 11 * s; footY = -2 * s + Math.sin(t * 10 + side) * 5 * s;
            } else if (airborne) {
                kneeX = side * 13 * s; kneeY = -20 * s;
                footX = side * 10 * s; footY = -10 * s;
            } else {
                const lift = Math.max(0, phase);
                kneeX = (side * 9 + phase * 4) * s;
                kneeY = (-16 - lift * 6) * s;
                footX = (side * 10 + phase * 8) * s;
                footY = (-3 - lift * 12) * s;
            }
            ctx.strokeStyle = '#1e293b'; ctx.lineWidth = 8.5 * s; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
            ctx.beginPath(); ctx.moveTo(hipX, hipY); ctx.lineTo(kneeX, kneeY); ctx.lineTo(footX, footY); ctx.stroke();
            ctx.fillStyle = accent; ctx.beginPath(); ctx.roundRect(footX - 7 * s, footY - 4 * s, 14 * s, 8 * s, 4 * s); ctx.fill();
            ctx.fillStyle = '#fff'; ctx.fillRect(footX - 7 * s, footY + 2 * s, 14 * s, 3 * s);
        };
        drawArticulatedLeg(-1, stride);
        drawArticulatedLeg(1, -stride);

        // Torso vertical offset (crouched low when sliding!)
        const torsoDrop = sliding ? 20 * s : (surfing ? 4 * s : 0);
        ctx.save();
        ctx.translate(0, torsoDrop);

        // 2-Segment Articulated Arms (pumping opposite legs, outstretched when surfing, flailing when stumbling!)
        const drawArticulatedArm = (side, phase) => {
            const shX = side * 17 * s, shY = -52 * s;
            let elX, elY, hdX, hdY;
            if (surfing) {
                elX = side * 26 * s; elY = -48 * s; hdX = side * 36 * s; hdY = -52 * s + Math.sin(t * 8 + side) * 4 * s;
            } else if (flying) {
                elX = side * 22 * s; elY = -62 * s; hdX = side * 18 * s; hdY = -78 * s;
            } else if (stumbling) {
                elX = side * 28 * s; elY = -56 * s; hdX = side * 34 * s; hdY = -70 * s + Math.sin(t * 36 * side) * 8 * s;
            } else if (sliding) {
                elX = side * 22 * s; elY = -42 * s; hdX = side * 28 * s; hdY = -32 * s;
            } else {
                elX = (side * 22 - phase * 4) * s; elY = (-40 - phase * 4) * s;
                hdX = (side * 24 - phase * 7) * s; hdY = (-30 - phase * 9) * s;
            }
            ctx.strokeStyle = jLight; ctx.lineWidth = 7 * s; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
            ctx.beginPath(); ctx.moveTo(shX, shY); ctx.lineTo(elX, elY); ctx.lineTo(hdX, hdY); ctx.stroke();
            ctx.fillStyle = '#fde68a'; ctx.beginPath(); ctx.arc(hdX, hdY, 4.2 * s, 0, Math.PI * 2); ctx.fill();
        };
        drawArticulatedArm(-1, -stride);
        drawArticulatedArm(1, stride);

        // 3D Shaded Hoodie Torso
        const tg = ctx.createLinearGradient(-19 * s, -62 * s, 19 * s, -22 * s);
        tg.addColorStop(0, jLight); tg.addColorStop(1, jDark);
        ctx.fillStyle = tg;
        ctx.beginPath(); ctx.roundRect(-18 * s, -61 * s, 36 * s, 38 * s, 12 * s); ctx.fill();
        ctx.strokeStyle = 'rgba(255,255,255,0.22)'; ctx.lineWidth = 1.5 * s; ctx.stroke();

        // 3D Backpack
        const pg = ctx.createLinearGradient(-14 * s, -56 * s, 14 * s, -28 * s);
        pg.addColorStop(0, '#fff'); pg.addColorStop(0.18, accent); pg.addColorStop(1, '#92400e');
        ctx.fillStyle = isGuard ? '#ef4444' : pg;
        ctx.beginPath(); ctx.roundRect(-12 * s, -54 * s, 24 * s, 24 * s, 8 * s); ctx.fill();

        // Wind-Blown Dynamic Scarf
        if (!isGuard) {
            ctx.strokeStyle = accent; ctx.lineWidth = 5.5 * s; ctx.lineCap = 'round';
            ctx.beginPath();
            ctx.moveTo(0, -60 * s);
            ctx.quadraticCurveTo(Math.sin(t * 11) * 16 * s, -50 * s, Math.sin(t * 11 + 1.2) * 24 * s, -36 * s);
            ctx.stroke();
        }

        // 3D Head + Cap / Helmet
        const hg = ctx.createRadialGradient(-4 * s, -77 * s, 2 * s, 0, -73 * s, 16 * s);
        hg.addColorStop(0, '#fef3c7'); hg.addColorStop(1, '#d97706');
        ctx.fillStyle = hg; ctx.beginPath(); ctx.arc(0, -73 * s, 14 * s, 0, Math.PI * 2); ctx.fill();
        ctx.fillStyle = isGuard ? '#0f172a' : (skin === 'cyber_scholar' ? '#0ea5e9' : '#16242f');
        ctx.beginPath(); ctx.arc(0, -77 * s, 14.5 * s, Math.PI, Math.PI * 2); ctx.fill();
        ctx.fillStyle = accent; ctx.fillRect(-14.5 * s, -78 * s, 29 * s, 4 * s);
        ctx.restore();
        ctx.restore();
    }

    let last = performance.now();
    function loop(now) {
        const dt = Math.min(0.033, (now - last) / 1000);
        last = now; t += dt;

        clouds.forEach((c) => { c.x -= 8 * dt; if (c.x < -140) c.x = W + 100; });

        if (mode === 'play') {
            const d = curDiff();
            if (invuln > 0) invuln -= dt;
            if (magnetTimer > 0) magnetTimer -= dt;
            if (feverTimer > 0) feverTimer -= dt;
            if (boardTimer > 0) boardTimer -= dt;
            if (chaserDist > 0) chaserDist = Math.max(0, chaserDist - dt);

            const curSpeed = Math.min(d.maxSpeed, d.baseSpeed + distance * d.ramp) * (jetpackTimer > 0 ? 1.55 : 1);
            distance += curSpeed * dt * 0.72;
            arcade.progress(Math.floor(distance));
            score += curSpeed * dt * 1.6 * baseMultiplier();

            player.x += (player.lane - player.x) * Math.min(1, dt * 13);
            camTilt += (-player.x - camTilt) * Math.min(1, dt * 6);

            let gY = 0;
            for (const e of entities) {
                if (Math.abs(e.lane - player.x) < 0.56) {
                    if (e.kind === 'ramp' && e.z < 1.2 && e.z > -e.len) {
                        gY = Math.max(gY, Math.max(0, Math.min(1, (1.2 - e.z) / e.len)) * 1.45);
                    } else if (e.kind === 'train' && !e.hit && e.z < 1.0 && e.z > -e.len && player.y >= 1.05) {
                        gY = Math.max(gY, 1.45);
                    }
                }
            }
            player.groundY = gY;
            camY += (player.groundY * 0.45 - camY) * Math.min(1, dt * 6);

            player.squashX += (1 - player.squashX) * Math.min(1, dt * 10);
            player.squashY += (1 - player.squashY) * Math.min(1, dt * 10);
            if (player.flip > 0) player.flip = Math.max(0, player.flip - dt * 1.9);
            if (player.stumbleAnim > 0) player.stumbleAnim = Math.max(0, player.stumbleAnim - dt);
            if (player.laneHop > 0) player.laneHop = Math.max(0, player.laneHop - dt * 5);

            if (jetpackTimer > 0) {
                jetpackTimer -= dt;
                player.y += (2.0 - player.y) * Math.min(1, dt * 7);
                player.vy = 0;
                player.wasAirborne = false;
            } else {
                const prevAir = player.y > player.groundY + 0.08;
                player.vy -= 19.5 * dt;
                player.y += player.vy * dt;
                if (player.y <= player.groundY) {
                    player.y = player.groundY;
                    if (prevAir && player.vy < -2.2) {
                        // Crisp squash-and-stretch landing + dust cloud + thud SFX!
                        player.squashX = 1.24; player.squashY = 0.78;
                        sfx.play('land');
                        const lp = project(player.x, player.groundY, 0.35);
                        spawnBurst(lp.x, lp.y, 'rgba(255,255,255,0.65)', 8);
                    }
                    player.vy = 0;
                }
            }
            if (player.slide > 0) player.slide -= dt;

            // Synced Footstep Rhythm & Dust Puffs (faster as runner speeds up!)
            if (player.y <= player.groundY + 0.05 && jetpackTimer <= 0 && player.slide <= 0 && boardTimer <= 0) {
                player.stepPhase += curSpeed * dt * 0.95;
                const sgn = Math.sin(player.stepPhase) >= 0 ? 1 : -1;
                if (sgn !== player.lastStepSign) {
                    player.lastStepSign = sgn;
                    sfx.play('footstep');
                    const fp = project(player.x, player.groundY, 0.35);
                    particles.push({ x: fp.x + sgn * 8, y: fp.y, vx: (Math.random() - 0.5) * 32, vy: -24 - Math.random() * 20, r: 4.5, life: 0.32, color: 'rgba(255,255,255,0.5)' });
                }
            } else if (player.slide > 0 && Math.random() < 0.4) {
                const fp = project(player.x, player.groundY, 0.35);
                particles.push({ x: fp.x + (Math.random() - 0.5) * 20, y: fp.y, vx: (Math.random() - 0.5) * 45, vy: -18, r: 3.5, life: 0.28, color: '#ffd166' });
            }

            props.forEach((pr) => { pr.z -= curSpeed * dt; if (pr.z < -2) pr.z += 56; });
            arches.forEach((ar) => { ar.z -= curSpeed * dt; if (ar.z < -2) ar.z += 54; });

            elScoreNum.textContent = Math.floor(score).toLocaleString('id-ID');
            const badges = [`x${baseMultiplier().toFixed(1)}`, `${Math.floor(distance)}m`];
            if (jetpackTimer > 0) badges.unshift(`🚀 ${Math.ceil(jetpackTimer)}s`);
            else if (boardTimer > 0) badges.unshift(`🛹 ${Math.ceil(boardTimer)}s`);
            else if (chaserDist > 0.5) badges.unshift('⚠️');
            elScoreSub.textContent = badges.join(' · ');

            for (let i = entities.length - 1; i >= 0; i--) {
                const e = entities[i];
                e.z -= curSpeed * dt;

                if (e.kind === 'quiz_gate') {
                    if (!e.resolved && e.z < 1.0 && e.z > -1.0) {
                        e.resolved = true;
                        if ((player.x < 0 ? 'a' : 'b') === e.q.ans) {
                            quizCorrect++;
                            jetpackTimer = 5.5 + arcade.level('upg_jetpack') * 1.5;
                            feverTimer = jetpackTimer + 3;
                            score += 250 * baseMultiplier();
                            sfx.play('quiz_ok');
                            spawnShockwave(W * 0.5, H * 0.72, '#ffd166', 110);
                            addPopup('+250 🚀', '#7bf0ec');
                            spawnBurst(W * 0.5, H * 0.72, '#ffd166', 28);
                        } else {
                            sfx.play('quiz_no');
                            addPopup('✨', '#ff9f1c');
                        }
                    }
                    if (e.z < -6) entities.splice(i, 1);
                    continue;
                }
                if (e.kind === 'coin' || e.kind === 'magnet' || e.kind === 'jetpack') {
                    if (e.kind === 'coin' && magnetTimer > 0 && e.z < 12 && e.z > -1) {
                        e.lane += (player.x - e.lane) * Math.min(1, dt * 10);
                        e.y += (player.y + 0.35 - e.y) * Math.min(1, dt * 10);
                    }
                    if (!e.taken && Math.abs(e.z) < 1.3 && Math.abs(e.lane - player.x) < 0.65 && Math.abs(e.y - (player.y + 0.35)) < 0.85) {
                        e.taken = true;
                        if (e.kind === 'coin') { coinsRun++; score += 18 * baseMultiplier(); sfx.play('coin'); }
                        else if (e.kind === 'magnet') { magnetTimer = 8 + arcade.level('upg_magnet') * 2; sfx.play('ring'); spawnShockwave(W * 0.5, H * 0.75, '#ff5e6c', 80); addPopup('🧲', '#ffd166'); }
                        else { jetpackTimer = 5 + arcade.level('upg_jetpack') * 1.5; sfx.play('levelup'); spawnShockwave(W * 0.5, H * 0.75, '#7bf0ec', 95); addPopup('🚀', '#7bf0ec'); }
                    }
                    if (e.z < -4 || e.taken) entities.splice(i, 1);
                    continue;
                }
                if (e.kind === 'ramp') { if (e.z < -e.len - 4) entities.splice(i, 1); continue; }

                if (!e.hit && e.z < 1.05 && e.z > -(e.len || 1.0)) {
                    const sameLane = Math.abs(e.lane - player.x) < 0.52;
                    if (sameLane) {
                        const hitTrain = e.kind === 'train' && player.y < 1.05;
                        const hitBarrier = e.kind === 'barrier' && player.y < 0.62;
                        const hitGate = e.kind === 'gate' && player.slide <= 0 && player.y < 1.1;
                        if (hitTrain) handleCrash(e, false);
                        else if (hitBarrier || hitGate) handleCrash(e, true);
                    } else if (!e.near && Math.abs(e.lane - player.x) < 1.12 && Math.abs(e.z) < 0.6) {
                        e.near = true; score += 50 * baseMultiplier(); sfx.play('nearmiss');
                        addPopup('+50 ⚡', '#ffd166');
                    }
                }
                if (e.z < -(e.len || 2) - 4) entities.splice(i, 1);
            }

            nextSpawnZ -= curSpeed * dt;
            while (nextSpawnZ < 54) nextSpawnZ = spawnPattern(nextSpawnZ);
        }

        for (let i = particles.length - 1; i >= 0; i--) { const pt = particles[i]; pt.x += pt.vx * dt; pt.y += pt.vy * dt; pt.vy += 320 * dt; pt.life -= dt; if (pt.life <= 0) particles.splice(i, 1); }
        for (let i = shockwaves.length - 1; i >= 0; i--) {
            const sw = shockwaves[i];
            sw.life -= dt;
            sw.r = 12 + (1 - sw.life / sw.maxLife) * sw.maxR;
            if (sw.life <= 0) shockwaves.splice(i, 1);
        }
        for (let i = popups.length - 1; i >= 0; i--) { popups[i].y -= 52 * dt; popups[i].life -= dt; if (popups[i].life <= 0) popups.splice(i, 1); }

        // RENDER DETAILED 3D CAMPUS SUBWAY WORLD
        ctx.save();
        if (shake > 0.3) { ctx.translate((Math.random() - 0.5) * shake, (Math.random() - 0.5) * shake); shake *= 0.85; }

        const hy = H * 0.25 + camY * 22;
        const sky = ctx.createLinearGradient(0, 0, 0, hy + 40);
        sky.addColorStop(0, '#0f3f66'); sky.addColorStop(0.55, '#2da2b8'); sky.addColorStop(1, '#ffe4a0');
        ctx.fillStyle = sky; ctx.fillRect(0, 0, W, H);

        // Glowing Horizon Sun & Sunbeams
        const sunG = ctx.createRadialGradient(W * 0.5, hy, 12, W * 0.5, hy, 190);
        sunG.addColorStop(0, '#fff7cc'); sunG.addColorStop(0.35, 'rgba(255,214,102,0.45)'); sunG.addColorStop(1, 'rgba(255,214,102,0)');
        ctx.fillStyle = sunG; ctx.beginPath(); ctx.arc(W * 0.5, hy, 190, 0, Math.PI * 2); ctx.fill();

        // Clouds
        clouds.forEach((c) => {
            ctx.save(); ctx.translate(c.x, c.y); ctx.scale(c.s, c.s);
            ctx.fillStyle = 'rgba(255,255,255,0.28)';
            ctx.beginPath(); ctx.arc(0, 0, 26, 0, Math.PI * 2); ctx.arc(28, -8, 34, 0, Math.PI * 2); ctx.arc(60, 0, 24, 0, Math.PI * 2); ctx.fill();
            ctx.restore();
        });

        // Distant Campus Sky Blimp (adds living 3D atmosphere!)
        const blimpX = ((W * 0.2 + t * 14) % (W + 160)) - 80;
        const blimpY = hy * 0.46 + Math.sin(t * 1.4) * 5;
        ctx.save(); ctx.translate(blimpX, blimpY); ctx.globalAlpha = 0.72;
        ctx.fillStyle = '#0ea5e9'; ctx.beginPath(); ctx.ellipse(0, 0, 26, 11, 0, 0, Math.PI * 2); ctx.fill();
        ctx.fillStyle = '#ffd166'; ctx.fillRect(-16, -2.5, 32, 5);
        ctx.fillStyle = '#1e293b'; ctx.fillRect(-6, 11, 12, 4);
        ctx.restore();

        // Distant Layered Mountains
        ctx.fillStyle = 'rgba(18, 62, 88, 0.45)';
        ctx.beginPath(); ctx.moveTo(0, hy + 6);
        for (let x = 0; x <= W + 120; x += 120) ctx.lineTo(x, hy - 14 - Math.abs(Math.sin(x * 0.008)) * 38);
        ctx.lineTo(W, hy + 6); ctx.closePath(); ctx.fill();

        // Sidewalks & Gravel Ballast Ground
        const grd = ctx.createLinearGradient(0, hy, 0, H);
        grd.addColorStop(0, '#2a4d5c'); grd.addColorStop(1, '#162b38');
        ctx.fillStyle = grd; ctx.fillRect(0, hy, W, H - hy);

        // Elevated Concrete Side Curbs + 3-Lane Railway Bed
        const nearL = project(-1.72, 0, -0.5), nearR = project(1.72, 0, -0.5);
        const farL = project(-1.72, 0, 52), farR = project(1.72, 0, 52);
        ctx.fillStyle = '#334e5e';
        ctx.beginPath(); ctx.moveTo(farL.x, farL.y); ctx.lineTo(farR.x, farR.y); ctx.lineTo(nearR.x, H); ctx.lineTo(nearL.x, H); ctx.closePath(); ctx.fill();

        const trackNL = project(-1.58, 0, -0.5), trackNR = project(1.58, 0, -0.5);
        const trackFL = project(-1.58, 0, 52), trackFR = project(1.58, 0, 52);
        const tg = ctx.createLinearGradient(0, hy, 0, H);
        tg.addColorStop(0, '#132433'); tg.addColorStop(1, '#233b4f');
        ctx.fillStyle = tg;
        ctx.beginPath(); ctx.moveTo(trackFL.x, trackFL.y); ctx.lineTo(trackFR.x, trackFR.y); ctx.lineTo(trackNR.x, H); ctx.lineTo(trackNL.x, H); ctx.closePath(); ctx.fill();

        // Wooden Railway Sleepers
        const tieOff = (distance * 1.6) % 2.2;
        for (let z = 50; z >= 0; z -= 2.2) {
            const zz = z - tieOff; if (zz < -0.4) continue;
            [-1, 0, 1].forEach((ln) => {
                const a = project(ln - 0.36, 0, zz), b = project(ln + 0.36, 0, zz);
                ctx.strokeStyle = 'rgba(217, 160, 91, 0.35)';
                ctx.lineWidth = Math.max(1, 5.5 * a.s);
                ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(b.x, b.y); ctx.stroke();
            });
        }
        // Gleaming Metallic Rails
        [-1.3, -0.7, -0.3, 0.3, 0.7, 1.3].forEach((lx) => {
            const a = project(lx, 0, 52), b = project(lx, 0, -0.8);
            ctx.strokeStyle = 'rgba(205, 240, 250, 0.65)'; ctx.lineWidth = 2.8;
            ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(b.x, b.y); ctx.stroke();
        });

        // Overhead 3D Station Portal Arches + Warm Curb Streetlamp Glows (far -> near)
        arches.sort((a, b) => b.z - a.z).forEach((ar) => {
            if (ar.z > 52 || ar.z < 0.2) return;
            const pBL = project(-1.72, 0, ar.z), pTL = project(-1.72, 2.75, ar.z);
            const pBR = project(1.72, 0, ar.z), pTR = project(1.72, 2.75, ar.z);
            ctx.strokeStyle = 'rgba(53, 181, 178, 0.55)';
            ctx.lineWidth = Math.max(2, 11 * pBL.s);
            ctx.beginPath(); ctx.moveTo(pBL.x, pBL.y); ctx.lineTo(pTL.x, pTL.y); ctx.lineTo(pTR.x, pTR.y); ctx.lineTo(pBR.x, pBR.y); ctx.stroke();
            [-1, 0, 1].forEach((ln) => {
                const lp = project(ln, 2.62, ar.z);
                const halo = ctx.createRadialGradient(lp.x, lp.y, 1, lp.x, lp.y, Math.max(6, 22 * lp.s));
                halo.addColorStop(0, 'rgba(255, 224, 130, 0.95)');
                halo.addColorStop(1, 'rgba(255, 224, 130, 0)');
                ctx.fillStyle = halo;
                ctx.beginPath(); ctx.arc(lp.x, lp.y, Math.max(6, 22 * lp.s), 0, Math.PI * 2); ctx.fill();
            });
        });

        // Extruded 3D Side Buildings & Trees (far -> near)
        [...props].sort((a, b) => b.z - a.z).forEach((pr) => {
            if (pr.z > 52 || pr.z < -1) return;
            if (pr.kind === 'building') {
                drawBox3D(pr.side * 2.55, 0, pr.z, pr.z + 4.4, 0.72, pr.h, {
                    front: pr.palette.front, frontLight: pr.palette.frontLight,
                    side: pr.palette.side, top: pr.palette.top, sideWindows: pr.palette.win,
                });
            } else {
                const p = project(pr.side * 2.25, 0, pr.z), s = p.s;
                ctx.fillStyle = '#5c4033'; ctx.fillRect(p.x - 8 * s, p.y - 54 * s, 16 * s, 54 * s);
                const tg2 = ctx.createRadialGradient(p.x - 10 * s, p.y - 80 * s, 4 * s, p.x, p.y - 72 * s, 38 * s);
                tg2.addColorStop(0, '#4ade80'); tg2.addColorStop(1, '#166534');
                ctx.fillStyle = tg2; ctx.beginPath(); ctx.arc(p.x, p.y - 72 * s, 36 * s, 0, Math.PI * 2); ctx.fill();
            }
        });

        // 3D Entities (far -> near)
        let activeQuiz = null;
        [...entities].sort((a, b) => b.z - a.z).forEach((e) => {
            if (e.z > 52 || e.z < -(e.len || 2) - 2) return;
            if (e.kind === 'quiz_gate') {
                if (!e.resolved && e.z > 0 && e.z < 46) activeQuiz = e;
                const pL = project(-0.85, 0, e.z), pR = project(0.85, 0, e.z);
                const gw = 124 * pL.s, gh = 152 * pL.s;
                ctx.fillStyle = 'rgba(53,181,178,0.34)'; ctx.strokeStyle = '#7bf0ec'; ctx.lineWidth = Math.max(2, 4 * pL.s);
                ctx.beginPath(); ctx.roundRect(pL.x - gw / 2, pL.y - gh, gw, gh, 14 * pL.s); ctx.fill(); ctx.stroke();
                ctx.fillStyle = 'rgba(247,183,49,0.34)'; ctx.strokeStyle = '#ffd166';
                ctx.beginPath(); ctx.roundRect(pR.x - gw / 2, pR.y - gh, gw, gh, 14 * pR.s); ctx.fill(); ctx.stroke();
                ctx.fillStyle = '#fff'; ctx.font = `900 ${Math.max(14, Math.round(32 * pL.s))}px sans-serif`; ctx.textAlign = 'center';
                ctx.fillText('A', pL.x, pL.y - gh * 0.45); ctx.fillText('B', pR.x, pR.y - gh * 0.45);
                return;
            }
            if (e.kind === 'ramp') {
                const pNL = project(e.lane - 0.42, 0, e.z), pNR = project(e.lane + 0.42, 0, e.z);
                const pFL = project(e.lane - 0.42, 1.45, e.z + e.len), pFR = project(e.lane + 0.42, 1.45, e.z + e.len);
                const rg = ctx.createLinearGradient(0, pFL.y, 0, pNL.y);
                rg.addColorStop(0, '#fde047'); rg.addColorStop(1, '#d97706');
                ctx.fillStyle = rg;
                ctx.beginPath(); ctx.moveTo(pNL.x, pNL.y); ctx.lineTo(pNR.x, pNR.y); ctx.lineTo(pFR.x, pFR.y); ctx.lineTo(pFL.x, pFL.y); ctx.closePath(); ctx.fill();
                ctx.strokeStyle = '#fff'; ctx.lineWidth = Math.max(1.5, 3 * pNL.s); ctx.stroke();
                return;
            }
            if (e.kind === 'train') {
                const pal = e.theme === 'coral'
                    ? { front: '#be123c', frontLight: '#fb7185', side: '#881337', top: '#fda4af', roofAccent: '#fff1f2', sideWindows: 'rgba(254,240,138,0.72)' }
                    : { front: '#0369a1', frontLight: '#38bdf8', side: '#0c4a6e', top: '#7dd3fc', roofAccent: '#e0f2fe', sideWindows: 'rgba(254,240,138,0.72)' };
                const box = drawBox3D(e.lane, 0, e.z, e.z + e.len, 0.44, 1.45, pal);
                if (box && e.z > -0.45) {
                    const fw = box.nTR.x - box.nTL.x, fh = box.nBL.y - box.nTL.y;
                    ctx.fillStyle = '#0f172a';
                    ctx.beginPath(); ctx.roundRect(box.nTL.x + fw * 0.12, box.nTL.y + fh * 0.16, fw * 0.76, fh * 0.34, 6 * box.nTL.s); ctx.fill();
                    ctx.fillStyle = 'rgba(255,255,255,0.16)';
                    ctx.fillRect(box.nTL.x + fw * 0.16, box.nTL.y + fh * 0.2, fw * 0.24, fh * 0.24);
                    ctx.fillStyle = '#ffd166';
                    ctx.fillRect(box.nTL.x + fw * 0.24, box.nTL.y + fh * 0.05, fw * 0.52, fh * 0.07);
                    ctx.fillStyle = '#fffbeb';
                    ctx.beginPath();
                    ctx.arc(box.nTL.x + fw * 0.24, box.nTL.y + fh * 0.74, 8.5 * box.nTL.s, 0, Math.PI * 2);
                    ctx.arc(box.nTL.x + fw * 0.76, box.nTL.y + fh * 0.74, 8.5 * box.nTL.s, 0, Math.PI * 2);
                    ctx.fill();
                }
                return;
            }
            if (e.kind === 'barrier') {
                const box = drawBox3D(e.lane, 0, e.z, e.z + 0.7, 0.44, 0.55, { front: '#dc2626', frontLight: '#f87171', side: '#991b1b', top: '#fca5a5' });
                if (box && e.z > -0.3) {
                    const fw = box.nTR.x - box.nTL.x, fh = box.nBL.y - box.nTL.y;
                    ctx.fillStyle = '#ffd166';
                    ctx.fillRect(box.nTL.x + fw * 0.08, box.nTL.y + fh * 0.24, fw * 0.84, fh * 0.28);
                }
                return;
            }
            if (e.kind === 'gate') {
                // 3D Arch Pillars + Overhead Crossbeam with animated downward chevron icon (no noisy text!)
                drawBox3D(e.lane - 0.4, 0, e.z, e.z + 0.5, 0.07, 1.38, { front: '#1c5f73', frontLight: '#35b5b2', side: '#0f3847', top: '#7bf0ec' });
                drawBox3D(e.lane + 0.4, 0, e.z, e.z + 0.5, 0.07, 1.38, { front: '#1c5f73', frontLight: '#35b5b2', side: '#0f3847', top: '#7bf0ec' });
                const beam = drawBox3D(e.lane, 0.72, e.z, e.z + 0.65, 0.48, 0.66, { front: '#d97706', frontLight: '#fde047', side: '#92400e', top: '#fef08a' });
                if (beam && e.z > -0.3) {
                    const cx = (beam.nTL.x + beam.nTR.x) / 2;
                    const cy = (beam.nTL.y + beam.nBL.y) / 2 + Math.sin(t * 7) * 2.5 * beam.nTL.s;
                    const aw = 14 * beam.nTL.s, ah = 8 * beam.nTL.s;
                    ctx.strokeStyle = '#0f2532'; ctx.lineWidth = Math.max(2, 4 * beam.nTL.s); ctx.lineCap = 'round'; ctx.lineJoin = 'round';
                    ctx.beginPath();
                    ctx.moveTo(cx - aw, cy - ah); ctx.lineTo(cx, cy + ah * 0.4); ctx.lineTo(cx + aw, cy - ah);
                    ctx.moveTo(cx - aw * 0.7, cy + ah * 0.1); ctx.lineTo(cx, cy + ah * 1.15); ctx.lineTo(cx + aw * 0.7, cy + ah * 0.1);
                    ctx.stroke();
                }
                return;
            }
            const p = project(e.lane, e.y || 0, e.z), s = p.s;
            if (e.kind === 'coin') {
                const spinW = Math.max(3, Math.abs(Math.cos(t * 5 + e.z)) * 17 * s);
                const cg = ctx.createRadialGradient(p.x - 3 * s, p.y - 5 * s, 2 * s, p.x, p.y, 18 * s);
                cg.addColorStop(0, '#fffbeb'); cg.addColorStop(0.45, '#facc15'); cg.addColorStop(1, '#d97706');
                ctx.fillStyle = cg;
                ctx.beginPath(); ctx.moveTo(p.x, p.y - 18 * s); ctx.lineTo(p.x + spinW, p.y); ctx.lineTo(p.x, p.y + 18 * s); ctx.lineTo(p.x - spinW, p.y); ctx.closePath(); ctx.fill();
                ctx.strokeStyle = '#fff'; ctx.lineWidth = Math.max(1, 1.5 * s); ctx.stroke();
            } else if (e.kind === 'magnet' || e.kind === 'jetpack') {
                ctx.fillStyle = e.kind === 'magnet' ? '#ff5e6c' : '#35b5b2';
                ctx.beginPath(); ctx.arc(p.x, p.y, 21 * s, 0, Math.PI * 2); ctx.fill();
                ctx.fillStyle = '#fff'; ctx.font = `${Math.max(11, Math.round(20 * s))}px sans-serif`; ctx.textAlign = 'center';
                ctx.fillText(e.kind === 'magnet' ? '🧲' : '🚀', p.x, p.y + 7 * s);
            }
        });

        if (mode !== 'menu') {
            drawCharacter3D(player.x, player.y, 0.35, false);
            if (chaserDist > 0.2) {
                drawCharacter3D(player.x * 0.85, 0, -0.52 - (5.5 - Math.min(5.5, chaserDist)) * 0.22, true);
            }
        }

        // Jetpack / Fever cinematic edge speed lines
        if ((jetpackTimer > 0 || feverTimer > 0) && mode === 'play') {
            ctx.save();
            ctx.strokeStyle = jetpackTimer > 0 ? 'rgba(123, 240, 236, 0.35)' : 'rgba(255, 209, 102, 0.28)';
            ctx.lineWidth = 2.5;
            for (let i = 0; i < 10; i++) {
                const ang = (i / 10) * Math.PI * 2 + t * 0.3;
                const r0 = Math.min(W, H) * 0.38;
                const r1 = Math.max(W, H) * 0.7;
                ctx.beginPath();
                ctx.moveTo(W * 0.5 + Math.cos(ang) * r0, H * 0.42 + Math.sin(ang) * r0);
                ctx.lineTo(W * 0.5 + Math.cos(ang) * r1, H * 0.42 + Math.sin(ang) * r1);
                ctx.stroke();
            }
            ctx.restore();
        }

        // Shockwaves
        shockwaves.forEach((sw) => {
            ctx.save();
            ctx.globalAlpha = Math.max(0, sw.life / sw.maxLife);
            ctx.strokeStyle = sw.color; ctx.lineWidth = 4;
            ctx.beginPath(); ctx.arc(sw.x, sw.y, sw.r, 0, Math.PI * 2); ctx.stroke();
            ctx.restore();
        });

        if (activeQuiz && mode === 'play') {
            elScoreSub.style.display = 'none';
            const bw = Math.min(W - 24, 490), bx = (W - bw) / 2, by = 128;
            const qbg = ctx.createLinearGradient(0, by, 0, by + 76);
            qbg.addColorStop(0, 'rgba(18,46,68,0.95)'); qbg.addColorStop(1, 'rgba(10,25,38,0.96)');
            ctx.fillStyle = qbg; ctx.strokeStyle = '#ffd166'; ctx.lineWidth = 2.5;
            ctx.beginPath(); ctx.roundRect(bx, by, bw, 76, 20); ctx.fill(); ctx.stroke();
            arcade.drawText(ctx, `⚡ ${activeQuiz.q.q}`, W / 2, by + 25, { size: 15, color: '#fff7cc', colorBottom: '#ffd166', strokeWidth: 4 });
            arcade.drawText(ctx, `⬅ A: ${activeQuiz.q.a}   ·   ➡ B: ${activeQuiz.q.b}`, W / 2, by + 54, { size: 13, color: '#e0f7fa', colorBottom: '#7bf0ec', strokeWidth: 3 });
        } else if (mode === 'play') {
            elScoreSub.style.display = 'inline-block';
        }

        particles.forEach((pt) => { ctx.globalAlpha = Math.max(0, pt.life / 0.65); ctx.fillStyle = pt.color; ctx.beginPath(); ctx.arc(pt.x, pt.y, pt.r, 0, Math.PI * 2); ctx.fill(); });
        ctx.globalAlpha = 1;
        popups.forEach((pp) => {
            pp.scale += (1 - pp.scale) * Math.min(1, dt * 8);
            arcade.drawText(ctx, pp.text, pp.x, pp.y, {
                size: 22, color: '#fff', colorBottom: pp.color, scale: pp.scale, alpha: Math.min(1, pp.life * 1.5), tilt: pp.tilt || 0,
            });
        });

        ctx.restore();
        requestAnimationFrame(loop);
    }
    requestAnimationFrame(loop);

    let touchStartX = 0, touchStartY = 0;
    canvas.addEventListener('pointerdown', (e) => { touchStartX = e.clientX; touchStartY = e.clientY; });
    canvas.addEventListener('pointerup', (e) => {
        const dx = e.clientX - touchStartX, dy = e.clientY - touchStartY;
        if (Math.hypot(dx, dy) < 22) return;
        if (Math.abs(dx) > Math.abs(dy)) { if (dx < 0) moveLeft(); else moveRight(); }
        else { if (dy < 0) jump(); else slide(); }
    });
    window.addEventListener('keydown', (e) => {
        if (mode !== 'play') return;
        const k = e.key.toLowerCase();
        if (k === 'arrowleft' || k === 'a') { e.preventDefault(); moveLeft(); }
        else if (k === 'arrowright' || k === 'd') { e.preventDefault(); moveRight(); }
        else if (k === 'arrowup' || k === 'w' || e.code === 'Space') { e.preventDefault(); jump(); }
        else if (k === 'arrowdown' || k === 's') { e.preventDefault(); slide(); }
        else if (k === 'b') activateBoard();
    });

    document.getElementById('btn-play').onclick = () => startGame();
    document.getElementById('btn-again').onclick = () => startGame();
    // Beranda game (revisi 2026-12-10): selesai satu sesi, kembali ke layar awal dulu, bukan langsung main lagi.
    document.getElementById('btn-go-home').onclick = () => { mode = 'menu'; elGo.classList.add('hidden'); elScoreBanner.style.display = 'none'; elBoardBtn.style.display = 'none'; elMenu.classList.remove('hidden'); };

    // Resume (revisi 2026-12-05): keep the run while it is playable; offer it back after a sudden exit.
    arcade.trackRun(() => ((mode === 'play' || mode === 'paused') && score > 0 ? {
        score, distance, coins: coinsRun, quiz_correct: quizCorrect, used_free_revive: usedFreeRevive,
        stumbles: stumblesLeft, next_quiz: nextQuizDist, magnet: magnetTimer, board: boardTimer, fever: feverTimer, difficulty,
    } : null));
    // Switching app/tab pauses the run; coming back counts 3-2-1 before it moves again.
    document.addEventListener('visibilitychange', async () => {
        if (document.hidden && mode === 'play') { mode = 'paused'; Music.stop(); return; }
        if (!document.hidden && mode === 'paused' && elGo.classList.contains('hidden')) {
            await arcade.countdown();
            if (mode === 'paused') { invuln = Math.max(invuln, 1.2); mode = 'play'; Music.start(); }
        }
    });
    const pending = arcade.pendingRun();
    if (pending) {
        arcade.askResume({ text: `Larimu ${Math.floor(Number(pending.distance) || 0)}m dengan skor ${Math.floor(Number(pending.score) || 0).toLocaleString('id-ID')} (${(DIFFS[pending.difficulty] || DIFFS.easy).label}) masih tersimpan. Lanjut dari situ atau mulai dari awal?` })
            .then((keep) => { if (keep) startGame(pending); });
    }
    elBoardBtn.onclick = activateBoard;
    document.getElementById('btn-shop').onclick = document.getElementById('btn-menu-shop').onclick = document.getElementById('btn-go-shop').onclick = () => arcade.openShop();
    document.getElementById('btn-lb').onclick = document.getElementById('btn-menu-lb').onclick = document.getElementById('btn-go-lb').onclick = () => arcade.openLeaderboard();
    elMute.onclick = () => { sfx.toggleMute(); renderHUD(arcade.getState()); };
    // Revisi 2026-12-10: menang = lari 250 m; pilihan kesulitan terbuka setelah menang pertama.
    arcade.goal(250, 'lari 250 m');
})();
