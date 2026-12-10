/**
 * Real-time 60fps True-3D Perspective Stage Renderer (`window.skularStage3D`)
 * powering both the Full-Screen Celebration Showcase (`celebrate.js`) and the
 * Full-Screen Lucky Draw / Gacha Stage (`livewire/premium/partials/vouchers.blade.php`).
 *
 * Renders genuine 3D-projected geometry (faceted polyhedra with directional + specular
 * face shading, tilted 3D gyroscopic rings with racing light comets, volumetric light
 * cones, 3D vortex/hyperspace star-streaks, ballistic twisting 3D metallic ribbons,
 * and tilted 3D shockwaves) with pointer parallax and zero external dependencies.
 * Automatically degrades cleanly under `prefers-reduced-motion: reduce`.
 */
import { prefersReducedMotion } from './motion';

const PALETTES = {
    gold: {
        bgTop: '#081824',
        bgMid: '#132e3f',
        bgGlow: 'rgba(245, 189, 56, 0.34)',
        primary: [245, 189, 56],
        secondary: [94, 240, 236],
        accent: [255, 150, 56],
        spark: '#fff4c2',
        ribbons: ['#f5bd38', '#ffe07d', '#5ef0ec', '#ff9638', '#2ecc71', '#ff616f'],
    },
    rare: {
        bgTop: '#061923',
        bgMid: '#0f384a',
        bgGlow: 'rgba(56, 217, 214, 0.36)',
        primary: [56, 217, 214],
        secondary: [245, 189, 56],
        accent: [125, 249, 255],
        spark: '#d8ffff',
        ribbons: ['#5ef0ec', '#2899ad', '#ffe07d', '#ffffff'],
    },
    epic: {
        bgTop: '#1c0c19',
        bgMid: '#441628',
        bgGlow: 'rgba(255, 97, 111, 0.40)',
        primary: [255, 97, 111],
        secondary: [255, 178, 72],
        accent: [255, 130, 185],
        spark: '#ffe1e6',
        ribbons: ['#ff616f', '#ff9638', '#ffe07d', '#ff9ec4', '#ffffff'],
    },
    legend: {
        bgTop: '#1c1204',
        bgMid: '#442b08',
        bgGlow: 'rgba(255, 206, 74, 0.48)',
        primary: [255, 206, 74],
        secondary: [255, 142, 48],
        accent: [255, 248, 200],
        spark: '#fffbe6',
        ribbons: ['#ffd166', '#ff9f1c', '#fff3b0', '#5ef0ec', '#ffffff'],
    },
    zonk: {
        bgTop: '#0e161d',
        bgMid: '#1f2b35',
        bgGlow: 'rgba(148, 163, 184, 0.16)',
        primary: [148, 163, 184],
        secondary: [100, 116, 139],
        accent: [203, 213, 225],
        spark: '#e2e8f0',
        ribbons: ['#94a3b8', '#cbd5e1', '#64748b'],
    },
};

const rgba = (rgb, a) => `rgba(${rgb[0]},${rgb[1]},${rgb[2]},${Math.max(0, Math.min(1, a))})`;

/** Build unit octahedron geometry (vertices + triangle indices). */
const OCTA_VERTS = [
    [0, -1.45, 0], [0, 1.45, 0],
    [0.92, 0, 0], [-0.92, 0, 0],
    [0, 0, 0.92], [0, 0, -0.92],
];
const OCTA_FACES = [
    [0, 4, 2], [0, 2, 5], [0, 5, 3], [0, 3, 4],
    [1, 2, 4], [1, 5, 2], [1, 3, 5], [1, 4, 3],
];

/** Build unit icosahedron geometry for the 3D Gacha Energy Core. */
const PHI = (1 + Math.sqrt(5)) / 2;
const ICO_VERTS = [
    [-1, PHI, 0], [1, PHI, 0], [-1, -PHI, 0], [1, -PHI, 0],
    [0, -1, PHI], [0, 1, PHI], [0, -1, -PHI], [0, 1, -PHI],
    [PHI, 0, -1], [PHI, 0, 1], [-PHI, 0, -1], [-PHI, 0, 1],
].map(([x, y, z]) => {
    const l = Math.hypot(x, y, z);
    return [x / l, y / l, z / l];
});
const ICO_FACES = [
    [0, 11, 5], [0, 5, 1], [0, 1, 7], [0, 7, 10], [0, 10, 11],
    [1, 5, 9], [5, 11, 4], [11, 10, 2], [10, 7, 6], [7, 1, 8],
    [3, 9, 4], [3, 4, 2], [3, 2, 6], [3, 6, 8], [3, 8, 9],
    [4, 9, 5], [2, 4, 11], [6, 2, 10], [8, 6, 7], [9, 8, 1],
];

/** Rotate a 3D point by Euler angles (rx, ry, rz). */
function rot3D(v, rx, ry, rz) {
    let [x, y, z] = v;
    const cx = Math.cos(rx), sx = Math.sin(rx);
    const y1 = y * cx - z * sx;
    const z1 = y * sx + z * cx;
    y = y1; z = z1;

    const cy = Math.cos(ry), sy = Math.sin(ry);
    const x2 = x * cy + z * sy;
    const z2 = -x * sy + z * cy;
    x = x2; z = z2;

    const cz = Math.cos(rz), sz = Math.sin(rz);
    return [x * cz - y * sz, x * sz + y * cz, z];
}

/**
 * Mount a full-bleed 3D stage canvas inside `container`.
 *
 * @param {HTMLElement} container
 * @param {{mode?: 'celebrate'|'gacha', theme?: string, phase?: string, charge?: number, tier?: string, game?: string}} [initial]
 * @returns {{update: (patch: object) => void, impulse: (power?: number) => void, triggerFlash: () => void, destroy: () => void}}
 */
export function mount(container, initial = {}) {
    const noop = { update() {}, impulse() {}, triggerFlash() {}, destroy() {} };
    if (!container || prefersReducedMotion()) {
        return noop;
    }

    const canvas = document.createElement('canvas');
    canvas.className = 'sk-stage3d-canvas';
    canvas.setAttribute('aria-hidden', 'true');
    container.prepend(canvas);

    const ctx = canvas.getContext('2d');
    if (!ctx) {
        canvas.remove();
        return noop;
    }

    let W = 1, H = 1, DPR = 1;
    function resize() {
        const rect = container.getBoundingClientRect();
        // Mode ringan (revisi 2026-12-10): weak devices draw the stage at 1x pixels.
        DPR = Math.min(window.devicePixelRatio || 1, window.skularLite ? 1 : 2);
        W = Math.max(1, rect.width || window.innerWidth);
        H = Math.max(1, rect.height || window.innerHeight);
        canvas.width = Math.round(W * DPR);
        canvas.height = Math.round(H * DPR);
        ctx.setTransform(DPR, 0, 0, DPR, 0, 0);
    }
    resize();
    window.addEventListener('resize', resize, { passive: true });

    const cfg = {
        mode: initial.mode || 'celebrate',
        theme: initial.theme || 'gold',
        phase: initial.phase || 'play',
        charge: Number(initial.charge || 0),
        tier: initial.tier || 'rare',
        game: initial.game || 'tap',
    };

    // Pointer parallax state (-1..1)
    let targetPx = 0, targetPy = 0, px = 0, py = 0;
    const onPointerMove = (e) => {
        targetPx = ((e.clientX / Math.max(1, window.innerWidth)) - 0.5) * 2;
        targetPy = ((e.clientY / Math.max(1, window.innerHeight)) - 0.5) * 2;
    };
    window.addEventListener('pointermove', onPointerMove, { passive: true });

    // Camera & animation clocks
    let elapsed = 0;
    let camPunch = 0;
    let shake = 0;
    let flashAlpha = 0;
    let wave2Done = false;
    let wave3Done = false;
    let destroyed = false;
    let rafId = 0;
    let lastNow = performance.now();

    // Scene populations
    const motes = Array.from({ length: 85 }, () => ({
        x: (Math.random() - 0.5) * 1400,
        y: (Math.random() - 0.5) * 950,
        z: 140 + Math.random() * 980,
        vy: -22 - Math.random() * 44,
        r: 1.6 + Math.random() * 3.8,
        twinkle: Math.random() * Math.PI * 2,
        tone: Math.random() < 0.65 ? 0 : 1,
    }));

    const crystals = Array.from({ length: 14 }, (_, i) => ({
        orbitR: 175 + (i % 4) * 78 + Math.random() * 40,
        angle: (Math.PI * 2 * i) / 14 + Math.random() * 0.3,
        speed: (0.28 + Math.random() * 0.32) * (i % 2 === 0 ? 1 : -1),
        yOff: (Math.random() - 0.5) * 240,
        tilt: (Math.random() - 0.5) * 0.65,
        scale: 13 + Math.random() * 14,
        rx: Math.random() * 6, ry: Math.random() * 6, rz: Math.random() * 6,
        vrx: 0.7 + Math.random() * 1.4, vry: 1.0 + Math.random() * 1.6, vrz: 0.5 + Math.random(),
        useSecondary: i % 3 === 0,
    }));

    const vortex = Array.from({ length: 110 }, () => ({
        angle: Math.random() * Math.PI * 2,
        radius: 120 + Math.random() * 540,
        z: 60 + Math.random() * 880,
        speed: 0.6 + Math.random() * 1.4,
        size: 1.8 + Math.random() * 3.2,
    }));

    const ribbons = [];
    const shockwaves = [];
    const shards = [];

    function activePalette() {
        if (cfg.mode === 'gacha') {
            return PALETTES[cfg.tier] || PALETTES.rare;
        }
        return PALETTES[cfg.theme] || PALETTES.gold;
    }

    function project(x, y, z) {
        const fov = 620;
        const camZ = -520 + camPunch * 70;
        const dz = Math.max(80, z - camZ);
        const s = fov / dz;
        const cx = W * 0.5 + px * 26 * (1 - Math.min(1, dz / 1300));
        const cy = H * (cfg.mode === 'celebrate' ? 0.42 : 0.48) + py * 18 * (1 - Math.min(1, dz / 1300));
        return { x: cx + x * s, y: cy + y * s, s, dz };
    }

    function spawnShockwave(maxR = 460, tiltX = 1.08, color = null, lineWidth = 5) {
        shockwaves.push({
            r: 22,
            maxR,
            life: 0.85,
            maxLife: 0.85,
            tiltX,
            tiltY: (Math.random() - 0.5) * 0.55,
            color,
            lineWidth,
        });
    }

    function spawnRibbons(ox, oy, count = 48, power = 520) {
        const pal = activePalette();
        for (let i = 0; i < count; i++) {
            const ang = (Math.PI * 2 * i) / count + (Math.random() - 0.5) * 0.4;
            const elev = (Math.random() - 0.35) * 1.2;
            const spd = power * (0.4 + Math.random() * 0.85);
            ribbons.push({
                x: ox,
                y: oy,
                z: (Math.random() - 0.5) * 160,
                vx: Math.cos(ang) * spd,
                vy: Math.sin(ang) * spd - power * 0.34,
                vz: Math.sin(elev) * spd * 0.75,
                rx: Math.random() * 6, ry: Math.random() * 6, rz: Math.random() * 6,
                vrx: (Math.random() - 0.5) * 14, vry: (Math.random() - 0.5) * 12, vrz: (Math.random() - 0.5) * 9,
                w: 8 + Math.random() * 9,
                h: 4 + Math.random() * 5,
                life: 2.1 + Math.random() * 1.1,
                maxLife: 3.2,
                color: pal.ribbons[i % pal.ribbons.length],
                isSpark: i % 3 === 0,
            });
        }
    }

    function spawnCrystalShatter(count = 44) {
        const pal = activePalette();
        for (let i = 0; i < count; i++) {
            const theta = Math.random() * Math.PI * 2;
            const phi = (Math.random() - 0.5) * Math.PI;
            const spd = 340 + Math.random() * 620;
            shards.push({
                x: 0, y: 0, z: 0,
                vx: Math.cos(theta) * Math.cos(phi) * spd,
                vy: Math.sin(phi) * spd,
                vz: -240 - Math.random() * 520, // flies TOWARD camera!
                scale: 9 + Math.random() * 14,
                rx: Math.random() * 6, ry: Math.random() * 6, rz: Math.random() * 6,
                vrx: (Math.random() - 0.5) * 11, vry: (Math.random() - 0.5) * 11, vrz: (Math.random() - 0.5) * 8,
                life: 1.15 + Math.random() * 0.45,
                maxLife: 1.6,
                rgb: i % 3 === 0 ? pal.secondary : pal.primary,
            });
        }
    }

    /** Draw a true 3D lit polyhedron (octahedron or icosahedron) at world (cx, cy, cz). */
    function drawPoly3D(verts, faces, cx, cy, cz, scale, rx, ry, rz, baseRgb, wireAlpha = 0.35, glow = false) {
        const transformed = verts.map((v) => {
            const r = rot3D(v, rx, ry, rz);
            return [cx + r[0] * scale, cy + r[1] * scale, cz + r[2] * scale];
        });
        const projected = transformed.map(([x, y, z]) => project(x, y, z));

        // Directional studio key light (top-right-front)
        const lx = 0.45, ly = -0.58, lz = -0.68;

        const faceList = [];
        for (let i = 0; i < faces.length; i++) {
            const [a, b, c] = faces[i];
            const va = transformed[a], vb = transformed[b], vc = transformed[c];
            const ux = vb[0] - va[0], uy = vb[1] - va[1], uz = vb[2] - va[2];
            const vx = vc[0] - va[0], vy = vc[1] - va[1], vz = vc[2] - va[2];
            const nx = uy * vz - uz * vy;
            const ny = uz * vx - ux * vz;
            const nz = ux * vy - uy * vx;
            const nl = Math.hypot(nx, ny, nz) || 1;
            const nnx = nx / nl, nny = ny / nl, nnz = nz / nl;

            // Backface cull relative to camera looking along +Z so crystal facets stay crisp & luminous
            if (nnz > 0.08) continue;

            const avgZ = (va[2] + vb[2] + vc[2]) / 3;
            const ndl = Math.max(0, -(nnx * lx + nny * ly + nnz * lz));
            const rim = Math.pow(1 - Math.abs(nnz), 2.2) * (glow ? 0.55 : 0.28);
            const spec = Math.pow(Math.max(0, ndl), 6);
            faceList.push({ a, b, c, avgZ, ndl, rim, spec });
        }

        faceList.sort((p, q) => q.avgZ - p.avgZ);

        for (let i = 0; i < faceList.length; i++) {
            const f = faceList[i];
            const pa = projected[f.a], pb = projected[f.b], pc = projected[f.c];
            const shade = (glow ? 0.48 : 0.38) + f.ndl * 0.62;
            const add = (f.spec * 235) + (f.rim * 165);
            const rr = Math.min(255, Math.round(baseRgb[0] * shade + add));
            const gg = Math.min(255, Math.round(baseRgb[1] * shade + add));
            const bb = Math.min(255, Math.round(baseRgb[2] * shade + add));

            ctx.fillStyle = `rgba(${rr},${gg},${bb},${glow ? 0.94 : 0.92})`;
            ctx.beginPath();
            ctx.moveTo(pa.x, pa.y);
            ctx.lineTo(pb.x, pb.y);
            ctx.lineTo(pc.x, pc.y);
            ctx.closePath();
            ctx.fill();

            if (wireAlpha > 0) {
                ctx.strokeStyle = `rgba(255,255,255,${wireAlpha * (0.4 + f.ndl * 0.6)})`;
                ctx.lineWidth = Math.max(0.8, 1.35 * pa.s);
                ctx.stroke();
            }
        }
    }

    /** Draw a tilted 3D gyroscopic ring with racing specular light comet. */
    function drawGyroRing(radius, rx, ry, rz, rgb, cometAngle, alpha = 0.72, width = 2.6) {
        const segs = 88;
        ctx.lineCap = 'round';
        let prev = null;
        for (let i = 0; i <= segs; i++) {
            const a = (Math.PI * 2 * i) / segs;
            const r = rot3D([Math.cos(a) * radius, Math.sin(a) * radius, 0], rx, ry, rz);
            const pt = project(r[0], r[1], r[2]);
            if (prev) {
                const depthFade = r[2] < 0 ? 1 : 0.36;
                ctx.strokeStyle = rgba(rgb, alpha * depthFade);
                ctx.lineWidth = Math.max(1, width * pt.s * (r[2] < 0 ? 1.15 : 0.75));
                ctx.beginPath();
                ctx.moveTo(prev.x, prev.y);
                ctx.lineTo(pt.x, pt.y);
                ctx.stroke();
            }
            prev = pt;
        }
        // Racing glowing specular bead
        const cr = rot3D([Math.cos(cometAngle) * radius, Math.sin(cometAngle) * radius, 0], rx, ry, rz);
        const cp = project(cr[0], cr[1], cr[2]);
        const rad = Math.max(4, 14 * cp.s);
        const cg = ctx.createRadialGradient(cp.x, cp.y, 1, cp.x, cp.y, rad);
        cg.addColorStop(0, '#ffffff');
        cg.addColorStop(0.4, rgba(rgb, 0.9));
        cg.addColorStop(1, rgba(rgb, 0));
        ctx.fillStyle = cg;
        ctx.beginPath();
        ctx.arc(cp.x, cp.y, rad, 0, Math.PI * 2);
        ctx.fill();
    }

    /** Draw volumetric breathing light cones from center (replaces flat CSS conic pizza!). */
    function drawVolumetricCones(pal, speedMult = 1, intensity = 1) {
        const c = project(0, 0, 80);
        const maxLen = Math.hypot(W, H) * 0.72;
        ctx.save();
        ctx.globalCompositeOperation = 'lighter';

        // Core volumetric nebula halo
        const halo = ctx.createRadialGradient(c.x, c.y, 10, c.x, c.y, maxLen * 0.62);
        halo.addColorStop(0, rgba(pal.primary, 0.34 * intensity));
        halo.addColorStop(0.35, rgba(pal.secondary, 0.14 * intensity));
        halo.addColorStop(1, 'rgba(0,0,0,0)');
        ctx.fillStyle = halo;
        ctx.fillRect(0, 0, W, H);

        // 10 organic overlapping volumetric light shafts
        for (let i = 0; i < 10; i++) {
            const ang = elapsed * (0.14 + (i % 3) * 0.04) * speedMult * (i % 2 === 0 ? 1 : -0.7) + (Math.PI * 2 * i) / 10;
            const spread = 0.08 + Math.sin(elapsed * 1.4 + i) * 0.03;
            const breathe = (0.09 + 0.07 * Math.sin(elapsed * 2.1 + i * 1.7)) * intensity;
            const col = i % 3 === 0 ? pal.secondary : pal.primary;
            const rg = ctx.createRadialGradient(c.x, c.y, 14, c.x, c.y, maxLen);
            rg.addColorStop(0, rgba(col, breathe * 1.45));
            rg.addColorStop(0.55, rgba(col, breathe * 0.45));
            rg.addColorStop(1, rgba(col, 0));
            ctx.fillStyle = rg;
            ctx.beginPath();
            ctx.moveTo(c.x, c.y);
            ctx.arc(c.x, c.y, maxLen, ang - spread, ang + spread);
            ctx.closePath();
            ctx.fill();
        }
        ctx.restore();
    }

    // Initial dramatic entrance burst for Celebration mode!
    if (cfg.mode === 'celebrate') {
        camPunch = 1.6;
        shake = 10;
        flashAlpha = 0.55;
        spawnShockwave(480, 1.12, null, 6);
        spawnShockwave(340, 0.92, PALETTES.gold.secondary, 3.5);
        spawnRibbons(0, -30, 56, 560);
    }

    function frame(now) {
        if (destroyed) return;
        const dt = Math.min(0.033, Math.max(0.004, (now - lastNow) / 1000));
        lastNow = now;
        elapsed += dt;

        // Smooth pointer parallax & camera recoil recovery
        px += (targetPx - px) * Math.min(1, dt * 5);
        py += (targetPy - py) * Math.min(1, dt * 5);
        camPunch *= Math.pow(0.06, dt);
        shake *= Math.pow(0.02, dt);
        flashAlpha = Math.max(0, flashAlpha - dt * 2.2);

        const pal = activePalette();

        // Multi-wave timed celebration cannons
        if (cfg.mode === 'celebrate') {
            if (!wave2Done && elapsed > 0.3) {
                wave2Done = true;
                spawnRibbons(-290, 220, 26, 480);
                spawnRibbons(290, 220, 26, 480);
            }
            if (!wave3Done && elapsed > 0.72) {
                wave3Done = true;
                spawnShockwave(520, 1.18, pal.primary, 3);
                spawnRibbons(0, -140, 24, 380);
            }
        }

        // Camera tremble during Gacha charge climax
        let sx = 0, sy = 0;
        const chargeShake = cfg.mode === 'gacha' && cfg.phase === 'charge' ? 5.5 : 0;
        if (shake > 0.25 || chargeShake > 0) {
            const amp = shake + chargeShake;
            sx = (Math.random() - 0.5) * amp;
            sy = (Math.random() - 0.5) * amp;
        }

        ctx.save();
        ctx.translate(sx, sy);

        // 1. Deep Atmospheric 3D Studio Backdrop
        const bg = ctx.createRadialGradient(W * 0.5, H * 0.44, 20, W * 0.5, H * 0.5, Math.hypot(W, H) * 0.72);
        bg.addColorStop(0, pal.bgMid);
        bg.addColorStop(0.55, pal.bgTop);
        bg.addColorStop(1, '#040b12');
        ctx.fillStyle = bg;
        ctx.fillRect(-20, -20, W + 40, H + 40);

        // 2. Volumetric 3D God-Rays & Nebula
        const isCharge = cfg.mode === 'gacha' && cfg.phase === 'charge';
        const isZonk = cfg.mode === 'gacha' && cfg.phase === 'reveal' && cfg.tier === 'zonk';
        const raySpeed = isCharge ? 4.8 : (cfg.mode === 'gacha' ? 1.2 + cfg.charge * 0.025 : 1.0);
        const rayInt = isZonk ? 0.25 : (isCharge ? 1.55 : (cfg.mode === 'gacha' && cfg.tier === 'legend' ? 1.4 : 1.0));
        drawVolumetricCones(pal, raySpeed, rayInt);

        // 3. 3D Starfield / Bokeh Motes
        ctx.save();
        ctx.globalCompositeOperation = 'lighter';
        for (let i = 0; i < motes.length; i++) {
            const m = motes[i];
            m.y += m.vy * dt;
            if (m.y < -520) m.y = 520;
            const p = project(m.x, m.y, m.z);
            const tw = 0.45 + 0.55 * Math.sin(elapsed * 2.6 + m.twinkle);
            const col = m.tone === 0 ? pal.primary : pal.secondary;
            const rad = Math.max(1.2, m.r * p.s * 1.9);
            const g = ctx.createRadialGradient(p.x, p.y, 0.5, p.x, p.y, rad * 2.6);
            g.addColorStop(0, rgba(col, 0.85 * tw));
            g.addColorStop(1, rgba(col, 0));
            ctx.fillStyle = g;
            ctx.beginPath();
            ctx.arc(p.x, p.y, rad * 2.6, 0, Math.PI * 2);
            ctx.fill();
        }
        ctx.restore();

        // 4. GACHA 3D VORTEX & HYPERSPACE WARP STREAKS
        if (cfg.mode === 'gacha' && (cfg.phase === 'play' || cfg.phase === 'charge')) {
            const pull = cfg.phase === 'charge' ? 2.8 : (0.55 + (cfg.charge / 100) * 1.85);
            ctx.save();
            ctx.globalCompositeOperation = 'lighter';
            for (let i = 0; i < vortex.length; i++) {
                const v = vortex[i];
                v.angle += (0.9 + pull * 1.35) * v.speed * dt;
                v.radius -= (140 + pull * 210) * dt;
                v.z -= (220 + pull * 420) * dt;
                if (v.radius < 24 || v.z < 10) {
                    v.radius = 240 + Math.random() * 440;
                    v.z = 480 + Math.random() * 520;
                    v.angle = Math.random() * Math.PI * 2;
                }
                const x = Math.cos(v.angle) * v.radius;
                const y = Math.sin(v.angle) * v.radius;
                const p1 = project(x, y, v.z);
                const p2 = project(x * 1.12, y * 1.12, v.z + (cfg.phase === 'charge' ? 110 : 48));
                ctx.strokeStyle = rgba(i % 3 === 0 ? pal.secondary : pal.primary, Math.min(0.95, 0.35 + pull * 0.25));
                ctx.lineWidth = Math.max(1.2, v.size * p1.s * 1.3);
                ctx.lineCap = 'round';
                ctx.beginPath();
                ctx.moveTo(p1.x, p1.y);
                ctx.lineTo(p2.x, p2.y);
                ctx.stroke();
            }
            ctx.restore();
        }

        // 5. 3D Gyroscopic Metallic Rings
        const ringBase = Math.min(W, H) * (cfg.mode === 'celebrate' ? 0.34 : 0.29);
        const spinMult = isCharge ? 3.8 : (cfg.mode === 'gacha' ? 1 + cfg.charge * 0.028 : 1);
        drawGyroRing(ringBase, 1.18 + Math.sin(elapsed * 0.7) * 0.14, 0.32, elapsed * 0.75 * spinMult, pal.primary, elapsed * 2.4 * spinMult, isZonk ? 0.22 : 0.75, 2.8);
        drawGyroRing(ringBase * 1.24, 1.04, -0.45 + Math.cos(elapsed * 0.6) * 0.15, -elapsed * 0.55 * spinMult, pal.secondary, -elapsed * 1.9 * spinMult + 2.1, isZonk ? 0.16 : 0.58, 2.0);
        if (cfg.mode === 'celebrate' || cfg.tier === 'legend' || isCharge) {
            drawGyroRing(ringBase * 1.48, 1.32, 0.15, elapsed * 0.38 * spinMult, pal.accent, elapsed * 1.5 * spinMult + 4.2, 0.42, 1.6);
        }

        // 6. GACHA REAL-TIME 3D FACETED CRYSTAL CORE (Play & Non-Chest Charge)
        if (cfg.mode === 'gacha' && (cfg.phase === 'play' || cfg.phase === 'charge') && cfg.game !== 'tebak') {
            const pulse = 1 + Math.sin(elapsed * (isCharge ? 18 : 4.5)) * (isCharge ? 0.09 : 0.04) + camPunch * 0.16;
            const coreScale = Math.min(W, H) * 0.145 * pulse * (1 + cfg.charge * 0.0022);
            const c = project(0, 0, 0);

            // Inner radiant core bloom
            ctx.save();
            ctx.globalCompositeOperation = 'lighter';
            const cg = ctx.createRadialGradient(c.x, c.y, coreScale * 0.15, c.x, c.y, coreScale * 2.3);
            cg.addColorStop(0, '#ffffff');
            cg.addColorStop(0.28, rgba(pal.primary, 0.85));
            cg.addColorStop(0.65, rgba(pal.secondary, 0.28));
            cg.addColorStop(1, 'rgba(0,0,0,0)');
            ctx.fillStyle = cg;
            ctx.beginPath();
            ctx.arc(c.x, c.y, coreScale * 2.3, 0, Math.PI * 2);
            ctx.fill();
            ctx.restore();

            // True 3D lit icosahedron crystal!
            drawPoly3D(
                ICO_VERTS, ICO_FACES, 0, 0, 0, coreScale,
                elapsed * 0.9 * spinMult + py * 0.5,
                elapsed * 1.35 * spinMult + px * 0.7,
                elapsed * 0.45,
                pal.primary, 0.55, true,
            );

            // Crackling electric plasma arcs when charged!
            if (cfg.charge >= 25 || isCharge) {
                const arcs = isCharge ? 6 : Math.ceil(cfg.charge / 22);
                ctx.save();
                ctx.globalCompositeOperation = 'lighter';
                ctx.strokeStyle = pal.spark;
                ctx.lineWidth = 1.8;
                for (let a = 0; a < arcs; a++) {
                    const ang = Math.random() * Math.PI * 2;
                    const r0 = coreScale * 0.95;
                    const r1 = coreScale * (1.55 + Math.random() * 0.55);
                    ctx.beginPath();
                    ctx.moveTo(c.x + Math.cos(ang) * r0, c.y + Math.sin(ang) * r0);
                    const midA = ang + (Math.random() - 0.5) * 0.5;
                    const midR = (r0 + r1) * 0.5;
                    ctx.lineTo(c.x + Math.cos(midA) * midR, c.y + Math.sin(midA) * midR);
                    ctx.lineTo(c.x + Math.cos(ang + (Math.random() - 0.5) * 0.3) * r1, c.y + Math.sin(ang + (Math.random() - 0.5) * 0.3) * r1);
                    ctx.stroke();
                }
                ctx.restore();
            }
        }

        // 7. Orbiting 3D Faceted Crystals (Depth-Sorted!)
        if (!isZonk) {
            const sortedCrystals = crystals.map((cr) => {
                cr.angle += cr.speed * dt * (isCharge ? 2.4 : 1);
                cr.rx += cr.vrx * dt;
                cr.ry += cr.vry * dt;
                cr.rz += cr.vrz * dt;
                const wx = Math.cos(cr.angle) * cr.orbitR;
                const wz = Math.sin(cr.angle) * cr.orbitR;
                const wy = cr.yOff + Math.sin(cr.angle * 2 + elapsed) * 28 + wz * cr.tilt * 0.25;
                return { cr, wx, wy, wz };
            }).sort((a, b) => b.wz - a.wz);

            for (let i = 0; i < sortedCrystals.length; i++) {
                const { cr, wx, wy, wz } = sortedCrystals[i];
                drawPoly3D(
                    OCTA_VERTS, OCTA_FACES, wx, wy, wz, cr.scale,
                    cr.rx, cr.ry, cr.rz,
                    cr.useSecondary ? pal.secondary : pal.primary,
                    0.35, false,
                );
            }
        }

        // 8. Expanding Tilted 3D Shockwave Rings
        ctx.save();
        ctx.globalCompositeOperation = 'lighter';
        for (let i = shockwaves.length - 1; i >= 0; i--) {
            const sw = shockwaves[i];
            sw.life -= dt;
            if (sw.life <= 0) { shockwaves.splice(i, 1); continue; }
            const prog = 1 - sw.life / sw.maxLife;
            const eased = 1 - Math.pow(1 - prog, 3);
            sw.r = 24 + eased * sw.maxR;
            const col = sw.color || pal.primary;
            drawGyroRing(sw.r, sw.tiltX, sw.tiltY, prog * 1.4, col, prog * 6, (1 - prog) * 0.95, sw.lineWidth * (1 - prog * 0.5));
        }
        ctx.restore();

        // 9. Shattered 3D Crystal Shards (Gacha Flash Explosion!)
        for (let i = shards.length - 1; i >= 0; i--) {
            const sh = shards[i];
            sh.life -= dt;
            if (sh.life <= 0) { shards.splice(i, 1); continue; }
            sh.x += sh.vx * dt;
            sh.y += sh.vy * dt;
            sh.z += sh.vz * dt;
            sh.rx += sh.vrx * dt; sh.ry += sh.vry * dt; sh.rz += sh.vrz * dt;
            if (sh.z < -420) continue;
            drawPoly3D(OCTA_VERTS, OCTA_FACES, sh.x, sh.y, sh.z, sh.scale, sh.rx, sh.ry, sh.rz, sh.rgb, 0.5, true);
        }

        // 10. Ballistic 3D Twisting Metallic Foil Ribbons & Spark Trails
        for (let i = ribbons.length - 1; i >= 0; i--) {
            const r = ribbons[i];
            r.life -= dt;
            if (r.life <= 0) { ribbons.splice(i, 1); continue; }
            const drag = Math.pow(0.955, dt * 60);
            r.vx *= drag;
            r.vy = r.vy * drag + 420 * dt;
            r.vz *= drag;
            r.x += (r.vx + Math.sin(elapsed * 5 + i) * 35) * dt;
            r.y += r.vy * dt;
            r.z += r.vz * dt;
            r.rx += r.vrx * dt; r.ry += r.vry * dt; r.rz += r.vrz * dt;

            const p = project(r.x, r.y, r.z);
            const alpha = Math.min(1, r.life / 0.65);
            ctx.save();
            ctx.translate(p.x, p.y);
            ctx.rotate(r.rz);
            const sx = Math.cos(r.ry);
            const sy = Math.cos(r.rx);
            ctx.scale(Math.abs(sx) < 0.14 ? 0.14 : sx, Math.abs(sy) < 0.14 ? 0.14 : sy);
            ctx.globalAlpha = alpha;
            ctx.fillStyle = r.color;
            if (r.isSpark) {
                const rad = r.w * 0.5 * p.s;
                ctx.beginPath();
                ctx.moveTo(0, -rad); ctx.lineTo(rad * 0.7, 0); ctx.lineTo(0, rad); ctx.lineTo(-rad * 0.7, 0);
                ctx.closePath(); ctx.fill();
            } else {
                const rw = r.w * p.s, rh = r.h * p.s;
                ctx.fillRect(-rw * 0.5, -rh * 0.5, rw, rh);
                if (Math.abs(sx * sy) > 0.72) {
                    ctx.fillStyle = 'rgba(255,255,255,0.62)';
                    ctx.fillRect(-rw * 0.5, -rh * 0.5, rw, rh * 0.35);
                }
            }
            ctx.restore();
        }

        // 11. Impact Bloom Flash
        if (flashAlpha > 0.01) {
            ctx.save();
            ctx.globalCompositeOperation = 'lighter';
            const fg = ctx.createRadialGradient(W * 0.5, H * 0.45, 10, W * 0.5, H * 0.45, Math.hypot(W, H) * 0.65);
            fg.addColorStop(0, `rgba(255,255,255,${flashAlpha})`);
            fg.addColorStop(0.5, rgba(pal.primary, flashAlpha * 0.55));
            fg.addColorStop(1, 'rgba(255,255,255,0)');
            ctx.fillStyle = fg;
            ctx.fillRect(0, 0, W, H);
            ctx.restore();
        }

        ctx.restore();
        rafId = window.requestAnimationFrame(frame);
    }

    rafId = window.requestAnimationFrame(frame);

    return {
        update(patch = {}) {
            const prevPhase = cfg.phase;
            Object.assign(cfg, patch);
            if (cfg.mode === 'gacha' && cfg.phase !== prevPhase) {
                if (cfg.phase === 'charge') {
                    camPunch = 0.8;
                    spawnShockwave(420, 1.05, null, 4.5);
                } else if (cfg.phase === 'flash') {
                    camPunch = 2.2;
                    shake = 16;
                    flashAlpha = 0.95;
                    spawnShockwave(560, 1.15, null, 7);
                    spawnShockwave(420, 0.85, activePalette().secondary, 4);
                    spawnCrystalShatter(cfg.tier === 'legend' ? 56 : 38);
                } else if (cfg.phase === 'reveal' && cfg.tier !== 'zonk') {
                    camPunch = 1.25;
                    spawnRibbons(0, 0, cfg.tier === 'legend' ? 72 : 44, cfg.tier === 'legend' ? 620 : 480);
                }
            }
        },
        impulse(power = 1) {
            camPunch = Math.min(2.2, camPunch + 0.55 * power);
            shake = Math.min(14, shake + 4.5 * power);
            spawnShockwave(320 + power * 110, 1.05 + (Math.random() - 0.5) * 0.4, null, 3.2);
            spawnRibbons(0, 0, Math.round(14 * power), 360 + power * 140);
        },
        triggerFlash() {
            flashAlpha = 0.9;
            camPunch = 1.8;
            spawnShockwave(520, 1.1, null, 6);
        },
        destroy() {
            destroyed = true;
            window.cancelAnimationFrame(rafId);
            window.removeEventListener('resize', resize);
            window.removeEventListener('pointermove', onPointerMove);
            canvas.remove();
        },
    };
}

window.skularStage3D = { mount };
