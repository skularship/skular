// AI bot: laner, jungler, roamer. Juga dipakai untuk autopilot pemain saat QC.
import { BASES, CAMPS, LANES, HEROES, SUPER_MINION_AT, LORD_AT, DIFFS, BUSHES } from './config.js';
import { G, dist, targetable, startAttack, moveToward, navTo, useRecall, useFlicker, useRegen, buyItem, nextBuild, nextPurchase, structProtected, speedOf } from './game.js';
import { castSkill, skillReady, skillOf } from './skills.js';
import { botSay } from './chat.js';

function lanePath(lane, team) { const p = LANES[lane].map(q => [...q]); return team ? p.reverse() : p; }
function progress(path, x, z) {
  let best = 1e9, bt = 0, acc = 0;
  for (let i = 0; i < path.length - 1; i++) {
    const [ax, az] = path[i], [bx, bz] = path[i + 1], vx = bx - ax, vz = bz - az, L = Math.hypot(vx, vz);
    let t = ((x - ax) * vx + (z - az) * vz) / (L * L); t = Math.max(0, Math.min(1, t));
    const d = Math.hypot(x - ax - vx * t, z - az - vz * t); if (d < best) { best = d; bt = acc + t * L; }
    acc += L;
  }
  return [bt, best];
}
function pointAt(path, d) {
  for (let i = 0; i < path.length - 1; i++) { const [ax, az] = path[i], [bx, bz] = path[i + 1], L = Math.hypot(bx - ax, bz - az); if (d <= L) return [ax + (bx - ax) * d / L, az + (bz - az) * d / L]; d -= L; }
  return path[path.length - 1];
}
// profil kesulitan: hanya bot musuh (tim merah) yang berubah; sekutu dan autopilot pemain memakai Normal
const DP = u => (u.team === 1 && G.D) || DIFFS[3];
const enemyHeroesNear = (u, R) => G.heroes.filter(e => e.team !== u.team && !e.dead && targetable(u, e) && dist(u, e) < R);
const allyHeroesNear = (u, R) => G.heroes.filter(e => e.team === u.team && !e.dead && e !== u && dist(u, e) < R);
const enemyStructs = u => G.ents.filter(e => (e.kind === 'tower' || e.kind === 'crystal') && e.team !== u.team && !e.dead);

// Bot yang sedang ditembak turret musuh mundur keluar jangkauan (+ jarak aman) sekitar 1,5 detik.
// Satu pengecualian: lawan di dekatnya hampir mati dan HP bot masih aman, jadi bot boleh menghabisinya dulu.
function underTower(u, b, hpR, dt) {
  const T = enemyStructs(u).find(t => t.tgt === u && dist(t, u) < t.range + t.r + 1);
  if (T) b.towerT = G.t + 1.5; else if (!(b.towerT > G.t)) return false;
  const tw = T || b.towerFrom; if (!tw || tw.dead) { b.towerT = 0; return false; }
  b.towerFrom = tw;
  if (T && hpR > 0.5 && enemyHeroesNear(u, 3).some(e => e.hp / e.maxHp < 0.12)) return false;
  const dx = u.x - tw.x, dz = u.z - tw.z, d = Math.hypot(dx, dz) || 1, safe = tw.range + tw.r + 3;
  if (d >= safe) { b.towerT = 0; return false; }
  u.recallT = 0; navTo(u, tw.x + dx / d * safe, tw.z + dz / d * safe, dt, 0.5);
  return true;
}

// Titik garis depan lane untuk tim u.
function laneFront(u, lane) {
  const path = lanePath(lane, u.team);
  let front = -1;
  for (const m of G.ents) if (m.kind === 'minion' && m.team === u.team && !m.dead && m.lane === lane) { const [p, d] = progress(path, m.x, m.z); if (d < 6 && p > front) front = p; }
  // tower sekutu terluar yang masih hidup
  let towerP = 6;
  for (const t of G.ents) if (t.kind === 'tower' && t.team === u.team && !t.dead && t.lane === lane) { const [p] = progress(path, t.x, t.z); if (p > towerP) towerP = p; }
  const stand = front > 0 ? front - 2.5 : towerP - 3;
  return { path, p: Math.max(4, stand) };
}
function towerThreat(u, x, z) {
  for (const t of enemyStructs(u)) {
    const d = Math.hypot(t.x - x, t.z - z);
    if (d < t.range + 1.5) {
      const tank = G.ents.some(m => m.kind === 'minion' && m.team === u.team && !m.dead && dist(m, t) < t.range + 0.5);
      if (!tank || t.tgt === u) return t;
    }
  }
  return null;
}
function useSkills(u, tgt) {
  const H = HEROES[u.hid];
  for (let i = H.sk.length - 1; i >= 0; i--) {
    if (!skillReady(u, i)) continue;
    const S = skillOf(u, i), d = dist(u, tgt), R = S.range || S.rad;
    if ((u.hid === 'kelam' || u.hid === 'retak') && i === 1) continue; // kembali ke bayangan/celah dipakai untuk kabur
    // skill pendukung: pulihkan/lindungi rekan yang terluka di dekat
    if (S.k === 'gHeal' || S.k === 'gImmune') { if (G.heroes.some(h => h.team === u.team && !h.dead && dist(h, u) < S.rad && h.hp / h.maxHp < (S.k === 'gImmune' ? 0.35 : 0.65))) { castSkill(u, i, null); return true; } continue; }
    if (S.k === 'gBuff') { if (tgt.kind === 'hero' && d < u.range + 2.5) { castSkill(u, i, null); return true; } continue; }
    if (S.k === 'gForm') { if ((d < 4 && tgt.kind === 'hero') !== !!u.form) { castSkill(u, i, null); return true; } continue; }
    if (S.k === 'gAoe' && !S.base) { if (tgt.kind === 'hero' && d < 7) { castSkill(u, i, null); return true; } continue; }
    if (S.k === 'gCar') { if (tgt.kind === 'hero' && d < 9 && tgt.hp / tgt.maxHp < 0.85) { castSkill(u, i, null); return true; } continue; }
    if (S.aim === 'self') { if (d < S.rad + 0.5) { castSkill(u, i, null); return true; } continue; }
    if (S.aim === 'dash' && !S.base) { if (d < u.range && tgt.kind === 'hero') { const a = Math.atan2(tgt.x - u.x, tgt.z - u.z) + (Math.random() < 0.5 ? 1.2 : -1.2); castSkill(u, i, { x: u.x + Math.sin(a) * 5, z: u.z + Math.cos(a) * 5 }); return true; } continue; }
    if (S.ult && tgt.kind !== 'hero' && !(tgt.sub === 'lord' || tgt.sub === 'turtle')) continue;
    if (d < R + 0.5) {
      const D = DP(u), err = D.err, lead = D.predict * Math.min(0.6, 0.15 + d / 20);
      const px = tgt.x + (tgt.vx || 0) * lead, pz = tgt.z + (tgt.vz || 0) * lead;
      castSkill(u, i, { x: px + (Math.random() - 0.5) * err, z: pz + (Math.random() - 0.5) * err }); return true;
    }
  }
  return false;
}
function fight(u, tgt, dt, allowSkills = true) {
  const D = DP(u);
  // spell non-Kilat
  if (u.spellCd <= 0 && u.spell && u.spell !== 'kilat' && D.react <= 0.6) {
    const sp = u.spell, d = dist(u, tgt), hr = u.hp / u.maxHp, near = G.heroes.filter(e => e.team !== u.team && !e.dead && dist(e, u) < 3.5).length;
    if ((sp === 'penebas' && tgt.kind === 'hero' && d < 5 && tgt.hp < 100 + u.lv * 12 + (tgt.maxHp - tgt.hp) * 0.13 + 60) || (sp === 'pukau' && near >= (u.buddy ? 1 : 2)) || (sp === 'rimba' && tgt.kind === 'monster' && d < 5 && tgt.hp < 520 + u.lv * 40) || ((sp === 'pembalasan' || sp === 'tameng') && tgt.kind === 'hero' && hr < 0.55 && d < 5) || (sp === 'semangat' && tgt.kind === 'hero' && d < u.range + 1) || (sp === 'pacu' && tgt.kind === 'hero' && d > u.range + 2 && tgt.hp / tgt.maxHp < 0.3)) useFlicker(u, null);
  }
  // Flicker untuk menghabisi hero yang kabur dengan HP sangat tipis (Normal ke atas)
  if (tgt.kind === 'hero' && (u.spell || 'kilat') === 'kilat' && u.spellCd <= 0 && D.react <= 0.35 && tgt.hp / tgt.maxHp < 0.12) { const d = dist(u, tgt); if (d > u.range + tgt.r + 0.5 && d < u.range + 5) useFlicker(u, { x: tgt.x - u.x, z: tgt.z - u.z }); }
  if (allowSkills && G.t > (u.bot.skillT || 0)) { u.bot.skillT = G.t + D.gap * (0.65 + Math.random() * 0.75); if (useSkills(u, tgt)) return; }
  if (dist(u, tgt) <= u.range + tgt.r) startAttack(u, tgt); else navTo(u, tgt.x, tgt.z, dt, u.range + tgt.r - 0.3);
}
function shop(u) { for (let n = 0; n < 12; n++) { const k = nextPurchase(u); if (!k || !buyItem(u, k)) break; } }

export function botThink(u, dt) {
  const b = u.bot || (u.bot = { st: 'lane' }); const B = BASES[u.team];
  const atBase = Math.hypot(u.x - B.fountain.x, u.z - B.fountain.z) < 9;
  const hpR = u.hp / u.maxHp;
  // Belanja ala ML: di markas, atau di mana saja saat tidak ada lawan dekat.
  if (atBase) shop(u); else if (G.t > (b.buyT || 0)) { b.buyT = G.t + 1.5; if (!enemyHeroesNear(u, 9).length) shop(u); }
  if (b.st === 'shop') { if (hpR > 0.92 && u.mp > u.maxMp * 0.7) b.st = 'lane'; else return; }
  // --- mundur ---
  const foes = enemyHeroesNear(u, 9);
  const D = DP(u);
  if (hpR < D.retreat && b.st !== 'retreat' && !atBase) b.st = 'retreat';
  if (b.st === 'retreat') {
    if (atBase) { b.st = 'shop'; return; }
    if (hpR < 0.5 && u.regenCd <= 0 && foes.length === 0) useRegen(u);
    if (foes.length) {
      u.recallT = 0;
      if (hpR < 0.15 && u.spellCd <= 0 && foes.some(f => dist(f, u) < 4)) useFlicker(u, { x: B.fountain.x - u.x, z: B.fountain.z - u.z });
      { const di = HEROES[u.hid].sk.findIndex(S => S.aim === 'dash' && !S.ult); if (di >= 0 && skillReady(u, di)) castSkill(u, di, { x: u.x + (B.fountain.x - u.x) * 0.1, z: u.z + (B.fountain.z - u.z) * 0.1 }); else if ((u.hid === 'kelam' || u.hid === 'retak') && u.shadowPt && u.shadowPt.until > G.t && skillReady(u, 1)) castSkill(u, 1, null); }
      // sembunyi di semak terdekat yang tidak searah musuh
      if (b.bushRoll === undefined) b.bushRoll = Math.random() < 0.5;
      if (b.bushRoll && hpR < 0.3 && foes.every(f => dist(f, u) > 3.5)) {
        const bush = BUSHES.map(([x, z, r]) => ({ x, z, r, d: Math.hypot(x - u.x, z - u.z) })).filter(q => q.d < 6 && q.d > q.r * 0.6 && foes.every(f => Math.hypot(f.x - q.x, f.z - q.z) > q.d + 1)).sort((p, q) => p.d - q.d)[0];
        if (bush) { navTo(u, bush.x, bush.z, dt, 0.5); return; }
      }
      navTo(u, B.fountain.x, B.fountain.z, dt, 1); return;
    }
    b.bushRoll = undefined;
    // recall hanya saat tidak terlihat musuh: batal dan terus jalan pulang kalau ada musuh dalam pandangan
    if (watched(u) || G.t - u.lastDmgT < 2.5) { u.recallT = 0; navTo(u, B.fountain.x, B.fountain.z, dt, 1); return; }
    if (u.recallT <= 0) useRecall(u);
    return;
  }
  // --- menghindari skill-shot dan telegraph ---
  if (dodge(u, dt)) return;
  // --- kena tembak turret: keluar dari jangkauannya dulu (perilaku bawaan semua tingkat) ---
  if (underTower(u, b, hpR, dt)) return;
  // --- bertahan saat crystal/menara inti diserang ---
  if (defend(u, dt)) return;
  // --- perintah quick chat pemain ---
  let O = u.bot.ord; if (O && !(O.until > G.t)) O = u.bot.ord = null;
  if (O && O.type !== 'retreat') {
    // tetap waspada: HP tipis atau kalah jumlah -> tinggalkan perintah sementara
    const near = foes.filter(f => dist(f, u) < 9).length, mates = allyHeroesNear(u, 9).length + 1;
    if (hpR < 0.3) { if (!u.bot.ordWarn) { u.bot.ordWarn = 1; botSay(u, pick2(['HP tipis, mundur dulu', 'Aku mundur, nanti balik'])); } O = null; }
    else if (near >= 2 && near > mates + 1) { if (!u.bot.ordWarn) { u.bot.ordWarn = 1; botSay(u, 'Kalah jumlah, mundur!'); } O = null; }
  }
  if (O && !(u.buddy && O.type !== 'retreat' && O.type !== 'protect') && order(u, O, dt, foes)) return;
  // --- tank pengawal: menempel di depan pemain ---
  if (u.buddy && guard(u, G.player, dt)) return;
  // --- rebut Lord/Kura yang sedang diserang musuh ---
  if (contest(u, dt)) return;
  // --- tank melindungi carry rekan yang diserang ---
  if (isTank(u) && peel(u, dt)) return;
  // --- bertarung dengan hero musuh ---
  if (foes.length) {
    const allies = allyHeroesNear(u, 10).length + 1;
    const carry = h => HEROES[h.hid].role === 'MARKSMAN' || HEROES[h.hid].role === 'MAGE' ? 0.1 : 0;
    const tgt = foes.sort((a, c) => (a.hp / a.maxHp - carry(a)) - (c.hp / c.maxHp - carry(c)) + (dist(u, a) - dist(u, c)) * 0.03)[0];
    const threat = towerThreat(u, tgt.x, tgt.z);
    const brave = allies >= foes.length || hpR > D.brave || tgt.hp / tgt.maxHp < 0.3;
    // tertinggal (KDA/gold/level): jangan duel sendirian di luar jangkauan tower sendiri
    const behind = foes.some(f => power(f) - power(u) > 2.5);
    if (behind && allies < 2 && !underOwnTower(u) && !(tgt.hp / tgt.maxHp < 0.12 && dist(u, tgt) < u.range + 1)) { u.tgt = null; u.wind = 0; const T = safeTower(u); navTo(u, T.x, T.z, dt, 1); return; }
    // musuh berdua / level lebih tinggi: fighter hanya bertarung di area tower sendiri, jarak jauh mencicil dari jarak aman
    const risky = (foes.length >= 2 && allies < foes.length + 1) || foes.some(f => f.lv > u.lv + 1);
    if (risky && !(tgt.hp / tgt.maxHp < 0.15)) {
      if (u.melee && !isTank(u)) { if (underOwnTower(u) && underOwnTower(tgt)) { fight(u, tgt, dt); return; } u.tgt = null; const T = safeTower(u); navTo(u, T.x, T.z, dt, 1); return; }
      if (!u.melee) { poke(u, tgt, dt); return; }
    }
    // war terorganisir: penyerang jarak jauh menunggu garis depan (tank/fighter) masuk dulu
    if (!u.melee && allies >= 2 && hpR > 0.4) { const front = allyHeroesNear(u, 12).some(a => a.melee && dist(a, tgt) < dist(u, tgt) - 1); if (!front && dist(u, tgt) < u.range * 0.75) { poke(u, tgt, dt); return; } }
    // fokus bersama: ikut target yang sedang diserang rekan
    { const mate = allyHeroesNear(u, 12).find(a => a.tgt && a.tgt.kind === 'hero' && !a.tgt.dead && dist(u, a.tgt) < 9 && targetable(u, a.tgt)); if (mate && allies >= 2 && brave) { fight(u, mate.tgt, dt); return; } }
    // jeda reaksi: hero baru terlihat belum langsung diserang
    if (!b.seenT) b.seenT = G.t;
    if (G.t - b.seenT < D.react) { /* belum bereaksi: lanjut perilaku biasa */ }
    else if (brave && (!threat || tgt.hp / tgt.maxHp < 0.2 && hpR > 0.5)) { fight(u, tgt, dt); return; }
    else if (!brave) { navTo(u, B.fountain.x, B.fountain.z, dt, 1); return; }
  }
  else b.seenT = 0;
  // tertinggal level/gold: jangan berjalan sendirian, menempel ke rekan atau tower
  if (behindTeam(u) && !allyHeroesNear(u, 11).length && !underOwnTower(u) && !(u.role === 'jungler' && ownJungle(u))) {
    const mate = G.heroes.filter(h => h.team === u.team && h !== u && !h.dead).sort((a, c) => dist(a, u) - dist(c, u))[0];
    if (mate && dist(mate, u) < 45) { navTo(u, mate.x, mate.z, dt, 2.2); return; }
    const T = safeTower(u); navTo(u, T.x, T.z, dt, 1); return;
  }
  // --- objektif ---
  const late = G.t >= SUPER_MINION_AT - 60;
  const lordAlly = G.ents.find(e => e.sub === 'lord' && e.kind === 'minion' && e.team === u.team && !e.dead);
  if (u.role === 'jungler' && !late && jungle(u, dt)) return;
  if ((u.role === 'jungler' || u.role === 'roamer') && objective(u, dt)) return;
  if (u.role === 'laner' && hpR > 0.55 && gather(u, dt)) return;
  let lane = u.lane === 'jungle' ? 'mid' : u.lane;
  // roamer berputar di lane samping (bukan menumpuk di tengah); jungler membantu lane samping bergantian
  if (u.role === 'roamer') lane = G.t < 200 ? u.lane : ['top', 'bot', 'mid'][Math.floor(G.t / 75) % 3];
  if (u.lane === 'jungle') lane = ['bot', 'top', 'mid'][Math.floor(G.t / 60) % 3];
  if (late || lordAlly) { lane = teamLane(u.team); if (regroup(u, lane, dt)) return; }
  if (G.R.lanes && !G.R.lanes.includes(lane)) lane = G.R.lanes[0];
  laneLogic(u, lane, dt);
}

// ---------- v0.11: kerja sama tim ----------
export const isTank = u => { const r = HEROES[u.hid].role; return r === 'TANK' || (r === 'SUPPORT' && !G.heroes.some(h => h.team === u.team && !h.dead && HEROES[h.hid].role === 'TANK')); };
const ownJungle = u => Math.hypot(u.x - BASES[u.team].fountain.x, u.z - BASES[u.team].fountain.z) < Math.hypot(u.x - BASES[1 - u.team].fountain.x, u.z - BASES[1 - u.team].fountain.z) - 8;
function behindTeam(u) { const E = G.heroes.filter(h => h.team !== u.team); if (!E.length) return false; const avg = E.reduce((a, h) => a + power(h), 0) / E.length; return power(u) < avg - 2; }
// tank pengawal (v0.11b): bukan menempel. Jaga jarak 3-6 m di sisi pemain, ikut farm/berjalan sendiri,
// lalu maju duluan hanya saat ada musuh mengancam pemain (atau pemain sedang bertarung dengan hero).
function guard(u, P, dt) {
  if (!P || P.dead || P.team !== u.team) return false;
  const B = BASES[u.team], d = dist(u, P), b = u.bot;
  if (Math.hypot(P.x - B.fountain.x, P.z - B.fountain.z) < 10 && Math.hypot(u.x - B.fountain.x, u.z - B.fountain.z) > 12) { if (P.recallT > 0 || d > 30) { if (u.recallT <= 0 && !watched(u)) useRecall(u); else navTo(u, B.fountain.x, B.fountain.z, dt, 2); return true; } }
  if (u.recallT > 0) return true;
  // ancaman: hero musuh dekat pemain, atau hero yang sedang diserang pemain
  const th = G.heroes.filter(e => e.team !== u.team && !e.dead && targetable(u, e) && (dist(e, P) < 7.5 || P.tgt === e || e.tgt === P)).sort((a, c) => (c.tgt === P) - (a.tgt === P) || dist(a, P) - dist(c, P))[0];
  if (th && dist(th, P) < 10) { fight(u, th, dt); return true; }
  // tanpa ancaman: bebas farm di sekitar pemain, tidak lebih dari 8 m
  if (d < 8) {
    const m = G.ents.filter(e => !e.dead && e.team !== u.team && (e.kind === 'minion' || e.kind === 'monster') && dist(e, P) < 8 && dist(e, u) < 6 && targetable(u, e)).sort((a, c) => dist(a, u) - dist(c, u))[0];
    if (m && (m.kind === 'minion' || P.tgt === m)) { fight(u, m, dt, false); return true; }
  }
  // posisi backup di sisi pemain (bukan menghalangi jalan), dipilih ulang tiap 2 dtk
  if (!b.gSide || G.t > b.gT) { b.gT = G.t + 2; b.gSide = Math.random() < 0.5 ? 1 : -1; }
  const f = P.face + b.gSide * 1.2, gx = P.x + Math.sin(f) * 3.8, gz = P.z + Math.cos(f) * 3.8;
  if (d > 6.5 || (d > 2.5 && Math.hypot(u.x - gx, u.z - gz) > 2.5 && !b.gHold)) { b.gHold = false; navTo(u, gx, gz, dt, 1); return true; }
  if (d < 2.2) { const ax = u.x - P.x, az = u.z - P.z, l = Math.hypot(ax, az) || 1; navTo(u, P.x + ax / l * 3.5, P.z + az / l * 3.5, dt, 0.5); return true; } // terlalu dekat: beri ruang
  b.gHold = d <= 6.5; return true;
}
// tank: lindungi rekan carry yang sedang dikejar hero musuh
function peel(u, dt) {
  if (u.hp / u.maxHp < 0.35) return false;
  for (const a of allyHeroesNear(u, 10)) { if (a.melee || a.hp / a.maxHp > 0.7) continue; const att = G.heroes.find(e => e.team !== u.team && !e.dead && targetable(u, e) && e.tgt === a && dist(e, a) < 6); if (att) { fight(u, att, dt); return true; } }
  return false;
}
// jarak jauh: serang dari jarak maksimal, mundur kalau musuh terlalu dekat
function poke(u, tgt, dt) {
  const d = dist(u, tgt), R = u.range + tgt.r;
  if (d < R * 0.6) { const T = safeTower(u), dx = u.x - tgt.x, dz = u.z - tgt.z, l = Math.hypot(dx, dz) || 1; const bx = (T.x - u.x), bz = (T.z - u.z), bl = Math.hypot(bx, bz) || 1; navTo(u, u.x + (dx / l + bx / bl) * 2, u.z + (dz / l + bz / bl) * 2, dt, 0.2); if (u.atkCd <= 0) startAttack(u, tgt); return; }
  fight(u, tgt, dt);
}
// rebut objektif: saat Lord/Kura diserang musuh, hampir semua bot datang (Lord 85%, Kura 55%)
function contest(u, dt) {
  const obj = G.ents.find(e => e.kind === 'monster' && !e.dead && (e.sub === 'lord' || e.sub === 'turtle') && e.contest && e.contest.team !== u.team && G.t - e.contest.t < 4);
  if (!obj || u.hp / u.maxHp < 0.4 || dist(u, obj) > 55) return false;
  const b = u.bot; if (b.cId !== obj.contest.id) { b.cId = obj.contest.id; b.cGo = Math.random() < (obj.sub === 'lord' ? 0.85 : 0.55); }
  if (b.cGo && u.team === 0 && G._cSay !== obj.contest.id && G.t - (G._cSayT ?? -99) > 30) { G._cSay = obj.contest.id; G._cSayT = G.t; botSay(u, obj.sub === 'lord' ? 'Musuh ambil Lord! Ayo rebut!' : 'Musuh di Kura, ayo ke sana!'); }
  if (!b.cGo) return false;
  const foe = G.heroes.filter(e => e.team !== u.team && !e.dead && targetable(u, e) && dist(e, obj) < 10).sort((a, c) => dist(a, u) - dist(c, u))[0];
  if (dist(u, obj) < 16) { if (foe && allyHeroesNear(u, 10).length + 1 >= 2) { fight(u, foe, dt); return true; } fight(u, obj, dt); return true; }
  navTo(u, obj.x, obj.z, dt, 6); return true;
}
// dorong bersama: satu lane per tim, tunggu minimal 2 rekan sebelum masuk area tower musuh
const _tl = {};
function teamLane(team) { const c = _tl[team]; if (c && G.t < c.t) return c.l; const fake = { team, lane: 'mid' }; const l = pushLane(fake); _tl[team] = { l, t: G.t + 20 }; return l; }
function regroup(u, lane, dt) {
  const near = allyHeroesNear(u, 12).length; if (near >= 2) return false;
  const tw = enemyStructs(u).find(e => dist(e, u) < e.range + 6); if (!tw) return false;
  const mates = G.heroes.filter(h => h.team === u.team && h !== u && !h.dead); if (!mates.length) return false;
  const cx = mates.reduce((a, h) => a + h.x, 0) / mates.length, cz = mates.reduce((a, h) => a + h.z, 0) / mates.length;
  const { path, p } = laneFront(u, lane); const [rx, rz] = pointAt(path, Math.max(2, p - 7));
  navTo(u, (rx * 2 + cx) / 3, (rz * 2 + cz) / 3, dt, 1); return true;
}
// perintah quick chat
const pick2 = a => a[Math.floor(Math.random() * a.length)];
function order(u, O, dt, foes) {
  const P = G.player, near = (x, z, r) => Math.hypot(u.x - x, u.z - z) < r;
  if (O.type === 'retreat') { const B = BASES[u.team].fountain; if (!near(B.x, B.z, 9)) { navTo(u, B.x, B.z, dt, 2); return true; } return false; }
  if (O.type === 'protect') return guard(u, P, dt);
  if (foes.length && foes.some(f => dist(f, u) < 5) && O.type !== 'mark') return false; // tetap membela diri
  if (O.type === 'mark') { const T = O.tgt; if (!T || T.dead) return false; if (targetable(u, T) && dist(u, T) < 14) { fight(u, T, dt); return true; } navTo(u, T.x, T.z, dt, u.range); return true; }
  if (O.type === 'turret') { const T = enemyStructs(u).filter(e => !structProtected(e)).sort((a, c) => dist(a, P || u) - dist(c, P || u))[0]; if (!T) return false; if (dist(u, T) < u.range + T.r + 1) { fight(u, T, dt, false); return true; } navTo(u, T.x, T.z, dt, u.range + T.r - 0.3); return true; }
  if (O.type === 'lord' || O.type === 'turtle') { const M = G.ents.find(e => e.kind === 'monster' && !e.dead && e.sub === O.type); if (!M) return false; if (dist(u, M) < u.range + M.r + 5) { fight(u, M, dt); return true; } navTo(u, M.x, M.z, dt, u.range + M.r); return true; }
  if (O.type === 'mid') { const [x, z] = pointAt(lanePath('mid', u.team), Math.max(8, laneFront(u, 'mid').p)); if (!near(x, z, 6)) { navTo(u, x, z, dt, 2); return true; } laneLogic(u, 'mid', dt); return true; }
  if (O.type === 'defend') { const T = G.ents.filter(e => e.kind === 'tower' && e.team === u.team && !e.dead).map(e => ({ e, n: G.ents.filter(m => m.team !== u.team && m.team !== 2 && !m.dead && dist(m, e) < 12).length })).sort((a, c) => c.n - a.n || a.e.tier - c.e.tier)[0]; if (!T) return false; const x = T.e; const foe = G.ents.find(m => m.team !== u.team && m.team !== 2 && !m.dead && (m.kind === 'hero' || m.kind === 'minion') && dist(m, x) < 11 && targetable(u, m)); if (foe) { fight(u, foe, dt); return true; } if (dist(u, x) > 5) { navTo(u, x.x, x.z, dt, 3); return true; } return true; }
  if (O.type === 'offense') { const l = teamLane(u.team); if (regroup(u, l, dt)) return true; laneLogic(u, l, dt); return true; }
  if (O.type === 'minion') { const l = P ? ['top', 'mid', 'bot'].sort((a, c) => progress(lanePath(a, u.team), P.x, P.z)[1] - progress(lanePath(c, u.team), P.x, P.z)[1])[0] : u.lane; laneLogic(u, u.role === 'laner' ? (u.lane === 'jungle' ? 'mid' : u.lane) : l, dt); return true; }
  return false;
}
// kekuatan kasar: level + gold + selisih kill/mati
const power = h => h.lv + h.goldTotal / 800 + (h.k - h.d) * 0.5;
const ownTowers = u => G.ents.filter(e => (e.kind === 'tower' || e.kind === 'crystal') && e.team === u.team && !e.dead);
const underOwnTower = u => ownTowers(u).some(e => dist(e, u) < (e.range || 7) + 0.5);
function safeTower(u) {
  const B = BASES[u.team].fountain, T = ownTowers(u).filter(e => e.kind === 'tower').sort((a, c) => dist(a, u) - dist(c, u))[0];
  if (!T) return B; const dx = B.x - T.x, dz = B.z - T.z, l = Math.hypot(dx, dz) || 1; return { x: T.x + dx / l * 2.5, z: T.z + dz / l * 2.5 };
}
// musuh dalam pandangan (radius 16) atau baru menyerang
const watched = u => G.heroes.some(e => e.team !== u.team && !e.dead && dist(u, e) < 16 && (targetable(u, e) || G.t - (u.hitBy.get(e.id) || -9) < 3));
function pushLane(u) {
  // pilih lane dengan tower musuh paling sedikit (paling dekat ke crystal)
  let best = u.lane === 'jungle' ? 'mid' : u.lane, bc = 9;
  for (const l of G.R.lanes || [best, 'mid', 'top', 'bot']) { const c = G.ents.filter(e => e.kind === 'tower' && e.team !== u.team && !e.dead && e.lane === l).length; if (c < bc) { bc = c; best = l; } }
  return best;
}
function laneLogic(u, lane, dt) {
  const { path, p } = laneFront(u, lane);
  // farm minion/monster atau dorong struktur dalam jangkauan
  let tgt = null, bd = 1e9;
  for (const e of G.ents) {
    if (e.dead || e.team === u.team || e.kind === 'hero' || e.kind === 'monster') continue;
    if ((e.kind === 'tower' || e.kind === 'crystal') && structProtected(e)) continue;
    const d = dist(u, e); if (d > u.range + (e.kind === 'crystal' ? 9 : 5)) continue;
    if (e.kind === 'tower' || e.kind === 'crystal') { const tank = G.ents.some(m => m.kind === 'minion' && m.team === u.team && !m.dead && dist(m, e) < e.range); if (!tank && e.tgt !== u && G.t < SUPER_MINION_AT) continue; if (!tank && e.tgt === u) continue; }
    const pr = d + (e.kind === 'minion' ? (e.hp / e.maxHp) * 3 : 4);
    if (pr < bd) { bd = pr; tgt = e; }
  }
  const thr = towerThreat(u, u.x, u.z);
  if (thr && thr.tgt === u) { const [rx, rz] = pointAt(path, Math.max(2, p - 8)); navTo(u, rx, rz, dt, 0.5); return; }
  if (tgt) { if (u.hid === 'nyala' && u.mp > u.maxMp * 0.75 && tgt.kind === 'minion' && G.t > (u.bot.skillT || 0)) { u.bot.skillT = G.t + 1.5; if (skillReady(u, 0)) { castSkill(u, 0, { x: tgt.x, z: tgt.z }); return; } } fight(u, tgt, dt, false); return; }
  const [fx, fz] = pointAt(path, p);
  if (towerThreat(u, fx, fz)) { const [rx, rz] = pointAt(path, Math.max(2, p - 6)); navTo(u, rx, rz, dt, 0.8); return; }
  const sg = u.team ? -1 : 1; // offset dicerminkan supaya posisi kedua tim simetris
  navTo(u, fx + sg * (u.id % 3 - 1) * 1.2, fz + sg * (u.id % 2 ? 1 : -1), dt, 0.8);
}
function jungle(u, dt) {
  const b = u.bot;
  let camp = b.camp && b.camp.ent && !b.camp.ent.dead ? b.camp : null;
  if (!camp) {
    let bd = 1e9;
    for (const c of CAMPS) { if ((c.side !== u.team && c.side !== 3) || !c.ent || c.ent.dead) continue; const d = Math.hypot(c.x - u.x, c.z - u.z) - (c.k !== 'small' ? 8 : 0); if (d < bd) { bd = d; camp = c; } }
    b.camp = camp;
  }
  if (!camp) return false;
  const m = camp.ent;
  if (u.hp / u.maxHp < 0.35) { b.st = 'retreat'; return true; }
  if (u.spell === 'rimba' && u.spellCd <= 0 && dist(u, m) < 5 + m.r && m.hp < 520 + u.lv * 40) useFlicker(u, null);
  if (dist(u, m) < u.range + m.r + 6) { if (G.t > (b.skillT || 0)) { b.skillT = G.t + 0.8; if (useSkills(u, m)) return true; } if (dist(u, m) <= u.range + m.r) startAttack(u, m); else navTo(u, m.x, m.z, dt, u.range + m.r - 0.3); return true; }
  navTo(u, m.x, m.z, dt, u.range + m.r - 0.3); return true;
}
function dodge(u, dt) {
  const p = u.team === 1 ? G.D.dodge ?? 0.5 : 0.5;
  for (const o of G.objs) {
    if (!o.src || o.src.team === u.team) continue;
    let ax = 0, az = 0, need = false;
    if (o.type === 'zone' && o.t > 0.05) { const dx = u.x - o.x, dz = u.z - o.z, d = Math.hypot(dx, dz); if (d < o.rad + 0.7) { need = true; const l = d || 1; ax = d ? dx / l : -Math.cos(u.face); az = d ? dz / l : Math.sin(u.face); } }
    else if (o.type === 'bolt' || o.type === 'arrow') {
      const rx = u.x - o.x, rz = u.z - o.z, along = rx * o.dx + rz * o.dz;
      if (along > 0 && along < Math.min(o.left, 7)) { const side = rx * -o.dz + rz * o.dx; if (Math.abs(side) < o.w * 0.5 + 0.9) { need = true; const sg = side >= 0 ? 1 : -1; ax = -o.dz * sg; az = o.dx * sg; } }
    }
    if (!need) continue;
    const roll = o._dg || (o._dg = {}); if (roll[u.id] === undefined) roll[u.id] = Math.random() < p;
    if (!roll[u.id]) continue;
    const R = (o.rad || 1.5) + 1.6; navTo(u, u.x + ax * R, u.z + az * R, dt, 0.3); return true;
  }
  return false;
}
function defend(u, dt) {
  if (u.hp / u.maxHp < 0.35) return false;
  const cr = G.ents.find(e => e.kind === 'crystal' && e.team === u.team && !e.dead); if (!cr || dist(u, cr) > 60) return false;
  const near = G.ents.filter(e => e.team !== u.team && e.team !== 2 && !e.dead && (e.kind === 'hero' || e.kind === 'minion') && dist(e, cr) < 15 && targetable(u, e));
  if (!near.length || (!near.some(e => e.kind === 'hero') && near.length < 3)) return false;
  const tgt = near.sort((a, c) => (a.kind === 'hero' ? 0 : 6) + dist(a, u) * 0.1 - ((c.kind === 'hero' ? 0 : 6) + dist(c, u) * 0.1))[0];
  fight(u, tgt, dt); return true;
}
// Laner ikut berkumpul saat rekan sedang mengambil Kura/Lord di dekatnya.
function gather(u, dt) {
  const obj = G.ents.find(e => e.kind === 'monster' && !e.dead && (e.sub === 'turtle' || e.sub === 'lord'));
  if (!obj || dist(u, obj) > 30) return false;
  if (!G.heroes.some(h => h.team === u.team && h !== u && !h.dead && h.tgt === obj && dist(h, obj) < 10)) return false;
  if (dist(u, obj) < u.range + obj.r + 6) fight(u, obj, dt); else navTo(u, obj.x, obj.z, dt, u.range + obj.r);
  return true;
}
function objective(u, dt) {
  const obj = G.ents.find(e => e.kind === 'monster' && !e.dead && (e.sub === 'turtle' || e.sub === 'lord'));
  if (!obj) return false;
  const allies = G.heroes.filter(h => h.team === u.team && !h.dead && dist(h, obj) < 16).length;
  if (u.hp / u.maxHp < 0.5) return false;
  if (obj.sub === 'lord' && allies < 2 && dist(u, obj) > 14) return false;
  if (dist(u, obj) < u.range + obj.r + 6) { fight(u, obj, dt); return true; }
  navTo(u, obj.x, obj.z, dt, u.range + obj.r); return true;
}
