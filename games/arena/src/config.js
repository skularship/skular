// Data game Skular Arena v0.5. Satuan jarak = unit dunia (hero setinggi ~2.2 unit).
export const MAP_HALF = 60;
export const MATCH_TARGET = 8 * 60;
export const WAVE_EVERY = 30;
export const FIRST_WAVE = 8;
export const SUPER_MINION_AT = 7.5 * 60;
export const LORD_AT = 4 * 60;
export const TURTLE_AT = 90;

// Markas: biru kiri bawah, merah kanan atas (x kanan, z ke bawah layar).
export const BASES = [
  { x: -51, z: 51, crystal: { x: -50.5, z: 50.5 }, fountain: { x: -55, z: 55 } },
  { x: 51, z: -51, crystal: { x: 50.5, z: -50.5 }, fountain: { x: 55, z: -55 } },
];

// Lane dari sisi biru ke sisi merah.
export const LANES = {
  top: [[-50, 41], [-50, -50], [41, -50]],
  mid: [[-43, 43], [43, -43]],
  bot: [[-41, 50], [50, 50], [50, -41]],
};
export const LANE_W = 8.5;
export const RIVER = { pts: [[-58, -58], [-30, -27], [-12, -13], [0, 0], [13, 12], [27, 30], [58, 58]], w: 10 };

// ---------- Tata letak hutan ----------
// Ditulis untuk wilayah Barat (hutan atas tim biru), lalu dicerminkan.
const WEST = {
  walls: [
    { a: [-40, -24], b: [-40, -7], r: 2.6 },
    { a: [-40, 7], b: [-40, 24], r: 2.6 },
    { a: [-27, -3], b: [-24, 4], r: 3.4 },
    { a: [-33, -21], b: [-28, -17], r: 2.2 },
    { a: [-36, 18], b: [-34, 23], r: 2.0 },
    { a: [-19, 2], b: [-17, 6], r: 1.8 },
  ],
  bushes: [[-43, 0, 3], [-20, -12, 2.6], [-14, -4, 2.2], [-39, 29, 2.2], [-22, 12, 2.2]],
  camps: [{ k: 'buffA', x: -33, z: -8 }, { k: 'small', x: -32, z: 13 }, { k: 'small', x: -18, z: -1 }],
};
const reflect = ([x, z]) => [-z, -x]; // Barat -> Selatan (cermin terhadap garis mid)
const rot = ([x, z]) => [-x, -z]; // sisi biru -> sisi merah
function mapRegion(R, f, campKinds) {
  return {
    walls: R.walls.map(w => ({ a: f(w.a), b: f(w.b), r: w.r })),
    bushes: R.bushes.map(([x, z, r]) => [...f([x, z]), r]),
    camps: R.camps.map((c, i) => { const [x, z] = f([c.x, c.z]); return { k: campKinds ? campKinds[i] : c.k, x, z }; }),
  };
}
const SOUTH = mapRegion(WEST, reflect, ['buffB', 'small', 'small']);
const NORTH = mapRegion(SOUTH, rot);
const EAST = mapRegion(WEST, rot);
export const REGIONS = [WEST, SOUTH, NORTH, EAST];
export const WALLS = [...WEST.walls, ...SOUTH.walls, ...NORTH.walls, ...EAST.walls];
export const BUSHES = [...WEST.bushes, ...SOUTH.bushes, ...NORTH.bushes, ...EAST.bushes,
  [-6, -16, 2.2], [6, 16, 2.2], [-16, 6, 2.0], [16, -6, 2.0]];
export const CAMPS = [
  ...WEST.camps.map(c => ({ ...c, side: 0 })), ...SOUTH.camps.map(c => ({ ...c, side: 0 })),
  ...NORTH.camps.map(c => ({ ...c, side: 1 })), ...EAST.camps.map(c => ({ ...c, side: 1 })),
  { k: 'turtle', x: 26, z: 25, side: 2 }, { k: 'lord', x: -26, z: -25, side: 2 },
  // v0.8: Roh Sungai di dua sisi sungai (mendorong rotasi ke lane samping)
  { k: 'roh', x: -14, z: -14.5, side: 3 }, { k: 'roh', x: 14.5, z: 13.5, side: 3 },
];

export const MONSTERS = {
  small: { n: 'Kadal Batu', hp: 900, atk: 40, def: 10, gold: 55, xp: 70, r: 1.0, respawn: 50 },
  buffA: { n: 'Golem Ungu', hp: 2600, atk: 70, def: 20, gold: 140, xp: 170, r: 1.5, respawn: 90, buff: 'ungu' },
  buffB: { n: 'Golem Merah', hp: 2600, atk: 80, def: 20, gold: 140, xp: 170, r: 1.5, respawn: 90, buff: 'merah' },
  roh: { n: 'Roh Sungai', hp: 1300, atk: 0, def: 14, gold: 95, xp: 130, r: 0.9, respawn: 90 },
  turtle: { n: 'Kura Karang', hp: 5200, atk: 110, def: 30, gold: 160, teamGold: 120, xp: 260, r: 2.2, respawn: 120 },
  lord: { n: 'Naga Lord', hp: 9000, atk: 190, def: 40, gold: 220, teamGold: 160, xp: 400, r: 2.6, respawn: 150 },
};

// ---------- Hero orisinal ----------
// k: jenis skill. aim: bentuk indikator (line, dash, circle, self, cone).
export const HEROES = {
  arka: {
    id: 'arka', n: 'Arka', t: 'Pedang Fajar', role: 'FIGHTER', lane: 'top', atkIc: 'sword',
    hp: 2150, mp: 420, atk: 91, def: 22, mdef: 14, mag: 0, crit: 0, aspd: 0.95, range: 2.3, speed: 5.6, melee: true, dtype: 'phys',
    passive: { kind: 'combo', every: 3, ic: 'slash', n: 'Bara Pejuang', d: 'Tiap serangan dasar ke-3 menebas 160% dan memulihkan 3% HP maksimal.' },
    col: '#ff8a2a', col2: '#ffd36b',
    d: 'Petarung jarak dekat. Menerjang, berputar memulihkan HP, lalu melompat menghantam area.',
    sk: [
      { n: 'Tebasan Fajar', aim: 'dash', range: 7, w: 2.2, cd: 7, mp: 35, base: 150, sc: 1.0, knock: 2.2, ic: 'slash' },
      { n: 'Pusaran Bara', aim: 'self', rad: 3.6, cd: 9, mp: 40, base: 120, sc: 0.8, heal: 0.07, ic: 'spin' },
      { n: 'Perisai Fajar', aim: 'self', rad: 3.2, cd: 12, mp: 45, base: 110, sc: 0.6, shield: 0.16, sfx: 'arka1', ic: 'shield', d: 'Ledakan cahaya di sekitar, lalu perisai 16% HP maksimal selama 3 detik.' },
      { n: 'Hantaman Langit', aim: 'circle', range: 8, rad: 3.6, cd: 30, mp: 80, base: 340, sc: 1.6, air: 1.1, leap: 1, ic: 'slam', ult: 1, sfx: 'arka2' },
    ],
    build: ['sepatuPejuang', 'taring', 'kapak', 'tamengGema', 'mahkota', 'abadi'],
  },
  nyala: {
    id: 'nyala', n: 'Nyala', t: 'Penyihir Bintang', role: 'MAGE', lane: 'mid', atkIc: 'staff',
    hp: 1380, mp: 620, atk: 66, def: 12, mdef: 18, mag: 31, crit: 0, aspd: 0.85, range: 7.2, speed: 5.3, melee: false, magic: true, dtype: 'magic',
    passive: { kind: 'buff', ic: 'orb', n: 'Gema Bintang', d: 'Setelah memakai skill, serangan dasar berikutnya (4 dtk) menambah damage magic 60 + 70% kekuatan magic.' },
    col: '#9b5cff', col2: '#7ff0ff',
    d: 'Penyihir burst. Bola nova jarak jauh, lingkar beku memperlambat, hujan meteor menghabisi tim.',
    sk: [
      { n: 'Bola Nova', aim: 'line', range: 10.5, w: 1.4, cd: 4.5, mp: 40, base: 235, sc: 1.4, burst: 0.3, ic: 'orb', proj: 1 },
      { n: 'Lingkar Beku', aim: 'circle', range: 8.5, rad: 3.0, cd: 9, mp: 60, base: 190, sc: 1.1, slow: 0.45, slowDur: 2, delay: 0.55, ic: 'frost' },
      { n: 'Rantai Petir', aim: 'line', range: 9.5, w: 1.2, cd: 8, mp: 55, base: 170, sc: 1.0, chain: 2, sil: 1, ic: 'staffI', proj: 1, sfx: 'nyala0', d: 'Petir lurus; saat kena, melompat ke 2 musuh terdekat dengan 70% damage.' },
      { n: 'Hujan Meteor', aim: 'circle', range: 9.5, rad: 4.4, cd: 34, mp: 110, base: 190, sc: 0.9, hits: 3, delay: 0.7, ic: 'meteor', ult: 1, sfx: 'nyala2' },
    ],
    build: ['sepatuPenyihir', 'jimat', 'tongkatPetir', 'kristalVampir', 'bukuNyala', 'jubahSenja'],
  },
  sentra: {
    id: 'sentra', n: 'Sentra', t: 'Pemburu Angin', role: 'MARKSMAN', lane: 'bot', atkIc: 'bow',
    hp: 1396, mp: 400, atk: 103, def: 12, mdef: 12, mag: 0, crit: 0.15, aspd: 1.15, range: 7.8, speed: 5.5, melee: false, dtype: 'phys',
    passive: { kind: 'every', every: 4, ic: 'lens', n: 'Mata Elang', d: 'Peluang crit 15%. Tiap serangan dasar ke-4 pasti crit (175%).' },
    col: '#1ed3b4', col2: '#e9fff8',
    d: 'Penembak jitu. Panah tembus, lompatan angin menguatkan serangan, badai panah berbentuk kipas.',
    sk: [
      { n: 'Panah Tembus', aim: 'line', range: 11, w: 1.2, cd: 6.5, mp: 35, base: 170, sc: 1.0, slow: 0.3, slowDur: 1.5, ic: 'pierce', proj: 1 },
      { n: 'Langkah Angin', aim: 'dash', range: 5, w: 1.4, cd: 10, mp: 40, base: 0, sc: 0, haste: 3, ic: 'wind' },
      { n: 'Jebakan Angin', aim: 'circle', range: 9, rad: 2.4, cd: 11, mp: 45, base: 120, sc: 0.7, delay: 0.45, stun: 0.7, slow: 0.4, slowDur: 1.5, ic: 'wind', sfx: 'sentra0', d: 'Pusaran angin meledak setelah jeda singkat: menahan musuh 0,7 detik lalu memperlambat.' },
      { n: 'Badai Panah', aim: 'cone', range: 9.5, ang: 70, cd: 30, mp: 90, base: 85, sc: 0.55, waves: 5, ic: 'volley', ult: 1, sfx: 'sentra2' },
    ],
    build: ['sepatu', 'busur', 'belatiAngin', 'pedangBadai', 'tombakBara', 'taring'],
  },
  // ---- v0.7: 4 hero orisinal baru ----
  kelam: {
    id: 'kelam', n: 'Kelam', t: 'Bayang Senyap', role: 'ASSASSIN', lane: 'jungle', atkIc: 'claw',
    hp: 1611, mp: 380, atk: 104, def: 16, mdef: 12, mag: 0, crit: 0.05, aspd: 1.0, range: 2.1, speed: 5.9, melee: true, dtype: 'phys',
    passive: { kind: 'every', every: 3, ic: 'fang', n: 'Tanda Bayang', d: 'Tiap serangan dasar ke-3 menimbulkan damage tambahan 9% dari HP target yang hilang.' },
    col: '#8a4dff', col2: '#d2b8ff',
    d: 'Assassin bayangan. Menerjang sambil meninggalkan bayangan, kembali ke bayangan untuk kabur, lalu menghilang dan menebas target berkali-kali.',
    sk: [
      { n: 'Tusukan Bayang', aim: 'dash', range: 6.5, w: 2.0, cd: 8, mp: 35, base: 140, sc: 0.95, ic: 'claw', sfx: 'arka0', d: 'Menerjang dan meninggalkan bayangan di titik awal selama 6 detik.' },
      { n: 'Pulang Bayang', aim: 'self', rad: 3.0, cd: 9, mp: 30, base: 120, sc: 0.7, ic: 'cloak', sfx: 'arka1', d: 'Berpindah ke bayangan (kalau ada), lalu meledakkan bayangan di sekitar.' },
      { n: 'Kabut Kelam', aim: 'circle', range: 7, rad: 2.8, cd: 11, mp: 45, base: 150, sc: 0.8, delay: 0.35, slow: 0.4, slowDur: 1.8, ic: 'drop', sfx: 'nyala1', d: 'Kabut gelap meledak dan memperlambat 40%.' },
      { n: 'Seribu Bayang', aim: 'circle', range: 6.5, rad: 1.2, cd: 32, mp: 80, base: 95, sc: 0.55, hits: 6, burst: 0.35, ic: 'fang', ult: 1, sfx: 'arka2', d: 'Menghilang (kebal) lalu menebas target 6 kali dari segala arah.' },
    ],
    build: ['sepatuPejuang', 'taring', 'pedangBadai', 'tombakBara', 'kapak', 'abadi'],
  },
  bayu: {
    id: 'bayu', n: 'Bayu', t: 'Penari Dinding', role: 'ASSASSIN', lane: 'jungle', atkIc: 'blade',
    hp: 1560, mp: 360, atk: 98, def: 15, mdef: 12, mag: 0, crit: 0.05, aspd: 1.1, range: 2.1, speed: 6.0, melee: true, dtype: 'phys',
    passive: { kind: 'stack', max: 3, ic: 'wind', n: 'Angin Lincah', d: 'Tiap skill memberi 1 tumpukan (maks 3). Serangan dasar menghabiskan tumpukan: +35 damage +25% serangan per tumpukan.' },
    col: '#2fd06a', col2: '#eaffd0',
    d: 'Assassin lincah. Lompatan yang menabrak dinding hampir langsung siap lagi, tebasan silang, dan badai daun yang membuatnya kebal.',
    sk: [
      { n: 'Lompat Dinding', aim: 'dash', range: 6, w: 1.8, cd: 9, mp: 30, base: 120, sc: 0.8, wallReset: 1, ic: 'wind', sfx: 'sentra1', d: 'Menerjang. Kalau berhenti karena menabrak dinding, cooldown tinggal 35%.' },
      { n: 'Tebasan Silang', aim: 'cone', range: 3.8, ang: 110, cd: 6, mp: 30, base: 150, sc: 0.9, burst: 0.3, ic: 'blade', sfx: 'arka1', d: 'Tebasan kipas lebar di depan.' },
      { n: 'Rantai Angin', aim: 'dash', range: 5, w: 2.0, cd: 10, mp: 35, base: 110, sc: 0.7, slow: 0.35, slowDur: 1.5, ic: 'claw', sfx: 'arka0', d: 'Terjangan kedua yang memperlambat musuh yang dilewati.' },
      { n: 'Badai Daun', aim: 'self', rad: 4.2, cd: 30, mp: 75, base: 85, sc: 0.5, waves: 5, ic: 'spin', ult: 1, sfx: 'arka2', d: 'Berputar kebal selama 1,2 detik, menyerang 5 kali di sekitar.' },
    ],
    build: ['sepatuPejuang', 'belatiAngin', 'pedangBadai', 'taring', 'tombakBara', 'abadi'],
  },
  sekar: {
    id: 'sekar', n: 'Sekar', t: 'Pedang Kelopak', role: 'FIGHTER', lane: 'top', atkIc: 'sword',
    hp: 1960, mp: 400, atk: 91, def: 20, mdef: 14, mag: 0, crit: 0, aspd: 1.0, range: 2.3, speed: 5.6, melee: true, dtype: 'phys',
    passive: { kind: 'buff', ic: 'heart', n: 'Tarian Kelopak', d: 'Setelah memakai skill, serangan dasar berikutnya (4 dtk) memberi 145% damage dan memulihkan 4% HP maksimal.' },
    col: '#ff4f8a', col2: '#ffd0e0',
    d: 'Petarung pedang. Menangkis serangan lalu membalas dengan terjangan, pusaran kelopak, dan tebasan panjang yang meledak.',
    sk: [
      { n: 'Tangkis', aim: 'self', rad: 2.6, cd: 10, mp: 30, base: 170, sc: 1.0, parry: 0.9, ic: 'shield', sfx: 'arka1', d: 'Siaga 0,9 detik. Serangan yang kena ditangkis, lalu Sekar menerjang balik dan memingsankan 0,6 detik.' },
      { n: 'Terjangan Kelopak', aim: 'dash', range: 6.5, w: 2.2, cd: 8, mp: 35, base: 140, sc: 0.9, ic: 'slash', sfx: 'arka0' },
      { n: 'Pusaran Kelopak', aim: 'self', rad: 3.4, cd: 10, mp: 40, base: 130, sc: 0.75, slow: 0.3, slowDur: 1.5, ic: 'spin', sfx: 'arka1', d: 'Pusaran pedang yang memperlambat 30%.' },
      { n: 'Kelopak Terakhir', aim: 'dash', range: 9, w: 2.6, cd: 32, mp: 85, base: 300, sc: 1.4, air: 0.8, ic: 'sword', ult: 1, sfx: 'arka2', d: 'Tebasan menembus jauh. Jejaknya meledak 0,6 detik kemudian dan memingsankan.' },
    ],
    build: ['sepatuPejuang', 'taring', 'kapak', 'tamengGema', 'mahkota', 'abadi'],
  },
  rangga: {
    id: 'rangga', n: 'Rangga', t: 'Penembak Lari', role: 'MARKSMAN', lane: 'bot', atkIc: 'spear',
    hp: 1365, mp: 380, atk: 100, def: 13, mdef: 12, mag: 0, crit: 0.1, aspd: 1.2, range: 7.2, speed: 5.7, melee: false, dtype: 'phys',
    passive: { kind: 'every', every: 3, ic: 'spear', n: 'Peluru Lincah', d: 'Tiap serangan dasar ke-3 memberi 160% damage dan memperlambat 20%. Menembak sambil berlari tanpa melambat.' },
    col: '#ffb02e', col2: '#fff1c2',
    d: 'Penembak yang terus bergerak. Lompat sambil menembak, peluru pecah, granat asap, dan hujan peluru beruntun.',
    sk: [
      { n: 'Lompat Tembak', aim: 'dash', range: 4.5, w: 1.4, cd: 9, mp: 30, base: 0, sc: 0, haste: 3, ic: 'boot', sfx: 'sentra1', d: 'Lompat pendek. Serangan berikutnya langsung siap dan kecepatan serang naik 3 detik.' },
      { n: 'Peluru Pecah', aim: 'line', range: 10, w: 1.8, cd: 6, mp: 35, base: 160, sc: 0.95, knock: 2.4, ic: 'pierce', proj: 1, sfx: 'sentra0' },
      { n: 'Granat Asap', aim: 'circle', range: 8.5, rad: 2.8, cd: 11, mp: 40, base: 130, sc: 0.7, delay: 0.5, slow: 0.45, slowDur: 2, ic: 'drop', sfx: 'nyala1', d: 'Granat meledak setelah 0,5 detik dan memperlambat 45%.' },
      { n: 'Hujan Peluru', aim: 'cone', range: 9, ang: 55, cd: 28, mp: 85, base: 62, sc: 0.42, waves: 9, gap: 0.16, ic: 'volley', ult: 1, sfx: 'sentra2', d: 'Menembak 9 gelombang peluru beruntun ke arah kipas.' },
    ],
    build: ['sepatu', 'busur', 'belatiAngin', 'pedangBadai', 'tombakBara', 'taring'],
  },
  // ---- v0.8: 11 hero orisinal baru (archetype saja; nama, rupa, dan skill milik Skular). Skill memakai mesin generik (k: 'g...') di skills.js ----
  retak: {
    id: 'retak', n: 'Retak', t: 'Pembelah Ruang', role: 'ASSASSIN', lane: 'jungle', atkIc: 'claw', price: { koin: 12000, ber: 299 },
    hp: 1450, mp: 380, atk: 94, def: 15, mdef: 12, mag: 0, crit: 0.05, aspd: 1.0, range: 2.1, speed: 5.9, melee: true, dtype: 'phys',
    passive: { kind: 'every', every: 4, mult: 1.5, missing: 0.05, ic: 'gem', n: 'Serpih Ruang', d: 'Tiap serangan dasar ke-4 memberi 150% damage + 5% HP target yang hilang.' },
    col: '#4dd2ff', col2: '#d6f6ff',
    d: 'Assassin celah dimensi. Membuka celah sambil menerjang, kembali lewat celah, lalu membelah ruang dalam garis panjang.',
    sk: [
      { n: 'Celah Retak', k: 'gDash', mark: 1, aim: 'dash', range: 6.5, w: 2.0, cd: 8, mp: 35, base: 135, sc: 0.95, ic: 'claw', sfx: 'arka0', d: 'Menerjang dan meninggalkan celah selama 6 detik.' },
      { n: 'Lewat Celah', k: 'gBack', aim: 'self', rad: 3, cd: 10, mp: 30, base: 120, sc: 0.7, ic: 'cloak', sfx: 'arka1', d: 'Kembali ke celah (kalau ada) dan meledakkannya.' },
      { n: 'Tebasan Bertingkat', k: 'gCone', aim: 'cone', range: 3.8, ang: 100, cd: 7, mp: 30, base: 150, sc: 0.9, slow: 0.3, slowDur: 1.2, ic: 'blade', sfx: 'arka1' },
      { n: 'Patahan Dimensi', k: 'gRift', aim: 'dash', range: 10, w: 2.8, cd: 32, mp: 80, base: 290, sc: 1.35, stun: 0.6, sil: 1.2, ic: 'gem', ult: 1, sfx: 'arka2', d: 'Membelah ruang 10 meter; jejaknya meledak dan memingsankan.' },
    ],
    build: ['sepatuPejuang', 'taring', 'pedangBadai', 'tombakBara', 'kapak', 'abadi'],
  },
  obsidi: {
    id: 'obsidi', n: 'Obsidi', t: 'Penyihir Kristal', role: 'MAGE', lane: 'mid', atkIc: 'staff', price: { koin: 12000, ber: 299 },
    hp: 1420, mp: 640, atk: 64, def: 12, mdef: 18, mag: 45, crit: 0, aspd: 0.85, range: 7.0, speed: 5.3, melee: false, magic: true, dtype: 'magic',
    passive: { kind: 'every', every: 3, splash: 2.4, ic: 'gem', n: 'Pecahan Hitam', d: 'Tiap serangan dasar ke-3 pecah, mengenai musuh di sekitar target (60 + 50% magic).' },
    col: '#6a4cff', col2: '#c9bbff',
    d: 'Penyihir kristal gelap. Pecahan yang meledak berantai, penjara kristal, dan hujan obsidian.',
    sk: [
      { n: 'Pecahan Berantai', k: 'gBolt', aim: 'line', range: 10, w: 1.3, cd: 5, mp: 40, base: 210, sc: 1.3, chain: 2, ic: 'gem', proj: 1, sfx: 'nyala0' },
      { n: 'Ladang Kristal', k: 'gZone', aim: 'circle', range: 8.5, rad: 2.8, cd: 9, mp: 55, base: 120, sc: 0.75, hits: 2, delay: 0.5, slow: 0.35, slowDur: 1.5, ic: 'frost', sfx: 'nyala1' },
      { n: 'Penjara Kristal', k: 'gZone', aim: 'circle', range: 8, rad: 2.2, cd: 12, mp: 60, base: 140, sc: 0.8, delay: 0.65, stun: 1.0, ic: 'shield', sfx: 'nyala1', d: 'Kristal muncul setelah 0,65 detik dan mengurung musuh 1 detik.' },
      { n: 'Hujan Obsidian', k: 'gZone', aim: 'circle', range: 9.5, rad: 4.2, cd: 34, mp: 110, base: 160, sc: 0.8, hits: 4, delay: 0.6, ic: 'meteor', ult: 1, sfx: 'nyala2' },
    ],
    build: ['sepatuPenyihir', 'jimat', 'tongkatPetir', 'kristalVampir', 'bukuNyala', 'jubahSenja'],
  },
  wanara: {
    id: 'wanara', n: 'Wanara', t: 'Kera Bayang', role: 'FIGHTER', lane: 'top', atkIc: 'spear', price: { koin: 15000, ber: 399 },
    hp: 1950, mp: 360, atk: 99, def: 19, mdef: 13, mag: 0, crit: 0, aspd: 1.05, range: 2.4, speed: 5.7, melee: true, dtype: 'phys',
    passive: { kind: 'every', every: 3, mult: 2.0, ic: 'claw', n: 'Bayang Meniru', d: 'Tiap serangan dasar ke-3 ditiru bayangan kera: total 200% damage.' },
    col: '#e0a030', col2: '#fff0c0',
    d: 'Petarung tongkat. Melompat menghantam, memanggil bayangan yang meniru serangan, lalu membelah diri jadi tiga untuk mengeroyok satu target.',
    sk: [
      { n: 'Lompatan Kera', k: 'gLeap', aim: 'circle', range: 7, rad: 2.4, cd: 9, mp: 35, base: 140, sc: 0.9, air: 0.5, ic: 'slam', sfx: 'arka2' },
      { n: 'Bayangan Kera', k: 'gBuff', aim: 'self', rad: 3, cd: 11, mp: 30, base: 0, sc: 0, echo: 4, aspd: 3, ic: 'claw', sfx: 'arka1', d: '4 serangan dasar berikutnya ditiru bayangan (+60%), kecepatan serang naik 3 detik.' },
      { n: 'Putaran Tongkat', k: 'gAoe', aim: 'self', rad: 3.4, cd: 9, mp: 35, base: 125, sc: 0.75, heal: 0.06, ic: 'spin', sfx: 'arka1' },
      { n: 'Tiga Wujud Bayang', k: 'gClone', aim: 'self', rad: 3, cd: 38, mp: 80, base: 0, sc: 0, dur: 8, mul: 0.45, n2: 2, ic: 'volley', ult: 1, sfx: 'arka2', d: 'Membelah diri jadi 3 selama 8 detik: 2 klon bayangan menyerang target yang sama dengan Wanara (45% serangan) dan ikut menghantam tiap Wanara memakai skill.' },
    ],
    build: ['sepatuPejuang', 'taring', 'kapak', 'tamengGema', 'mahkota', 'abadi'],
  },
  ratri: {
    id: 'ratri', n: 'Ratri', t: 'Putri Senja', role: 'FIGHTER', lane: 'top', atkIc: 'orb', price: { koin: 18000, ber: 449 },
    hp: 1824, mp: 420, atk: 72, def: 19, mdef: 16, mag: 44, crit: 0, aspd: 1.0, range: 2.3, speed: 5.7, melee: true, magic: true, dtype: 'magic',
    passive: { kind: 'every', every: 3, mult: 1.4, magicBonus: 0.5, ic: 'orb', n: 'Tenaga Senja', d: 'Tiap serangan dasar ke-3 memberi tambahan damage magic 50% kekuatan magic.' },
    col: '#c04cff', col2: '#f0c8ff',
    d: 'Petarung sihir. Gelombang energi, lompatan yang mengangkat musuh, terjangan, dan ledakan senja yang menerbangkan semua di sekitar.',
    sk: [
      { n: 'Gelombang Senja', k: 'gArrow', aim: 'line', range: 8, w: 1.6, cd: 6, mp: 35, base: 170, sc: 1.0, slow: 0.3, slowDur: 1.2, ic: 'orb', sfx: 'nyala0' },
      { n: 'Lompat Ungu', k: 'gLeap', aim: 'circle', range: 6.5, rad: 2.2, cd: 10, mp: 40, base: 150, sc: 0.9, air: 0.7, ic: 'slam', sfx: 'arka2', d: 'Melompat; musuh di titik jatuh terlempar ke udara 0,7 detik.' },
      { n: 'Langkah Senja', k: 'gDash', aim: 'dash', range: 5.5, w: 2, cd: 8, mp: 30, base: 110, sc: 0.7, slow: 0.3, slowDur: 1.2, ic: 'wind', sfx: 'arka0' },
      { n: 'Ledakan Senja', k: 'gAoe', aim: 'self', rad: 3.8, cd: 30, mp: 80, base: 320, sc: 1.4, air: 1.0, ic: 'meteor', ult: 1, sfx: 'arka2', d: 'Ledakan besar di sekitar; semua musuh terangkat 1 detik.' },
    ],
    build: ['sepatuPenyihir', 'jimat', 'kristalVampir', 'tamengGema', 'bukuNyala', 'jubahSenja'],
  },
  kirana: {
    id: 'kirana', n: 'Kirana', t: 'Pemanah Kelopak', role: 'MARKSMAN', lane: 'bot', atkIc: 'bow', price: { koin: 15000, ber: 399 },
    hp: 1260, mp: 400, atk: 86, def: 12, mdef: 12, mag: 0, crit: 0.1, aspd: 1.15, range: 7.6, speed: 5.5, melee: false, dtype: 'phys',
    passive: { kind: 'every', every: 1, bounce: 0.33, ic: 'heart', n: 'Kelopak Memantul', d: 'Serangan dasar memantul ke 1 musuh lain di dekat target dengan 40% damage.' },
    col: '#ff7ab0', col2: '#ffe0ee',
    d: 'Penembak pantul. Mempercepat serangan, kipas kelopak, perisai, dan bunga penjara yang menahan musuh.',
    sk: [
      { n: 'Hujan Kelopak', k: 'gBuff', aim: 'self', rad: 3, cd: 12, mp: 35, base: 0, sc: 0, aspd: 4, ic: 'heart', sfx: 'sentra1', d: 'Kecepatan serang naik 4 detik.' },
      { n: 'Kipas Bunga', k: 'gCone', aim: 'cone', range: 7.5, ang: 60, cd: 7, mp: 40, base: 160, sc: 0.95, slow: 0.3, slowDur: 1.5, knock: 2, ic: 'volley', sfx: 'sentra0' },
      { n: 'Perisai Kelopak', k: 'gAoe', aim: 'self', rad: 0.1, cd: 14, mp: 40, base: 0, sc: 0, shield: 0.18, ic: 'shield', sfx: 'arka1', d: 'Perisai 18% HP maksimal selama 3 detik.' },
      { n: 'Bunga Penjara', k: 'gBolt', aim: 'line', range: 11, w: 1.5, cd: 30, mp: 85, base: 280, sc: 1.2, stun: 1.2, ic: 'heart', proj: 1, ult: 1, sfx: 'sentra2', d: 'Bunga terbang; musuh yang kena dan di sekitarnya tertahan 1,2 detik.' },
    ],
    build: ['sepatu', 'busur', 'belatiAngin', 'pedangBadai', 'tombakBara', 'taring'],
  },
  gardu: {
    id: 'gardu', n: 'Gardu', t: 'Roda Baja', role: 'TANK', lane: 'bot', atkIc: 'shield', price: { koin: 15000, ber: 399 },
    hp: 2820, mp: 380, atk: 86, def: 33, mdef: 22, mag: 0, crit: 0, aspd: 0.85, range: 2.3, speed: 5.5, melee: true, dtype: 'phys',
    passive: { kind: 'every', every: 99, dr: 0.25, ic: 'armor', n: 'Pelat Baja', d: 'Saat HP di bawah 40%, damage yang diterima berkurang 25%.' },
    col: '#7a8aa0', col2: '#e0e8f0',
    d: 'Tank baja. Menarik musuh dengan rantai, membanting, berlindung, lalu berubah jadi mobil taktis yang dikemudikan, menabrak, dan membawa satu rekan.',
    sk: [
      { n: 'Tarikan Rantai', k: 'gPull', aim: 'line', range: 8, w: 1.3, cd: 11, mp: 45, base: 120, sc: 0.6, stun: 0.6, ic: 'spear', sfx: 'sentra0', d: 'Rantai menarik musuh pertama yang kena ke depan Gardu.' },
      { n: 'Bantingan', k: 'gCone', aim: 'cone', range: 3.5, ang: 90, cd: 8, mp: 35, base: 130, sc: 0.7, air: 0.6, ic: 'slam', sfx: 'arka2' },
      { n: 'Pelindung Baja', k: 'gAoe', aim: 'self', rad: 3.2, cd: 12, mp: 40, base: 80, sc: 0.4, shield: 0.2, slow: 0.35, slowDur: 1.5, ic: 'armor', sfx: 'arka1' },
      { n: 'Kendaraan Taktis', k: 'gCar', aim: 'self', rad: 8, cd: 40, mp: 80, base: 260, sc: 1.0, ic: 'car', ult: 1, sfx: 'arka2', d: 'Berubah jadi mobil taktis lapis baja. Kemudikan dengan joystick (santai, berinersia). Wujud bertahan sampai menabrak sesuatu selain rekan dan minion (tembok, turet, monster, hero musuh). Tabrak hero musuh: damage besar + terhempas. 1 rekan terdekat ikut menumpang dan tetap menyerang. Skill berganti: Ngebut, Klakson, Drift, Turun.' },
    ],
    build: ['sepatuPejuang', 'tamengGema', 'mahkota', 'abadi', 'kapak', 'taring'],
  },
  gempar: {
    id: 'gempar', n: 'Gempar', t: 'Pemburu Dua Wujud', role: 'MARKSMAN', lane: 'jungle', atkIc: 'spear', price: { koin: 18000, ber: 449 },
    hp: 1580, mp: 360, atk: 104, def: 15, mdef: 13, mag: 0, crit: 0.05, aspd: 1.1, range: 6.5, speed: 5.6, melee: false, dtype: 'phys',
    passive: { kind: 'every', every: 99, ic: 'fang', n: 'Darah Pemburu', d: 'Wujud beruang: +15% serangan, +15 pertahanan, jarak dekat, memulihkan 2% HP per serangan.' },
    col: '#a06a3a', col2: '#ffe0b0',
    d: 'Pemburu yang berganti wujud: penembak jarak jauh atau beruang jarak dekat. Ultimate bisa dipakai bolak-balik.',
    sk: [
      { n: 'Jaring Pemburu', k: 'gArrow', aim: 'line', range: 9, w: 1.4, cd: 7, mp: 30, base: 150, sc: 0.9, slow: 0.45, slowDur: 1.6, ic: 'pierce', sfx: 'sentra0' },
      { n: 'Terkaman', k: 'gDash', aim: 'dash', range: 5, w: 2, cd: 7, mp: 30, base: 140, sc: 0.9, ic: 'claw', sfx: 'arka0' },
      { n: 'Tembakan Berat', k: 'gBolt', aim: 'line', range: 9, w: 1.4, cd: 8, mp: 35, base: 180, sc: 1.0, knock: 2.4, burst: 0.25, ic: 'spear', proj: 1, sfx: 'sentra0' },
      { n: 'Wujud Beruang', k: 'gForm', aim: 'self', rad: 3, cd: 6, mp: 0, base: 0, sc: 0, ic: 'fang', ult: 1, sfx: 'arka2', d: 'Berganti wujud penembak ↔ beruang (lihat pasif).' },
    ],
    build: ['sepatu', 'busur', 'pedangBadai', 'taring', 'tombakBara', 'abadi'],
  },
  baskara: {
    id: 'baskara', n: 'Baskara', t: 'Perisai Surya', role: 'TANK', lane: 'bot', atkIc: 'shield', price: { koin: 15000, ber: 399 },
    hp: 2480, mp: 400, atk: 70, def: 32, mdef: 24, mag: 0, crit: 0, aspd: 0.85, range: 2.3, speed: 5.4, melee: true, dtype: 'phys',
    passive: { kind: 'every', every: 99, dr: 0.15, regenFlat: 0.006, ic: 'crown', n: 'Panas Surya', d: 'Damage diterima -15% saat HP di bawah 40%, dan memulihkan 0,6% HP per detik.' },
    col: '#ffb020', col2: '#fff2c0',
    d: 'Tank matahari. Menghantam dari udara, menarik musuh, melindungi diri, lalu meledakkan matahari terbit yang memingsankan.',
    sk: [
      { n: 'Hantaman Fajar', k: 'gLeap', aim: 'circle', range: 7, rad: 2.6, cd: 10, mp: 40, base: 130, sc: 0.6, stun: 0.6, ic: 'slam', sfx: 'arka2' },
      { n: 'Tarikan Surya', k: 'gPull', aim: 'line', range: 7.5, w: 1.3, cd: 12, mp: 45, base: 110, sc: 0.5, stun: 0.5, ic: 'spear', sfx: 'sentra0' },
      { n: 'Perisai Surya', k: 'gAoe', aim: 'self', rad: 3.2, cd: 12, mp: 40, base: 90, sc: 0.4, shield: 0.22, slow: 0.3, slowDur: 1.5, ic: 'shield', sfx: 'arka1' },
      { n: 'Matahari Terbit', k: 'gAoe', aim: 'self', rad: 4.4, cd: 34, mp: 90, base: 260, sc: 0.9, air: 1.1, ic: 'crown', ult: 1, sfx: 'arka2', d: 'Ledakan surya di sekitar: musuh terlempar ke udara 1,1 detik.' },
    ],
    build: ['sepatuPejuang', 'tamengGema', 'mahkota', 'abadi', 'kapak', 'taring'],
  },
  tirta: {
    id: 'tirta', n: 'Tirta', t: 'Penjaga Mata Air', role: 'SUPPORT', lane: 'bot', atkIc: 'staff', price: { koin: 12000, ber: 299 },
    hp: 1596, mp: 600, atk: 60, def: 15, mdef: 20, mag: 32, crit: 0, aspd: 0.85, range: 6.8, speed: 5.4, melee: false, magic: true, dtype: 'magic',
    passive: { kind: 'every', every: 1, healAlly: 0.025, ic: 'drop', n: 'Percikan Pemulih', d: 'Tiap serangan dasar memulihkan rekan dengan HP terendah di dekatnya sebanyak 2,5% HP maksimalnya.' },
    col: '#3aa0ff', col2: '#d0ecff',
    d: 'Pendukung air. Bola air, pemulihan tim, pusaran yang memperlambat, dan gelombang pasang yang menahan musuh sekaligus memulihkan rekan.',
    sk: [
      { n: 'Bola Air', k: 'gBolt', aim: 'line', range: 9.5, w: 1.3, cd: 5, mp: 35, base: 170, sc: 1.0, slow: 0.3, ic: 'drop', proj: 1, sfx: 'nyala0' },
      { n: 'Air Pemulih', k: 'gHeal', aim: 'self', rad: 7, cd: 12, mp: 60, base: 0, sc: 0, heal: 0.12, hasteAll: 2.5, ic: 'regen', sfx: 'arka1', d: 'Memulihkan diri dan rekan di sekitar 12% HP maksimal + 60% magic, lalu gerak +35% selama 2,5 detik.' },
      { n: 'Pusaran Air', k: 'gZone', aim: 'circle', range: 8, rad: 3, cd: 10, mp: 50, base: 130, sc: 0.7, delay: 0.4, slow: 0.5, slowDur: 2, ic: 'wind', sfx: 'nyala1' },
      { n: 'Gelombang Pasang', k: 'gArrow', aim: 'line', range: 11, w: 3, cd: 34, mp: 100, base: 220, sc: 0.9, stun: 0.8, healAllies: 0.15, knock: 3, ic: 'wind', ult: 1, sfx: 'sentra2', d: 'Gelombang lebar menahan musuh 0,8 detik dan memulihkan semua rekan di dekat 15%.' },
    ],
    build: ['sepatuPenyihir', 'jimat', 'kristalVampir', 'jubahSenja', 'tamengGema', 'bukuNyala'],
  },
  lintang: {
    id: 'lintang', n: 'Lintang', t: 'Penembak Bintang', role: 'MAGE', lane: 'mid', atkIc: 'staff', price: { koin: 15000, ber: 399 },
    hp: 1420, mp: 600, atk: 64, def: 12, mdef: 17, mag: 45, crit: 0, aspd: 0.9, range: 7.4, speed: 5.4, melee: false, magic: true, dtype: 'magic',
    passive: { kind: 'buff', ic: 'staffI', n: 'Gema Rasi', d: 'Setelah memakai skill, serangan dasar berikutnya (4 dtk) menambah damage magic 60 + 70% magic.' },
    col: '#7aa8ff', col2: '#e6f0ff',
    d: 'Penyihir bintang jarak jauh. Sinar menembus, rasi yang menahan, langkah cahaya, dan hujan bintang berbentuk kipas.',
    sk: [
      { n: 'Sinar Rasi', k: 'gArrow', aim: 'line', range: 11, w: 1.3, cd: 5, mp: 40, base: 200, sc: 1.2, burst: 0.3, ic: 'staffI', sfx: 'nyala0' },
      { n: 'Rasi Penahan', k: 'gZone', aim: 'circle', range: 8.5, rad: 2.4, cd: 11, mp: 55, base: 140, sc: 0.8, delay: 0.7, stun: 1.1, sil: 1.5, ic: 'frost', sfx: 'nyala1' },
      { n: 'Langkah Cahaya', k: 'gDash', aim: 'dash', range: 5, w: 1.4, cd: 12, mp: 40, base: 0, sc: 0, ic: 'flicker', sfx: 'sentra1' },
      { n: 'Hujan Bintang', k: 'gVolley', aim: 'cone', range: 9.5, ang: 60, cd: 32, mp: 110, base: 110, sc: 0.55, waves: 5, gap: 0.25, ic: 'meteor', ult: 1, sfx: 'nyala2' },
    ],
    build: ['sepatuPenyihir', 'jimat', 'tongkatPetir', 'kristalVampir', 'bukuNyala', 'jubahSenja'],
  },
  pelita: {
    id: 'pelita', n: 'Pelita', t: 'Cahaya Penjaga', role: 'SUPPORT', lane: 'bot', atkIc: 'book', price: { koin: 18000, ber: 449 },
    hp: 1680, mp: 620, atk: 58, def: 16, mdef: 20, mag: 40, crit: 0, aspd: 0.85, range: 6.5, speed: 5.4, melee: false, magic: true, dtype: 'magic',
    passive: { kind: 'every', every: 99, aura: 0.01, ic: 'book', n: 'Nyala Kecil', d: 'Rekan di dekat Pelita memulihkan 1% HP maksimal per detik.' },
    col: '#ffe060', col2: '#fffbe0',
    d: 'Pendukung cahaya. Melindungi rekan dengan perisai, mengikat musuh, dan membuat tim kebal sesaat.',
    sk: [
      { n: 'Perisai Cahaya', k: 'gHeal', aim: 'self', rad: 7, cd: 11, mp: 55, base: 0, sc: 0, shieldAll: 0.14, buffAll: 4, ic: 'shield', sfx: 'arka1', d: 'Perisai 14% HP maksimal dan serangan +15% selama 4 detik untuk diri dan rekan di sekitar.' },
      { n: 'Tali Cahaya', k: 'gBolt', aim: 'line', range: 9, w: 1.3, cd: 10, mp: 50, base: 190, sc: 1.0, stun: 1.1, sil: 1, ic: 'book', proj: 1, sfx: 'nyala0' },
      { n: 'Lingkar Terang', k: 'gZone', aim: 'circle', range: 8, rad: 3, cd: 10, mp: 50, base: 130, sc: 0.7, delay: 0.4, slow: 0.4, slowDur: 1.5, ic: 'frost', sfx: 'nyala1' },
      { n: 'Cahaya Pelindung', k: 'gImmune', aim: 'self', rad: 8, cd: 40, mp: 100, base: 0, sc: 0, dur: 1.6, heal: 0.1, ic: 'crown', ult: 1, sfx: 'arka2', d: 'Diri dan rekan di sekitar kebal 1,6 detik dan pulih 10%.' },
    ],
    build: ['sepatuPenyihir', 'jimat', 'kristalVampir', 'jubahSenja', 'tamengGema', 'bukuNyala'],
  },
};
// Emblem (dipilih di Persiapan): atribut + 1 bakat.
export const EMBLEMS = {
  pejuang: { n: 'Pejuang', ic: 'armor', hp: 260, def: 6, ls: 0.05, d: '+260 HP, +6 pertahanan, bakat Tekad: lifesteal +5%.' },
  pembunuh: { n: 'Pembunuh', ic: 'blade', atk: 14, pen: 8, speed: 0.2, d: '+14 serangan, +8 penetrasi, +0,2 kecepatan gerak, bakat Pemburu: damage +12% ke hero ber-HP di bawah 50%.' },
  penyihir: { n: 'Penyihir', ic: 'orb', mag: 30, mpen: 8, cdr: 0.06, d: '+30 magic, +8 penetrasi magic, cooldown -6%, bakat Api Arcana: damage skill +10%.' },
};
export const EMBLEM_OF = { FIGHTER: 'pejuang', TANK: 'pejuang', SUPPORT: 'penyihir', MAGE: 'penyihir', MARKSMAN: 'pembunuh', ASSASSIN: 'pembunuh' };
export const HERO_IDS = ['arka', 'nyala', 'sentra', 'kelam', 'bayu', 'sekar', 'rangga', 'retak', 'obsidi', 'wanara', 'ratri', 'kirana', 'gardu', 'gempar', 'baskara', 'tirta', 'lintang', 'pelita'];
// v0.13: hero yang punya model 3D (TRELLIS). Model 3D = skin Premium 3D, wujud bawaan tetap model kode.
export const HERO_3D = ['arka', 'gempar', 'wanara'];
// Event terbatas: selama jendela ini semua hero, skin, emblem (level maks), dan efek terbuka.
// Koleksi tetap pemain tidak diubah, jadi semuanya kembali seperti semula begitu event selesai.
export const ARENA_EVENT = {
  id: 'semua-terbuka-2026-12', n: 'Semua Terbuka',
  from: Date.parse('2026-12-10T00:00:00+07:00'), until: Date.parse('2026-12-31T23:59:59+07:00'),
  mode: 'komando',
};
export const FREE_HEROES = ['arka', 'nyala', 'sentra', 'kelam', 'bayu', 'sekar', 'rangga'];
// Palet varian untuk hero duplikat.
export const VARIANTS = {
  arka: [{ main: '#ff8a2a', trim: '#ffd36b', cloth: '#b3262f' }, { main: '#3f7cff', trim: '#cfe2ff', cloth: '#1d2f6b' }, { main: '#d94848', trim: '#2a2a2a', cloth: '#4a1010' }],
  nyala: [{ main: '#9b5cff', trim: '#7ff0ff', cloth: '#3b1f7a' }, { main: '#ff5ca8', trim: '#ffe27a', cloth: '#6b1d48' }, { main: '#3fbfff', trim: '#ffffff', cloth: '#163d66' }],
  kelam: [{ main: '#3a2a5a', trim: '#b98cff', cloth: '#1a1030' }, { main: '#2a3a4a', trim: '#7fe8ff', cloth: '#0e1a26' }, { main: '#4a1a2a', trim: '#ff6a8a', cloth: '#200a12' }],
  bayu: [{ main: '#2fa85a', trim: '#eaffd0', cloth: '#14502a' }, { main: '#2f7fd0', trim: '#d0f0ff', cloth: '#123a66' }, { main: '#c0862a', trim: '#fff0c0', cloth: '#5a3a10' }],
  sekar: [{ main: '#ff6a9a', trim: '#ffe6ee', cloth: '#7a1a40' }, { main: '#ffffff', trim: '#ff6a9a', cloth: '#5a5a7a' }, { main: '#ff9a3a', trim: '#fff0d0', cloth: '#6a2a10' }],
  rangga: [{ main: '#c8862a', trim: '#fff1c2', cloth: '#4a2a14' }, { main: '#3a5a8a', trim: '#ffd36b', cloth: '#1a2a44' }, { main: '#8a2a2a', trim: '#f0e0c0', cloth: '#3a1010' }],
  retak: [{ main: '#1f4a6a', trim: '#4dd2ff', cloth: '#0a1a2a' }, { main: '#4a1f6a', trim: '#ff7aff', cloth: '#1a0a2a' }, { main: '#6a3a1f', trim: '#ffd27a', cloth: '#2a160a' }],
  obsidi: [{ main: '#2a2040', trim: '#a08cff', cloth: '#120e20' }, { main: '#402020', trim: '#ff8c8c', cloth: '#200e0e' }, { main: '#203a40', trim: '#8cf0ff', cloth: '#0e1c20' }],
  wanara: [{ main: '#c08030', trim: '#fff0c0', cloth: '#7a2a10' }, { main: '#8a8a9a', trim: '#e0f0ff', cloth: '#2a2a4a' }, { main: '#3a6a3a', trim: '#f0ffc0', cloth: '#1a3a1a' }],
  ratri: [{ main: '#8a3ac0', trim: '#f0c8ff', cloth: '#3a1050' }, { main: '#c03a6a', trim: '#ffd0e0', cloth: '#501028' }, { main: '#3a6ac0', trim: '#d0e8ff', cloth: '#102850' }],
  kirana: [{ main: '#ff7ab0', trim: '#ffe0ee', cloth: '#7a2a50' }, { main: '#ffd060', trim: '#fffbe0', cloth: '#6a4a10' }, { main: '#7ad0ff', trim: '#e8f8ff', cloth: '#1a4a6a' }],
  gardu: [{ main: '#6a7a90', trim: '#ffd060', cloth: '#2a3040' }, { main: '#8a5a3a', trim: '#e0e8f0', cloth: '#3a2010' }, { main: '#3a5a4a', trim: '#c0ffe0', cloth: '#102a1a' }],
  gempar: [{ main: '#8a5a2a', trim: '#ffe0b0', cloth: '#3a2410' }, { main: '#4a5a6a', trim: '#e0f0ff', cloth: '#1a222a' }, { main: '#5a2a2a', trim: '#ffc0a0', cloth: '#2a0e0e' }],
  baskara: [{ main: '#d08a20', trim: '#fff2c0', cloth: '#6a3a08' }, { main: '#c0c8d0', trim: '#ffd060', cloth: '#3a4050' }, { main: '#c04020', trim: '#ffe0a0', cloth: '#501808' }],
  tirta: [{ main: '#3a8ad0', trim: '#d0ecff', cloth: '#10305a' }, { main: '#3ac0a0', trim: '#d0fff0', cloth: '#0a4a3a' }, { main: '#8a6ad0', trim: '#ece0ff', cloth: '#2a1a5a' }],
  lintang: [{ main: '#4a6ad0', trim: '#e6f0ff', cloth: '#121e50' }, { main: '#d06a4a', trim: '#fff0e0', cloth: '#501e12' }, { main: '#4ad0a0', trim: '#e0fff4', cloth: '#12503a' }],
  pelita: [{ main: '#f0d060', trim: '#fffbe0', cloth: '#8a6a20' }, { main: '#f0f0f0', trim: '#ffd060', cloth: '#6a6a7a' }, { main: '#f0a060', trim: '#fff0e0', cloth: '#7a4a20' }],
  sentra: [{ main: '#1ed3b4', trim: '#e9fff8', cloth: '#0b5f56' }, { main: '#ffb21e', trim: '#fff4d0', cloth: '#6b4200' }, { main: '#7ad94a', trim: '#f4ffe0', cloth: '#2c5a12' }],
};

export const SPELL = { n: 'Flicker', cd: 100, dist: 5 };
// v0.11: spell battle (fungsi bergaya ML, nama dan rupa orisinal)
export const SPELLS = {
  kilat: { n: 'Kilat', cd: 100, ic: 'flicker', d: 'Berpindah seketika sejauh 5 meter ke arah gerak.' },
  penebas: { n: 'Penebas', cd: 90, ic: 'blade', d: 'True damage ke hero musuh terdekat (5 m): 100 + 12/level + 13% HP yang hilang. Bagus untuk menghabisi.' },
  pacu: { n: 'Pacu', cd: 90, ic: 'boot', d: 'Gerak +50% selama 4 detik dan kebal slow.' },
  pembalasan: { n: 'Pembalasan', cd: 75, ic: 'shield', d: '3 detik: damage masuk −35% dan 35% dipantulkan ke penyerang.' },
  tameng: { n: 'Tameng', cd: 90, ic: 'armor', d: 'Perisai 220 + 30/level selama 4 detik untuk diri dan rekan ber-HP terendah di dekat.' },
  semangat: { n: 'Semangat', cd: 75, ic: 'heart', d: '4 detik: kecepatan serang naik besar dan serangan dasar memulihkan 25% damage.' },
  pukau: { n: 'Pukau', cd: 90, ic: 'frost', d: 'Membekukan musuh dalam 3,5 m selama 0,8 detik.' },
  rimba: { n: 'Hukum Rimba', cd: 35, ic: 'fang', d: 'Khusus jungler: 520 + 40/level true damage ke monster atau minion terdekat. Membunuh monster memulihkan 15% HP.' },
  menara: { n: 'Lompat Menara', cd: 75, ic: 'recall', d: 'Kanal 1,8 detik lalu teleport ke tower sendiri yang paling depan. Batal kalau terkena hero.' },
};
// v0.11 mode Komando: skill saat pemain menjadi Naga Lord
export const LORD_SK = [
  { n: 'Semburan Api', k: 'gCone', aim: 'cone', range: 7.5, ang: 70, cd: 5, mp: 0, base: 320, sc: 1.1, slow: 0.3, slowDur: 1.5, ic: 'meteor', sfx: 'nyala2' },
  { n: 'Hentakan Ekor', k: 'gAoe', aim: 'self', rad: 4.8, cd: 7, mp: 0, base: 260, sc: 0.9, knock: 3, ic: 'slam', sfx: 'arka2' },
  { n: 'Raungan Naga', k: 'lordRoar', aim: 'self', rad: 9, cd: 14, mp: 0, base: 0, sc: 0, ic: 'crown', sfx: 'arka2' },
  { n: 'Terkam Langit', k: 'gLeap', aim: 'circle', range: 9, rad: 4, cd: 12, mp: 0, base: 420, sc: 1.3, air: 1, ic: 'slam', ult: 1, sfx: 'arka2' },
];
// v0.13 ult Gardu: skill saat menjadi mobil taktis
export const CAR_SK = [
  { n: 'Ngebut', k: 'carBoost', aim: 'self', cd: 3.5, mp: 0, base: 0, sc: 0, ic: 'boot', d: 'Kecepatan naik 1,6 detik; tabrakan saat ngebut +35% damage. Belok jadi lebih berat.' },
  { n: 'Klakson', k: 'carHorn', aim: 'self', rad: 4, cd: 6, mp: 0, base: 60, sc: 0.3, slow: 0.4, slowDur: 1.5, ic: 'slam', d: 'Gelombang suara: musuh dalam 4 m melambat 40%.' },
  { n: 'Drift', k: 'carDrift', aim: 'self', cd: 2.5, mp: 0, base: 0, sc: 0, ic: 'wind', d: 'Banting setir seketika ke arah joystick tanpa kehilangan kecepatan.' },
  { n: 'Turun', k: 'carExit', aim: 'self', cd: 0, mp: 0, base: 0, sc: 0, ic: 'recall', d: 'Keluar dari mobil lebih awal.' },
];
export const SPELL_OF = (role, lane) => lane === 'jungle' ? 'rimba' : role === 'TANK' ? 'pukau' : role === 'SUPPORT' ? 'tameng' : role === 'FIGHTER' ? 'penebas' : role === 'ASSASSIN' ? 'penebas' : 'kilat';
export const RECALL_TIME = 6;
export const REGEN = { cd: 70, dur: 6, pct: 0.4 };

// ---------- Item ----------
// ---------- Item (pohon resep ala ML) ----------
// Komponen murah (250-350) digabung jadi item jadi. Komponen memberi stat selama disimpan.
// Harga item jadi = biaya resep (fee) + harga komponen. Saat membeli, komponen yang dimiliki otomatis dipakai.
// cat: serang / magic / tahan / gerak. boot: hanya boleh satu sepatu.
export const ITEMS = {
  // komponen
  belati: { n: 'Belati Besi', comp: 1, cat: 'serang', cost: 280, atk: 15, ic: 'blade' },
  sarung: { n: 'Sarung Angin', comp: 1, cat: 'serang', cost: 300, aspd: 0.12, ic: 'glove' },
  lensa: { n: 'Lensa Fokus', comp: 1, cat: 'serang', cost: 320, crit: 0.08, ic: 'lens' },
  tombak: { n: 'Mata Tombak', comp: 1, cat: 'serang', cost: 320, pen: 8, ic: 'spear' },
  gigi: { n: 'Gigi Serigala', comp: 1, cat: 'serang', cost: 350, ls: 0.06, ic: 'fang' },
  kristal: { n: 'Kristal Magi', comp: 1, cat: 'magic', cost: 300, mag: 25, ic: 'gem' },
  jam: { n: 'Jam Pasir', comp: 1, cat: 'magic', cost: 320, cdr: 0.06, ic: 'clock' },
  mana: { n: 'Batu Mana', comp: 1, cat: 'magic', cost: 250, mp: 150, ic: 'drop' },
  jubah: { n: 'Rompi Kulit', comp: 1, cat: 'tahan', cost: 260, def: 14, ic: 'armor' },
  sutra: { n: 'Sutra Senja', comp: 1, cat: 'tahan', cost: 260, mdef: 16, ic: 'cloak' },
  liontin: { n: 'Liontin Hidup', comp: 1, cat: 'tahan', cost: 300, hp: 230, ic: 'heart' },
  sepatuDasar: { n: 'Sepatu Dasar', comp: 1, cat: 'gerak', cost: 250, speed: 0.35, ic: 'boot', boot: 1 },
  // gerak
  sepatu: { n: 'Sepatu Kilat', cat: 'gerak', from: ['sepatuDasar'], fee: 200, speed: 0.75, ic: 'boot', boot: 1 },
  sepatuPejuang: { n: 'Sepatu Pejuang', cat: 'gerak', from: ['sepatuDasar', 'jubah'], fee: 150, speed: 0.5, def: 18, ic: 'boot', boot: 1 },
  sepatuPenyihir: { n: 'Sepatu Penyihir', cat: 'gerak', from: ['sepatuDasar', 'jam'], fee: 150, speed: 0.5, cdr: 0.1, ic: 'boot', boot: 1 },
  // serang (fokus serangan dan kecepatan serang)
  rantai: { n: 'Pedang Rantai', cat: 'serang', from: ['belati', 'belati'], fee: 200, atk: 40, ic: 'sword' },
  busur: { n: 'Busur Badai', cat: 'serang', from: ['sarung', 'lensa'], fee: 250, aspd: 0.25, atk: 12, crit: 0.15, ic: 'bow' },
  cakar: { n: 'Cakar Racun', cat: 'serang', from: ['sarung', 'belati'], fee: 350, aspd: 0.2, atk: 12, onhit: 25, anti: 1, ic: 'claw' },
  taring: { n: 'Taring Darah', cat: 'serang', from: ['belati', 'gigi'], fee: 250, atk: 26, ls: 0.14, ic: 'fang' },
  belatiAngin: { n: 'Belati Angin', cat: 'serang', from: ['sarung', 'sarung', 'belati'], fee: 300, aspd: 0.4, atk: 15, speed: 0.1, ic: 'wind' },
  pemburu: { n: 'Busur Pemburu', cat: 'serang', from: ['sarung', 'belati', 'lensa'], fee: 350, aspd: 0.22, atk: 22, crit: 0.12, speed: 0.25, ic: 'pierce' },
  kapak: { n: 'Kapak Pembelah', cat: 'serang', from: ['belati', 'tombak', 'belati'], fee: 400, atk: 45, pen: 18, ic: 'axe' },
  tombakBara: { n: 'Tombak Bara', cat: 'serang', from: ['sarung', 'sarung', 'lensa'], fee: 400, aspd: 0.35, crit: 0.12, burn: 22, ic: 'spear' },
  pedangBadai: { n: 'Pedang Badai', cat: 'serang', from: ['belati', 'lensa', 'lensa'], fee: 500, atk: 35, crit: 0.25, critDmg: 0.35, ic: 'slash' },
  mahkota: { n: 'Mahkota Fajar', cat: 'serang', from: ['belati', 'kristal', 'liontin'], fee: 600, adapt: 75, hp: 200, ic: 'crown' },
  // magic
  bintang: { n: 'Tongkat Bintang', cat: 'magic', from: ['kristal', 'kristal'], fee: 250, mag: 60, cdr: 0.08, ic: 'staff' },
  jimat: { n: 'Jimat Waktu', cat: 'magic', from: ['jam', 'mana'], fee: 250, cdr: 0.15, mag: 25, mp: 200, ic: 'clock' },
  kristalVampir: { n: 'Kristal Vampir', cat: 'magic', from: ['kristal', 'gigi'], fee: 300, mag: 45, sv: 0.12, ic: 'gem' },
  bukuNyala: { n: 'Kitab Nyala', cat: 'magic', from: ['kristal', 'mana', 'liontin'], fee: 400, mag: 60, hp: 300, mp: 250, ic: 'tome' },
  tongkatPetir: { n: 'Tongkat Petir', cat: 'magic', from: ['kristal', 'kristal', 'jam'], fee: 500, mag: 90, cdr: 0.1, mpen: 14, ic: 'staffI' },
  // tahan
  karang: { n: 'Zirah Karang', cat: 'tahan', from: ['jubah', 'liontin'], fee: 300, hp: 600, def: 24, ic: 'armor' },
  jubahSenja: { n: 'Jubah Senja', cat: 'tahan', from: ['sutra', 'sutra', 'liontin'], fee: 400, mdef: 40, hp: 400, regen: 0.01, ic: 'cloak' },
  tamengGema: { n: 'Tameng Gema', cat: 'tahan', from: ['liontin', 'jubah', 'sutra'], fee: 450, hp: 500, def: 14, mdef: 14, shieldLow: 1, ic: 'shield' },
  abadi: { n: 'Perisai Abadi', cat: 'tahan', from: ['liontin', 'liontin', 'sutra'], fee: 500, hp: 950, def: 10, mdef: 30, ic: 'shield' },
};
// harga total item jadi = biaya resep + harga komponen
for (const I of Object.values(ITEMS)) if (I.from) I.cost = I.fee + I.from.reduce((a, c) => a + ITEMS[c].cost, 0);
// teks atribut otomatis dari angka item
export function itemDesc(I) {
  const p = v => Math.round(v * 100) + '%', o = [];
  if (I.atk) o.push(`+${I.atk} serangan`); if (I.adapt) o.push(`+${I.adapt} serangan atau magic (ikut hero)`); if (I.aspd) o.push(`+${p(I.aspd)} kecepatan serang`);
  if (I.crit) o.push(`+${p(I.crit)} peluang crit`); if (I.critDmg) o.push(`+${p(I.critDmg)} damage crit`); if (I.pen) o.push(`+${I.pen} penetrasi fisik`);
  if (I.ls) o.push(`${p(I.ls)} lifesteal`); if (I.mag) o.push(`+${I.mag} kekuatan magic`); if (I.mpen) o.push(`+${I.mpen} penetrasi magic`); if (I.sv) o.push(`${p(I.sv)} spell vamp`);
  if (I.cdr) o.push(`-${p(I.cdr)} cooldown`); if (I.mp) o.push(`+${I.mp} mana`); if (I.hp) o.push(`+${I.hp} HP`); if (I.def) o.push(`+${I.def} pertahanan fisik`);
  if (I.mdef) o.push(`+${I.mdef} pertahanan magic`); if (I.speed) o.push(`+${I.speed} kecepatan gerak`); if (I.regen) o.push(`pulih ${p(I.regen)} HP/dtk`);
  if (I.onhit) o.push(`serangan dasar +${I.onhit} damage magic`); if (I.anti) o.push('serangan dasar mengurangi heal musuh 40% (2 dtk)');
  if (I.burn) o.push(`serangan dasar membakar +${I.burn} true damage`); if (I.shieldLow) o.push('HP < 30%: damage diterima -30% selama 3 dtk (jeda 40 dtk)');
  return o.join(', ');
}
export const ITEM_CATS = [['rek', 'Rekomendasi'], ['serang', 'Serang'], ['magic', 'Magic'], ['tahan', 'Tahan'], ['gerak', 'Gerak']];
export const ITEM_ORDER = Object.keys(ITEMS).filter(k => !ITEMS[k].comp);

// ---------- Unit lain ----------
export const MINION = {
  melee: { hp: 520, atk: 24, def: 6, range: 1.6, aspd: 1.0, speed: 3.6, gold: 30, xp: 34, r: 0.6 },
  ranged: { hp: 380, atk: 34, def: 2, range: 6, aspd: 0.8, speed: 3.6, gold: 34, xp: 30, r: 0.55 },
  siege: { hp: 1200, atk: 62, def: 18, range: 6.5, aspd: 0.6, speed: 3.3, gold: 60, xp: 50, r: 0.9 },
};
export const TOWER = { hp: [3900, 4500, 5100], atk: 240, def: 30, range: 9.2, aspd: 0.9, r: 1.6, gold: 160, teamGold: 80 };
export const CRYSTAL = { hp: 7200, atk: 300, def: 30, range: 10.6, aspd: 0.9, r: 2.4 };

export const MAX_LV = 15;
export const xpNeed = lv => 90 + lv * 70;

export const BOT_NAMES = ['Rizky', 'Nadia', 'Bima', 'Salsa', 'Dimas', 'Aulia', 'Fajar', 'Citra', 'Raka', 'Intan', 'Yoga', 'Laras', 'Putri', 'Gilang'];

// Soal contoh dari v0.4. Opsi pertama = jawaban benar (diacak saat tampil).
// Kesulitan (berlaku untuk bot musuh). react = jeda reaksi melihat hero, gap = jeda antar skill, err = sebaran bidik,
// predict = bidik arah gerak, eco = pengali gold/EXP musuh, ally = pengali bot sekutu, respawn = pengali waktu bangkit musuh.
// v0.8: 10 tingkat tantangan bergaya rank. 1-6 bisa dimenangkan; 7 (Mitos = Mustahil) sampai 10 adalah TANTANGAN:
// kristal musuh tidak bisa dihancurkan, target = bertahan sekian detik + menghancurkan sekian tower. 8-10 terbuka bertahap.
// Kolom pemain (lowRegen, pResp, price, slotQ, qcd, saveCd, q) membuat hal di dalam game ikut makin sulit.
export const DIFFS = [null,
  // Revisi 2026-12-10 (Farhan: "game sangat mudah, cepat dimenangkan, small win"): tingkat pertama jauh lebih lunak.
  { n: 'Prajurit', react: 1.2, gap: 2, err: 3.4, predict: 0, eco: 0.55, ally: 1.25, respawn: 1.8, startLv: 1, retreat: 0.5, brave: 0.95, edmg: 0.65, ehp: 0.6, ecdr: 0, estr: 0.6, dodge: 0, lowRegen: 2, pResp: 0.7, price: 0.9, slotQ: 2, qcd: 0.8, saveCd: 90, q: 1, koin: 0.6 },
  { n: 'Elit', react: 0.6, gap: 1.0, err: 1.6, predict: 0, eco: 0.85, ally: 1, respawn: 1.1, startLv: 1, retreat: 0.34, brave: 0.75, edmg: 0.95, ehp: 0.95, ecdr: 0, estr: 1, dodge: 0.2, lowRegen: 1.3, pResp: 1, price: 1, slotQ: 2, qcd: 1, saveCd: 120, q: 1, koin: 0.8 },
  { n: 'Master', react: 0.38, gap: 0.6, err: 0.8, predict: 0.2, eco: 1, ally: 1, respawn: 1, startLv: 1, retreat: 0.29, brave: 0.68, edmg: 1, ehp: 1, ecdr: 0, estr: 1, dodge: 0.35, lowRegen: 1, pResp: 1, price: 1, slotQ: 2, qcd: 1, saveCd: 120, q: 2, koin: 1 },
  { n: 'Grandmaster', react: 0.28, gap: 0.45, err: 0.5, predict: 0.6, eco: 1.12, ally: 1, respawn: 0.95, startLv: 1, retreat: 0.26, brave: 0.6, edmg: 1.06, ehp: 1.06, ecdr: 0.03, estr: 1.05, dodge: 0.5, lowRegen: 0.85, pResp: 1.05, price: 1.03, slotQ: 3, qcd: 1.2, saveCd: 150, q: 3, koin: 1.15 },
  { n: 'Epik', react: 0.2, gap: 0.32, err: 0.3, predict: 0.85, eco: 1.3, ally: 1, respawn: 0.88, startLv: 1, retreat: 0.23, brave: 0.54, edmg: 1.12, ehp: 1.12, ecdr: 0.06, estr: 1.1, dodge: 0.65, lowRegen: 0.7, pResp: 1.1, price: 1.06, slotQ: 3, qcd: 1.3, saveCd: 180, q: 3, koin: 1.3 },
  { n: 'Legenda', react: 0.14, gap: 0.22, err: 0.15, predict: 1, eco: 1.55, ally: 0.95, respawn: 0.8, startLv: 2, retreat: 0.21, brave: 0.48, edmg: 1.2, ehp: 1.2, ecdr: 0.1, estr: 1.2, dodge: 0.8, lowRegen: 0.6, pResp: 1.15, price: 1.1, slotQ: 3, qcd: 1.4, saveCd: 200, q: 4, koin: 1.5 },
  { n: 'Mitos', react: 0.07, gap: 0.14, err: 0.05, predict: 1, eco: 2.3, ally: 0.85, respawn: 0.6, startLv: 4, retreat: 0.18, brave: 0.4, edmg: 1.42, ehp: 1.55, ecdr: 0.2, estr: 1.6, dodge: 0.95, lowRegen: 0.4, pResp: 1.3, price: 1.2, slotQ: 4, qcd: 1.6, saveCd: 240, q: 5, koin: 1.8, ch: { survive: 600, towers: 2, die: 3, ber: 20 } },
  { n: 'Mitos Bintang', react: 0.06, gap: 0.11, err: 0.03, predict: 1, eco: 2.7, ally: 0.8, respawn: 0.5, startLv: 5, retreat: 0.16, brave: 0.35, edmg: 1.58, ehp: 1.75, ecdr: 0.25, estr: 1.8, dodge: 0.97, lowRegen: 0.3, pResp: 1.4, price: 1.25, slotQ: 4, qcd: 1.8, saveCd: 300, q: 5, koin: 2.1, ch: { survive: 720, towers: 3, die: 2, ber: 30 } },
  { n: 'Mitos Surya', react: 0.05, gap: 0.09, err: 0.02, predict: 1, eco: 3.1, ally: 0.75, respawn: 0.45, startLv: 6, retreat: 0.15, brave: 0.3, edmg: 1.74, ehp: 1.95, ecdr: 0.3, estr: 2, dodge: 0.98, lowRegen: 0.2, pResp: 1.5, price: 1.3, slotQ: 5, qcd: 2, saveCd: 300, q: 5, koin: 2.4, ch: { survive: 840, towers: 4, die: 2, ber: 50 } },
  { n: 'Mitos Abadi', react: 0.04, gap: 0.07, err: 0, predict: 1, eco: 3.6, ally: 0.7, respawn: 0.4, startLv: 7, retreat: 0.14, brave: 0.25, edmg: 1.92, ehp: 2.25, ecdr: 0.35, estr: 2.3, dodge: 1, lowRegen: 0.1, pResp: 1.6, price: 1.35, slotQ: 5, qcd: 2, saveCd: 300, q: 5, koin: 2.8, ch: { survive: 960, towers: 5, die: 1, ber: 80 } },
];
export const TIER_MAX = 10, TIER_OPEN = 7;
export const QUIZ = [
  { c: 'ADMINISTRASI', q: 'Langkah paling aman sebelum mengunggah berkas pendaftaran?', o: ['Cek ulang syarat di panduan resmi dan format tiap berkas', 'Langsung unggah supaya cepat', 'Cukup tanya teman', 'Unggah di jam terakhir'], e: 'Panduan resmi adalah acuan utama. Banyak pendaftar gugur karena format berkas salah.' },
  { c: 'ADMINISTRASI', q: 'Kapan waktu terbaik mengirim pendaftaran?', o: ['Jauh sebelum batas waktu', 'Tepat di jam terakhir', 'Setelah batas waktu', 'Kapan saja sama'], e: 'Sistem sering padat menjelang tenggat. Kirim lebih awal memberi ruang memperbaiki kesalahan.' },
  { c: 'ADMINISTRASI', q: 'Surat rekomendasi sebaiknya diminta dari siapa?', o: ['Orang yang mengenal kinerjamu langsung', 'Tokoh terkenal yang tidak mengenalmu', 'Teman sebaya', 'Siapa saja yang mau'], e: 'Rekomendasi kuat berisi contoh nyata tentang kamu.' },
  { c: 'ESAI', q: 'Pembuka esai yang kuat biasanya berupa...', o: ['Cerita atau fakta spesifik dari pengalamanmu', 'Kutipan tokoh terkenal yang umum', 'Definisi dari kamus', 'Ucapan terima kasih'], e: 'Penilai membaca ratusan esai. Pengalaman spesifik membuat esaimu diingat.' },
  { c: 'ESAI', q: 'Kalimat mana yang paling meyakinkan?', o: ['Saya memimpin 30 relawan membersihkan 2 ton sampah sungai', 'Saya sangat peduli lingkungan', 'Saya suka membantu orang', 'Saya punya banyak prestasi'], e: 'Angka dan tindakan konkret lebih kuat dari klaim sifat.' },
  { c: 'ESAI', q: 'Cerita kegagalan dalam esai sebaiknya ditutup dengan...', o: ['Pelajaran dan tindakan nyata setelahnya', 'Menyalahkan keadaan', 'Permintaan maaf', 'Tidak perlu ditutup'], e: 'Penilai ingin melihat cara kamu bangkit.' },
  { c: 'WAWANCARA', q: '"Ceritakan tentang dirimu." Jawaban terbaik...', o: ['Ringkas: siapa kamu, pengalaman kunci, tujuanmu', 'Membaca ulang CV', 'Cerita masa kecil panjang', '"Tidak ada yang spesial"'], e: 'Jawab singkat dan arahkan ke tujuan.' },
  { c: 'WAWANCARA', q: 'Kamu tidak tahu jawabannya. Sikap terbaik?', o: ['Jujur, kaitkan dengan yang kamu tahu', 'Mengarang jawaban', 'Diam lama', 'Mengalihkan topik'], e: 'Kejujuran dan cara berpikir lebih dihargai daripada jawaban karangan.' },
  { c: 'WAWANCARA', q: 'Struktur jawaban yang mudah diikuti pewawancara?', o: ['Pembuka (inti), Isi (bukti), Penutup (kaitan tujuan)', 'Bukti dulu, inti di akhir', 'Mengalir bebas', 'Satu kalimat saja'], e: 'Inti di depan membuat pewawancara langsung paham.' },
];

export const TIPS = [
  'Tap skill = bidik otomatis. Tahan lalu geser = bidik manual. Geser ke X untuk batal.',
  'Ultimate terbuka di level 4. Farm minion dan monster hutan.',
  'Golem Ungu mempercepat cooldown. Golem Merah menambah serangan.',
  'Kura Karang memberi gold satu tim. Naga Lord (menit 4) membantu dorong lane.',
  'HP tipis? Tekan Recall, belanja, lalu kembali.',
  'Bersembunyi di semak supaya musuh tidak melihatmu.',
];
