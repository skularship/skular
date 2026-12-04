# Handoff revisi Skular (2026-12-05)

Bekal untuk melanjutkan revisi di chat lain. Baca dulu `AGENTS.md` (aturan 1-17) dan `docs/product-blueprint.md`.

## Status repo

- Branch kerja: `claude/stoic-planck-v6rrkb`. Semuanya sudah di-push, belum ada PR.
- Commit terakhir: `2470152 docs: menu baru, esai Isi dengan AI, Toko, dan alat admin revisi 2026-12-05`.
- Aturan commit:
  - Pesan dalam Bahasa Indonesia, dengan prefix `feat(...)`/`fix(...)`/`docs:`/`build:`.
  - Stage file satu per satu, jangan `git add -A`.
  - Setelah ada perubahan frontend: jalankan `npm run build`, lalu commit `public/build`.

## Yang sudah selesai (revisi "Lanjut Revisi")

1. **Navigasi**
   - Menu: Daftar, Beasiswa, Latihan (`/latihan`), Game (`/game`), Toko (`/premium`), Pengaturan.
   - Lonceng notifikasi kanan atas: `Notifications\Bell`, tabel `notices`, admin *Konten Publik > Notifikasi mentee*.
2. **Daftar**
   - Kartu beasiswa bertumpuk dengan tombol atas/bawah.
   - Copy ringkas dengan contoh terisi; isi tambahan dibuka bertahap.
   - Langkah terkunci tidak dijejer.
3. **Preferensi**
   - `users.ui_density` (kecil/normal/besar, `data-density` di `<html>`).
   - `users.tours_enabled` (default aktif).
   - Diatur di Pengaturan dan di profiling (`Settings\DisplayPreferences`).
4. **Pengalaman (STAR+L)**
   - Tombol suara/curhat (`resources/js/voice-dictation.js`, Web Speech API di browser, tidak memakai kuota AI).
   - Contoh kategori saat hover/tekan lama; tingkat "Lainnya" diketik sendiri.
   - 3 contoh STAR+L dibuka satu per satu; ucapan slang acak (`journey.cheers`).
   - Perayaan layar penuh setelah pengalaman selesai.
5. **Esai**
   - Contoh asli dari esai lolos BU 2023-2025, disamarkan (`journey.essay.real_examples`), ditambah jebakan (`pitfalls`).
   - "Isi dengan AI" (`EssayDraftAgent`, `JourneyAiService::draftFullEssay()`):
     - Terbuka setelah pengalaman minimal, jagoan, dan benang merah selesai.
     - Mengikuti aturan RnD Pola Kelolosan BU; fakta yang belum ada ditulis `[penanda]`.
     - Draf disimpan di `journey_ai_drafts` beserta checklist parafrase.
   - Mode Kanvas vs Per blok (`scholarship_applications.essay_*`); tanpa persen porsi.
6. **Pro terkunci**: `<x-premium.cloud-lock>` menampilkan contoh isi yang memudar di balik awan (berkas unggah, Vault, Checklist).
7. **Toko (`/premium`)**
   - Gaya pintarly:
     - Di dalam shell aplikasi bila login; banner "Masuk dulu" untuk tamu.
     - Urutan paket 12 → 1 → 6 dengan label "Paling hemat"; harga per hari.
     - Hitung mundur promo (hanya selama promo launching berjalan); angka harga naik saat dipilih.
     - Manfaat dibuka bertahap; testimoni berjalan (marquee).
   - Bukti sosial selalu asli:
     - `PremiumShowcaseService`.
     - `pricing.social_proof_min` (env `PRICING_SOCIAL_PROOF_MIN`).
     - Tabel `testimonials`, wajib `has_permission`.
8. **Perayaan layar penuh** (`resources/js/celebrate.js`, `.sk-celebrate`)
   - Dipicu lewat `celebrate()` / `celebrateNextPage()` (flash session dibaca `partials/celebrate-flash`).
   - Muncul setelah: pengalaman, esai, profiling pertama, Try Out, Tes IQ, pembayaran (sekali per order).
   - Tidak pernah menampilkan skor.
9. **Admin**
   - Notifikasi mentee, Testimoni.
   - Soal Game (`game_statements`, tombol "Salin soal bawaan"; game memakai config sampai `game.min_statements` = 10 soal aktif).
   - Widget "Progres Daftar mentee" (`JourneyProgress`).
   - Tahapan khusus beasiswa dari AI (dengan animasi menunggu) + "Sudah dipelajari".
   - `RoleSeeder` sudah memuat izin baru.
10. **Performa**: badge lonceng memakai cache `notices:active-windows`, dihapus otomatis saat notice disimpan.

## Hal terbuka / perlu dicek

- `AI_ANALYSIS_MODEL` masih kosong (memakai model default); isinya keputusan tim.
- Filter syarat beasiswa disusun dari pengetahuan umum karena situs referensi (schoters, satubeasiswa) diblokir. Perlu dicek tim.
- Toko versi login (bar beli mengambang di atas menu bawah HP) belum dicek dengan screenshot.
- PHPStan belum dijalankan.
- 3 test jpeg `ScholarshipCardTest` gagal hanya karena lingkungan pengerjaan.
- Setelah deploy, jalankan:

```bash
php artisan migrate
```

```bash
php artisan db:seed --class=RoleSeeder
```

## Cara kerja teknis (lingkungan cloud)

- PHP lokal terlalu lama; test berjalan lewat docker image `skular-php85`:

```bash
docker run --rm -e APP_KEY=... -v $PWD:/app -w /app skular-php85 php vendor/bin/pest tests/Feature/...
```

- `.env` bisa menunjuk DB bersama. Untuk preview, pakai SQLite terpisah dan `php -S` dari folder `public` (bukan `artisan serve`, yang tidak meneruskan env ke proses anak).
- Build frontend:

```bash
NODE_USE_ENV_PROXY=1 npm run build
```

- Test penting:
  - `tests/Feature/Premium/TokoRevisionTest.php`
  - `Journey/EssayRevisionTest.php`
  - `Journey/ExperienceEditorRevisionTest.php`
  - `Navigation/NoticesAndMenusTest.php`
  - `Settings/DisplayPreferencesTest.php`
  - `Admin/ContentToolsAdminTest.php`
  - `Performance/QueryBudgetTest.php` (halaman Beasiswa maksimal 8 query)

## Pegangan saat lanjut revisi

- Copy memakai "kamu", tanpa emoji.
- Mentee melihat label, bukan skor.
- Jangan pakai kata "jaminan lolos"/"resmi"/"mitra".
- Warna hanya dari token; gradasi lewat `.sk-grad-*`.
- Animasi hanya transform/opacity, dan mati di reduced motion.
- Draf AI tidak pernah tersimpan sebagai jawaban; AI tidak boleh menambah fakta.
- Migration hanya menambah (additive); data mentee jangan ditimpa.
- Route baru masuk grup `auth`+`verified`+`legal.consent` dan grup under-construction; tambah langkah tur untuk halaman baru.
