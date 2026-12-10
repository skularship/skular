// Save game per akun (v0.14, revisi 2026-12-10): profil Arena (hero, skin, emblem, level, riwayat) disimpan di server
// Skular per akun, jadi tidak hilang saat logout/login atau pindah perangkat. localStorage tetap jadi salinan cepat.
// Diamond tidak ikut: saldonya selalu dari dompet server (wallet.js).
import { PR, adoptProfile, setSaveHook } from './profile.js';

const API = '/game/arena/save';
const C = { on: false, csrf: '', timer: 0, dirty: false };
const union = (a, b) => [...new Set([...(a || []), ...(b || [])])];

async function push(keepalive = false) {
  if (!C.on || !C.dirty) return; C.dirty = false;
  const data = JSON.parse(JSON.stringify(PR)); delete data.berlian;
  try {
    const r = await fetch(API, { method: 'POST', credentials: 'same-origin', keepalive,
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': C.csrf, 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({ data }) });
    if (!r.ok) C.dirty = true;
  } catch (e) { C.dirty = true; }
}
function schedule() { if (!C.on) return; C.dirty = true; clearTimeout(C.timer); C.timer = setTimeout(() => push(), 2500); }

// Muat simpanan server lalu gabungkan dengan salinan di perangkat:
// - salinan perangkat milik akun lain, atau lebih lama: pakai simpanan server;
// - salinan perangkat lebih baru (main saat offline): tetap dipakai, lalu dikirim ke server.
// Hero, skin, dan efek yang sudah dimiliki selalu digabung, jadi pembelian tidak pernah hilang.
export async function initCloud() {
  let j = null;
  try { const r = await fetch(API, { credentials: 'same-origin', headers: { Accept: 'application/json' } }); if (!r.ok) return false; j = await r.json(); } catch (e) { return false; }
  C.on = true; C.csrf = j.csrf || '';
  const S = j.data, mine = PR.account === j.account;
  if (S) {
    if (!mine || (S.savedAt || 0) >= (PR.savedAt || 0)) {
      const keep = mine ? { owned: PR.owned, skins: PR.skins, fx: PR.fx } : {};
      adoptProfile({ ...S, account: j.account, owned: union(S.owned, keep.owned), skins: union(S.skins, keep.skins), fx: union(S.fx, keep.fx) });
      if (mine && (keep.owned || []).some(h => !(S.owned || []).includes(h))) C.dirty = true;
    } else {
      PR.owned = union(PR.owned, S.owned); PR.skins = union(PR.skins, S.skins); PR.fx = union(PR.fx, S.fx); C.dirty = true;
    }
  } else if (mine || !PR.account) {
    // Simpanan pertama: bawa progres lama di perangkat ini ke akun (sekali, hanya bila belum milik akun lain).
    PR.account = j.account; C.dirty = true;
  } else {
    adoptProfile({ account: j.account });
  }
  PR.account = j.account;
  setSaveHook(schedule);
  if (C.dirty) push();
  // Simpan segera saat tab disembunyikan atau ditutup.
  document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'hidden') { clearTimeout(C.timer); push(true); } });
  window.addEventListener('pagehide', () => { clearTimeout(C.timer); push(true); });
  return true;
}
