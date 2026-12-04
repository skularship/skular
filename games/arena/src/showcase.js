// Panggung hero 3D di Home (seperti hero di lobi ML): satu scene kecil yang digambar oleh renderer game,
// jadi tidak ada konteks WebGL kedua. Hero idle di atas podium, bisa diputar dengan geser.
import * as THREE from 'three';
import { W } from './world.js';
import { heroModel, animHero } from './models.js';
import { makeChar } from './assets.js';
import { animRig } from './rig.js';
import { HEROES } from './config.js';

let sc, cam, stage, holder, model = null, ext = null, hid = null, t = 0, spin = 0.35, rotV = 0, ringA, ringB, motes, rimL, glow;
function gradientTex() {
  const c = document.createElement('canvas'); c.width = 4; c.height = 256; const g = c.getContext('2d');
  const gr = g.createLinearGradient(0, 0, 0, 256); gr.addColorStop(0, '#2a1f63'); gr.addColorStop(0.45, '#1a3a8a'); gr.addColorStop(0.75, '#14245a'); gr.addColorStop(1, '#070c22');
  g.fillStyle = gr; g.fillRect(0, 0, 4, 256); const tx = new THREE.CanvasTexture(c); tx.colorSpace = THREE.SRGBColorSpace; return tx;
}
function glowTex() {
  const c = document.createElement('canvas'); c.width = c.height = 128; const g = c.getContext('2d');
  const gr = g.createRadialGradient(64, 64, 0, 64, 64, 64); gr.addColorStop(0, 'rgba(255,255,255,1)'); gr.addColorStop(0.4, 'rgba(255,255,255,.35)'); gr.addColorStop(1, 'rgba(255,255,255,0)');
  g.fillStyle = gr; g.fillRect(0, 0, 128, 128); return new THREE.CanvasTexture(c);
}
export function initShowcase() {
  sc = new THREE.Scene(); sc.background = gradientTex();
  cam = new THREE.PerspectiveCamera(30, 1, 0.1, 60);
  sc.add(new THREE.HemisphereLight('#cfe0ff', '#2a2050', 1.6));
  const key = new THREE.DirectionalLight('#fff4e0', 2.4); key.position.set(2.5, 5, 4); sc.add(key);
  rimL = new THREE.DirectionalLight('#7fc8ff', 2.2); rimL.position.set(-3, 3, -4); sc.add(rimL);
  stage = new THREE.Group(); sc.add(stage);
  // cahaya lembut di belakang hero
  glow = new THREE.Sprite(new THREE.SpriteMaterial({ map: glowTex(), color: '#6fb6ff', transparent: true, opacity: 0.55, depthWrite: false }));
  glow.scale.set(6.5, 6.5, 1); glow.position.set(0, 1.6, -2.5); sc.add(glow);
  // podium
  const ped = new THREE.Mesh(new THREE.CylinderGeometry(1.35, 1.6, 0.34, 64), new THREE.MeshStandardMaterial({ color: '#1b2448', metalness: 0.6, roughness: 0.35 }));
  ped.position.y = -0.17; stage.add(ped);
  const rim = new THREE.Mesh(new THREE.TorusGeometry(1.36, 0.035, 8, 96), new THREE.MeshBasicMaterial({ color: '#ffd76a' })); rim.rotation.x = Math.PI / 2; rim.position.y = 0.005; stage.add(rim);
  ringA = new THREE.Mesh(new THREE.RingGeometry(1.75, 1.82, 96), new THREE.MeshBasicMaterial({ color: '#8fd0ff', transparent: true, opacity: 0.55, side: THREE.DoubleSide, depthWrite: false }));
  ringA.rotation.x = -Math.PI / 2; ringA.position.y = -0.3; stage.add(ringA);
  ringB = new THREE.Mesh(new THREE.RingGeometry(2.1, 2.13, 6, 1), new THREE.MeshBasicMaterial({ color: '#c9a6ff', transparent: true, opacity: 0.5, side: THREE.DoubleSide, depthWrite: false }));
  ringB.rotation.x = -Math.PI / 2; ringB.position.y = -0.3; stage.add(ringB);
  holder = new THREE.Group(); stage.add(holder);
  // debu cahaya melayang
  const n = 90, pos = new Float32Array(n * 3); for (let i = 0; i < n; i++) { pos[i * 3] = (Math.random() - 0.5) * 9; pos[i * 3 + 1] = Math.random() * 4.5 - 0.3; pos[i * 3 + 2] = (Math.random() - 0.5) * 5 - 1; }
  const g = new THREE.BufferGeometry(); g.setAttribute('position', new THREE.BufferAttribute(pos, 3));
  motes = new THREE.Points(g, new THREE.PointsMaterial({ color: '#bfe3ff', size: 0.05, transparent: true, opacity: 0.8, depthWrite: false })); sc.add(motes);
}
// Gaya hero di Home: tiap 7 detik memainkan satu aksi (combo 3 pukulan, skill, ult, putaran, lompat) lalu kembali diam.
const EMOTES = [
  { d: 1.25, f: k => { const i = Math.min(2, Math.floor(k * 3)), a = k * 3 - i; return { atk: Math.min(0.999, a), atkT: i, combo: i }; } },
  { d: 0.9, f: k => ({ cast: Math.min(0.999, k), castI: 0 }) },
  { d: 0.9, f: k => ({ cast: Math.min(0.999, k), castI: 1 }) },
  { d: 1.0, f: k => ({ cast: Math.min(0.999, k), castI: 2 }) },
  { d: 1.3, f: k => ({ cast: Math.min(0.999, k), castI: 3 }) },
  { d: 0.8, f: k => ({ spin: Math.min(0.999, k) }) },
];
let emT = 3, emCur = null, emK = 0, emLast = -1;
function emote(dt) {
  emT -= dt; const st = { t, move: false, atk: 0, cast: 0 };
  if (!emCur && emT <= 0) { let i; do { i = Math.floor(Math.random() * EMOTES.length); } while (i === emLast); emLast = i; emCur = EMOTES[i]; emK = 0; spin = 0; }
  if (emCur) { emK += dt / emCur.d; if (emK >= 1) { emCur = null; emT = 7; } else Object.assign(st, emCur.f(emK)); }
  return st;
}
let frame = 'home', camOX = 0.45;
export function setShowFrame(f) { frame = f; }
export function setShowHero(id, v = 0) {
  if (id + v === hid) return; emT = 2.5; emCur = null; hid = id + v;
  if (model) { holder.remove(model); model = null; ext = null; }
  const e = v === 3 ? makeChar('heroes', id, '#fff1dc') : null;
  model = e || heroModel(id, v % 3); ext = e ? e.userData.ext : null;
  if (ext && ext.anim) ext.anim.setBase('idle');
  holder.add(model); holder.rotation.y = 0.35;
  const col = new THREE.Color(HEROES[id].col || '#7fc8ff'); rimL.color.copy(col).lerp(new THREE.Color('#ffffff'), 0.25); glow.material.color.copy(col).lerp(new THREE.Color('#6fb6ff'), 0.5);
}
export function dragShow(dx) { rotV = dx * 0.012; holder.rotation.y += dx * 0.012; spin = 0; }
export function renderShowcase(dt) {
  if (!sc) return; t += dt;
  const r = W.renderer, w = innerWidth, h = innerHeight;
  if (cam.aspect !== w / h) { cam.aspect = w / h; cam.updateProjectionMatrix(); }
  // hero sedikit kiri dari tengah, seperti lobi ML
  const portrait = w / h < 1;
  // tegak: mundur sampai lebar pandang sekitar 4,2 unit
  const d = portrait ? 4.2 / (0.536 * cam.aspect) : 8.6;
  // v0.13 Ruang Persiapan: hero digeser ke panggung kiri (offset kamera halus)
  camOX += ((portrait ? 0 : frame === 'prep' ? 2.55 : 0.45) - camOX) * Math.min(1, dt * 6);
  cam.position.set(camOX, 1.7, d); cam.lookAt(camOX, portrait ? d * 0.1 : 1.25, 0);
  rotV *= Math.pow(0.04, dt); holder.rotation.y += rotV * dt * 30;
  spin = Math.min(0.35, spin + dt * 0.1); holder.rotation.y += spin * dt * 0.5;
  ringA.rotation.z += dt * 0.25; ringB.rotation.z -= dt * 0.12;
  glow.material.opacity = 0.45 + Math.sin(t * 1.3) * 0.1;
  const p = motes.geometry.attributes.position; for (let i = 0; i < p.count; i++) { let y = p.getY(i) + dt * 0.25; if (y > 4.3) y = -0.3; p.setY(i, y); } p.needsUpdate = true;
  if (model) { const st = window.__pose ? { t, ...window.__pose } : emote(dt); if (ext && ext.rig) animRig(ext.rig, hid, st, dt); else if (ext && ext.anim) ext.anim.update(dt); else animHero(hid, model, st, dt); }
  r.render(sc, cam);
}
