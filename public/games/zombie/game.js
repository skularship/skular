(function () {
    const arcade = window.SkularArcade.create('skular-vs-zombie');
    const sfx = arcade.sfx;

    const canvas = document.getElementById('game-canvas');
    const ctx = canvas.getContext('2d');

    const elTop = document.getElementById('pvz-top');
    const elDiamonds = document.getElementById('hud-diamonds');
    const elSun = document.getElementById('pvz-sun');
    const elSeeds = document.getElementById('pvz-seeds');
    const elProgress = document.getElementById('pvz-progress');
    const elLvlLbl = document.getElementById('pvz-level-lbl');
    const elProgFill = document.getElementById('pvz-prog-fill');
    const elProgHead = document.getElementById('pvz-prog-head');
    const elNuke = document.getElementById('btn-nuke');
    const elMenu = document.getElementById('menu-overlay');
    const elMenuStages = document.getElementById('menu-stages');
    const elMenuBoosters = document.getElementById('menu-boosters');
    const elVictory = document.getElementById('victory-overlay');
    const elGo = document.getElementById('gameover-overlay');
    const elMute = document.getElementById('btn-mute');

    // Authentic 7-Stage Plants vs Zombies Story Campaign (Day 1-1..1-5, Night 1-6, Pool 2-1!)
    const STAGES = [
        { id: '1-1', name: '1 Jalur', theme: 'day', rows: 5, activeRows: [2], poolRows: [], totalZ: 4, flags: [4], plants: ['pea'], unlock: 'sunflower', pool: false, types: ['walker'] },
        { id: '1-2', name: '3 Jalur', theme: 'day', rows: 5, activeRows: [1, 2, 3], poolRows: [], totalZ: 10, flags: [10], plants: ['sunflower', 'pea'], unlock: 'cherry', pool: false, types: ['walker'] },
        { id: '1-3', name: '5 Jalur', theme: 'day', rows: 5, activeRows: [0, 1, 2, 3, 4], poolRows: [], totalZ: 14, flags: [14], plants: ['sunflower', 'pea', 'cherry'], unlock: 'wall', pool: false, types: ['walker', 'cone'] },
        { id: '1-4', name: 'Ranjau', theme: 'day', rows: 5, activeRows: [0, 1, 2, 3, 4], poolRows: [], totalZ: 16, flags: [8, 16], plants: ['sunflower', 'pea', 'wall', 'cherry'], unlock: 'potato', pool: false, types: ['walker', 'cone'] },
        { id: '1-5', name: 'Atlet', theme: 'day', rows: 5, activeRows: [0, 1, 2, 3, 4], poolRows: [], totalZ: 18, flags: [9, 18], plants: ['sunflower', 'pea', 'wall', 'potato', 'cherry'], unlock: 'ice', pool: false, types: ['walker', 'cone', 'vaulter'] },
        { id: '1-6', name: 'Malam', theme: 'night', rows: 5, activeRows: [0, 1, 2, 3, 4], poolRows: [], totalZ: 20, flags: [10, 20], plants: ['sunflower', 'pea', 'wall', 'potato', 'ice', 'cherry'], unlock: 'repeater', pool: false, types: ['walker', 'cone', 'bucket', 'vaulter'] },
        { id: '2-1', name: 'Kolam!', theme: 'pool', rows: 6, activeRows: [0, 1, 2, 3, 4, 5], poolRows: [2, 3], totalZ: 22, flags: [11, 22], plants: ['sunflower', 'pea', 'repeater', 'wall', 'lily', 'ice', 'threepeater', 'cherry'], unlock: 'trophy', pool: true, types: ['walker', 'cone', 'bucket', 'vaulter'] },
    ];

    const PLANT_DEFS = {
        sunflower: { key: 'sunflower', icon: '🌻', name: 'Surya', cost: 50, cd: 4.5, hp: 115, desc: 'Menghasilkan +25 Surya secara berkala.' },
        pea: { key: 'pea', icon: '🌱', name: 'Pea', cost: 100, cd: 4.0, hp: 125, desc: 'Menembak peluru kacang lurus ke zombie.' },
        repeater: { key: 'repeater', icon: '🌿', name: 'Double', cost: 200, cd: 5.5, hp: 135, desc: 'Menembak 2 kacang sekaligus tiap serangan!' },
        threepeater: { key: 'threepeater', icon: '🍀', name: '3-Jalur', cost: 300, cd: 7.5, hp: 140, desc: 'Menembak 3 jalur sekaligus (atas, tengah, bawah)!' },
        wall: { key: 'wall', icon: '🥔', name: 'Tembok', cost: 50, cd: 9.0, hp: 620, desc: 'Perisai tebal penahan gigitan zombie.' },
        potato: { key: 'potato', icon: '💣', name: 'Ranjau', cost: 25, cd: 10.0, hp: 100, desc: 'Tumbuh 6 detik lalu meledak saat diinjak zombie!' },
        ice: { key: 'ice', icon: '❄️', name: 'Frost', cost: 175, cd: 6.5, hp: 130, desc: 'Kacang es yang memperlambat zombie 50%.' },
        cherry: { key: 'cherry', icon: '🍒', name: 'Bom', cost: 150, cd: 14.0, hp: 999, desc: 'Meledakkan semua zombie di area 3×3.' },
        lily: { key: 'lily', icon: '🍃', name: 'Teratai', cost: 25, cd: 4.0, hp: 110, water: true, desc: 'Letakkan di kolam agar bisa menanam di atas air!' },
    };

    let stageIdx = 0;
    let W = 0, H = 0, DPR = 1;
    const COLS = 9;
    let ROWS = 5, gridX = 0, gridY = 0, cellW = 72, cellH = 72;
    let hoverRow = -1, hoverCol = -1;

    function layoutGrid() {
        const st = STAGES[stageIdx];
        ROWS = st.rows;
        const topReserve = 116;
        const botReserve = 46;
        const availW = W - 128;
        const availH = H - topReserve - botReserve;
        cellW = Math.max(44, Math.min(92, Math.floor(availW / COLS)));
        cellH = Math.max(44, Math.min(92, Math.floor(availH / ROWS)));
        gridX = Math.floor((W - cellW * COLS) / 2) + 22;
        gridY = Math.floor(topReserve + (availH - cellH * ROWS) / 2);
    }

    function resize() {
        DPR = window.SkularArcade?.gfx ? window.SkularArcade.gfx.maxDpr() : Math.min(window.devicePixelRatio || 1, 2);
        W = window.innerWidth;
        H = window.innerHeight;
        canvas.width = Math.floor(W * DPR);
        canvas.height = Math.floor(H * DPR);
        ctx.setTransform(DPR, 0, 0, DPR, 0, 0);
        layoutGrid();
    }
    window.addEventListener('resize', resize);
    resize();

    const DIFFS = {
        easy: { label: 'Santai', startSun: 250, firstDelay: 8.5, hpMult: 0.6, spdMult: 0.48, spawnGap: 8.2, mult: 1.0 },
        normal: { label: 'Normal', startSun: 150, firstDelay: 6.5, hpMult: 0.95, spdMult: 0.72, spawnGap: 5.5, mult: 1.3 },
        pro: { label: 'Pro', startSun: 100, firstDelay: 4.8, hpMult: 1.2, spdMult: 0.95, spawnGap: 4.2, mult: 1.6 },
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

    function renderStagePicker() {
        elMenuStages.innerHTML = STAGES.map((st, idx) => `
            <button type="button" class="pvz-stage-btn ${st.pool ? 'pool' : ''} ${idx === stageIdx ? 'active' : ''}" data-st="${idx}">
                ${st.pool ? '🏊 ' : (st.theme === 'night' ? '🌙 ' : '☀️ ')}${st.id}
                <small>${st.name}</small>
            </button>
        `).join('');
        elMenuStages.querySelectorAll('[data-st]').forEach((btn) => {
            btn.onclick = () => {
                stageIdx = Number(btn.dataset.st);
                sfx.play('lane');
                renderStagePicker();
            };
        });
    }
    renderStagePicker();

    // Soft 20% Background Music (warm, cozy PvZ-inspired marimba/pizzicato loop)
    const Music = (function () {
        const AC = window.AudioContext || window.webkitAudioContext;
        let ac = null, timer = null, step = 0;
        const BASS = [146.83, 220, 174.61, 220, 164.81, 220, 130.81, 196];
        const MEL = [293.66, 0, 349.23, 329.63, 293.66, 440, 392, 0, 349.23, 329.63, 293.66, 261.63, 293.66, 0, 440, 523.25];
        function note(f, d, type, v) {
            if (!ac || sfx.isMuted() || !f) return;
            const now = ac.currentTime, o = ac.createOscillator(), g = ac.createGain();
            o.type = type; o.frequency.setValueAtTime(f, now);
            g.gain.setValueAtTime(0.0001, now);
            g.gain.exponentialRampToValueAtTime(v, now + 0.015);
            g.gain.exponentialRampToValueAtTime(0.0001, now + d);
            o.connect(g).connect(ac.destination); o.start(now); o.stop(now + d + 0.02);
        }
        function tick() {
            if (mode !== 'play' || sfx.isMuted()) return;
            if (!ac && AC) ac = new AC();
            if (!ac) return;
            if (ac.state === 'suspended') ac.resume().catch(() => {});
            // Strict 20% soft ambient volume!
            note(BASS[step % BASS.length], 0.17, 'triangle', 0.014);
            note(MEL[step % MEL.length], 0.15, 'sine', 0.013);
            step++;
            timer = setTimeout(tick, 280);
        }
        return { start() { clearTimeout(timer); step = 0; timer = setTimeout(tick, 180); }, stop() { clearTimeout(timer); } };
    })();

    const armed = { boost_drone: false, boost_nuke: false };
    function renderHUD(st) {
        elDiamonds.textContent = `💎 ${Number(st.diamonds || 0).toLocaleString('id-ID')}`;
        elMute.textContent = sfx.isMuted() ? '🔇' : '🔊';
        elMenuBoosters.innerHTML = ['boost_drone', 'boost_nuke'].map((key) => {
            const item = st.inventory?.[key];
            if (!item) return '';
            const qty = item.quantity || 0;
            if (qty <= 0) armed[key] = false;
            const on = armed[key] && qty > 0;
            const label = key === 'boost_drone' ? '☀️ +150 Surya' : '☢️ Bom Mega';
            return `<button type="button" class="arc-boost-chip ${on ? 'on' : ''}" data-boost="${key}">${label} (${qty})</button>`;
        }).join('');
        elMenuBoosters.querySelectorAll('[data-boost]').forEach((btn) => {
            btn.onclick = () => {
                const key = btn.dataset.boost;
                if (arcade.qty(key) <= 0) { arcade.openShop(); return; }
                armed[key] = !armed[key]; sfx.play('lane'); renderHUD(arcade.getState());
            };
        });
    }
    arcade.onChange(renderHUD);
    arcade.load();

    // Runtime State
    let mode = 'menu', sun = 200, score = 0, kills = 0, spawnedCount = 0, spawnTimer = 8, skySunTimer = 5;
    let selectedTool = null, quizCd = 0, overdriveTimer = 0, quizCorrect = 0, usedFreeRevive = false, nukeCharges = 0, shake = 0, t = 0;
    let bannerTimer = 0, bannerText = '';
    let rewardDrop = null; // Bouncing Seed Packet Trophy at end of level!
    const seedCds = {};

    const plants = [], zombies = [], peas = [], suns = [], mowers = [], particles = [], debris = [], popups = [];
    const curStage = () => STAGES[stageIdx];
    const isRowActive = (r) => curStage().activeRows.includes(r);
    const isPoolRow = (r) => curStage().poolRows.includes(r);

    function cancelTool() {
        if (selectedTool !== null) { selectedTool = null; sfx.play('cancel'); renderSeedBar(); }
    }

    function selectTool(tool) {
        if (mode !== 'play') return;
        if (selectedTool === tool) { cancelTool(); return; }
        if (tool !== 'shovel') {
            const def = PLANT_DEFS[tool];
            if (!def || sun < def.cost || (seedCds[tool] || 0) > 0) { sfx.play('quiz_no'); return; }
        }
        selectedTool = tool;
        sfx.play('lane');
        renderSeedBar();
    }

    function renderSeedBar() {
        elSun.textContent = String(sun);
        const list = curStage().plants;
        elSeeds.innerHTML = list.map((key, idx) => {
            const p = PLANT_DEFS[key];
            const cd = seedCds[key] || 0;
            const cant = sun < p.cost || cd > 0;
            const sel = selectedTool === key;
            const ratio = cd > 0 ? Math.min(1, cd / p.cd) : 0;
            return `<button type="button" class="pvz-seed ${sel ? 'selected' : ''} ${cant ? 'disabled' : ''}" data-tool="${key}" title="${p.name} (Tombol ${idx + 1})">
                <span class="pvz-seed__key">${idx + 1}</span>
                <span style="font-size:21px;line-height:1;margin-top:4px">${p.icon}</span>
                <span style="color:#78350f;font-size:10px;line-height:1">${p.cost}</span>
                ${ratio > 0 ? `<span class="pvz-seed__cd" style="transform:scaleY(${ratio})"></span>` : ''}
            </button>`;
        }).join('') + `
            <button type="button" class="pvz-seed pvz-seed--shovel ${selectedTool === 'shovel' ? 'selected' : ''}" data-tool="shovel" title="Sekop (Tombol S)">
                <span class="pvz-seed__key">S</span>
                <span style="font-size:20px;margin-top:6px">⛏️</span>
                <span style="font-size:9px">Cabut</span>
            </button>
            <button type="button" class="pvz-seed pvz-seed--quiz ${quizCd > 0 ? 'disabled' : ''}" id="btn-quiz-sun" title="Soal Surya (Tombol Q)">
                <span class="pvz-seed__key" style="color:rgba(255,255,255,0.75)">Q</span>
                <span style="font-size:18px;margin-top:6px">⚡</span>
                <span style="font-size:9px">${quizCd > 0 ? Math.ceil(quizCd) + 's' : '+150'}</span>
            </button>
        `;
        elSeeds.querySelectorAll('[data-tool]').forEach((b) => { b.onclick = () => selectTool(b.dataset.tool); });
        const qb = document.getElementById('btn-quiz-sun');
        if (qb) qb.onclick = () => { if (quizCd <= 0 && mode === 'play') openSunQuiz(); };
    }

    function updateProgressBar() {
        const st = curStage();
        const pct = Math.min(100, (spawnedCount / st.totalZ) * 100);
        elLvlLbl.textContent = `Level ${st.id}`;
        elProgFill.style.width = `${pct}%`;
        elProgHead.style.right = `${pct}%`;
    }

    function spawnBurst(x, y, color, count = 12, sp = 160) {
        for (let i = 0; i < count; i++) {
            const a = Math.random() * Math.PI * 2, v = sp * (0.35 + Math.random() * 0.75);
            particles.push({ x, y, vx: Math.cos(a) * v, vy: Math.sin(a) * v, r: 3 + Math.random() * 3, life: 0.5, color });
        }
    }
    function spawnDebris(x, y, color, shape = 'hat') {
        debris.push({ x, y, vx: 35 + Math.random() * 55, vy: -145 - Math.random() * 55, rot: 0, vr: 6 + Math.random() * 4, life: 0.9, color, shape });
    }
    function addMiniPop(x, y, text, color = '#ffd166') {
        popups.push({ x, y, text, color, life: 0.75, scale: 1.25 });
    }

    function spawnStageZombie(isFlag = false) {
        const st = curStage(), d = curDiff();
        const row = st.activeRows[Math.floor(Math.random() * st.activeRows.length)];
        const inPool = isPoolRow(row);
        const poolTypes = inPool ? st.types.filter((x) => x !== 'vaulter') : st.types;
        let kind = isFlag ? 'flag' : poolTypes[Math.floor(Math.random() * poolTypes.length)];
        if (spawnedCount < 2) kind = 'walker'; // Always ease in with normal zombies!

        const base = {
            walker: { hp: 90, sp: 20, pts: 40 },
            flag: { hp: 110, sp: 24, pts: 70 },
            cone: { hp: 200, sp: 19, pts: 75 },
            bucket: { hp: 350, sp: 17, pts: 120 },
            vaulter: { hp: 135, sp: 35, pts: 95 },
        }[kind];

        const hp = Math.round(base.hp * d.hpMult);
        zombies.push({
            row, x: gridX + COLS * cellW + 34, kind, inPool,
            hp, maxHp: hp, speed: base.sp * d.spdMult, pts: Math.round(base.pts * d.mult),
            slow: 0, flash: 0, eatCd: 0, chompAnim: 0, wob: Math.random() * 6,
            armorDropped: false, armDropped: false,
            hasPole: kind === 'vaulter', vaulting: 0,
        });
        spawnedCount++;
        updateProgressBar();
    }

    function triggerExplode(cx, cy, row, radiusCells) {
        shake = 18; sfx.play('boom');
        spawnBurst(cx, cy, '#ff5e6c', 32, 250);
        spawnBurst(cx, cy, '#ffd166', 24, 190);
        for (let i = zombies.length - 1; i >= 0; i--) {
            const z = zombies[i];
            if (Math.abs(z.row - row) <= radiusCells && Math.abs(z.x - cx) <= cellW * (radiusCells + 0.85)) {
                killZombie(z, i);
            }
        }
    }

    function killZombie(z, idx) {
        kills++; score += z.pts;
        const zy = gridY + (z.row + 0.5) * cellH;
        spawnBurst(z.x, zy, '#4ade80', 12, 140);
        spawnDebris(z.x, zy - 16, '#84cc16', 'head');
        zombies.splice(idx, 1);

        // Check Stage Victory (all stage zombies spawned AND cleared!)
        const st = curStage();
        if (spawnedCount >= st.totalZ && zombies.length === 0 && !rewardDrop) {
            const rx = Math.max(gridX + cellW * 2, Math.min(gridX + cellW * 7, z.x));
            rewardDrop = {
                x: rx, y: zy - 12, vy: -155, groundY: zy + 4,
                unlock: st.unlock, pulse: 0,
            };
            sfx.play('levelup');
        }
    }

    async function collectVictoryCard() {
        if (!rewardDrop) return;
        const unlockKey = rewardDrop.unlock;
        rewardDrop = null;
        mode = 'victory';
        arcade.win('LEVEL MENANG! 🎉');
        arcade.clearRun();
        Music.stop();
        sfx.play('quiz_ok');
        const res = await arcade.finishRun(score + 200, { stage: curStage().id, kills, quiz_correct: quizCorrect, diff: difficulty });

        const def = PLANT_DEFS[unlockKey];
        document.getElementById('vic-title').textContent = def ? `${def.icon} ${def.name} Terbuka!` : '🏆 Semua Level Selesai!';
        document.getElementById('vic-unlock').innerHTML = def
            ? `<div style="font-size:44px;line-height:1">${def.icon}</div><div style="font-weight:900;font-size:17px;margin-top:6px;color:#ffd166">${def.name} · ☀️${def.cost}</div><div style="font-size:12px;color:rgba(255,255,255,0.75);margin-top:4px">${def.desc}</div>`
            : `<div style="font-size:48px">🏆</div><div style="font-weight:900;color:#ffd166;margin-top:6px">Juara Skular vs Zombie!</div>`;
        const rw = [];
        if (res.xp_added > 0) rw.push(`+${res.xp_added} EXP`);
        if (res.diamonds_added > 0) rw.push(`+${res.diamonds_added} 💎`);
        document.getElementById('vic-rewards').textContent = `Skor ${(score + 200).toLocaleString('id-ID')}${rw.length ? ' · ' + rw.join(' · ') : ''}`;
        document.getElementById('btn-next-stage').textContent = stageIdx < STAGES.length - 1
            ? `▶ LANJUT LEVEL ${STAGES[stageIdx + 1].id}`
            : '↻ MAIN ULANG KOLAM 2-1';
        elVictory.classList.remove('hidden');
    }

    function triggerNuke() {
        if (mode !== 'play' || nukeCharges <= 0) return;
        nukeCharges--; elNuke.style.display = nukeCharges > 0 ? 'inline-flex' : 'none';
        shake = 22; sfx.play('boom');
        for (let i = zombies.length - 1; i >= 0; i--) killZombie(zombies[i], i);
    }

    async function openSunQuiz() {
        mode = 'quiz';
        const out = await arcade.askQuiz({ badge: '☀️ SOAL SURYA · +150 SURYA!', allowDiamondRevive: false, seconds: 7 });
        quizCd = 20; mode = 'play';
        if (out === 'correct') {
            quizCorrect++; sun += 150; overdriveTimer = 8; sfx.play('quiz_ok');
            spawnBurst(W / 2, H * 0.4, '#ffd166', 24, 240);
            addMiniPop(W / 2, H * 0.4, '+150 ☀️', '#ffd166');
        } else {
            sun += 25;
        }
        renderSeedBar();
    }

    async function handleHouseBreach() {
        Music.stop();
        arcade.clearRun();
        if (score >= 40 && !usedFreeRevive) {
            mode = 'quiz';
            const out = await arcade.askQuiz({ badge: 'SELAMATKAN RUMAH!', allowDiamondRevive: true, seconds: 7 });
            if (out === 'correct' || out === 'diamond') {
                if (out === 'correct') { usedFreeRevive = true; quizCorrect++; }
                for (let i = zombies.length - 1; i >= 0; i--) {
                    if (zombies[i].x < gridX + cellW * 4.5) killZombie(zombies[i], i);
                }
                sun += 150; mode = 'play'; Music.start(); sfx.play('revive');
                renderSeedBar(); return;
            }
        }
        mode = 'over'; elTop.style.display = 'none'; elProgress.style.display = 'none'; elNuke.style.display = 'none'; sfx.play('gameover');
        const res = await arcade.finishRun(score, { stage: curStage().id, kills, quiz_correct: quizCorrect, diff: difficulty });
        document.getElementById('go-score').textContent = score.toLocaleString('id-ID');
        document.getElementById('go-best').textContent = Number(res.best_score ?? Math.max(score, arcade.getState().best_score || 0)).toLocaleString('id-ID');
        document.getElementById('go-rewards').textContent = `Level ${curStage().id} · ${kills} Zombie`;
        elGo.classList.remove('hidden');
    }

    /**
     * resume: a snapshot from arcade.pendingRun() to continue a paused level (plants, zombies, sun and score kept;
     * peas and suns still on the ground are dropped), then 3-2-1 before the zombies walk again.
     */
    async function startStage(resume = null) {
        if (resume && STAGES[resume.stage_idx]) {
            stageIdx = resume.stage_idx;
            if (DIFFS[resume.difficulty]) {
                difficulty = resume.difficulty;
                document.querySelectorAll('#menu-diff [data-diff]').forEach((b) => b.classList.toggle('active', b.dataset.diff === difficulty));
            }
            renderStagePicker();
        }
        layoutGrid();
        elMenu.classList.add('hidden'); elVictory.classList.add('hidden'); elGo.classList.add('hidden');
        elTop.style.display = 'flex'; elProgress.style.display = 'flex';
        arcade.clearRun();

        let extraSun = 0; nukeCharges = 0;
        if (!resume) {
            if (armed.boost_drone && arcade.qty('boost_drone') > 0 && await arcade.consume('boost_drone')) extraSun = 150;
            armed.boost_drone = false;
            if (armed.boost_nuke && arcade.qty('boost_nuke') > 0 && await arcade.consume('boost_nuke')) nukeCharges = 1;
            armed.boost_nuke = false;
        }
        elNuke.style.display = nukeCharges > 0 ? 'inline-flex' : 'none';

        const st = curStage(), d = curDiff();
        sun = d.startSun + extraSun + (st.id === '1-1' ? 50 : 0);
        score = 0; kills = 0; spawnedCount = 0; spawnTimer = d.firstDelay; skySunTimer = st.theme === 'night' ? 9.5 : 4.5;
        quizCd = 0; overdriveTimer = 0; quizCorrect = 0; usedFreeRevive = false;
        selectedTool = null; rewardDrop = null;
        Object.keys(PLANT_DEFS).forEach((k) => { seedCds[k] = 0; });

        plants.length = 0; zombies.length = 0; peas.length = 0; suns.length = 0; particles.length = 0; debris.length = 0; popups.length = 0;
        mowers.length = 0;
        st.activeRows.forEach((r) => mowers.push({ row: r, x: gridX - 28, active: false, used: false, pool: isPoolRow(r) }));
        if (resume) restoreRun(resume);

        // On Level 1-2+, give 1 starter Sunflower in Santai mode so pace is cozy!
        if (difficulty === 'easy' && st.plants.includes('sunflower')) {
            const safeRow = st.activeRows.find((r) => !isPoolRow(r)) ?? st.activeRows[0];
            plants.push({ row: safeRow, col: 0, key: 'sunflower', hp: 115, maxHp: 115, timer: 5.5, recoil: 0, puff: 0, shake: 0, anim: 0, glow: 0, blink: 2, plantPop: 1, armed: true });
        }

        // Render red wave flags on bottom-right progress track
        const track = document.getElementById('pvz-prog-track');
        track.querySelectorAll('.pvz-flag-dot').forEach((n) => n.remove());
        st.flags.forEach((fCount) => {
            const dot = document.createElement('span');
            dot.className = 'pvz-flag-dot';
            dot.textContent = '🚩';
            dot.style.cssText = `position:absolute;top:-11px;right:${(fCount / st.totalZ) * 100}%;transform:translateX(50%);font-size:11px;`;
            track.appendChild(dot);
        });

        bannerText = `LEVEL ${st.id}`;
        bannerTimer = resume ? 0 : 1.9;
        updateProgressBar();
        renderSeedBar();
        if (resume) {
            elNuke.style.display = nukeCharges > 0 ? 'inline-flex' : 'none';
            mode = 'paused';
            renderHUD(arcade.getState());
            await arcade.countdown();
        }
        mode = 'play';
        Music.start();
        renderHUD(arcade.getState());
    }

    /** Plain copy of the level in grid units, so it fits again after a resize. Null when nothing to resume. */
    function snapshotRun() {
        if ((mode !== 'play' && mode !== 'paused') || rewardDrop) return null;
        if (spawnedCount === 0 && plants.length === 0) return null;
        return {
            stage_idx: stageIdx, difficulty, sun, score, kills, spawned: spawnedCount, spawn_timer: spawnTimer,
            sky_sun_timer: skySunTimer, quiz_cd: quizCd, overdrive: overdriveTimer, quiz_correct: quizCorrect,
            used_free_revive: usedFreeRevive, nukes: nukeCharges, seed_cds: { ...seedCds },
            plants: plants.map((p) => ({ ...p })),
            zombies: zombies.map((z) => ({ ...z, gx: (z.x - gridX) / cellW })),
            mowers: mowers.map((m) => ({ row: m.row, used: m.used || m.active, pool: m.pool })),
        };
    }

    function restoreRun(r) {
        sun = Number(r.sun) || 0; score = Number(r.score) || 0; kills = Number(r.kills) || 0;
        spawnedCount = Number(r.spawned) || 0; spawnTimer = Number(r.spawn_timer) || curDiff().spawnGap;
        skySunTimer = Number(r.sky_sun_timer) || 5; quizCd = Number(r.quiz_cd) || 0; overdriveTimer = Number(r.overdrive) || 0;
        quizCorrect = Number(r.quiz_correct) || 0; usedFreeRevive = !!r.used_free_revive; nukeCharges = Number(r.nukes) || 0;
        Object.keys(PLANT_DEFS).forEach((k) => { seedCds[k] = Number(r.seed_cds?.[k]) || 0; });
        plants.length = 0;
        (r.plants || []).forEach((p) => { if (PLANT_DEFS[p.key] && isRowActive(p.row)) plants.push({ ...p }); });
        zombies.length = 0;
        (r.zombies || []).forEach((z) => {
            if (!isRowActive(z.row)) return;
            const { gx, ...rest } = z;
            zombies.push({ ...rest, x: gridX + Number(gx) * cellW });
        });
        const used = new Set((r.mowers || []).filter((m) => m.used).map((m) => m.row));
        mowers.forEach((m) => { if (used.has(m.row)) m.used = true; });
    }

    function collectSunAt(px, py) {
        const barRect = elSun.getBoundingClientRect();
        const tx = barRect.left + barRect.width / 2, ty = barRect.top + barRect.height / 2;
        for (let i = suns.length - 1; i >= 0; i--) {
            const s = suns[i];
            if (!s.flying && Math.hypot(px - s.x, py - s.y) < 42) {
                s.flying = true; s.tx = tx; s.ty = ty;
                sfx.play('sun_pop');
                spawnBurst(s.x, s.y, '#ffd166', 10, 120);
                addMiniPop(s.x, s.y - 8, '+25', '#ffd166');
                return true;
            }
        }
        return false;
    }

    canvas.addEventListener('contextmenu', (e) => { e.preventDefault(); cancelTool(); });
    canvas.addEventListener('pointermove', (e) => {
        if (mode !== 'play') return;
        const rect = canvas.getBoundingClientRect(), px = e.clientX - rect.left, py = e.clientY - rect.top;
        collectSunAt(px, py);
        const col = Math.floor((px - gridX) / cellW), row = Math.floor((py - gridY) / cellH);
        if (row >= 0 && row < ROWS && col >= 0 && col < COLS && isRowActive(row)) { hoverRow = row; hoverCol = col; }
        else { hoverRow = -1; hoverCol = -1; }
    });

    canvas.addEventListener('pointerdown', (e) => {
        if (mode !== 'play') return;
        if (e.button === 2) { cancelTool(); return; }
        const rect = canvas.getBoundingClientRect(), px = e.clientX - rect.left, py = e.clientY - rect.top;

        // Click Victory Seed Packet Drop!
        if (rewardDrop && Math.hypot(px - rewardDrop.x, py - rewardDrop.y) < 44) {
            collectVictoryCard();
            return;
        }
        if (collectSunAt(px, py)) return;

        const col = Math.floor((px - gridX) / cellW), row = Math.floor((py - gridY) / cellH);
        if (row < 0 || row >= ROWS || col < 0 || col >= COLS || !isRowActive(row)) { cancelTool(); return; }
        if (!selectedTool) return;

        const onWater = isPoolRow(row);
        const existing = plants.filter((p) => p.row === row && p.col === col);
        const hasLily = existing.some((p) => p.key === 'lily');
        const hasTop = existing.some((p) => p.key !== 'lily');

        if (selectedTool === 'shovel') {
            const idx = plants.findLastIndex((p) => p.row === row && p.col === col);
            if (idx !== -1) {
                plants.splice(idx, 1); sfx.play('dig');
                spawnBurst(gridX + (col + 0.5) * cellW, gridY + (row + 0.5) * cellH, '#a16207', 8, 85);
                selectedTool = null; renderSeedBar();
            }
            return;
        }

        const def = PLANT_DEFS[selectedTool];
        if (!def) return;
        if (def.water) {
            if (!onWater || hasLily) { sfx.play('quiz_no'); return; }
        } else {
            if (onWater && !hasLily) { sfx.play('quiz_no'); return; }
            if (hasTop) return;
        }
        if (sun < def.cost || (seedCds[def.key] || 0) > 0) { sfx.play('quiz_no'); return; }

        sun -= def.cost;
        seedCds[def.key] = def.cd;
        const hpMult = 1 + arcade.level('upg_hp') * 0.2 + (arcade.equipped() === 'gardu_heavy' ? 0.35 : 0);

        plants.push({
            row, col, key: def.key,
            hp: Math.round(def.hp * hpMult), maxHp: Math.round(def.hp * hpMult),
            timer: def.key === 'cherry' ? 0.42 : (def.key === 'potato' ? 6.0 : (def.key === 'sunflower' ? 5.8 : 0.65)),
            recoil: 0, puff: 0, shake: 0, anim: Math.random() * 6, glow: 0, blink: 2 + Math.random() * 2,
            plantPop: 1, armed: def.key !== 'potato',
        });
        sfx.play('plant');
        spawnBurst(gridX + (col + 0.5) * cellW, gridY + (row + 0.5) * cellH, onWater ? '#7dd3fc' : '#86efac', 10, 95);
        selectedTool = null; // Auto-cancel like authentic PvZ!
        renderSeedBar();
    });

    // Rich 3D-Shaded Plant Renderer (9 authentic PvZ defenders!)
    function drawPlant3D(p, cx, cy) {
        const key = p.key;
        const sway = Math.sin(p.anim) * 2.4;
        const recoil = p.recoil || 0, puff = p.puff || 0;
        const hpRatio = p.hp / p.maxHp;
        const blinking = (p.blink || 0) < 0.14;
        const popS = p.plantPop ? (1 + Math.sin(p.plantPop * Math.PI) * 0.24) : 1;
        const shX = p.shake > 0 ? Math.sin(t * 48) * 3 : 0;

        ctx.save();
        ctx.translate(cx - recoil * 5 + shX, cy);
        const sc = (Math.min(cellW, cellH) / 72) * popS;
        ctx.scale(sc, sc);

        if (key === 'lily') {
            ctx.fillStyle = 'rgba(0,0,0,0.22)'; ctx.beginPath(); ctx.ellipse(0, 14, 28, 12, 0, 0, Math.PI * 2); ctx.fill();
            const lg = ctx.createRadialGradient(-6, 4, 4, 0, 8, 28);
            lg.addColorStop(0, '#86efac'); lg.addColorStop(0.7, '#22c55e'); lg.addColorStop(1, '#15803d');
            ctx.fillStyle = lg; ctx.beginPath(); ctx.ellipse(0, 10, 27, 13, 0, 0.25, Math.PI * 2 - 0.25); ctx.lineTo(0, 10); ctx.closePath(); ctx.fill();
            ctx.strokeStyle = '#14532d'; ctx.lineWidth = 1.5; ctx.stroke();
            ctx.restore(); return;
        }

        ctx.fillStyle = 'rgba(0,0,0,0.28)';
        ctx.beginPath(); ctx.ellipse(0, 22, 21, 7.5, 0, 0, Math.PI * 2); ctx.fill();

        if (!['wall', 'cherry', 'potato'].includes(key)) {
            ctx.fillStyle = '#15803d'; ctx.beginPath(); ctx.ellipse(-12, 18, 13, 6, -0.3, 0, Math.PI * 2); ctx.ellipse(12, 18, 13, 6, 0.3, 0, Math.PI * 2); ctx.fill();
            ctx.fillStyle = '#22c55e'; ctx.beginPath(); ctx.ellipse(-11, 16, 10, 4, -0.3, 0, Math.PI * 2); ctx.ellipse(11, 16, 10, 4, 0.3, 0, Math.PI * 2); ctx.fill();
        }

        if (key === 'sunflower') {
            ctx.strokeStyle = '#16a34a'; ctx.lineWidth = 7; ctx.lineCap = 'round';
            ctx.beginPath(); ctx.moveTo(0, 18); ctx.quadraticCurveTo(sway * 0.6, 5, sway, -6); ctx.stroke();
            if (p.glow > 0) {
                const gl = ctx.createRadialGradient(sway, -6, 6, sway, -6, 36);
                gl.addColorStop(0, `rgba(255,240,120,${p.glow * 0.75})`); gl.addColorStop(1, 'rgba(255,240,120,0)');
                ctx.fillStyle = gl; ctx.beginPath(); ctx.arc(sway, -6, 36, 0, Math.PI * 2); ctx.fill();
            }
            for (let k = 0; k < 10; k++) {
                const a = (Math.PI * 2 * k) / 10 + t * 0.45, px = sway + Math.cos(a) * 18, py = -6 + Math.sin(a) * 18;
                const pg = ctx.createRadialGradient(px - 2, py - 2, 1, px, py, 9);
                pg.addColorStop(0, '#fef08a'); pg.addColorStop(0.6, '#facc15'); pg.addColorStop(1, '#d97706');
                ctx.fillStyle = pg; ctx.beginPath(); ctx.arc(px, py, 8.5, 0, Math.PI * 2); ctx.fill();
            }
            const fg = ctx.createRadialGradient(sway - 4, -10, 2, sway, -6, 15);
            fg.addColorStop(0, '#b45309'); fg.addColorStop(1, '#451a03');
            ctx.fillStyle = fg; ctx.beginPath(); ctx.arc(sway, -6, 14, 0, Math.PI * 2); ctx.fill();
            if (!blinking) {
                ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.arc(sway - 4.5, -8, 2.8, 0, Math.PI * 2); ctx.arc(sway + 4.5, -8, 2.8, 0, Math.PI * 2); ctx.fill();
                ctx.fillStyle = '#0f172a'; ctx.beginPath(); ctx.arc(sway - 4, -8, 1.4, 0, Math.PI * 2); ctx.arc(sway + 5, -8, 1.4, 0, Math.PI * 2); ctx.fill();
            }
            ctx.strokeStyle = '#fde047'; ctx.lineWidth = 2; ctx.beginPath(); ctx.arc(sway, -4, 5.5, 0.2, Math.PI - 0.2); ctx.stroke();
        } else if (key === 'pea' || key === 'repeater' || key === 'ice' || key === 'threepeater') {
            const cHi = key === 'ice' ? '#bae6fd' : '#bbf7d0';
            const cMid = key === 'ice' ? '#38bdf8' : (key === 'repeater' ? '#16a34a' : '#22c55e');
            const cLo = key === 'ice' ? '#0369a1' : '#14532d';
            const heads = key === 'threepeater' ? [{ ox: -7, oy: -16, s: 0.72 }, { ox: 5, oy: -4, s: 0.8 }, { ox: -7, oy: 6, s: 0.72 }] : [{ ox: 0, oy: -6, s: 1 }];
            ctx.strokeStyle = cLo; ctx.lineWidth = 6.5; ctx.lineCap = 'round';
            heads.forEach((h) => { ctx.beginPath(); ctx.moveTo(0, 18); ctx.quadraticCurveTo(sway * 0.5, 4, sway + h.ox, h.oy); ctx.stroke(); });
            heads.forEach((h) => {
                ctx.save(); ctx.translate(sway + h.ox, h.oy);
                const br = (1 + Math.sin(p.anim * 1.4) * 0.03 + puff * 0.14) * h.s;
                ctx.scale(br, (1 / Math.max(0.88, 1 + puff * 0.1)) * h.s);
                const hg = ctx.createRadialGradient(-6, -8, 2, 0, 0, 20);
                hg.addColorStop(0, cHi); hg.addColorStop(0.45, cMid); hg.addColorStop(1, cLo);
                ctx.fillStyle = hg; ctx.beginPath(); ctx.arc(0, 0, 17, 0, Math.PI * 2); ctx.fill();
                const sg = ctx.createLinearGradient(8, -10, 26, 8);
                sg.addColorStop(0, cMid); sg.addColorStop(1, cLo);
                ctx.fillStyle = sg; ctx.beginPath(); ctx.roundRect(10, -9, 15 + puff * 4, 15, 6); ctx.fill();
                ctx.fillStyle = '#052e16'; ctx.beginPath(); ctx.ellipse(23 + puff * 4, -1.5, 3.8, 6, 0, 0, Math.PI * 2); ctx.fill();
                if (!blinking) {
                    ctx.fillStyle = '#0f172a'; ctx.beginPath(); ctx.arc(4, -5, 4, 0, Math.PI * 2); ctx.fill();
                    ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.arc(5.5, -6.5, 1.6, 0, Math.PI * 2); ctx.fill();
                }
                if (key === 'repeater') {
                    // Fierce Repeater angled eyebrows & leaf crown!
                    ctx.strokeStyle = '#052e16'; ctx.lineWidth = 2.6;
                    ctx.beginPath(); ctx.moveTo(-1, -11); ctx.lineTo(10, -7); ctx.stroke();
                    ctx.fillStyle = '#15803d'; ctx.beginPath(); ctx.ellipse(-13, -10, 9, 4, -0.5, 0, Math.PI * 2); ctx.ellipse(-14, -2, 8, 4, -0.2, 0, Math.PI * 2); ctx.fill();
                } else if (key === 'ice') {
                    ctx.fillStyle = '#e0f2fe'; ctx.beginPath(); ctx.moveTo(-13, -11); ctx.lineTo(-22, -20); ctx.lineTo(-7, -15); ctx.lineTo(-14, -26); ctx.lineTo(-2, -16); ctx.closePath(); ctx.fill();
                }
                ctx.restore();
            });
        } else if (key === 'wall') {
            const bg = ctx.createRadialGradient(-6, -10, 4, 0, 0, 26);
            bg.addColorStop(0, '#fde68a'); bg.addColorStop(0.5, '#b45309'); bg.addColorStop(1, '#78350f');
            ctx.fillStyle = bg; ctx.beginPath(); ctx.ellipse(0, 0, 20, 24, 0, 0, Math.PI * 2); ctx.fill();
            ctx.strokeStyle = '#451a03'; ctx.lineWidth = 2; ctx.stroke();
            if (!blinking) {
                ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.arc(-6, -5, 4.8, 0, Math.PI * 2); ctx.arc(7, -5, 4.8, 0, Math.PI * 2); ctx.fill();
                ctx.fillStyle = '#1c1917'; ctx.beginPath(); ctx.arc(-5, -5, 2.2, 0, Math.PI * 2); ctx.arc(8, -5, 2.2, 0, Math.PI * 2); ctx.fill();
            }
            ctx.strokeStyle = '#451a03'; ctx.lineWidth = 2.2; ctx.beginPath();
            if (hpRatio > 0.6) ctx.arc(1, 5, 5, 0.15, Math.PI - 0.15);
            else if (hpRatio > 0.3) { ctx.moveTo(-5, 7); ctx.lineTo(6, 7); }
            else ctx.arc(1, 10, 5, Math.PI + 0.2, Math.PI * 2 - 0.2);
            ctx.stroke();
            if (hpRatio < 0.65) { ctx.strokeStyle = '#451a03'; ctx.lineWidth = 1.8; ctx.beginPath(); ctx.moveTo(-14, -14); ctx.lineTo(-7, -7); ctx.lineTo(-11, -1); ctx.stroke(); }
        } else if (key === 'potato') {
            // Dirt mound + Potato Mine (buried until armed, then pops up with blinking red bulb!)
            ctx.fillStyle = '#78350f'; ctx.beginPath(); ctx.ellipse(0, 16, 22, 9, 0, 0, Math.PI * 2); ctx.fill();
            if (p.armed) {
                const pg = ctx.createRadialGradient(-4, 0, 2, 0, 6, 18);
                pg.addColorStop(0, '#fde68a'); pg.addColorStop(1, '#a16207');
                ctx.fillStyle = pg; ctx.beginPath(); ctx.ellipse(0, 7, 16, 12, 0, 0, Math.PI * 2); ctx.fill();
                ctx.strokeStyle = '#94a3b8'; ctx.lineWidth = 2.5; ctx.beginPath(); ctx.moveTo(0, -4); ctx.lineTo(0, -15); ctx.stroke();
                ctx.fillStyle = Math.sin(t * 14) > 0 ? '#ef4444' : '#fca5a5';
                ctx.beginPath(); ctx.arc(0, -17, 5, 0, Math.PI * 2); ctx.fill();
                ctx.fillStyle = '#0f172a'; ctx.beginPath(); ctx.arc(-5, 6, 2.3, 0, Math.PI * 2); ctx.arc(5, 6, 2.3, 0, Math.PI * 2); ctx.fill();
            } else {
                ctx.fillStyle = '#94a3b8'; ctx.fillRect(-1.5, 4, 3, 8);
                ctx.fillStyle = '#cbd5e1'; ctx.beginPath(); ctx.arc(0, 3, 3.5, 0, Math.PI * 2); ctx.fill();
            }
        } else if (key === 'cherry') {
            const swell = 1 + Math.max(0, 0.42 - p.timer) * 1.2;
            ctx.scale(swell, swell);
            [-11, 11].forEach((ox) => {
                const cg = ctx.createRadialGradient(ox - 4, -2, 2, ox, 4, 15);
                cg.addColorStop(0, '#fda4af'); cg.addColorStop(0.35, '#ef4444'); cg.addColorStop(1, '#7f1d1d');
                ctx.fillStyle = cg; ctx.beginPath(); ctx.arc(ox, 4, 13, 0, Math.PI * 2); ctx.fill();
            });
            ctx.strokeStyle = '#166534'; ctx.lineWidth = 3; ctx.beginPath(); ctx.moveTo(-11, -8); ctx.quadraticCurveTo(0, -24, 11, -8); ctx.stroke();
            ctx.fillStyle = '#ffd166'; ctx.beginPath(); ctx.arc(0, -18, 5 + Math.sin(t * 32) * 2.5, 0, Math.PI * 2); ctx.fill();
        }
        ctx.restore();
    }

    function drawZombie3D(z) {
        const zy = gridY + (z.row + 0.5) * cellH;
        const sc = Math.min(cellW, cellH) / 72;
        const step = Math.sin(z.wob);
        const chomp = z.chompAnim > 0 ? Math.sin(z.chompAnim * Math.PI) : 0;
        const vaultArc = z.vaulting > 0 ? Math.sin(z.vaulting * Math.PI) * 34 : 0;

        ctx.save();
        ctx.translate(z.x - chomp * 7, zy - vaultArc);
        ctx.scale(sc, sc);

        if (!z.inPool) {
            ctx.fillStyle = 'rgba(0,0,0,0.3)';
            ctx.beginPath(); ctx.ellipse(0, 24 + vaultArc, 20, 7, 0, 0, Math.PI * 2); ctx.fill();
        }

        const skinHi = z.flash > 0 ? '#fff' : (z.slow > 0 ? '#bae6fd' : '#bef264');
        const skinLo = z.flash > 0 ? '#fff' : (z.slow > 0 ? '#0284c7' : '#4d7c0f');
        const coatCol = z.kind === 'vaulter' ? '#dc2626' : '#573d2c';

        if (!z.inPool) {
            ctx.strokeStyle = '#1e293b'; ctx.lineWidth = 6.5; ctx.lineCap = 'round';
            ctx.beginPath();
            ctx.moveTo(-5, 10); ctx.lineTo(-6 + step * 4, 17); ctx.lineTo(-7 + step * 9, 24);
            ctx.moveTo(5, 10); ctx.lineTo(6 - step * 4, 17); ctx.lineTo(7 - step * 9, 24);
            ctx.stroke();
        }

        ctx.strokeStyle = skinLo; ctx.lineWidth = 6;
        ctx.beginPath(); ctx.moveTo(-6, -2); ctx.lineTo(-24 - chomp * 4, -4 - step * 3); ctx.stroke();

        // Flag Zombie's Iconic Red Flag!
        if (z.kind === 'flag') {
            ctx.strokeStyle = '#78350f'; ctx.lineWidth = 3;
            ctx.beginPath(); ctx.moveTo(-20, 2); ctx.lineTo(-20, -34); ctx.stroke();
            ctx.fillStyle = '#dc2626';
            ctx.beginPath(); ctx.moveTo(-20, -34); ctx.lineTo(-44, -28 + Math.sin(t * 8) * 3); ctx.lineTo(-20, -18); ctx.closePath(); ctx.fill();
            ctx.fillStyle = '#ffd166'; ctx.beginPath(); ctx.arc(-30, -26, 4, 0, Math.PI * 2); ctx.fill();
        }

        // Pole Vaulter's Silver Pole!
        if (z.hasPole) {
            ctx.strokeStyle = '#e2e8f0'; ctx.lineWidth = 3.5;
            ctx.beginPath(); ctx.moveTo(-48, 2); ctx.lineTo(22, -4); ctx.stroke();
        }

        const cg = ctx.createLinearGradient(-12, -10, 14, 14);
        cg.addColorStop(0, coatCol); cg.addColorStop(1, '#1e293b');
        ctx.fillStyle = cg; ctx.beginPath(); ctx.roundRect(-12, -9 + step * 1.2, 24, 24, 7); ctx.fill();
        if (z.kind !== 'vaulter') {
            ctx.fillStyle = '#ef4444'; ctx.beginPath(); ctx.moveTo(-4, -8); ctx.lineTo(-1, -8); ctx.lineTo(-2, 6); ctx.lineTo(-6, 4); ctx.closePath(); ctx.fill();
        }

        // Yellow Rubber Duck Tube for Pool Zombies (exact from image_3.png!)
        if (z.inPool) {
            ctx.fillStyle = '#facc15';
            ctx.beginPath(); ctx.ellipse(0, 10, 22, 9, 0, 0, Math.PI * 2); ctx.fill();
            ctx.strokeStyle = '#ca8a04'; ctx.lineWidth = 2; ctx.stroke();
            ctx.fillStyle = '#f97316'; ctx.beginPath(); ctx.moveTo(-22, 6); ctx.lineTo(-29, 9); ctx.lineTo(-22, 12); ctx.fill();
            ctx.strokeStyle = 'rgba(255,255,255,0.65)'; ctx.lineWidth = 2;
            ctx.beginPath(); ctx.arc(0, 14, 24 + Math.sin(t * 6) * 2, 0.2, Math.PI - 0.2); ctx.stroke();
        }

        if (!z.armDropped) {
            ctx.strokeStyle = skinHi; ctx.lineWidth = 6.5;
            ctx.beginPath(); ctx.moveTo(-4, 2); ctx.lineTo(-23 - chomp * 5, 3 + step * 3); ctx.stroke();
        }

        ctx.save(); ctx.translate(-2, -20 + step * 1.4); ctx.rotate(step * 0.08 - 0.1 - chomp * 0.25);
        const hg = ctx.createRadialGradient(-4, -5, 2, 0, 0, 16);
        hg.addColorStop(0, skinHi); hg.addColorStop(1, skinLo);
        ctx.fillStyle = hg; ctx.beginPath(); ctx.arc(0, 0, 14.5, 0, Math.PI * 2); ctx.fill();
        ctx.fillStyle = '#fef9c3'; ctx.beginPath(); ctx.arc(-6, -3, 4.8, 0, Math.PI * 2); ctx.arc(2, -2, 3.6, 0, Math.PI * 2); ctx.fill();
        ctx.fillStyle = '#0f172a'; ctx.beginPath(); ctx.arc(-7, -3, 2, 0, Math.PI * 2); ctx.arc(1.5, -2, 1.5, 0, Math.PI * 2); ctx.fill();
        ctx.fillStyle = '#1e293b'; ctx.beginPath(); ctx.ellipse(-5, 7 + chomp * 2, 5.5, 3 + chomp * 3, 0, 0, Math.PI * 2); ctx.fill();
        if (z.kind === 'vaulter') { ctx.fillStyle = '#38bdf8'; ctx.fillRect(-13, -12, 26, 4); }
        if (z.kind === 'cone' && !z.armorDropped) {
            const cn = ctx.createLinearGradient(-12, -10, 12, -32);
            cn.addColorStop(0, '#fb923c'); cn.addColorStop(1, '#c2410c');
            ctx.fillStyle = cn; ctx.beginPath(); ctx.moveTo(-14, -9); ctx.lineTo(1, -36); ctx.lineTo(14, -9); ctx.closePath(); ctx.fill();
            ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.moveTo(-8, -20); ctx.lineTo(8, -20); ctx.lineTo(10, -15); ctx.lineTo(-10, -15); ctx.closePath(); ctx.fill();
        } else if (z.kind === 'bucket' && !z.armorDropped) {
            const bk = ctx.createLinearGradient(-15, -28, 15, -8);
            bk.addColorStop(0, '#f1f5f9'); bk.addColorStop(0.45, '#94a3b8'); bk.addColorStop(1, '#334155');
            ctx.fillStyle = bk; ctx.beginPath(); ctx.roundRect(-15, -28, 30, 21, 5); ctx.fill();
            ctx.strokeStyle = '#1e293b'; ctx.lineWidth = 2; ctx.stroke();
        }
        ctx.restore();
        if (z.slow > 0) { ctx.strokeStyle = '#7dd3fc'; ctx.lineWidth = 2.5; ctx.beginPath(); ctx.arc(0, -4, 22, 0, Math.PI * 2); ctx.stroke(); }
        ctx.restore();

        if (z.hp < z.maxHp) {
            ctx.fillStyle = 'rgba(0,0,0,0.55)'; ctx.fillRect(z.x - 19, zy - 44 * sc, 38, 4.5);
            ctx.fillStyle = '#ff5e6c'; ctx.fillRect(z.x - 19, zy - 44 * sc, 38 * Math.max(0, z.hp / z.maxHp), 4.5);
        }
    }

    let last = performance.now(), uiTick = 0;
    function loop(now) {
        const dt = Math.min(0.033, (now - last) / 1000);
        last = now; t += dt;

        if (mode === 'play') {
            const st = curStage(), d = curDiff();
            if (quizCd > 0) quizCd = Math.max(0, quizCd - dt);
            if (overdriveTimer > 0) overdriveTimer = Math.max(0, overdriveTimer - dt);
            if (bannerTimer > 0) bannerTimer -= dt;
            Object.keys(seedCds).forEach((k) => { if (seedCds[k] > 0) seedCds[k] = Math.max(0, seedCds[k] - dt); });
            uiTick += dt; if (uiTick >= 0.25) { uiTick = 0; renderSeedBar(); }

            // Sky Suns (slower in Night stage, normal in Day/Pool)
            skySunTimer -= dt;
            if (skySunTimer <= 0) {
                skySunTimer = st.theme === 'night' ? 11.5 : 6.4;
                suns.push({
                    x: gridX + 34 + Math.random() * (COLS * cellW - 68), y: gridY - 18,
                    vx: 0, vy: 56, targetY: gridY + 38 + Math.random() * (ROWS * cellH - 76),
                    val: 25, life: 13, flying: false, arc: false,
                });
            }

            // Scripted Story Stage Spawning (with Flag Waves & Final Wave!)
            if (spawnedCount < st.totalZ) {
                spawnTimer -= dt;
                if (spawnTimer <= 0) {
                    const nextNum = spawnedCount + 1;
                    if (st.flags.includes(nextNum)) {
                        const isFinal = nextNum === st.totalZ;
                        bannerText = isFinal ? 'FINAL WAVE!' : 'HUGE WAVE!';
                        bannerTimer = 2.4;
                        sfx.play('wave_horn');
                        spawnStageZombie(true);
                        const extra = Math.min(st.totalZ - spawnedCount, isFinal ? 3 : 2);
                        for (let k = 0; k < extra; k++) spawnStageZombie(false);
                        spawnTimer = d.spawnGap * 1.15;
                    } else {
                        spawnStageZombie(false);
                        spawnTimer = Math.max(2.4, d.spawnGap - (spawnedCount / st.totalZ) * 2.2);
                    }
                }
            }

            const dmgMult = 1 + arcade.level('upg_damage') * 0.18;
            const rateMult = (1 + arcade.level('upg_firerate') * 0.12) * (overdriveTimer > 0 ? 1.85 : 1);
            const isSniper = arcade.equipped() === 'sniper_beasiswa';

            for (let pi = plants.length - 1; pi >= 0; pi--) {
                const p = plants[pi];
                p.anim += dt * 3.8;
                if (p.recoil > 0) p.recoil = Math.max(0, p.recoil - dt * 5);
                if (p.puff > 0) p.puff = Math.max(0, p.puff - dt * 4);
                if (p.shake > 0) p.shake = Math.max(0, p.shake - dt);
                if (p.plantPop > 0) p.plantPop = Math.max(0, p.plantPop - dt * 4);
                p.blink = (p.blink ?? 2) - dt; if (p.blink <= 0) p.blink = 2.6 + Math.random() * 2.5;

                if (p.key === 'cherry') {
                    p.timer -= dt;
                    if (p.timer <= 0) {
                        triggerExplode(gridX + (p.col + 0.5) * cellW, gridY + (p.row + 0.5) * cellH, p.row, 1);
                        plants.splice(pi, 1);
                    }
                    continue;
                }
                if (p.key === 'potato') {
                    if (!p.armed) {
                        p.timer -= dt;
                        if (p.timer <= 0) { p.armed = true; p.plantPop = 1; sfx.play('sun_pop'); }
                    } else {
                        const px = gridX + (p.col + 0.5) * cellW;
                        if (zombies.some((z) => z.row === p.row && Math.abs(z.x - px) < cellW * 0.42)) {
                            triggerExplode(px, gridY + (p.row + 0.5) * cellH, p.row, 0);
                            plants.splice(pi, 1);
                        }
                    }
                    continue;
                }
                if (p.key === 'sunflower') {
                    p.timer -= dt; p.glow = p.timer < 1.2 ? (1.2 - p.timer) : 0;
                    if (p.timer <= 0) {
                        p.timer = 7.6; p.glow = 0; p.plantPop = 0.8;
                        const px = gridX + (p.col + 0.5) * cellW, py = gridY + (p.row + 0.5) * cellH;
                        suns.push({ x: px, y: py - 14, vx: (Math.random() - 0.5) * 65, vy: -145, targetY: py + 12, val: 25, life: 12, flying: false, arc: true });
                        sfx.play('sun_pop');
                    }
                } else if (['pea', 'repeater', 'ice', 'threepeater'].includes(p.key)) {
                    const lanes = p.key === 'threepeater'
                        ? [p.row - 1, p.row, p.row + 1].filter((r) => r >= 0 && r < ROWS && isRowActive(r))
                        : [p.row];
                    const hasThreat = zombies.some((z) => lanes.includes(z.row) && z.x > gridX + p.col * cellW);
                    if (hasThreat) {
                        p.timer -= dt * rateMult;
                        if (p.timer < 0.25 && p.timer > 0) p.puff = (0.25 - p.timer) * 4;
                        if (p.timer <= 0) {
                            p.timer = 1.48; p.recoil = 1; p.puff = 0;
                            const px = gridX + (p.col + 0.72) * cellW;
                            const shots = p.key === 'repeater' ? [0, 14] : [0];
                            lanes.forEach((lr) => {
                                const py = gridY + (lr + 0.42) * cellH;
                                shots.forEach((ox) => peas.push({
                                    row: lr, x: px - ox, y: py,
                                    dmg: Math.round((p.key === 'ice' ? 24 : 28) * dmgMult),
                                    ice: p.key === 'ice', pierce: isSniper ? 1 : 0,
                                }));
                            });
                            sfx.play('shoot');
                        }
                    }
                }
            }

            for (let i = peas.length - 1; i >= 0; i--) {
                const b = peas[i]; b.x += 375 * dt;
                let remove = b.x > gridX + COLS * cellW + 50;
                for (let j = zombies.length - 1; j >= 0; j--) {
                    const z = zombies[j];
                    if (z.row === b.row && Math.abs(z.x - b.x) < 24) {
                        z.hp -= b.dmg; z.flash = 0.1;
                        if (b.ice) { if (z.slow <= 0) sfx.play('freeze'); z.slow = 4.0; } else sfx.play('splat');
                        if ((z.kind === 'cone' || z.kind === 'bucket') && !z.armorDropped && z.hp <= z.maxHp * 0.42) {
                            z.armorDropped = true; sfx.play('armor_break');
                            spawnDebris(z.x, gridY + (z.row + 0.5) * cellH - 28, z.kind === 'cone' ? '#f97316' : '#94a3b8', 'hat');
                        }
                        if (!z.armDropped && z.hp <= z.maxHp * 0.5) { z.armDropped = true; spawnDebris(z.x - 10, gridY + (z.row + 0.5) * cellH, '#84cc16', 'arm'); }
                        spawnBurst(b.x, b.y, b.ice ? '#7dd3fc' : '#86efac', 5, 90);
                        if (z.hp <= 0) killZombie(z, j);
                        if (b.pierce > 0) b.pierce--; else { remove = true; break; }
                    }
                }
                if (remove) peas.splice(i, 1);
            }

            for (let i = zombies.length - 1; i >= 0; i--) {
                const z = zombies[i];
                if (z.flash > 0) z.flash -= dt; if (z.slow > 0) z.slow -= dt;
                if (z.chompAnim > 0) z.chompAnim = Math.max(0, z.chompAnim - dt * 3.5);
                if (z.vaulting > 0) {
                    z.vaulting = Math.max(0, z.vaulting - dt * 1.8);
                    z.x -= cellW * 1.75 * dt;
                    continue;
                }
                z.wob += dt * (z.slow > 0 ? 3.2 : 5.4);
                const col = Math.floor((z.x - gridX - 10) / cellW);
                const blockerIdx = plants.findLastIndex((p) => p.row === z.row && p.col === col && p.key !== 'cherry' && z.x > gridX + p.col * cellW);
                if (blockerIdx !== -1) {
                    if (z.hasPole) {
                        // Authentic Pole Vaulter leaps over the first plant!
                        z.hasPole = false; z.vaulting = 1; z.speed *= 0.58;
                        sfx.play('vault');
                        continue;
                    }
                    z.eatCd -= dt;
                    if (z.eatCd <= 0) {
                        z.eatCd = 0.72; z.chompAnim = 1;
                        plants[blockerIdx].hp -= 20; plants[blockerIdx].shake = 0.25;
                        sfx.play('chomp');
                        spawnBurst(gridX + (plants[blockerIdx].col + 0.6) * cellW, gridY + (z.row + 0.5) * cellH, '#86efac', 4, 70);
                        if (plants[blockerIdx].hp <= 0) {
                            spawnBurst(gridX + (plants[blockerIdx].col + 0.5) * cellW, gridY + (z.row + 0.5) * cellH, '#86efac', 12, 110);
                            plants.splice(blockerIdx, 1);
                        }
                    }
                } else {
                    z.x -= z.speed * (z.slow > 0 ? 0.45 : 1) * dt;
                }
                if (z.x < gridX + 6) {
                    const mw = mowers.find((m) => m.row === z.row);
                    if (mw && !mw.used && !mw.active) { mw.active = true; sfx.play('boom'); }
                    else if (z.x < gridX - 24) { handleHouseBreach(); break; }
                }
            }

            mowers.forEach((mw) => {
                if (!mw.active) return;
                mw.x += 470 * dt;
                for (let i = zombies.length - 1; i >= 0; i--) {
                    if (zombies[i].row === mw.row && Math.abs(zombies[i].x - mw.x) < 36) killZombie(zombies[i], i);
                }
                if (mw.x > gridX + COLS * cellW + 80) { mw.active = false; mw.used = true; }
            });

            if (rewardDrop) {
                rewardDrop.pulse += dt * 4;
                if (rewardDrop.y < rewardDrop.groundY || rewardDrop.vy < 0) {
                    rewardDrop.vy += 460 * dt;
                    rewardDrop.y = Math.min(rewardDrop.groundY, rewardDrop.y + rewardDrop.vy * dt);
                }
            }

            for (let i = suns.length - 1; i >= 0; i--) {
                const s = suns[i];
                if (s.flying) {
                    s.x += (s.tx - s.x) * Math.min(1, dt * 11); s.y += (s.ty - s.y) * Math.min(1, dt * 11);
                    if (Math.hypot(s.tx - s.x, s.ty - s.y) < 18) { sun += s.val; suns.splice(i, 1); renderSeedBar(); }
                    continue;
                }
                if (s.arc) { s.x += s.vx * dt; s.vy += 420 * dt; s.y += s.vy * dt; if (s.y >= s.targetY && s.vy > 0) { s.y = s.targetY; s.arc = false; } }
                else if (s.y < s.targetY) s.y += 56 * dt;
                s.life -= dt; if (s.life <= 0) suns.splice(i, 1);
            }
        }

        for (let i = particles.length - 1; i >= 0; i--) { const p = particles[i]; p.x += p.vx * dt; p.y += p.vy * dt; p.life -= dt; if (p.life <= 0) particles.splice(i, 1); }
        for (let i = debris.length - 1; i >= 0; i--) { const d = debris[i]; d.x += d.vx * dt; d.y += d.vy * dt; d.vy += 460 * dt; d.rot += d.vr * dt; d.life -= dt; if (d.life <= 0) debris.splice(i, 1); }
        for (let i = popups.length - 1; i >= 0; i--) { popups[i].y -= 36 * dt; popups[i].life -= dt; popups[i].scale += (1 - popups[i].scale) * Math.min(1, dt * 8); if (popups[i].life <= 0) popups.splice(i, 1); }

        // RENDER AUTHENTIC PVZ BACKYARD / NIGHT / POOL STAGE!
        ctx.save();
        if (shake > 0.3) { ctx.translate((Math.random() - 0.5) * shake, (Math.random() - 0.5) * shake); shake *= 0.85; }
        const st = curStage(), isNight = st.theme === 'night';

        ctx.fillStyle = isNight ? '#0a1628' : '#1b4d2e';
        ctx.fillRect(0, 0, W, H);

        // White Wooden Picket Fence at Top (exact from image_2.png & image_3.png!)
        for (let fx = gridX - 6; fx < gridX + COLS * cellW + 10; fx += 26) {
            ctx.fillStyle = isNight ? '#64748b' : '#e7e5e4';
            ctx.beginPath(); ctx.moveTo(fx, gridY - 4); ctx.lineTo(fx, gridY - 26); ctx.lineTo(fx + 10, gridY - 34); ctx.lineTo(fx + 20, gridY - 26); ctx.lineTo(fx + 20, gridY - 4); ctx.closePath(); ctx.fill();
            ctx.strokeStyle = 'rgba(0,0,0,0.22)'; ctx.lineWidth = 1.5; ctx.stroke();
        }

        // Left House Porch + Right Cobblestone Sidewalk
        const pg = ctx.createLinearGradient(0, 0, gridX, 0);
        pg.addColorStop(0, isNight ? '#1e293b' : '#5c3317'); pg.addColorStop(1, isNight ? '#334155' : '#8d5524');
        ctx.fillStyle = pg; ctx.fillRect(0, gridY - 8, gridX, ROWS * cellH + 16);
        ctx.fillStyle = isNight ? '#1e293b' : '#cbd5e1';
        ctx.fillRect(gridX + COLS * cellW, gridY - 8, W - (gridX + COLS * cellW), ROWS * cellH + 16);

        // Lawn / Un-sodded Dirt / Sparkling Swimming Pool Tiles!
        for (let r = 0; r < ROWS; r++) {
            const active = isRowActive(r), pool = isPoolRow(r);
            for (let c = 0; c < COLS; c++) {
                const tx = gridX + c * cellW, ty = gridY + r * cellH, even = (r + c) % 2 === 0;
                if (!active) {
                    // Un-sodded brown garden dirt on Level 1-1 & 1-2!
                    ctx.fillStyle = even ? '#855834' : '#7a4f2d';
                    ctx.fillRect(tx, ty, cellW, cellH);
                } else if (pool) {
                    // Shimmering Turquoise Swimming Pool (exact from image_3.png!)
                    const wg = ctx.createLinearGradient(tx, ty, tx, ty + cellH);
                    wg.addColorStop(0, even ? '#38bdf8' : '#22d3ee');
                    wg.addColorStop(1, even ? '#0284c7' : '#0891b2');
                    ctx.fillStyle = wg; ctx.fillRect(tx, ty, cellW, cellH);
                    const waveX = tx + ((t * 28 + c * 22 + r * 17) % cellW);
                    ctx.fillStyle = 'rgba(255,255,255,0.28)'; ctx.fillRect(waveX, ty + cellH * 0.45, 16, 3);
                } else {
                    const tg = ctx.createLinearGradient(tx, ty, tx, ty + cellH);
                    if (isNight) {
                        tg.addColorStop(0, even ? '#1e5631' : '#184a2a'); tg.addColorStop(1, even ? '#144023' : '#10361d');
                    } else {
                        tg.addColorStop(0, even ? '#68c945' : '#53b634'); tg.addColorStop(1, even ? '#4dae2c' : '#3e9a23');
                    }
                    ctx.fillStyle = tg; ctx.fillRect(tx, ty, cellW, cellH);
                    ctx.fillStyle = 'rgba(255,255,255,0.08)'; ctx.fillRect(tx, ty, cellW, 2.5);
                }
            }
            // White tiled concrete Pool Rim
            if (pool && r === st.poolRows[0]) {
                ctx.fillStyle = '#e2e8f0'; ctx.fillRect(gridX - 4, gridY + r * cellH - 5, COLS * cellW + 8, 7);
            }
            if (pool && r === st.poolRows[st.poolRows.length - 1]) {
                ctx.fillStyle = '#e2e8f0'; ctx.fillRect(gridX - 4, gridY + (r + 1) * cellH - 2, COLS * cellW + 8, 7);
            }
        }
        ctx.strokeStyle = isNight ? '#0f172a' : '#14532d'; ctx.lineWidth = 4;
        ctx.strokeRect(gridX, gridY, COLS * cellW, ROWS * cellH);

        // Subtle Tile Highlight ONLY when player actively clicked a seed/shovel (ZERO idle ghost!)
        if (mode === 'play' && selectedTool && hoverRow >= 0 && hoverCol >= 0) {
            const hx = gridX + hoverCol * cellW, hy = gridY + hoverRow * cellH;
            ctx.fillStyle = selectedTool === 'shovel' ? 'rgba(255,94,108,0.28)' : 'rgba(255,240,150,0.22)';
            ctx.fillRect(hx, hy, cellW, cellH);
            ctx.strokeStyle = selectedTool === 'shovel' ? '#ff5e6c' : '#ffd166';
            ctx.lineWidth = 2.5; ctx.strokeRect(hx + 1.5, hy + 1.5, cellW - 3, cellH - 3);
        }

        // Lawnmowers / Pool Cleaners
        mowers.forEach((mw) => {
            if (mw.used) return;
            const my = gridY + (mw.row + 0.5) * cellH;
            ctx.fillStyle = mw.pool ? '#0ea5e9' : '#dc2626';
            ctx.beginPath(); ctx.roundRect(mw.x - 18, my - 12, 36, 24, 7); ctx.fill();
            ctx.fillStyle = '#ffd166'; ctx.fillRect(mw.x - 8, my - 8, 16, 7);
            ctx.fillStyle = '#0f172a'; ctx.beginPath(); ctx.arc(mw.x - 9, my + 11, 5.5, 0, Math.PI * 2); ctx.arc(mw.x + 9, my + 11, 5.5, 0, Math.PI * 2); ctx.fill();
        });

        // Draw Lily Pads first, then Top Plants
        plants.filter((p) => p.key === 'lily').forEach((p) => drawPlant3D(p, gridX + (p.col + 0.5) * cellW, gridY + (p.row + 0.5) * cellH));
        plants.filter((p) => p.key !== 'lily').forEach((p) => {
            const cx = gridX + (p.col + 0.5) * cellW, cy = gridY + (p.row + 0.5) * cellH;
            drawPlant3D(p, cx, cy);
            if (p.hp < p.maxHp) { ctx.fillStyle = 'rgba(0,0,0,0.5)'; ctx.fillRect(cx - 17, cy + 21, 34, 4); ctx.fillStyle = '#4ade80'; ctx.fillRect(cx - 17, cy + 21, 34 * Math.max(0, p.hp / p.maxHp), 4); }
        });

        [...zombies].sort((a, b) => a.row - b.row).forEach(drawZombie3D);

        peas.forEach((b) => {
            ctx.fillStyle = b.ice ? 'rgba(125,211,252,0.32)' : 'rgba(163,230,53,0.32)';
            ctx.beginPath(); ctx.ellipse(b.x - 10, b.y, 11, 4.5, 0, 0, Math.PI * 2); ctx.fill();
            const pg2 = ctx.createRadialGradient(b.x - 2, b.y - 2, 1, b.x, b.y, 8.5);
            pg2.addColorStop(0, '#fff'); pg2.addColorStop(0.35, b.ice ? '#7dd3fc' : '#bef264'); pg2.addColorStop(1, b.ice ? '#0284c7' : '#15803d');
            ctx.fillStyle = pg2; ctx.beginPath(); ctx.arc(b.x, b.y, 7.5, 0, Math.PI * 2); ctx.fill();
        });

        debris.forEach((d) => {
            ctx.save(); ctx.globalAlpha = Math.max(0, d.life); ctx.translate(d.x, d.y); ctx.rotate(d.rot);
            ctx.fillStyle = d.color;
            if (d.shape === 'arm') ctx.fillRect(-9, -3, 18, 6); else { ctx.beginPath(); ctx.arc(0, 0, 10, 0, Math.PI * 2); ctx.fill(); }
            ctx.restore();
        });
        ctx.globalAlpha = 1;

        // Glowing Victory Seed Packet Drop!
        if (rewardDrop) {
            const def = PLANT_DEFS[rewardDrop.unlock];
            ctx.save(); ctx.translate(rewardDrop.x, rewardDrop.y);
            const g = ctx.createRadialGradient(0, 0, 8, 0, 0, 48 + Math.sin(rewardDrop.pulse) * 8);
            g.addColorStop(0, 'rgba(255,245,157,0.95)'); g.addColorStop(1, 'rgba(255,245,157,0)');
            ctx.fillStyle = g; ctx.beginPath(); ctx.arc(0, 0, 56, 0, Math.PI * 2); ctx.fill();
            ctx.fillStyle = '#f7fee7'; ctx.strokeStyle = '#ffd166'; ctx.lineWidth = 3.5;
            ctx.beginPath(); ctx.roundRect(-26, -32, 52, 64, 10); ctx.fill(); ctx.stroke();
            ctx.font = '32px sans-serif'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
            ctx.fillText(def ? def.icon : '🏆', 0, -4);
            arcade.drawText(ctx, 'KLIK!', 0, 22, { size: 11, color: '#fff', colorBottom: '#ffd166', strokeWidth: 3 });
            ctx.restore();
        }

        suns.forEach((s) => {
            ctx.save(); ctx.translate(s.x, s.y); ctx.rotate(t * 1.4);
            const g = ctx.createRadialGradient(0, 0, 4, 0, 0, 26);
            g.addColorStop(0, '#fffbeb'); g.addColorStop(0.5, '#facc15'); g.addColorStop(1, 'rgba(250,204,21,0)');
            ctx.fillStyle = g; ctx.beginPath(); ctx.arc(0, 0, 26, 0, Math.PI * 2); ctx.fill();
            ctx.fillStyle = '#fde047';
            for (let k = 0; k < 8; k++) { const a = (Math.PI * 2 * k) / 8; ctx.beginPath(); ctx.arc(Math.cos(a) * 13, Math.sin(a) * 13, 4.5, 0, Math.PI * 2); ctx.fill(); }
            ctx.restore();
        });

        particles.forEach((p) => { ctx.globalAlpha = Math.max(0, p.life * 1.8); ctx.fillStyle = p.color; ctx.beginPath(); ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2); ctx.fill(); });
        ctx.globalAlpha = 1;
        popups.forEach((pp) => {
            arcade.drawText(ctx, pp.text, pp.x, pp.y, { size: 17, color: '#fff', colorBottom: pp.color, scale: pp.scale, alpha: Math.min(1, pp.life * 1.4) });
        });

        if (bannerTimer > 0) {
            arcade.drawText(ctx, bannerText, W / 2, H / 2, {
                size: 30, color: '#fff7cc', colorBottom: bannerText.includes('WAVE') ? '#ff5e6c' : '#4ade80', strokeWidth: 7, alpha: Math.min(1, bannerTimer), tilt: -0.02,
            });
        }

        ctx.restore();
        requestAnimationFrame(loop);
    }
    requestAnimationFrame(loop);

    // Keyboard 1-8 for Plants, S/0 for Shovel, Q for Quiz Sun, E for Nuke, Esc to Cancel!
    window.addEventListener('keydown', (e) => {
        if (mode !== 'play') return;
        const k = e.key.toLowerCase();
        if (k === 'escape') { cancelTool(); return; }
        if (k === 's' || k === '0') { selectTool('shovel'); return; }
        if (k === 'q' && quizCd <= 0) { openSunQuiz(); return; }
        if (k === 'e') { triggerNuke(); return; }
        const num = Number.parseInt(k, 10);
        if (num >= 1 && num <= 8) {
            const plantKey = curStage().plants[num - 1];
            if (plantKey) selectTool(plantKey);
        }
    });

    document.getElementById('btn-play').onclick = () => startStage();
    document.getElementById('btn-again').onclick = () => startStage();
    document.getElementById('btn-next-stage').onclick = () => {
        if (stageIdx < STAGES.length - 1) stageIdx++;
        renderStagePicker();
        startStage();
    };
    document.getElementById('btn-vic-menu').onclick = () => { elVictory.classList.add('hidden'); elTop.style.display = 'none'; elProgress.style.display = 'none'; elMenu.classList.remove('hidden'); };
    document.getElementById('btn-go-menu').onclick = () => { elGo.classList.add('hidden'); elTop.style.display = 'none'; elProgress.style.display = 'none'; elMenu.classList.remove('hidden'); };
    elNuke.onclick = triggerNuke;
    document.getElementById('btn-shop').onclick = document.getElementById('btn-menu-shop').onclick = () => arcade.openShop();
    document.getElementById('btn-lb').onclick = document.getElementById('btn-menu-lb').onclick = () => arcade.openLeaderboard();
    elMute.onclick = () => { sfx.toggleMute(); renderHUD(arcade.getState()); };

    // Resume (revisi 2026-12-05): keep the level while it is playable; offer it back after a sudden exit.
    arcade.trackRun(snapshotRun);
    // Switching app/tab pauses the level; coming back counts 3-2-1 before the zombies walk again.
    document.addEventListener('visibilitychange', async () => {
        if (document.hidden && mode === 'play') { mode = 'paused'; Music.stop(); return; }
        if (!document.hidden && mode === 'paused' && elGo.classList.contains('hidden')) {
            await arcade.countdown();
            if (mode === 'paused') { mode = 'play'; Music.start(); }
        }
    });
    const pending = arcade.pendingRun();
    if (pending && STAGES[pending.stage_idx]) {
        arcade.askResume({ text: `Level ${STAGES[pending.stage_idx].id} (${(DIFFS[pending.difficulty] || DIFFS.easy).label}) dengan ${(pending.plants || []).length} tanaman dan skor ${Number(pending.score) || 0} masih tersimpan. Lanjut dari situ atau mulai dari awal?` })
            .then((keep) => { if (keep) startStage(pending); });
    }
    // Revisi 2026-12-10: menang = selesaikan satu level; pilihan kesulitan terbuka setelah menang pertama.
    arcade.goal(0, 'selesaikan 1 level');
})();
