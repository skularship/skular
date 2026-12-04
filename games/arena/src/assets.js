// Aset 3D dari luar (Meshy + Mixamo): muat, samakan ukuran, material PBR + rim light, animasi.
// Kalau model tidak ada di public/models/manifest.json, pemanggil memakai model kode (cadangan).
import * as THREE from 'three';
import { FBXLoader } from 'three/addons/loaders/FBXLoader.js';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import * as SkeletonUtils from 'three/addons/utils/SkeletonUtils.js';
import { autoRig, bindRig } from './rig.js';

const BASE = 'models/';
const fbx = new FBXLoader(), gltf = new GLTFLoader(), texL = new THREE.TextureLoader();
const LIB = { heroes: {}, minions: {}, structures: {}, monsters: {} };
export const ASSETS = { ready: false, count: 0 };

// Tinggi target dalam unit dunia (hero ML kira-kira setinggi 1/3 tower).
const HEIGHT = { heroes: 2.55, minions: 1.55, tower: 7.4, crystal: 6.4, small: 1.6, buffA: 3.4, buffB: 3.4, turtle: 3.0, lord: 5.2 };

// ---------- material ----------
// Rim light: garis cahaya di tepi badan supaya hero menonjol dari tanah (seperti ML).
// tone: { k: kontras, b: geser terang } diterapkan pada warna tekstur di ruang perseptual (bukan sekadar menerangkan),
// supaya detail tekstur tetap terbaca: bagian gelap tidak tenggelam, bagian terang tidak pudar.
export function addRim(mat, color = '#ffffff', strength = 0.45, power = 2.6, tone = null) {
  mat.userData.rim = { value: new THREE.Color(color) };
  mat.userData.rimK = { value: strength };
  if (tone) mat.userData.tone = { value: new THREE.Vector3(tone.k ?? 1, tone.b ?? 0, tone.s ?? 1) };
  const T = mat.userData.tone;
  mat.onBeforeCompile = sh => {
    sh.uniforms.rimColor = mat.userData.rim; sh.uniforms.rimK = mat.userData.rimK; if (T) sh.uniforms.uTone = T;
    sh.fragmentShader = sh.fragmentShader
      .replace('#include <common>', '#include <common>\nuniform vec3 rimColor; uniform float rimK;' + (T ? ' uniform vec3 uTone;' : ''))
      .replace('#include <opaque_fragment>', `{ vec3 vd = normalize(vViewPosition); float rim = pow(1.0 - saturate(dot(normal, vd)), ${power.toFixed(2)}); outgoingLight += rimColor * rim * rimK; }\n#include <opaque_fragment>`);
    if (T) sh.fragmentShader = sh.fragmentShader.replace('#include <map_fragment>', `#include <map_fragment>
      { vec3 pc = pow(max(diffuseColor.rgb, vec3(0.0)), vec3(0.4545)); float l = dot(pc, vec3(0.2126, 0.7152, 0.0722));
        pc = mix(vec3(l), pc, uTone.z); pc = clamp((pc - 0.5) * uTone.x + 0.5 + uTone.y, 0.0, 1.0); diffuseColor.rgb = pow(pc, vec3(2.2)); }`);
  };
  mat.customProgramCacheKey = () => 'rim' + power.toFixed(2) + (T ? 't' : '');
  return mat;
}
// Ukur terang rata-rata dan sebaran tekstur, lalu pilih kontras/geser supaya tekstur terlalu gelap atau pucat jadi seimbang.
function autoTone(tex) {
  try {
    const img = tex && tex.image; if (!img) return null;
    const c = document.createElement('canvas'); c.width = c.height = 48; const x = c.getContext('2d'); x.drawImage(img, 0, 0, 48, 48);
    const d = x.getImageData(0, 0, 48, 48).data; let n = 0, m = 0, q = 0;
    for (let i = 0; i < d.length; i += 4) { if (d[i + 3] < 128) continue; const l = (0.2126 * d[i] + 0.7152 * d[i + 1] + 0.0722 * d[i + 2]) / 255; m += l; q += l * l; n++; }
    if (!n) return null; m /= n; const sd = Math.sqrt(Math.max(0, q / n - m * m));
    return { k: Math.max(1.08, Math.min(1.35, 0.24 / Math.max(0.05, sd))), b: Math.max(-0.1, Math.min(0.12, (0.44 - m) * 0.55)), s: 1.08, m, sd };
  } catch (e) { return null; }
}
// FBX memberi MeshPhong/Lambert. Ganti ke MeshStandard (PBR) tapi pertahankan tekstur.
function pbrify(m, tex) {
  const s = new THREE.MeshStandardMaterial({
    name: m.name, color: m.color ? m.color.clone() : new THREE.Color('#fff'), map: m.map || tex || null,
    normalMap: m.normalMap || null, emissiveMap: m.emissiveMap || null, emissive: m.emissive ? m.emissive.clone() : new THREE.Color(0),
    roughnessMap: m.roughnessMap || null, metalnessMap: m.metalnessMap || null, aoMap: m.aoMap || null,
    roughness: m.roughness !== undefined ? m.roughness : 0.62, metalness: m.metalness !== undefined ? Math.min(m.metalness, 0.6) : 0.08,
    transparent: !!m.transparent && m.opacity < 1, opacity: m.opacity ?? 1, alphaTest: m.alphaTest || 0, side: THREE.FrontSide,
  });
  if (s.map) { s.map.colorSpace = THREE.SRGBColorSpace; s.map.anisotropy = 8; if (!m.map && tex) s.color.set('#ffffff'); }
  if (s.emissiveMap) s.emissive.set('#ffffff');
  return s;
}
function prepMaterials(root, tex) {
  root.traverse(o => {
    if (!o.isMesh) return;
    o.castShadow = true; o.receiveShadow = true; o.frustumCulled = !o.isSkinnedMesh;
    o.material = Array.isArray(o.material) ? o.material.map(m => pbrify(m, tex)) : pbrify(o.material, tex);
  });
}
// ---------- ukuran dan pusat ----------
function normalize(obj, h) {
  obj.updateMatrixWorld(true);
  const box = new THREE.Box3().setFromObject(obj), size = box.getSize(new THREE.Vector3());
  const k = h / (size.y || 1); obj.scale.multiplyScalar(k);
  obj.updateMatrixWorld(true);
  const b2 = new THREE.Box3().setFromObject(obj), c = b2.getCenter(new THREE.Vector3());
  obj.position.x -= c.x; obj.position.z -= c.z; obj.position.y -= b2.min.y;
  const wrap = new THREE.Group(); wrap.add(obj); return wrap;
}
// Animasi Mixamo tanpa "In Place": buang gerak maju di tulang pinggul supaya hero tidak lari keluar dari posisinya.
function inPlace(clip) {
  for (const tr of clip.tracks) {
    if (!/hips\.position$/i.test(tr.name)) continue;
    const v = tr.values, x0 = v[0], z0 = v[2];
    for (let i = 0; i < v.length; i += 3) { v[i] = x0; v[i + 2] = z0; }
  }
  return clip;
}
const load = url => new Promise((res, rej) => {
  const L = /\.fbx$/i.test(url) ? fbx : gltf;
  L.load(BASE + url, r => res(r.scene ? Object.assign(r.scene, { animations: r.animations }) : r), undefined, rej);
});
const loadTex = url => new Promise(res => texL.load(BASE + url, t => { t.colorSpace = THREE.SRGBColorSpace; t.flipY = true; res(t); }, undefined, () => res(null)));

async function loadEntry(group, key, entry) {
  const tex = entry.texture ? await loadTex(entry.texture) : null;
  const obj = await load(entry.model);
  prepMaterials(obj, tex);
  const h = group === 'heroes' || group === 'minions' ? HEIGHT[group] : HEIGHT[key.replace(/[01]$/, '')] || 3;
  let wrap = normalize(obj, h), rig = null;
  const clips = {};
  for (const c of obj.animations || []) if (!clips.idle) clips.idle = inPlace(c);
  for (const [name, url] of Object.entries(entry.anims || {})) {
    try { const a = await load(url); const c = (a.animations || [])[0]; if (c) { c.name = name; clips[name] = inPlace(c); } } catch (e) { console.warn('[models] animasi gagal dimuat:', url); }
  }
  let skinned = !!obj.getObjectByProperty('isSkinnedMesh', true);
  // GLB statis tanpa animasi: buat kerangka sendiri supaya hero bisa bergerak (lari, serang, skill)
  if (group === 'heroes' && !skinned && !Object.keys(clips).length) {
    try { const R = autoRig(wrap, h, key); if (R) { wrap = R.wrap; rig = R.info; skinned = true; } } catch (e) { console.warn('[models] auto-rig gagal', key, e && e.message); }
  }
  let tone = null; if (group === 'heroes') wrap.traverse(o => { if (!tone && o.isMesh) tone = autoTone([].concat(o.material)[0].map); });
  LIB[group][key] = { wrap, clips, skinned, rig, tone };
}
// Dipanggil sekali saat boot. Tidak pernah melempar error: kegagalan berarti pakai cadangan.
export async function loadAssets() {
  let man;
  try { const r = await fetch(BASE + 'manifest.json', { cache: 'no-store' }); man = r.ok ? await r.json() : null; } catch (e) { man = null; }
  if (man) {
    const jobs = [];
    for (const group of Object.keys(LIB)) for (const [key, entry] of Object.entries(man[group] || {})) jobs.push(loadEntry(group, key, entry).then(() => ASSETS.count++).catch(err => console.warn('[models] gagal memuat', group, key, err && err.message)));
    await Promise.all(jobs);
  }
  ASSETS.ready = true;
  return ASSETS;
}
export const hasAsset = (group, key) => !!LIB[group][key];
export const assetTone = (group, key) => LIB[group][key] && LIB[group][key].tone;

// ---------- instance ----------
// Hero/minion: salinan dengan skeleton sendiri + animator. Material diklon supaya kilatan kena serang per unit.
export function makeChar(group, key, rimCol) {
  const A = LIB[group][key]; if (!A) return null;
  const root = A.skinned ? SkeletonUtils.clone(A.wrap) : A.wrap.clone(true);
  const mats = [];
  root.traverse(o => { if (!o.isMesh) return; o.material = Array.isArray(o.material) ? o.material.map(m => m.clone()) : o.material.clone(); for (const m of [].concat(o.material)) { addRim(m, rimCol, A.tone ? 0.26 : 0.5, A.tone ? 3.2 : 2.6, A.tone); mats.push(m); } });
  const anim = new Animator(root, A.clips);
  root.userData.ext = { anim, mats, rig: A.rig ? bindRig(root, A.rig) : null };
  return root;
}
export function makeStatic(group, key, rimCol) {
  const A = LIB[group][key]; if (!A) return null;
  const root = A.wrap.clone(true), mats = [];
  root.traverse(o => { if (!o.isMesh) return; o.material = [].concat(o.material).map(m => { const c = m.clone(); if (rimCol) addRim(c, rimCol, 0.3); mats.push(c); return c; }); if (o.material.length === 1) o.material = o.material[0]; });
  root.userData.ext = { mats, anim: Object.keys(A.clips).length ? new Animator(root, A.clips) : null };
  return root;
}

// ---------- animator ----------
// Satu animasi dasar (idle/run/recall/death) + satu animasi sekali main (serangan/skill) dengan crossfade.
export class Animator {
  constructor(root, clips) {
    this.mixer = new THREE.AnimationMixer(root); this.clips = clips; this.acts = {}; this.base = null; this.shot = null; this.shotEnd = 0; this.t = 0;
    for (const [n, c] of Object.entries(clips)) this.acts[n] = this.mixer.clipAction(c);
  }
  has(n) { return !!this.acts[n]; }
  pick(...names) { for (const n of names) if (this.acts[n]) return n; return null; }
  setBase(name, speed = 1) {
    name = this.pick(name, 'idle'); if (!name) return;
    const a = this.acts[name]; a.timeScale = speed;
    if (this.base === name) return;
    const prev = this.base && this.acts[this.base];
    a.reset().setLoop(name === 'death' ? THREE.LoopOnce : THREE.LoopRepeat, Infinity); a.clampWhenFinished = name === 'death'; a.enabled = true; a.setEffectiveWeight(1);
    if (!this.shot) { a.play(); if (prev) prev.crossFadeTo(a, name === 'death' ? 0.1 : 0.18, false); }
    else a.play().setEffectiveWeight(0);
    this.base = name;
  }
  // Main sekali, dipaksa selesai dalam `dur` detik (disinkronkan dengan windup serangan / durasi skill).
  play(names, dur, fade = 0.08) {
    const n = this.pick(...[].concat(names)); if (!n) return false;
    const a = this.acts[n], len = a.getClip().duration || 1;
    if (this.shot && this.shot !== n) this.acts[this.shot].fadeOut(fade);
    a.reset(); a.setLoop(THREE.LoopOnce, 1); a.clampWhenFinished = true; a.timeScale = dur ? len / dur : 1; a.setEffectiveWeight(1); a.fadeIn(fade).play();
    if (this.base) this.acts[this.base].fadeOut(fade);
    this.shot = n; this.shotEnd = this.t + (dur || len);
    return true;
  }
  update(dt) {
    this.t += dt;
    if (this.shot && this.t >= this.shotEnd) {
      const a = this.acts[this.shot]; a.fadeOut(0.15); this.shot = null;
      if (this.base) { const b = this.acts[this.base]; b.reset().setEffectiveWeight(1).fadeIn(0.15).play(); }
    }
    this.mixer.update(dt);
  }
}
