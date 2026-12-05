(function () {
    const arcade = window.SkularArcade.create('skular-vs-zombie');
    const sfx = arcade.sfx;

    const canvas = document.getElementById('game-canvas');
    const ctx = canvas.getContext('2d');

    const elDiamonds = document.getElementById('hud-diamonds');
    const elBest = document.getElementById('hud-best');
    const elXpFill = document.getElementById('xp-fill');
    const elScoreBanner = document.getElementById('score-banner');
    const elScoreNum = document.getElementById('score-num');
    const elScoreSub = document.getElementById('score-sub');
    const elNukeBtn = document.getElementById('btn-nuke');
    const elMenu = document.getElementById('menu-overlay');
    const elMenuBoosters = document.getElementById('menu-boosters');
    const elLvModal = document.getElementById('levelup-overlay');
    const elSkillGrid = document.getElementById('skill-grid');
    const elGo = document.getElementById('gameover-overlay');
    const elMute = document.getElementById('btn-mute');

    let W = 0, H = 0, DPR = 1;
    function resize() {
        DPR = Math.min(window.devicePixelRatio || 1, 2);
        W = window.innerWidth;
        H = window.innerHeight;
        canvas.width = Math.floor(W * DPR);
        canvas.height = Math.floor(H * DPR);
        ctx.setTransform(DPR, 0, 0, DPR, 0, 0);
    }
    window.addEventListener('resize', resize);
    resize();

    const armed = { boost_drone: false, boost_nuke: false };

    function renderHUD(st) {
        elDiamonds.textContent = `💎 ${Number(st.diamonds || 0).toLocaleString('id-ID')}`;
        elBest.textContent = `🏆 ${Number(st.best_score || 0).toLocaleString('id-ID')}`;
        elMute.textContent = sfx.isMuted() ? '🔇' : '🔊';

        elMenuBoosters.innerHTML = ['boost_drone', 'boost_nuke'].map((key) => {
            const item = st.inventory?.[key];
            if (!item) return '';
            const qty = item.quantity || 0;
            if (qty <= 0) armed[key] = false;
            const on = armed[key] && qty > 0;
            return `<button type="button" class="arc-boost-chip ${on ? 'on' : ''}" data-boost="${key}">
                ${key === 'boost_drone' ? '🛸' : '☢️'} ${item.name} (${qty})
            </button>`;
        }).join('');
        elMenuBoosters.querySelectorAll('[data-boost]').forEach((btn) => {
            btn.onclick = () => {
                const key = btn.dataset.boost;
                if (arcade.qty(key) <= 0) {
                    arcade.toast('Stok habis — beli di Toko Diamond dulu!');
                    arcade.openShop();
                    return;
                }
                armed[key] = !armed[key];
                sfx.play('lane');
                renderHUD(arcade.getState());
            };
        });
    }
    arcade.onChange(renderHUD);
    arcade.load();

    // Arena size
    const WORLD = 1600;
    let mode = 'menu'; // menu | play | levelup | quiz | over
    let score = 0;
    let kills = 0;
    let wave = 1;
    let waveTimer = 0;
    let spawnTimer = 0;
    let quizCorrect = 0;
    let usedFreeRevive = false;
    let hasDrone = false;
    let nukeCharges = 0;
    let shake = 0;
    let t = 0;

    const hero = {
        x: WORLD / 2, y: WORLD / 2, r: 19,
        hp: 100, maxHp: 100, speed: 215,
        aim: 0, fireCd: 0, invuln: 0,
        lv: 1, xp: 0, xpNeed: 45,
        dmg: 22, fireRate: 3.1, crit: 0.12,
        multiShot: 1, books: 0, lightning: 0, lightCd: 0,
        droneAng: 0, droneCd: 0,
    };

    const cam = { x: WORLD / 2, y: WORLD / 2 };
    const zombies = [];
    const bullets = [];
    const gems = [];
    const crates = [];
    const particles = [];
    const arcs = [];
    const popups = [];
    const shockwaves = [];

    const keys = {};
    const joy = { active: false, id: null, sx: 0, sy: 0, dx: 0, dy: 0 };

    const SKILLS = [
        { id: 'multi', icon: '🔫', name: 'Peluru Ganda', desc: '+1 proyektil tambahan tiap tembakan!', apply: () => { hero.multiShot = Math.min(5, hero.multiShot + 1); } },
        { id: 'books', icon: '📚', name: 'Buku Orbital', desc: 'Buku berputar mengelilingimu & menebas zombie!', apply: () => { hero.books = Math.min(5, hero.books + 1); } },
        { id: 'light', icon: '⚡', name: 'Petir Beasiswa', desc: 'Menyambar zombie acak dengan petir berantai!', apply: () => { hero.lightning++; } },
        { id: 'dmg', icon: '🔥', name: 'Overclock Plasma', desc: '+30% Damage & +10% Peluang Crit!', apply: () => { hero.dmg = Math.round(hero.dmg * 1.3); hero.crit = Math.min(0.85, hero.crit + 0.1); } },
        { id: 'speed', icon: '☕', name: 'Kopi Espresso', desc: '+18% Kecepatan Lari & +20% Fire Rate!', apply: () => { hero.speed = Math.min(340, hero.speed * 1.18); hero.fireRate *= 1.2; } },
        { id: 'heal', icon: '💚', name: 'Vampire Heal', desc: '+30 Max HP & pulihkan 50% darah sekarang!', apply: () => { hero.maxHp += 30; hero.hp = Math.min(hero.maxHp, hero.hp + hero.maxHp * 0.5); } },
    ];

    function spawnBurst(x, y, color, count = 12, sp = 180) {
        for (let i = 0; i < count; i++) {
            const a = Math.random() * Math.PI * 2;
            const v = sp * (0.35 + Math.random() * 0.75);
            particles.push({ x, y, vx: Math.cos(a) * v, vy: Math.sin(a) * v, r: 2.5 + Math.random() * 3.5, life: 0.45 + Math.random() * 0.25, color });
        }
    }

    function addPopup(x, y, text, color = '#fff', size = 14) {
        popups.push({ x, y, text, color, size, life: 0.85 });
    }

    function spawnZombie(isBoss = false) {
        const ang = Math.random() * Math.PI * 2;
        const dist = Math.max(W, H) * 0.58 + 60;
        const zx = Math.max(40, Math.min(WORLD - 40, hero.x + Math.cos(ang) * dist));
        const zy = Math.max(40, Math.min(WORLD - 40, hero.y + Math.sin(ang) * dist));

        if (isBoss) {
            zombies.push({
                kind: 'boss', x: zx, y: zy, r: 36,
                hp: 340 + wave * 120, maxHp: 340 + wave * 120,
                speed: 78 + wave * 2, dmg: 22, xp: 60, pts: 450,
                flash: 0, wob: Math.random() * 6,
            });
            addPopup(hero.x, hero.y - 55, `⚠️ BOSS WAVE ${wave} DATANG!`, '#ff5e6c', 18);
            sfx.play('boom');
            return;
        }

        const r = Math.random();
        let kind = 'walker', rad = 16, hp = 32 + wave * 10, sp = 82 + wave * 3.5, xp = 10, pts = 25;
        if (wave >= 2 && r < 0.28) {
            kind = 'sprinter'; rad = 13; hp = 20 + wave * 6; sp = 134 + wave * 4; xp = 12; pts = 35;
        } else if (wave >= 3 && r > 0.78) {
            kind = 'brute'; rad = 23; hp = 78 + wave * 22; sp = 62 + wave * 2; xp = 22; pts = 65;
        }
        zombies.push({ kind, x: zx, y: zy, r: rad, hp, maxHp: hp, speed: sp, dmg: 12 + wave * 1.5, xp, pts, flash: 0, wob: Math.random() * 6 });
    }

    function spawnCrate() {
        const ang = Math.random() * Math.PI * 2;
        const d = 180 + Math.random() * 140;
        crates.push({
            x: Math.max(80, Math.min(WORLD - 80, hero.x + Math.cos(ang) * d)),
            y: Math.max(80, Math.min(WORLD - 80, hero.y + Math.sin(ang) * d)),
            r: 20,
            pulse: 0,
        });
        addPopup(hero.x, hero.y - 48, '📦 AIRDROP ILMU MENDARAT!', '#ffd166', 16);
        sfx.play('ring');
    }

    function triggerNuke() {
        if (mode !== 'play' || nukeCharges <= 0) return;
        nukeCharges--;
        elNukeBtn.style.display = nukeCharges > 0 ? 'inline-flex' : 'none';
        shake = 24;
        sfx.play('boom');
        shockwaves.push({ x: hero.x, y: hero.y, r: 20, maxR: 540, color: '#ffd166', life: 0.65 });
        for (let i = zombies.length - 1; i >= 0; i--) {
            const z = zombies[i];
            if (Math.hypot(z.x - hero.x, z.y - hero.y) < 580) {
                damageZombie(z, i, z.kind === 'boss' ? 400 : 9999, true);
            }
        }
        addPopup(hero.x, hero.y - 40, '☢️ MEGA PLASMA NUKE!', '#ffd166', 20);
    }

    function damageZombie(z, idx, amount, isCrit) {
        z.hp -= amount;
        z.flash = 0.12;
        addPopup(z.x, z.y - z.r, isCrit ? `${Math.round(amount)}!` : String(Math.round(amount)), isCrit ? '#ffd166' : '#fff', isCrit ? 17 : 13);
        if (isCrit) sfx.play('crit'); else sfx.play('hit');

        if (z.hp <= 0) {
            kills++;
            score += z.pts;
            spawnBurst(z.x, z.y, z.kind === 'boss' ? '#ffd166' : '#4ade80', z.kind === 'boss' ? 30 : 12, z.kind === 'boss' ? 280 : 160);
            gems.push({ x: z.x, y: z.y, xp: z.xp, big: z.kind === 'boss' || z.kind === 'brute' });
            if (z.kind === 'boss') {
                shake = 18;
                sfx.play('boom');
                for (let k = 0; k < 5; k++) {
                    gems.push({ x: z.x + (Math.random() - 0.5) * 60, y: z.y + (Math.random() - 0.5) * 60, xp: 20, big: true });
                }
            }
            zombies.splice(idx, 1);
        }
    }

    function openLevelUp() {
        mode = 'levelup';
        sfx.play('levelup');
        const pool = [...SKILLS].sort(() => Math.random() - 0.5).slice(0, 3);
        elSkillGrid.innerHTML = pool.map((sk) => `
            <button type="button" class="zmb-skill-btn" data-sk="${sk.id}">
                <div style="font-size:16px;font-weight:900;color:#ffd166">${sk.icon} ${sk.name}</div>
                <div style="font-size:12px;color:rgba(255,255,255,0.78);margin-top:3px">${sk.desc}</div>
            </button>
        `).join('');
        elSkillGrid.querySelectorAll('[data-sk]').forEach((btn) => {
            btn.onclick = () => {
                const chosen = SKILLS.find((s) => s.id === btn.dataset.sk);
                if (chosen) chosen.apply();
                elLvModal.classList.add('hidden');
                mode = 'play';
                sfx.play('buy');
                addPopup(hero.x, hero.y - 36, `⚡ ${chosen?.name}!`, '#7bf0ec', 16);
            };
        });
        elLvModal.classList.remove('hidden');
    }

    async function openCrateQuiz(crateIdx) {
        crates.splice(crateIdx, 1);
        mode = 'quiz';
        const outcome = await arcade.askQuiz({
            badge: '📦 AIRDROP ILMU · FULL HEAL + SHOCKWAVE!',
            allowDiamondRevive: false,
            seconds: 7,
        });
        if (outcome === 'correct') {
            quizCorrect++;
            hero.hp = hero.maxHp;
            score += 200;
            shake = 16;
            shockwaves.push({ x: hero.x, y: hero.y, r: 16, maxR: 340, color: '#7bf0ec', life: 0.55 });
            for (let i = zombies.length - 1; i >= 0; i--) {
                const z = zombies[i];
                if (Math.hypot(z.x - hero.x, z.y - hero.y) < 350) {
                    damageZombie(z, i, 180 + wave * 30, true);
                }
            }
            addPopup(hero.x, hero.y - 40, '✨ FULL HEAL & +200!', '#7bf0ec', 18);
            openLevelUp();
        } else {
            hero.hp = Math.min(hero.maxHp, hero.hp + 20);
            mode = 'play';
            addPopup(hero.x, hero.y - 32, '+20 HP', '#4ade80', 14);
        }
    }

    async function handleDeath() {
        if (score >= 120 && !usedFreeRevive) {
            mode = 'quiz';
            const outcome = await arcade.askQuiz({
                badge: 'BANGKIT LAWAN ZOMBIE · JAWAB CEPAT!',
                allowDiamondRevive: true,
                seconds: 7,
            });
            if (outcome === 'correct' || outcome === 'diamond') {
                if (outcome === 'correct') {
                    usedFreeRevive = true;
                    quizCorrect++;
                }
                hero.hp = hero.maxHp;
                hero.invuln = 3.0;
                shockwaves.push({ x: hero.x, y: hero.y, r: 20, maxR: 320, color: '#ffd166', life: 0.5 });
                zombies.forEach((z) => {
                    const dx = z.x - hero.x, dy = z.y - hero.y, d = Math.hypot(dx, dy) || 1;
                    if (d < 300) { z.x += (dx / d) * 180; z.y += (dy / d) * 180; }
                });
                mode = 'play';
                sfx.play('revive');
                addPopup(hero.x, hero.y - 40, outcome === 'diamond' ? '💎 DIAMOND REVIVE!' : '✨ QUIZ REVIVE!', '#ffd166', 18);
                return;
            }
        }

        mode = 'over';
        elNukeBtn.style.display = 'none';
        sfx.play('gameover');
        const res = await arcade.finishRun(score, { wave, kills, quiz_correct: quizCorrect });
        document.getElementById('go-score').textContent = score.toLocaleString('id-ID');
        document.getElementById('go-best').textContent = Number(res.best_score ?? Math.max(score, arcade.getState().best_score || 0)).toLocaleString('id-ID');
        document.getElementById('go-badge').style.display = res.is_new_best ? 'inline-block' : 'none';
        const rewards = [];
        if (res.xp_added > 0) rewards.push(`+${res.xp_added} EXP`);
        if (res.diamonds_added > 0) rewards.push(`+${res.diamonds_added} 💎`);
        document.getElementById('go-rewards').textContent = rewards.length ? `Hadiah: ${rewards.join(' · ')}` : `Wave ${wave} · ${kills} Zombie tumbang!`;
        elGo.classList.remove('hidden');
    }

    async function startGame() {
        elMenu.classList.add('hidden');
        elGo.classList.add('hidden');
        elLvModal.classList.add('hidden');
        elScoreBanner.style.display = 'block';

        hasDrone = false;
        nukeCharges = 0;
        if (armed.boost_drone && arcade.qty('boost_drone') > 0) {
            if (await arcade.consume('boost_drone')) hasDrone = true;
            armed.boost_drone = false;
        }
        if (armed.boost_nuke && arcade.qty('boost_nuke') > 0) {
            if (await arcade.consume('boost_nuke')) nukeCharges = 1;
            armed.boost_nuke = false;
        }
        elNukeBtn.style.display = nukeCharges > 0 ? 'inline-flex' : 'none';

        const skin = arcade.equipped();
        const dmgBonus = 1 + arcade.level('upg_damage') * 0.18;
        const hpBonus = arcade.level('upg_hp') * 25;
        const rateBonus = 1 + arcade.level('upg_firerate') * 0.12;

        hero.x = WORLD / 2;
        hero.y = WORLD / 2;
        hero.maxHp = Math.round((100 + hpBonus) * (skin === 'gardu_heavy' ? 1.35 : 1));
        hero.hp = hero.maxHp;
        hero.speed = skin === 'gardu_heavy' ? 195 : 220;
        hero.dmg = Math.round((skin === 'sniper_beasiswa' ? 38 : (skin === 'gardu_heavy' ? 19 : 24)) * dmgBonus);
        hero.fireRate = (skin === 'sniper_beasiswa' ? 1.8 : (skin === 'gardu_heavy' ? 2.1 : 3.3)) * rateBonus;
        hero.crit = skin === 'sniper_beasiswa' ? 0.37 : 0.12;
        hero.multiShot = skin === 'gardu_heavy' ? 3 : 1;
        hero.books = 0;
        hero.lightning = 0;
        hero.lv = 1;
        hero.xp = 0;
        hero.xpNeed = 45;
        hero.invuln = 1.2;

        cam.x = hero.x;
        cam.y = hero.y;
        score = 0;
        kills = 0;
        wave = 1;
        waveTimer = 0;
        spawnTimer = 0;
        quizCorrect = 0;
        usedFreeRevive = false;
        zombies.length = 0;
        bullets.length = 0;
        gems.length = 0;
        crates.length = 0;
        particles.length = 0;
        arcs.length = 0;
        popups.length = 0;
        shockwaves.length = 0;
        elXpFill.style.width = '0%';

        for (let i = 0; i < 6; i++) spawnZombie(false);
        mode = 'play';
        renderHUD(arcade.getState());
    }

    function fireWeapon() {
        if (zombies.length === 0) return;
        // Aim at nearest zombie
        let nearest = null, bestD = Infinity;
        for (const z of zombies) {
            const d = Math.hypot(z.x - hero.x, z.y - hero.y);
            if (d < bestD) { bestD = d; nearest = z; }
        }
        if (!nearest || bestD > 560) return;

        const baseAng = Math.atan2(nearest.y - hero.y, nearest.x - hero.x);
        hero.aim = baseAng;
        const skin = arcade.equipped();
        const count = hero.multiShot;
        const spread = skin === 'gardu_heavy' ? 0.22 : 0.12;

        for (let i = 0; i < count; i++) {
            const off = (i - (count - 1) / 2) * spread;
            const ang = baseAng + off;
            const isCrit = Math.random() < hero.crit;
            bullets.push({
                x: hero.x + Math.cos(ang) * 20,
                y: hero.y + Math.sin(ang) * 20,
                vx: Math.cos(ang) * (skin === 'sniper_beasiswa' ? 780 : 540),
                vy: Math.sin(ang) * (skin === 'sniper_beasiswa' ? 780 : 540),
                dmg: hero.dmg * (isCrit ? 1.85 : 1),
                crit: isCrit,
                pierce: skin === 'sniper_beasiswa' ? 3 : 0,
                color: skin === 'sniper_beasiswa' ? '#ffd166' : (skin === 'gardu_heavy' ? '#ff9f1c' : '#7bf0ec'),
                life: 1.0,
            });
        }
        sfx.play(skin === 'gardu_heavy' ? 'shotgun' : (skin === 'sniper_beasiswa' ? 'laser' : 'shoot'));
    }

    let last = performance.now();
    function loop(now) {
        const dt = Math.min(0.033, (now - last) / 1000);
        last = now;
        t += dt;

        if (mode === 'play') {
            // Movement input (Keyboard + Touch Joystick)
            let mx = 0, my = 0;
            if (keys['w'] || keys['arrowup']) my -= 1;
            if (keys['s'] || keys['arrowdown']) my += 1;
            if (keys['a'] || keys['arrowleft']) mx -= 1;
            if (keys['d'] || keys['arrowright']) mx += 1;
            if (joy.active) { mx = joy.dx; my = joy.dy; }
            const len = Math.hypot(mx, my);
            if (len > 0.05) {
                hero.x = Math.max(30, Math.min(WORLD - 30, hero.x + (mx / Math.max(1, len)) * hero.speed * dt));
                hero.y = Math.max(30, Math.min(WORLD - 30, hero.y + (my / Math.max(1, len)) * hero.speed * dt));
            }
            if (hero.invuln > 0) hero.invuln -= dt;

            cam.x += (hero.x - cam.x) * Math.min(1, dt * 8);
            cam.y += (hero.y - cam.y) * Math.min(1, dt * 8);

            // Wave Progression
            waveTimer += dt;
            if (waveTimer >= 16) {
                waveTimer = 0;
                wave++;
                addPopup(hero.x, hero.y - 45, `🔥 WAVE ${wave}!`, '#ffd166', 18);
                if (wave % 2 === 0) spawnCrate();
                if (wave % 5 === 0) spawnZombie(true);
            }

            spawnTimer -= dt;
            if (spawnTimer <= 0 && zombies.length < 55) {
                spawnZombie(false);
                spawnTimer = Math.max(0.26, 1.08 - wave * 0.075);
            }

            // Auto-Fire Weapon
            hero.fireCd -= dt;
            if (hero.fireCd <= 0) {
                fireWeapon();
                hero.fireCd = 1 / hero.fireRate;
            }

            // Orbital Drone Booster
            if (hasDrone) {
                hero.droneAng += dt * 2.6;
                hero.droneCd -= dt;
                if (hero.droneCd <= 0 && zombies.length > 0) {
                    const dx = hero.x + Math.cos(hero.droneAng) * 58;
                    const dy = hero.y + Math.sin(hero.droneAng) * 58;
                    const z = zombies[0];
                    const a = Math.atan2(z.y - dy, z.x - dx);
                    bullets.push({ x: dx, y: dy, vx: Math.cos(a) * 560, vy: Math.sin(a) * 560, dmg: hero.dmg * 0.8, crit: false, pierce: 0, color: '#38bdf8', life: 0.9 });
                    hero.droneCd = 0.45;
                }
            }

            // Chain Lightning Skill
            if (hero.lightning > 0) {
                hero.lightCd -= dt;
                if (hero.lightCd <= 0 && zombies.length > 0) {
                    hero.lightCd = Math.max(0.9, 2.2 - hero.lightning * 0.25);
                    let prevX = hero.x, prevY = hero.y;
                    const targets = Math.min(zombies.length, 2 + hero.lightning);
                    for (let k = 0; k < targets; k++) {
                        const idx = zombies.length - 1 - k;
                        if (idx < 0) break;
                        const z = zombies[idx];
                        arcs.push({ x1: prevX, y1: prevY, x2: z.x, y2: z.y, life: 0.22 });
                        prevX = z.x; prevY = z.y;
                        damageZombie(z, idx, hero.dmg * 1.4, true);
                    }
                }
            }

            // Orbital Books Skill
            if (hero.books > 0) {
                for (let b = 0; b < hero.books; b++) {
                    const ba = t * 3.8 + (Math.PI * 2 * b) / hero.books;
                    const bx = hero.x + Math.cos(ba) * 76;
                    const by = hero.y + Math.sin(ba) * 76;
                    for (let i = zombies.length - 1; i >= 0; i--) {
                        const z = zombies[i];
                        if (Math.hypot(z.x - bx, z.y - by) < z.r + 16 && z.flash <= 0) {
                            damageZombie(z, i, hero.dmg * 0.9, false);
                        }
                    }
                }
            }

            // Update Bullets
            for (let i = bullets.length - 1; i >= 0; i--) {
                const b = bullets[i];
                b.x += b.vx * dt; b.y += b.vy * dt; b.life -= dt;
                let remove = b.life <= 0;
                for (let j = zombies.length - 1; j >= 0; j--) {
                    const z = zombies[j];
                    if (Math.hypot(z.x - b.x, z.y - b.y) < z.r + 8) {
                        damageZombie(z, j, b.dmg, b.crit);
                        if (b.pierce > 0) b.pierce--;
                        else { remove = true; break; }
                    }
                }
                if (remove) bullets.splice(i, 1);
            }

            // Update Zombies
            for (let i = zombies.length - 1; i >= 0; i--) {
                const z = zombies[i];
                if (z.flash > 0) z.flash -= dt;
                z.wob += dt * 7;
                const dx = hero.x - z.x, dy = hero.y - z.y;
                const d = Math.hypot(dx, dy) || 1;
                z.x += (dx / d) * z.speed * dt;
                z.y += (dy / d) * z.speed * dt;

                if (d < hero.r + z.r - 3 && hero.invuln <= 0) {
                    hero.hp -= z.dmg;
                    hero.invuln = 0.55;
                    shake = 10;
                    sfx.play('hit');
                    spawnBurst(hero.x, hero.y, '#ff5e6c', 10, 160);
                    if (hero.hp <= 0) {
                        hero.hp = 0;
                        handleDeath();
                        break;
                    }
                }
            }

            // Update XP Gems (Magnetized!)
            for (let i = gems.length - 1; i >= 0; i--) {
                const g = gems[i];
                const dx = hero.x - g.x, dy = hero.y - g.y;
                const d = Math.hypot(dx, dy);
                if (d < 155 && d > 1) {
                    g.x += (dx / d) * 380 * dt;
                    g.y += (dy / d) * 380 * dt;
                }
                if (d < hero.r + 12) {
                    hero.xp += g.xp;
                    score += 5;
                    sfx.play('coin');
                    gems.splice(i, 1);
                    if (hero.xp >= hero.xpNeed) {
                        hero.xp -= hero.xpNeed;
                        hero.lv++;
                        hero.xpNeed = Math.round(hero.xpNeed * 1.32);
                        openLevelUp();
                    }
                    elXpFill.style.width = `${Math.min(100, (hero.xp / hero.xpNeed) * 100)}%`;
                }
            }

            // Check Airdrop Crates
            for (let i = crates.length - 1; i >= 0; i--) {
                crates[i].pulse += dt * 4;
                if (Math.hypot(crates[i].x - hero.x, crates[i].y - hero.y) < hero.r + crates[i].r + 6) {
                    openCrateQuiz(i);
                    break;
                }
            }

            elScoreNum.textContent = score.toLocaleString('id-ID');
            elScoreSub.textContent = `WAVE ${wave} · LV.${hero.lv} · HP ${Math.ceil(hero.hp)}/${hero.maxHp}`;
        }

        // Visual VFX updates
        for (let i = particles.length - 1; i >= 0; i--) {
            const p = particles[i]; p.x += p.vx * dt; p.y += p.vy * dt; p.life -= dt;
            if (p.life <= 0) particles.splice(i, 1);
        }
        for (let i = arcs.length - 1; i >= 0; i--) {
            arcs[i].life -= dt; if (arcs[i].life <= 0) arcs.splice(i, 1);
        }
        for (let i = shockwaves.length - 1; i >= 0; i--) {
            const sw = shockwaves[i]; sw.r += (sw.maxR - sw.r) * Math.min(1, dt * 7); sw.life -= dt;
            if (sw.life <= 0) shockwaves.splice(i, 1);
        }
        for (let i = popups.length - 1; i >= 0; i--) {
            popups[i].y -= 38 * dt; popups[i].life -= dt;
            if (popups[i].life <= 0) popups.splice(i, 1);
        }

        // RENDER ARENA
        ctx.save();
        ctx.fillStyle = '#0d1f2d';
        ctx.fillRect(0, 0, W, H);

        let sx = 0, sy = 0;
        if (shake > 0.3) {
            sx = (Math.random() - 0.5) * shake;
            sy = (Math.random() - 0.5) * shake;
            shake *= 0.85;
        }
        ctx.translate(W / 2 - cam.x + sx, H / 2 - cam.y + sy);

        // Campus Courtyard Tiled Floor
        ctx.fillStyle = '#132a3b';
        ctx.fillRect(0, 0, WORLD, WORLD);
        ctx.strokeStyle = 'rgba(123, 240, 236, 0.08)';
        ctx.lineWidth = 1.5;
        for (let g = 0; g <= WORLD; g += 80) {
            ctx.beginPath(); ctx.moveTo(g, 0); ctx.lineTo(g, WORLD); ctx.stroke();
            ctx.beginPath(); ctx.moveTo(0, g); ctx.lineTo(WORLD, g); ctx.stroke();
        }
        ctx.strokeStyle = '#ff5e6c';
        ctx.lineWidth = 6;
        ctx.strokeRect(0, 0, WORLD, WORLD);

        // Shockwaves
        shockwaves.forEach((sw) => {
            ctx.strokeStyle = sw.color;
            ctx.globalAlpha = Math.max(0, sw.life * 1.5);
            ctx.lineWidth = 6;
            ctx.beginPath(); ctx.arc(sw.x, sw.y, sw.r, 0, Math.PI * 2); ctx.stroke();
        });
        ctx.globalAlpha = 1;

        // XP Gems
        gems.forEach((g) => {
            ctx.fillStyle = g.big ? '#ffd166' : '#35b5b2';
            ctx.beginPath();
            ctx.moveTo(g.x, g.y - (g.big ? 9 : 6));
            ctx.lineTo(g.x + (g.big ? 7 : 5), g.y);
            ctx.lineTo(g.x, g.y + (g.big ? 9 : 6));
            ctx.lineTo(g.x - (g.big ? 7 : 5), g.y);
            ctx.closePath();
            ctx.fill();
        });

        // Airdrop Crates
        crates.forEach((c) => {
            ctx.strokeStyle = `rgba(255,209,102,${0.4 + 0.4 * Math.sin(c.pulse)})`;
            ctx.lineWidth = 3;
            ctx.beginPath(); ctx.arc(c.x, c.y, 28 + Math.sin(c.pulse) * 6, 0, Math.PI * 2); ctx.stroke();
            ctx.fillStyle = '#f59e0b';
            ctx.beginPath(); ctx.roundRect(c.x - 16, c.y - 16, 32, 32, 8); ctx.fill();
            ctx.fillStyle = '#0f2532';
            ctx.font = '900 16px sans-serif'; ctx.textAlign = 'center';
            ctx.fillText('?', c.x, c.y + 6);
        });

        // Zombies (with wobble, glowing eyes, and HP bars)
        zombies.forEach((z) => {
            ctx.save();
            ctx.translate(z.x, z.y);
            const sq = 1 + Math.sin(z.wob) * 0.08;
            ctx.scale(sq, 1 / sq);

            // Shadow
            ctx.fillStyle = 'rgba(0,0,0,0.35)';
            ctx.beginPath(); ctx.ellipse(0, z.r * 0.75, z.r * 0.9, z.r * 0.35, 0, 0, Math.PI * 2); ctx.fill();

            const col = z.flash > 0 ? '#ffffff' : (z.kind === 'boss' ? '#e11d48' : (z.kind === 'brute' ? '#f97316' : (z.kind === 'sprinter' ? '#a855f7' : '#4ade80')));
            ctx.fillStyle = col;
            ctx.beginPath(); ctx.arc(0, 0, z.r, 0, Math.PI * 2); ctx.fill();
            ctx.strokeStyle = 'rgba(0,0,0,0.45)'; ctx.lineWidth = 2.5; ctx.stroke();

            // Glowing zombie eyes
            ctx.fillStyle = '#fef08a';
            ctx.beginPath();
            ctx.arc(-z.r * 0.32, -z.r * 0.15, z.r * 0.18, 0, Math.PI * 2);
            ctx.arc(z.r * 0.32, -z.r * 0.15, z.r * 0.18, 0, Math.PI * 2);
            ctx.fill();

            if (z.kind === 'boss') {
                ctx.fillStyle = '#ffd166';
                ctx.beginPath();
                ctx.moveTo(-16, -z.r + 2); ctx.lineTo(-10, -z.r - 14); ctx.lineTo(0, -z.r - 4); ctx.lineTo(10, -z.r - 14); ctx.lineTo(16, -z.r + 2);
                ctx.closePath(); ctx.fill();
            }
            ctx.restore();

            if (z.hp < z.maxHp) {
                const bw = z.r * 2.1;
                ctx.fillStyle = 'rgba(0,0,0,0.5)';
                ctx.fillRect(z.x - bw / 2, z.y - z.r - 10, bw, 5);
                ctx.fillStyle = z.kind === 'boss' ? '#ffd166' : '#ff5e6c';
                ctx.fillRect(z.x - bw / 2, z.y - z.r - 10, bw * Math.max(0, z.hp / z.maxHp), 5);
            }
        });

        // Hero + Weapon + Orbital Books + Drone
        if (mode !== 'menu') {
            const skin = arcade.equipped();
            // Orbital Books
            for (let b = 0; b < hero.books; b++) {
                const ba = t * 3.8 + (Math.PI * 2 * b) / hero.books;
                const bx = hero.x + Math.cos(ba) * 76, by = hero.y + Math.sin(ba) * 76;
                ctx.fillStyle = '#ffd166';
                ctx.beginPath(); ctx.roundRect(bx - 10, by - 12, 20, 24, 4); ctx.fill();
                ctx.strokeStyle = '#35b5b2'; ctx.lineWidth = 2; ctx.stroke();
            }
            // Orbital Drone
            if (hasDrone) {
                const dx = hero.x + Math.cos(hero.droneAng) * 58, dy = hero.y + Math.sin(hero.droneAng) * 58;
                ctx.fillStyle = '#38bdf8';
                ctx.beginPath(); ctx.arc(dx, dy, 10, 0, Math.PI * 2); ctx.fill();
                ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.arc(dx, dy, 4, 0, Math.PI * 2); ctx.fill();
            }

            ctx.save();
            ctx.translate(hero.x, hero.y);
            if (hero.invuln > 0 && Math.floor(t * 14) % 2 === 0) ctx.globalAlpha = 0.55;
            // Hero Shadow
            ctx.fillStyle = 'rgba(0,0,0,0.4)';
            ctx.beginPath(); ctx.ellipse(0, 16, 18, 8, 0, 0, Math.PI * 2); ctx.fill();
            // Hero Body
            ctx.fillStyle = skin === 'gardu_heavy' ? '#f59e0b' : (skin === 'sniper_beasiswa' ? '#6366f1' : '#2bb5b2');
            ctx.beginPath(); ctx.arc(0, 0, hero.r, 0, Math.PI * 2); ctx.fill();
            ctx.strokeStyle = '#fff'; ctx.lineWidth = 3; ctx.stroke();
            // Rotating Plasma Weapon
            ctx.rotate(hero.aim);
            ctx.fillStyle = '#0f2532';
            ctx.beginPath(); ctx.roundRect(8, -5, 22, 10, 4); ctx.fill();
            ctx.fillStyle = '#ffd166';
            ctx.fillRect(24, -3, 7, 6);
            ctx.restore();

            // Hero HP Bar
            const hbw = 46;
            ctx.fillStyle = 'rgba(0,0,0,0.6)';
            ctx.fillRect(hero.x - hbw / 2, hero.y + 24, hbw, 6);
            ctx.fillStyle = hero.hp > hero.maxHp * 0.35 ? '#2ecc71' : '#ff5e6c';
            ctx.fillRect(hero.x - hbw / 2, hero.y + 24, hbw * Math.max(0, hero.hp / hero.maxHp), 6);
        }

        // Bullets
        bullets.forEach((b) => {
            ctx.fillStyle = b.color;
            ctx.beginPath(); ctx.arc(b.x, b.y, b.crit ? 6.5 : 4.5, 0, Math.PI * 2); ctx.fill();
        });

        // Chain Lightning Arcs
        arcs.forEach((a) => {
            ctx.strokeStyle = '#7bf0ec';
            ctx.lineWidth = 3.5;
            ctx.beginPath();
            ctx.moveTo(a.x1, a.y1);
            ctx.lineTo((a.x1 + a.x2) / 2 + (Math.random() - 0.5) * 24, (a.y1 + a.y2) / 2 + (Math.random() - 0.5) * 24);
            ctx.lineTo(a.x2, a.y2);
            ctx.stroke();
        });

        // Particles & Floating Damage Numbers
        particles.forEach((p) => {
            ctx.globalAlpha = Math.max(0, p.life * 1.8);
            ctx.fillStyle = p.color;
            ctx.beginPath(); ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2); ctx.fill();
        });
        ctx.globalAlpha = 1;
        popups.forEach((pp) => {
            ctx.globalAlpha = Math.max(0, pp.life * 1.2);
            ctx.font = `900 ${pp.size}px Nunito, sans-serif`;
            ctx.textAlign = 'center';
            ctx.fillStyle = pp.color;
            ctx.fillText(pp.text, pp.x, pp.y);
        });
        ctx.globalAlpha = 1;
        ctx.restore();

        // Draw floating Touch Joystick
        if (joy.active && mode === 'play') {
            ctx.strokeStyle = 'rgba(255,255,255,0.3)';
            ctx.lineWidth = 3;
            ctx.beginPath(); ctx.arc(joy.sx, joy.sy, 48, 0, Math.PI * 2); ctx.stroke();
            ctx.fillStyle = 'rgba(123,240,236,0.65)';
            ctx.beginPath(); ctx.arc(joy.sx + joy.dx * 36, joy.sy + joy.dy * 36, 20, 0, Math.PI * 2); ctx.fill();
        }

        requestAnimationFrame(loop);
    }
    requestAnimationFrame(loop);

    // Input Wiring
    window.addEventListener('keydown', (e) => {
        const k = e.key.toLowerCase();
        keys[k] = true;
        if (k === 'e') triggerNuke();
    });
    window.addEventListener('keyup', (e) => { keys[e.key.toLowerCase()] = false; });

    canvas.addEventListener('pointerdown', (e) => {
        if (mode !== 'play') return;
        joy.active = true; joy.id = e.pointerId; joy.sx = e.clientX; joy.sy = e.clientY; joy.dx = 0; joy.dy = 0;
    });
    canvas.addEventListener('pointermove', (e) => {
        if (!joy.active || e.pointerId !== joy.id) return;
        const dx = e.clientX - joy.sx, dy = e.clientY - joy.sy;
        const d = Math.hypot(dx, dy);
        if (d > 4) {
            const c = Math.min(1, d / 44);
            joy.dx = (dx / d) * c;
            joy.dy = (dy / d) * c;
        }
    });
    const endJoy = (e) => { if (joy.id === e.pointerId) { joy.active = false; joy.dx = 0; joy.dy = 0; } };
    canvas.addEventListener('pointerup', endJoy);
    canvas.addEventListener('pointercancel', endJoy);

    document.getElementById('btn-play').onclick = startGame;
    document.getElementById('btn-again').onclick = startGame;
    elNukeBtn.onclick = triggerNuke;
    document.getElementById('btn-shop').onclick = () => arcade.openShop();
    document.getElementById('btn-menu-shop').onclick = () => arcade.openShop();
    document.getElementById('btn-go-shop').onclick = () => arcade.openShop();
    document.getElementById('btn-lb').onclick = () => arcade.openLeaderboard();
    document.getElementById('btn-menu-lb').onclick = () => arcade.openLeaderboard();
    document.getElementById('btn-go-lb').onclick = () => arcade.openLeaderboard();
    elMute.onclick = () => { sfx.toggleMute(); renderHUD(arcade.getState()); };
})();
