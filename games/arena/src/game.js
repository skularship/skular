// Inti simulasi: entity, combat, minion, tower, monster, ekonomi.
import {
  EMBLEMS, EMBLEM_OF, HEROES, HERO_IDS, ITEMS, MINION, TOWER, CRYSTAL, MONSTERS, CAMPS, LANES, BASES, BUSHES,
  WAVE_EVERY, FIRST_WAVE, SUPER_MINION_AT, LORD_AT, TURTLE_AT, MAX_LV, xpNeed, SPELL, SPELLS, SPELL_OF, RECALL_TIME, REGEN, DIFFS, HERO_3D } from './config.js';
import { slide, blocked, findPath, nearestFree } from './nav.js';
import * as FX from './fx.js';
import { castSkill, updateSkillObjs, autoLevel, updCar, updRider, endCar, dismount } from './skills.js';
import { botThink } from './ai.js';
import { SFX, announce } from './audio.js';
import { S as SET } from './settings.js';

export const G = { R: {},
  t: 0, ents: [], heroes: [], player: null, over: false, winner: -1, score: [0, 0], nid: 1,
  projs: [], objs: [], hitstop: 0, wave: 0, nextWave: FIRST_WAVE, firstBlood: false, events: [],
  autoPlayer: false, lordUp: false, turtleUp: false, feed: [], structs: [],
};
export const dist = (a, b) => Math.hypot(a.x - b.x, a.z - b.z);
export const alive = e => e && !e.dead;
const clamp = (v, a, b) => v < a ? a : v > b ? b : v;

// ---------- pembuatan entity ----------
function base(kind, team, x, z) {
  return { id: G.nid++, kind, team, x, z, r: 0.7, hp: 1, maxHp: 1, def: 0, atk: 0, aspd: 1, range: 2, speed: 0, dead: false,
    atkCd: 0, wind: 0, windTgt: null, face: 0, tgt: null, hitBy: new Map(), slowT: 0, slowAmt: 0, stunT: 0, animAtk: -9, animCast: -9, flashT: -9, lastDmgT: -99 };
}
function lanePath(lane, team) { const p = LANES[lane].map(q => [...q]); return team ? p.reverse() : p; }
function pointAt(path, d) {
  for (let i = 0; i < path.length - 1; i++) {
    const [ax, az] = path[i], [bx, bz] = path[i + 1], L = Math.hypot(bx - ax, bz - az);
    if (d <= L) return [ax + (bx - ax) * d / L, az + (bz - az) * d / L];
    d -= L;
  }
  return path[path.length - 1];
}
export function mkHero(hid, variant, team, opts = {}) {
  const H = HEROES[hid], B = BASES[team];
  const u = base('hero', team, B.fountain.x, B.fountain.z);
  Object.assign(u, { hid, variant, skinBonus: opts.skinBonus || 0, emMul: opts.emMul || 1, name: opts.name || H.n, isP: !!opts.isP, lane: opts.lane || H.lane, role: opts.role || 'laner',
    lv: 1, xp: 0, gold: 300, items: [], cd: [0, 0, 0, 0], sl: [0, 0, 0, 0], sp: 1, emblem: opts.emblem || EMBLEM_OF[H.role] || 'pejuang', combo: 0, atkN: 0, lastAtkT: -9, spellT: -9, k: 0, d: 0, a: 0, streak: 0, respawnAt: 0, spellCd: 0, regenCd: 0, regenT: 0, recallT: 0,
    buffs: {}, dash: null, leap: null, chan: null, revealT: 0, multi: { n: 0, t: -99 }, goldTotal: 0, dmgDealt: 0, dmgTaken: 0, r: 0.75, melee: H.melee, magic: !!H.magic,
    moveDir: { x: 0, z: 0 }, wantAtk: false, bot: opts.isP ? null : { st: 'lane', path: null, pathT: 0, goal: null, think: 0 } });
  u.spell = opts.spell && SPELLS[opts.spell] ? opts.spell : SPELL_OF(H.role, u.lane);
  recalc(u); u.hp = u.maxHp; u.mp = u.maxMp;
  G.ents.push(u); G.heroes.push(u);
  return u;
}
export function recalc(u) {
  const H = HEROES[u.hid], L = u.lv - 1, pct = u.hp / (u.maxHp || 1);
  let hp = H.hp * (1 + 0.085 * L), atk = H.atk * (1 + 0.06 * L), def = H.def + 1.6 * L, mdef = (H.mdef || 10) + 1.1 * L, mag = H.mag || 0, crit = H.crit || 0, aspd = H.aspd * (1 + 0.02 * L), speed = H.speed, mp = H.mp * (1 + 0.05 * L), cdr = 0, ls = 0;
  const X = { critDmg: 0, pen: 0, mpen: 0, sv: 0, onhit: 0, burn: 0, anti: 0, regen: 0, shieldLow: 0 };
  for (const k of u.items) {
    const I = ITEMS[k]; hp += I.hp || 0; atk += I.atk || 0; def += I.def || 0; mdef += I.mdef || 0; mag += I.mag || 0; crit += I.crit || 0;
    if (I.adapt) { if (H.dtype === 'magic') mag += I.adapt; else atk += I.adapt; }
    aspd += (I.aspd || 0) * H.aspd; speed += I.speed || 0; cdr += I.cdr || 0; ls += I.ls || 0; mp += I.mp || 0;
    for (const x in X) X[x] += I[x] || 0;
  }
  Object.assign(u, X);
  if (u.buffs.merah > G.t) atk *= 1.15;
  if (u.buffs.semangat > G.t) { atk *= 1.15; mag *= 1.15; }
  // hero jarak dekat lebih tangguh (v0.7): HP +12%, pertahanan +10%, lifesteal dasar 6%
  if (H.melee) { hp *= 1.12; def *= 1.1; mdef *= 1.1; ls += 0.06; }
  // emblem
  const E0 = EMBLEMS[u.emblem], em = u.emMul || 1, E = E0 && Object.fromEntries(Object.entries(E0).map(([k, v]) => [k, typeof v === 'number' ? v * em : v])); if (E) { hp += E.hp || 0; def += E.def || 0; atk += E.atk || 0; mag += E.mag || 0; cdr += E.cdr || 0; speed += E.speed || 0; ls += E.ls || 0; u.pen += E.pen || 0; u.mpen += E.mpen || 0; }
  if (u.buffs.ungu > G.t) cdr += 0.2;
  if (u.skinBonus) { atk *= 1 + u.skinBonus; mag *= 1 + u.skinBonus; } // atribut skin
  if (G.R && G.R.hpMul) hp *= G.R.hpMul;
  if (u.team === 1 && G.D) { hp *= G.D.ehp; atk *= G.D.edmg; mag *= G.D.edmg; cdr += G.D.ecdr; } // tingkat tantangan
  u.maxHp = Math.round(hp); u.atk = atk; u.def = def; u.mdef = mdef; u.mag = mag; u.crit = Math.min(0.8, crit); u.aspd = aspd; u.speed = speed; u.cdr = Math.min(0.4, cdr); u.ls = ls; u.maxMp = Math.round(mp);
  if (u.form) { u.atk *= 1.15; u.def += 15; } // Gempar wujud beruang
  if (u.lordForm) { u.maxHp += 5200 + u.lv * 200; u.atk = Math.max(u.atk, u.mag) + 160; u.def += 35; u.mdef += 35; u.speed *= 0.95; u.aspd = Math.max(0.75, u.aspd * 0.8); } // mode Komando: wujud Naga Lord
  if (u.car) { u.def += 25; u.mdef += 25; }
  u.r = u.lordForm ? 1.5 : u.car ? 1.25 : 0.75;
  u.range = u.lordForm ? 3.4 : u.form ? 2.3 : H.range; u.melee = u.lordForm || u.form ? true : H.melee; u.hp = Math.min(u.maxHp, u.hp > 0 ? pct * u.maxHp : u.hp);
}
function mkMinion(sub, team, lane, d0) {
  const M = MINION[sub], path = lanePath(lane, team), [x, z] = pointAt(path, 3 + d0);
  const u = base('minion', team, x, z);
  const mins = G.t / 60, sup = G.t >= SUPER_MINION_AT ? 1.7 + 0.15 * (G.t - SUPER_MINION_AT) / 60 : 1, sc = (1 + 0.05 * mins) * sup;
  Object.assign(u, { sub, lane, path, wp: 1, r: M.r, maxHp: Math.round(M.hp * sc), atk: M.atk * sc, def: M.def, aspd: M.aspd, range: M.range, speed: M.speed, gold: M.gold, xp: M.xp, superM: sup > 1 });
  u.hp = u.maxHp; while (u.wp < path.length - 1 && Math.hypot(path[u.wp][0] - x, path[u.wp][1] - z) < 1) u.wp++;
  G.ents.push(u); return u;
}
function mkLordAlly(team) {
  const path = lanePath('mid', team), [x, z] = pointAt(path, 2);
  const u = base('minion', team, x, z);
  Object.assign(u, { sub: 'lord', lane: 'mid', path, wp: 1, r: 1.6, maxHp: 7000, atk: 260, def: 40, aspd: 0.7, range: 3.5, speed: 3.4, gold: 200, xp: 200 });
  u.hp = u.maxHp; G.ents.push(u); return u;
}
function buildStructures() {
  const dists = { mid: [38, 22, 8], top: [58, 32, 10], bot: [58, 32, 10] };
  for (const team of [0, 1]) for (const lane of G.R.lanes || ['top', 'mid', 'bot']) {
    const path = lanePath(lane, team);
    dists[lane].forEach((d, i) => {
      const [x, z] = pointAt(path, d), u = base('tower', team, x, z);
      Object.assign(u, { lane, tier: i + 1, r: TOWER.r, maxHp: TOWER.hp[i] * (team === 1 ? G.D.estr : 1) * (G.R.structHp || 1), hp: TOWER.hp[i] * (team === 1 ? G.D.estr : 1) * (G.R.structHp || 1), atk: TOWER.atk, def: TOWER.def, aspd: TOWER.aspd, range: TOWER.range, streakT: null, streak: 0 });
      G.ents.push(u);
    });
  }
  BASES.forEach((b, team) => { const u = base('crystal', team, b.crystal.x, b.crystal.z); Object.assign(u, { r: CRYSTAL.r, maxHp: CRYSTAL.hp * (G.R.structHp || 1), hp: CRYSTAL.hp * (G.R.structHp || 1), atk: CRYSTAL.atk, def: CRYSTAL.def, aspd: CRYSTAL.aspd, range: CRYSTAL.range, streak: 0 }); G.ents.push(u); });
  CAMPS.forEach(c => { if (c.k === 'turtle' || c.k === 'lord') return; if (c.k === 'roh') { c.respawnAt = 60; return; } spawnMonster(c); });
}
function spawnMonster(c) {
  const M = MONSTERS[c.k], u = base('monster', 2, c.x, c.z), m = G.t / 60;
  // hutan makin berharga seiring waktu: gold/xp +5% per menit
  Object.assign(u, { sub: c.k, camp: c, hx: c.x, hz: c.z, r: M.r, maxHp: M.hp * (1 + 0.04 * m), atk: M.atk * (1 + 0.04 * m), def: M.def, aspd: 0.8, range: M.r + 1.6, speed: 4, gold: Math.round(M.gold * (1 + 0.05 * m)), xp: Math.round(M.xp * (1 + 0.05 * m)), face: Math.PI });
  u.hp = u.maxHp; c.ent = u; c.respawnAt = 0; G.ents.push(u); return u;
}

export function newMatch(playerHero, playerVariant = 0, diff = 3, emblem = null, pOpts = {}) {
  G.diff = diff; const R = G.R = pOpts.rules || {}; G.D = DIFFS[diff] || DIFFS[3]; if (R.noCh) G.D = { ...G.D, ch: null };
  if (G.chest) FX.removeChest(G.chest.view);
  Object.assign(G, { clones: [], orders: {}, chat: [], swapCd: 0, lordOffer: 0, _cSay: null, _cSayT: -99, _lordWarn: -99, chDone: false, chFail: false, chest: null, chestT: 90, offer: null, t: 0, ents: [], heroes: [], player: null, over: false, winner: -1, score: [0, 0], nid: 1, projs: [], objs: [], hitstop: 0, wave: 0, nextWave: FIRST_WAVE, firstBlood: false, events: [], lordUp: false, turtleUp: false, feed: [] });
  for (const c of CAMPS) { c.ent = null; c.respawnAt = 0; }
  buildStructures(); G.structs = G.ents.filter(e => e.kind === 'tower' || e.kind === 'crystal');
  // Komposisi ala ML: jungler, gold lane, mid, exp lane, roamer.
  // v0.7: satu tim tidak boleh berisi hero kembar. Bot memilih hero sesuai slot yang kosong.
  let slots = [{ lane: 'top', role: 'laner' }, { lane: 'mid', role: 'laner' }, { lane: 'bot', role: 'laner' }, { lane: 'jungle', role: 'jungler' }, { lane: 'bot', role: 'roamer' }];
  const oneLane = R.lanes && R.lanes.length === 1, size = R.size || 5;
  const PREF = [['arka', 'sekar', 'wanara', 'ratri', 'bayu'], ['nyala', 'obsidi', 'lintang', 'kelam', 'rangga'], ['sentra', 'rangga', 'kirana', 'gempar', 'nyala'], ['kelam', 'bayu', 'retak', 'gempar', 'wanara', 'arka'], ['gardu', 'baskara', 'tirta', 'pelita', 'sekar', 'arka', 'nyala']];
  const slotOf = { arka: 0, sekar: 0, wanara: 0, ratri: 0, nyala: 1, obsidi: 1, lintang: 1, sentra: 2, rangga: 2, kirana: 2, kelam: 3, bayu: 3, retak: 3, gempar: 3, gardu: 4, baskara: 4, tirta: 4, pelita: 4 };
  const names = [...BOT_NAMES_SHUF()];
  const team0 = new Set();
  for (const team of [0, 1]) {
    const roster = [], used = new Set();
    if (team === 0) { roster.push({ hid: playerHero, v: playerVariant, isP: true, slot: slots[slotOf[playerHero] ?? 2] }); used.add(playerHero); }
    else if (size < 5) roster.length = 0;
    for (const s of slots) {
      if (roster.some(r => r.slot === s)) continue;
      if (roster.length >= size) break;
      if (R.same) { roster.push({ hid: playerHero, v: team ? 1 : 0, slot: s }); continue; }
      const opts = PREF[slots.indexOf(s)].filter(h => !used.has(h) && HEROES[h]);
      // variasi: kadang ambil pilihan kedua
      const hid = opts[Math.floor(Math.random() * Math.min(opts.length, 4))] || HERO_IDS.find(h => !used.has(h));
      used.add(hid); roster.push({ hid, v: 0, slot: s });
    }
    if (team === 0 && SET.tankBuddy && roster.length >= 2 && !R.same && !roster.some(r => HEROES[r.hid].role === 'TANK')) { const tk = ['gardu', 'baskara'].find(h => !used.has(h)); const rep = roster.filter(r => !r.isP).sort((a, c) => (c.slot.role === 'roamer') - (a.slot.role === 'roamer'))[0]; if (tk && rep) { used.delete(rep.hid); rep.hid = tk; used.add(tk); } }
    for (const r of roster) { if (!r.isP) r.v = team === 1 && team0.has(r.hid) ? (r.hid === playerHero && playerVariant === 1 ? 2 : 1) : HERO_3D.includes(r.hid) && Math.random() < 0.25 ? 3 : 0; if (team === 0) team0.add(r.hid); }
    roster.forEach((r, i) => {
      // Peta simetris titik (ala ML): lane emas biru = lane EXP merah, jadi top/bot tim merah ditukar ke lane fisik cerminnya.
      const ln = oneLane ? R.lanes[0] : team ? ({ top: 'bot', bot: 'top' }[r.slot.lane] || r.slot.lane) : r.slot.lane;
      const u = mkHero(r.hid, r.v, team, { isP: r.isP, emblem: r.isP ? emblem : null, ...(r.isP ? pOpts : {}), lane: ln, role: oneLane ? 'laner' : r.slot.role, name: r.isP ? 'Kamu' : names.pop() });
      const B = BASES[team], a = i * 1.25 + (team ? Math.PI : 0); u.x = B.fountain.x + Math.cos(a) * 2.2 * (team ? 1 : -1); u.z = B.fountain.z + Math.sin(a) * 2.2;
      [u.x, u.z] = nearestFree(u.x, u.z);
      u.face = team ? Math.PI * 0.75 : -Math.PI * 0.25;
      if (r.isP) G.player = u;
      if (team === 0 && !r.isP && SET.tankBuddy && !G.heroes.some(h => h.buddy) && HEROES[r.hid].role === 'TANK' && HEROES[playerHero].role !== 'TANK') u.buddy = true;
      const sl = Math.max(team === 1 ? G.D.startLv : 1, R.startLv || 1); for (let l = 1; l < sl; l++) giveXp(u, xpNeed(u.lv));
      if (R.allSkills) autoLevel(u); // semua skill langsung terbuka
      if (R.startGold) u.gold = R.startGold;
    });
  }
  return G;
}
const BOT_NAMES_SHUF = () => { const a = ['Rizky', 'Nadia', 'Bima', 'Salsa', 'Dimas', 'Aulia', 'Fajar', 'Citra', 'Raka', 'Intan', 'Yoga', 'Laras', 'Putri', 'Gilang']; for (let i = a.length - 1; i > 0; i--) { const j = (Math.random() * (i + 1)) | 0; [a[i], a[j]] = [a[j], a[i]]; } return a; };

// ---------- query ----------
export function hostile(a, b) { return a.team !== b.team && !b.dead && (b.team === 2 || a.team === 2 || true); }
export function inBush(u) {
  // dihitung sekali per posisi (banyak dipanggil oleh cek visibilitas/target)
  if (u._bx === u.x && u._bz === u.z) return u._bush;
  u._bx = u.x; u._bz = u.z; u._bush = null;
  for (const B of BUSHES) { const dx = u.x - B[0], dz = u.z - B[1]; if (dx * dx + dz * dz < B[2] * B[2]) { u._bush = B; break; } }
  return u._bush;
}
// Apakah unit u terlihat oleh tim `team`?
export function visibleTo(u, team) {
  if (u.team === team || u.kind !== 'hero') return true;
  if (u.revealT > G.t) return true;
  const b = inBush(u); if (!b) return true;
  const C = u._vc || (u._vc = {}); if (C.t === G.t && C[team] !== undefined) return C[team]; if (C.t !== G.t) { u._vc = { t: G.t }; }
  let v = false; for (const e of G.ents) if (e.team === team && !e.dead) { const dx = e.x - u.x, dz = e.z - u.z; if (dx * dx + dz * dz < 10.24) { v = true; break; } }
  u._vc[team] = v; return v;
}
export function targetable(src, e) {
  if (!e || e.dead || e.team === src.team) return false;
  if (e.kind === 'hero' && (e.leap || e.respawnAt > G.t)) return false;
  if (!visibleTo(e, src.team === 2 ? -1 : src.team)) return false;
  return true;
}
export function enemiesIn(src, x, z, rad, filter) {
  const out = [];
  for (const e of G.ents) { if (e.dead || e.team === src.team) continue; if (filter && !filter(e)) continue; if (Math.hypot(e.x - x, e.z - z) <= rad + e.r) out.push(e); }
  return out;
}
export function structProtected(e) {
  if (e.kind === 'tower') return G.ents.some(o => o.kind === 'tower' && o.team === e.team && o.lane === e.lane && !o.dead && o.tier < e.tier);
  if (e.kind === 'crystal' && e.team === 1 && G.D && G.D.ch) return true; // Tantangan: kristal musuh tidak bisa dihancurkan
  if (e.kind === 'crystal') return !(G.R.lanes || ['top', 'mid', 'bot']).some(l => !G.ents.some(o => o.kind === 'tower' && o.team === e.team && o.lane === l && !o.dead));
  return false;
}

// ---------- damage ----------
export function dealDamage(src, tgt, amount, o = {}) {
  if (!tgt || tgt.dead) return 0;
  if ((tgt.kind === 'tower' || tgt.kind === 'crystal') && structProtected(tgt)) { if (src.isP && G.t - (src._protNote || 0) > 2) { src._protNote = G.t; FX.floatText(tgt, 'Terlindungi', '#cfe2ff', 0.9); } return 0; }
  if (tgt.kind === 'hero' && tgt.leap) return 0;
  if (tgt.immuneT > G.t) return 0;
  // Tangkis (Sekar): serangan pertama yang masuk ditangkis lalu dibalas terjangan + stun
  if (tgt.ride) amount *= 0.7; // penumpang mobil taktis terlindung
  { const PT = tgt.kind === 'hero' && HEROES[tgt.hid].passive; if (PT && PT.dr && tgt.hp < tgt.maxHp * 0.4) amount *= 1 - PT.dr; }
  if (tgt.parryT > G.t && src && src !== tgt && src.kind !== 'tower' && src.kind !== 'crystal' && !src.dead) { tgt.parryT = 0; parryCounter(tgt, src); return 0; }
  // crystal tahan gempuran minion (seperti base ML): minion hanya memberi 50% damage
  if (tgt.kind === 'crystal' && src.kind === 'minion') amount *= 0.5;
  // Jenis damage ala ML: fisik dikurangi pertahanan fisik, magic dikurangi pertahanan magic, true tidak dikurangi.
  // Rumus pengurang: damage x 120 / (120 + pertahanan).
  const type = o.true ? 'true' : o.type || (o.skill && src.kind === 'hero' ? HEROES[src.hid].dtype : 'phys');
  const defv = type === 'magic' ? (tgt.mdef !== undefined ? tgt.mdef : tgt.def) : tgt.def;
  const pen = o.pen ?? (type === 'magic' ? src.mpen : src.pen) ?? 0;
  let d = type === 'true' ? amount : amount * 120 / (120 + Math.max(0, defv - (pen || 0)));
  if (tgt.kind === 'tower' || tgt.kind === 'crystal') {
    const mins = G.ents.some(m => m.kind === 'minion' && m.team === src.team && !m.dead && Math.hypot(m.x - tgt.x, m.z - tgt.z) < 9);
    if (!mins && src.kind === 'hero') d *= 0.45;
    { const lt = G.R.lateT || 420; if (G.t > lt) d *= Math.min(2, 1 + (G.t - lt) / 120); } // fase akhir: pertahanan struktur melemah bertahap (7:00 → x1, 9:00 → x2, lalu tetap) supaya match selesai sekitar 8 menit
  }
  // Tameng Gema: HP akan turun di bawah 30% -> perisai 3 dtk (jeda 40 dtk)
  if (tgt.shieldLow && tgt.hp - d < tgt.maxHp * 0.3 && G.t > (tgt.shieldCd || 0)) { tgt.buffs.shieldT = G.t + 3; tgt.shieldCd = G.t + 40; FX.floatText(tgt, 'PERISAI GEMA', '#9fd0ff', 1); }
  if (tgt.buffs && tgt.buffs.shieldT > G.t) d *= 0.7;
  // bakat emblem: Pembunuh +12% ke hero ber-HP < 50%, Penyihir +10% damage skill
  if (src.emblem === 'pembunuh' && tgt.kind === 'hero' && tgt.hp < tgt.maxHp * 0.5) d *= 1.12;
  if (src.emblem === 'penyihir' && o.skill) d *= 1.1;
  // tank (v0.11): menerima damage hero -20%, rekan di dekat tank -10%; damage tank ke hero -15%
  if (tgt.kind === 'hero' && src.kind === 'hero') {
    if (HEROES[tgt.hid].role === 'TANK') d *= 0.8; else if (G.heroes.some(h => h.team === tgt.team && !h.dead && h !== tgt && HEROES[h.hid].role === 'TANK' && Math.hypot(h.x - tgt.x, h.z - tgt.z) < 4.5)) d *= 0.9;
    if (HEROES[src.hid].role === 'TANK') d *= 0.85;
  }
  if (tgt.buffs && tgt.buffs.retT > G.t && src !== tgt && !o.reflect) { d *= 0.65; if (src.kind === 'hero' || src.kind === 'monster') dealDamage(tgt, src, d * 0.35 / 0.65, { true: 1, reflect: 1 }); }
  if (tgt.tp && src.kind === 'hero') { tgt.tp = null; if (tgt.isP) FX.floatText(tgt, 'Teleport batal', '#9fb2d0', 0.7); }
  // perisai skill (mis. Perisai Fajar) menyerap damage lebih dulu
  if (tgt.shield > 0 && tgt.shieldT > G.t) { const a = Math.min(tgt.shield, d); tgt.shield -= a; d -= a; if (d <= 0) { tgt.flashT = G.t; return 0; } }
  d = Math.max(1, Math.round(d));
  tgt.hp -= d; tgt.lastDmgT = G.t; tgt.flashT = G.t;
  if (src.kind === 'hero') { src.dmgDealt += d; if (src.ls && !o.skill) heal(src, d * src.ls, true); if (src.buffs && src.buffs.inspT > G.t && !o.skill) heal(src, d * 0.25, true); if (src.sv && o.skill) heal(src, d * src.sv, true); src.revealT = G.t + 1.2; }
  if (tgt.kind === 'hero') { tgt.dmgTaken += d; tgt.recallT = 0; if (tgt.regenT > G.t && (src.kind === 'hero' || src.kind === 'tower' || src.kind === 'crystal')) tgt.regenT = 0; if (src.kind === 'hero') tgt.hitBy.set(src.id, G.t); }
  if (tgt.kind === 'monster' && !tgt.tgt && src.kind === 'hero') tgt.tgt = src;
  if (tgt.kind === 'monster' && (tgt.sub === 'lord' || tgt.sub === 'turtle') && src.kind === 'hero') { if (!tgt.contest || tgt.contest.team !== src.team || G.t - tgt.contest.t > 6) { tgt.contest = { team: src.team, t: G.t, id: Math.random() }; if (src.team === 0 && tgt.sub === 'lord' && G.t - (G._lordWarn || -99) > 20) { G._lordWarn = G.t; FX.banner('MUSUH DATANG MEREBUT LORD!', '#ff8a92'); } } else tgt.contest.t = G.t; }
  if (tgt.kind === 'monster' && src.kind === 'hero') tgt.tgt = tgt.tgt && !tgt.tgt.dead && dist(tgt, tgt.tgt) < 6 ? tgt.tgt : src;
  // tower mengunci hero yang menyerang hero sekutunya
  if (src.kind === 'hero' && tgt.kind === 'hero') for (const t of G.ents) if ((t.kind === 'tower' || t.kind === 'crystal') && !t.dead && t.team === tgt.team && dist(t, src) < t.range + 0.5) { if (t.tgt !== src) t.streak = 0; t.tgt = src; t.aggroT = G.t; }
  const P = G.player;
  if (P && (src === P || tgt === P || (Math.hypot(tgt.x - P.x, tgt.z - P.z) < 16))) {
    // warna angka: merah = damage ke kamu, oranye = fisik, ungu = magic, putih = true, emas besar = crit
    const col = tgt === P ? '#ff4a4a' : o.crit ? '#ffc42e' : type === 'magic' ? '#c792ff' : type === 'true' ? '#ffffff' : '#ffa53a';
    if (tgt.kind === 'hero' || src === P || tgt.kind !== 'minion') FX.dmgNum(tgt, d, col, o.crit || (o.skill && d > 300), { crit: !!o.crit, dim: src !== P && tgt !== P });
  }
  if (tgt.hp <= 0) kill(tgt, src);
  return d;
}
export function heal(u, amt, quiet) {
  if (u.dead) return; if (u.antiT > G.t) amt *= 0.6; const before = u.hp; u.hp = Math.min(u.maxHp, u.hp + amt);
  if (!quiet && u.hp - before > 5 && G.player && dist(u, G.player) < 16) FX.dmgNum(u, '+' + Math.round(u.hp - before), '#5dff7a', false);
}
function parryCounter(u, src) {
  const d = dist(u, src), dx = (src.x - u.x) / (d || 1), dz = (src.z - u.z) / (d || 1);
  FX.floatText(u, 'TANGKIS!', '#ffd0e0', 0.9); FX.ring(u.x, u.z, 0.4, 2.8, '#ff4f8a', 0.4); FX.lightFlash(u.x, u.z, '#ff4f8a', 30, 0.3); SFX('hit', u);
  if (d < 7) { u.dash = { dx, dz, left: Math.max(0, Math.min(6, d - 1)), spd: 36, w: 2, hit: new Set(), dmg: 0, i: 0 }; dealDamage(u, src, u.parryDmg || 150, { skill: 1 }); stun(src, 0.6); FX.hitSpark(src, '#ff4f8a'); if (u.isP) { G.hitstop = Math.max(G.hitstop, 0.08); FX.shake(0.3); } }
}
export function slow(u, amt, dur, quiet) { if (u.kind === 'tower' || u.kind === 'crystal' || (u.buffs && u.buffs.sprintT > G.t)) return; u.slowT = Math.max(u.slowT, G.t + dur); u.slowAmt = Math.max(u.slowT > G.t ? u.slowAmt : 0, amt); if (u.kind === 'hero' && !quiet && G.t - (u._stSlow || -9) > 1.5) { u._stSlow = G.t; FX.statusText(u, 'Slow'); } }
export function stun(u, dur) { if (!(dur > 0) || u.kind === 'tower' || u.kind === 'crystal' || u.sub === 'lord' || u.sub === 'turtle' || u.immuneT > G.t || u.car) return; u.stunT = Math.max(u.stunT, G.t + dur); u.chan = null; u.recallT = 0; if (u.kind === 'hero' && G.t - (u._stStun || -9) > 1) { u._stStun = G.t; FX.statusText(u, 'Stun'); } }

// pengali ekonomi sesuai kesulitan: bot musuh berkembang lebih cepat/lambat, pemain tidak diubah
const ecoMul = u => u.kind !== 'hero' || u.isP || !G.D ? 1 : u.team === 1 ? G.D.eco : G.D.ally;
export function giveXp(u, x) {
  if (u.lv >= MAX_LV) return;
  if (u.kind === 'hero' && G.heroes.length > 2) { const E = G.heroes.filter(h => h.team !== u.team); const avg = E.reduce((a, h) => a + h.lv, 0) / (E.length || 1); if (u.lv < avg - 1) x *= 1.25; } // kejar level
  u.xp += x * ecoMul(u) * (G.R.xp || 1);
  while (u.lv < MAX_LV && u.xp >= xpNeed(u.lv)) {
    u.xp -= xpNeed(u.lv); u.lv++; u.sp++; recalc(u); u.hp = Math.min(u.maxHp, u.hp + u.maxHp * 0.08); u.mp = Math.min(u.maxMp, u.mp + u.maxMp * 0.1);
    FX.levelUp(u); if (u.isP) { SFX('levelup'); if (u.lv === 4) FX.banner('ULTIMATE BISA DIPELAJARI', '#c9a6ff'); }
  }
}
export function giveGold(u, g, show) { g *= ecoMul(u) * (G.R.gold || 1); u.gold += g; u.goldTotal += g; if (show && u.isP) { FX.goldText(u, g); SFX('coin'); } }

function kill(e, src) {
  if (e.dead) return; e.dead = true; e.hp = 0; e.deathT = G.t;
  const killer = src && src.kind === 'hero' ? src : null;
  if (e.kind === 'minion' || e.kind === 'monster') {
    const near = G.heroes.filter(h => !h.dead && h.team !== e.team && h.team !== 2 && dist(h, e) < 10 && (!killer || h.team === killer.team));
    const team = killer ? killer.team : src ? src.team : -1;
    const share = near.filter(h => h.team === team);
    if (killer) giveGold(killer, e.gold, true);
    // bonus lane samping: laner yang sendirian di lane atas/bawah mendapat +25% gold dan EXP dari minion (mendorong main di lane, tidak hanya di tengah)
    const solo = e.kind === 'minion' && share.length === 1 && share[0].role === 'laner' && share[0].lane !== 'mid';
    if (solo && killer === share[0]) giveGold(killer, Math.round(e.gold * 0.25), false);
    share.forEach(h => { if (h !== killer) giveGold(h, Math.round(e.gold * 0.35), false); giveXp(h, e.xp / Math.max(1, share.length) * (share.length > 1 ? 1.3 : 1) * (solo ? 1.25 : 1)); });
    if (e.kind === 'monster') onMonsterDeath(e, killer, team);
    FX.deathPuff(e);
    return;
  }
  if (e.kind === 'tower' || e.kind === 'crystal') {
    const team = 1 - e.team;
    G.heroes.filter(h => h.team === team).forEach(h => giveGold(h, TOWER.teamGold, h.isP));
    if (killer) giveGold(killer, TOWER.gold, true);
    FX.structureDown(e); SFX(e.kind === 'crystal' ? 'crystal' : 'towerdown', e);
    pushFeed({ type: 'tower', team, killer, victimKind: e.kind });
    if (team === 0 && e.kind === 'tower') G.offer = { kind: 'tower', until: G.t + 15 };
    if (e.kind === 'tower') { FX.banner(team === 0 ? 'TOWER MUSUH HANCUR' : 'TOWER KITA HANCUR', team === 0 ? '#8fd0ff' : '#ff8a92'); announce(team === 0 ? 'Enemy turret destroyed' : 'Our turret has been destroyed'); }
    if (e.kind === 'crystal') endMatch(team);
    return;
  }
  // hero
  if (killer && killer.elimCol) { FX.ring(e.x, e.z, 0.4, 4.5, killer.elimCol, 0.7); FX.pillar(e.x, e.z, 1.2, 5, killer.elimCol, 0.7); FX.lightFlash(e.x, e.z, killer.elimCol, 25, 0.4); } // efek eliminasi
  // curi buff: pembunuh mengambil buff Ungu/Merah korban (seperti ML)
  if (killer) for (const k of ['ungu', 'merah']) if (e.buffs[k] > G.t) { killer.buffs[k] = G.t + 60; e.buffs[k] = 0; recalc(killer); if (killer.isP) FX.banner('BUFF DICURI!', k === 'ungu' ? '#c57bff' : '#ff6a3d'); }
  // Soal Penyelamat: pemain dibunuh musuh -> soal 5 detik, benar = bangkit di tempat (maks 1x per 120 dtk)
  if (e.isP && !G.autoPlayer && SET.saveQuiz && src && src.team !== e.team && G.t > (e.saveCd || 0)) { e.saveAsk = true; e.saveCd = G.t + (G.D.saveCd || 120); }
  if (e.lordForm) { e.lordForm = null; recalc(e); }
  if (e.car) endCar(e); if (e.ride) dismount(e);
  const vStreak = e.streak; e.d++; e.streak = 0; e.respawnAt = G.t + Math.min(42, 5 + e.lv * 1.8 + Math.max(0, G.t - 300) / 15) * (e.team === 1 && G.D ? G.D.respawn : G.D ? G.D.pResp : 1); e.chan = null; e.dash = null; e.leap = null; e.recallT = 0; e.regenT = 0;
  const assists = [...e.hitBy.entries()].filter(([id, t]) => G.t - t < 10).map(([id]) => G.heroes.find(h => h.id === id)).filter(h => h && h !== killer && h.team !== e.team);
  const team = killer ? killer.team : 1 - e.team;
  G.score[team]++;
  // comeback (v0.11): pembunuh beruntun dapat gold makin kecil, membunuh yang sedang beruntun = SHUTDOWN, level lebih rendah dapat bonus
  const shut = vStreak >= 2 ? Math.min(5, vStreak) * 80 : 0, gap = killer ? Math.max(0, e.lv - killer.lv) : 0, catchUp = 1 + Math.min(0.6, gap * 0.15);
  const bounty = Math.round((200 * Math.max(0.55, 1 - 0.1 * (killer ? killer.streak : 0)) + shut) * catchUp);
  if (shut && killer && (killer.team === 0 || e.team === 0)) FX.banner(`SHUTDOWN! +${shut} gold`, '#ffd34a');
  if (killer) {
    killer.k++; killer.streak++; giveGold(killer, bounty, true); giveXp(killer, (90 + e.lv * 30) * catchUp);
    if (G.t - killer.multi.t < 10) killer.multi.n++; else killer.multi.n = 1; killer.multi.t = G.t;
  }
  assists.forEach(h => { h.a++; giveGold(h, Math.round(bounty * 0.45 / Math.max(1, assists.length)) + 40, h.isP); giveXp(h, 50 + e.lv * 15); });
  e.hitBy.clear();
  let title = '';
  if (killer) {
    if (!G.firstBlood) { G.firstBlood = true; title = 'FIRST BLOOD'; }
    const mn = killer.multi.n; if (mn === 2) title = 'DOUBLE KILL'; else if (mn === 3) title = 'TRIPLE KILL'; else if (mn === 4) title = 'MANIAC'; else if (mn >= 5) title = 'RAMPAGE';
    if (!title && killer.streak >= 3) title = ['', '', '', 'KILLING SPREE', 'DOMINATING', 'UNSTOPPABLE', 'GODLIKE', 'LEGENDARY'][Math.min(7, killer.streak)];
  }
  pushFeed({ type: 'kill', killer, victim: e, team, title });
  FX.heroDeath(e);
  if (killer && (killer.isP || e.isP)) { G.hitstop = Math.max(G.hitstop, 0.09); FX.shake(0.6); }
  if (title) announce(title.toLowerCase()); else if (killer && killer.team === 0) announce('An enemy has been slain'); else if (killer) announce('An ally has been slain');
  if (killer && killer.isP) SFX('kill'); if (e.isP) SFX('death');
  // ace
  if (G.heroes.filter(h => h.team === e.team).every(h => h.dead)) setTimeout(() => announce('Wiped out'), 1400);
}
function pushFeed(ev) { ev.t = G.t; G.feed.push(ev); G.events.push(ev); if (G.feed.length > 6) G.feed.shift(); }
function onMonsterDeath(e, killer, team) {
  const c = e.camp; c.ent = null; c.respawnAt = G.t + MONSTERS[e.sub].respawn;
  if (e.sub === 'buffA' && killer) { killer.buffs.ungu = G.t + 75; recalc(killer); if (killer.isP) FX.banner('BUFF UNGU: cooldown -20%', '#c57bff'); }
  if (e.sub === 'roh' && team >= 0) { for (const h of G.heroes) if (h.team === team && !h.dead && dist(h, e) < 14) { h.buffs.rohT = G.t + 45; if (h.isP) FX.banner('ANGIN SUNGAI: gerak +12%, regen mana', '#7ff0ff'); } }
  if (e.sub === 'buffB' && killer) { killer.buffs.merah = G.t + 75; recalc(killer); if (killer.isP) FX.banner('BUFF MERAH: serangan +15%', '#ff6a3d'); }
  if (e.sub === 'turtle' && team >= 0) { G.heroes.filter(h => h.team === team).forEach(h => giveGold(h, MONSTERS.turtle.teamGold, h.isP)); G.turtleUp = false; pushFeed({ type: 'obj', team, what: 'Kura Karang' }); if (team === 0) G.offer = { kind: 'obj', until: G.t + 15 }; announce(team === 0 ? 'Your team has slain the turtle' : 'The enemy has slain the turtle'); }
  if (e.sub === 'lord' && team >= 0) { G.heroes.filter(h => h.team === team).forEach(h => giveGold(h, MONSTERS.lord.teamGold, h.isP)); if (G.R.lordRide && team === 0 && G.player) { G.lordOffer = G.t + 15; FX.banner('LORD KALAH! Tekan JADI LORD', '#ff9ad8'); } else mkLordAlly(team); G.lordUp = false; pushFeed({ type: 'obj', team, what: 'Naga Lord' }); if (team === 0) G.offer = { kind: 'obj', until: G.t + 15 }; FX.banner(team === 0 ? 'NAGA LORD BERGABUNG DENGAN TIMMU' : 'MUSUH MENDAPAT NAGA LORD', team === 0 ? '#c9a6ff' : '#ff8a92'); announce(team === 0 ? 'Your team has slain the lord' : 'The enemy has slain the lord'); }
}

function endMatch(winner) { if (G.over) return; G.over = true; G.winner = winner; G.overT = G.t; G.hitstop = 0.4; FX.shake(1.4); }

// ---------- serangan ----------
export function startAttack(u, tgt) {
  if (u.atkCd > 0 || u.wind > 0 || u.stunT > G.t) return false;
  const haste = u.buffs && u.buffs.windT > G.t ? 1.45 : 1;
  u.atkCd = 1 / (u.aspd * haste); u.wind = u.kind === 'hero' ? (u.melee ? 0.16 : 0.12) : 0.18; u.windTgt = tgt; u.animAtk = G.t; u.tgt = tgt;
  if (u.kind === 'hero') { u.combo = G.t - u.lastAtkT < 2.5 ? u.combo % 3 + 1 : 1; u.lastAtkT = G.t; u.atkN++; }
  u.face = Math.atan2(tgt.x - u.x, tgt.z - u.z);
  if (u.kind === 'hero') { u.recallT = 0; SFX(u.melee ? 'swing' : HEROES[u.hid].dtype === 'magic' ? 'magic' : 'bow', u); }
  else if (u.kind === 'tower' || u.kind === 'crystal') SFX('tower', u);
  return true;
}
function fireAttack(u) {
  const t = u.windTgt; u.windTgt = null;
  if (!t || t.dead) return;
  let dmg = u.atk, crit = false, o = {};
  if (u.kind === 'hero') {
    // pasif hero
    if (u.hid === 'arka' && u.combo === 3) { dmg *= 1.6; o.big = 1; heal(u, u.maxHp * 0.03); }
    if ((u.hid === 'nyala' || u.hid === 'lintang') && u.spellT > G.t) { o.echo = 60 + 0.7 * u.mag; u.spellT = 0; }
    if (u.hid === 'sentra' && u.atkN % 4 === 0) crit = true;
    if (u.hid === 'kelam' && u.atkN % 3 === 0) { dmg += Math.min(600, (t.maxHp - t.hp) * 0.09); o.big = 1; }
    if (u.hid === 'bayu' && u.pstack > 0) { dmg += (35 + 0.25 * u.atk) * u.pstack; u.pstack = 0; o.big = 1; }
    if (u.hid === 'sekar' && u.spellT > G.t) { dmg *= 1.45; heal(u, u.maxHp * 0.04); u.spellT = 0; o.big = 1; }
    if (u.hid === 'rangga' && u.atkN % 3 === 0) { dmg *= 1.6; o.slow = 1; }
    // pasif generik hero v0.8
    { const Ps = HEROES[u.hid].passive, hitN = Ps.every && Ps.every < 99 && u.atkN % Ps.every === 0;
      if (hitN && Ps.mult) { dmg *= Ps.mult; o.big = 1; }
      if (hitN && Ps.missing) dmg += Math.min(500, (t.maxHp - t.hp) * Ps.missing);
      if (hitN && Ps.magicBonus) o.echo = 40 + Ps.magicBonus * u.mag;
      if (hitN && Ps.splash) o.splash = [Ps.splash, 60 + 0.5 * u.mag];
      if (Ps.bounce) o.bounce = Ps.bounce;
      if (Ps.healAlly) { const al = G.heroes.filter(h => h.team === u.team && !h.dead && h.hp < h.maxHp && dist(h, u) < 8).sort((a, b) => a.hp / a.maxHp - b.hp / b.maxHp)[0]; if (al) heal(al, al.maxHp * Ps.healAlly, true); }
      if (u.echoN > 0) { u.echoN--; dmg *= 1.6; o.big = 1; }
      if (u.form) heal(u, u.maxHp * 0.02, true); }
    // v0.11 Jalin Skill: serangan dasar pertama setelah skill +35%
    if (u.weaveT > G.t) { dmg *= 1.35; o.big = 1; u.weaveT = 0; FX.hitSpark(t, HEROES[u.hid].col2 || '#fff'); }
    // v0.11 Irama role: tiap serangan ke-4 punya efek sesuai role
    if (u.atkN % 4 === 0 && t.kind !== 'tower' && t.kind !== 'crystal') { const r = HEROES[u.hid].role;
      if (r === 'MARKSMAN') o.bounce = Math.max(o.bounce || 0, 0.5);
      else if (r === 'MAGE' || r === 'SUPPORT') o.splash = o.splash || [2.2, 50 + 0.4 * u.mag];
      else if (r === 'TANK') { o.slow = 1; u.shield = Math.max(u.shield || 0, u.maxHp * 0.04); u.shieldT = G.t + 2; }
      else { dmg *= 1.25; o.big = 1; } }
    if (!crit && Math.random() < (u.crit || 0)) crit = true;
    if (crit) dmg *= 1.75 + (u.critDmg || 0);
    if (u.buffs.windT > G.t) dmg += 30 + u.lv * 4;
    if (u.buffs.merah > G.t) o.burn = 1;
  }
  if (u.kind === 'tower' || u.kind === 'crystal') {
    if (t.kind === 'minion') dmg = Math.max(dmg, t.maxHp * (t.sub === 'lord' ? 0.06 : 0.38));
    // makin lama makin sakit: tiap tembakan beruntun ke hero yang sama +30% (maks 3,4x), dan seiring waktu match +7%/menit setelah menit 3 (maks +70%)
    else if (t.kind === 'hero') { u.streak = u.lastT === t ? Math.min(u.streak + 1, 8) : 0; u.lastT = t; dmg *= (1 + 0.3 * u.streak) * (1 + Math.min(0.7, Math.max(0, G.t - 180) / 60 * 0.07)); if (u.streak >= 3 && t.isP) FX.floatText(t, 'TOWER x' + (1 + 0.3 * u.streak).toFixed(1), '#ff6a5a', 0.5); }
  }
  const melee = u.kind === 'hero' ? u.melee : u.kind === 'minion' ? (u.sub === 'melee' || u.sub === 'lord') : u.kind === 'monster';
  if (melee) {
    dealDamage(u, t, dmg, { crit }); if (o.burn) dealDamage(u, t, 18 + u.lv * 4, { true: 1 }); if (u.kind === 'hero') { onHitItems(u, t); if (o.echo && !t.dead) dealDamage(u, t, o.echo, { type: 'magic' }); onHitExtra(u, t, dmg, o); }
    if (u.kind === 'hero' && t.kind === 'hero' && !t.dead) slow(t, 0.15, 1, true); // serangan dasar melee memperlambat 15%
    if (u.kind === 'hero') { FX.slash(u, t, u.hid === 'arka' ? '#ffb347' : u.hid === 'nyala' || u.hid === 'sentra' ? '#fff' : HEROES[u.hid].col2, o.big); SFX('hit', t); if (u.isP) G.hitstop = Math.max(G.hitstop, o.big ? 0.05 : 0.025); if (o.big && u.isP) FX.shake(0.2); }
  } else {
    const kind = u.kind === 'tower' || u.kind === 'crystal' ? 'tower' : u.kind === 'hero' ? u.hid : 'minion';
    G.projs.push({ src: u, tgt: t, x: u.x, z: u.z, y: u.kind === 'tower' ? 5.9 : u.kind === 'crystal' ? 4.2 : 1.4, spd: kind === 'tower' ? 26 : 30, dmg, crit, burn: o.burn, echo: o.echo, pslow: o.slow, splash: o.splash, bounce: o.bounce, kind, team: u.team, view: FX.projView(kind, u.team) });
  }
}
// Efek tambahan serangan dasar: cipratan (Obsidi) dan pantulan (Kirana)
function onHitExtra(u, t, dmg, o) {
  if (o.splash) { for (const e of enemiesIn(u, t.x, t.z, o.splash[0], e => e !== t && e.kind !== 'tower' && e.kind !== 'crystal')) { dealDamage(u, e, o.splash[1], { type: 'magic' }); FX.hitSpark(e, '#a08cff'); } FX.ring(t.x, t.z, 0.3, o.splash[0], '#a08cff', 0.3); }
  if (o.bounce) { const e = enemiesIn(u, t.x, t.z, 4.5, e => e !== t && e.kind !== 'tower' && e.kind !== 'crystal').sort((a, b) => dist(a, t) - dist(b, t))[0]; if (e) { dealDamage(u, e, dmg * o.bounce, {}); FX.streak(t.x, t.z, e.x - t.x, e.z - t.z, dist(t, e), 0.3, '#ff9ac0', 0.25, 1.2); FX.hitSpark(e, '#ff9ac0'); } }
}
function updProjs(dt) {
  for (let i = G.projs.length - 1; i >= 0; i--) {
    const p = G.projs[i], t = p.tgt;
    if (!t || t.dead) { FX.removeProj(p); G.projs.splice(i, 1); continue; }
    const dx = t.x - p.x, dz = t.z - p.z, d = Math.hypot(dx, dz), step = p.spd * dt;
    const ty = t.kind === 'tower' ? 3 : t.kind === 'crystal' ? 3 : 1.1;
    if (d <= step + 0.3) {
      dealDamage(p.src, t, p.dmg, { crit: p.crit }); if (p.burn) dealDamage(p.src, t, 18 + (p.src.lv || 1) * 4, { true: 1 }); if (p.pslow && !t.dead) slow(t, 0.2, 1); if (p.echo && !t.dead) { dealDamage(p.src, t, p.echo, { type: 'magic' }); FX.hitSpark(t, '#c792ff'); }
      onHitExtra(p.src, t, p.dmg, p);
      if (p.src.kind === 'hero' && !t.dead) onHitItems(p.src, t);
      FX.impact(t, p.kind, p.team); if (p.src.kind === 'hero' || p.kind === 'tower') SFX(p.kind === 'tower' ? 'towerhit' : 'hit', t);
      if (p.src.isP) G.hitstop = Math.max(G.hitstop, 0.02);
      FX.removeProj(p); G.projs.splice(i, 1); continue;
    }
    p.x += dx / d * step; p.z += dz / d * step; p.y += (ty - p.y) * Math.min(1, step / d);
    FX.moveProj(p);
  }
}

// ---------- gerak ----------
export function speedOf(u) { let s = u.speed; if (u.slowT > G.t) s *= 1 - u.slowAmt; if (u.buffs && u.buffs.hasteT > G.t) s *= 1.35; if (u.buffs && u.buffs.sprintT > G.t) s *= 1.5; if (u.buffs && u.buffs.rohT > G.t) s *= 1.12; if (u.kind === 'hero' && u.lastDmgT < G.t - 4 && !u.isP) s *= 1.05; return s; }
// Belok mengitari tower/crystal yang menghalangi jalan (tower berdiri di tengah lane;
// tanpa ini dorongan tabrakan berlawanan lurus dengan arah jalan dan unit macet).
function steerAround(u, ux, uz, d) {
  for (const S of G.structs) {
    if (S.dead || S === u) continue;
    const rx = S.x - u.x, rz = S.z - u.z, along = rx * ux + rz * uz;
    if (along <= 0 || along > 5 || along > d - S.r * 0.5) continue; // di belakang, terlalu jauh, atau memang tujuannya
    const cross = rx * uz - rz * ux, R = S.r + u.r + 0.45;
    if (Math.abs(cross) >= R) continue;
    // sisi belok: dekat garis tengah dipilih simetris untuk kedua tim (sisi tanpa tembok, lalu sisi ke tengah peta), lalu diingat
    let side;
    if (u._st && u._st.id === S.id) side = u._st.side;
    else if (Math.abs(cross) > 0.35) side = Math.sign(cross);
    else {
      const px = -uz, pz = ux, ax = S.x + px * R, az = S.z + pz * R, bx = S.x - px * R, bz = S.z - pz * R;
      const ba = blocked(ax, az), bb = blocked(bx, bz);
      side = ba !== bb ? (ba ? -1 : 1) : (Math.hypot(ax, az) < Math.hypot(bx, bz) ? 1 : -1); // +1 = ke sisi a
    }
    u._st = { id: S.id, side };
    const k = (R - Math.abs(cross)) / R * 1.6 + 0.25;
    let nx = ux - uz * side * k, nz = uz + ux * side * k; const l = Math.hypot(nx, nz); ux = nx / l; uz = nz / l;
  }
  return [ux, uz];
}
export function moveToward(u, x, z, dt, stopAt = 0) {
  const dx = x - u.x, dz = z - u.z, d = Math.hypot(dx, dz);
  if (d <= stopAt + 0.05) return true;
  // anti-kedut: bot/minion yang ingin berbalik arah lagi dalam 0,4 dtk menahan diri sebentar (diam) daripada bolak-balik
  if (!u.isP && !(u.hp < u.maxHp * 0.3)) {
    const L = u._ld;
    if (L && (dx * L[0] + dz * L[1]) / d < -0.35) { if (G.t - (u._rvT || -9) < 0.55) { u.moving = false; return false; } u._rvT = G.t; }
    u._ld = [dx / d, dz / d];
  }
  const s = Math.min(d - stopAt, speedOf(u) * dt);
  const [ux, uz] = steerAround(u, dx / d, dz / d, d);
  if (!slide(u, ux * s, uz * s)) {
    // terjebak: coba miring 45 derajat
    const a = Math.atan2(dx, dz); for (const o of [0.8, -0.8, 1.5, -1.5]) if (slide(u, Math.sin(a + o) * s, Math.cos(a + o) * s)) break;
  }
  u.face = Math.atan2(dx, dz); u.moving = true;
  return false;
}
// Bergerak ke titik jauh dengan A*.
export function navTo(u, x, z, dt, stopAt = 0) {
  const b = u.bot || (u.nav = u.nav || {});
  if (!b.path || G.t > b.pathT || !b.goal || Math.hypot(b.goal[0] - x, b.goal[1] - z) > 2) {
    b.path = findPath(u.x, u.z, x, z); b.pathT = G.t + 1.2; b.goal = [x, z];
  }
  // anti-stuck: kalau 0,6 dtk hampir tidak maju, hitung ulang jalur dan geser ke samping sebentar
  const sk = b.stk && G.t - b.stk.last < 0.25 ? b.stk : (b.stk = { x: u.x, z: u.z, t: G.t, last: G.t }); sk.last = G.t;
  if (G.t - sk.t > 0.6) {
    const far = Math.hypot(x - u.x, z - u.z) > stopAt + 0.6;
    if (far && Math.hypot(u.x - sk.x, u.z - sk.z) < 0.3 && !(u.stunT > G.t)) {
      b.stuckN = (b.stuckN || 0) + 1; if (blocked(u.x, u.z) || b.stuckN >= 4) { [u.x, u.z] = nearestFree(u.x, u.z); }
      b.path = findPath(u.x, u.z, x, z); b.pathT = G.t + 1.2; b.goal = [x, z];
      b.shSide = b.stuckN >= 3 ? -(b.shSide || 1) : (b.shSide || (Math.random() < 0.5 ? 1 : -1)); const a = Math.atan2(x - u.x, z - u.z) + b.shSide * 1.57; b.shove = { dx: Math.sin(a), dz: Math.cos(a), until: G.t + 0.3 };
    } else b.stuckN = 0;
    sk.x = u.x; sk.z = u.z; sk.t = G.t;
  }
  if (b.shove && b.shove.until > G.t) { const s = speedOf(u) * dt; if (!slide(u, b.shove.dx * s, b.shove.dz * s)) b.shove.until = 0; u.moving = true; return false; }
  while (b.path.length > 1 && Math.hypot(b.path[0][0] - u.x, b.path[0][1] - u.z) < 0.8) b.path.shift();
  const [px, pz] = b.path[0] || [x, z];
  const last = b.path.length <= 1;
  return moveToward(u, px, pz, dt, last ? stopAt : 0) && last;
}

// ---------- update per jenis ----------
function updHero(u, dt) {
  if (u.isP && G.lordOffer && G.t > G.lordOffer) { G.lordOffer = 0; mkLordAlly(0); }
  if (u.dead) {
    if (G.t >= u.respawnAt) {
      u.dead = false; const B = BASES[u.team]; [u.x, u.z] = nearestFree(B.fountain.x + (Math.random() - 0.5) * 3, B.fountain.z + (Math.random() - 0.5) * 3);
      recalc(u); u.hp = u.maxHp; u.mp = u.maxMp; u.stunT = 0; u.slowT = 0; if (u.isP) { FX.banner('KAMU BANGKIT', '#8fd0ff'); SFX('respawn'); }
      if (u.bot) u.bot.st = 'lane';
    }
    return;
  }
  u.moving = false;
  if (u.sp > 0 && (!u.isP || G.autoPlayer || (SET.autoSkill && G.t > (u.alT || 0)))) { autoLevel(u); if (u.isP) u.alT = G.t + (SET.autoGap ?? 7); }
  if (u.isP && !G.autoPlayer && SET.autoBuy && G.t > (u.abT || 0)) { u.abT = G.t + (SET.autoGap ?? 7); for (let n = 0; n < 6; n++) { const k = nextPurchase(u); if (!k || !buyItem(u, k)) break; } }
  // regen pasif dan mana
  u.mp = Math.min(u.maxMp, u.mp + u.maxMp * (u.buffs.ungu > G.t || u.buffs.rohT > G.t ? 0.03 : 0.015) * dt);
  if (G.t - u.lastDmgT > 5) u.hp = Math.min(u.maxHp, u.hp + u.maxHp * 0.006 * dt);
  // Regen naik saat HP tipis: di bawah 50% bertambah sampai +1,8%/dtk saat HP hampir habis (separuh saat bertarung).
  // Tim pemain dikali kesulitan (Latihan 1,6 sampai Mustahil 0,6), tim musuh tetap 1.
  { const Ps = HEROES[u.hid].passive; if (Ps.regenFlat) u.hp = Math.min(u.maxHp, u.hp + u.maxHp * Ps.regenFlat * dt); if (Ps.aura) for (const h of G.heroes) if (h.team === u.team && !h.dead && h !== u && dist(h, u) < 6) h.hp = Math.min(h.maxHp, h.hp + h.maxHp * Ps.aura * dt); }
  { const pc = u.hp / u.maxHp; if (pc < 0.5) { const k = u.team === 0 && G.D ? G.D.lowRegen || 1 : 1; u.hp = Math.min(u.maxHp, u.hp + u.maxHp * 0.018 * (1 - pc / 0.5) * k * (G.t - u.lastDmgT > 3 ? 1 : 0.5) * dt); } }
  const B = BASES[u.team];
  if (Math.hypot(u.x - B.fountain.x, u.z - B.fountain.z) < 9) { u.hp = Math.min(u.maxHp, u.hp + u.maxHp * 0.16 * dt); u.mp = Math.min(u.maxMp, u.mp + u.maxMp * 0.2 * dt); }
  if (u.regen) u.hp = Math.min(u.maxHp, u.hp + u.maxHp * u.regen * dt);
  if (u.regenT > G.t) u.hp = Math.min(u.maxHp, u.hp + u.maxHp * REGEN.pct * (u.regenAmp || 1) / REGEN.dur * dt);
  for (let i = 0; i < u.cd.length; i++) u.cd[i] = Math.max(0, u.cd[i] - dt);
  u.spellCd = Math.max(0, u.spellCd - dt); u.regenCd = Math.max(0, u.regenCd - dt);
  if ((u.buffs.ungu && u.buffs.ungu < G.t && u.buffs.ungu > G.t - dt * 2) || (u.buffs.merah && u.buffs.merah < G.t && u.buffs.merah > G.t - dt * 2) || (u.buffs.semangat && u.buffs.semangat < G.t && u.buffs.semangat > G.t - dt * 2)) recalc(u);
  if (u.lordForm && G.t > u.lordForm.until) { u.lordForm = null; recalc(u); FX.explode(u.x, u.z, 2, '#ff4fd8'); if (u.isP) FX.banner('WUJUD LORD BERAKHIR', '#ff9ad8'); }
  if (u.car && updCar(u, dt)) return;
  if (u.ride && updRider(u, dt)) return;
  if (u.tp && G.t >= u.tp.t) { const [tx, tz] = nearestFree(u.tp.x + (u.team ? 2 : -2), u.tp.z + (u.team ? -2 : 2)); u.x = tx; u.z = tz; u.tp = null; FX.recallDone(u); }
  if (u.recallT > 0) {
    if (G.t >= u.recallT) { u.recallT = 0; [u.x, u.z] = nearestFree(B.fountain.x, B.fountain.z); FX.recallDone(u); SFX('recall', u); if (u.bot) u.bot.st = 'shop'; }
    // pemain bergerak saat recall: recall batal (opsi Pengaturan > Gameplay)
    else if (u.isP && !G.autoPlayer && SET.recallCancel && (Math.hypot(u.moveDir.x, u.moveDir.z) > 0.15 || u.moveTo || u.forceTgt)) { u.recallT = 0; FX.floatText(u, 'Recall batal', '#9fb2d0', 0.7); }
    else { u.moving = false; return; }
  }
  if (u.stunT > G.t) return;
  if (u.leap || u.dash || u.chan) return; // diatur skills.js
  if (u.wind > 0 && !(u.isP && !G.autoPlayer && !u.melee && SET.moveAtk && Math.hypot(u.moveDir.x, u.moveDir.z) > 0.15)) return;
  if (u.isP && !G.autoPlayer) playerControl(u, dt); else botThink(u, dt);
}

// Pilih target basic attack ala ML: hero musuh terdekat dalam jangkauan+2, selain itu unit terdekat.
export function pickAttackTarget(u, extra = 2.5) {
  const R = u.range + extra;
  const pri = u.isP ? SET.tgtPriority : 'near';
  if (u.tgt && targetable(u, u.tgt) && dist(u, u.tgt) <= R + u.tgt.r && u.tgt.kind === 'hero' && (!u.isP || SET.tgtLock)) return u.tgt;
  let best = null, bd = 1e9;
  // prioritas hero: persentase HP terendah / HP terendah / terdekat (Pengaturan > Kontrol)
  for (const e of G.heroes) { if (!targetable(u, e)) continue; const d = dist(u, e) - e.r; if (d > R) continue; const sc = pri === 'pct' ? e.hp / e.maxHp : pri === 'hp' ? e.hp : d; if (sc < bd) { bd = sc; best = e; } }
  bd = 1e9;
  if (best) return best;
  if (u.tgt && targetable(u, u.tgt) && dist(u, u.tgt) <= R + u.tgt.r && !structProtected(u.tgt)) return u.tgt;
  for (const e of G.ents) {
    if (e.kind === 'hero' || !targetable(u, e)) continue;
    if ((e.kind === 'tower' || e.kind === 'crystal') && structProtected(e)) continue;
    const d = dist(u, e) - e.r - (e.kind === 'minion' ? 0.5 : 0); if (d <= R && d < bd) { bd = d; best = e; }
  }
  return best;
}
function playerControl(u, dt) {
  const md = u.moveDir, ml = Math.hypot(md.x, md.z);
  if (ml > 0.15) {
    u.tgt = u.wantAtk ? u.tgt : null; u.recallT = 0; u.moveTo = null; u.forceTgt = null; u.queue = []; u.hold = false;
    // serang sambil berjalan (hero jarak jauh): tembak target dalam jangkauan tanpa berhenti, gerak 70% sesaat setelah menembak
    const auto = u.autoAtk && SET.autoAtk && !u.wantAtk, shoot = !u.melee && SET.moveAtk && (u.wantAtk || auto);
    let t = null; if (shoot) { t = pickAttackTarget(u, 0); if (t && dist(u, t) <= u.range + t.r) { startAttack(u, t); u.autoIdle = G.t; } else t = null; }
    const s = speedOf(u) * dt * Math.min(1, ml * 1.2) * (shoot && G.t - u.lastAtkT < 0.35 && u.hid !== 'rangga' ? 0.7 : 1);
    slide(u, md.x / ml * s, md.z / ml * s); u.moving = true;
    if (!(shoot && G.t - u.lastAtkT < 0.35 && u.tgt && !u.tgt.dead)) u.face = Math.atan2(md.x, md.z); else u.face = Math.atan2(u.tgt.x - u.x, u.tgt.z - u.z);
    return;
  }
  // klik musuh (preset klik kanan): kejar dan serang target itu
  if (u.forceTgt) {
    const t = u.forceTgt;
    if (!targetable(u, t) || ((t.kind === 'tower' || t.kind === 'crystal') && structProtected(t))) u.forceTgt = null;
    else { u.tgt = t; if (dist(u, t) <= u.range + t.r) startAttack(u, t); else navTo(u, t.x, t.z, dt, u.range + t.r - 0.2); return; }
    if (!u.forceTgt && u.queue && u.queue.length) u.moveTo = u.queue.shift();
  }
  // klik kanan tanah: jalan ke titik dengan pencarian jalan
  if (u.moveTo) {
    // serang-gerak (Mode Dota): berhenti untuk menyerang musuh yang dilewati
    if (u.moveTo.amove) { const t = pickAttackTarget(u, 1.5); if (t) { u.tgt = t; if (dist(u, t) <= u.range + t.r) startAttack(u, t); else navTo(u, t.x, t.z, dt, u.range + t.r - 0.2); return; } }
    if (Math.hypot(u.moveTo.x - u.x, u.moveTo.z - u.z) < 0.4 || navTo(u, u.moveTo.x, u.moveTo.z, dt)) u.moveTo = u.queue && u.queue.length ? u.queue.shift() : null;
    return;
  }
  // tahan posisi (Mode Dota): tidak bergerak, hanya menyerang yang masuk jangkauan
  if (u.hold) { const t = pickAttackTarget(u, 0); if (t && dist(u, t) <= u.range + t.r) { u.tgt = t; startAttack(u, t); } return; }
  // serang otomatis: jeda saat bergerak, lanjut saat diam, selesai kalau 2,5 dtk tanpa target
  const auto = u.autoAtk && SET.autoAtk && !u.wantAtk;
  if (u.wantAtk || auto) {
    const t = pickAttackTarget(u, auto ? 0.8 : 2.5);
    if (t) {
      u.tgt = t; u.autoIdle = G.t;
      if (dist(u, t) <= u.range + t.r) startAttack(u, t);
      else navTo(u, t.x, t.z, dt, u.range + t.r - 0.2);
    } else if (auto && G.t - (u.autoIdle || 0) > 2.5) u.autoAtk = false;
  }
}
export function playerAttackNow() { const u = G.player; if (!u || u.dead || u.stunT > G.t) return; const t = pickAttackTarget(u); if (t) { u.tgt = t; if (dist(u, t) <= u.range + t.r) startAttack(u, t); } }

function updMinion(u, dt) {
  u.moving = false; if (u.stunT > G.t || u.wind > 0) return;
  if (u.sub === 'lord' && bossSkills(u, dt)) return;
  let t = u.tgt;
  if (!t || t.dead || dist(u, t) > 8 || !targetable(u, t)) {
    t = null; let bd = 1e9;
    for (const e of G.ents) {
      if (e.dead || e.team === u.team || e.team === 2 || e.kind === 'monster') continue;
      if (e.kind === 'hero' && !targetable(u, e)) continue;
      const d = dist(u, e) - e.r; const lim = e.kind === 'hero' ? 4.5 : e.kind === 'minion' ? 6.5 : 8;
      if (d > lim) continue;
      if ((e.kind === 'tower' || e.kind === 'crystal') && structProtected(e)) continue;
      const pr = d + (e.kind === 'hero' ? 4 : e.kind === 'tower' || e.kind === 'crystal' ? 2 : 0);
      if (pr < bd) { bd = pr; t = e; }
    }
    u.tgt = t;
  }
  if (t) {
    u.fought = true; u.sx = undefined;
    if (dist(u, t) <= u.range + t.r) startAttack(u, t); else moveToward(u, t.x, t.z, dt, u.range + t.r - 0.2);
    return;
  }
  // kembali ke jalur: setelah bertarung, lanjut dari titik jalur terdekat di depan (tidak mundur ke titik lama)
  if (u.fought) { u.fought = false; let bi = u.wp, bd = 1e9; for (let k = Math.max(0, u.wp - 1); k < u.path.length; k++) { const d = Math.hypot(u.path[k][0] - u.x, u.path[k][1] - u.z) - (k - u.wp) * 0.5; if (d < bd) { bd = d; bi = k; } } u.wp = bi; }
  // deteksi macet: 2 dtk hampir tidak bergerak tanpa target = lompat ke titik jalur berikutnya + dorongan kecil
  if (G.t > (u.stuckT || 0)) { if (u.sx !== undefined && Math.hypot(u.x - u.sx, u.z - u.sz) < 0.35) { u.wp = Math.min(u.wp + 1, u.path.length); slide(u, (Math.random() - 0.5) * 0.8, (Math.random() - 0.5) * 0.8); G.stuckFix = (G.stuckFix || 0) + 1; } u.sx = u.x; u.sz = u.z; u.stuckT = G.t + 2; }
  const w = u.path[u.wp];
  if (w) { if (moveToward(u, w[0], w[1], dt, 0.3)) u.wp = Math.min(u.wp + 1, u.path.length); }
  else { const B = BASES[1 - u.team]; moveToward(u, B.crystal.x, B.crystal.z, dt, 2); }
}
function updTower(u, dt) {
  // crystal pulih 1%/dtk kalau tidak ada hero musuh di dekatnya (memberi kesempatan bertahan)
  if (u.kind === 'crystal' && u.hp < u.maxHp && !G.heroes.some(h => !h.dead && h.team !== u.team && dist(h, u) < 12)) u.hp = Math.min(u.maxHp, u.hp + u.maxHp * 0.01 * dt);
  if (u.wind > 0) return;
  let t = u.tgt;
  const valid = e => e && !e.dead && e.team !== u.team && e.team !== 2 && dist(u, e) <= u.range + e.r && targetable(u, e);
  if (t && t.kind === 'hero' && u.aggroT && G.t - u.aggroT < 2.5 && valid(t)) { /* kunci */ }
  else if (!valid(t)) {
    t = null; let bd = 1e9;
    for (const e of G.ents) { if (!valid(e)) continue; const d = dist(u, e) + (e.kind === 'hero' ? 50 : 0); if (d < bd) { bd = d; t = e; } }
    u.tgt = t;
  }
  if (t) startAttack(u, t);
}
// ---------- mode Komando (v0.11) ----------
export function swapHero(u) {
  const P = G.player; if (!G.R.swap || !u || !P || u === P || u.team !== P.team || u.dead || P.lordForm || P.car || P.ride || u.car || u.ride || G.t < (G.swapCd || 0)) return false;
  P.isP = false; P.bot = { st: 'lane', path: null, pathT: 0, goal: null, think: 0 }; Object.assign(P, { moveDir: { x: 0, z: 0 }, wantAtk: false, autoAtk: false, moveTo: null, forceTgt: null, queue: [], hold: false });
  [P.name, u.name] = [u.name, P.name]; // nama "Kamu" ikut pemain
  u.isP = true; u.bot = null; u.nav = null; u.buddy = false; u.moveDir = { x: 0, z: 0 }; u.recallT = 0; G.player = u; G.swapCd = G.t + 3;
  FX.ring(u.x, u.z, 0.4, 2.6, '#3dd2ff', 0.6); FX.pillar(u.x, u.z, 0.6, 3, '#3dd2ff', 0.4); FX.floatText(u, 'KENDALI: ' + HEROES[u.hid].n.toUpperCase(), '#8fe6ff', 1.1); SFX('levelup');
  return true;
}
export function becomeLord() {
  const P = G.player; if (!P || P.dead || !(G.lordOffer > G.t)) return false;
  G.lordOffer = 0; P.lordForm = { until: G.t + 60 }; P.cd = [0, 0, 0, 0]; P.dash = P.leap = P.chan = null; recalc(P); P.hp = P.maxHp;
  FX.explode(P.x, P.z, 3, '#ff4fd8'); FX.pillar(P.x, P.z, 1.4, 6, '#ff4fd8', 0.8); FX.lightFlash(P.x, P.z, '#ff4fd8', 40, 0.6); FX.shake(0.8); FX.banner('KAMU MENJADI NAGA LORD! 60 detik', '#ff9ad8'); SFX('levelup');
  return true;
}
// ---------- skill Lord dan Kura (v0.11) ----------
const foesOf = (u, r) => G.ents.filter(e => !e.dead && e.team !== u.team && (e.kind === 'hero' || (e.kind === 'minion' && u.team !== 2)) && Math.hypot(e.x - u.x, e.z - u.z) < r + e.r);
export function bossSkills(u, dt) {
  const L = u.sub === 'lord', T = u.tgt;
  if (u.bs) { // skill sedang ditelegraph
    if (G.t < u.bs.at) return true;
    const s = u.bs; u.bs = null; const pw = (L ? 1 : 0.6) * (1 + G.t / 600);
    if (s.k === 'api') { const base = Math.atan2(s.dx, s.dz); for (const e of foesOf(u, 7.5)) { let da = Math.atan2(e.x - u.x, e.z - u.z) - base; while (da > Math.PI) da -= 2 * Math.PI; while (da < -Math.PI) da += 2 * Math.PI; if (Math.abs(da) < 0.6) { dealDamage(u, e, 240 * pw, { type: 'magic' }); slow(e, 0.3, 1.5); FX.hitSpark(e, '#ff7b2e'); } } FX.volley(u, base, 1.2, 7.5); FX.explode(u.x + s.dx * 4, u.z + s.dz * 4, 2.5, '#ff7b2e', true); SFX('meteor', u); }
    if (s.k === 'ekor') { u.tailT = G.t; for (const e of foesOf(u, 4.8)) { dealDamage(u, e, 200 * pw, {}); const dx = e.x - u.x, dz = e.z - u.z, l = Math.hypot(dx, dz) || 1; if (e.kind === 'hero') { e.kb = { dx: dx / l, dz: dz / l, left: 3 }; stun(e, 0.35); } } FX.slam(u.x, u.z, 4.8, L ? '#c57bff' : '#57c49a'); FX.shake(G.player && dist(u, G.player) < 14 ? 0.7 : 0.15); SFX('slam', u); }
    return true;
  }
  if (!T || T.dead || u.stunT > G.t) return false;
  // Raungan sekali saat HP < 50%: musuh sekitar melambat, Lord dapat perisai
  if (L && !u.roared && u.hp < u.maxHp * 0.5) { u.roared = true; for (const e of foesOf(u, 9)) slow(e, 0.4, 2); u.shield = u.maxHp * 0.12; u.shieldT = G.t + 6; FX.ring(u.x, u.z, 0.5, 9, '#ff4fd8', 0.8); FX.lightFlash(u.x, u.z, '#ff4fd8', 30, 0.5); if (G.player && dist(u, G.player) < 25) FX.banner('NAGA LORD MENGAMUK!', '#ff9ad8'); u.castT = G.t + 0.8; u.castDur = 0.8; return true; }
  const d = dist(u, T);
  if (L && G.t > (u.cdApi || 6) && d < 7) { const dx = (T.x - u.x) / (d || 1), dz = (T.z - u.z) / (d || 1); u.face = Math.atan2(dx, dz); u.bs = { k: 'api', at: G.t + 0.9, dx, dz }; u.cdApi = G.t + 9; u.castT = G.t + 0.9; u.castDur = 0.9; FX.telegraph(u.x, u.z, 7.5, 0.9, u.team === 0 ? 0 : 1, 'cone', { dx, dz, ang: 1.2 }); return true; }
  if (G.t > (u.cdEkor || 9) && foesOf(u, 4.8).filter(e => e.kind === 'hero').length >= (L ? 1 : 2)) { u.bs = { k: 'ekor', at: G.t + 0.75 }; u.cdEkor = G.t + (L ? 12 : 14); u.castT = G.t + 0.75; u.castDur = 0.75; FX.telegraph(u.x, u.z, 4.8, 0.75, u.team === 0 ? 0 : 1, 'circle'); return true; }
  return false;
}
function updMonster(u, dt) {
  u.moving = false;
  const home = Math.hypot(u.x - u.hx, u.z - u.hz);
  if (u.returning) { if (moveToward(u, u.hx, u.hz, dt * 1.4, 0.2)) { u.returning = false; u.hp = u.maxHp; u.face = Math.PI; } return; }
  const t = u.tgt;
  if (!t || t.dead || home > 11 || (t.kind === 'hero' && !targetable(u, t))) { if (t || home > 1) { u.tgt = null; u.returning = home > 1; if (!u.returning) u.hp = Math.min(u.maxHp, u.hp + u.maxHp * 0.1 * dt); } return; }
  if (u.stunT > G.t || u.wind > 0) return;
  if (!u.atk) { u.tgt = null; return; } // Roh Sungai tidak menyerang
  if ((u.sub === 'lord' || u.sub === 'turtle') && bossSkills(u, dt)) return;
  if (dist(u, t) <= u.range + t.r) { u.reachT = G.t; startAttack(u, t); }
  else { if (!u.reachT || G.t - u.reachT > 6) u.reachT = G.t; if (G.t - u.reachT > 3.5) { u.tgt = null; u.returning = true; u.reachT = 0; return; } navTo(u, t.x, t.z, dt, u.range + t.r - 0.2); } // tidak terjangkau 3,5 dtk = pulang (anti macet di balik tebing)
}

function separate() {
  const L = G.ents;
  for (let i = 0; i < L.length; i++) {
    const a = L[i]; if (a.dead || a.kind === 'tower' || a.kind === 'crystal' || a.leap) continue;
    for (let j = 0; j < L.length; j++) {
      if (i === j) continue; const b = L[j]; if (b.dead || b.leap) continue;
      const dx = a.x - b.x, dz = a.z - b.z, rr = a.r + b.r - 0.15; if (Math.abs(dx) > rr || Math.abs(dz) > rr) continue;
      const d = Math.hypot(dx, dz) || 0.01; if (d >= rr) continue;
      // dorongan lembut berbobot: struktur tidak bergeser, hero lebih berat dari minion, unit yang sedang menyerang lebih berat
      const hard = b.kind === 'tower' || b.kind === 'crystal' || b.kind === 'monster';
      const wa = a.kind === 'hero' ? 3 : 1, wb = b.kind === 'hero' ? 3 : 1, fa = hard ? 1 : wb / (wa + wb) * (a.atkCd > 0 && !a.moving ? 0.5 : 1);
      const push = (rr - d) * (hard ? 1 : 0.35 * fa * 2);
      slide(a, dx / d * push, dz / d * push);
    }
  }
}

// ---------- loop utama ----------
// Bangkit di tempat (Soal Penyelamat): 50% HP, kebal 2 detik.
export function reviveHere(u) {
  if (!u.dead) return; u.dead = false; recalc(u); u.hp = u.maxHp * 0.5; u.immuneT = G.t + 2; u.stunT = 0; u.slowT = 0; u.lastDmgT = G.t;
  FX.floatText(u, 'BANGKIT! Kebal 2 dtk', '#8fffc0', 1.4); FX.ring(u.x, u.z, 0.5, 3.5, '#8fffc0', 0.6); SFX('respawn');
}
// Peti Soal di sungai: muncul 1:30 lalu tiap 2 menit, hilang setelah 60 dtk. Pemain yang menyentuh mendapat soal bonus.
const CHEST_SPOTS = [[-13, -12], [12, 13], [-24, -26], [25, 27], [0, 0]];
function updChest() {
  const C = G.chest;
  if (!C && G.t >= (G.chestT ?? 90)) { const [x, z] = CHEST_SPOTS[Math.floor(Math.random() * CHEST_SPOTS.length)]; G.chest = { x, z, until: G.t + 60, view: FX.chestView(x, z) }; G.chestT = G.t + 120; return; }
  if (!C) return;
  const P = G.player;
  if (P && !P.dead && Math.hypot(P.x - C.x, P.z - C.z) < 2.4) { FX.removeChest(C.view); G.chest = null; G.offer = { kind: 'chest', until: G.t + 15 }; FX.ring(C.x, C.z, 0.5, 3, '#ffd34a', 0.5); SFX('coin'); }
  else if (G.t > C.until) { FX.removeChest(C.view); G.chest = null; }
}
export function update(dt) {
  if (G.over) { G.t += dt; return; }
  G.t += dt;
  if (G.t >= G.nextWave) { G.wave++; G.nextWave += WAVE_EVERY; spawnWave(); }
  updChest();
  // progres tantangan (tingkat 7-10)
  if (G.D.ch && !G.chDone && !G.chFail) { const C = G.D.ch, tw = G.ents.filter(e => e.kind === 'tower' && e.team === 1 && e.dead).length; if (G.player.d > C.die) { G.chFail = true; FX.banner('TANTANGAN GAGAL', '#ff5a5a'); } else if (G.t >= C.survive && tw >= C.towers) { G.chDone = true; FX.banner('TANTANGAN BERHASIL!', '#ffd34a'); announce('Challenge complete'); } }
  if (!G.turtleUp && G.t >= TURTLE_AT && !campOf('turtle').ent && G.t >= (campOf('turtle').respawnAt || 0) && G.t < LORD_AT) { spawnMonster(campOf('turtle')); G.turtleUp = true; }
  if (!G.lordUp && G.t >= LORD_AT && !campOf('lord').ent && G.t >= (campOf('lord').respawnAt || 0)) { spawnMonster(campOf('lord')); G.lordUp = true; if (G.t < LORD_AT + 1) { FX.banner('NAGA LORD MUNCUL', '#c9a6ff'); announce('The lord has spawned'); } }
  for (const c of CAMPS) if (!c.ent && c.respawnAt && G.t >= c.respawnAt && c.k !== 'turtle' && c.k !== 'lord') spawnMonster(c);
  for (const u of G.ents) {
    if (u.dead && u.kind !== 'hero') continue;
    if (u.atkCd > 0) u.atkCd -= dt;
    if (u.wind > 0) { u.wind -= dt; if (u.wind <= 0) fireAttack(u); }
    if (u.kind === 'hero') { updHero(u, dt); if (!u.dead && u.kind === 'hero') { const gp = 3.2 * dt * ecoMul(u); u.gold += gp; u.goldTotal += gp; giveXp(u, 2.2 * dt); } }
    else if (u.kind === 'minion') updMinion(u, dt);
    else if (u.kind === 'tower' || u.kind === 'crystal') updTower(u, dt);
    else if (u.kind === 'monster') updMonster(u, dt);
  }
  updateSkillObjs(dt);
  updProjs(dt);
  separate();
  // kecepatan hero (dipakai bot Sulit/Mustahil untuk membidik arah gerak)
  for (const h of G.heroes) { const vx = (h.x - (h._px ?? h.x)) / dt, vz = (h.z - (h._pz ?? h.z)) / dt; const ok = Math.hypot(vx, vz) < 20; h.vx = ok ? vx : 0; h.vz = ok ? vz : 0; h._px = h.x; h._pz = h.z; }
  // bersihkan minion/monster mati setelah animasi
  for (let i = G.ents.length - 1; i >= 0; i--) { const e = G.ents[i]; if (e.dead && (e.kind === 'minion' || e.kind === 'monster') && G.t - e.deathT > 1.2) { FX.removeView(e); G.ents.splice(i, 1); } }
}
function campOf(k) { return CAMPS.find(c => c.k === k); }
function spawnWave() {
  const siege = G.wave % 3 === 0;
  for (const team of [0, 1]) for (const lane of G.R.lanes || ['top', 'mid', 'bot']) {
    let d = 0; const subs = ['melee', 'melee', 'melee', 'ranged', 'ranged'];
    if (siege) subs.push('siege');
    if (G.t >= SUPER_MINION_AT) subs.push('melee');
    subs.forEach((s, i) => mkMinion(s, team, lane, -i * 1.6));
  }
  if (G.wave === 1) announce('Minions have spawned');
}

// ---------- aksi hero ----------
// Spell aktif (v0.11). useFlicker tetap nama lama supaya pemanggil lama jalan.
export function useFlicker(u, dir) {
  if (!u || u.dead || u.spellCd > 0 || u.stunT > G.t) return false;
  const id = u.spell || 'kilat', SP = SPELLS[id];
  if (id !== 'kilat') {
    const cdSet = () => { u.spellCd = SP.cd * (1 - (u.cdr || 0) * 0.5); SFX('flicker', u); };
    const foes = r => G.heroes.filter(e => e.team !== u.team && !e.dead && targetable(u, e) && Math.hypot(e.x - u.x, e.z - u.z) < r);
    if (id === 'penebas') { const t = foes(5.2).sort((a, c) => a.hp - c.hp)[0]; if (!t) { if (u.isP) FX.floatText(u, 'Tidak ada hero musuh dekat', '#ffb0b0', 0.8); return false; } dealDamage(u, t, 100 + u.lv * 12 + (t.maxHp - t.hp) * 0.13, { true: 1 }); FX.slash(u, t, '#ff5a5a', true); FX.hitSpark(t, '#ff5a5a'); FX.floatText(t, 'PENEBAS', '#ff7a6a', 0.8); }
    else if (id === 'pacu') { u.buffs.sprintT = G.t + 4; u.slowT = 0; FX.ring(u.x, u.z, 0.3, 2, '#7fe0ff', 0.4); FX.floatText(u, 'PACU', '#7fe0ff', 0.8); }
    else if (id === 'pembalasan') { u.buffs.retT = G.t + 3; FX.pillar(u.x, u.z, 0.7, 3, '#ff8a3d', 3); FX.floatText(u, 'PEMBALASAN', '#ffb36b', 0.8); }
    else if (id === 'tameng') { const al = G.heroes.filter(h => h.team === u.team && !h.dead && h !== u && Math.hypot(h.x - u.x, h.z - u.z) < 6).sort((a, c) => a.hp / a.maxHp - c.hp / c.maxHp)[0]; for (const h of [u, al]) if (h) { h.shield = 220 + u.lv * 30; h.shieldT = G.t + 4; FX.ring(h.x, h.z, 0.3, 1.6, '#9fd0ff', 0.6); FX.floatText(h, 'TAMENG', '#9fd0ff', 0.8); } }
    else if (id === 'semangat') { u.buffs.windT = G.t + 4; u.buffs.inspT = G.t + 4; u.atkCd = 0; FX.pillar(u.x, u.z, 0.6, 2.5, '#ffd36b', 0.5); FX.floatText(u, 'SEMANGAT', '#ffd36b', 0.8); }
    else if (id === 'pukau') { let n = 0; for (const e of G.ents) if (!e.dead && e.team !== u.team && (e.kind === 'hero' || e.kind === 'minion') && Math.hypot(e.x - u.x, e.z - u.z) < 3.5 + e.r) { stun(e, 0.8); n++; } FX.frost(u.x, u.z, 3.5); FX.ring(u.x, u.z, 0.4, 3.8, '#bfe8ff', 0.5); if (!n && u.isP) FX.floatText(u, 'Tidak kena', '#9fb2d0', 0.6); }
    else if (id === 'rimba') { const t = G.ents.filter(e => !e.dead && e.team !== u.team && (e.kind === 'monster' || e.kind === 'minion') && Math.hypot(e.x - u.x, e.z - u.z) < 5 + e.r).sort((a, c) => (c.kind === 'monster') - (a.kind === 'monster') || a.hp - c.hp)[0]; if (!t) { if (u.isP) FX.floatText(u, 'Tidak ada monster dekat', '#ffb0b0', 0.8); return false; } dealDamage(u, t, 520 + u.lv * 40, { true: 1 }); FX.pillar(t.x, t.z, 0.9, 4, '#ffb347', 0.4); FX.hitSpark(t, '#ffb347'); if (t.dead && t.kind === 'monster') heal(u, u.maxHp * 0.15); }
    else if (id === 'menara') { const T = G.ents.filter(e => e.kind === 'tower' && e.team === u.team && !e.dead).sort((a, c) => Math.hypot(c.x - BASES[u.team].fountain.x, c.z - BASES[u.team].fountain.z) - Math.hypot(a.x - BASES[u.team].fountain.x, a.z - BASES[u.team].fountain.z))[0]; if (!T) return false; u.tp = { x: T.x, z: T.z, t: G.t + 1.8 }; FX.recallStart(u); }
    cdSet(); return true;
  }
  let dx = dir ? dir.x : Math.sin(u.face), dz = dir ? dir.z : Math.cos(u.face); let l = Math.hypot(dx, dz) || 1; dx /= l; dz /= l;
  // Smart Flicker: menjauhi musuh = makin menjauh, mendekati musuh = makin mendekat
  if (u.isP && SET.smartFlicker) { [dx, dz] = smartDir(u, dx, dz); }
  FX.blink(u);
  let d = SPELL.dist; while (d > 0 && blocked(u.x + dx * d, u.z + dz * d)) d -= 0.25;
  u.x += dx * d; u.z += dz * d; u.face = Math.atan2(dx, dz); u.spellCd = SPELL.cd * (1 - (u.cdr || 0) * 0.5); u.recallT = 0;
  FX.blink(u); SFX('flicker', u); return true;
}
// Arah pintar (Flicker dan dash): dibelokkan ke/menjauhi hero musuh terdekat dalam 12 unit, tergantung arah gerak.
export function smartDir(u, dx, dz) {
  let e = null, bd = 12; for (const h of G.heroes) { if (h.team === u.team || h.dead) continue; const d = dist(u, h); if (d < bd) { bd = d; e = h; } }
  if (!e) return [dx, dz];
  const ex = (e.x - u.x) / (bd || 1), ez = (e.z - u.z) / (bd || 1), dot = dx * ex + dz * ez;
  if (Math.abs(dot) < 0.2) return [dx, dz];
  const k = dot > 0 ? 0.7 : -0.7, nx = dx + ex * k, nz = dz + ez * k, l = Math.hypot(nx, nz) || 1;
  return [nx / l, nz / l];
}
export function useRecall(u) { if (!u || u.dead || u.recallT > 0 || u.car || u.ride) return; u.recallT = G.t + RECALL_TIME; u.tgt = null; u.moveTo = null; u.forceTgt = null; u.autoAtk = false; FX.recallStart(u); SFX('recallstart', u); }
export function useRegen(u) {
  if (!u || u.dead || u.regenCd > 0) return false;
  // Regen darurat: HP di bawah 20% memulihkan 1,5 kali (opsi pemain)
  u.regenAmp = u.isP && SET.emergencyRegen && u.hp < u.maxHp * 0.2 ? 1.5 : 1;
  if (u.regenAmp > 1) FX.floatText(u, 'REGEN DARURAT', '#5dff7a', 1.1);
  u.regenT = G.t + REGEN.dur; u.regenCd = REGEN.cd; FX.regen(u); SFX('heal', u); return true;
}
// Komponen yang sudah dimiliki dan bisa dipakai untuk item k (indeks di inventori).
function usableComps(u, k) {
  const I = ITEMS[k], used = []; if (!I.from) return used;
  for (const c of I.from) { const i = u.items.findIndex((x, j) => x === c && !used.includes(j)); if (i >= 0) used.push(i); }
  return used;
}
// Harga yang harus dibayar (dikurangi komponen yang sudah dimiliki).
export function priceOf(u, k) { const I = ITEMS[k]; return Math.round((I.cost - usableComps(u, k).reduce((a, i) => a + ITEMS[u.items[i]].cost, 0)) * (u.disc ? 0.8 : 1) * (u.isP && G.D ? G.D.price : 1)); }
export function canBuy(u, k) {
  const I = ITEMS[k]; if (!I) return 'none';
  if (I.boot && u.items.some((x, i) => ITEMS[x].boot && !usableComps(u, k).includes(i))) return 'boot';
  if (u.items.length - usableComps(u, k).length >= (u.slots || 6)) return 'full';
  if (u.gold < priceOf(u, k)) return 'gold';
  return 'ok';
}
export function buyItem(u, k) {
  if (canBuy(u, k) !== 'ok') return false;
  const used = usableComps(u, k), price = priceOf(u, k);
  u.items = u.items.filter((_, i) => !used.includes(i)); u.gold -= price; if (u.disc) { u.disc = false; if (u.isP) FX.floatText(u, 'DISKON 20% dipakai', '#ffd34a', 1); } u.items.push(k); recalc(u);
  if (u.isP) SFX('buy'); return true;
}
// Jual 60% dari harga total.
export function sellItem(u, idx) { const k = u.items[idx]; if (!k) return 0; const g = Math.round(ITEMS[k].cost * 0.6); u.items.splice(idx, 1); u.gold += g; recalc(u); if (u.isP) SFX('coin'); return g; }
export function nextBuild(u) { return HEROES[u.hid].build.find(k => !u.items.includes(k)); }
// Belanja berikutnya ala "farming": item jadi kalau cukup, kalau tidak komponen yang paling mahal yang terjangkau.
export function nextPurchase(u) {
  const k = nextBuild(u); if (!k) return null;
  if (canBuy(u, k) === 'ok') return k;
  const I = ITEMS[k]; if (!I.from) return null;
  const have = usableComps(u, k).map(i => u.items[i]), need = [...I.from];
  for (const h of have) need.splice(need.indexOf(h), 1);
  const opts = need.filter(c => canBuy(u, c) === 'ok').sort((a, b) => ITEMS[b].cost - ITEMS[a].cost);
  return opts[0] || null;
}
// Efek item saat serangan dasar kena.
function onHitItems(u, t) {
  if (u.onhit) dealDamage(u, t, u.onhit, { type: 'magic' });
  if (u.burn) dealDamage(u, t, u.burn, { true: 1 });
  if (u.anti && t.kind === 'hero') t.antiT = G.t + 2;
}
export function cast(u, i, aim) { return castSkill(u, i, aim); }
