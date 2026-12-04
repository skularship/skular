// HUD match, minimap, toko, layar mati + soal, banner kill, dan layar menu.
import { swapHero, becomeLord } from './game.js';
import { G, recalc, reviveHere, buyItem, nextBuild, nextPurchase, priceOf, canBuy, sellItem, dist, visibleTo, giveGold, giveXp } from './game.js';
import { pickQuiz, QB } from './quiz.js';
import { buildChat, chatTick, resetChat } from './chat.js';
import { skinBadge } from './economy.js';
import { itemDesc, ITEM_CATS, xpNeed, SUPER_MINION_AT, HEROES, ITEMS, ITEM_ORDER, LANES, RIVER, WALLS, BASES, QUIZ, TIPS, SPELL, SPELLS, REGEN, LANE_W } from './config.js';
import { skillOf, skillReady, canLevel, levelSkill, SKILL_MAX } from './skills.js';
import { icon } from './icons.js';
import { W } from './world.js';
import { SFX, soundOn, setSound, applyVolume } from './audio.js';
import { S, onSettings, keyLabel, isTouch } from './settings.js';
import { buildSettings, openSettings, closeSettings } from './setui.js';
import { applyQuality } from './world.js';
import { noteCorrect } from './profile.js';
export { openSettings, closeSettings };

export let PORT = {};
export function setPortraits(p) { PORT = p; }
const $ = s => document.querySelector(s);
const portraitOf = u => PORT[u.hid + u.variant];
export const H = { shopOpen: false, quizOpen: false, setOpen: false };

export function buildHud() {
  $('#ui').insertAdjacentHTML('beforeend', `
<div id="hud" class="hide">
  <canvas id="mm"></canvas><button id="camBack">⌖ Kamera</button>
  <div id="buffs"></div>
  <div id="top"><div class="tm" id="tmB"></div><span class="sc sb" id="scB">0</span><span class="clk" id="clk">00:00</span><span class="sc sr" id="scR">0</span><div class="tm r" id="tmR"></div></div>
  <div id="tr"><span id="kda">⚔ 0/0/0</span><button id="goldBtn"><span id="goldV">🪙 0</span></button><button id="sndBtn">🔊</button><button id="setBtn">⚙</button></div>
  <div id="fpsv" class="hide"></div>
  <div id="lowhp"></div><div id="toast"></div>
  <div id="feed"></div>
  <div id="kb"><div class="ttl" id="kbT"></div><div class="row"><img id="kbA"><div class="mid" id="kbM">MENGALAHKAN</div><img id="kbV"></div></div>
  <div id="joy"><div id="joyB"></div><div id="joyK"></div></div>
  <div id="inv"></div>
  <button id="qb"><span></span></button>
  <div class="sk sp" id="bQz"><div class="cd"></div><b>Soal</b></div>
  <div class="sk sp" id="bRec"><div class="cd"></div><b>Recall</b></div>
  <div class="sk sp" id="bReg"><div class="cd"></div><b>Regen</b></div>
  <div class="sk sp" id="bFl"><div class="cd"></div><b>Flicker</b></div>
  <div class="sk" id="b1"><div class="cd"></div><i class="lv"></i><span class="mp"></span></div>
  <div class="sk" id="b2"><div class="cd"></div><i class="lv"></i><span class="mp"></span></div>
  <div class="sk" id="b3"><div class="cd"></div><i class="lv"></i><span class="mp"></span></div>
  <div class="sk" id="b4"><div class="cd"></div><i class="lv"></i><span class="mp"></span></div>
  <b class="up" id="u1">+</b><b class="up" id="u2">+</b><b class="up" id="u3">+</b><b class="up" id="u4">+</b>
  <div id="pas"><img><i></i></div>
  <div class="sk" id="bAtk"><i class="auto">AUTO</i></div>
  <div id="cancel">✕</div>
  <div id="chal"></div>
  <button id="lordBtn">🐉 JADI LORD</button>
  <div id="dead"><b id="deadT">Bangkit dalam 10</b><small>Tiap jawaban benar: bangkit 3 detik lebih cepat (bisa berkali-kali). Baca materi: santai sambil menunggu, waktu bangkit tetap.</small><div class="dq"><button id="deadQ">⚡ Jawab soal</button><button id="deadM">📖 Baca materi</button></div></div>
  <button id="qchip"></button>
  <div class="ov" id="shop"><div class="box"><div class="hd"><h2>TOKO ITEM · <span style="color:var(--gold2)" id="shopGold">0</span></h2><button class="x" id="shopX">✕</button></div><div class="sh-top"><nav id="shopTabs"></nav><div id="shopInv"></div></div><div class="shop" id="shopList"></div></div></div>
  <div class="ov" id="quiz"><div class="box" id="qbox" style="max-width:560px"></div><div class="qslow">⏱ Waktu melambat</div></div>
</div>
<section class="scr on" id="lobby"></section>
<section class="scr" id="load"><div class="sub" style="font-weight:900;color:var(--gold);letter-spacing:2px">KLASIK · 5 LAWAN 5</div><div class="vs"><div class="tcol" id="ldB"></div><div class="vsT">VS</div><div class="tcol r" id="ldR"></div></div><div class="sub" id="ldTip"></div><div class="prog"><i id="ldP"></i></div></section>
<section class="scr" id="result"></section>
<div id="rot"><b>Putar HP ke landscape</b><span style="color:#9fb2d0">Skular Arena dirancang untuk layar mendatar, seperti MOBA mobile.</span><button id="rotOk">Tetap main tegak</button></div>`);
  $('#ui').style.pointerEvents = 'none';
  buildChat();
  $('#tmB').addEventListener('pointerdown', e => { const im = e.target.closest('img'); if (!im || !G.R.swap) return; e.stopPropagation(); const u = G.heroes.find(h => h.id === +im.dataset.id); if (u === G.player) return; if (u && u.dead) { toast('Hero itu sedang mati.'); return; } if (G.player.lordForm) { toast('Tidak bisa ganti saat wujud Lord.'); return; } if (G.t < (G.swapCd || 0)) { toast('Tunggu sebentar untuk ganti lagi.'); return; } if (swapHero(u)) refreshPlayerHud(); });
  $('#lordBtn').addEventListener('pointerdown', e => { e.stopPropagation(); if (becomeLord()) refreshPlayerHud(); });
  $('#goldBtn').onclick = () => openShop();
  $('#shopX').onclick = () => closeShop();
  $('#setBtn').onclick = () => openSettings();
  $('#sndBtn').onclick = () => { setSound(!soundOn()); $('#sndBtn').textContent = soundOn() ? '🔊' : '🔇'; };
  $('#rotOk').onclick = () => { $('#rot').classList.remove('ask'); };
  $('#rot').classList.add('ask');
  $('#deadQ').onclick = () => openQuiz();
  $('#deadM').onclick = () => openMateri();
  $('#qchip').addEventListener('pointerdown', e => { e.preventDefault(); openOffer(); });
  $('#bQz').addEventListener('pointerdown', e => { e.preventDefault(); openQuickQuiz(); });
  $('#qb').onclick = () => { const P = G.player, k = nextPurchase(P); if (k && buyItem(P, k)) updateHud(true); };
  for (const [id, ic] of [['#bRec', 'recall'], ['#bReg', 'regen'], ['#bFl', 'flicker'], ['#bQz', 'book']]) $(id).style.backgroundImage = `url(${icon(ic)})`;
  // tombol + naik level skill (seperti ML)
  ['#u1', '#u2', '#u3', '#u4'].forEach((id, i) => $(id).addEventListener('pointerdown', e => { e.preventDefault(); e.stopPropagation(); if (G.player && levelSkill(G.player, i)) updateHud(true); }));
  buildMinimapBase();
  // bantuan tombol (huruf samar di pojok tombol HUD)
  for (const [id, a] of HINTS) $(id).insertAdjacentHTML('beforeend', `<kbd class="kh" data-a="${a}"></kbd>`);
  buildSettings();
  onSettings(k => { applyUi(); if (k === 'quality' || k === 'all') applyQuality(S.quality); applyVolume(); });
  applyUi();
}
const HINTS = [['#bQz', 'quiz'], ['#bAtk', 'atk'], ['#b1', 's1'], ['#b2', 's2'], ['#b3', 's3'], ['#b4', 's4'], ['#bFl', 'flicker'], ['#bRec', 'recall'], ['#bReg', 'regen'], ['#goldBtn', 'shop'], ['#qb', 'buy'], ['#u1', 'lv1'], ['#u2', 'lv2'], ['#u3', 'lv3'], ['#setBtn', 'settings'], ['#camBack', 'cam']];
// Terapkan pengaturan Interface ke HUD.
export function applyUi() {
  document.body.classList.toggle('kh-on', S.keyHints === 'tampil' && !isTouch());
  const hud = $('#hud'); hud.style.setProperty('--hs', S.hudScale); hud.style.setProperty('--ss', S.skillScale); hud.style.setProperty('--bo', S.btnOpacity);
  document.querySelectorAll('.kh').forEach(k => { k.textContent = keyLabel(S.keys[k.dataset.a]); });
  $('#fpsv').classList.toggle('hide', !S.showFps);
  $('#bQz').classList.toggle('hide', !S.quickQuiz);
  $('#quiz').classList.toggle('slow', !!S.slowQuiz);
}
// Huruf tombol menyala sebentar saat ditekan.
const flashT = {};
export function flashKey(a) {
  const k = document.querySelector(`.kh[data-a="${a}"]`); if (!k) return;
  k.classList.add('fl'); clearTimeout(flashT[a]); flashT[a] = setTimeout(() => k.classList.remove('fl'), 260);
}
export function setFps(v) { const el = $('#fpsv'); if (el && S.showFps) el.textContent = Math.round(v) + ' FPS'; }
let toastT = -1e9, toastTimer;
export function toast(msg) { const t = $('#toast'); t.textContent = msg; t.classList.add('on'); clearTimeout(toastTimer); toastTimer = setTimeout(() => t.classList.remove('on'), 3200); }

export function setupMatchHud() {
  G.quizOk = 0; G.player.qkCd = 0;
  $('#lowhp').classList.remove('on'); toastT = -1e9;
  const P = G.player, Hd = HEROES[P.hid];
  $('#pas').onclick = () => { const Hd = HEROES[G.player.hid]; toast(`Pasif ${Hd.passive.n}: ${Hd.passive.d}`); };
  refreshPlayerHud();
  $('#hud').classList.toggle('swap', !!G.R.swap); if (G.R.swap) setTimeout(() => toast('MODE FUN: tekan GANTI HERO untuk pindah ke rekan'), 1500);
  // v0.13 mode Fun: tombol GANTI HERO besar + panel 4 potret rekan
  if (!$('#swapBtn')) {
    $('#hud').insertAdjacentHTML('beforeend', '<button id="swapBtn"><svg viewBox="0 0 24 24"><path d="M7 7h11l-3-3M17 17H6l3 3" stroke="currentColor" stroke-width="2.4" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg><b>GANTI HERO</b><small></small></button><div id="swapP"></div>');
    $('#swapBtn').addEventListener('pointerdown', e => { e.stopPropagation(); const p = $('#swapP'); if (p.classList.toggle('on')) renderSwap(); });
    $('#swapP').addEventListener('pointerdown', e => { e.stopPropagation(); const c = e.target.closest('[data-sw]'); if (!c) return; const u = G.heroes.find(h => h.id === +c.dataset.sw); const P = G.player;
      if (!u || u.dead) toast('Hero itu sedang mati.'); else if (P.lordForm || P.car || P.ride || u.car || u.ride) toast('Tidak bisa ganti sekarang.'); else if (G.t < (G.swapCd || 0)) toast('Tunggu sebentar untuk ganti lagi.'); else if (swapHero(u)) { refreshPlayerHud(); $('#swapP').classList.remove('on'); } });
  }
  $('#swapP').classList.remove('on');
  $('#tmB').innerHTML = G.heroes.filter(h => h.team === 0).map(h => `<img data-id="${h.id}" src="${portraitOf(h)}">`).join('');
  $('#tmR').innerHTML = G.heroes.filter(h => h.team === 1).map(h => `<img data-id="${h.id}" src="${portraitOf(h)}">`).join('');
  $('#feed').innerHTML = ''; $('#hud').classList.remove('hide'); resetChat();
  if (G.player && SPELLS[G.player.spell]) { $('#bFl b').textContent = SPELLS[G.player.spell].n; $('#bFl').style.backgroundImage = `url(${icon(SPELLS[G.player.spell].ic)})`; $('#bFl').title = SPELLS[G.player.spell].n; }
  lastEv = 0;
}
function renderSwap() {
  const P = G.player; $('#swapP').innerHTML = G.heroes.filter(h => h.team === P.team && h !== P).map(h => `<button data-sw="${h.id}" class="${h.dead ? 'dead' : ''}"><img src="${portraitOf(h)}" alt=""><b>${HEROES[h.hid].n}</b><i style="width:${Math.round(h.hp / h.maxHp * 100)}%"></i>${h.dead ? '<em>Mati</em>' : ''}</button>`).join('');
}
export function refreshPlayerHud() {
  const P = G.player, Hd = HEROES[P.hid];
  $('#pas img').src = icon(Hd.passive.ic || Hd.sk[0].ic, 64); $('#pas').title = Hd.passive.n;
  ['#b1', '#b2', '#b3', '#b4'].forEach((id, i) => { const S = skillOf(P, i); $(id).style.backgroundImage = `url(${icon(S.ic)})`; $(id + ' .mp').textContent = S.mp || ''; });
  $('#bAtk').style.backgroundImage = `url(${icon(P.lordForm ? 'fang' : Hd.atkIc || 'sword')})`;
  if (SPELLS[P.spell]) { $('#bFl b').textContent = SPELLS[P.spell].n; $('#bFl').style.backgroundImage = `url(${icon(SPELLS[P.spell].ic)})`; }
  P._lf = (P.lordForm ? 1 : 0) + (P.car ? 2 : 0);
}
export function hideHud() { $('#hud').classList.add('hide'); }

// ---------- minimap ----------
let mmBase, mmT = 0;
function buildMinimapBase() {
  const S = 256; mmBase = document.createElement('canvas'); mmBase.width = mmBase.height = S; const c = mmBase.getContext('2d'), k = S / 120, X = x => (x + 60) * k;
  c.fillStyle = '#1f4a2c'; c.fillRect(0, 0, S, S);
  c.strokeStyle = '#2f6a8a'; c.lineWidth = RIVER.w * k; c.lineCap = 'round'; c.lineJoin = 'round'; c.beginPath(); RIVER.pts.forEach(([x, z], i) => i ? c.lineTo(X(x), X(z)) : c.moveTo(X(x), X(z))); c.stroke();
  c.strokeStyle = '#8f8a74'; c.lineWidth = LANE_W * k * 0.8;
  for (const l in LANES) { c.beginPath(); LANES[l].forEach(([x, z], i) => i ? c.lineTo(X(x), X(z)) : c.moveTo(X(x), X(z))); c.stroke(); }
  c.strokeStyle = '#123322'; c.lineCap = 'round';
  for (const w of WALLS) { c.lineWidth = w.r * 2 * k; c.beginPath(); c.moveTo(X(w.a[0]), X(w.a[1])); c.lineTo(X(w.b[0]), X(w.b[1])); c.stroke(); }
  BASES.forEach((b, t) => { c.fillStyle = t ? 'rgba(255,60,70,.55)' : 'rgba(60,140,255,.55)'; c.beginPath(); c.arc(X(b.x), X(b.z), 11 * k, 0, 7); c.fill(); });
}
let mmRect = null;
function drawMinimap() {
  // ukuran minimap dibaca saat layar berubah saja (membaca layout tiap kali memaksa reflow)
  const cv = $('#mm'), d = Math.min(devicePixelRatio || 1, 2); if (!mmRect || mmRect.w !== innerWidth || mmRect.h !== innerHeight || !mmRect.r.width) mmRect = { w: innerWidth, h: innerHeight, r: cv.getBoundingClientRect() }; const r = mmRect.r;
  if (cv.width !== Math.round(r.width * d)) { cv.width = Math.round(r.width * d); cv.height = Math.round(r.height * d); }
  const c = cv.getContext('2d'), S = cv.width, k = S / 120, X = x => (x + 60) * k;
  c.drawImage(mmBase, 0, 0, S, S);
  for (const e of G.ents) {
    if (e.dead && e.kind !== 'tower' && e.kind !== 'crystal') continue;
    if (e.kind === 'minion') { c.fillStyle = e.team ? '#ff5a66' : '#6ab8ff'; c.fillRect(X(e.x) - 1.5 * d, X(e.z) - 1.5 * d, 3 * d, 3 * d); }
    else if (e.kind === 'tower' || e.kind === 'crystal') { if (e.dead) continue; const s = (e.kind === 'crystal' ? 5 : 3.5) * d; c.fillStyle = e.team ? '#ff3b47' : '#3aa0ff'; c.strokeStyle = '#fff'; c.lineWidth = 1; c.fillRect(X(e.x) - s, X(e.z) - s, s * 2, s * 2); c.strokeRect(X(e.x) - s, X(e.z) - s, s * 2, s * 2); }
    else if (e.kind === 'monster') { c.fillStyle = e.sub === 'lord' ? '#c57bff' : e.sub === 'turtle' ? '#57c49a' : e.sub === 'buffA' ? '#b36bff' : e.sub === 'buffB' ? '#ff6a3d' : e.sub === 'roh' ? '#7ff0ff' : '#d8c8a0'; c.beginPath(); c.arc(X(e.x), X(e.z), (e.sub === 'small' ? 1.6 : 3) * d, 0, 7); c.fill(); }
  }
  if (G.chest) { const t = performance.now() / 300; c.fillStyle = '#ffd34a'; c.strokeStyle = '#fff'; c.lineWidth = d; const s = (4 + Math.sin(t)) * d; c.fillRect(X(G.chest.x) - s, X(G.chest.z) - s, s * 2, s * 2); c.strokeRect(X(G.chest.x) - s, X(G.chest.z) - s, s * 2, s * 2); }
  for (const h of G.heroes) {
    if (h.dead || (h.team !== 0 && !visibleTo(h, 0))) continue;
    const img = mmImg(h), rr = 5.5 * d;
    c.save(); c.beginPath(); c.arc(X(h.x), X(h.z), rr, 0, 7); c.clip(); if (img.complete) c.drawImage(img, X(h.x) - rr, X(h.z) - rr, rr * 2, rr * 2); c.restore();
    c.strokeStyle = h.isP ? '#47e65a' : h.team ? '#ff3b47' : '#3aa0ff'; c.lineWidth = 1.6 * d; c.beginPath(); c.arc(X(h.x), X(h.z), rr, 0, 7); c.stroke();
  }
  // kotak pandangan kamera
  const cx = W.camT.x, cz = W.camT.z, vw = 34 * Math.max(1, innerWidth / innerHeight) / 2, vh = 15;
  c.strokeStyle = 'rgba(255,255,255,.7)'; c.lineWidth = 1 * d; c.strokeRect(X(cx - vw / 2), X(cz - vh / 2 - 1), vw * k, vh * k);
}
const mmCache = {};
function mmImg(h) { const key = h.hid + h.variant; if (!mmCache[key]) { mmCache[key] = new Image(); mmCache[key].src = PORT[key]; } return mmCache[key]; }

// ---------- update HUD ----------
let lastEv = 0, kbTimer, slowT = 0;
const fmt = t => `${String(Math.floor(t / 60)).padStart(2, '0')}:${String(Math.floor(t % 60)).padStart(2, '0')}`;
// Indikator pasif: kind 'combo' (serangan ke-N beruntun), 'every' (tiap serangan ke-N), 'buff' (aktif setelah skill), 'stack'.
export function passivePips(u) {
  const Ps = HEROES[u.hid].passive, k = Ps.kind || 'every', N = Ps.every || 3;
  if (k === 'buff') { const on = u.spellT > G.t; return { t: on ? '✦' : '', hot: on }; }
  if (k === 'stack') { const n = u.pstack || 0; return { t: n ? String(n) : '', hot: n >= (Ps.max || N) }; }
  const n = k === 'combo' ? (G.t - u.lastAtkT < 2.5 ? u.combo % N : 0) : u.atkN % N;
  return { t: '•'.repeat(n), hot: n === N - 1 };
}
export function updateHud(force) {
  chatTick();
  const P = G.player; if (!P) return;
  if (P._lf !== (P.lordForm ? 1 : 0) + (P.car ? 2 : 0)) refreshPlayerHud();
  $('#lordBtn').classList.toggle('on', G.lordOffer > G.t && !P.dead);
  if (G.R.swap) { const k = P.id + ':' + G.heroes.filter(h => h.team === 0 && h.dead).map(h => h.id).join(','); if ($('#tmB')._k !== k) { $('#tmB')._k = k; $('#tmB').querySelectorAll('img').forEach(im => { const h = G.heroes.find(x => x.id === +im.dataset.id); im.classList.toggle('me', h === P); im.classList.toggle('dead', !!(h && h.dead)); }); } }
  { const ps = passivePips(P), pe = $('#pas'); if (pe._t !== ps.t) { pe._t = ps.t; pe.lastElementChild.textContent = ps.t; } pe.classList.toggle('hot', ps.hot); }
  // skill dan cooldown tiap frame
  ['#b1', '#b2', '#b3', '#b4'].forEach((id, i) => {
    const el = $(id), S = skillOf(P, i), cdEl = el.firstElementChild, cd = P.cd[i];
    const lock = !(P.sl[i] > 0) && !P.lordForm && !P.car;
    el.classList.toggle('lock', lock); el.classList.toggle('nomp', !lock && P.mp < S.mp); el.classList.toggle('sil', P.silT > G.t);
    el.classList.toggle('ready', !lock && cd <= 0 && P.mp >= S.mp && !!S.ult);
    $('#u' + (i + 1)).classList.toggle('on', canLevel(P, i));
    const lvKey = P.sl[i] + '/' + i; if (el._lv !== lvKey) { el._lv = lvKey; el.querySelector('.lv').innerHTML = Array.from({ length: SKILL_MAX(i, P) }, (_, k) => `<u class="${k < P.sl[i] ? 'f' : ''}"></u>`).join(''); }
    if (cd > 0) { const full = (P.cdMax && P.cdMax[i]) || S.cd, deg = Math.max(3, Math.round(cd / full * 120) * 3); if (cdEl._deg !== deg) { cdEl._deg = deg; cdEl.style.background = `conic-gradient(rgba(0,0,0,.68) ${deg}deg, rgba(0,0,0,.25) 0)`; } cdEl.textContent = cd < 1 ? cd.toFixed(1) : Math.ceil(cd); }
    else if (lock) { cdEl._deg = -1; cdEl.style.background = 'rgba(0,0,0,.35)'; cdEl.textContent = S.ult && P.lv < 4 ? '🔒' : ''; }
    else if (cdEl._deg !== 'r') { cdEl._deg = 'r'; cdEl.style.background = ''; cdEl.textContent = ''; }
  });
  for (const [id, cd, full] of [['#bFl', P.spellCd, (SPELLS[P.spell] || SPELL).cd], ['#bReg', P.regenCd, REGEN.cd], ['#bRec', P.recallT > 0 ? P.recallT - G.t : 0, 6], ['#bQz', Math.max(0, (P.qkCd || 0) - G.t), P.qkFull || 45]]) {
    const el = $(id).firstElementChild;
    if (cd > 0) { el.style.background = `conic-gradient(rgba(0,0,0,.7) ${cd / full * 360}deg, rgba(0,0,0,.2) 0)`; el.textContent = Math.ceil(cd); } else { el.style.background = ''; el.textContent = ''; }
  }
  // kill banner dari event
  while (lastEv < G.events.length) onEvent(G.events[lastEv++]);
  const now = performance.now();
  if (!force && now - slowT < 120) return; slowT = now;
  $('#clk').textContent = fmt(G.t);
  { const C = G.D && G.D.ch, el = $('#chal'); el.style.display = C ? '' : 'none';
    if (C) { const tw = G.ents.filter(e => e.kind === 'tower' && e.team === 1 && e.dead).length, s = G.chDone ? `✔ TANTANGAN ${G.D.n.toUpperCase()} BERHASIL` : G.chFail ? `✖ Tantangan gagal (mati > ${C.die}x)` : `${G.D.n}: ⏱ ${fmt(Math.min(G.t, C.survive))}/${fmt(C.survive)} · 🏰 ${Math.min(tw, C.towers)}/${C.towers} · 💀 ${G.player.d}/${C.die}`; if (el._s !== s) { el._s = s; el.textContent = s; el.classList.toggle('ok', !!G.chDone); el.classList.toggle('bad', !!G.chFail); } } }
  $('#scB').textContent = G.score[0]; $('#scR').textContent = G.score[1];
  $('#kda').textContent = `⚔ ${P.k}/${P.d}/${P.a}`;
  $('#goldV').textContent = '🪙 ' + Math.floor(P.gold);
  // serang otomatis dan pengingat HP kritis
  $('#bAtk').classList.toggle('autoOn', !!(P.autoAtk && S.autoAtk && !P.dead));
  const low = S.lowHpAlert && !P.dead && P.hp < P.maxHp * 0.2;
  $('#lowhp').classList.toggle('on', low);
  $('#bReg').classList.toggle('glow', low && P.regenCd <= 0);
  if (low && P.regenCd <= 0 && now - toastT > 20000) { toastT = now; toast('HP kritis: tekan Regen' + (isTouch() ? '' : ` (${keyLabel(S.keys.regen)})`)); }
  document.querySelectorAll('#top img').forEach(im => { const h = G.heroes.find(x => x.id == im.dataset.id); im.classList.toggle('dead', !!(h && h.dead)); });
  const qb = $('#qb');
  const np = nextPurchase(P);
  if (np) { qb.classList.add('on'); qb.style.backgroundImage = `url(${icon(ITEMS[np].ic)})`; qb.firstElementChild.textContent = priceOf(P, np); qb.title = ITEMS[np].n; } else qb.classList.remove('on');
  $('#inv').innerHTML = P.items.map(k => `<i style="background-image:url(${icon(ITEMS[k].ic, 64)})"></i>`).join('');
  const bf = []; if (P.buffs.ungu > G.t) bf.push(`<span style="color:#c57bff">◆ Ungu ${Math.ceil(P.buffs.ungu - G.t)}</span>`); if (P.buffs.merah > G.t) bf.push(`<span style="color:#ff6a3d">◆ Merah ${Math.ceil(P.buffs.merah - G.t)}</span>`); if (G.t > SUPER_MINION_AT - 15 && G.t < SUPER_MINION_AT + 5) bf.push('<span style="color:#ffd34a">Minion super datang</span>');
  $('#buffs').innerHTML = bf.join('');
  // mati
  const dd = $('#dead');
  if (P.dead) { dd.classList.add('on'); $('#deadT').textContent = 'Bangkit dalam ' + Math.ceil(P.respawnAt - G.t); if (P.saveAsk && !H.quizOpen) { P.saveAsk = false; openSaveQuiz(); } document.getElementById('cv').style.filter = 'grayscale(.85) brightness(.8)'; }
  else { dd.classList.remove('on'); document.getElementById('cv').style.filter = ''; }
  const of = G.offer && G.offer.until > G.t && !P.dead ? G.offer : null, ch = $('#qchip');
  if (of) { ch.classList.add('on'); ch.innerHTML = `🎁 ${OFFER[of.kind].n} <small>${Math.ceil(of.until - G.t)}</small>`; } else ch.classList.remove('on');
  if (now - mmT > 100) { mmT = now; drawMinimap(); }
  if (H.shopOpen) renderShop();
}
function onEvent(ev) {
  const P = G.player;
  if (ev.type === 'kill') {
    if (S.vibrate && navigator.vibrate && (ev.victim === P || ev.killer === P)) try { navigator.vibrate(ev.victim === P ? 120 : 40); } catch (e) {}
    const ally = ev.team === 0, killerName = ev.killer ? ev.killer.name : 'Turret';
    const f = document.createElement('div'); f.className = 'f';
    f.innerHTML = `${ev.killer ? `<img src="${portraitOf(ev.killer)}" style="border-color:${ally ? '#3aa0ff' : '#ff3b47'}">` : '🗼'}<span style="color:${ally ? '#8fd0ff' : '#ff9aa0'}">⚔</span><img src="${portraitOf(ev.victim)}" style="border-color:${ally ? '#ff3b47' : '#3aa0ff'}">`;
    $('#feed').prepend(f); while ($('#feed').children.length > 4) $('#feed').lastChild.remove(); setTimeout(() => f.remove(), 6000);
    const kb = $('#kb'); kb.className = ally ? 'ally' : '';
    $('#kbT').textContent = ev.title || ''; $('#kbT').style.display = ev.title ? '' : 'none';
    $('#kbA').src = ev.killer ? portraitOf(ev.killer) : ''; $('#kbA').style.visibility = ev.killer ? '' : 'hidden'; $('#kbA').style.borderColor = ally ? '#3aa0ff' : '#ff3b47';
    $('#kbV').src = portraitOf(ev.victim); $('#kbV').style.borderColor = ally ? '#ff3b47' : '#3aa0ff';
    $('#kbM').textContent = `${killerName} mengalahkan ${ev.victim.name}`;
    void kb.offsetWidth; kb.classList.add('on'); clearTimeout(kbTimer); kbTimer = setTimeout(() => kb.classList.remove('on'), 2400);
  } else if (ev.type === 'obj' || ev.type === 'tower') {
    const f = document.createElement('div'); f.className = 'f'; const ally = ev.team === 0;
    f.innerHTML = `<span style="color:${ally ? '#8fd0ff' : '#ff9aa0'}">${ev.type === 'tower' ? (ally ? 'Tower musuh hancur' : 'Tower kita hancur') : (ally ? 'Tim kita' : 'Musuh') + ' mengalahkan ' + ev.what}</span>`;
    $('#feed').prepend(f); setTimeout(() => f.remove(), 6000);
  }
}

// ---------- toko ----------
export function openShop() { H.shopOpen = true; $('#shop').classList.add('on'); renderShop(); SFX('click'); }
export function closeShop() { H.shopOpen = false; $('#shop').classList.remove('on'); }
let shopTab = 'rek', sellSel = -1;
const WHY = { gold: 'Gold belum cukup', full: 'Slot penuh: jual item atau buka slot dengan soal (🔒)', boot: 'Hanya boleh satu sepatu', none: '' };
function renderShop() {
  const P = G.player; $('#shopGold').textContent = '🪙 ' + Math.floor(P.gold);
  const tabs = ITEM_CATS.map(([k, n]) => `<button data-tab="${k}" class="${k === shopTab ? 'on' : ''}">${n}</button>`).join('');
  if ($('#shopTabs').dataset.h !== tabs) { $('#shopTabs').innerHTML = tabs; $('#shopTabs').dataset.h = tabs; $('#shopTabs').querySelectorAll('button').forEach(b => b.onclick = () => { shopTab = b.dataset.tab; SFX('click'); renderShop(); }); }
  const slots = P.slots || 6;
  const inv = Array.from({ length: 10 }, (_, i) => { const k = P.items[i]; if (i >= slots) return i === slots ? `<button class="sl lock" id="slotLock" title="Jawab ${G.D.slotQ || 2} soal untuk membuka slot">🔒<small>${P.slotProg || 0}/${G.D.slotQ || 2}</small></button>` : '<i class="sl lock2">🔒</i>'; return k ? `<button class="sl ${i === sellSel ? 'sel' : ''}" data-i="${i}" title="${ITEMS[k].n}"><img src="${icon(ITEMS[k].ic, 64)}"></button>` : '<i class="sl"></i>'; }).join('')
    + (sellSel >= 0 && P.items[sellSel] ? `<button class="sell" id="sellBtn">Jual ${ITEMS[P.items[sellSel]].n} +${Math.round(ITEMS[P.items[sellSel]].cost * 0.6)}</button>` : '');
  if ($('#shopInv').dataset.h !== inv) {
    $('#shopInv').innerHTML = inv; $('#shopInv').dataset.h = inv;
    $('#shopInv').querySelectorAll('.sl[data-i]').forEach(b => b.onclick = () => { sellSel = sellSel === +b.dataset.i ? -1 : +b.dataset.i; renderShop(); });
    const lk = $('#slotLock'); if (lk) lk.onclick = () => openSlotQuiz();
    const sb = $('#sellBtn'); if (sb) sb.onclick = () => { sellItem(P, sellSel); sellSel = -1; renderShop(); updateHud(true); };
  }
  const build = HEROES[P.hid].build, next = nextBuild(P);
  let keys = shopTab === 'rek' ? build : ITEM_ORDER.filter(k => ITEMS[k].cat === shopTab);
  const comps = shopTab === 'rek' ? [] : Object.keys(ITEMS).filter(k => ITEMS[k].comp && ITEMS[k].cat === shopTab);
  const card = k => {
    const I = ITEMS[k], own = !I.comp && P.items.includes(k), st = canBuy(P, k), pr = priceOf(P, k);
    const rec = I.from ? `<div class="rc">${I.from.map(c => `<button class="ch ${P.items.includes(c) ? 'have' : ''}" data-c="${c}" title="${ITEMS[c].n}: ${itemDesc(ITEMS[c])}"><img src="${icon(ITEMS[c].ic, 48)}"><span>${ITEMS[c].cost}</span></button>`).join('')}<em>+${I.fee}</em></div>` : '';
    return `<div class="it ${own ? 'own' : st !== 'ok' ? 'poor' : ''} ${k === next && shopTab === 'rek' ? 'nx' : ''} ${I.comp ? 'cp' : ''}" data-k="${k}"><img src="${icon(I.ic, 96)}"><div><b>${I.n}</b><small>${itemDesc(I)}</small>${rec}<span class="pr">${own ? 'Dimiliki' : '🪙 ' + pr + (pr < I.cost ? ` <s>${I.cost}</s>` : '')}</span></div></div>`;
  };
  const html = keys.map(card).join('') + (comps.length ? `<h5 class="sh-h">Komponen</h5>` + comps.map(card).join('') : '')
    + (shopTab === 'rek' ? '<p class="sh-note">Urutan rekomendasi untuk hero ini. Ketuk ikon komponen untuk membelinya satu per satu.</p>' : '');
  const L = $('#shopList'); if (L.dataset.h !== html) {
    L.innerHTML = html; L.dataset.h = html;
    const tryBuy = k => { const r = canBuy(P, k); if (r === 'ok') { buyItem(P, k); renderShop(); updateHud(true); } else { toast(WHY[r] || 'Tidak bisa dibeli'); SFX('cancel'); } };
    L.querySelectorAll('.it').forEach(el => el.onclick = () => { const k = el.dataset.k; if (!ITEMS[k].comp && P.items.includes(k)) return; tryBuy(k); });
    L.querySelectorAll('.ch').forEach(el => el.onclick = e => { e.stopPropagation(); tryBuy(el.dataset.c); });
  }
}

// ---------- soal (selingan belajar) ----------
// Saat mati: soal boleh berkali-kali (benar = bangkit 3 dtk lebih cepat), atau baca materi (2 dtk lebih cepat).
export function openQuiz() {
  const P = G.player; if (!P.dead || H.quizOpen) return;
  askQuestion('dead', ok => { if (ok && P.dead) P.respawnAt = Math.max(G.t + 0.5, P.respawnAt - 3); return ok ? 'Bangkit 3 detik lebih cepat. Mau jawab lagi?' : ''; });
}
// Kartu materi dari bank soal: pertanyaan, jawaban yang tepat, dan alasannya.
export function openMateri() {
  const P = G.player; if (!P.dead || H.quizOpen) return;
  const all = QB[G.D.q || 3] || Object.values(QB).flat(), Q = all[Math.floor(Math.random() * all.length)];
  H.quizOpen = true; $('#quiz').classList.add('on');
  $('#qbox').innerHTML = `<span class="qcat">MATERI · ${Q.c}</span><div class="qq">${Q.q}</div><div class="mat"><b>Jawaban yang tepat</b><p>${Q.o[0]}</p><b>Kenapa</b><p>${Q.e}</p></div><div style="display:flex;gap:8px;justify-content:center"><button class="play" id="matNext" style="font-size:15px;padding:10px 22px">Materi lain</button><button class="play sm" id="matOk" style="font-size:15px;padding:10px 22px">Tutup</button></div><small class="hm-note">Membaca tidak mengubah waktu bangkit. Bangkit dalam <b id="matT"></b> dtk.</small>`;
  const tick = setInterval(() => { const e = $('#matT'); if (!e || !P.dead) { clearInterval(tick); if (H.quizOpen && !P.dead) closeQuiz(); return; } e.textContent = Math.max(0, Math.ceil(P.respawnAt - G.t)); }, 250);
  $('#matOk').onclick = () => { clearInterval(tick); closeQuiz(); };
  $('#matNext').onclick = () => { clearInterval(tick); H.quizOpen = false; openMateri(); };
}
// Soal Penyelamat: 5 detik, benar = bangkit di tempat dengan 50% HP dan kebal 2 detik.
function openSaveQuiz() {
  const P = G.player; if (!P.dead || G.over) return;
  askQuestion('save', ok => { if (ok && P.dead) { reviveHere(P); setTimeout(() => { if (H.quizOpen) closeQuiz(); }, 900); return 'Kamu bangkit di tempat!'; } return 'Tidak apa-apa, coba lagi di layar bangkit.'; }, 5);
}
const qkGold = () => Math.round(120 + 25 * G.t / 60);
// Tawaran soal bonus (small win): tower musuh hancur, Kura/Lord diambil tim, Peti Soal di sungai.
const OFFER = {
  tower: { n: 'Soal bonus tower', give: P => { const g = Math.round(60 + 20 * G.t / 60); giveGold(P, g, true); return `+${g} Gold!`; } },
  obj: { n: 'Soal Semangat', give: P => { P.buffs.semangat = G.t + 60; recalc(P); return 'Semangat: serangan dan magic +15% selama 60 detik!'; } },
  chest: { n: 'Peti Soal', give: P => { const g = Math.round(80 + 15 * G.t / 60), x = Math.round(xpNeed(P.lv) * 0.3); giveGold(P, g, true); giveXp(P, x); P.hp = Math.min(P.maxHp, P.hp + P.maxHp * 0.3); return `+${g} Gold, +${x} EXP, pulih 30% HP!`; } },
};
function openOffer() {
  const P = G.player, of = G.offer; if (!of || of.until < G.t || H.quizOpen || P.dead) return;
  G.offer = null; askQuestion('bonus', ok => ok ? OFFER[of.kind].give(P) : 'Lain kali pasti bisa.');
}
export function openQuickQuiz() {
  const P = G.player; if (!P || G.over || H.quizOpen || !S.quickQuiz) return;
  flashKey('quiz');
  if (P.dead) { openQuiz(); return; }
  if (G.offer && G.offer.until > G.t) { openOffer(); return; }
  const left = Math.ceil((P.qkCd || 0) - G.t); if (left > 0) { toast(`Soal Kilat siap dalam ${left} detik`); return; }
  H.quizOpen = true; $('#quiz').classList.add('on'); SFX('click');
  const xp = Math.round(xpNeed(P.lv) * 0.6);
  $('#qbox').innerHTML = `<span class="qcat">SOAL KILAT</span><div class="qq">Pilih hadiah dulu. Jawab benar untuk langsung mendapatkannya.</div>
    <div class="qk"><button data-r="gold"><b>🪙 +${qkGold()}</b><small>Gold</small></button><button data-r="xp"><b>⭐ +${xp}</b><small>EXP (60% level)</small></button><button data-r="cd"><b>⚡ Reset</b><small>Cooldown semua skill</small></button><button data-r="disc"><b>🏷️ −20%</b><small>Diskon 1 item</small></button></div><button class="qk-x" id="qkX">Batal</button>`;
  $('#qkX').onclick = closeQuiz;
  $('#qbox').querySelectorAll('[data-r]').forEach(b => b.onclick = () => {
    const r = b.dataset.r;
    askQuestion('kilat', ok => {
      P.qkFull = (ok ? 45 : 75) * (G.D.qcd || 1); P.qkCd = G.t + P.qkFull;
      if (!ok) return 'Tidak apa-apa. Soal Kilat siap lagi dalam 75 detik.';
      if (r === 'gold') { const g = qkGold(); giveGold(P, g, true); return `+${g} Gold!`; }
      if (r === 'cd') { P.cd = P.cd.map(() => 0); return 'Semua skill siap dipakai!'; }
      if (r === 'disc') { P.disc = true; return 'Item berikutnya diskon 20%.'; }
      giveXp(P, xp); return `+${xp} EXP!`;
    });
  });
}
// Buka slot item 7-10: 2 soal benar = 1 slot.
function openSlotQuiz() {
  const P = G.player; if (H.quizOpen || (P.slots || 6) >= 10) return;
  askQuestion('slot', ok => {
    if (!ok) return 'Coba lagi kapan saja.';
    P.slotProg = (P.slotProg || 0) + 1;
    if (P.slotProg >= (G.D.slotQ || 2)) { P.slotProg = 0; P.slots = (P.slots || 6) + 1; return `Slot item ke-${P.slots} terbuka!`; }
    return 'Satu soal lagi untuk membuka slot baru.';
  });
}
function closeQuiz() { clearTimeout(qTimer); $('#quiz').classList.remove('on'); H.quizOpen = false; }
let qTimer = null;
function askQuestion(kind, onAnswer, limit) {
  H.quizOpen = true; $('#quiz').classList.add('on'); clearTimeout(qTimer);
  const Q = pickQuiz(G.D.q || 3), opts = Q.o.map((o, i) => ({ o, ok: i === 0 })).sort(() => Math.random() - 0.5);
  const box = $('#qbox');
  const TAG = { kilat: 'SOAL KILAT', save: 'SOAL PENYELAMAT · 5 DETIK', slot: 'BUKA SLOT ITEM', bonus: 'SOAL BONUS' };
  box.innerHTML = `<span class="qcat">${Q.c}</span>${TAG[kind] ? ` <span class="qcat qk2">${TAG[kind]}</span>` : ''}<div class="qq">${Q.q}</div>${limit ? `<div class="qtime"><i style="animation-duration:${limit}s"></i></div>` : ''}${opts.map((o, i) => `<button class="opt" data-i="${i}">${o.o}</button>`).join('')}<div id="qfb"></div>`;
  let done = false;
  const finish = (ok, i) => {
    if (done) return; done = true; clearTimeout(qTimer);
    box.querySelectorAll('.opt').forEach((x, k) => { x.disabled = true; if (opts[k].ok) x.classList.add('ok'); });
    if (i >= 0 && !ok) box.querySelectorAll('.opt')[i].classList.add('no');
    if (ok) { G.quizOk = (G.quizOk || 0) + 1; noteCorrect(); }
    const msg = onAnswer(ok);
    SFX(ok ? 'levelup' : 'click');
    $('#qfb').innerHTML = `<div class="fb">${ok ? '✅ Benar!' : i < 0 ? '⏱ Waktu habis.' : '❌ Belum tepat.'} ${msg} ${Q.e}</div><button class="play" style="font-size:16px;padding:10px 30px" id="qClose">LANJUT</button>`;
    $('#qClose').onclick = closeQuiz;
  };
  if (limit) qTimer = setTimeout(() => finish(false, -1), limit * 1000);
  box.querySelectorAll('.opt').forEach(b => b.onclick = () => finish(opts[+b.dataset.i].ok, +b.dataset.i));
}

// ---------- menu ----------
export function show(id) { document.querySelectorAll('.scr').forEach(s => s.classList.toggle('on', s.id === id)); }
export function showLoading(done) {
  show('load');
  const card = h => `<div class="lc"><img src="${portraitOf(h)}">${h.variant === 3 ? skinBadge('premium') : ''}<b>${h.name}</b><small>${HEROES[h.hid].n}</small></div>`;
  $('#ldB').innerHTML = G.heroes.filter(h => h.team === 0).map(card).join('');
  $('#ldR').innerHTML = G.heroes.filter(h => h.team === 1).map(card).join('');
  $('#ldTip').textContent = TIPS[(Math.random() * TIPS.length) | 0];
  let p = 0; const bar = $('#ldP'); const iv = setInterval(() => { p += 4 + Math.random() * 6; bar.style.width = Math.min(100, p) + '%'; if (p >= 100) { clearInterval(iv); done(); } }, 60);
}
