// Ikon skill, spell, dan item digambar dengan canvas 2D (orisinal).
const cache = {};
const PAL = {
  slash: ['#ffcf6b', '#e2561f'], spin: ['#ffb347', '#a8240f'], slam: ['#fff0b0', '#c9661a'],
  orb: ['#e0c8ff', '#6a2fd0'], frost: ['#dffbff', '#2b8fd6'], meteor: ['#ffd36b', '#c2321c'],
  pierce: ['#d8fff6', '#0f8f7a'], wind: ['#e9fff8', '#1aa88f'], volley: ['#bffff2', '#0b6f62'],
  sword: ['#ffe2b0', '#b5541c'], staff: ['#e8d4ff', '#5a2fb0'], bow: ['#d8fff6', '#0f7f6c'],
  recall: ['#cfeeff', '#1d5f9e'], regen: ['#d8ffd0', '#2f9e3a'], flicker: ['#fff3b0', '#c98a00'],
  boot: ['#ffe9b0', '#8a5a1a'], blade: ['#ffd0c0', '#a22a2a'], staffI: ['#e8d4ff', '#5a2fb0'], clock: ['#d0f0ff', '#1d6f9e'],
  armor: ['#e0e6ee', '#4a5a70'], fang: ['#ffc0c8', '#8a1020'], crown: ['#fff0a0', '#b07800'], shield: ['#d0e8ff', '#2a4a8a'], book: ['#fff3c4', '#1f8a6a'],
  car: ['#ffd9a0', '#1f3a6a'], glove: ['#ffd8b0', '#9a4a1a'], lens: ['#d8f4ff', '#1a6a9a'], spear: ['#ffe0c0', '#8a3a10'], gem: ['#e6d0ff', '#6a2fd0'], drop: ['#ffc0c8', '#9a1030'],
  cloak: ['#d8d0ff', '#3a2a7a'], heart: ['#ffc8c8', '#a81a2a'], claw: ['#ffe0a0', '#8a4a00'], axe: ['#ffd0b0', '#7a2a10'], tome: ['#ffe0ff', '#7a1f8a'],
};
export function icon(kind, size = 128) {
  const key = kind + size; if (cache[key]) return cache[key];
  const c = document.createElement('canvas'); c.width = c.height = size; const g = c.getContext('2d'), s = size / 128;
  const [lite, dark] = PAL[kind] || ['#fff', '#333'];
  const bg = g.createRadialGradient(50 * s, 40 * s, 6 * s, 64 * s, 64 * s, 70 * s); bg.addColorStop(0, shade(dark, 0.25)); bg.addColorStop(1, shade(dark, -0.55));
  g.fillStyle = bg; g.beginPath(); g.arc(64 * s, 64 * s, 64 * s, 0, 7); g.fill();
  g.save(); g.translate(64 * s, 64 * s); g.scale(s, s);
  g.lineCap = 'round'; g.lineJoin = 'round';
  const glow = (col, b = 14) => { g.shadowColor = col; g.shadowBlur = b * s; };
  const st = (col, w) => { g.strokeStyle = col; g.lineWidth = w; };
  glow(lite);
  switch (kind) {
    case 'slash': case 'sword':
      g.rotate(-0.7); g.fillStyle = lite; g.beginPath(); g.moveTo(-6, 30); g.lineTo(-6, -38); g.lineTo(0, -48); g.lineTo(6, -38); g.lineTo(6, 30); g.fill();
      g.fillStyle = shade(lite, -0.25); g.fillRect(-18, 28, 36, 7); g.fillStyle = '#5a3420'; g.fillRect(-4, 35, 8, 16);
      if (kind === 'slash') { g.rotate(0.7); st('#fff', 5); g.beginPath(); g.arc(0, 0, 40, -2.6, -0.4); g.stroke(); }
      break;
    case 'spin': st(lite, 9); for (let i = 0; i < 3; i++) { g.beginPath(); g.arc(0, 0, 16 + i * 12, i * 2.1, i * 2.1 + 3.6); g.stroke(); } g.fillStyle = '#fff'; g.beginPath(); g.arc(0, 0, 8, 0, 7); g.fill(); break;
    case 'car': // mobil taktis lapis baja tampak samping
      g.fillStyle = lite; g.beginPath(); g.moveTo(-46, 14); g.lineTo(-46, -4); g.lineTo(-30, -6); g.lineTo(-20, -26); g.lineTo(22, -26); g.lineTo(34, -6); g.lineTo(46, -2); g.lineTo(46, 14); g.closePath(); g.fill();
      g.fillStyle = shade(dark, -0.2); g.fillRect(-14, -21, 14, 12); g.fillRect(4, -21, 14, 12);
      g.fillStyle = '#ff8a1f'; g.fillRect(-46, 2, 92, 5);
      g.fillStyle = '#1a1a22'; for (const x of [-26, 26]) { g.beginPath(); g.arc(x, 16, 12, 0, 7); g.fill(); }
      g.fillStyle = '#c8ccd4'; for (const x of [-26, 26]) { g.beginPath(); g.arc(x, 16, 5, 0, 7); g.fill(); }
      g.fillStyle = '#4fb0ff'; g.fillRect(-8, -32, 7, 6); g.fillStyle = '#ff4f4f'; g.fillRect(1, -32, 7, 6); break;
    case 'slam': g.fillStyle = lite; g.beginPath(); g.moveTo(0, -46); g.lineTo(12, -6); g.lineTo(4, -6); g.lineTo(8, 22); g.lineTo(-10, -12); g.lineTo(-2, -12); g.closePath(); g.fill();
      st(lite, 6); g.beginPath(); g.ellipse(0, 34, 40, 10, 0, 0, 7); g.stroke(); break;
    case 'orb': case 'staff': case 'staffI': {
      const r = g.createRadialGradient(-8, -8, 2, 0, 0, 30); r.addColorStop(0, '#fff'); r.addColorStop(0.5, lite); r.addColorStop(1, dark);
      g.fillStyle = r; g.beginPath(); g.arc(0, kind === 'orb' ? 0 : -14, kind === 'orb' ? 28 : 18, 0, 7); g.fill();
      if (kind !== 'orb') { st('#5a3a2a', 7); g.beginPath(); g.moveTo(0, 4); g.lineTo(0, 50); g.stroke(); }
      if (kind === 'orb') { st(lite, 4); for (let i = 0; i < 4; i++) { g.beginPath(); g.arc(0, 0, 38, i * 1.57 + 0.3, i * 1.57 + 1); g.stroke(); } }
      break; }
    case 'frost': st(lite, 7); for (let i = 0; i < 6; i++) { g.save(); g.rotate(i * Math.PI / 3); g.beginPath(); g.moveTo(0, 0); g.lineTo(0, -42); g.moveTo(0, -24); g.lineTo(-12, -34); g.moveTo(0, -24); g.lineTo(12, -34); g.stroke(); g.restore(); } break;
    case 'meteor': {
      st(shade(lite, -0.2), 10); for (let i = 0; i < 3; i++) { g.beginPath(); g.moveTo(-40 + i * 10, -44 + i * 4); g.lineTo(0 + i * 4, -2 + i * 4); g.stroke(); }
      const r = g.createRadialGradient(10, 10, 2, 12, 12, 26); r.addColorStop(0, '#fff'); r.addColorStop(0.4, lite); r.addColorStop(1, dark); g.fillStyle = r; g.beginPath(); g.arc(12, 12, 24, 0, 7); g.fill(); break; }
    case 'pierce': g.rotate(-0.75); st(lite, 6); g.beginPath(); g.moveTo(0, 46); g.lineTo(0, -30); g.stroke(); g.fillStyle = '#fff'; g.beginPath(); g.moveTo(0, -50); g.lineTo(12, -26); g.lineTo(-12, -26); g.fill();
      st(lite, 3); for (let i = 0; i < 3; i++) { g.beginPath(); g.moveTo(-14 - i * 5, 10 + i * 10); g.lineTo(-30 - i * 5, 10 + i * 10); g.stroke(); } break;
    case 'wind': st(lite, 7); g.beginPath(); g.moveTo(-40, -14); g.bezierCurveTo(0, -14, 20, -40, 0, -40); g.stroke(); g.beginPath(); g.moveTo(-40, 6); g.bezierCurveTo(30, 6, 40, -30, 16, -30); g.stroke(); g.beginPath(); g.moveTo(-30, 26); g.bezierCurveTo(10, 26, 30, 10, 20, 2); g.stroke(); break;
    case 'volley': for (let i = -2; i <= 2; i++) { g.save(); g.rotate(i * 0.3); st(lite, 4); g.beginPath(); g.moveTo(0, 40); g.lineTo(0, -28); g.stroke(); g.fillStyle = '#fff'; g.beginPath(); g.moveTo(0, -44); g.lineTo(8, -26); g.lineTo(-8, -26); g.fill(); g.restore(); } break;
    case 'bow': st(lite, 7); g.beginPath(); g.arc(-14, 0, 40, -1.2, 1.2); g.stroke(); st('#fff', 2); g.beginPath(); g.moveTo(-14 + 40 * Math.cos(-1.2), 40 * Math.sin(-1.2)); g.lineTo(-14 + 40 * Math.cos(1.2), 40 * Math.sin(1.2)); g.stroke(); st(lite, 4); g.beginPath(); g.moveTo(-6, 0); g.lineTo(40, 0); g.stroke(); break;
    case 'recall': st(lite, 7); g.beginPath(); g.arc(0, 4, 30, 0.4, Math.PI * 2 - 0.4); g.stroke(); g.fillStyle = lite; g.beginPath(); g.moveTo(0, -40); g.lineTo(16, -18); g.lineTo(-16, -18); g.fill(); g.fillRect(-5, -20, 10, 26); break;
    case 'regen': g.fillStyle = lite; g.fillRect(-10, -34, 20, 68); g.fillRect(-34, -10, 68, 20); break;
    case 'flicker': g.fillStyle = lite; g.beginPath(); for (let i = 0; i < 8; i++) { const a = i * Math.PI / 4, r = i % 2 ? 14 : 42; g.lineTo(Math.cos(a - Math.PI / 2) * r, Math.sin(a - Math.PI / 2) * r); } g.fill(); break;
    case 'boot': { g.fillStyle = lite; g.beginPath(); g.moveTo(-16, -38); g.lineTo(12, -38); g.lineTo(14, 4); g.quadraticCurveTo(16, 12, 30, 14); g.quadraticCurveTo(42, 18, 40, 32); g.lineTo(-20, 32); g.quadraticCurveTo(-22, 0, -16, -38); g.closePath(); g.fill();
      g.fillStyle = 'rgba(0,0,0,.28)'; g.fillRect(-22, 26, 64, 8); g.fillRect(-16, -38, 28, 9);
      st('#fff', 4); g.beginPath(); g.moveTo(-42, -12); g.lineTo(-26, -12); g.moveTo(-46, 4); g.lineTo(-28, 4); g.moveTo(-42, 20); g.lineTo(-28, 20); g.stroke(); break; }
    case 'blade': g.rotate(0.7); g.fillStyle = lite; g.beginPath(); g.moveTo(-8, 26); g.lineTo(-8, -40); g.lineTo(0, -50); g.lineTo(8, -40); g.lineTo(8, 26); g.fill(); g.fillStyle = shade(lite, -0.3); g.fillRect(-20, 24, 40, 8); g.fillStyle = '#4a2a1a'; g.fillRect(-4, 32, 8, 16); break;
    case 'clock': st(lite, 7); g.beginPath(); g.arc(0, 0, 34, 0, 7); g.stroke(); g.beginPath(); g.moveTo(0, 0); g.lineTo(0, -22); g.moveTo(0, 0); g.lineTo(16, 8); g.stroke(); break;
    case 'armor': g.fillStyle = lite; g.beginPath(); g.moveTo(-34, -30); g.lineTo(-14, -40); g.lineTo(0, -30); g.lineTo(14, -40); g.lineTo(34, -30); g.lineTo(28, 30); g.lineTo(0, 42); g.lineTo(-28, 30); g.closePath(); g.fill(); st(dark, 4); g.beginPath(); g.moveTo(0, -30); g.lineTo(0, 40); g.stroke(); break;
    case 'fang': g.fillStyle = lite; g.beginPath(); g.moveTo(-26, -34); g.quadraticCurveTo(-30, 10, 0, 44); g.quadraticCurveTo(-6, 0, 10, -34); g.closePath(); g.fill(); g.fillStyle = '#ff3b4a'; g.beginPath(); g.arc(14, 24, 8, 0, 7); g.fill(); break;
    case 'crown': g.fillStyle = lite; g.beginPath(); g.moveTo(-38, 26); g.lineTo(-38, -20); g.lineTo(-18, 0); g.lineTo(0, -34); g.lineTo(18, 0); g.lineTo(38, -20); g.lineTo(38, 26); g.closePath(); g.fill(); g.fillStyle = '#ff4f6d'; g.beginPath(); g.arc(0, 8, 7, 0, 7); g.fill(); break;
    case 'book': g.fillStyle = lite; g.beginPath(); g.moveTo(-38, -26); g.quadraticCurveTo(-18, -36, 0, -26); g.lineTo(0, 34); g.quadraticCurveTo(-18, 24, -38, 32); g.closePath(); g.fill(); g.beginPath(); g.moveTo(38, -26); g.quadraticCurveTo(18, -36, 0, -26); g.lineTo(0, 34); g.quadraticCurveTo(18, 24, 38, 32); g.closePath(); g.globalAlpha = 0.8; g.fill(); g.globalAlpha = 1; g.strokeStyle = dark; g.lineWidth = 4; g.beginPath(); g.moveTo(0, -26); g.lineTo(0, 34); g.stroke(); g.fillStyle = dark; g.font = 'bold 30px sans-serif'; g.textAlign = 'center'; g.fillText('?', -19, 12); break;
    case 'glove': g.fillStyle = lite; g.beginPath(); g.moveTo(-26, 36); g.lineTo(-26, -6); for (let i = 0; i < 4; i++) { const x = -26 + i * 13; g.lineTo(x, -34 + Math.abs(i - 1.5) * 6); g.lineTo(x + 10, -34 + Math.abs(i - 1.5) * 6); g.lineTo(x + 10, -6); } g.lineTo(34, 4); g.lineTo(24, 36); g.closePath(); g.fill(); g.fillStyle = dark; g.fillRect(-26, 26, 50, 8); break;
    case 'lens': st(lite, 8); g.beginPath(); g.arc(-6, -6, 26, 0, 7); g.stroke(); g.beginPath(); g.moveTo(14, 14); g.lineTo(38, 38); g.lineWidth = 12; g.stroke(); g.fillStyle = 'rgba(255,255,255,.35)'; g.beginPath(); g.arc(-14, -14, 8, 0, 7); g.fill(); break;
    case 'spear': g.rotate(0.78); st(shade(lite, -0.35), 7); g.beginPath(); g.moveTo(0, 50); g.lineTo(0, -20); g.stroke(); g.fillStyle = lite; g.beginPath(); g.moveTo(0, -52); g.lineTo(13, -20); g.lineTo(0, -12); g.lineTo(-13, -20); g.closePath(); g.fill(); break;
    case 'gem': g.fillStyle = lite; g.beginPath(); g.moveTo(-30, -14); g.lineTo(-14, -34); g.lineTo(14, -34); g.lineTo(30, -14); g.lineTo(0, 40); g.closePath(); g.fill(); st(dark, 3); g.beginPath(); g.moveTo(-30, -14); g.lineTo(30, -14); g.moveTo(-14, -34); g.lineTo(-8, -14); g.lineTo(0, 40); g.lineTo(8, -14); g.lineTo(14, -34); g.stroke(); break;
    case 'drop': g.fillStyle = lite; g.beginPath(); g.moveTo(0, -44); g.bezierCurveTo(10, -22, 30, -4, 30, 14); g.arc(0, 14, 30, 0, Math.PI); g.bezierCurveTo(-30, -4, -10, -22, 0, -44); g.fill(); g.fillStyle = 'rgba(255,255,255,.5)'; g.beginPath(); g.arc(-10, 10, 7, 0, 7); g.fill(); break;
    case 'cloak': g.fillStyle = lite; g.beginPath(); g.moveTo(-12, -40); g.lineTo(12, -40); g.quadraticCurveTo(26, -10, 38, 40); g.quadraticCurveTo(14, 30, 0, 42); g.quadraticCurveTo(-14, 30, -38, 40); g.quadraticCurveTo(-26, -10, -12, -40); g.fill(); g.fillStyle = dark; g.beginPath(); g.arc(0, -32, 7, 0, 7); g.fill(); break;
    case 'heart': g.fillStyle = lite; g.beginPath(); g.moveTo(0, 40); g.bezierCurveTo(-46, 6, -36, -38, 0, -18); g.bezierCurveTo(36, -38, 46, 6, 0, 40); g.fill(); g.fillStyle = 'rgba(255,255,255,.45)'; g.beginPath(); g.arc(-16, -12, 7, 0, 7); g.fill(); break;
    case 'claw': g.fillStyle = lite; for (let i = -1; i <= 1; i++) { g.save(); g.translate(i * 18, 0); g.rotate(i * 0.18); g.beginPath(); g.moveTo(-7, 34); g.quadraticCurveTo(-8, -10, 6, -44); g.quadraticCurveTo(2, -6, 7, 34); g.closePath(); g.fill(); g.restore(); } break;
    case 'axe': g.rotate(-0.5); st(shade(lite, -0.4), 8); g.beginPath(); g.moveTo(0, 48); g.lineTo(0, -40); g.stroke(); g.fillStyle = lite; g.beginPath(); g.moveTo(0, -36); g.quadraticCurveTo(40, -40, 40, -6); g.quadraticCurveTo(22, -10, 0, -2); g.closePath(); g.fill(); break;
    case 'tome': g.fillStyle = lite; g.beginPath(); g.moveTo(-28, -38); g.lineTo(26, -38); g.lineTo(26, 38); g.lineTo(-28, 38); g.closePath(); g.fill(); g.fillStyle = dark; g.fillRect(-28, -38, 8, 76); g.fillStyle = '#fff'; g.beginPath(); for (let i = 0; i < 10; i++) { const a = i * Math.PI / 5 - Math.PI / 2, r = i % 2 ? 6 : 16; g.lineTo(4 + Math.cos(a) * r, Math.sin(a) * r); } g.fill(); break;
    case 'shield': g.fillStyle = lite; g.beginPath(); g.moveTo(0, -42); g.lineTo(34, -28); g.lineTo(30, 10); g.quadraticCurveTo(20, 34, 0, 44); g.quadraticCurveTo(-20, 34, -30, 10); g.lineTo(-34, -28); g.closePath(); g.fill(); g.fillStyle = dark; g.beginPath(); g.moveTo(0, -26); g.lineTo(18, -18); g.lineTo(16, 6); g.quadraticCurveTo(10, 20, 0, 26); g.closePath(); g.fill(); break;
  }
  g.restore();
  g.shadowBlur = 0; g.strokeStyle = 'rgba(255,255,255,.35)'; g.lineWidth = 4 * s; g.beginPath(); g.arc(64 * s, 64 * s, 61 * s, 0, 7); g.stroke();
  return (cache[key] = c.toDataURL());
}
function shade(hex, k) { const n = parseInt(hex.slice(1), 16); let r = n >> 16, gg = (n >> 8) & 255, b = n & 255; const f = v => Math.max(0, Math.min(255, Math.round(k > 0 ? v + (255 - v) * k : v * (1 + k)))); return `rgb(${f(r)},${f(gg)},${f(b)})`; }
