// Profil pemain: Emas, Diamond, level akun, riwayat battle, misi belajar. Disimpan di perangkat (localStorage)
// dan, di dalam Skular, di server per akun (cloud.js). Rumus hadiah mengikuti RANCANGAN-v06.md bagian 5.
const STORE = 'skular.profile';
import { reportMatch } from './wallet.js';
import { DIFFS, TIER_OPEN, TIER_MAX } from './config.js';
export const DIFF = DIFFS;
export const DAILY_KOIN_CAP = 1500;
export const STREAK_DAYS = 7;

// Harga contoh (Toko). Hero/skin baru belum dibuat, jadi tampil "segera hadir".
export const SHOP = {
  hero: [
    { id: 'arka', n: 'Arka', role: 'Petarung', koin: 0, ber: 0, have: true },
    { id: 'nyala', n: 'Nyala', role: 'Penyihir', koin: 0, ber: 0, have: true },
    { id: 'sentra', n: 'Sentra', role: 'Penembak', koin: 0, ber: 0, have: true },
    { id: 'kelam', n: 'Kelam', role: 'Pembunuh', koin: 0, ber: 0, have: true },
    { id: 'bayu', n: 'Bayu', role: 'Pembunuh', koin: 0, ber: 0, have: true },
    { id: 'sekar', n: 'Sekar', role: 'Petarung', koin: 0, ber: 0, have: true },
    { id: 'rangga', n: 'Rangga', role: 'Penembak', koin: 0, ber: 0, have: true },
    { id: 'baskara', n: 'Baskara', role: 'Tank', koin: 15000, ber: 399, soon: true },
    { id: 'tirta', n: 'Tirta', role: 'Pendukung', koin: 32000, ber: 599, soon: true },
  ],
  skin: [
    { id: 'arka-fajar', hero: 'arka', n: 'Arka · Fajar Emas', ber: 199, bonus: '+3% serangan', soon: true },
    { id: 'nyala-rasi', hero: 'nyala', n: 'Nyala · Rasi Bintang', ber: 499, bonus: '+3% serangan', soon: true },
    { id: 'sentra-badai', hero: 'sentra', n: 'Sentra · Mata Badai', ber: 899, bonus: '+4% serangan', soon: true },
  ],
};

// v0.7: semua hero orisinal terbuka gratis.
const FREE_HEROES = ['arka', 'nyala', 'sentra', 'kelam', 'bayu', 'sekar', 'rangga'];
const today = () => { const d = new Date(); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; };
const dayDiff = (a, b) => Math.round((new Date(b) - new Date(a)) / 864e5);
function fresh() {
  return { name: 'Pejuang Skular', lv: 1, exp: 0, koin: 0, berlian: 0, owned: [...FREE_HEROES], skins: [], emblem: null, tier: TIER_OPEN, chClear: {}, hero: 'sentra',
    history: [], stats: { matches: 0, wins: 0, mvp: 0 }, daily: { date: today(), koin: 0, firstWin: false }, learn: { last: null, streak: 0, claimed: 0, correct: 0 } };
}
function normalize(s) { const f = fresh(); s.owned = [...new Set([...(s.owned || []), ...FREE_HEROES])]; return { ...f, ...s, stats: { ...f.stats, ...s.stats }, daily: { ...f.daily, ...s.daily }, learn: { ...f.learn, ...s.learn } }; }
function load() {
  try { const s = JSON.parse(localStorage.getItem(STORE) || 'null'); if (s) return normalize(s); } catch (e) {}
  return fresh();
}
export const PR = load();
// Save game per akun (v0.14): cloud.js memasang hook ini supaya tiap simpan juga dikirim ke server Skular.
let saveHook = null;
export const setSaveHook = fn => { saveHook = fn; };
export function saveProfile() { PR.savedAt = Date.now(); try { localStorage.setItem(STORE, JSON.stringify(PR)); } catch (e) {} if (saveHook) saveHook(); }
// Ganti isi profil dengan simpanan server (tanpa menyentuh Diamond, yang selalu dari dompet server).
export function adoptProfile(s) {
  const n = normalize({ ...s }); delete n.berlian;
  for (const k of Object.keys(PR)) if (k !== 'berlian' && !(k in n)) delete PR[k];
  Object.assign(PR, n);
  try { localStorage.setItem(STORE, JSON.stringify(PR)); } catch (e) {}
}
export const expNeed = lv => 200 + lv * 60;
function rollDay() { if (PR.daily.date !== today()) PR.daily = { date: today(), koin: 0, firstWin: false }; }

// Misi Belajar: satu hari dihitung kalau ada minimal 1 soal benar. 7 hari berturut-turut = +10 Diamond.
export function noteCorrect() {
  const L = PR.learn, d = today(); L.correct++;
  if (L.last === d) return null;
  L.streak = L.last && dayDiff(L.last, d) === 1 ? L.streak + 1 : 1; L.last = d;
  let bonus = 0; if (L.streak > 0 && L.streak % STREAK_DAYS === 0) { bonus = 10; PR.berlian += bonus; }
  saveProfile(); return { streak: L.streak, bonus };
}
export function learnStreak() { const L = PR.learn; if (!L.last) return 0; return dayDiff(L.last, today()) <= 1 ? L.streak : 0; }

// Nilai performa 1-16 seperti skor MVP ML (relatif terhadap pemain terbaik di match).
export function rating(h, heroes, win) {
  const sc = x => x.k * 3 + x.a * 1.5 - x.d + x.goldTotal / 900 + x.dmgDealt / 4000 + (x.towerHits || 0) * 0.5;
  const best = Math.max(...heroes.map(sc), 1);
  return Math.max(1, Math.min(16, Math.round((2 + 12 * Math.max(0, sc(h)) / best + (win ? 2 : 0)) * 10) / 10));
}

// Hitung dan simpan hadiah satu battle. Mengembalikan rincian baris demi baris untuk layar hasil.
export function awardMatch({ win, rate, mvp, quizOk, diff, hid, k, d, a, dur, ch }) {
  rollDay();
  const D = DIFF[diff] || DIFF[3], lines = [];
  const base = win || ch ? 120 : 60, perf = Math.round(rate * 8), quiz = quizOk * 10;
  lines.push([win ? 'Menang' : 'Kalah', base], [`Performa ${rate.toFixed(1)} x 8`, perf]);
  if (quiz) lines.push([`Soal benar ${quizOk} x 10`, quiz]);
  const sub = base + perf + quiz, withDiff = Math.round(sub * D.koin);
  if (D.koin !== 1) lines.push([`Kesulitan ${D.n} x${D.koin}`, withDiff - sub]);
  const room = Math.max(0, DAILY_KOIN_CAP - PR.daily.koin), koin = Math.min(withDiff, room);
  if (koin < withDiff) lines.push([`Batas harian ${DAILY_KOIN_CAP} Emas`, koin - withDiff]);
  let ber = 0; const berLines = [];
  if (win && !PR.daily.firstWin) { PR.daily.firstWin = true; ber += 2; berLines.push(['Menang pertama hari ini', 2]); }
  if (win && mvp && diff >= 4) { ber += 3; berLines.push([`MVP di ${D.n}`, 3]); }
  // Tantangan (tingkat 7-10): berhasil pertama kali = Diamond besar + buka tingkat berikutnya
  let unlock = 0;
  if (ch && D.ch) { const first = !PR.chClear[diff]; PR.chClear[diff] = (PR.chClear[diff] || 0) + 1; const b = first ? D.ch.ber : Math.round(D.ch.ber / 5); ber += b; berLines.push([first ? `Tantangan ${D.n} pertama kali` : `Tantangan ${D.n}`, b]); if (diff >= (PR.tier || TIER_OPEN) && diff < TIER_MAX) { PR.tier = diff + 1; unlock = PR.tier; } }
  PR.koin += koin; PR.berlian += ber; PR.daily.koin += koin;
  // EXP akun
  const exp = (win ? 90 : 50) + Math.round(rate * 4); PR.exp += exp; let up = 0;
  while (PR.exp >= expNeed(PR.lv)) { PR.exp -= expNeed(PR.lv); PR.lv++; up++; }
  PR.stats.matches++; if (win) PR.stats.wins++; if (mvp) PR.stats.mvp++;
  PR.history.unshift({ hid, win, k, d, a, koin, ber, rate, diff, dur, date: Date.now() }); PR.history = PR.history.slice(0, 20);
  saveProfile(); reportMatch();
  return { unlock, koin, ber, lines, berLines, exp, up, total: { koin: PR.koin, berlian: PR.berlian } };
}
export function buy(item, cur) {
  const price = cur === 'ber' ? item.ber : item.koin;
  if (item.soon) return 'soon';
  if ((cur === 'ber' ? PR.berlian : PR.koin) < price) return 'kurang';
  if (cur === 'ber') PR.berlian -= price; else PR.koin -= price;
  (item.hero ? PR.skins : PR.owned).push(item.id); saveProfile(); return 'ok';
}
