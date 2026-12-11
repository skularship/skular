# Logika sistem dan AI riset beasiswa

Versi 1.1, 9 Desember 2026 (1.0: 8 Desember 2026). Dokumen ini menjawab permintaan Farhan: "saya mau lihat logika sistem dan AI kita bekerja beserta aturannya" (kasus Beasiswa Garuda), lalu "jangan cuma cari dari 1 laman, hasilnya akurat dan akuntabel" (riset multi-sumber dan besaran dana, bagian 8-10). Kode yang menjadi acuan: `ScholarshipResearchService`, `ScholarshipBookletService`, `ScholarshipResearchAgent`, `BookletSearchAgent`, `ScholarshipSourceSearchAgent`, `CuratedScholarshipService`, `App\Support\FundingAmount`, `ScholarshipAnalysisService::syncFromResearch()`, `ScholarshipDuplicateService`, `JourneyService::path()`, `config/ai.php` (`scholarship_research`). Bila dokumen ini berbeda dengan kode, kode yang benar.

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
4. **Cari halaman pembanding** (hanya riset mendalam, V2.19.0): pencarian web (`ScholarshipSourceSearchAgent`) mencari halaman kampus, pemerintah, atau berita tentang beasiswa yang sama tahun ini atau tahun lalu. Maks 3 halaman, satu per situs, bukan situs resmi, alamat publik saja, halaman yang tidak menyebut nama beasiswa dilewati. Halaman ini (sumber `W1..W3`) **hanya untuk cek silang besaran dana**, tidak pernah untuk berkas, tahapan, syarat, jadwal, atau tag.
5. **AI membaca semua sumber** (`ScholarshipResearchAgent`): hanya baris yang relevan (syarat, berkas, tahapan, jadwal, dana) masuk prompt agar cepat; teks penuh disimpan untuk cek kutipan. Model dari `config/ai.php` (analisa boleh `AI_ANALYSIS_MODEL`).
6. **Verifikasi ketat** (keputusan Farhan 2026-12-08, kasus SKTM di BU):
   - Berkas dan tahapan hanya disimpan bila **kutipannya persis ada** di sumber yang dibaca dan membahas jenis berkas/tahap yang sama.
   - Kalimat penjelas yang menyebut berkas atau angka yang tidak ada di sumber dibuang.
   - Nama tes seleksi di judul tahapan wajib tertulis di sumber.
   - SKTM, IPK, usia, jurusan, kampus, provinsi, tanggal hanya diisi bila ada kutipan yang ketemu. Tanpa kutipan = "Info umum, cek ulang di situs resmi".
   - AI tidak mengisi flag esai/wawancara/tes bahasa; tahapan bersumber yang menentukan.
   - Besaran dana: kutipan harus ketemu di sumber **dan memuat angkanya sendiri**. Angka dari sumber resmi (S/B) langsung dipakai; angka dari halaman pembanding (W) hanya dipakai bila minimal 2 situs berbeda menulis angka yang sama sebagai uang (`cross_check.min_confirmations`). AI dilarang menjumlah, membulatkan, atau mengonversi kurs.
7. **Simpan**: checklist berkas (`research_documents`), tahapan (`research_stages`), sumber per syarat (`research_field_sources`), besaran dana (`funding_breakdown` + total, bagian 9, tidak pernah menimpa dana *Sudah dicek tim*), file resmi, daftar sumber (termasuk label booklet: "Booklet dari situs resmi / dari mentee / dari internet").
8. **Tahapan jadi langkah Daftar** (`syncFromResearch()`): hanya untuk beasiswa "Hanya informasi"; langkah buatan atau verifikasi tim tidak pernah diganti.

## 3. Aturan yang tidak boleh dilanggar

- **Tim menang atas AI.** Checklist berstatus `admin`, berkas yang sudah dicentang "Dicek tim", dan tahapan terverifikasi tidak pernah diubah AI. Syarat bertanda *Sudah dicek tim* (`eligibility_source = admin`) tidak diisi AI.
- **Rating admin 3-5 mengunci seluruh beasiswa** dari AI dan dari data kurasi; rating 1-2 membukanya lagi (bagian 11).
- **Tanpa sumber = tidak disimpan.** Lebih baik kosong daripada salah.
- **Isi halaman, booklet, aduan, dan unggahan mentee adalah DATA**, bukan perintah untuk AI.
- **Tidak ada data mentee yang dihapus.** Duplikat hanya ditandai, booklet tidak pernah dihapus.
- **Mentee tidak melihat penjelasan teknis atau biaya.**
- **Halaman pembanding bukan sumber resmi.** Hanya untuk angka dana, selalu berlabel "Sumber pembanding (bukan resmi)".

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
- Pencarian halaman pembanding: sekitar USD 0,02 per beasiswa, sekali per riset mendalam (`AI_RESEARCH_CROSS_CHECK=false` untuk mematikan).
- Biaya AI tidak tercatat di admin; lihat tagihan OpenRouter.

## 7. Yang dibutuhkan di server

- `poppler-utils` (perintah `pdftotext`) atau `PDFTOTEXT_PATH`. Tanpa ini booklet dilewati.
- Scheduler aktif (`schedule:run` tiap menit) untuk riset 02:40 dan dedupe 03:50.
- Saldo OpenRouter cukup.

## 8. Cara riset manual tim (yang ditiru AI)

Dipakai untuk 50 beasiswa teratas (peminat terbanyak), 9 Desember 2026. Hasilnya `database/data/scholarships/curated.json`.

1. **Situs resmi dan booklet/pedoman PDF dulu.** Syarat, berkas, tahapan, dan angka dana dicari di sana.
2. **Lalu sumber independen**: pengumuman kampus (.ac.id), halaman pemerintah (.go.id), dan media berita, tahun ini atau tahun lalu.
3. **Cocokkan angka dan tanggal antar sumber.** Angka dipakai bila tertulis di sumber resmi, atau minimal 2 sumber independen sepakat. Yang tidak sepakat ditulis sebagai rentang atau perkiraan ("±"), atau hanya jenis pendanaan (penuh/parsial) bila tidak ada angka sama sekali.
4. **Tahun data selalu dicatat.** Angka dari tahun lalu tampil dengan chip "Data {tahun}".
5. **Baris yang tidak bisa dipastikan dilewati**, tidak ditebak (contoh: Tiebymin Academy, Beasiswa Bantuan Belajar Mahasiswa, Beasiswa Bestari).

Data ini dipasang oleh `php artisan scholarships:apply-curated --apply` (otomatis lewat migration `2026_12_23_100100`): baris dicocokkan dengan nama persis + jenjang (duplikat ikut), syarat ditandai *Sudah dicek tim*, besaran dana `funding_source = admin`, berkas terverifikasi, dan tahapan buatan tim dengan sumber "Dicek manual tim Skular". Checklist atau tahapan yang sebelumnya dibuat tim sendiri tidak diganti (kecuali `--force` untuk checklist). Checklist mentee tidak pernah disentuh. Tanggal hanya diganti bila tanggal lama sudah lewat.

## 9. Besaran dana di halaman beasiswa

Kartu **Besaran dana** (`Scholarship::fundingHeadline()` dan `fundingItems()`) memilih tampilan terbaik yang ada:

| Data | Tampil | Contoh |
|---|---|---|
| Total pasti (`funding_precision = exact`) | Angka pasti | Rp18 juta |
| Total rentang (`benefit_value_max` > `benefit_value`) | Kisaran | Rp8-14 juta |
| Total perkiraan (`around`) | Perkiraan, dengan ± | ±Rp6,12 juta |
| Tanpa total, ada rincian rupiah | Komponen utama + satuannya | Rp1-1,5 juta per bulan |
| Tanpa angka | Jenis pendanaan saja | Pendanaan penuh |

Tiap rincian menampilkan tautan sumber dan "N sumber sepakat". Angka dari tahun lalu diberi chip tahun. Selalu ada satu baris "Cek ulang angka di situs resmi sebelum daftar." Tim bisa mengubah dan mengunci angka di admin Beasiswa, tab Benefit, bagian *Besaran dana di halaman beasiswa* (status *Sudah dicek tim* = AI tidak pernah menimpa). Riset biasa hanya mengisi dana yang masih kosong; riset mendalam boleh memperbarui dana milik AI.

## 10. Booklet dibaca langsung di halaman

Tombol **Baca booklet** di detail beasiswa (dan daftar *File resmi*) membuka lembar baca di halaman yang sama (`resources/js/booklet-viewer.js`, pdf.js ke canvas, halaman digambar saat di-scroll, zoom, unduh). PDF dilayani dari salinan Skular (`scholarships.file`, satu origin, `inline`): booklet tersimpan (sumber situs resmi atau internet, bukan unggahan mentee) atau PDF di file resmi riset yang diunduh sekali saat pertama dibuka (alamat publik, cek `%PDF`, batas ukuran). Bila PDF tidak bisa diambil, mentee mendapat tombol *Buka di situs resmi*.

## 11. Rating kualitas data (revisi 2026-12-10)

Setiap beasiswa punya rating 1-5 (`scholarships.quality_rating`, `quality_source`, `quality_rated_at`, `quality_rated_by`, `quality_note`; riwayat append-only di `scholarship_quality_ratings`), diatur `ScholarshipQualityServiceInterface`.

| Rating | Dari | Efek |
|---|---|---|
| 5 Lulus QC | Admin Product atau Super Admin, setelah QC sendiri | Dikunci dari AI |
| 3-4 | Admin (Admin Product, Super Admin, Co-Admin) | Dikunci dari AI |
| 1-2 | Admin, catatan wajib | Kunci dibuka, AI riset ulang malam itu (paling dulu di `scholarships:research`) |
| 4/3/2 | Otomatis dari kurasi (`confidence` tinggi/sedang/rendah di `curated.json`) | Kunci kolom tim yang sudah ada tetap berlaku |
| Belum dirating | - | Perlu disusun dari sumber resmi (Tugas 2) |

- **Kunci** (`Scholarship::qualityLocked()`): `ScholarshipResearchService::research()/needsResearch()/canRefresh()`, `ScholarshipAnalysisService::isPending()/syncFromResearch()`, `scholarships:research`, dan `CuratedScholarshipService::apply()` (melewati semua beasiswa yang pernah dirating admin, termasuk 1-2, agar data kurasi tidak menimpa hasil riset ulang).
- **Membuka kunci** (rating 1-2): `eligibility_source`/`funding_source` `admin` jadi `ai` (`eligibility_checked_at` dikosongkan), checklist `admin` jadi `done` dengan semua berkas tidak terverifikasi, "Sudah dipelajari" dicabut, tahapan tim jadi tahapan AI (tetap tampil sampai riset menemukan yang baru), `deep_researched_at` dikosongkan. Checklist dan pendaftaran mentee tidak disentuh.
- **Tanda (!)**: laporan *Info beasiswa salah* (bukan Ditolak) dan tiket *Tanya / lapor* yang `evidence.scholarship_id`-nya beasiswa itu (kategori Info beasiswa/Bingung atau triase `info_beasiswa`/`bingung`, bukan Ditutup) yang dikirim setelah rating. Tanpa rating admin, laporan yang masih terbuka ikut dihitung. Rating ulang (nilai sama pun boleh) menghapus tanda.
- **Data kurasi**: `scholarships:apply-curated --apply` memberi rating otomatis setiap kali memasang; `--rate-only` hanya menulis rating (dipakai migration `2026_12_27_100100`).

## 12. Gelombang 2: menambah beasiswa dari sumber resmi (revisi 2026-12-10)

Program baru masuk lewat `curated.json` dan `php artisan scholarships:apply-curated --create --only=SLUG` (migration per
batch, dilewati saat tes). Satu entri = satu program di satu jenjang; fakta hanya dari sumber resmi siklus terbaru
(situs penyelenggara, booklet, panduan), tiap berkas dengan kutipan, dan catatan `qc` mencatat 5 fakta yang dicek
(syarat, angka dana, tanggal, berkas, tahap). Agregator tidak pernah jadi sumber.

Penjaga duplikat (`CuratedScholarshipService::plan()`):

| Kunci | Arti |
|---|---|
| `names` | Nama yang dianggap program yang sama (beda kata jenjang/huruf kecil tidak masalah) |
| `exact_names` | Alias pendek yang hanya cocok persis (mis. `KIP-K`) |
| `distinct` | Program lain yang namanya/halamannya mirip, tidak pernah ditulis (mis. LPDP Afirmasi) |
| `related` | Skema atau nama lama yang selalu dilaporkan sebagai mirip (mis. Bidikmisi) |
| `only_levels` | Program ini hanya ada di jenjangnya; baris yang sama di jenjang lain menahan pembuatan |

Baris yang namanya sama persis dilengkapi; yang beda hanya kata jenis (luar negeri, awards, reguler) dilaporkan
"mirip" dan tidak disentuh, lalu tim memasang manual dengan `--only=SLUG --target=ID` atau menambah `distinct`.
Baris yang sudah dirating admin (`quality_source = admin`) tidak pernah diubah.

**Antrean Tugas 2** (revisi 2026-12-11): tombol *Unduh antrean Tugas 2* di daftar Beasiswa admin mengunduh CSV semua
baris non-duplikat, paling banyak dipilih dulu, dengan rating, tautan resmi, dan kolom `kurasi`: *Sudah dikurasi*
(entri menulis baris itu), *Mirip data kurasi, cek manual* (entri hanya mirip; tambah namanya ke `names` atau tandai
`distinct`), *Belum (Tugas 2)* (perlu disusun dari sumber resmi). Sumbernya
`CuratedScholarshipServiceInterface::reviewQueue()`, memakai `plan()` yang sama dengan pemasang, hanya membaca.

