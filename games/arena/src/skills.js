// Skill 3 hero orisinal. aim = {x, z} titik dunia, atau null untuk auto-aim.
import { HEROES, LORD_SK, CAR_SK } from './config.js';
import { G, dist, dealDamage, heal, slow, stun, enemiesIn, targetable, moveToward, smartDir, recalc as recalcHero, startAttack, pickAttackTarget } from './game.js';
import { S as SET } from './settings.js';
import { slide, blocked } from './nav.js';
import * as FX from './fx.js';
import { SFX, skillSfx } from './audio.js';

export const skillOf = (u, i) => u.lordForm ? LORD_SK[i] : u.car ? CAR_SK[i] : HEROES[u.hid].sk[i];
export function skillReady(u, i) {
  const S = skillOf(u, i);
  if (u.dead || u.cd[i] > 0 || u.mp < S.mp || u.stunT > G.t || u.silT > G.t || u.dash || u.leap || u.chan) return false;
  if (!(u.sl[i] > 0) && !u.lordForm && !u.car) return false;
  if (u.ride) return false;
  return true;
}
// ---------- level skill ala ML ----------
// Tiap naik level dapat 1 poin. Skill 1 dan 2 maksimal 6, dan tidak boleh lebih dari setengah level hero (dibulatkan ke atas).
// Ultimate maksimal 3, terbuka di level 4, 8, 12.
// 3 skill biasa (maks 5) + ultimate (maks 3, terbuka level 4/8/12).
export const SKILL_MAX = (i, u) => (u && skillOf(u, i) && skillOf(u, i).ult ? 3 : 5);
export function skillCap(u, i) { const S = skillOf(u, i); if (!S) return 0; return S.ult ? (u.lv >= 12 ? 3 : u.lv >= 8 ? 2 : u.lv >= 4 ? 1 : 0) : Math.min(5, Math.ceil(u.lv / 2)); }
export function canLevel(u, i) { return u.sp > 0 && u.sl[i] < skillCap(u, i); }
export function levelSkill(u, i) {
  if (!canLevel(u, i)) return false;
  u.sl[i]++; u.sp--;
  if (u.isP) { SFX('levelup'); FX.floatText(u, `${skillOf(u, i).n} Lv ${u.sl[i]}`, '#ffe27a', 1); }
  return true;
}
// Urutan otomatis (bot dan autopilot): ultimate dulu kalau bisa, lalu skill utama, lalu skill kedua.
export function autoLevel(u) {
  const n = HEROES[u.hid].sk.length, ult = HEROES[u.hid].sk.findIndex(S => S.ult), basic = Array.from({ length: n }, (_, k) => k).filter(k => k !== ult);
  while (u.sp > 0) {
    let i = basic.find(k => !(u.sl[k] > 0) && canLevel(u, k)); // buka semua skill dulu
    if (i === undefined && canLevel(u, ult)) i = ult;
    if (i === undefined) i = basic.filter(k => canLevel(u, k)).sort((a, b) => u.sl[a] - u.sl[b] || a - b)[0];
    if (i === undefined) break; levelSkill(u, i);
  }
}
const power = (u, S, i) => {
  const L = Math.max(1, u.sl[i]), grow = S.ult ? 0.45 : 0.25;
  const stat = HEROES[u.hid].dtype === 'magic' ? u.mag : u.atk;
  return S.base * (1 + grow * (L - 1)) + S.sc * stat;
};
// dash: cooldown 30% lebih singkat (v0.7)
const cdOf = (u, S, i) => S.cd * (S.aim === 'dash' ? 0.7 : 1) * (1 - (S.ult ? 0.12 : 0.05) * (Math.max(1, u.sl[i]) - 1)) * (1 - u.cdr) * (G.R.cd || 1);
const notStruct = e => e.kind !== 'tower' && e.kind !== 'crystal';

// Target otomatis: hero musuh terdekat dalam jangkauan, lalu unit lain, lalu arah hadap.
export function autoAim(u, i) {
  const S = skillOf(u, i), R = (S.range || S.rad || 4) + 1.5;
  let best = null, bd = 1e9;
  for (const e of G.heroes) { if (!targetable(u, e)) continue; const d = dist(u, e); if (d < R && d < bd) { bd = d; best = e; } }
  if (!best) for (const e of G.ents) { if (e.kind === 'hero' || !targetable(u, e) || !notStruct(e)) continue; const d = dist(u, e); if (d < R && d < bd) { bd = d; best = e; } }
  if (best) return { x: best.x, z: best.z, tgt: best };
  const r = S.range || 4; return { x: u.x + Math.sin(u.face) * r, z: u.z + Math.cos(u.face) * r };
}
// Ubah aim menjadi titik efektif sesuai jenis skill.
export function resolveAim(u, i, aim) {
  const S = skillOf(u, i);
  if (S.aim === 'self') return { x: u.x, z: u.z, dx: Math.sin(u.face), dz: Math.cos(u.face) };
  let dx = aim.x - u.x, dz = aim.z - u.z, l = Math.hypot(dx, dz);
  if (l < 0.01) { dx = Math.sin(u.face); dz = Math.cos(u.face); l = 1; } else { dx /= l; dz /= l; }
  if (S.aim === 'circle') { const d = Math.min(l, S.range); return { x: u.x + dx * d, z: u.z + dz * d, dx, dz }; }
  return { x: u.x + dx * S.range, z: u.z + dz * S.range, dx, dz };
}

export function castSkill(u, i, aim) {
  if (!skillReady(u, i)) {
    const S = skillOf(u, i);
    if (u.isP && !(u.sl[i] > 0)) FX.floatText(u, S.ult && u.lv < 4 ? 'Ultimate terbuka di level 4' : 'Pelajari skill dulu (tombol +)', '#c9a6ff', 1);
    else if (u.isP && u.mp < S.mp && u.cd[i] <= 0) FX.floatText(u, 'Mana tidak cukup', '#7fc8ff', 0.8);
    return false;
  }
  const S = skillOf(u, i);
  let A = resolveAim(u, i, aim || autoAim(u, i));
  // dash pintar (pemain, arah otomatis, sambil bergerak): sama dengan Smart Flicker
  if (u.isP && !aim && S.aim === 'dash' && SET.smartFlicker && Math.hypot(u.moveDir.x, u.moveDir.z) > 0.2) { const l = Math.hypot(u.moveDir.x, u.moveDir.z), [dx, dz] = smartDir(u, u.moveDir.x / l, u.moveDir.z / l); A = { x: u.x + dx * S.range, z: u.z + dz * S.range, dx, dz }; }
  u.cd[i] = cdOf(u, S, i); (u.cdMax || (u.cdMax = [1, 1, 1, 1]))[i] = u.cd[i]; u.mp -= S.mp; u.animCast = G.t; u.castI = S.ult ? 3 : i; u.recallT = 0; u.wind = 0; u.windTgt = null;
  u.face = Math.atan2(A.dx, A.dz);
  if (HEROES[u.hid].passive.kind === 'buff') u.spellT = G.t + 4; // pasif Gema Bintang / Tarian Kelopak
  if (u.hid === 'bayu') u.pstack = Math.min(3, (u.pstack || 0) + 1); // pasif Angin Lincah
  const dmg = power(u, S, i), col = HEROES[u.hid].col;
  u.lastCast = { i, t: G.t, x: A.x, z: A.z };
  const key = u.lordForm ? 'lord' + i : u.car ? 'car' + i : u.hid + i; CUR = S; const n0 = G.objs.length;
  SFX(skillSfx(S, key), u);
  switch (key) {
    case 'arka0': u.dash = { dx: A.dx, dz: A.dz, left: S.range, spd: 32, w: S.w, hit: new Set(), dmg, i }; FX.dashStart(u, col, A.dx, A.dz, S.range); break;
    case 'arka1': {
      u.spinT = G.t; let n = 0;
      for (const e of enemiesIn(u, u.x, u.z, S.rad, notStruct)) { dealDamage(u, e, dmg, { skill: 1 }); if (e.kind === 'hero') n++; FX.hitSpark(e, col); }
      heal(u, u.maxHp * (S.heal + 0.02 * n)); FX.spin(u, S.rad, col); if (n && u.isP) G.hitstop = Math.max(G.hitstop, 0.05); break;
    }
    case 'arka2': {
      let n = 0; for (const e of enemiesIn(u, u.x, u.z, S.rad, notStruct)) { dealDamage(u, e, dmg, { skill: 1 }); if (e.kind === 'hero') n++; FX.hitSpark(e, '#ffe27a'); }
      u.shield = u.maxHp * (S.shield + 0.02 * (Math.max(1, u.sl[i]) - 1)); u.shieldT = G.t + 3;
      FX.ring(u.x, u.z, 0.6, S.rad, '#ffe27a', 0.45); FX.pillar(u.x, u.z, 1.4, 4, '#ffd36b', 0.5); FX.lightFlash(u.x, u.z, '#ffe27a', 30, 0.4); FX.floatText(u, 'PERISAI', '#ffe27a', 0.9);
      if (n && u.isP) G.hitstop = Math.max(G.hitstop, 0.05); break;
    }
    case 'arka3': {
      const [tx, tz] = freePoint(A.x, A.z);
      u.leap = { fx: u.x, fz: u.z, tx, tz, t: 0, dur: 0.55, dmg, rad: S.rad, stun: S.stun || 0.01 };
      FX.telegraph(tx, tz, S.rad, 0.55, u.team, 'circle'); FX.leapStart(u, tx, tz, S.rad, 0.55); break;
    }
    case 'nyala0': FX.castCircle(u, '#b98cff', 0.5); G.objs.push({ type: 'bolt', src: u, x: u.x + A.dx * 0.8, z: u.z + A.dz * 0.8, dx: A.dx, dz: A.dz, left: S.range, spd: 21, w: S.w, dmg, view: FX.boltView(u.team, '#b98cff') }); break;
    case 'nyala1': G.objs.push({ type: 'zone', src: u, x: A.x, z: A.z, rad: S.rad, t: S.delay, dmg, slow: S.slow, slowDur: S.slowDur, fx: 'frost' }); FX.telegraph(A.x, A.z, S.rad, S.delay, u.team, 'frost'); FX.decal(A.x, A.z, S.rad, '#7fe8ff', S.delay + 0.5, { spin: 2.5 }); FX.castCircle(u, '#7fe8ff', 0.5); break;
    case 'nyala2': FX.castCircle(u, '#7ff0ff', 0.5); G.objs.push({ type: 'bolt', chain: S.chain, src: u, x: u.x + A.dx * 0.8, z: u.z + A.dz * 0.8, dx: A.dx, dz: A.dz, left: S.range, spd: 30, w: S.w, dmg, col: '#7ff0ff', view: FX.boltView(u.team, '#7ff0ff') }); break;
    case 'nyala3': {
      FX.telegraph(A.x, A.z, S.rad, S.delay + 0.7, u.team, 'meteor'); FX.decal(A.x, A.z, S.rad * 1.15, '#ff6a1a', S.delay + 1.3, { spin: 1.2, op: 1 }); FX.castCircle(u, '#ff7b2e', 1.0, 2.2); FX.lightFlash(u.x, u.z, '#ff7b2e', 20, 0.6);
      for (let k = 0; k < S.hits; k++) { const a = k * 2.1, o = k ? 1.1 : 0; G.objs.push({ type: 'zone', src: u, x: A.x + Math.cos(a) * o, z: A.z + Math.sin(a) * o, rad: S.rad * 0.85, t: S.delay + k * 0.35, dmg, fx: 'meteor', pre: FX.meteorFall(A.x + Math.cos(a) * o, A.z + Math.sin(a) * o, S.delay + k * 0.35) }); }
      break;
    }
    case 'sentra0': FX.streak(u.x, u.z, A.dx, A.dz, 3, 0.9, '#5dffe0', 0.25, 1.3); G.objs.push({ type: 'arrow', src: u, x: u.x, z: u.z, dx: A.dx, dz: A.dz, left: S.range, spd: 36, w: S.w, dmg, slow: S.slow, slowDur: S.slowDur, hit: new Set(), view: FX.arrowView(u.team) }); break;
    case 'sentra1': u.dash = { dx: A.dx, dz: A.dz, left: S.range, spd: 26, w: S.w, hit: new Set(), dmg: 0, i }; u.buffs.windT = G.t + S.haste; u.atkCd = 0; FX.dashStart(u, col, A.dx, A.dz, S.range); break;
    case 'sentra2': G.objs.push({ type: 'zone', src: u, x: A.x, z: A.z, rad: S.rad, t: S.delay, dmg, slow: S.slow, slowDur: S.slowDur, stun: S.stun, fx: 'wind' }); FX.telegraph(A.x, A.z, S.rad, S.delay, u.team, 'frost'); FX.decal(A.x, A.z, S.rad, '#7fffe6', S.delay + 0.3, { spin: 4, op: 0.95 }); break;
    case 'sentra3': u.chan = { left: 1.5, waves: S.waves, next: 0, dx: A.dx, dz: A.dz, ang: S.ang * Math.PI / 180, range: S.range, dmg }; FX.telegraph(u.x, u.z, S.range, 1.5, u.team, 'cone', { dx: A.dx, dz: A.dz, ang: S.ang * Math.PI / 180 }); FX.castCircle(u, '#5dffe0', 1.6, 2); break;
    // ---- Kelam: assassin bayangan ----
    case 'kelam0': u.shadowPt = { x: u.x, z: u.z, until: G.t + 6 }; FX.decal(u.x, u.z, 1.2, '#8a4dff', 6, { spin: 1.5, op: 0.9 }); FX.pillar(u.x, u.z, 0.5, 2.2, '#8a4dff', 0.5);
      u.dash = { dx: A.dx, dz: A.dz, left: S.range, spd: 34, w: S.w, hit: new Set(), dmg, i }; FX.dashStart(u, col, A.dx, A.dz, S.range); break;
    case 'kelam1': {
      if (u.shadowPt && u.shadowPt.until > G.t) { FX.explode(u.x, u.z, 1.2, '#8a4dff'); const [sx, sz] = freePoint(u.shadowPt.x, u.shadowPt.z); u.x = sx; u.z = sz; u.shadowPt = null; FX.pillar(u.x, u.z, 0.8, 3, '#b98cff', 0.45); }
      aoe(u, u.x, u.z, S.rad, dmg, '#b98cff'); FX.explode(u.x, u.z, S.rad, '#8a4dff'); FX.ring(u.x, u.z, 0.4, S.rad, '#d2b8ff', 0.4); break;
    }
    case 'kelam2': zone(u, A, S, dmg, 'shadow', '#8a4dff'); break;
    case 'kelam3': {
      const T = G.heroes.filter(e => targetable(u, e) && Math.hypot(e.x - A.x, e.z - A.z) < 3.5).sort((a, b) => Math.hypot(a.x - A.x, a.z - A.z) - Math.hypot(b.x - A.x, b.z - A.z))[0]
        || G.ents.filter(e => targetable(u, e) && notStruct(e) && Math.hypot(e.x - A.x, e.z - A.z) < 3).sort((a, b) => dist(a, u) - dist(b, u))[0];
      FX.lightFlash(u.x, u.z, '#8a4dff', 40, 0.5); FX.explode(u.x, u.z, 1.5, '#3a2a5a');
      if (T) { const gap = 0.17; u.chan = { tgt: T, waves: S.hits, next: 0.08, gap, left: S.hits * gap + 0.15, dmg, col: '#d2b8ff' }; u.immuneT = G.t + u.chan.left; }
      else { const [tx, tz] = freePoint(A.x, A.z); u.x = tx; u.z = tz; aoe(u, u.x, u.z, 2.5, dmg * 2, '#d2b8ff'); FX.explode(u.x, u.z, 2.5, '#8a4dff'); }
      break;
    }
    // ---- Bayu: assassin lincah ----
    case 'bayu0': u.dash = { dx: A.dx, dz: A.dz, left: S.range, spd: 30, w: S.w, hit: new Set(), dmg, i, wallReset: 1 }; FX.dashStart(u, col, A.dx, A.dz, S.range); break;
    case 'bayu1': {
      const n = cone(u, A.dx, A.dz, S.range, S.ang, dmg, '#eaffd0');
      for (let k = -2; k <= 2; k++) { const a = Math.atan2(A.dx, A.dz) + k * S.ang / 5 * Math.PI / 180; FX.streak(u.x, u.z, Math.sin(a), Math.cos(a), S.range, 0.6, k % 2 ? '#2fd06a' : '#eaffd0', 0.22, 1.1); }
      FX.ring(u.x, u.z, 0.5, S.range, '#2fd06a', 0.3); if (n && u.isP) G.hitstop = Math.max(G.hitstop, 0.05); break;
    }
    case 'bayu2': u.dash = { dx: A.dx, dz: A.dz, left: S.range, spd: 32, w: S.w, hit: new Set(), dmg, i, slow: S.slow, slowDur: S.slowDur }; FX.dashStart(u, '#eaffd0', A.dx, A.dz, S.range); break;
    case 'bayu3': { const gap = 0.24; u.chan = { storm: 1, waves: S.waves, next: 0.05, gap, left: S.waves * gap + 0.1, rad: S.rad, dmg, col: '#2fd06a' }; u.immuneT = G.t + u.chan.left; FX.castCircle(u, '#2fd06a', u.chan.left, S.rad); FX.lightFlash(u.x, u.z, '#2fd06a', 30, 0.5); break; }
    // ---- Sekar: petarung tangkis ----
    case 'sekar0': u.parryT = G.t + S.parry; u.parryDmg = dmg; FX.ring(u.x, u.z, 0.3, 1.8, '#ffd0e0', S.parry, 0.3); FX.castCircle(u, '#ff4f8a', S.parry, 1.4); FX.floatText(u, 'SIAGA', '#ffd0e0', 0.6); break;
    case 'sekar1': u.dash = { dx: A.dx, dz: A.dz, left: S.range, spd: 33, w: S.w, hit: new Set(), dmg, i }; FX.dashStart(u, col, A.dx, A.dz, S.range); break;
    case 'sekar2': { u.spinT = G.t; const n = aoe(u, u.x, u.z, S.rad, dmg, '#ff4f8a', S.slow, S.slowDur); FX.spin(u, S.rad, '#ff4f8a'); if (n && u.isP) G.hitstop = Math.max(G.hitstop, 0.05); break; }
    case 'sekar3': {
      const fx0 = u.x, fz0 = u.z; u.dash = { dx: A.dx, dz: A.dz, left: S.range, spd: 36, w: S.w, hit: new Set(), dmg: dmg * 0.3, i }; FX.dashStart(u, col, A.dx, A.dz, S.range);
      FX.streak(fx0, fz0, A.dx, A.dz, S.range, S.w, '#ff4f8a', 0.9, 0.2);
      for (const k of [0.2, 0.5, 0.8]) G.objs.push({ type: 'zone', src: u, x: fx0 + A.dx * S.range * k, z: fz0 + A.dz * S.range * k, rad: S.w * 0.85, t: 0.6 + k * 0.1, dmg: dmg * 0.7, stun: S.stun, fx: 'shadow', col: '#ff4f8a' });
      break;
    }
    // ---- Rangga: penembak lari ----
    case 'rangga0': u.dash = { dx: A.dx, dz: A.dz, left: S.range, spd: 26, w: S.w, hit: new Set(), dmg: 0, i }; u.buffs.windT = G.t + S.haste; u.atkCd = 0; FX.dashStart(u, col, A.dx, A.dz, S.range); break;
    case 'rangga1': FX.streak(u.x, u.z, A.dx, A.dz, 3, 1.1, '#ffd36b', 0.25, 1.3); G.objs.push({ type: 'arrow', src: u, x: u.x, z: u.z, dx: A.dx, dz: A.dz, left: S.range, spd: 40, w: S.w, dmg, hit: new Set(), view: FX.arrowView(u.team) }); break;
    case 'rangga2': zone(u, A, S, dmg, 'shadow', '#d8cbb0'); break;
    case 'rangga3': { const gap = S.gap || 0.2; u.chan = { left: S.waves * gap + 0.1, waves: S.waves, next: 0, gap, dx: A.dx, dz: A.dz, ang: S.ang * Math.PI / 180, range: S.range, dmg }; FX.telegraph(u.x, u.z, S.range, u.chan.left, u.team, 'cone', { dx: A.dx, dz: A.dz, ang: S.ang * Math.PI / 180 }); FX.castCircle(u, '#ffb02e', u.chan.left, 2); break; }
    default: castGeneric(u, S, A, dmg, col, i);
  }
  for (let k = n0; k < G.objs.length; k++) G.objs[k].sk = G.objs[k].sk || S;
  for (const o of [u.dash, u.leap, u.chan]) if (o && !o.sk) o.sk = S;
  // v0.11 Rantai Combo: 3 skill berbeda dalam 4 detik = ledakan COMBO dan cooldown skill lain -1,5 dtk
  u.weaveT = G.t + 3;
  const hist = (u.cHist = (u.cHist || []).filter(c => G.t - c.t < 4 && c.i !== i)); hist.push({ i, t: G.t });
  if (hist.length >= 3) {
    u.cHist = []; for (let k = 0; k < 4; k++) if (k !== i) u.cd[k] = Math.max(0, u.cd[k] - 1.5);
    const cx = A.x, cz = A.z; for (const e of enemiesIn(u, cx, cz, 2.6, notStruct)) dealDamage(u, e, 80 + u.lv * 12 + 0.25 * (u.mag || 0), { skill: 1, type: 'magic' });
    FX.explode(cx, cz, 2.6, col); FX.ring(cx, cz, 0.4, 3, '#ffd34a', 0.5); FX.floatText(u, 'COMBO!', '#ffd34a', 1); if (u.isP) { G.hitstop = Math.max(G.hitstop, 0.06); FX.shake(0.3); }
  }
  return true;
}
// ---- Mesin skill generik (v0.8): dipakai hero baru lewat S.k ----
const allies = (u, rad) => G.heroes.filter(h => h.team === u.team && !h.dead && Math.hypot(h.x - u.x, h.z - u.z) < rad);
function castGeneric(u, S, A, dmg, col, i) {
  const c2 = HEROES[u.hid].col2;
  switch (S.k) {
    case 'gDash':
      if (S.mark) { u.shadowPt = { x: u.x, z: u.z, until: G.t + 6 }; FX.decal(u.x, u.z, 1.2, col, 6, { spin: 1.5, op: 0.9 }); }
      u.dash = { dx: A.dx, dz: A.dz, left: S.range, spd: S.spd || 32, w: S.w, hit: new Set(), dmg, i, slow: S.slow, slowDur: S.slowDur, stunHit: S.stun }; FX.dashStart(u, col, A.dx, A.dz, S.range); break;
    case 'gBack':
      if (u.shadowPt && u.shadowPt.until > G.t) { FX.explode(u.x, u.z, 1.2, col); const [sx, sz] = freePoint(u.shadowPt.x, u.shadowPt.z); u.x = sx; u.z = sz; u.shadowPt = null; FX.pillar(u.x, u.z, 0.8, 3, c2, 0.45); }
      aoe(u, u.x, u.z, S.rad, dmg, c2); FX.explode(u.x, u.z, S.rad, col); break;
    case 'gAoe': {
      u.spinT = G.t; let n = 0;
      if (dmg > 0) for (const e of enemiesIn(u, u.x, u.z, S.rad, notStruct)) { skHit(u, e, dmg, S); if (S.stun) stun(e, S.stun); if (S.slow) slow(e, S.slow, S.slowDur); if (e.kind === 'hero') n++; FX.hitSpark(e, c2); }
      if (S.heal) heal(u, u.maxHp * S.heal * (1 + 0.3 * n));
      if (S.shield) { u.shield = u.maxHp * S.shield; u.shieldT = G.t + 3; FX.floatText(u, 'PERISAI', c2, 0.8); }
      if (dmg > 0) { S.stun || S.air ? (FX.slam(u.x, u.z, S.rad, col), FX.shake(u.isP ? 0.6 : 0.2)) : FX.spin(u, S.rad, col); }
      FX.ring(u.x, u.z, 0.4, Math.max(1.5, S.rad), c2, 0.4); if (n && u.isP) G.hitstop = Math.max(G.hitstop, 0.06); break;
    }
    case 'gZone':
      for (let k = 0; k < (S.hits || 1); k++) G.objs.push({ type: 'zone', src: u, x: A.x, z: A.z, rad: S.rad, t: S.delay + k * 0.4, dmg, slow: S.slow, slowDur: S.slowDur, stun: k ? 0 : S.stun, fx: 'shadow', col });
      FX.telegraph(A.x, A.z, S.rad, S.delay + ((S.hits || 1) - 1) * 0.4, u.team, 'frost'); FX.decal(A.x, A.z, S.rad, col, S.delay + 0.4 * (S.hits || 1), { spin: 2, op: 0.9 }); FX.castCircle(u, col, 0.5); break;
    case 'gBolt': FX.castCircle(u, col, 0.4); G.objs.push({ type: 'bolt', chain: S.chain, stun: S.stun, slow: S.slow, src: u, x: u.x + A.dx * 0.8, z: u.z + A.dz * 0.8, dx: A.dx, dz: A.dz, left: S.range, spd: 26, w: S.w, dmg, col, view: FX.boltView(u.team, col) }); break;
    case 'gArrow':
      FX.streak(u.x, u.z, A.dx, A.dz, 3, S.w * 0.7, col, 0.25, 1.2);
      G.objs.push({ type: 'arrow', src: u, x: u.x, z: u.z, dx: A.dx, dz: A.dz, left: S.range, spd: 34, w: S.w, dmg, slow: S.slow, slowDur: S.slowDur, stun: S.stun, hit: new Set(), view: FX.arrowView(u.team) });
      if (S.healAllies) for (const h of allies(u, 9)) { heal(h, h.maxHp * S.healAllies); FX.ring(h.x, h.z, 0.3, 1.5, '#8fffc0', 0.5); }
      break;
    case 'gCone': {
      const n = cone(u, A.dx, A.dz, S.range, S.ang, dmg, c2, S.slow, S.slowDur, S.stun);
      for (let k = -2; k <= 2; k++) { const a = Math.atan2(A.dx, A.dz) + k * S.ang / 5 * Math.PI / 180; FX.streak(u.x, u.z, Math.sin(a), Math.cos(a), S.range, 0.6, k % 2 ? col : c2, 0.22, 1.1); }
      if (n && u.isP) G.hitstop = Math.max(G.hitstop, 0.05); break;
    }
    case 'gVolley': { const gap = S.gap || 0.25; u.chan = { left: S.waves * gap + 0.1, waves: S.waves, next: 0, gap, dx: A.dx, dz: A.dz, ang: S.ang * Math.PI / 180, range: S.range, dmg }; FX.telegraph(u.x, u.z, S.range, u.chan.left, u.team, 'cone', { dx: A.dx, dz: A.dz, ang: S.ang * Math.PI / 180 }); FX.castCircle(u, col, u.chan.left, 2); break; }
    case 'gLeap': { const [tx, tz] = freePoint(A.x, A.z); u.leap = { fx: u.x, fz: u.z, tx, tz, t: 0, dur: 0.5, dmg, rad: S.rad, stun: S.stun || 0.01 }; FX.telegraph(tx, tz, S.rad, 0.5, u.team, 'circle'); FX.leapStart(u, tx, tz, S.rad, 0.5); break; }
    case 'gStorm': { const gap = 0.24; u.chan = { storm: 1, waves: S.waves, next: 0.05, gap, left: S.waves * gap + 0.1, rad: S.rad, dmg, col }; if (S.immune) u.immuneT = G.t + u.chan.left; FX.castCircle(u, col, u.chan.left, S.rad); break; }
    case 'gClone': {
      if (!G.clones) G.clones = [];
      for (const c of G.clones) if (c.src === u) c.until = G.t; // klon lama hilang
      const n = S.n2 || 2;
      for (let k = 0; k < n; k++) {
        const side = k % 2 ? 1 : -1, a = u.face + side * 2.1, [cx, cz] = freePoint(u.x + Math.sin(a) * 1.8, u.z + Math.cos(a) * 1.8);
        G.clones.push({ src: u, hid: u.hid, variant: u.variant, x: cx, z: cz, r: 0.5, face: u.face, side, born: G.t, until: G.t + S.dur, mul: S.mul, atkCd: 0.2 + k * 0.15, animAtk: -9, animCast: -9, castI: 0, seen: G.t, moving: false });
        FX.pillar(cx, cz, 0.6, 3, c2, 0.5); FX.ring(cx, cz, 0.3, 2, col, 0.5);
      }
      u.buffs.windT = G.t + 3; FX.floatText(u, S.n.toUpperCase(), c2, 0.9); FX.decal(u.x, u.z, S.rad, col, 0.7, { spin: 2, op: 0.8 }); break;
    }
    case 'gBuff':
      if (S.aspd) u.buffs.windT = G.t + S.aspd; if (S.echo) u.echoN = S.echo; u.atkCd = 0;
      FX.castCircle(u, col, 0.8); FX.pillar(u.x, u.z, 0.6, 2.5, c2, 0.4); FX.floatText(u, S.n.toUpperCase(), c2, 0.8); break;
    case 'gHeal':
      for (const h of allies(u, S.rad)) { if (S.heal) heal(h, h.maxHp * S.heal + 0.6 * u.mag); if (S.buffAll) { h.buffs.semangat = G.t + S.buffAll; recalcHero(h); } if (S.hasteAll) h.buffs.hasteT = G.t + S.hasteAll; if (S.shieldAll) { h.shield = h.maxHp * S.shieldAll + u.mag * 0.8; h.shieldT = G.t + 3; } FX.ring(h.x, h.z, 0.3, 1.6, S.heal ? '#8fffc0' : c2, 0.5); FX.pillar(h.x, h.z, 0.5, 2.2, S.heal ? '#8fffc0' : c2, 0.4); }
      FX.decal(u.x, u.z, S.rad, col, 0.6, { spin: 1.5, op: 0.6 }); break;
    case 'gImmune':
      for (const h of allies(u, S.rad)) { h.immuneT = G.t + S.dur; heal(h, h.maxHp * (S.heal || 0)); FX.pillar(h.x, h.z, 0.7, 4, c2, S.dur); FX.floatText(h, 'KEBAL', c2, 0.9); }
      FX.lightFlash(u.x, u.z, col, 30, 0.5); FX.decal(u.x, u.z, S.rad, col, 1, { spin: 1, op: 0.7 }); break;
    case 'gPull':
      FX.streak(u.x, u.z, A.dx, A.dz, S.range, 0.35, c2, 0.35, 1.1);
      G.objs.push({ type: 'arrow', pull: 1, src: u, x: u.x, z: u.z, dx: A.dx, dz: A.dz, left: S.range, spd: 30, w: S.w, dmg, stun: S.stun, hit: new Set(), view: FX.arrowView(u.team) }); break;
    case 'gRift': {
      const fx0 = u.x, fz0 = u.z; u.dash = { dx: A.dx, dz: A.dz, left: S.range, spd: 38, w: S.w, hit: new Set(), dmg: dmg * 0.3, i }; FX.dashStart(u, col, A.dx, A.dz, S.range); FX.streak(fx0, fz0, A.dx, A.dz, S.range, S.w, col, 0.9, 0.2);
      for (const k of [0.15, 0.4, 0.65, 0.9]) G.objs.push({ type: 'zone', src: u, x: fx0 + A.dx * S.range * k, z: fz0 + A.dz * S.range * k, rad: S.w * 0.8, t: 0.6 + k * 0.1, dmg: dmg * 0.6, stun: S.stun, fx: 'shadow', col });
      break;
    }
    case 'gCar': startCar(u, S, dmg, i); break;
    case 'carBoost': u.car.boostT = G.t + 1.6; FX.floatText(u, 'NGEBUT!', '#ffb02e', 0.7); FX.puff(u.x, 0.6, u.z, '#ffb02e', 14, 6, 0.4); if (u.isP) FX.shake(0.25); break;
    case 'carHorn':
      for (const e of enemiesIn(u, u.x, u.z, S.rad, notStruct)) { dealDamage(u, e, dmg, { skill: 1 }); slow(e, S.slow, S.slowDur); FX.hitSpark(e, '#8fd0ff'); }
      FX.ring(u.x, u.z, 0.6, S.rad, '#8fd0ff', 0.4); FX.ring(u.x, u.z, 0.3, S.rad * 0.6, '#ffffff', 0.3); FX.floatText(u, 'TIIIN!', '#8fd0ff', 0.7); break;
    case 'carDrift': {
      const md = u.isP && !G.autoPlayer ? u.moveDir : null, l = md ? Math.hypot(md.x, md.z) : 0;
      const want = l > 0.2 ? Math.atan2(md.x, md.z) : u.car.hd + (Math.random() < 0.5 ? 1.4 : -1.4); u.car.hd = want; u.car.drift = G.t + 0.35;
      FX.puff(u.x, 0.3, u.z, '#c8c8c8', 16, 5, 0.5); FX.floatText(u, 'DRIFT', '#e6eeff', 0.6); break;
    }
    case 'carExit': endCar(u); break;
    case 'lordRoar':
      for (const e of enemiesIn(u, u.x, u.z, S.rad, notStruct)) { slow(e, 0.45, 2.5); FX.hitSpark(e, '#ff4fd8'); }
      u.shield = u.maxHp * 0.15; u.shieldT = G.t + 4; for (const h of allies(u, 9)) { h.buffs.semangat = G.t + 5; recalcHero(h); }
      FX.ring(u.x, u.z, 0.5, S.rad, '#ff4fd8', 0.8); FX.lightFlash(u.x, u.z, '#ff4fd8', 30, 0.5); FX.floatText(u, 'RAUNGAN NAGA', '#ff9ad8', 1); FX.shake(u.isP ? 0.6 : 0.2); break;
    case 'gForm':
      u.form = u.form ? 0 : 1; recalcHero(u); FX.explode(u.x, u.z, 2, col); FX.pillar(u.x, u.z, 0.9, 3, c2, 0.4); FX.floatText(u, u.form ? 'WUJUD BERUANG' : 'WUJUD PEMBURU', c2, 1);
      if (u.form) heal(u, u.maxHp * 0.08); break;
  }
}
// ---- v0.10: efek skill (Burst, Airborne, Knockback, Silence) ----
let CUR = null;
const bigUnit = e => e.kind === 'tower' || e.kind === 'crystal' || e.sub === 'lord' || e.sub === 'turtle';
const STC = { Airborne: '#9fe0ff', Knockback: '#ffd27a', Silence: '#d6a8ff', Burst: '#ff7a6a' };
function stTxt(e, s) { if (e.kind !== 'hero' || G.t - (e['_st' + s] || -9) < 1) return; e['_st' + s] = G.t; FX.statusText(e, s, STC[s]); }
export function skHit(src, e, dmg, sk, cx, cz) {
  sk = sk || CUR;
  if (sk && sk.burst && e.hp < e.maxHp * 0.5) { dmg *= 1 + sk.burst; stTxt(e, 'Burst'); FX.hitSpark(e, '#ff7a6a'); }
  dealDamage(src, e, dmg, { skill: 1 });
  if (!sk || e.dead || bigUnit(e) || e.immuneT > G.t) return;
  if (sk.air) { e._stStun = G.t; stun(e, sk.air); e.airT0 = G.t; e.airT = G.t + sk.air; stTxt(e, 'Airborne'); }
  if (sk.knock) { let dx = e.x - (cx ?? src.x), dz = e.z - (cz ?? src.z); const l = Math.hypot(dx, dz) || 1; e.kb = { dx: dx / l, dz: dz / l, left: sk.knock }; e._stStun = G.t; stun(e, 0.3); stTxt(e, 'Knockback'); }
  if (sk.sil && e.kind === 'hero') { e.silT = Math.max(e.silT || 0, G.t + sk.sil); e.chan = null; stTxt(e, 'Silence'); }
}
export const airY = e => e.airT > G.t ? Math.sin(Math.min(1, (G.t - e.airT0) / Math.max(0.01, e.airT - e.airT0)) * Math.PI) * 1.9 : 0;
// Label efek per skill (tampil di layar hero).
export function skillTags(S) {
  const t = [];
  if (S.stun || S.air || S.knock || S.sil || S.k === 'gPull') t.push('Crowd Control');
  if (S.burst) t.push('Burst');
  if (S.rad > 1 || S.ang || S.chain || S.waves) t.push('AoE');
  if (S.aim === 'dash' || S.k === 'gLeap' || S.haste || S.leap) t.push('Mobility');
  if (S.air) t.push('Airborne'); if (S.knock) t.push('Knockback'); if (S.sil) t.push('Silence');
  if (S.slow) t.push('Slow');
  if (S.aspd || S.echo || S.shield || S.shieldAll || S.buffAll || S.hasteAll || S.k === 'gImmune' || S.parry) t.push('Buff');
  if (S.heal || S.healAllies) t.push('Heal');
  return t;
}
// Pembantu skill hero baru.
function aoe(u, x, z, rad, dmg, col, sl, slDur) { let n = 0; for (const e of enemiesIn(u, x, z, rad, notStruct)) { skHit(u, e, dmg, null, x, z); if (sl) slow(e, sl, slDur); if (e.kind === 'hero') n++; FX.hitSpark(e, col); } return n; }
function cone(u, dx, dz, range, angDeg, dmg, col, sl, slDur, st) {
  const base = Math.atan2(dx, dz), half = angDeg * Math.PI / 360; let n = 0;
  for (const e of enemiesIn(u, u.x, u.z, range + 0.6, notStruct)) { let da = Math.atan2(e.x - u.x, e.z - u.z) - base; while (da > Math.PI) da -= 2 * Math.PI; while (da < -Math.PI) da += 2 * Math.PI; if (Math.abs(da) <= half + 0.1) { skHit(u, e, dmg, null); if (sl) slow(e, sl, slDur); if (st) stun(e, st); FX.hitSpark(e, col); if (e.kind === 'hero') n++; } }
  return n;
}
function zone(u, A, S, dmg, fx, col) { G.objs.push({ type: 'zone', src: u, x: A.x, z: A.z, rad: S.rad, t: S.delay, dmg, slow: S.slow, slowDur: S.slowDur, stun: S.stun, fx, col }); FX.telegraph(A.x, A.z, S.rad, S.delay, u.team, 'frost'); FX.decal(A.x, A.z, S.rad, col, S.delay + 0.4, { spin: 2, op: 0.9 }); }
function freePoint(x, z) { if (!blocked(x, z)) return [x, z]; for (let r = 0.5; r < 6; r += 0.5) for (let a = 0; a < 12; a++) { const px = x + Math.cos(a / 12 * 6.28) * r, pz = z + Math.sin(a / 12 * 6.28) * r; if (!blocked(px, pz)) return [px, pz]; } return [x, z]; }

export function updateSkillObjs(dt) {
  updClones(dt);
  for (const e of G.ents) if (e.kb) { const s = Math.min(e.kb.left, 16 * dt); e.kb.left -= s; if (e.dead || !slide(e, e.kb.dx * s, e.kb.dz * s) || e.kb.left <= 0) e.kb = null; }
  // status bergerak milik hero
  for (const u of G.heroes) {
    if (u.dead) { u.dash = u.leap = u.chan = null; continue; }
    if (u.dash) {
      const D = u.dash, s = Math.min(D.left, D.spd * dt); D.left -= s;
      if (!slide(u, D.dx * s, D.dz * s)) { if (D.left > 0.3) D.wall = true; D.left = 0; }
      u.face = Math.atan2(D.dx, D.dz);
      if (D.dmg) for (const e of enemiesIn(u, u.x, u.z, D.w * 0.5 + 0.4, notStruct)) if (!D.hit.has(e.id)) { D.hit.add(e.id); skHit(u, e, D.dmg, D.sk, u.x - D.dx * 3, u.z - D.dz * 3); if (D.slow) slow(e, D.slow, D.slowDur); if (D.stunHit) stun(e, D.stunHit); FX.hitSpark(e, '#ffb347'); if (u.isP && e.kind === 'hero') { G.hitstop = Math.max(G.hitstop, 0.05); FX.shake(0.25); } }
      FX.dashTrail(u);
      if (D.left <= 0) { if (D.dmg) FX.slashEnd(u); if (D.wallReset && D.wall) { u.cd[D.i] *= 0.35; FX.floatText(u, 'PANTUL!', '#eaffd0', 0.7); FX.ring(u.x, u.z, 0.3, 2, '#2fd06a', 0.3); } u.dash = null; }
    }
    if (u.leap) {
      const L = u.leap; L.t += dt; const k = Math.min(1, L.t / L.dur);
      u.x = L.fx + (L.tx - L.fx) * k; u.z = L.fz + (L.tz - L.fz) * k; u.leapY = Math.sin(k * Math.PI) * 4.5; u.face = Math.atan2(L.tx - L.fx, L.tz - L.fz);
      if (k >= 1) {
        u.leap = null; u.leapY = 0;
        let n = 0; for (const e of enemiesIn(u, u.x, u.z, L.rad, notStruct)) { skHit(u, e, L.dmg, L.sk); stun(e, L.stun); if (e.kind === 'hero') n++; }
        FX.slam(u.x, u.z, L.rad, '#ffb347'); FX.shake(u.isP || dist(u, G.player || u) < 14 ? 1.1 : 0.3); SFX('slam', u);
        if (u.isP) G.hitstop = Math.max(G.hitstop, n ? 0.12 : 0.06);
      }
    }
    if (u.chan && u.chan.tgt) {
      const C = u.chan, T = C.tgt; C.left -= dt; C.next -= dt; u.animAtk = G.t;
      if (C.next <= 0 && C.waves > 0 && !T.dead) {
        C.waves--; C.next = C.gap; const a = Math.random() * 6.28, [nx, nz] = freePoint(T.x + Math.cos(a) * 1.4, T.z + Math.sin(a) * 1.4);
        FX.streak(u.x, u.z, nx - u.x, nz - u.z, Math.hypot(nx - u.x, nz - u.z), 0.4, '#8a4dff', 0.25, 1.2); u.x = nx; u.z = nz; u.face = Math.atan2(T.x - u.x, T.z - u.z);
        skHit(u, T, C.dmg, C.sk); FX.hitSpark(T, C.col); FX.slash(u, T, C.col, true); SFX('hit', T); if (u.isP) { FX.shake(0.15); G.hitstop = Math.max(G.hitstop, 0.03); }
      }
      if (C.left <= 0 || T.dead) { u.chan = null; u.immuneT = Math.min(u.immuneT || 0, G.t + 0.3); }
    } else if (u.chan && u.chan.storm) {
      const C = u.chan; C.left -= dt; C.next -= dt; u.spinT = G.t;
      if (C.next <= 0 && C.waves > 0) { C.waves--; C.next = C.gap; (CUR = C.sk, aoe(u, u.x, u.z, C.rad, C.dmg, '#eaffd0')); FX.spin(u, C.rad, C.col); SFX('volley', u); if (u.isP) FX.shake(0.12); }
      if (C.left <= 0) u.chan = null;
    } else if (u.chan) {
      const C = u.chan; C.left -= dt; C.next -= dt; u.face = Math.atan2(C.dx, C.dz); u.animCast = G.t - 0.1;
      if (C.next <= 0 && C.waves > 0) {
        C.waves--; C.next = C.gap || 0.3; const base = Math.atan2(C.dx, C.dz);
        for (const e of enemiesIn(u, u.x, u.z, C.range, notStruct)) {
          let da = Math.atan2(e.x - u.x, e.z - u.z) - base; while (da > Math.PI) da -= 2 * Math.PI; while (da < -Math.PI) da += 2 * Math.PI;
          if (Math.abs(da) <= C.ang / 2 + 0.08) { skHit(u, e, C.dmg, C.sk); FX.hitSpark(e, '#9ffff0'); }
        }
        FX.volley(u, base, C.ang, C.range); SFX('volley', u);
        if (u.isP) FX.shake(0.15);
      }
      if (C.left <= 0) u.chan = null;
    }
  }
  for (let i = G.objs.length - 1; i >= 0; i--) {
    const o = G.objs[i]; let done = false;
    if (o.type === 'bolt' || o.type === 'arrow') {
      const s = o.spd * dt; o.x += o.dx * s; o.z += o.dz * s; o.left -= s;
      const hits = enemiesIn(o.src, o.x, o.z, o.w * 0.5, e => notStruct(e) && targetable(o.src, e));
      if (o.type === 'bolt' && hits.length) {
        for (const e of enemiesIn(o.src, o.x, o.z, 1.9, notStruct)) { skHit(o.src, e, o.dmg, o.sk, o.x - o.dx * 3, o.z - o.dz * 3); if (o.stun) stun(e, o.stun); if (o.slow) slow(e, o.slow, 1.5); }
        if (o.chain) { let from = hits[0]; const hitSet = new Set([from.id]); for (let c = 0; c < o.chain; c++) { const nx = enemiesIn(o.src, from.x, from.z, 5.5, e => notStruct(e) && targetable(o.src, e) && !hitSet.has(e.id)).sort((a, b) => dist(a, from) - dist(b, from))[0]; if (!nx) break; hitSet.add(nx.id); FX.streak(from.x, from.z, nx.x - from.x, nx.z - from.z, dist(from, nx), 0.5, '#7ff0ff', 0.3, 1.2); dealDamage(o.src, nx, o.dmg * 0.7, { skill: 1 }); FX.hitSpark(nx, '#7ff0ff'); from = nx; } }
        FX.explode(o.x, o.z, 1.9, o.col || '#b98cff'); SFX('boom_s', o); if (o.src.isP && hits.some(h => h.kind === 'hero')) G.hitstop = Math.max(G.hitstop, 0.05); done = true;
      }
      if (o.type === 'arrow') for (const e of hits) if (!o.hit.has(e.id)) { o.hit.add(e.id); skHit(o.src, e, o.dmg, o.sk, o.x - o.dx * 3, o.z - o.dz * 3); if (o.slow) slow(e, o.slow, o.slowDur); if (o.stun) stun(e, o.stun); if (o.pull && e.kind !== 'tower' && e.sub !== 'lord' && e.sub !== 'turtle') { const S0 = o.src, [px, pz] = freePoint(S0.x + o.dx * 1.6, S0.z + o.dz * 1.6); FX.streak(e.x, e.z, px - e.x, pz - e.z, Math.hypot(px - e.x, pz - e.z), 0.4, '#ffffff', 0.3, 1.1); e.x = px; e.z = pz; o.left = 0; } FX.hitSpark(e, '#9ffff0'); if (o.src.isP && e.kind === 'hero') G.hitstop = Math.max(G.hitstop, 0.04); }
      if (o.left <= 0 || blocked(o.x, o.z) && o.type === 'bolt') { if (o.type === 'bolt' && !done) FX.explode(o.x, o.z, 1.2, '#b98cff'); done = true; }
      FX.moveObj(o);
    } else if (o.type === 'zone') {
      o.t -= dt;
      if (o.t <= 0) {
        let n = 0;
        for (const e of enemiesIn(o.src, o.x, o.z, o.rad, notStruct)) { skHit(o.src, e, o.dmg, o.sk, o.x, o.z); if (o.stun) stun(e, o.stun); if (o.slow) slow(e, o.slow, o.slowDur + (o.stun || 0)); if (e.kind === 'hero') n++; }
        if (o.fx === 'frost') { FX.frost(o.x, o.z, o.rad); SFX('frost', o); }
        else if (o.fx === 'shadow') { FX.explode(o.x, o.z, o.rad, o.col || '#8a4dff'); FX.ring(o.x, o.z, 0.4, o.rad * 1.15, o.col || '#8a4dff', 0.4); SFX('boom_s', o); }
        else if (o.fx === 'wind') { FX.explode(o.x, o.z, o.rad, '#7fffe6'); FX.ring(o.x, o.z, 0.4, o.rad * 1.2, '#e9fff8', 0.4); SFX('frost', o); }
        else { FX.explode(o.x, o.z, o.rad, '#ff7b2e', true); SFX('meteor', o); FX.shake(G.player && Math.hypot(o.x - G.player.x, o.z - G.player.z) < 14 ? 0.7 : 0.15); }
        if (o.src.isP && n) G.hitstop = Math.max(G.hitstop, 0.06);
        done = true;
      }
    }
    if (done) { FX.removeObj(o); G.objs.splice(i, 1); }
  }
}

// Klon bayangan (ult Wanara): ikut target pemilik, menyerang serempak, ikut menghantam saat pemilik memakai skill.
export function updClones(dt) {
  const L = G.clones; if (!L || !L.length) return;
  for (let i = L.length - 1; i >= 0; i--) {
    const c = L[i], u = c.src;
    if (u.dead || G.t >= c.until) { FX.ring(c.x, c.z, 0.2, 1.8, '#ffcf6b', 0.4); FX.pillar(c.x, c.z, 0.5, 2.4, '#fff0c0', 0.3); L.splice(i, 1); continue; }
    c.atkCd -= dt; c.moving = false;
    let T = u.tgt && !u.tgt.dead && u.tgt.team !== u.team && targetable(u, u.tgt) && dist(u, u.tgt) < 9 ? u.tgt : null;
    if (!T && G.t - (u.animAtk || -9) < 1.5) T = enemiesIn(u, c.x, c.z, 5, e => targetable(u, e) && e.kind !== 'tower' && e.kind !== 'crystal').sort((a, b) => (b.kind === 'hero') - (a.kind === 'hero') || dist(a, c) - dist(b, c))[0] || null;
    // pemilik memakai skill: klon melompat ke target lalu menghantam area
    if (u.lastCast && u.lastCast.t > c.seen) {
      c.seen = u.lastCast.t; c.animCast = G.t; c.castI = u.lastCast.i;
      const tx = T ? T.x : u.lastCast.x ?? c.x, tz = T ? T.z : u.lastCast.z ?? c.z, a = Math.atan2(c.x - tx, c.z - tz), [nx, nz] = freePoint(tx + Math.sin(a) * 1.3, tz + Math.cos(a) * 1.3);
      FX.streak(c.x, c.z, nx - c.x, nz - c.z, Math.hypot(nx - c.x, nz - c.z), 0.5, '#ffcf6b', 0.25, 1.1); c.x = nx; c.z = nz;
      for (const e of enemiesIn(u, c.x, c.z, 2.4, notStruct)) dealDamage(u, e, 40 + u.lv * 8 + u.atk * 0.4);
      FX.slam(c.x, c.z, 2.2, '#ffcf6b');
    }
    if (T) {
      const d = Math.hypot(T.x - c.x, T.z - c.z), rng = (u.range || 2.4) + (T.r || 0.5) * 0.5;
      c.face = Math.atan2(T.x - c.x, T.z - c.z);
      if (d > rng) { const s = Math.min(d - rng + 0.05, (u.speed || 5.5) * 1.15 * dt); slide(c, (T.x - c.x) / d * s, (T.z - c.z) / d * s); c.moving = true; }
      else if (c.atkCd <= 0) {
        c.atkCd = 1 / Math.max(0.5, u.aspd || 1); c.animAtk = G.t;
        dealDamage(u, T, u.atk * c.mul); FX.hitSpark(T, '#ffcf6b');
      }
    } else {
      // formasi di belakang kiri/kanan pemilik
      const a = u.face + Math.PI + c.side * 0.75, gx = u.x + Math.sin(a) * 1.9, gz = u.z + Math.cos(a) * 1.9, d = Math.hypot(gx - c.x, gz - c.z);
      if (d > 0.4) { const s = Math.min(d, (u.speed || 5.5) * 1.2 * dt); slide(c, (gx - c.x) / d * s, (gz - c.z) / d * s); c.moving = true; c.face = Math.atan2(gx - c.x, gz - c.z); }
      else c.face = u.face;
    }
  }
}

// ---------- v0.13 ult Gardu: mobil taktis yang dikemudikan ----------
// Kecepatan standar bisa dikendalikan; kemudi berinersia (belok terbatas per detik) jadi butuh skill. Ngebut = cepat tapi berat dibelokkan.
// v0.13b: santai dan terkendali; wujud tidak habis oleh waktu, hanya berakhir saat menabrak (selain rekan & minion) atau Turun.
export const CAR = { v: 6.4, vb: 9.2, turn: 2.8, turnB: 2.0, acc: 7, dur: 9999 };
function startCar(u, S, dmg, i) {
  const save = u.cd.slice(), saveMax = (u.cdMax || [1, 1, 1, 1]).slice();
  u.car = { until: G.t + (S.dur || CAR.dur), v: 3, hd: u.face || 0, boostT: 0, dmg, hit: {}, rider: null, save, saveMax, t0: G.t };
  u.cd = [0, 0, 0, 0]; u.cdMax = [3.5, 6, 2.5, 1]; u.dash = u.leap = u.chan = null; u.tgt = null; u.moveTo = null; recalcHero(u);
  // satu rekan terdekat ikut menumpang
  let best = null, bd = 4.5;
  for (const h of G.heroes) if (h !== u && h.team === u.team && !h.dead && !h.car && !h.ride && !h.lordForm) { const d = dist(h, u); if (d < bd) { bd = d; best = h; } }
  if (best) { best.ride = u; u.car.rider = best; best.dash = best.leap = best.chan = null; best.recallT = 0; FX.floatText(best, 'NAIK!', '#8fd0ff', 0.8); }
  FX.explode(u.x, u.z, 2.2, '#ffb02e'); FX.ring(u.x, u.z, 0.5, 3.5, '#3f7cff', 0.5); FX.lightFlash(u.x, u.z, '#ffb02e', 30, 0.4);
  if (u.isP) { FX.banner('KENDARAAN TAKTIS', '#ffb02e'); FX.shake(0.5); }
}
export function endCar(u) {
  const C = u.car; if (!C) return;
  const el = G.t - C.t0; u.cd = C.save.map(c => Math.max(0, c - el)); u.cdMax = C.saveMax; u.car = null; recalcHero(u);
  const r = C.rider; if (r && r.ride === u) dismount(r);
  FX.explode(u.x, u.z, 1.6, '#9fb2d0'); FX.puff(u.x, 0.5, u.z, '#c8c8c8', 18, 6, 0.6); if (u.isP && !u.dead) FX.banner('WUJUD MOBIL BERAKHIR', '#9fb2d0');
}
export function dismount(r) {
  const c = r.ride; r.ride = null; if (!c) return;
  const a = (c.car ? c.car.hd : c.face || 0) + Math.PI / 2, x = c.x + Math.sin(a) * 1.6, z = c.z + Math.cos(a) * 1.6;
  if (!blocked(x, z)) { r.x = x; r.z = z; }
  if (c.car) c.car.rider = null;
}
// dipanggil tiap tick dari updHero; true = giliran hero ini sudah diurus
export function updCar(u, dt) {
  const C = u.car;
  if (u.dead || G.t > C.until) { endCar(u); return false; }
  // arah yang diinginkan
  let want = null;
  if (u.isP && !G.autoPlayer) {
    const md = u.moveDir, l = Math.hypot(md.x, md.z);
    if (l > 0.15) want = Math.atan2(md.x, md.z); else if (u.moveTo) want = Math.atan2(u.moveTo.x - u.x, u.moveTo.z - u.z);
  } else {
    let t = null, bd = 18; for (const e of G.heroes) if (e.team !== u.team && targetable(u, e)) { const d = dist(u, e); if (d < bd) { bd = d; t = e; } }
    if (t) { want = Math.atan2(t.x + (t.vx || 0) * 0.3 - u.x, t.z - u.z); if (bd < 7 && G.t > (u.car.aiB || 0) && u.cd[0] <= 0) { u.car.aiB = G.t + 2; castSkill(u, 0, null); } if (bd < 3.5 && u.cd[1] <= 0) castSkill(u, 1, null); }
    else if (G.t - C.t0 > 1.5) { endCar(u); return false; }
    // bot: hindari tembok dan turet dengan melihat 3 m ke depan
    if (want != null) { const clear = a => { for (const k of [1.5, 3]) { const px = u.x + Math.sin(a) * k, pz = u.z + Math.cos(a) * k; if (blocked(px, pz)) return false; for (const e of G.ents) if ((e.kind === 'tower' || e.kind === 'crystal') && !e.dead && Math.hypot(e.x - px, e.z - pz) < e.r + 1.6) return false; } return true; };
      if (!clear(C.hd)) { let pick = null; for (const o of [0.5, -0.5, 1, -1, 1.6, -1.6, 2.4, -2.4]) if (clear(want + o)) { pick = want + o; break; } if (pick == null) { castSkill(u, 3, null); return false; } want = pick; if (!clear(C.hd + Math.sign(Math.atan2(Math.sin(want - C.hd), Math.cos(want - C.hd))) * 0.6) && u.cd[2] <= 0) castSkill(u, 2, null); } }
  }
  const boost = C.boostT > G.t, crash = (x, z, why) => { (G.carLog || (G.carLog = [])).push(why || 'tembok'); FX.explode(x, z, 1.6, '#ffb02e'); FX.puff(x, 0.8, z, '#c8c8c8', 16, 6, 0.6); FX.floatText(u, 'BRAKK!', '#ffb02e', 0.8); SFX('slam', u); if (u.isP) { FX.shake(0.6); G.hitstop = Math.max(G.hitstop, 0.06); } endCar(u); return false; }, vmax = boost ? CAR.vb : CAR.v, turn = (boost ? CAR.turnB : CAR.turn) * (C.drift > G.t ? 0 : 1);
  if (want != null) { let d = want - C.hd; d = Math.atan2(Math.sin(d), Math.cos(d)); C.hd += Math.max(-turn * dt, Math.min(turn * dt, d)); const a = (boost ? 12 : CAR.acc) * dt; C.v += Math.max(-a * 1.5, Math.min(a, vmax - C.v)); }
  else C.v += ((boost ? CAR.vb : CAR.v * 0.85) - C.v) * Math.min(1, 2 * dt); // tanpa kemudi: tetap melaju lurus
  if (u.slowT > G.t) C.v *= 1 - Math.min(0.3, u.slowAmt) * dt * 3; // kebal stun, slow hanya mengerem sedikit
  const dx = Math.sin(C.hd), dz = Math.cos(C.hd), s = C.v * dt, x0 = u.x, z0 = u.z;
  slide(u, dx * s, dz * s);
  const moved = Math.hypot(u.x - x0, u.z - z0);
  if (moved < s * 0.35 && C.v > 2.5 && G.t - C.t0 > 0.4) return crash(u.x + dx * 1.2, u.z + dz * 1.2, 'tembok'); // menabrak tembok/peta: wujud berakhir
  u.face = C.hd; u.moving = true; u.vx = dx * C.v; u.vz = dz * C.v;
  // tabrakan
  for (const e of G.ents) {
    if (e.dead || (e.team === u.team && (e.kind === 'hero' || e.kind === 'minion'))) continue;
    const d = Math.hypot(e.x - u.x, e.z - u.z); if (d > u.r + e.r + 0.25) continue;
    if (e.kind === 'tower' || e.kind === 'crystal') { if (G.t - C.t0 > 0.4) return crash(u.x + dx, u.z + dz, 'turet'); continue; } // menabrak turet/kristal (kawan atau lawan)
    if (e.team === u.team || !targetable(u, e)) continue;
    if (G.t - (C.hit[e.id] || -9) < 1.5) continue; C.hit[e.id] = G.t;
    const sp = C.v / CAR.v, k = (boost ? 1.35 : 1) * Math.max(0.5, Math.min(1.15, sp));
    const ox = e.x - u.x, oz = e.z - u.z, ol = Math.hypot(ox, oz) || 1, side = (ox * dz - oz * dx) >= 0 ? 1 : -1;
    const hx = dx * 0.7 + dz * side * 0.7, hz = dz * 0.7 - dx * side * 0.7, hl = Math.hypot(hx, hz) || 1;
    if (e.kind === 'hero') {
      dealDamage(u, e, C.dmg * k, { skill: 1 }); e.kb = { dx: hx / hl, dz: hz / hl, left: 2.5 + 2 * (boost ? 1 : 0) }; stun(e, 0.35);
      FX.hitSpark(e, '#ffb02e'); FX.explode(e.x, e.z, 1.1, '#ffb02e'); FX.floatText(e, boost ? 'TABRAK!!' : 'TABRAK!', '#ffb02e', 0.8); SFX('slam', u);
      if (u.isP || e.isP) { FX.shake(0.5); G.hitstop = Math.max(G.hitstop, 0.06); }
      return crash(e.x, e.z, 'hero');
    } else if (e.kind === 'monster') { dealDamage(u, e, C.dmg * k, { skill: 1 }); FX.hitSpark(e, '#ffb02e'); return crash(e.x, e.z, 'monster'); }
    else { dealDamage(u, e, C.dmg * 0.5 * k, { skill: 1 }); e.kb = { dx: hx / hl, dz: hz / hl, left: 1.8 }; } // minion: terdorong, mobil jalan terus
  }
  // asap knalpot dan debu
  if (Math.random() < dt * (boost ? 26 : 10)) FX.puff(u.x - dx * 1.2, 0.4, u.z - dz * 1.2, boost ? '#ffb02e' : '#9aa4b4', boost ? 3 : 2, 2, 0.35);
  if (C.rider && (C.rider.dead || C.rider.ride !== u)) C.rider = null;
  return true;
}
// penumpang: ikut posisi mobil, tetap menyerang (dan pemain boleh memakai skill non-gerak)
export function updRider(u, dt) {
  const c = u.ride;
  if (!c || c.dead || !c.car || u.dead || u.dash || u.leap) { dismount(u); return false; }
  const hd = c.car.hd; u.x = c.x - Math.sin(hd) * 0.55; u.z = c.z - Math.cos(hd) * 0.55; u.moving = false;
  const t = u.isP && !G.autoPlayer && u.forceTgt && targetable(u, u.forceTgt) ? u.forceTgt : pickAttackTarget(u, 0);
  if (t && dist(u, t) <= u.range + t.r + 0.8) { u.tgt = t; startAttack(u, t); u.face = Math.atan2(t.x - u.x, t.z - u.z); }
  else if (!u.wind) u.face = hd;
  return true;
}
