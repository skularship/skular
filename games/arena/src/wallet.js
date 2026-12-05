// Dompet Diamond Skular. Di dalam Skular, mata uang premium game ("Berlian" lama) = Diamond Skular di server
// (1 Diamond = Rp100, isi ulang di Toko Skular). Server satu-satunya sumber saldo: hadiah gratis dari game dibatasi
// per hari di server, belanja dicek saldo di server. Di luar Skular (mis. npm run dev tanpa login) dompet lokal.
// Sengaja tanpa import supaya tidak ada import melingkar dengan profile.js.
const API = '/game/arena/';
const W = { on: false, bal: 0, xp: 0, csrf: '', q: Promise.resolve() };
let PRref = null, local = 0;

const fmt = n => Math.round(n).toLocaleString('id-ID');
function paint() {
  for (const id of ['hmBer']) { const el = document.getElementById(id); if (el) el.textContent = fmt(W.bal); }
  window.dispatchEvent(new CustomEvent('skular:wallet', { detail: { coins: W.bal, xp: W.xp } }));
}
function take(r) { if (r && typeof r.coins === 'number') { W.bal = r.coins; W.xp = r.xp ?? W.xp; paint(); } return r; }
async function post(path, body) {
  const r = await fetch(API + path, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': W.csrf, 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify(body) });
  try { return await r.json(); } catch (e) { return null; }
}
function note(msg) {
  let t = document.getElementById('walletToast');
  if (!t) { t = document.createElement('div'); t.id = 'walletToast'; t.style.cssText = 'position:fixed;left:50%;top:14px;transform:translateX(-50%);z-index:99;background:#0b1730ee;color:#fff;font:600 13px Inter Display,system-ui;padding:8px 14px;border-radius:999px;pointer-events:none;transition:opacity .3s'; document.body.appendChild(t); }
  t.textContent = msg; t.style.opacity = '1'; clearTimeout(note.t); note.t = setTimeout(() => { t.style.opacity = '0'; }, 2800);
}
function sync(delta) {
  W.q = W.q.then(() => post(delta > 0 ? 'earn' : 'spend', { amount: Math.abs(delta), item: 'arena' })).then(r => {
    if (delta > 0 && r && typeof r.added === 'number' && r.added < delta) note(r.added > 0 ? `+${r.added} Diamond (batas hadiah Diamond harian tercapai)` : 'Batas hadiah Diamond harian tercapai. Besok lagi ya!');
    if (delta < 0 && r && r.error) note(r.error);
    return take(r);
  }).catch(() => {});
}

// Pasang dompet ke profil: setiap PR.berlian += / -= otomatis dikirim ke server.
export async function initWallet(PR) {
  PRref = PR; local = PR.berlian || 0;
  Object.defineProperty(PR, 'berlian', {
    enumerable: true, configurable: true,
    get: () => (W.on ? W.bal : local),
    set: v => { v = Math.max(0, Math.round(Number(v) || 0)); if (!W.on) { local = v; return; } const d = v - W.bal; W.bal = v; if (d) sync(d); },
  });
  try {
    const r = await fetch(API + 'wallet', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
    if (!r.ok) return false;
    const j = await r.json(); W.csrf = j.csrf || ''; W.on = true; take(j); return true;
  } catch (e) { return false; }
}
export const walletOnline = () => W.on;

// Satu match selesai: XP Skular (dibatasi per hari di server).
export function reportMatch() {
  if (!W.on) return;
  const id = `${Date.now().toString(36)}${Math.random().toString(36).slice(2, 8)}`;
  W.q = W.q.then(() => post('match', { match_id: id })).then(take).catch(() => {});
}

// Isi Diamond: buka Toko Skular (bagian Diamond) di halaman utama, bukan di dalam frame game.
export function openTopUp() {
  const url = '/premium#diamond';
  try { (window.top || window).location.href = url; } catch (e) { window.location.href = url; }
}
