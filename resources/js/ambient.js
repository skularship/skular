/**
 * Ambient music (revisi 2026-12-08): calm background music for the whole site, set in Pengaturan > Suara & musik.
 *
 * Two built-in moods are generated live with Web Audio (no files, no download): "Tenang" (warm pads and soft bells)
 * and "Hujan pelan" (soft rain over a low pad). Mentees can add their own songs; the files stay in this browser
 * (IndexedDB `skular-music`), are never uploaded, and play in a loop as a playlist.
 *
 * Rules (revisi 2026-12-05, keputusan Farhan): on by default at 20% with "Tenang", but it only plays inside the
 * langkah pages (a page marks itself with `[data-ambient-zone]`, see layouts/app/sidebar) and stops everywhere else.
 * It never starts on page load (browsers need a first tap or key), keeps playing across wire:navigate between langkah
 * pages, pauses while the SFX are suspended (Speaking recording, Listening audio) and resumes after.
 * Revisi 2026-12-10 (Farhan): mode "langkah" (default), "semua" (whole site) or "mati".
 * Settings live in localStorage `skular.ambient.v2` ({ on, mode, volume, track }). API: window.skularAmbient.
 */

/** localStorage key of the settings. @type {string} */
const STORAGE_KEY = 'skular.ambient.v2';

/** IndexedDB database and store for the mentee's own songs. */
const DB_NAME = 'skular-music';
const DB_STORE = 'tracks';

/** Limits for own songs (kept in the browser only). */
export const MAX_TRACKS = 8;
export const MAX_TRACK_BYTES = 30 * 1024 * 1024;

/** Built-in moods. @type {{id: string, name: string}[]} */
export const BUILT_IN = [
    { id: 'tenang', name: 'Tenang' },
    { id: 'hujan', name: 'Hujan pelan' },
];

/** Chords (Hz) of the "Tenang" pad, one every PAD_SECONDS. */
const CHORDS = [
    [146.83, 220.0, 277.18, 329.63, 440.0],
    [123.47, 185.0, 220.0, 293.66, 369.99],
    [98.0, 196.0, 246.94, 293.66, 369.99],
    [110.0, 164.81, 246.94, 277.18, 329.63],
];

/** Pentatonic bell notes (Hz). */
const BELLS = [587.33, 659.25, 739.99, 880.0, 987.77, 1174.66];

const PAD_SECONDS = 9;

/**
 * Where the music plays (revisi 2026-12-10, Farhan): "langkah" (default, only the langkah pages), "semua" (the whole
 * site, except test runners and games) or "mati". `on` stays for older saved settings and mirrors mode !== "mati".
 *
 * @type {{on: boolean, volume: number, track: string, mode: string}}
 */
let settings = { on: true, volume: 0.2, track: 'tenang', mode: 'langkah' };

try {
    const saved = JSON.parse(window.localStorage.getItem(STORAGE_KEY) ?? '{}');
    settings = { ...settings, ...saved };

    if (!['langkah', 'semua', 'mati'].includes(saved.mode)) {
        settings.mode = saved.on === false ? 'mati' : 'langkah';
    }

    settings.on = settings.mode !== 'mati';
} catch {
    // Defaults.
}

/** @type {AudioContext|null} */
let context = null;
/** @type {GainNode|null} */
let output = null;
/** @type {number[]} */
let timers = [];
/** @type {AudioBufferSourceNode|null} */
let rain = null;
/** @type {HTMLAudioElement|null} */
let player = null;
/** @type {string[]} */
let playlist = [];
let playlistIndex = 0;
let playing = false;
let suspendedBy = new Set();
/** @type {Set<() => void>} */
const listeners = new Set();

/**
 * Save settings and tell the open settings panels.
 *
 * @returns {void}
 */
function save() {
    try {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify(settings));
    } catch {
        // Applied for this visit only.
    }

    listeners.forEach((listener) => listener());
}

/**
 * Open the songs database.
 *
 * @returns {Promise<IDBDatabase>}
 */
function db() {
    return new Promise((resolve, reject) => {
        const request = window.indexedDB.open(DB_NAME, 1);
        request.onupgradeneeded = () => request.result.createObjectStore(DB_STORE, { keyPath: 'id' });
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

/**
 * Run one IndexedDB request in a transaction.
 *
 * @param {'readonly'|'readwrite'} mode
 * @param {(store: IDBObjectStore) => IDBRequest} work
 * @returns {Promise<any>}
 */
async function withStore(mode, work) {
    const database = await db();

    return new Promise((resolve, reject) => {
        const request = work(database.transaction(DB_STORE, mode).objectStore(DB_STORE));
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

/**
 * The mentee's own songs (name and size, no audio data).
 *
 * @returns {Promise<{id: string, name: string, size: number}[]>}
 */
export async function ownTracks() {
    try {
        const rows = await withStore('readonly', (store) => store.getAll());

        return rows.map((row) => ({ id: row.id, name: row.name, size: row.blob?.size ?? 0 }));
    } catch {
        return [];
    }
}

/**
 * Add songs picked by the mentee. Files stay in this browser.
 *
 * @param {FileList|File[]} files
 * @returns {Promise<{added: number, skipped: number}>}
 */
export async function addTracks(files) {
    const existing = await ownTracks();
    let added = 0;
    let skipped = 0;

    for (const file of Array.from(files)) {
        if (!file.type.startsWith('audio/') || file.size > MAX_TRACK_BYTES || existing.length + added >= MAX_TRACKS) {
            skipped += 1;
            continue;
        }

        const id = `own-${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 7)}`;
        await withStore('readwrite', (store) => store.put({ id, name: file.name.replace(/\.[^.]+$/, '').slice(0, 80), blob: file }));
        added += 1;
    }

    listeners.forEach((listener) => listener());

    return { added, skipped };
}

/**
 * Remove one own song.
 *
 * @param {string} id
 * @returns {Promise<void>}
 */
export async function removeTrack(id) {
    await withStore('readwrite', (store) => store.delete(id));

    if (settings.track === id) {
        setTrack('tenang');
    }

    listeners.forEach((listener) => listener());
}

/**
 * Create the audio graph (needs a user gesture).
 *
 * @returns {AudioContext|null}
 */
function audio() {
    if (context === null) {
        const AudioContextClass = window.AudioContext || window.webkitAudioContext;

        if (!AudioContextClass) {
            return null;
        }

        context = new AudioContextClass();
        output = context.createGain();
        output.gain.value = 0;
        const lowpass = context.createBiquadFilter();
        lowpass.type = 'lowpass';
        lowpass.frequency.value = 2400;
        output.connect(lowpass).connect(context.destination);
    }

    if (context.state === 'suspended') {
        context.resume();
    }

    return context;
}

/**
 * Fade the generated music to the chosen volume.
 *
 * @param {number} target
 * @returns {void}
 */
function fadeTo(target) {
    if (!context || !output) {
        return;
    }

    const now = context.currentTime;
    output.gain.cancelScheduledValues(now);
    output.gain.setValueAtTime(output.gain.value, now);
    output.gain.linearRampToValueAtTime(target * 0.22, now + 2.5);
}

/**
 * One soft pad chord.
 *
 * @param {number[]} chord
 * @returns {void}
 */
function padChord(chord) {
    const ctx = context;

    if (!ctx || !output) {
        return;
    }

    const now = ctx.currentTime;
    const length = PAD_SECONDS + 4;

    chord.forEach((frequency, index) => {
        ['sine', 'triangle'].forEach((type, layer) => {
            const oscillator = ctx.createOscillator();
            const gain = ctx.createGain();
            oscillator.type = /** @type {OscillatorType} */ (type);
            oscillator.frequency.value = frequency;
            oscillator.detune.value = layer === 0 ? -5 : 5;
            const level = (layer === 0 ? 0.09 : 0.035) / (1 + index * 0.25);
            gain.gain.setValueAtTime(0, now);
            gain.gain.linearRampToValueAtTime(level, now + 3.5);
            gain.gain.setValueAtTime(level, now + length - 4.5);
            gain.gain.linearRampToValueAtTime(0, now + length);
            oscillator.connect(gain).connect(output);
            oscillator.start(now);
            oscillator.stop(now + length + 0.1);
        });
    });
}

/**
 * One bell note with a soft echo.
 *
 * @returns {void}
 */
function bell() {
    const ctx = context;

    if (!ctx || !output) {
        return;
    }

    const now = ctx.currentTime;
    const oscillator = ctx.createOscillator();
    const gain = ctx.createGain();
    const delay = ctx.createDelay();
    const feedback = ctx.createGain();
    oscillator.type = 'sine';
    oscillator.frequency.value = BELLS[Math.floor(Math.random() * BELLS.length)];
    gain.gain.setValueAtTime(0, now);
    gain.gain.linearRampToValueAtTime(0.05, now + 0.02);
    gain.gain.exponentialRampToValueAtTime(0.0001, now + 3);
    delay.delayTime.value = 0.42;
    feedback.gain.value = 0.35;
    oscillator.connect(gain);
    gain.connect(output);
    gain.connect(delay).connect(feedback).connect(delay);
    feedback.connect(output);
    oscillator.start(now);
    oscillator.stop(now + 3.2);
    window.setTimeout(() => feedback.disconnect(), 6000);
}

/**
 * Looping soft rain (filtered noise).
 *
 * @returns {void}
 */
function startRain() {
    const ctx = context;

    if (!ctx || !output) {
        return;
    }

    const buffer = ctx.createBuffer(1, ctx.sampleRate * 4, ctx.sampleRate);
    const data = buffer.getChannelData(0);
    let last = 0;

    for (let i = 0; i < data.length; i += 1) {
        last = (last + 0.04 * (Math.random() * 2 - 1)) / 1.04;
        data[i] = last * 3.2 + (Math.random() < 0.0009 ? (Math.random() - 0.5) * 0.6 : 0);
    }

    rain = ctx.createBufferSource();
    rain.buffer = buffer;
    rain.loop = true;
    const band = ctx.createBiquadFilter();
    band.type = 'bandpass';
    band.frequency.value = 1300;
    band.Q.value = 0.5;
    const gain = ctx.createGain();
    gain.gain.value = 0.5;
    rain.connect(band).connect(gain).connect(output);
    rain.start();
}

/**
 * Start the generated mood.
 *
 * @param {string} mood tenang | hujan
 * @returns {void}
 */
function startGenerated(mood) {
    if (!audio()) {
        return;
    }

    let step = 0;
    const nextChord = () => {
        const chord = CHORDS[step % CHORDS.length];
        padChord(mood === 'hujan' ? chord.slice(0, 3).map((f) => f / 2) : chord);
        step += 1;
    };

    nextChord();
    timers.push(window.setInterval(nextChord, PAD_SECONDS * 1000));

    if (mood === 'hujan') {
        startRain();
    } else {
        const ring = () => {
            bell();
            timers.push(window.setTimeout(ring, 2200 + Math.random() * 4200));
        };
        timers.push(window.setTimeout(ring, 2500));
    }

    fadeTo(settings.volume);
}

/**
 * Play the mentee's own songs as a loop.
 *
 * @param {string} first Id of the song to start with.
 * @returns {Promise<void>}
 */
async function startOwn(first) {
    const tracks = await ownTracks();
    playlist = tracks.map((track) => track.id);
    playlistIndex = Math.max(0, playlist.indexOf(first));

    if (playlist.length === 0) {
        startGenerated('tenang');

        return;
    }

    player = new Audio();
    player.volume = settings.volume;
    player.addEventListener('ended', () => {
        playlistIndex = (playlistIndex + 1) % playlist.length;
        loadOwn();
    });
    await loadOwn();
}

/**
 * Load and play the current own song.
 *
 * @returns {Promise<void>}
 */
async function loadOwn() {
    if (!player) {
        return;
    }

    const row = await withStore('readonly', (store) => store.get(playlist[playlistIndex]));

    if (!row?.blob || !player) {
        return;
    }

    if (player.src) {
        URL.revokeObjectURL(player.src);
    }

    player.src = URL.createObjectURL(row.blob);
    player.play().catch(() => {});
}

/**
 * Whether the current page is a langkah page (music only plays there).
 *
 * @returns {boolean}
 */
function inZone() {
    if (settings.mode === 'semua') {
        // Test runners stay quiet (data-sfx-scope="quiet"); games suspend the music themselves.
        return document.querySelector('[data-sfx-scope="quiet"]') === null;
    }

    return document.querySelector('[data-ambient-zone]') !== null;
}

/**
 * Start the chosen music.
 *
 * @returns {void}
 */
function start() {
    if (playing || suspendedBy.size > 0 || !inZone()) {
        return;
    }

    playing = true;

    if (settings.track.startsWith('own-')) {
        startOwn(settings.track);
    } else {
        startGenerated(settings.track === 'hujan' ? 'hujan' : 'tenang');
    }
}

/**
 * Stop everything (fade out the generated music).
 *
 * @returns {void}
 */
function stop() {
    playing = false;
    timers.forEach((timer) => {
        window.clearInterval(timer);
        window.clearTimeout(timer);
    });
    timers = [];

    fadeTo(0);

    if (rain) {
        const old = rain;
        rain = null;
        window.setTimeout(() => old.stop(), 2600);
    }

    if (player) {
        player.pause();
        URL.revokeObjectURL(player.src);
        player = null;
    }
}

/**
 * Switch music on or off.
 *
 * @param {boolean} on
 * @returns {void}
 */
export function setOn(on) {
    setMode(on ? (settings.mode === 'mati' ? 'langkah' : settings.mode) : 'mati');
}

/**
 * Choose where the music plays: "langkah", "semua" or "mati".
 *
 * @param {string} mode
 * @returns {void}
 */
export function setMode(mode) {
    settings.mode = ['langkah', 'semua', 'mati'].includes(mode) ? mode : 'langkah';
    settings.on = settings.mode !== 'mati';
    save();

    if (playing && !inZone()) {
        stop();

        return;
    }

    if (settings.on) {
        start();
    } else {
        stop();
    }
}

/**
 * Change the music volume (0..1).
 *
 * @param {number} value
 * @returns {void}
 */
export function setMusicVolume(value) {
    settings.volume = Math.min(1, Math.max(0, Number(value) || 0));
    save();

    if (player) {
        player.volume = settings.volume;
    } else if (playing) {
        fadeTo(settings.volume);
    }
}

/**
 * Pick a mood or an own song.
 *
 * @param {string} track
 * @returns {void}
 */
export function setTrack(track) {
    settings.track = track;
    save();

    if (playing) {
        stop();
        window.setTimeout(start, 300);
    }
}

/**
 * Current settings.
 *
 * @returns {{on: boolean, volume: number, track: string, mode: string}}
 */
export const current = () => ({ ...settings });

/**
 * Listen to setting changes.
 *
 * @param {() => void} listener
 * @returns {() => void}
 */
export function onChange(listener) {
    listeners.add(listener);

    return () => listeners.delete(listener);
}

window.skularAmbient = { setOn, setMode, setMusicVolume, setTrack, current, ownTracks, addTracks, removeTrack, onChange };

// Never on page load: wait for the first tap or key after it was switched on.
const firstGesture = () => {
    if (settings.on) {
        start();
    }
};
window.addEventListener('pointerdown', firstGesture, { once: true, passive: true });
window.addEventListener('keydown', firstGesture, { once: true });

// Entering or leaving a langkah page through wire:navigate starts or stops the music.
document.addEventListener('livewire:navigated', () => {
    if (!inZone()) {
        if (playing) {
            stop();
        }

        return;
    }

    if (settings.on && navigator.userActivation?.hasBeenActive !== false) {
        start();
    }
});

window.addEventListener('skular-audio-suspend', (event) => {
    suspendedBy.add(event.detail?.reason ?? 'other');

    if (playing) {
        stop();
    }
});

window.addEventListener('skular-audio-resume', (event) => {
    suspendedBy.delete(event.detail?.reason ?? 'other');

    if (settings.on && suspendedBy.size === 0) {
        start();
    }
});

document.addEventListener('alpine:init', () => {
    /**
     * Pengaturan > Suara & musik panel.
     */
    window.Alpine.data('skAmbientSettings', () => ({
        on: settings.on,
        mode: settings.mode,
        modes: [
            { id: 'langkah', name: 'Langkah persiapan' },
            { id: 'semua', name: 'Seluruh website' },
            { id: 'mati', name: 'Mati' },
        ],
        volume: Math.round(settings.volume * 100),
        sfxVolume: Math.round((window.skularSfx?.getVolume?.() ?? 1) * 100),
        track: settings.track,
        builtIn: BUILT_IN,
        own: [],
        note: '',

        async init() {
            this.unsubscribe = onChange(async () => {
                Object.assign(this, { on: settings.on, mode: settings.mode, track: settings.track });
                this.own = await ownTracks();
            });
            this.own = await ownTracks();
        },

        destroy() {
            this.unsubscribe?.();
        },

        toggle() {
            setOn(!this.on);
        },

        chooseMode(mode) {
            setMode(mode);
        },

        changeVolume() {
            setMusicVolume(this.volume / 100);
        },

        changeSfxVolume() {
            window.skularSfx?.setVolume?.(this.sfxVolume / 100);
            window.skularSfx?.play?.('tap');
        },

        pick(id) {
            setTrack(id);
        },

        async add(event) {
            const { added, skipped } = await addTracks(event.target.files ?? []);
            event.target.value = '';
            this.note = skipped > 0
                ? `${added} lagu masuk, ${skipped} dilewati (bukan file audio, lebih dari 30 MB, atau sudah ${MAX_TRACKS} lagu).`
                : `${added} lagu masuk. Lagunya cuma disimpan di browser ini.`;
        },

        async remove(id) {
            await removeTrack(id);
        },
    }));
});
