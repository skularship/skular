// Layar ekonomi di Home (v0.8): Toko (Hero, Skin, Peti, Emblem, Efek, Koin), Event (Hadiah harian, Pass, Kartu Bulanan), Koleksi.
import { celebrate } from './reward.js';
import { HEROES, EMBLEMS } from './config.js';
import { PR, saveProfile } from './profile.js';
import { PORT } from './hud.js';
import * as E from './economy.js';

const fmtN = n => Math.round(n).toLocaleString('id-ID');
const idr = n => 'Rp ' + n.toLocaleString('id-ID');
const ROLE = { FIGHTER: 'Petarung', MAGE: 'Penyihir', MARKSMAN: 'Penembak', ASSASSIN: 'Pembunuh', TANK: 'Tank', SUPPORT: 'Pendukung' };
let tab = 'hero', lastChest = null, skinHero = 'all';
export const setShopTab = t => { tab = t; };

function bar(IC) { return `<span class="tk-cur">${IC.koin}${fmtN(PR.koin)} ${IC.ber}${fmtN(PR.berlian)} <i class="shard">◆</i>${fmtN(PR.serpihan || 0)}</span>`; }
function sale(IC) {
  const F = E.flashSale(), it = F.it, h = Math.max(0, Math.floor((F.ends - Date.now()) / 36e5)), m = Math.max(0, Math.floor((F.ends - Date.now()) / 6e4) % 60);
  const own = F.kind === 'hero' ? E.ownsHero(it.id) : E.ownsSkin(it.id);
  return `<div class="flash"><img src="${PORT[(it.hero || it.id) + (it.v || 0)]}" alt=""><div><b>PENAWARAN KILAT −30%</b><small>${it.n} · berakhir ${h}j ${m}m</small></div>${own ? '<span class="own">Dimiliki</span>' : `<button class="bt ber" data-flash="ber">${IC.ber}${fmtN(Math.round(it.ber * 0.7))} <s>${fmtN(it.ber)}</s></button>`}</div>`;
}

export function renderShop(B, IC, redraw, toast) {
  const T = [['hero', 'Hero'], ['skin', 'Skin'], ['peti', 'Peti'], ['emblem', 'Emblem'], ['efek', 'Efek'], ['berlian', 'Isi Koin']];
  let body = '';
  if (tab === 'hero') {
    body = sale(IC) + `<div class="tk-grid">${E.HERO_SHOP.map(h => { const own = E.ownsHero(h.id); return `<div class="tk ${own ? 'have' : ''}"><img src="${PORT[h.id + 0]}" alt=""><b>${h.n}</b><small>${ROLE[h.role] || h.role}${h.free ? ' · Gratis' : ''}</small><div class="pr">${own ? '<span class="own">Dimiliki</span>' : `<button class="bt" data-buy="hero:${h.id}:koin">${IC.koin}${fmtN(h.koin)}</button><button class="bt ber" data-buy="hero:${h.id}:ber">${IC.ber}${h.ber}</button><button class="bt sh" data-ex="hero:${h.id}">◆${E.SHARD_COST.hero}</button>`}</div></div>`; }).join('')}</div>`;
  } else if (tab === 'skin') {
    const list = E.SKINS.filter(s => skinHero === 'all' || s.hero === skinHero);
    body = sale(IC) + `<div class="sk-filter"><select id="skH"><option value="all">Semua hero</option>${Object.keys(HEROES).map(h => `<option value="${h}" ${skinHero === h ? 'selected' : ''}>${HEROES[h].n}</option>`).join('')}</select><small>Skin memberi atribut kecil: Elit +3% serangan, Spesial +4% serangan.</small></div>
      <div class="tk-grid">${list.map(s => { const own = E.ownsSkin(s.id); return `<div class="tk ${s.tier} ${own ? 'have' : ''}"><img src="${PORT[s.hero + s.v]}" alt="">${E.skinBadge(s.tier)}<i class="bn">+${s.bonus * 100}% serangan</i><b>${s.n}</b><small>${E.TIERS[s.tier].n}</small><div class="pr">${own ? `<button class="bt" data-eq="${s.hero}:${s.id}">${(PR.skinOn || {})[s.hero] === s.id ? 'Terpasang ✓' : 'Pasang'}</button>` : `${s.koin ? `<button class="bt" data-buy="skin:${s.id}:koin">${IC.koin}${fmtN(s.koin)}</button>` : ''}<button class="bt ber" data-buy="skin:${s.id}:ber">${IC.ber}${s.ber}</button><button class="bt sh" data-ex="skin:${s.id}">◆${E.SHARD_COST[s.tier]}</button>`}</div></div>`; }).join('')}</div>`;
  } else if (tab === 'peti') {
    body = `<div class="chests">${E.CHESTS.map(C => `<div class="chest" style="--c:${C.col}"><div class="cb">🎁</div><b>${C.n}</b><table>${C.odds.map(([, p, t]) => `<tr><td>${t}</td><td>${p}%</td></tr>`).join('')}</table>${C.pity ? `<small>Jaminan: Skin Spesial atau Hero paling lambat tiap ${C.pity} peti (sekarang ${PR.pity || 0}/${C.pity}).</small>` : '<small>Duplikat otomatis jadi Serpihan.</small>'}
      <div class="pr"><button class="bt ${C.ber ? 'ber' : ''}" data-chest="${C.id}:1">1x ${C.ber ? IC.ber : IC.koin}${fmtN(C.ber || C.koin)}</button><button class="bt ${C.ber ? 'ber' : ''}" data-chest="${C.id}:10">10x ${C.ber ? IC.ber : IC.koin}${fmtN((C.ber || C.koin) * 9)}</button></div></div>`).join('')}</div>
      ${lastChest ? `<div class="chest-out">${lastChest.map(r => `<span class="${r.big ? 'big' : ''}">${r.t}</span>`).join('')}</div>` : ''}
      <p class="hm-note">Peluang tertulis di atas berlaku untuk setiap peti. Serpihan bisa ditukar dengan Hero atau Skin pilihan di tab Hero/Skin.</p>`;
  } else if (tab === 'emblem') {
    body = `<div class="em-list">${Object.entries(EMBLEMS).map(([k, M]) => { const lv = E.emblemLv(k), mul = E.emblemMul(k); return `<div class="em-row"><b>${M.n} <span>Lv ${lv}/${E.EMBLEM_MAX}</span></b><small>${M.d}<br>Kekuatan atribut: ${Math.round(mul * 100)}%${lv < E.EMBLEM_MAX ? ` → ${Math.round((mul + 0.08) * 100)}%` : ''}</small>${lv < E.EMBLEM_MAX ? `<button class="bt" data-em="${k}">${IC.koin}${fmtN(E.emblemCost(lv))}</button>` : '<span class="own">MAKS</span>'}</div>`; }).join('')}</div><p class="hm-note">Naikkan level emblem dengan Emas. Tiap level menambah 8% kekuatan atribut emblem.</p>`;
  } else if (tab === 'efek') {
    body = `<div class="tk-grid">${E.EFFECTS.filter(f => !f.pass).map(f => { const own = (PR.fx || []).includes(f.id), on = (PR.fxOn || {})[f.kind] === f.id; return `<div class="tk fx"><div class="fxc" style="background:${f.col}"></div><b>${f.n}</b><small>${{ recall: 'Efek Recall', elim: 'Efek Eliminasi', frame: 'Bingkai Profil' }[f.kind]}</small><div class="pr">${own ? `<button class="bt" data-fx="${f.id}">${on ? 'Terpasang ✓' : 'Pasang'}</button>` : f.req ? `<small>${f.req}</small>` : f.koin ? `<button class="bt" data-buy="fx:${f.id}:koin">${IC.koin}${fmtN(f.koin)}</button>` : `<button class="bt ber" data-buy="fx:${f.id}:ber">${IC.ber}${f.ber}</button>`}</div></div>`; }).join('')}</div>`;
  } else if (tab === 'berlian') {
    const unowned = Object.keys(HEROES).filter(h => !E.ownsHero(h));
    body = `<div class="tp-grid">${E.TOPUP.map(p => { const done = p.once && (PR.topupDone || {})[p.id], fb = E.firstBonus(p); return `<div class="tp ${p.once ? 'starter' : ''} ${done ? 'done' : ''}">${p.tag || fb ? `<em>${fb ? 'Bonus 2x pembelian pertama' : p.tag}</em>` : ''}<b>${p.n || `${IC.ber} ${p.ber}`}</b>${p.n ? `<small>${IC.ber} ${p.ber}${p.tag ? ' · ' + p.tag : ''}</small>` : ''}${p.heroPick && !done ? `<select data-hp="${p.id}">${unowned.map(h => `<option value="${h}">${HEROES[h].n}</option>`).join('')}</select>` : ''}<button class="bt pay" data-pay="${p.id}" ${done ? 'disabled' : ''}>${done ? 'Sudah dibeli' : idr(p.idr)}</button>${E.devPay() && !done ? `<button class="bt dev" data-sim="${p.id}">Simulasi (dev)</button>` : ''}</div>`; }).join('')}</div>
      <p class="hm-note">Pembayaran uang asli belum aktif; tombol harga menyiapkan alurnya. Tombol "Simulasi (dev)" hanya muncul di localhost untuk menguji.</p>`;
  }
  B.innerHTML = `<div class="tk-tabs">${T.map(([k, n]) => `<button data-st="${k}" class="${tab === k ? 'on' : ''}">${n}</button>`).join('')}${bar(IC)}</div>${body}`;
  const H = (sel, fn) => B.querySelectorAll(sel).forEach(b => b.onclick = e => { e.stopPropagation(); fn(b); redraw(); });
  H('[data-st]', b => { tab = b.dataset.st; lastChest = null; });
  H('[data-buy]', b => { const [kind, id, cur] = b.dataset.buy.split(':'), it = kind === 'hero' ? E.HERO_SHOP.find(x => x.id === id) : kind === 'skin' ? E.skinOf(id) : E.EFFECTS.find(x => x.id === id); const r = E.buyWith(it, cur, kind); if (r === 'ok') return void (kind === 'skin' && E.equipSkin(it.hero, it.id), celebrate({ big: 1, kicker: kind === 'hero' ? 'HERO BARU' : kind === 'skin' ? 'SKIN BARU' : 'EFEK BARU', title: it.n, img: kind === 'hero' ? PORT[it.id + 0] : kind === 'skin' ? PORT[it.hero + it.v] : null, tier: kind === 'skin' ? it.tier : 'hero', badge: kind === 'skin' ? E.skinBadge(it.tier, 1) : '', sub: kind === 'skin' ? `+${it.bonus * 100}% serangan` : kind === 'hero' ? 'Siap dimainkan di battle berikutnya' : '' })); toast(cur === 'ber' ? 'Koin belum cukup. Isi Koin di tab Isi Koin.' : 'Emas belum cukup. Main battle untuk mengumpulkan Emas.'); if (r === 'ok' && kind === 'skin') E.equipSkin(it.hero, it.id); });
  H('[data-flash]', () => { const F = E.flashSale(); const r = E.buyWith(F.it, 'ber', F.kind); if (r === 'ok') celebrate({ big: 1, kicker: 'DISKON 30%', title: F.it.n, img: F.kind === 'hero' ? PORT[F.it.id + 0] : PORT[F.it.hero + F.it.v], tier: F.kind === 'skin' ? F.it.tier : 'hero', badge: F.kind === 'skin' ? E.skinBadge(F.it.tier, 1) : '' }); else toast('Koin belum cukup.'); });
  H('[data-ex]', b => { const [kind, id] = b.dataset.ex.split(':'); const r = E.exchange(kind, id); if (r === 'ok') { const sk = kind === 'skin' && E.skinOf(id); return void celebrate({ big: 1, kicker: 'DITUKAR', title: sk ? sk.n : HEROES[id].n, img: sk ? PORT[sk.hero + sk.v] : PORT[id + 0], tier: sk ? sk.tier : 'hero', badge: sk ? E.skinBadge(sk.tier, 1) : '' }); } toast( 'Serpihan belum cukup. Dapatkan dari peti, hadiah harian, dan Pass.'); });
  H('[data-eq]', b => { const [h, id] = b.dataset.eq.split(':'); E.equipSkin(h, id); toast('Skin dipasang.'); });
  H('[data-chest]', b => { const [id, n] = b.dataset.chest.split(':'); const r = E.openChest(id, +n); if (r.err) toast('Mata uang belum cukup.'); else { lastChest = r.out; celebrate({ title: n > 1 ? `PETI x${n}` : 'PETI DIBUKA', tier: r.out.some(x => x.kind === 'premium') ? 'premium' : r.out.some(x => x.big) ? 'spesial' : 'ber', list: r.out.map(x => ({ ...x, img: x.skin ? PORT[E.skinOf(x.skin).hero + E.skinOf(x.skin).v] : x.hero ? PORT[x.hero + 0] : null })) }); } });
  H('[data-em]', b => { const r = E.upgradeEmblem(b.dataset.em); if (r === 'ok') return void celebrate({ title: 'EMBLEM NAIK LEVEL', cur: 'koin', tier: 'elit' }); toast( r === 'kurang' ? 'Emas belum cukup.' : 'Sudah maksimal.'); });
  H('[data-fx]', b => { E.equipEffect(b.dataset.fx); toast('Efek dipasang.'); });
  H('[data-pay]', b => { toast(E.requestPayment(b.dataset.pay).msg); });
  H('[data-sim]', b => { const sel = B.querySelector(`[data-hp="${b.dataset.sim}"]`); const r = E.grantTopUp(b.dataset.sim, sel && sel.value); if (r) celebrate({ big: 1, kicker: r.bonus ? 'BONUS 2X' : 'ISI BERLIAN', title: 'Koin masuk!', amount: r.ber, cur: 'ber', tier: 'ber' }); else toast('Paket ini sudah dibeli.'); });
  const sk = B.querySelector('#skH'); if (sk) sk.onchange = () => { skinHero = sk.value; redraw(); };
}

export function renderEvent(B, IC, redraw, toast) {
  const L = E.loginState(), tier = E.passTier(), P = PR.pass || { xp: 0, prem: false, got: {} }, M = PR.monthly;
  const xpIn = (P.xp || 0) % E.PASS.xpPer;
  B.innerHTML = `<div class="ev-hero"><div><small>EVENT MUSIM</small><b>${E.PASS.season}</b><p>Naikkan tingkat Pass dengan bermain dan menjawab soal. Hadiah gratis di tiap tingkat.</p></div><div class="ev-tier"><b>${tier}</b><small>/${E.PASS.tiers}</small></div></div>
    <h3 class="ev-h">Hadiah Harian</h3><div class="login">${E.LOGIN.map((R, i) => `<div class="ld ${i < L.day ? 'got' : ''} ${i === L.day && L.ready ? 'now' : ''} ${i === 6 ? 'd7' : ''}"><small>Hari ${i + 1}</small><i>${i === 6 ? '👑' : i < L.day ? '✓' : '🎁'}</i><b>${R.t}</b></div>`).join('')}</div>
    <button class="play sm" id="lgGo" ${L.ready ? '' : 'disabled'}>${L.ready ? 'AMBIL HADIAH HARI INI' : 'Sudah diambil, kembali besok'}</button>
    ${M && Date.now() < M.until ? `<div class="ev"><b>Kartu Bulanan aktif</b><p>Sisa ${Math.ceil((M.until - Date.now()) / 864e5)} hari.</p><button class="bt ber" id="mcGo" ${!E.monthlyReady() ? 'disabled' : ''}>Ambil +20 ${IC.ber}</button></div>` : ''}
    <h3 class="ev-h">${E.PASS.season} · Pass</h3>
    <div class="ps-hd"><b>Tingkat ${tier}/${E.PASS.tiers}</b><u><i style="width:${tier >= E.PASS.tiers ? 100 : xpIn}%"></i></u><small>${xpIn}/${E.PASS.xpPer} XP · menang +90, kalah +60, soal benar +10</small>
      ${P.prem ? '<span class="own">PREMIUM AKTIF</span>' : `<button class="bt ber" id="psBuy">${IC.ber}${E.PASS.premiumBer} Premium</button><button class="bt ber" id="psPlus">${IC.ber}${E.PASS.plusBer} Premium+ (langsung +10 tingkat)</button>`}</div>
    <div class="ps-list">${Array.from({ length: E.PASS.tiers }, (_, k) => { const t = k + 1, f = E.passReward(t, false), p = E.passReward(t, true), gf = P.got?.['f' + t], gp = P.got?.['p' + t], open = tier >= t;
      return `<div class="ps ${open ? 'open' : ''}"><i>${t}</i><button class="pf ${gf ? 'got' : ''}" data-pc="${t}:0" ${!open || gf ? 'disabled' : ''}>${f.t}</button><button class="pp ${gp ? 'got' : ''}" data-pc="${t}:1" ${!open || gp || !P.prem ? 'disabled' : ''}>${P.prem ? '' : '🔒 '}${p.t}</button></div>`; }).join('')}</div>`;
  const H = (sel, fn) => B.querySelectorAll(sel).forEach(b => b.onclick = e => { e.stopPropagation(); fn(b); redraw(); });
  H('#lgGo', () => { const r = E.claimLogin(); if (r) celebrate({ big: !!r.extra, kicker: 'HADIAH HARIAN', title: r.R.t, sub: r.extra ? '+ ' + r.extra.t : '', cur: r.R.ber ? 'ber' : 'koin', tier: r.R.ber ? 'ber' : 'koin' }); else toast('Sudah diambil.'); });
  H('#mcGo', () => { const v = E.claimMonthly(); if (v) celebrate({ title: 'Kartu Bulanan', amount: v, cur: 'ber', tier: 'ber' }); else toast('Sudah diambil hari ini.'); });
  H('#psBuy', () => { const r = E.buyPass(false); if (r === 'ok') celebrate({ big: 1, kicker: 'PASS MUSIM', title: 'Pass Premium aktif!', tier: 'premium', cur: 'ber' }); else toast('Koin belum cukup.'); });
  H('#psPlus', () => { const r = E.buyPass(true); if (r === 'ok') celebrate({ big: 1, kicker: 'PASS MUSIM', title: 'Pass Premium+ aktif!', sub: '+10 tingkat langsung', tier: 'premium', cur: 'ber' }); else toast('Koin belum cukup.'); });
  H('[data-pc]', b => { const [t, p] = b.dataset.pc.split(':'); const r = E.claimPass(+t, p === '1'); if (r) celebrate({ big: !!(r.skinPick || r.frame || r.chest), title: r.t, kicker: 'HADIAH PASS', tier: p === '1' ? 'premium' : 'koin', cur: 'koin' }); else toast('Belum bisa diambil.'); });
}

export function renderKoleksi(B, IC, redraw, toast) {
  const mine = E.SKINS.filter(s => E.ownsSkin(s.id)), fx = E.EFFECTS.filter(f => (PR.fx || []).includes(f.id));
  B.innerHTML = `<h3 class="ev-h">Skin (${mine.length}/${E.SKINS.length})</h3>${mine.length ? `<div class="tk-grid">${mine.map(s => `<div class="tk ${s.tier}"><img src="${PORT[s.hero + s.v]}" alt="">${E.skinBadge(s.tier)}<b>${s.n}</b><small>+${s.bonus * 100}% serangan</small><div class="pr"><button class="bt" data-eq="${s.hero}:${s.id}">${(PR.skinOn || {})[s.hero] === s.id ? 'Terpasang ✓' : 'Pasang'}</button></div></div>`).join('')}</div>` : '<p class="hm-note">Belum punya skin. Beli di Toko, buka Peti, atau naikkan Pass.</p>'}
    <h3 class="ev-h">Efek & Bingkai</h3>${fx.length ? `<div class="tk-grid">${fx.map(f => `<div class="tk fx"><div class="fxc" style="background:${f.col}"></div><b>${f.n}</b><div class="pr"><button class="bt" data-fx="${f.id}">${(PR.fxOn || {})[f.kind] === f.id ? 'Terpasang ✓' : 'Pasang'}</button></div></div>`).join('')}</div>` : '<p class="hm-note">Belum punya efek.</p>'}
    <p class="hm-note">Hero: ${PR.owned.length}/${Object.keys(HEROES).length} · Serpihan: ${fmtN(PR.serpihan || 0)} · Peti dibuka: ${PR.chestsOpened || 0}</p>`;
  B.querySelectorAll('[data-eq]').forEach(b => b.onclick = () => { const [h, id] = b.dataset.eq.split(':'); E.equipSkin(h, id); toast('Skin dipasang.'); redraw(); });
  B.querySelectorAll('[data-fx]').forEach(b => b.onclick = () => { E.equipEffect(b.dataset.fx); toast('Efek dipasang.'); redraw(); });
}
