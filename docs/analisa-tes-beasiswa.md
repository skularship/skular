# Analisa latihan yang dibutuhkan beasiswa (versi 2026-12-06)

Tujuan: memetakan semua tes yang diminta beasiswa populer mentee Skular, apa yang diuji, seberapa sering dipakai, dan
urutan membangun Try Out di Skular. Angka biaya, skor minimum, dan format **wajib dicek ulang di situs resmi** sebelum
dipakai di materi atau iklan; format tes berubah cukup sering (contoh: TOEFL iBT berubah besar Januari 2026).

## 1. Ringkasan cepat (prioritas Skular)

| Prioritas | Tes | Dipakai untuk | Status di Skular |
|---|---|---|---|
| 1 | IELTS Academic | LPDP luar negeri, Australia Awards, Chevening (syarat kampus), GKS, Erasmus, hampir semua kampus UK/AU/EU | Try Out penuh (engine + 1 set lengkap) |
| 1 | TOEFL iBT (format 2026) | LPDP, Fulbright, kampus AS/EU, GKS | Try Out penuh (1 set, format baru) |
| 1 | SAT (digital) | Beasiswa S1 luar negeri (AS, beberapa Asia: NUS/NTU/HKU, KAUST Gifted), IISMA tidak | Try Out penuh (1 set, versi linear) |
| 2 | TOEFL ITP | LPDP dalam negeri, BPI, beasiswa kampus dalam negeri, seleksi internal kampus | Try Out penuh (1 set, 140 soal, 310-677) |
| 2 | Tes Bakat Skolastik / TPA (gaya LPDP, Bappenas) | Seleksi LPDP, beasiswa Bappenas/ kementerian | Try Out penuh (1 set, 90 soal, skor latihan 0-300) |
| 3 | Duolingo English Test | Kampus AS/UK tertentu, beberapa beasiswa kampus | Cukup materi + contoh soal |
| 3 | GRE General | S2/S3 AS (Fulbright kadang minta), beberapa program Eropa | Nanti (Verbal + Quant pilihan ganda bisa pakai engine) |
| 3 | GMAT Focus | MBA (LPDP MBA, Chevening MBA lewat kampus) | Nanti |
| 4 | TOEIC L&R | Kerja/korporat, sedikit beasiswa | Tidak prioritas |
| 4 | PTE Academic | Alternatif IELTS (Australia Awards menerima) | Materi saja |
| 4 | JLPT / TOPIK / HSK / TestDaF / DELF | MEXT, GKS (nilai plus), CSC, DAAD, Campus France | Materi + kosakata, bukan Try Out penuh |

Kenapa urutan ini: tiga tes prioritas 1 menutup mayoritas beasiswa luar negeri mentee Skular; prioritas 2 menutup
seleksi dalam negeri dan LPDP yang volumenya paling besar, dan bentuknya 100% pilihan ganda sehingga biaya AI-nya nol.

## 2. Detail per tes

### IELTS Academic
- **Bagian:** Listening 30 menit (40 soal, 4 part), Reading 60 menit (40 soal, 3 teks panjang), Writing 60 menit
  (Task 1 grafik/diagram min. 150 kata, Task 2 esai min. 250 kata, Task 2 bobot 2x), Speaking 11-14 menit (Part 1
  tanya jawab, Part 2 bicara 1-2 menit dari kartu, Part 3 diskusi).
- **Skor:** band 0-9 per bagian, overall = rata-rata dibulatkan ke 0,5 terdekat.
- **Tipe soal L/R:** form/note/table completion, multiple choice, matching, map/plan labelling, True/False/Not Given,
  Yes/No/Not Given, matching headings, summary completion.
- **Yang paling sulit buat mentee Indonesia:** Writing Task 2 (struktur argumen), Speaking Part 2-3 (kelancaran),
  Reading T/F/NG.
- **Di Skular:** engine adaptif per blok + AI Writing/Speaking (rule 13), 1 set lengkap `database/data/tryout/ielts-set1.json`.

### TOEFL iBT (format baru sejak 21 Januari 2026)
- **Durasi** sekitar 1,5 jam. Reading dan Listening **adaptif multistage**.
- **Reading:** Complete the Words (lengkapi huruf yang hilang dalam paragraf akademik), Read in Daily Life (email,
  pengumuman, menu), Read an Academic Passage (teks pendek + pilihan ganda).
- **Listening:** Listen and Choose a Response, Listen to a Conversation, Listen to an Announcement, Listen to an
  Academic Talk.
- **Writing:** Build a Sentence (susun kata jadi kalimat), Write an Email (sekitar 7 menit), Write for an Academic
  Discussion (sekitar 10 menit, min. 100 kata).
- **Speaking:** Listen and Repeat (ulangi kalimat), Take an Interview (4 pertanyaan wawancara, sekitar 45 detik).
- **Skor:** skala band **1-6** per bagian (kelipatan 0,5), overall rata-rata dibulatkan ke 0,5; selama masa transisi
  ETS juga menampilkan perkiraan skala lama 0-120.
- **Di Skular:** 1 set lengkap `database/data/tryout/toefl-set1.json`. Penyesuaian engine: Listen and Repeat tampil
  sebagai kalimat tertulis yang diucapkan ulang (engine Speaking belum memutar audio), Build a Sentence sebagai
  pilihan ganda urutan kata. AI menilai Writing/Speaking dengan kriteria umum lalu dikonversi ke skala 1-6
  (`ToeflScoringStrategy`).

### SAT (digital, Bluebook)
- **Bagian:** Reading and Writing (2 modul x 27 soal, 32 menit per modul), Math (2 modul x 22 soal, 35 menit per
  modul). Total 98 soal, 2 jam 14 menit. Kalkulator Desmos boleh di seluruh Math.
- **Adaptif per modul:** modul 2 lebih mudah/sulit sesuai hasil modul 1.
- **Skor:** 200-800 per bagian, total 400-1600 (kelipatan 10).
- **Tipe soal RW:** teks pendek 25-150 kata + 1 soal (kosakata dalam konteks, struktur teks, cross-text, gagasan
  utama, bukti tekstual/kuantitatif, inferensi, Standard English Conventions, transisi, rhetorical synthesis).
- **Tipe soal Math:** Algebra, Advanced Math, Problem-Solving & Data Analysis, Geometry & Trigonometry; sekitar 75%
  pilihan ganda, 25% isian (student-produced response).
- **Di Skular:** 1 set lengkap `database/data/tryout/sat-set1.json`, **versi linear** (modul 2 tidak berubah
  tingkat), skor 200-800 dari tabel estimasi di `config/tryout.php` (`SatScoringStrategy`).

### TOEFL ITP
- Kertas/online institusional. Listening 50 soal (35 menit), Structure & Written Expression 40 soal (25 menit),
  Reading 50 soal (55 menit). Skor 310-677. Semua pilihan ganda.
- Dipakai banyak beasiswa dalam negeri (LPDP dalam negeri, BPI, kampus). Cocok dibuat berikutnya: engine sudah
  bisa, cukup tambah jenis ujian + tabel konversi.

### Tes Bakat Skolastik / TPA (gaya seleksi LPDP, Bappenas)
- Umumnya verbal (sinonim, antonim, analogi, bacaan), kuantitatif (deret, aritmetika, soal cerita), penalaran
  (logika, figural). Format dan bobot berubah per tahun: cek panduan seleksi terbaru.
- Nilai bisnis tinggi untuk Skular karena LPDP adalah beasiswa terbesar mentee. Bisa memakai engine Tes IQ/Try Out
  tanpa AI.

### Duolingo English Test (DET)
- Online, sekitar 1 jam, adaptif, skor 10-160. Tipe soal: read and complete, read and select, listen and type,
  write about the photo, speak about the photo, interactive reading/listening, writing sample.
- Banyak tipe soal butuh rekam/tulis cepat; cukup materi + contoh soal dulu.

### GRE General (versi pendek sejak September 2023)
- Sekitar 1 jam 58 menit. Analytical Writing 1 tugas (Analyze an Issue, 30 menit, skor 0-6), Verbal 2 section
  (12 + 15 soal), Quant 2 section (12 + 15 soal), masing-masing skor 130-170.

### GMAT Focus Edition
- Quantitative Reasoning (21 soal, 45 menit), Verbal Reasoning (23 soal, 45 menit), Data Insights (20 soal,
  45 menit). Skor total 205-805.

### TOEIC Listening & Reading
- 200 soal, 2 jam, skor 10-990. Lebih untuk dunia kerja; prioritas rendah untuk Skular.

### PTE Academic
- Sekitar 2 jam, komputer + penilaian otomatis, skor 10-90. Diterima Australia Awards dan banyak kampus AU/UK.

### Tes bahasa selain Inggris
- **JLPT** (N5-N1) untuk MEXT/program Jepang, **TOPIK** (I-II) nilai plus GKS, **HSK** untuk CSC/Chinese Government
  Scholarship, **TestDaF/Goethe** untuk DAAD program berbahasa Jerman, **DELF/DALF** untuk Campus France.
  Rekomendasi: modul kosakata + game, bukan Try Out penuh.

## 3. Syarat tes di beasiswa populer (perkiraan, cek ulang)

| Beasiswa | Tes yang biasa diminta |
|---|---|
| LPDP luar negeri | IELTS / TOEFL iBT / PTE (skor minimum per jenjang dan kampus), plus seleksi bakat skolastik |
| LPDP dalam negeri | TOEFL ITP / IELTS / TOEFL iBT, plus seleksi bakat skolastik |
| Australia Awards | IELTS atau PTE (umumnya overall 6.5, tiap bagian min. 6.0) |
| Chevening | Tidak saat mendaftar; skor bahasa mengikuti syarat kampus (umumnya IELTS) |
| Fulbright | TOEFL iBT / IELTS; GRE/GMAT bila kampus memintanya |
| GKS (Korea) | TOPIK (nilai plus) atau TOEFL/IELTS |
| MEXT (Jepang) | Seleksi kedutaan (tertulis/wawancara); JLPT nilai plus |
| Erasmus Mundus | Sesuai konsorsium (umumnya IELTS/TOEFL) |
| S1 luar negeri (AS, NUS/NTU, KAUST) | SAT/ACT + IELTS/TOEFL/DET |

## 4. Rekomendasi pengembangan

1. **Selesai sekarang:** IELTS, TOEFL iBT 2026, SAT; masing-masing 1 set lengkap + pembahasan bahasa Indonesia.
2. **Selesai (biaya AI nol):** TOEFL ITP (`toefl-itp-set1.json`) dan Tes Bakat Skolastik (`tbs-set1.json`). Semua
   pilihan ganda, cocok untuk akun Gratis sebagai pintu masuk.
3. **Konten:** tambah set kedua tiap tes sebelum promosi besar (mentee yang mengulang akan melihat soal yang sama).
4. **Biaya:** Writing/Speaking memakai AI per percobaan. Cek biaya per Try Out (IELTS/TOEFL = 2 panggilan Writing +
   1 Speaking) terhadap harga Pro sebelum membuka akses gratis lebih luas.
5. **Audio Listening** set 1 dibuat dengan suara sintetis (espeak-ng + MBROLA) supaya bisa langsung dipakai; ganti
   dengan rekaman penutur asli sebelum promosi besar agar terasa seperti ujian asli.

## 5. Audit soal Try Out dan tingkat paket (2026-12-11, V2.31.0)

### Temuan audit Set 1 (sekarang = tingkat Medium)

| Ujian | Temuan | Dampak |
|---|---|---|
| Semua | Semua soal bertanda `level` 3; tidak ada konsep tingkat paket | Mentee tidak bisa pemanasan atau naik level |
| IELTS | Teks Reading 340-360 kata (asli 800-900), naskah Listening 330-390 kata, audio sintetis espeak | Lebih mudah dari ujian asli; skor cenderung tinggi |
| IELTS | Kunci pilihan ganda menumpuk (D hanya 2 dari 30, banyak soal 3 opsi) | Tebakan pola bisa menaikkan skor |
| SAT | Linear, satu blok RW 64 menit (asli 2 modul x 32 menit, adaptif), Math modul 1 cukup mudah, tanpa Desmos | Waktu dan tekanan berbeda dari asli |
| TOEFL iBT | Build a Sentence ada di Reading (asli 2026: di Writing), Writing 2 task, Speaking 2 item gabungan | Penyesuaian mesin, sudah dicatat |
| Semua | Pembahasan rata-rata 85-98 karakter, beberapa sangat pendek (mis. IE1-L34, SA1-M01, TB1-Q02) | Pembahasan bisa diperdalam |
| ITP, TBS | ITP teks sekitar 250 kata (sesuai), TBS solid; satu pengecoh janggal ("uang : dompet kosong") | Minor |

### Tingkat paket

| Tingkat | Untuk siapa | Isi | Akses |
|---|---|---|---|
| Easy | Pemanasan | Format asli, teks lebih pendek, jawaban lebih tersurat. Skor biasanya lebih tinggi dari ujian asli (tertulis di keterangan tingkat) | Semua |
| Medium | Setara rata-rata ujian | Set 1 yang lama | Semua |
| Pro | Ngejar skor tinggi | Teks lebih panjang/padat, inferensi, pengecoh dekat, aljabar lanjut | `requires_pro` |
| Max | Paling sulit | Dikunci, tampil "Segera hadir" di semua ujian (aturan Skular: fitur yang akan datang selalu ditampilkan) | `TRYOUT_MAX_OPEN` (default mati) |

Paket baru (builder `build_{ujian}_{easy|pro}.py` lewat `ielts_tiers.py`, `toefl_tiers.py`, `sat_tiers.py`,
`tbs_tiers.py`): IELTS Easy 1/Pro 1, TOEFL iBT Easy 1/Pro 1, SAT Easy 1/Pro 1, Tes Bakat Skolastik Easy 1/Pro 1.
TOEFL ITP Easy/Pro belum dibuat (tampil "Segera hadir"). Struktur dan rumus skor sama dengan Set 1 (skor
proporsional), jadi hasil antar tingkat bisa dibandingkan; equating skor per tingkat belum ada (opsi ke depan).
Kunci matematika dan teka-teki analitis dicek otomatis dengan `assert` di builder, kunci pilihan ganda disebar rata
(`balance()`).

Audio Listening paket baru **tidak** dibuat dengan suara sintetis: naskahnya ada di `docs/listening-audio-brief.md`
untuk dibuat dengan Gemini TTS (Antigravity). Selama audionya belum ada di repo, paket itu tetap draf; sinkron
pertama setelah semua audio masuk otomatis menerbitkannya (`TryoutSetSeeder`).
