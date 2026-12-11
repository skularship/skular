// v0.9: mode battlefield + loop harian (rank musim, misi, streak, peti battle, mastery hero).
import { DIFFS, HERO_IDS } from './config.js';
import { PR, saveProfile } from './profile.js';
import { ownedHeroes } from './economy.js';

const today = () => { const d = new Date(); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; };
const dayNum = () => Math.floor((Date.now() - new Date().getTimezoneOffset() * 6e4) / 864e5);
const weekId = () => Math.floor((dayNum() + 3) / 7);

// ---------- mode ----------
export const ARCADES = [
  { id: 'kacau', n: 'Kacau', d: 'Cooldown -50%, gold & EXP x1,5. Skill di mana-mana.', rules: { cd: 0.5, gold: 1.5, xp: 1.5 } },
  { id: 'kembar', n: 'Kembar', d: 'Semua 10 hero sama dengan pilihanmu. Siapa paling jago?', rules: { same: true } },
  { id: 'raksasa', n: 'Raksasa', d: 'Semua hero mulai level 6 dengan HP x1,6. Pertarungan panjang.', rules: { startLv: 6, hpMul: 1.6, gold: 1.3 } },
];
export const arcadeToday = () => ARCADES[dayNum() % ARCADES.length];
export const MODES = [
  { id: 'klasik', n: 'Klasik', d: '5v5 tiga lane. Tingkat bot dipilih sendiri, termasuk Tantangan.', c: '#3aa0ff' },
  { id: 'ranked', n: 'Ranked', d: 'Kumpulkan bintang, naik rank Prajurit sampai Mitos Abadi. Bot mengikuti rank.', c: '#ffc23a' },
  { id: 'brawl', n: 'Brawl', d: 'Satu lane, hero acak, mulai level 4, gold cepat. Sekitar 5 menit.', c: '#ff5a7a' },
  { id: 'arcade', n: 'Arcade', d: 'Aturan unik yang berganti tiap hari.', c: '#b77bff' },
  { id: 'komando', n: 'Fun', d: 'Ganti hero kapan saja, mulai level 4, kalahkan Lord lalu JADI LORD.', c: '#ff7ad8' },
  { id: 'custom', n: 'Custom', d: 'Atur sendiri jumlah pemain, cooldown, gold, dan level awal.', c: '#3fd0a0' },
];
export const CUSTOM_OPTS = { size: [1, 3, 5], cd: [1, 0.5], gold: [1, 2, 3], startLv: [1, 4, 8] };
export function customCfg() { return Object.assign({ size: 5, cd: 1, gold: 1, startLv: 1 }, PR.custom || {}); }

// Mengembalikan { diff, rules } untuk newMatch.
export function matchSetup(mode, diff) {
  const m = mode || 'klasik';
  if (m === 'ranked') return { diff: rankInfo().t, rules: { mode: m, noCh: true } };
  if (m === 'brawl') return { diff: Math.max(2, Math.min(diff, 4)), rules: { mode: m, lanes: ['mid'], startLv: 4, gold: 1.8, xp: 1.8, noCh: true, randomHero: true } };
  if (m === 'arcade') { const A = arcadeToday(); return { diff: Math.min(diff, 4), rules: { mode: m, arc: A.id, noCh: true, ...A.rules } }; }
  if (m === 'komando') return { diff, rules: { mode: m, noCh: true, swap: true, lordRide: true, startLv: 4, allSkills: true, startGold: 1000, structHp: 1.9, lateT: 540 } };
  if (m === 'custom') { const c = customCfg(); return { diff, rules: { mode: m, noCh: true, size: c.size, cd: c.cd, gold: c.gold, xp: c.gold, startLv: c.startLv, lanes: c.size < 5 ? ['mid'] : null } }; }
  return { diff, rules: { mode: 'klasik' } };
}

// ---------- Ranked: rank = indeks DIFFS 1..10 ----------
const NEED = t => t <= 2 ? 3 : t <= 4 ? 4 : t <= 6 ? 5 : 25;
const SEASON_DAYS = 30;
export function rankInfo() {
  const R = PR.rank || (PR.rank = { t: 1, st: 0, gigih: 0, best: 1, season: 1, start: dayNum() });
  if (dayNum() - R.start >= SEASON_DAYS) { // akhir musim: hadiah + turun 2 tingkat
    const ber = R.best * 10; PR.berlian += ber; PR.seasonMsg = `Musim ${R.season} selesai! Rank terbaik ${DIFFS[R.best].n}: +${ber} Diamond.`;
    Object.assign(R, { t: Math.max(1, R.t - 2), st: 0, best: Math.max(1, R.t - 2), season: R.season + 1, start: dayNum(), gigih: 0 }); saveProfile();
  }
  return { ...R, need: R.t >= 10 ? Infinity : NEED(R.t), n: DIFFS[R.t].n, daysLeft: SEASON_DAYS - (dayNum() - R.start) };
}
export function applyRanked(win, rate, mvp) {
  const R = PR.rank || rankInfo() && PR.rank, lines = [], before = { t: R.t, st: R.st };
  if (win) { R.st++; lines.push('Menang +1 ★'); if (mvp && R.t >= 3) { R.st++; lines.push('MVP +1 ★'); } }
  else if (R.t <= 2) lines.push('Kalah · bintang aman (Prajurit/Elit)');
  else if (R.gigih >= 100) { R.gigih -= 100; lines.push('Poin Gigih 100 melindungi bintang'); }
  else if (R.st > 0 || R.t > 1) { R.st--; lines.push('Kalah −1 ★'); }
  R.gigih = Math.min(150, R.gigih + Math.round(rate * 4) + (win ? 0 : 10));
  while (R.t < 10 && R.st >= NEED(R.t)) { R.st -= NEED(R.t); R.t++; lines.push(`NAIK RANK: ${DIFFS[R.t].n}!`); }
  if (R.st < 0) { if (R.t > 1) { R.t--; R.st = NEED(R.t) - 1; lines.push(`Turun ke ${DIFFS[R.t].n}`); } else R.st = 0; }
  R.best = Math.max(R.best, R.t); saveProfile();
  return { lines, up: R.t > before.t, down: R.t < before.t };
}

// ---------- Misi harian & mingguan ----------
const DAILY_POOL = [
  { id: 'main3', n: 'Main 3 battle', k: 'match', g: 3, r: { koin: 150 } },
  { id: 'win1', n: 'Menang 1 battle', k: 'win', g: 1, r: { koin: 120 } },
  { id: 'kill8', n: 'Dapat 8 kill', k: 'kill', g: 8, r: { koin: 100 } },
  { id: 'asist10', n: 'Dapat 10 assist', k: 'assist', g: 10, r: { koin: 100 } },
  { id: 'soal3', n: 'Jawab 3 soal benar', k: 'quiz', g: 3, r: { ber: 2 } },
  { id: 'rank1', n: 'Main 1 Ranked', k: 'ranked', g: 1, r: { koin: 120 } },
  { id: 'brawl1', n: 'Main 1 Brawl/Arcade', k: 'fun', g: 1, r: { koin: 100 } },
  { id: 'tower3', n: 'Hancurkan 3 tower', k: 'tower', g: 3, r: { koin: 120 } },
  { id: 'komando1', n: 'Main 1 mode Fun', k: 'komando', g: 1, r: { koin: 120 } },
];
const WEEKLY_POOL = [
  { id: 'w_main15', n: 'Main 15 battle', k: 'match', g: 15, r: { ber: 10 } },
  { id: 'w_win8', n: 'Menang 8 battle', k: 'win', g: 8, r: { ber: 10 } },
  { id: 'w_kill50', n: 'Dapat 50 kill', k: 'kill', g: 50, r: { koin: 800 } },
  { id: 'w_rank5', n: 'Menang 5 Ranked', k: 'rankwin', g: 5, r: { ber: 15 } },
  { id: 'w_mvp3', n: 'Jadi MVP 3 kali', k: 'mvp', g: 3, r: { koin: 600 } },
];
const pick = (pool, n, seed) => { const a = [...pool]; let s = seed; for (let i = a.length - 1; i > 0; i--) { s = (s * 9301 + 49297) % 233280; const j = Math.floor(s / 233280 * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; } return a.slice(0, n); };
export function quests() {
  const Q = PR.quest || (PR.quest = {});
  if (Q.day !== today()) { Q.day = today(); Q.d = pick(DAILY_POOL, 4, dayNum()).map(q => ({ id: q.id, p: 0, got: false })); }
  if (Q.wk !== weekId()) { Q.wk = weekId(); Q.w = WEEKLY_POOL.map(q => ({ id: q.id, p: 0, got: false })); }
  const full = (L, pool) => L.map(x => ({ ...pool.find(q => q.id === x.id), ...x }));
  return { daily: full(Q.d, DAILY_POOL), weekly: full(Q.w, WEEKLY_POOL) };
}
export const questReady = () => { const q = quests(); return [...q.daily, ...q.weekly].some(x => x.p >= x.g && !x.got); };
export function claimQuest(id) {
  const Q = PR.quest, all = [...Q.d, ...Q.w], x = all.find(q => q.id === id), def = [...DAILY_POOL, ...WEEKLY_POOL].find(q => q.id === id);
  if (!x || x.got || x.p < def.g) return null;
  x.got = true; PR.koin += def.r.koin || 0; PR.berlian += def.r.ber || 0; saveProfile(); return def.r;
}

// ---------- hasil match: misi, streak, peti battle, mastery ----------
export const MASTERY = [0, 60, 160, 320, 540, 820, 1180, 1620, 2160, 2800];
export const MASTERY_T = ['Pemula', 'Murid', 'Terlatih', 'Mahir', 'Ahli', 'Veteran', 'Elit', 'Master', 'Grandmaster', 'Legenda'];
export const masteryLv = p => MASTERY.filter(x => p >= x).length;
export function afterMatch({ win, mode, hid, k, a, mvp, quiz, towers }) {
  quests(); const ev = { match: 1, win: win ? 1 : 0, kill: k, assist: a, quiz, ranked: mode === 'ranked' ? 1 : 0, fun: mode === 'brawl' || mode === 'arcade' ? 1 : 0, tower: towers, rankwin: mode === 'ranked' && win ? 1 : 0, komando: mode === 'komando' ? 1 : 0, mvp: mvp ? 1 : 0 };
  const defs = [...DAILY_POOL, ...WEEKLY_POOL], done = [];
  for (const x of [...PR.quest.d, ...PR.quest.w]) { const d = defs.find(q => q.id === x.id); if (x.p >= d.g) continue; x.p = Math.min(d.g, x.p + (ev[d.k] || 0)); if (x.p >= d.g) done.push(d.n); }
  // streak menang: +10% Emas per kemenangan beruntun, maks 5
  PR.wstreak = win ? (PR.wstreak || 0) + 1 : 0;
  const streakKoin = win && PR.wstreak >= 2 ? Math.min(5, PR.wstreak - 1) * 25 : 0; PR.koin += streakKoin;
  // peti battle tiap 3 match
  PR.bchest = (PR.bchest || 0) + 1; let chest = null;
  if (PR.bchest >= 3) { PR.bchest = 0; const r = Math.random(); chest = r < 0.6 ? { koin: 200 + Math.round(Math.random() * 300) } : r < 0.9 ? { serpihan: 8 + Math.round(Math.random() * 12) } : { ber: 5 }; PR.koin += chest.koin || 0; PR.berlian += chest.ber || 0; PR.serpihan = (PR.serpihan || 0) + (chest.serpihan || 0); }
  // mastery hero
  const M = PR.mast || (PR.mast = {}); const lv0 = masteryLv(M[hid] || 0); M[hid] = (M[hid] || 0) + (win ? 30 : 15) + (mvp ? 15 : 0); const lv1 = masteryLv(M[hid]);
  saveProfile();
  return { done, streak: PR.wstreak, streakKoin, chest, chestLeft: 3 - PR.bchest, mast: { p: M[hid], lv: lv1, up: lv1 > lv0, t: MASTERY_T[lv1 - 1], next: MASTERY[lv1] } };
}
export const randomHero = () => { const own = ownedHeroes(); return own[Math.floor(Math.random() * own.length)]; };
