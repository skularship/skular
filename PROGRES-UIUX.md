# Progres penyelarasan UI/UX Skular dengan prototype ESTAFET

Dokumen kerja untuk migrasi rasa UI (bentuk, layout, gerak, bunyi, tipografi) ke gaya ESTAFET
(`Rafifs-ops/estafet-mockup`). Warna brand, logika bisnis, data, route, dan aturan produk tidak berubah.
Diperbarui setiap tahap selesai.

| Tahap | Isi | Status |
|---|---|---|
| 0 | Audit dan rencana | Selesai |
| 1 | Pondasi: font, token, utilitas, komponen dasar, SFX, motion, page transition | Selesai (Beranda sebagai contoh) |
| 2 | Sidebar + layout app (desktop, drawer, bottom nav, header HP) | Selesai, dicek di browser 375/768/1440 |
| 3 | Landing page | Selesai (kerangka disetujui 2026-12-04) |
| 4 | Profiling + layar Menyusun + rekomendasi + Profiling Kilat | Selesai (storyboard disetujui 2026-12-04) |
| 5 | Halaman lain per kelompok | Selesai (7 kelompok, bagian 5) |
| 6 | QA dan bersih-bersih | Selesai (bagian 6) |

---

## 0. Audit

### Inventaris

- 157 view Blade di luar `filament/` (livewire 66, components 63, layouts 9, partials 7, legal 4, errors 1).
- Titik ungkit terbesar ada di komponen: `x-actions.button` (178 pemakaian di 40 file), `x-actions.link-button`
  (135 di 33 file), `x-ui.card` (114 di 32 file). Mengubah komponen ini otomatis mengubah sebagian besar app.
- Hook test/tur: 371 nilai unik `data-test`/`data-tour` (snapshot disimpan sebelum perubahan; dicek ulang tiap tahap).
  `data-tour`: `main-nav`, `event-tabs`, `iq-hero`, `cv-reference-panel`, `match-cta`, `scholarship-filters`, `tryout-hero`.
- Admin Filament memuat font sendiri (`->font('Rubik')`) dan hanya `resources/css/prose.css` dari Vite, jadi tidak ikut berubah.

### Pemakaian kelas lama (file / kemunculan)

| Kelas | File | Kemunculan | Rencana |
|---|---|---|---|
| `clay`, `clay-sm`, `clay-press` | 4 | 85 | Hampir semua di landing; hilang saat landing ditulis ulang (tahap 3), utilitas dihapus di tahap 6 |
| `brand-gradient` (+`-teal`, `-warm`) | 26 | 44 | Komponen dasar sudah pindah ke warna solid; sisa di halaman dibereskan per kelompok (tahap 5) |
| `hero-mesh`, `tint-*`, `card-brand`, `brand-grid` | 8 | 10 | Diganti panel `x-ui.page-hero` / tint `*-soft` solid |
| `uppercase` (+`tracking-wide*`) | 28 | 53 | Label jadi sentence case (`.sk-label`) per kelompok |
| `rounded-lg` | 26 | 48 | Naik ke skala besar per kelompok |
| `data-reveal` | 1 | 13 | Sudah digabung ke sistem reveal baru (`motion.js`) |
| `sk-rise`, `sk-pop`, `sk-lift` | 14 | 14 | Dipertahankan (sudah satu bahasa dengan ESTAFET `rise`/`pop`) |

### Pemetaan kelas lama ke baru

| Lama | Baru |
|---|---|
| `brand-gradient` pada tombol | `sk-btn-3d sk-btn--primary` (gold solid + edge) |
| `bg-brand-teal` pada tombol | `sk-btn-3d sk-btn--teal` |
| Tombol outline zinc | `sk-btn-3d sk-btn--outline` (putih, edge `brand-sand`) |
| `rounded-3xl border shadow-soft` (kartu) | `.sk-card` (radius 22px, garis hangat, bayangan lembut) |
| `tint-amber/teal/peach`, `card-brand` | tint solid `bg-brand-*-soft/70` |
| Input `rounded-lg border-zinc-200` | `.sk-field` (+ `.sk-field--error`) |
| Label `text-xs uppercase tracking-widest` | `.sk-label` (12px, sentence case) |
| `clay*` | `.sk-card` / `.sk-btn-3d` (dihapus di tahap 6) |
| `.js [data-reveal]` (satu arah) | `.sk-reveal` dua arah, ditambahkan JS saja |

### Test yang menyentuh markup

- `LandingPageTest`: anchor `manfaat, cara-kerja, cek-kesiapan, persiapan, mulai`, `href="#cek-kesiapan"`,
  `id="landing-mobile-menu"`, satu `<h1`, copy hero, `Informasi Beasiswa`, `Step-by-step Daftar`, `sk-rotator__word`,
  frasa berputar, disclaimer + `data-test="landing-disclaimer"`, label `AiScoreLabel`, "Ilustrasi tampilan",
  larangan klaim. **Satu assertion akan berubah di tahap 3:** `the fact strip repeats its content` (marquee)
  karena marquee dihapus sesuai spesifikasi. Assertion aturan produk (disclaimer, label bukan skor, satu h1,
  tanpa klaim) tidak disentuh.
- `ProfilingWizardTest`: `x-model="answers.*"`, `name="answers.level"`, `type="radio"`, `data-test="option-*"`,
  tanpa `$wire.set`, alur `submit()` + `assertRedirect`. Struktur DOM boleh berubah selama atribut ini tetap.
- `PracticeFeedbackDisplayTest`, `RichContentTest`, `ModuleCoreSectionsTest`: kelas di materi (`sk-prose`, `sk-h1/h2`,
  `font-semibold text-zinc-900`). Tidak disentuh.
- `LightModeTest`: meta `color-scheme`, tanpa toggle tema. Tetap.

### Risiko

1. **Morph Livewire menghapus kelas dari JS.** Reveal hanya ditambahkan JS dan elemen yang sudah pernah di-*arm*
   tidak di-*arm* ulang, jadi morph paling buruk membuat elemen tampil biasa, tidak pernah tersembunyi.
2. **Transform tertinggal di `main`** bisa memerangkap elemen `fixed` (modal). Animasi masuk halaman memakai
   `animation-fill-mode: backwards` dan kelasnya dilepas di `animationend`.
3. **Bunyi masuk ke transkrip Speaking.** SFX di-*suspend* selama perekaman (`speech-recorder.js`).
4. **Backdrop blob menutupi konten** (elemen `fixed` berada di atas blok biasa). `.sk-backdrop` memakai `z-index: -1`.
5. **Ukuran tombol naik** (xs 24→32px, base 40→44px, lg 48→56px). Sesuai target sentuh 44px, tapi bisa menggeser
   layout padat; dicek per kelompok di tahap 5.
6. **Performa landing**: tambahan font (Nunito 5 bobot, Inter variable) dan backdrop-filter. Preload Nunito dibatasi
   ke 700/800; Inter memakai `unicode-range` (hanya subset latin yang diunduh).

---

## 1. Pondasi (selesai)

**Font**
- `@fontsource-variable/inter` dipasang (npm, tanpa script install, aman dengan `ignore-scripts=true`).
  `app.css` mengimpor `@fontsource-variable/inter/opsz.css`; `body` memakai `font-optical-sizing: auto`.
- `--font-sans` = Inter Variable, `--font-display` = Nunito (utilitas `font-display` otomatis tersedia).
- Nunito: bobot 400, 600, 700, 800, 900; preload hanya 700 dan 800. Bobot 400 tetap ada karena Nunito juga font
  materi opsional (`config/content.php`).
- Rubik keluar dari `--font-sans`. **Keputusan:** Rubik tetap di `bunny()` sebagai font materi opsional tanpa preload,
  karena `config/content.php` masih menawarkannya untuk Inti Materi dan materi lama bisa memakainya. Admin Filament
  tetap Rubik (dimuat Filament sendiri).
- Aturan pakai: h1-h4, `button`, `.num` = Nunito (di `@layer base`, jadi utilitas `font-sans` masih bisa menimpa);
  `h1/h2.font-bold` = 800; input/textarea/select = Inter; `.sk-prose` mewarisi font (default Inter, pilihan admin tetap).

**Token** (`@theme`, tanpa hex baru): `brand-line`, `brand-sand`, `brand-gold-edge`, `brand-teal-edge`,
`brand-ink-edge` diturunkan dengan `color-mix()` dari token yang ada; `--shadow-card`.

**Utilitas** (`app.css`): `.sk-card`, `.sk-glass`, `.sk-glass-pill`, `.sk-glass-dark`, `.sk-btn-3d` + `--btn-edge`,
`.sk-btn--primary|teal|dark|outline|danger`, `.sk-field` (+`--error`), `.sk-label`, `.sk-backdrop`,
`sk-no-scrollbar`; motion: `.sk-reveal` (+`data-rv`), `.sk-page-enter`, `.sk-rise-1..4`, `.sk-opt-in` (`--i`),
`.sk-tick`, `.sk-confetti`. Semua mati di `prefers-reduced-motion`. `:focus-visible` global (teal, amber di latar gelap).
Alias `clay*` masih ada sampai landing ditulis ulang.

**Komponen**: `actions/button`, `actions/link-button` (props dan loading sama; varian baru `teal`, `dark`, `filled`;
ukuran h-8/h-10/h-11/h-14), `ui/card` (+varian `rose`), `ui/pill` (+`gold`), `ui/progress` (+`lg`), `ui/ring-progress`,
`ui/stepper`, `ui/stat`, `ui/icon-badge`, `ui/section-heading`, `ui/empty-state`, `forms/input`, `forms/select`,
`forms/selection-card` (bentuk `opt`, bunyi `select`). Baru: `ui/page-hero`, `ui/confetti`, `ui/sound-toggle`,
`partials/backdrop`.

**SFX** (`resources/js/sfx.js`): port apa adanya dari ESTAFET, kunci `skular.sfx.v1`, volume 0,3, 14 jenis bunyi.
Listener klik global sekali (`window.__skularSfx`), pemetaan: default `tap`; `.sk-btn--primary` =
`next`; `.sk-btn--teal|dark` = `select`; checkbox = `check/uncheck`; `data-sfx` menimpa, `data-sfx="none"` diam;
disabled diam. `page` saat `livewire:navigated` (bukan saat load pertama, tidak jika ada bunyi <250ms).
API: `window.skularSfx.play()`, Alpine `$sfx('success')`, event `sfx` (juga dari Livewire `dispatch('sfx', name: ...)`).
`data-sfx-scope="quiet"` (untuk runner Try Out / Tes IQ, dipasang di tahap 5) membatasi ke `tap`/`select`.
Perekaman Speaking: `suspend('speech')` di `record()`, `resume` di `finishStop()`, `cleanup()`, dan saat mikrofon ditolak.

**Motion** (`resources/js/motion.js`): `x-reveal[:variant]="step"` dua arah, sistem `[data-reveal]` lama digabung
(satu observer), `data-auto-reveal` di `main` app (mengecualikan `fixed`, `sticky`, dialog, `[data-no-reveal]`,
elemen `sk-rise/sk-pop`), `x-scrub[:pass|top]` (`--p`), `x-tilt` (maks 4°), `x-parallax`, `x-magnet`,
`skularCountUp(n)`, page transition di `[data-page-root]` saat `livewire:navigated` (progress bar lama tetap jalan).

**Contoh halaman**: Beranda memakai `x-ui.page-hero` teal, ring/stat baru, label sentence case. Copy hero:
emoji dan em-dash dihapus ("Hai, :name", "Yuk cicil lagi hari ini.", "... hari ini. Pelan-pelan asal konsisten.").

## 2. Sidebar dan layout app (selesai)

- Desktop: pembungkus `sticky top-0 h-dvh p-3 pe-0`, panel `sk-glass` 264px radius 30px.
- Label grup `sk-label` (sentence case). Item 40px radius 12px, ikon 16px; aktif = `sk-glass-pill`, teks 800,
  ikon oranye brand, penanda kecil gold di kanan.
- Bawah: kartu "Profil Diri belum lengkap" (gold-light, tetap hanya jika profil belum lengkap) → Panel Admin
  (khusus admin) → user menu → sound toggle → `<x-legal.links>`. Tagline uppercase di bawah sidebar dihapus.
- Latar: `brand-cream` + `partials/backdrop` (blob amber, teal, peach, mint).
- HP: header `sk-glass rounded-b-[22px]` (tombol menu kotak, logo, sound toggle, user menu), drawer memakai panel
  yang sama, bottom nav melayang `inset-x-3 bottom-3` radius 24px, ikon aktif dalam pill gold `h-7 w-10`.
  Isi dan urutan link tetap. `data-tour="main-nav"`, `aria-*`, `data-test="sidebar-menu-button"` tetap.
- Bottom nav `z-30` (di bawah overlay drawer `z-40`), supaya drawer kaca tidak tertimpa teks bottom nav.
- Dicek di Edge headless (DB SQLite terpisah, bukan DB `.env`): Beranda di 1440, 768, 375 dan drawer 375, tanpa error
  konsol. Screenshot ada di scratchpad sesi (tidak di-commit).

## 3. Landing page (selesai, kerangka disetujui)

Prinsip: satu pesan, sedikit elemen, gerak dari scroll. 6 bagian + footer. Yang dihapus: marquee fakta, dekorasi clay,
ajakan ganda, kartu fitur berlapis, bagian "Manfaat" dua panel besar (isinya pindah ke tahap 2 dan 3 Cara kerja).

| # | Bagian | Anchor | Isi dan copy |
|---|---|---|---|
| 1 | Navbar melayang `sk-glass` | – | Logo · Cara kerja · Cek kesiapan · FAQ (· Harga jika `pricing.enabled`) · sound toggle · "Masuk" (outline) · "Daftar gratis" (3D). Menu HP `id="landing-mobile-menu"` tetap. |
| 2 | Hero | `manfaat` | Pill: "Untuk pelajar Indonesia yang mau daftar beasiswa". H1 (satu-satunya): "Banyak Beasiswa. Dalam Satu Website." + baris berputar "Lebih Banyak. / Lebih Cepat. / Lebih Pede." (sr-only: "Lebih banyak, lebih cepat, lebih pede."). Pendukung: "Dari bingung sampai submit, untuk beberapa beasiswa sekaligus. Isi profil sekali, sisanya kami bantu urutkan." Tombol: "Daftar gratis" (3D, magnet) + "Lihat cara kerjanya" (outline). Baris kecil: "Daftar akun Skular gratis. Pendaftaran beasiswanya sendiri selalu gratis di situs resmi penyelenggara." (kalimat lama yang sudah benar; usulan "Tidak perlu kartu kredit" **tidak** dipakai karena tidak tercatat di kebijakan). Kanan: 4 kartu ilustrasi (Profil Diri, rekomendasi label "Sangat cocok", langkah modul Pembukaan/Praktik/Quick Question/Checkpoint, Beasiswa Saya "Sudah submit") dengan `x-parallax` + menyebar saat scroll (`x-scrub`), label "Ilustrasi tampilan". |
| 3 | Cara kerja | `cara-kerja` | Judul: "Satu kali persiapan untuk banyak beasiswa." Panggung sticky ±320vh, 4 tahap, teks kiri + layar ilustrasi kanan berganti mengikuti scroll (dua arah): (1) "Isi Profil Diri sekali" · "8 pertanyaan singkat. Mau ubah kapan aja juga bisa." (2) **"Informasi Beasiswa"** · "Lihat beasiswa yang cocok sama profilmu, lengkap dengan alasannya. Pilih sampai 5. Fokus ke satu dulu juga boleh." (3) **"Step-by-step Daftar"** · "Pembukaan, Praktik, Quick Question, Checkpoint. AI kasih masukan berupa label: Sangat baik, Baik, Cukup, Perlu diperbaiki." (4) "Submit di situs resmi" · "Daftar langsung di situs penyelenggara, lalu catat hasilnya di Beasiswa Saya." HP: 4 kartu vertikal dengan `x-reveal`. |
| 4 | Cek kesiapan | `cek-kesiapan` | Profiling Kilat gaya baru (lihat 4.5). |
| 5 | Prinsip | `persiapan` | Judul: "Yang kami pegang". 3 kartu: "Jawabanmu tetap tulisanmu" (AI menjelaskan dan menilai, tidak menulis jawaban akhir) · "Label, bukan angka" (4 label `AiScoreLabel`) · "Daftar selalu di situs resmi" (Skular tidak menentukan hasil seleksi, tanpa janji lolos). |
| 6 | Harga + FAQ | `harga` (jika aktif) | Harga tetap dari `PricingService` (hanya jika `pricing.enabled`), lalu FAQ admin (accordion ringkas). |
| 7 | CTA akhir | `mulai` | Panel teal-deep radius besar: "Mulai dari profil, sisanya pelan-pelan." + satu tombol 3D "Daftar gratis" (atau "Buka Dashboard" jika login). |
| 8 | Footer | – | Disclaimer `data-test="landing-disclaimer"` dengan kalimat lama ("tidak berafiliasi dengan penyelenggara beasiswa mana pun", "selalu gratis dan dilakukan di situs resmi penyelenggaranya"), link legal, link Masuk / Daftar. |

Perubahan test: test `the fact strip repeats its content so the loop is seamless` diganti (bukan sekadar dihapus)
dengan `the how-it-works stage shows all four steps with labels instead of scores`, karena marquee sudah tidak ada.
Semua assertion lain tetap lulus tanpa diubah.

### Catatan pengerjaan

- File: `welcome.blade.php` (ditulis ulang), `partials/landing-stage-screen.blade.php` (baru, layar ilustrasi per
  tahap, `$compact` untuk versi HP), `components/landing/cta.blade.php` (clay → `sk-btn-3d`), `pricing/price-card`
  (kartu `sk-card`, unggulan = border gold + edge 3D, "Paling populer" sentence case). CSS marquee dan `sk-float` dihapus.
- Navbar landing memakai `.sk-glass-lite` (putih hampir opak, garis tipis, satu bayangan), bukan `.sk-glass` penuh.
  Backdrop blob di landing hanya di belakang hero (`partials.backdrop` dengan `local`, posisi absolute), bukan fixed.
  Alasan: dengan glass penuh + backdrop fixed, TBT Lighthouse naik dari ±170ms ke 1,5-4,7 detik (raster di
  compositor; dibuktikan dengan mematikan tiap bagian satu per satu). Layout app tetap memakai glass penuh.
- Animasi masuk (`skular-rise`, `.sk-reveal`, page enter) sekarang hanya transform + opacity. `filter: blur()` hanya
  di varian eksplisit `x-reveal:blur`, karena filter tidak bisa di-composite dan dicat ulang di main thread.
- Blob backdrop memakai `radial-gradient(closest-side, currentColor, transparent)` (warna dari kelas `text-*`), bukan
  `filter: blur(64px)`.

### Lighthouse (mobile, throttling bawaan, Edge headless, 3 kali, server lokal SQLite)

| | Perf (median) | A11y | FCP | LCP | TBT (median) | CLS |
|---|---|---|---|---|---|---|
| Sebelum (67f4832) | 52 (48-64) | 97 | 3,1-4,2 dtk | 6,7-7,1 dtk | 170 ms | 0-0,248 |
| Sesudah | 60 (34-61) | 97 | 4,6-5,8 dtk | 6,6-7,0 dtk | 190 ms (150-1.320) | 0 |

Angka FCP/LCP lokal dipengaruhi `php artisan serve` (satu thread) dan font; nilai absolut tidak mewakili production.
Satu dari tiga run sesudah masih punya TBT tinggi (1,3 dtk); sumbernya raster awal di emulasi GPU software.

## 4. Profiling (selesai, storyboard disetujui)

### 4.1 Wizard (satu pertanyaan per layar)

| Layar | Isi | Gerak | Bunyi |
|---|---|---|---|
| Bar atas | Tombol kembali bulat (`profiling-back`), progress bar 10px radius penuh (lebar transisi 0,7s), sound toggle kecil. Titik langkah (`stepper-dot-*`) tetap ada untuk lompat langkah, diperkecil di bawah bar. | Lebar bar beranimasi | Kembali = `back` |
| Pertanyaan | Gelembung chat di samping avatar logo Skular (`x-brand.app-logo-icon`, **bukan maskot** sampai ada keputusan). Teks muncul kata demi kata 55ms/kata. Teks bantu kecil (alasan pertanyaan) muncul setelah kalimat selesai. | Kata: opacity + blur 4px → 0 | – |
| Pilihan tunggal (jenjang, SKTM, jenjang tujuan, lokasi, rumpun) | Kartu `opt` (`x-forms.selection-card`), masuk bertahap 50ms (`.sk-opt-in`). Terpilih: border gold + latar amber lembut, centang pop. **Otomatis lanjut 420ms** setelah dipilih (hanya pilihan tunggal). | Stagger + pop | `select`, lalu `next` saat pindah |
| Usia | Stepper besar − / + (tombol 56px), angka 56px Nunito `num`, angka geser naik/turun saat berubah. Input `input-age` tetap ada (bisa diketik). | Angka slide 0,25s | `tap` |
| IPK | Slider tebal (track 10px, thumb 28px), angka besar + label teks "Sangat baik" (≥3,5) / "Baik" (≥3,0) / "Cukup" (<3,0); input `input-gpa` tetap untuk mengetik. | – | `tap` saat lepas |
| Telepon | Input besar h-14 dengan prefix "+62" (`input-phone` tetap). | – | – |
| Transisi antar pertanyaan | Maju: masuk dari kanan (x 24px + blur 8px); mundur: dari kiri. 0,35s. | | |
| Tombol bawah (sticky) | 3D full width h-14 "Lanjut" (`profiling-next`, abu kalau belum valid); langkah terakhir "Lihat rekomendasiku" (`profiling-finish`). Hint: "Pertanyaan X dari 8 · tekan Enter untuk lanjut". Enter = lanjut. | Tekan turun 3px | `next` |

Tidak berubah: state Alpine (`answers`, `step`, `steps`), validasi klien, nama field, `x-model`, `$wire.submit(answers)`,
autosave `sessionStorage`, semua `data-test`.

### 4.2 Layar "Menyusun rekomendasi"

Muncul setelah klik "Lihat rekomendasiku" dan validasi klien lolos; menggantikan isi kartu wizard.

| Waktu | Kejadian | Bunyi |
|---|---|---|
| 0 ms | Kartu berganti (blur + rise). Cincin SVG amber 0%, ikon sparkles di tengah. Judul "Lagi nyusun beasiswa yang cocok buatmu". 3 baris abu. | – |
| 0-650 ms | Baris 1 "Nyocokin profilmu dengan beasiswa yang ada" berputar → tercentang (pop). Cincin 33%. | `check` |
| 650-1300 ms | Baris 2 "Ngurutin dari yang paling cocok" → tercentang. Cincin 66%. | `check` |
| 1300 ms | **Baru** `$wire.submit(answers)` dipanggil. Baris 3 "Nyiapin langkah belajarmu di Daftar" berputar selama request. | – |
| Respons sukses | Hook `Livewire.hook('commit')` → `succeed`: baris 3 tercentang, cincin 100%, bunyi sukses. Redirect tetap dilakukan server (`profiling.recommendation` atau `feedback.commitment`), jadi `assertRedirect` di test tidak berubah. | `success` |
| Respons `ok: false` | Layar Menyusun ditutup, kembali ke langkah yang error (`result.step`), pesan tampil di field. Tanpa bunyi sukses. | – |
| Gagal jaringan | Layar ditutup, pesan "Koneksi lagi kurang stabil nih. Tenang, jawabanmu masih aman di halaman ini. Coba kirim ulang ya." (em-dash lama dihapus). | – |
| Reduced motion | Tanpa animasi kata dan cincin; centang tampil langsung, submit langsung dipanggil. | sama |

### 4.3 Halaman rekomendasi (setelah profiling)

Kartu beasiswa masuk bertahap (`sk-pop` + stagger 70ms), konfeti ringan sekali (`x-ui.confetti`, tanpa bunyi karena
halaman baru dimuat). Label kecocokan tetap label. Konfeti hanya saat datang dari profiling (penanda sesi sekali pakai),
bukan setiap kunjungan.

### 4.4 Tab Profil Diri

Tab "Profil & Target Beasiswa" / "CV Saya" tetap. Wizard di kolom tengah maks 540px, latar putih semi-transparan +
blur, garis lengkung dekoratif lembut kiri-kanan (desktop saja, `aria-hidden`).

### 4.5 Profiling Kilat (landing)

Versi ringkas pola yang sama: satu pertanyaan per layar dengan kartu `opt` + lanjut otomatis 420ms, lalu layar memproses
singkat (2 baris centang, ±1,1s) sebelum hasil label muncul. Logika, teks, dan `data-test` yang di-assert
`QuickAssessmentTest` tetap.

### 4.6 Catatan pengerjaan dan penyimpangan dari storyboard

- Pertanyaan: `livewire/profiling/partials/question.blade.php` (dipakai wizard dan Profiling Kilat). Kalimat lengkap
  ada sebagai teks `sr-only` (pembaca layar dan test membaca satu kalimat utuh); kata-kata animasi `aria-hidden`.
- Avatar = ikon persegi Skular (`/icon-192.png`). `x-brand.app-logo-icon` ternyata wordmark lebar, jadi tidak dipakai.
- **Tanpa prefix "+62" di telepon.** Nomor disimpan persis seperti diketik (validasi 10-15 karakter, boleh diawali 0).
  Prefix visual akan membuat mentee mengetik tanpa 0 dan mengubah data yang tersimpan; diganti ikon telepon.
- Tanpa blur di animasi kata dan transisi antar pertanyaan (hanya transform + opacity), sesuai temuan performa tahap 3.
- Lanjut otomatis 420ms hanya setelah ketukan/klik (`pointerdown`), tidak saat panah keyboard menggeser pilihan radio.
- Tombol "Lanjut" berbentuk outline abu selama jawaban kosong, tetap bisa ditekan agar pesan validasi muncul.
- Tombol kembali (`profiling-back`) pindah ke bar atas. Sound toggle tidak diulang di wizard karena sudah ada di
  sidebar dan header HP.
- Layar Menyusun: `data-test="profiling-composing"`; Profiling Kilat: `data-test="quick-processing"` (hook baru).
  Sukses ditandai dari hasil `$wire.submit()` (`ok: true`); redirect tetap dari server.
- Konfeti rekomendasi memakai penanda `sessionStorage` sekali pakai (`skular.profiling.celebrate`) yang ditulis wizard
  saat simpan sukses, jadi tidak ada perubahan PHP/session server.
- Diuji di browser (Edge headless): pilih kartu → lanjut otomatis, stepper usia (kosong → 17, lalu ±1), slider IPK,
  kembali, lompat lewat titik langkah, validasi akhir melompat ke langkah kosong, layar Menyusun sampai tahap 3, lalu
  pindah ke `/profiling/recommendation` tanpa error konsol.

---

## 5. Halaman lain (selesai)

Pola umum: gradasi jadi warna solid, label grup jadi `sk-label` (sentence case), kartu memakai `sk-card`/`shadow-card`,
panel atas halaman lewat `<x-ui.page-hero>` atau prop `hero="tone"` di `<x-ui.section-heading>` (slot menjadi area aksi),
dan copy dibersihkan dari em-dash, emoji, serta tanda seru berlebihan.

| Kelompok | Halaman | Catatan |
|---|---|---|
| 1 | Beranda, Daftar (`/roadmap`) | Roadmap `hero="mint"` |
| 2 | Beasiswa (indeks, detail, rekomendasi, tracker, dashboard) | Hero amber; detail memakai panel `bg-brand-teal-deep`; blob dekoratif dihapus |
| 3 | Modul, Perpustakaan, komitmen akses gratis | Header modul `bg-brand-mint-soft`; bunyi: kirim praktik `ai`/`upload`, nilai ulang `ai`, Quick Question `check`, masukan + lanjut `success`, komitmen `unlock` |
| 4 | Try Out, Tes IQ | `data-sfx-scope="quiet"` di akar runner (hanya `tap`/`select`) |
| 5 | Event, Panduan, Bantuan, Vault, Premium, CV | Hero teal; Vault `tone="rose"` + `sk-field`, unggah berbunyi `upload` |
| 6 | Layout auth, 404, under construction | 404 memakai tombol 3D solid di CSS inline (halaman berdiri sendiri) |
| 7 | Product Tour, toast | Kartu tour radius 22px + tepi solid, Lanjut = tombol 3D teal, bunyi `next/back/skip/success`; toast `sk-glass` |

## 6. QA dan bersih-bersih (selesai)

- Utilitas lama dihapus dari `app.css`: `clay*`, `brand-gradient*`, `hero-mesh`, `tint-*`, `card-brand`, `brand-grid`.
  `sk-word-in` dan `sk-rotator` tetap (dipakai hero landing). Selektor `brand-gradient` di pemetaan SFX ikut dibuang.
- Kelas `dark:` dihapus dari semua view mentee (UI light-only), begitu juga aturan `.dark .faq-answer`. View di
  `resources/views/filament` tidak disentuh (panel admin tetap punya dark mode).
- DoD: hook `data-test`/`data-tour` tidak ada yang hilang (tambahan: `sound-toggle`, `profiling-composing`,
  `quick-processing`); tidak ada nama model AI di `app`/`resources`/`routes`; skor angka tidak muncul di halaman mentee
  selain Try Out dan Tes IQ; efek gerak mati di `prefers-reduced-motion`.

---

## Keputusan

1. CTA utama = `brand-gold` solid + edge `brand-gold-edge`, teks `brand-ink` (paling dekat dengan gradasi amber→oranye
   yang lama, kontras tinggi). `--color-accent` (oranye) tetap untuk aksen kecil (ikon aktif sidebar).
2. **Gradasi → solid (keputusan tim, 2026-12-04).** Semua gradasi brand diganti warna solid. Utilitas `brand-gradient*`
   dihapus di tahap 6 setelah semua halaman pindah.
3. Rubik dipertahankan hanya sebagai font materi opsional (lihat bagian 1).
4. Avatar di gelembung chat profiling = ikon logo Skular, bukan maskot (disetujui bersama storyboard).
5. Kerangka landing (bagian 3) dan storyboard profiling (bagian 4) disetujui 2026-12-04.

## Pertanyaan terbuka (butuh keputusan tim)

1. **Maskot.** Belum ada aset maskot di repo. Profiling memakai ikon logo; bisa diganti bila aset maskot tersedia.

## Tertunda

- Tidak ada.

## Hasil test

**Tahap 0-2** (2026-12-04): Pint lulus, PHPStan 0 error, Pest 1033 lulus / 2 gagal dari 1035. Dua yang gagal sudah gagal
sebelum perubahan ini (dicek dengan menjalankan test yang sama di kode asli):
- `Events\EventTest` "the event list shows upcoming events...": tanggal acara di-hardcode 2026-11-25, sudah lewat.
- `SmokeTest` "every core mentee page renders...": halaman Profil Diri tidak memuat teks "Profiling", juga gagal di kode asli.
Hook `data-test`/`data-tour`: tidak ada yang hilang, satu tambahan (`data-test="sound-toggle"`).

**Tahap 3** (2026-12-04): semua test yang membuka route `home` lulus (LandingPage, FaqLanding, ProductTour,
PremiumPages, LegalPages, LightMode, Seo, QuickAssessment, GoogleAnalyticsTag, UnderConstruction, Authentication,
Example), kecuali `SmokeTest` yang sudah gagal sebelumnya (lihat atas). Hook `data-test`/`data-tour` tidak berubah.

**Tahap 4** (2026-12-04): `tests/Feature/Profiling` (termasuk ProfilingWizardTest, QuickAssessmentTest),
ProductTourTest, LandingPageTest, dan `tests/Feature/Scholarship` lulus (87 + 120 test). Hook baru:
`profiling-composing`, `quick-processing`; tidak ada yang hilang.

**Tahap 5** (2026-12-04): test per kelompok lulus (Learning 291, Try Out + IQ 109, Scholarship 120, Auth/Legal/UC/
LightMode/Seo 100, Onboarding 30), kecuali `EventTest` yang sudah gagal sebelumnya.

**Tahap 6** (2026-12-04): `composer test` setara (Pint lulus, PHPStan 0 error, Pest 1033 lulus / 2 gagal dari 1035).
Dua yang gagal sama dengan tahap 0-2 (`EventTest` tanggal hardcode, `SmokeTest` teks "Profiling").

**Perbaikan test lama** (2026-12-04): `EventTest` memakai tanggal relatif (`now()->addWeek()`), `SmokeTest` mengikuti
judul halaman sekarang ("Profil Diri", "Daftar modul belajar"). Pest 1035/1035 lulus.
