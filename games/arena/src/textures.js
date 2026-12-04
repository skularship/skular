// Tekstur prosedural (canvas). Semua orisinal, tanpa aset luar.
import * as THREE from 'three';

export function rng(seed) { let s = seed >>> 0 || 1; return () => ((s = (s * 1664525 + 1013904223) >>> 0) / 4294967296); }
function cv(w, h = w) { const c = document.createElement('canvas'); c.width = w; c.height = h; return c; }
function tex(c, rep = 1) {
  const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace;
  t.wrapS = t.wrapT = THREE.RepeatWrapping; t.repeat.set(rep, rep); t.anisotropy = 4; return t;
}

export function grassTexture() {
  const c = cv(512), g = c.getContext('2d'), R = rng(7);
  g.fillStyle = '#3a7438'; g.fillRect(0, 0, 512, 512);
  // bercak warna lembut
  for (let i = 0; i < 140; i++) {
    const x = R() * 512, y = R() * 512, r = 20 + R() * 60;
    const gr = g.createRadialGradient(x, y, 0, x, y, r);
    const col = R() < 0.5 ? 'rgba(48,110,52,' : 'rgba(110,170,70,';
    gr.addColorStop(0, col + (0.18 + R() * 0.2) + ')'); gr.addColorStop(1, col + '0)');
    g.fillStyle = gr;
    for (const ox of [-512, 0, 512]) for (const oy of [-512, 0, 512]) { g.save(); g.translate(ox, oy); g.beginPath(); g.arc(x, y, r, 0, 7); g.fill(); g.restore(); }
  }
  // helai rumput
  const cols = ['#356f33', '#4f9445', '#5fa64f', '#2a5f2e', '#6cb257'];
  for (let i = 0; i < 5200; i++) {
    const x = R() * 512, y = R() * 512, l = 3 + R() * 7, a = -Math.PI / 2 + (R() - 0.5) * 0.9;
    g.strokeStyle = cols[(R() * cols.length) | 0]; g.globalAlpha = 0.35 + R() * 0.5; g.lineWidth = 1 + R() * 1.2;
    g.beginPath(); g.moveTo(x, y); g.lineTo(x + Math.cos(a) * l, y + Math.sin(a) * l); g.stroke();
  }
  // bunga kecil
  g.globalAlpha = 0.9;
  for (let i = 0; i < 70; i++) { const x = R() * 512, y = R() * 512; g.fillStyle = ['#ffe680', '#ffffff', '#ff9ad0', '#b7e3ff'][(R() * 4) | 0]; g.beginPath(); g.arc(x, y, 1.5 + R() * 1.2, 0, 7); g.fill(); }
  g.globalAlpha = 1;
  return tex(c, 26);
}

export function stoneTexture() {
  const c = cv(512), g = c.getContext('2d'), R = rng(11);
  g.fillStyle = '#6f6a5a'; g.fillRect(0, 0, 512, 512);
  const cell = 64;
  for (let gy = -1; gy < 9; gy++) for (let gx = -1; gx < 9; gx++) {
    const off = (gy % 2) * cell / 2;
    const x = gx * cell + off + (R() - 0.5) * 10, y = gy * cell + (R() - 0.5) * 10;
    const w = cell - 6 - R() * 8, h = cell - 6 - R() * 8;
    const base = 150 + R() * 40, tint = R() * 14;
    const draw = (ox, oy) => {
      g.save(); g.translate(x + ox, y + oy);
      g.fillStyle = `rgb(${base + tint},${base + tint - 4},${base - 18})`;
      g.beginPath(); g.roundRect(3, 3, w, h, 12); g.fill();
      const gr = g.createLinearGradient(0, 0, w, h); gr.addColorStop(0, 'rgba(255,255,240,.28)'); gr.addColorStop(0.6, 'rgba(255,255,255,0)'); gr.addColorStop(1, 'rgba(0,0,0,.25)');
      g.fillStyle = gr; g.fill();
      g.strokeStyle = 'rgba(40,36,28,.55)'; g.lineWidth = 3; g.stroke();
      for (let k = 0; k < 6; k++) { g.fillStyle = `rgba(80,74,60,${0.15 + R() * 0.2})`; g.beginPath(); g.arc(8 + R() * (w - 10), 8 + R() * (h - 10), 1 + R() * 3, 0, 7); g.fill(); }
      g.restore();
    };
    for (const ox of [0, 512]) for (const oy of [0, 512]) draw(ox - (x > 256 ? 512 : 0), oy - (y > 256 ? 512 : 0));
  }
  // lumut di sela batu
  for (let i = 0; i < 400; i++) { g.fillStyle = `rgba(80,140,60,${R() * 0.35})`; g.beginPath(); g.arc(R() * 512, R() * 512, 1 + R() * 3, 0, 7); g.fill(); }
  return tex(c);
}

export function basePlateTexture(team) {
  const c = cv(1024), g = c.getContext('2d');
  const col = team ? ['#ff5a66', '#7a1b25'] : ['#4dc3ff', '#123c78'];
  g.translate(512, 512);
  const st = stoneTexture().image;
  g.save(); g.beginPath(); g.arc(0, 0, 510, 0, 7); g.clip(); g.drawImage(st, -512, -512); g.drawImage(st, 0, -512); g.drawImage(st, -512, 0); g.drawImage(st, 0, 0); g.restore();
  for (const [r, w, a] of [[500, 18, 0.9], [420, 8, 0.7], [250, 12, 0.85], [160, 6, 0.6]]) {
    g.strokeStyle = col[1]; g.globalAlpha = a; g.lineWidth = w + 6; g.beginPath(); g.arc(0, 0, r, 0, 7); g.stroke();
    g.strokeStyle = col[0]; g.lineWidth = w; g.beginPath(); g.arc(0, 0, r, 0, 7); g.stroke();
  }
  g.globalAlpha = 0.8; g.strokeStyle = col[0]; g.lineWidth = 6;
  for (let i = 0; i < 12; i++) { const a = i / 12 * Math.PI * 2; g.beginPath(); g.moveTo(Math.cos(a) * 260, Math.sin(a) * 260); g.lineTo(Math.cos(a) * 410, Math.sin(a) * 410); g.stroke(); }
  g.globalAlpha = 1;
  const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = 4; return t;
}

export function blobTexture() {
  const c = cv(128), g = c.getContext('2d'), gr = g.createRadialGradient(64, 64, 0, 64, 64, 64);
  gr.addColorStop(0, 'rgba(0,0,0,.55)'); gr.addColorStop(0.6, 'rgba(0,0,0,.3)'); gr.addColorStop(1, 'rgba(0,0,0,0)');
  g.fillStyle = gr; g.fillRect(0, 0, 128, 128);
  const t = new THREE.CanvasTexture(c); return t;
}
export function glowTexture() {
  const c = cv(128), g = c.getContext('2d'), gr = g.createRadialGradient(64, 64, 0, 64, 64, 64);
  gr.addColorStop(0, 'rgba(255,255,255,1)'); gr.addColorStop(0.25, 'rgba(255,255,255,.7)'); gr.addColorStop(1, 'rgba(255,255,255,0)');
  g.fillStyle = gr; g.fillRect(0, 0, 128, 128);
  return new THREE.CanvasTexture(c);
}
export function ringTexture() {
  const c = cv(256), g = c.getContext('2d');
  const gr = g.createRadialGradient(128, 128, 60, 128, 128, 128);
  gr.addColorStop(0, 'rgba(255,255,255,0)'); gr.addColorStop(0.75, 'rgba(255,255,255,.15)'); gr.addColorStop(0.93, 'rgba(255,255,255,1)'); gr.addColorStop(1, 'rgba(255,255,255,0)');
  g.fillStyle = gr; g.fillRect(0, 0, 256, 256);
  return new THREE.CanvasTexture(c);
}
// Toon ramp 3 tingkat.
export function toonRamp() {
  const d = new Uint8Array([90, 90, 90, 255, 170, 170, 170, 255, 255, 255, 255, 255]);
  const t = new THREE.DataTexture(d, 3, 1, THREE.RGBAFormat); t.minFilter = t.magFilter = THREE.NearestFilter; t.needsUpdate = true; return t;
}

// Normal map dari kecerahan tekstur warna (untuk relief batu dan rumput di bawah cahaya PBR).
export function normalFrom(src, strength = 2) {
  const s = src.image, w = s.width, h = s.height, d = s.getContext('2d').getImageData(0, 0, w, h).data;
  const H = new Float32Array(w * h);
  for (let i = 0; i < w * h; i++) H[i] = (d[i * 4] * 0.3 + d[i * 4 + 1] * 0.59 + d[i * 4 + 2] * 0.11) / 255;
  const c = cv(w, h), o = c.getContext('2d'), img = o.createImageData(w, h), at = (x, y) => H[((y + h) % h) * w + ((x + w) % w)];
  for (let y = 0; y < h; y++) for (let x = 0; x < w; x++) {
    const dx = (at(x + 1, y) - at(x - 1, y)) * strength, dy = (at(x, y + 1) - at(x, y - 1)) * strength, l = Math.hypot(dx, dy, 1), i = (y * w + x) * 4;
    img.data[i] = (-dx / l * 0.5 + 0.5) * 255; img.data[i + 1] = (dy / l * 0.5 + 0.5) * 255; img.data[i + 2] = (1 / l * 0.5 + 0.5) * 255; img.data[i + 3] = 255;
  }
  o.putImageData(img, 0, 0);
  const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.NoColorSpace; t.wrapS = t.wrapT = THREE.RepeatWrapping; t.repeat.copy(src.repeat); t.anisotropy = 4;
  return t;
}

// Lingkaran sihir (orisinal): cincin ganda, tanda jam, segi enam, dan guratan rune. Putih, diwarnai material.
export function runeTexture(seed = 3) {
  const c = cv(512), g = c.getContext('2d'), R = rng(seed), C = 256;
  g.strokeStyle = '#fff'; g.fillStyle = '#fff'; g.lineCap = 'round';
  const circ = (r, w, a = 1) => { g.globalAlpha = a; g.lineWidth = w; g.beginPath(); g.arc(C, C, r, 0, 7); g.stroke(); };
  circ(246, 6); circ(228, 2.5); circ(160, 4); circ(146, 1.5, 0.8); circ(70, 3);
  g.globalAlpha = 1;
  for (let i = 0; i < 48; i++) { const a = i / 48 * Math.PI * 2, l = i % 4 ? 8 : 16; g.lineWidth = i % 4 ? 2 : 4; g.beginPath(); g.moveTo(C + Math.cos(a) * 228, C + Math.sin(a) * 228); g.lineTo(C + Math.cos(a) * (228 - l), C + Math.sin(a) * (228 - l)); g.stroke(); }
  // rune di pita luar
  for (let i = 0; i < 16; i++) {
    const a = i / 16 * Math.PI * 2 + 0.1; g.save(); g.translate(C + Math.cos(a) * 192, C + Math.sin(a) * 192); g.rotate(a + Math.PI / 2); g.lineWidth = 3;
    g.beginPath(); for (let k = 0; k < 4; k++) { const x = (R() - 0.5) * 22, y = (R() - 0.5) * 26; k ? g.lineTo(x, y) : g.moveTo(x, y); } g.stroke(); g.restore();
  }
  // dua segitiga (heksagram) dan jari-jari
  g.lineWidth = 3.5;
  for (const off of [0, Math.PI / 3]) { g.beginPath(); for (let k = 0; k <= 3; k++) { const a = off + k * Math.PI * 2 / 3 - Math.PI / 2; const x = C + Math.cos(a) * 160, y = C + Math.sin(a) * 160; k ? g.lineTo(x, y) : g.moveTo(x, y); } g.stroke(); }
  g.lineWidth = 1.5; g.globalAlpha = 0.7; for (let i = 0; i < 12; i++) { const a = i / 12 * Math.PI * 2; g.beginPath(); g.moveTo(C + Math.cos(a) * 70, C + Math.sin(a) * 70); g.lineTo(C + Math.cos(a) * 146, C + Math.sin(a) * 146); g.stroke(); }
  // inti bercahaya lembut
  g.globalAlpha = 1; const gr = g.createRadialGradient(C, C, 0, C, C, 90); gr.addColorStop(0, 'rgba(255,255,255,.55)'); gr.addColorStop(1, 'rgba(255,255,255,0)'); g.fillStyle = gr; g.beginPath(); g.arc(C, C, 90, 0, 7); g.fill();
  const t = new THREE.CanvasTexture(c); t.anisotropy = 4; return t;
}
// Guratan memanjang (jejak dash, tebasan): terang di tengah, pudar ke tepi dan ke belakang.
export function streakTexture() {
  const c = cv(256, 64), g = c.getContext('2d');
  const lg = g.createLinearGradient(0, 0, 256, 0); lg.addColorStop(0, 'rgba(255,255,255,0)'); lg.addColorStop(0.7, 'rgba(255,255,255,.75)'); lg.addColorStop(1, 'rgba(255,255,255,1)');
  g.fillStyle = lg; g.fillRect(0, 0, 256, 64);
  g.globalCompositeOperation = 'destination-in';
  const vg = g.createLinearGradient(0, 0, 0, 64); vg.addColorStop(0, 'rgba(0,0,0,0)'); vg.addColorStop(0.5, 'rgba(0,0,0,1)'); vg.addColorStop(1, 'rgba(0,0,0,0)');
  g.fillStyle = vg; g.fillRect(0, 0, 256, 64);
  return new THREE.CanvasTexture(c);
}
// Retakan tanah bercahaya (untuk hantaman).
export function crackTexture(seed = 5) {
  const c = cv(256), g = c.getContext('2d'), R = rng(seed), C = 128;
  g.strokeStyle = '#fff'; g.lineCap = 'round';
  for (let i = 0; i < 11; i++) {
    let a = i / 11 * Math.PI * 2 + R() * 0.4, x = C, y = C, w = 7;
    g.beginPath(); g.moveTo(x, y);
    for (let k = 0; k < 7; k++) { a += (R() - 0.5) * 0.7; const l = 10 + R() * 12; x += Math.cos(a) * l; y += Math.sin(a) * l; g.lineWidth = w; g.lineTo(x, y); w *= 0.8; }
    g.stroke();
  }
  const gr = g.createRadialGradient(C, C, 0, C, C, 50); gr.addColorStop(0, 'rgba(255,255,255,.8)'); gr.addColorStop(1, 'rgba(255,255,255,0)'); g.fillStyle = gr; g.fillRect(0, 0, 256, 256);
  return new THREE.CanvasTexture(c);
}
