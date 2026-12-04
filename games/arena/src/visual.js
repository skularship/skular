// v0.13 Visual pengganti teks: lambang rank, ilustrasi mode, meter kesulitan (SVG buatan sendiri).
const RK = [null,
  ['#c9d2de', '#6d7a8e'], ['#8fd0ff', '#2a6fd8'], ['#7ff0c8', '#128a62'], ['#ffd27a', '#b0700a'], ['#ff9a8a', '#a8232f'],
  ['#e2a8ff', '#7a2fd0'], ['#ffb3e6', '#b0247a'], ['#ffe9a0', '#d08a00'], ['#ffd06b', '#e2561f'], ['#ffffff', '#6a5aff'],
];
let uid = 0;
// t: 1..10 (Prajurit .. Mitos Abadi). Bentuk makin megah: perisai -> sayap -> mahkota -> matahari -> aura.
export function rankEmblem(t, size = 72) {
  t = Math.max(1, Math.min(10, t | 0)); const [a, b] = RK[t], id = 'rk' + (++uid);
  const shield = t <= 2 ? 'M50 14 L80 26 L80 54 Q80 76 50 88 Q20 76 20 54 L20 26 Z' : t <= 4 ? 'M50 10 L84 24 L80 58 Q74 80 50 90 Q26 80 20 58 L16 24 Z' : 'M50 8 L86 22 L82 58 Q76 82 50 92 Q24 82 18 58 L14 22 Z';
  const wings = t >= 5 ? `<g fill="url(#${id}g)" opacity=".95">${[1, -1].map(s => `<path transform="translate(50 0) scale(${s} 1) translate(-50 0)" d="M18 34 Q2 30 -2 16 Q10 22 20 22 Q6 40 2 50 Q12 46 18 44 Q8 58 8 66 Q16 58 20 56 Z"/>`).join('')}</g>` : '';
  const crown = t >= 7 ? `<path d="M34 12 L38 2 L44 9 L50 0 L56 9 L62 2 L66 12 Z" fill="#ffe27a" stroke="#a86e00" stroke-width="1.5"/>` : '';
  const sun = t >= 9 ? `<g stroke="${t === 10 ? '#b9a8ff' : '#ffb02e'}" stroke-width="3" stroke-linecap="round" opacity=".9">${[...Array(12)].map((_, i) => { const r = i * Math.PI / 6, c = Math.cos(r), s = Math.sin(r); return `<line x1="${50 + c * 44}" y1="${52 + s * 44}" x2="${50 + c * 50}" y2="${52 + s * 50}"/>`; }).join('')}</g>` : '';
  const stars = Math.min(5, t <= 4 ? t : t - 4);
  return `<svg class="rk-svg" viewBox="-6 -4 112 108" style="--rs:${size}px"><defs><linearGradient id="${id}g" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="${a}"/><stop offset="1" stop-color="${b}"/></linearGradient></defs>
    ${sun}${wings}<path d="${shield}" fill="url(#${id}g)" stroke="#fff" stroke-opacity=".7" stroke-width="2.5"/>
    <path d="${shield}" fill="none" stroke="#000" stroke-opacity=".25" stroke-width="1" transform="translate(50 50) scale(.82) translate(-50 -50)"/>
    <text x="50" y="62" text-anchor="middle" font-size="30" font-weight="900" fill="#fff" stroke="#0006" stroke-width="1.2" font-style="italic">${t}</text>
    <g fill="#fff">${[...Array(stars)].map((_, i) => `<path transform="translate(${50 + (i - (stars - 1) / 2) * 11} 76) scale(.42)" d="M0 -10 L3 -3 L10 -3 L4 2 L6 10 L0 5 L-6 10 L-4 2 L-10 -3 L-3 -3 Z"/>`).join('')}</g>${crown}</svg>`;
}
// Ilustrasi kartu mode
export function modeArt(id) {
  const W = (b) => `<svg class="mc-art" viewBox="0 0 120 80" preserveAspectRatio="xMidYMid slice">${b}</svg>`;
  switch (id) {
    case 'klasik': return W(`<rect width="120" height="80" fill="#0f2a1c"/><path d="M14 66 L14 14 L106 14 M14 66 L106 66 L106 14 M14 66 L106 14" stroke="#e8d9b0" stroke-width="5" fill="none" stroke-linecap="round"/><path d="M0 40 Q60 30 120 40" stroke="#3a8ad0" stroke-width="7" fill="none" opacity=".8"/><circle cx="14" cy="66" r="9" fill="#3d8bff"/><circle cx="106" cy="14" r="9" fill="#ff3b47"/>`);
    case 'ranked': return W(`<rect width="120" height="80" fill="#2a1d05"/><path d="M42 14 H78 V30 Q78 48 60 50 Q42 48 42 30 Z" fill="#ffd34a" stroke="#a86e00" stroke-width="2"/><path d="M42 20 Q28 20 30 32 Q32 40 44 40 M78 20 Q92 20 90 32 Q88 40 76 40" stroke="#ffd34a" stroke-width="4" fill="none"/><rect x="54" y="50" width="12" height="10" fill="#d08a00"/><rect x="44" y="60" width="32" height="8" rx="2" fill="#ffd34a"/><path d="M60 22 l3 6 6 1 -4.5 4 1 6 -5.5-3 -5.5 3 1-6 -4.5-4 6-1z" fill="#fff"/>`);
    case 'brawl': return W(`<rect width="120" height="80" fill="#2a0e16"/><path d="M0 50 L120 30" stroke="#e8d9b0" stroke-width="12" opacity=".7"/><g stroke="#fff" stroke-width="5" stroke-linecap="round"><path d="M40 16 L80 60"/><path d="M80 16 L40 60"/></g><g fill="#ff5a7a"><rect x="34" y="54" width="14" height="6" rx="2" transform="rotate(-48 41 57)"/><rect x="72" y="54" width="14" height="6" rx="2" transform="rotate(48 79 57)"/></g>`);
    case 'arcade': return W(`<rect width="120" height="80" fill="#1d0f33"/><g transform="rotate(-14 46 40)"><rect x="28" y="22" width="36" height="36" rx="7" fill="#fff"/><g fill="#7a2fd0"><circle cx="38" cy="32" r="4"/><circle cx="54" cy="48" r="4"/><circle cx="46" cy="40" r="4"/></g></g><g transform="rotate(16 80 42)"><rect x="64" y="26" width="32" height="32" rx="6" fill="#ffd34a"/><g fill="#7a2fd0"><circle cx="72" cy="34" r="3.5"/><circle cx="88" cy="34" r="3.5"/><circle cx="72" cy="50" r="3.5"/><circle cx="88" cy="50" r="3.5"/></g></g>`);
    case 'komando': return W(`<rect width="120" height="80" fill="#33102a"/><path d="M30 18 Q60 8 90 18 Q94 46 60 66 Q26 46 30 18 Z" fill="#ffd34a" stroke="#a86e00" stroke-width="2"/><path d="M42 30 q6 -6 12 0 M66 30 q6 -6 12 0" stroke="#3a2000" stroke-width="3.5" fill="none" stroke-linecap="round"/><path d="M44 42 Q60 58 76 42 Z" fill="#3a2000"/><g stroke="#7ff0ff" stroke-width="4" fill="none" stroke-linecap="round"><path d="M8 30 Q14 18 26 20"/><path d="M22 14 L26 20 L19 24"/><path d="M112 50 Q106 62 94 60"/><path d="M98 66 L94 60 L101 56"/></g>`);
    case 'custom': return W(`<rect width="120" height="80" fill="#0b2a24"/>${[[44, 38, 18, '#3fd0a0'], [78, 46, 13, '#9fffe0']].map(([x, y, r, c]) => `<g transform="translate(${x} ${y})" fill="${c}">${[...Array(8)].map((_, i) => `<rect x="-3.5" y="${-r - 6}" width="7" height="9" rx="1.5" transform="rotate(${i * 45})"/>`).join('')}<circle r="${r}"/><circle r="${r * 0.4}" fill="#0b2a24"/></g>`).join('')}`);
  }
  return '';
}
// Meter kesulitan: 1-5 tengkorak, warna naik dari hijau ke ungu
export function diffMeter(i) {
  const n = Math.ceil(i / 2), col = ['#5fe3a0', '#9fe35f', '#ffd34a', '#ff9a3a', '#ff4f5a', '#c86bff'][Math.min(5, Math.floor((i - 1) / 2) + (i >= 9 ? 1 : 0))];
  const sk = on => `<svg viewBox="0 0 24 24" class="${on ? 'on' : ''}"><path d="M12 2C7 2 3.5 5.6 3.5 10.2c0 2.6 1.2 4.4 2.8 5.6V19a1.5 1.5 0 001.5 1.5h1V18h1.4v2.5h3.6V18h1.4v2.5h1a1.5 1.5 0 001.5-1.5v-3.2c1.6-1.2 2.8-3 2.8-5.6C20.5 5.6 17 2 12 2z"/><circle cx="8.6" cy="11" r="2.2" fill="#0b1428"/><circle cx="15.4" cy="11" r="2.2" fill="#0b1428"/></svg>`;
  return `<span class="dm" style="--dc:${col}">${[1, 2, 3, 4, 5].map(k => sk(k <= n)).join('')}</span>`;
}
