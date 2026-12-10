/**
 * Lightweight 3D-projected Canvas particle engine for Skular celebrations,
 * Gacha bursts and mission rewards. Uses only brand CSS custom properties,
 * runs on a single auto-cleaning fixed canvas, and is completely disabled
 * under `prefers-reduced-motion: reduce`.
 */
import { prefersReducedMotion } from './motion';

const DEFAULT_TOKENS = [
    '--color-brand-gold',
    '--color-brand-orange',
    '--color-brand-teal',
    '--color-brand-teal-light',
    '--color-leaf',
    '--color-brand-amber',
    '--color-coral',
];

/**
 * Resolve CSS custom property names into concrete color strings.
 *
 * @param {string[]} tokens
 * @returns {string[]}
 */
function resolveColors(tokens) {
    const style = window.getComputedStyle(document.documentElement);

    return tokens.map((token) => {
        if (!token.startsWith('--')) {
            return token;
        }

        const value = style.getPropertyValue(token).trim();

        return value !== '' ? value : '#f0b34b';
    });
}

/** @type {HTMLCanvasElement|null} */
let canvas = null;
/** @type {CanvasRenderingContext2D|null} */
let ctx = null;
/** @type {Array<object>} */
let particles = [];
/** @type {number} */
let rafId = 0;
/** @type {number} */
let lastTime = 0;

/**
 * Ensure the shared overlay canvas exists and matches the viewport DPR.
 *
 * @returns {CanvasRenderingContext2D|null}
 */
function ensureCanvas() {
    if (canvas === null) {
        canvas = document.createElement('canvas');
        canvas.className = 'sk-particles-canvas';
        canvas.setAttribute('aria-hidden', 'true');
        canvas.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:110;';
        document.body.appendChild(canvas);
        ctx = canvas.getContext('2d');
        window.addEventListener('resize', resizeCanvas, { passive: true });
    }

    resizeCanvas();

    return ctx;
}

/** @returns {void} */
function resizeCanvas() {
    if (canvas === null || ctx === null) {
        return;
    }

    const dpr = Math.min(window.devicePixelRatio || 1, window.skularLite ? 1 : 2);
    const width = window.innerWidth;
    const height = window.innerHeight;

    if (canvas.width !== Math.round(width * dpr) || canvas.height !== Math.round(height * dpr)) {
        canvas.width = Math.round(width * dpr);
        canvas.height = Math.round(height * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }
}

/** @returns {void} */
function teardownCanvas() {
    if (rafId !== 0) {
        window.cancelAnimationFrame(rafId);
        rafId = 0;
    }

    if (canvas !== null) {
        window.removeEventListener('resize', resizeCanvas);
        canvas.remove();
        canvas = null;
        ctx = null;
    }
}

/**
 * Step and render every active particle with 3D paper-flutter projection.
 *
 * @param {number} now
 * @returns {void}
 */
function loop(now) {
    if (ctx === null || canvas === null) {
        rafId = 0;

        return;
    }

    const dt = Math.min(0.05, Math.max(0.008, (now - lastTime) / 1000));
    lastTime = now;

    const width = window.innerWidth;
    const height = window.innerHeight;
    ctx.clearRect(0, 0, width, height);

    const alive = [];

    for (let i = 0; i < particles.length; i += 1) {
        const p = particles[i];
        p.age += dt;

        if (p.age >= p.life || p.y > height + 60) {
            continue;
        }

        // Physics: velocity, air drag, gravity, and subtle horizontal flutter.
        p.vx *= Math.pow(p.drag, dt * 60);
        p.vy *= Math.pow(p.drag, dt * 60);
        p.vy += p.gravity * dt;
        p.x += (p.vx + Math.sin(p.age * p.wobbleSpeed + p.wobblePhase) * p.wobbleAmp) * dt;
        p.y += p.vy * dt;

        // 3D rotation angles (projected onto 2D via scaleY + skew).
        p.rx += p.vrx * dt;
        p.ry += p.vry * dt;
        p.rz += p.vrz * dt;

        const lifeRatio = 1 - p.age / p.life;
        const alpha = lifeRatio < 0.25 ? lifeRatio / 0.25 : 1;

        ctx.save();
        ctx.translate(p.x, p.y);
        ctx.rotate(p.rz);
        // Project 3D tumble: cos(rx) foreshortens height, cos(ry) foreshortens width.
        const sx = Math.cos(p.ry);
        const sy = Math.cos(p.rx);
        ctx.scale(Math.abs(sx) < 0.12 ? 0.12 : sx, Math.abs(sy) < 0.12 ? 0.12 : sy);
        ctx.globalAlpha = Math.max(0, Math.min(1, alpha));
        ctx.fillStyle = p.color;

        if (p.shape === 'diamond') {
            const r = p.size * 0.65;
            ctx.beginPath();
            ctx.moveTo(0, -r);
            ctx.lineTo(r * 0.8, 0);
            ctx.lineTo(0, r);
            ctx.lineTo(-r * 0.8, 0);
            ctx.closePath();
            ctx.fill();
        } else if (p.shape === 'circle') {
            ctx.beginPath();
            ctx.arc(0, 0, p.size * 0.45, 0, Math.PI * 2);
            ctx.fill();
        } else {
            ctx.fillRect(-p.size * 0.5, -p.size * 0.32, p.size, p.size * 0.64);
        }

        // Specular flash when a tumbling facet catches the light.
        if (Math.abs(sx * sy) > 0.78) {
            ctx.fillStyle = 'rgba(255,255,255,0.45)';
            ctx.fillRect(-p.size * 0.5, -p.size * 0.32, p.size, p.size * 0.22);
        }

        ctx.restore();
        alive.push(p);
    }

    particles = alive;

    if (particles.length > 0) {
        rafId = window.requestAnimationFrame(loop);
    } else {
        teardownCanvas();
    }
}

/**
 * Start the animation loop if not already running.
 *
 * @returns {void}
 */
function startLoop() {
    if (rafId === 0) {
        lastTime = performance.now();
        rafId = window.requestAnimationFrame(loop);
    }
}

/**
 * Emit a 3D ballistic burst of confetti/sparks from a viewport point.
 *
 * @param {{x?: number, y?: number, count?: number, speed?: number, colors?: string[], shapes?: string[], gravity?: number, life?: number}} [options]
 * @returns {void}
 */
export function burst(options = {}) {
    if (prefersReducedMotion()) {
        return;
    }

    if (ensureCanvas() === null) {
        return;
    }

    const x = options.x ?? window.innerWidth * 0.5;
    const y = options.y ?? window.innerHeight * 0.48;
    // Mode ringan (revisi 2026-12-10): half the pieces on weak devices, the burst still reads as a burst.
    const count = Math.round(Math.min(options.count ?? 64, 120) * (window.skularLite ? 0.5 : 1));
    const baseSpeed = options.speed ?? 540;
    const colors = resolveColors(options.colors ?? DEFAULT_TOKENS);
    const shapes = options.shapes ?? ['rect', 'rect', 'diamond', 'circle'];
    const gravity = options.gravity ?? 760;
    const baseLife = options.life ?? 2.4;

    for (let i = 0; i < count; i += 1) {
        const angle = (Math.PI * 2 * i) / count + (Math.random() - 0.5) * 0.45;
        const speed = baseSpeed * (0.35 + Math.random() * 0.85);

        particles.push({
            x,
            y,
            vx: Math.cos(angle) * speed,
            vy: Math.sin(angle) * speed - baseSpeed * 0.32,
            gravity,
            drag: 0.965 + Math.random() * 0.015,
            size: 7 + Math.random() * 7,
            color: colors[i % colors.length],
            shape: shapes[i % shapes.length],
            rx: Math.random() * Math.PI * 2,
            ry: Math.random() * Math.PI * 2,
            rz: Math.random() * Math.PI * 2,
            vrx: (Math.random() - 0.5) * 14,
            vry: (Math.random() - 0.5) * 14,
            vrz: (Math.random() - 0.5) * 8,
            wobbleSpeed: 3 + Math.random() * 4,
            wobblePhase: Math.random() * Math.PI * 2,
            wobbleAmp: 18 + Math.random() * 28,
            age: 0,
            life: baseLife * (0.75 + Math.random() * 0.5),
        });
    }

    startLoop();
}

/**
 * Emit celebratory 3D confetti cannons from both lower-mid sides + top shower.
 *
 * @param {{count?: number, colors?: string[]}} [options]
 * @returns {void}
 */
export function celebrateBurst(options = {}) {
    if (prefersReducedMotion()) {
        return;
    }

    const w = window.innerWidth;
    const h = window.innerHeight;
    const count = options.count ?? 52;

    burst({ x: w * 0.5, y: h * 0.44, count, speed: 620, colors: options.colors });
    window.setTimeout(() => {
        burst({ x: w * 0.2, y: h * 0.55, count: Math.round(count * 0.45), speed: 520, colors: options.colors });
        burst({ x: w * 0.8, y: h * 0.55, count: Math.round(count * 0.45), speed: 520, colors: options.colors });
    }, 180);
}

window.skularParticles = { burst, celebrateBurst };
