// Renderer, kamera, dan peta 3D.
import * as THREE from 'three';
import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';
import { LANES, LANE_W, RIVER, WALLS, BUSHES, BASES, MAP_HALF } from './config.js';
import { grassTexture, stoneTexture, basePlateTexture, rng, toonRamp, normalFrom } from './textures.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { EffectComposer } from 'three/addons/postprocessing/EffectComposer.js';
import { RenderPass } from 'three/addons/postprocessing/RenderPass.js';
import { UnrealBloomPass } from 'three/addons/postprocessing/UnrealBloomPass.js';
import { OutputPass } from 'three/addons/postprocessing/OutputPass.js';
import { wallDist, segDist } from './nav.js';
import { S as SET } from './settings.js';

export const W = { cam: { free: false, hold: false, x: 0, z: 0, zoom: 1 }, renderer: null, scene: null, camera: null, camT: new THREE.Vector3(), shake: 0, bushMeshes: [], water: null, quality: 1, dprCap: 2, composer: null, bloom: null, sun: null, post: false, dpr: 1, pxBudget: 2.4e6, dprMin: 1, perf: { good: 0, all: 0, drops: 0 } };
export const RAMP = toonRamp();

export function initWorld(canvas, light = false) {
  // Sangat ringan: tanpa MSAA (paling berat di GPU HP).
  const r = new THREE.WebGLRenderer({ canvas, antialias: !light, powerPreference: 'high-performance' });
  r.outputColorSpace = THREE.SRGBColorSpace;
  r.toneMapping = THREE.ACESFilmicToneMapping; r.toneMappingExposure = 1.08;
  r.shadowMap.enabled = true; r.shadowMap.type = THREE.PCFShadowMap;
  W.renderer = r;
  const s = new THREE.Scene(); W.scene = s;
  s.background = new THREE.Color('#0f2f24');
  s.fog = new THREE.Fog('#123a2a', 70, 140);
  const cam = new THREE.PerspectiveCamera(34, 2, 1, 200); W.camera = cam;
  // cahaya lingkungan (pantulan halus di logam dan kulit) + langit/tanah + matahari berbayang
  const pm = new THREE.PMREMGenerator(r); s.environment = pm.fromScene(new RoomEnvironment(), 0.04).texture; s.environmentIntensity = 0.32; pm.dispose();
  s.add(new THREE.HemisphereLight('#cfe6ff', '#2a4426', 0.85));
  const sun = new THREE.DirectionalLight('#ffeccc', 2.9); sun.position.set(-30, 60, 25);
  sun.castShadow = true; sun.shadow.mapSize.set(1024, 1024);
  const sc = sun.shadow.camera; sc.left = -24; sc.right = 24; sc.top = 22; sc.bottom = -22; sc.near = 5; sc.far = 140;
  sun.shadow.bias = -0.0004; sun.shadow.normalBias = 0.05; s.add(sun, sun.target); W.sun = sun;
  const fill = new THREE.DirectionalLight('#8fc8ff', 0.55); fill.position.set(30, 20, -30); s.add(fill);
  const n0 = s.children.length; buildMap(s);
  // objek peta tidak pernah bergerak: hitung matriksnya sekali, jangan tiap frame
  const bush = new Set(W.bushMeshes.map(b => b.m));
  for (const o of s.children.slice(n0)) if (!bush.has(o)) o.traverse(c => { c.updateMatrix(); c.matrixAutoUpdate = false; c.updateMatrixWorld(true); });
  resize();
}

// Bloom layar penuh mahal di layar besar (34 fps di Mac 1512x945). Default mati; glow memakai sprite aditif.
export function setPost(on) {
  W.post = on;
  if (on && !W.composer) {
    const rt = new THREE.WebGLRenderTarget(1, 1, { type: THREE.HalfFloatType });
    const comp = new EffectComposer(W.renderer, rt);
    comp.addPass(new RenderPass(W.scene, W.camera));
    W.bloom = new UnrealBloomPass(new THREE.Vector2(256, 256), 0.6, 0.45, 0.92); comp.addPass(W.bloom);
    comp.addPass(new OutputPass()); W.composer = comp; resize();
  }
}
// Kualitas dari Pengaturan > Dasar: Sangat ringan (bawaan HP: piksel paling sedikit, tanpa bayangan, efek kecil),
// Hemat (tanpa bayangan, piksel sedikit), Seimbang, Tinggi (piksel penuh + efek maksimal).
export function applyQuality(q) {
  const light = q === 'ringan';
  const shadows = q !== 'hemat' && !light;
  W.pxBudget = light ? 0.55e6 : q === 'hemat' ? 1.1e6 : q === 'tinggi' ? 2.8e6 : 2.4e6;
  W.dprCap = light ? 1 : q === 'hemat' ? 1.25 : 2; W.dprMin = 1;
  W.fxHigh = q === 'tinggi'; W.onQuality && W.onQuality(q);
  if (W.scene) { W.scene.environmentIntensity = light ? 0 : 0.32; }
  const ms = q === 'tinggi' ? 2048 : 1024; if (W.sun && W.sun.shadow.mapSize.x !== ms) { W.sun.shadow.mapSize.set(ms, ms); if (W.sun.shadow.map) { W.sun.shadow.map.dispose(); W.sun.shadow.map = null; } }
  if (W.renderer.shadowMap.enabled !== shadows) { W.renderer.shadowMap.enabled = shadows; W.sun.castShadow = shadows; W.scene.traverse(o => { if (o.material) [].concat(o.material).forEach(m => m.needsUpdate = true); }); }
  setPost(false); resize();
}
// Resolusi: batasi jumlah piksel (layar besar tidak perlu DPR 2 penuh), lalu turunkan otomatis kalau frame berat.
function targetDpr() { const w = innerWidth, h = innerHeight; return Math.max(W.dprMin, Math.min(devicePixelRatio || 1, W.dprCap, Math.sqrt(W.pxBudget / (w * h)))); }
let slowAcc = 0, slowN = 0, cool = 0;
export function adaptQuality(dt) {
  cool -= dt; slowAcc += dt; slowN++;
  if (slowAcc < 1) return;
  const avg = slowAcc / slowN; slowAcc = 0; slowN = 0;
  // catatan kelancaran per detik: dipakai untuk menyarankan grafik lebih HD bila HP-nya kuat
  W.perf.all++; if (avg <= 0.0178) W.perf.good++;
  if (avg > 0.0185 && cool <= 0) {
    W.perf.drops++;
    if (W.dpr > 1.01) { W.dprCap = Math.max(1, W.dpr - 0.25); resize(); cool = 2; }
    else if (!W.fxLow && avg > 0.021) { W.fxLow = true; W.onFxLow && W.onFxLow(); cool = 2; }
    else if (W.renderer.shadowMap.enabled && avg > 0.022) { W.renderer.shadowMap.enabled = false; W.sun.castShadow = false; W.scene.traverse(o => { if (o.material) [].concat(o.material).forEach(m => m.needsUpdate = true); }); cool = 3; }
    // HP paling lemah: kelancaran nomor satu, jadi resolusi boleh turun di bawah 1x (sampai 0,6x)
    else if (W.dprMin > 0.6) { W.dprMin = Math.max(0.6, W.dprMin - 0.1); W.dprCap = Math.min(W.dprCap, W.dprMin); resize(); cool = 2; }
  }
}
export function resize() {
  const r = W.renderer; if (!r) return;
  const w = innerWidth, h = innerHeight;
  W.dpr = targetDpr(); r.setPixelRatio(W.dpr);
  r.setSize(w, h, false);
  if (W.composer) { W.composer.setPixelRatio(r.getPixelRatio()); W.composer.setSize(w, h); }
  W.camera.aspect = w / h;
  // Portrait: mundurkan kamera supaya lebar pandang cukup.
  W.camera.fov = w / h < 1 ? 52 : 34;
  W.camera.updateProjectionMatrix();
}

const CAM_OFF = new THREE.Vector3(0, 21.5, 13.5);
const offV = new THREE.Vector3();
// Kamera: ikut hero, atau bebas (digeser lewat minimap, seret layar, tepi layar, tombol tengah mouse).
export function camPan(dx, dz) { const C = W.cam; if (!C.free) { C.free = true; C.x = W.camT.x; C.z = W.camT.z + 1.2; } C.x = Math.max(-58, Math.min(58, C.x + dx)); C.z = Math.max(-58, Math.min(58, C.z + dz)); }
export function camLook(x, z) { const C = W.cam; C.free = true; C.x = Math.max(-58, Math.min(58, x)); C.z = Math.max(-58, Math.min(58, z)); }
export function camLock() { W.cam.free = false; W.cam.hold = false; }
export function updateCamera(x, z, dt, snap) {
  const C = W.cam; if (C.free) { x = C.x; z = C.z; }
  const tgt = new THREE.Vector3(x, 0, z - 1.2);
  if (snap) W.camT.copy(tgt); else W.camT.lerp(tgt, 1 - Math.exp(-dt * (C.free ? 14 : 9)));
  // jarak kamera (Pengaturan > Interface): sudut pandang lebih luas
  const zw = SET.camDist || 1; C.zoom = snap ? zw : C.zoom + (zw - C.zoom) * Math.min(1, dt * 6);
  if (W.sun && Math.abs((W.sun.shadow.camera.right / 24) - C.zoom) > 0.02) { const sc = W.sun.shadow.camera, k = C.zoom; sc.left = -24 * k; sc.right = 24 * k; sc.top = 22 * k; sc.bottom = -22 * k; sc.updateProjectionMatrix(); }
  const c = W.camera; c.position.copy(W.camT).add(offV.copy(CAM_OFF).multiplyScalar(C.zoom));
  if (W.shake > 0) { const k = W.shake; c.position.x += (Math.random() - 0.5) * k; c.position.y += (Math.random() - 0.5) * k * 0.6; c.position.z += (Math.random() - 0.5) * k; W.shake = Math.max(0, W.shake - dt * 3.2); }
  c.lookAt(W.camT);
  // bayangan matahari mengikuti area kamera
  // dikunci ke grid texel peta bayangan supaya tepi bayangan tidak bergetar saat kamera bergerak
  if (W.sun) { const g = (W.sun.shadow.camera.right * 2) / W.sun.shadow.mapSize.x * 2, sx = Math.round(W.camT.x / g) * g, sz = Math.round(W.camT.z / g) * g; W.sun.target.position.set(sx, 0, sz); W.sun.position.set(sx - 30, 60, sz + 25); }
}
export function renderFrame() { if (W.post && W.composer) W.composer.render(); else W.renderer.render(W.scene, W.camera); }


// Instancing per petak 26 m: tiap petak punya bounding sphere sendiri, jadi pohon/batu di luar layar tidak digambar sama sekali.
function chunked(geo, mat, list, place, s, opt = {}) {
  const CH = 26, cells = new Map();
  list.forEach(it => { const k = Math.floor(it[0] / CH) + ',' + Math.floor(it[1] / CH); (cells.get(k) || cells.set(k, []).get(k)).push(it); });
  const m = new THREE.Matrix4();
  for (const items of cells.values()) {
    const im = new THREE.InstancedMesh(geo, mat, items.length);
    items.forEach((it, k) => { place(it, m, im, k); im.setMatrixAt(k, m); });
    im.receiveShadow = !!opt.recv; im.computeBoundingSphere(); s.add(im);
  }
}

// ---------- geometri bantu ----------
function resample(pts, step) {
  const out = [];
  for (let i = 0; i < pts.length - 1; i++) {
    const [ax, az] = pts[i], [bx, bz] = pts[i + 1], L = Math.hypot(bx - ax, bz - az), n = Math.max(1, Math.round(L / step));
    for (let k = 0; k < n; k++) out.push([ax + (bx - ax) * k / n, az + (bz - az) * k / n]);
  }
  out.push(pts[pts.length - 1]);
  return out;
}
// Pita mengikuti polyline. cols: [u, alpha] melintang.
function ribbon(pts, w, y, cols, vScale = 1) {
  const P = resample(pts, 1.5), pos = [], uv = [], col = [], idx = [];
  let dist = 0;
  for (let i = 0; i < P.length; i++) {
    const a = P[Math.max(0, i - 1)], b = P[Math.min(P.length - 1, i + 1)];
    let tx = b[0] - a[0], tz = b[1] - a[1]; const l = Math.hypot(tx, tz) || 1; tx /= l; tz /= l;
    let m = 1;
    if (i > 0 && i < P.length - 1) {
      const d1x = P[i][0] - P[i - 1][0], d1z = P[i][1] - P[i - 1][1], l1 = Math.hypot(d1x, d1z) || 1;
      m = 1 / Math.max(0.5, (d1x / l1) * tx + (d1z / l1) * tz);
    }
    if (i > 0) dist += Math.hypot(P[i][0] - P[i - 1][0], P[i][1] - P[i - 1][1]);
    const nx = -tz, nz = tx;
    for (const [u, al] of cols) {
      const o = (u - 0.5) * w * m;
      pos.push(P[i][0] + nx * o, y, P[i][1] + nz * o); uv.push(u * vScale, dist / w * vScale); col.push(1, 1, 1, al);
    }
  }
  const C = cols.length;
  for (let i = 0; i < P.length - 1; i++) for (let k = 0; k < C - 1; k++) {
    const a = i * C + k, b = a + 1, c = a + C, d = c + 1; idx.push(a, b, c, b, d, c);
  }
  const g = new THREE.BufferGeometry();
  g.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
  g.setAttribute('uv', new THREE.Float32BufferAttribute(uv, 2));
  g.setAttribute('color', new THREE.Float32BufferAttribute(col, 4));
  g.setIndex(idx); g.computeVertexNormals();
  return g;
}
function noise2(x, z) { return Math.sin(x * 0.21 + Math.cos(z * 0.17) * 2) * 0.5 + Math.sin(z * 0.13 - x * 0.07) * 0.5 + Math.sin((x + z) * 0.37) * 0.25; }
function laneDist(x, z) { let m = 1e9; for (const k in LANES) { const p = LANES[k]; for (let i = 0; i < p.length - 1; i++) m = Math.min(m, segDist(x, z, p[i][0], p[i][1], p[i + 1][0], p[i + 1][1])); } return m; }
export function riverDist(x, z) { let m = 1e9; const p = RIVER.pts; for (let i = 0; i < p.length - 1; i++) m = Math.min(m, segDist(x, z, p[i][0], p[i][1], p[i + 1][0], p[i + 1][1])); return m; }
export { laneDist };

function rockGeo(seed) {
  const g = new THREE.IcosahedronGeometry(1, 1), R = rng(seed), p = g.attributes.position;
  const map = new Map();
  for (let i = 0; i < p.count; i++) {
    const key = `${p.getX(i).toFixed(3)},${p.getY(i).toFixed(3)},${p.getZ(i).toFixed(3)}`;
    if (!map.has(key)) map.set(key, 0.78 + R() * 0.4);
    const k = map.get(key); p.setXYZ(i, p.getX(i) * k, p.getY(i) * k * 0.85, p.getZ(i) * k);
  }
  g.computeVertexNormals();
  const col = [];
  for (let i = 0; i < p.count; i++) { const y = p.getY(i); const top = y > 0.45; col.push(...(top ? [0.17, 0.33, 0.16] : y > 0 ? [0.34, 0.33, 0.31] : [0.24, 0.24, 0.27])); }
  g.setAttribute('color', new THREE.Float32BufferAttribute(col, 3));
  return g;
}
// Pohon berdaun lebat: daun dari beberapa gumpalan bergradasi (gelap di bawah, terang di atas).
function foliage(r, R, cy, cols) {
  const g = new THREE.IcosahedronGeometry(r, 1), p = g.attributes.position;
  for (let i = 0; i < p.count; i++) { const k = 0.85 + R() * 0.3; p.setXYZ(i, p.getX(i) * k, p.getY(i) * k * 0.82, p.getZ(i) * k); }
  const out = ni(g), q = out.attributes.position, col = new Float32Array(q.count * 3);
  for (let i = 0; i < q.count; i++) { const t = Math.min(1, Math.max(0, (q.getY(i) / r + 1) / 2)), j = (R() - 0.5) * 0.04; const [a, b] = cols; col.set([a[0] + (b[0] - a[0]) * t + j, a[1] + (b[1] - a[1]) * t + j, a[2] + (b[2] - a[2]) * t], i * 3); }
  out.setAttribute('color', new THREE.BufferAttribute(col, 3)); out.computeVertexNormals();
  return out;
}
function treeGeo(seed) {
  const R = rng(seed), parts = [];
  const trunk = new THREE.CylinderGeometry(0.16, 0.3, 1.9, 8); trunk.translate(0, 0.95, 0); paint(trunk, [0.33, 0.22, 0.14]); parts.push(ni(trunk));
  for (let i = 0; i < 3; i++) { const root = new THREE.ConeGeometry(0.14, 0.6, 5); root.rotateZ(1.1); root.rotateY(i * 2.1); root.translate(Math.cos(i * 2.1) * 0.25, 0.15, -Math.sin(i * 2.1) * 0.25); paint(root, [0.3, 0.2, 0.13]); parts.push(ni(root)); }
  const blobs = [[0, 2.3, 0, 1.25], [0.6, 2.0, 0.3, 0.85], [-0.55, 2.1, -0.25, 0.9], [0.1, 3.0, -0.1, 0.95], [-0.2, 2.6, 0.55, 0.75]];
  for (const [x, y, z, r] of blobs) { const f = foliage(r, R, y, [[0.05, 0.2, 0.12], [0.2, 0.46, 0.22]]); f.translate(x, y, z); parts.push(f); }
  return mergeGeometries(parts);
}
function pineGeo(seed) {
  const R = rng(seed), parts = [];
  const trunk = new THREE.CylinderGeometry(0.12, 0.24, 1.6, 7); trunk.translate(0, 0.8, 0); paint(trunk, [0.3, 0.2, 0.13]); parts.push(ni(trunk));
  for (let i = 0; i < 4; i++) {
    const r = 1.35 - i * 0.28, c = new THREE.ConeGeometry(r, 1.25, 9, 1); const p = c.attributes.position;
    for (let k = 0; k < p.count; k++) if (p.getY(k) < 0) { const j = 0.88 + R() * 0.24; p.setX(k, p.getX(k) * j); p.setZ(k, p.getZ(k) * j); p.setY(k, p.getY(k) - R() * 0.12); }
    const g = ni(c); g.translate(0, 1.7 + i * 0.68, 0);
    const q = g.attributes.position, col = new Float32Array(q.count * 3);
    for (let k = 0; k < q.count; k++) { const t = (q.getY(k) - (1.05 + i * 0.68)) / 1.25; col.set([0.04 + t * 0.08, 0.17 + t * 0.2 + i * 0.02, 0.13 + t * 0.06], k * 3); }
    g.setAttribute('color', new THREE.BufferAttribute(col, 3)); g.computeVertexNormals(); parts.push(g);
  }
  return mergeGeometries(parts);
}
export const ni = g => g.index ? g.toNonIndexed() : g;
export function paint(g, rgb) { const n = g.attributes.position.count, a = new Float32Array(n * 3); for (let i = 0; i < n; i++) a.set(rgb, i * 3); g.setAttribute('color', new THREE.BufferAttribute(a, 3)); return g; }

function buildMap(s) {
  const R = rng(42);
  // ---- tanah ----
  const S = 200, seg = 160;
  const gg = new THREE.PlaneGeometry(S, S, seg, seg); gg.rotateX(-Math.PI / 2);
  const p = gg.attributes.position, col = new Float32Array(p.count * 3);
  for (let i = 0; i < p.count; i++) {
    const x = p.getX(i), z = p.getZ(i), n = noise2(x, z);
    let r = 0.86 + n * 0.12, g = 0.94 + n * 0.08, b = 0.9 + n * 0.1;
    const out = Math.max(Math.abs(x), Math.abs(z)) - (MAP_HALF - 3);
    if (out > 0) { const k = Math.min(1, out / 6); r *= 1 - 0.45 * k; g *= 1 - 0.35 * k; b *= 1 - 0.2 * k; }
    const ld = laneDist(x, z); if (ld > LANE_W * 0.6 && out <= 0) { const k = Math.min(1, (ld - LANE_W * 0.6) / 8); r *= 1 - 0.16 * k; g *= 1 - 0.1 * k; b *= 1 - 0.02 * k; }
    const wd = wallDist(x, z); if (wd < 3) { const k = 1 - Math.max(0, wd) / 3; r *= 1 - 0.3 * k; g *= 1 - 0.2 * k; b *= 1 - 0.1 * k; }
    const rd = riverDist(x, z); if (rd < RIVER.w * 0.5 + 2) { const k = Math.min(1, (RIVER.w * 0.5 + 2 - rd) / 3); r *= 1 - 0.25 * k; g *= 1 - 0.1 * k; b *= 1 + 0.15 * k; p.setY(i, -0.6 * k); }
    col[i * 3] = r; col[i * 3 + 1] = g; col[i * 3 + 2] = b;
  }
  gg.setAttribute('color', new THREE.BufferAttribute(col, 3)); gg.computeVertexNormals();
  const gt = grassTexture();
  const ground = new THREE.Mesh(gg, new THREE.MeshStandardMaterial({ map: gt, normalMap: normalFrom(gt, 2.2), normalScale: new THREE.Vector2(0.8, 0.8), vertexColors: true, roughness: 0.95, metalness: 0 }));
  ground.receiveShadow = true; s.add(ground);

  // ---- lane batu ----
  const st = stoneTexture();
  const stN = normalFrom(st, 3.2);
  const laneMat = new THREE.MeshStandardMaterial({ map: st, normalMap: stN, vertexColors: true, roughness: 0.88, metalness: 0, transparent: true, depthWrite: false, polygonOffset: true, polygonOffsetFactor: -2 });
  const edgeMat = new THREE.MeshStandardMaterial({ color: '#7a6a48', vertexColors: true, roughness: 0.95, transparent: true, depthWrite: false, polygonOffset: true, polygonOffsetFactor: -1 });
  for (const k in LANES) {
    const pts = LANES[k];
    const e1 = new THREE.Mesh(ribbon(pts, LANE_W + 2.4, 0.02, [[0, 0], [0.1, 0.85], [0.9, 0.85], [1, 0]]), edgeMat); e1.receiveShadow = true; s.add(e1);
    const l1 = new THREE.Mesh(ribbon(pts, LANE_W, 0.04, [[0, 0], [0.08, 1], [0.92, 1], [1, 0]], 1.6), laneMat); l1.receiveShadow = true; s.add(l1);
  }
  // sudut lane dibulatkan
  for (const [x, z] of [[-50, -50], [50, 50]]) {
    const c = new THREE.Mesh(new THREE.CircleGeometry(LANE_W * 0.62, 32).rotateX(-Math.PI / 2), new THREE.MeshStandardMaterial({ map: st, normalMap: stN, roughness: 0.88, transparent: true, opacity: 0.95, depthWrite: false, polygonOffset: true, polygonOffsetFactor: -3 }));
    c.position.set(x, 0.05, z); c.receiveShadow = true; s.add(c);
  }

  // ---- sungai ----
  const bank = new THREE.Mesh(ribbon(RIVER.pts, RIVER.w + 3, -0.25, [[0, 0], [0.12, 0.9], [0.88, 0.9], [1, 0]]), new THREE.MeshStandardMaterial({ color: '#8d8058', vertexColors: true, roughness: 1, transparent: true, depthWrite: false }));
  s.add(bank);
  const wmat = new THREE.ShaderMaterial({
    transparent: true, depthWrite: false,
    uniforms: { t: { value: 0 } },
    vertexShader: `varying vec2 vUv; varying vec3 vW; void main(){ vUv=uv; vec4 w=modelMatrix*vec4(position,1.); vW=w.xyz; gl_Position=projectionMatrix*viewMatrix*w; }`,
    fragmentShader: `uniform float t; varying vec2 vUv; varying vec3 vW;
      float h(vec2 p){return fract(sin(dot(p,vec2(127.1,311.7)))*43758.5453);}
      float n(vec2 p){vec2 i=floor(p),f=fract(p);f=f*f*(3.-2.*f);return mix(mix(h(i),h(i+vec2(1,0)),f.x),mix(h(i+vec2(0,1)),h(i+vec2(1,1)),f.x),f.y);}
      void main(){
        float e=abs(vUv.x-.5)*2.;
        vec2 p=vW.xz*.35; float w=n(p+vec2(t*.35,t*.5))*.6+n(p*2.3-vec2(t*.6,t*.2))*.4;
        // normal permukaan dari turunan noise -> kilau matahari dan pantulan langit
        float ex=.15; float wx=n(p+vec2(ex,0.)+vec2(t*.35,t*.5))-n(p-vec2(ex,0.)+vec2(t*.35,t*.5)); float wz=n(p+vec2(0.,ex)+vec2(t*.35,t*.5))-n(p-vec2(0.,ex)+vec2(t*.35,t*.5));
        vec3 N=normalize(vec3(-wx*1.6,1.,-wz*1.6)); vec3 V=normalize(cameraPosition-vW); vec3 L=normalize(vec3(-.45,.85,.3));
        float spec=pow(max(dot(reflect(-L,N),V),0.),90.)*2.2; float fres=pow(1.-max(dot(N,V),0.),3.);
        vec3 deep=vec3(.04,.28,.42), sh=vec3(.16,.62,.7);
        vec3 c=mix(deep,sh,smoothstep(.2,1.,e)+w*.25);
        c=mix(c,vec3(.55,.78,.95),fres*.45); c+=vec3(1.,.95,.85)*spec;
        float sp=smoothstep(.72,.8,w); c+=sp*.25;
        float foam=smoothstep(.78,.95,e+w*.12); c=mix(c,vec3(.9,.98,1.),foam*.7);
        float a=(1.-smoothstep(.93,1.,e))*.9;
        gl_FragColor=vec4(c,a);
        #include <colorspace_fragment>
      }`,
  });
  const water = new THREE.Mesh(ribbon(RIVER.pts, RIVER.w, -0.12, [[0, 1], [0.5, 1], [1, 1]]), wmat);
  s.add(water); W.water = wmat;

  // ---- markas ----
  BASES.forEach((b, team) => {
    const bp = basePlateTexture(team);
    const plate = new THREE.Mesh(new THREE.CircleGeometry(11, 64).rotateX(-Math.PI / 2), new THREE.MeshStandardMaterial({ map: bp, normalMap: normalFrom(bp, 2.5), roughness: 0.7, metalness: 0.1, transparent: true, depthWrite: false, polygonOffset: true, polygonOffsetFactor: -4 }));
    plate.position.set(b.x, 0.06, b.z); plate.receiveShadow = true; s.add(plate);
    const fc = team ? '#ff5a66' : '#4dc3ff';
    const fountain = new THREE.Mesh(new THREE.RingGeometry(2.2, 2.8, 64).rotateX(-Math.PI / 2), new THREE.MeshBasicMaterial({ color: new THREE.Color(fc).multiplyScalar(2.2), transparent: true, opacity: 0.8, blending: THREE.AdditiveBlending, depthWrite: false }));
    fountain.position.set(b.fountain.x, 0.1, b.fountain.z); s.add(fountain);
  });

  // ---- tebing, pohon ----
  const rockGeos = [rockGeo(1), rockGeo(2), rockGeo(3)];
  const treeG = [treeGeo(5), pineGeo(9)];
  const rockMat = new THREE.MeshStandardMaterial({ vertexColors: true, flatShading: true, roughness: 0.92, metalness: 0 });
  const treeMat = new THREE.MeshStandardMaterial({ vertexColors: true, flatShading: true, roughness: 0.85, metalness: 0 });
  const rocks = [[], [], []], trees = [[], []];
  const addRock = (x, z, sc, h = 1) => rocks[(R() * 3) | 0].push([x, z, sc, h, R() * 6.28]);
  const addTree = (x, z, sc) => trees[(R() * 2) | 0].push([x, z, sc, R() * 6.28]);
  for (const w of WALLS) {
    const L = Math.hypot(w.b[0] - w.a[0], w.b[1] - w.a[1]), n = Math.max(2, Math.ceil(L / 1.1));
    const tx = (w.b[0] - w.a[0]) / (L || 1), tz = (w.b[1] - w.a[1]) / (L || 1), nx = -tz, nz = tx;
    for (let i = 0; i <= n; i++) {
      const t = i / n, cx = w.a[0] + (w.b[0] - w.a[0]) * t, cz = w.a[1] + (w.b[1] - w.a[1]) * t;
      for (const sd of [-1, 1]) addRock(cx + nx * sd * (w.r - 0.5) + (R() - 0.5) * 0.6, cz + nz * sd * (w.r - 0.5) + (R() - 0.5) * 0.6, 1.0 + R() * 0.7, 1.1);
      addRock(cx, cz, w.r * 0.85, 0.8);
      if (i % 3 === 1) addTree(cx + (R() - 0.5), cz + (R() - 0.5), 0.85 + R() * 0.35);
    }
    for (const e of [w.a, w.b]) for (let k = 0; k < 5; k++) { const a = k / 5 * 6.28; addRock(e[0] + Math.cos(a) * (w.r - 0.6), e[1] + Math.sin(a) * (w.r - 0.6), 0.9 + R() * 0.7, 1.2); }
  }
  // hutan pinggir peta
  for (let x = -78; x <= 78; x += 2.6) for (let z = -78; z <= 78; z += 2.6) {
    const m = Math.max(Math.abs(x), Math.abs(z)); if (m < MAP_HALF - 2.5) continue;
    const jx = x + (R() - 0.5) * 2, jz = z + (R() - 0.5) * 2;
    // sisi selatan dekat kamera: hanya batu rendah supaya tidak menutupi pandangan
    if (jz > MAP_HALF - 4) { if (jz < MAP_HALF + 6 && R() < 0.6) addRock(jx, jz, 0.9 + R() * 0.6, 0.6); continue; }
    if (R() < 0.7) addTree(jx, jz, 1.4 + R() * 0.9); else addRock(jx, jz, 1.2 + R(), 1.2);
  }
  { const q = new THREE.Quaternion(), sc = new THREE.Vector3(), Y = new THREE.Vector3(0, 1, 0), P0 = new THREE.Vector3();
    rockGeos.forEach((g, i) => chunked(g, rockMat, rocks[i], ([x, z, s1, h, r], m) => { q.setFromAxisAngle(Y, r); sc.set(s1, s1 * h, s1); m.compose(P0.set(x, s1 * 0.35, z), q, sc); }, s, { recv: true }));
    treeG.forEach((g, i) => chunked(g, treeMat, trees[i], ([x, z, s1, r], m) => { q.setFromAxisAngle(Y, r); sc.set(s1, s1, s1); m.compose(P0.set(x, 0.3, z), q, sc); }, s, { recv: true })); }

  // ---- semak ----
  const bushMat = new THREE.MeshStandardMaterial({ vertexColors: true, flatShading: true, roughness: 0.8, transparent: true, opacity: 1 });
  for (const [bx, bz, br] of BUSHES) {
    const parts = [], n = Math.round(br * 5);
    for (let i = 0; i < n; i++) {
      const a = R() * 6.28, d = Math.sqrt(R()) * (br - 0.5);
      const b = new THREE.IcosahedronGeometry(0.55 + R() * 0.35, 0); b.scale(1, 1.3, 1);
      b.translate(Math.cos(a) * d, 0.55, Math.sin(a) * d);
      paint(b, R() < 0.5 ? [0.2, 0.46, 0.2] : [0.28, 0.55, 0.22]); parts.push(ni(b));
      const blade = new THREE.ConeGeometry(0.16, 1.4 + R() * 0.6, 4); blade.rotateZ((R() - 0.5) * 0.6); blade.translate(Math.cos(a) * d * 1.05, 0.9, Math.sin(a) * d * 1.05); paint(blade, [0.34, 0.62, 0.25]); parts.push(ni(blade));
    }
    const m = new THREE.Mesh(mergeGeometries(parts), bushMat.clone()); m.position.set(bx, 0, bz); m.receiveShadow = true; s.add(m);
    W.bushMeshes.push({ m, x: bx, z: bz, r: br });
  }

  // ---- rumput hias dan bunga ----
  const tuft = new THREE.ConeGeometry(0.1, 0.7, 3); tuft.translate(0, 0.3, 0);
  const tufts = [];
  for (let i = 0; i < 1800; i++) {
    const x = (R() - 0.5) * 112, z = (R() - 0.5) * 112;
    if (laneDist(x, z) < LANE_W * 0.55 || riverDist(x, z) < RIVER.w * 0.6 || wallDist(x, z) < 0.3) continue;
    if (Math.hypot(x - BASES[0].x, z - BASES[0].z) < 12 || Math.hypot(x - BASES[1].x, z - BASES[1].z) < 12) continue;
    tufts.push([x, z]);
  }
  const tmat = new THREE.MeshStandardMaterial({ color: '#6cbf4f', roughness: 0.9 }), q4 = new THREE.Quaternion(), v4 = new THREE.Vector3(), s4 = new THREE.Vector3(), e4 = new THREE.Euler(), col4 = new THREE.Color();
  chunked(tuft, tmat, tufts, ([x, z], m, im, k) => { q4.setFromEuler(e4.set((R() - 0.5) * 0.5, R() * 6, (R() - 0.5) * 0.5)); const sc = 0.6 + R() * 0.9; m.compose(v4.set(x, 0, z), q4, s4.set(sc, sc, sc)); im.setColorAt(k, col4.setHSL(0.27 + R() * 0.06, 0.5, 0.35 + R() * 0.15)); }, s);
}

export function updateWorld(t, playerPos) {
  if (W.water) W.water.uniforms.t.value = t;
  for (const b of W.bushMeshes) {
    const inside = playerPos && Math.hypot(playerPos.x - b.x, playerPos.z - b.z) < b.r + 0.3;
    const target = inside ? 0.45 : 1; b.m.material.opacity += (target - b.m.material.opacity) * 0.2;
    b.m.material.depthWrite = b.m.material.opacity > 0.95;
  }
}
