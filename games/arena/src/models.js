// Model 3D prosedural bergaya stylized. Semua desain orisinal.
import * as THREE from 'three';
import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';
import { RAMP, ni } from './world.js';
import { VARIANTS } from './config.js';
import { addRim, hasAsset, makeChar } from './assets.js';
import { animRig } from './rig.js';
import { glowTexture } from './textures.js';
// Halo cahaya: sprite aditif (pengganti bloom layar penuh yang mahal).
let GT; export function halo(col, size, op = 0.85) { GT = GT || glowTexture(); const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: GT, color: new THREE.Color(col), transparent: true, opacity: op, blending: THREE.AdditiveBlending, depthWrite: false })); s.scale.set(size, size, size); s.renderOrder = 5; return s; }

const C = h => { const c = new THREE.Color(h); return [c.r, c.g, c.b]; };
// Satu potong geometri dengan warna dan transformasi.
function P(geo, col, t = [0, 0, 0], r = [0, 0, 0], s = [1, 1, 1]) {
  const g = ni(geo); g.scale(...s); g.rotateX(r[0]); g.rotateY(r[1]); g.rotateZ(r[2]); g.translate(...t);
  const rgb = Array.isArray(col) ? col : C(col), n = g.attributes.position.count, a = new Float32Array(n * 3);
  for (let i = 0; i < n; i++) a.set(rgb, i * 3);
  g.setAttribute('color', new THREE.BufferAttribute(a, 3));
  if (!g.attributes.uv) g.setAttribute('uv', new THREE.BufferAttribute(new Float32Array(n * 2), 2));
  return g;
}
const merge = list => mergeGeometries(list);
const box = (w, h, d) => new THREE.BoxGeometry(w, h, d);
const cyl = (a, b, h, s = 16) => new THREE.CylinderGeometry(a, b, h, s);
const sph = (r, w = 20, h = 16) => new THREE.SphereGeometry(r, w, h);
const cone = (r, h, s = 8) => new THREE.ConeGeometry(r, h, s);
const ico = (r, d = 0) => new THREE.IcosahedronGeometry(r, d);
const oct = r => new THREE.OctahedronGeometry(r, 0);
const tor = (r, t, arc = Math.PI * 2, s = 28) => new THREE.TorusGeometry(r, t, 10, s, arc);

// Material PBR + rim light (pengganti toon). Nama lama dipertahankan supaya pemanggil tidak berubah.
export function toonMat(rough = 0.58, metal = 0.06) { return addRim(new THREE.MeshStandardMaterial({ vertexColors: true, roughness: rough, metalness: metal }), '#fff1dc', 0.3, 2.8, { k: 1.12, b: -0.02, s: 1.06 }); }
// Bagian menyala: warna HDR (> 1) supaya ditangkap bloom.
export function glowMat(k = 2.4) { return new THREE.MeshBasicMaterial({ vertexColors: true, color: new THREE.Color(k, k, k) }); }
const metalMat = () => new THREE.MeshStandardMaterial({ color: '#d8b25c', metalness: 0.9, roughness: 0.28 });
const paintMat = col => new THREE.MeshStandardMaterial({ color: col, metalness: 0.15, roughness: 0.42 });
const shadow = o => { o.traverse(m => { if (m.isMesh) { m.castShadow = true; m.receiveShadow = true; } }); return o; };
const shadeHex = (h, k) => { const c = new THREE.Color(h); c.offsetHSL(0, 0, k); return '#' + c.getHexString(); };

// Gabung semua mesh hero jadi 1-2 SkinnedMesh "kerangka kaku": tiap bagian (kaki, lengan, kepala, senjata) jadi tulang
// dengan bobot 1. Animasi tetap memutar grup yang sama, tapi GPU cukup 1-2 draw call per hero (dulu ~10, dua kali lipat dengan bayangan).
const SPH_H = new THREE.Sphere(new THREE.Vector3(0, 1.2, 0), 2.6);
function rigidSkin(root, parts) {
  root.updateMatrixWorld(true);
  const keep = new Set(); for (const v of Object.values(parts)) for (const o of [].concat(v)) if (o && o.isMesh) keep.add(o);
  const meshes = []; root.traverse(o => { if (o.isMesh && !o.isSkinnedMesh && !keep.has(o) && !Array.isArray(o.material)) meshes.push(o); });
  if (meshes.length < 2) return;
  const bones = [], bIdx = new Map(), groups = new Map();
  for (const m of meshes) {
    const b = m.parent; if (!bIdx.has(b)) { bIdx.set(b, bones.length); bones.push(b); }
    const g = m.geometry.clone().applyMatrix4(m.matrixWorld), n = g.attributes.position.count, bi = bIdx.get(b);
    const si = new Uint16Array(n * 4), sw = new Float32Array(n * 4); for (let i = 0; i < n; i++) { si[i * 4] = bi; sw[i * 4] = 1; }
    g.setAttribute('skinIndex', new THREE.BufferAttribute(si, 4)); g.setAttribute('skinWeight', new THREE.BufferAttribute(sw, 4));
    const key = m.material.uuid + '|' + Object.keys(g.attributes).sort().join(',') + (g.index ? '|i' : '');
    (groups.get(key) || groups.set(key, { mat: m.material, geos: [], src: [] }).get(key)).geos.push(g); groups.get(key).src.push(m);
  }
  const skel = new THREE.Skeleton(bones);
  for (const G0 of groups.values()) {
    const geo = G0.geos.length > 1 ? mergeGeometries(G0.geos) : G0.geos[0]; if (!geo) continue;
    for (const m of G0.src) m.parent.remove(m);
    const sk = new THREE.SkinnedMesh(geo, G0.mat); root.add(sk); sk.bind(skel, new THREE.Matrix4());
    sk.boundingSphere = SPH_H.clone(); sk.frustumCulled = true;
  }
}

// Struktur: gabung mesh diam (anak langsung root, bukan gem/ring yang berputar) per material.
function staticMerge(g, skip) {
  const by = new Map(); for (const m of [...g.children]) { if (!m.isMesh || skip.includes(m) || Array.isArray(m.material)) continue; m.updateMatrix(); const k = m.material.uuid + '|' + Object.keys(m.geometry.attributes).sort().join(',') + (m.geometry.index ? 'i' : ''); (by.get(k) || by.set(k, []).get(k)).push(m); }
  for (const L of by.values()) { if (L.length < 2) continue; const geo = mergeGeometries(L.map(m => m.geometry.clone().applyMatrix4(m.matrix))); if (!geo) continue; L.forEach(m => g.remove(m)); g.add(new THREE.Mesh(geo, L[0].material)); }
}

// ---------------- HERO ----------------
// Rig: root > body > (legL, legR, torso > (head, armL, armR > weapon), cape)
export function heroModel(id, variant = 0) {
  const V = VARIANTS[id][variant % 3], main = V.main, trim = V.trim, cloth = V.cloth;
  const dark = shadeHex(main, -0.18), skin = '#f2c9a5', mat = toonMat(), gm = glowMat();
  const root = new THREE.Group(), body = new THREE.Group(); root.add(body);
  const mk = (geos, glow) => new THREE.Mesh(merge(geos), glow ? gm : mat);
  const grp = (x, y, z) => { const g = new THREE.Group(); g.position.set(x, y, z); return g; };
  const hip = 0.95;
  const legL = grp(-0.17, hip, 0), legR = grp(0.17, hip, 0), torso = grp(0, hip, 0);
  body.add(legL, legR, torso);
  const head = grp(0, 0.95, 0), armL = grp(-0.42, 0.68, 0), armR = grp(0.42, 0.68, 0), weapon = grp(0, -0.62, 0.08);
  torso.add(head, armL, armR); armR.add(weapon);
  const cape = grp(0, 0.7, -0.22); torso.add(cape);
  const parts = { root, body, legL, legR, torso, head, armL, armR, weapon, cape, mat, glow: gm, extra: [] };

  if (id === 'arka') {
    for (const L of [legL, legR]) L.add(mk([P(cyl(0.15, 0.12, 0.55), cloth, [0, -0.3, 0]), P(box(0.26, 0.38, 0.32), main, [0, -0.78, 0.03]), P(box(0.28, 0.08, 0.36), trim, [0, -0.62, 0.03])]));
    torso.add(mk([
      P(cyl(0.3, 0.26, 0.3), cloth, [0, 0.12, 0]), P(cyl(0.34, 0.31, 0.08), trim, [0, 0.27, 0]),
      P(cyl(0.44, 0.32, 0.6, 12), main, [0, 0.58, 0]), P(box(0.36, 0.36, 0.08), trim, [0, 0.6, 0.31], [0.2, 0, 0]),
      P(sph(0.32, 10, 8), main, [-0.46, 0.84, 0], [0, 0, 0.4], [1.1, 0.75, 1]), P(sph(0.32, 10, 8), main, [0.46, 0.84, 0], [0, 0, -0.4], [1.1, 0.75, 1]),
      P(tor(0.28, 0.05), trim, [-0.46, 0.8, 0], [Math.PI / 2, 0, 0.4]), P(tor(0.28, 0.05), trim, [0.46, 0.8, 0], [Math.PI / 2, 0, -0.4]),
      P(cone(0.08, 0.36, 5), trim, [-0.62, 1.04, 0], [0, 0, 0.7]), P(cone(0.08, 0.36, 5), trim, [0.62, 1.04, 0], [0, 0, -0.7]),
    ]));
    head.add(mk([
      P(sph(0.3), skin, [0, 0.16, 0]), P(box(0.62, 0.08, 0.1), trim, [0, 0.27, 0.22]),
      ...[[-0.18, 0.5, -0.05, 0.4], [0, 0.56, -0.08, 0], [0.18, 0.5, -0.05, -0.4], [-0.1, 0.44, 0.15, 0.2], [0.12, 0.44, 0.15, -0.2], [0, 0.42, -0.25, 0]].map(([x, y, z, rz]) => P(cone(0.13, 0.42, 5), '#5a1e14', [x, y, z], [-0.25, 0, rz])),
      P(box(0.07, 0.05, 0.02), '#1b1b1b', [-0.1, 0.18, 0.28]), P(box(0.07, 0.05, 0.02), '#1b1b1b', [0.1, 0.18, 0.28]),
    ]));
    for (const [A, s] of [[armL, -1], [armR, 1]]) A.add(mk([P(cyl(0.1, 0.09, 0.42), skin, [0, -0.2, 0]), P(cyl(0.13, 0.12, 0.3), main, [0, -0.5, 0]), P(sph(0.11), dark, [0, -0.68, 0])]));
    weapon.add(mk([P(box(0.08, 0.32, 0.08), '#4a2e1a', [0, 0.05, 0]), P(box(0.46, 0.08, 0.14), trim, [0, -0.14, 0]), P(box(0.2, 1.55, 0.05), '#dfe7ef', [0, -0.95, 0]), P(cone(0.1, 0.28, 4), '#dfe7ef', [0, -1.86, 0], [Math.PI, 0, 0], [1, 1, 0.4])]));
    weapon.add(mk([P(box(0.06, 1.5, 0.07), main, [0.09, -0.95, 0]), P(box(0.06, 1.5, 0.07), main, [-0.09, -0.95, 0])], true));
    weapon.rotation.x = -1.2;
    cape.add(mk([P(box(0.8, 1.15, 0.04), cloth, [0, -0.55, 0]), P(box(0.82, 0.08, 0.06), trim, [0, -1.1, 0])]));
  } else if (id === 'nyala') {
    for (const L of [legL, legR]) L.add(mk([P(cyl(0.1, 0.09, 0.8), cloth, [0, -0.45, 0]), P(box(0.18, 0.12, 0.28), trim, [0, -0.88, 0.04])]));
    torso.add(mk([
      P(cyl(0.34, 0.66, 1.05, 14), cloth, [0, -0.32, 0]), P(tor(0.64, 0.05, Math.PI * 2, 24), trim, [0, -0.82, 0], [Math.PI / 2, 0, 0]),
      P(cyl(0.3, 0.26, 0.55, 12), main, [0, 0.45, 0]), P(cyl(0.36, 0.3, 0.12, 12), trim, [0, 0.72, 0]),
      P(box(0.1, 0.9, 0.04), trim, [0, -0.2, 0.42], [-0.32, 0, 0]),
      P(sph(0.18, 8, 6), main, [-0.34, 0.68, 0], [0, 0, 0], [1, 0.8, 1]), P(sph(0.18, 8, 6), main, [0.34, 0.68, 0], [0, 0, 0], [1, 0.8, 1]),
    ]));
    head.add(mk([
      P(sph(0.29), skin, [0, 0.14, 0]),
      P(sph(0.33, 12, 10), trim === '#ffffff' ? '#cfe8ff' : '#e6dcff', [0, 0.2, -0.08], [0, 0, 0], [1, 1.05, 1]),
      P(box(0.5, 0.9, 0.14), '#d9ccff', [0, -0.18, -0.24], [0.15, 0, 0]),
      P(box(0.07, 0.05, 0.02), '#2a1a4a', [-0.1, 0.16, 0.27]), P(box(0.07, 0.05, 0.02), '#2a1a4a', [0.1, 0.16, 0.27]),
    ]));
    head.add(mk([P(tor(0.3, 0.035, Math.PI * 1.4), trim, [0, 0.62, -0.02], [Math.PI / 2 - 0.3, 0, 0.9]), P(oct(0.09), trim, [0, 0.62, 0.3])], true));
    for (const [A] of [[armL], [armR]]) A.add(mk([P(cyl(0.08, 0.07, 0.42), main, [0, -0.2, 0]), P(cyl(0.13, 0.09, 0.28), cloth, [0, -0.5, 0]), P(sph(0.08), skin, [0, -0.66, 0])]));
    weapon.add(mk([P(cyl(0.04, 0.05, 2.0, 6), '#3b2a4a', [0, 0.25, 0]), P(tor(0.17, 0.035), trim, [0, 1.3, 0])]));
    const gem = mk([P(oct(0.17), trim, [0, 1.3, 0], [0, 0, 0], [1, 1.5, 1])], true); weapon.add(gem); parts.extra.push(gem); const hl = halo(trim, 1.1, 0.8); hl.position.y = 1.3; weapon.add(hl);
    weapon.rotation.x = 0.1; weapon.position.set(0, -0.62, 0.15);
    for (let i = 0; i < 2; i++) { const o = mk([P(sph(0.09, 8, 6), trim)], true); root.add(o); parts.extra.push(o); }
    cape.add(mk([P(box(0.66, 0.5, 0.04), main, [0, -0.25, 0])]));
  } else if (id === 'kelam') {
    // assassin berkerudung dengan dua belati, mata menyala
    for (const L of [legL, legR]) L.add(mk([P(cyl(0.11, 0.09, 0.62), cloth, [0, -0.32, 0]), P(box(0.2, 0.36, 0.28), main, [0, -0.76, 0.03]), P(box(0.22, 0.06, 0.32), trim, [0, -0.6, 0.03])]));
    torso.add(mk([
      P(cyl(0.26, 0.23, 0.3), cloth, [0, 0.1, 0]), P(cyl(0.36, 0.26, 0.62, 10), main, [0, 0.52, 0]),
      P(box(0.66, 0.1, 0.06), trim, [0, 0.4, 0.27], [0, 0, 0.55]), P(box(0.66, 0.1, 0.06), cloth, [0, 0.62, 0.27], [0, 0, -0.55]),
      P(sph(0.22, 8, 6), main, [-0.36, 0.8, 0], [0, 0, 0.3], [1.1, 0.7, 1]), P(sph(0.22, 8, 6), main, [0.36, 0.8, 0], [0, 0, -0.3], [1.1, 0.7, 1]),
    ]));
    head.add(mk([
      P(sph(0.28), skin, [0, 0.12, 0]), P(sph(0.35, 12, 10), main, [0, 0.2, -0.05], [0, 0, 0], [1, 1.1, 1.08]),
      P(cone(0.24, 0.5, 6), main, [0, 0.46, -0.22], [-0.9, 0, 0]), P(box(0.5, 0.2, 0.1), cloth, [0, 0.04, 0.27]),
    ]));
    head.add(mk([P(box(0.09, 0.04, 0.02), trim, [-0.1, 0.17, 0.33]), P(box(0.09, 0.04, 0.02), trim, [0.1, 0.17, 0.33])], true));
    for (const [A] of [[armL], [armR]]) A.add(mk([P(cyl(0.08, 0.07, 0.42), cloth, [0, -0.2, 0]), P(cyl(0.11, 0.1, 0.3), main, [0, -0.5, 0]), P(sph(0.08), skin, [0, -0.66, 0])]));
    const dag = () => [P(box(0.06, 0.18, 0.06), '#2a1a2a', [0, 0.02, 0]), P(box(0.22, 0.05, 0.08), trim, [0, -0.08, 0]), P(box(0.1, 0.7, 0.03), '#c9c2e0', [0, -0.45, 0]), P(cone(0.05, 0.16, 4), '#c9c2e0', [0, -0.88, 0], [Math.PI, 0, 0], [1, 1, 0.4])];
    weapon.add(mk(dag())); weapon.add(mk([P(box(0.03, 0.66, 0.035), trim, [0, -0.45, 0.02])], true)); weapon.rotation.x = -1.2;
    const offh = grp(0, -0.62, 0.08); armL.add(offh); offh.add(mk(dag())); offh.add(mk([P(box(0.03, 0.66, 0.035), trim, [0, -0.45, 0.02])], true)); offh.rotation.x = -1.4;
    cape.add(mk([0, 1, 2].map(i => P(box(0.18, 1.0 - i * 0.12, 0.03), cloth, [-0.24 + i * 0.24, -0.5 + i * 0.06, 0], [0, 0, (i - 1) * 0.12]))));
  } else if (id === 'bayu') {
    // assassin lincah: ikat kepala berekor, dua pedang pendek melengkung
    for (const L of [legL, legR]) L.add(mk([P(cyl(0.11, 0.09, 0.6), cloth, [0, -0.3, 0]), P(cyl(0.1, 0.11, 0.3), main, [0, -0.72, 0]), P(box(0.18, 0.1, 0.3), '#2a2a1a', [0, -0.9, 0.05])]));
    torso.add(mk([
      P(cyl(0.26, 0.24, 0.3), cloth, [0, 0.1, 0]), P(cyl(0.33, 0.26, 0.58, 10), main, [0, 0.5, 0]),
      P(tor(0.3, 0.05, Math.PI * 2, 16), trim, [0, 0.26, 0], [Math.PI / 2, 0, 0]), P(box(0.12, 0.6, 0.05), trim, [0, 0.5, 0.29], [0, 0, 0.6]),
      P(box(0.3, 0.12, 0.3), main, [-0.38, 0.8, 0], [0, 0, 0.4]), P(box(0.3, 0.12, 0.3), main, [0.38, 0.8, 0], [0, 0, -0.4]),
    ]));
    head.add(mk([
      P(sph(0.28), skin, [0, 0.12, 0]),
      ...[[-0.15, 0.42, -0.05, 0.6], [0, 0.48, -0.1, 0], [0.15, 0.42, -0.05, -0.6], [0, 0.4, -0.25, 0], [-0.2, 0.3, -0.18, 1], [0.2, 0.3, -0.18, -1]].map(([x, y, z, rz]) => P(cone(0.11, 0.38, 5), '#1a1a12', [x, y, z], [-0.5, 0, rz])),
      P(tor(0.29, 0.04, Math.PI * 2, 18), trim, [0, 0.22, 0], [Math.PI / 2 - 0.15, 0, 0]),
      P(box(0.07, 0.6, 0.02), trim, [-0.08, -0.05, -0.32], [0.5, 0, 0.2]), P(box(0.07, 0.55, 0.02), trim, [0.08, -0.05, -0.32], [0.5, 0, -0.2]),
      P(box(0.07, 0.05, 0.02), '#1b1b1b', [-0.1, 0.15, 0.27]), P(box(0.07, 0.05, 0.02), '#1b1b1b', [0.1, 0.15, 0.27]),
    ]));
    for (const [A] of [[armL], [armR]]) A.add(mk([P(cyl(0.08, 0.07, 0.42), skin, [0, -0.2, 0]), P(cyl(0.11, 0.1, 0.28), trim, [0, -0.5, 0]), P(sph(0.08), skin, [0, -0.66, 0])]));
    const sw = () => [P(box(0.06, 0.22, 0.06), '#3a2a1a', [0, 0.04, 0]), P(box(0.2, 0.05, 0.1), trim, [0, -0.08, 0]), P(box(0.1, 0.9, 0.03), '#e6f0e0', [0.03, -0.55, 0], [0, 0, 0.12])];
    weapon.add(mk(sw())); weapon.add(mk([P(box(0.03, 0.85, 0.035), main, [0.06, -0.55, 0.02], [0, 0, 0.12])], true)); weapon.rotation.x = -1.2;
    const offh = grp(0, -0.62, 0.08); armL.add(offh); offh.add(mk(sw())); offh.rotation.x = 0.6;
    cape.add(mk([P(box(0.5, 0.7, 0.03), cloth, [0, -0.32, 0])]));
  } else if (id === 'sekar') {
    // pendekar pedang: rok zirah, rambut kuncir panjang, pedang tipis bercahaya
    for (const L of [legL, legR]) L.add(mk([P(cyl(0.1, 0.085, 0.62), skin, [0, -0.32, 0]), P(cyl(0.1, 0.12, 0.36), main, [0, -0.74, 0]), P(box(0.18, 0.08, 0.28), trim, [0, -0.9, 0.04])]));
    torso.add(mk([
      P(cyl(0.28, 0.5, 0.45, 12), cloth, [0, 0.02, 0]), P(tor(0.48, 0.04, Math.PI * 2, 20), trim, [0, -0.18, 0], [Math.PI / 2, 0, 0]),
      P(cyl(0.3, 0.25, 0.55, 12), main, [0, 0.5, 0]), P(box(0.3, 0.3, 0.06), trim, [0, 0.56, 0.27], [0.15, 0, 0]),
      P(sph(0.22, 8, 6), trim, [-0.35, 0.78, 0], [0, 0, 0.3], [1.1, 0.6, 1]), P(sph(0.22, 8, 6), trim, [0.35, 0.78, 0], [0, 0, -0.3], [1.1, 0.6, 1]),
    ]));
    head.add(mk([
      P(sph(0.28), skin, [0, 0.13, 0]), P(sph(0.31, 12, 10), '#2a1420', [0, 0.2, -0.05], [0, 0, 0], [1, 1, 1.05]),
      P(cyl(0.08, 0.03, 0.9, 6), '#2a1420', [0, 0.0, -0.42], [0.35, 0, 0]), P(tor(0.08, 0.035, Math.PI * 2, 10), trim, [0, 0.36, -0.3], [0.4, 0, 0]),
      P(box(0.5, 0.06, 0.06), main, [0, 0.36, 0.18], [0.3, 0, 0]), P(oct(0.07), main, [0.18, 0.4, 0.2]),
      P(box(0.07, 0.05, 0.02), '#2a1020', [-0.1, 0.15, 0.27]), P(box(0.07, 0.05, 0.02), '#2a1020', [0.1, 0.15, 0.27]),
    ]));
    for (const [A] of [[armL], [armR]]) A.add(mk([P(cyl(0.075, 0.065, 0.42), skin, [0, -0.2, 0]), P(cyl(0.1, 0.09, 0.28), main, [0, -0.5, 0]), P(sph(0.075), skin, [0, -0.66, 0])]));
    weapon.add(mk([P(cyl(0.035, 0.035, 0.3, 6), '#2a1420', [0, 0.06, 0]), P(cyl(0.12, 0.12, 0.03, 10), trim, [0, -0.1, 0]), P(box(0.07, 1.6, 0.025), '#f4eef4', [0, -0.92, 0]), P(cone(0.035, 0.2, 4), '#f4eef4', [0, -1.82, 0], [Math.PI, 0, 0])]));
    weapon.add(mk([P(box(0.02, 1.5, 0.03), main, [0.035, -0.92, 0])], true)); weapon.rotation.x = -1.2;
    cape.add(mk([P(box(0.56, 0.9, 0.03), main, [0, -0.45, 0]), P(box(0.58, 0.06, 0.05), trim, [0, -0.9, 0])]));
  } else if (id === 'rangga') {
    // penembak: topi lebar, mantel panjang, senapan genggam
    for (const L of [legL, legR]) L.add(mk([P(cyl(0.11, 0.1, 0.6), cloth, [0, -0.3, 0]), P(cyl(0.11, 0.13, 0.36), '#3a2414', [0, -0.74, 0]), P(box(0.2, 0.1, 0.32), '#3a2414', [0, -0.9, 0.05])]));
    torso.add(mk([
      P(cyl(0.27, 0.25, 0.3), cloth, [0, 0.1, 0]), P(cyl(0.35, 0.28, 0.6, 12), main, [0, 0.52, 0]),
      P(box(0.08, 0.55, 0.02), trim, [-0.1, 0.5, 0.33]), P(box(0.08, 0.55, 0.02), trim, [0.1, 0.5, 0.33]),
      P(box(0.7, 0.08, 0.4), '#3a2414', [0, 0.24, 0], [0, 0, 0.12]), P(box(0.12, 0.2, 0.14), '#3a2414', [0.3, 0.14, 0.1]),
      P(sph(0.2, 8, 6), main, [-0.36, 0.8, 0], [0, 0, 0.3], [1.1, 0.7, 1]), P(sph(0.2, 8, 6), main, [0.36, 0.8, 0], [0, 0, -0.3], [1.1, 0.7, 1]),
    ]));
    head.add(mk([
      P(sph(0.28), skin, [0, 0.12, 0]), P(cyl(0.58, 0.58, 0.05, 20), '#3a2414', [0, 0.32, 0]), P(cyl(0.26, 0.3, 0.3, 14), '#3a2414', [0, 0.48, 0]),
      P(cyl(0.305, 0.305, 0.06, 14), trim, [0, 0.38, 0]), P(box(0.5, 0.1, 0.06), cloth, [0, 0.0, 0.25]),
      P(box(0.07, 0.05, 0.02), '#1b1b1b', [-0.1, 0.15, 0.27]), P(box(0.07, 0.05, 0.02), '#1b1b1b', [0.1, 0.15, 0.27]),
    ]));
    for (const [A] of [[armL], [armR]]) A.add(mk([P(cyl(0.08, 0.07, 0.42), main, [0, -0.2, 0]), P(cyl(0.11, 0.1, 0.28), cloth, [0, -0.5, 0]), P(sph(0.08), skin, [0, -0.66, 0])]));
    const gun = grp(0, -0.66, 0.1); armL.add(gun);
    gun.add(mk([P(box(0.12, 0.22, 0.12), '#3a2414', [0, -0.05, 0]), P(box(0.14, 0.16, 0.5), '#2a2a30', [0, 0.06, 0.25]), P(cyl(0.05, 0.05, 0.6, 8), '#4a4a55', [0, 0.08, 0.7], [Math.PI / 2, 0, 0])]));
    gun.add(mk([P(cyl(0.035, 0.035, 0.04, 8), trim, [0, 0.08, 1.0], [Math.PI / 2, 0, 0]), P(box(0.02, 0.04, 0.4), trim, [0.08, 0.1, 0.3])], true));
    parts.bow = gun;
    cape.add(mk([P(box(0.72, 1.3, 0.04), main, [0, -0.62, 0]), P(box(0.74, 0.07, 0.06), trim, [0, -1.27, 0])]));
  } else if (SPEC[id]) {
    buildSpec(SPEC[id], { mk, P, legL, legR, torso, head, armL, armR, weapon, cape, grp, parts, main, trim, cloth, dark, skin, root });
  } else {
    for (const L of [legL, legR]) L.add(mk([P(cyl(0.11, 0.09, 0.6), cloth, [0, -0.3, 0]), P(cyl(0.1, 0.12, 0.34), '#3a2a20', [0, -0.75, 0]), P(box(0.18, 0.1, 0.3), '#3a2a20', [0, -0.9, 0.05])]));
    torso.add(mk([
      P(cyl(0.26, 0.24, 0.3), cloth, [0, 0.1, 0]), P(cyl(0.34, 0.27, 0.6, 12), main, [0, 0.52, 0]),
      P(box(0.08, 0.68, 0.4), '#5a3a22', [0.05, 0.5, 0], [0, 0, 0.7]),
      P(cyl(0.13, 0.11, 0.7, 8), '#5a3a22', [0.18, 0.62, -0.32], [0.3, 0, -0.4]),
      ...[0, 1, 2].map(i => P(cone(0.05, 0.18, 4), trim, [0.2 + i * 0.05, 1.04, -0.42 + i * 0.03], [0.3, 0, -0.4])),
      P(tor(0.27, 0.09, Math.PI * 2, 14), trim, [0, 0.84, 0], [Math.PI / 2, 0, 0]),
    ]));
    head.add(mk([
      P(sph(0.28), skin, [0, 0.12, 0]),
      P(sph(0.34, 12, 10), main, [0, 0.21, -0.14], [0, 0, 0], [1, 1.05, 1.1]),
      P(cone(0.2, 0.4, 6), main, [0, 0.36, -0.36], [-1.2, 0, 0]),
      P(box(0.08, 0.05, 0.02), '#102a26', [-0.1, 0.14, 0.34]), P(box(0.08, 0.05, 0.02), '#102a26', [0.1, 0.14, 0.34]),
    ]));
    // wajah terbuka: tutup bagian depan hood dengan kulit
    head.add(mk([P(sph(0.26, 10, 8), skin, [0, 0.11, 0.08])]));
    for (const [A] of [[armL], [armR]]) A.add(mk([P(cyl(0.08, 0.07, 0.42), skin, [0, -0.2, 0]), P(cyl(0.11, 0.1, 0.3), dark, [0, -0.5, 0]), P(sph(0.08), skin, [0, -0.66, 0])]));
    // busur di tangan kiri
    const bow = grp(0, -0.66, 0.1); armL.add(bow);
    bow.add(mk([P(tor(0.85, 0.05, Math.PI, 20), main, [0, 0, 0], [0, Math.PI / 2, Math.PI / 2]), P(cyl(0.06, 0.06, 0.3, 6), '#3a2a20', [0, 0, 0])]));
    bow.add(mk([P(cyl(0.012, 0.012, 1.7, 4), trim, [0, 0, -0.02]), P(oct(0.1), trim, [0, 0.86, 0]), P(oct(0.1), trim, [0, -0.86, 0])], true));
    parts.bow = bow;
    cape.add(mk([P(box(0.24, 1.1, 0.03), trim, [0.14, -0.5, 0], [0, 0, 0.1]), P(box(0.2, 0.9, 0.03), trim, [-0.12, -0.45, 0], [0, 0, -0.1])]));
  }
  root.userData.parts = parts;
  rigidSkin(root, parts);
  return shadow(root);
}


// v0.8: pembangun model berparameter untuk hero baru (badan, kepala, senjata).
const SPEC = {
  retak: { body: 'light', head: 'hood', wpn: 'dual', cape: 'strips', eyes: 1 },
  obsidi: { body: 'robe', head: 'crown', wpn: 'staff', cape: 'short', orbs: 2 },
  wanara: { body: 'light', head: 'band', wpn: 'spear', cape: 'tail' },
  ratri: { body: 'armor', head: 'hair', wpn: 'orbfist', cape: 'long' },
  kirana: { body: 'light', head: 'hair', wpn: 'bow', cape: 'short' },
  gardu: { body: 'heavy', head: 'helm', wpn: 'shield', cape: 'none' },
  gempar: { body: 'coat', head: 'hood', wpn: 'gun', cape: 'fur' },
  baskara: { body: 'heavy', head: 'crown', wpn: 'hammer', cape: 'long' },
  tirta: { body: 'robe', head: 'hood', wpn: 'staff', cape: 'long', orbs: 1 },
  lintang: { body: 'robe', head: 'hat', wpn: 'staff', cape: 'short', orbs: 2 },
  pelita: { body: 'robe', head: 'hair', wpn: 'book', cape: 'long', orbs: 1 },
};
function buildSpec(S, X) {
  const { mk, P, legL, legR, torso, head, armL, armR, weapon, cape, grp, parts, main, trim, cloth, dark, skin, root } = X;
  const heavy = S.body === 'heavy', robe = S.body === 'robe';
  for (const L of [legL, legR]) L.add(mk(robe ? [P(cyl(0.1, 0.09, 0.8), cloth, [0, -0.45, 0]), P(box(0.18, 0.12, 0.28), trim, [0, -0.88, 0.04])]
    : [P(cyl(heavy ? 0.17 : 0.11, heavy ? 0.14 : 0.09, 0.6), cloth, [0, -0.3, 0]), P(box(heavy ? 0.3 : 0.2, 0.38, heavy ? 0.36 : 0.28), main, [0, -0.76, 0.03]), P(box(heavy ? 0.32 : 0.22, 0.07, 0.34), trim, [0, -0.6, 0.03])]));
  const tb = [];
  if (robe) tb.push(P(cyl(0.34, 0.66, 1.05, 14), cloth, [0, -0.32, 0]), P(tor(0.64, 0.05, Math.PI * 2, 24), trim, [0, -0.82, 0], [Math.PI / 2, 0, 0]), P(cyl(0.3, 0.26, 0.55, 12), main, [0, 0.45, 0]), P(box(0.1, 0.9, 0.04), trim, [0, -0.2, 0.42], [-0.32, 0, 0]));
  else tb.push(P(cyl(heavy ? 0.36 : 0.27, heavy ? 0.32 : 0.24, 0.3), cloth, [0, 0.1, 0]), P(cyl(heavy ? 0.52 : 0.35, heavy ? 0.4 : 0.27, 0.62, 12), main, [0, 0.52, 0]), P(box(0.3, 0.3, 0.06), trim, [0, 0.56, heavy ? 0.4 : 0.3], [0.15, 0, 0]));
  if (S.body === 'coat') tb.push(P(box(0.08, 0.55, 0.02), trim, [-0.1, 0.5, 0.33]), P(box(0.08, 0.55, 0.02), trim, [0.1, 0.5, 0.33]));
  const sh = heavy ? 0.36 : 0.22; tb.push(P(sph(sh, 10, 8), heavy ? trim : main, [-0.4 - sh * 0.3, 0.82, 0], [0, 0, 0.35], [1.1, 0.7, 1]), P(sph(sh, 10, 8), heavy ? trim : main, [0.4 + sh * 0.3, 0.82, 0], [0, 0, -0.35], [1.1, 0.7, 1]));
  torso.add(mk(tb));
  const hb = [P(sph(0.28), skin, [0, 0.13, 0]), P(box(0.07, 0.05, 0.02), '#1b1b1b', [-0.1, 0.15, 0.27]), P(box(0.07, 0.05, 0.02), '#1b1b1b', [0.1, 0.15, 0.27])];
  if (S.head === 'hood') hb.push(P(sph(0.35, 12, 10), main, [0, 0.2, -0.06], [0, 0, 0], [1, 1.1, 1.08]), P(cone(0.22, 0.45, 6), main, [0, 0.44, -0.22], [-0.9, 0, 0]));
  if (S.head === 'hat') hb.push(P(cyl(0.55, 0.55, 0.05, 20), cloth, [0, 0.34, 0]), P(cone(0.3, 0.7, 12), cloth, [0, 0.7, -0.05], [-0.15, 0, 0]));
  if (S.head === 'helm') hb.push(P(sph(0.34, 12, 10), main, [0, 0.22, -0.02], [0, 0, 0], [1.05, 1, 1.05]), P(box(0.5, 0.08, 0.1), trim, [0, 0.2, 0.28]), P(cone(0.08, 0.3, 5), trim, [0, 0.6, 0]));
  if (S.head === 'crown') hb.push(P(sph(0.3, 12, 10), '#2a1a14', [0, 0.22, -0.05]), P(cyl(0.3, 0.27, 0.12, 12), trim, [0, 0.42, 0]), ...[0, 1, 2, 3, 4].map(k => P(cone(0.05, 0.18, 4), trim, [Math.sin(k * 1.256) * 0.27, 0.55, Math.cos(k * 1.256) * 0.27])));
  if (S.head === 'hair') hb.push(P(sph(0.31, 12, 10), '#2a1a20', [0, 0.2, -0.05], [0, 0, 0], [1, 1, 1.05]), P(cyl(0.09, 0.04, 0.9, 6), '#2a1a20', [0, -0.05, -0.38], [0.3, 0, 0]), P(oct(0.07), trim, [0.18, 0.38, 0.18]));
  if (S.head === 'band') hb.push(...[[-0.15, 0.42, -0.05, 0.6], [0, 0.48, -0.1, 0], [0.15, 0.42, -0.05, -0.6]].map(([x, y, z, rz]) => P(cone(0.11, 0.36, 5), '#3a2410', [x, y, z], [-0.5, 0, rz])), P(tor(0.29, 0.045, Math.PI * 2, 18), trim, [0, 0.24, 0], [Math.PI / 2 - 0.1, 0, 0]));
  head.add(mk(hb));
  if (S.eyes) head.add(mk([P(box(0.09, 0.04, 0.02), trim, [-0.1, 0.17, 0.33]), P(box(0.09, 0.04, 0.02), trim, [0.1, 0.17, 0.33])], true));
  for (const A of [armL, armR]) A.add(mk([P(cyl(heavy ? 0.12 : 0.08, heavy ? 0.1 : 0.07, 0.42), heavy ? main : skin, [0, -0.2, 0]), P(cyl(heavy ? 0.15 : 0.11, 0.1, 0.3), robe ? cloth : dark, [0, -0.5, 0]), P(sph(0.08), skin, [0, -0.66, 0])]));
  const W = S.wpn;
  if (W === 'staff') { weapon.add(mk([P(cyl(0.04, 0.05, 2.0, 6), '#3b2a4a', [0, 0.25, 0]), P(tor(0.17, 0.035), trim, [0, 1.3, 0])])); const gem = mk([P(oct(0.17), trim, [0, 1.3, 0], [0, 0, 0], [1, 1.5, 1])], true); weapon.add(gem); parts.extra.push(gem); weapon.rotation.x = 0.1; weapon.position.set(0, -0.62, 0.15); }
  else if (W === 'dual' || W === 'sword') { const bl = () => [P(box(0.06, 0.2, 0.06), '#2a1a2a', [0, 0.03, 0]), P(box(0.22, 0.05, 0.08), trim, [0, -0.08, 0]), P(box(0.1, 0.8, 0.03), '#dfe7ef', [0, -0.5, 0])]; weapon.add(mk(bl())); weapon.add(mk([P(box(0.03, 0.75, 0.035), trim, [0, -0.5, 0.02])], true)); weapon.rotation.x = -1.2; if (W === 'dual') { const o = grp(0, -0.62, 0.08); armL.add(o); o.add(mk(bl())); o.rotation.x = -1.4; } }
  else if (W === 'spear') { weapon.add(mk([P(cyl(0.04, 0.04, 2.2, 6), '#5a3a1a', [0, -0.6, 0]), P(cyl(0.07, 0.07, 0.12, 8), trim, [0, 0.45, 0]), P(cyl(0.07, 0.07, 0.12, 8), trim, [0, -1.65, 0])])); weapon.rotation.x = -1.2; }
  else if (W === 'hammer') { weapon.add(mk([P(cyl(0.05, 0.05, 1.3, 6), '#4a2e1a', [0, -0.5, 0]), P(box(0.5, 0.32, 0.32), main, [0, -1.2, 0]), P(box(0.54, 0.08, 0.36), trim, [0, -1.2, 0])])); weapon.add(mk([P(oct(0.1), trim, [0, -1.2, 0.18])], true)); weapon.rotation.x = -1.2; }
  else if (W === 'shield') { const s = grp(0, -0.55, 0.15); armL.add(s); s.add(mk([P(cyl(0.48, 0.48, 0.08, 14), main, [0, 0, 0], [Math.PI / 2, 0, 0]), P(tor(0.46, 0.05, Math.PI * 2, 20), trim, [0, 0, 0.04])])); s.add(mk([P(oct(0.12), trim, [0, 0, 0.08])], true)); weapon.add(mk([P(box(0.16, 0.2, 0.16), dark, [0, -0.05, 0])])); }
  else if (W === 'bow') { const b = grp(0, -0.66, 0.1); armL.add(b); b.add(mk([P(tor(0.8, 0.045, Math.PI, 20), main, [0, 0, 0], [0, Math.PI / 2, Math.PI / 2])])); b.add(mk([P(cyl(0.012, 0.012, 1.6, 4), trim, [0, 0, -0.02])], true)); parts.bow = b; }
  else if (W === 'gun') { const g = grp(0, -0.66, 0.1); armL.add(g); g.add(mk([P(box(0.14, 0.18, 0.7), '#2a2a30', [0, 0.06, 0.3]), P(cyl(0.06, 0.06, 0.5, 8), '#4a4a55', [0, 0.08, 0.8], [Math.PI / 2, 0, 0]), P(box(0.12, 0.22, 0.12), dark, [0, -0.05, 0])])); parts.bow = g; }
  else if (W === 'book') { const b = grp(0, -0.6, 0.2); armL.add(b); b.add(mk([P(box(0.4, 0.06, 0.3), main, [0, 0, 0]), P(box(0.38, 0.03, 0.28), '#fff8e0', [0, 0.04, 0])])); const gl = mk([P(oct(0.1), trim, [0, 0.3, 0])], true); b.add(gl); parts.extra.push(gl); }
  else if (W === 'orbfist') { const o = mk([P(sph(0.16, 10, 8), trim, [0, -0.72, 0])], true); armR.add(o); const o2 = mk([P(sph(0.16, 10, 8), trim, [0, -0.72, 0])], true); armL.add(o2); }
  if (S.orbs) for (let i = 0; i < S.orbs; i++) { const o = mk([P(sph(0.09, 8, 6), trim)], true); root.add(o); parts.extra.push(o); }
  if (S.cape === 'long') cape.add(mk([P(box(0.72, 1.25, 0.04), cloth, [0, -0.6, 0]), P(box(0.74, 0.07, 0.06), trim, [0, -1.22, 0])]));
  else if (S.cape === 'short') cape.add(mk([P(box(0.6, 0.55, 0.04), main, [0, -0.27, 0])]));
  else if (S.cape === 'strips') cape.add(mk([0, 1, 2].map(k => P(box(0.18, 1 - k * 0.12, 0.03), cloth, [-0.24 + k * 0.24, -0.5 + k * 0.06, 0], [0, 0, (k - 1) * 0.12]))));
  else if (S.cape === 'tail') cape.add(mk([P(cyl(0.06, 0.03, 1.2, 6), main, [0, -0.9, -0.2], [0.9, 0, 0])]));
  else if (S.cape === 'fur') cape.add(mk([P(box(0.8, 1.0, 0.06), '#6a4a2a', [0, -0.45, 0]), P(sph(0.3, 8, 6), '#7a5a3a', [0, 0.05, 0], [0, 0, 0], [1.6, 0.6, 0.8])]));
}
const MELEE_SPEC = new Set(['retak', 'wanara', 'ratri', 'gardu', 'baskara']), ROBE_SPEC = new Set(['obsidi', 'tirta', 'lintang', 'pelita']);
// Animasi hero. st: {move, atk (0..1 progres), cast, dead, t}
// v0.9 animasi prosedural: ancang-ancang -> pukul -> tahan -> pulih, combo 3 arah, pose per skill,
// condong saat lari/belok, napas & geser berat saat diam, squash-stretch, rekoil. Semua matematika, tanpa aset.
const easeOutBack = x => 1 + 2.7 * Math.pow(x - 1, 3) + 1.7 * Math.pow(x - 1, 2);
const easeIn = x => x * x * x, easeOut = x => 1 - Math.pow(1 - x, 3);
// kurva serangan: 0..w ancang-ancang (mundur), w..h pukulan cepat, h..1 pulih
function strike(a, w = 0.42, h = 0.6) { if (a <= 0) return [0, 0]; if (a < w) return [-easeOut(a / w), 0]; if (a < h) return [easeIn((a - w) / (h - w)) * 1.0 - (1 - (a - w) / (h - w)) * 1, 1]; return [1 - easeOut((a - h) / (1 - h)), 2]; }
// Pegas per sendi (keras untuk badan, lunak untuk kepala dan jubah) supaya gerakan tidak patah.
const JOINTS = [['body', 'x', 320, 26], ['body', 'z', 260, 22], ['torso', 'y', 300, 24], ['armL', 'x', 420, 30], ['armL', 'z', 360, 28], ['armR', 'x', 420, 30], ['armR', 'z', 360, 28], ['legL', 'x', 520, 36], ['legR', 'x', 520, 36], ['head', 'x', 140, 12], ['head', 'y', 140, 12], ['cape', 'x', 70, 6]];
function spring(p, spinning, dt) {
  const S = p._spr || (p._spr = {}); const n = dt > 0.02 ? 2 : 1, h = Math.min(dt, 0.05) / n;
  for (const [k, ax, K, D] of JOINTS) {
    const o = p[k]; if (!o) continue; const key = k + ax, tgt = o.rotation[ax];
    let q = S[key]; if (!q || (spinning && k === 'torso') || Math.abs(tgt - q.x) > 4) { S[key] = { x: tgt, v: 0 }; continue; }
    for (let i = 0; i < n; i++) { q.v += ((tgt - q.x) * K - q.v * D) * h; q.x += q.v * h; }
    o.rotation[ax] = q.x;
  }
}
export function animHero(id, root, st, dt) {
  const p = root.userData.parts, t = st.t, seed = (root.id % 7) * 0.9;
  const run = st.move ? 1 : 0;
  p._run = (p._run || 0) + (run - (p._run || 0)) * Math.min(1, dt * 10);
  p._turn = (p._turn || 0) * Math.max(0, 1 - dt * 8) + (st.turn || 0) * Math.min(1, dt * 8);
  // fase langkah mengikuti kecepatan gerak sebenarnya (kaki tidak meluncur saat hero cepat/lambat)
  p._ph = (p._ph ?? seed) + dt * 11.5 * (st.spd || 1) * (0.3 + 0.7 * p._run);
  const r = p._run, ph = p._ph, idle = 1 - r;
  const melee = id === 'arka' || id === 'kelam' || id === 'bayu' || id === 'sekar' || MELEE_SPEC.has(id), robe = id === 'nyala' || ROBE_SPEC.has(id);
  // dasar: lari dengan pantulan, condong depan, miring saat belok; diam: napas + geser berat
  const breath = Math.sin(t * 2.2 + seed);
  p.body.position.y = Math.abs(Math.sin(ph)) * 0.11 * r + breath * 0.022 * idle;
  p.body.rotation.x = 0.22 * r; p.body.rotation.z = -p._turn * 0.25 * r + Math.sin(t * 0.9 + seed) * 0.025 * idle;
  p.body.scale.set(1 + breath * 0.012 * idle, 1 - Math.abs(Math.cos(ph)) * 0.04 * r + breath * 0.015 * idle, 1);
  p.legL.rotation.x = Math.sin(ph) * 0.85 * r; p.legR.rotation.x = -Math.sin(ph) * 0.85 * r;
  p.armL.rotation.x = -Math.sin(ph) * 0.7 * r + 0.05 * idle; p.armR.rotation.x = Math.sin(ph) * 0.55 * r + 0.05 * idle;
  p.armL.rotation.z = -0.14 - breath * 0.03 * idle; p.armR.rotation.z = 0.14 + breath * 0.03 * idle;
  p.torso.rotation.set(0, -Math.sin(ph) * 0.2 * r, 0); p.body.rotation.y = Math.sin(ph) * 0.07 * r;
  p.body.position.x = Math.cos(ph) * 0.045 * r + Math.sin(t * 0.45 + seed) * 0.03 * idle;
  p.legL.rotation.z = 0.04 * idle * Math.max(0, Math.sin(t * 0.45 + seed)); p.legR.rotation.z = -0.04 * idle * Math.max(0, -Math.sin(t * 0.45 + seed));
  if (p.head) { p.head.rotation.y = Math.sin(t * 0.7 + seed) * 0.25 * idle; p.head.rotation.x = -0.08 * r; }
  p.cape.rotation.x = 0.15 + r * 0.6 + Math.sin(t * 3 + seed) * 0.06 + Math.sin(ph * 2) * 0.05 * r;
  if (id === 'nyala') { p.legL.rotation.x *= 0.4; p.legR.rotation.x *= 0.4; }
  if (st.dash) { p.body.rotation.x = 0.55; p.armL.rotation.x = 1.1; p.armR.rotation.x = 1.1; p.armL.rotation.z = -0.5; p.armR.rotation.z = 0.5; p.cape.rotation.x = 1.2; p.legL.rotation.x = -0.6; p.legR.rotation.x = 0.9; }
  // serangan dasar
  const a = st.atk;
  if (a > 0) {
    const [k, phase] = strike(a), c = st.combo % 3;
    if (melee) {
      if (c === 0) { // tebas diagonal kanan atas -> kiri bawah
        p.armR.rotation.x = -2.5 * (phase ? (phase === 1 ? 1 - k * 0.2 : 0.8 * (1 - k)) : -k) + (phase === 1 ? 1.6 * k : 0); p.armR.rotation.z = 0.7 * (phase ? 1 - k : -k);
        p.torso.rotation.y = phase === 0 ? 0.55 * k : phase === 1 ? -0.55 + 0.0 * k - 0.5 * k : -0.6 * (1 - k);
      } else if (c === 1) { // sapuan balik horizontal
        p.armR.rotation.x = -1.5; p.armR.rotation.z = phase === 0 ? -1.0 * -k : phase === 1 ? 1.0 - 2.2 * k : -1.2 * (1 - k);
        p.torso.rotation.y = phase === 0 ? -0.7 * -k : phase === 1 ? -0.7 + 1.5 * k : 0.8 * (1 - k);
      } else { // tusukan / hantaman atas dengan lompatan kecil
        const up = phase === 0 ? -k : phase === 1 ? 1 : 1 - k;
        p.armR.rotation.x = phase === 0 ? 2.8 * k : phase === 1 ? -2.8 + 3.4 * k : -0.6 * (1 - k); p.armL.rotation.x = p.armR.rotation.x * 0.7;
        p.body.position.y += 0.18 * Math.max(0, up) * (phase === 0 ? 1 : 0.5); p.body.rotation.x = 0.25 + (phase === 1 ? 0.35 * k : 0);
      }
      if (phase === 1) p.body.scale.set(1.06, 0.94, 1.06); // impact squash
      p.legL.rotation.x = -0.35 * (phase === 2 ? 1 - k : 1); p.legR.rotation.x = 0.3 * (phase === 2 ? 1 - k : 1); // kuda-kuda
    } else if (robe) { // dorongan dua tangan + rapal
      const push = phase === 0 ? -k : phase === 1 ? 1 : 1 - k;
      p.armR.rotation.x = -0.4 - 1.2 * Math.max(0, push) + 0.6 * Math.max(0, -push); p.armL.rotation.x = c === 1 ? p.armR.rotation.x : -0.3;
      p.armR.rotation.z = 0.2 - 0.35 * Math.max(0, push); p.torso.rotation.y = 0.35 * push * (c === 1 ? 0 : 1); p.body.rotation.x = 0.12 * Math.max(0, push);
    } else { // penembak: tarik/bidik lalu rekoil
      const aim = phase === 0 ? Math.abs(k) : 1;
      p.armL.rotation.x = -1.55 * aim; p.armL.rotation.z = -0.1; p.armR.rotation.x = -1.35 * aim + (phase === 0 ? 0.3 * Math.abs(k) : 0); p.armR.rotation.z = -0.45 * aim;
      p.torso.rotation.y = 0.55 * aim; const rec = phase === 1 ? 1 - k * 0.5 : phase === 2 ? 0.5 * (1 - k) : 0;
      p.body.rotation.x = -0.18 * rec; p.armL.rotation.x += 0.35 * rec;
    }
  }
  // skill: pose berbeda per tombol
  if (st.cast > 0) {
    const c = st.cast, ci = st.castI || 0, pre = c < 0.3 ? easeOut(c / 0.3) : 1, rel = c < 0.3 ? 0 : easeOutBack(Math.min(1, (c - 0.3) / 0.35)), out = c > 0.7 ? 1 - (c - 0.7) / 0.3 : 1;
    if (ci === 0) { // lunge maju
      p.body.rotation.x = (0.1 + 0.5 * rel) * out; p.armR.rotation.x = (1.2 * pre - 3.0 * rel) * out; p.armL.rotation.x = (0.9 * rel) * out; p.legL.rotation.x = -0.9 * rel * out; p.legR.rotation.x = 0.7 * rel * out;
    } else if (ci === 1) { // putar/sapu dengan badan
      p.torso.rotation.y = (-1.1 * pre + 2.8 * rel) * out; p.armR.rotation.x = -1.6 * out; p.armR.rotation.z = 1.1 * out; p.armL.rotation.z = -1.1 * out; p.body.position.y -= 0.08 * pre * out;
    } else if (ci === 2) { // jongkok lalu melompat/naik
      p.body.position.y += (-0.16 * pre * (1 - rel) + 0.32 * rel) * out; p.body.scale.set(1 + 0.08 * pre * (1 - rel), 1 - 0.1 * pre * (1 - rel) + 0.08 * rel, 1); p.armL.rotation.x = -2.2 * rel * out; p.armR.rotation.x = -2.2 * rel * out; p.armL.rotation.z = -0.6 * rel; p.armR.rotation.z = 0.6 * rel;
    } else { // ULT: kumpulkan tenaga lalu hentakan besar
      const charge = pre * (1 - rel);
      p.body.position.y += (-0.2 * charge + 0.42 * rel) * out; p.body.rotation.x = (-0.25 * rel + 0.3 * charge) * out;
      p.armL.rotation.x = (0.7 * charge - 3.0 * rel) * out; p.armR.rotation.x = (0.7 * charge - 3.0 * rel) * out; p.armL.rotation.z = (-0.3 - 0.6 * rel) * out; p.armR.rotation.z = (0.3 + 0.6 * rel) * out;
      p.body.scale.setScalar(1 + 0.08 * rel * out); p.cape.rotation.x = 0.3 + 1.1 * rel * out; if (p.head) p.head.rotation.x = -0.4 * rel * out;
    }
  }
  if (st.spin > 0) { p.torso.rotation.y = easeOut(st.spin) * Math.PI * 6; p.armR.rotation.x = -1.6; p.armR.rotation.z = 1.2; p.armL.rotation.z = -1.2; p.body.position.y += 0.06; }
  if (st.stun) { p.body.rotation.z = Math.sin(t * 18) * 0.06; if (p.head) { p.head.rotation.x = 0.35; p.head.rotation.z = Math.sin(t * 6) * 0.25; } p.armL.rotation.x = 0.3; p.armR.rotation.x = 0.3; }
  // reaksi: tersentak saat kena, terlempar ke udara, terdorong mundur
  if (st.hit > 0 && !(st.atk > 0) && !(st.cast > 0)) { const h = st.hit; p.body.rotation.x -= 0.28 * h; if (p.head) p.head.rotation.x -= 0.3 * h; p.armL.rotation.x += 0.4 * h; p.armR.rotation.x += 0.4 * h; p.body.scale.y *= 1 - 0.05 * h; }
  if (st.air) { p.body.rotation.x = -0.7 + Math.sin(t * 7) * 0.12; p.armL.rotation.x = -2.2 + Math.sin(t * 13) * 0.5; p.armR.rotation.x = -2.0 + Math.cos(t * 12) * 0.5; p.armL.rotation.z = -0.9; p.armR.rotation.z = 0.9; p.legL.rotation.x = 0.7; p.legR.rotation.x = -0.4; p.cape.rotation.x = 1.3; }
  if (st.kb) { p.body.rotation.x = -0.45; p.legL.rotation.x = -0.7; p.legR.rotation.x = 0.4; p.armL.rotation.x = -0.9; p.armR.rotation.x = -0.9; p.armL.rotation.z = -0.7; p.armR.rotation.z = 0.7; }
  // gerak lanjutan berpegas: tiap sendi mengejar pose target dengan sedikit lewat lalu kembali (follow-through)
  spring(p, st.spin > 0, dt);
  if (p.weapon) p.weapon.rotation.z = Math.sin(ph) * 0.06 * r;
  if (id === 'nyala' || (SPEC[id] && SPEC[id].orbs)) {
    if (p.extra[0]) p.extra[0].rotation.y = t * 2;
    const boost = st.cast > 0 ? 1.6 : 1;
    for (let i = 1; i < p.extra.length; i++) { const o = p.extra[i], an = t * 2.2 * boost + i * Math.PI; o.position.set(Math.cos(an) * 0.75 * boost, 1.75 + Math.sin(t * 3 + i) * 0.12, Math.sin(an) * 0.75 * boost); }
  }
}

// ---------------- MINION ----------------
const minionCache = {};
export function minionGeo(kind, team) {
  const key = kind + team; if (minionCache[key]) return minionCache[key];
  const main = team ? '#d8414c' : '#3b7ae0', dark = team ? '#6e1820' : '#1a3570', metal = '#c9d2dc', gl = team ? '#ffb0a0' : '#a8e6ff';
  let g;
  if (kind === 'melee') g = merge([
    P(cyl(0.3, 0.36, 0.55, 8), main, [0, 0.55, 0]), P(sph(0.27, 10, 8), metal, [0, 1.02, 0]), P(box(0.5, 0.08, 0.08), dark, [0, 1.0, 0.2]),
    P(cone(0.08, 0.3, 4), dark, [0, 1.33, 0]), P(box(0.1, 0.42, 0.1), dark, [-0.13, 0.2, 0]), P(box(0.1, 0.42, 0.1), dark, [0.13, 0.2, 0]),
    P(cyl(0.28, 0.28, 0.06, 10), main, [-0.38, 0.62, 0.1], [0, 0, Math.PI / 2]), P(box(0.06, 0.7, 0.05), metal, [0.38, 0.75, 0.15], [0.4, 0, 0]),
  ]);
  else if (kind === 'ranged') g = merge([
    P(cone(0.38, 0.9, 8), main, [0, 0.45, 0]), P(sph(0.22, 10, 8), '#e9cfb4', [0, 1.0, 0]), P(cone(0.28, 0.45, 8), dark, [0, 1.3, 0]),
    P(cyl(0.03, 0.03, 1.1, 5), '#4a3020', [0.32, 0.65, 0.1]), P(oct(0.12), gl, [0.32, 1.25, 0.1]),
  ]);
  else g = merge([
    P(box(1.1, 0.5, 1.4), dark, [0, 0.55, 0]), P(box(1.2, 0.12, 1.5), main, [0, 0.85, 0]),
    ...[[-0.6, 0.35, 0.45], [0.6, 0.35, 0.45], [-0.6, 0.35, -0.45], [0.6, 0.35, -0.45]].map(p => P(cyl(0.3, 0.3, 0.16, 10), '#4a3020', p, [0, 0, Math.PI / 2])),
    P(cyl(0.18, 0.24, 1.1, 8), metal, [0, 1.15, 0.2], [1.0, 0, 0]), P(sph(0.3), main, [0, 1.1, -0.3]),
  ]);
  return (minionCache[key] = g);
}

// ---------------- STRUKTUR ----------------
export function towerModel(team) {
  const main = team ? '#c63a46' : '#2f6fd6', lite = team ? '#ff8a92' : '#8fd0ff', stone = '#b9b4a3', dstone = '#7a7566';
  const g = new THREE.Group(), stoneM = toonMat(0.82, 0), gold = metalMat(), paint = paintMat(main), gm = glowMat(1.35);
  const ring8 = (n, r, y, f) => [...Array(n)].map((_, i) => f(Math.cos(i * Math.PI * 2 / n) * r, y, Math.sin(i * Math.PI * 2 / n) * r, i * Math.PI * 2 / n));
  g.add(new THREE.Mesh(merge([
    P(cyl(2.15, 2.35, 0.45, 8), dstone, [0, 0.22, 0]), P(cyl(1.8, 1.95, 0.4, 8), stone, [0, 0.64, 0]),
    ...ring8(8, 2.05, 0.6, (x, y, z, a) => P(box(0.4, 0.5, 0.4), dstone, [x, y, z], [0, -a, 0])),
    P(cyl(0.82, 1.1, 3.5, 16), stone, [0, 2.55, 0]),
    ...[1.25, 2.25, 3.25].map(y => P(cyl(0.98, 0.98, 0.08, 16), dstone, [0, y, 0])),
    P(cyl(1.4, 0.92, 0.6, 16), stone, [0, 4.55, 0]),
    ...ring8(8, 1.25, 5.05, (x, y, z, a) => P(box(0.34, 0.45, 0.3), stone, [x, y, z], [0, -a, 0])),
  ]), stoneM));
  g.add(new THREE.Mesh(merge([
    ...ring8(4, 1.02, 2.5, (x, y, z, a) => P(box(0.36, 2.9, 0.5), main, [x, y, z], [0, -a + 0.4, 0])),
    ...[0, Math.PI].map(a => P(box(0.7, 1.5, 0.05), main, [Math.cos(a + 0.8) * 1.12, 3.4, Math.sin(a + 0.8) * 1.12], [0, -a - 0.8 + Math.PI / 2, 0])),
  ]), paint));
  g.add(new THREE.Mesh(merge([
    P(tor(1.38, 0.07, Math.PI * 2, 32), '#fff', [0, 4.84, 0], [Math.PI / 2, 0, 0]), P(tor(1.95, 0.05, Math.PI * 2, 32), '#fff', [0, 0.86, 0], [Math.PI / 2, 0, 0]),
    ...ring8(4, 1.02, 4.05, (x, y, z) => P(cone(0.2, 0.45, 6), '#fff', [x, y, z])),
    ...[0, Math.PI].map(a => P(box(0.8, 0.08, 0.1), '#fff', [Math.cos(a + 0.8) * 1.12, 4.15, Math.sin(a + 0.8) * 1.12], [0, -a - 0.8 + Math.PI / 2, 0])),
  ]), gold));
  // rune menyala di badan tower
  g.add(new THREE.Mesh(merge([...[1.75, 2.75].map(y => P(tor(0.93, 0.035, Math.PI * 2, 32), lite, [0, y, 0], [Math.PI / 2, 0, 0])), ...ring8(4, 1.0, 2.5, (x, y, z, a) => P(box(0.08, 1.4, 0.06), lite, [x * 1.08, y, z * 1.08], [0, -a + 0.4, 0]))]), gm));
  const gem = new THREE.Group(); gem.position.y = 5.9; g.add(gem);
  gem.add(new THREE.Mesh(merge([P(oct(0.62), lite, [0, 0, 0], [0, 0, 0], [1, 1.65, 1])]), gm));
  gem.add(new THREE.Mesh(merge([P(oct(0.3), '#ffffff', [0, 0, 0], [0, 0, 0], [1, 1.6, 1])]), glowMat(1.1)));
  gem.add(halo(lite, 1.8, 0.22));
  const cage = new THREE.Mesh(merge([0, 1, 2].map(i => P(tor(0.85, 0.04, Math.PI, 24), '#fff', [0, 0, 0], [0, i * Math.PI / 3, 0]))), gold); gem.add(cage);
  const ring = new THREE.Mesh(merge([P(tor(0.98, 0.05, Math.PI * 2, 40), lite)]), gm); ring.position.y = 5.9; ring.rotation.x = Math.PI / 2 - 0.3; g.add(ring);
  g.userData = { gem, ring, kind: 'tower' };
  staticMerge(g, [ring]);
  return shadow(g);
}
export function rubbleModel() {
  const m = new THREE.Mesh(merge([P(cyl(2.1, 2.35, 0.5, 8), '#6f6b5e', [0, 0.25, 0]), P(ico(0.8, 1), '#a7a394', [0.4, 0.8, 0.2]), P(ico(0.55, 1), '#8e8a7c', [-0.7, 0.7, -0.3]), P(ico(0.45, 1), '#a7a394', [0.1, 0.7, -0.9]), P(box(0.6, 0.3, 1.4), '#8e8a7c', [-0.2, 0.6, 0.9], [0.3, 0.6, 0.2])]), toonMat(0.9, 0));
  return shadow(m);
}
export function crystalModel(team) {
  const main = team ? '#e2404f' : '#2f7ae0', lite = team ? '#ffb0b8' : '#a8e6ff', stone = '#b9b4a3', dstone = '#7a7566';
  const g = new THREE.Group(), stoneM = toonMat(0.8, 0), gold = metalMat(), gm = glowMat(1.35);
  const ringN = (n, r, f) => [...Array(n)].map((_, i) => f(Math.cos(i * Math.PI * 2 / n) * r, Math.sin(i * Math.PI * 2 / n) * r, i * Math.PI * 2 / n));
  g.add(new THREE.Mesh(merge([
    P(cyl(3.3, 3.6, 0.5, 12), dstone, [0, 0.25, 0]), P(cyl(2.8, 3.1, 0.45, 12), stone, [0, 0.72, 0]), P(cyl(2.3, 2.55, 0.4, 12), stone, [0, 1.14, 0]),
    ...ringN(6, 2.55, (x, z, a) => P(box(0.5, 2.6, 0.5), stone, [x, 2.4, z], [0, -a, 0])),
  ]), stoneM));
  g.add(new THREE.Mesh(merge([P(cyl(2.42, 2.42, 0.1, 32), main, [0, 1.36, 0]), ...ringN(6, 2.55, (x, z, a) => P(box(0.54, 0.5, 0.54), main, [x, 3.0, z], [0, -a, 0]))]), paintMat(main)));
  g.add(new THREE.Mesh(merge([P(tor(3.12, 0.06, Math.PI * 2, 48), '#fff', [0, 0.96, 0], [Math.PI / 2, 0, 0]), ...ringN(6, 2.55, (x, z) => P(cone(0.34, 0.6, 6), '#fff', [x, 3.55, z]))]), gold));
  g.add(new THREE.Mesh(merge([...ringN(6, 2.55, (x, z) => P(oct(0.22), lite, [x, 4.05, z], [0, 0, 0], [1, 1.6, 1])), P(tor(1.9, 0.05, Math.PI * 2, 48), lite, [0, 1.42, 0], [Math.PI / 2, 0, 0])]), gm));
  const core = new THREE.Group(); core.position.y = 4.3; g.add(core);
  core.add(new THREE.Mesh(merge([P(oct(1.2), lite, [0, 0, 0], [0, 0, 0], [1, 1.75, 1]), P(oct(0.55), lite, [0.95, -0.7, 0.3], [0.4, 0, 0.35], [1, 1.6, 1]), P(oct(0.5), lite, [-0.85, -0.75, -0.4], [-0.3, 0, -0.4], [1, 1.6, 1]), P(oct(0.4), lite, [0.1, -0.9, -0.95], [0.3, 0.5, 0], [1, 1.6, 1])]), gm));
  core.add(new THREE.Mesh(merge([P(oct(0.6), '#ffffff', [0, 0, 0], [0, 0, 0], [1, 1.7, 1])]), glowMat(1.15)));
  core.add(halo(lite, 4, 0.22));
  const ring = new THREE.Group(); ring.position.y = 3.4; g.add(ring);
  ring.add(new THREE.Mesh(merge([P(tor(2.05, 0.07, Math.PI * 2, 48), lite, [0, 0, 0], [Math.PI / 2, 0, 0]), ...ringN(8, 2.05, (x, z) => P(oct(0.12), lite, [x, 0, z]))]), gm));
  g.scale.setScalar(0.78); g.userData = { gem: core, ring, kind: 'crystal' };
  staticMerge(g, []);
  return shadow(g);
}

// ---------------- MONSTER ----------------
export function monsterModel(k) {
  const g = new THREE.Group(), mat = toonMat(), gm = glowMat();
  let body;
  if (k === 'small') {
    // Babi hutan kecil: badan + kepala, ekor, 4 kaki terpisah (bisa berjalan, mengendus, menyeruduk)
    body = new THREE.Mesh(merge([P(sph(0.6, 10, 8), '#8a7a5a', [0, 0.55, 0], [0, 0, 0], [1, 0.7, 1.4]), ...[-0.3, 0, 0.3].map(x => P(cone(0.1, 0.3, 4), '#c9b98a', [x * 0.6, 1.0, x], [0, 0, 0]))]), mat);
    const head = new THREE.Group(); head.position.set(0, 0.65, 0.7); head.add(new THREE.Mesh(merge([P(sph(0.35, 10, 8), '#9a8a6a', [0, 0.05, 0.08]), P(cyl(0.12, 0.15, 0.2, 8), '#7a6a4a', [0, -0.02, 0.42], [Math.PI / 2, 0, 0]), P(cone(0.05, 0.22, 4), '#fff6d8', [-0.16, -0.1, 0.36], [-0.6, 0, 0]), P(cone(0.05, 0.22, 4), '#fff6d8', [0.16, -0.1, 0.36], [-0.6, 0, 0])]), mat)); g.add(head);
    const tailG = new THREE.Group(); tailG.position.set(0, 0.6, -0.8); tailG.add(new THREE.Mesh(merge([P(cone(0.12, 0.6, 6), '#6a5a3a', [0, 0, -0.25], [-Math.PI / 2, 0, 0])]), mat)); g.add(tailG);
    const legs = [[-0.4, 0.4], [0.4, 0.4], [-0.4, -0.4], [0.4, -0.4]].map(([x, z]) => { const l = new THREE.Group(); l.position.set(x, 0.42, z); l.add(new THREE.Mesh(merge([P(cyl(0.1, 0.12, 0.42, 6), '#5a4a30', [0, -0.21, 0])]), mat)); g.add(l); return l; });
    g.userData.parts = { head, legs, tail: [tailG], small: true };
  } else if (k === 'buffA' || k === 'buffB') {
    // Golem batu: badan, kepala, 2 lengan, 2 kaki terpisah (berayun, menghantam dengan dua tangan)
    const core = k === 'buffA' ? '#c57bff' : '#ff6a3d';
    body = new THREE.Mesh(merge([P(ico(1.1, 1), '#6d6f7d', [0, 1.7, 0], [0, 0, 0], [1.1, 1, 0.9])]), mat);
    const head = new THREE.Group(); head.position.set(0, 2.55, 0.15); head.add(new THREE.Mesh(merge([P(ico(0.55), '#7c7e8c', [0, 0.25, 0.05])]), mat)); head.add(new THREE.Mesh(merge([P(box(0.12, 0.08, 0.05), core, [-0.2, 0.3, 0.53]), P(box(0.12, 0.08, 0.05), core, [0.2, 0.3, 0.53])]), gm)); g.add(head);
    const arm = sg => { const a = new THREE.Group(); a.position.set(sg * 1.25, 2.0, 0.1); a.add(new THREE.Mesh(merge([P(ico(0.55), '#5d5f6d', [sg * 0.05, -0.35, 0]), P(ico(0.5), '#6d6f7d', [sg * 0.15, -1.15, 0.2])]), mat)); g.add(a); return a; };
    const armL = arm(-1), armR = arm(1);
    const legs = [-0.45, 0.45].map(x => { const l = new THREE.Group(); l.position.set(x, 0.95, 0); l.add(new THREE.Mesh(merge([P(ico(0.45), '#5d5f6d', [0, -0.45, 0])]), mat)); g.add(l); return l; });
    const c = new THREE.Mesh(merge([P(oct(0.45), core, [0, 1.75, 0.85])]), gm); g.add(c);
    g.userData.parts = { head, armL, armR, legs, core: c, golem: true };
  } else if (k === 'roh') {
    // Roh Sungai: makhluk air kecil yang tidak menyerang
    body = new THREE.Mesh(merge([P(sph(0.55, 12, 10), '#3fb8d8', [0, 0.6, 0], [0, 0, 0], [1, 0.8, 1.3]), P(cone(0.3, 0.6, 6), '#2a8aa8', [0, 0.65, -0.85], [-Math.PI / 2, 0, 0], [1, 1, 0.4]), P(sph(0.12, 8, 6), '#ffffff', [-0.2, 0.8, 0.5]), P(sph(0.12, 8, 6), '#ffffff', [0.2, 0.8, 0.5])]), mat);
    g.add(new THREE.Mesh(merge([P(sph(0.07, 6, 4), '#7ff0ff', [-0.2, 0.82, 0.58]), P(sph(0.07, 6, 4), '#7ff0ff', [0.2, 0.82, 0.58])]), gm)); g.add(halo('#7ff0ff', 1.6, 0.35));
  } else if (k === 'turtle') {
    body = new THREE.Mesh(merge([P(new THREE.SphereGeometry(2.0, 14, 10, 0, Math.PI * 2, 0, Math.PI / 2), '#2f8a6a', [0, 0.6, 0], [0, 0, 0], [1, 0.8, 1.15]),
      ...[0, 1, 2, 3, 4, 5].map(i => P(cyl(0.5, 0.55, 0.2, 6), '#57c49a', [Math.cos(i * 1.047) * 1.1, 1.95, Math.sin(i * 1.047) * 1.3], [Math.sin(i * 1.047) * 0.5, 0, -Math.cos(i * 1.047) * 0.5])),
      P(cyl(0.5, 0.55, 0.2, 6), '#57c49a', [0, 2.2, 0])]), mat);
    // bagian bergerak: kepala dan 4 kaki (v0.11)
    const head = new THREE.Group(); head.position.set(0, 0.9, 1.9); head.add(new THREE.Mesh(merge([P(sph(0.6, 10, 8), '#8fbf6a', [0, 0, 0.45]), P(sph(0.12, 6, 4), '#10202a', [-0.25, 0.2, 0.9]), P(sph(0.12, 6, 4), '#10202a', [0.25, 0.2, 0.9])]), mat));
    const legs = [[-1.3, 1.2], [1.3, 1.2], [-1.3, -1.2], [1.3, -1.2]].map(([x, z]) => { const l = new THREE.Group(); l.position.set(x, 0.65, z); l.add(new THREE.Mesh(merge([P(cyl(0.35, 0.4, 0.7, 8), '#8fbf6a', [0, -0.35, 0])]), mat)); g.add(l); return l; });
    g.add(head); g.userData.parts = { head, legs };
  } else {
    // Naga Lord (v0.11): badan, leher+kepala, rahang, 2 sayap, ekor 3 ruas, 4 kaki, inti bercahaya, semua bisa digerakkan
    body = new THREE.Mesh(merge([P(sph(1.6, 16, 12), '#5a2a7a', [0, 2.0, 0], [0, 0, 0], [1, 0.9, 1.5]), ...[-0.9, 0, 0.9].map(z => P(cone(0.28, 0.7, 4), '#e6d9a0', [0, 3.35, z * 1.3], [-0.2, 0, 0]))]), mat);
    const neck = new THREE.Group(); neck.position.set(0, 2.6, 1.9); g.add(neck);
    neck.add(new THREE.Mesh(merge([P(cyl(0.45, 0.6, 1.1, 10), '#5a2a7a', [0, 0.35, 0.25], [0.7, 0, 0]), P(sph(0.9, 12, 8), '#6a3a8a', [0, 0.55, 0.65], [0, 0, 0], [1, 0.85, 1.2]),
      P(cone(0.2, 1.0, 5), '#e6d9a0', [-0.5, 1.3, 0.4], [-0.5, 0, 0.3]), P(cone(0.2, 1.0, 5), '#e6d9a0', [0.5, 1.3, 0.4], [-0.5, 0, -0.3])]), mat));
    neck.add(new THREE.Mesh(merge([P(box(0.2, 0.1, 0.05), '#ffd35a', [-0.35, 0.7, 1.55]), P(box(0.2, 0.1, 0.05), '#ffd35a', [0.35, 0.7, 1.55])]), gm));
    const jaw = new THREE.Group(); jaw.position.set(0, 0.2, 0.9); jaw.add(new THREE.Mesh(merge([P(box(0.9, 0.25, 1.0), '#4a1a6a', [0, -0.1, 0.4]), ...[-0.3, 0, 0.3].map(x => P(cone(0.07, 0.22, 4), '#fff6d8', [x, 0.08, 0.8]))]), mat)); neck.add(jaw);
    const wing = sg => { const w = new THREE.Group(); w.position.set(sg * 1.1, 3.0, 0.2); w.add(new THREE.Mesh(merge([P(box(3.4, 0.1, 1.8), '#3a1a5a', [sg * 1.7, 0, 0]), P(cyl(0.12, 0.08, 3.4, 6), '#2a0f40', [sg * 1.7, 0.05, 0.9], [0, 0, Math.PI / 2]), ...[0.3, 0.6, 0.9].map(k => P(cone(0.12, 0.5, 4), '#2a0f40', [sg * 3.4 * k, 0, -0.9], [Math.PI / 2, 0, 0]))]), mat)); g.add(w); return w; };
    const wingL = wing(-1), wingR = wing(1);
    const tail = []; let par = g; [[0, 1.7, -2.0, 0.55], [0, 0, -1.3, 0.42], [0, 0, -1.2, 0.3]].forEach(([x, y, z, r], i) => { const s = new THREE.Group(); s.position.set(x, y, z); s.add(new THREE.Mesh(merge([P(cone(r, 1.5, 7), i === 2 ? '#e6d9a0' : '#5a2a7a', [0, 0, -0.6], [-Math.PI / 2, 0, 0])]), mat)); par.add(s); tail.push(s); par = s; });
    const legs = [[-1, 0.8], [1, 0.8], [-1, -0.8], [1, -0.8]].map(([x, z]) => { const l = new THREE.Group(); l.position.set(x, 1.2, z); l.add(new THREE.Mesh(merge([P(cyl(0.35, 0.3, 1.2, 8), '#4a1a6a', [0, -0.6, 0]), P(box(0.5, 0.2, 0.6), '#2a0f40', [0, -1.15, 0.15])]), mat)); g.add(l); return l; });
    const core = new THREE.Mesh(merge([P(oct(0.4), '#ff4fd8', [0, 0, 0])]), gm); core.position.set(0, 2.2, 1.6); g.add(core);
    g.userData.parts = { neck, jaw, wingL, wingR, tail, legs, core };
  }
  g.add(body); g.userData = { body, mat, parts: g.userData.parts, k };
  return shadow(g);
}

// Potret hero (dataURL) dirender sekali.
export function makePortraits(renderer) {
  const out = {}, size = 256;
  const rt = new THREE.WebGLRenderTarget(size, size); rt.texture.colorSpace = THREE.SRGBColorSpace;
  const sc = new THREE.Scene(); sc.add(new THREE.HemisphereLight('#ffffff', '#445566', 2.2)); const d = new THREE.DirectionalLight('#fff', 2); d.position.set(1, 2, 3); sc.add(d);
  const cam = new THREE.PerspectiveCamera(30, 1, 0.1, 20);
  const buf = new Uint8Array(size * size * 4), c = document.createElement('canvas'); c.width = c.height = size; const g = c.getContext('2d');
  for (const id of Object.keys(VARIANTS)) for (let v = 0; v < 4; v++) {
    if (v === 3 && !hasAsset('heroes', id)) { out[id + 3] = out[id + 0]; continue; }
    const ext = v === 3 ? makeChar('heroes', id, '#fff1dc') : null;
    const m = ext || heroModel(id, v); sc.add(m);
    if (ext) { const X = ext.userData.ext; if (X.rig) animRig(X.rig, id, { t: 0.3 }, 0); else { X.anim.setBase('idle'); X.anim.update(0.6); } } else animHero(id, m, { t: 0.3, atk: 0, cast: 0 }, 0.016);
    if (ext) { cam.position.set(0.55, 2.3, 2.45); cam.lookAt(0, 2.05, 0); } else { cam.position.set(0.6, 2.25, 2.3); cam.lookAt(0, 1.95, 0); }
    const bg = new THREE.Color(v === 3 ? '#4a3510' : VARIANTS[id][v].cloth); sc.background = bg;
    renderer.setRenderTarget(rt); renderer.render(sc, cam); renderer.readRenderTargetPixels(rt, 0, 0, size, size, buf); renderer.setRenderTarget(null);
    const img = g.createImageData(size, size);
    for (let y = 0; y < size; y++) img.data.set(buf.subarray((size - 1 - y) * size * 4, (size - y) * size * 4), y * size * 4);
    g.putImageData(img, 0, 0);
    const gr = g.createLinearGradient(0, size * 0.6, 0, size); gr.addColorStop(0, 'rgba(0,0,0,0)'); gr.addColorStop(1, 'rgba(0,0,0,.45)'); g.fillStyle = gr; g.fillRect(0, 0, size, size);
    out[id + v] = c.toDataURL('image/png');
    sc.remove(m);
  }
  rt.dispose();
  return out;
}

// ---------------- v0.13 MOBIL TAKTIS (ult Gardu) ----------------
// Kendaraan lapis baja orisinal: navy + garis oranye, lampu sirene biru/merah, bumper penabrak. Tanpa logo instansi nyata.
// Hadap +z. userData: wheels (berputar), body (miring saat belok), siren [biru, merah].
export function carModel() {
  const g = new THREE.Group(), body = new THREE.Group(); g.add(body);
  const navy = '#22324f', navy2 = '#2c4166', steel = '#8c96a6', dark = '#14161c', orange = '#ff8a1f', glass = '#1b2a3a';
  body.add(new THREE.Mesh(merge([
    P(box(2.1, 0.75, 3.6), navy, [0, 0.95, 0]),                 // sasis
    P(box(1.95, 0.85, 2.0), navy2, [0, 1.75, -0.35]),           // kabin
    P(box(1.9, 0.18, 1.2), navy, [0, 1.42, 1.15], [-0.28, 0, 0]), // kap mesin miring
    P(box(2.14, 0.14, 3.64), orange, [0, 1.05, 0]),             // garis oranye
    P(box(1.7, 0.45, 0.05), glass, [0, 1.85, 0.66], [-0.25, 0, 0]), // kaca depan
    ...[-1, 1].map(s => P(box(0.05, 0.42, 1.5), glass, [s * 0.99, 1.85, -0.35])),
    P(box(2.3, 0.22, 0.25), steel, [0, 0.75, 1.92]),            // bumper penabrak
    ...[-0.55, 0, 0.55].map(x => P(box(0.12, 0.6, 0.12), steel, [x, 1.0, 1.95])),
    P(box(2.3, 0.2, 0.2), steel, [0, 0.72, -1.88]),
    ...[-1, 1].flatMap(s => [P(box(0.22, 0.32, 1.1), dark, [s * 1.08, 0.62, 1.15]), P(box(0.22, 0.32, 1.1), dark, [s * 1.08, 0.62, -1.15])]), // spatbor
    P(box(1.5, 0.08, 1.2), dark, [0, 2.22, -0.4]),              // rak atap
    P(cyl(0.38, 0.38, 0.28, 14), dark, [0, 1.35, -1.95], [Math.PI / 2, 0, 0]), // ban serep
  ]), toonMat(0.45, 0.35)));
  const gm = glowMat(1.6), lamp = new THREE.Mesh(merge([...[-0.7, 0.7].map(x => P(box(0.32, 0.16, 0.06), '#fff6d0', [x, 1.25, 1.84]))]), gm); body.add(lamp);
  const blue = new THREE.Mesh(box(0.42, 0.16, 0.26), new THREE.MeshBasicMaterial({ color: new THREE.Color(0.3, 0.6, 2.2) })), red = new THREE.Mesh(box(0.42, 0.16, 0.26), new THREE.MeshBasicMaterial({ color: new THREE.Color(2.2, 0.35, 0.3) }));
  blue.position.set(-0.24, 2.3, 0.15); red.position.set(0.24, 2.3, 0.15); body.add(blue, red);
  const wg = merge([P(cyl(0.46, 0.46, 0.34, 18), dark, [0, 0, 0], [0, 0, Math.PI / 2]), P(cyl(0.22, 0.22, 0.36, 10), steel, [0, 0, 0], [0, 0, Math.PI / 2]), ...[0, 1, 2, 3].map(i => P(box(0.38, 0.07, 0.07), '#3a3f4a', [0, 0, 0], [i * Math.PI / 4, 0, 0]))]);
  const wm = toonMat(0.7, 0.1), wheels = [];
  for (const [x, z] of [[-1.02, 1.15], [1.02, 1.15], [-1.02, -1.15], [1.02, -1.15]]) { const w = new THREE.Mesh(wg, wm); w.position.set(x, 0.46, z); g.add(w); wheels.push(w); }
  g.traverse(o => { if (o.isMesh) { o.castShadow = true; o.receiveShadow = true; } });
  g.userData = { wheels, body, siren: [blue, red], fr: wheels.slice(0, 2) };
  return g;
}
