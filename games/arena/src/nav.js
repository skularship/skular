// Grid navigasi 1 unit per sel. Dinding diperbesar sedikit supaya unit tidak menempel tebing.
import { WALLS, MAP_HALF } from './config.js';

const N = MAP_HALF * 2;
export const grid = new Uint8Array(N * N); // 1 = terhalang
const LIMIT = MAP_HALF - 3;

export function segDist(px, pz, ax, az, bx, bz) {
  const vx = bx - ax, vz = bz - az, l2 = vx * vx + vz * vz || 1e-6;
  let t = ((px - ax) * vx + (pz - az) * vz) / l2; t = t < 0 ? 0 : t > 1 ? 1 : t;
  const dx = px - (ax + vx * t), dz = pz - (az + vz * t);
  return Math.sqrt(dx * dx + dz * dz);
}
export function wallDist(x, z) {
  let m = 1e9;
  for (const w of WALLS) { const d = segDist(x, z, w.a[0], w.a[1], w.b[0], w.b[1]) - w.r; if (d < m) m = d; }
  return m;
}
export function buildNav() {
  for (let j = 0; j < N; j++) for (let i = 0; i < N; i++) {
    const x = i - MAP_HALF + 0.5, z = j - MAP_HALF + 0.5;
    let b = Math.abs(x) > LIMIT || Math.abs(z) > LIMIT;
    if (!b) b = wallDist(x, z) < 0.55;
    grid[j * N + i] = b ? 1 : 0;
  }
}
const ci = v => Math.floor(v + MAP_HALF);
export function blocked(x, z) {
  const i = ci(x), j = ci(z);
  if (i < 0 || j < 0 || i >= N || j >= N) return true;
  return grid[j * N + i] === 1;
}
// Gerak dengan meluncur di sepanjang dinding.
export function slide(u, dx, dz) {
  const nx = u.x + dx, nz = u.z + dz;
  if (!blocked(nx, nz)) { u.x = nx; u.z = nz; return true; }
  if (!blocked(nx, u.z)) { u.x = nx; return true; }
  if (!blocked(u.x, nz)) { u.z = nz; return true; }
  return false;
}
export function los(ax, az, bx, bz) {
  const d = Math.hypot(bx - ax, bz - az), n = Math.ceil(d / 0.5);
  for (let k = 1; k < n; k++) { const t = k / n; if (blocked(ax + (bx - ax) * t, az + (bz - az) * t)) return false; }
  return true;
}
export function nearestFree(x, z) {
  if (!blocked(x, z)) return [x, z];
  for (let r = 1; r < 12; r++) for (let a = 0; a < 16; a++) {
    const px = x + Math.cos(a / 16 * Math.PI * 2) * r, pz = z + Math.sin(a / 16 * Math.PI * 2) * r;
    if (!blocked(px, pz)) return [px, pz];
  }
  return [x, z];
}

// A* 8 arah dengan heap biner, lalu dihaluskan dengan line of sight.
const gScore = new Float32Array(N * N), came = new Int32Array(N * N), stamp = new Uint32Array(N * N), closed = new Uint32Array(N * N);
let cur = 1;
export function findPath(sx, sz, tx, tz) {
  [tx, tz] = nearestFree(tx, tz); if (blocked(sx, sz)) [sx, sz] = nearestFree(sx, sz);
  if (los(sx, sz, tx, tz)) return [[tx, tz]];
  cur++;
  const si = ci(sx), sj = ci(sz), ti = ci(tx), tj = ci(tz);
  if (si < 0 || sj < 0 || si >= N || sj >= N) return [[tx, tz]];
  const start = sj * N + si, goal = tj * N + ti;
  const heap = [], hf = [];
  const push = (n, f) => { heap.push(n); hf.push(f); let k = heap.length - 1; while (k > 0) { const p = (k - 1) >> 1; if (hf[p] <= hf[k]) break; [heap[p], heap[k]] = [heap[k], heap[p]]; [hf[p], hf[k]] = [hf[k], hf[p]]; k = p; } };
  const pop = () => { const top = heap[0]; const ln = heap.pop(), lf = hf.pop(); if (heap.length) { heap[0] = ln; hf[0] = lf; let k = 0; for (;;) { const l = 2 * k + 1, r = l + 1; let m = k; if (l < heap.length && hf[l] < hf[m]) m = l; if (r < heap.length && hf[r] < hf[m]) m = r; if (m === k) break; [heap[m], heap[k]] = [heap[k], heap[m]]; [hf[m], hf[k]] = [hf[k], hf[m]]; k = m; } } return top; };
  const h = n => { const dx = Math.abs((n % N) - ti), dz = Math.abs(((n / N) | 0) - tj); return Math.max(dx, dz) + 0.414 * Math.min(dx, dz); };
  stamp[start] = cur; gScore[start] = 0; came[start] = -1; push(start, h(start));
  let found = false, iter = 0;
  while (heap.length && iter++ < 9000) {
    const n = pop(); if (closed[n] === cur) continue; closed[n] = cur;
    if (n === goal) { found = true; break; }
    const x = n % N, z = (n / N) | 0;
    for (let dz = -1; dz <= 1; dz++) for (let dx = -1; dx <= 1; dx++) {
      if (!dx && !dz) continue;
      const nx = x + dx, nz = z + dz; if (nx < 0 || nz < 0 || nx >= N || nz >= N) continue;
      const m = nz * N + nx; if (grid[m]) continue;
      if (dx && dz && (grid[z * N + nx] || grid[nz * N + x])) continue;
      const g = gScore[n] + (dx && dz ? 1.414 : 1);
      if (stamp[m] !== cur || g < gScore[m]) { stamp[m] = cur; gScore[m] = g; came[m] = n; push(m, g + h(m)); }
    }
  }
  if (!found) return [[tx, tz]];
  const raw = [];
  for (let n = goal; n !== -1 && n !== start; n = came[n]) raw.push([(n % N) - MAP_HALF + 0.5, ((n / N) | 0) - MAP_HALF + 0.5]);
  raw.reverse(); raw[raw.length - 1] = [tx, tz];
  const out = []; let ax = sx, az = sz, k = 0;
  while (k < raw.length) {
    let far = k;
    for (let q = raw.length - 1; q > k; q--) if (los(ax, az, raw[q][0], raw[q][1])) { far = q; break; }
    out.push(raw[far]); [ax, az] = raw[far]; k = far + 1;
  }
  return out;
}
