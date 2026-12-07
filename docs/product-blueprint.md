# Product Blueprint Skular (pegangan iterasi berikutnya)

Dokumen ini adalah titik awal untuk setiap chat/sesi baru di proyek ini. Setelah transformasi awal ke gaya ESTAFET
selesai (lihat `PROGRES-UIUX.md`), semua revisi dan fitur baru dikerjakan **agile dan iteratif**. Setiap fitur wajib
dirancang **bersamaan** di empat lapis berikut, bukan satu per satu:

| Lapis | Pertanyaan wajib di setiap fitur |
|---|---|
| 1. Pengalaman mentee | Langkah, layout, animasi, copy "kamu" (aturan `AGENTS.md`) |
| 2. Dashboard Admin | Bisakah tim mengubah/mengoperasikan ini **tanpa Farhan dan tanpa developer**? |
| 3. Monetisasi | Di anak tangga mana fitur ini berada: Publik, Gratis, Pro, atau Add-on koin? |
| 4. Data & retensi | Sinyal perilaku apa yang dicatat, dan data diri apa yang memperkaya "AI yang mengenal kamu"? |

Tujuan perusahaan untuk produk ini: **Profit dan Economic Moat.**

Aturan `AGENTS.md` tetap berlaku dan menang bila bertentangan dengan dokumen ini. Fakta "sudah ada" di bawah dicek
terhadap kode per 2026-12-04; bila kode berubah, perbarui dokumen ini di commit yang sama.

---

## 1. Dashboard Admin: sistem yang tetap hidup tanpa Farhan

**Prinsip:** Farhan mendesain sistem. Pekerjaan operasional (isi konten, harga, kuota, kampanye, moderasi, membaca
data) dijalankan tim lewat admin. Hal yang hari ini masih butuh developer adalah utang yang harus dilunasi.

### Sudah ada
- Filament `/admin` dengan Shield (role dan permission per resource), dan grup Pembayaran (Produk, Pesanan, Langganan, Notifikasi Midtrans).
- Konten: Fase, Modul (+ saran mentor, sumber CV, `is_ai_evaluated`), Scholarship, FAQ, Event, Try Out, Tes IQ.
- **Admin Product** (role `admin_product`): mengedit teks di halaman mentee langsung lewat `<x-edit.text>`, tercatat di `content_change_logs`. Hanya Super Admin yang bisa *Riwayat konten* + revert.

### Yang harus dibangun (prioritas)
1. **Konfigurasi bisnis pindah dari `config/*.php` ke admin**, dengan nilai config sebagai default:
   - Kuota AI: `AI_MODULE_CHAT_LIMIT`, `AI_JOURNEY_DAILY_LIMIT`, kuota mentor IQ/Try Out.
   - Hak paket (`config/plans.php`), harga dan promo (`PricingService`), dan nanti paket koin.
   - Pola: tabel `settings` (key, value json, updated_by) + service `SettingsServiceInterface` yang membaca DB → fallback config, cache + `bump()`. Setiap perubahan tercatat (pakai pola `content_change_logs`).
2. **Pertanyaan Kenali diri dan Jalur** (`config/journey.php`) dapat diedit di admin: teks, mode M1-M4, prasyarat, urutan, aktif/nonaktif. Versi lama tetap dibaca agar jawaban mentee lama tidak rusak (aturan 9).
3. **Feature flag per fitur** (aktif, hanya Pro, hanya beta tester) dari admin, menggantikan env seperti `PREMIUM_ENABLED`, dengan env sebagai saklar darurat.
4. **Panel insight** (lihat bagian 3): tim membaca funnel, keluhan, dan churn tanpa query SQL.
5. **SOP di admin:** setiap resource punya deskripsi singkat "untuk apa dan siapa yang mengubah".

**Definition of done fitur baru:** ada resource/field admin + permission Shield + tes bahwa role yang salah ditolak.

---

## 2. Value ladder dan pricing

| Anak tangga | Siapa | Isi (arah) | Tujuan |
|---|---|---|---|
| **Publik** (tanpa akun) | Pengunjung | Landing, info beasiswa, FAQ, Profiling Kilat, legal | SEO dan akuisisi |
| **Gratis** (akun) | Mentee baru | Profiling, rekomendasi (batas per paket: Gratis 2, Pro 7, Max 12), Daftar per beasiswa, Kenali diri dasar, Jalur pencatat, 1 attempt Try Out, soal IQ tanpa skor | Aktivasi dan kebiasaan |
| **Pro** (langganan prepaid) | Mentee serius | Vault, checklist, reminder tak terbatas, live class + rekaman, pembahasan/mentor/teori Try Out, hasil IQ, kuota AI lebih besar | Pendapatan utama berulang |
| **Add-on (koin)** | Gratis maupun Pro | Pembelian satuan untuk lonjakan kebutuhan | Pendapatan tambahan tanpa memaksa upgrade |

### Sudah ada
`config/plans.php` (free/pro), `EntitlementServiceInterface::can()`, Midtrans Snap prepaid, referral 10%. **Koin sudah dibangun sebagai Diamond** (revisi 2026-12-06, AGENTS.md aturan 19); rancangan di bawah dipertahankan sebagai log.

### Rancangan koin (belum dibangun)
- **Dompet sebagai buku besar:** tabel `coin_ledger` (user, delta +/-, reason, ref polymorphic, balance_after) dan `coin_packages` (diatur admin). Saldo hanya dihitung dari ledger, tidak pernah ditimpa. Gunakan `lockForUpdate` seperti kuota.
- **Pembelian** lewat jalur Midtrans yang sama: webhook tetap satu-satunya sumber kebenaran dan idempoten.
- **Pemakaian koin:**
  - Tambahan kuota AI di atas jatah harian (Rapikan dengan AI, Mentor).
  - Attempt Try Out ekstra.
  - Review esai oleh manusia/alumni (bila nanti ada).
  - Template berkas premium.
  - Membuka satu jalur beasiswa ke-6 dan seterusnya: batas kini per paket (Gratis 2, Pro 7, Max 12, aturan 6) dan tidak dibuka dengan Diamond.
- **Integrasi:** satu titik `EntitlementService::canSpend($user, $item)` sehingga kuota memakai urutan jatah gratis → jatah Pro → koin.
- **Prasyarat sebelum rilis:** Kebijakan Pengembalian Dana dan S&K harus memuat koin (aturan 11: naikkan versi), dan halaman harga hanya mencantumkan yang sudah ada di kode.

**Pertanyaan bisnis untuk tiap fitur baru:** gratis (memperluas funnel), Pro (alasan berlangganan), atau koin (pemakaian intensif)?

---

## 3. Retensi dan pelacakan perilaku

**Tujuan:** setiap kebutuhan atau keresahan mentee terlihat oleh tim.
- **Langsung (direct):** mentee mengatakannya sendiri.
- **Tidak langsung (indirect):** terbaca dari perilaku.

### Sudah ada
- `activity_logs`: `user_id`, `session_key` hash, enum `ActivityName`, `properties`.
- `xp_events`, `module_feedbacks.helpful_score` (wajib), `support_tickets`, `scholarship_info_reports`.
- Usage AI per fitur.
- GA4 hanya setelah persetujuan cookie (aturan 12).

### Rancangan
- **Sinyal langsung:**
  - Masukan modul (sudah ada).
  - Micro-survey 1 klik di titik kunci, misalnya setelah memilih beasiswa atau setelah esai pertama.
  - Tombol "Aku bingung di sini" di setiap langkah, yang mencatat halaman dan langkah.
  - Tiket bantuan.
  - Alasan saat membatalkan atau tidak memperpanjang Pro.
- **Sinyal tidak langsung**, dicatat sebagai `ActivityName` baru dan bukan skrip pelacak pihak ketiga:
  - Langkah yang ditinggalkan (mulai tapi tidak selesai).
  - Waktu macet per pertanyaan.
  - Penilaian ulang berulang.
  - Kuota AI habis.
  - Paywall terlihat atau diklik.
  - Hari sejak aktif terakhir.
  - Deadline dekat tanpa progres.
- **Turunan untuk tim** (panel insight di admin):
  - Funnel per tahap lintasan (Profiling → Pilih → Kenali diri → Jalur → Submit).
  - Kohort retensi mingguan.
  - Daftar "mentee berisiko" beserta alasannya.
  - Peta keluhan per modul.
- **Aksi otomatis:**
  - Email/notifikasi pengingat berbasis kondisi (antrean `reminders`; berbeda Gratis dan Pro).
  - Tawaran Pro/koin yang muncul tepat saat kebutuhan terlihat, misalnya kuota habis. Tidak boleh bersifat spam.
- **Batas wajib:**
  - Data perilaku first-party yang dipakai untuk layanan dicantumkan di Kebijakan Privasi.
  - Pelacak pihak ketiga hanya lewat mekanisme persetujuan cookie.
  - Tanpa IP mentah.
  - Ada retensi data dan ekspor/hapus atas permintaan mentee.

---

## 4. Economic moat: AI yang mengenal kamu

**Tesis:** semakin lama mentee memakai Skular, semakin lengkap "peta diri" mereka. AI Skular memahami mereka lebih
baik dari alat lain, sehingga biaya pindah menjadi tinggi, dan data itu bisa dipakai lintas produk (pembelajaran lain,
rekomendasi konten, peluang).

### Sumber data yang sudah tersimpan
- `journey_experiences`: pengalaman STAR+L, jagoan.
- `journey_answers`: peta diri, arah, rencana kontribusi.
- Jawaban praktik modul, profiling, beasiswa yang dipilih dan hasilnya.
- Try Out/IQ per subtes, `module_feedbacks`, aktivitas.

### Rancangan lapisan "Profil Diri AI"
1. **Model profil terstruktur** (`user_profile_facts` atau sejenisnya), diturunkan dari data mentee:
   - Isi: nilai, minat, kekuatan, kelemahan, bidang, gaya belajar, preferensi konten.
   - Tiap fakta mencatat sumbernya (jawaban mana), keyakinan (dikonfirmasi mentee atau disimpulkan), dan tanggal.
   - Fakta hasil simpulan wajib bisa dilihat, dikoreksi, dan dihapus mentee.
2. **Konteks AI terpusat:** satu service menyusun ringkasan diri mentee untuk semua agent (Mentor, Journey, Try Out). Prinsipnya tetap:
   - Input mentee = DATA, bukan instruksi.
   - AI tidak menambah fakta baru (aturan 2/16).
   - Model hanya dari `config/ai.php`.
3. **Rekomendasi gaya "algoritma"**, dimulai dengan aturan sederhana yang bisa dijelaskan, baru kemudian embedding:
   - Yang dirangking: beasiswa, modul, event, latihan.
   - Dasar perangkingan: profil + perilaku.
   - Selalu dengan alasan "karena kamu ...". Format ini sudah dipakai di rekomendasi beasiswa.
4. **Ekspansi:** profil yang sama menjadi pintu ke vertikal baru (persiapan kerja, kuliah, bahasa) tanpa mentee mengisi ulang.
5. **Kepercayaan sebagai bagian moat:**
   - Persetujuan eksplisit untuk personalisasi.
   - Halaman "Yang Skular tahu tentangmu".
   - Data tidak dijual.
   - Semua ini tercermin di Kebijakan Privasi (naikkan versi).

---

## 5. Cara kerja per iterasi (template untuk setiap revisi)

Mulai setiap chat baru dengan: "Baca `AGENTS.md`, `docs/product-blueprint.md`, dan `PROGRES-UIUX.md`." Lalu untuk
setiap fitur atau revisi, isi kartu ini sebelum menulis kode:

```
Fitur/revisi:
1. Mentee  : alur, layout, animasi, copy
2. Admin   : apa yang bisa diubah tim + permission
3. Tangga  : Publik / Gratis / Pro / Koin, dan kenapa
4. Sinyal  : event perilaku langsung/tidak langsung yang dicatat
5. Moat    : data diri apa yang bertambah, dan bagaimana mentee mengontrolnya
6. Aturan  : aturan AGENTS.md yang tersentuh, legal/privasi yang perlu naik versi
7. Tes     : perilaku + role/akses + kuota
```

### Urutan pembangunan yang disarankan
1. `settings` + panel konfigurasi admin. Ini fondasi agar tim mandiri.
2. Perluasan `ActivityName` + funnel/insight admin. Tanpa ini keputusan harga dan retensi hanya tebakan.
3. Dompet koin + 1-2 item add-on (kuota AI ekstra, attempt Try Out). Disertai update legal.
4. Profil Diri AI (fakta terstruktur + halaman kontrol mentee), lalu rekomendasi lintas konten.
5. Editor pertanyaan Kenali diri/Jalur di admin.

### Keputusan yang masih menunggu Farhan
- Harga dan nilai tukar koin, serta apakah koin bisa kedaluwarsa.
- Apakah batas beasiswa per paket boleh dibuka dengan Diamond (saat ini tidak).
- Fitur mana yang dipindah dari Pro ke koin, atau sebaliknya.
- Vertikal ekspansi pertama setelah beasiswa.

## 6. Catatan ide: AI yang memperbaiki keluhan otomatis (belum dibangun, ingatkan Farhan)

Dicatat 2026-12-06 atas permintaan Farhan. Halaman **Keluhan & kebutuhan** di `dashboard.skularship.com` sudah menerima daftar keluhan (tiket Bantuan, aduan info beasiswa, masukan Live Mentor, rating kecocokan rendah, AI gagal) dan kebutuhan (topik pertanyaan, checkout belum bayar, Tukar Diamond, beasiswa terpopuler) dari `SkularDashboardReports`. Langkah berikutnya yang dibahas:

1. AI membaca keluhan berprioritas tinggi, mencari penyebab di kode, lalu menyiapkan perbaikan + test sebagai pull request. Tim hanya meninjau dan menyetujui; AI tidak pernah merge atau deploy sendiri.
2. Batas wewenang: boleh diusulkan otomatis = typo, bug tampilan, teks membingungkan, data beasiswa yang sudah terbukti salah (lewat alur Admin Product). Wajib tim = uang/Diamond, data mentee, legal, model AI (aturan 1, 9, 11, 19, 20 AGENTS.md).
3. Butuh: akses repo untuk agen, lingkungan uji terpisah dari produksi, dan status di dashboard yang ikut berubah (Baru → Dikerjakan → Beres) saat PR dibuat/di-merge.
4. Belum diputuskan: alat/agen yang dipakai, siapa penyetujunya, dan biaya per perbaikan.
