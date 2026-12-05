// v0.13 Animasi hadiah "mewah": beli hero/skin, isi Diamond, buka peti, klaim misi/harian/pass.
// celebrate({ title, sub, img, amount, cur, tier, big, list }) — big: layar penuh (ketuk untuk lanjut), kecil: kilat 1,2 dtk.
import { SFX } from './audio.js';

const COL = { premium: ['#fff3b0', '#ffc83a', '#c77800'], spesial: ['#f0d0ff', '#b46bff', '#6a1fc0'], elit: ['#c8ecff', '#4fb0ff', '#1f5fc0'], hero: ['#fff0c0', '#ffb02e', '#c05a00'], ber: ['#d8f4ff', '#59c3ff', '#1f6fd8'], koin: ['#fff4c0', '#ffd34a', '#c08a00'], biasa: ['#ffffff', '#cfd8e6', '#7a8aa0'] };
const CUR_IC = {
  koin: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" fill="#ffd34a" stroke="#a86e00" stroke-width="2"/><path d="M12 6v12M9 9h5a2 2 0 010 4h-4a2 2 0 000 4h5" stroke="#a86e00" stroke-width="1.8" fill="none"/></svg>',
  ber: '<svg viewBox="0 0 32 32"><polygon points="3,12 9,5 12,12" fill="#56a5b2"/><polygon points="9,5 16,5 12,12" fill="#d8ebef"/><polygon points="12,12 16,5 20,12" fill="#fff"/><polygon points="16,5 23,5 20,12" fill="#d8ebef"/><polygon points="23,5 29,12 20,12" fill="#277c93"/><polygon points="3,12 12,12 16,29" fill="#277c93"/><polygon points="12,12 20,12 16,29" fill="#56a5b2"/><polygon points="20,12 29,12 16,29" fill="#1c5f73"/><polygon points="3,12 9,5 23,5 29,12 16,29" fill="none" stroke="#1c5f73" stroke-width="1.1" stroke-linejoin="round"/></svg>',
  serpihan: '<svg viewBox="0 0 24 24"><path d="M12 2l6 6-6 14-6-14z" fill="#c79bff" stroke="#6a1fc0" stroke-width="1.5"/></svg>',
};
let el = null, closeT = 0;
function vib(p) { try { navigator.vibrate && navigator.vibrate(p); } catch (_) {} }
function sparks(host, n, cols, spread) {
  let h = '';
  for (let i = 0; i < n; i++) {
    const a = Math.random() * Math.PI * 2, d = spread * (0.45 + Math.random() * 0.75), x = Math.cos(a) * d, y = Math.sin(a) * d - spread * 0.15, s = 6 + Math.random() * 10, c = cols[i % cols.length];
    h += `<i class="rw-sp ${i % 3 === 0 ? 'dia' : ''}" style="--x:${x.toFixed(0)}px;--y:${y.toFixed(0)}px;--s:${s.toFixed(0)}px;--c:${c};--d:${(0.7 + Math.random() * 0.7).toFixed(2)}s;--w:${(Math.random() * 0.15).toFixed(2)}s"></i>`;
  }
  host.insertAdjacentHTML('beforeend', h);
}
function countUp(node, to) { const t0 = performance.now(), dur = 900; const f = now => { const k = Math.min(1, (now - t0) / dur), e = 1 - Math.pow(1 - k, 3); node.textContent = '+' + Math.round(to * e).toLocaleString('id-ID'); if (k < 1 && node.isConnected) requestAnimationFrame(f); }; requestAnimationFrame(f); }
export function closeReward() { if (!el) return; const x = el; el = null; x.classList.add('out'); setTimeout(() => x.remove(), 260); }
export function celebrate(o) {
  if (el) closeReward();
  const tier = o.tier || (o.cur === 'ber' ? 'ber' : o.cur === 'koin' ? 'koin' : 'hero'), C = COL[tier] || COL.hero, big = !!(o.big || o.list);
  el = document.createElement('div'); el.className = 'rw ' + (big ? 'big' : 'small') + ' t-' + tier; el.style.setProperty('--c1', C[0]); el.style.setProperty('--c2', C[1]); el.style.setProperty('--c3', C[2]);
  const amt = o.amount ? `<div class="rw-amt">${CUR_IC[o.cur] || ''}<b>+0</b></div>` : '';
  if (o.list) {
    el.innerHTML = `<div class="rw-bg"></div><div class="rw-rays"></div><div class="rw-in"><h2 class="rw-t">${o.title || 'PETI DIBUKA'}</h2><div class="rw-list">${o.list.map((r, i) => `<div class="rw-it ${r.big ? 'hi' : ''}" style="--i:${i}">${r.img ? `<img src="${r.img}" alt="">` : `<span class="rw-ic">${CUR_IC[r.kind] || CUR_IC.serpihan}</span>`}<small>${r.t}</small></div>`).join('')}</div><p class="rw-tap">Ketuk untuk lanjut</p></div>`;
  } else {
    el.innerHTML = `<div class="rw-bg"></div>${big ? '<div class="rw-rays"></div><div class="rw-ring"></div>' : ''}<div class="rw-in">${big ? `<p class="rw-k">${o.kicker || 'SELAMAT!'}</p>` : ''}${o.img ? `<div class="rw-card"><img src="${o.img}" alt=""><i class="rw-shine"></i>${o.badge || ''}</div>` : (!o.amount ? `<div class="rw-card ic">${CUR_IC[o.cur] || CUR_IC.koin}</div>` : '')}<h2 class="rw-t">${o.title || ''}</h2>${o.sub ? `<p class="rw-s">${o.sub}</p>` : ''}${amt}${big ? '<p class="rw-tap">Ketuk untuk lanjut</p>' : ''}</div>`;
  }
  document.body.appendChild(el);
  const host = el.querySelector('.rw-in');
  sparks(host, big ? 46 : 18, [C[0], C[1], '#ffffff'], big ? Math.min(innerWidth, innerHeight) * 0.55 : 110);
  if (big) setTimeout(() => el && sparks(el.querySelector('.rw-in'), 24, [C[1], '#ffffff'], Math.min(innerWidth, innerHeight) * 0.4), 450);
  const a = el.querySelector('.rw-amt b'); if (a) setTimeout(() => countUp(a, o.amount), big ? 450 : 120);
  SFX(big ? 'levelup' : 'coin'); vib(big ? [25, 60, 40, 60, 90] : 20);
  clearTimeout(closeT);
  if (big) { const t0 = performance.now(); el.addEventListener('pointerdown', e => { e.stopPropagation(); if (performance.now() - t0 > 650) closeReward(); }); closeT = setTimeout(closeReward, o.list ? 9000 : 6000); }
  else closeT = setTimeout(closeReward, 1300);
}
