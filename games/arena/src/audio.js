// Audio: SFX dari public/sfx (Epidemic Sound) dengan cadangan sintesis WebAudio, plus penyiar speechSynthesis.
import { S as SET } from './settings.js';
let ctx = null, master = null, manifest = {}, buffers = {}, loading = false, enabled = true, listener = { x: 0, z: 0 };
const last = {};
export function setListener(x, z) { listener.x = x; listener.z = z; }
export function setSound(on) { enabled = on; applyVolume(); if (!on) try { speechSynthesis.cancel(); } catch (e) {} }
// volume dari Pengaturan > Suara
export function applyVolume() { if (master) master.gain.value = enabled ? SET.sfxVol : 0; if (ambGain) ambGain.gain.value = ((manifest.ambient && manifest.ambient.vol) || 0.3) * SET.ambVol; }
export function soundOn() { return enabled; }
export function initAudio() {
  if (ctx) { if (ctx.state === 'suspended') ctx.resume(); return; }
  try { ctx = new (window.AudioContext || window.webkitAudioContext)(); } catch (e) { return; }
  master = ctx.createGain(); master.gain.value = enabled ? SET.sfxVol : 0; master.connect(ctx.destination);
  loadAll();
}
async function loadAll() {
  if (loading) return; loading = true;
  try { manifest = await (await fetch('sfx/manifest.json')).json(); } catch (e) { manifest = {}; return; }
  const jobs = [];
  for (const [name, files] of Object.entries(manifest)) for (const f of [].concat(files.files || files)) jobs.push(
    fetch('sfx/' + f).then(r => r.ok ? r.arrayBuffer() : Promise.reject()).then(b => ctx.decodeAudioData(b)).then(buf => { (buffers[name] = buffers[name] || []).push(buf); }).catch(() => {}));
  await Promise.all(jobs);
  if (wantAmbient) ambient(true);
}
// Suara menu/lobi ikut bunyi sejak sentuhan pertama (dulu AudioContext baru dibuat saat match dimulai).
if (typeof document !== 'undefined') for (const ev of ['pointerdown', 'keydown', 'touchstart']) document.addEventListener(ev, () => initAudio(), { capture: true, passive: true });
export function hasSfx(name) { return !!manifest[name]; }
// Skill tanpa file sendiri memakai suara terdekat menurut bentuk skill-nya, bukan bunyi sintetis generik.
export function skillSfx(S, key) {
  const own = 'sk_' + (S.sfx || key);
  if (hasSfx(own)) return own;
  if (S.ult) return S.waves || S.hits ? 'volley' : S.aim === 'circle' ? 'meteor' : 'slam';
  if (S.heal || S.shield || S.parry) return 'heal';
  if (S.aim === 'dash') return 'sk_arka0';
  if (S.aim === 'cone') return S.waves ? 'volley' : 'swing';
  if (S.aim === 'line') return S.proj ? (/orb|staff|gem|frost/.test(S.ic || '') ? 'magic' : 'bow') : 'swing';
  if (S.aim === 'circle') return S.slow || S.stun ? 'frost' : 'boom_s';
  return 'sk_arka1';
}
export function SFX(name, pos) {
  if (!enabled || !ctx || ctx.state !== 'running') return;
  const now = performance.now(); if (last[name] && now - last[name] < 45) return; last[name] = now;
  let vol = 1;
  if (pos && pos.x !== undefined) { const d = Math.hypot(pos.x - listener.x, pos.z - listener.z); if (d > 26) return; vol = Math.max(0.12, 1 - d / 26); }
  const m = manifest[name], base = (m && m.vol) || 1;
  const list = buffers[name];
  if (list && list.length) {
    const src = ctx.createBufferSource(); src.buffer = list[(Math.random() * list.length) | 0];
    src.playbackRate.value = (m && m.pitch === false) ? 1 : 0.94 + Math.random() * 0.12;
    const g = ctx.createGain(); g.gain.value = vol * base; src.connect(g).connect(master); src.start();
    return;
  }
  synth(name, vol);
}
let ambSrc = null, ambGain = null, wantAmbient = false;
export function ambient(on) {
  wantAmbient = !!on;
  if (!ctx) return;
  if (ambSrc) { try { ambSrc.stop(); } catch (e) {} ambSrc = null; }
  const list = buffers.ambient; if (!on || !list || !enabled) return;
  ambSrc = ctx.createBufferSource(); ambSrc.buffer = list[0]; ambSrc.loop = true; const g = ambGain = ctx.createGain(); g.gain.value = ((manifest.ambient && manifest.ambient.vol) || 0.3) * SET.ambVol; ambSrc.connect(g).connect(master); ambSrc.start();
}
// cadangan sintesis saat file belum ada
function tone(f, d, type, v, f2, delay = 0) { const t = ctx.currentTime + delay, o = ctx.createOscillator(), g = ctx.createGain(); o.type = type; o.frequency.setValueAtTime(f, t); if (f2) o.frequency.exponentialRampToValueAtTime(f2, t + d); g.gain.setValueAtTime(v, t); g.gain.exponentialRampToValueAtTime(0.001, t + d); o.connect(g).connect(master); o.start(t); o.stop(t + d + 0.02); }
function noise(d, v, freq, type = 'lowpass') { const n = ctx.createBuffer(1, ctx.sampleRate * d, ctx.sampleRate), a = n.getChannelData(0); for (let i = 0; i < a.length; i++) a[i] = Math.random() * 2 - 1; const s = ctx.createBufferSource(); s.buffer = n; const f = ctx.createBiquadFilter(); f.type = type; f.frequency.value = freq; const g = ctx.createGain(); const t = ctx.currentTime; g.gain.setValueAtTime(v, t); g.gain.exponentialRampToValueAtTime(0.001, t + d); s.connect(f).connect(g).connect(master); s.start(); }
function synth(n, v) {
  const k = v * 0.8;
  if (/swing|sk_arka0|sk_sentra1/.test(n)) noise(0.12, 0.08 * k, 1800, 'bandpass');
  else if (/bow|sk_sentra0/.test(n)) tone(900, 0.1, 'triangle', 0.04 * k, 400);
  else if (/magic|sk_nyala0/.test(n)) tone(600, 0.15, 'sine', 0.05 * k, 1200);
  else if (/hit/.test(n)) noise(0.07, 0.06 * k, 900);
  else if (/tower/.test(n)) { tone(320, 0.25, 'sawtooth', 0.03 * k, 120); }
  else if (/boom|meteor|slam|crystal|sk_arka2/.test(n)) { noise(0.5, 0.15 * k, 320); tone(110, 0.4, 'sine', 0.12 * k, 35); }
  else if (/coin|buy/.test(n)) { tone(1320, 0.08, 'square', 0.025 * k); tone(1760, 0.12, 'square', 0.025 * k, null, 0.06); }
  else if (/levelup|respawn/.test(n)) [523, 659, 784, 1046].forEach((f, i) => tone(f, 0.18, 'triangle', 0.05 * k, null, i * 0.07));
  else if (/kill/.test(n)) [392, 523, 659, 784].forEach((f, i) => tone(f, 0.22, 'sawtooth', 0.035 * k, null, i * 0.06));
  else if (/heal|recall/.test(n)) [660, 880, 1100].forEach((f, i) => tone(f, 0.25, 'sine', 0.04 * k, null, i * 0.06));
  else if (/frost/.test(n)) tone(1800, 0.3, 'sine', 0.04 * k, 600);
  else if (/flicker/.test(n)) tone(200, 0.2, 'sine', 0.06 * k, 1600);
  else if (/click|aim|cancel/.test(n)) tone(900, 0.04, 'square', 0.02 * k);
  else if (/victory/.test(n)) [523, 659, 784, 1046, 1318].forEach((f, i) => tone(f, 0.4, 'triangle', 0.06, null, i * 0.12));
  else if (/defeat|death/.test(n)) tone(220, 0.6, 'sawtooth', 0.05, 90);
  else noise(0.15, 0.04 * k, 2500, 'highpass');
}
let lastSay = 0;
export function announce(t) {
  if (!enabled || SET.annVol <= 0) return; const now = performance.now(); if (now - lastSay < 900) return; lastSay = now;
  try { const u = new SpeechSynthesisUtterance(t); u.lang = 'en-US'; u.rate = 0.95; u.pitch = 0.5; u.volume = SET.annVol; speechSynthesis.cancel(); speechSynthesis.speak(u); } catch (e) {}
}
