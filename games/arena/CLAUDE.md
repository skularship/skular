# Skular Arena: panduan revisi game saja

Folder ini adalah **game mandiri** (Vite + Three.js, tanpa Laravel). Untuk revisi desain/gameplay game, cukup kerja di
sini supaya hemat token: **jangan membaca AGENTS.md, app/, resources/, atau tests/ Laravel** kecuali revisinya
menyentuh Diamond/XP di server.

## Peta file
- `src/` kode game (main, game, home, hud, shopui, economy, profile, ...), `src/style.css` gaya UI game.
- `src/wallet.js` satu-satunya penghubung ke Skular (Diamond Skular + XP). Jangan diubah untuk revisi desain.
- Aset besar di `../../public/games/arena/{models,sfx,fonts}` (bukan di folder ini). Hero baru: taruh
  `models/heroes/{nama}/model.glb` + `texture.webp`, manifest dibuat otomatis saat build.
- Hasil build: `../../public/games/arena/index.html` + `assets/` (di-commit, dilayani Laravel di `/games/arena/`).

## Alur revisi
1. `cd games/arena && npm install` (sekali), lalu `npm run dev` untuk coba lokal (dompet otomatis mode lokal).
2. Ubah `src/...`.
3. `NODE_USE_ENV_PROXY=1 npm run build` (di cloud) atau `npm run build`.
4. Commit `games/arena/src/...` + `public/games/arena/index.html` + `public/games/arena/assets/` (+ aset baru).
   Pesan commit `feat(arena): ...` / `fix(arena): ...`.

## Aturan yang tetap berlaku
- Hero, nama, dan art orisinal (bukan tiruan game lain). Peluang peti/gacha selalu ditampilkan dan jujur.
- Mata uang: **Emas** (main, lokal), **Serpihan** (lokal), **Diamond** = Diamond Skular (uang asli, saldo di server;
  revisi 2026-12-08 dulu "Koin"; harga abstrak, jangan tampilkan Rupiah atau kurs per Diamond di game). Semua perubahan `PR.berlian` otomatis dikirim ke server lewat `wallet.js`; hadiah gratis dibatasi
  server (`config/coins.php`). Peti dan hadiah tidak boleh mengeluarkan Diamond dengan peluang acak.
- Isi Diamond hanya lewat Toko Skular (`openTopUp()`); jangan membuat jalur pembayaran di dalam game.
- Belajar tetap jadi jeda (kuis beasiswa), bukan penghalang main.
- Lanjutkan match (revisi 2026-12-05, `src/resume.js`): match berjalan disimpan ke localStorage tiap 4 detik dan saat
  halaman ditutup; saat dibuka lagi pemain memilih Lanjutkan/Main baru. Hanya data logika `G` yang disimpan (tanpa
  `view`, proyektil, objek skill, chest); referensi antar-entity lewat `id`, camp lewat indeks `CAMPS`. Field baru di
  entity yang berisi objek Three.js otomatis dilewati; field yang merujuk objek config harus dicatat di `ser()/des()`.

## Suara (revisi 2026-12-07)
- AudioContext dibuat pada sentuhan/tombol pertama di mana pun (`audio.js`), jadi bunyi menu/lobi ikut keluar.
- Skill tanpa file suara sendiri memakai `skillSfx()` (suara terdekat menurut bentuk skill), bukan bunyi sintetis.
  Hero/skill baru: tambahkan `sfx: '...'` di `config.js` atau entri `sk_{hero}{i}` di `public/games/arena/sfx/manifest.json`.
- Preview video galeri ada di `public/games/previews/arena.mp4`; rekam ulang bila tampilan game berubah banyak.
