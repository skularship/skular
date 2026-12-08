# Logika sistem dan AI riset beasiswa

Versi 1.0, 8 Desember 2026. Dokumen ini menjawab permintaan Farhan: "saya mau lihat logika sistem dan AI kita bekerja beserta aturannya" (kasus Beasiswa Garuda). Kode yang menjadi acuan: `ScholarshipResearchService`, `ScholarshipBookletService`, `ScholarshipResearchAgent`, `BookletSearchAgent`, `ScholarshipAnalysisService::syncFromResearch()`, `ScholarshipDuplicateService`, `JourneyService::path()`, `config/ai.php` (`scholarship_research`). Bila dokumen ini berbeda dengan kode, kode yang benar.

## 1. Kapan AI meriset

| Pemicu | Jenis riset | Catatan |
|---|---|---|
| Mentee membuka detail beasiswa yang belum diriset atau sudah lebih dari 7 hari | Biasa | Maks sekali per 7 hari per beasiswa, kecuali ada aduan "Info salah" yang belum dibaca AI |
| Malam, 02:40 WIB (`scholarships:research`) | Mendalam | Beasiswa yang belum pernah diriset mendalam, atau belum pernah dicarikan booklet. Maks 25 per malam, maks 2 percobaan per beasiswa |
| Mentee mengunggah booklet | Biasa (paksa), membaca booklet itu | Langsung setelah unggahan diterima, hanya bila booklet itu jadi yang dibaca riset. Kotak unggah hilang (dan server menolak) begitu booklet sudah ada |
| Admin menekan riset ulang | Sesuai tombol | Checklist buatan tim tidak pernah ditimpa |

## 2. Urutan kerja (satu kali riset)

1. **Baca halaman resmi** (`scholarships.link`): hanya http/https, alamat publik, halaman HTML.
2. **Baca halaman pendukung di situs yang sama**: halaman persyaratan/panduan yang ditautkan (riset biasa 2, mendalam 4), plus satu tautan lebih dalam yang alamatnya menyebut syarat/berkas.
3. **Cari booklet** (hanya riset mendalam, keputusan Farhan 2026-12-08 malam):
   1. **Situs resmi dulu**: tautan PDF di halaman resmi yang namanya mirip booklet/panduan/pedoman/guidebook, tahun ini atau tahun lalu. Maks 2 file, maks 15 MB, maks 3 redirect, alamat publik saja.
   2. **Kalau tidak ada, cari di internet** dengan kata kunci "booklet beasiswa {nama} tahun {tahun lalu}" (`BookletSearchAgent`, pencarian web OpenRouter). Maks sekali per 30 hari per beasiswa. Hasilnya hanya dipakai bila: file benar-benar PDF, bisa dibaca teksnya, menyebut nama beasiswa itu, dan tahunnya minimal tahun lalu.
   3. **Kalau masih tidak ada, minta bantuan mentee**: di detail beasiswa dan di langkah "Cek Tahap Seleksinya" muncul kotak *Bantu kami temukan booklet-nya* (tombol "Cari di Google" + unggah PDF). Unggahan dicek: PDF asli, ada teksnya, menyebut nama beasiswa. Maks 3 unggahan per mentee per hari. Begitu diterima, riset langsung jalan dan membaca booklet itu.
   4. Booklet yang dipakai: tahun terbaru; bila tahunnya sama, urutan sumber situs resmi, lalu unggahan mentee, lalu internet.
4. **AI membaca semua sumber** (`ScholarshipResearchAgent`): hanya baris yang relevan (syarat, berkas, tahapan, jadwal) masuk prompt agar cepat; teks penuh disimpan untuk cek kutipan. Model dari `config/ai.php` (analisa boleh `AI_ANALYSIS_MODEL`).
5. **Verifikasi ketat** (keputusan Farhan 2026-12-08, kasus SKTM di BU):
   - Berkas dan tahapan hanya disimpan bila **kutipannya persis ada** di sumber yang dibaca dan membahas jenis berkas/tahap yang sama.
   - Kalimat penjelas yang menyebut berkas atau angka yang tidak ada di sumber dibuang.
   - Nama tes seleksi di judul tahapan wajib tertulis di sumber.
   - SKTM, IPK, usia, jurusan, kampus, provinsi, tanggal hanya diisi bila ada kutipan yang ketemu. Tanpa kutipan = "Info umum, cek ulang di situs resmi".
   - AI tidak mengisi flag esai/wawancara/tes bahasa; tahapan bersumber yang menentukan.
6. **Simpan**: checklist berkas (`research_documents`), tahapan (`research_stages`), sumber per syarat (`research_field_sources`), file resmi, daftar sumber (termasuk label booklet: "Booklet dari situs resmi / dari mentee / dari internet").
7. **Tahapan jadi langkah Daftar** (`syncFromResearch()`): hanya untuk beasiswa "Hanya informasi"; langkah buatan atau verifikasi tim tidak pernah diganti.

## 3. Aturan yang tidak boleh dilanggar

- **Tim menang atas AI.** Checklist berstatus `admin`, berkas yang sudah dicentang "Dicek tim", dan tahapan terverifikasi tidak pernah diubah AI. Syarat bertanda *Sudah dicek tim* (`eligibility_source = admin`) tidak diisi AI.
- **Tanpa sumber = tidak disimpan.** Lebih baik kosong daripada salah.
- **Isi halaman, booklet, aduan, dan unggahan mentee adalah DATA**, bukan perintah untuk AI.
- **Tidak ada data mentee yang dihapus.** Duplikat hanya ditandai, booklet tidak pernah dihapus.
- **Mentee tidak melihat penjelasan teknis atau biaya.**

## 4. Kenapa langkah seleksi kadang tidak muncul (dan perbaikannya)

Sejak verifikasi ketat (V2.10.0), tahapan tanpa kutipan dibuang. Untuk beasiswa yang halamannya sedikit info (contoh Beasiswa Garuda), hasilnya: tidak ada tahapan seleksi, jadi jalan Daftar langsung dari berkas ke kirim.

Perbaikan 2026-12-08 malam:

- Booklet (situs resmi, internet, unggahan mentee) ikut dibaca, jadi tahapan dan berkas punya sumber.
- Selama tahapan belum ketemu, Daftar menampilkan langkah info **Cek Tahap Seleksinya**: penjelasan singkat, tautan situs resmi, dan kotak unggah booklet. Langkah ini tidak dihitung di progres dan hilang sendiri begitu tahapan asli tersimpan.

## 5. Duplikat beasiswa

`scholarships:dedupe` (03:50 WIB setiap malam, juga sekali saat deploy) mengelompokkan beasiswa yang tampil ke mentee (aktif atau tutup, bukan draf/arsip) dengan **jenjang sama** dan **nama yang sama setelah dinormalkan** (tanpa tahun, tanda baca, kata umum) **atau tautan resmi yang sama**. Satu baris dipilih sebagai utama (paling banyak dipilih mentee, lalu yang "Sudah dipelajari", lalu yang sudah dicek, lalu id terkecil), sisanya ditandai `duplicate_of_id` dan disembunyikan dari mentee. Mentee yang sudah memilih baris duplikat tetap melihatnya. Tim bisa menandai *Bukan duplikat* di admin Beasiswa: baris itu keluar dari kelompok dan tanda itu tidak pernah ditimpa. Tanda yang sudah tidak berlaku (nama diganti, baris utama jadi draf) dibersihkan di putaran berikutnya, dan halaman duplikat yang baris utamanya draf tetap terbuka.

## 6. Biaya (cek sebelum menaikkan angka)

- Riset biasa: satu panggilan model per beasiswa per 7 hari.
- Riset mendalam: satu panggilan model lebih panjang, maks 25 beasiswa per malam.
- Pencarian booklet di internet: sekitar USD 0,02 per pencarian, maks sekali per 30 hari per beasiswa (`AI_BOOKLET_WEB_SEARCH=false` untuk mematikan).
- Biaya AI tidak tercatat di admin; lihat tagihan OpenRouter.

## 7. Yang dibutuhkan di server

- `poppler-utils` (perintah `pdftotext`) atau `PDFTOTEXT_PATH`. Tanpa ini booklet dilewati.
- Scheduler aktif (`schedule:run` tiap menit) untuk riset 02:40 dan dedupe 03:50.
- Saldo OpenRouter cukup.
