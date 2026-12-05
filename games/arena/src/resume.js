// Lanjutkan match (revisi 2026-12-05): match yang sedang berjalan disimpan di perangkat (localStorage) setiap beberapa
// detik dan saat halaman ditutup/disembunyikan. Pemain yang keluar tiba-tiba bisa melanjutkan match itu (terjeda)
// atau mulai baru. Hanya data logika (G) yang disimpan; tampilan 3D dibuat ulang otomatis oleh render.js.
// Hadiah tetap lewat jalur biasa di akhir match (dibatasi server), jadi snapshot ini tidak menambah Diamond.
import { G } from './game.js';
import { CAMPS, HEROES } from './config.js';

const KEY = 'skular-arena-match';
const TTL_MS = 24 * 60 * 60 * 1000;
// Efek sesaat (proyektil, objek skill, chest) punya objek 3D sendiri: tidak disimpan, match tetap utuh tanpanya.
const SKIP_G = new Set(['projs', 'objs', 'chest', 'events', 'rt', 'hitstop']);

function isThree(v) { return !!(v && (v.isObject3D || v.isMaterial || v.isTexture || v.isBufferGeometry || v.isVector3)); }

function ser(v, ents, top = false) {
  if (v === null || v === undefined) return v;
  if (typeof v === 'function') return undefined;
  if (typeof v !== 'object') return typeof v === 'number' && !Number.isFinite(v) ? { $n: String(v) } : v;
  if (isThree(v)) return undefined;
  if (!top && ents.has(v)) return { $e: v.id };
  const camp = CAMPS.indexOf(v);
  if (camp >= 0) return { $camp: camp };
  if (v instanceof Map) return { $map: [...v].map(([k, x]) => [ser(k, ents), ser(x, ents)]) };
  if (v instanceof Set) return { $set: [...v].map(x => ser(x, ents)) };
  if (Array.isArray(v)) return v.map(x => { const s = ser(x, ents); return s === undefined ? null : s; });
  const o = {};
  for (const k of Object.keys(v)) {
    if (k === 'view') continue;
    const s = ser(v[k], ents);
    if (s !== undefined) o[k] = s;
  }
  return o;
}

function des(v, byId) {
  if (v === null || typeof v !== 'object') return v;
  if (Array.isArray(v)) return v.map(x => des(x, byId));
  if ('$e' in v) return byId.get(v.$e) || null;
  if ('$camp' in v) return CAMPS[v.$camp] || null;
  if ('$n' in v) return Number(v.$n);
  if ('$map' in v) return new Map(v.$map.map(([k, x]) => [des(k, byId), des(x, byId)]));
  if ('$set' in v) return new Set(v.$set.map(x => des(x, byId)));
  const o = {};
  for (const k of Object.keys(v)) o[k] = des(v[k], byId);
  return o;
}

/** Plain snapshot of the running match, or null when there is nothing to resume. */
function snapshot() {
  if (!G.player || G.over || !(G.t > 5)) return null;
  const ents = new Set(G.ents);
  const g = {};
  for (const k of Object.keys(G)) {
    if (SKIP_G.has(k) || k === 'ents') continue;
    const s = ser(G[k], ents);
    if (s !== undefined) g[k] = s;
  }
  return {
    ents: G.ents.map(e => ser(e, ents, true)),
    g,
    camps: CAMPS.map(c => ({ ent: c.ent ? c.ent.id : null, respawnAt: c.respawnAt || 0 })),
    hid: G.player.hid,
  };
}

export function saveMatch() {
  let data = null;
  try { data = snapshot(); } catch (e) { data = null; console.warn('[resume] snapshot', e); }
  if (!data) return;
  try { localStorage.setItem(KEY, JSON.stringify({ v: 1, saved_at: Date.now(), data })); } catch (e) { console.warn('[resume] save', e); }
}

export function clearMatch() { try { localStorage.removeItem(KEY); } catch (e) { /* abaikan */ } }

export function pendingMatch() {
  try {
    const raw = JSON.parse(localStorage.getItem(KEY) || 'null');
    if (!raw || !raw.data || !HEROES[raw.data.hid] || Date.now() - Number(raw.saved_at || 0) > TTL_MS) { clearMatch(); return null; }
    return raw.data;
  } catch (e) { clearMatch(); return null; }
}

/** Put a snapshot back into G. Returns false when it does not fit (the caller then starts a new match). */
export function restoreMatch(data) {
  try {
    const byId = new Map();
    const raw = data.ents || [];
    // Dua tahap: buat semua entity dulu, baru isi referensi antar-entity (target, pemukul, dsb.).
    const ents = raw.map(r => { const e = { id: r.id }; byId.set(r.id, e); return e; });
    raw.forEach((r, i) => { Object.assign(ents[i], des(r, byId)); });
    const g = des(data.g || {}, byId);
    Object.assign(G, g, { ents, projs: [], objs: [], chest: null, events: [], hitstop: 0, over: false });
    G.heroes = ents.filter(e => e.kind === 'hero');
    G.structs = ents.filter(e => e.kind === 'tower' || e.kind === 'crystal');
    G.player = ents.find(e => e.isP) || null;
    if (!G.player) return false;
    G.nid = Math.max(G.nid || 1, ...ents.map(e => e.id + 1));
    G.chestT = Math.max(G.chestT || 0, G.t + 20);
    (data.camps || []).forEach((c, i) => { if (CAMPS[i]) { CAMPS[i].ent = c.ent != null ? byId.get(c.ent) || null : null; CAMPS[i].respawnAt = c.respawnAt || 0; } });
    // Aksi setengah jalan (dash, channel, recall) dibatalkan supaya tidak menunggu objek 3D yang sudah tidak ada.
    for (const u of ents) { u.dash = null; u.leap = null; u.chan = null; u.wind = 0; u.windTgt = null; u.recallT = 0; u.car = null; u.ride = null; }
    return true;
  } catch (e) {
    return false;
  }
}

/** Arena-styled question: continue the paused match or start a new one. Resolves true to continue. */
export function askResume(data) {
  return new Promise(resolve => {
    const hero = HEROES[data.hid]?.n || 'hero-mu';
    const t = Number(data.g?.t) || 0;
    const score = Array.isArray(data.g?.score) ? data.g.score : [0, 0];
    const el = document.createElement('div');
    el.className = 'rsm';
    el.innerHTML = `<div class="rsm-card"><em>MATCH TERJEDA</em><h2>Lanjut match yang tadi?</h2>
      <p>${hero} · menit ${Math.floor(t / 60)}:${String(Math.floor(t % 60)).padStart(2, '0')} · skor ${score[0]} - ${score[1]}</p>
      <div class="rsm-btns"><button class="rsm-yes" type="button">Lanjutkan</button><button class="rsm-no" type="button">Main baru</button></div></div>`;
    document.body.appendChild(el);
    const done = keep => { el.remove(); if (!keep) clearMatch(); resolve(keep); };
    el.querySelector('.rsm-yes').onclick = () => done(true);
    el.querySelector('.rsm-no').onclick = () => done(false);
  });
}

/** Keep the match saved while it runs: every few seconds, and when the page hides or closes. */
export function trackMatch(isRunning) {
  const tick = () => { if (isRunning()) saveMatch(); };
  setInterval(tick, 4000);
  addEventListener('pagehide', tick);
  document.addEventListener('visibilitychange', () => { if (document.hidden) tick(); });
}
