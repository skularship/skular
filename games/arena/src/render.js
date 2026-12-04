// Tampilan entity 3D + overlay 2D (bar HP, nama, angka damage).
import * as THREE from 'three';
import { W } from './world.js';
import { G, visibleTo, structProtected } from './game.js';
import { heroModel, animHero, minionGeo, toonMat, towerModel, crystalModel, rubbleModel, monsterModel, carModel } from './models.js';
import { blobTexture } from './textures.js';
import { TEXTS } from './fx.js';
import { HEROES, xpNeed } from './config.js';
import { makeChar, makeStatic } from './assets.js';
import { animRig } from './rig.js';
import { airY } from './skills.js';

let blobGeo, blobMat, minionMats = {}, ov, oc, dpr = 1;
const ringGeo = new THREE.RingGeometry(0.85, 1.05, 40).rotateX(-Math.PI / 2);
const capGeo = new THREE.CapsuleGeometry(0.62, 1.3, 4, 12);
const arrowGeo = new THREE.ConeGeometry(0.22, 0.5, 3).rotateX(Math.PI / 2).rotateY(0);
export function initRender() {
  blobGeo = new THREE.PlaneGeometry(1, 1).rotateX(-Math.PI / 2);
  blobMat = new THREE.MeshBasicMaterial({ map: blobTexture(), transparent: true, depthWrite: false });
  ov = document.getElementById('ov'); oc = ov.getContext('2d');
  resizeOverlay();
}
export function resizeOverlay() { dpr = Math.min(devicePixelRatio || 1, 2, Math.max(1, Math.sqrt(2.4e6 / (innerWidth * innerHeight)))); ov.width = innerWidth * dpr; ov.height = innerHeight * dpr; }

function blob(size) { const m = new THREE.Mesh(blobGeo, blobMat); m.scale.set(size, 1, size); m.position.y = 0.07; m.renderOrder = 1; return m; }
function makeView(e) {
  const g = new THREE.Group();
  if (e.kind === 'hero') {
    const ext = e.variant === 3 ? makeChar('heroes', e.hid, '#fff1dc') : null; // model 3D = skin Premium 3D
    const m = ext || heroModel(e.hid, e.variant); g.add(m); g.userData.model = m; g.userData.ext = ext && ext.userData.ext;
    // siluet saat tertutup tebing/pohon (seperti ML)
    const xr = new THREE.MeshBasicMaterial({ color: e.isP ? '#7fe0ff' : e.team ? '#ff6a6a' : '#6aaeff', transparent: true, opacity: 0.38, depthWrite: false, depthFunc: THREE.GreaterDepth, toneMapped: false });
    const cap = new THREE.Mesh(capGeo, xr); cap.position.y = 1.25; cap.renderOrder = 30; m.add(cap);
    const col = e.isP ? '#3dd2ff' : e.team ? '#ff3b47' : '#3d8bff';
    const r = new THREE.Mesh(ringGeo, new THREE.MeshBasicMaterial({ color: col, transparent: true, opacity: 0.85, depthWrite: false, toneMapped: false })); r.position.y = 0.09; g.add(r); g.userData.ring = r;
    if (e.team === 0) { const a = new THREE.Mesh(arrowGeo, new THREE.MeshBasicMaterial({ color: col, transparent: true, opacity: 0.9, depthWrite: false, toneMapped: false })); a.position.set(0, 0.1, 1.35); a.scale.y = 0.2; g.add(a); g.userData.arrow = a; a.visible = !!e.isP; }
    g.add(blob(1.8));
  } else if (e.kind === 'minion') {
    if (e.sub === 'lord') { const m = monsterModel('lord'); m.scale.setScalar(0.7); g.add(m); g.userData.model = m; g.add(blob(3)); }
    else {
      const ext = e.sub !== 'siege' && makeChar('minions', e.sub + e.team, e.team ? '#ffd0c8' : '#d0ecff');
      if (ext) { g.add(ext); g.userData.model = ext; g.userData.ext = ext.userData.ext; }
      else { const k = e.sub + e.team; const mat = minionMats[k] || (minionMats[k] = toonMat()); const m = new THREE.Mesh(minionGeo(e.sub, e.team), mat); m.castShadow = false; g.add(m); g.userData.model = m; }
      g.add(blob(e.sub === 'siege' ? 2 : 1.2));
    }
  } else if (e.kind === 'tower' || e.kind === 'crystal') {
    const ext = makeStatic('structures', e.kind + e.team);
    const m = ext ? Object.assign(ext, { userData: { ...ext.userData, gem: null, ring: null, kind: e.kind } }) : e.kind === 'tower' ? towerModel(e.team) : crystalModel(e.team);
    g.add(m); g.userData.model = m; if (e.kind === 'tower') g.add(blob(4.2));
  }
  else if (e.kind === 'monster') {
    const ext = makeStatic('monsters', e.sub);
    const m = ext ? Object.assign(ext, { userData: { ...ext.userData, body: ext, mat: null } }) : monsterModel(e.sub);
    g.add(m); g.userData.model = m; g.add(blob(e.r * 2.2));
  }
  g.position.set(e.x, 0, e.z);
  W.scene.add(g); e.view = g; return g;
}
const white = new THREE.Color('#ffffff'), black = new THREE.Color('#000000');
let aggroLine;
// unit di luar layar tidak dianimasikan (hemat CPU HP); posisinya tetap diperbarui
const FR = new THREE.Frustum(), FM = new THREE.Matrix4(), SPH = new THREE.Sphere();
function onScreen(v) { SPH.center.set(v.position.x, 1.2, v.position.z); SPH.radius = 4; return FR.intersectsSphere(SPH); }
export function syncViews(dt) {
  const t = G.rt ?? G.t, P = G.player;
  W.camera.updateMatrixWorld(); FM.multiplyMatrices(W.camera.projectionMatrix, W.camera.matrixWorldInverse); FR.setFromProjectionMatrix(FM);
  for (const e of G.ents) {
    const v = e.view || makeView(e), m = v.userData.model;
    // posisi tampilan mengikuti posisi logika dengan halus (logika 60 Hz, layar bisa 30-120 Hz): getaran kecil hilang,
    // lompatan besar (flicker, recall, bangkit, dash cepat) tetap langsung
    { const ddx = e.x - v.position.x, ddz = e.z - v.position.z; if (!v.userData.pinit || ddx * ddx + ddz * ddz > 9 || e.kind === 'tower' || e.kind === 'crystal') { v.position.x = e.x; v.position.z = e.z; v.userData.pinit = 1; } else { const k = 1 - Math.exp(-dt * (e.dash || e.leap || e.kb ? 40 : 22)); v.position.x += ddx * k; v.position.z += ddz * k; } }
    if (e.kind === 'hero') {
      const vis = visibleTo(e, 0);
      v.visible = !(e.dead && t - (e.deathT || 0) > 1.4) && vis;
      if (P && e.team !== 0 && vis && e.team !== P.team && inBushAny(e)) v.visible = true;
      const p = m.userData.parts, X = v.userData.ext;
      if (v.userData.arrow) { v.userData.arrow.visible = !!e.isP; v.userData.ring.material.color.set(e.isP ? '#3dd2ff' : e.team ? '#ff3b47' : '#3d8bff'); }
      if (e.lordForm || v.userData.lordM) {
        if (e.lordForm && !e.dead) { if (!v.userData.lordM) { const L = monsterModel('lord'); L.scale.setScalar(0.8); v.add(L); v.userData.lordM = L; } m.visible = false; animMonster(e, v.userData.lordM, t, dt); v.userData.ring.visible = true; v.userData.ring.scale.setScalar(2); continue; }
        v.remove(v.userData.lordM); v.userData.lordM = null; m.visible = true; v.userData.ring.scale.setScalar(1);
      }
      if (e.car || v.userData.carM) {
        if (e.car && !e.dead) {
          if (!v.userData.carM) { const C = carModel(); v.add(C); v.userData.carM = C; C.rotation.y = e.car.hd; }
          const C = v.userData.carM, U = C.userData; m.visible = false; v.userData.ring.visible = true; v.userData.ring.scale.setScalar(1.8);
          let da = e.car.hd - C.rotation.y; da = Math.atan2(Math.sin(da), Math.cos(da)); C.rotation.y += da * Math.min(1, dt * 18);
          const turn = Math.max(-1, Math.min(1, da * 6)); U.body.rotation.z += (-turn * 0.09 - U.body.rotation.z) * Math.min(1, dt * 8); U.body.rotation.x += ((e.car.boostT > t ? -0.05 : 0) - U.body.rotation.x) * Math.min(1, dt * 6);
          U.body.position.y = Math.sin(t * 22) * 0.015 * Math.min(1, e.car.v / 6); for (const w of U.wheels) w.rotation.x += e.car.v * dt / 0.46; for (const w of U.fr) w.rotation.y = turn * 0.4;
          const bl = Math.floor(t * 6) % 2; U.siren[0].visible = !!bl; U.siren[1].visible = !bl;
          continue;
        }
        v.remove(v.userData.carM); v.userData.carM = null; m.visible = true; v.userData.ring.scale.setScalar(1);
      }
      const scr = e.isP || onScreen(v);
      if (X) { if (scr || e.dead) animExt(e, v, X, t, dt); if (e.dead) { v.userData.ring.visible = false; if (X.rig) { const k = t - e.deathT; animRig(X.rig, e.hid, { t, dead: true, deadK: k * 2.2 }, dt); m.rotation.x = 0; m.position.y = -Math.max(0, k - 1.6) * 1.0; continue; } if (!X.anim.has('death')) { m.rotation.x = -Math.min(Math.PI / 2, (t - e.deathT) * 4); } m.position.y = -Math.max(0, t - e.deathT - 1.0) * 1.2; continue; } }
      else if (e.dead) { m.rotation.x = Math.min(Math.PI / 2, (t - e.deathT) * 4) * -1; m.position.y = -Math.max(0, t - e.deathT - 0.6) * 1.5; v.userData.ring.visible = false; continue; }
      { const ay = airY(e); m.rotation.x = ay ? -0.35 * Math.min(1, ay) : 0; m.position.y = (e.leapY || 0) + ay + (e.ride ? 1.35 : 0); } v.userData.ring.visible = true;
      // putar badan ke arah hadap dengan halus
      let da = e.face - m.rotation.y; while (da > Math.PI) da -= 2 * Math.PI; while (da < -Math.PI) da += 2 * Math.PI; m.rotation.y += da * Math.min(1, dt * 16);
      const atkK = t - e.animAtk < 0.35 ? (t - e.animAtk) / 0.35 : 0;
      const castK = t - e.animCast < 0.55 ? (t - e.animCast) / 0.55 : 0;
      const spin = e.spinT && t - e.spinT < 0.45 ? (t - e.spinT) / 0.45 : 0;
      const fl = Math.max(0, 1 - (t - e.flashT) / 0.12);
      if (!scr) { /* di luar layar: lewati animasi */ }
      else if (X) { flashMats(X.mats, fl * 0.55); if (X.rig) animRig(X.rig, e.hid, { t, move: e.moving || e.dash, spd: Math.max(0.75, Math.min(1.4, (e.speed || 5) / 5.4)), dash: !!e.dash, atk: atkK, atkT: e.animAtk, cast: castK, castI: e.castI, spin, stun: e.stunT > t && !(e.airT > t), turn: Math.max(-1, Math.min(1, da * 3)), hit: Math.max(0, 1 - (t - (e.lastDmgT || -9)) / 0.28), air: e.airT > t, kb: !!e.kb, recall: e.recallT > 0 }, dt); }
      else {
        const ud = v.userData; if (e.animAtk !== ud.lastAtk) { ud.lastAtk = e.animAtk; ud.combo = (ud.combo || 0) + 1; }
        animHero(e.hid, m, { t, move: e.moving || e.dash, spd: Math.max(0.75, Math.min(1.4, (e.speed || 5) / 5.4)), dash: !!e.dash, atk: atkK, cast: castK, castI: e.castI, combo: ud.combo || 0, spin, stun: e.stunT > t && !(e.airT > t), turn: Math.max(-1, Math.min(1, da * 3)), hit: Math.max(0, 1 - (t - (e.lastDmgT || -9)) / 0.28), air: e.airT > t, kb: !!e.kb }, dt);
        p.mat.emissive.copy(white).multiplyScalar(fl * 0.6);
      }
      v.userData.ring.scale.setScalar(e.recallT > 0 ? 1.2 : 1);
    } else if (e.kind === 'minion') {
      const X = v.userData.ext;
      if (X) animExt(e, v, X, t, dt);
      if (e.dead) { const k = (t - e.deathT); if (X && X.anim.has('death')) m.position.y = -Math.max(0, k - 0.7) * 1.5; else { m.position.y = -k * 1.2; m.rotation.z = Math.min(1.2, k * 3); } continue; }
      let da = e.face - m.rotation.y; while (da > Math.PI) da -= 2 * Math.PI; while (da < -Math.PI) da += 2 * Math.PI; m.rotation.y += da * Math.min(1, dt * 10);
      const fl = Math.max(0, 1 - (t - e.flashT) / 0.1);
      if (X) flashMats(X.mats, fl * 0.5);
      else {
        const b = e.moving ? Math.abs(Math.sin(t * 10 + e.id)) * 0.12 : 0;
        const ak = t - e.animAtk < 0.25 ? Math.sin((t - e.animAtk) / 0.25 * Math.PI) : 0;
        m.position.y = b + airY(e); m.rotation.x = ak * 0.35; m.scale.setScalar(1 + fl * 0.12);
      }
      if (e.sub === 'lord') animMonster(e, m, t, dt);
    } else if (e.kind === 'tower' || e.kind === 'crystal') {
      if (e.dead) { if (!v.userData.rubble) { v.remove(m); const r = rubbleModel(); v.add(r); v.userData.rubble = r; } continue; }
      const u = m.userData, fl = Math.max(0, 1 - (t - e.flashT) / 0.1);
      if (u.gem) { u.gem.rotation.y += dt * 1.5; u.gem.position.y = (e.kind === 'tower' ? 5.9 : 4.3) + Math.sin(t * 2) * 0.15; }
      if (u.ring) { if (e.kind === 'crystal') u.ring.rotation.y += dt * 0.8; else u.ring.rotation.z += dt; u.ring.visible = !structProtected(e) || e.kind === 'tower'; }
      if (u.ext) { flashMats(u.ext.mats, fl * 0.08); if (u.ext.anim) u.ext.anim.update(dt); }
    } else if (e.kind === 'monster') {
      if (e.dead) { m.position.y = -(t - e.deathT) * 1.5; continue; }
      animMonster(e, m, t, dt);
    }
  }
  updAggro(P);
  syncClones(dt);
}
function inBushAny() { return false; }
function flashMats(mats, k) { for (const m of mats) if (m.emissive && !m.emissiveMap) m.emissive.setScalar(k); }

// Animasi model Mixamo, mengikuti status game (gaya ML: combo 3 pukulan, animasi per skill, recall, mati, menang).
const SKILL_CLIPS = [['s1', 'atk3', 'atk1'], ['s2', 'atk2', 'atk1'], ['ult', 's2', 'atk3', 'atk1']];
function animExt(e, v, X, t, dt) {
  const A = X.anim, ud = v.userData;
  if (e.kind === 'hero') {
    if (e.lastCast && e.lastCast.t !== ud.castT) {
      ud.castT = e.lastCast.t; const i = e.lastCast.i;
      const dur = e.chan ? 1.5 : e.leap ? e.leap.dur + 0.15 : e.dash ? 0.34 : 0.55;
      A.play(SKILL_CLIPS[i], dur);
    } else if (e.animAtk !== ud.atkT) {
      ud.atkT = e.animAtk;
      const dur = Math.min(0.62, Math.max(0.3, 0.88 / (e.aspd || 1)));
      A.play(['atk' + (e.combo || 1), 'atk1'], dur);
    }
  } else if (e.animAtk !== ud.atkT) { ud.atkT = e.animAtk; A.play(['atk1'], Math.min(0.7, Math.max(0.35, 0.9 / (e.aspd || 1)))); }
  if (!X.rig && !A.has('idle') && !A.has('run')) procPose(e, v, t, dt);
  let base = 'idle', spd = 1;
  if (e.dead) base = 'death';
  else if (G.over && e.team === G.winner) base = A.has('win') ? 'win' : 'idle';
  else if (e.recallT > 0) base = A.has('recall') ? 'recall' : 'idle';
  else if (e.stunT > t) base = A.has('hit') ? 'hit' : 'idle';
  else if (e.moving || e.dash) { base = 'run'; spd = Math.max(0.7, Math.min(1.5, (e.speed || 5) / 5.4)); }
  A.setBase(base, spd);
  A.update(dt);
}
// Model tanpa animasi (GLB statis sebelum rig Mixamo): gerak prosedural sederhana pada badan.
function procPose(e, v, t, dt) {
  const ud = v.userData, root = ud.model, pv = root && root.children[0]; if (!pv) return;
  if (ud.pv0 === undefined) { ud.pv0 = pv.position.y; ud.ps0 = pv.scale.x; } // skala dasar dari normalize()
  const run = (e.moving || e.dash) && !e.dead, ph = t * 11 + e.id;
  const atk = t - e.animAtk < 0.32 ? Math.sin((t - e.animAtk) / 0.32 * Math.PI) : 0;
  const cast = t - (e.animCast || -9) < 0.45 ? Math.sin((t - e.animCast) / 0.45 * Math.PI) : 0;
  const stun = e.stunT > t ? Math.sin(t * 22) * 0.06 : 0;
  ud.runK = (ud.runK || 0) + ((run ? 1 : 0) - (ud.runK || 0)) * Math.min(1, dt * 10);
  const k = ud.runK, s0 = ud.ps0;
  pv.position.y = ud.pv0 + Math.abs(Math.sin(ph)) * 0.09 * k + cast * 0.12;
  pv.rotation.x = 0.14 * k + atk * 0.32 - cast * 0.12;
  pv.rotation.z = Math.sin(ph) * 0.05 * k + stun;
  const br = 1 + Math.sin(t * 2.2 + e.id) * 0.012 * (1 - k);
  pv.scale.set(s0 * (1 + atk * 0.04), s0 * br * (1 - atk * 0.05 + cast * 0.05), s0 * (1 + atk * 0.04));
}
function animMonster(e, m, t, dt) {
  let da = e.face - m.rotation.y; while (da > Math.PI) da -= 2 * Math.PI; while (da < -Math.PI) da += 2 * Math.PI; m.rotation.y += da * Math.min(1, dt * 6);
  const b = m.userData.body; if (!b) return;
  const ak = t - e.animAtk < 0.4 ? Math.sin((t - e.animAtk) / 0.4 * Math.PI) : 0;
  const fl = Math.max(0, 1 - (t - e.flashT) / 0.12);
  if (m.userData.ext) { const k = m.userData.ext; if (k.anim) { k.anim.update(dt); } b.position.y = 0; m.rotation.x = ak * 0.12; flashMats(k.mats, fl * 0.45); return; }
  const P = m.userData.parts, K = m.userData.k, U = m.userData, br = Math.sin(t * 1.8 + e.id);
  // gerak halus: status lari dicampur perlahan, fase langkah mengikuti waktu tampilan, condong ke arah belok
  U.mv = (U.mv || 0) + ((e.moving ? 1 : 0) - (U.mv || 0)) * Math.min(1, dt * 6); const mv = U.mv;
  const big = K === 'lord' || K === 'turtle' || !K, gs = K === 'small' ? 11 : K === 'turtle' ? 4 : K === 'buffA' || K === 'buffB' ? 5 : 6;
  U.gph = (U.gph || e.id) + dt * gs * (0.25 + 0.75 * mv);
  const ph = U.gph, turn = Math.max(-1, Math.min(1, da * 2));
  // ancang-ancang (0-40%) lalu hentakan (40-100%), plus tersentak saat kena serang
  const ap = t - e.animAtk < 0.55 ? (t - e.animAtk) / 0.55 : 0, wind = ap ? (ap < 0.4 ? Math.sin(ap / 0.4 * Math.PI / 2) : 1 - (ap - 0.4) / 0.6) : 0, hit = ap > 0.4 ? Math.sin((ap - 0.4) / 0.6 * Math.PI) : 0;
  const cs = e.castT && t < e.castT ? 1 - (e.castT - t) / (e.castDur || 1) : 0; // telegraph skill Lord
  const fx = fl * (big ? 0.5 : 1); // reaksi kena pukul
  const bob = K === 'small' ? Math.abs(Math.sin(ph)) * 0.12 : Math.abs(Math.sin(ph)) * 0.07;
  b.position.y = br * 0.04 + hit * 0.18 - wind * 0.08 + mv * bob - fx * 0.05;
  b.rotation.x = -wind * 0.12 + hit * 0.22 + mv * 0.06 - fx * 0.12 + (K === 'small' ? Math.sin(ph * 2) * 0.04 * mv : 0);
  b.rotation.z = -turn * 0.12 * mv + Math.sin(ph) * 0.03 * mv + (K === 'small' ? Math.sin(t * 3 + e.id) * 0.03 * (1 - mv) : 0);
  b.scale.set(1 + br * 0.02 + hit * 0.04, 1 + br * 0.03 - hit * 0.06, 1 + br * 0.02);
  if (P) {
    const tg = e.tgt && !e.tgt.dead ? Math.atan2(e.tgt.x - e.x, e.tgt.z - e.z) - m.rotation.y : Math.sin(t * 0.4 + e.id) * 0.5 * (1 - mv); let look = tg; while (look > Math.PI) look -= 2 * Math.PI; while (look < -Math.PI) look += 2 * Math.PI; look = Math.max(-0.8, Math.min(0.8, look));
    const ease = Math.min(1, dt * 5);
    if (P.neck) { P.neck.rotation.y += (look - P.neck.rotation.y) * ease; P.neck.rotation.x = -wind * 0.45 + hit * 0.55 - cs * 0.5 + br * 0.04 - fx * 0.25; P.jaw.rotation.x = Math.max(hit * 0.7, cs * 0.8, 0.05 + Math.max(0, br) * 0.05); }
    if (P.head) {
      const h = P.head; if (h.userData.z0 === undefined) { h.userData.z0 = h.position.z; h.userData.y0 = h.position.y; }
      const sniff = K === 'small' ? Math.max(0, Math.sin(t * 1.3 + e.id)) * 0.25 * (1 - mv) : 0;
      h.rotation.y += (look - h.rotation.y) * ease; h.rotation.x = sniff - wind * 0.25 + hit * 0.3 - fx * 0.3 + (K === 'small' ? Math.sin(ph * 2) * 0.06 * mv : 0);
      const lunge = K === 'turtle' ? 0.5 : K === 'small' ? 0.35 : 0.15; h.position.z = h.userData.z0 - wind * lunge * 0.8 + hit * lunge - (K === 'turtle' ? fx * 0.5 : 0);
      h.position.y = h.userData.y0 + br * 0.03;
    }
    if (P.wingL) { const fl2 = Math.sin(t * (mv > 0.3 || cs ? 9 : 2.4) + e.id) * (mv > 0.3 || cs ? 0.55 : 0.18) + hit * 0.6 + cs * 0.5 - fx * 0.3; P.wingL.rotation.z = 0.35 + fl2; P.wingR.rotation.z = -0.35 - fl2; }
    if (P.tail) P.tail.forEach((sg, i) => { const wag = P.small ? Math.sin(t * 9 + e.id) * 0.6 : Math.sin(t * 1.6 - i * 0.8 + e.id) * (0.25 + i * 0.12) + Math.sin(ph - i) * 0.15 * mv; sg.rotation.y = wag + (e.tailT && t - e.tailT < 0.5 ? Math.sin((t - e.tailT) / 0.5 * Math.PI * 2) * 1.2 : 0); sg.rotation.x = (P.small ? -0.4 : 0.1 * i); });
    if (P.legs) {
      const n = P.legs.length;
      P.legs.forEach((l, i) => {
        // langkah diagonal (depan-kiri + belakang-kanan bersamaan) untuk hewan berkaki 4; bergantian untuk golem 2 kaki
        const off = n === 4 ? (i === 0 || i === 3 ? 0 : Math.PI) : i * Math.PI, sw = Math.sin(ph + off);
        const amp = K === 'turtle' ? 0.35 : K === 'small' ? 0.7 : 0.45;
        l.rotation.x = sw * amp * mv + (n === 4 && i < 2 ? -wind * 0.35 + hit * 0.3 : 0) + (n === 2 ? -wind * 0.15 : 0);
        l.rotation.z = K === 'turtle' ? Math.cos(ph + off) * 0.2 * mv * (i % 2 ? -1 : 1) : 0;
        l.position.y = (l.userData.y0 ??= l.position.y) + Math.max(0, Math.cos(ph + off)) * (K === 'small' ? 0.08 : 0.12) * mv;
      });
    }
    if (P.golem) {
      // lengan berayun saat berjalan, diangkat lalu dihantamkan saat menyerang
      const sw = Math.sin(ph) * 0.35 * mv, raise = -2.4 * wind + 2.0 * hit;
      P.armL.rotation.x = sw + (ap ? raise : br * 0.04); P.armR.rotation.x = -sw + (ap ? raise : -br * 0.04);
      P.armL.rotation.z = -0.15 - fx * 0.2; P.armR.rotation.z = 0.15 + fx * 0.2;
      if (P.core) P.core.scale.setScalar(1 + Math.sin(t * 3) * 0.1 + hit * 0.4);
    } else if (P.core) { const pulse = 1 + Math.sin(t * 4) * 0.15 + cs * 0.6; P.core.scale.setScalar(pulse); }
  } else if (K === 'roh') { b.rotation.z = Math.sin(t * 3 + e.id) * 0.05; b.position.y += Math.abs(Math.sin(t * 2.5 + e.id)) * 0.06; }
  m.userData.mat.emissive.copy(white).multiplyScalar(fl * 0.5);
}
// Garis aggro tower saat menargetkan pemain (seperti ML).
function updAggro(P) {
  if (!aggroLine) {
    aggroLine = new THREE.Mesh(new THREE.CylinderGeometry(0.08, 0.08, 1, 6, 1, true).translate(0, 0.5, 0).rotateX(Math.PI / 2), new THREE.MeshBasicMaterial({ color: '#ff2b3a', transparent: true, opacity: 0.85, depthWrite: false, toneMapped: false }));
    W.scene.add(aggroLine);
  }
  aggroLine.visible = false;
  if (!P || P.dead) return;
  for (const e of G.ents) if ((e.kind === 'tower' || e.kind === 'crystal') && !e.dead && e.tgt === P && e.team !== P.team) {
    const y0 = e.kind === 'tower' ? 5.9 : 4.2, from = new THREE.Vector3(e.x, y0, e.z), to = new THREE.Vector3(P.x, 1.2, P.z);
    aggroLine.position.copy(from); aggroLine.lookAt(to); aggroLine.scale.set(1, 1, from.distanceTo(to)); aggroLine.visible = true;
    aggroLine.material.opacity = 0.6 + Math.sin(G.t * 20) * 0.3; break;
  }
}

// ---------- overlay 2D ----------
const V3 = new THREE.Vector3();
function proj(x, y, z) { V3.set(x, y, z).project(W.camera); return [(V3.x + 1) / 2 * ov.width, (1 - V3.y) / 2 * ov.height, V3.z]; }
function rrect(c, x, y, w, h, r) { c.beginPath(); c.roundRect ? c.roundRect(x, y, w, h, r) : c.rect(x, y, w, h); }
export function drawOverlay() {
  const c = oc, k = dpr * Math.min(1.15, Math.max(0.8, innerHeight / 430)); c.clearRect(0, 0, ov.width, ov.height);
  const P = G.player;
  for (const e of G.ents) {
    if (e.dead || !e.view || !e.view.visible) continue;
    if (e.kind === 'hero') {
      const [sx, sy, sz] = proj(e.view ? e.view.position.x : e.x, 2.75 + (e.leapY || 0), e.view ? e.view.position.z : e.z); if (sz > 1 || sx < -100 || sx > ov.width + 100) continue;
      const col = e.isP ? '#47e65a' : e.team ? '#ff3b3b' : '#3aa0ff';
      const w = 72 * k, h = 8 * k, x = sx - w / 2 + 8 * k, y = sy;
      c.fillStyle = 'rgba(0,0,0,.72)'; rrect(c, x - 2 * k, y - 2 * k, w + 4 * k, h + 8 * k, 3 * k); c.fill();
      const hp = Math.max(0, e.hp / e.maxHp);
      c.fillStyle = col; c.fillRect(x, y, w * hp, h);
      c.fillStyle = 'rgba(255,255,255,.25)'; c.fillRect(x, y, w * hp, h * 0.35);
      c.strokeStyle = 'rgba(0,0,0,.55)'; c.lineWidth = 1 * k; const seg = 300; for (let q = seg; q < e.maxHp; q += seg) { const qx = x + w * q / e.maxHp; c.beginPath(); c.moveTo(qx, y); c.lineTo(qx, y + h * (q % 1500 === 0 ? 1 : 0.6)); c.stroke(); }
      c.fillStyle = '#2f8bff'; c.fillRect(x, y + h + 1.5 * k, w * Math.max(0, e.mp / e.maxMp), 3 * k);
      // lencana level
      c.fillStyle = '#10182c'; c.beginPath(); c.arc(x - 9 * k, y + h / 2 + 2 * k, 9 * k, 0, 7); c.fill();
      c.strokeStyle = e.isP ? '#ffd34a' : col; c.lineWidth = 2 * k; c.stroke();
      c.fillStyle = '#fff'; c.font = `800 ${10 * k}px "Inter Display",system-ui,sans-serif`; c.textAlign = 'center'; c.textBaseline = 'middle'; c.fillText(e.lv, x - 9 * k, y + h / 2 + 2.5 * k);
      c.font = `800 ${10.5 * k}px "Inter Display",system-ui,sans-serif`; c.textBaseline = 'alphabetic'; c.lineWidth = 3 * k; c.strokeStyle = 'rgba(0,0,0,.8)';
      const nm = e.name; c.strokeText(nm, sx + 8 * k, y - 4 * k); c.fillStyle = e.isP ? '#ffe680' : '#fff'; c.fillText(nm, sx + 8 * k, y - 4 * k);
      if (e.recallT > 0) { const pr = 1 - (e.recallT - G.t) / 6; c.fillStyle = 'rgba(0,0,0,.7)'; c.fillRect(sx - 30 * k, y + 22 * k, 60 * k, 5 * k); c.fillStyle = '#59c3ff'; c.fillRect(sx - 30 * k, y + 22 * k, 60 * k * pr, 5 * k); }
      if (e.stunT > G.t) { c.font = `800 ${11 * k}px "Inter Display",system-ui`; c.fillStyle = '#ffe27a'; c.fillText('★ ★', sx, y - 18 * k); }
    } else if (e.kind === 'minion' || e.kind === 'monster') {
      if (e.hp >= e.maxHp && e.kind === 'minion' && e.sub !== 'lord') continue;
      const big = e.kind === 'monster' || e.sub === 'lord';
      const [sx, sy, sz] = proj(e.view ? e.view.position.x : e.x, big ? (e.sub === 'lord' ? 5.4 : e.sub === 'turtle' ? 3.6 : e.r * 2.4) : 1.9, e.view ? e.view.position.z : e.z); if (sz > 1) continue;
      const w = (big ? (e.sub === 'lord' || e.sub === 'turtle' ? 90 : 52) : 30) * k, h = (big ? 6 : 4) * k;
      c.fillStyle = 'rgba(0,0,0,.7)'; c.fillRect(sx - w / 2 - k, sy - k, w + 2 * k, h + 2 * k);
      c.fillStyle = e.kind === 'monster' ? '#ffb43a' : e.team ? '#ff4d4d' : '#4aa6ff'; c.fillRect(sx - w / 2, sy, w * e.hp / e.maxHp, h);
      if (big && (e.sub === 'lord' || e.sub === 'turtle' || e.sub.startsWith('buff'))) { const M = { lord: 'Naga Lord', turtle: 'Kura Karang', buffA: 'Golem Ungu', buffB: 'Golem Merah' }[e.sub]; c.font = `800 ${10 * k}px "Inter Display",system-ui`; c.textAlign = 'center'; c.lineWidth = 3 * k; c.strokeStyle = '#000'; c.strokeText(M, sx, sy - 4 * k); c.fillStyle = '#ffe2a0'; c.fillText(M, sx, sy - 4 * k); }
    } else {
      const [sx, sy, sz] = proj(e.x, e.kind === 'tower' ? 7.6 : 7, e.z); if (sz > 1) continue;
      const w = 86 * k, h = 7 * k, col = e.team ? '#ff3b3b' : '#3aa0ff';
      c.fillStyle = 'rgba(0,0,0,.72)'; c.fillRect(sx - w / 2 - 2 * k, sy - 2 * k, w + 4 * k, h + 4 * k);
      c.fillStyle = col; c.fillRect(sx - w / 2, sy, w * e.hp / e.maxHp, h);
      if (structProtected(e)) { c.font = `800 ${10 * k}px "Inter Display",system-ui`; c.textAlign = 'center'; c.fillStyle = '#cfe2ff'; c.fillText('🛡', sx - w / 2 - 10 * k, sy + h); }
    }
  }
  // teks melayang
  c.textAlign = 'center'; c.textBaseline = 'middle';
  for (const T of TEXTS) {
    const q = T.t / T.dur, [sx, sy, sz] = proj(T.x, T.y + q * 1.4, T.z); if (sz > 1) continue;
    let size = T.kind === 'dmg' ? (T.crit ? 26 : T.big ? 21 : 15) * (T.dim ? 0.82 : 1) : T.kind === 'msg' ? 13 : T.kind === 'status' ? 14 : 14;
    const pop = q < 0.15 ? 1 + (1 - q / 0.15) * (T.crit ? 0.9 : 0.6) : 1;
    c.globalAlpha = (q > 0.7 ? 1 - (q - 0.7) / 0.3 : 1) * (T.dim ? 0.72 : 1);
    c.font = `${T.kind === 'msg' ? 800 : 900} italic ${size * pop * k}px "Inter Display",system-ui,sans-serif`;
    c.lineWidth = 4 * k; c.strokeStyle = 'rgba(0,0,0,.85)';
    const s = T.kind === 'gold' ? '🪙 ' + T.s : T.crit ? T.s + '!' : T.s;
    if (T.crit) { c.save(); c.translate(sx, sy); c.rotate(-0.08); c.shadowColor = 'rgba(255,170,0,.8)'; c.shadowBlur = 10 * k; c.strokeText(s, 0, 0); c.fillStyle = T.col; c.fillText(s, 0, 0); c.restore(); }
    else { c.strokeText(s, sx, sy); c.fillStyle = T.col; c.fillText(s, sx, sy); }
  }
  c.globalAlpha = 1;
}

// Klon bayangan (ult Wanara): salinan model pemilik, tembus pandang keemasan, beranimasi seperti hero.
const cloneViews = new Map();
function makeCloneView(c) {
  const g = new THREE.Group(), ext = c.variant === 3 ? makeChar('heroes', c.hid, '#ffcf6b') : null, m = ext || heroModel(c.hid, c.variant || 0);
  m.traverse(o => { if (!o.isMesh) return; o.material = [].concat(o.material).map(mt => { const k = ext ? mt : mt.clone(); k.transparent = true; k.opacity = 0.72; k.depthWrite = true; if (k.emissive) { k.emissive.set('#ffb640'); k.emissiveIntensity = 0.45; } if (k.color) k.color.lerp(new THREE.Color('#ffe2a0'), 0.35); return k; }); if (o.material.length === 1) o.material = o.material[0]; o.castShadow = false; });
  g.add(m); g.add(blob(1.4)); g.userData = { model: m, ext: ext && ext.userData.ext };
  W.scene.add(g); return g;
}
function syncClones(dt) {
  const t = G.t, live = new Set();
  for (const c of G.clones || []) {
    live.add(c); let v = cloneViews.get(c); if (!v) { v = makeCloneView(c); cloneViews.set(c, v); }
    const m = v.userData.model, X = v.userData.ext, age = t - c.born, left = c.until - t;
    v.visible = visibleTo(c.src, 0); v.position.set(c.x, 0, c.z);
    const k = Math.min(1, age / 0.25, Math.max(0, left) / 0.3); v.scale.setScalar(0.6 + 0.4 * k);
    let da = c.face - m.rotation.y; while (da > Math.PI) da -= 2 * Math.PI; while (da < -Math.PI) da += 2 * Math.PI; m.rotation.y += da * Math.min(1, dt * 14);
    const atk = t - c.animAtk < 0.35 ? (t - c.animAtk) / 0.35 : 0, cast = t - c.animCast < 0.55 ? (t - c.animCast) / 0.55 : 0;
    const st = { t: t + c.side, move: c.moving, atk, atkT: c.animAtk, cast, castI: c.castI, turn: Math.max(-1, Math.min(1, da * 3)) };
    if (X && X.rig) animRig(X.rig, c.hid, st, dt); else if (!X) animHero(c.hid, m, { ...st, combo: Math.floor(c.animAtk * 7) }, dt);
    if (X) for (const mt of X.mats) mt.opacity = 0.72 * k; else m.traverse(o => { if (o.isMesh) for (const mt of [].concat(o.material)) mt.opacity = 0.72 * k; });
  }
  for (const [c, v] of cloneViews) if (!live.has(c)) { W.scene.remove(v); cloneViews.delete(c); }
}
