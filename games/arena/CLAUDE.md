# Skular Arena: panduan revisi game saja

Folder ini adalah **game mandiri** (Vite + Three.js, tanpa Laravel). Untuk revisi desain/gameplay game, cukup kerja di
sini supaya hemat token: **jangan membaca AGENTS.md, app/, resources/, atau tests/ Laravel** kecuali revisinya
menyentuh Koin/XP di server.

## Peta file
- `src/` kode game (main, game, home, hud, shopui, economy, profile, ...), `src/style.css` gaya UI game.
- `src/wallet.js` satu-satunya penghubung ke Skular (Koin Skular + XP). Jangan diubah untuk revisi desain.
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
- Mata uang: **Emas** (main, lokal), **Serpihan** (lokal), **Koin** = Koin Skular (uang asli, saldo di server,
  1 Koin = Rp100). Semua perubahan `PR.berlian` otomatis dikirim ke server lewat `wallet.js`; hadiah gratis dibatasi
  server (`config/coins.php`). Peti dan hadiah tidak boleh mengeluarkan Koin dengan peluang acak.
- Isi Koin hanya lewat Toko Skular (`openTopUp()`); jangan membuat jalur pembayaran di dalam game.
- Belajar tetap jadi jeda (kuis beasiswa), bukan penghalang main.
