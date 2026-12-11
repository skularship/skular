# Log Update Skular

Catatan rilis yang dibaca tim dan dipakai sebagai sumber kebenaran "kenapa fitur ini ada". Detail teknis tetap di
`git log` dan `AGENTS.md`; file ini menjawab **apa yang berubah untuk mentee/tim, dari mana idenya, dan kaitannya
dengan goal Skular**.

## Aturan versi

`V2.MINOR.PATCH` (Skular V2 dimulai sejak revisi besar Desember 2026).

| Naik | Kapan |
|---|---|
| **MINOR** | Fitur baru atau perubahan alur yang terasa mentee/tim |
| **PATCH** | Perbaikan bug, copy, tampilan, data |

## Format setiap entri

```
## V2.x.y (YYYY-MM-DD)
- [Sumber] Apa yang berubah (1 kalimat, bahasa mentee/tim)
  - Goal/Value: kaitannya dengan objektif (mudah dipakai / jalur utama / moat data / retensi / uang)
  - Lolos tes ChatGPT? (wajib untuk fitur utama): kenapa ini tidak bisa diganti AI biasa
  - Ukur dengan: angka yang dilihat setelah rilis
```

**Sumber** (wajib salah satu): `[Insting Farhan]`, `[Feedback user]`, `[Perilaku user]`, `[QC Aqilah]`, `[Bug]`, `[Teknis Rafi]`.

---

## V2.33.0 (2026-12-11)
- [Insting Farhan] Try Out punya tingkat paket **Easy, Medium, Pro, Max** untuk IELTS, TOEFL iBT, SAT, dan Tes Bakat Skolastik. Set 1 yang lama jadi Medium; paket baru Easy 1 (pemanasan, teks lebih pendek) dan Pro 1 (lebih sulit dari rata-rata ujian, khusus Pro) untuk keempat ujian, soal dan pembahasan baru semua. Halaman Try Out mengelompokkan paket per tingkat; tingkat yang belum ada paketnya dan Max tampil terkunci "Segera hadir" (aturan Skular: fitur yang akan datang selalu ditampilkan), kartu ujian menampilkan chip tingkat, dan mentee Gratis melihat tombol *Buka dengan Pro* di paket Pro
  - Goal/Value: retensi (mentee punya jenjang latihan dan alasan kembali) + uang (paket Pro dan Max sebagai pemicu upgrade)
  - Lolos tes ChatGPT? Ya: paket lengkap berformat asli dengan timer server, skor estimasi per ujian, dan pembahasan bahasa Indonesia per soal; AI biasa tidak memberi simulasi berwaktu yang dinilai
  - Ukur dengan: jumlah attempt per tingkat, konversi klik *Buka dengan Pro* di paket Pro, mentee yang mengerjakan lebih dari satu tingkat
- [Insting Farhan] Audio Listening paket Easy/Pro (IELTS, TOEFL iBT) dibuat di luar lewat Antigravity + Gemini TTS dari `docs/listening-audio-brief.md` (status tiap file, tempo per tingkat, naskah persis + jawaban yang harus terdengar). Paket yang audionya belum lengkap tetap draf dan terbit sendiri setelah audio masuk; paket SAT dan TBS (tanpa Listening) langsung terbit
  - Goal/Value: kualitas latihan (suara natural, bukan robot) tanpa menahan paket lain
  - Ukur dengan: jumlah file berstatus BELUM ADA di brief
- [Insting Farhan] **TOEFL ITP Easy 1 dan Pro 1** (format Level 1 lengkap: Listening 50, Structure and Written Expression 40, Reading 50, soal dan pembahasan baru). Tingkat Easy/Pro ITP tidak lagi "Segera hadir"; paketnya draf sampai 12 file audionya masuk (brief diperbarui, total 28 file BELUM ADA)
  - Goal/Value: jalur utama (TOEFL ITP syarat banyak beasiswa dalam negeri) + retensi
  - Ukur dengan: attempt ITP per tingkat setelah audio terbit
- [Insting Farhan] **Skor antar tingkat disetarakan sementara (equating)**: jumlah benar subtes objektif paket Easy dikurangi 12% jumlah soal dan paket Pro/Max ditambah 8% sebelum tabel skor dibaca (`tryout.equating`, `TryoutScoringService::equatedRaw()`); raw score yang dilihat mentee tetap jumlah benar asli, Writing/Speaking tidak digeser. Angkanya perkiraan tim tanpa data, ganti setelah ada attempt nyata per tingkat
  - Goal/Value: skor estimasi jujur (Easy tidak memberi skor tinggi palsu, Pro tidak menghukum)
  - Ukur dengan: rata-rata persen benar Easy vs Medium vs Pro setelah minimal 30 mentee per tingkat
- [Insting Farhan] Teks Reading IELTS Pro 1 diperpanjang ke panjang ujian asli (sekitar 860-930 kata per teks, sebelumnya 540-610); soal dan kunci tidak berubah
  - Goal/Value: kualitas latihan (stamina membaca seperti ujian asli)
  - Ukur dengan: persen soal Reading Pro yang tidak sempat dijawab

## V2.32.0 (2026-12-11)
- [Insting Farhan] Profiling langsung tahu mentee menuju ke mana: setelah jenjang sekarang dan jenjang beasiswa yang dituju, langkah ketiga **Tempat studi**. Bila pindah jenjang (mis. SMA → S1), Skular bertanya negara tujuan lalu sekolah/kampus tujuan; bila jenjangnya sama, Skular bertanya negara tempat dia sekarang (otomatis Indonesia) lalu nama sekolah/kampusnya, kemudian langsung ke nilai rapor/IPK. Jawaban ini menggantikan pertanyaan preferensi lokasi beasiswa dan kampus. Nama kampus muncul sebagai saran saat mengetik (173 kampus Indonesia disusun tim, kampus 47 negara dari daftar terbuka Hipo); kampus terdaftar menentukan negeri/swasta sendiri; nama sekolah ditulis bebas. Kampus tujuan hanya dicek lunak (maksimal *Cocok*). Data beasiswa diaudit ulang terhadap kolom ini: 76 baris diisi negara tujuan/provinsi/kampus dari situs resmi (`audience.json`), 12 baris beasiswa luar negeri (9 program) yang salah tercatat "dalam negeri" (Fulbright, DAAD, GKS-G, TaiwanICDF, MEXT, Jardine, BAZNAS Timur Tengah, Rotary, IsDB) diperbaiki, dan LPDP tidak lagi hanya tampil untuk dalam negeri. Kebijakan Privasi 1.16 (persetujuan ulang)
  - Goal/Value: jalur utama (rekomendasi lebih tepat sejak menit pertama) + moat data
  - Lolos tes ChatGPT? Ya: pencocokan memakai daftar kampus + data beasiswa yang sudah dicek tim, bukan jawaban umum
  - Ukur dengan: persen mentee yang menyelesaikan profiling, rating "Seberapa cocok sama dirimu?" setelah rilis

## V2.31.0 (2026-12-11)
- [Insting Farhan] Negara tujuan, double funding, dan disabilitas: profiling kini bertanya (semua opsional) negara tujuan saat memilih luar negeri (maks 5), "sedang menerima beasiswa lain?" di langkah SKTM, dan "penyandang disabilitas?" di layar usia. Pencocokan memakai ketiganya: negara lain = maksimal *Cocok*, beasiswa yang melarang double funding = *Kurang Cocok* bagi yang sedang menerima beasiswa lain, beasiswa khusus disabilitas cocok penuh bagi yang menjawab ya (dan *Kurang Cocok* bagi yang menjawab tidak), jalur afirmasi disabilitas ditunjukkan. Halaman Beasiswa dan kalender punya filter *Negara tujuan*, *Beasiswa daerah* (khusus warga provinsi), dan *Khusus* (Untuk disabilitas, Boleh double funding); detail beasiswa menampilkan negara, provinsi, aturan double funding, dan jalur disabilitas. Admin mengisinya di form Beasiswa. Data kurasi terisi: 67 program dengan negara tujuan, 20 yang tertulis tidak boleh double funding, 7 dengan jalur disabilitas (LPDP, BU, ADik, Jakarta Unggul S2); hanya dari sumber yang tertulis, nama persis untuk aturan. Kebijakan Privasi 1.15 (persetujuan ulang)
  - Goal/Value: jalur utama (rekomendasi lebih tepat) + moat data
  - Lolos tes ChatGPT? Ya: pencocokan memakai data beasiswa yang sudah dicek tim + profil mentee, bukan jawaban umum
  - Ukur dengan: rating "Seberapa cocok sama dirimu?" di rekomendasi luar negeri, pemakaian filter Negara/Khusus

## V2.30.11 (2026-12-11)
- [Insting Farhan] Serah terima Database Beasiswa: log `docs/database-beasiswa-handoff.md` (Tugas 1 dan 2, yang berhasil, bottleneck, sisa 176 baris + saran admin, resep lanjut, pengetahuan per sumber) dan alat riset di `database/data/scholarships/tools/` agar sesi berikutnya bisa melanjutkan
  - Goal/Value: moat data
  - Ukur dengan: sesi berikutnya bisa langsung lanjut batch tanpa riset ulang

## V2.30.10 (2026-12-11)
- [Insting Farhan] Tugas 2 batch J: data Danish Government Scholarship ikut mengisi baris S1 (beasiswa ini untuk mahasiswa full degree di semua jenjang). Tidak ada baris baru
  - Goal/Value: moat data
  - Ukur dengan: jumlah "Belum (Tugas 2)" di antrean CSV berikutnya

## V2.30.9 (2026-12-11)
- [Insting Farhan] Tugas 2 batch I: baris bernama "KAIST" kini berisi data KAIST yang sudah dicek (S1 dari beasiswa sarjana KAIST karena mahasiswa yang sudah kuliah boleh daftar sebagai mahasiswa baru; S2 KGPS kuliah penuh + KRW 1 juta/bulan 4 semester; S3 KPS kuliah penuh + KRW 300 ribu/bulan 8 semester; TOEFL iBT 83 / IELTS 6.5), dan data MEXT Undergraduate ikut mengisi baris S1 (MEXT Embassy: Gakubu dan Beasiswa Monbukagakusho S1; syaratnya hanya usia maks 24 dan 12 tahun sekolah). Tidak ada baris baru
  - Goal/Value: moat data
  - Ukur dengan: jumlah "Belum (Tugas 2)" di antrean CSV berikutnya

## V2.30.8 (2026-12-11)
- [Insting Farhan] Tugas 2 batch H: 10 baris lama lagi berisi data dari sumber resmi: Latvian State Scholarships S1/S2/S3 (VIAA; Indonesia termasuk negara penerima 2027/2028, beasiswa 1 tahun akademik, siklus 1 Feb-1 Apr), Danish Government Scholarship S2 (dipilih kampus, bebas kuliah dan/atau tunjangan), TIPP Thailand S2 (Indonesia dukungan penuh, usia maks 45, 6 berkas, tunjangan 7.000 + 7.000-9.000 baht/bulan), Beasiswa Pembangunan Jaya S1 IPB (semester 5, IPK 3,50 atau 3,00 tidak mampu, tenggat 24 Sep 2026), Kartu Sarjana Jepara (Rp1,5 juta/semester, usia maks 23, daftar 1-30 Juni), GrabScholar S1 (alur 2026, keyakinan rendah), SEMESTA SEVIMA (S1 IT penuh + kerja bergaji UMR, CBT-hackathon-wawancara), dan Ernst Mach Grant ASEA-UNINET S3 (usia maks 35, maks 36 bulan, tenggat 1 Mar 2027). Tidak ada baris baru
  - Goal/Value: moat data
  - Ukur dengan: jumlah "Belum (Tugas 2)" di antrean CSV berikutnya

## V2.30.7 (2026-12-11)
- [Insting Farhan] Tugas 2 batch G: 16 baris lama lagi berisi data dari sumber resmi: Beasiswa Bakti BCA S1 (S1 PTN semester 3, usia maks 21, tiga kategori, daftar 3 Agu 2026, pengumuman 25 Nov 2026), Amartha STEAM Fellowship D4/S1 (mahasiswi semester 4, IPK 3,00, hingga Rp22 juta/tahun), Arryman Scholarship S2/S3 (jalur S2 lanjut S3 ekonomi SOAS, usia maks 35, IELTS 6.5, tenggat 31 Jan 2027), MTCP Scholarship S2 Malaysia (usia maks 45, 7 berkas, daftar 4 Mei-12 Jun 2026), SCG Sharing the Dream D4/S1 (jalur Sarjana untuk alumni penerima SMA dan anak pekerja bangunan), BeSMART Surabaya D3/D4/S1 (warga Surabaya desil 1-5, 8 berkas, daftar 3-14 Agu 2026), Cendekia BAZNAS D4/S1 (subsidi UKT 4 semester, keyakinan rendah), dan NL Scholarship baris S1. Tidak ada baris baru
  - Goal/Value: moat data
  - Ukur dengan: jumlah "Belum (Tugas 2)" di antrean CSV berikutnya

## V2.30.6 (2026-12-11)
- [Insting Farhan] Tugas 2 batch F: program untuk siswa kelas 12 yang di staging tercatat di jenjang kuliah tujuannya kini ikut berisi data yang sudah dicek (KIP Kuliah D3/D4/S1, ADik D4/S1, Beasiswa Perintis S1, GKS-U S1, u-Go S1); batas kelas dan gap year membuat mahasiswa aktif tidak tampil Sangat Cocok. Ditambah Beasiswa Mahaghora D4/S1 (Guidebook Batch 16: biaya kuliah maks 8 semester di kampus akreditasi A Surabaya, 18 berkas, 7 tahap, daftar 20 Jun-31 Jul 2026) dan Beasiswa Astra Politeknik Astra D3/D4 (beasiswa penuh, usia maks 19, CBT, motlet + CV, wawancara, tes kesehatan; Batch 1 daftar 28 Okt-30 Nov 2026). Tidak ada baris baru
  - Goal/Value: moat data
  - Ukur dengan: jumlah "Belum (Tugas 2)" di antrean CSV berikutnya

## V2.30.5 (2026-12-11)
- [Insting Farhan] Tugas 2 batch E: 24 baris lama lagi berisi data dari sumber resmi: Fast Retailing Foundation S1 Jepang (biaya kuliah + ¥144-160 ribu/bulan, usia maks 19, daftar 1 Jul-1 Sep 2026), JISPA Master's dan PhD (IMF, untuk pegawai instansi ekonomi pemerintah), BAZNAS DIY Riset S1 Rp1 juta/S2 Rp1,5 juta dan S1 BAZNAS DIY, LPDP - France Master dan Doktor (IFI, jadwal 2026), ACYLS dan China-AUN (AUN, batas usia per jenjang), SEARCA S2/S3 (bidang pertanian, lewat kementerian Sep-Okt 2026), Berani Cerdas Sulteng D3-S3 (format berkas resmi), Elemenesia, Youth Ekselensia Scholarship, Tut Wuri Handayani, dan IASP. Data tipis diberi keyakinan rendah. Tidak ada baris baru
  - Goal/Value: moat data
  - Ukur dengan: jumlah "Belum (Tugas 2)" di antrean CSV berikutnya

## V2.30.4 (2026-12-11)
- [Insting Farhan] Tugas 2 batch D: 5 baris lama lagi berisi data dari sumber resmi: Beasiswa OSC Medcom.id S2 (bebas uang pangkal + uang semester 4 semester di PTS mitra, IPK S1 3,0, 6 berkas Final Test, siklus 2025), YBM BRILiaN Bright Scholarship S1 PTN (biaya kuliah, uang saku, asrama; TPA, psikotes, 2 wawancara; daftar 13-31 Juli 2026), dan Bantuan Dana Pendidikan BAZNAS dan PP Muhammadiyah S1 Rp5 juta, S2 Rp10 juta, S3 Rp15 juta (sekali, siklus 2025). Tidak ada baris baru
  - Goal/Value: moat data
  - Ukur dengan: jumlah "Belum (Tugas 2)" di antrean CSV berikutnya

## V2.30.3 (2026-12-11)
- [Insting Farhan] Tugas 2 batch C: 9 baris lama lagi berisi data dari sumber resmi: Beasiswa Riset BAZNAS D4/S1 Rp4 juta, S2 Rp7 juta, S3 Rp10 juta (daftar 3-11 November), Hubert H. Humphrey Fellowship (AMINEF, non-gelar 10 bulan, 6 berkas, skor bahasa minimal), Banach NAWA Polandia S2 (PLN2.500/bulan + bebas kuliah, call 2026), dan JASSO Honors S1/S2/S3 (¥48.000/bulan untuk mahasiswa biaya sendiri di Jepang). Tidak ada baris baru
  - Goal/Value: moat data
  - Ukur dengan: jumlah "Belum (Tugas 2)" di antrean CSV berikutnya

## V2.30.2 (2026-12-11)
- [Insting Farhan] Tugas 2 batch B dari antrean CSV admin: 17 baris lama yang belum punya data kurasi kini berisi data dari sumber resmi: Van Deventer-Maas Indonesia D3/D4/S1 (Rp800.000/bulan, daftar 10 Feb-10 Mar, usia maks 27, IPK 3,00, 9 berkas), Beasiswa Unggulan S2 dan S3 (pedoman 2026: UKBI Unggul, esai 1.500-2.000 kata, rencana studi/proposal disertasi, hanya kampus dalam negeri), Beasiswa Perintis SMA (Learning Camp gratis + UKT dan uang saku PLP), ORBIT Hasri Ainun Habibie SMA/S1, NRC Fellowship 2027 S1/S2 (daftar 10 Des 2026-28 Feb 2027, nama yang benar ditambahkan), MOE Taiwan S2/S3 (NTD40.000/semester + NTD20.000/bulan), Indofood Riset Nugraha S1, dan MEXT Embassy Research Student S2/S3. Tidak ada baris baru
  - Goal/Value: moat data (mentee melihat syarat, berkas, tahapan, dan dana yang benar dari sumber resmi)
  - Ukur dengan: jumlah "Belum (Tugas 2)" di antrean CSV berikutnya

## V2.30.1 (2026-12-11)
- [Insting Farhan] Tugas 2 batch A dari antrean CSV admin: 21 baris lama yang programnya sudah dikurasi di jenjang lain kini memakai data yang sama (Bank Indonesia D4, Pertamina Sobat Bumi D4, MDJ D3, Meratus D3/D4, Pemerintah Rusia S2/S3, Indonesia Maju S2, BCA Peduli D4, CIMB Niaga D4, Rumah Kepemimpinan D4, Guru RPL D4, BPI/BPI Kemendikbud D4/S1, Glow & Lovely S1/D4), hanya bila sumber entri itu menyebut jenjangnya. Lima baris bernama sedikit beda dikenali sebagai program yang sama (Türkiye Burslari S2, HKPFS 2027/28, Fulbright S3, LPDP (BIB) S1, BPI Kemendikbud). Tidak ada baris baru
  - Goal/Value: moat data (mentee di jenjang D3/D4/S2/S3 melihat berkas, tahapan, dan dana yang sudah dicek)
  - Ukur dengan: jumlah "Belum (Tugas 2)" di antrean CSV berikutnya

## V2.30.0 (2026-12-11)
- [Insting Farhan] Panel admin punya tombol **Cari cepat** di bar atas (juga Ctrl/Cmd + K): ketik kata kunci untuk langsung menemukan menu admin, pengaturan di Pengaturan Situs (langsung membuka tab dan menyorot kolomnya), atau beasiswa (membuka form edit). Hanya yang boleh dibuka admin itu yang muncul
  - Goal/Value: mudah dipakai (tim tidak lagi menelusuri grup menu terlipat untuk satu pengaturan)
  - Ukur dengan: waktu tim menemukan pengaturan, keluhan "pengaturannya di mana"
- [Insting Farhan] Pengaturan yang baru diubah diberi titik: merah bila diubah admin lain sejak kunjunganmu terakhir, oranye bila diubah 7 hari terakhir. Titik tampil di kolom pengaturannya (dengan "Diubah tanggal oleh siapa"), judul bagian, angka di tab, angka merah di menu Pengaturan Situs, dan hasil Cari cepat
  - Goal/Value: uang dan keamanan (perubahan harga/kuota/teks tidak terlewat oleh admin lain)
  - Ukur dengan: perubahan yang ditanyakan ulang di grup tim

## V2.29.1 (2026-12-11)
- [Insting Farhan] Gelombang 2 batch 7: jenjang S2 dan S3 untuk tiga program yang sudah ada di S1, semua dari sumber resmi: Chinese Government Scholarship (China-Indonesia, pengumuman Kedubes RRT 2027/2028, tenggat 14 Februari 2027), Türkiye Bursları (YTB, 10 Januari-20 Februari), dan Stipendium Hungaricum (berkas 2027/2028, tenggat 15 Januari 2027). Baris barunya bernama sama dengan baris S1, jadi tampil sebagai badge jenjang di kartu yang sama, bukan kartu baru. Sub-jalur BIB (Santri Sarjana, Double Degree) sengaja tidak ditambah karena BIB sudah ada.
  - Goal/Value: moat data (mentee S1/S2 yang mau lanjut studi melihat syarat dan berkas yang benar)
  - Ukur dengan: pilihan beasiswa jenjang S2/S3 untuk tiga program ini

## V2.29.0 (2026-12-11)
- [Insting Farhan] Kartu beasiswa di Daftar membedakan yang *Sedang buka* (titik hijau + "tutup N hari lagi") dan *Belum buka* ("buka N hari lagi" bila tanggal buka sudah jelas, atau rentang daftar biasanya dari siklus lalu / bulan biasanya); kolom samping memakai label pendek yang sama. Hanya tanggal pendaftaran, tidak menebak tahap lain
  - Goal/Value: jalur utama (mentee tahu harus bergerak sekarang atau bersiap)
  - Ukur dengan: klik *Langkah hari ini* pada beasiswa yang sedang buka vs belum buka
- [Insting Farhan] Bank cerita punya halaman sendiri (`/bank-cerita`, dari Rumah Data): urutan langkah seperti Beranda lama (pengalaman + jagoan, benang merah, arah, kontribusi) dengan status, isi singkat dari tulisan mentee, dan ekspor *Profil Diri ala Skular* (satu halaman A4, simpan PDF lewat cetak browser)
  - Goal/Value: moat data (cerita yang sudah ditulis terasa berharga dan dipakai ulang), retensi
  - Lolos tes ChatGPT? Isinya hanya cerita mentee sendiri yang sudah dikumpulkan bertahap di Skular; ChatGPT tidak menyimpannya dan tidak menyusunnya jadi profil
  - Ukur dengan: kunjungan `/bank-cerita`, klik *Simpan PDF*
- [Insting Farhan] Papan peringkat dibuka di tab *Orang Paling Have*, podium dengan cincin medali emas/perak/perunggu, kilau di juara 1, bar tipis untuk peringkat 4-10, dan "Kurang N lagi buat masuk 10 besar" di posisimu
- [Bug] Cahaya latar Daftar desktop dan pita awan tidak lagi terpotong bergaris; tepinya memudar halus

## V2.28.2 (2026-12-11)
- [Insting Farhan] Admin Beasiswa punya tombol *Unduh antrean Tugas 2*: CSV semua beasiswa lama (paling banyak dipilih dulu) dengan status kurasinya (sudah dikurasi, mirip data kurasi, atau belum), jadi beasiswa lama di luar kurasi bisa disusun ulang dari sumber resmi tanpa membuat kartu ganda.
  - Goal/Value: moat data (info beasiswa akurat untuk semua kartu, bukan hanya 50 teratas)
  - Ukur dengan: jumlah baris *Belum (Tugas 2)* turun tiap batch

## V2.28.1 (2026-12-10)
- [Insting Farhan] Gelombang 2 batch 6: 4 program baru dari sumber resmi (KJMU dan Beasiswa Jakarta Unggul S2 dari portal Dinas Pendidikan DKI Jakarta, Yenching Academy Peking University, Jardine Foundation Oxford & Cambridge S2/S3), lengkap dengan jadwal, berkas berkutipan, dan dana
  - Goal/Value: moat data; mentee Jakarta langsung punya langkah KJMU dan S2 daerah yang benar, plus dua pilihan luar negeri bergengsi
  - Ukur dengan: pilihan beasiswa per program, laporan *Info beasiswa salah*

## V2.28.0 (2026-12-10)
- [Insting Farhan] Papan peringkat: podium 1-2-3 di Daftar (langkah selesai, hari aktif, "Orang Paling Have" Diamond; 4-10 terlipat + posisimu), Top 10 di tiap Try Out, peringkat minggu ini di beranda Arena dan game arcade, nama bisa disembunyikan di Pengaturan
  - Goal/Value: retensi (alasan kembali tiap hari) dan bukti sosial yang jujur; akun tim tidak ikut, skor Try Out sendiri tetap terkunci bagi non-Pro
  - Ukur dengan: kunjungan Daftar per mentee per minggu, persen mentee yang menyembunyikan nama
- [Insting Farhan] Referral pribadi: kode lucu dari nama (bisa diganti 3 kali selama belum dipakai), teman hemat 10%, pemilik kode Pro dapat 5% dari pembayaran teman, pencairan mulai Rp100.000 lewat form (tim diberi tahu email + menu Pencairan referral)
  - Goal/Value: uang (akuisisi lewat mentee Pro), biaya komisi hanya saat ada penjualan
  - Ukur dengan: pesanan berkode referral per minggu, komisi dicairkan vs pendapatan
- [Insting Farhan] Dua jenis kunci Pro: *Info Pro* (hasil/pembahasan Try Out, teori, Tes IQ) awannya tebal dan bikin penasaran, *Sistem Pro* (esai, berkas, Setoran Berkas) awannya ringan dengan catatan "hanya contoh"; tombolnya membuka checkout Pro pop-up di halaman itu, tanpa ke Toko
  - Goal/Value: uang (jarak dari rasa penasaran ke bayar lebih pendek)
  - Ukur dengan: klik tombol kunci -> pesanan dibuat -> dibayar
- [Insting Farhan] Animasi pecah kaca diskon dipakai ulang saat gembok Pro dipecah, tombol kunci ditekan, dan pembayaran berhasil; Daftar di desktop lebih hidup (doodle mengambang, cahaya lembut, node bergoyang), tetap ringan
  - Goal/Value: mudah dipakai, rasa senang di momen penting
  - Ukur dengan: lama sesi Daftar di desktop
- [Insting Farhan] Profiling: pilihan semester/kelas/tahun lulus/provinsi pakai roda geser bergaya kipas, auto-lanjut, teks lebih sedikit, rumpun jurusan tidak ditanya dua kali (ikut bidang studi), jadi 8 pertanyaan
  - Goal/Value: mudah dipakai (profiling lebih cepat selesai)
  - Ukur dengan: persen pendaftar yang menyelesaikan profiling, lama profiling
- [Bug] Hadiah profiling 30 Diamond kini bisa diklaim dari daftar *Cara dapat Diamond* (sebelumnya hanya diberikan di profiling pertama)
- [Insting Farhan] Musik ambience tiga pilihan (hanya di langkah, mati, seluruh situs), awan bergerak halus, kartu Daftar menampilkan benefit dulu, login tetap tersimpan, dan mentee yang sudah login dari landing langsung ke Daftar
- [Insting Farhan] Live Mentor bisa ditanya pakai suara (pengenalan suara browser, gratis, tanpa unggah audio)
- [Bug] Game di HP tidak gepeng lagi saat layar berputar, bantuan keyboard disembunyikan di layar sentuh, pengaturan game dibuka di tab Dasar
- [Insting Farhan] Dasbor admin: widget Latihan & Game (minat per halaman, siapa yang main, skor Try Out terbaru bernama, skor arcade, semua papan peringkat bernama lengkap termasuk waktu di situs)
- Legal: Kebijakan Privasi 1.14 (nama di papan peringkat, data pencairan komisi) dan Syarat & Ketentuan 1.5 (komisi referral); mentee menyetujui ulang sekali

## V2.27.4 (2026-12-10)
- [Insting Farhan] Gelombang 2 batch 5: 4 program baru dari sumber resmi (DAAD EPOS S2, DAAD Research Grants doktor di Jerman, Manaaki New Zealand Scholarship S2/S3), lengkap dengan syarat, tahapan, berkas berkutipan, dan dana
  - Goal/Value: moat data; pilihan Jerman dan Selandia Baru langsung punya langkah Daftar yang benar
  - Ukur dengan: pilihan beasiswa per program, laporan *Info beasiswa salah*

## V2.27.3 (2026-12-10)
- [Insting Farhan] Gelombang 2 batch 4: 4 program baru dari sumber resmi (TaiwanICDF Higher Education Scholarship S2/S3, Knight-Hennessy Scholars S2/S3), lengkap dengan syarat, tahapan, berkas berkutipan, dana, dan jadwal siklus ini
  - Goal/Value: moat data; makin banyak program luar negeri yang langkah Daftarnya benar
  - Ukur dengan: pilihan beasiswa per program, laporan *Info beasiswa salah*

## V2.27.2 (2026-12-10)
- [Insting Farhan] Gelombang 2 batch 3: 11 program baru dari sumber resmi (BIB Kemenag-LPDP Unggulan Keagamaan S2/S3, ADik, MEXT S1, Gates Cambridge S2/S3, Schwarzman Scholars, ADB-Japan Scholarship Program, VLIRUOS ICP Connect, Hong Kong PhD Fellowship Scheme, IsDB Merit Scholarship S3), lengkap dengan syarat, skor bahasa, tahapan, berkas berkutipan, dan dana
  - Goal/Value: moat data; makin banyak program dalam dan luar negeri yang langkah Daftarnya benar
  - Ukur dengan: pilihan beasiswa per program, laporan *Info beasiswa salah*

## V2.27.1 (2026-12-10)
- [Insting Farhan] Gelombang 2 batch 2: 13 program baru dari sumber resmi (Chevening, GKS S1, Tanoto TELADAN, Djarum Beasiswa Plus, SI Scholarship Swedia, Erasmus Mundus, Eiffel S2/S3, Swiss Government Excellence S3, MEXT Research Student S2/S3, NL Scholarship, Malaysia International Scholarship S2/S3), lengkap dengan tahapan, berkas berkutipan, dana, dan jadwal
  - Goal/Value: moat data; pilihan luar negeri populer langsung punya langkah Daftar yang benar
  - Ukur dengan: pilihan beasiswa per program, laporan *Info beasiswa salah*

## V2.27.0 (2026-12-10)
- [Insting Farhan] Database Beasiswa Gelombang 2 batch 1: Fulbright S2/S3, LPDP S2/S3, Australia Awards S2/S3, GKS Graduate S2/S3, KIP Kuliah, KSE, dan KAIST S1 kini punya data lengkap dari sumber resmi (syarat, skor bahasa, besaran dana, tahapan dengan waktu, berkas dengan kutipan sumber)
  - Goal/Value: moat data; beasiswa paling dicari mentee langsung punya langkah Daftar yang benar
  - Lolos tes ChatGPT? Ya: tiap angka dan berkas dicek ke halaman resmi siklus ini (QC 5 fakta per program), bukan ringkasan umum
  - Ukur dengan: laporan *Info beasiswa salah* untuk 11 program ini, pilihan beasiswa per program
- [Teknis Rafi] Penjaga duplikat pemasang data lebih ketat: nama yang hanya mirip (KIP vs KIP Kuliah, beda "luar negeri") dilaporkan, tidak ditimpa; program lain di halaman yang sama (`distinct`), skema/nama lama (`related`), alias pendek (`exact_names`), dan program yang tercatat di jenjang lain (`only_levels`) tidak pernah dibuat dobel
  - Goal/Value: aturan Farhan "jangan menambah beasiswa yang sudah ada"
  - Ukur dengan: pesan "mirip" di log migration, jumlah duplikat di `scholarships:dedupe`

## V2.26.0 (2026-12-10)
- [Insting Farhan] **Daftar lebih ramping**: kartu beasiswa tanpa label pilihan, hitungan mentee lain, dan hitungan langkah; benefit tertutup di balik tombol hadiah; tenggat jadi chip; *Cara daftar* jadi pil kecil di baris streak. Label *Tahapan seleksi* di Jalan memakai pita awan yang lebih tebal dan tegas, sama seperti pembatas *Setelah kamu kirim*.
  - Goal/Value: mudah dipakai: layar pertama hanya yang penting.
  - Ukur dengan: klik *Langkah hari ini* per kunjungan Daftar.
- [Insting Farhan] **Tampilan Kecil benar-benar kecil**: di HP 13px dan seluruh tampilan (kartu, tombol, ikon, teks berpiksel tetap) ikut skala, bukan hanya teks.
- [Bug] **Beasiswa Unggulan**: CV dibuang dari berkas, *Surat rekomendasi* wajib ditambahkan (data kurasi + checklist mentee yang belum disentuh).
- [Insting Farhan] **Live Mentor ingat konteks** selama di halaman yang sama (pindah halaman = mulai bersih, tombol *Mulai ulang*); saat Mentor bertanya balik, ada pilihan A/B/C yang bisa diketuk + *Tulis sendiri*. Setiap pertanyaan menyimpan topik + teks yang disamarkan: topik favorit mentee membuat jawaban Mentor-nya makin personal, tim melihat ringkasan tanpa nama.
  - Goal/Value: moat data (apa yang paling ditanyakan mentee) + AI sesuai ekspektasi.
  - Lolos tes ChatGPT? Ya: Mentor tahu halaman, langkah, dan topik yang sering ditanyakan mentee itu.
  - Ukur dengan: persen jawaban Mentor yang dilanjutkan lewat pilihan, topik teratas per minggu.
- [Insting Farhan] **Masukan singkat lebih didorong**: baris *Langkah ini jelas?* dan *Seberapa cocok* menyala bila mentee sudah lama/sering di bagian itu; jawaban pertama per langkah +1 Diamond. Dasbor admin punya widget **Suara mentee** (persen Bingung per langkah, rata-rata kecocokan, rating + topik Mentor, pertanyaan terbaru tersamar).
  - Ukur dengan: jumlah jawaban Jelas/Bingung per 100 kunjungan langkah.
- [Insting Farhan] **Economic moat Kenali Diri**: Esai dan Wawancara menampilkan tiga pintu *Sangat dianjurkan* (Pengalaman, Benang merah/Ikigai, Masa depan); menemukan benang merah +15 Diamond.
  - Ukur dengan: persen mentee esai/wawancara yang membuka pintu cerita.
- [Bug] **Save game per akun**: hero yang dibeli di Skular Arena hilang setelah logout/login karena hanya tersimpan di browser. Kini progres Arena tersimpan di server per akun dan pembelian selalu digabung.
- [Insting Farhan] **Game lebih mulus di HP**: layar penuh otomatis dan kembali normal saat keluar; layar muat hanya muncul bila lama; gestur kembali pertama membuka menu game; joystick tidak lagi macet setelah kembali cepat; tombol menu Skular tidak lagi menabrak tombol kembali game; tiap game punya tombol **Beranda** setelah sesi; hasil battle Arena muat satu layar HP. Kelancaran nomor satu: bila berat, resolusi Arena turun otomatis sampai 0,6x; bila match stabil 60fps, Arena menyarankan grafik lebih HD.
- [Insting Farhan] **Event Skular Arena "Semua Terbuka"** sampai 31 Des 2026 WIB: semua hero, skin, emblem, dan efek terbuka (koleksi tetap tidak diubah), skin terbaik (Premium 3D) dipakai bawaan, mode Fun disarankan. Bot kini mundur saat ditembak turret.
  - Ukur dengan: match per mentee selama event, persen match mode Fun.

## V2.25.0 (2026-12-10)
- [Insting Farhan] **Rating data beasiswa di admin** (tabel Beasiswa, kolom *Rating data*, tombol *Beri rating data* di tiap baris dan di halaman edit): bintang 1-5 per beasiswa. 42 beasiswa terkurasi langsung dapat rating otomatis dari tingkat keyakinan kurasi (tinggi 4, sedang 3, rendah 2); **rating 5 hanya diberikan Admin Product** setelah QC sendiri. Beasiswa lama yang belum dirating tampil *Belum dirating, perlu disusun dari sumber resmi* (antrean Tugas 2 Rancangan Proyek Database Beasiswa Gelombang 2).
  - Goal/Value: moat data: tim tahu beasiswa mana yang sudah bisa dipercaya dan mana yang harus dicek dulu.
  - Lolos tes ChatGPT? Ya: AI biasa tidak tahu data mana yang sudah dicek manusia; rating ini yang membedakan.
  - Ukur dengan: jumlah beasiswa rating 4-5 dan berapa yang masih *Belum dirating*.
- [Insting Farhan] **Tanda (!) rating dipertanyakan**: laporan mentee setelah rating (*Info beasiswa salah* yang tidak ditolak, *Tanya / lapor* dari langkah beasiswa itu) membuat rating berwarna kuning dengan "! N laporan sejak rating"; daftar laporannya tampil di form rating. Filter *Rating dipertanyakan* menyaring semuanya. Tanda hilang saat admin memberi rating lagi.
- [Insting Farhan] **Yang sudah diperiksa admin tidak diubah lagi**: rating admin 3-5 mengunci data dari riset AI, analisa tahapan AI, dan pemasang data kurasi. **Rating 1-2 (catatan wajib) membuka kunci**: berkas, tahapan, syarat, dan dana boleh diganti AI, dan beasiswa itu diriset ulang paling dulu malam itu. Checklist mentee tidak berubah.
  - Ukur dengan: berapa rating 1-2 yang naik jadi 3+ setelah riset ulang.

## V2.24.0 (2026-12-10)
- [Insting Farhan] Dasbor `/admin` bisa diklik makin dalam: titik grafik (pendaftar, pengguna aktif, pembelian) membuka pop-up hari itu dengan grafik per jam + siapa saja user-nya, tarik dari satu titik ke titik lain untuk membaca rentang, kotak angka ikut hilang saat metriknya tidak dicentang.
  - Goal/Value: moat data + keputusan cepat; CEO tidak perlu buka tabel untuk tahu "siapa" di balik angka.
  - Ukur dengan: seberapa sering pop-up/rentang dibuka di `page_views` admin (tidak dihitung) → cukup dari pemakaian Farhan.
- [Insting Farhan] **Pengguna aktif (unik)** tidak lagi menghitung orang yang baru daftar di hari yang sama (DAU di grafik, rentang, dan pop-up).
- [Insting Farhan] **Jejak mentee** (`/admin/users/{id}/jejak`, tombol *Jejak* di tabel Pengguna, hanya Super Admin): profil & preferensi, beasiswa dipilih + langkah yang sudah dan "Bingung di", perilaku (jam, sumber, halaman), 60 jejak terakhir, pembelian, Diamond, laporan.
- [Insting Farhan] Ringkasan atas jadi **2 kalimat utuh** (apa yang terjadi + kesimpulan), temuan penting diberi titik merah kecil.
- [Bug] Bagian **Perilaku & retensi** tidak bisa dibuka di staging (widget memuat semua kunjungan sebulan ke memori); sekarang hemat memori, terbuka di tampilan ringkas, dan **Jam aktif** default *Semua waktu* + pilih rentang tanggal.
- [Insting Farhan] **Keluhan & kebutuhan** bisa ditelusuri sampai titik macet: tiap baris membuka kalimat bottleneck, fakta, perjalanan (merah = paling banyak berhenti), pecahan yang bisa diklik untuk menyaring, jejak pelapor sebelum melapor, dan daftar mentee yang tertaut ke Jejak-nya. Tampil juga di tampilan ringkas.
- [Insting Farhan] Peminat beasiswa: 10 teratas dulu, sisanya dibuka 50 per klik. Hadiah massal Pro/Diamond kini memungut email dari tempelan Google Form apa adanya (judul kolom, nama, waktu diabaikan).
- [Feedback user] Panel **Urutkan** di halaman Beasiswa tidak terpotong lagi di HP (muncul dari bawah layar).

---

## V2.23.1 (2026-12-10)
- [QC Farhan, cek staging] **Siswa sekolah tidak lagi melihat beasiswa mahasiswa sebagai Sangat Cocok**: siswa SMP/SMA/SMK (dan lulusan yang belum kuliah) dihitung mulai semester 1, jadi beasiswa untuk semester 2 ke atas (mis. Gudang Garam, Bank Indonesia, Astra) jadi *Kurang Cocok* dengan alasan "Kamu belum kuliah".
  - Goal/Value: objektif 2 (lebih tepat): COCOK = syarat terpenuhi.
  - Ukur dengan: rating "Seberapa cocok sama dirimu?" dari mentee jenjang sekolah.
- [QC Farhan] **Alasan di luar jangkauan yang jujur**: detail beasiswa dan lembar Cek Syarat menyebut alasan sebenarnya (jenjang lain, tujuan kuliah dalam/luar negeri berbeda, atau tidak aktif), bukan selalu "Di luar jenjangmu".
- [QC Farhan] **Tujuan kuliah di data kurasi**: 38 beasiswa terkurasi kini punya tujuan dalam/luar negeri (program yang bisa dua-duanya dibiarkan kosong), dipasang migration `2026_12_26_100200`.
- [QC Farhan] **Rapi kecil**: catatan Rekomendasi diperbarui, XP dan level tidak lagi tampil di Daftar (sama seperti header), dan di HP pilihan kelas/semester otomatis digulir ke layar setelah memilih jenjang.

## V2.23.0 (2026-12-10)
- [Insting Farhan] **Profiling ulang untuk semua mentee**: karena struktur data beasiswa berubah, setiap mentee yang profilnya dibuat sebelum versi profiling 2 diarahkan sekali ke *Profiling ulang* (jawaban lama sudah terisi, tinggal cek) lalu kembali ke halaman yang tadi dibuka. Profil Diri sekarang terasa seperti profiling ulang: panel *Profiling ulang* dengan chip langkah (Target, Jenjang, Nilai, ... Telepon) dan setiap kotak ringkasan langsung membuka langkahnya. Langkah Nilai punya kolom opsional *Skor tes bahasa* (mis. IELTS 6.5) yang langsung dipakai pencocokan syarat bahasa.
  - Goal/Value: objektif 2 (lebih tepat): data profil sesuai filter dan syarat beasiswa terbaru, rekomendasi tidak bentrok dengan data lama.
  - Ukur dengan: persen mentee aktif dengan `profiling_version` terbaru dalam 7 hari.
- [Insting Farhan] **Beasiswa yang kamu cari tidak ada?**: saat mencari di daftar atau kalender, mentee bisa minta tim menambahkan beasiswa (nama, jenjang, tautan, catatan). Admin: Beasiswa > *Permintaan beasiswa* dengan jumlah peminat per nama dan tinjau sekaligus.
  - Goal/Value: moat data: katalog tumbuh dari yang benar-benar dicari mentee.
  - Ukur dengan: permintaan per minggu dan berapa yang jadi beasiswa.
- [Insting Farhan] **Kalender: tahan nama untuk intip**: tekan-tahan nama beasiswa di kalender (HP atau mouse) membuka pratinjau (jenjang, status, tanggal tutup, IPK/usia, Lihat detail). Pratinjau kartu beasiswa kini juga jalan di HP (tahan setengah detik, batal kalau jari bergeser).
- [Insting Farhan] **Rekomendasi "Mengirim berkas"**: animasi pencocokan menampilkan data profil sebagai berkas yang dikirim, tiap berkas berbunyi, dengan hitungan *Mengirim berkas n/5*.
- [Insting Farhan] **Titik merah fitur baru**: menu yang baru berubah diberi titik merah sampai dibuka; hanya perubahan terakhir, tidak menumpuk (`config/feature_update.php`).
- [QC Farhan] **Lebih responsif**: lembar langkah Daftar lebih lebar di desktop dan Paket Daftar memakai container query, jadi kotak berkas dan *Daftar di situs resmi* tidak terjepit.

## V2.22.0 (2026-12-10)
- [Insting Farhan, 15 poin revisi] **Latihan di setiap tahap seleksi**: langkah Tes Bahasa dan Tes & Tahap Lain di Daftar punya kartu *Latihan bareng Skular* dengan tombol utama ke Try Out yang cocok (IELTS/TOEFL/Duolingo/TOEIC/SAT sesuai syarat beasiswa) atau Tes IQ + TBS, plus tautan ke situs tes resmi (bisa diubah di Pengaturan Situs > Latihan). `/latihan` juga punya bagian *Ambil sertifikat resminya*.
  - Goal/Value: objektif 1 (lebih cepat): dari "aku perlu IELTS" langsung latihan di Skular, lalu ke situs resminya.
  - Ukur dengan: klik Try Out dari langkah Tes Bahasa.
- [Insting Farhan] **Kunci Pro tampil penuh**: semua fitur Pro yang terkunci menampilkan seluruh tampilannya dengan isi contoh, gembok beranimasi, dan awan halus; tombol tidak lagi menimpa teks (bug Paket Daftar). Kartu gembok polos di Pelajari soal, Pembahasan, Teori, hasil Try Out Gratis, materi/hasil Tes IQ, dan video Pro diganti.
- [Insting Farhan] **Toko lebih simpel**: voucher terbaik dipasang otomatis (yang lain di balik *Ganti*), kode/referral/Lucky Draw dilipat jadi satu, dan satu pesan utama yang sesuai perilaku mentee (sudah pilih N beasiswa, beasiswa yang hampir beres, hasil Try Out menunggu).
  - Ukur dengan: klik bayar per kunjungan Toko.
- [Insting Farhan] **Kalender beasiswa**: filter sama seperti daftar (cari, jenjang, cakupan, dana, semester, syarat, lokasi, Pilihanku saja) dan saklar *Daftar / Kalender* yang jelas di judul halaman. Copy batas paket jadi "Pilih 7 Beasiswa? PRO".
- [Insting Farhan] **Video kelas di tiap langkah**: langkah Daftar dan Kenali Diri tanpa video menampilkan bingkai *Video kelas · segera tayang*; judul per langkah dan saklar di Pengaturan Situs > Daftar > Video langkah. Video asli tetap lewat *Video langkah & Kelas* (kini juga untuk langkah cerita).
- [Insting Farhan] **Game & web ringan**: perangkat lemah (RAM/CPU kecil, hemat data) otomatis memakai mode ringan (tanpa blur kaca, partikel setengah, layar 1x). Skular Arena bawaan grafis paling ringan dan tingkat Prajurit jauh lebih mudah; game arcade punya target menang cepat dan pilihan kesulitan baru muncul setelah menang pertama. Keluar game = keluar layar penuh.
- [Feedback user] **Mentor AI**: setelah kirim, pertanyaanmu tetap terlihat di atas, chat tidak lompat ke paling bawah. **Try Out & Tes IQ**: tombol melayang *Mulai* yang menggulir ke tombol mulai.
- [Insting Farhan] **Admin**: form Beasiswa punya *Pratinjau mentee* yang berubah langsung saat diketik (info, syarat, berkas, tahapan) + tautan ke halaman asli; Dasbor CEO dibuka ringkas (tombol *Analisis lengkap*) dengan pintasan ke Beasiswa.

## V2.21.0 (2026-12-10)
- [Insting Farhan "improve pencocokan sampai pembuatan langkah", lanjutan celah V2.20.0] **Kelas sekolah dan tahun lulus**: di langkah jenjang profiling, siswa SMP/SMA/SMK memilih kelasnya (atau *Sudah lulus*), lulusan memilih tahun lulus. Keduanya opsional. Beasiswa khusus kelas 12 (BSI pelajar, Santri BAZNAS, Garuda S1 luar negeri) atau "lulusan maksimal N tahun" (Indonesia Bangkit 2 tahun) jadi *Kurang Cocok* bila tidak sesuai, belum diisi = ajakan mengisi.
  - Goal/Value: objektif 1 (lebih tepat): siswa kelas 10-11 tidak lagi melihat beasiswa kelas 12 sebagai "Sangat Cocok".
  - Ukur dengan: rating "Seberapa cocok sama dirimu?" mentee SMA sebelum/sesudah.
- [Audit data] **Skor bahasa minimal per beasiswa** (`scholarships.language_minimums`, mis. Garuda: IELTS 6,5 atau TOEFL iBT 80). Skor yang ditulis mentee di langkah Tes Bahasa dibaca untuk pencocokan; belum sampai = maksimal *Cocok* (masih bisa tes ulang), tidak pernah *Kurang Cocok*. Langkah Tes Bahasa menampilkan *Target* dan "Belum sampai target / Sudah sampai target". Beasiswa dengan skor minimal selalu punya langkah Tes Bahasa.
  - Lolos tes ChatGPT? Ya: target diambil dari syarat beasiswa yang dicek tim dan dibandingkan dengan skormu sendiri.
  - Ukur dengan: langkah Tes Bahasa yang diisi skor pada beasiswa bertarget.
- [Audit data] **Beasiswa khusus kelompok** (`scholarships.special_groups`: santri, putra-putri Papua, daerah 3T, disabilitas, yatim, penghafal Al-Qur'an, anak guru, anak TNI/Polri, atlet). Skular tidak menanyakan ini ke mentee (sebagian data pribadi spesifik), jadi beasiswanya dijelaskan "Khusus ... Pastikan kamu termasuk ya" dan maksimal *Cocok*. Hanya untuk beasiswa yang KHUSUS kelompok itu, bukan jalur afirmasi di samping jalur umum.
- [Audit data] **Semester akhir**: beasiswa mulai semester 7 (D3: 5) tanpa batas atas tertulis "semester akhir (7 ke atas)".
- [Legal] Kebijakan Privasi 1.12: menyebut jenis kelamin (opsional), kelas, tahun lulus, dan skor tes bahasa sebagai data pencocokan. Mentee menyetujui ulang sekali.
- **Butuh Rafi:** `php artisan migrate --force` di staging (kolom baru + data kurasi 4 beasiswa).

## V2.20.0 (2026-12-09)
- [Insting Farhan "simpel but sure, langsung tau dia menuju ke mana"] **Profiling dibuka dengan tujuan**: pertanyaan pertama "Kamu cari beasiswa untuk jenjang apa?", baru jenjang sekarang, nilai, usia, dan seterusnya.
  - Goal/Value: objektif 1 (lebih tepat): beasiswa yang muncul sejak awal sesuai jenjang yang dituju.
  - Ukur dengan: profiling selesai / dimulai, dan rating "Seberapa cocok sama dirimu?" setelah Rekomendasi.
- [Insting Farhan "cocok = filter syarat terpenuhi"] **Halaman Beasiswa urut Paling cocok** (tingkat cocok, lalu yang sedang buka, lalu skor), **Rekomendasi**: yang sedang buka dulu, lalu yang paling cocok. Siklus yang sudah tutup tidak lagi menurunkan label cocok.
  - Lolos tes ChatGPT? Ya: urutan dihitung dari syarat asli tiap beasiswa vs profilmu, bukan daftar umum.
  - Ukur dengan: pilih beasiswa dari 6 kartu teratas vs dari bawah.
- [Insting Farhan "masuk belum dibuka"] **Label buka hanya tiga**: *Sedang buka* (menyala), *Belum dibuka* dan *Belum ada kabar* (abu-abu). Beasiswa yang siklusnya sudah tutup jadi *Belum dibuka* + "Biasanya buka {bulan}" dan **tetap bisa dipilih** untuk disiapkan dari sekarang; Daftar menulis "belum dibuka lagi".
  - Goal/Value: retensi: mentee bisa mulai menyiapkan beasiswa besar jauh sebelum dibuka.
  - Ukur dengan: pilihan beasiswa *Belum dibuka* dan progres langkahnya sebelum tanggal buka.
- [Perilaku user, audit data] **Syarat jenis kelamin**: beasiswa khusus perempuan (u-Go, Glow & Lovely) tidak lagi "Sangat Cocok" untuk laki-laki. Jenis kelamin opsional di layar usia profiling; yang belum mengisi tetap melihat beasiswanya dengan ajakan mengisi.
  - Ukur dengan: aduan "Info beasiswa salah" soal syarat.
- [Insting Farhan "bahasa to the point Tahap Seleksi aja"] **Nama langkah Daftar**: Cek Syarat, Seleksi Berkas, Esai / Motlet, Tes Bahasa, Tes & Tahap Lain, Wawancara, Paket Daftar, Kirim Pendaftaran, Pengumuman.
  - Ukur dengan: jawaban *Bingung* per langkah (Langkah ini jelas?).
- [Insting Farhan "esai/motlet arahkan ke langkah cerita"] **Langkah ikut syarat bersumber**: esai/motivation letter di syarat atau checklist berkas memunculkan Esai / Motlet (dengan bahan cerita), skor IELTS/TOEFL di syarat memunculkan Tes Bahasa, walau tahapannya belum tertulis. Tes yang bukan skor bahasa (tes online, TPA, psikotes) tidak lagi salah masuk Tes Bahasa, tetapi ke *Tes & Tahap Lain* setelah Kirim.
  - Ukur dengan: kesesuaian langkah (Antrean QC) dan *Bingung* di Tes Bahasa.

## V2.19.0 (2026-12-09)
- [Insting Farhan "jangan cuma cari dari 1 laman, akurat dan akuntabel"] **50 beasiswa teratas dicek manual**: 42 beasiswa diisi dari situs resmi, booklet/pedoman, lalu dicocokkan dengan pengumuman kampus, pemerintah, dan media (angka dan tanggal dipakai bila resmi atau minimal 2 sumber sepakat). Syarat, berkas, tahapan seleksi, besaran dana, dan sumbernya ditandai *Dicek tim*. 3 baris dilewati karena tidak bisa dipastikan (Tiebymin Academy, Beasiswa Bantuan Belajar Mahasiswa, Beasiswa Bestari).
  - Goal/Value: objektif 1 (lebih tepat) dan moat data: info beasiswa yang bisa dipertanggungjawabkan, bukan tebakan AI.
  - Lolos tes ChatGPT? Ya: ChatGPT menjawab dari ingatan tanpa sumber per angka; Skular menunjukkan sumber dan berapa sumber yang sepakat.
  - Ukur dengan: aduan "Info salah" per beasiswa turun; klik *Situs resmi* dan *Baca booklet* di detail.
- [Insting Farhan] **Besaran dana di detail beasiswa**: angka pasti, kisaran, atau perkiraan (±), rincian per komponen (per bulan/semester/tahun) dengan sumber dan "N sumber sepakat", chip tahun bila data tahun lalu; tanpa angka = jenis pendanaan saja. Tim bisa mengubah dan mengunci di admin (tab Benefit).
  - Ukur dengan: beasiswa dengan dana terisi (widget kesehatan data) dan minat pilih beasiswa setelah melihat dana.
- [Insting Farhan] **Booklet dibaca langsung di halaman**: tombol *Baca booklet* membuka PDF resmi di lembar baca (zoom, unduh) tanpa pindah halaman, dari salinan Skular.
  - Ukur dengan: `page_views` detail beasiswa vs klik keluar ke situs resmi.
- [Teknis] **Riset AI multi-sumber**: riset mendalam ikut membaca halaman pembanding dari internet hanya untuk cek silang besaran dana (angka dari pembanding butuh 2 situs sepakat); berkas, tahapan, dan syarat tetap hanya dari sumber resmi. Biaya tambah sekitar USD 0,02 per beasiswa sekali (`AI_RESEARCH_CROSS_CHECK`). Eval AI punya kasus baru "dana persis".
- [Bug] Lembar baca PDF (Try Out teori dan booklet) tidak lagi error saat ditutup (pdf.js 6).

## V2.18.0 (2026-12-09)
- [Feedback Farhan, Bug HP] **Kartu beasiswa di Daftar tidak berganti sendiri**: geser vertikal di kartu dihapus (ikut terbaca saat scroll di HP); ganti beasiswa hanya lewat tombol panah dan kartu yang mengintip. Setelah ganti kartu, lembar langkah tidak lagi terbuka sendiri.
  - Goal/Value: objektif 1-2, mulus dan tanpa kejutan di HP.
  - Ukur dengan: keluhan "keganti sendiri" berhenti; `page_views` Daftar tanpa lonjakan ganti kartu.
- [Insting Farhan, objektif 6] **Penyelesaian langkah per beasiswa** di dasbor admin (CEO + Konten): tiap beasiswa menampilkan jumlah pemilih, yang menyelesaikan semua langkah, dan selesai/total per langkah (klik baris). Data dari `steps:snapshot` 23:50 WIB, tombol *Hitung sekarang* untuk Super Admin/Co-Admin.
  - Ukur dengan: beasiswa dengan "Selesai semua" 0% padahal banyak pemilih = kandidat perbaikan langkah.
- [Insting Farhan, objektif 7] **Sebaran profil mentee** di dasbor CEO: bentuk mentee paling sering (jenjang + rumpun + jenis kampus) dan sebaran tiap jawaban profiling (jenjang, semester, rumpun, kampus, provinsi, usia, IPK, rapor, SKTM, jenjang tujuan, tujuan studi). Agregat saja, cache 10 menit.
  - Ukur dengan: dipakai memilih beasiswa yang di-QC duluan dan arah konten/iklan.

## V2.17.2 (2026-12-08)
- [QC Farhan "review staging terhadap objektif"] **Copy publik mengikuti keputusan terbaru**: tabel Toko Gratis vs Pro menulis Setoran Berkas Gratis 3 berkas (bukan "Terkunci"), "roadmap belajar" dihapus dari Toko dan footer publik, baris checklist tidak lagi bertentangan, landing tidak menyebut jumlah pertanyaan profiling, subjudul landing memakai janji "lebih cepat, lebih tepat", Profiling Kilat menulis SMP/SMA/SMK.
  - Goal/Value: Toko jujur soal apa yang gratis (aturan pemicu penjualan harus benar), pesan landing sama dengan janji Skular.
  - Temuan review: staging masih menjalankan aset V2.10.2 dan harga Pro Rp250.000, jadi V2.17.0 belum ter-deploy (butuh Rafi: deploy + `migrate --force`).
  - Ukur dengan: Toko staging menampilkan Rp150.000 dan Setoran Berkas "3 berkas" setelah deploy.

## V2.17.1 (2026-12-08)
- [QC Farhan "uji coba sendiri, composer test maksimal"] Uji ulang penuh: 1476 test Pest lulus, alur mentee -> admin dicek di browser lokal (pilih beasiswa, Bingung, Tanya / lapor, bayar lewat webhook bertanda tangan, digest harian, dasbor `/admin`).
  - Perbaikan: penanda duplikat hanya dari beasiswa aktif/tutup (draf tidak pernah jadi baris utama), penanda lama yang tidak berlaku dibersihkan, halaman duplikat yang baris utamanya draf tetap terbuka sendiri; unggah booklet ditolak bila booklet sudah ada (biaya AI); contoh hasil tidak tampil lagi di langkah yang sudah menampilkan hasil asli mentee (Cek Kecocokanmu, berkas, Kirim, Hasil); query Daftar turun 32 -> 29 dan Beasiswa 11 -> 10.
  - Goal/Value: data mentee aman, biaya AI terkendali, halaman tetap ringan.
  - Ukur dengan: Kesehatan langkah + Perlu diperbaiki hari ini setelah deploy.

## V2.17.0 (2026-12-08)
- [Insting Farhan, uang] **Pro Rp150.000, closing Rp25-75 rb**: harga dasar Pro 12 bulan turun, diskon bertumpuk (voucher, referral, Lucky Draw) dengan lantai Rp25.000. **Promo Desember** sampai 31 Des 2026 WIB: voucher dadakan 50-60%, Lucky Draw Pro 10-40%, 5 tiket/hari; Diamond tidak ikut promo. Kode voucher sistem jadi personal dan slang (mis. RAKA-GASPOL55).
  - Goal/Value: kepercayaan dulu; uang masuk dari banyak pembeli kecil.
  - Ukur dengan: widget *Uang & closing* di `/admin` (harga closing rata-rata, % closing dalam target).
  - Cek biaya: Rp25 rb dikurangi biaya Midtrans dan biaya AI per mentee Pro (tagihan OpenRouter) harus tetap positif.
- [Insting Farhan] **Billboard notifikasi dihapus**: cukup lonceng kanan atas dan kartu kecil kiri bawah.
- [Insting Farhan, objektif 1] **Rekomendasi rasio benefit/berkas**, kartu diurutkan dari yang buka paling dekat, kartu beasiswa menampilkan rentang buka-tutup + chip *Sedang buka / Buka N hari lagi*.
- [Insting Farhan] **Semua beasiswa: sedang buka dulu**, lalu yang paling dekat buka, perkiraan bulan, tanpa info, dan yang sudah tutup paling akhir.
- [Insting Farhan] **Kalender Beasiswa bulanan** (grid Sen-Min, buka hijau, tutup merah, Pilihanku bercincin; HP titik + agenda).
- [Insting Farhan] **Berkas opsional/dugaan** pindah ke lipatan paling bawah dengan satu baris disclaimer, tidak dihitung di "N dari M berkas siap".
- [Insting Farhan, objektif 1] **Cara daftar pakai Skular** tertutup dulu, nama 6 langkah baru, tiap langkah bisa diklik; lipatan *Kenapa penting & contoh hasilnya* menggabungkan "contoh hasil".
- [Insting Farhan, retensi] **Welcome to Skular**: tiga layar singkat untuk akun baru, berakhir di Profil Diri (+30 Diamond).
- [Insting Farhan, objektif 2] **Profiling jenjang dulu**: SMP/SMA/SMK/Kuliah (+ semester), lalu IPK atau rata-rata rapor (SMP/SMA/SMK dan semester 1), provinsi wajib. Admin bisa mengisi *Nilai rapor minimum* per beasiswa.
  - Ukur dengan: rating "Seberapa cocok" naik untuk siswa SMA dan mahasiswa semester 1.
- [Insting Farhan, data] **Beasiswa dobel ditandai** otomatis tiap malam (dan sekali saat deploy), tidak dihapus; admin bisa *Bukan duplikat*.
- [Insting Farhan, objektif 5] **AI membaca booklet** (kasus Beasiswa Garuda): situs resmi dulu, lalu internet "booklet beasiswa X tahun lalu", lalu mentee boleh mengunggah booklet. Selama tahapan belum ketemu, Daftar menampilkan langkah info **Cek Tahap Seleksinya**. Logika lengkap: `docs/riset-beasiswa-ai.md`.
  - Lolos tes ChatGPT? Ya: booklet terverifikasi + kutipan sumber per tahap, bukan tebakan.
  - Cek biaya: pencarian internet sekitar USD 0,02 per pencarian, maks sekali per 30 hari per beasiswa.
- [Feedback Farhan] **Paket Daftar .zip berisi berkas asli** (`Berkas/`, `Berkas lain/`) + `Esai.docx`, tanpa ringkasan .txt.
- [Insting Farhan, objektif 6] **`/admin` satu-satunya dashboard**: dashboard.skularship.com dan sinkronnya dilepas; tampilan CEO memuat lagi grafik pengguna, perilaku & retensi, keluhan, plus widget baru *Uang & closing (30 hari)*. Menu Perilaku Pengguna dan Google Analytics tampil lagi.
- [Insting Farhan, Bug HP] **HP ringan**: kolom cari beasiswa selalu satu baris penuh (tidak tertutup tombol Filter), lembar filter di atas bar bawah, kaca tanpa blur dan tanpa animasi muncul di bawah layar laptop.

## V2.16.1 (2026-12-08)
- [Bug, server staging] **Migrate tidak lagi berhenti di "Table 'step_events' already exists"**: di MySQL, migrate yang gagal setelah membuat tabel meninggalkan tabelnya tanpa catatan di `migrations`, jadi setiap migrate berikutnya berhenti. Tiga migration baru (`step_events`, `step_daily_snapshots`, `daily_digests`) sekarang melewati tabel yang sudah ada; `step_events` melengkapi index yang belum ada. Skema tidak berubah.
  - Goal/Value: deploy staging lancar lagi; digest harian dan ukur langkah bisa jalan.
  - Ukur dengan: `php artisan migrate --force` selesai tanpa error di server.
- [Insting Farhan] Kuota *Taruh di Skular* Gratis tetap 3 berkas (opsi A, tanpa perubahan kode).

## V2.16.0 (2026-12-08)
- [Insting Farhan, objektif 6] **Menu admin ikut tampilan**: pilih CEO / Teknis / Konten & QC di dasbor, menu kiri hanya menampilkan grup yang dipakai tampilan itu (diingat sampai keluar). Super Admin punya *Semua menu*. Role lama tidak dihapus, URL lama tetap bisa dibuka sesuai izin.
  - Goal/Value: admin hanya melihat yang dikerjakan hari itu (Farhan uang + marketing, Rafi teknis, Aqilah QC).
  - Ukur dengan: keluhan "menu kebanyakan" dari tim; jumlah klik *Semua menu*.
- [Insting Farhan, objektif 3] **Perlu diperbaiki hari ini**: setiap pagi 05.40 WIB sistem menyusun 5 hal teratas dari jawaban Bingung, laporan mentee berbukti, aduan info beasiswa, langkah macet, dan AI gagal. Tampil paling atas di dasbor (CEO semua, Teknis/Konten miliknya) dan dibaca agent malam (`/agent/support/digest`).
  - Goal/Value: iterasi harian otomatis; feedback mentee langsung jadi daftar kerja, bukan menumpuk.
  - Lolos tes ChatGPT? Ya: hanya Skular yang punya feedback + perilaku mentee per langkah.
  - Ukur dengan: berapa item digest yang selesai dalam 24 jam; jawaban Bingung per langkah turun minggu ke minggu.
  - Tanpa panggilan AI (aturan skor), tanpa nama/email mentee. Cek biaya: Rp0 per hari.
- [Insting Farhan, objektif 1 + uang] **Halaman langkah lebih tenang**: di Daftar, Kenali Diri, dan Jalur mentee hanya melihat langkah plus Pro/Diamond yang dibutuhkan langkah itu. Banner promo (Lucky Draw, Arena) minggir di sana; Event Diamond gratis pindah dari Daftar ke panel Diamond. Semua tetap ada di Toko dan panel Diamond. ProNudge tetap.
  - Goal/Value: "emak-emak bisa pakai" tanpa mematikan pendapatan.
  - Ukur dengan: completion rate langkah (snapshot) vs pembelian Pro/Diamond 2 minggu sebelum dan sesudah.
- [Insting Farhan, objektif 7] **Kebijakan Privasi 1.11**: menyebut angka gabungan anonim (sinyal komunitas) yang bisa tampil ke mentee lain, minimal 5 mentee per angka. Mentee menyetujui ulang sekali saat rilis ke production.
- [Teknis, objektif 5] **Mentor AI tanpa tanda pisah panjang**: eval AI di sesi cloud 9/10 karena satu jawaban memakai tanda pisah panjang; prompt + saringan service diperbaiki, eval ulang 10/10 (~10 panggilan model).
- [Bug, crawl QA] Crawl lokal 98 halaman (HP + desktop, Toko aktif): 0 error, 0 tumpang tindih, 0 melebar. Crawler tidak lagi menandai dekorasi tanpa teks (preview game) sebagai terpotong. Catatan: detail beasiswa di HP 5,8 dtk sampai jaringan tenang karena pencarian logo/riset ke situs luar setelah halaman tampil.

## V2.15.1 (2026-12-08)
- [Bug, crawl QA P6] Gambar **twibbon** (bingkai + hasil) kini dilayani lewat route aplikasi `twibbon.media` (satu origin, hasil hanya untuk pemiliknya), bukan `/storage` yang rusak tanpa `storage:link` (403 di crawl).
- [Bug, crawl QA P6] Tautan *Lengkapi* di Paket Daftar terlalu kecil di HP (14px): kini min 28px dan, di dalam lembar Daftar, membuka langkah Berkas tanpa pindah halaman.
  - Crawl lokal 135 halaman (HP kecil 360, HP 390, desktop): 0 tumpang tindih, 0 melebar, 0 terpotong, 0 lambat. 404 di `/premium`, `/pembayaran`, `/vault` sesuai desain karena Toko dimatikan di `.env` lokal.
  - `composer test` penuh hijau: 1.459 test, PHPStan 0 error.

## V2.15.0 (2026-12-08)
- [Insting Farhan, objektif 7] **Sinyal komunitas** (agregat anonim, minimal 5 mentee per angka, mentee yang melihat tidak dihitung): di info beasiswa satu lipatan "N mentee Skular lain lagi menyiapkan beasiswa ini" berisi juga yang serumpun jurusan, yang sudah kirim, dan "Tahap X: M dari N yang melapor lolos" dari Catat Hasil; di kartu Daftar satu baris "N mentee lain lagi menyiapkan ini juga".
  - Goal/Value: network effect; makin banyak mentee mencatat hasil, makin berharga info tiap beasiswa (moat data).
  - Lolos tes ChatGPT? Ya: hanya Skular yang punya data siapa menyiapkan apa dan siapa lolos tahap apa.
  - Ukur dengan: persen mentee yang Catat Hasil (makin banyak, makin banyak beasiswa punya sinyal tahap); klik lipatan sinyal.
  - Hanya jumlah tanpa nama/id, cache 60 menit (`config/community.php`). Perlu keputusan Farhan: tambahkan kalimat "angka gabungan anonim bisa tampil ke mentee lain" di Kebijakan Privasi berikutnya (bukan data pribadi, jadi belum dinaikkan versinya).

## V2.14.0 (2026-12-08)
- [Insting Farhan, objektif 5] **Eval set AI sebelum rilis**: `php artisan ai:eval` menjalankan 10 kasus tetap (`database/data/ai-eval/*.json`) ke model dari `config/ai.php`: Mentor AI (menjawab dari konteks, tidak menulis esai mentee, tidak menyebut angka IQ, menolak injeksi), Rapikan AI (tanpa angka/fakta baru, tetap "aku"), dan riset beasiswa (tanpa berkas karangan seperti SKTM, kutipan harus ada di sumber, flag sesuai teks). Rilis prompt/model lulus bila >= `AI_EVAL_MIN_PASS_PERCENT` (80%); setiap run tersimpan di `storage/app/ai-eval/`. `--dry` hanya cek format (ikut test suite, tanpa biaya).
- [Insting Farhan, objektif 5] **Mentor AI membedakan data dicek tim vs riset AI** di halaman beasiswa (berkas dan tahapan), dan meminta mentee memastikan data yang belum dicek di situs resmi.
  - Goal/Value: AI yang dievaluasi, bukan asal jalan; kepercayaan ke info beasiswa.
  - Lolos tes ChatGPT? Ya: jawaban memakai data beasiswa yang dicek tim, ChatGPT tidak tahu mana yang sudah diverifikasi.
  - Ukur dengan: persen lulus ai:eval per rilis; aduan info beasiswa per minggu.
  - **Cek biaya:** satu run penuh = 10 panggilan model (2 di antaranya model analisa).

## V2.13.0 (2026-12-08)
- [Insting Farhan, objektif 1] **Daftar makin satu layar**: *Siapkan Skor Bahasamu* dan *Ambil Paket Daftarmu* dikerjakan langsung di lembar langkahnya (isi skor, unduh .zip, "Tandai sudah kirim" membuka langkah Kirim di halaman yang sama); tautan kecil *Buka layar penuh* tetap ada (PDF hanya di layar penuh). Esai dan Latihan Wawancara tetap halaman sendiri karena menulis panjang butuh layar penuh.
- [Insting Farhan, objektif 1 "Bantuan AI"] **Satu titik bantuan AI per langkah**: tombol *Tanya Mentor AI soal langkah ini* di setiap lembar; Mentor AI menerima langkah yang dibuka + tahapan asli beasiswa itu (`data-mentor-focus="langkah:{key}"`, `LiveMentorContextService::dashboard()`).
  - Goal/Value: minim pindah halaman; bantuan selalu di tempat mentee sedang bingung.
  - Lolos tes ChatGPT? Ya: Mentor tahu beasiswa pilihan, tahapan aslinya, dan posisi mentee di jalannya.
  - Ukur dengan: event `open` per langkah vs kunjungan halaman `/jalur/*/tes|paket` (harus turun), pertanyaan Mentor dari Daftar.

## V2.12.0 (2026-12-08)
- [Insting Farhan, objektif 6] **Dasbor per peran** di `/admin`: tiga tampilan dengan tombol di atas (`?tampilan=`), default mengikuti role.
  - **CEO** (Farhan): Ringkasan, *Langkah yang perlu diperbaiki dulu*, Peminat beasiswa, Perlu ditindak.
  - **Teknis** (Rafi): *AI 24 jam terakhir* (Mentor AI gagal + persen, penilaian Try Out gagal, riset beasiswa gagal/macet), Teknis (error + sinkron), pembayaran.
  - **Konten & QC** (Aqilah, Admin Product/Staff): Perlu ditindak, *Antrean QC* (tahapan & berkas dari AI belum dicek, aduan terbuka, beasiswa paling banyak dipilih dulu), langkah membingungkan, Kesehatan data.
  - Goal/Value: tiap orang hanya melihat yang ia kerjakan; QC diarahkan ke beasiswa yang paling berdampak (KPI kesesuaian langkah >= 80%).
  - Ukur dengan: antrean QC turun per minggu; AI gagal mendekati 0.

## V2.11.0 (2026-12-08)
- [Insting Farhan, objektif 3] **Ukur tiap langkah Daftar**: buka lembar langkah, unduh Paket Daftar, dan klik *Situs resmi* tercatat sebagai event langkah (`step_events`, hanya id + kunci langkah, dedupe 30 menit); setiap malam 23:50 WIB `steps:snapshot` menyimpan per langkah: ada di jalan, selesai, sedang jadi Langkah hari ini, macet (> 7 hari), dibuka minggu ini, dan jawaban "Bingung".
  - Goal/Value: iterasi harian berbasis data; tim tahu langkah mana yang paling perlu diperbaiki (`StepAnalyticsServiceInterface::worstSteps()`).
  - Lolos tes ChatGPT? Fondasi data perilaku milik Skular (moat), bukan fitur mentee.
  - Ukur dengan: completion rate per langkah naik minggu ke minggu; jumlah langkah macet turun.
  - Event ikut masa simpan catatan aktivitas di Kebijakan Privasi (`behavior:prune`), tanpa versi legal baru.

## V2.10.3 (2026-12-08)
- [Keputusan Farhan, opsi B] *Taruh di Skular* gratis untuk 3 berkas pertama akun Gratis; selebihnya Pro. Memakai ulang berkas yang sudah tersimpan selalu gratis.
  - Goal/Value: mentee Gratis merasakan enaknya "setor sekali, beasiswa berikutnya tinggal pakai" sebelum diajak ke Pro (uang + retensi).
  - Lolos tes ChatGPT? Ya: ChatGPT tidak menyimpan berkas mentee dan tidak memasangnya ke checklist tiap beasiswa.
  - Ukur dengan: jumlah mentee Gratis yang menyimpan 3 berkas, lalu klik *Lihat Pro* dari lembar berkas; biaya penyimpanan (maks 5 MB per berkas).
  - Jatah bisa diubah tim di Pengaturan Situs (Toko & Diamond, *Setoran Berkas akun Gratis*, pengaturan uang). Kebijakan Privasi 1.10, Syarat & Ketentuan 1.4, Kebijakan Pengembalian Dana 1.1 ikut diperbarui (mentee menyetujui ulang).

## V2.10.2 (2026-12-08)
- [Feedback Farhan] **Responsif HP**: crawler QA dulu buta karena `<main>` memakai `overflow-x: clip` (konten yang keluar layar terpotong diam-diam, halaman tidak pernah bisa digeser), hanya mengecek tombol (bukan teks yang saling menimpa), tidak membuka lipatan, dan hanya di 390px.
  - Crawler (`tests/Qa/crawl.mjs`) kini mengecek konten yang keluar layar walau terpotong, teks menimpa teks, isi lipatan/dropdown yang dibuka, layar `hp-kecil` 360px, dan animasi dimatikan saat cek.
  - Temuan utama: pilihan **Ukuran tampilan Besar** (115%) di HP 360px membuat header (Diamond, XP, lonceng, avatar) melebar di **semua halaman**. Besar kini 103% di layar < 400px; header dan badge Diamond merapat, XP disembunyikan di layar < 360px.
  - Grid yang hanya punya kolom di layar lebar diberi `grid-cols-1` di HP (35 tempat) agar konten panjang tidak mendorong lebar kolom; kolom samping Daftar, Paket Daftar, label "Setelah kamu kirim", dan toolbar cari Beasiswa (cari di baris sendiri di HP sempit) diperbaiki.
  - Hasil crawl lokal (138 halaman x 3 layar): ukuran Besar 73 melebar menjadi 0; sisa temuan hanya pop-up desktop yang memang menimpa.
  - Ukur dengan: crawl staging dengan akun uji di tiap ukuran tampilan sebelum rilis.

## V2.10.1 (2026-12-08)
- [Feedback Farhan] **Paket Daftar**: "Salin semua" diganti **Unduh semua (.zip)**: folder `Berkas/` berisi semua file yang dilampirkan untuk beasiswa itu (urut checklist), plus `Esai.txt` dan `Ringkasan paket.txt`. Simpan PDF tetap ada; salin per bagian tetap ada.
- [Feedback Farhan] "Daftar lagi ke beasiswa lain" di Paket Daftar terlipat dulu.
- [Audit info salah] Semua pembaca flag `requires_*` (Paket Daftar, Game Kuis Beasiswa, Mentor AI, Rumah Data, checklist berkas khusus, Toko) kini memakai tahapan tertulis yang sama (`selectionNeeds()`). Game hanya membuat soal tahapan untuk beasiswa "Sudah dipelajari", jadi tidak ada lagi "mitos" yang diajarkan dari data tebakan.

## V2.10.0 (2026-12-08)
- [Feedback Farhan] Info berkas dan tahapan dari AI sekarang **ketat**: hanya yang tertulis di sumber resmi (kutipan dicek server) yang tampil. Kasus pemicu: tahapan BU menyuruh unggah SKTM/KIP dan menulis IPK 3.25 tanpa sumber.
  - Berkas/tahapan tanpa kutipan sumber dibuang (bukan lagi "lazim diminta"); kalimat di keterangan/kebutuhan tahap yang menyebut berkas atau angka yang tidak ada di sumber dihapus otomatis; SKTM, IPK, usia, jurusan, kampus, provinsi, dan tanggal hanya diisi bila ada kutipannya.
  - Agent cadangan (tahapan dari pengetahuan umum) dimatikan, bisa dinyalakan lewat `AI_SCHOLARSHIP_ANALYSIS_FALLBACK`.
  - **Verifikasi bertahap:** admin menandai tiap berkas "Sudah dicek tim" dan tiap tahapan "Sudah dicek tim" (melihat kutipan sumber). Berkas terverifikasi tidak pernah diubah AI; satu tahapan terverifikasi mengunci semua tahapan beasiswa itu dari AI. Mentee melihat tanda "Dicek tim".
  - Data lama dibersihkan sekali saat deploy (`scholarships:strict-cleanup`, lewat migration) lalu diriset ulang ketat pada riset malam berikutnya.
  - Goal/Value: data terverifikasi tim = moat; info salah merusak kepercayaan.
  - Lolos tes ChatGPT? Ya: AI biasa menebak berkas; Skular hanya menampilkan yang ada kutipan sumbernya dan yang dicek tim.
  - Ukur dengan: jumlah aduan info beasiswa per minggu, % berkas/tahapan "Dicek tim", kartu Kesehatan data.
  - Catatan biaya: riset ulang malam memakai kuota OpenRouter untuk setiap beasiswa yang dibersihkan.
- [Feedback Farhan] Analisa bottleneck info salah (TPA dan CV di BU, Esai di KIP-K), tiga lubang ditutup:
  1. **Flag tahapan default "ya"**: beasiswa yang tahapannya belum tertulis otomatis dapat Esai, Skor Bahasa, Wawancara. Sekarang flag hanya dipakai untuk beasiswa "Sudah dipelajari"; selain itu tahapan hanya dari yang tertulis bersumber. AI tidak lagi mengisi flag; tag syarat AI hanya disimpan bila istilahnya ada di sumber.
  2. **Kutipan longgar**: dulu kutipan dianggap ketemu bila 75% katanya ada di mana saja di halaman (kutipan karangan lolos). Sekarang kutipan harus persis (tanpa tanda baca), kutipan tahap harus menyebut jenis tahap itu (tes/esai/wawancara), dan nama tes seleksi di judul (TPA, psikotes, LGD, dll.) harus tertulis di sumber.
  3. **Prompt memancing**: contoh "TPA, TBS" di instruksi AI dihapus.
  - Data lama yang lolos lewat kutipan longgar ikut dibersihkan (migration `2026_12_19_130000`).

## V2.9.0 (2026-12-08)
- [Insting Farhan] Langkah di Daftar mengikuti **urutan asli seleksi**: berkas, esai, dan skor bahasa disiapkan sebelum kirim; **wawancara, tes seleksi (TPA/psikotes), dan LGD tampil setelah "Kirim Pendaftaranmu"** di bawah pembatas "Setelah kamu kirim", lalu ditutup **Catat Hasil Seleksi**. AI riset menandai tiap tahap sebelum/sesudah kirim (`after_submit`), tim bisa mengoreksi di admin ("Terjadi kapan?").
  - Goal/Value: tepat ("SISTEM KITA HARUS JELI BANGET"): mentee tidak lagi disuruh latihan wawancara sebelum berkasnya terkirim.
  - Lolos tes ChatGPT? Ya: urutan dibaca dari booklet/panduan resmi tiap beasiswa, disimpan, dan dipakai semua mentee.
  - Ukur dengan: jumlah *Bingung* di langkah Wawancara/Tahap Lainnya, laporan "urutan salah" di *Tanya / lapor*.
- [Insting Farhan] **Riset beasiswa mendalam sekali per beasiswa**: riset malam tidak lagi mengulang beasiswa yang sama tiap malam. Tiap beasiswa diriset sekali secara maksimal (lebih banyak halaman, **booklet/panduan PDF resmi dibaca**, waktu AI lebih panjang), maksimal 2 percobaan bila gagal; `--all` untuk riset ulang sengaja.
  - Goal/Value: data lebih lengkap dengan biaya AI lebih kecil per bulan (sekali per beasiswa, bukan tiap malam).
  - Biaya: ±1x panggilan AI besar per beasiswa (booklet menambah ±3 ribu token). Server butuh `pdftotext` (paket `poppler-utils`); tanpa itu booklet dilewati, riset tetap jalan.
  - Ukur dengan: kartu Kesehatan data (kelengkapan syarat & tahapan), saldo OpenRouter per minggu.
- [Insting Farhan] **Setiap data hasil AI punya sumber**: tiap tahap seleksi dan tiap syarat (IPK, usia, jurusan, kampus, provinsi, tanggal) menyimpan tautan + kutipan sumbernya. Info beasiswa menampilkan "Sumber syarat ini" (lipatan) dan "Sumber: situs" di tiap tahapan; yang tidak ketemu di sumber ditulis "Info umum, cek ulang di situs resmi".
  - Goal/Value: kepercayaan: kalau datanya salah, jelas bersandar ke sumber mana, dan mentee bisa cek sendiri.
- [Insting Farhan] **Dua tampilan Daftar dengan saklar di atas**: **Jalan** (default, gaya Duolingo: node zigzag, awan "Setelah kamu kirim", tap node membuka lembar langkah) dan **Simpel** (dropdown bernomor V2.8.0). Isi tiap langkah sama dan terintegrasi (centang berkas, kirim, catat hasil langsung di lembarnya). Pilihan disimpan per mentee (`users.daftar_view`, jumlah ganti `daftar_view_switches`) dan setiap kunjungan Daftar mencatat tampilannya (`page_views.variant`) untuk melihat mana yang lebih diminati.
  - Ukur dengan: porsi mentee per tampilan, completion rate langkah per tampilan (tabel `page_views.variant` + funnel).
- [Insting Farhan] "Hasilnya" dan contoh hasil tiap langkah tidak lagi tampil terbuka: digabung ke lipatan **"Kenapa langkah ini penting?"** (minimize by default).
- [Insting Farhan] **Centang berkas memberi pilihan**: "Sudah kusimpan sendiri" atau **"Taruh di Skular"** (unggah langsung ke Setoran Berkas dari lembar berkas, atau pakai berkas yang sudah pernah disimpan, supaya daftar beasiswa berikutnya tinggal pakai). Taruh di Skular = Pro (non-Pro melihat ajakan Pro). Pilihannya tercatat (`checklist_items.kept_in`).
  - Goal/Value: banyak beasiswa lebih cepat (berkas dipakai ulang) + alasan nyata upgrade Pro.
  - Ukur dengan: rasio "sendiri" vs "skular", klik "Lihat Pro" dari lembar berkas, unggahan Setoran Berkas per minggu.

## V2.8.0 (2026-12-08)
- [Insting Farhan] Beasiswa jadi 2 halaman inti: **Info beasiswa** (halaman detail, landing page tiap beasiswa: info umum, syarat, tahapan, berkas yang ditemukan AI, video materi) dan **Langkah** (menu Daftar). Daftar tidak lagi berupa jalan Duolingo + pop-up, tapi daftar dropdown bernomor: Cek Kecocokanmu, lalu tahapan seleksi dimulai dari seleksi administrasi (centang berkas langsung di dropdown), esai/tes/wawancara sesuai urutan asli, Paket Daftar, dan Kirim & catat hasil (juga langsung di dropdown). `/jalur/{id}` dan `/jalur/{id}/berkas` hanya mengalihkan ke dropdown-nya; centang berkas di halaman detail dipindah ke Daftar.
  - Goal/Value: mudah dipakai, "simpel aja but sure": dari 3 kali pindah halaman (jalur → berkas → detail#checklist) jadi 0 untuk syarat, berkas, tahap lain, dan kirim. Hanya esai, tes, wawancara, dan Paket Daftar yang punya halaman sendiri karena butuh sistem sendiri.
  - Lolos tes ChatGPT? Ya: urutan langkah mengikuti tahapan seleksi asli tiap beasiswa (riset AI + tim), checklist berkas tersimpan dan dipakai ulang lintas beasiswa, dan hasil tiap tahap tercatat.
  - Perubahan akses: daftar berkas + centang kini gratis untuk semua (sesuai aturan 17, dulu Gratis mencentang lewat detail beasiswa); contoh & format tiap berkas dan Setoran Berkas tetap Pro.
  - Ukur dengan: funnel "mulai siapkan berkas" dan "kirim" di Dasbor CEO, jumlah *Bingung* per langkah, pemakaian *Tanya / lapor* dari Daftar.

## V2.7.0 (2026-12-08)
- [Feedback user] Profiling punya langkah baru **Kampus & jurusan** (jenis kampus PTN/PTS/luar negeri, nama kampus, rumpun jurusan, jurusan, provinsi domisili); mentee lama diminta sekali lewat kartu kecil di Rekomendasi, rumpun ditebak dari bidang minatnya.
  - Goal/Value: tepat (aduan: rekomendasi tidak cocok karena beasiswa khusus PTN / STEM / jurusan tertentu)
  - Lolos tes ChatGPT? Ya: AI biasa tidak tahu kampus/jurusan mentee dan tidak menyaring puluhan beasiswa sekaligus dengan data yang dicek tim.
  - Ukur dengan: rating "Seberapa cocok" (match_feedbacks) naik dari ~60%, completion profiling tidak turun.
- [Feedback user] Pencocokan: rumpun jurusan, jenis kampus (hanya untuk beasiswa di jenjang yang sedang dijalani), dan provinsi yang tidak sesuai = **Kurang Cocok** dengan alasannya; kampus yang tidak ada di daftar kampus mitra = "cek lagi"; beasiswa yang syaratnya belum pernah dicek **tidak pernah "Sangat Cocok"** (dulu data kosong dihitung 100).
  - Goal/Value: tepat
  - Ukur dengan: rating kecocokan 1-2 per minggu turun
- [Insting Farhan] AI riset beasiswa sekarang juga mengisi syarat kelayakan (IPK, usia, SKTM, rumpun jurusan, PTN/PTS, kampus tertentu, provinsi) dan jadwal (buka, tutup, bulan biasa buka); data yang ditandai "Sudah dicek tim" tidak pernah diubah AI. `scholarships:research` meriset 25 beasiswa yang belum dicek tiap malam 02:40 WIB, tanpa menunggu mentee membuka detail.
  - Goal/Value: moat data (database beasiswa terisi lengkap), kalender beasiswa terisi otomatis
  - Ukur dengan: kartu **Kesehatan data beasiswa** di admin Beasiswa (target "Lengkap untuk pencocokan" >= 80%)
- [Teknis Rafi] Admin Beasiswa: kartu Kesehatan data, kolom Kelengkapan data (yang kurang), filter "Syarat kelayakan belum dicek" / "dari AI, belum dicek tim", aksi massal "Riset ulang dengan AI (maks 3)". Tombol Kalender di halaman Beasiswa kini berteks. Kebijakan Privasi 1.9 (data kampus, jurusan, provinsi).

## V2.6.0 (2026-12-08)

- [Insting Farhan] **AI Agent perbaikan malam (fondasi).** Laporan yang sudah terbukti (error tercatat atau banyak mentee) masuk antrean khusus yang bisa dibaca AI Agent setiap malam (tanpa data pribadi). Agent memperbaiki di `staging`, lalu menulis catatan "cara cek" di tiket. Tim cukup membuka staging, mengecek, lalu *Tandai selesai* (pelapor otomatis dapat Diamond). Agent tidak bisa menutup tiket, tidak bisa push ke `main`, dan tidak menyentuh pembayaran, legal, atau model AI (langsung *Butuh tim*).
  - Goal/Value: bug yang dilaporkan mentee beres lebih cepat tanpa menunggu developer, tim tetap memegang keputusan akhir.
  - Ukur dengan: waktu dari laporan sampai *Sudah beres*, jumlah tiket *Diperbaiki di staging* per minggu, % yang lolos cek manusia.
  - Biaya: satu sesi Claude Code per malam (maks 3 tiket). Cek pemakaian setelah minggu pertama.
  - Aktif setelah: token `SUPPORT_AGENT_TOKEN` diisi di server dan jadwal malam dibuat (lihat `docs/agent-perbaikan-malam.md`).

## V2.5.0 (2026-12-08)

- [Insting Farhan] **Laporan dicek otomatis dan dibalas.** Setiap Tanya / lapor langsung dicek sistem: error yang tercatat di browser = *Terbukti*, mentee lain melapor (atau menekan *Bingung*) di langkah yang sama = *Banyak mentee*, *Info beasiswa salah* diteruskan ke AI riset beasiswa untuk dicek ulang dari situs resminya. AI lalu memilah jenis, prioritas, dan ringkasan untuk tim, dan menulis jawaban pertama untuk mentee hanya dari panduan Skular.
  - Goal/Value: mentee merasa didengar (ada balasan, bukan kotak sunyi), tim langsung tahu mana yang benar-benar rusak, dan data siap dipakai AI Agent perbaikan (T3).
  - Lolos tes ChatGPT? Ya: laporan terikat ke halaman, langkah, dan error teknis di akun mentee, lalu digabung dengan laporan mentee lain.
  - Ukur dengan: % laporan berbalasan < 1 jam, % laporan *Terbukti*/*Banyak mentee*, jumlah chat manual ke WA Farhan.
- [Insting Farhan] **Laporanmu**: mentee melihat status (Diterima, Lagi dicek, Sudah beres) dan balasan tim atau Mentor AI di tombol Tanya / lapor; titik merah muncul saat ada balasan baru. Admin membalas lewat *Balas mentee* di Tiket bantuan, dan balasan tim selalu menggantikan jawaban AI.
  - Biaya: maksimal 1 panggilan AI per laporan (+ maks 2 ulang bila gagal), dan tiap mentee maksimal 5 laporan per hari. Cek biaya AI bila laporan per hari naik tajam.
- Kebijakan Privasi 1.8: Tanya / lapor (cek otomatis, pemilahan + jawaban AI dari teks yang disamarkan, "Langkah ini jelas?"). Semua mentee setuju ulang sekali.

## V2.4.0 (2026-12-08)

- [Insting Farhan] Tombol *Laporkan* jadi **Tanya / lapor** (ikon gelembung chat): pilihan "Aku bingung", "Ada error", "Info beasiswa salah", "Saran / lainnya". Pesan selalu tersimpan dulu sebagai tiket, baru setelah itu mentee bisa *Lanjut chat di WhatsApp* dengan nomor laporan di pesannya.
  - Goal/Value: semua masukan masuk sistem (bukan tercecer di WA Farhan), jadi bisa dicek dan diperbaiki otomatis di tahap berikutnya.
  - Ukur dengan: jumlah tiket per minggu vs chat manual ke WA Farhan.
- [Insting Farhan] Setiap lembar langkah di Daftar punya **"Langkah ini jelas? Jelas / Bingung"** (satu ketukan, jawaban terakhir per langkah per beasiswa). *Bingung* langsung membuka Tanya / lapor dengan nama langkah dan beasiswa sudah terisi.
  - Goal/Value: North Star (completion rate langkah): langkah yang paling membingungkan terlihat, lalu copy-nya direvisi duluan.
  - Lolos tes ChatGPT? Ya: masukan terikat ke langkah dan beasiswa tertentu milik mentee, jadi perbaikan tepat sasaran.
  - Ukur dengan: daftar "Langkah membingungkan" di Keluhan & kebutuhan dashboard tim (merah bila 3 mentee atau lebih bingung dalam 14 hari).

## V2.3.2 (2026-12-08)

- [Bug] Lulusan S1 yang ingin lanjut S2 kini melihat beasiswa S2: pencocokan memakai jenjang saat ini **dan** jenjang tujuan. Rekomendasi diurutkan dari yang paling cocok, dan filter profil yang kosong menawarkan "Lihat semua beasiswa".
  - Goal/Value: "tepat" (fondasi pencocokan) dan North Star (tidak ada jalan buntu di Beasiswa).
  - Lolos tes ChatGPT? Ya: dicocokkan otomatis terhadap profil tersimpan di semua beasiswa sekaligus.
  - Ukur dengan: jumlah beasiswa dipilih per mentee baru dan rasio "pilih beasiswa" di funnel.
- [Bug] Perbaikan alur dari QA otomatis: tanggal tetap berbahasa Indonesia setelah klik, lembar Cek Kecocokan/Berkas tidak lagi berlabel "Tahapan seleksi", alasan kecocokan memakai "kamu", tombol Beli Diamond tidak tertutup bar bayar Pro di HP, judul profiling fokus untuk mentee baru, tombol landing "Lanjut persiapan", dan target ketuk kecil diperbesar.
  - Goal/Value: mudah dipakai (HP dulu) dan uang (Diamond bisa dibeli di HP).
  - Ukur dengan: laporan crawler `tests/Qa/crawl.mjs` (0 error, 0 tumpang tindih) dan pembelian Diamond dari HP.
- [Perilaku user] Tur panduan tidak lagi menutupi layar saat mentee baru mengisi profil atau saat Daftar masih kosong: tur Daftar baru muncul setelah beasiswa pertama dipilih, dan tur Beasiswa tidak lagi menjelaskan tombol yang tidak ada.
  - Goal/Value: mudah dipakai (lebih sedikit lapisan melayang di langkah pertama).
  - Ukur dengan: rasio profiling selesai dan "pilih beasiswa" di funnel mentee baru.
- [Insting Farhan] Kurikulum modul lama diarsipkan: tautan lama ke modul dan layar akses gratis kini membuka Daftar. Jawaban lama tetap tersimpan (CV tetap memakainya).
  - Goal/Value: layar inti lebih sepi, satu jalur utama.
  - Ukur dengan: kunjungan `/modules/*` di Perilaku Pengguna turun ke 0 tanpa tiket Bantuan baru.

## V2.3.1 (2026-12-08)

- [Insting Farhan] "Isi sekali, kepakai di semua beasiswa" sekarang benar untuk esai dan skor: blok esai yang sudah ditulis di beasiswa lain bisa dipakai lewat *Pakai dari:* lalu disesuaikan, dan skor tes terisi dari beasiswa lain. Saat Toko mati, Esai dan Checklist Berkas terbuka untuk semua.
  - Goal/Value: "banyak" dan North Star (tidak ada jalan buntu).
  - Lolos tes ChatGPT? Ya: esai dan skor tersimpan per beasiswa dan dipakai ulang; AI biasa tidak menyimpannya.
  - Ukur dengan: klik *Pakai dari:* dan jumlah beasiswa per mentee dengan esai > 0.

## V2.3.0 (2026-12-07)

- [Insting Farhan] Daftar sekarang memegang **semua beasiswa pilihan**: kolom samping meringkas progres, langkah berikutnya, dan tenggat tiap beasiswa, dan kartu atas punya tombol **Langkah hari ini** yang langsung membuka langkah yang perlu dikerjakan.
  - Goal/Value: "banyak" (daftar beberapa beasiswa tanpa hilang arah) dan "cepat" (satu ketukan ke pekerjaan hari ini).
  - Lolos tes ChatGPT? Ya: status tiap tahap dan tenggat semua beasiswamu tersimpan dan dihitung dari data yang kamu isi; AI biasa tidak tahu sudah sampai mana kamu.
  - Ukur dengan: rasio klik *Langkah hari ini* per kunjungan Daftar dan jumlah beasiswa per mentee yang progresnya > 0.
- [Insting Farhan] Tahapan seleksi yang tidak punya alat khusus (LGD, psikotes, tes kesehatan, dll.) tampil sebagai **Siapkan Tahap Lainnya**: hanya info, tidak pernah menahan *Langkah hari ini*. Tiket hasil di halaman pendaftaran memakai **nama tahapan asli** beasiswa itu, dan hasil Lolos akhir tidak bisa tertimpa laporan tahap baru.
  - Goal/Value: "cepat" (mengikuti tahapan asli) dan data hasil tahap yang akurat (moat data outcome).
  - Lolos tes ChatGPT? Ya: tahapan per beasiswa dari data yang dicek tim, dan hasil tiap tahap tercatat untuk dipakai mentee berikutnya.
  - Ukur dengan: jumlah hasil tahap yang dicatat per minggu.
- [Insting Farhan] **Rumah Data** (`/data-saya`, Pengaturan + kartu di Daftar): Profil Diri, cerita, CV, berkas, dan skor tes di satu tempat, dengan label Siap / Sebagian / Belum diisi dan "Dipakai di N beasiswamu". Ada tur singkatnya.
  - Goal/Value: "banyak" (isi sekali, kepakai di semua beasiswa) dan data mentee terasa sebagai aset.
  - Lolos tes ChatGPT? Ya: AI biasa tidak menyimpan berkas, skor, dan ceritamu lalu memakainya ulang di beasiswa lain.
  - Ukur dengan: kunjungan `/data-saya` per mentee aktif dan rasio item berlabel Siap.
- [Feedback user] **Latihan Wawancara selalu terbuka**: menulis jawaban sendiri tidak lagi menunggu langkah cerita (hanya bantuan AI per pertanyaan yang punya syarat, dengan tombol solusinya). Tombol "Datamu salah?" di Cek Kecocokanmu membawa ke Profil Diri, dan hasil Kurang Cocok mendahulukan "Carikan yang lebih cocok".
  - Goal/Value: cerita tidak pernah mengunci jalan (keputusan Langkah v2).
  - Ukur dengan: rasio mentee yang membuka Latihan Wawancara tanpa menyelesaikan cerita.
- [Insting Farhan] **Mentor AI di Daftar** membaca jalan beasiswa yang sedang tampil (langkah selesai/sekarang/terbuka) tanpa nama, email, atau HP, dan menjelaskan alur v2.
  - Goal/Value: bantuan AI yang tahu posisimu, bukan saran umum.
  - Lolos tes ChatGPT? Ya: AI biasa tidak melihat progres langkahmu per beasiswa.
  - Ukur dengan: masukan "membantu" di Live Mentor dari halaman Daftar.
- [Insting Farhan] Dasbor CEO: funnel Ringkasan sekarang **North Star Langkah v2**: daftar -> profiling -> pilih beasiswa -> Cek kecocokan -> mulai siapkan berkas -> Ambil Paket Daftar -> kirim -> bayar. Langkah cerita tidak lagi diukur di sini.
  - Goal/Value: tim melihat titik macet jalur utama, bukan langkah lama.
  - Ukur dengan: titik macet terbesar di funnel tiap minggu.
- [QC agent] Perbaikan dari QC 3 putaran: "Bukti prestasi" (dari cerita) tidak lagi menahan progres Berkas di 100%; status CV di Rumah Data bisa Siap; tur Try Out tidak menjanjikan hasil gratis; Kebijakan Privasi 1.7 (batas beasiswa per paket, cek kecocokan, hasil tiap tahap) sehingga semua mentee menyetujui ulang sekali; dokumen (README, arsitektur, routes, blueprint, AGENTS) diselaraskan dengan Langkah v2.
  - Goal/Value: nol janji yang salah, data mentee aman (aturan 9).

## V2.2.0 (2026-12-07)

- [Insting Farhan] Langkah v2 tahap 2: Langkah 1 "Baca Syaratnya" jadi **Cek Kecocokanmu**. Lembarnya di Daftar langsung menunjukkan cocok atau belum (label, maksimal 3 syarat yang kurang + tombol solusi) dan benefit beasiswa dalam satu baris; selesai dengan satu ketukan "Sip, lanjut siapin berkas" tanpa pindah halaman. Menekan *Cek kecocokan* di detail beasiswa juga menyelesaikan langkah ini.
  - Goal/Value: "lebih tepat" (syarat + benefit cocok dulu sebelum capek nyiapin) dan lebih sedikit pindah halaman.
  - Lolos tes ChatGPT? Ya: dicocokkan otomatis dari Profil Diri yang tersimpan ke data beasiswa yang dicek tim, untuk setiap beasiswa pilihan sekaligus; AI biasa harus ditanya ulang satu per satu dan tidak tahu profilmu.
  - Ukur dengan: rasio mentee yang menyelesaikan Langkah 1 dalam 1 hari setelah memilih beasiswa, dan rasio klik "Carikan yang lebih cocok" pada hasil Kurang Cocok.

## V2.1.0 (2026-12-07)

- [Insting Farhan] [Feedback user] Langkah v2 tahap 1: jalan di Daftar sekarang hanya tahapan beasiswa itu (syarat, berkas, lalu esai/tes/wawancara sesuai urutan aslinya bila sudah tertulis, Paket Daftar, kirim). Langkah cerita tidak lagi di depan dan tidak mengunci esai/wawancara; muncul sebagai pintasan kecil "Butuh bahan cerita?" di lembar Esai dan Wawancara. Semua langkah langsung bisa dibuka.
  - Goal/Value: jalur utama (daftar banyak beasiswa, lebih cepat, lebih tepat); menjawab kebingungan mentee "kenapa daftar beasiswa harus cerita dulu".
  - Lolos tes ChatGPT? Ya, dengan syarat: urutan tahapan per beasiswa dari data yang dicek tim (Aqilah), progres berkas/esai/skor tersimpan dan dipakai ulang lintas beasiswa. AI biasa hanya menyebut tahapan umum.
  - Ukur dengan: completion rate langkah per beasiswa (North Star), rasio mentee yang membuka Esai/Berkas di 7 hari pertama, dan tiket "bingung" soal cerita.

## V2.0.2 (2026-12-07)

- [Insting Farhan] Masuk dan daftar sekarang Google dulu: tombol Google besar di atas, form email tersembunyi di balik "Masuk pakai email" / "Daftar pakai email" (akun email lama tetap bisa masuk).
  - Goal/Value: daftar secepat mungkin; akun Google langsung terverifikasi, tidak macet di email verifikasi.
  - Ukur dengan: persentase pendaftar baru lewat Google dan rasio daftar -> profiling.

## V2.0.1 (2026-12-07)

- [Bug] Halaman masuk, daftar, lupa password, atur ulang password, dan verifikasi dua langkah sekarang berbahasa Indonesia (sebelumnya "Log in", "Sign up", "Forgot your password?").
  - Goal/Value: mudah dipakai semua kalangan; pintu pertama tidak boleh membingungkan.
  - Ukur dengan: rasio daftar akun -> verifikasi email -> profiling di funnel.
- [Teknis Rafi] Jalur QA otomatis untuk staging: token `BOT_QA_TOKEN` + crawler `tests/Qa/crawl.mjs` yang memeriksa semua halaman mentee di HP dan desktop (tumpang tindih, melebar, terpotong, error, lambat).
  - Goal/Value: nol bug + responsif; setiap rilis bisa dicek dalam hitungan menit.
  - Ukur dengan: jumlah temuan di `qa-report/report.md` turun tiap rilis.

## V2.0.0 (2026-12-07)

- [Insting Farhan] Titik awal Skular V2: dokumentasi konteks bersama (`docs/konteks-skular.md`) dan log update ini.
  - Goal/Value: semua keputusan dan fitur terdokumentasi, sesi kerja berikutnya tidak kehilangan konteks.
  - Ukur dengan: setiap rilis berikutnya punya entri di file ini.
- Ringkasan isi V2 yang sudah ada di kode per tanggal ini (detail di `AGENTS.md`): profiling 8 langkah + semester,
  halaman Beasiswa satu halaman (Pilihanku, Rekomendasi, semua), Daftar gaya jalan per beasiswa, Kenali Diri
  (STAR+L, jagoan, SWOT/Ikigai, Arah, Kontribusi, Wawancara), Jalur (berkas, esai, tes, Paket Daftar, catat hasil),
  riset beasiswa oleh AI, Live Mentor AI, Try Out, Tes IQ, Game + Arena, Toko (Pro, Diamond, voucher, Lucky Draw),
  Pengaturan Situs dengan persetujuan ganda, tracking perilaku pihak pertama + sinkron dashboard.skularship.com.
