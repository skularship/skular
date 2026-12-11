// Titik masuk: menu -> loading -> match -> hasil.
import { initWorld, W, updateCamera, updateWorld, resize, renderFrame, adaptQuality, applyQuality } from './world.js';
import { S } from './settings.js';
import { loadAssets } from './assets.js';
import { buildNav } from './nav.js';
import { makePortraits } from './models.js';
import { G, newMatch, update } from './game.js';
import { initFx, updateFx, setFxScale, setLightK, warmFx } from './fx.js';
import { initRender, syncViews, drawOverlay, resizeOverlay } from './render.js';
import { initIndicators, updateIndicators } from './indicators.js';
import { buildHud, setupMatchHud, updateHud, setPortraits, show, showLoading, hideHud, H, setFps } from './hud.js';
import { setupInput, pollInput, INP, resetJoy } from './input.js';
import { buildHome, showResult } from './home.js';
import { matchSetup, randomHero } from './modes.js';
import { PR } from './profile.js';
import { initWallet } from './wallet.js';
import { initCloud } from './cloud.js';
import { equippedSkin, emblemMul, effectOn } from './economy.js';
import { HEROES, EMBLEM_OF } from './config.js';
import { initShowcase, renderShowcase } from './showcase.js';
import { setListener, initAudio, SFX, ambient, announce } from './audio.js';
import { trackMatch, pendingMatch, restoreMatch, askResume, clearMatch } from './resume.js';

// Di dalam halaman Skular (iframe): beri ruang untuk tombol menu Skular di kiri atas, dan beri tahu halaman induk
// sentuhan pertama pemain supaya induk bisa meminta layar penuh (izin browser butuh gestur pengguna).
if (window.self !== window.top) {
  document.documentElement.classList.add('embed');
  const gesture = () => { try { window.parent.postMessage({ type: 'skular:game-gesture' }, location.origin); } catch { /* induk beda origin */ } };
  window.addEventListener('pointerdown', gesture, { once: true, capture: true });
  window.addEventListener('keydown', gesture, { once: true, capture: true });
}
buildNav();
W.onQuality = q => { setFxScale(q === 'tinggi' ? 1.5 : q === 'ringan' ? 0.4 : q === 'hemat' ? 0.7 : 1); setLightK(q === 'tinggi' ? 1.35 : 1); W.fxLow = false; };
initWorld(document.getElementById('cv'), S.quality === 'ringan'); applyQuality(S.quality);
initFx(); initRender(); initIndicators();
// Model Meshy/Mixamo dimuat dulu (kalau ada), baru potret dan menu dibuat.
const bootEl = document.getElementById('boot');
await Promise.all([loadAssets(), initCloud().then(() => initWallet(PR))]);
const PORT = makePortraits(W.renderer); setPortraits(PORT);
buildHud(); setupInput();
if (bootEl) bootEl.remove();
try { if (window.self !== window.top) window.parent.postMessage({ type: 'skular:game-ready' }, location.origin); } catch { /* induk beda origin */ }

let running = false, acc = 0, last = performance.now(), frames = [], ended = false;
const STEP = 1 / 60;
function start(hid) {
  initAudio(); SFX('click'); clearMatch();
  const ms = matchSetup(PR.mode, S.diff); if (ms.rules.randomHero) hid = randomHero();
  const sk = equippedSkin(hid), em = PR.emblem || EMBLEM_OF[HEROES[hid].role] || 'pejuang';
  W.perf = { good: 0, all: 0, drops: 0 };
  newMatch(hid, sk.v, ms.diff, PR.emblem, { skinBonus: sk.bonus, emMul: emblemMul(em), rules: ms.rules, spell: PR.spell });
  G.player.recallCol = effectOn('recall')?.col; G.player.elimCol = effectOn('elim')?.col;
  showLoading(() => {
    show('none'); setupMatchHud(); resetJoy(); warmFx(); running = true; ended = false; acc = 0; last = performance.now();
    updateCamera(G.player.x, G.player.z, 0, true);
    ambient(true); announce('Welcome to Skular Arena');
    setTimeout(() => G.t < 10 && announce('Thirty seconds until minions spawn'), 2500);
  });
}
// Lanjutkan match (revisi 2026-12-05): match yang terjeda karena keluar tiba-tiba bisa diteruskan.
function resumeMatch(data) {
  initAudio(); SFX('click');
  const quizOk = Number(data.g?.quizOk) || 0;
  if (!restoreMatch(data)) { clearMatch(); return; }
  W.perf = { good: 0, all: 0, drops: 0 };
  showLoading(() => {
    show('none'); setupMatchHud(); G.quizOk = quizOk; resetJoy(); warmFx(); running = true; ended = false; acc = 0; last = performance.now();
    updateCamera(G.player.x, G.player.z, 0, true);
    ambient(true);
  });
}
initShowcase();
buildHome(start);
trackMatch(() => running && !ended && !G.over);
const pending = pendingMatch();
if (pending) askResume(pending).then(keep => { if (keep) resumeMatch(pending); });

let lastDraw = 0, fpsT = 0, rafL = 0, hiHz = false, frameN = 0; const rafD = [];
const lobbyEl = document.getElementById('lobby');
function frame(now) {
  requestAnimationFrame(frame);
  // batas 30 FPS (Pengaturan > Dasar): lewati frame, waktu tetap terkumpul ke frame berikutnya
  // Layar 90/120 Hz (MacBook ProMotion, HP gaming): kunci ke 60 FPS yang rata. Tanpa ini frame berganti-ganti 120/60 dan terasa patah-patah.
  rafD.push(now - rafL); rafL = now; if (rafD.length > 90) rafD.shift();
  if (rafD.length === 90 && (frameN++ % 60 === 0)) { const q = rafD.slice().sort((a, b) => a - b); hiHz = q[45] < 11.5; }
  if (S.fpsCap === 30 && now - lastDraw < 30) return;
  if (S.fpsCap !== 30 && hiHz && now - lastDraw < 13) return;
  lastDraw = now;
  let dt = Math.min(0.1, (now - last) / 1000); last = now;
  frames.push(dt); if (frames.length > 120) frames.shift();
  // Anti gepeng (revisi 2026-12-10): beberapa HP mengirim resize sebelum layar penuh/putar selesai, jadi ukuran
  // dicek tiap frame dan kanvas disesuaikan begitu berubah.
  if (innerWidth !== seenW || innerHeight !== seenH) { seenW = innerWidth; seenH = innerHeight; resize(); resizeOverlay(); }
  if (!running) { if (lobbyEl.classList.contains('on')) renderShowcase(dt); else renderFrame(); return; }
  pollInput();
  // soal terbuka: game tetap jalan sangat lambat (15%), atau berhenti kalau opsi dimatikan
  const ts = H.quizOpen && !(G.player && G.player.dead) ? (S.slowQuiz ? 0.15 : 0) : 1; // saat mati, waktu tetap normal (soal/materi tidak menunda bangkit)
  if (ts > 0) {
    if (G.hitstop > 0) { G.hitstop -= dt; }
    else { acc += dt * ts; let n = 0; while (acc >= STEP && n < 6) { update(STEP); acc -= STEP; n++; } if (n === 6) acc = 0; }
  }
  // waktu render = waktu logika + sisa akumulator, supaya animasi maju mulus di layar 90/120 Hz (logika tetap 60 Hz)
  G.rt = G.t + (G.hitstop > 0 ? 0 : Math.min(acc, STEP));
  const P = G.player;
  syncViews(dt);
  if (P) { const pv = P.view && P.view.userData.pinit ? P.view.position : P, tx = pv.x, tz = pv.z; updateCamera(tx, tz, dt); setListener(tx, tz); } updateFx(dt); updateIndicators(INP); updateWorld(G.t, P);
  renderFrame(); adaptQuality(dt);
  drawOverlay(); updateHud();
  if (S.showFps && now - fpsT > 500) { fpsT = now; setFps(window.__t.fps().fps); }
  if (G.over && !ended && G.t - G.overT > 2.5) { clearMatch(); ended = true; running = false; ambient(false); hideHud(); resizeOverlay(); /* kosongkan bar HP & nama */ showResult(() => show('lobby'), hid => start(hid)); }
}
W.onFxLow = () => setFxScale(0.6); // langkah hemat: kurangi partikel sebelum mematikan bayangan
requestAnimationFrame(frame);
let seenW = innerWidth, seenH = innerHeight;
addEventListener('resize', () => { seenW = innerWidth; seenH = innerHeight; resize(); resizeOverlay(); });

// Hook QC
window.__t = {
  G, INP, update, W, start, S, PR, resumeMatch,
  fps() { const a = frames.slice(-60); const m = a.reduce((x, y) => x + y, 0) / a.length; return { fps: 1 / m, worst: 1 / Math.max(...a) }; },
  sim(sec) { const n = Math.round(sec / STEP); for (let i = 0; i < n && !G.over; i++) update(STEP); return { t: G.t, over: G.over, winner: G.winner, score: G.score }; },
  setFxScale,
  q() { return { dpr: W.dpr, shadow: W.renderer.shadowMap.enabled, post: W.post }; },
};
