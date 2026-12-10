// Pengaturan pemain (gaya ML + kontrol laptop gaya Dota 2). Disimpan di localStorage perangkat.
const STORE = 'skular.settings';

// Aksi yang bisa diatur tombolnya. Kode tombol memakai KeyboardEvent.code (tidak tergantung layout).
export const ACTIONS = [
  { id: 'up', n: 'Gerak ke atas', g: 'Gerak' },
  { id: 'down', n: 'Gerak ke bawah', g: 'Gerak' },
  { id: 'left', n: 'Gerak ke kiri', g: 'Gerak' },
  { id: 'right', n: 'Gerak ke kanan', g: 'Gerak' },
  { id: 'atk', n: 'Serang', g: 'Serang' },
  { id: 's1', n: 'Skill 1', g: 'Skill' },
  { id: 's2', n: 'Skill 2', g: 'Skill' },
  { id: 's3', n: 'Skill 3', g: 'Skill' },
  { id: 's4', n: 'Skill 4 (Ultimate)', g: 'Skill' },
  { id: 'lv1', n: 'Naik level Skill 1', g: 'Skill' },
  { id: 'lv2', n: 'Naik level Skill 2', g: 'Skill' },
  { id: 'lv3', n: 'Naik level Skill 3', g: 'Skill' },
  { id: 'lv4', n: 'Naik level Ultimate', g: 'Skill' },
  { id: 'flicker', n: 'Flicker', g: 'Spell' },
  { id: 'recall', n: 'Recall', g: 'Spell' },
  { id: 'regen', n: 'Regen', g: 'Spell' },
  { id: 'quiz', n: 'Soal Kilat', g: 'Lain' },
  { id: 'shop', n: 'Buka toko', g: 'Lain' },
  { id: 'buy', n: 'Beli item rekomendasi', g: 'Lain' },
  { id: 'settings', n: 'Buka pengaturan', g: 'Lain' },
  { id: 'cam', n: 'Kamera kembali ke hero', g: 'Kamera' },
  { id: 'cam1', n: 'Kamera grup 1 (Ctrl = simpan)', g: 'Kamera' },
  { id: 'cam2', n: 'Kamera grup 2 (Ctrl = simpan)', g: 'Kamera' },
  { id: 'cam3', n: 'Kamera grup 3 (Ctrl = simpan)', g: 'Kamera' },
  { id: 'stop', n: 'Berhenti (Mode Dota)', g: 'Mode Dota' },
  { id: 'hold', n: 'Tahan posisi (Mode Dota)', g: 'Mode Dota' },
];
export const PRESETS = {
  wasd: { n: 'A. WASD', d: 'Gerak WASD, skill J K L, serang Spasi.', keys: { cam: 'KeyC', s4: 'KeyU', lv4: 'Digit4', cam1: 'F1', cam2: 'F2', cam3: 'F3', stop: 'KeyX', hold: 'KeyZ', up: 'KeyW', down: 'KeyS', left: 'KeyA', right: 'KeyD', atk: 'Space', s1: 'KeyJ', s2: 'KeyK', s3: 'KeyL', lv1: 'Digit1', lv2: 'Digit2', lv3: 'Digit3', flicker: 'KeyF', recall: 'KeyH', regen: 'KeyR', shop: 'KeyB', buy: 'KeyE', quiz: 'KeyG', settings: 'F10' }, mouseMove: false, kbAim: 'auto' },
  klik: { n: 'B. Klik kanan', d: 'Gerak klik kanan (seperti Dota), skill Q W E, serang A atau klik kiri musuh.', keys: { cam: 'KeyC', s4: 'KeyR', lv4: 'Digit4', cam1: 'F1', cam2: 'F2', cam3: 'F3', stop: 'KeyX', hold: 'KeyZ', up: 'ArrowUp', down: 'ArrowDown', left: 'ArrowLeft', right: 'ArrowRight', atk: 'KeyA', s1: 'KeyQ', s2: 'KeyW', s3: 'KeyE', lv1: 'Digit1', lv2: 'Digit2', lv3: 'Digit3', flicker: 'KeyD', recall: 'KeyB', regen: 'KeyF', shop: 'KeyS', buy: 'KeyG', quiz: 'KeyV', settings: 'F10' }, mouseMove: true, kbAim: 'cursor' },
};

PRESETS.dota = { n: 'C. Dota 2', d: 'Mode Dota 2: klik kanan gerak/serang, A + klik serang-gerak, Shift antre, S berhenti, H tahan, skill Q W E R, kamera bebas.', mouseMove: true, kbAim: 'cursor',
  keys: { up: 'ArrowUp', down: 'ArrowDown', left: 'ArrowLeft', right: 'ArrowRight', atk: 'KeyA', s1: 'KeyQ', s2: 'KeyW', s3: 'KeyE', s4: 'KeyR', lv1: 'Digit1', lv2: 'Digit2', lv3: 'Digit3', lv4: 'Digit4', flicker: 'KeyD', regen: 'KeyF', recall: 'KeyT', shop: 'KeyB', buy: 'KeyY', quiz: 'KeyG', settings: 'F10', cam: 'Space', cam1: 'F1', cam2: 'F2', cam3: 'F3', stop: 'KeyS', hold: 'KeyH' } };
export const DEFAULTS = {
  // Dasar
  quality: 'ringan', fpsCap: 60, showFps: false,
  // Kontrol laptop
  preset: 'wasd', keys: { ...PRESETS.wasd.keys }, mouseMove: false,
  ctrlMode: 'ml', castMode: ['quick', 'quick', 'quick', 'quick'], kbAim: 'auto',
  // Kontrol HP
  joyMode: 'ikut', dragDead: 14, skillScale: 1, aimAssist: true,
  // Penargetan
  tgtPriority: 'pct', tgtLock: false,
  // Interface
  keyHints: 'tampil', hudScale: 1, btnOpacity: 1, dmgNums: 'tampil',
  // Gameplay
  autoAtk: true, recallCancel: true, lowHpAlert: true, emergencyRegen: true,
  saveQuiz: true, autoSkill: true, autoBuy: true, autoGap: 7, tankBuddy: true, spell: 'kilat', smartFlicker: true, rangeLines: true, moveAtk: true,
  // Kamera
  camDist: 1, edgePan: false, camReturn: true,
  diff: 1, slowQuiz: true, quickQuiz: true,
  // Suara
  sfxVol: 0.9, annVol: 0.3, ambVol: 1, vibrate: true,
};

function load() {
  let s = {};
  try { s = JSON.parse(localStorage.getItem(STORE) || '{}') || {}; } catch (e) { s = {}; }
  const out = { ...DEFAULTS, ...s, keys: { ...DEFAULTS.keys, ...(s.keys || {}) } };
  if (!Array.isArray(out.castMode)) out.castMode = [...DEFAULTS.castMode];
  // Revisi 2026-12-06 (Farhan): di HP grafis bawaan "Sangat ringan"; sekali saja, setelah itu pilihan pemain dipakai.
  if (!out.gfxPhoneV2) {
    out.gfxPhoneV2 = true;
    if (matchMedia('(hover: none) and (pointer: coarse)').matches) out.quality = 'ringan';
  }
  // Revisi 2026-12-10 (Farhan: "Skular Arena setting pada ukuran paling ringan"): semua perangkat mulai di
  // "Sangat ringan", dan HP dibatasi 30 FPS (hemat panas dan baterai). Sekali saja; pemain tetap bisa menaikkannya.
  if (!out.gfxLiteV3) {
    out.gfxLiteV3 = true;
    out.quality = 'ringan';
    if (matchMedia('(hover: none) and (pointer: coarse)').matches) out.fpsCap = 30;
    // Mulai dari tingkat paling mudah; pilihan kesulitan muncul di layar hasil setelah menang.
    out.diff = 1;
  }
  while (out.castMode.length < 4) out.castMode.push(out.castMode[out.castMode.length - 1] || 'quick');
  return out;
}
export const S = load();
const subs = [];
export function onSettings(fn) { subs.push(fn); }
export function saveSettings(changed) {
  try { localStorage.setItem(STORE, JSON.stringify(S)); } catch (e) {}
  for (const f of subs) f(changed);
}
export function setSetting(k, v) { S[k] = v; if (k === 'ctrlMode') applyMode(v); saveSettings(k); }
// Mode kontrol: ML (joystick/WASD, cast cepat) atau Dota 2 (klik kanan, cast normal, kamera bebas).
function applyMode(v) {
  const id = v === 'dota' ? 'dota' : 'wasd', P = PRESETS[id];
  S.preset = id; S.keys = { ...P.keys }; S.mouseMove = P.mouseMove; S.kbAim = P.kbAim;
  S.edgePan = v === 'dota'; S.camReturn = v !== 'dota'; S.castMode = Array(4).fill(v === 'dota' ? 'normal' : 'quick');
}
export function applyPreset(id) {
  const P = PRESETS[id]; if (!P) return;
  S.preset = id; S.keys = { ...P.keys }; S.mouseMove = P.mouseMove; S.kbAim = P.kbAim; saveSettings('keys');
}
export function resetAll() { for (const k of Object.keys(S)) delete S[k]; Object.assign(S, JSON.parse(JSON.stringify(DEFAULTS))); saveSettings('all'); }
// Pasang tombol baru. Kalau tombol sudah dipakai aksi lain, keduanya ditukar (seperti Dota 2).
export function bindKey(action, code) {
  const old = S.keys[action];
  for (const a in S.keys) if (a !== action && S.keys[a] === code) S.keys[a] = old || '';
  S.keys[action] = code; S.preset = 'custom'; saveSettings('keys');
}
// Cari aksi dari kode tombol.
export function actionOf(code) { for (const a in S.keys) if (S.keys[a] === code) return a; return null; }
export function keyLabel(code) {
  if (!code) return '-';
  if (code.startsWith('Key')) return code.slice(3);
  if (code.startsWith('Digit')) return code.slice(5);
  if (code.startsWith('Numpad')) return 'Num' + code.slice(6);
  return ({ Space: 'Spasi', ArrowUp: '↑', ArrowDown: '↓', ArrowLeft: '←', ArrowRight: '→', ShiftLeft: 'Shift', ShiftRight: 'Shift', ControlLeft: 'Ctrl', ControlRight: 'Ctrl', AltLeft: 'Alt', AltRight: 'Alt', Tab: 'Tab', Backquote: '`', Minus: '-', Equal: '=', BracketLeft: '[', BracketRight: ']', Semicolon: ';', Quote: "'", Comma: ',', Period: '.', Slash: '/', Backslash: '\\', Enter: 'Enter', CapsLock: 'Caps' })[code] || code;
}
export const isTouch = () => matchMedia('(hover: none) and (pointer: coarse)').matches;
