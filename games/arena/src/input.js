// Kontrol: joystick kiri, basic attack, 3 skill dengan bidik manual + tombol batal, spell,
// keyboard + mouse dengan tombol yang bisa diatur dan 3 cara cast gaya Dota 2.
import * as THREE from 'three';
import { G, cast, playerAttackNow, useFlicker, useRecall, useRegen, buyItem, nextPurchase, targetable } from './game.js';
import { skillOf, levelSkill } from './skills.js';
import { W, camPan, camLook, camLock } from './world.js';
import { SFX, initAudio } from './audio.js';
import { H, openShop, closeShop, openSettings, closeSettings, flashKey, updateHud, openQuickQuiz } from './hud.js';
import { S, actionOf, setSetting } from './settings.js';
import * as FX from './fx.js';

export const INP = { aim: null, atkHeld: false, atkFlashT: -9, lat: [] };
const $ = s => document.querySelector(s);
const joy = { id: null, cx: 0, cy: 0, dx: 0, dz: 0 };
const keys = {};
const mouse = { x: 0, y: 0, has: false };

function setMove(dx, dz) { if (G.player) { G.player.moveDir.x = dx; G.player.moveDir.z = dz; } }
function joyHome() { const r = $('#joy').getBoundingClientRect(), s = $('#joyB').offsetWidth; return [s * 0.75, r.height - s * 0.72]; }
function placeJoy(x, y, kx = x, ky = y) { const b = $('#joyB'), k = $('#joyK'); b.style.left = x + 'px'; b.style.top = y + 'px'; k.style.left = kx + 'px'; k.style.top = ky + 'px'; }
export function resetJoy() { const [x, y] = joyHome(); placeJoy(x, y); joy.id = null; joy.dx = joy.dz = 0; }

// Titik dunia dari posisi layar (raycast ke tanah).
const ray = new THREE.Raycaster(), plane = new THREE.Plane(new THREE.Vector3(0, 1, 0), 0), v2 = new THREE.Vector2(), hit = new THREE.Vector3();
function screenToWorld(x, y) { v2.set(x / innerWidth * 2 - 1, -(y / innerHeight) * 2 + 1); ray.setFromCamera(v2, W.camera); return ray.ray.intersectPlane(plane, hit) ? { x: hit.x, z: hit.z } : null; }
// Unit musuh di bawah kursor (hero diutamakan).
function enemyAt(w) {
  const P = G.player; let best = null, bd = 1e9;
  for (const e of G.ents) {
    if (!targetable(P, e)) continue;
    const d = Math.hypot(e.x - w.x, e.z - w.z) - e.r - (e.kind === 'hero' ? 0.6 : 0.3);
    if (d < 0.6 && d < bd) { bd = d; best = e; }
  }
  return best;
}
// Titik bidik dari posisi kursor, dibatasi jangkauan skill.
function cursorAim(i) {
  const P = G.player; if (!mouse.has) return null;
  const w = screenToWorld(mouse.x, mouse.y); if (!w) return null;
  const Sk = skillOf(P, i), dx = w.x - P.x, dz = w.z - P.z, l = Math.hypot(dx, dz) || 1, reach = Sk.range || Sk.rad;
  const d = Sk.aim === 'circle' ? Math.min(l, reach) : reach;
  return { x: P.x + dx / l * d, z: P.z + dz / l * d };
}
function logLat(ok, t1) { INP.lat.push({ kind: 'skill', ok, handler: performance.now() - t1, t: t1 }); if (INP.lat.length > 50) INP.lat.shift(); }
function clearAim(sound) {
  if (!INP.aim) return; if (INP.aim.el) INP.aim.el.classList.remove('press');
  INP.aim = null; $('#cancel').classList.remove('on', 'hot'); if (sound) SFX('cancel');
}
function fireAim() {
  const a = INP.aim; if (!a) return; clearAim();
  const t1 = performance.now(); logLat(cast(G.player, a.i, a.manual ? { x: a.x, z: a.z } : null), t1);
}
function playing() { return G.player && !G.over && !H.quizOpen && !H.setOpen && !$('#hud').classList.contains('hide'); }

// Serang: sekali tekan menyalakan serang otomatis (kalau opsi aktif).
function attackPress() {
  const P = G.player; if (!P) return;
  INP.atkHeld = true; INP.atkFlashT = G.t; P.wantAtk = true; P.forceTgt = null; P.moveTo = null;
  if (S.autoAtk) { P.autoAtk = true; P.autoIdle = G.t; }
  playerAttackNow(); flashKey('atk');
}
function attackRelease() { INP.atkHeld = false; if (G.player) G.player.wantAtk = false; }

// Skill dari keyboard, mengikuti cara cast tiap skill.
function skillKey(i, code) {
  const P = G.player; if (!P || P.dead || !skillOf(P, i)) return;
  flashKey('s' + (i + 1));
  const Sk = skillOf(P, i), mode = S.castMode[i];
  if (Sk.aim === 'self' || mode === 'quick') {
    clearAim(); const t1 = performance.now();
    logLat(cast(P, i, S.kbAim === 'cursor' ? cursorAim(i) : null), t1); return;
  }
  // Normal: tekan lagi tombol yang sama = konfirmasi
  if (mode === 'normal' && INP.aim && INP.aim.kb && INP.aim.i === i) { fireAim(); return; }
  clearAim(); // tekan skill lain = ganti bidikan
  INP.aim = { i, key: code, kb: true, mode, manual: false, cancel: false, x: P.x, z: P.z };
}

// ---------- kamera bebas ----------
const ZOOMS = [0.85, 1, 1.25, 1.5];
let camDrag = null, lastPoll = performance.now();
function mmToWorld(e) { const r = $('#mm').getBoundingClientRect(); return { x: ((e.clientX - r.left) / r.width) * 120 - 60, z: ((e.clientY - r.top) / r.height) * 120 - 60 }; }
function setupCamera() {
  const MM = $('#mm'), cv = W.renderer.domElement;
  // minimap: tahan/seret untuk melihat area itu, lepas = kembali ke hero (seperti ML)
  MM.addEventListener('pointerdown', e => { if (!playing()) return; e.preventDefault(); e.stopPropagation(); W.cam.hold = true; try { MM.setPointerCapture(e.pointerId); } catch (_) {} const w = mmToWorld(e); camLook(w.x, w.z); });
  MM.addEventListener('pointermove', e => { if (!W.cam.hold) return; const w = mmToWorld(e); camLook(w.x, w.z); });
  const mmUp = () => { if (W.cam.hold) camLock(); };
  MM.addEventListener('pointerup', mmUp); MM.addEventListener('pointercancel', mmUp);
  // seret layar (jari di area kosong, atau tombol tengah mouse) = geser kamera, tetap di sana sampai tombol Kamera
  cv.addEventListener('pointerdown', e => {
    if (!playing() || camDrag) return;
    if (e.pointerType === 'mouse' && e.button !== 1) return;
    e.preventDefault(); const w = screenToWorld(e.clientX, e.clientY); if (!w) return;
    camDrag = { id: e.pointerId, sx: e.clientX, sy: e.clientY, w, moved: e.pointerType === 'mouse' };
    try { cv.setPointerCapture(e.pointerId); } catch (_) {}
  });
  cv.addEventListener('pointermove', e => {
    if (!camDrag || e.pointerId !== camDrag.id) return;
    if (!camDrag.moved && Math.hypot(e.clientX - camDrag.sx, e.clientY - camDrag.sy) < 12) return;
    camDrag.moved = true; const w = screenToWorld(e.clientX, e.clientY); if (!w) return;
    camPan(camDrag.w.x - w.x, camDrag.w.z - w.z);
  });
  const up = e => { if (camDrag && e.pointerId === camDrag.id) { if (!camDrag.moved && e.pointerType !== 'mouse' && S.ctrlMode === 'dota') command(e.clientX, e.clientY, false, false); camDrag = null; } };
  cv.addEventListener('pointerup', up); cv.addEventListener('pointercancel', up);
  // roda mouse: jarak kamera Dekat / Normal / Luas / Sangat luas
  addEventListener('wheel', e => { if (!playing() || H.shopOpen || H.setOpen || H.quizOpen) return; const i = ZOOMS.indexOf(S.camDist), j = Math.max(0, Math.min(3, (i < 0 ? 1 : i) + (e.deltaY > 0 ? 1 : -1))); if (ZOOMS[j] !== S.camDist) setSetting('camDist', ZOOMS[j]); }, { passive: true });
  $('#camBack').addEventListener('pointerdown', e => { e.preventDefault(); camLock(); flashKey('cam'); });
}

export function setupInput() {
  setupCamera();
  const J = $('#joy');
  J.addEventListener('pointerdown', e => {
    initAudio();
    // Sentuhan lama yang hilang (tab disembunyikan, gestur kembali, pindah halaman cepat) tidak boleh mengunci joystick.
    if (joy.id !== null && joy.id !== e.pointerId && !J.hasPointerCapture?.(joy.id)) resetJoy();
    if (joy.id !== null) return; e.preventDefault();
    if (e.pointerType === 'mouse' && e.button !== 0) return;
    joy.id = e.pointerId; try { J.setPointerCapture(e.pointerId); } catch (_) {}
    const r = J.getBoundingClientRect();
    if (S.joyMode === 'tetap') { [joy.cx, joy.cy] = joyHome(); } else { joy.cx = e.clientX - r.left; joy.cy = e.clientY - r.top; }
    placeJoy(joy.cx, joy.cy);
  });
  J.addEventListener('pointermove', e => {
    if (e.pointerId !== joy.id) return;
    const r = J.getBoundingClientRect(), R = $('#joyB').offsetWidth * 0.42;
    let dx = e.clientX - r.left - joy.cx, dy = e.clientY - r.top - joy.cy; const l = Math.hypot(dx, dy);
    if (l > R) { dx = dx / l * R; dy = dy / l * R; }
    placeJoy(joy.cx, joy.cy, joy.cx + dx, joy.cy + dy);
    joy.dx = dx / R; joy.dz = dy / R; setMove(joy.dx, joy.dz);
  });
  const jup = e => { if (e.pointerId !== joy.id) return; resetJoy(); setMove(0, 0); };
  J.addEventListener('pointerup', jup); J.addEventListener('pointercancel', jup); J.addEventListener('lostpointercapture', jup);

  const A = $('#bAtk');
  A.addEventListener('pointerdown', e => { e.preventDefault(); initAudio(); A.classList.add('press'); attackPress(); });
  const aup = () => { A.classList.remove('press'); attackRelease(); };
  ['pointerup', 'pointercancel', 'pointerleave'].forEach(n => A.addEventListener(n, aup));

  ['#b1', '#b2', '#b3', '#b4'].forEach((id, i) => {
    const el = $(id); let sx = 0, sy = 0;
    el.addEventListener('pointerdown', e => {
      e.preventDefault(); initAudio(); const P = G.player; if (!P || P.dead) return;
      if (e.pointerType === 'mouse' && e.button !== 0) return;
      // bidikan lama (keyboard atau jari lain) diganti, supaya tombol tidak pernah "macet"
      clearAim();
      try { el.setPointerCapture(e.pointerId); } catch (_) {}
      sx = e.clientX; sy = e.clientY; el.classList.add('press');
      INP.aim = { i, id: e.pointerId, el, manual: false, cancel: false, x: P.x, z: P.z, t0: performance.now() };
      if (skillOf(P, i).aim !== 'self') $('#cancel').classList.add('on');
    });
    el.addEventListener('pointermove', e => {
      const a = INP.aim; if (!a || a.id !== e.pointerId) return; const P = G.player;
      const dx = e.clientX - sx, dy = e.clientY - sy, l = Math.hypot(dx, dy);
      if (l > S.dragDead) {
        a.manual = true; const Sk = skillOf(P, i), reach = Sk.range || Sk.rad, k = Math.min(1, l / 90);
        a.ox = dx / l * reach * (Sk.aim === 'circle' ? k : 1); a.oz = dy / l * reach * (Sk.aim === 'circle' ? k : 1); a.x = P.x + a.ox; a.z = P.z + a.oz;
      }
      const c = $('#cancel').getBoundingClientRect(); a.cancel = e.clientX > c.left - 10 && e.clientX < c.right + 10 && e.clientY > c.top - 10 && e.clientY < c.bottom + 10;
      $('#cancel').classList.toggle('hot', a.cancel);
    });
    const end = (e, cancelled) => {
      const a = INP.aim; el.classList.remove('press'); if (!a || a.id !== e.pointerId) return;
      if (cancelled || a.cancel) { clearAim(true); return; }
      const P = G.player;
      // tanpa bantuan bidik: ketuk = arah hadap
      if (!a.manual && !S.aimAssist && skillOf(P, i).aim !== 'self') { const r = skillOf(P, i).range || 4; a.manual = true; a.x = P.x + Math.sin(P.face) * r; a.z = P.z + Math.cos(P.face) * r; }
      fireAim();
    };
    el.addEventListener('pointerup', e => end(e, false)); el.addEventListener('pointercancel', e => end(e, true)); el.addEventListener('lostpointercapture', e => end(e, true));
  });
  $('#bFl').addEventListener('pointerdown', e => { e.preventDefault(); flickerNow(); });
  $('#bRec').addEventListener('pointerdown', e => { e.preventDefault(); recallNow(); });
  $('#bReg').addEventListener('pointerdown', e => { e.preventDefault(); useRegen(G.player); flashKey('regen'); });

  // ---------- mouse (laptop) ----------
  addEventListener('mousemove', e => { mouse.x = e.clientX; mouse.y = e.clientY; mouse.has = true; if (rmb && performance.now() - rmbT > 90) { rmbT = performance.now(); rightClick(false); } });
  addEventListener('contextmenu', e => { if (playing()) e.preventDefault(); });
  let rmb = false, rmbT = 0;
  // fase capture: klik konfirmasi/batal bidikan dan klik kanan gerak didahulukan sebelum joystick
  addEventListener('pointerdown', e => {
    if (e.pointerType !== 'mouse' || !playing()) return;
    const onBtn = e.target.closest && e.target.closest('button,.sk,.up,.ov,#mm');
    if (e.button === 2) {
      e.preventDefault(); e.stopPropagation();
      if (INP.aim && INP.aim.kb) { clearAim(true); return; }
      if (INP.amove) { setAmove(false); return; }
      if (S.mouseMove && !onBtn) { if (e.shiftKey) { command(e.clientX, e.clientY, false, true); return; } rmb = true; rightClick(true); }
      return;
    }
    if (e.button !== 0) return;
    if (INP.aim && INP.aim.kb) { e.preventDefault(); e.stopPropagation(); fireAim(); return; }
    // Mode Dota: A lalu klik kiri = serang-gerak ke titik itu (Shift = antre)
    if (INP.amove && !onBtn) { e.preventDefault(); e.stopPropagation(); setAmove(false); command(e.clientX, e.clientY, true, e.shiftKey); return; }
    // preset klik: klik kiri musuh = serang
    if (S.mouseMove && !onBtn) { const w = screenToWorld(e.clientX, e.clientY), t = w && enemyAt(w); if (t) { e.preventDefault(); e.stopPropagation(); const P = G.player; P.forceTgt = t; P.moveTo = null; P.tgt = t; FX.ring(t.x, t.z, t.r + 0.2, t.r + 0.7, '#ff4050', 0.35); } }
  }, true);
  addEventListener('pointerup', e => { if (e.button === 2) rmb = false; }, true);

  // ---------- keyboard ----------
  addEventListener('keydown', e => {
    if (e.target && /INPUT|TEXTAREA|SELECT/.test(e.target.tagName)) return;
    const code = e.code, act = actionOf(code);
    if (code === 'Escape') {
      if (H.setOpen) { closeSettings(); return; }
      if (H.shopOpen) { closeShop(); return; }
      if (INP.aim) { clearAim(true); return; }
      if (INP.amove) { setAmove(false); return; }
    }
    if (act === 'settings' && !H.quizOpen) { e.preventDefault(); H.setOpen ? closeSettings() : openSettings(); return; }
    if (!playing()) return;
    if (act || code === 'Space' || code === 'Tab') e.preventDefault();
    if (e.repeat) return; keys[code] = 1; initAudio();
    const P = G.player;
    const si = act === 's1' ? 0 : act === 's2' ? 1 : act === 's3' ? 2 : act === 's4' ? 3 : -1;
    if (si >= 0 && (e.ctrlKey || (e.shiftKey && S.ctrlMode !== 'dota'))) { if (levelSkill(P, si)) updateHud(true); flashKey('s' + (si + 1)); return; } // Shift + skill = naik level
    if (si >= 0) { skillKey(si, code); return; }
    const li = act === 'lv1' ? 0 : act === 'lv2' ? 1 : act === 'lv3' ? 2 : act === 'lv4' ? 3 : -1;
    const ci = act === 'cam1' ? 0 : act === 'cam2' ? 1 : act === 'cam3' ? 2 : -1;
    if (ci >= 0) { if (e.ctrlKey) { CAMS[ci] = { x: W.camT.x, z: W.camT.z + 1.2 }; FX.banner(`Kamera ${ci + 1} disimpan`, '#8fd0ff'); } else if (CAMS[ci]) camLook(CAMS[ci].x, CAMS[ci].z); return; }
    if (li >= 0) { if (levelSkill(P, li)) updateHud(true); flashKey(act); return; }
    if (act === 'atk' && S.ctrlMode === 'dota') setAmove(true);
    else if (act === 'atk') attackPress();
    else if (act === 'stop') stopAll();
    else if (act === 'hold') { stopAll(); P.hold = true; FX.floatText(P, 'Tahan posisi', '#cfe2ff', 0.7); }
    else if (act === 'flicker') flickerNow();
    else if (act === 'recall') recallNow();
    else if (act === 'regen') { useRegen(P); flashKey('regen'); }
    else if (act === 'shop') { H.shopOpen ? closeShop() : openShop(); flashKey('shop'); }
    else if (act === 'quiz') openQuickQuiz();
    else if (act === 'cam') { camLock(); flashKey('cam'); }
    else if (act === 'buy') { const k = nextPurchase(P); if (k && buyItem(P, k)) updateHud(true); }
  });
  addEventListener('keyup', e => {
    const code = e.code, act = actionOf(code); keys[code] = 0;
    if (act === 'atk' && S.ctrlMode !== 'dota') attackRelease();
    if (INP.aim && INP.aim.kb && INP.aim.mode === 'release' && INP.aim.key === code) fireAim();
  });
  // jendela kehilangan fokus: lepas semua tombol, batalkan bidikan, supaya tidak ada yang tertahan
  addEventListener('blur', () => { for (const k in keys) keys[k] = 0; attackRelease(); clearAim(); rmb = false; if (joy.id !== null) { resetJoy(); setMove(0, 0); } });
  document.addEventListener('visibilitychange', () => { if (document.hidden) dispatchEvent(new Event('blur')); else { resetJoy(); setMove(0, 0); } });
  // Kembali dari halaman lain (bfcache): mulai dari joystick yang bersih.
  addEventListener('pageshow', () => { resetJoy(); setMove(0, 0); });
  resetJoy();
  addEventListener('resize', () => { if (joy.id === null) resetJoy(); });
}
function flickerNow() {
  const P = G.player; if (!P) return; flashKey('flicker');
  let dir = Math.hypot(P.moveDir.x, P.moveDir.z) > 0.2 ? P.moveDir : null;
  // laptop tanpa arah gerak: Flicker ke arah kursor
  if (!dir && mouse.has && joy.id === null) { const w = screenToWorld(mouse.x, mouse.y); if (w) dir = { x: w.x - P.x, z: w.z - P.z }; }
  useFlicker(P, dir);
}
// Perintah klik (Mode Dota): musuh = serang, tanah = gerak / serang-gerak; Shift = masuk antrean.
const CAMS = [];
function command(cx, cy, amove, queue) {
  const P = G.player; if (!P || P.dead) return;
  const w = screenToWorld(cx, cy); if (!w) return;
  const t = enemyAt(w); P.hold = false; P.autoAtk = false;
  if (t) { P.forceTgt = t; P.moveTo = null; P.tgt = t; P.queue = []; FX.ring(t.x, t.z, t.r + 0.2, t.r + 0.7, '#ff4050', 0.35); return; }
  const pt = { x: w.x, z: w.z, amove };
  if (queue && (P.moveTo || P.forceTgt)) { (P.queue || (P.queue = [])).push(pt); FX.ring(w.x, w.z, 0.15, 0.5, '#ffd34a', 0.35); return; }
  P.forceTgt = null; P.moveTo = pt; P.queue = []; FX.ring(w.x, w.z, 0.15, 0.6, amove ? '#ff8a4a' : '#7dffb0', 0.35);
}
function setAmove(on) { INP.amove = on; document.body.classList.toggle('amove', on); if (on) flashKey('atk'); }
function stopAll() { const P = G.player; if (!P) return; P.moveTo = null; P.forceTgt = null; P.queue = []; P.autoAtk = false; P.wantAtk = false; P.hold = false; P.tgt = null; setAmove(false); }
function recallNow() { useRecall(G.player); flashKey('recall'); }
// Klik kanan: gerak ke titik (dengan pencarian jalan), atau serang musuh di bawah kursor.
function rightClick(first) {
  const P = G.player; if (!P || P.dead) return;
  const w = screenToWorld(mouse.x, mouse.y); if (!w) return;
  const t = enemyAt(w);
  if (t) { if (first) { P.forceTgt = t; P.moveTo = null; P.tgt = t; P.hold = false; P.queue = []; FX.ring(t.x, t.z, t.r + 0.2, t.r + 0.7, '#ff4050', 0.35); } return; }
  P.forceTgt = null; P.moveTo = { x: w.x, z: w.z }; P.autoAtk = false; P.hold = false; if (first) P.queue = [];
  if (first) FX.ring(w.x, w.z, 0.15, 0.6, '#7dffb0', 0.35);
}

// dipanggil tiap frame
export function pollInput() {
  const P = G.player; if (!P) return;
  const now = performance.now(), fdt = Math.min(0.05, (now - lastPoll) / 1000); lastPoll = now;
  // geser kamera di tepi layar (laptop, opsi)
  if (S.edgePan && mouse.has && !camDrag && !W.cam.hold && document.hasFocus() && !H.shopOpen && !H.setOpen && !H.quizOpen) {
    const m = 14, sp = 34 * fdt * (W.cam.zoom || 1);
    const ex = mouse.x < m ? -1 : mouse.x > innerWidth - m ? 1 : 0, ez = mouse.y < m ? -1 : mouse.y > innerHeight - m ? 1 : 0;
    if (ex || ez) camPan(ex * sp, ez * sp);
  }
  // kamera kembali ke hero saat hero digerakkan (opsi), kecuali sedang melihat lewat minimap/seret
  if (W.cam.free && !W.cam.hold && !camDrag && S.camReturn && (Math.hypot(P.moveDir.x, P.moveDir.z) > 0.15 || P.moveTo)) camLock();
  const cb = $('#camBack'); if (cb && cb.classList.contains('on') !== (W.cam.free && !W.cam.hold)) cb.classList.toggle('on');
  const dota = S.ctrlMode === 'dota';
  if ($('#hud').classList.contains('dota') !== dota) $('#hud').classList.toggle('dota', dota);
  if (dota) {
    const K = S.keys, ax = (keys[K.right] ? 1 : 0) - (keys[K.left] ? 1 : 0), az = (keys[K.down] ? 1 : 0) - (keys[K.up] ? 1 : 0);
    if ((ax || az) && !H.setOpen && !H.quizOpen) camPan(ax * 34 * fdt, az * 34 * fdt);
  } else if (joy.id === null) {
    const K = S.keys, on = (a, alt) => keys[K[a]] || (alt && !actionOf(alt) && keys[alt]);
    let dx = (on('right', 'ArrowRight') ? 1 : 0) - (on('left', 'ArrowLeft') ? 1 : 0), dz = (on('down', 'ArrowDown') ? 1 : 0) - (on('up', 'ArrowUp') ? 1 : 0);
    if (H.setOpen || H.quizOpen) dx = dz = 0;
    const l = Math.hypot(dx, dz); if (l) { dx /= l; dz /= l; }
    if (l || P._kbMove) setMove(dx, dz); P._kbMove = !!l;
  }
  // bidik dengan mouse saat skill keyboard sedang dibidik (Dilepas / Normal)
  if (INP.aim && INP.aim.kb) { const w = cursorAim(INP.aim.i); if (w) { INP.aim.manual = true; INP.aim.x = w.x; INP.aim.z = w.z; } else { INP.aim.x = P.x; INP.aim.z = P.z; } }
  // tahan tombol skill sentuh: ikuti gerak pemain
  if (INP.aim && !INP.aim.kb) { if (INP.aim.manual) { INP.aim.x = P.x + INP.aim.ox; INP.aim.z = P.z + INP.aim.oz; } else { INP.aim.x = P.x; INP.aim.z = P.z; } }
  if (INP.aim && P.dead) clearAim();
}
