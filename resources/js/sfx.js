/**
 * Skular sound effects: short sounds synthesised in the browser with Web Audio,
 * no audio files. Every sound has a few variants and a slightly random pitch so
 * repeated clicks do not feel monotonous. Master volume is low and the visitor
 * can mute it (stored in localStorage under `skular.sfx.v1`).
 *
 * Public API (also on `window.skularSfx`): play(name), slide(fraction), isMuted(), setMuted(bool),
 * onMuteChange(fn), suspend(reason), resume(reason).
 *
 * Markup hooks:
 * - `data-sfx="check"` picks the sound of a clicked element, `data-sfx="none"` silences it.
 * - `data-sfx-scope="quiet"` on a container (Try Out / Tes IQ runners) only allows the
 *   soft `tap` and `select` sounds inside it and turns off the page-change sound.
 * - Alpine: `$sfx('success')`; anywhere: `window.dispatchEvent(new CustomEvent('sfx', {detail: 'success'}))`;
 *   Livewire: `$this->dispatch('sfx', name: 'success')`.
 */

/** localStorage key holding "on" / "off". @type {string} */
const STORAGE_KEY = 'skular.sfx.v1';

/** Master gain: quiet on purpose. @type {number} */
const MASTER_VOLUME = 0.3;

/** localStorage key of the SFX volume, 0..1 (revisi 2026-12-08, Pengaturan > Suara & musik). @type {string} */
const VOLUME_KEY = 'skular.sfx.volume';

/** Volume chosen by the visitor (multiplies MASTER_VOLUME). @type {number} */
let volume = 1;

try {
    const stored = Number.parseFloat(window.localStorage.getItem(VOLUME_KEY) ?? '1');
    volume = Number.isFinite(stored) ? Math.min(1, Math.max(0, stored)) : 1;
} catch {
    volume = 1;
}

/**
 * Current SFX volume (0..1).
 *
 * @returns {number}
 */
export const getVolume = () => volume;

/**
 * Change the SFX volume and remember it.
 *
 * @param {number} value 0..1
 * @returns {void}
 */
export function setVolume(value) {
    volume = Math.min(1, Math.max(0, Number(value) || 0));

    try {
        window.localStorage.setItem(VOLUME_KEY, String(volume));
    } catch {
        // Not remembered, but applied now.
    }

    if (master) {
        master.gain.value = MASTER_VOLUME * volume;
    }
}

/** Sounds allowed inside a quiet scope. @type {string[]} */
const QUIET_SOUNDS = ['tap', 'select'];

/** @type {AudioContext|null} */
let context = null;

/** @type {GainNode|null} */
let master = null;

/** @type {boolean} */
let muted = false;

/** Reasons that currently silence every sound (e.g. "speech" while recording). @type {Set<string>} */
const suspensions = new Set();

try {
    muted = window.localStorage.getItem(STORAGE_KEY) === 'off';
} catch (exception) {
    // Storage can be blocked (private mode, strict cookies): sound stays on.
}

/** @type {Set<(muted: boolean) => void>} */
const listeners = new Set();

/**
 * Whether the visitor muted the sounds.
 *
 * @returns {boolean}
 */
export const isMuted = () => muted;

/**
 * Mute or unmute and remember the choice.
 *
 * @param {boolean} value
 * @returns {void}
 */
export function setMuted(value) {
    muted = Boolean(value);

    try {
        window.localStorage.setItem(STORAGE_KEY, muted ? 'off' : 'on');
    } catch (exception) {
        // Not persisted; the choice still holds for this page view.
    }

    listeners.forEach((listener) => listener(muted));
    window.dispatchEvent(new CustomEvent('skular-sfx-mute', { detail: { muted } }));
}

/**
 * Listen to mute changes.
 *
 * @param {(muted: boolean) => void} listener
 * @returns {() => void} Unsubscribe callback.
 */
export function onMuteChange(listener) {
    listeners.add(listener);

    return () => listeners.delete(listener);
}

/**
 * Silence every sound until resume() is called with the same reason.
 *
 * @param {string} reason
 * @returns {void}
 */
export function suspend(reason) {
    suspensions.add(reason);
    // The ambient music (ambient.js) pauses too, e.g. while Speaking records.
    window.dispatchEvent(new CustomEvent('skular-audio-suspend', { detail: { reason } }));
}

/**
 * Lift a suspension added with suspend().
 *
 * @param {string} reason
 * @returns {void}
 */
export function resume(reason) {
    suspensions.delete(reason);
    window.dispatchEvent(new CustomEvent('skular-audio-resume', { detail: { reason } }));
}

/**
 * Lazily create the audio graph (needs a user gesture in most browsers).
 *
 * @returns {AudioContext|null}
 */
function audio() {
    if (muted || suspensions.size > 0) {
        return null;
    }

    if (context === null) {
        const AudioContextClass = window.AudioContext || window.webkitAudioContext;

        if (!AudioContextClass) {
            return null;
        }

        context = new AudioContextClass();
        master = context.createGain();
        master.gain.value = MASTER_VOLUME * volume;
        const compressor = context.createDynamicsCompressor();
        master.connect(compressor).connect(context.destination);
    }

    if (context.state === 'suspended') {
        context.resume();
    }

    return context;
}

/**
 * Multiply a frequency by a small random factor.
 *
 * @param {number} frequency
 * @param {number} [amount]
 * @returns {number}
 */
const jitter = (frequency, amount = 0.04) => frequency * (1 + (Math.random() * 2 - 1) * amount);

/**
 * Pick a random item.
 *
 * @template T
 * @param {T[]} items
 * @returns {T}
 */
const pick = (items) => items[Math.floor(Math.random() * items.length)];

/**
 * A short tone with a soft envelope.
 *
 * @param {{freq: number, type?: OscillatorType, at?: number, dur?: number, vol?: number, slide?: number, attack?: number}} options
 * @returns {void}
 */
function tone({ freq, type = 'sine', at = 0, dur = 0.12, vol = 0.5, slide = 0, attack = 0.006 }) {
    const ctx = audio();

    if (!ctx) {
        return;
    }

    const start = ctx.currentTime + at;
    const oscillator = ctx.createOscillator();
    const gain = ctx.createGain();
    oscillator.type = type;
    oscillator.frequency.setValueAtTime(freq, start);

    if (slide) {
        oscillator.frequency.exponentialRampToValueAtTime(Math.max(40, freq * slide), start + dur);
    }

    gain.gain.setValueAtTime(0.0001, start);
    gain.gain.exponentialRampToValueAtTime(vol, start + attack);
    gain.gain.exponentialRampToValueAtTime(0.0001, start + dur);
    oscillator.connect(gain).connect(master);
    oscillator.start(start);
    oscillator.stop(start + dur + 0.02);
}

/**
 * A soft filtered hiss (whoosh).
 *
 * @param {{at?: number, dur?: number, vol?: number, from?: number, to?: number, q?: number}} options
 * @returns {void}
 */
function noise({ at = 0, dur = 0.25, vol = 0.18, from = 600, to = 3200, q = 0.9 }) {
    const ctx = audio();

    if (!ctx) {
        return;
    }

    const start = ctx.currentTime + at;
    const length = Math.floor(ctx.sampleRate * dur);
    const buffer = ctx.createBuffer(1, length, ctx.sampleRate);
    const data = buffer.getChannelData(0);

    for (let i = 0; i < length; i++) {
        data[i] = Math.random() * 2 - 1;
    }

    const source = ctx.createBufferSource();
    source.buffer = buffer;
    const filter = ctx.createBiquadFilter();
    filter.type = 'bandpass';
    filter.Q.value = q;
    filter.frequency.setValueAtTime(from, start);
    filter.frequency.exponentialRampToValueAtTime(to, start + dur);
    const gain = ctx.createGain();
    gain.gain.setValueAtTime(0.0001, start);
    gain.gain.exponentialRampToValueAtTime(vol, start + dur * 0.35);
    gain.gain.exponentialRampToValueAtTime(0.0001, start + dur);
    source.connect(filter).connect(gain).connect(master);
    source.start(start);
    source.stop(start + dur + 0.02);
}

/** Pentatonic scale so random notes always sound pleasant. @type {number[]} */
const PENTATONIC = [523.25, 587.33, 659.25, 783.99, 880, 1046.5];

/** @type {Record<string, () => void>} */
const SOUNDS = {
    /** Generic click: 3 variants. */
    tap: () =>
        pick([
            () => tone({ freq: jitter(880), type: 'triangle', dur: 0.06, vol: 0.28 }),
            () => tone({ freq: jitter(1200), type: 'sine', dur: 0.05, vol: 0.25, slide: 0.7 }),
            () => {
                tone({ freq: jitter(660), type: 'triangle', dur: 0.05, vol: 0.22 });
                tone({ freq: jitter(990), type: 'sine', at: 0.025, dur: 0.05, vol: 0.14 });
            },
        ])(),
    /** Choosing an option: two rising pentatonic notes. */
    select: () => {
        const index = Math.floor(Math.random() * (PENTATONIC.length - 2));
        tone({ freq: PENTATONIC[index], type: 'triangle', dur: 0.09, vol: 0.32 });
        tone({ freq: PENTATONIC[index + 2], type: 'sine', at: 0.06, dur: 0.14, vol: 0.28 });
    },
    /** Tick: rising pluck, 3 variants. */
    check: () =>
        pick([
            () => {
                tone({ freq: jitter(740), type: 'sine', dur: 0.08, vol: 0.32 });
                tone({ freq: jitter(1110), type: 'sine', at: 0.05, dur: 0.16, vol: 0.28 });
            },
            () => tone({ freq: jitter(620), type: 'triangle', dur: 0.18, vol: 0.34, slide: 1.9 }),
            () => {
                tone({ freq: jitter(988), type: 'sine', dur: 0.06, vol: 0.26 });
                tone({ freq: jitter(1318), type: 'sine', at: 0.04, dur: 0.06, vol: 0.22 });
                tone({ freq: jitter(1760), type: 'sine', at: 0.08, dur: 0.12, vol: 0.18 });
            },
        ])(),
    /** Untick: a slow falling note. */
    uncheck: () => tone({ freq: jitter(700), type: 'triangle', dur: 0.14, vol: 0.24, slide: 0.55 }),
    /** Next: rising whoosh plus a note, 3 variants. */
    next: () =>
        pick([
            () => {
                noise({ dur: 0.22, from: 500, to: 3600, vol: 0.12 });
                tone({ freq: jitter(784), type: 'sine', at: 0.08, dur: 0.14, vol: 0.24 });
            },
            () => {
                noise({ dur: 0.18, from: 900, to: 4200, vol: 0.1 });
                tone({ freq: jitter(587), type: 'triangle', at: 0.05, dur: 0.1, vol: 0.22 });
                tone({ freq: jitter(880), type: 'triangle', at: 0.11, dur: 0.14, vol: 0.2 });
            },
            () => tone({ freq: jitter(520), type: 'sine', dur: 0.2, vol: 0.3, slide: 1.6 }),
        ])(),
    /** Back: falling whoosh. */
    back: () => {
        noise({ dur: 0.2, from: 3000, to: 500, vol: 0.1 });
        tone({ freq: jitter(660), type: 'sine', at: 0.04, dur: 0.12, vol: 0.18, slide: 0.7 });
    },
    /** Page change: a very soft hiss. */
    page: () => noise({ dur: pick([0.28, 0.34]), from: pick([400, 700]), to: pick([2400, 3000]), vol: 0.06, q: 0.6 }),
    /** Sparkle: three random high notes. */
    star: () => {
        const base = pick([0, 1, 2]);
        [0, 1, 2].forEach((step) => tone({ freq: PENTATONIC[base + step] * 2, type: 'sine', at: step * 0.05, dur: 0.18, vol: 0.18 }));
    },
    /** File upload: rising blub. */
    upload: () => {
        tone({ freq: jitter(300), type: 'sine', dur: 0.16, vol: 0.32, slide: 2.6 });
        tone({ freq: jitter(1320), type: 'sine', at: 0.15, dur: 0.12, vol: 0.18 });
    },
    /** One file flying out (matching animation): a short whoosh, then a soft landing blip. */
    send: () => {
        noise({ dur: 0.22, from: 700, to: 3400, vol: 0.08, q: 0.8 });
        tone({ freq: jitter(pick([988, 1175, 1318])), type: 'sine', at: 0.2, dur: 0.08, vol: 0.16 });
    },
    /** Mode switch. */
    toggle: () => tone({ freq: pick([440, 523, 587]), type: 'square', dur: 0.04, vol: 0.08 }),
    /** AI starts thinking: two bubbles. */
    ai: () => {
        tone({ freq: jitter(880), type: 'sine', dur: 0.1, vol: 0.18, slide: 1.3 });
        tone({ freq: jitter(1175), type: 'sine', at: 0.12, dur: 0.12, vol: 0.16, slide: 1.3 });
    },
    /** Success: arpeggio, 2 variants. */
    success: () =>
        pick([
            () => [523.25, 659.25, 783.99, 1046.5].forEach((freq, step) => tone({ freq, type: 'triangle', at: step * 0.07, dur: 0.26, vol: 0.24 })),
            () => [587.33, 739.99, 880, 1174.66].forEach((freq, step) => tone({ freq, type: 'sine', at: step * 0.06, dur: 0.3, vol: 0.24 })),
        ])(),
    /** Something unlocked. */
    unlock: () => {
        noise({ dur: 0.3, from: 1200, to: 6000, vol: 0.08 });
        [783.99, 1046.5, 1567.98].forEach((freq, step) => tone({ freq, type: 'sine', at: 0.05 + step * 0.07, dur: 0.22, vol: 0.18 }));
    },
    /** Skip. */
    skip: () => {
        noise({ dur: 0.16, from: 800, to: 5000, vol: 0.09 });
        tone({ freq: jitter(988), type: 'triangle', at: 0.06, dur: 0.08, vol: 0.18 });
    },
    /** Crystalline 3D card shatter when a new discount breaks through the old price. */
    shatter: () => {
        // Low impact punch
        tone({ freq: 145, type: 'triangle', dur: 0.14, vol: 0.42, slide: 0.35, attack: 0.002 });
        // Crisp glass-burst noise
        noise({ dur: 0.24, from: 2200, to: 7600, vol: 0.24, q: 1.4 });
        // Scattering crystal shards (high bell pings)
        [1864, 2489, 2093, 2960, 3520].forEach((freq, i) => {
            tone({ freq: jitter(freq, 0.07), type: 'sine', at: 0.02 + i * 0.032, dur: 0.14, vol: 0.16, slide: 0.92, attack: 0.002 });
        });
    },
    /** Rising heroic fanfare for stacked discount level-up (Level 2 & Level 3 MAX COMBO). */
    powerup: () => {
        noise({ dur: 0.32, from: 900, to: 5400, vol: 0.12 });
        [523.25, 659.25, 783.99, 1046.5, 1318.51].forEach((freq, i) => {
            tone({ freq, type: i >= 3 ? 'sine' : 'triangle', at: i * 0.055, dur: 0.34, vol: 0.22 });
        });
    },
    /** Toko (revisi 2026-12-06): bright brass fanfare for a Lucky Draw win. */
    fanfare: () => {
        noise({ dur: 0.4, from: 1500, to: 7000, vol: 0.1 });
        [[523.25, 0], [659.25, 0.1], [783.99, 0.2], [1046.5, 0.32]].forEach(([freq, at]) => {
            tone({ freq, type: 'sawtooth', at, dur: 0.16, vol: 0.09 });
            tone({ freq, type: 'triangle', at, dur: at >= 0.3 ? 0.55 : 0.18, vol: 0.2 });
        });
        [1318.51, 1567.98].forEach((freq, i) => tone({ freq, type: 'sine', at: 0.34 + i * 0.02, dur: 0.6, vol: 0.12 }));
    },
    /** Toko: the biggest Lucky Draw tier, a long festive run with sparkles. */
    jackpot: () => {
        tone({ freq: 98, type: 'triangle', dur: 0.3, vol: 0.4, slide: 0.5, attack: 0.002 });
        noise({ dur: 0.6, from: 900, to: 8000, vol: 0.14 });
        [523.25, 659.25, 783.99, 1046.5, 1318.51, 1567.98, 2093].forEach((freq, i) => {
            tone({ freq, type: i % 2 ? 'sine' : 'triangle', at: 0.06 + i * 0.07, dur: 0.32, vol: 0.2 });
        });
        [1046.5, 1318.51, 1567.98].forEach((freq) => tone({ freq, type: 'triangle', at: 0.6, dur: 0.9, vol: 0.13 }));
        for (let i = 0; i < 8; i++) {
            tone({ freq: jitter(2600, 0.25), type: 'sine', at: 0.65 + i * 0.06, dur: 0.08, vol: 0.08, attack: 0.002 });
        }
    },
    /** Toko: a shower of coins as the price drops. */
    coins: () => {
        for (let i = 0; i < 7; i++) {
            const at = i * 0.055 + Math.random() * 0.02;
            tone({ freq: jitter(1975, 0.08), type: 'square', at, dur: 0.05, vol: 0.05, attack: 0.001 });
            tone({ freq: jitter(2637, 0.08), type: 'sine', at: at + 0.03, dur: 0.12, vol: 0.09, attack: 0.001 });
        }
    },
    /** Toko: the discount level goes up (two-step rising cheer). */
    levelup: () => {
        noise({ dur: 0.3, from: 1200, to: 6400, vol: 0.12 });
        [392, 523.25, 659.25, 783.99, 1046.5, 1318.51].forEach((freq, i) => {
            tone({ freq, type: i >= 4 ? 'sine' : 'triangle', at: i * 0.05, dur: 0.22, vol: 0.22 });
        });
        [1046.5, 1318.51, 1567.98].forEach((freq) => tone({ freq, type: 'triangle', at: 0.34, dur: 0.6, vol: 0.12 }));
    },
    /** Rapid energy charge hit for Tap Cepat & Tahan Aura gacha modes. */
    charge_tick: () => {
        tone({ freq: jitter(620, 0.14), type: 'triangle', dur: 0.055, vol: 0.26, slide: 1.45, attack: 0.003 });
        tone({ freq: jitter(1240, 0.14), type: 'sine', at: 0.015, dur: 0.05, vol: 0.14 });
    },
    /** Crisp critical lock chime for Tepat Waktu (Timing Lock) gacha. */
    critical: () => {
        noise({ dur: 0.18, from: 1800, to: 6200, vol: 0.16 });
        tone({ freq: 1046.5, type: 'triangle', dur: 0.16, vol: 0.34, attack: 0.002 });
        tone({ freq: 1567.98, type: 'sine', at: 0.045, dur: 0.22, vol: 0.28 });
        tone({ freq: 2093.0, type: 'sine', at: 0.09, dur: 0.28, vol: 0.22 });
    },
    /** 3D Treasure chest open creak + shimmering chord. */
    chest_open: () => {
        tone({ freq: 190, type: 'sawtooth', dur: 0.16, vol: 0.14, slide: 1.4 });
        noise({ dur: 0.28, from: 1400, to: 6800, vol: 0.14 });
        [659.25, 880, 1174.66, 1567.98].forEach((freq, i) => {
            tone({ freq, type: 'sine', at: 0.08 + i * 0.05, dur: 0.28, vol: 0.2 });
        });
    },
    /** Warm heart-pop chime for joining a game wishlist. */
    wishlist: () => {
        tone({ freq: 659.25, type: 'sine', dur: 0.1, vol: 0.3, slide: 1.15 });
        tone({ freq: 987.77, type: 'triangle', at: 0.07, dur: 0.18, vol: 0.28 });
        tone({ freq: 1318.51, type: 'sine', at: 0.13, dur: 0.2, vol: 0.18 });
    },
};

/** Timestamp of the last sound played. @type {number} */
let lastPlayedAt = 0;

/** Pending generic click sound, replaced when a handler plays its own. @type {number} */
let pendingClick = 0;

/**
 * Whether the current page runs a quiet scope (Try Out / Tes IQ runner). The
 * scope covers the whole page so dialogs teleported outside it stay quiet too.
 *
 * @returns {boolean}
 */
const inQuietScope = () => document.querySelector('[data-sfx-scope="quiet"]') !== null;

/**
 * Play a sound right away.
 *
 * @param {string} name
 * @returns {void}
 */
function raw(name) {
    lastPlayedAt = performance.now();

    try {
        (SOUNDS[name] || SOUNDS.tap)();
    } catch (exception) {
        // Audio blocked by the browser: stay silent.
    }
}

/**
 * Play a sound chosen by code. Replaces the generic click sound of the same click.
 *
 * @param {string} [name]
 * @returns {void}
 */
export function play(name = 'tap') {
    window.clearTimeout(pendingClick);

    if (performance.now() - lastPlayedAt < 30) {
        return;
    }

    if (inQuietScope() && !QUIET_SOUNDS.includes(name)) {
        name = name === 'select' ? 'select' : 'tap';
    }

    raw(name);
}

/** Last step of the amount slider that made a sound, so dragging plays one note per step. @type {number} */
let lastSlideStep = -1;

/**
 * Amount slider sound (revisi 2026-12-05, Toko "Isi Diamond"): the bigger the amount, the better the vibe. Low
 * amounts give a dull, slightly falling tock; higher ones climb a major pentatonic scale and gain a third, a fifth
 * and finally a sparkle on top. One note per scale step while dragging.
 *
 * @param {number} fraction Position of the slider, 0..1.
 * @returns {void}
 */
export function slide(fraction) {
    const f = Math.min(1, Math.max(0, Number(fraction) || 0));
    const step = Math.round(f * 20);

    if (step === lastSlideStep || inQuietScope()) {
        return;
    }

    lastSlideStep = step;
    window.clearTimeout(pendingClick);
    lastPlayedAt = performance.now();

    // Major pentatonic from A3 (220 Hz): semitone offsets 0, 2, 4, 7, 9 per octave.
    const offsets = [0, 2, 4, 7, 9];
    const semitone = offsets[step % 5] + 12 * Math.floor(step / 5);
    const base = 220 * Math.pow(2, semitone / 12);

    try {
        if (f < 0.25) {
            // Small amount: short, muted, a little sad.
            tone({ freq: base, type: 'triangle', dur: 0.09, vol: 0.16, slide: 0.88 });

            return;
        }

        tone({ freq: base, type: 'sine', dur: 0.12 + f * 0.1, vol: 0.18 + f * 0.08 });

        if (f >= 0.45) {
            tone({ freq: base * Math.pow(2, 4 / 12), type: 'sine', at: 0.015, dur: 0.14, vol: 0.1 + f * 0.06 });
        }

        if (f >= 0.7) {
            tone({ freq: base * 1.5, type: 'triangle', at: 0.03, dur: 0.16, vol: 0.1 + f * 0.05 });
        }

        if (f >= 0.9) {
            tone({ freq: base * 4, type: 'sine', at: 0.05, dur: 0.22, vol: 0.07 });
            noise({ at: 0.04, dur: 0.18, vol: 0.05, from: 4000, to: 9000 });
        }
    } catch (exception) {
        // Audio blocked by the browser: stay silent.
    }
}

/** Element types that make a sound when clicked. @type {string} */
const CLICKABLE = '[data-sfx], button, a, [role="button"], input[type="checkbox"], input[type="radio"], label, summary';

/**
 * Choose the click sound for an element.
 *
 * @param {Element} element
 * @returns {string|null} Sound name, or null for silence.
 */
function soundFor(element) {
    const explicit = element.getAttribute('data-sfx');

    if (explicit === 'none') {
        return null;
    }

    if (!explicit && (element.disabled || element.getAttribute('aria-disabled') === 'true')) {
        return null;
    }

    let name = explicit || 'tap';

    if (!explicit && element.matches('input[type="checkbox"]')) {
        name = element.checked ? 'check' : 'uncheck';
    } else if (!explicit && !element.matches('a, label')) {
        const classes = typeof element.className === 'string' ? element.className : (element.className?.baseVal ?? '');

        if (/\bsk-btn--primary\b/.test(classes)) {
            name = 'next';
        } else if (/\bsk-btn--teal\b|\bsk-btn--dark\b/.test(classes)) {
            name = 'select';
        }
    }

    if (inQuietScope() && !QUIET_SOUNDS.includes(name)) {
        name = 'tap';
    }

    return name;
}

/**
 * Install the global click sound once. Safe across Livewire navigations: the
 * listener lives on `document`, which `wire:navigate` keeps.
 *
 * @returns {void}
 */
export function installGlobalSfx() {
    if (window.__skularSfx) {
        return;
    }

    window.__skularSfx = true;

    document.addEventListener(
        'click',
        (event) => {
            // Keyboard "clicks" on a label also fire on its input; one sound is enough.
            const element = event.target instanceof Element ? event.target.closest(CLICKABLE) : null;

            if (element === null) {
                return;
            }

            const name = soundFor(element);

            if (name === null) {
                return;
            }

            // Deferred a tick: when the click handler calls play() itself, that sound wins.
            window.clearTimeout(pendingClick);
            pendingClick = window.setTimeout(() => raw(name), 0);
        },
        { capture: true },
    );

    // The first livewire:navigated is the initial page load: never play on load.
    let firstNavigation = true;

    document.addEventListener('livewire:navigated', () => {
        if (firstNavigation) {
            firstNavigation = false;

            return;
        }

        if (performance.now() - lastPlayedAt > 250 && !inQuietScope()) {
            window.setTimeout(() => play('page'), 60);
        }
    });

    window.addEventListener('sfx', (event) => {
        const name = typeof event.detail === 'string' ? event.detail : event.detail?.name;

        if (typeof name === 'string' && name !== '') {
            play(name);
        }
    });
}

window.skularSfx = { play, slide, isMuted, setMuted, onMuteChange, suspend, resume, getVolume, setVolume };

installGlobalSfx();

document.addEventListener('alpine:init', () => {
    window.Alpine.magic('sfx', () => (name) => play(name));

    /**
     * Sound on/off button (<x-ui.sound-toggle>). Every toggle on the page stays in sync.
     */
    window.Alpine.data('skularSoundToggle', () => ({
        muted: isMuted(),

        init() {
            this.unsubscribe = onMuteChange((value) => {
                this.muted = value;
            });
        },

        destroy() {
            this.unsubscribe?.();
        },

        toggle() {
            setMuted(!this.muted);

            if (!this.muted) {
                play('unlock');
            }
        },
    }));
});
