// v0.11: quick chat dalam battle. Bot rekan membalas dengan jeda seperti manusia dan menjalankan perintah;
// bot lawan membalas chat "Semua" dengan santai.
import { G, dist, targetable } from './game.js';
import { HEROES } from './config.js';
import * as FX from './fx.js';
import { SFX } from './audio.js';

const $ = s => document.querySelector(s);
export const TEAM_MSG = [
  ['turret', 'Fokus serang turret!'], ['protect', 'Tolong lindungi saya!'], ['mid', 'Kumpul di tengah!'], ['lord', 'Serang Lord!'],
  ['turtle', 'Ambil Kura!'], ['mark', 'Serang musuh yang ditandai!'], ['defend', 'Defense! Jaga tower'], ['offense', 'Offense! Serang bareng'],
  ['minion', 'Clear minion dulu'], ['retreat', 'Mundur dulu!'], ['nice', 'Mantap, tim! 👍'],
];
export const ALL_MSG = ['GG semua!', 'Halo lawan 👋', 'Nice try 😄', 'Tunggu pembalasan kami!', 'Main bagus!'];
const REPLY = {
  turret: ['Siap, gas turret!', 'OTW turret', 'Oke, dorong!', 'Gas!'], protect: ['Aku jaga kamu!', 'Tenang, aku di sini', 'OTW bantu!'],
  mid: ['OTW tengah', 'Siap, kumpul mid', 'Oke ke tengah'], lord: ['Gas Lord!', 'Siap, ke Lord', 'OTW Lord, jaga-jaga'], turtle: ['Oke, Kura!', 'OTW Kura', 'Siap!'],
  mark: ['Target dikunci!', 'Fokus dia!', 'Siap, serang!'], defend: ['Siap jaga!', 'Balik bertahan', 'Oke defense'], offense: ['Gas serang!', 'Ayo maju bareng!', 'Siap offense'],
  minion: ['Oke, farm dulu', 'Siap clear wave', 'Bersihin minion'], retreat: ['Oke mundur', 'Siap, balik', 'Mundur dulu'], nice: ['👍', 'Mantap!', 'Lanjut!', 'Hehe siap'],
};
const FOE_REPLY = ['GG juga 😄', 'Lihat saja nanti!', 'Halo! Siap kalah? 😜', 'Kami belum menyerah', 'Hati-hati di semak 👀', 'Wkwk oke'];
const pick = a => a[Math.floor(Math.random() * a.length)];
let queue = [], open = false, tab = 'team';

export function buildChat() {
  $('#hud').insertAdjacentHTML('beforeend', '<button id="chatBtn" title="Quick chat"><svg viewBox="0 0 24 24"><path d="M4 4h16a2 2 0 012 2v9a2 2 0 01-2 2H10l-5 4v-4H4a2 2 0 01-2-2V6a2 2 0 012-2z"/><circle cx="8" cy="10.5" r="1.4" fill="#0b1428"/><circle cx="12" cy="10.5" r="1.4" fill="#0b1428"/><circle cx="16" cy="10.5" r="1.4" fill="#0b1428"/></svg><b>Chat</b></button>');
  $('#hud').insertAdjacentHTML('beforeend', '<div id="chatLog"></div><div id="chatP"><div class="ct"><button data-ct="team" class="on">Tim</button><button data-ct="all">Semua</button></div><div id="chatList"></div></div>');
  $('#chatBtn').onclick = e => { e.stopPropagation(); toggle(); };
  $('#chatP').addEventListener('pointerdown', e => e.stopPropagation());
  $('#chatP').addEventListener('click', e => {
    const t = e.target.closest('[data-ct]'); if (t) { tab = t.dataset.ct; render(); return; }
    const m = e.target.closest('[data-m]'); if (m) { send(tab, m.dataset.m); toggle(false); }
  });
  render();
}
function toggle(v) { open = v ?? !open; $('#chatP').classList.toggle('on', open); if (open) render(); }
function render() {
  document.querySelectorAll('[data-ct]').forEach(b => b.classList.toggle('on', b.dataset.ct === tab));
  $('#chatList').innerHTML = (tab === 'team' ? TEAM_MSG : ALL_MSG.map((m, i) => ['all' + i, m])).map(([k, m]) => `<button data-m="${k}">${m}</button>`).join('');
}
export function resetChat() { queue = []; if ($('#chatLog')) $('#chatLog').innerHTML = ''; toggle(false); }
function log(name, txt, kind) {
  const el = document.createElement('div'); el.className = 'cm ' + kind; el.innerHTML = `<b>${name}:</b> ${txt}`;
  const L = $('#chatLog'); L.append(el); while (L.children.length > 6) L.firstChild.remove(); setTimeout(() => el.classList.add('out'), 7000); setTimeout(() => el.remove(), 7600);
}
export function send(scope, key) {
  const P = G.player; if (!P) return; SFX('click');
  if (scope === 'all') {
    log('Kamu [Semua]', ALL_MSG[+key.slice(3)], 'me');
    const foes = G.heroes.filter(h => h.team !== P.team); for (let k = 0; k < 1 + (Math.random() < 0.4); k++) { const f = pick(foes); if (f) queue.push({ t: G.t + 1 + Math.random() * 2.5, name: f.name + ' [Semua]', txt: pick(FOE_REPLY), kind: 'foe' }); }
    return;
  }
  const M = TEAM_MSG.find(m => m[0] === key); log('Kamu', M[1], 'me');
  if (key !== 'nice') {
    const O = { type: key, until: G.t + 30 };
    if (key === 'mark') {
      const t = P.tgt && P.tgt.kind === 'hero' && !P.tgt.dead ? P.tgt : G.heroes.filter(h => h.team !== P.team && !h.dead && targetable(P, h)).sort((a, b) => dist(a, P) - dist(b, P))[0];
      if (!t) { queue.push({ t: G.t + 1, name: 'Tim', txt: 'Tidak ada musuh terlihat untuk ditandai', kind: 'sys' }); return; }
      O.tgt = t; t.markT = G.t + 30; FX.floatText(t, 'DITANDAI', '#ff5a5a', 1.2);
    }
    G.orders[P.team] = O;
  }
  if (key === 'nice') { const m = G.heroes.filter(h => h.team === P.team && !h.isP && !h.dead); m.slice(0, 2).forEach((h, i) => queue.push({ t: G.t + 0.8 + i * 0.9 + Math.random(), name: h.name, txt: pick(REPLY.nice), kind: 'ally' })); return; }
  // v0.13: tiap bot menimbang situasi (HP, jarak, jumlah musuh di tujuan, sedang sibuk) seperti manusia, tidak ikut buta
  const mates = G.heroes.filter(h => h.team === P.team && !h.isP && !h.dead && h.bot).sort(() => Math.random() - 0.5);
  const cand = key === 'protect' ? [mates.find(h => h.buddy) || mates.find(h => HEROES[h.hid].role === 'TANK') || mates[0]].filter(Boolean) : mates;
  let said = 0, yes = 0;
  cand.forEach(h => {
    const v = judge(h, key, G.orders[P.team]);
    if (v.ok) { yes++; h.bot.ord = { ...G.orders[P.team] }; h.bot.ordWarn = 0; } else h.bot.ord = null;
    if (said < 3 && (v.ok ? Math.random() < 0.75 || yes === 1 : true)) { queue.push({ t: G.t + 0.8 + said * 0.8 + Math.random() * 1.4, name: h.name, txt: v.ok ? pick(REPLY[key]) : v.why, kind: 'ally' }); said++; }
  });
  if (!yes && cand.length) queue.push({ t: G.t + 3.2, name: 'Tim', txt: 'Belum ada yang bisa ikut sekarang', kind: 'sys' });
}
// titik tujuan perintah (untuk menimbang jarak dan bahaya)
function dest(h, key, O) {
  const P = G.player;
  if (key === 'lord' || key === 'turtle') return G.ents.find(e => e.kind === 'monster' && !e.dead && e.sub === key) || null;
  if (key === 'mark') return O && O.tgt;
  if (key === 'protect') return P;
  if (key === 'turret') return G.ents.filter(e => e.kind === 'tower' && e.team !== h.team && !e.dead).sort((a, b) => dist(a, P) - dist(b, P))[0] || null;
  if (key === 'mid') return { x: 0, z: 0 };
  if (key === 'defend') return G.ents.filter(e => e.kind === 'tower' && e.team === h.team && !e.dead).sort((a, b) => dist(a, h) - dist(b, h))[0] || null;
  return null;
}
function judge(h, key, O) {
  const hp = h.hp / h.maxHp, P = G.player;
  if (key === 'retreat') return hp > 0.5 && G.heroes.some(e => e.team !== h.team && !e.dead && e.hp / e.maxHp < 0.2 && dist(e, h) < 6) ? { ok: false, why: 'Bentar, musuh hampir mati!' } : { ok: true };
  if (hp < 0.35) return { ok: false, why: pick(['HP tipis, recall dulu', 'Darahku sekarat, nanti nyusul', 'Isi darah dulu ya']) };
  if (h.recallT > 0) return { ok: false, why: 'Lagi recall, abis ini ke sana' };
  const busyObj = G.ents.find(e => e.kind === 'monster' && !e.dead && (e.sub === 'lord' || e.sub === 'turtle') && dist(e, h) < 7 && h.tgt === e);
  if (busyObj && key !== busyObj.sub) return { ok: false, why: busyObj.sub === 'lord' ? 'Lagi ambil Lord, tanggung!' : 'Lagi ambil Kura, bentar!' };
  if (h.tgt && h.tgt.kind === 'hero' && !h.tgt.dead && h.tgt.hp / h.tgt.maxHp < 0.25 && dist(h, h.tgt) < 7 && key !== 'protect') return { ok: false, why: 'Tunggu, lagi ngejar yang sekarat!' };
  const D = dest(h, key, O);
  if (D) {
    const d = dist(h, D), foes = G.heroes.filter(e => e.team !== h.team && !e.dead && dist(e, D) < 10).length, mates = G.heroes.filter(e => e.team === h.team && !e.dead && dist(e, D) < 14).length;
    if ((key === 'lord' || key === 'turtle' || key === 'turret') && foes >= 3 && mates < foes) return { ok: false, why: pick(['Musuh ramai di sana, kumpul dulu', 'Bahaya, mereka berlima', 'Jangan dulu, kalah jumlah']) };
    if (key === 'lord' && D.hp && G.heroes.filter(e => e.team === h.team && !e.dead).length < 3) return { ok: false, why: 'Tim kurang orang buat Lord' };
    if (d > 55 && h.role === 'laner' && G.ents.some(e => e.kind === 'tower' && e.team === h.team && !e.dead && dist(e, h) < 12 && G.ents.some(m => m.team !== h.team && m.team !== 2 && !m.dead && m.kind === 'minion' && dist(m, e) < 10))) return { ok: false, why: 'Lane-ku lagi didorong, jaga turret dulu' };
  }
  if (Math.random() < 0.12) return { ok: false, why: pick(['Bentar, beresin wave dulu', 'Nanti nyusul ya', 'Habis farm ini aku ikut']) };
  return { ok: true };
}
// pesan otomatis dari bot (mis. Lord diserang)
export function botSay(u, txt) { queue.push({ t: G.t + 0.6 + Math.random(), name: u.name, txt, kind: u.team === 0 ? 'ally' : 'foe' }); }
export function chatTick() {
  for (let i = queue.length - 1; i >= 0; i--) if (G.t >= queue[i].t) { const q = queue[i]; queue.splice(i, 1); log(q.name, q.txt, q.kind); }
  const O = G.orders && G.player && G.orders[G.player.team];
  const ob = $('#chatBtn'); if (ob) ob.classList.toggle('act', !!(O && O.until > G.t));
}
