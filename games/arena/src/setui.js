// Layar Pengaturan (tab ala ML: Dasar, Kontrol, Interface, Gameplay, Suara). Tiap opsi punya tombol "?".
import { S, ACTIONS, PRESETS, setSetting, applyPreset, bindKey, keyLabel, resetAll, saveSettings, isTouch } from './settings.js';
import { H } from './hud.js';
import { SFX } from './audio.js';
import { HEROES } from './config.js';
import { G } from './game.js';

const $ = s => document.querySelector(s);
const TABS = [['dasar', 'Dasar'], ['kontrol', 'Kontrol'], ['interface', 'Interface'], ['gameplay', 'Gameplay'], ['suara', 'Suara']];
let tab = 'dasar', bindAct = null;
const open = new Set();

const seg = (k, n, o, h) => ({ t: 'seg', k, n, o, h });
const tog = (k, n, h) => ({ t: 'tog', k, n, h });
const rng = (k, n, min, max, step, fmt, h) => ({ t: 'rng', k, n, min, max, step, fmt, h });
const head = n => ({ t: 'head', n });
const pct = v => Math.round(v * 100) + '%';

function skillName(i) { const P = G.player, hid = P ? P.hid : 'sentra'; const sk = HEROES[hid].sk[i]; return `${['Skill 1', 'Skill 2', 'Skill 3', 'Ultimate'][i]}${sk ? ' · ' + sk.n : ''}`; }
function rows() {
  if (tab === 'dasar') return [
    seg('quality', 'Kualitas grafis', [['ringan', 'Sangat ringan'], ['hemat', 'Hemat'], ['seimbang', 'Seimbang'], ['tinggi', 'Tinggi']], 'Sangat ringan: bawaan di HP, resolusi rendah tanpa bayangan dan efek kecil, paling lancar dan hemat baterai. Hemat: tanpa bayangan dan resolusi lebih rendah, cocok untuk HP lama. Seimbang: pilihan bawaan. Tinggi: peta seperti Seimbang, efek skill dan karakter maksimal (partikel lebih banyak, kilatan lebih terang, bayangan hero lebih tajam).'),
    seg('fpsCap', 'Batas FPS', [[30, '30'], [60, '60']], '30 FPS menghemat baterai dan panas HP. 60 FPS lebih halus.'),
    tog('showFps', 'Tampilkan FPS', 'Angka FPS kecil di pojok kiri atas saat main.'),
  ];
  if (tab === 'kontrol') return [
    head('Mode kontrol'),
    seg('ctrlMode', 'Mode kontrol', [['ml', 'Mode ML'], ['dota', 'Mode Dota 2']], 'Mode ML: joystick atau WASD, tombol serang, skill dibidik dan keluar cepat. Mode Dota 2: klik kanan untuk gerak dan serang, A + klik kiri = serang-gerak, Shift + klik = antre perintah, S berhenti, H tahan posisi, skill Q W E R (klik kiri untuk mengeluarkan), panah atau tepi layar menggeser kamera, Spasi kembali ke hero, Ctrl + F1-F3 simpan kamera grup. Di HP: ketuk tanah untuk berjalan, ketuk musuh untuk menyerang, seret untuk menggeser kamera.'),
    // Revisi 2026-12-10 (Farhan): keyboard help never shows on phones.
    ...(isTouch() ? [] : [
      head('Laptop: preset tombol'),
      { t: 'preset', n: 'Preset', h: 'A. WASD: tangan kiri gerak, tangan kanan skill (J K L) dan serang (Spasi). B. Klik kanan: gerak dan serang pakai mouse seperti Dota 2, skill Q W E.' },
      head('Laptop: cara cast (gaya Dota 2)'),
      ...[0, 1, 2, 3].map(i => ({ t: 'cast', i, n: skillName(i), h: 'Cepat: tekan tombol, skill langsung keluar. Saat dilepas: tahan untuk melihat indikator, lepas untuk keluar. Normal: tekan tombol, lalu klik kiri (atau tekan tombol yang sama) untuk keluar; klik kanan atau Esc untuk batal.' })),
      seg('kbAim', 'Arah skill Cast Cepat', [['auto', 'Otomatis (ML)'], ['cursor', 'Ke kursor']], 'Otomatis: skill membidik musuh terdekat seperti di HP, cocok untuk main WASD tanpa mouse. Ke kursor: skill keluar ke arah kursor mouse.'),
      tog('mouseMove', 'Gerak klik kanan', 'Klik kanan tanah untuk berjalan ke titik itu, klik kanan atau klik kiri musuh untuk menyerangnya. Tahan klik kanan untuk terus berjalan mengikuti kursor.'),
      head('Laptop: atur tombol'),
      { t: 'keys' },
    ]),
    head('Layar sentuh (HP)'),
    seg('joyMode', 'Posisi joystick', [['ikut', 'Ikut jari'], ['tetap', 'Tetap']], 'Ikut jari: joystick muncul di tempat jari menyentuh. Tetap: joystick selalu di pojok kiri bawah.'),
    rng('dragDead', 'Proteksi geser skill', 6, 40, 2, v => v + ' px', 'Jarak geser minimal sebelum bidikan manual aktif. Lebih besar = ketukan cepat tidak sengaja jadi bidikan manual.'),
    rng('skillScale', 'Ukuran tombol skill', 0.8, 1.3, 0.05, pct, 'Memperbesar atau memperkecil tombol serang dan skill.'),
    tog('aimAssist', 'Bantuan bidik', 'Aktif: ketuk tombol skill = bidik otomatis ke musuh terdekat. Nonaktif: ketuk = keluar ke arah hadap hero.'),
    head('Penargetan'),
    seg('tgtPriority', 'Prioritas target', [['pct', '% HP terendah'], ['hp', 'HP terendah'], ['near', 'Terdekat']], 'Hero musuh mana yang diserang lebih dulu saat ada beberapa dalam jangkauan. Hero selalu diutamakan dari minion.'),
    tog('tgtLock', 'Kunci target hero', 'Aktif: tetap menyerang hero yang sama selama masih dalam jangkauan, walau ada hero lain dengan HP lebih rendah.'),
  ];
  if (tab === 'interface') return [
    ...(isTouch() ? [] : [seg('keyHints', 'Bantuan tombol', [['tampil', 'Tampilkan'], ['bersih', 'Bersih']], 'Tampilkan: huruf tombol kecil dan samar di pojok tiap tombol HUD, menyala sebentar saat ditekan. Bersih: tanpa huruf. Di HP selalu disembunyikan.')]),
    rng('hudScale', 'Ukuran HUD', 0.8, 1.2, 0.05, pct, 'Ukuran semua elemen HUD saat main.'),
    rng('btnOpacity', 'Transparansi tombol', 0.4, 1, 0.05, pct, 'Tombol lebih transparan supaya area main lebih terlihat.'),
    seg('dmgNums', 'Angka damage', [['tampil', 'Tampilkan'], ['mati', 'Mati']], 'Angka damage melayang di atas unit.'),
    tog('rangeLines', 'Garis jangkauan tower dan jungle', 'Garis putih di tanah menunjukkan jangkauan tembak tower dan crystal musuh saat hero mendekat. Area jadi merah berdenyut saat tower sedang menembakmu. Monster jungle bergaris kuning.'),
    head('Kamera'),
    seg('camDist', 'Jarak kamera', [[0.85, 'Dekat'], [1, 'Normal'], [1.25, 'Luas'], [1.5, 'Sangat luas']], 'Makin luas, makin banyak situasi terlihat, tapi hero tampak lebih kecil dan HP lama bisa sedikit lebih berat. Di laptop bisa diganti dengan roda mouse.'),
    tog('camReturn', 'Kamera kembali saat bergerak', 'Kamera yang sedang digeser kembali ke hero saat hero digerakkan. Nonaktif: kamera tetap di tempat sampai tombol Kamera ditekan (laptop: C).'),
    ...(isTouch() ? [] : [tog('edgePan', 'Geser kamera di tepi layar (laptop)', 'Kursor mouse di tepi layar menggeser kamera, seperti Dota 2. Cara lain: seret dengan tombol tengah mouse, atau tahan minimap. Di HP: seret satu jari di area kosong atau tahan minimap.')]),
  ];
  if (tab === 'gameplay') return [
    tog('autoAtk', 'Serang otomatis', 'Sekali tekan serang, hero terus menyerang musuh atau minion terdekat dalam jangkauan. Jeda saat bergerak, lanjut saat diam, berhenti kalau 2,5 detik tidak ada target.'),
    tog('recallCancel', 'Recall batal saat bergerak', 'Aktif: menggerakkan joystick atau tombol gerak membatalkan Recall. Nonaktif: hero diam di tempat sampai Recall selesai.'),
    tog('lowHpAlert', 'Pengingat HP kritis', 'Saat HP di bawah 20%: tepi layar berdenyut merah tipis, tombol Regen bersinar, dan pesan kecil muncul paling banyak sekali per 20 detik.'),
    tog('autoSkill', 'Naik level skill otomatis', 'Poin skill langsung dipakai mengikuti urutan rekomendasi (ultimate diutamakan saat terbuka), supaya tidak lupa upgrade.'),
    tog('autoBuy', 'Beli item otomatis', 'Gold dibelikan item rekomendasi atau komponennya sesuai jeda di bawah, supaya tidak lupa belanja. Toko tetap bisa dibuka manual.'),
    seg('autoGap', 'Jeda auto beli & upgrade', [[3, '3 dtk'], [5, '5 dtk'], [7, '7 dtk'], [10, '10 dtk']], 'Jarak waktu antar pembelian item otomatis dan naik level skill otomatis. Bawaan 7 detik, supaya Anda sempat memilih sendiri.'),
    tog('tankBuddy', 'Ditemani Tank', 'Aktif: satu tank rekan selalu menempel di depan hero Anda, maju duluan menghadapi musuh dan menyerap damage. Tim Anda selalu punya tank.'),
    tog('moveAtk', 'Serang sambil berjalan', 'Hero jarak jauh tetap menembak target dalam jangkauan sambil bergerak (gerak 70% sesaat setelah menembak). Hero jarak dekat mengejar target.'),
    tog('smartFlicker', 'Smart Flicker', 'Flicker sambil menjauhi musuh = arah dibelokkan makin menjauh. Sambil mendekati musuh = makin mendekat. Berlaku untuk hero musuh terdekat dalam 12 unit.'),
    tog('emergencyRegen', 'Regen darurat', 'Regen yang dipakai saat HP di bawah 20% memulihkan 1,5 kali lipat (60% HP maksimum, biasanya 40%).'),
    head('Kesulitan dan soal'),
    seg('diff', 'Kesulitan', [[1, 'Latihan'], [2, 'Mudah'], [3, 'Normal'], [4, 'Sulit'], [5, 'Mustahil']], 'Mengatur kecerdasan dan kecepatan berkembang bot musuh, juga tingkat soal. Hadiah Emas ikut naik di tingkat yang lebih sulit. Berlaku mulai battle berikutnya.'),
    tog('slowQuiz', 'Waktu melambat saat soal', 'Aktif: saat soal terbuka, game tetap berjalan sangat lambat (15%). Nonaktif: game berhenti selama soal terbuka.'),
    tog('saveQuiz', 'Soal Penyelamat', 'Saat dikalahkan musuh, muncul soal 5 detik. Benar = bangkit di tempat dengan 50% HP dan kebal 2 detik. Paling banyak sekali per 2 menit.'),
    tog('quickQuiz', 'Soal Kilat', 'Tombol buku di HUD: pilih hadiah Gold atau EXP, lalu jawab 1 soal. Benar = hadiah langsung. Jeda 45 detik (75 detik kalau salah).'),
  ];
  return [
    rng('sfxVol', 'Efek suara', 0, 1, 0.05, pct, 'Volume semua efek suara.'),
    rng('annVol', 'Penyiar', 0, 1, 0.05, pct, 'Suara penyiar ("First blood", "The lord has spawned"). 0% = mati.'),
    rng('ambVol', 'Suasana', 0, 1, 0.05, pct, 'Suara latar arena.'),
    tog('vibrate', 'Getar (HP)', 'Getar singkat saat kamu mengalahkan atau dikalahkan hero (hanya HP yang mendukung).'),
  ];
}
const help = (id, h) => h ? `<button class="qh" data-help="${id}">?</button>` : '';
const helpTxt = (id, h) => h && open.has(id) ? `<small class="ht">${h}</small>` : '';
function segBtns(key, o, cur) { return `<div class="seg">${o.map(([v, l]) => `<button data-set="${key}" data-v='${JSON.stringify(v)}' class="${v === cur ? 'on' : ''}">${l}</button>`).join('')}</div>`; }
function rowHtml(r, n) {
  const id = r.k || r.t + (r.i ?? '') + n;
  if (r.t === 'head') return `<h4>${r.n}</h4>`;
  if (r.t === 'keys') {
    let html = '<div class="keys">', g = '';
    for (const A of ACTIONS) {
      if (A.g !== g) { g = A.g; html += `<b class="kg">${g}</b>`; }
      html += `<div class="kr"><span>${A.n}</span><button data-bind="${A.id}" class="${bindAct === A.id ? 'wait' : ''}">${bindAct === A.id ? 'Tekan tombol…' : keyLabel(S.keys[A.id])}</button></div>`;
    }
    return html + `</div><div class="krow"><small>Klik slot lalu tekan tombol baru. Tombol yang sudah dipakai aksi lain akan ditukar otomatis. Shift + tombol skill juga menaikkan level skill.</small><button class="rst" data-reset="keys">Reset tombol</button></div>`;
  }
  let ctl = '';
  if (r.t === 'seg') ctl = segBtns(r.k, r.o, S[r.k]);
  else if (r.t === 'tog') ctl = `<button class="tg ${S[r.k] ? 'on' : ''}" data-tog="${r.k}"><i></i></button>`;
  else if (r.t === 'rng') ctl = `<input type="range" min="${r.min}" max="${r.max}" step="${r.step}" value="${S[r.k]}" data-rng="${r.k}"><em data-rv="${r.k}">${r.fmt(S[r.k])}</em>`;
  else if (r.t === 'preset') ctl = segBtns('preset', Object.entries(PRESETS).map(([k, p]) => [k, p.n]), S.preset) + (S.preset === 'custom' ? '<em class="cus">Kustom</em>' : '');
  else if (r.t === 'cast') ctl = segBtns('cast' + r.i, [['quick', 'Cepat'], ['release', 'Saat dilepas'], ['normal', 'Normal']], S.castMode[r.i]);
  return `<div class="srow"><div class="sl"><b>${r.n}</b>${help(id, r.h)}${helpTxt(id, r.h)}</div><div class="sc">${ctl}</div></div>`;
}
function render() {
  const box = $('#setBody'); if (!box) return;
  $('#setTabs').innerHTML = TABS.map(([k, n]) => `<button data-tab="${k}" class="${k === tab ? 'on' : ''}">${n}</button>`).join('');
  const top = box.scrollTop;
  box.innerHTML = rows().map(rowHtml).join('') + (tab === 'dasar' ? `<div class="krow"><small>Semua pengaturan disimpan di perangkat ini.</small><button class="rst" data-reset="all">Reset semua</button></div>` : '')
    + '';
  box.scrollTop = top;
}
export function buildSettings() {
  $('#ui').insertAdjacentHTML('beforeend', `<div class="ov" id="set"><div class="sbox"><div class="shd"><h2>PENGATURAN</h2><button class="x" id="setX">✕</button></div><div class="sbd"><nav id="setTabs"></nav><div id="setBody"></div></div></div></div>`);
  $('#setX').onclick = closeSettings;
  $('#set').addEventListener('click', e => {
    const b = e.target.closest('button'); if (!b) { if (e.target.id === 'set') closeSettings(); return; }
    SFX('click');
    if (b.dataset.tab) { tab = b.dataset.tab; bindAct = null; render(); $('#setBody').scrollTop = 0; return; }
    if (b.dataset.help) { const h = b.dataset.help; open.has(h) ? open.delete(h) : open.add(h); render(); return; }
    if (b.dataset.tog) { setSetting(b.dataset.tog, !S[b.dataset.tog]); render(); return; }
    if (b.dataset.bind) { bindAct = bindAct === b.dataset.bind ? null : b.dataset.bind; render(); return; }
    if (b.dataset.reset === 'keys') { applyPreset(S.preset in PRESETS ? S.preset : 'wasd'); render(); return; }
    if (b.dataset.reset === 'all') { resetAll(); render(); return; }
    if (b.dataset.set) {
      const k = b.dataset.set, v = JSON.parse(b.dataset.v);
      if (k === 'preset') applyPreset(v);
      else if (k.startsWith('cast')) { S.castMode[+k[4]] = v; saveSettings('castMode'); }
      else setSetting(k, v);
      render();
    }
  });
  $('#set').addEventListener('input', e => {
    const k = e.target.dataset.rng; if (!k) return; const r = rows().find(x => x.k === k);
    setSetting(k, +e.target.value); const em = $(`[data-rv="${k}"]`); if (em && r) em.textContent = r.fmt(+e.target.value);
  });
  // menangkap tombol baru (fase capture supaya tidak ikut menjalankan aksi game)
  addEventListener('keydown', e => {
    if (!bindAct || !H.setOpen) return;
    e.preventDefault(); e.stopImmediatePropagation();
    if (e.code !== 'Escape') { bindKey(bindAct, e.code); SFX('click'); }
    bindAct = null; render();
  }, true);
}
export function openSettings() { H.setOpen = true; bindAct = null; tab = 'dasar'; $('#set').classList.add('on'); render(); SFX('click'); }
export function closeSettings() { H.setOpen = false; bindAct = null; $('#set').classList.remove('on'); }
