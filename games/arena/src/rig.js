// Auto-rig untuk model statis (GLB TRELLIS): deteksi kepala, bahu, tangan, kaki dari bentuk mesh,
// buat kerangka 17 tulang + bobot kulit, lalu animasi prosedural berpegas (lari, serang, skill, reaksi).
// Tanpa Mixamo. Model menghadap +z, sumbu +x = sisi kiri karakter.
import * as THREE from 'three';
import { HEROES } from './config.js';

const sm = (a, b, x) => { const t = Math.max(0, Math.min(1, (x - a) / (b - a))); return t * t * (3 - 2 * t); };
const NAMES = ['root', 'hips', 'spine', 'chest', 'neck', 'head', 'uArmL', 'lArmL', 'handL', 'uArmR', 'lArmR', 'handR', 'uLegL', 'lLegL', 'footL', 'uLegR', 'lLegR', 'footR'];
const IDX = Object.fromEntries(NAMES.map((n, i) => [n, i]));
const PARENT = { hips: 'root', spine: 'hips', chest: 'spine', neck: 'chest', head: 'neck', uArmL: 'chest', lArmL: 'uArmL', handL: 'lArmL', uArmR: 'chest', lArmR: 'uArmR', handR: 'lArmR', uLegL: 'hips', lLegL: 'uLegL', footL: 'lLegL', uLegR: 'hips', lLegR: 'uLegR', footR: 'lLegR' };

function pct(arr, p) { if (!arr.length) return 0; const a = arr.slice().sort((x, y) => x - y); return a[Math.min(a.length - 1, Math.floor(p * a.length))]; }

// wrap: Group hasil normalize() (tinggi = H, kaki di y=0). Mengembalikan wrap baru berisi SkinnedMesh, atau null.
// Koreksi manual bila deteksi otomatis keliru (dicek lewat qc/rigpose.mjs). w: sisi tangan senjata (+1 = sumbu +x).
// w: sisi senjata (1 = kiri), ag: pengali jangkauan bobot lengan (lengan rapat ke badan = kecil)
const FIX = { arka: { w: 1 }, wanara: {} };
export function autoRig(wrap, H, key) {
  wrap.updateMatrixWorld(true);
  const meshes = []; wrap.traverse(o => { if (o.isMesh && !o.isSkinnedMesh) meshes.push(o); });
  if (meshes.length !== 1) return null;
  const mesh = meshes[0], geo = mesh.geometry.clone().applyMatrix4(mesh.matrixWorld);
  const P = geo.attributes.position, N = P.count;
  smoothNormals(geo);
  // ---- landmark ----
  const band = (y0, y1) => { const r = []; for (let i = 0; i < N; i++) { const y = P.getY(i) / H; if (y >= y0 && y < y1) r.push(i); } return r; };
  // pusat badan: mulai dari kepala (senjata tipis tidak menggeser median), lalu dipersempit di dada
  const hb = band(0.8, 0.95), cx0 = pct(hb.map(i => P.getX(i)), 0.5), cz0 = pct(hb.map(i => P.getZ(i)), 0.5);
  const tb = band(0.55, 0.72).filter(i => Math.abs(P.getX(i) - cx0) < 0.13 * H && Math.abs(P.getZ(i) - cz0) < 0.2 * H);
  const cx = tb.length > 50 ? pct(tb.map(i => P.getX(i)), 0.5) : cx0, cz = tb.length > 50 ? pct(tb.map(i => P.getZ(i)), 0.5) : cz0;
  let top = 0; for (let i = 0; i < N; i++) if (Math.abs(P.getX(i) - cx) < 0.06 * H && Math.abs(P.getZ(i) - cz) < 0.12 * H) top = Math.max(top, P.getY(i));
  const hc = Math.max(0.8 * H, Math.min(H, top)); // tinggi badan tanpa senjata di atas kepala
  const J = { hipY: 0.5 * hc, spineY: 0.6 * hc, chestY: 0.71 * hc, shY: 0.785 * hc, neckY: 0.83 * hc, headY: 0.865 * hc, kneeY: 0.275 * hc, ankY: 0.065 * hc };
  const lb = band(0.08 * hc / H, 0.2 * hc / H).filter(i => Math.abs(P.getX(i) - cx) < 0.16 * hc);
  const legX0 = s => pct(lb.map(i => (P.getX(i) - cx) * s).filter(d => d > 0.01 * hc && d < 0.14 * hc), 0.5) || 0.065 * hc;
  const legAvg = Math.max(0.05 * hc, Math.min(0.09 * hc, (legX0(1) + legX0(-1)) / 2)), legX = () => legAvg;
  const shLat = 0.105 * hc;
  const ab = band(0.3 * hc / H, 0.8 * hc / H);
  const side = s => {
    const L = ab.map(i => { const v = (P.getX(i) - cx) * s; return v > 0.45 * hc ? 0 : v; }), p98 = pct(L, 0.985);
    if (p98 < shLat * 1.35) return { hand: new THREE.Vector3(cx + s * (shLat + 0.05 * hc), 0.5 * hc, cz), lat: shLat + 0.05 * hc, ok: false };
    let sx = 0, sy = 0, sz = 0, n = 0; ab.forEach((i, k) => { if (L[k] >= p98 - 0.03 * hc) { sx += P.getX(i); sy += P.getY(i); sz += P.getZ(i); n++; } });
    const hand = new THREE.Vector3(sx / n, sy / n, sz / n);
    return { hand, lat: (hand.x - cx) * s, ok: true };
  };
  const SL = side(1), SR = side(-1);
  // sisi senjata: kolom panjang (pedang/tombak) yang melewati tangan ke atas atau ke bawah
  const wcount = (S, s) => { if (!S.ok) return [-1, -1]; let a = 0, b = 0; for (let i = 0; i < N; i++) { const y = P.getY(i), L = (P.getX(i) - cx) * s; if (L < 0.6 * S.lat || Math.abs(y - S.hand.y) < 0.15 * hc) continue; if (Math.abs(P.getX(i) - S.hand.x) < 0.06 * hc && Math.abs(P.getZ(i) - S.hand.z) < 0.2 * hc) a++; if (Math.hypot(P.getX(i) - S.hand.x, P.getZ(i) - S.hand.z) < 0.1 * hc) b++; } return [a, b]; };
  const WL = wcount(SL, 1), WR = wcount(SR, -1);
  const wSide = FIX[key]?.w || (WL[0] + WL[1] >= WR[0] + WR[1] ? 1 : -1);
  // kolom senjata (bilah/gagang di luar siluet badan) -> ikut tangan sepenuhnya
  const WS = wSide > 0 ? SL : SR, qx = [], qz = [];
  for (let i = 0; i < N; i++) { const y = P.getY(i), L = (P.getX(i) - cx) * wSide; if (L > legAvg + 0.06 * hc && (y < J.hipY - 0.05 * hc || y > J.shY + 0.05 * hc) && Math.hypot(P.getX(i) - WS.hand.x, P.getZ(i) - WS.hand.z) < 0.12 * hc) { qx.push(P.getX(i)); qz.push(P.getZ(i)); } }
  const wcol = qx.length > 30 ? { x: pct(qx, 0.5), z: pct(qz, 0.5) } : null;
  // ---- tulang (posisi dunia) ----
  const pos = {}, lx = legX(1), rx = legX(-1);
  pos.root = [cx, 0, cz]; pos.hips = [cx, J.hipY, cz]; pos.spine = [cx, J.spineY, cz]; pos.chest = [cx, J.chestY, cz]; pos.neck = [cx, J.neckY, cz]; pos.head = [cx, J.headY, cz];
  for (const [s, S, k] of [[1, SL, 'L'], [-1, SR, 'R']]) {
    const sh = new THREE.Vector3(cx + s * shLat, J.shY, cz), hd = S.hand.clone(); hd.y = Math.min(hd.y, J.shY - 0.08 * hc);
    const el = sh.clone().lerp(hd, 0.5); el.z -= 0.02 * hc;
    pos['uArm' + k] = sh.toArray(); pos['lArm' + k] = el.toArray(); pos['hand' + k] = hd.toArray();
    const hx = cx + s * (s > 0 ? lx : rx);
    pos['uLeg' + k] = [hx, J.hipY - 0.03 * hc, cz]; pos['lLeg' + k] = [hx, J.kneeY, cz + 0.01 * hc]; pos['foot' + k] = [hx, J.ankY, cz - 0.01 * hc];
  }
  const bones = NAMES.map(n => { const b = new THREE.Bone(); b.name = 'rg_' + n; return b; });
  NAMES.forEach((n, i) => { const p = pos[n], pp = PARENT[n] ? pos[PARENT[n]] : [0, 0, 0]; bones[i].position.set(p[0] - pp[0], p[1] - pp[1], p[2] - pp[2]); if (PARENT[n]) bones[IDX[PARENT[n]]].add(bones[i]); });
  // ---- bobot kulit ----
  const si = new Uint16Array(N * 4), sw = new Float32Array(N * 4), V = new THREE.Vector3(), A = new THREE.Vector3(), B = new THREE.Vector3();
  const seg = (p, a, b) => { A.fromArray(a); B.fromArray(b); const ab2 = B.sub(A), t = Math.max(-0.5, Math.min(1.5, V.copy(p).sub(A).dot(ab2) / ab2.lengthSq())); return t; };
  const C = new THREE.Vector3(), dseg = (p, a, b) => { A.fromArray(a); B.fromArray(b); const ab2 = B.clone().sub(A), t = Math.max(0, Math.min(1, C.copy(p).sub(A).dot(ab2) / ab2.lengthSq())); return C.copy(A).addScaledVector(ab2, t).distanceTo(p); };
  const torsoC = [['hips', J.hipY + 0.02 * hc], ['spine', J.spineY + 0.03 * hc], ['chest', J.chestY + 0.04 * hc], ['neck', J.neckY + 0.01 * hc], ['head', J.headY + 0.04 * hc]];
  const pt = new THREE.Vector3();
  for (let i = 0; i < N; i++) {
    const x = P.getX(i), y = P.getY(i), z = P.getZ(i), dx = x - cx, w = {};
    const add = (n, v) => { if (v > 1e-4) w[n] = (w[n] || 0) + v; };
    pt.set(x, y, z);
    // senjata/tangan jauh
    let rest = 1;
    for (const [s, S, k] of [[1, SL, 'L'], [-1, SR, 'R']]) {
      if (!S.ok || rest <= 0) continue;
      const L = dx * s, col = 1 - sm(0.06 * hc, 0.11 * hc, Math.hypot(x - S.hand.x, z - S.hand.z));
      const dcol = wcol ? Math.hypot(x - wcol.x, z - wcol.z) : 9;
      // (senjata panjang) lateral jauh hanya dianggap tangan bila dekat tinggi tangan atau kolom senjata: ekor/kain yang melebar tetap ikut badan
      const latG = wcol ? Math.max(1 - sm(0.1 * hc, 0.16 * hc, Math.abs(y - S.hand.y)), 1 - sm(0.05 * hc, 0.1 * hc, dcol)) : 1;
      const wp = s === wSide ? Math.max(sm(S.lat - 0.03 * hc, S.lat, L) * latG, sm(S.lat - 0.08 * hc, S.lat - 0.03 * hc, L) * col, col * sm(0.1 * hc, 0.16 * hc, Math.abs(y - S.hand.y)) * sm(0.6 * S.lat, 0.8 * S.lat, L))
        : sm(S.lat - 0.07 * hc, S.lat - 0.025 * hc, L) * Math.max(sm(J.hipY - 0.02 * hc, J.hipY + 0.06 * hc, y) * (1 - sm(0.05 * hc, 0.09 * hc, Math.abs(y - S.hand.y))), 1 - sm(0.04 * hc, 0.075 * hc, pt.distanceTo(S.hand)));
      let wq = wp;
      if (s === wSide && wcol && y < J.hipY) wq = Math.max(wq, 1 - sm(0.035 * hc, 0.06 * hc, dcol), y < 0.15 * hc ? (1 - sm(0.06 * hc, 0.09 * hc, dcol)) * sm(legAvg, legAvg + 0.03 * hc, L) : 0);
      if (s === wSide && wcol) wq = Math.max(wq, (1 - sm(0.05 * hc, 0.1 * hc, dcol)) * sm(legAvg + 0.03 * hc, legAvg + 0.06 * hc, L) * (y > J.shY - 0.1 * hc || L > 0.7 * S.lat || (y < J.hipY && dcol < 0.045 * hc) ? 1 : 0));
      if (s === wSide && wcol && wq > 0.45 && dcol < 0.05 * hc) wq = 1; // senjata kaku: tidak setengah ikut kaki
      if (wq > 0) { add('hand' + k, wq * rest); rest *= 1 - wq; }
    }
    // lengan
    for (const [s, k] of [[1, 'L'], [-1, 'R']]) {
      if (rest <= 0) break;
      const SS = s > 0 ? SL : SR, L = dx * s, g = sm(shLat * 0.72, shLat * 1.08, L) * Math.max(sm(J.hipY - 0.04 * hc, J.hipY + 0.06 * hc, y), SS.ok && SS.hand.y < J.hipY + 0.04 * hc ? (1 - sm(0.08 * hc, 0.12 * hc, pt.distanceTo(SS.hand))) * sm(legAvg + 0.05 * hc, legAvg + 0.08 * hc, L) : 0);
      if (g <= 0) continue;
      const a = seg(pt, pos['uArm' + k], pos['lArm' + k]), b = seg(pt, pos['lArm' + k], pos['hand' + k]);
      const dA = dseg(pt, pos['uArm' + k], pos['lArm' + k]), dB = dseg(pt, pos['lArm' + k], pos['hand' + k]);
      const agk = (s === wSide ? 1 : FIX[key]?.ag) || 1, g2 = g * (1 - sm(0.085 * hc * agk, 0.13 * hc * agk, Math.min(dA, dB)));
      if (g2 <= 0) continue;
      const wa = g2 * rest; let u = 0, l = 0, h = 0, c = 0;
      if (a < 1) { const e = sm(0.75, 1.0, a); u = 1 - e; l = e; const sh = 1 - sm(-0.1, 0.25, a); c = sh * 0.7; u *= 1 - c; l *= 1 - c; }
      else { const e = sm(0.8, 1.05, b); l = 1 - e; h = e; if (b < 0.15) { const q = 1 - sm(-0.1, 0.15, b); u = 0.4 * q; l *= 1 - 0.4 * q; } }
      add('chest', wa * c); add('uArm' + k, wa * u); add('lArm' + k, wa * l); add('hand' + k, wa * h);
      rest *= 1 - g2;
    }
    if (rest > 0) {
      // kaki
      const lz = sm(J.hipY + 0.07 * hc, J.hipY - 0.06 * hc, y);
      if (lz > 0) {
        const wl = lz * rest, pel = (1 - sm(0, 0.035 * hc, Math.abs(dx))) * sm(J.kneeY + 0.04 * hc, J.hipY - 0.02 * hc, y) * 0.8;
        add('hips', wl * pel + wl * (1 - pel) * sm(J.hipY - 0.1 * hc, J.hipY + 0.02 * hc, y) * 0.5);
        const legW = wl * (1 - pel) * (1 - sm(J.hipY - 0.1 * hc, J.hipY + 0.02 * hc, y) * 0.5);
        const sL = sm(-0.025 * hc, 0.025 * hc, dx);
        for (const [k, f] of [['L', sL], ['R', 1 - sL]]) {
          if (f <= 0) continue;
          const kn = sm(J.kneeY + 0.04 * hc, J.kneeY - 0.03 * hc, y), an = sm(J.ankY + 0.03 * hc, J.ankY - 0.02 * hc, y);
          add('uLeg' + k, legW * f * (1 - kn)); add('lLeg' + k, legW * f * kn * (1 - an)); add('foot' + k, legW * f * kn * an);
        }
        rest *= 1 - lz;
      }
      // badan
      if (rest > 0) {
        let j = 0; while (j < torsoC.length - 1 && y > torsoC[j + 1][1]) j++;
        if (j === torsoC.length - 1 || y <= torsoC[0][1]) add(y <= torsoC[0][1] ? 'hips' : 'head', rest);
        else { const [n0, y0] = torsoC[j], [n1, y1] = torsoC[j + 1], e = sm(y0, y1, y); add(n0, rest * (1 - e)); add(n1, rest * e); }
      }
    }
    const top4 = Object.entries(w).sort((p, q) => q[1] - p[1]).slice(0, 4), tot = top4.reduce((s2, p) => s2 + p[1], 0) || 1;
    if (!top4.length) top4.push(['hips', 1]);
    top4.forEach(([n, v], k) => { si[i * 4 + k] = IDX[n]; sw[i * 4 + k] = v / tot; });
  }
  geo.setAttribute('skinIndex', new THREE.BufferAttribute(si, 4)); geo.setAttribute('skinWeight', new THREE.BufferAttribute(sw, 4));
  // buang segitiga jembatan: tangan-kaki, dan (senjata panjang) tangan senjata-badan, yang tertarik jadi serpihan saat bergerak
  const HW = 'hand' + (wSide > 0 ? 'L' : 'R'), bn = i => NAMES[si[i * 4]];
  const isH = i => /^hand/.test(bn(i)), isL = i => /Leg|foot/.test(bn(i)), isT = i => /hips|spine|chest/.test(bn(i)), isW = i => bn(i) === HW && sw[i * 4] > 0.9;
  if (geo.index) {
    const ix = geo.index.array, keep = [];
    for (let f = 0; f < ix.length; f += 3) { const v = [ix[f], ix[f + 1], ix[f + 2]]; const bad = (v.some(isH) && v.some(isL)) || (wcol && v.some(isW) && v.some(isT)); if (!bad) keep.push(v[0], v[1], v[2]); }
    if (keep.length < ix.length) geo.setIndex(keep);
  }
  // pusatkan badan (bukan bbox yang ikut senjata) dan skalakan supaya tinggi badan = H
  const k = H / hc; geo.translate(-cx, 0, -cz); geo.scale(k, k, k);
  bones[0].position.set(0, 0, 0); bones.forEach((b, i) => { if (i) b.position.multiplyScalar(k); });
  const sk = new THREE.SkinnedMesh(geo, mesh.material); sk.castShadow = true; sk.receiveShadow = true; sk.frustumCulled = false; sk.name = 'rigMesh';
  const out = new THREE.Group(); out.add(bones[0]); out.add(sk); out.updateMatrixWorld(true);
  sk.bind(new THREE.Skeleton(bones));
  // sudut lengan istirahat (A-pose -> lengan turun)
  const ang = S => Math.atan2(S.lat - shLat, J.shY - Math.min(S.hand.y, J.shY - 0.08 * hc));
  return { wrap: out, info: { wc: [WL, WR], wSide, armL: ang(SL), armR: ang(SR), hc: H } };
}

// Normal halus: rata-rata normal segitiga di posisi yang sama (lintas sambungan UV), tapi sudut tajam > 60 derajat dipertahankan
// supaya tepi armor tetap tegas. Menghilangkan kesan berfaset dari mesh hasil decimate.
export function smoothNormals(geo) {
  const P = geo.attributes.position, N = P.count, idx = geo.index ? geo.index.array : null, F = idx ? idx.length / 3 : N / 3;
  const key = i => `${Math.round(P.getX(i) * 1e4)},${Math.round(P.getY(i) * 1e4)},${Math.round(P.getZ(i) * 1e4)}`;
  const fn = new Float32Array(F * 3), vid = i => idx ? idx[i] : i, a = new THREE.Vector3(), b = new THREE.Vector3(), c = new THREE.Vector3();
  const byKey = new Map(), vkey = new Array(N);
  for (let i = 0; i < N; i++) vkey[i] = key(i);
  for (let f = 0; f < F; f++) {
    const i0 = vid(f * 3), i1 = vid(f * 3 + 1), i2 = vid(f * 3 + 2);
    a.fromBufferAttribute(P, i0); b.fromBufferAttribute(P, i1); c.fromBufferAttribute(P, i2);
    b.sub(a); c.sub(a); b.cross(c); fn[f * 3] = b.x; fn[f * 3 + 1] = b.y; fn[f * 3 + 2] = b.z; // panjang = 2x luas (bobot luas)
    for (const v of [i0, i1, i2]) { const k = vkey[v]; let L = byKey.get(k); if (!L) byKey.set(k, L = []); L.push(f); }
  }
  // normal "milik" tiap vertex = rata-rata segitiga yang memakai vertex itu sendiri
  const own = new Float32Array(N * 3);
  for (let f = 0; f < F; f++) for (let j = 0; j < 3; j++) { const v = vid(f * 3 + j); own[v * 3] += fn[f * 3]; own[v * 3 + 1] += fn[f * 3 + 1]; own[v * 3 + 2] += fn[f * 3 + 2]; }
  const out = new Float32Array(N * 3), cosT = Math.cos(60 * Math.PI / 180);
  for (let v = 0; v < N; v++) {
    a.set(own[v * 3], own[v * 3 + 1], own[v * 3 + 2]).normalize(); let sx = 0, sy = 0, sz = 0;
    for (const f of byKey.get(vkey[v]) || []) { b.set(fn[f * 3], fn[f * 3 + 1], fn[f * 3 + 2]); const l = b.length(); if (l < 1e-12) continue; if (b.dot(a) / l >= cosT) { sx += b.x; sy += b.y; sz += b.z; } }
    b.set(sx, sy, sz); if (b.lengthSq() < 1e-20) b.copy(a); b.normalize(); out[v * 3] = b.x; out[v * 3 + 1] = b.y; out[v * 3 + 2] = b.z;
  }
  geo.setAttribute('normal', new THREE.BufferAttribute(out, 3));
}

export function bindRig(root, info) {
  const B = {}; root.traverse(o => { if (o.isBone && o.name.startsWith('rg_')) B[o.name.slice(3)] = o; });
  const rest = {}; for (const n of NAMES) rest[n] = B[n].position.clone();
  return { B, info, rest, spr: {}, combo: 0, lastAtk: -1 };
}

// ---------- animasi ----------
const eo = x => 1 - Math.pow(1 - x, 3), ei = x => x * x * x;
const eob = x => { const c = 1.70158; return 1 + (c + 1) * Math.pow(x - 1, 3) + c * Math.pow(x - 1, 2); };
// fase serangan: ancang-ancang (0..w), pukulan cepat (w..h), pulih
function phases(a, w = 0.4, h = 0.58) { if (a < w) return [eo(a / w), 0, 0]; if (a < h) return [1, ei((a - w) / (h - w)), 0]; return [1, 1, eo((a - h) / (1 - h))]; }
// kekakuan pegas per tulang [K, D]: badan kaku, kepala dan tangan lebih lentur (follow-through)
const SPR = { hips: [380, 30], spine: [300, 26], chest: [260, 24], neck: [150, 15], head: [110, 12], uArmL: [300, 24], lArmL: [220, 18], handL: [160, 14], uArmR: [300, 24], lArmR: [220, 18], handR: [160, 14], uLegL: [600, 40], lLegL: [600, 40], footL: [600, 40], uLegR: [600, 40], lLegR: [600, 40], footR: [600, 40] };
const AX = ['x', 'y', 'z'];

export function animRig(R, id, st, dt) {
  const { B, info } = R, t = st.t, H = info.hc || 2.55, X = HEROES[id] || {}, melee = !!X.melee;
  const T = {}; for (const n of NAMES) T[n] = { x: 0, y: 0, z: 0 };
  const s = info.wSide, W = s > 0 ? 'L' : 'R', O = s > 0 ? 'R' : 'L', sO = -s; // W = tangan senjata
  const seed = (R.seed ??= Math.random() * 6);
  const run = st.move && !st.dead ? 1 : 0;
  R.r = (R.r || 0) + (run - (R.r || 0)) * Math.min(1, dt * 9); const r = R.r, idle = 1 - r;
  R.turn = (R.turn || 0) * Math.max(0, 1 - dt * 7) + (st.turn || 0) * Math.min(1, dt * 7);
  R.ph = (R.ph || 0) + dt * 10.2 * (st.spd || 1) * (0.35 + 0.65 * r); const ph = R.ph;
  // turunkan lengan dari A-pose ke samping badan
  const lowL = Math.max(0, info.armL - 0.3), lowR = Math.max(0, info.armR - 0.3);
  T.uArmL.z = -lowL; T.uArmR.z = lowR; T['hand' + W].z = (W === 'L' ? lowL : -lowR) * 0.9;
  // ---- dasar: diam (napas, geser berat, menoleh) dan lari (siklus langkah lengkap) ----
  const br = Math.sin(t * 2.1 + seed), sway = Math.sin(t * 0.55 + seed);
  let hipY = br * 0.006 * H * idle, hipX = sway * 0.012 * H * idle;
  T.spine.x = 0.03 * br * idle + 0.2 * r; T.chest.x = 0.025 * br * idle + 0.06 * r; T.neck.x = -0.02 * br * idle - 0.16 * r;
  T.hips.z = sway * 0.035 * idle - R.turn * 0.12 * r; T.chest.z = -sway * 0.02 * idle + R.turn * 0.06 * r;
  T.head.y = Math.sin(t * 0.37 + seed * 2) * 0.28 * idle; T.head.x = Math.sin(t * 0.23 + seed) * 0.05 * idle;
  // kaki: diam = lutut sedikit tekuk, berat bergeser
  const kL = 0.06 + 0.05 * Math.max(0, -sway), kR = 0.06 + 0.05 * Math.max(0, sway);
  T.uLegL.x = -kL * idle; T.lLegL.x = 2 * kL * idle; T.footL.x = -kL * idle; T.uLegR.x = -kR * idle; T.lLegR.x = 2 * kR * idle; T.footR.x = -kR * idle;
  T.uLegL.z = 0.03 * idle; T.uLegR.z = -0.03 * idle;
  // lengan diam: sedikit menekuk, ikut napas
  T['lArm' + O].x = -0.18 * idle; T['lArm' + W].x = -0.3 * idle; T['uArm' + O].x = 0.04 * br * idle;
  if (r > 0.01) {
    for (const [k, off] of [['L', 0], ['R', Math.PI]]) {
      const p = ph + off, fw = Math.sin(p), sw2 = Math.cos(p); // fw>0: paha di depan; sw2>0: fase ayun
      T['uLeg' + k].x += (-fw * 0.78 - 0.12) * r;
      T['lLeg' + k].x += (0.25 + 1.15 * Math.max(0, sw2) + 0.25 * Math.max(0, -fw)) * r;
      T['foot' + k].x += (fw * 0.45 - 0.35 * Math.max(0, sw2)) * r;
    }
    hipY += (-0.022 * H + 0.03 * H * Math.abs(Math.cos(ph))) * r; hipX += Math.sin(ph) * 0.012 * H * r;
    T.hips.y = Math.sin(ph) * 0.16 * r; T.chest.y = -Math.sin(ph) * 0.26 * r; T.head.y += Math.sin(ph) * 0.1 * r;
    T.hips.z += Math.cos(ph) * 0.05 * r;
    // lengan berayun berlawanan kaki, siku menekuk; tangan senjata ayun lebih kecil
    const aL = Math.sin(ph), aR = -aL;
    T.uArmL.x += aL * (W === 'L' ? 0.35 : 0.75) * r; T.uArmR.x += aR * (W === 'R' ? 0.35 : 0.75) * r;
    T.lArmL.x += (-0.7 - 0.35 * Math.max(0, -aL)) * r; T.lArmR.x += (-0.7 - 0.35 * Math.max(0, -aR)) * r;
  }
  if (st.dash) { T.spine.x = 0.55; T.chest.x = 0.2; T['uArm' + W].x = 0.9; T['uArm' + O].x = 0.9; T.uLegL.x = -1.0; T.lLegL.x = 1.2; T.uLegR.x = 0.5; T.lLegR.x = 0.6; hipY -= 0.04 * H; }
  // ---- serangan dasar ----
  if (st.atk > 0) {
    if (st.atkT !== R.lastAtk) { R.lastAtk = st.atkT; R.combo = (R.combo + 1) % 3; }
    const [w, h, rc] = phases(st.atk), c = R.combo, on = 1 - rc;
    if (melee) {
      if (c === 0) { // tebasan diagonal
        T['uArm' + W].x += (-2.4 * w + 2.6 * h) * on; T['uArm' + W].z += s * (0.5 * w - 0.9 * h) * on; T['lArm' + W].x += (-0.8 * w + 0.6 * h) * on;
        T.chest.y += s * (0.55 * w - 1.0 * h) * on; T.spine.x += (-0.08 * w + 0.3 * h) * on;
      } else if (c === 1) { // sapuan mendatar
        T['uArm' + W].x += -1.45 * w * on; T['uArm' + W].z += s * (1.0 * w - 1.9 * h) * on; T['lArm' + W].x += -0.3 * on;
        T.chest.y += s * (0.8 * w - 1.6 * h) * on; T.hips.y += s * (0.25 * w - 0.45 * h) * on;
      } else { // hantaman dari atas, dua tangan
        T['uArm' + W].x += (-2.9 * w + 2.5 * h) * on; T['uArm' + O].x += (-2.5 * w + 2.2 * h) * on; T['uArm' + O].z += sO * 0.3 * w * on;
        T.spine.x += (-0.2 * w + 0.55 * h) * on; hipY += (0.03 * w - 0.07 * h) * H * on;
      }
      // kuda-kuda: kaki depan maju, lutut menekuk saat pukulan
      T['uLeg' + O].x += -0.45 * w * on; T['lLeg' + O].x += 0.5 * w * on; T['uLeg' + W].x += 0.3 * w * on; T['lLeg' + W].x += 0.35 * h * on; hipY -= 0.025 * H * h * on;
    } else { // lempar/tembak: tarik ke belakang lalu lepaskan, badan memutar
      T['uArm' + W].x += (-2.5 * w + 1.6 * h) * on; T['uArm' + W].z += s * 0.35 * w * on; T['lArm' + W].x += (-1.2 * w + 1.0 * h) * on;
      T['uArm' + O].x += -1.35 * w * on * (1 - 0.4 * h); T['lArm' + O].x += -0.25 * on;
      T.chest.y += s * (0.65 * w - 1.05 * h) * on; T.spine.x += (-0.12 * w + 0.28 * h) * on; T.spine.z += -s * 0.08 * w * on;
      T['uLeg' + O].x += -0.35 * w * on; T['lLeg' + O].x += 0.35 * w * on; T['uLeg' + W].x += 0.25 * on;
    }
  }
  // ---- skill: pose per tombol ----
  if (st.cast > 0) {
    const c = st.cast, ci = st.castI || 0, pre = c < 0.3 ? eo(c / 0.3) : 1, rel = c < 0.3 ? 0 : eob(Math.min(1, (c - 0.3) / 0.35)), out = c > 0.72 ? 1 - (c - 0.72) / 0.28 : 1;
    if (ci === 0) { // terjang maju
      T.spine.x += (0.1 + 0.45 * rel) * out; T['uArm' + W].x += (1.0 * pre - 2.9 * rel) * out; T['uArm' + O].x += 0.8 * rel * out;
      T.uLegL.x += -0.8 * rel * out; T.lLegL.x += 0.7 * rel * out; T.uLegR.x += 0.6 * rel * out; hipY -= 0.04 * H * rel * out;
    } else if (ci === 1) { // putaran badan
      T.chest.y += s * (-1.0 * pre + 2.4 * rel) * out; T.hips.y += s * (-0.3 * pre + 0.8 * rel) * out; T['uArm' + W].x += -1.5 * out; T['uArm' + W].z += s * 0.9 * out; T['uArm' + O].z += sO * 0.9 * out; hipY -= 0.03 * H * pre * out;
    } else if (ci === 2) { // jongkok lalu naik
      const cr = pre * (1 - rel); hipY += (-0.07 * cr + 0.08 * rel) * H * out;
      T.uLegL.x += -0.9 * cr * out; T.lLegL.x += 1.6 * cr * out; T.footL.x += -0.7 * cr * out; T.uLegR.x += -0.9 * cr * out; T.lLegR.x += 1.6 * cr * out; T.footR.x += -0.7 * cr * out;
      T.uArmL.x += -2.3 * rel * out; T.uArmR.x += -2.3 * rel * out; T.uArmL.z += 0.5 * rel * out; T.uArmR.z += -0.5 * rel * out; T.spine.x += 0.3 * cr * out - 0.15 * rel * out;
    } else { // ULT: kumpulkan tenaga lalu hentakan besar
      const cr = pre * (1 - rel); hipY += (-0.08 * cr + 0.1 * rel) * H * out;
      T.uLegL.x += -0.7 * cr * out; T.lLegL.x += 1.3 * cr * out; T.uLegR.x += -0.7 * cr * out; T.lLegR.x += 1.3 * cr * out;
      T.spine.x += (0.35 * cr - 0.25 * rel) * out; T.chest.x += -0.15 * rel * out; T.head.x += -0.35 * rel * out;
      T.uArmL.x += (0.6 * cr - 2.9 * rel) * out; T.uArmR.x += (0.6 * cr - 2.9 * rel) * out; T.uArmL.z += (0.3 + 0.7 * rel) * out; T.uArmR.z += -(0.3 + 0.7 * rel) * out;
    }
  }
  if (st.spin > 0) { T.chest.y += s * eo(st.spin) * Math.PI * 4; T['uArm' + W].x += -1.5; T['uArm' + W].z += s * 1.1; }
  if (st.recall) { T['uArm' + W].x += -0.5; T['lArm' + W].x += -1.4; T['uArm' + O].x += -0.4; T['lArm' + O].x += -1.4; T.head.x += 0.35; T.spine.x += 0.08; }
  // ---- reaksi ----
  if (st.stun) { T.spine.x += 0.25; T.head.x += 0.4; T.head.z += Math.sin(t * 6) * 0.3; T.chest.z += Math.sin(t * 9) * 0.06; T.uArmL.x += 0.25; T.uArmR.x += 0.25; T.lLegL.x += 0.35; T.lLegR.x += 0.35; hipY -= 0.03 * H; }
  if (st.hit > 0 && !(st.atk > 0) && !(st.cast > 0)) { const h = st.hit; T.spine.x -= 0.25 * h; T.head.x -= 0.35 * h; T.uArmL.x += 0.35 * h; T.uArmR.x += 0.35 * h; T.chest.z += 0.12 * h * Math.sin(seed * 9); }
  if (st.air) { T.spine.x += -0.5 + Math.sin(t * 7) * 0.1; T.uArmL.x += -2.0 + Math.sin(t * 13) * 0.4; T.uArmR.x += -1.8 + Math.cos(t * 12) * 0.4; T.uArmL.z += 0.8; T.uArmR.z += -0.8; T.uLegL.x += -0.9; T.lLegL.x += 1.3; T.uLegR.x += 0.3; T.lLegR.x += 0.9; T.head.x -= 0.3; }
  if (st.kb) { T.spine.x -= 0.4; T.head.x -= 0.3; T.uLegL.x -= 0.6; T.lLegL.x += 0.5; T.uArmL.x += -0.9; T.uArmR.x += -0.9; T.uArmL.z += 0.6; T.uArmR.z += -0.6; }
  if (st.dead) { // lutut lemas, badan jatuh terkulai
    const d = Math.min(1, st.deadK || 0);
    for (const n of NAMES) for (const a of AX) T[n][a] *= 1 - d;
    T.uLegL.x = -1.1 * d; T.lLegL.x = 1.9 * d; T.uLegR.x = -0.8 * d; T.lLegR.x = 1.5 * d; T.spine.x = 0.55 * d; T.neck.x = 0.4 * d; T.head.x = 0.3 * d; T.head.z = 0.4 * d;
    T.uArmL.z += -lowL * (1 - d) + 0.2 * d; T.uArmR.z += lowR * (1 - d) - 0.2 * d; T.uArmL.x = 0.4 * d; T.uArmR.x = 0.6 * d; hipY = -0.22 * H * d;
    const f = eo(Math.max(0, Math.min(1, (st.deadK || 0) - 1))); // lalu tumbang ke depan
    T.hips.x = 1.45 * f; T.uLegL.x += -0.2 * f; T.uLegR.x += 0.1 * f; T.spine.x += 0.1 * f; T.uArmL.x += -1.2 * f; T.uArmR.x += -0.8 * f; T.uArmL.z += 0.6 * f; T.uArmR.z -= 0.5 * f; hipY -= 0.12 * H * f;
  }
  // ---- terapkan dengan pegas (follow-through) ----
  const n2 = dt > 0.02 ? 2 : 1, hh = Math.min(dt, 0.05) / n2, snap = !R.init || dt === 0;
  for (const n of NAMES) {
    if (n === 'root') continue; const bo = B[n], tg = T[n], kd = SPR[n];
    for (const a of AX) {
      const key = n + a; let q = R.spr[key];
      if (snap || !q || Math.abs(tg[a] - q.x) > 5) { R.spr[key] = { x: tg[a], v: 0 }; bo.rotation[a] = tg[a]; continue; }
      for (let i = 0; i < n2; i++) { q.v += ((tg[a] - q.x) * kd[0] - q.v * kd[1]) * hh; q.x += q.v * hh; }
      bo.rotation[a] = q.x;
    }
  }
  R.init = true;
  const hp = R.rest.hips; B.hips.position.set(hp.x + hipX, hp.y + hipY, hp.z);
}
