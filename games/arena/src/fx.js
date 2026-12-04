// Efek visual: partikel, cincin, tebasan, proyektil, teks melayang, banner.
import { S as SET } from './settings.js';
import * as THREE from 'three';
import { W } from './world.js';
import { glowTexture, ringTexture, runeTexture, streakTexture, crackTexture } from './textures.js';

export const TEXTS = [];
let scene, P, glowTex, ringTex, runeTex, streakTex, crackTex;
const LIGHTS = []; // 2 lampu tetap: jumlah lampu tidak berubah, jadi shader tidak dikompilasi ulang (tidak ada patah-patah)
const FXL = []; // efek mesh aktif {obj, t, dur, fn}
const N = 2600;
const pa = { x: new Float32Array(N), y: new Float32Array(N), z: new Float32Array(N), vx: new Float32Array(N), vy: new Float32Array(N), vz: new Float32Array(N), life: new Float32Array(N), max: new Float32Array(N), s: new Float32Array(N), g: new Float32Array(N), drag: new Float32Array(N) };
let pPos, pCol, pSize, pAlpha, pHead = 0;
export let fxScale = 1;
export function setFxScale(v) { fxScale = v; }
let lightK = 1; export function setLightK(v) { lightK = v; }

export function initFx() {
  scene = W.scene; glowTex = glowTexture(); ringTex = ringTexture(); runeTex = runeTexture(); streakTex = streakTexture(); crackTex = crackTexture();
  for (let i = 0; i < 2; i++) { const L = new THREE.PointLight('#ffffff', 0, 16, 1.4); L.position.set(0, -50, 0); scene.add(L); LIGHTS.push({ L, t: 9, dur: 1, I: 0 }); }
  const g = new THREE.BufferGeometry();
  pPos = new Float32Array(N * 3); pCol = new Float32Array(N * 3); pSize = new Float32Array(N); pAlpha = new Float32Array(N);
  g.setAttribute('position', new THREE.BufferAttribute(pPos, 3)); g.setAttribute('color', new THREE.BufferAttribute(pCol, 3));
  g.setAttribute('size', new THREE.BufferAttribute(pSize, 1)); g.setAttribute('alpha', new THREE.BufferAttribute(pAlpha, 1));
  const m = new THREE.ShaderMaterial({
    transparent: true, depthWrite: false, blending: THREE.AdditiveBlending, uniforms: { map: { value: glowTex }, scale: { value: 400 } },
    vertexShader: `attribute float size; attribute float alpha; varying vec3 vC; varying float vA; void main(){ vC=color; vA=alpha; vec4 mv=modelViewMatrix*vec4(position,1.); gl_PointSize=size*400./-mv.z; gl_Position=projectionMatrix*mv; }`,
    fragmentShader: `uniform sampler2D map; varying vec3 vC; varying float vA; void main(){ vec4 t=texture2D(map,gl_PointCoord); gl_FragColor=vec4(vC*t.a*vA*2.4, 1.); }`,
    vertexColors: true,
  });
  P = new THREE.Points(g, m); P.frustumCulled = false; P.renderOrder = 20; scene.add(P);
}
const tmpC = new THREE.Color();
export function part(x, y, z, vx, vy, vz, life, size, col, grav = 0, drag = 0) {
  if (fxScale < 1 && Math.random() > fxScale) return;
  const i = pHead; pHead = (pHead + 1) % N;
  pa.x[i] = x; pa.y[i] = y; pa.z[i] = z; pa.vx[i] = vx; pa.vy[i] = vy; pa.vz[i] = vz; pa.life[i] = life; pa.max[i] = life; pa.s[i] = size; pa.g[i] = grav; pa.drag[i] = drag;
  tmpC.set(col); pCol[i * 3] = tmpC.r; pCol[i * 3 + 1] = tmpC.g; pCol[i * 3 + 2] = tmpC.b;
}
function burst(x, y, z, n, spd, life, size, col, grav = 0, up = 0) {
  if (fxScale > 1) n = Math.round(n * fxScale);
  for (let k = 0; k < n; k++) { const a = Math.random() * 6.283, e = (Math.random() - 0.3) * 1.2, s = spd * (0.4 + Math.random() * 0.6); part(x, y, z, Math.cos(a) * Math.cos(e) * s, Math.sin(e) * s + up, Math.sin(a) * Math.cos(e) * s, life * (0.6 + Math.random() * 0.6), size * (0.6 + Math.random() * 0.7), col, grav, 1.5); }
}
function addFx(obj, dur, fn, parent) { (parent || scene).add(obj); FXL.push({ obj, t: 0, dur, fn, parent: parent || scene }); return obj; }
// Pool material efek: dipakai ulang (bukan dibuat lalu dibuang) supaya tidak ada jeda kompilasi/alokasi saat war ramai.
const MPOOL = new Map();
function basicMat(col, op = 1, add = true, tex = null) {
  const key = (add ? 'a' : 'n') + (tex ? tex.uuid : '-'), L = MPOOL.get(key);
  let m = L && L.pop();
  if (!m) { m = new THREE.MeshBasicMaterial({ transparent: true, depthWrite: false, blending: add ? THREE.AdditiveBlending : THREE.NormalBlending, map: tex, side: THREE.DoubleSide, toneMapped: false }); m.userData.pool = key; }
  m._free = false; m.color.set(col).multiplyScalar(add ? 1.9 : 1); m.opacity = op; m.visible = true;
  return m;
}
function releaseMat(m) { const k = m.userData.pool; if (!k) { m.dispose(); return; } if (m._free) return; m._free = true; let L = MPOOL.get(k); if (!L) MPOOL.set(k, L = []); if (L.length < 64) L.push(m); else m.dispose(); }
const flatRing = new THREE.PlaneGeometry(2, 2).rotateX(-Math.PI / 2); flatRing.userData.shared = true;
export function ring(x, z, r0, r1, col, dur, y = 0.15, op = 0.9) {
  const m = new THREE.Mesh(flatRing, basicMat(col, op, true, ringTex)); m.position.set(x, y, z);
  addFx(m, dur, k => { const r = r0 + (r1 - r0) * (1 - Math.pow(1 - k, 3)); m.scale.set(r, 1, r); m.material.opacity = op * (1 - k); });
}
function flash(x, y, z, size, col, dur) {
  const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: glowTex, color: new THREE.Color(col).multiplyScalar(2.2), transparent: true, blending: THREE.AdditiveBlending, depthWrite: false, toneMapped: false }));
  s.position.set(x, y, z); addFx(s, dur, k => { const q = size * (0.6 + k * 0.8); s.scale.set(q, q, q); s.material.opacity = 1 - k; });
}
export function shake(k) { W.shake = Math.max(W.shake, k); }

// ---------- lapisan VFX imersif (murah: geometri dipakai bersama) ----------
const decalGeo = new THREE.PlaneGeometry(2, 2).rotateX(-Math.PI / 2); decalGeo.userData.shared = true;
const streakGeo = new THREE.PlaneGeometry(1, 1).rotateX(-Math.PI / 2).translate(0.5, 0, 0); streakGeo.userData.shared = true;
const pillarGeo = new THREE.CylinderGeometry(1, 1, 1, 20, 1, true).translate(0, 0.5, 0); pillarGeo.userData.shared = true;
const spikeGeo = new THREE.ConeGeometry(0.22, 1, 5).translate(0, 0.5, 0); spikeGeo.userData.shared = true;
const rockGeo = new THREE.IcosahedronGeometry(0.9, 0); rockGeo.userData.shared = true;
const shaftGeo = new THREE.CylinderGeometry(0.04, 0.04, 1.6, 4).rotateX(Math.PI / 2); shaftGeo.userData.shared = true;
// Kilatan cahaya dinamis yang menerangi tanah dan hero di sekitar ledakan.
export function lightFlash(x, z, col, I = 40, dur = 0.35, y = 2) {
  let l = LIGHTS[0]; for (const q of LIGHTS) if (q.dur - q.t < l.dur - l.t) l = q;
  l.L.position.set(x, y, z); l.L.color.set(col); l.I = I * lightK; l.t = 0; l.dur = dur * (lightK > 1 ? 1.2 : 1);
}
// Pola di tanah: lingkaran sihir, retakan, cincin api. Muncul, berputar, lalu pudar.
export function decal(x, z, r, col, dur, o = {}) {
  const tex = o.tex === 'crack' ? crackTex : o.tex === 'ring' ? ringTex : runeTex, op = o.op ?? 0.9, y = o.y ?? 0.13, spin = o.spin ?? 0.8, grow = o.grow ?? 0.25;
  const m = new THREE.Mesh(decalGeo, basicMat(col, 0, true, tex)); m.position.set(x, y, z); m.rotation.y = Math.random() * 6.28; m.renderOrder = 4;
  addFx(m, dur, (k, dt) => {
    const s = r * (1 - grow + grow * Math.min(1, k * 5)); m.scale.set(s, 1, s); m.rotation.y += spin * (dt || 0.016);
    m.material.opacity = op * (k < 0.12 ? k / 0.12 : k > 0.7 ? (1 - k) / 0.3 : 1);
    if (o.follow) m.position.set(o.follow.x, y, o.follow.z);
  });
  return m;
}
export function castCircle(u, col, dur = 0.6, r = 1.7) { decal(u.x, u.z, r, col, dur, { follow: u, spin: 2.2, op: 0.95 }); }
// Guratan memanjang di udara (jejak dash, panah).
export function streak(x, z, dx, dz, len, w, col, dur, y = 0.9) {
  const m = new THREE.Mesh(streakGeo, basicMat(col, 1, true, streakTex)); m.position.set(x, y, z); m.rotation.y = Math.atan2(-dz, dx); m.scale.set(len, 1, w);
  addFx(m, dur, k => { m.material.opacity = 1 - k; m.scale.z = w * (1 - k * 0.6); });
}
// Pilar cahaya (lompatan ultimate, bangkit).
export function pillar(x, z, r, h, col, dur) {
  const m = new THREE.Mesh(pillarGeo, basicMat(col, 0.5)); m.position.set(x, 0, z);
  addFx(m, dur, k => { m.scale.set(r * (1 - k * 0.5), h * (0.4 + k * 0.8), r * (1 - k * 0.5)); m.material.opacity = 0.5 * (1 - k); });
}

export function updateFx(dt) {
  spinChests();
  for (const l of LIGHTS) { if (l.t < l.dur) { l.t += dt; const k = Math.min(1, l.t / l.dur); l.L.intensity = l.I * (1 - k) * (1 - k); } else if (l.L.intensity) l.L.intensity = 0; }
  for (let i = FXL.length - 1; i >= 0; i--) {
    const f = FXL[i]; f.t += dt; const k = Math.min(1, f.t / f.dur);
    if (f.fn) f.fn(k, dt);
    if (k >= 1) { f.parent.remove(f.obj); f.obj.traverse?.(o => { if (o.material && o.material.dispose) [].concat(o.material).forEach(releaseMat); if (o.geometry && !o.geometry.userData.shared) o.geometry.dispose(); }); FXL.splice(i, 1); }
  }
  for (let i = 0; i < N; i++) {
    if (pa.life[i] <= 0) { if (pAlpha[i] !== 0) { pAlpha[i] = 0; } continue; }
    pa.life[i] -= dt; const d = Math.max(0, 1 - pa.drag[i] * dt);
    pa.vx[i] *= d; pa.vz[i] *= d; pa.vy[i] = pa.vy[i] * d - pa.g[i] * dt;
    pa.x[i] += pa.vx[i] * dt; pa.y[i] += pa.vy[i] * dt; pa.z[i] += pa.vz[i] * dt;
    const k = pa.life[i] / pa.max[i];
    pPos[i * 3] = pa.x[i]; pPos[i * 3 + 1] = pa.y[i]; pPos[i * 3 + 2] = pa.z[i];
    pSize[i] = pa.s[i] * (0.4 + 0.6 * k); pAlpha[i] = Math.min(1, k * 1.8);
  }
  const g = P.geometry; g.attributes.position.needsUpdate = true; g.attributes.size.needsUpdate = true; g.attributes.alpha.needsUpdate = true; g.attributes.color.needsUpdate = true;
  for (let i = TEXTS.length - 1; i >= 0; i--) { TEXTS[i].t += dt; if (TEXTS[i].t > TEXTS[i].dur) TEXTS.splice(i, 1); }
}

// ---------- teks melayang (digambar di overlay) ----------
// Angka damage: ditumpuk ke atas per target supaya tidak saling menimpa (seperti ML).
export function dmgNum(u, v, col, big, o = {}) {
  if (SET.dmgNums === 'mati') return;
  let n = 0; for (const T of TEXTS) if (T.kind === 'dmg' && T.uid === u.id && T.t < 0.3) n++;
  const side = (n % 2 ? 1 : -1) * Math.min(n, 3) * 0.28;
  TEXTS.push({ uid: u.id, x: u.x + side + (Math.random() - 0.5) * 0.25, y: 2.6 + (u.kind === 'tower' ? 3 : 0) + n * 0.42, z: u.z, s: typeof v === 'number' ? String(v) : v, col, big, crit: !!o.crit, dim: !!o.dim, t: 0, dur: o.crit ? 1.1 : big ? 1.0 : 0.8, kind: 'dmg' });
}
export function floatText(u, s, col, dur = 1) { TEXTS.push({ x: u.x, y: 3.4, z: u.z, s, col, t: 0, dur, kind: 'msg' }); }
export function statusText(u, s, col = '#ffffff') { TEXTS.push({ x: u.x, y: 3.1, z: u.z, s, col, t: 0, dur: 0.9, kind: 'status' }); }
export function goldText(u, g) { TEXTS.push({ x: u.x, y: 3.0, z: u.z, s: '+' + Math.round(g), col: '#ffd34a', t: 0, dur: 1.1, kind: 'gold' }); }

// ---------- banner tengah layar ----------
let bannerEl, bannerT;
export function banner(text, col = '#fff') {
  if (!bannerEl) { bannerEl = document.createElement('div'); bannerEl.className = 'banner'; document.body.appendChild(bannerEl); }
  bannerEl.textContent = text; bannerEl.style.color = col; bannerEl.classList.remove('on'); void bannerEl.offsetWidth; bannerEl.classList.add('on');
  clearTimeout(bannerT); bannerT = setTimeout(() => bannerEl.classList.remove('on'), 2200);
}

// ---------- serangan dasar ----------
const arcGeo = (r0, r1, a) => new THREE.RingGeometry(r0, r1, 20, 1, -a / 2, a).rotateX(-Math.PI / 2);
const slashGeo = arcGeo(0.9, 2.3, Math.PI * 0.95); slashGeo.userData.shared = true;
export function slash(u, t, col, big) {
  const m = new THREE.Mesh(slashGeo, basicMat(col, 0.95)), sz = big ? 1.55 : 1;
  m.position.set(u.x, 1.1, u.z); m.rotation.y = u.face - Math.PI / 2; m.rotation.z = u.combo === 2 ? 0.45 : u.combo === 3 ? 0 : -0.45;
  if (big) { decal(t.x, t.z, 1.6, col, 0.5, { tex: 'crack', spin: 0, op: 0.8 }); lightFlash(t.x, t.z, col, 18, 0.25); }
  addFx(m, big ? 0.3 : 0.2, k => { m.material.opacity = 0.95 * (1 - k); m.scale.setScalar((0.8 + k * 0.35) * sz); m.rotation.y = u.face - Math.PI / 2 + (k - 0.5) * (big ? 1.6 : 0.9); });
  hitSpark(t, col);
  if (big) { ring(t.x, t.z, 0.4, 2.4, col, 0.3); burst(t.x, 1.2, t.z, 14, 9, 0.35, 0.6, '#fff3c0', 8); }
}
export function hitSpark(t, col = '#fff') {
  const y = t.kind === 'tower' ? 3 : 1.2;
  burst(t.x, y, t.z, 8, 7, 0.28, 0.5, col, 6); flash(t.x, y, t.z, 1.6, col, 0.12);
}
const projGeo = new THREE.SphereGeometry(0.22, 8, 6); projGeo.userData.shared = true;
export function projView(kind, team) {
  const col = kind === 'tower' ? (team ? '#ff6a6a' : '#6ac8ff') : kind === 'nyala' ? '#c79bff' : kind === 'sentra' ? '#bffff2' : team ? '#ffb0a0' : '#a8e6ff';
  const g = new THREE.Group();
  const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: glowTex, color: col, blending: THREE.AdditiveBlending, depthWrite: false, toneMapped: false }));
  const sz = kind === 'tower' ? 1.0 : kind === 'minion' ? 0.6 : 0.9; s.scale.set(sz, sz, sz); g.add(s);
  if (kind === 'sentra') { const a = new THREE.Mesh(new THREE.CylinderGeometry(0.03, 0.03, 1.1, 4).rotateX(Math.PI / 2), basicMat('#e9fff8', 1, false)); g.add(a); g.userData.arrow = a; }
  else { const c = new THREE.Mesh(projGeo, basicMat('#ffffff', 1, false)); c.scale.setScalar(kind === 'tower' ? 1.2 : 0.6); g.add(c); }
  g.userData.col = col; scene.add(g); return g;
}
export function moveProj(p) {
  const v = p.view; if (!v) return; v.position.set(p.x, p.y, p.z);
  if (p.tgt) v.lookAt(p.tgt.x, p.y, p.tgt.z);
  part(p.x, p.y, p.z, 0, 0, 0, 0.18, p.kind === 'tower' ? 0.9 : 0.4, v.userData.col);
}
export function removeProj(p) { if (p.view) scene.remove(p.view); p.view = null; }
export function impact(t, kind, team) { const col = kind === 'tower' ? (team ? '#ff6a6a' : '#6ac8ff') : kind === 'nyala' ? '#c79bff' : kind === 'sentra' ? '#bffff2' : '#ffffff'; hitSpark(t, col); if (kind === 'tower') ring(t.x, t.z, 0.4, 1.4, col, 0.25, 0.15, 0.5); }

// ---------- skill ----------
export function boltView(team, col) {
  const g = new THREE.Group();
  const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: glowTex, color: col, blending: THREE.AdditiveBlending, depthWrite: false, toneMapped: false })); s.scale.set(2.2, 2.2, 2.2); g.add(s);
  const c = new THREE.Mesh(new THREE.IcosahedronGeometry(0.38, 1), basicMat('#ffffff', 1, false)); g.add(c);
  g.userData = { col, core: c }; g.position.y = 1.3; scene.add(g); return g;
}
export function arrowView(team) {
  const g = new THREE.Group();
  const shaft = new THREE.Mesh(new THREE.CylinderGeometry(0.06, 0.06, 2.4, 5).rotateX(Math.PI / 2), basicMat('#e9fff8', 1, false)); g.add(shaft);
  const head = new THREE.Mesh(new THREE.ConeGeometry(0.2, 0.6, 4).rotateX(Math.PI / 2), basicMat('#9ffff0', 1, false)); head.position.z = 1.4; g.add(head);
  const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: glowTex, color: '#3dffd8', blending: THREE.AdditiveBlending, depthWrite: false, toneMapped: false })); s.scale.set(2, 2, 2); g.add(s);
  g.userData = { col: '#5dffe0' }; g.position.y = 1.3; scene.add(g); return g;
}
export function moveObj(o) {
  const v = o.view; if (!v) return;
  v.position.set(o.x, 1.3, o.z); v.rotation.y = Math.atan2(o.dx, o.dz);
  if (v.userData.core) v.userData.core.rotation.x += 0.3;
  for (let k = 0; k < 3; k++) part(o.x - o.dx * k * 0.3 + (Math.random() - 0.5) * 0.3, 1.3 + (Math.random() - 0.5) * 0.3, o.z - o.dz * k * 0.3 + (Math.random() - 0.5) * 0.3, -o.dx * 2, 0.5, -o.dz * 2, 0.35, 0.7, v.userData.col);
}
export function removeObj(o) { if (o.view) scene.remove(o.view); if (o.pre) o.pre.done = true; }
export function dashStart(u, col, dx, dz, len) {
  ring(u.x, u.z, 0.5, 2.2, col, 0.3); burst(u.x, 0.5, u.z, 14, 6, 0.4, 0.7, '#e8e0d0', 2, 1);
  if (dx !== undefined) { streak(u.x, u.z, dx, dz, len, 1.6, col, 0.35, 1.0); streak(u.x, u.z, dx, dz, len, 0.5, '#ffffff', 0.25, 1.0); }
  lightFlash(u.x, u.z, col, 14, 0.3);
}
const TRAIL = { arka: '#ff9a3a', kelam: '#8a4dff', bayu: '#7dff9a', sekar: '#ff7aa8', rangga: '#ffd36b' };
export function dashTrail(u) { const c = TRAIL[u.hid] || '#7fffe6'; for (let k = 0; k < 4; k++) part(u.x + (Math.random() - 0.5) * 0.6, 0.6 + Math.random() * 1.4, u.z + (Math.random() - 0.5) * 0.6, 0, 0.6, 0, 0.35, 0.9, c); }
export function slashEnd(u) {
  const m = new THREE.Mesh(arcGeo(1.2, 3.2, Math.PI * 1.2), basicMat('#ffb347', 1)); m.position.set(u.x, 1.0, u.z); m.rotation.y = u.face - Math.PI / 2;
  addFx(m, 0.28, k => { m.material.opacity = 1 - k; m.scale.setScalar(0.8 + k * 0.4); });
  burst(u.x, 1, u.z, 16, 7, 0.4, 0.7, '#ffd36b', 4); lightFlash(u.x, u.z, '#ff9a3a', 22, 0.3);
}
export function spin(u, rad, col) {
  ring(u.x, u.z, 0.6, rad, col, 0.4); ring(u.x, u.z, 0.3, rad * 0.8, '#fff3c0', 0.3);
  decal(u.x, u.z, rad, '#ff7a1a', 0.7, { tex: 'ring', spin: 9, follow: u, op: 1 }); lightFlash(u.x, u.z, '#ff8a2a', 26, 0.5);
  const m = new THREE.Mesh(arcGeo(rad * 0.45, rad, Math.PI * 1.6), basicMat(col, 0.9)); m.position.set(u.x, 0.9, u.z);
  addFx(m, 0.45, k => { m.rotation.y = -k * Math.PI * 3; m.material.opacity = 0.9 * (1 - k); m.position.set(u.x, 0.9, u.z); });
  for (let k = 0; k < 30; k++) { const a = k / 30 * 6.28; part(u.x + Math.cos(a) * rad * 0.7, 0.8, u.z + Math.sin(a) * rad * 0.7, -Math.sin(a) * 6, 2 + Math.random() * 2, Math.cos(a) * 6, 0.5, 0.9, k % 2 ? col : '#ffe27a', 3, 2); }
}
export function slam(x, z, rad, col) {
  ring(x, z, 0.5, rad * 1.25, '#fff2d0', 0.45, 0.2, 1); ring(x, z, 0.5, rad, col, 0.6, 0.18, 1);
  flash(x, 1, z, rad * 1.8, col, 0.25);
  // retakan tanah bercahaya + kilatan
  decal(x, z, rad * 1.15, '#ff9a3a', 1.6, { tex: 'crack', spin: 0, grow: 0.05, op: 1 });
  decal(x, z, rad * 1.3, '#ffd36b', 0.5, { tex: 'ring', spin: 0, grow: 0.6, op: 0.9 });
  lightFlash(x, z, '#ffb347', 60, 0.55, 2.5); pillar(x, z, rad * 0.5, 7, '#ffd36b', 0.4);
  for (let k = 0; k < 40; k++) { const a = Math.random() * 6.28, s = 3 + Math.random() * 8; part(x, 0.4, z, Math.cos(a) * s, 4 + Math.random() * 6, Math.sin(a) * s, 0.7, 1.1, k % 3 ? '#ffb347' : '#fff3c0', 14, 1); }
  for (let k = 0; k < 16; k++) { const a = Math.random() * 6.28; part(x + Math.cos(a) * rad * 0.5, 0.3, z + Math.sin(a) * rad * 0.5, Math.cos(a) * 3, 1.5, Math.sin(a) * 3, 0.9, 1.6, '#8a7a60', 0, 2); }
}
export function explode(x, z, rad, col, big) {
  flash(x, 1.2, z, rad * (big ? 2.6 : 2), col, big ? 0.35 : 0.22); flash(x, 1.2, z, rad * 1.1, '#ffffff', 0.12);
  lightFlash(x, z, col, big ? 55 : 30, big ? 0.5 : 0.35); if (big) decal(x, z, rad * 1.1, '#ff5a1a', 1.8, { tex: 'crack', spin: 0, grow: 0.1, op: 0.9 });
  ring(x, z, 0.4, rad * 1.1, col, 0.4, 0.2, 1);
  burst(x, 1.0, z, big ? 50 : 22, big ? 11 : 7, big ? 0.8 : 0.5, big ? 1.3 : 0.9, col, big ? 8 : 3, big ? 4 : 1);
  if (big) burst(x, 0.6, z, 18, 4, 1.2, 2, '#5a4a40', -0.5, 1);
}
export function frost(x, z, rad) {
  ring(x, z, 0.4, rad, '#9ff3ff', 0.5, 0.2, 1);
  const g = new THREE.Group();
  for (let k = 0; k < 14; k++) { const a = Math.random() * 6.28, d = Math.sqrt(Math.random()) * rad * 0.9, h = 0.8 + Math.random() * 1.4; const c = new THREE.Mesh(spikeGeo, basicMat(k % 2 ? '#bff6ff' : '#7fd8ff', 0.9, false)); c.scale.set(1, h, 1); c.position.set(Math.cos(a) * d, 0, Math.sin(a) * d); c.rotation.set((Math.random() - 0.5) * 0.6, 0, (Math.random() - 0.5) * 0.6); g.add(c); }
  g.position.set(x, 0, z); addFx(g, 0.9, k => { const s = k < 0.15 ? k / 0.15 : 1; g.scale.set(1, s, 1); g.children.forEach(c => c.material.opacity = 0.9 * (1 - Math.max(0, k - 0.5) * 2)); });
  burst(x, 0.8, z, 26, 6, 0.6, 0.8, '#bff6ff', 2, 2);
  lightFlash(x, z, '#7fe8ff', 34, 0.5); decal(x, z, rad, '#bff6ff', 1.2, { tex: 'ring', spin: 0, grow: 0.5, op: 0.8 });
}
export function meteorFall(x, z, delay) {
  const g = new THREE.Group(), ctl = { done: false };
  const rock = new THREE.Mesh(rockGeo, basicMat('#ffcf7a', 1, false)); g.add(rock);
  const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: glowTex, color: '#ff7b2e', blending: THREE.AdditiveBlending, depthWrite: false, toneMapped: false })); s.scale.set(4, 4, 4); g.add(s);
  const fall = Math.min(0.55, delay);
  addFx(g, delay, (k) => {
    const tt = k * delay, fk = Math.max(0, (tt - (delay - fall)) / fall);
    g.visible = tt > delay - fall;
    g.position.set(x - 7 * (1 - fk), 0.6 + 16 * (1 - fk), z + 5 * (1 - fk)); rock.rotation.x += 0.2;
    if (g.visible) for (let q = 0; q < 3; q++) part(g.position.x, g.position.y, g.position.z, (Math.random() - 0.5) * 2, 1, (Math.random() - 0.5) * 2, 0.4, 1.4, q ? '#ff7b2e' : '#ffd36b');
  });
  return ctl;
}
export function volley(u, base, ang, range) {
  for (let k = 0; k < 7; k++) {
    const a = base + (Math.random() - 0.5) * ang, sp = 30 + Math.random() * 8;
    const m = new THREE.Mesh(shaftGeo, basicMat('#bffff2', 1));
    const x0 = u.x, z0 = u.z, delay = Math.random() * 0.1;
    m.rotation.y = a; addFx(m, range / sp + delay, (kk, dt) => { const tt = kk * (range / sp + delay) - delay; m.visible = tt > 0; const d = Math.max(0, tt) * sp; m.position.set(x0 + Math.sin(a) * d, 1.2, z0 + Math.cos(a) * d); if (m.visible && Math.random() < 0.6) part(m.position.x, 1.2, m.position.z, 0, 0.2, 0, 0.25, 0.5, '#5dffe0'); });
  }
  const m = new THREE.Mesh(arcGeo(0.5, range, ang).rotateY(0), basicMat('#5dffe0', 0.25)); m.position.set(u.x, 0.15, u.z); m.rotation.y = base - Math.PI / 2;
  addFx(m, 0.25, k => m.material.opacity = 0.25 * (1 - k));
  lightFlash(u.x + Math.sin(base) * range * 0.5, u.z + Math.cos(base) * range * 0.5, '#5dffe0', 16, 0.25);
}
export function leapStart(u, tx, tz, rad, dur) {
  pillar(u.x, u.z, 1.2, 9, '#ffd36b', 0.5); burst(u.x, 0.4, u.z, 24, 6, 0.6, 1, '#c8b89a', 1, 2);
  decal(tx, tz, rad * 1.05, '#ffb347', dur + 0.25, { spin: 1.5, op: 0.95 }); lightFlash(u.x, u.z, '#ffd36b', 30, 0.4);
}
// Telegraph area: biru untuk tim kita, merah untuk musuh. Lingkar dalam membesar sebagai timer.
export function telegraph(x, z, rad, dur, team, kind, o = {}) {
  const col = team === 0 ? '#59c3ff' : '#ff3340';
  const g = new THREE.Group(); g.position.set(x, 0.16, z);
  let shapeGeo;
  if (kind === 'cone') { shapeGeo = arcGeo(0, rad, o.ang); g.rotation.y = Math.atan2(o.dx, o.dz) - Math.PI / 2; }
  else shapeGeo = new THREE.CircleGeometry(rad, 40).rotateX(-Math.PI / 2);
  const fill = new THREE.Mesh(shapeGeo, basicMat(col, 0.22, false)); g.add(fill);
  const edge = new THREE.Mesh(kind === 'cone' ? arcGeo(rad - 0.12, rad, o.ang) : new THREE.RingGeometry(rad - 0.14, rad, 48).rotateX(-Math.PI / 2), basicMat(col, 0.9, false)); g.add(edge);
  const inner = new THREE.Mesh(shapeGeo, basicMat(col, 0.3, false)); g.add(inner);
  g.renderOrder = 6;
  addFx(g, dur, k => { inner.scale.setScalar(Math.max(0.01, k)); fill.material.opacity = 0.18 + 0.1 * Math.sin(k * 20); if (o.follow) g.position.set(o.follow.x, 0.16, o.follow.z); });
}

// ---------- status hero ----------
export function levelUp(u) {
  ring(u.x, u.z, 0.6, 2.4, '#ffd34a', 0.6); for (let k = 0; k < 24; k++) { const a = k / 24 * 6.28; part(u.x + Math.cos(a) * 1, 0.3, u.z + Math.sin(a) * 1, 0, 3 + Math.random() * 2, 0, 0.9, 0.7, '#ffe27a'); }
}
export function blink(u) { burst(u.x, 1.2, u.z, 22, 5, 0.45, 0.8, '#ffe27a', 0, 0.5); flash(u.x, 1.2, u.z, 3, '#fff3b0', 0.2); }
export function recallStart(u) {
  const col = u.recallCol || (u.team ? '#ff6a6a' : '#59c3ff');
  const g = new THREE.Group();
  const r = new THREE.Mesh(new THREE.RingGeometry(1.1, 1.35, 40).rotateX(-Math.PI / 2), basicMat(col, 0.9)); g.add(r);
  const col2 = new THREE.Mesh(new THREE.CylinderGeometry(1.1, 1.1, 3.5, 24, 1, true), basicMat(col, 0.18)); col2.position.y = 1.75; g.add(col2);
  g.position.set(u.x, 0.15, u.z);
  addFx(g, 6.2, (k) => { if (!(u.recallT > 0) && k < 0.97) { g.visible = false; return; } r.rotation.y += 0.05; col2.material.opacity = 0.12 + 0.08 * Math.sin(k * 40); if (Math.random() < 0.5) part(u.x + (Math.random() - 0.5) * 2, 0.2, u.z + (Math.random() - 0.5) * 2, 0, 3, 0, 0.7, 0.6, col); });
}
export function recallDone(u) { const col = u.recallCol || (u.team ? '#ff6a6a' : '#59c3ff'); ring(u.x, u.z, 0.5, 3, col, 0.5); burst(u.x, 1, u.z, 20, 4, 0.6, 0.8, col, -2); }
export function regen(u) {
  const ctl = { u };
  addFx(new THREE.Group(), 6, () => { if (!(u.regenT > 0) || u.dead) return; if (Math.random() < 0.35) part(u.x + (Math.random() - 0.5) * 1.2, 0.4, u.z + (Math.random() - 0.5) * 1.2, 0, 2, 0, 0.8, 0.6, '#5dff7a'); });
}
export function heroDeath(u) {
  const col = u.team ? '#ff5a66' : '#59c3ff'; burst(u.x, 1.2, u.z, 36, 6, 0.9, 1, col, 2, 2); ring(u.x, u.z, 0.5, 3, col, 0.6);
}
export function deathPuff(u) { burst(u.x, 0.8, u.z, 8, 3, 0.5, 0.8, u.kind === 'monster' ? '#d8c8a0' : u.team ? '#ff9aa0' : '#9fd0ff', 1, 1); }
export function structureDown(u) {
  const col = u.team ? '#ff5a66' : '#59c3ff', big = u.kind === 'crystal';
  for (let i = 0; i < (big ? 4 : 2); i++) setTimeout(() => { explode(u.x + (Math.random() - 0.5) * 2, u.z + (Math.random() - 0.5) * 2, big ? 6 : 4, i % 2 ? '#ffb347' : col, true); }, i * 160);
  burst(u.x, 4, u.z, big ? 80 : 40, 10, 1.4, 1.6, col, 8, 4); shake(big ? 2 : 1);
}
export function removeView(e) { if (e.view) { e.view.parent && e.view.parent.remove(e.view); e.view = null; } }

// Peti Soal (sungai): kotak emas berpendar + cincin.
export function chestView(x, z) {
  const g = new THREE.Group();
  const box = new THREE.Mesh(new THREE.BoxGeometry(1.1, 0.75, 0.8), new THREE.MeshStandardMaterial({ color: '#d99a2b', metalness: 0.6, roughness: 0.35, emissive: '#5a3a00', emissiveIntensity: 0.6 }));
  box.position.y = 0.45; g.add(box);
  const lid = new THREE.Mesh(new THREE.BoxGeometry(1.15, 0.22, 0.85), new THREE.MeshStandardMaterial({ color: '#ffd34a', metalness: 0.8, roughness: 0.25, emissive: '#7a5200', emissiveIntensity: 0.8 }));
  lid.position.y = 0.92; g.add(lid);
  const q = new THREE.Sprite(new THREE.SpriteMaterial({ map: glowTex, color: '#ffd34a', transparent: true, depthWrite: false, blending: THREE.AdditiveBlending }));
  q.scale.set(3.2, 3.2, 1); q.position.y = 0.9; g.add(q);
  g.position.set(x, 0, z); g.userData.t0 = performance.now(); scene.add(g); CHESTS.push(g); return g;
}
const CHESTS = [];
export function removeChest(g) { if (!g) return; scene.remove(g); const i = CHESTS.indexOf(g); if (i >= 0) CHESTS.splice(i, 1); }
export function spinChests() { const t = performance.now() / 1000; for (const g of CHESTS) { g.rotation.y = t * 0.8; g.children[2].material.opacity = 0.55 + 0.35 * Math.sin(t * 4); g.position.y = 0.1 + 0.08 * Math.sin(t * 2.5); } }

// Panaskan shader efek sekali di awal match (semua kombinasi material efek), supaya skill pertama tidak memicu jeda kompilasi.
let warmed = false;
export function warmFx() {
  if (warmed || !W.renderer) return; warmed = true;
  const g = new THREE.Group(), L = [];
  for (const tex of [null, glowTex, ringTex, runeTex, streakTex, crackTex]) for (const add of [true, false]) { const m = new THREE.Mesh(flatRing, basicMat('#ffffff', 0.01, add, tex)); m.position.set(0, -20, 0); g.add(m); L.push(m.material); }
  const sp = new THREE.Sprite(new THREE.SpriteMaterial({ map: glowTex, blending: THREE.AdditiveBlending, depthWrite: false, toneMapped: false })); sp.position.y = -20; g.add(sp);
  scene.add(g);
  try { W.renderer.compile(scene, W.camera); } catch (e) { /* abaikan */ }
  scene.remove(g); L.forEach(releaseMat);
}
// v0.13 kepulan sederhana (mobil taktis: asap, debu, percikan)
export function puff(x, y, z, col, n, spd, life) { burst(x, y, z, n, spd, life, 0.55, col, 0, 0.5); }
