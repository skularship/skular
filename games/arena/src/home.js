// Home ala ML (tata letak dari referensi/Interface Home Screen.jpeg, isi dan gambar orisinal):
// profil kiri atas, Emas + Diamond kanan atas, menu kiri, hero 3D di tengah, riwayat battle kanan,
// bar bawah (Persiapan, Hero, Koleksi, Inventori) + Mode + MAIN. Juga layar hasil dengan rincian hadiah.
import { G } from './game.js';
import { W } from './world.js';
import { HEROES, EMBLEMS, HERO_IDS, SPELLS, SPELL_OF, EMBLEM_OF, ITEMS, itemDesc, ARENA_EVENT } from './config.js';
import { icon } from './icons.js';
import { pickQuiz } from './quiz.js';
import { PORT, H, show, openSettings } from './hud.js';
import { S, setSetting } from './settings.js';
import { renderShop, renderEvent, renderKoleksi, setShopTab } from './shopui.js';
import { effectOn, emblemLv, loginState, passXpFromMatch, ownsHero, equippedSkin, equippedSkinId, equipSkin, SKINS, ownsSkin, skinBadge, eventOn, eventDaysLeft } from './economy.js';
import { MODES, matchSetup, rankInfo, applyRanked, quests, questReady, claimQuest, afterMatch, arcadeToday, customCfg, CUSTOM_OPTS, MASTERY_T, MASTERY, masteryLv } from './modes.js';
import { PR, saveProfile, DIFF, expNeed, learnStreak, noteCorrect, rating, awardMatch, STREAK_DAYS, DAILY_KOIN_CAP } from './profile.js';
import { setShowHero, dragShow, setShowFrame } from './showcase.js';
import { SFX } from './audio.js';
import { celebrate } from './reward.js';
import { rankEmblem, modeArt, diffMeter } from './visual.js';
import { skillTags } from './skills.js';

const $ = s => document.querySelector(s);
const fmtN = n => Math.round(n).toLocaleString('id-ID');
const fmtT = t => `${String(Math.floor(t / 60)).padStart(2, '0')}:${String(Math.floor(t % 60)).padStart(2, '0')}`;
const HIDS = HERO_IDS;
const ROLE = { FIGHTER: 'Petarung', MAGE: 'Penyihir', MARKSMAN: 'Penembak', ASSASSIN: 'Pembunuh', TANK: 'Tank', SUPPORT: 'Pendukung' };
const tierInfo = (D, i, lock) => lock ? `Selesaikan Tantangan ${DIFF[i - 1].n} untuk membuka.` : D.ch ? `Bertahan ${Math.floor(D.ch.survive / 60)} menit, hancurkan ${D.ch.towers} tower, mati maks ${D.ch.die}x. Musuh mulai level ${D.startLv}, damage x${D.edmg}, HP x${D.ehp}, ekonomi x${D.eco}.` : i <= 2 ? 'Bot lambat dan sering meleset. Cocok untuk belajar.' : `Bot bereaksi ${D.react}s, ekonomi musuh x${D.eco}${D.edmg > 1 ? `, damage x${D.edmg}` : ''}. Slot item: ${D.slotQ} soal per slot.`;
export const DIFF_INFO = [null,
  { d: 'Bot lambat bereaksi dan sering meleset, cepat mundur. Musuh berkembang 0,7x dan bangkit lebih lama; rekan bot sedikit lebih kuat.', soal: 'Sangat mudah' },
  { d: 'Bot agak lambat dan kadang meleset. Musuh berkembang 0,85x.', soal: 'Mudah' },
  { d: 'Lawan seimbang.', soal: 'Sedang' },
  { d: 'Bot cepat bereaksi, membidik arah gerakmu, lebih berani bertarung. Musuh berkembang 1,25x.', soal: 'Sulit' },
  { d: 'Reaksi kilat, bidikan hampir selalu kena, mulai level 2, berkembang 1,6x, bangkit lebih cepat.', soal: 'Sangat sulit' },
];

// ---------- ikon SVG kecil (orisinal) ----------
const SV = (p, vb = '0 0 24 24') => `<svg viewBox="${vb}" aria-hidden="true">${p}</svg>`;
export const IC = {
  koin: SV('<circle cx="12" cy="12" r="10" fill="#f7c23a" stroke="#a86b00" stroke-width="1.6"/><circle cx="12" cy="12" r="6.2" fill="none" stroke="#fff3b0" stroke-width="1.4"/><path d="M12 8v8M9.6 10.2h4.8" stroke="#a86b00" stroke-width="1.6" stroke-linecap="round"/>'),
  ber: SV('<polygon points="3,12 9,5 12,12" fill="#56a5b2"/><polygon points="9,5 16,5 12,12" fill="#d8ebef"/><polygon points="12,12 16,5 20,12" fill="#fff"/><polygon points="16,5 23,5 20,12" fill="#d8ebef"/><polygon points="23,5 29,12 20,12" fill="#277c93"/><polygon points="3,12 12,12 16,29" fill="#277c93"/><polygon points="12,12 20,12 16,29" fill="#56a5b2"/><polygon points="20,12 29,12 16,29" fill="#1c5f73"/><polygon points="3,12 9,5 23,5 29,12 16,29" fill="none" stroke="#1c5f73" stroke-width="1.1" stroke-linejoin="round"/>', '0 0 32 32'),
  toko: SV('<path d="M4 8h16l-1.4 12H5.4z" fill="#ffd76a" stroke="#7a4b00" stroke-width="1.3"/><path d="M8.5 8V6a3.5 3.5 0 017 0v2" fill="none" stroke="#fff" stroke-width="1.6"/>'),
  misi: SV('<path d="M3 5c3-1.5 6-1.5 9 0v15c-3-1.5-6-1.5-9 0z" fill="#7fe0c4"/><path d="M21 5c-3-1.5-6-1.5-9 0v15c3-1.5 6-1.5 9 0z" fill="#4fbf9f"/><path d="M12 5v15" stroke="#1d5c4b" stroke-width="1.2"/>'),
  event: SV('<path d="M12 2l2.9 6.3 6.9.7-5.2 4.6 1.5 6.8L12 17l-6.1 3.4 1.5-6.8L2.2 9l6.9-.7z" fill="#ff9ad0" stroke="#a3326e" stroke-width="1.1"/>'),
  stat: SV('<path d="M4 20V11M10 20V5M16 20v-7M22 20H2" stroke="#cfe0ff" stroke-width="2.4" stroke-linecap="round"/>'),
  gear: SV('<path d="M12 8.5a3.5 3.5 0 100 7 3.5 3.5 0 000-7zm8.2 5.1l1.8 1.4-2 3.4-2.1-.8a7.6 7.6 0 01-2 1.2L15.6 21h-4l-.3-2.2a7.6 7.6 0 01-2-1.2l-2.1.8-2-3.4 1.8-1.4a7 7 0 010-2.2L5.2 10l2-3.4 2.1.8a7.6 7.6 0 012-1.2L11.6 4h4l.3 2.2a7.6 7.6 0 012 1.2l2.1-.8 2 3.4-1.8 1.4a7 7 0 010 2.2z" fill="#cfe0ff" transform="translate(-1.6 -.5)"/>'),
  prep: SV('<path d="M5 19L19 5M14 5h5v5M5 14v5h5" stroke="#9fd0ff" stroke-width="2.2" fill="none" stroke-linecap="round"/>'),
  hero: SV('<path d="M12 2l7 3v6c0 5-3.2 8.6-7 11-3.8-2.4-7-6-7-11V5z" fill="#9fb8ff"/><path d="M8 11h8M12 7v9" stroke="#26306a" stroke-width="1.8"/>'),
  kol: SV('<path d="M12 3l3 5 6 1-4.5 4.2L18 20l-6-3.2L6 20l1.5-6.8L3 9l6-1z" fill="none" stroke="#ffd0f0" stroke-width="1.8"/>'),
  inv: SV('<rect x="4" y="7" width="16" height="13" rx="2" fill="#a8b8e8"/><path d="M8 7V5h8v2M4 12h16" stroke="#323d6e" stroke-width="1.6" fill="none"/>'),
  mode: SV('<path d="M4 18l4-10 4 6 3-4 5 8z" fill="#ffd76a" stroke="#7a4b00" stroke-width="1.2"/>'),
  pen: SV('<path d="M4 20l1-4L16 5l3 3L8 19z" fill="#cfe0ff"/>'),
};

let onPlay = null, panel = null, toastT;
export function hToast(msg) { const t = $('#htoast'); t.textContent = msg; t.classList.add('on'); clearTimeout(toastT); toastT = setTimeout(() => t.classList.remove('on'), 2600); }

export function buildHome(play) {
  onPlay = play;
  $('#lobby').innerHTML = `
  <div class="hm-fx" aria-hidden="true"><i></i><i></i><i></i>${'<b></b>'.repeat(14)}</div>
  <div class="hm-top">
    <button class="hm-prof" id="hmProf"><img id="hmAv" alt=""><div><b><span id="hmName"></span> ${IC.pen}</b><div class="hm-lv"><span>Lv <i id="hmLv"></i></span><u><i id="hmExp"></i></u></div><div class="hm-rank" id="hmRank"></div></div></button>
    <div class="hm-cur">
      <div class="chip">${IC.koin}<b id="hmKoin"></b></div>
      <div class="chip">${IC.ber}<b id="hmBer"></b><button id="hmBerPlus" title="Isi Diamond">+</button></div>
      <button class="hm-ic" data-p="stat" title="Statistik">${IC.stat}</button>
      <button class="hm-ic" id="lobSet" title="Pengaturan">${IC.gear}</button>
    </div>
  </div>
  <nav class="hm-left">
    <button data-p="toko">${IC.toko}<span>Toko</span></button>
    <button data-p="misi">${IC.misi}<span>Misi</span><em id="hmStreak"></em></button>
    <button data-p="event">${IC.event}<span>Event</span></button>
  </nav>
  <div class="hm-drag" id="hmDrag"></div>
  <div class="hm-hero"><div class="hm-tags"><small id="hmRole"></small><small class="mst" id="hmMast"></small></div><b id="hmHeroN"></b><span id="hmHeroT"></span>
    <div class="hm-pick">${HIDS.map(h => `<button data-hero="${h}"><img alt=""></button>`).join('')}</div></div>
  <aside class="hm-side"><div class="hm-today" id="hmToday"></div><div class="hm-hist"><h3>Riwayat Battle</h3><div id="hmHist"></div></div></aside>
  <div class="hm-bot">
    <div class="hm-tabs">
      <button data-p="persiapan">${IC.prep}<span>Persiapan</span></button>
      <button data-p="hero">${IC.hero}<span>Hero</span></button>
      <button data-p="koleksi">${IC.kol}<span>Koleksi</span></button>
      <button data-p="inventori">${IC.inv}<span>Inventori</span></button>
    </div>
    <button class="hm-mode" data-p="mode">${IC.mode}<b>Mode</b><small id="hmDiff"></small></button>
    <button class="hm-play" id="playBtn"><i class="shine"></i><b>MAIN</b><small>Klasik 5v5 · lawan bot</small></button>
  </div>
  <div class="ov hm-ov" id="hmPanel"><div class="box hm-box"><div class="hd"><h2 id="hmPT"></h2><button class="x" id="hmPX">✕</button></div><div id="hmPB"></div></div></div>
  <div class="ov prep" id="prepRoom"></div>
  <div id="htoast"></div>`;
  $('#lobby').addEventListener('click', e => {
    const b = e.target.closest('button'); if (!b) return;
    if (b.dataset.p) { SFX('click'); openPanel(b.dataset.p); }
    else if (b.dataset.hero) { SFX('click'); pickHero(b.dataset.hero); }
  });
  $('#hmProf').onclick = () => { SFX('click'); openPanel('nama'); };
  $('#hmBerPlus').onclick = () => { SFX('click'); setShopTab('berlian'); openPanel('toko'); };
  $('#lobSet').onclick = () => openSettings();
  $('#hmPX').onclick = closePanel;
  $('#hmPanel').addEventListener('click', e => { if (e.target.id === 'hmPanel') closePanel(); });
  $('#playBtn').onclick = () => { SFX('click'); openPrep(); };
  $('#hmToday').addEventListener('click', e => { const r = e.target.closest('[data-go]'); if (r) { SFX('click'); openPanel(r.dataset.go); } });
  // geser di tengah untuk memutar hero
  const D = $('#hmDrag'); let lx = null;
  D.addEventListener('pointerdown', e => { lx = e.clientX; try { D.setPointerCapture(e.pointerId); } catch (_) {} });
  D.addEventListener('pointermove', e => { if (lx === null) return; dragShow(e.clientX - lx); lx = e.clientX; });
  const up = () => { lx = null; }; D.addEventListener('pointerup', up); D.addEventListener('pointercancel', up);
  refreshHome();
}
// ---------- Ruang Persiapan (v0.13): hero 3D di panggung kiri, kartu hero besar di kanan, tab Emblem/Spell/Item ----------
let prepTab = 'hero', prevH = null;
function openPrep() { prevH = PR.hero; prepTab = 'hero'; setShowFrame('prep'); $('#prepRoom').classList.add('on'); $('#lobby').classList.add('prep-on'); renderPrep(); }
function closePrep() { prevH = null; setShowFrame('home'); $('#prepRoom').classList.remove('on'); $('#lobby').classList.remove('prep-on'); refreshHome(); }
function renderPrep() {
  const R = $('#prepRoom'), h = prevH || PR.hero, X = HEROES[h], own = ownsHero(h), ms = matchSetup(PR.mode || 'klasik', S.diff), md = MODES.find(m => m.id === (PR.mode || 'klasik'));
  const emA = PR.emblem || EMBLEM_OF[X.role] || 'pejuang', spA = PR.spell || SPELL_OF(X.role, X.lane), sv = own ? equippedSkin(h).v : 0;
  setShowHero(h, sv);
  const skTier = ['biasa', 'elit', 'spesial', 'premium'];
  const grid = HIDS.map(k => { const o = ownsHero(k), v = o ? equippedSkin(k).v : 0; return `<button class="pr-h ${k === h ? 'on' : ''} ${o ? '' : 'lock'}" data-h="${k}" style="--hc:${HEROES[k].col || '#3a5a9a'}"><img src="${PORT[k + v]}" alt="">${v ? skinBadge(skTier[v]) : ''}<span><b>${HEROES[k].n}</b><small>${ROLE[HEROES[k].role] || HEROES[k].role}</small></span></button>`; }).join('');
  const tabs = [['hero', 'Hero'], ['em', 'Emblem'], ['sp', 'Spell'], ['it', 'Item']].map(([k, n]) => `<button class="pr-t ${prepTab === k ? 'on' : ''}" data-t="${k}">${n}</button>`).join('');
  let body = '';
  if (prepTab === 'hero') body = `<div class="pr-grid">${grid}</div>`;
  else if (prepTab === 'em') body = `<div class="pr-opts">${['', ...Object.keys(EMBLEMS)].map(k => { const E = EMBLEMS[k || emA]; return `<button class="pr-o ${(PR.emblem || '') === k ? 'on' : ''}" data-em="${k}"><img src="${icon(E.ic, 64)}"><b>${k ? E.n : 'Otomatis'}</b><small>${k ? 'Lv ' + emblemLv(k) : E.n}</small></button>`; }).join('')}</div><p class="pr-d">${EMBLEMS[emA].d}</p>`;
  else if (prepTab === 'sp') body = `<div class="pr-opts pr-sp">${['', ...Object.keys(SPELLS)].map(k => { const P2 = SPELLS[k || spA]; return `<button class="pr-o ${(PR.spell || '') === k ? 'on' : ''}" data-sp="${k}"><img src="${icon(P2.ic, 64)}"><b>${k ? P2.n : 'Otomatis'}</b><small>${k ? P2.cd + ' dtk' : P2.n}</small></button>`; }).join('')}</div><p class="pr-d">${SPELLS[spA].n} (jeda ${SPELLS[spA].cd} dtk): ${SPELLS[spA].d}</p>`;
  else body = `<div class="pr-items">${X.build.map((k, i) => { const I = ITEMS[k]; return `<div class="pr-i" title="${I.n}: ${itemDesc(I)}"><i>${i + 1}</i><img src="${icon(I.ic, 64)}"><b>${I.n}</b><small>${I.cost}</small></div>`; }).join('')}</div><p class="pr-d">Urutan rekomendasi ${X.n}; dipakai tab Rekomendasi toko dan Auto beli.</p>`;
  const skins = own ? [{ id: '', v: 0, tier: 'biasa' }, ...SKINS.filter(k => k.hero === h)].filter(k => !k.id || ownsSkin(k.id)) : [];
  R.innerHTML = `<div class="pr-top"><button class="pr-back" id="prBack">‹ Kembali</button><h2>Ruang Persiapan</h2><button class="pr-mode" id="prMode">${modeArt(md ? md.id : 'klasik')}<b>${md ? md.n : 'Klasik'}</b><small>${DIFF[ms.diff].n}</small></button></div>
  <div class="pr-body">
    <div class="pr-stage"><div class="pr-nm"><small>${ROLE[X.role] || X.role} · lane ${X.lane}</small><b>${X.n}</b><span>${X.t}</span>${sv ? skinBadge(skTier[sv], 1) : ''}</div>
      <div class="pr-foot">${skins.length > 1 ? `<div class="pr-skins">${skins.map(k => `<button class="pr-skin ${sv === k.v ? 'on' : ''}" data-skin="${k.id}" title="${k.n || X.n + ' · Biasa'}"><img src="${PORT[h + k.v]}" alt="">${skinBadge(k.tier)}</button>`).join('')}</div>` : ''}
        <div class="pr-sk">${X.sk.map((k, i) => `<span title="${k.n}: ${(k.d || '').replace(/"/g, "'")}"><img src="${icon(k.ic || 'orb', 48)}"><em>${k.ult ? 'U' : i + 1}</em></span>`).join('')}<span class="pr-sum" title="Emblem"><img src="${icon(EMBLEMS[emA].ic, 48)}"></span><span class="pr-sum" title="Spell"><img src="${icon(SPELLS[spA].ic, 48)}"></span></div></div></div>
    <div class="pr-side"><div class="pr-tabs">${tabs}</div><div class="pr-pane">${body}</div>
      ${own ? `<button class="pr-go" id="prGo"><i class="shine"></i><b>MULAI BATTLE</b><small>${ms.rules && ms.rules.randomHero ? 'Hero acak di mode ini' : X.n + ' · ' + (md ? md.n : 'Klasik')}</small></button>` : `<button class="pr-go buy" id="prBuy"><b>BELI ${X.n.toUpperCase()}</b><small>Buka di Toko</small></button>`}</div></div>`;
  R.querySelectorAll('.pr-h').forEach(b => b.onclick = () => { SFX('click'); const k = b.dataset.h; prevH = k; if (ownsHero(k)) { PR.hero = k; saveProfile(); } renderPrep(); });
  R.querySelectorAll('.pr-skin').forEach(b => b.onclick = () => { SFX('click'); equipSkin(h, b.dataset.skin || null); renderPrep(); });
  R.querySelectorAll('.pr-t').forEach(b => b.onclick = () => { SFX('click'); prepTab = b.dataset.t; renderPrep(); });
  R.querySelectorAll('[data-em]').forEach(b => b.onclick = () => { SFX('click'); PR.emblem = b.dataset.em || null; saveProfile(); renderPrep(); });
  R.querySelectorAll('[data-sp]').forEach(b => b.onclick = () => { SFX('click'); PR.spell = b.dataset.sp || null; saveProfile(); renderPrep(); });
  $('#prBack').onclick = () => { SFX('click'); closePrep(); };
  $('#prMode').onclick = () => { SFX('click'); closePrep(); openPanel('mode'); };
  if ($('#prBuy')) $('#prBuy').onclick = () => { SFX('click'); closePrep(); pickHero(h); };
  if ($('#prGo')) $('#prGo').onclick = () => { closePrep(); onPlay(PR.hero); };
  const on = R.querySelector('.pr-h.on'); if (on && prepTab === 'hero') on.scrollIntoView({ block: 'nearest', inline: 'nearest' });
}
function pickHero(h) { if (!ownsHero(h)) { hToast(`${HEROES[h].n} belum dimiliki. Buka Toko untuk membeli.`); setShopTab('hero'); openPanel('toko'); return; } PR.hero = h; saveProfile(); refreshHome(); }
// ---------- peringkat (server) ----------
const BOARD = { state: 'idle', rows: [], me: null, at: 0 };
const esc = t => String(t ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
async function loadBoard() {
  if (BOARD.state === 'off' || Date.now() - BOARD.at < 60000) return;
  BOARD.at = Date.now(); if (!BOARD.rows.length) BOARD.state = 'load';
  try {
    const r = await fetch('/game/arena/leaderboard', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
    if (!r.ok) { BOARD.state = 'off'; return; }
    const j = await r.json(); BOARD.rows = j.rows || []; BOARD.me = j.me || null; BOARD.state = 'ok';
  } catch (e) { BOARD.state = 'off'; }
}
export function refreshHome() {
  if (BOARD.state === 'idle') loadBoard().then(() => { if ($('#hmToday')) refreshHome(); });
  if (!HIDS.includes(PR.hero)) PR.hero = 'sentra';
  if (eventOn() && PR.evSeen !== ARENA_EVENT.id) {
    PR.evSeen = ARENA_EVENT.id; PR.mode = ARENA_EVENT.mode; saveProfile();
    hToast(`Event ${ARENA_EVENT.n}: semua hero, skin, dan emblem terbuka sampai ${eventDaysLeft()} hari lagi. Coba mode Fun!`);
  }
  const Hh = HEROES[PR.hero];
  { const F = effectOn('frame'); $('#hmAv').style.borderColor = F ? F.col : ''; $('#hmAv').style.boxShadow = F ? `0 0 10px ${F.col}` : ''; }
  document.querySelector('[data-p=event]').classList.toggle('dot', loginState().ready);
  $('#hmAv').src = PORT[PR.hero + 0]; $('#hmName').textContent = PR.name; $('#hmLv').textContent = PR.lv;
  $('#hmExp').style.width = Math.min(100, PR.exp / expNeed(PR.lv) * 100) + '%';
  $('#hmKoin').textContent = fmtN(PR.koin); $('#hmBer').textContent = fmtN(PR.berlian);
  const st = learnStreak(); $('#hmStreak').textContent = st ? `${st} hari` : ''; $('#hmStreak').classList.toggle('hide', !st);
  $('#hmRole').textContent = ROLE[Hh.role] || Hh.role; $('#hmHeroN').textContent = Hh.n; $('#hmHeroT').textContent = Hh.t;
  document.querySelectorAll('.hm-pick button').forEach(b => { b.classList.toggle('on', b.dataset.hero === PR.hero); b.classList.toggle('lock', !ownsHero(b.dataset.hero)); b.firstElementChild.src = PORT[b.dataset.hero + 0]; });
  const MD = MODES.find(m => m.id === (PR.mode || 'klasik')), RK = rankInfo();
  $('#hmDiff').textContent = MD.n;
  $('#playBtn').querySelector('small').textContent = MD.id === 'ranked' ? `${RK.n} · ${RK.t >= 10 ? '★' + RK.st : '★' + RK.st + '/' + RK.need}` : MD.id === 'arcade' ? `Arcade: ${arcadeToday().n}` : MD.id === 'brawl' ? 'Brawl · hero acak' : MD.id === 'komando' ? `Komando · ${DIFF[S.diff].n}` : MD.id === 'custom' ? `Custom ${customCfg().size}v${customCfg().size}` : `Klasik · ${DIFF[S.diff].n}`;
  document.querySelector('[data-p=misi]').classList.toggle('dot', questReady());
  if (PR.seasonMsg) { hToast(PR.seasonMsg); PR.seasonMsg = null; saveProfile(); }
  $('#hmHist').innerHTML = PR.history.length ? PR.history.slice(0, 6).map(r => `<div class="hr ${r.win ? 'w' : 'l'}"><img src="${PORT[r.hid + 0]}" alt=""><div><b>${r.win ? 'MENANG' : 'KALAH'}</b><small>${r.k}/${r.d}/${r.a} · ${DIFF[r.diff] ? DIFF[r.diff].n : ''} · ${fmtT(r.dur || 0)}</small></div><span>+${r.koin}${IC.koin}</span></div>`).join('')
    : '<p class="hm-empty">Belum ada battle. Tekan MAIN untuk mulai.</p>';
  // rank, mastery, widget Hari Ini
  $('#hmRank').innerHTML = `<i class="rb t${Math.min(RK.t, 8)}">${RK.t}</i><span>${RK.n}</span><em>★${RK.st}${RK.t >= 10 ? '' : '/' + RK.need}</em>`;
  { const mp = (PR.mast || {})[PR.hero] || 0, ml = masteryLv(mp); $('#hmMast').textContent = `Mastery ${ml} · ${MASTERY_T[ml - 1]}`; }
  { const Q = quests(), all = [...Q.daily], done = all.filter(x => x.p >= x.g).length, ready = [...Q.daily, ...Q.weekly].filter(x => x.p >= x.g && !x.got).length, L = loginState(), chest = 3 - (PR.bchest || 0), A = arcadeToday();
    $('#hmToday').innerHTML = `<h3>Hari Ini</h3>${eventOn() ? `
      <button class="td hot ev" data-go="mode"><i class="ti e">★</i><span><b>${ARENA_EVENT.n}</b><small>Semua gratis · ${eventDaysLeft()} hari</small></span><em>Fun</em></button>` : ''}
      <button class="td ${ready ? 'hot' : ''}" data-go="misi"><i class="ti q">✔</i><span><b>Misi harian ${done}/${all.length}</b><u><i style="width:${done / all.length * 100}%"></i></u></span>${ready ? `<em>${ready}</em>` : ''}</button>
      <button class="td ${L.ready ? 'hot' : ''}" data-go="event"><i class="ti g">🎁</i><span><b>${L.ready ? 'Hadiah harian siap' : 'Hadiah harian diambil'}</b><small>Hari ${Math.min(L.day + (L.ready ? 1 : 0), 7)} dari 7</small></span>${L.ready ? '<em>!</em>' : ''}</button>
      <button class="td" data-go="mode"><i class="ti c">◆</i><span><b>Peti Battle</b><small>${chest} match lagi</small></span></button>
      <button class="td" data-go="mode"><i class="ti a">✦</i><span><b>Arcade: ${A.n}</b><small>Berganti besok</small></span></button>
      <button class="td" data-go="peringkat"><i class="ti q">🏆</i><span><b>Peringkat minggu ini</b><small>${BOARD.me ? 'Posisimu #' + BOARD.me.rank : 'Top 10 pejuang Arena'}</small></span></button>`; }
  setShowHero(PR.hero, equippedSkin(PR.hero).v);
}

// ---------- panel ----------
function openPanel(p) { panel = p; $('#hmPanel').classList.add('on'); renderPanel(); }
function closePanel() { panel = null; $('#hmPanel').classList.remove('on'); quizState = null; refreshHome(); }
let shopTab = 'hero', quizState = null;
const TITLES = { peringkat: 'PERINGKAT MINGGU INI', toko: 'TOKO', misi: 'MISI', event: 'EVENT · HADIAH · PASS', stat: 'STATISTIK', persiapan: 'PERSIAPAN', hero: 'HERO', koleksi: 'KOLEKSI', inventori: 'INVENTORI', mode: 'PILIH MODE', nama: 'PROFIL' };
const price = it => it.have || ownsHero(it.id) || ownsSkin(it.id) ? '<span class="own">Dimiliki</span>'
  : `${it.koin ? `<span>${IC.koin}${fmtN(it.koin)}</span>` : ''}<span>${IC.ber}${fmtN(it.ber)}</span>`;
function card(it, img) {
  return `<div class="tk ${it.soon ? 'soon' : ''}" data-id="${it.id}">${img ? `<img src="${img}" alt="">` : `<div class="tk-sil">?</div>`}${it.soon ? '<em>Segera hadir</em>' : ''}${it.bonus ? `<i class="bn">${it.bonus}</i>` : ''}<b>${it.n}</b><small>${it.role || ''}</small><div class="pr">${price(it)}</div></div>`;
}
function renderPanel() {
  $('#hmPT').textContent = TITLES[panel] || ''; const B = $('#hmPB');
  const redraw = () => { renderPanel(); refreshHome(); };
  if (panel === 'toko') {
    renderShop(B, IC, redraw, hToast);
  } else if (panel === 'misi') {
    const st = learnStreak(), today = PR.learn.last === new Date().toISOString().slice(0, 10);
    const QS = quests(), QI = { match: '⚔', win: '🏆', kill: '💥', assist: '🤝', quiz: '📘', ranked: '★', fun: '🎲', tower: '🏰', rankwin: '★', mvp: '👑' }, qrow = x => `<div class="qs ${x.got ? 'got' : x.p >= x.g ? 'ok' : ''}"><i class="qi">${QI[x.k] || '•'}</i><b>${x.n}</b><u><i style="width:${x.p / x.g * 100}%"></i></u><small>${x.p}/${x.g}</small>${x.got ? '<em>✓</em>' : x.p >= x.g ? `<button class="bt" data-q="${x.id}">Ambil</button>` : `<em>${x.r.koin ? IC.koin + x.r.koin : IC.ber + x.r.ber}</em>`}</div>`;
    const mid = new Date(); mid.setHours(24, 0, 0, 0); const left = Math.max(0, mid - Date.now()), hh = Math.floor(left / 36e5), mm = Math.floor(left / 6e4) % 60, nReady = [...QS.daily, ...QS.weekly].filter(x => x.p >= x.g && !x.got).length;
    B.innerHTML = `<div class="qs-top"><div><b>${QS.daily.filter(x => x.got).length + QS.weekly.filter(x => x.got).length}/${QS.daily.length + QS.weekly.length}</b><small>misi selesai</small></div><div><b>${hh}j ${mm}m</b><small>reset misi harian</small></div>${nReady ? `<button class="play sm" id="qAll">AMBIL SEMUA (${nReady})</button>` : ''}</div><div class="qs-wrap"><div><h3 class="ev-h">Misi Harian</h3>${QS.daily.map(qrow).join('')}</div><div><h3 class="ev-h">Misi Mingguan</h3>${QS.weekly.map(qrow).join('')}</div></div>
      <h3 class="ev-h">Misi Belajar</h3><p class="hm-lead">Jawab benar minimal 1 soal beasiswa per hari. ${STREAK_DAYS} hari berturut-turut = <b>+10 ${IC.ber}</b>.</p>
      <div class="ms-days">${Array.from({ length: STREAK_DAYS }, (_, i) => `<i class="${i < st % STREAK_DAYS || (st && st % STREAK_DAYS === 0) ? 'f' : ''}">${i + 1}</i>`).join('')}</div>
      <p class="hm-note">Streak sekarang: <b>${st} hari</b>${today ? ' · hari ini sudah tercatat ✓' : ''}. Total soal benar: ${PR.learn.correct}. Soal saat mati dan Soal Kilat di dalam battle juga dihitung.</p>
      <div id="msQ"></div>${quizState ? '' : '<button class="play sm" id="msGo">JAWAB SOAL</button>'}`;
    if ($('#qAll')) $('#qAll').onclick = () => { let k = 0, b2 = 0; for (const x of [...QS.daily, ...QS.weekly]) { const r = claimQuest(x.id); if (r) { k += r.koin || 0; b2 += r.ber || 0; } } if (k || b2) celebrate({ big: 1, kicker: 'MISI SELESAI', title: 'Semua hadiah diambil', amount: b2 || k, cur: b2 ? 'ber' : 'koin', tier: b2 ? 'ber' : 'koin', sub: b2 && k ? `+${k} Emas juga` : '' }); redraw(); };
    B.querySelectorAll('[data-q]').forEach(b => b.onclick = () => { const r = claimQuest(b.dataset.q); if (r) celebrate({ title: 'Misi selesai', amount: r.koin || r.ber, cur: r.koin ? 'koin' : 'ber', tier: r.koin ? 'koin' : 'ber' }); redraw(); });
    if (!quizState && $('#msGo')) $('#msGo').onclick = () => { quizState = { Q: pickQuiz(DIFF[S.diff].q) }; renderPanel(); };
    if (quizState) renderMiniQuiz($('#msQ'));
  } else if (panel === 'event') {
    renderEvent(B, IC, redraw, hToast);
  } else if (panel === 'peringkat') {
    // Papan peringkat Arena (revisi 2026-12-10): jumlah battle minggu ini dari server Skular, bukan dari perangkat.
    const draw = () => {
      const R = BOARD.rows || [], M = ['👑', '🥈', '🥉'];
      B.innerHTML = BOARD.state === 'off' ? '<p class="hm-empty">Peringkat hanya tersedia saat kamu masuk ke akun Skular.</p>'
        : !R.length ? `<p class="hm-empty">${BOARD.state === 'load' ? 'Memuat peringkat…' : 'Belum ada battle minggu ini. Jadilah #1 pertama!'}</p>`
        : `<div class="lb-list">${R.map(r => `<div class="lb-row ${r.is_me ? 'me' : ''}"><i>${M[r.rank - 1] || '#' + r.rank}</i><b>${esc(r.name)}${r.is_me ? ' (Kamu)' : ''}</b><span>${esc(r.label)}</span></div>`).join('')}
          ${BOARD.me && !R.some(r => r.is_me) ? `<div class="lb-row me sep"><i>#${BOARD.me.rank}</i><b>Posisimu</b><span>${esc(BOARD.me.label)}</span></div>` : ''}</div><p class="hm-note">Dihitung dari battle yang selesai sejak Senin. Nama bisa disembunyikan di Pengaturan Skular.</p>`;
    };
    draw(); loadBoard().then(() => { if (panel === 'peringkat') draw(); });
  } else if (panel === 'stat') {
    const s = PR.stats, wr = s.matches ? Math.round(s.wins / s.matches * 100) : 0;
    B.innerHTML = `<div class="st-grid"><div><b>${s.matches}</b><small>Battle</small></div><div><b>${wr}%</b><small>Menang</small></div><div><b>${s.mvp}</b><small>MVP</small></div><div><b>${PR.lv}</b><small>Level akun</small></div><div><b>${PR.learn.correct}</b><small>Soal benar</small></div><div><b>${fmtN(PR.daily.koin)}/${fmtN(DAILY_KOIN_CAP)}</b><small>Emas hari ini</small></div></div>`;
  } else if (panel === 'persiapan' || panel === 'hero') {
    B.innerHTML = `${panel === 'hero' ? '<p class="hm-note" style="margin:0 0 8px"><b>Semua hero:</b> Jalin Skill (serangan dasar setelah skill +35%), Irama tiap serangan ke-4 (Marksman memantul, Mage/Support cipratan, Tank memperlambat + perisai, Fighter/Assassin +25%), Rantai Combo (3 skill berbeda dalam 4 detik = ledakan COMBO dan cooldown −1,5 dtk).</p>' : ''}<div class="hp-list">${HIDS.map(h => { const X = HEROES[h]; return `<div class="hp ${h === PR.hero ? 'on' : ''}" data-h="${h}"><img src="${PORT[h + 0]}" alt=""><div><small>${ROLE[X.role] || X.role} · lane ${X.lane}</small><b>${X.n} <span>${X.t}</span></b>
      ${panel === 'hero' ? `<p>${X.d}</p><p class="pz">Pasif · ${X.passive.n}: ${X.passive.d}</p><div class="sks2">${X.sk.map((k, i) => `<div><b>${k.ult ? 'Ult' : 'S' + (i + 1)} · ${k.n}</b><span>${skillTags(k).map(t => `<i class="tg ${t.replace(/ /g, '').toLowerCase()}">${t}</i>`).join('')}</span></div>`).join('')}</div>` : `<p>${X.d}</p>`}</div></div>`; }).join('')}</div>
      ${panel === 'persiapan' ? `<div class="pp-row em"><span>Spell</span>${['', ...Object.keys(SPELLS)].map(k => `<button class="sm2 ${(PR.spell || '') === k ? 'on' : ''}" data-sp="${k}">${k ? SPELLS[k].n : 'Otomatis'}</button>`).join('')}</div><p class="hm-note">${PR.spell ? `${SPELLS[PR.spell].n} (jeda ${SPELLS[PR.spell].cd} dtk): ${SPELLS[PR.spell].d}` : `Otomatis: mengikuti role hero. ${HEROES[PR.hero].n} memakai ${SPELLS[SPELL_OF(HEROES[PR.hero].role, HEROES[PR.hero].lane)].n}.`}</p><div class="pp-row em"><span>Emblem</span>${['', ...Object.keys(EMBLEMS)].map(k => `<button class="sm2 ${(PR.emblem || '') === k ? 'on' : ''}" data-em="${k}">${k ? EMBLEMS[k].n : 'Otomatis'}</button>`).join('')}</div><p class="hm-note">${PR.emblem ? EMBLEMS[PR.emblem].d : 'Otomatis: emblem mengikuti role hero (Fighter/Tank: Pejuang, Mage: Penyihir, Marksman/Assassin: Pembunuh).'}</p><div class="pp-row"><span>Kesulitan</span><b>${DIFF[S.diff].n}</b><button class="sm2" data-p2="mode">Ubah</button></div>` : ''}`;
    B.querySelectorAll('.hp').forEach(c => c.onclick = () => { SFX('click'); pickHero(c.dataset.h); renderPanel(); });
    const m = B.querySelector('[data-p2]'); if (m) m.onclick = () => openPanel('mode');
    B.querySelectorAll('[data-sp]').forEach(b => b.onclick = () => { SFX('click'); PR.spell = b.dataset.sp || null; saveProfile(); renderPanel(); });
    B.querySelectorAll('[data-em]').forEach(b => b.onclick = () => { SFX('click'); PR.emblem = b.dataset.em || null; saveProfile(); renderPanel(); });
  } else if (panel === 'koleksi') {
    renderKoleksi(B, IC, redraw, hToast);
  } else if (panel === 'inventori') {
    B.innerHTML = `<div class="st-grid"><div>${IC.koin}<b>${fmtN(PR.koin)}</b><small>Emas</small></div><div>${IC.ber}<b>${fmtN(PR.berlian)}</b><small>Diamond</small></div><div><b>${PR.owned.length}</b><small>Hero</small></div><div><b>${PR.skins.length}</b><small>Skin</small></div><div><b>◆${fmtN(PR.serpihan || 0)}</b><small>Serpihan</small></div><div><b>${Object.keys(EMBLEMS).map(k => emblemLv(k)).join('/')}</b><small>Lv Emblem</small></div></div>
      <p class="hm-note">Emas didapat tiap battle (menang 120, kalah 60, plus performa dan soal benar, dikali kesulitan; batas ${fmtN(DAILY_KOIN_CAP)} per hari). Diamond jarang: menang pertama hari ini +2, MVP di Sulit/Mustahil +3, streak belajar 7 hari +10.</p>`;
  } else if (panel === 'mode') {
    const top = PR.tier || 7, cur = PR.mode || 'klasik', RK = rankInfo(), A = arcadeToday(), C = customCfg();
    const cards = `<div class="mc-row">${MODES.map(m => `<button class="mc ${cur === m.id ? 'on' : ''}" data-m="${m.id}" style="--mc:${m.c}">${modeArt(m.id)}<b>${m.n}</b><small>${m.id === 'arcade' ? A.n : m.id === 'ranked' ? RK.n : ''}</small>${eventOn() && m.id === ARENA_EVENT.mode ? '<em class="mc-tag">Disarankan</em>' : ''}</button>`).join('')}</div><p class="hm-note">${MODES.find(m => m.id === cur).d}</p>`;
    let body = '';
    if (cur === 'ranked') {
      const pips = RK.t >= 10 ? `<b class="rk-st">★ ${RK.st}</b>` : `<span class="rk-pips">${Array.from({ length: RK.need }, (_, i) => `<i class="${i < RK.st ? 'f' : ''}">★</i>`).join('')}</span>`;
      body = `<div class="rk"><div class="rk-emb">${rankEmblem(RK.t, 84)}</div><div><small>Musim ${RK.season} · sisa ${RK.daysLeft} hari</small><b>${RK.n}</b>${pips}<div class="rk-g"><span>Poin Gigih</span><u><i style="width:${Math.min(100, RK.gigih)}%"></i></u><small>${RK.gigih}/100 melindungi 1 bintang</small></div></div></div>
        <p class="hm-note">Bot lawan mengikuti rank (${RK.n}). Rank terbaik musim ini: ${DIFF[RK.best].n}, hadiah akhir musim ${RK.best * 10} Diamond. Prajurit dan Elit tidak kehilangan bintang.</p>`;
    } else if (cur === 'klasik' || cur === 'komando') {
      body = `${cur === 'komando' ? `<div class="fun-steps"><div><i>${modeArt('komando')}</i><b>GANTI HERO</b><small>kapan saja</small></div><div><i class="lv4">4</i><b>MULAI LV 4</b><small>semua skill</small></div><div><i>${rankEmblem(8, 44)}</i><b>JADI LORD</b><small>60 detik</small></div></div>` : ''}<div class="md-list">${DIFF.slice(1).map((D, k) => { const i = k + 1, lock = i > top; return `<button class="md v t${Math.min(i, 8)} ${S.diff === i ? 'on' : ''} ${lock ? 'lock' : ''}" data-d="${i}" ${lock ? 'disabled' : ''} title="${tierInfo(D, i, lock).replace(/<[^>]+>/g, '').replace(/"/g, "'")}">${rankEmblem(i, 46)}<b>${lock ? '🔒 ' : ''}${D.n}${PR.chClear && PR.chClear[i] ? ' ✔' : ''}${D.ch ? '<em class="chg">TANTANGAN</em>' : ''}</b>${diffMeter(i)}<span>🪙x${D.koin}${D.ch ? ` · ${IC.ber}${D.ch.ber}` : ''}</span></button>`; }).join('')}</div>`;
    } else if (cur === 'custom') {
      const L = { size: ['Pemain per tim', v => `${v}v${v}`], cd: ['Cooldown', v => v === 1 ? 'Normal' : '−50%'], gold: ['Gold & EXP', v => `x${v}`], startLv: ['Level awal', v => `Lv ${v}`] };
      body = Object.entries(CUSTOM_OPTS).map(([k, vs]) => `<div class="pp-row"><span>${L[k][0]}</span>${vs.map(v => `<button class="sm2 ${C[k] === v ? 'on' : ''}" data-c="${k}" data-v="${v}">${L[k][1](v)}</button>`).join('')}</div>`).join('') + `<div class="pp-row"><span>Tingkat bot</span><b>${DIFF[S.diff].n}</b><small>ubah di mode Klasik</small></div><p class="hm-note">Custom tidak memakai aturan Tantangan. 1v1 dan 3v3 dimainkan di lane tengah.</p>`;
    } else body = `<div class="pp-row"><span>Tingkat bot</span><b>${DIFF[matchSetup(cur, S.diff).diff].n}</b></div>${cur === 'arcade' ? `<p class="hm-lead"><b>${A.n}:</b> ${A.d}</p><p class="hm-note">Besok aturan berganti.</p>` : ''}`;
    B.innerHTML = cards + body;
    B.querySelectorAll('[data-m]').forEach(b => b.onclick = () => { PR.mode = b.dataset.m; saveProfile(); SFX('click'); renderPanel(); refreshHome(); });
    B.querySelectorAll('[data-c]').forEach(b => b.onclick = () => { PR.custom = { ...C, [b.dataset.c]: +b.dataset.v }; saveProfile(); SFX('click'); renderPanel(); refreshHome(); });
    B.querySelectorAll('.md:not(.lock)').forEach(b => b.onclick = () => { setSetting('diff', +b.dataset.d); SFX('click'); renderPanel(); refreshHome(); });
  } else if (panel === 'nama') {
    const s = PR.stats, wr = s.matches ? Math.round(s.wins / s.matches * 100) : 0, RK = rankInfo(), F = effectOn('frame'), M = PR.mast || {};
    const top = Object.keys(M).filter(h => HEROES[h]).sort((a, b) => M[b] - M[a]).slice(0, 3);
    B.innerHTML = `<div class="pf-card"><div class="pf-av" style="${F ? `--fc:${F.col}` : ''}"><img src="${PORT[PR.hero + 0]}" alt=""><i>Lv ${PR.lv}</i></div>
      <div class="pf-main"><label class="nm-l">Nama pemain<span><input id="nmIn" maxlength="16" value="${PR.name.replace(/"/g, '&quot;')}"><button class="bt" id="nmOk">Simpan</button></span></label>
      <div class="pf-exp"><u><i style="width:${Math.min(100, PR.exp / expNeed(PR.lv) * 100)}%"></i></u><small>EXP ${PR.exp}/${expNeed(PR.lv)}</small></div>
      <div class="pf-rank"><i class="rb t${Math.min(RK.t, 8)}">${RK.t}</i><div><b>${RK.n}</b><small>Musim ${RK.season} · terbaik ${DIFF[RK.best].n}</small></div></div></div></div>
      <div class="st-grid pf-st"><div><b>${s.matches}</b><small>Battle</small></div><div><b>${wr}%</b><small>Menang</small></div><div><b>${s.mvp}</b><small>MVP</small></div><div><b>${PR.wstreak || 0}</b><small>Menang beruntun</small></div><div><b>${PR.learn.correct}</b><small>Soal benar</small></div><div><b>${learnStreak()}</b><small>Hari belajar</small></div></div>
      <h3 class="ev-h">Hero Favorit</h3><div class="pf-fav">${top.length ? top.map(h => { const lv = masteryLv(M[h]); return `<div><img src="${PORT[h + 0]}" alt=""><b>${HEROES[h].n}</b><small>Mastery ${lv} · ${MASTERY_T[lv - 1]}</small><u><i style="width:${lv >= 10 ? 100 : (M[h] - MASTERY[lv - 1]) / (MASTERY[lv] - MASTERY[lv - 1]) * 100}%"></i></u></div>`; }).join('') : '<p class="hm-note">Main beberapa battle untuk menaikkan mastery hero.</p>'}</div>`;
    $('#nmOk').onclick = () => { const v = $('#nmIn').value.trim(); if (v) { PR.name = v; saveProfile(); hToast('Nama disimpan.'); } refreshHome(); renderPanel(); };
  }
}
function renderMiniQuiz(el) {
  const Q = quizState.Q;
  if (!quizState.opts) quizState.opts = Q.o.map((o, i) => ({ o, ok: i === 0 })).sort(() => Math.random() - 0.5);
  el.innerHTML = `<span class="qcat">${Q.c}</span><div class="qq">${Q.q}</div>${quizState.opts.map((o, i) => `<button class="opt" data-i="${i}">${o.o}</button>`).join('')}<div id="msFb"></div>`;
  el.querySelectorAll('.opt').forEach(b => b.onclick = () => {
    const ok = quizState.opts[+b.dataset.i].ok;
    el.querySelectorAll('.opt').forEach((x, i) => { x.disabled = true; if (quizState.opts[i].ok) x.classList.add('ok'); }); if (!ok) b.classList.add('no');
    let msg = ok ? '✅ Benar!' : '❌ Belum tepat.';
    if (ok) { const r = noteCorrect(); if (r) msg += ` Streak ${r.streak} hari.${r.bonus ? ` +${r.bonus} Diamond!` : ''}`; }
    SFX(ok ? 'levelup' : 'click');
    $('#msFb').innerHTML = `<div class="fb">${msg} ${Q.e}</div><button class="play sm" id="msNext">SOAL LAIN</button>`;
    $('#msNext').onclick = () => { quizState = { Q: pickQuiz(DIFF[S.diff].q) }; renderPanel(); };
  });
}

// ---------- layar hasil ----------
// Saran grafik setelah battle (v0.14): kalau match berjalan stabil 60fps tanpa penurunan otomatis, tawarkan grafik
// satu tingkat lebih HD. Kelancaran tetap nomor satu: penurunan otomatis menjaga game kalau ternyata berat.
// (Saran naik tingkat bot ada di diffPick, ditawarkan setelah menang.)
const QUAL = ['ringan', 'hemat', 'seimbang', 'tinggi'], QUAL_N = { ringan: 'Sangat ringan', hemat: 'Hemat', seimbang: 'Seimbang', tinggi: 'Tinggi' };
function resultTips() {
  const out = [], P = W.perf, qi = QUAL.indexOf(S.quality);
  if (qi >= 0 && qi < QUAL.length - 1 && P.all >= 60 && P.good / P.all >= 0.97 && !P.drops) out.push({ k: 'quality', v: QUAL[qi + 1], t: `Game-mu lancar 60fps. Coba grafik ${QUAL_N[QUAL[qi + 1]]} biar lebih HD?` });
  return out;
}

export function showResult(onHome, onAgain) {
  const P = G.player, win = G.winner === 0, heroes = G.heroes;
  const rates = new Map(heroes.map(h => [h, rating(h, heroes, h.team === G.winner)]));
  const best = [...heroes].sort((a, b) => rates.get(b) - rates.get(a))[0];
  const teamBest = [...heroes.filter(h => h.team === 0)].sort((a, b) => rates.get(b) - rates.get(a))[0];
  const rate = rates.get(P), mvp = best === P, mvpLose = !win && teamBest === P;
  const pxp = passXpFromMatch(win, G.quizOk || 0); const aw = awardMatch({ win, rate, mvp, quizOk: G.quizOk || 0, ch: !!G.chDone, diff: G.diff, hid: P.hid, k: P.k, d: P.d, a: P.a, dur: G.overT || G.t });
  const mode = G.R.mode || 'klasik', rk = mode === 'ranked' ? applyRanked(win, rate, mvp) : null, RK = rankInfo();
  const am = afterMatch({ win, mode, hid: P.hid, k: P.k, a: P.a, mvp, quiz: G.quizOk || 0, towers: G.ents.filter(e => e.kind === 'tower' && e.team === 1 && e.dead).length });
  const loop = `<div class="rs-loop">${rk ? `<div class="lp rk ${rk.up ? 'gd' : ''}"><b>${RK.n} ${RK.t >= 10 ? '★' + RK.st : '★' + RK.st + '/' + RK.need}</b><small>${rk.lines.join(' · ')}</small></div>` : ''}
    <div class="lp"><b>Mastery ${HEROES[P.hid].n} Lv ${am.mast.lv}${am.mast.up ? ' ▲' : ''}</b><small>${am.mast.t} · ${am.mast.p}${am.mast.next ? '/' + am.mast.next : ''}</small></div>
    ${am.streak >= 2 ? `<div class="lp hot"><b>🔥 ${am.streak} menang beruntun</b><small>+${am.streakKoin} Emas bonus</small></div>` : ''}
    <div class="lp ${am.chest ? 'gd' : ''}"><b>${am.chest ? '🎁 Peti Battle terbuka!' : `🎁 Peti Battle: ${am.chestLeft} match lagi`}</b><small>${am.chest ? (am.chest.koin ? `+${am.chest.koin} Emas` : am.chest.ber ? `+${am.chest.ber} Diamond` : `+${am.chest.serpihan} Serpihan`) : 'Isi: Emas, Serpihan, atau Diamond'}</small></div>
    ${am.done.length ? `<div class="lp gd"><b>✔ Misi selesai</b><small>${am.done.join(', ')} · ambil di Misi</small></div>` : ''}</div>`;
  const stars = Math.max(1, Math.round(rate / 16 * 5));
  const row = h => `<tr class="${h.isP ? 'me' : ''}"><td><img src="${PORT[h.hid + h.variant]}"><span class="nm">${h.name}${h === best ? ' <span class="mvp">MVP</span>' : ''}<small>Lv ${h.lv} · ${Math.round(h.dmgDealt / 1000)}k dmg · ${rates.get(h).toFixed(1)}</small></span></td><td class="kda">${h.k}/${h.d}/${h.a}</td><td class="gd">🪙 ${Math.round(h.goldTotal)}</td></tr>`;
  const lines = aw.lines.map(([l, v]) => `<div class="ln"><span>${l}</span><b data-n="${v}">0</b></div>`).join('');
  const blines = aw.berLines.map(([l, v]) => `<div class="ln ber"><span>${l}</span><b>+${v} ${IC.ber}</b></div>`).join('');
  // Revisi 2026-12-10 (Farhan): mulai dari tingkat paling mudah; pilihan kesulitan baru ditawarkan setelah menang.
  const tierTop = PR.tier || 7, canPick = win && ['klasik', 'komando'].includes(mode);
  const diffPick = canPick ? `<div class="rs-diff"><b>Menang! Mau lebih seru?</b><div>${[G.diff, G.diff + 1, G.diff + 2].filter(i => i >= 1 && i <= Math.min(tierTop, DIFF.length - 1)).map(i => `<button class="sm2 ${S.diff === i ? 'on' : ''}" data-rd="${i}">${i === G.diff ? 'Tetap ' : ''}${DIFF[i].n}</button>`).join('')}</div></div>` : '';
  $('#result').innerHTML = `<div class="rs-hd"><div class="big ${win || G.chDone ? 'win' : 'lose'}">${win ? 'MENANG' : G.chDone ? 'TANTANGAN BERHASIL' : 'KALAH'}</div>${aw.unlock ? `<div class="sub" style="color:#ffd34a">🔓 Tingkat baru terbuka: ${DIFF[aw.unlock].n}</div>` : ''}<div class="sub">${fmtT(G.overT || G.t)} · Skor ${G.score[0]} - ${G.score[1]} · ${MODES.find(m => m.id === mode).n} · ${DIFF[G.diff].n}</div></div>
  <div class="rs-tabs"><button class="on" data-rt="h">Hadiah</button><button data-rt="s">Papan skor</button></div>
  <div class="rs-body" id="rsH"><div class="rs-me"><img src="${PORT[P.hid + P.variant]}" alt=""><b>${PR.name}</b><small>${HEROES[P.hid].n} · ${P.k}/${P.d}/${P.a}</small><div class="rate">${rate.toFixed(1)}</div><div class="stars">${'★'.repeat(stars)}<i>${'★'.repeat(5 - stars)}</i></div>${mvp ? '<span class="mvp big">MVP</span>' : mvpLose ? '<span class="mvp big lose">MVP TIM</span>' : ''}</div>
    <div class="rs-gain">${lines}<div class="ln tot"><span>Total Emas</span><b>+<i id="rsK">0</i> ${IC.koin}</b></div>${blines}<div class="ln exp"><span>EXP akun +${aw.exp}${aw.up ? ` · NAIK LEVEL ${PR.lv}!` : ''}</span><u><i style="width:${Math.min(100, PR.exp / expNeed(PR.lv) * 100)}%"></i></u></div>
    ${loop}<div class="ln dim"><span>Saldo</span><b>${IC.koin}${fmtN(aw.total.koin)} ${IC.ber}${fmtN(aw.total.berlian)}</b></div></div></div>
  <div class="rs-body hide" id="rsS"><div class="sbw"><table class="sb blue"><tr><th colspan=3>TIM BIRU · ${G.score[0]}</th></tr>${heroes.filter(h => h.team === 0).map(row).join('')}</table><table class="sb red"><tr><th colspan=3>TIM MERAH · ${G.score[1]}</th></tr>${heroes.filter(h => h.team === 1).map(row).join('')}</table></div></div>
  ${diffPick}${(() => { const T = resultTips(); return T.length ? `<div class="rs-tips">${T.map(t => `<button class="rs-tip" data-tip="${t.k}" data-v="${t.v}"><span>${t.t}</span><b>Ya</b></button>`).join('')}</div>` : ''; })()}
  <div class="rs-btn"><button class="hm-btn2" id="rsHome">BERANDA</button><button class="play" id="againBtn">MAIN LAGI<small>${am.chestLeft === 1 ? 'Peti Battle di match berikutnya!' : mode === 'ranked' ? 'Kejar bintang berikutnya' : 'Lanjutkan streak'}</small></button></div>`;
  show('result');
  document.querySelectorAll('[data-rt]').forEach(b => b.onclick = () => { document.querySelectorAll('[data-rt]').forEach(x => x.classList.toggle('on', x === b)); $('#rsH').classList.toggle('hide', b.dataset.rt !== 'h'); $('#rsS').classList.toggle('hide', b.dataset.rt !== 's'); });
  $('#rsHome').onclick = () => { refreshHome(); onHome(); };
  $('#againBtn').onclick = () => onAgain(P.hid);
  document.querySelectorAll('.rs-tip').forEach(b => b.onclick = () => { SFX('click'); setSetting(b.dataset.tip, b.dataset.v); b.disabled = true; b.classList.add('done'); b.querySelector('b').textContent = 'Siap ✓'; });
  document.querySelectorAll('[data-rd]').forEach(b => b.onclick = () => { setSetting('diff', +b.dataset.rd); SFX('click'); document.querySelectorAll('[data-rd]').forEach(x => x.classList.toggle('on', x === b)); });
  // angka berjalan baris demi baris
  const els = [...document.querySelectorAll('.rs-gain .ln b[data-n]')]; let i = 0;
  const step = () => {
    if (i >= els.length) { let v = 0; const iv = setInterval(() => { v = Math.min(aw.koin, v + Math.max(1, aw.koin / 20)); const k = $('#rsK'); if (!k) return clearInterval(iv); k.textContent = Math.round(v); if (v >= aw.koin) { clearInterval(iv); SFX('coin'); } }, 30); return; }
    const el = els[i++], n = +el.dataset.n; el.textContent = (n >= 0 ? '+' : '') + n; el.parentElement.classList.add('in'); SFX('click'); setTimeout(step, 260);
  };
  setTimeout(step, 500);
  SFX(win ? 'victory' : 'defeat');
}
