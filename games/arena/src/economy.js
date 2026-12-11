// Ekonomi Emas (mata uang main), Diamond Skular (mata uang premium, saldo di server lewat wallet.js), dan Serpihan.
// Semua angka di sini. Isi Diamond hanya lewat Toko Skular (Midtrans); webhook server yang menambah saldo.
import { openTopUp, walletOnline } from './wallet.js';
import { HEROES, HERO_IDS, FREE_HEROES, EMBLEMS, HERO_3D, ARENA_EVENT } from './config.js';
import { PR, saveProfile } from './profile.js';

const today = () => { const d = new Date(); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; };
const rnd = a => a[Math.floor(Math.random() * a.length)];
const ri = (a, b) => a + Math.floor(Math.random() * (b - a + 1));

// ---------- Hero dan skin ----------
export const HERO_SHOP = HERO_IDS.map(id => ({ id, n: HEROES[id].n, role: HEROES[id].role, free: FREE_HEROES.includes(id), koin: HEROES[id].price?.koin || 0, ber: HEROES[id].price?.ber || 0 }));
// Tiap hero punya 2 skin (varian palet 1 dan 2) dengan atribut kecil yang tertulis.
export const SKINS = HERO_IDS.flatMap(h => [
  { id: `${h}-elit`, hero: h, v: 1, n: `${HEROES[h].n} · Elit`, tier: 'elit', koin: 6000, ber: 149, bonus: 0.03 },
  { id: `${h}-spesial`, hero: h, v: 2, n: `${HEROES[h].n} · Spesial`, tier: 'spesial', ber: 399, bonus: 0.04 },
  ...(HERO_3D.includes(h) ? [{ id: `${h}-3d`, hero: h, v: 3, n: `${HEROES[h].n} · Premium 3D`, tier: 'premium', ber: 599, bonus: 0.04 }] : []),
]);
// Tingkat skin + lencana (v0.13)
export const TIERS = { biasa: { n: 'Biasa' }, elit: { n: 'Elite' }, spesial: { n: 'Spesial' }, premium: { n: 'Premium 3D' } };
export const skinBadge = (tier = 'biasa', big) => `<i class="sbg sbg-${tier}${big ? ' big' : ''}" title="Skin ${TIERS[tier].n}"><svg viewBox="0 0 24 24"><path d="${tier === 'premium' ? 'M12 1l3 6 6 1-4.5 4.3 1 6.7L12 16l-5.5 3 1-6.7L3 8l6-1z' : tier === 'spesial' ? 'M12 2l9 8-9 12-9-12z' : tier === 'elit' ? 'M12 2l8 4v6c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6z' : 'M12 3a9 9 0 100 18 9 9 0 000-18z'}"/></svg><b>${tier === 'premium' ? '3D' : TIERS[tier].n}</b></i>`;
export const skinOf = id => SKINS.find(s => s.id === id);
// ---------- Event terbatas "Semua Terbuka" ----------
export const eventOn = () => { const n = Date.now(); return n >= ARENA_EVENT.from && n <= ARENA_EVENT.until; };
export const eventDaysLeft = () => Math.max(0, Math.ceil((ARENA_EVENT.until - Date.now()) / 864e5));
// Koleksi tetap (dibeli, peti, hadiah). Dipakai peti dan toko agar barang yang didapat tetap jadi milik selamanya.
export const keepsHero = h => PR.owned.includes(h);
export const keepsSkin = id => PR.skins.includes(id);
export const ownsHero = h => eventOn() || keepsHero(h);
export const ownsSkin = id => eventOn() || keepsSkin(id);
export const ownsFx = id => eventOn() || (PR.fx || []).includes(id);
export const ownedHeroes = () => eventOn() ? [...HERO_IDS] : PR.owned.filter(h => HERO_IDS.includes(h));
// Skin terbaik hero h: Premium 3D bila ada, lalu Spesial, lalu Elit.
export const bestSkin = h => SKINS.filter(s => s.hero === h).sort((a, b) => b.v - a.v)[0] || null;
// Skin terpasang untuk hero h: { v, bonus }. Selama event, hero yang belum dipilihkan skin memakai skin terbaiknya.
export function equippedSkin(h) {
  let s = skinOf((PR.skinOn || {})[h]);
  if (eventOn() && (PR.evSkin || {})[h] !== ARENA_EVENT.id) s = bestSkin(h);
  return s && ownsSkin(s.id) ? { v: s.v, bonus: s.bonus } : { v: 0, bonus: 0 };
}
export const equippedSkinId = h => { if (eventOn() && (PR.evSkin || {})[h] !== ARENA_EVENT.id) return bestSkin(h)?.id || ''; return (PR.skinOn || {})[h] || ''; };
export function equipSkin(h, id) {
  PR.skinOn = PR.skinOn || {}; PR.skinOn[h] = id;
  if (eventOn()) PR.evSkin = { ...(PR.evSkin || {}), [h]: ARENA_EVENT.id };
  saveProfile();
}

// ---------- Emblem naik level (Emas) ----------
export const EMBLEM_MAX = 10;
export const emblemLv = k => eventOn() ? EMBLEM_MAX : (PR.emblemLv || {})[k] || 1;
export const emblemCost = lv => 400 + lv * 350;
export const emblemMul = k => 1 + 0.08 * (emblemLv(k) - 1);
export function upgradeEmblem(k) {
  const lv = emblemLv(k); if (lv >= EMBLEM_MAX) return 'max'; const c = emblemCost(lv);
  if (PR.koin < c) return 'kurang'; PR.koin -= c; PR.emblemLv = { ...(PR.emblemLv || {}), [k]: lv + 1 }; saveProfile(); return 'ok';
}

// ---------- Efek kosmetik dan bingkai ----------
export const EFFECTS = [
  { id: 'rc-emas', kind: 'recall', n: 'Recall Emas', col: '#ffd34a', koin: 3000 },
  { id: 'rc-kelopak', kind: 'recall', n: 'Recall Kelopak', col: '#ff7ab0', ber: 99 },
  { id: 'rc-petir', kind: 'recall', n: 'Recall Petir', col: '#7ff0ff', ber: 149 },
  { id: 'el-api', kind: 'elim', n: 'Eliminasi Api', col: '#ff6a2a', koin: 4000 },
  { id: 'el-bintang', kind: 'elim', n: 'Eliminasi Bintang', col: '#c79bff', ber: 129 },
  { id: 'fr-perak', kind: 'frame', n: 'Bingkai Perak', col: '#d0d8e8', koin: 2500 },
  { id: 'fr-emas', kind: 'frame', n: 'Bingkai Emas', col: '#ffd34a', koin: 8000 },
  { id: 'fr-permata', kind: 'frame', n: 'Bingkai Permata', col: '#5fb8ff', ber: 199 },
  { id: 'fr-mitos', kind: 'frame', n: 'Bingkai Mitos', col: '#c57bff', req: 'Selesaikan Tantangan Mitos' },
];
export const effectOn = kind => { const id = (PR.fxOn || {})[kind], E = EFFECTS.find(e => e.id === id); return E && ownsFx(id) ? E : null; };
export function equipEffect(id) { const E = EFFECTS.find(e => e.id === id); PR.fxOn = { ...(PR.fxOn || {}), [E.kind]: id }; saveProfile(); }

// ---------- Beli langsung ----------
export function buyWith(item, cur, kind) {
  const price = cur === 'ber' ? item.ber : item.koin; if (!price) return 'tidak';
  const disc = flashSale().id === item.id ? 0.7 : 1, cost = Math.round(price * disc);
  if ((cur === 'ber' ? PR.berlian : PR.koin) < cost) return 'kurang';
  if (cur === 'ber') PR.berlian -= cost; else PR.koin -= cost;
  grantItem(kind, item.id); saveProfile(); return 'ok';
}
function grantItem(kind, id) {
  if (kind === 'hero') { if (!PR.owned.includes(id)) PR.owned.push(id); }
  else if (kind === 'skin') { if (!PR.skins.includes(id)) PR.skins.push(id); }
  else if (kind === 'fx') { PR.fx = [...new Set([...(PR.fx || []), id])]; }
}

// ---------- Serpihan: tukar dengan hero/skin (jaminan setelah peti) ----------
export const SHARD_COST = { hero: 200, elit: 60, spesial: 160, premium: 400 };
export function exchange(kind, id) {
  const c = kind === 'hero' ? SHARD_COST.hero : SHARD_COST[skinOf(id).tier];
  if ((PR.serpihan || 0) < c) return 'kurang'; PR.serpihan -= c; grantItem(kind, id); saveProfile(); return 'ok';
}

// ---------- Peti (isi acak; peluang ditampilkan jelas) ----------
export const CHESTS = [
  { id: 'perunggu', n: 'Peti Perunggu', koin: 1200, col: '#c98a4a', odds: [['koin', 55, 'Emas 300-900'], ['serpihan', 30, 'Serpihan 5-15'], ['elit', 8, 'Skin Elit acak'], ['berlian', 6, 'Emas 1.000-3.000'], ['hero', 1, 'Hero acak']] },
  { id: 'permata', n: 'Peti Permata', ber: 60, col: '#5fb8ff', pity: 10, odds: [['serpihan', 43, 'Serpihan 15-40'], ['elit', 25, 'Skin Elit acak'], ['spesial', 12, 'Skin Spesial acak'], ['hero', 10, 'Hero acak'], ['berlian', 8, 'Emas 3.000-9.000'], ['premium', 2, 'Skin Premium 3D acak']] },
];
// Duplikat diubah jadi Serpihan.
const DUP = { hero: 100, elit: 30, spesial: 80, premium: 200 };
function rollOne(C) {
  const pityHit = C.pity && (PR.pity || 0) + 1 >= C.pity;
  let r = Math.random() * 100, kind = C.odds[C.odds.length - 1][0];
  for (const [k, p] of C.odds) { if (r < p) { kind = k; break; } r -= p; }
  if (pityHit && kind !== 'spesial' && kind !== 'hero') kind = Math.random() < 0.5 ? 'spesial' : 'hero';
  if (C.pity) PR.pity = kind === 'spesial' || kind === 'hero' || kind === 'premium' ? 0 : (PR.pity || 0) + 1;
  if (kind === 'koin') { const v = ri(300, 900); PR.koin += v; return { t: `+${v} Emas`, kind }; }
  if (kind === 'berlian') { const v = C.ber ? ri(3000, 9000) : ri(1000, 3000); PR.koin += v; return { t: `+${v} Emas`, kind }; } // Peti tidak pernah mengeluarkan Diamond Skular (uang asli).
  if (kind === 'serpihan') { const v = C.ber ? ri(15, 40) : ri(5, 15); PR.serpihan = (PR.serpihan || 0) + v; return { t: `+${v} Serpihan`, kind }; }
  if (kind === 'hero') {
    const h = rnd(HERO_IDS.filter(x => !FREE_HEROES.includes(x)));
    if (keepsHero(h)) { PR.serpihan = (PR.serpihan || 0) + DUP.hero; return { t: `${HEROES[h].n} (duplikat) → +${DUP.hero} Serpihan`, kind, hero: h }; }
    grantItem('hero', h); return { t: `HERO BARU: ${HEROES[h].n}!`, kind, hero: h, big: 1 };
  }
  const s = rnd(SKINS.filter(x => x.tier === kind));
  if (keepsSkin(s.id)) { PR.serpihan = (PR.serpihan || 0) + DUP[kind]; return { t: `${s.n} (duplikat) → +${DUP[kind]} Serpihan`, kind, skin: s.id }; }
  grantItem('skin', s.id); return { t: `SKIN: ${s.n}!`, kind, skin: s.id, big: 1 };
}
export function openChest(id, n = 1) {
  const C = CHESTS.find(c => c.id === id), cost = (C.ber || C.koin) * (n >= 10 ? 9 : n);
  if ((C.ber ? PR.berlian : PR.koin) < cost) return { err: 'kurang' };
  if (C.ber) PR.berlian -= cost; else PR.koin -= cost;
  const out = Array.from({ length: n }, () => rollOne(C)); PR.chestsOpened = (PR.chestsOpened || 0) + n; saveProfile(); return { out };
}
// Peti hadiah (login, pass): dibuka tanpa memotong Diamond, karena Diamond sekarang uang asli di server.
export function freeChest(id, n = 1) {
  const C = CHESTS.find(c => c.id === id); const out = Array.from({ length: n }, () => rollOne(C));
  PR.chestsOpened = (PR.chestsOpened || 0) + n; saveProfile(); return { out };
}

// ---------- Hadiah harian (7 hari, berulang) ----------
export const LOGIN = [{ t: '300 Emas', koin: 300 }, { t: '20 Serpihan', serpihan: 20 }, { t: '600 Emas', koin: 600 }, { t: '10 Diamond', ber: 10 }, { t: '40 Serpihan', serpihan: 40 }, { t: '1.000 Emas', koin: 1000 }, { t: 'Peti Permata', chest: 'permata' }];
export function loginState() { const L = PR.login || { day: 0, last: null }; return { day: L.day % 7, ready: L.last !== today(), L }; }
export function claimLogin() {
  const { day, ready } = loginState(); if (!ready) return null; const R = LOGIN[day];
  PR.koin += R.koin || 0; PR.berlian += R.ber || 0; PR.serpihan = (PR.serpihan || 0) + (R.serpihan || 0);
  let extra = null; if (R.chest) { extra = freeChest(R.chest, 1).out?.[0]; }
  PR.login = { day: (PR.login?.day || 0) + 1, last: today() }; saveProfile(); return { R, extra };
}

// ---------- Pass Musim (30 tingkat, gratis + premium) ----------
export const PASS = { tiers: 30, xpPer: 100, premiumBer: 299, plusBer: 699, season: 'Musim Seleksi 1' };
const passFree = t => t % 5 === 0 ? { t: '50 Serpihan', serpihan: 50 } : t % 3 === 0 ? { t: '5 Diamond', ber: 5 } : { t: `${200 + t * 20} Emas`, koin: 200 + t * 20 };
const passPrem = t => t === 30 ? { t: 'Bingkai Musim + Skin Spesial pilihan', frame: 'fr-musim', skinPick: 1 } : t % 10 === 0 ? { t: 'Peti Permata x3', chest: 3 } : t % 5 === 0 ? { t: 'Recall Musim', fx: 'rc-musim' } : t % 2 === 0 ? { t: '25 Diamond', ber: 25 } : { t: '40 Serpihan', serpihan: 40 };
export const passReward = (t, prem) => prem ? passPrem(t) : passFree(t);
export const passTier = () => Math.min(PASS.tiers, Math.floor((PR.pass?.xp || 0) / PASS.xpPer));
export function addPassXp(x) { PR.pass = { xp: 0, prem: false, got: {}, ...(PR.pass || {}) }; PR.pass.xp += x; }
export function buyPass(plus) {
  const c = plus ? PASS.plusBer : PASS.premiumBer; if (PR.pass?.prem) return 'sudah'; if (PR.berlian < c) return 'kurang';
  PR.berlian -= c; addPassXp(plus ? PASS.xpPer * 10 : 0); PR.pass.prem = true; saveProfile(); return 'ok';
}
export function claimPass(t, prem) {
  PR.pass = { xp: 0, prem: false, got: {}, ...(PR.pass || {}) }; const key = (prem ? 'p' : 'f') + t;
  if (PR.pass.got[key] || passTier() < t || (prem && !PR.pass.prem)) return null;
  const R = passReward(t, prem); PR.pass.got[key] = 1;
  PR.koin += R.koin || 0; PR.berlian += R.ber || 0; PR.serpihan = (PR.serpihan || 0) + (R.serpihan || 0);
  if (R.chest) { freeChest('permata', R.chest); }
  if (R.fx) { if (!EFFECTS.find(e => e.id === R.fx)) EFFECTS.push({ id: R.fx, kind: 'recall', n: 'Recall Musim', col: '#ffe27a', pass: 1 }); grantItem('fx', R.fx); }
  if (R.frame) { if (!EFFECTS.find(e => e.id === R.frame)) EFFECTS.push({ id: R.frame, kind: 'frame', n: 'Bingkai Musim', col: '#ffe27a', pass: 1 }); grantItem('fx', R.frame); PR.serpihan += SHARD_COST.spesial; }
  saveProfile(); return R;
}

// ---------- Penawaran kilat harian (diskon 30%, berganti tiap hari) ----------
export function flashSale() {
  const d = today(), seed = [...d].reduce((a, c) => a * 31 + c.charCodeAt(0) | 0, 7) >>> 0;
  const pool = [...SKINS.filter(s => s.ber), ...HERO_SHOP.filter(h => !h.free)];
  const it = pool[seed % pool.length]; const n = new Date(); return { id: it.id, it, kind: it.hero ? 'skin' : 'hero', ends: new Date(n.getFullYear(), n.getMonth(), n.getDate(), 23, 59, 59) };
}

// ---------- Isi Diamond (uang asli: WADAH, belum aktif) ----------
// Harga contoh dalam Rupiah. Cek biaya sebelum aktif: potongan payment gateway / app store (15-30%), pajak, dan harga per Diamond.
export const TOPUP = [
  // Sama dengan paket Diamond di Toko Skular (tabel products, coin_amount). Harga sengaja tidak ditampilkan di game.
  { id: 'diamond_88', ber: 88, tag: 'Starter' }, { id: 'diamond_238', ber: 238, tag: 'Pas buat coba' },
  { id: 'diamond_498', ber: 498, tag: 'Paling laris' }, { id: 'diamond_1088', ber: 1088, tag: 'Paling hemat' },
];
export const firstBonus = () => false; // Bonus sudah ada di paketnya; tidak ada bonus 2x pembelian pertama.
export function requestPayment(pkgId) {
  // Pembayaran lewat Toko Skular (Midtrans). Webhook server yang menambah Emas, bukan klien.
  openTopUp();
  return { ok: true, msg: 'Membuka Toko Skular...' };
}
// Mode simulasi pengembang di localhost saja (dompet lokal, tidak menyentuh server).
export function grantTopUp(pkgId) {
  const p = TOPUP.find(x => x.id === pkgId); if (!p || walletOnline()) return null;
  PR.berlian += p.ber; saveProfile(); return { ber: p.ber, bonus: 0 };
}
export function claimMonthly() { const M = PR.monthly; if (!M || Date.now() > M.until || M.last === today()) return 0; M.last = today(); PR.berlian += 20; saveProfile(); return 20; }
export const devPay = () => !walletOnline() && /^(localhost|127\.0\.0\.1)$/.test(location.hostname);

// Hadiah pass dari battle (dipanggil awardMatch).
export function passXpFromMatch(win, quizOk) { const x = (win ? 90 : 60) + quizOk * 10; addPassXp(x); return x; }
export const emblemList = () => Object.keys(EMBLEMS);
export const monthlyReady = () => !!PR.monthly && Date.now() < PR.monthly.until && PR.monthly.last !== today();
