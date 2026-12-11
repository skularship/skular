# Konteks Skular (file hidup untuk melanjutkan di chat lain)

**Versi konteks:** 3.1 | **Diperbarui:** 2026-12-11 (V2.33.0: Try Out tingkat Easy/Medium/Pro/Max, 8 paket baru, Max "Segera hadir", audio Listening paket baru lewat Gemini TTS; V2.29.0: kartu Daftar Sedang buka/Belum buka + hitung mundur tanggal daftar, halaman Bank cerita + ekspor Profil Diri ala Skular, papan peringkat dibuka di Orang Paling Have + podium medali, cahaya latar Daftar desktop tanpa garis; V2.28.0: papan peringkat Daftar/Try Out/game + admin, referral kode lucu + komisi Pro 5% + pencairan, kunci Info vs Sistem + checkout Pro pop-up, animasi pecah dipakai ulang, Daftar desktop hidup, profiling roda kipas 8 pertanyaan, ambience 3 mode, login persisten, suara di Live Mentor; V2.26.0: Daftar ramping + awan tahapan, tampilan Kecil seluruh layar, BU tanpa CV + surat rekomendasi, Live Mentor konteks per halaman + pilihan jawaban + knowledge topik, dorongan masukan + widget Suara mentee, pintu Kenali Diri di esai/wawancara, save game per akun, game mulus di HP + event Arena Semua Terbuka; V2.25.0: rating kualitas data beasiswa di admin (kurasi otomatis 4/3/2, 5 hanya Admin Product), tanda (!) laporan sejak rating, rating admin 3+ mengunci dari AI, 1-2 membuka untuk riset ulang; V2.24.0: dasbor admin bisa diklik makin dalam (pop-up per hari + siapa user-nya, tarik rentang, DAU unik tanpa pendaftar hari itu), Jejak mentee per akun, ringkasan 2 kalimat, Perilaku bisa dibuka + jam aktif semua waktu, drill-down Keluhan & kebutuhan sampai bottleneck, Urutkan di HP; V2.23.1: siswa sekolah = semester 1 di pencocokan, alasan di luar jangkauan, tujuan kuliah di kurasi, XP tidak tampil di Daftar; V2.23.0: profiling ulang wajib sekali untuk semua mentee + Profil Diri pilih langkah + skor tes bahasa di profiling, permintaan beasiswa yang tidak ada + admin, pratinjau tahan di kalender/HP, SFX kirim berkas, titik merah perubahan terakhir; V2.22.0: latihan di tiap tahap seleksi + tautan tes resmi, kunci Pro tampil penuh, Toko satu pesan, filter kalender, video kelas per langkah, mode ringan, editor Beasiswa dengan pratinjau; V2.21.0: kelas/tahun lulus, skor bahasa minimal, beasiswa khusus kelompok, semester akhir; V2.20.0: celah profiling + pencocokan + langkah ditutup, label buka tiga, nama langkah Tahap Seleksi; V2.19.0: 50 beasiswa teratas dicek manual + besaran dana + booklet dibaca di halaman + riset AI multi-sumber; V2.17.0: Pro Rp150 rb + Promo Desember, profiling jenjang/rapor/provinsi, duplikat, booklet + langkah seleksi, /admin satu-satunya dashboard) | **Pemilik:** Farhan (CEO + Design System)
**Cara pakai di chat baru:** tempel kalimat ini: *"Baca `docs/konteks-skular.md`, lalu `AGENTS.md`. Lanjutkan dari bagian 10 (scorecard) dan 9 (Status & langkah berikutnya)."*
**Urutan baca cepat:** 2 (objektif) -> 10 (scorecard: sudah/belum per objektif) -> 9 (status + yang menunggu orang) -> 8 (keputusan) -> 3 (logika desain wajib). Bagian 5 = peta alur mentee dan admin saat ini.
**Aturan file ini:** setiap sesi yang mengubah keputusan, temuan, atau status WAJIB memperbarui file ini di commit yang sama (naikkan versi konteks + tanggal). Riwayat rilis fitur ada di `docs/log-update.md`. Bila isi file ini beda dengan kode, kode yang benar (lalu perbaiki file ini).

---

## 1. Siapa kita dan cara kita bicara

- **Skular** (skularship.com, staging: staging.skularship.com): platform persiapan beasiswa Indonesia. Versi sekarang: **Skular V2** (lihat `docs/log-update.md`).
- **Peran di chat ini:** Farhan = CEO + Designer System, Claude = Developer Website. Farhan yang memutuskan, Claude memberi opsi + rekomendasi lalu mengeksekusi.
- **Bahasa:** Indonesia, istilah bisnis/teknis boleh Inggris. **Jangan pakai em-dash.** Jawaban skimmable (label tebal, bullet pendek). Setiap bahas target/harga/growth: ingatkan cek biaya.
- **Tim (draft, adaptif):**

| Orang | Fokus | Kerjaan utama | Yang ia butuh di admin |
|---|---|---|---|
| **Farhan** | Perbaikan dari saran user + Aqilah (auto-iterate), rilis fitur, marketing | Design user flow & UI/UX, iterasi ke staging, design system user-admin | Angka inti, funnel jalur utama, keluhan teratas, uang (+ biaya) |
| **Rafi** | Website tidak lag, server aman, responsif, FE-BE sinkron, database rapi jadi insight | Backend, database, hosting, teknis | Error, kecepatan, AI gagal, status sinkron, antrean |
| **Aqilah** | Benar-tidaknya isi langkah & info beasiswa, administratif, pihak eksternal | QC data dari AI, kerjasama/undangan | Antrean QC beasiswa, aduan info, langkah yang paling bikin bingung |

**Loop kerja konten (Aqilah):** Farhan bangun sistem AI pembuka data -> Aqilah QC data dari AI -> Farhan perbaiki knowledge AI.

---

## 2. Objektif (target perapihan V2)

1. **Easy to use & smooth:** minim pindah halaman, minimalis tapi bisa sampai detail lewat tombol/lipatan/sheet yang mulus. Fitur utama: **Informasi Beasiswa, Langkah, Manajemen Database (data diri & berkas), Bantuan AI, Export Berkas & Submit**.
2. **Nol bug + responsif** HP & desktop: tanpa tumpang tindih, teks rapi, semua tombol responsif.
3. **Sistem iterasi harian otomatis** dari feedback tersurat + perilaku tersirat (selalu dorong user memberi feedback).
4. **Fitur dari insting Farhan** terdokumentasi di log update dengan nomor versi, desainnya selalu mengacu goal & value Skular.
5. **AI sesuai ekspektasi:** AI sistem (riset/analisa) dan AI yang berhadapan dengan user punya knowledge yang dilatih & dievaluasi.
6. **Dashboard per role:** sangat simpel, hanya yang dibutuhkan role itu, tapi informatif. Masalah sekarang: banyak fitur & data tidak relevan.
7. **Value Skular = Economic Moat:** data tentang user + perilaku user -> atensi & retensi -> network effect.

**Prinsip uang:** fokus duit, tapi duit mengikuti kalau kita jadi yang dibutuhkan user.

---

## 3. Logika WAJIB mendesain fitur utama (QC setiap fitur)

1. **Masalah yang user rela bayar.**
2. **Tes "kenapa tidak pakai ChatGPT saja?"** Kalau info/step-by-step bisa didapat dari AI biasa, fitur itu bukan alasan bayar. Fitur utama harus memakai sesuatu yang AI biasa TIDAK punya:
   - **Data milik user yang tersimpan** (cerita, CV, berkas, jawaban) dan dipakai ulang lintas beasiswa.
   - **Status & progres nyata** (apa yang sudah/belum, tenggat, langkah berikutnya).
   - **Data terverifikasi tim** (info beasiswa yang sudah di-QC Aqilah, bukan hasil scrape mentah).
   - **Data hasil (outcome)** dari mentee lain: siapa lolos tahap apa, dengan profil seperti apa.

**Logika WAJIB mendesain Langkah (Farhan 2026-12-07):** objektif = **daftar beasiswa semudah dan secepat mungkin**. Janji = **"Daftar banyak beasiswa dalam satu website, lebih cepat, lebih tepat."**
- **Tepat** = syarat pendaftar & benefit beasiswa **cocok** dengan user. Ini fondasi, bukan cerita.
- **Cepat** = bantu user melewati **tahapan seleksi asli** beasiswa itu satu per satu (administrasi/berkas, tes, esai/motlet, wawancara, tahap lain, kirim, pengumuman). Esai hanya SALAH SATU tahap.
- **Banyak** = data yang sudah diisi sekali (profil, berkas, skor tes, bahan cerita, blok esai) otomatis terpakai di beasiswa berikutnya.
- Langkah Kenali Diri (cerita STAR+L, SWOT/Ikigai, arah) = **alat bantu di dalam tahap esai/wawancara**, tidak pernah gerbang di depan.

**Reverse thinking: cara bikin Skular gagal (hindari):**
1. Langkah dibuat asal dan disamakan untuk semua beasiswa (kesesuaian dengan proses asli < 80%). -> **KPI: kesesuaian langkah per beasiswa >= 80%, diukur QC Aqilah.**
2. AI tidak pernah dilatih, tanpa personalisasi & network effect. -> **AI wajib baca knowledge terverifikasi + data diri user + eval set sebelum rilis.**
3. Desain sesuai selera sendiri, tidak dengar user. -> **Setiap revisi punya sumber (feedback / perilaku / insting) yang dicatat di log update.**

---

## 4. Samakan pikiran (draft jawaban, tunggu konfirmasi Farhan)

### 4.1 Pesan & kesan (dikoreksi Farhan 2026-12-07)
- **Inti Skular:** user **tembus lebih banyak beasiswa dengan lebih gampang**. Bukan "cerita mereka". Langkah cerita (pengalaman, SWOT/Ikigai, arah) hanya alat untuk beasiswa yang meminta **esai atau wawancara**.
- **Pesan (Farhan 2026-12-07):** *"Daftar banyak beasiswa dalam satu website, lebih cepat, lebih tepat."* Skular mencocokkan syarat & benefit dengan dirimu, memandu tiap tahap seleksi asli, dan memakai ulang data yang sudah kamu isi sekali.
- **Kesan yang dicari:** gampang dan jelas ("aku tahu harus ngapain hari ini"), cepat ("data sekali isi, kepakai di mana-mana"), aman ("dataku rapi dan tidak hilang").
- **Bukan:** toko yang ramai, game, ensiklopedia beasiswa, atau kelas menulis cerita.
- **Pelajaran:** banyak user bingung "kenapa mau daftar beasiswa harus ceritain pengalaman dulu?". Penyebab di kode: lihat temuan 13.

### 4.2 Fitur unggulan (lolos tes ChatGPT)
| Fitur | AI biasa bisa? | Kenapa Skular tidak tergantikan |
|---|---|---|
| **Cocok (syarat & benefit)** = fondasi | Bisa menebak, tanpa tahu profilmu | Syarat dicek otomatis terhadap profil tersimpan (jenjang, semester, IPK, usia, dll.) di ratusan beasiswa sekaligus, benefit dibandingkan, data dicek tim |
| **Daftar (jalan per beasiswa = tahapan seleksi asli)** = fitur utama | Bisa kasih checklist umum | Urutan tahap resmi beasiswa itu + jadwal, alat bantu per tahap, progres & tenggat banyak beasiswa dalam satu layar |
| **Bahan esai & wawancara (Kenali Diri, STAR+L, jagoan)** = pendukung | Lupa setelah chat ditutup | Hanya muncul bila beasiswa butuh esai/wawancara; sekali isi, dipakai ulang di semua beasiswa = switching cost |
| **Rumah data (Profil, CV, Setoran Berkas)** | Tidak bisa | Satu kali setor, terpakai di semua jalur + Paket Daftar |
| **Bantuan AI menulis** | Menulis esai generik | Hanya dari fakta yang user simpan, tidak menambah fakta, meter "Kata-katamu", mentee wajib tulis ulang |
| **Paket Daftar + Catat Hasil** | Tidak bisa | Semua bahan satu beasiswa siap salin/PDF, hasil tahap jadi data outcome |
| **Info beasiswa terverifikasi** | Bisa browse, sering salah/basi | Hanya unggul **setelah** QC tim (status Learned) + filter jenjang/semester + sinyal mentee lain |

### 4.3 Flow user keseluruhan: lihat bagian 5.

### 4.4 Menjaga retensi
1. **Ritme alami = tenggat.** Pengingat berbasis kondisi (tenggat dekat tanpa progres), bukan spam.
2. **"Langkah hari ini"** satu tombol jelas di Daftar.
3. **Bank cerita yang terus tumbuh** = biaya pindah naik.
4. **Loop hasil:** catat hasil -> rayakan usaha -> beasiswa berikutnya sudah setengah jadi (carry-over).
5. **Sinyal komunitas (network effect):** "N mentee dengan jurusan mirip lagi menyiapkan ini", "yang lolos administrasi tahun lalu biasanya ...". Hanya agregat anonim. **Ada sejak V2.15.0** (k >= 5, Privasi 1.11).
6. **Minta feedback di momen tepat** (selesai langkah, setelah pakai AI, setelah catat hasil): 1 ketukan. **Sebagian:** "Langkah ini jelas?" di tiap lembar langkah (termasuk Kirim dan Catat Hasil), rating kecocokan, masukan sesi Mentor AI, *Tanya / lapor* di semua halaman. Belum: 1 ketukan setelah *Rapikan AI*.

### 4.5 Memastikan user paham & benar-benar memakai langkah
- Setiap langkah: **1 tujuan, 1 contoh, 1 tombol**. "Kenapa penting" dilipat.
- **Paham = ada output tersimpan** (cerita, blok esai, berkas dicentang), bukan sekadar membaca.
- **Definition of done langkah terlihat** (apa yang harus ada supaya selesai).
- **Ukur:** completion rate per langkah, waktu macet per pertanyaan, tombol "Bingung?" per langkah -> Aqilah merevisi copy langkah terburuk tiap minggu.

---

## 5. User flow (kondisi kode per 2026-12-08, V2.16.0)

```mermaid
flowchart TD
  A[Landing /] -->|Profiling Kilat tanpa login| B[Daftar akun: Google dulu, email di balik tautan]
  B --> C[Verifikasi email] --> D[Persetujuan S&K + Privasi 1.11 /persetujuan]
  D --> E[Profiling 9 langkah /profiling: jenjang, semester, IPK, usia, SKTM, kampus & jurusan, provinsi, tujuan +30 Diamond]
  E --> F[Beasiswa /scholarships: Pilihanku, Rekomendasi, Semua; centang = pilih, Gratis 2 / Pro 7]
  F -->|Info beasiswa: info umum, syarat bersumber, tahapan, berkas temuan AI read-only, sinyal komunitas| F
  F --> G[Daftar /dashboard = halaman Langkah: saklar Jalan default / Simpel, Langkah hari ini, ringkasan semua pilihan]
  G --> S1[1 Cek Kecocokanmu: hasil cocok + maks 3 yang kurang + benefit, Sip lanjut]
  S1 -->|Kurang Cocok| F
  S1 --> S2[2 Persiapkan Berkasnya: centang gratis, simpan sendiri / taruh di Skular, Gratis 3 berkas]
  S2 --> T{Tahapan asli beasiswa sebelum kirim, urut scholarship_steps.position}
  T --> J1[Tulis Esai /jalur/id/esai - Pro bila Toko aktif]
  T --> J2[Skor Bahasa: inline di lembar]
  T --> J6[Siapkan Tahap Lainnya: info saja]
  J1 -.->|pintasan, tidak mengunci| K[Butuh bahan cerita? Kenali Diri]
  J1 & J2 & J6 --> J4[Ambil Paket Daftar: inline + unduh .zip]
  J4 --> J5[Kirim Pendaftaranmu: di situs resmi, Skular hanya mencatat]
  J5 --> AF[Setelah kamu kirim: wawancara l5, tes seleksi, LGD]
  AF --> H[Catat Hasil Seleksi per tahap asli]
  H -->|data outcome -> sinyal komunitas| F
  R[Rumah Data /data-saya: profil, cerita, CV, berkas, skor] -.->|isi sekali, dipakai semua beasiswa| G
```

**Di setiap lembar langkah:** "Kenapa langkah ini penting?" (lipat), "Langkah ini jelas? Jelas / Bingung" (Bingung membuka Tanya / lapor), *Tanya Mentor AI soal langkah ini*. Halaman langkah (Daftar, Kenali Diri, Jalur, penanda `data-step-page`) hanya menampilkan langkah + Pro/Diamond yang dibutuhkan langkah itu; banner promo, Lucky Draw, misi, Event Diamond, Arena, Tukar Diamond tinggal di Toko dan panel Diamond (V2.16.0). ProNudge (kode diskon pribadi) tetap.

**Pendukung di sekitar jalur utama:** Latihan (Try Out, Tes IQ), Game (+ Arena), Toko (Pro, Diamond, voucher, Lucky Draw), Pengaturan (Rumah Data, Profil Diri, CV, Event, Setoran Berkas, paket, tampilan, Panduan, Bantuan), lonceng, badge Diamond/EXP + misi, Mentor AI + *Tanya / lapor* melayang, tur produk, small win, perayaan, musik ambience, SFX.

**Admin (V2.16.0):** `/admin?tampilan=ceo|teknis|konten`, default per role, dan **menu kiri ikut tampilan** (`App\Support\AdminFocus` + `FocusedNavigationManager`; Super Admin punya *Semua menu*; role dengan satu tampilan tidak disaring karena izin Shield sudah memotong menunya). Setiap tampilan dibuka **Perlu diperbaiki hari ini** (digest harian, `FixToday`).

| Tampilan | Untuk | Widget | Grup menu |
|---|---|---|---|
| CEO | Farhan (Super Admin, Co-Admin) | Perlu diperbaiki hari ini (semua), Ringkasan, Langkah terburuk, Peminat beasiswa, Perlu ditindak | Toko & Diamond, Pengaturan Situs, Lonceng & Event, Landing & Bantuan, Pemantauan Mentee |
| Teknis | Rafi | Perlu diperbaiki (teknis), AI gagal, Error & sinkron, Pembayaran | Administrasi Sistem, Toko & Diamond, Pemantauan Mentee, Pengaturan Situs |
| Konten & QC | Aqilah (Admin Product, Staff) | Perlu diperbaiki (konten), Perlu ditindak, Antrean QC, Langkah terburuk, Kesehatan data | Beasiswa, Latihan, Game, Landing & Bantuan, Lonceng & Event, Pemantauan Mentee, Pengaturan Situs |

**Loop iterasi harian (objektif 3):**

```mermaid
flowchart LR
  M[Mentee] -->|Bingung, Tanya/lapor, aduan info, rating| FB[Feedback tersurat]
  M -->|buka langkah, macet, unduh paket, situs resmi, AI gagal| BH[Perilaku tersirat]
  FB --> TR[support:triage tiap 5 menit: cek otomatis + AI pilah + jawaban pertama]
  FB & BH --> SN[steps:snapshot 23:50 WIB]
  TR & SN --> DG[digest:daily 05:40 WIB: 5 hal teratas, tanpa AI]
  DG --> AD[Dasbor admin per tampilan]
  DG --> AG[Agent malam /agent/support: perbaiki di staging]
  AG --> HM[Manusia cek staging -> Tandai selesai -> mentee dapat balasan + Diamond]
  AD --> HM
```

**Tes ChatGPT:** AI biasa bisa menyebut tahapan umum. Tidak bisa: mencocokkan syarat dengan profil tersimpan di banyak beasiswa sekaligus, memakai ulang berkas/skor/cerita lintas beasiswa, melacak status tiap tahap + tenggat banyak beasiswa, dan belajar dari hasil tahap mentee lain. **Lolos, dengan syarat data tahapan & syarat dicek Aqilah.**

**Visual lengkap (HTML):** artifact "Skular V2 Samakan Pikiran" (slug `c1df69be-fef9-47f4-9de0-afd2ecf92f7c`), diperbarui 2026-12-08 malam dengan review objektif.

---

## 6. Temuan audit (2026-12-07, dari kode `staging`)

**Skala:** ~85 komponen Livewire, 102 service, 116 migration (~85 tabel), 12 agent AI, admin 38 resource + 5 halaman + 19 widget dalam 10 grup menu, 5 role.

1. **Jalur utama tersebar di ~12 halaman** untuk satu beasiswa (Daftar -> detail #syarat -> berkas -> kenali-diri -> editor pengalaman 8 bagian -> gambaran langkah -> tanya/{key} -> profil-diri -> esai -> tes -> paket -> jalur). Banyak pindah halaman = loading + hilang arah.
2. **"Manajemen Database" user tercecer:** Profil Diri, CV, Setoran Berkas (di Pengaturan), Kenali Diri. Belum ada satu "Rumah Data" yang terasa sebagai aset user. **Selesai V2.3.0:** `/data-saya` (Rumah Data) + kartu di Daftar.
3. **Kebisingan di sekitar inti:** >12 lapisan melayang/pop-up/gamifikasi/monetisasi bersaing dengan langkah utama. Bertentangan dengan "emak-emak bisa pakai". **Selesai V2.4.0 + V2.16.0:** tur dikurangi, dock minggir saat scroll, halaman langkah bebas banner promo.
4. **Monetisasi berlapis:** Pro, Max (segera), Diamond (harga Pro, 2x non-Pro), voucher, referral, 2 Lucky Draw, penyelamat, nudge, voucher kejutan, event Diamond, misi, Arena, Tukar Diamond. Sulit dijelaskan dalam 1 kalimat. (Cek biaya AI/coach sebelum mengubah harga.) **Diputuskan 2026-12-08 (Rapikan tampilan), selesai V2.16.0:** semua tetap jalan, tetapi di halaman langkah mentee hanya melihat Pro + Diamond; sisanya di Toko dan panel Diamond. Penyederhanaan produknya sendiri (mis. menggabung 2 Lucky Draw) belum diputuskan.
5. **Tracking perilaku:** `page_views` (pihak pertama, bagus) + `activity_logs` 28 event yang mayoritas era modul/Try Out/IQ. **Belum ada event level-langkah untuk jalur utama** (buka langkah, macet, tinggalkan, AI dipakai vs ditulis ulang, paket diekspor, klik ke situs resmi). Progres jalur hanya terbaca tidak langsung dari `xp_events`. **Selesai V2.11.0:** `step_events` (buka, unduh paket, situs resmi) + `steps:snapshot` (macet, Bingung). Belum: event "AI dipakai vs ditulis ulang".
6. **Feedback tersurat terpecah 6 kanal** (tiket Bantuan, aduan info beasiswa, rating kecocokan, masukan Live Mentor, masukan modul lama, masukan event). Belum ada tombol 1-ketuk "Bingung?/Berguna?" per langkah. **2026-12-08 (Farhan: belum ada mentee yang lapor lewat tombol, semua manual ke WA Farhan):** akar masalah = tidak ada balasan balik ke mentee, bingkai "lapor bug", ikon bendera tidak jelas, dan jalan pintas WA di dalam sheet. **T1 selesai (V2.4.0):** tombol jadi *Tanya / lapor* (tiket dulu, lalu WA membawa nomor tiket) + "Langkah ini jelas? Jelas / Bingung" di tiap lembar langkah Daftar (`step_feedbacks`), masuk daftar keluhan dashboard tim. **T2 selesai (V2.5.0):** cek otomatis (terbukti/pola/diteruskan/ragu), pemilahan + jawaban pertama AI, balasan admin, *Laporanmu* + titik balasan, Kebijakan Privasi 1.8. **T3 fondasi selesai (V2.6.0):** antrean `/agent/support` (token) + lapor balik + panduan `docs/agent-perbaikan-malam.md`; aktif setelah token diisi di server dan jadwal malam dibuat.
7. **Insight terbelah** antara `/admin` dan dashboard.skularship.com; belum ada digest harian yang langsung jadi daftar perbaikan. **Selesai V2.16.0:** `digest:daily` (05:40 WIB) -> widget *Perlu diperbaiki hari ini* + `/agent/support/digest`. Grafik panjang tetap di dashboard.skularship.com. **Revisi 2026-12-08 larut malam:** dashboard.skularship.com dilepas, semua grafik + uang & closing kembali ke `/admin`.
8. **AI belum punya knowledge Skular bersama:** agent membaca prompt + halaman scrape + data user. Belum ada knowledge per beasiswa yang sudah di-QC (masukan Aqilah) yang dipakai semua agent, dan belum ada eval set (pertanyaan emas) sebelum rilis. Risiko reverse-thinking #2. **Sebagian selesai:** riset ketat bersumber + verifikasi per berkas/tahapan (V2.10.0), Mentor membedakan data dicek tim vs AI (V2.14.0), `ai:eval` 10/10 di sesi cloud 2026-12-08 (setelah perbaikan tanda pisah). Belum: eval set yang tumbuh dari kasus nyata (tiket Bingung/AI gagal).
9. **Role tidak cocok dengan tim nyata:** 5 role (Super Admin, Co-Admin, Staff Divisi, Staff Modul tanpa permission, Admin Product) untuk 3 orang. Staff Divisi ~ duplikat Admin Product. **Diputuskan 2026-12-08 (Menu ikut tampilan), selesai V2.16.0:** role tidak dihapus; yang dibuat sederhana adalah tampilan + menu per tampilan.
10. **Sisa kurikulum modul lama** masih hidup di kode/admin (Fase, Modul, Praktik, Quick Question, Checkpoint, `/akses-gratis`, Brainstorming) walau mentee tidak memakainya. **Diarsipkan 2026-12-08:** pintu masuk terakhir (`/modules/{id}`, `/akses-gratis`) mengalihkan ke Daftar (`MODULE_PLAYER_ENABLED`); kode, data, dan test tetap ada.
11. **Dokumentasi drift:** `docs/product-blueprint.md` masih menulis "Koin belum ada" dan "maks 5 beasiswa" (kode: Diamond ada, batas 2/7/12 di `config/plans.php`). `docs/routes.md` masih menyebut `/kenali-diri/jagoan` sebagai halaman (sekarang redirect). **Selesai V2.3.0** (blueprint, routes, README, architecture, Kebijakan Privasi 1.7).
12. **QA otomatis ke staging terblokir** oleh proteksi bot kita sendiri (`BlockAbusiveBots`). Solusi (2026-12-07): token `BOT_QA_TOKEN` + crawler `tests/Qa/crawl.mjs` (lihat bagian 9).
13. **Akar "kenapa harus cerita dulu":** `scholarships.requires_essay` default `true` (migration 2026-12-04), jadi hampir semua beasiswa dianggap butuh esai -> 3 langkah cerita selalu muncul; lalu leg Esai di Daftar **terkunci sampai 3 langkah cerita selesai** (`JourneyService::path()`, `$story_done`). Halaman esai sendiri tidak terkunci (hanya Pro). Perbaikan = Fase 1 + QC flag syarat oleh Aqilah.
14. **Halaman login/daftar/lupa password masih bahasa Inggris** ("Log in", "Forgot your password?", "Sign up") karena `APP_LOCALE=en`. Diperbaiki 2026-12-07 (copy langsung Indonesia di view auth).
15. **QA crawler pertama (halaman publik staging):** landing di HP butuh ~9 detik sampai jaringan tenang, Beasiswa ~6,6 detik; tautan kecil di footer (<32px) di HP. Halaman login belum dicek (butuh akun uji). **Crawl lokal terbaru (2026-12-08 malam, 98 halaman, HP + desktop, Toko aktif):** 0 error, 0 tumpang tindih, 0 melebar; 2 "terpotong" di `/game` ternyata dekorasi tanpa teks (crawler diperbaiki); 1 lambat: detail beasiswa di HP 5,8 dtk sampai jaringan tenang (pencarian logo/riset ke situs luar setelah halaman tampil, bukan render). Crawl staging dengan akun uji masih menunggu token QA di server.
16. **Batas sesi cloud:** sesi Claude di cloud tidak bisa mengunduh paket PHP dari GitHub (akses GitHub dibatasi ke repo skular), jadi `composer install` dan `composer test` tidak bisa jalan di sini. **Teratasi 2026-12-08:** paket diunduh lewat mirror Composer (persetujuan Farhan), suite penuh bisa dijalankan di sesi cloud. Perubahan PHP dari sesi cloud wajib dites dulu oleh Rafi (`composer test`) atau dikerjakan dari Claude Code di laptop.

---

## 7. Rencana perapihan (draft, urut user flow, fitur utama dulu)

Setiap fase memakai kartu blueprint: **Mentee | Admin + role | Tangga (Gratis/Pro/Diamond) | Sinyal | Moat | Aturan | Tes**, dan selesai dengan QA HP+desktop.

| Fase | Isi | Hasil yang bisa dicek | Status 2026-12-08 |
|---|---|---|---|
| **0. Fondasi** | File konteks + log update (selesai), QA crawler lokal semua halaman mentee (HP 390px + desktop, deteksi tumpang tindih/overflow/error), daftar bug | Laporan bug berperingkat | Selesai (crawl staging menunggu token) |
| **1. Pilih -> Syarat -> Berkas** | Info beasiswa dengan badge "Dicek tim" (status Learned), antrean QC Aqilah, berkas dalam satu layar | Kesesuaian langkah >= 80% untuk beasiswa teratas | Sistem selesai (V2.7-V2.10); angka >= 80% menunggu QC Aqilah |
| **2. Cerita -> Nyambung -> Mimpi** | Kurangi lompatan halaman (sheet/lipatan + `wire:navigate`), contoh 1 per langkah, AI dengan knowledge | Completion rate langkah 1-3 naik | Diganti Langkah v2: cerita jadi pintasan, Daftar 2 halaman (V2.8.0) |
| **3. Esai/Tes/Wawancara -> Paket -> Kirim & Hasil** | Paket Daftar jadi pusat "export & submit", catat hasil = outcome data, carry-over ke beasiswa berikutnya | Jumlah paket diekspor & hasil dicatat | Selesai (V2.9.0, V2.10.2 .zip, V2.13.0 inline) |
| **4. Rumah Data** | Satu tempat "Data Saya": profil, CV, berkas, bank cerita, plus kontrol "yang Skular tahu tentangmu" | User menemukan datanya dalam 1 klik | Selesai (V2.3.0, V2.10.3) |
| **5. Admin per role + iterasi harian** | Beranda admin per role (Farhan/Rafi/Aqilah), event langkah + tombol "Bingung?", digest harian -> usulan perbaikan | Digest pagi berisi 5 masalah teratas | Selesai (V2.11, V2.12, V2.16.0); agent malam menunggu token |
| **6. Bersih-bersih** | Rapikan lapisan melayang & monetisasi (keputusan Farhan), arsipkan kode modul lama, perbaiki doc drift | Navigasi & layar inti lebih sepi | Selesai (V2.4.0, V2.16.0) |

**North Star (keputusan Farhan 2026-12-07):** **completion rate langkah-langkah daftar beasiswa** (langkah selesai dibagi langkah yang dibutuhkan beasiswa itu, rata-rata mentee aktif), dibaca lebih luas sebagai **funnel user journey** (daftar akun -> profiling -> pilih beasiswa -> tiap langkah -> paket -> sudah daftar -> hasil). Angka per mentee sudah dihitung `JourneyService::path()` (`percent`, `done/total`); yang belum ada: snapshot harian + event per langkah (Fase 1/5). Cek biaya AI per langkah saat completion naik.

---

## 8. Keputusan (log)

| Tanggal | Keputusan | Oleh |
|---|---|---|
| 2026-12-07 | Mulai dengan "samakan pikiran" + rencana perapihan per user flow, fitur utama dulu, sekaligus admin per role | Farhan |
| 2026-12-07 | Logika wajib fitur utama: masalah yang rela dibayar + tes "kenapa tidak pakai ChatGPT" | Farhan |
| 2026-12-07 | Fitur dari insting dicatat di `docs/log-update.md` dengan nomor versi + sumber + kaitan goal/value | Farhan |
| 2026-12-07 | Push hanya ke `staging` (aturan push ke `main` dicabut). Staging = ruang bebas Farhan + developer selama sesuai goal | Farhan |
| 2026-12-07 | Boleh atur jalur QA otomatis di staging | Farhan |
| 2026-12-07 | North Star = completion rate langkah daftar beasiswa / funnel user journey | Farhan |
| 2026-12-07 | Mulai Opsi A (jalur inti dulu). Inti Skular = tembus lebih banyak beasiswa lebih gampang; langkah cerita hanya untuk beasiswa yang butuh esai/wawancara | Farhan |
| 2026-12-07 | Setiap fitur utama wajib dites "apa maksimal AI biasa vs apa yang tidak bisa digantikan" | Farhan |
| 2026-12-07 | Logika desain Langkah: tepat (syarat & benefit cocok) -> cepat (tahapan seleksi asli) -> banyak (data dipakai ulang). Cerita hanya alat bantu esai/wawancara | Farhan |
| 2026-12-07 | Login/daftar: Google dulu, form email disembunyikan di balik tautan kecil (akun email lama tetap bisa masuk) | Farhan |
| 2026-12-07 | Training/evaluasi AI Skular memakai AI Skular langsung (OpenRouter, model dari `config/ai.php`). Kunci disimpan sebagai network secret environment cloud, tidak pernah di repo | Farhan |
| 2026-12-08 | QA per user flow: perbaiki sendiri otomatis, A1 (landing -> profiling) lalu A2 (Beasiswa -> Daftar -> Paket) lalu A3 (Toko -> bayar) | Farhan |
| 2026-12-08 | Fase B (bersih-bersih) berurutan: C (arsipkan modul lama), A (lapisan melayang), lalu B (monetisasi) | Farhan |
| 2026-12-08 | Sistem feedback 3 tahap: T1 feedback masuk sistem (tiket dulu baru WA, "Bingung?" per langkah), T2 triage AI + cek otomatis + balasan ke mentee, T3 AI Agent malam memperbaiki laporan terbukti di `staging` lalu manusia menyetujui. Pop-up kode diskon (ProNudge) dibiarkan | Farhan |
| 2026-12-08 | *Taruh di Skular* untuk akun Gratis: opsi B, gratis sampai 3 berkas (`plans.free.vault_files`), selebihnya Pro; pakai ulang berkas selalu gratis | Farhan |
| 2026-12-08 | Langkah mengikuti urutan asli seleksi (wawancara/tes seleksi/LGD setelah kirim), riset beasiswa sekali per beasiswa tapi maksimal (booklet dibaca), setiap data AI bersumber, Daftar punya 2 tampilan (Jalan default, Simpel) dengan saklar + tracking, centang berkas memberi pilihan simpan sendiri / taruh di Skular | Farhan |
| 2026-12-08 | Menu admin **ikut tampilan** (CEO/Teknis/Konten & QC, default per role, *Semua menu* untuk Super Admin, role lama tidak dihapus, URL lama tetap bisa dibuka) | Farhan |
| 2026-12-08 | Monetisasi: **rapikan tampilan** saja. Semua tetap jalan; di halaman langkah hanya Pro + Diamond; Lucky Draw, misi, Event Diamond, Arena, Tukar Diamond di Toko + panel Diamond; ProNudge tetap | Farhan |
| 2026-12-08 | Kuota *Taruh di Skular* Gratis **tetap 3** (opsi A, tanpa perubahan kode) | Farhan |
| 2026-12-08 | Digest harian **admin + agent malam**: 5 hal teratas dari feedback + perilaku, di atas dasbor CEO dan dibaca agent malam, tanpa email | Farhan |
| 2026-12-08 | Privasi: tambahkan sekarang kalimat sinyal komunitas anonim (Privasi 1.11) | Farhan |
| 2026-12-08 | "MARI TUNTASKAN SEMUA DALAM 1x Prompt": cek staging menyeluruh, tanya keputusan sekaligus di awal, review ulang terhadap objektif di akhir | Farhan |
| 2026-12-08 | Pro 12 bulan Rp150.000, target closing Rp25-75 rb lewat diskon bertumpuk, lantai Rp25 rb; Promo Desember (voucher/gacha besar) sampai 31 Des 2026 | Farhan |
| 2026-12-08 | Profiling: jenjang dulu (SMP/SMA/Kuliah + semester), lalu IPK atau rata-rata rapor (semester 1 belum punya IPK); provinsi wajib | Farhan |
| 2026-12-08 | Semua beasiswa: yang sedang buka dulu, lalu yang paling dekat buka; rekomendasi pakai rasio benefit/berkas | Farhan |
| 2026-12-08 | Beasiswa dobel ditandai otomatis (tidak dihapus) dan disembunyikan dari mentee | Farhan |
| 2026-12-08 | AI riset membaca booklet terbaru/tahun lalu: situs resmi -> internet ("booklet beasiswa X tahun Y") -> unggahan mentee; langkah seleksi tidak boleh hilang diam-diam | Farhan |
| 2026-12-08 | Paket Daftar .zip = berkas yang pernah diunggah + esai .docx, tanpa .txt | Farhan |
| 2026-12-08 | `/admin` satu-satunya dashboard; dashboard.skularship.com dilepas | Farhan |
| 2026-12-08 | HP ringan dan simpel; billboard notifikasi dihapus; Welcome to Skular singkat untuk akun baru; kalender bulanan | Farhan |
| 2026-12-09 | Profiling dibuka dengan tujuan: "Kamu cari beasiswa untuk jenjang apa?" (simpel but sure) | Farhan |
| 2026-12-09 | Cocok = syarat terpenuhi; preferensi hanya bonus urutan. Halaman Beasiswa bawaan *Paling cocok*, Rekomendasi buka dulu baru terbaik | Farhan |
| 2026-12-09 | Label buka hanya tiga: Sedang buka (menyala), Belum dibuka (abu-abu, termasuk siklus yang sudah tutup), Belum ada kabar (abu-abu). Siklus tutup tetap bisa dipilih untuk disiapkan | Farhan |
| 2026-12-09 | Nama langkah = istilah Tahap Seleksi yang umum: Cek Syarat, Seleksi Berkas, Esai / Motlet, Tes Bahasa, Wawancara, Kirim Pendaftaran, Pengumuman | Farhan |
| 2026-12-07 | Kerjakan seluruh Jalur Inti sekaligus (Informasi Beasiswa, Langkah, Rumah Data, Bantuan AI, Export & Submit), QC agent 3 putaran (catat -> perbaiki -> ulangi), push `staging`, Farhan hanya lihat hasil akhir | Farhan |
| 2026-12-11 | Try Out punya tingkat Easy, Medium (Set 1), Pro, Max. Max dikunci dan tampil "Segera hadir" di mana-mana; fitur yang belum rilis/dibuat selalu ditampilkan agar orang terus tertarik membuka Skular. Audio Listening paket baru dibuat lewat Antigravity + Gemini TTS dari brief .md, bukan suara sintetis | Farhan |

Keputusan lama yang masih berlaku ada di `AGENTS.md` (aturan 1-22, tiap aturan bertanggal "keputusan Farhan").

**Menunggu Farhan (per 2026-12-08 malam):**
1. ~~Kuota *Taruh di Skular* Gratis~~: diputuskan tetap 3 (opsi A).
2. Izin membuat jadwal agent malam setelah Rafi mengisi `SUPPORT_AGENT_TOKEN` (biaya: 1 sesi Claude per malam).
3. Penyederhanaan produk monetisasi (bukan tampilan): perlu 2 Lucky Draw + penyelamat + voucher kejutan? Putuskan dari data pembelian 2-4 minggu ke depan.
4. Merge `staging` -> `main` (production) kapan: begitu di-merge, semua mentee menyetujui ulang Privasi 1.11 sekali.

---

## 9. Status & langkah berikutnya

- **2026-12-07 (siang):** audit kode selesai, file konteks + log update dibuat, visual flow dipublikasikan.
- **2026-12-07 (malam), Fase 0 jalan:** aturan push -> `staging`; jalur QA staging (`BOT_QA_TOKEN` di `config/bots.php`, header `X-Skular-QA`); crawler `tests/Qa/crawl.mjs` (HP 390px + desktop: status, error, tumpang tindih, melebar, terpotong, lambat, target kecil; laporan `qa-report/report.md`); copy halaman auth jadi Indonesia.
- **Butuh Rafi di server staging (sekali):** (1) isi `BOT_QA_TOKEN=<rahasia acak>` di `.env` staging lalu `php artisan config:cache`; (2) `php artisan skular:qc-account` (cetak password akun uji `qc.mentee@skular.test`); (3) `composer test` untuk commit PHP dari sesi cloud (temuan 16). Token + password disimpan Farhan/Rafi, jangan ditulis di repo.
- **2026-12-07 (malam, revisi kedua):** logika desain Langkah v2 dicatat (bagian 3 & 5); login/daftar Google dulu (`data-test="email-login-toggle"` membuka form email, crawler sudah menyesuaikan); kunci OpenRouter tersimpan sebagai network secret environment cloud (host `openrouter.ai`, kode memakai placeholder `proxy-injected`). Kunci sempat tertulis di chat: sebaiknya diganti (rotate) lalu simpan yang baru lewat pengaturan environment.
- **2026-12-07 (malam), Langkah v2 tahap 1 = V2.1.0 (di `staging`, auto-deploy):** jalan Daftar hanya tahapan beasiswa; urutan ikut `scholarship_steps.position` (flag hanya cadangan, tahapan tertulis selalu tampil); semua langkah terbuka; langkah cerita keluar dari jalan, jadi pintasan "Butuh bahan cerita?" di lembar Esai/Wawancara (`JourneyService::path()['story']`). Test diperbarui (`DashboardRedesignTest`, `Journey/DaftarStackTest`) tapi **belum dijalankan** (sesi cloud tidak bisa `composer install`): Farhan jalankan di laptop lalu kirim yang merah.
- **Cara kerja sementara (Remote Control tidak bisa dipakai, folder laptop `not_available`):** Claude menulis kode di sesi cloud -> push `staging` (auto-deploy) -> Farhan `git pull origin staging` + `composer test` di laptop -> hasil merah ditempel ke chat.
- **2026-12-07 (malam), Langkah v2 tahap 2 = V2.2.0 (di `staging`):** Langkah 1 jadi **Cek Kecocokanmu**: hasil kecocokan (rule-based, tanpa AI) + yang kurang + solusi + benefit langsung di lembar Daftar, selesai satu ketukan (`Dashboard::confirmRequirements()`, `ScholarshipApplicationServiceInterface::markRequirementsChecked()`); *Cek kecocokan* di detail ikut menyelesaikan. Farhan cek di lokal (staging belum bisa dibuka dari sisinya). Test baru di `Journey/HowToApplyTest`, belum dijalankan.
- **2026-12-07 (malam), Jalur Inti = V2.3.0 (di `staging`):** ringkasan semua beasiswa pilihan + tombol *Langkah hari ini* di Daftar; **Siapkan Tahap Lainnya** (LGD/psikotes, info saja, tidak pernah jadi langkah sekarang); tiket hasil memakai nama tahapan asli + hasil Lolos final tidak tertimpa; **Rumah Data** `/data-saya` (+ tur); Latihan Wawancara selalu terbuka (cerita hanya pintasan); Mentor AI di Daftar membaca jalan beasiswa yang tampil; funnel Ringkasan admin = North Star Langkah v2; Kebijakan Privasi 1.7 (semua mentee setuju ulang sekali). QC agent 3 putaran: temuan dicatat dan diperbaiki (lihat `docs/log-update.md` V2.3.0). Test diperbarui/ditambah, **belum dijalankan** (temuan 16).
- **2026-12-08, QA per user flow = V2.3.2 (di `staging`):** crawler lokal HP + desktop bersih dari error dan tumpang tindih; A1-A3 diperbaiki (lihat `docs/log-update.md` V2.3.2); suite penuh lulus di sesi cloud. Fase B dimulai: modul lama diarsipkan (C). Berikutnya A (lapisan melayang), lalu B (monetisasi, butuh keputusan).
- **2026-12-08, Feedback T1 = V2.4.0 (di `staging`):** modul lama diarsipkan (C), tur dikurangi (A), lalu feedback masuk sistem: *Tanya / lapor* + "Langkah ini jelas?" per langkah. 
- **2026-12-08, Feedback T2 = V2.5.0 (di `staging`):** laporan dicek otomatis, dipilah AI, dan dibalas ke mentee (*Laporanmu*).
- **2026-12-08, Feedback T3 = V2.6.0 (di `staging`):** fondasi AI Agent perbaikan malam. **Butuh Rafi:** isi `SUPPORT_AGENT_TOKEN` (acak, min. 32 karakter) di `.env` server yang menyimpan tiket mentee (production) + `config:cache`, lalu token yang sama disimpan sebagai network secret environment cloud untuk host itu. Setelah itu Claude membuat jadwal malam (persetujuan Farhan).
- **2026-12-08, Data beasiswa A+B = V2.7.0 (di `staging`):** audit menemukan kecocokan ~60% karena data kosong dihitung "Sangat Cocok", profiling tidak menanyakan kampus/jurusan/provinsi, dan AI riset hanya jalan saat detail dibuka. Keputusan Farhan: eksekusi A (data + riset malam + Kesehatan data) dan B (langkah profiling Kampus & jurusan + pencocokan baru). **Butuh Farhan/Rafi:** cek saldo OpenRouter, lalu pantau kartu Kesehatan data di admin Beasiswa; Aqilah QC syarat dari AI lewat filter "dari AI, belum dicek tim". Berikutnya (permintaan Farhan): halaman beasiswa disederhanakan jadi 2 halaman inti.
- **2026-12-08, 2 halaman = V2.8.0 (di `staging`):** keputusan Farhan "Daftar = halaman Langkah". Info beasiswa = `scholarships.show` (hanya informasi, berkas read-only + tombol ke Daftar, video materi pindah ke sini); Langkah = Daftar berupa dropdown bernomor dengan centang berkas (`Track\Berkas`, gratis) dan Kirim & catat hasil (`Track\Show`) tertanam (`lazy`). `/jalur/{id}` dan `/jalur/{id}/berkas` redirect ke `dashboard?jalur={id}#langkah-kirim|berkas`. Esai, tes, wawancara, Paket Daftar tetap halaman sendiri.
- **2026-12-08, V2.9.0 (di `staging`):** urutan langkah sesuai tahapan asli (`ScholarshipStep::happensAfterSubmit()`/`pathKey()`, `JourneyService::path()` membelah langkah sebelum/sesudah `kirim`, langkah akhir `hasil`; `Track\Show` punya bagian `kirim` dan `hasil`); riset mendalam sekali (`scholarships:research` memakai `deep_researched_at`, booklet PDF lewat `pdftotext`, `ai.scholarship_research.deep`); sumber per tahap (`scholarship_steps.source_url|source_quote`) dan per syarat (`scholarships.research_field_sources`); 2 tampilan Daftar (`partials/daftar-lane` default, `partials/daftar-list`, isi bersama `partials/daftar-step-body`, `Dashboard::setView()`, `page_views.variant`); pilihan simpan berkas (`Track\Berkas::keepOwn|useDocument|storeUpload`, `checklist_items.kept_in`). **Butuh Rafi:** pasang `poppler-utils` (perintah `pdftotext`) di server yang menjalankan riset malam, atau isi `PDFTOTEXT_PATH`.
- **2026-12-08, V2.10.0 (di `staging`):** keputusan Farhan setelah misinfo SKTM di BU: riset AI ketat (hanya yang ada kutipan sumber), verifikasi bertahap per berkas/tahapan oleh admin (terkunci dari AI), data lama dibersihkan saat deploy lalu diriset ulang malam. **Butuh Aqilah:** verifikasi berkas & tahapan beasiswa populer di admin (toggle "Sudah dicek tim"). **Cek biaya:** riset ulang memakai kuota OpenRouter.
- **2026-12-08, V2.10.1-V2.10.2 (di `staging`):** analisa bottleneck info salah (flag tahapan default aktif, kutipan longgar 75% kata, prompt memancing) dan perbaikannya; Paket Daftar jadi unduhan .zip; crawler QA diperbaiki (melihat konten terpotong, teks menimpa, lipatan terbuka, 360px) dan responsif HP diperbaiki (penyebab utama: ukuran tampilan Besar di HP sempit). Crawl lokal: `NODE_PATH=<playwright> QA_TOKEN=... QA_EMAIL=... QA_PASSWORD=... node tests/Qa/crawl.mjs`, ulangi dengan `users.ui_density` = large/normal.
- **2026-12-08, V2.10.3 (di `staging`):** Setoran Berkas terbuka untuk akun Gratis sampai `plans.free.vault_files` (3) dokumen (`VaultServiceInterface::freeSlotsLeft()`, `VaultException::freeLimitReached()`), pill "Gratis N lagi" di lembar berkas Daftar dan `/vault`, pakai ulang dokumen gratis di semua paket; legal: Privasi 1.10, S&K 1.4, Refund 1.1.
- **2026-12-08 (sore), sesi laptop:** `composer test` penuh di laptop Farhan HIJAU (Pint, PHPStan 0 error setelah 3 cek null mati dirapikan, Pest 1.435 lulus). Temuan 16 selesai.
- **2026-12-08 (malam), mega-proyek P1-P6 (di `staging`):** keputusan Farhan "semua target & objektif awal tercentang".
  - P1 = V2.11.0 (objektif 3): `step_events` (buka lembar, unduh Paket, klik Situs resmi via `scholarships.official`) + `steps:snapshot` 23:50 WIB + `StepAnalyticsServiceInterface::worstSteps()`.
  - P2 = V2.12.0 (objektif 6): `/admin?tampilan=ceo|teknis|konten`, default per role; widget `StepHealth`, `AiHealth`, `QcQueue`.
  - P3 = V2.13.0 (objektif 1): skor tes + Paket Daftar di lembar langkah (`inline`), tombol *Tanya Mentor AI soal langkah ini* (`data-mentor-focus="langkah:{key}"`).
  - P4 = V2.14.0 (objektif 5): `php artisan ai:eval` (`database/data/ai-eval/*.json`, lulus >= 80%), Mentor membedakan data dicek tim vs riset AI.
  - P5 = V2.15.0 (objektif 7): sinyal komunitas agregat anonim (k >= 5) di info beasiswa + kartu Daftar.
  - P6 = V2.15.1: crawl lokal 135 halaman bersih dari tumpang tindih/melebar/terpotong/lambat; twibbon via `twibbon.media`; suite penuh hijau (1.459 test, PHPStan 0).
  - **Butuh Rafi/Farhan:** (a) jalankan `php artisan ai:eval` sekali di staging (laptop tidak punya kunci OpenRouter; ~10 panggilan model) dan tempel hasilnya; (b) pastikan scheduler staging/production jalan (`steps:snapshot` baru); (c) disk laptop Farhan tinggal < 1 GB, crawl dan PHPStan bisa gagal karena itu.
  - **Butuh keputusan Farhan:** (terjawab 2026-12-08 malam, lihat bagian 8).
- **2026-12-08 (malam), V2.16.0 "tuntaskan dalam 1 prompt" (di `staging`):** menu admin ikut tampilan (`AdminFocus`), monetisasi rapi di halaman langkah (`data-step-page`, Event Diamond dari Daftar pindah ke panel Diamond lewat `MOVED_PLACES`), digest harian (`daily_digests`, `digest:daily` 05:40 WIB, widget `FixToday`, `/agent/support/digest`), Privasi 1.11 (sinyal komunitas), Mentor AI tanpa tanda pisah panjang (`ai:eval` 10/10 di sesi cloud), crawl lokal 98 halaman bersih, crawler tidak menandai dekorasi tanpa teks. Review objektif: bagian 10.
- **2026-12-08 (larut malam), V2.17.0 "15 poin + tambahan" (di branch kerja, menunggu push `staging`):** lihat `docs/log-update.md` V2.17.0 dan `docs/riset-beasiswa-ai.md`. Test PHP belum dijalankan di sesi cloud (PHP 8.3, lock butuh 8.4+): **Farhan/Rafi jalankan `composer test`** lalu tempel yang merah. Setelah deploy: `php artisan migrate` (menjalankan `scholarships:dedupe` sekali), pastikan `pdftotext` ada, jadwal baru `scholarships:dedupe` 03:50 WIB, jadwal `dashboard:sync` sudah dihapus (hapus juga env `SKULAR_DASHBOARD_*` bila ada).
- **2026-12-09, V2.19.0 (di `staging`):** permintaan Farhan "riset 50 beasiswa teratas, akurat dan akuntabel, tampilkan besaran dana, booklet di dalam website". 50 baris teratas: 42 program (49 baris termasuk varian jenjang/nama) dicek manual (situs resmi + booklet, dicocokkan dengan kampus/pemerintah/media), 3 dilewati, dipasang `scholarships:apply-curated` lewat migration; kartu *Besaran dana* + *Baca booklet* di detail beasiswa; riset AI mendalam ikut membaca halaman pembanding hanya untuk cek silang dana. Lihat `docs/riset-beasiswa-ai.md` bagian 8-10. **Butuh Rafi:** `php artisan migrate --force` saat deploy (kolom dana + pasang data 50 beasiswa). **Butuh Aqilah:** cek ulang angka dana beasiswa yang bertanda perkiraan (±) dan isi yang dilewati.
- **2026-12-09, V2.20.0 (di `staging`):** permintaan Farhan "cek kekosongan profiling dan database beasiswa, improve pencocokan sampai pembuatan langkah". Audit celah dan perbaikannya: (1) siklus tutup = *Belum dibuka*, tetap bisa dipilih (scope `selectable`), tidak menurunkan label cocok; (2) syarat jenis kelamin (`scholarships.gender`, `users.gender` opsional di layar usia; u-Go dan Glow & Lovely khusus perempuan); (3) langkah dari syarat bersumber (tag/berkas esai -> Esai / Motlet, tag IELTS/TOEFL -> Tes Bahasa) dan tes selain bahasa (tes online, TPA, psikotes) pindah ke *Tes & Tahap Lain* setelah Kirim (`ScholarshipStep::isLanguageTest()`); (4) nama langkah Tahap Seleksi; (5) profiling tujuan dulu; (6) urutan *Paling cocok*. **Butuh Rafi:** `php artisan migrate --force` di staging (kolom `gender` + kurasi gender dua beasiswa). **Celah yang dicatat, belum dikerjakan:** kelas sekolah (10/11/12) dan tahun lulus untuk beasiswa SMA/lulusan, skor minimal tes bahasa per beasiswa (IELTS 6.5 dsb.) untuk pencocokan, syarat agama/disabilitas/anak guru (afirmasi khusus), dan kolom "sedang semester akhir" untuk beasiswa tugas akhir. Judul langkah yang pernah diubah Admin Product (`ui:langkah.{key}.title`) tetap memakai nama lama sampai diubah lagi.
- **2026-12-10, V2.21.0 (di `staging`):** keempat celah di atas dikerjakan: `users.school_grade`/`graduation_year` (opsional di langkah jenjang), `scholarships.school_grades`/`max_graduate_years` (kelas yang boleh, lulusan maksimal N tahun), `scholarships.language_minimums` (dibandingkan dengan skor Tes Bahasa mentee lewat `App\Support\LanguageScore::parse()`, kurang = maksimal Cocok), `scholarships.special_groups` (`App\Enums\SpecialGroup`, tidak ditanyakan ke mentee, maksimal Cocok), semester akhir lewat label `semesterLabel()`. Kurasi: Garuda S1 LN, BSI pelajar, Santri BAZNAS, Indonesia Bangkit. Kebijakan Privasi 1.12. **Butuh Rafi:** `php artisan migrate --force`. **Belum:** AI riset belum mengisi keempat kolom ini (hanya tim lewat admin/kurasi); skor TOEFL ITP 500 LPS tidak diisi karena hanya untuk jalur Prestasi.
- **2026-12-11, V2.33.0 (dulu V2.31.0 di branch sesi cloud; digabung ke `staging` dengan nomor baru karena V2.31.0 dan V2.32.0 sudah dipakai):** Try Out bertingkat: `App\Enums\TryoutDifficulty` + kolom `tryouts.difficulty` (migration additive, default medium), halaman Try Out per tingkat + kartu "Segera hadir", Max dikunci (`TRYOUT_MAX_OPEN`), 8 paket baru (IELTS/TOEFL iBT/SAT/TBS x Easy/Pro; builder `build_*_easy|pro.py`). Audio 16 file Listening paket IELTS/TOEFL Easy/Pro **belum ada**: Farhan memberi `docs/listening-audio-brief.md` ke Antigravity (Gemini TTS); sampai lengkap paket itu draf. Test baru `Tryout/TryoutDifficultyTest` **belum dijalankan** (sesi cloud tidak bisa `composer install`: GitHub menolak unduhan tanpa autentikasi). Lanjutan di V2.33.0 yang sama: TOEFL ITP Easy 1/Pro 1 (`build_itp_easy|pro.py` lewat `itp_tiers.py`, 12 audio lagi, total 28 BELUM ADA), equating sementara `tryout.equating` (Easy -12%, Pro/Max +8% jumlah soal sebelum tabel skor; perkiraan tanpa data, ganti setelah minimal 30 attempt per tingkat), Reading IELTS Pro 1 diperpanjang ke sekitar 900 kata per teks. Farhan yang membuat audio lalu push ke `staging`. Belum: pembahasan Set 1 yang terlalu pendek, kalibrasi equating dari data nyata.
- **2026-12-11, V2.29.0 (di `staging`):** `Scholarship::registrationTiming()` (open/soon/usual/unknown, hanya tanggal pendaftaran) dipakai kartu Daftar + kolom samping; `StoryBankServiceInterface` (`overview()`/`document()`, hanya jawaban tersimpan mentee, tanpa AI), `Journey\StoryBank` (`/bank-cerita`, tautan *Bank cerita* di Rumah Data) dan `Journey\StoryBankDocument` (`/bank-cerita/profil`, layout baru `layouts.document`, halaman cetak bernama `sk-doc`); `LeaderboardServiceInterface::CATEGORIES` dimulai `diamond`, `<x-leaderboard.podium unit>`; `.sk-lane::before` dan `.sk-clouds--volumetric` memakai mask pudar. Tanpa migration.
- **2026-12-10, V2.28.0 (di `staging`, "Update & Beberapa Bug" Farhan):** `LeaderboardServiceInterface` (`board()`/`tryoutBoard()`/`arenaBoard()`, cache 5 menit, akun tim dikecualikan, `users.leaderboard_visible`), `Leaderboard\Board` di Daftar, `<x-leaderboard.podium>`, `GET game/arena/leaderboard`, `leaderboard_me` di state arcade, widget `PracticeGameInsights`; referral `config/referral.php`, `ReferralServiceInterface::changeCode()/recordCommission()/earnings()/requestPayout()/resolvePayout()`, tabel `referral_commissions` + `referral_payouts` (migration `2026_12_29_110000`), webhook mencatat komisi, Filament *Pencairan referral* (Toko & Diamond), email `ReferralPayoutRequestedMail` (antrean `reminders`), `Premium\Referral` di Paket dan Tagihan; `<x-premium.cloud-lock type="info|system">`, `Premium\QuickCheckout` (event `pro-checkout`, di layout app), `window.skularShatter()` (`resources/js/fx.js`); `<x-journey.lane-doodle>`; profiling tanpa langkah rumpun (`ProfilingService::FIELD_CLUSTERS`), `<x-forms.wheel-picker>` (`resources/js/wheel-picker.js`); `EffortRewardServiceInterface::claimMilestone()`; `HomeController` (login -> Daftar kecuali `?lihat=1`); ambience `settings.mode` langkah/semua/mati. Privasi 1.14 + S&K 1.5 (mentee setuju ulang). **Butuh Rafi:** `php artisan migrate --force` (2 migration baru), `php artisan db:seed --class=RoleSeeder --force` (izin `ReferralPayout` Co-Admin), queue `reminders` tetap jalan, dan bila login sering lepas antara www dan tanpa www: `SESSION_DOMAIN=.skularship.com`. **Belum dites di HP fisik:** roda kipas profiling dan pop-up checkout dengan Snap sungguhan (sandbox).
- **2026-12-10, V2.26.0 (di `staging`, revisi Farhan "misi efisiensi & fokus"):** kartu Daftar ramping (`daftar-stats-mobile`, `stack-benefit-toggle`, `stack-deadline`), label tahapan = `<x-journey.cloud-divider>`; `--sk-scale` + Kecil 13px di HP; BU `document_rules` di `curated.json` + migration `2026_12_26_100000`; Live Mentor transkrip per halaman (`LiveChat::pageKey()`), `[[pilihan]]` -> `LiveChat::choose()`, `live_mentor_messages.topic|question_text` (disamarkan, dikosongkan `behavior:prune` setelah `live_mentor.knowledge.retention_days`), `LiveMentorServiceInterface::interests()/topicInsights()`; `<x-feedback.nudge>` + milestone `step_feedback`/`step_l2`, widget `MenteeVoice`; `<x-journey.story-doors>`; `game_saves` + `GameSaveServiceInterface` + `games/arena/src/cloud.js`; `partials/game-fullscreen` (layar penuh, loader tertunda, penjaga tombol kembali); event `ARENA_EVENT` di `games/arena/src/config.js`. Privasi 1.13 (mentee setuju ulang). **Butuh Rafi:** `php artisan migrate --force` (3 migration baru). **Belum dites di HP fisik:** kelancaran 60fps Arena di HP murah (dites di headless + logika adaptif); cek di HP Farhan.
- **2026-12-10, V2.25.0 (di `staging`, permintaan Farhan rating data beasiswa):** `ScholarshipQualityServiceInterface` (rate/rateFromCuration/reportsSince/withReportCounts/whereQuestioned), kolom `scholarships.quality_*` + log `scholarship_quality_ratings` (migration `2026_12_27_100000`, rating kurasi lewat `2026_12_27_100100` = `scholarships:apply-curated --apply --rate-only`), `Scholarship::qualityLocked()/qualityReopened()`, `RateScholarshipQualityAction` (tabel + edit Beasiswa, badge Baru `scholarship_quality`). Rancangan Proyek Database Beasiswa Gelombang 2 (Claude Doc) memuat tiga aturan wajib Farhan: jangan menambah beasiswa yang sudah ada, beasiswa lama di luar 42 kurasi lewat Tugas 2, data yang dirating admin 3+ tidak diubah.
- **2026-12-10, V2.24.0 (di `staging`, permintaan Farhan dasbor admin):** `CeoDashboardServiceInterface::metricDay()`/`activeUnique()`/`activeHours()`, DAU = pengguna dengan kunjungan di hari selain hari daftarnya; `CeoDashboardService::scan()` menyimpan tiap kunjungan sebagai tuple ringkas (penyebab Perilaku gagal dimuat); `MenteeTrackServiceInterface` + halaman `TrackUser` (Super Admin); `DashboardInsightsServiceInterface::summary()` (2 kalimat, segmen `flag`); `IssueDrillServiceInterface` + `IssueBoard::drill()` (`#[Renderless]`); `MenteeBehavior` dan `IssueBoard` ikut tampilan CEO ringkas dan tidak terlipat. Tanpa migration.
- **2026-12-10, V2.23.1 (di `staging`, cek staging Farhan):** siswa sekolah dihitung semester 1 (`ScholarshipMatchingService`, beasiswa semester 2+ = Kurang Cocok), `ScholarshipMatchingServiceInterface::outOfScopeReason()` menggantikan "Di luar jenjangmu", `curated.json` `fields.scope` untuk 38 beasiswa (migration `2026_12_26_100200` hanya menulis kolom `scope`), XP/level dilepas dari `partials/daftar-stats`. **Butuh Rafi:** `php artisan migrate --force`. **Belum dicek di staging saat login:** butuh akun QC atau `BOT_QA_TOKEN`.
- **Butuh Rafi (masih terbuka):** (1) `SUPPORT_AGENT_TOKEN` di server production + network secret cloud (agent malam); (2) `BOT_QA_TOKEN` + `php artisan skular:qc-account` di staging (crawl staging berakun); (3) `poppler-utils` (`pdftotext`) di server riset malam; (4) pastikan scheduler jalan: `steps:snapshot` 23:50, `digest:daily` 05:40, `support:triage` tiap 5 menit, `scholarships:research` 02:40; (5) `php artisan migrate` di deploy (tabel baru `daily_digests`).
- **Butuh Aqilah:** verifikasi berkas + tahapan beasiswa terpopuler (Konten & QC -> Antrean QC), target kesesuaian langkah >= 80%; baca *Perlu diperbaiki hari ini* tiap pagi untuk item konten (Bingung, aduan info).
- **Berikutnya (urut dampak):** (1) aktifkan agent malam (token + izin); (2) Aqilah QC 10 beasiswa terpopuler -> kesesuaian >= 80%; (3) 1 ketukan "Membantu?" setelah *Rapikan AI* + event "AI dipakai vs ditulis ulang" (objektif 3 + 5); (4) eval set AI tumbuh dari tiket nyata (objektif 5); (5) crawl staging berakun; (6) keputusan monetisasi produk dari data pembelian.

---

## 10. Scorecard objektif (review 2026-12-08 malam, V2.16.0)

Skala: **Hijau** = sistem jadi dan teruji; **Kuning** = sistem jadi, tergantung orang/data/server; **Merah** = belum ada.

| # | Objektif | Nilai | Bukti di kode | Yang kurang |
|---|---|---|---|---|
| 1 | Mudah & mulus, minim pindah halaman | Hijau | Beasiswa 1 halaman; Daftar = semua langkah dalam 1 halaman (Jalan/Simpel), berkas/skor/paket/kirim/hasil inline; hanya esai, wawancara, Paket penuh punya halaman sendiri | Ukur: waktu per langkah dari `step_events` setelah 2 minggu |
| 2 | Nol bug + responsif | Kuning | Crawl lokal 98 halaman HP+desktop: 0 error/tumpang tindih/melebar; suite penuh hijau | Crawl staging berakun (token QA Rafi); detail beasiswa 5,8 dtk sampai jaringan tenang di HP |
| 3 | Iterasi harian otomatis dari feedback + perilaku | Kuning | Bingung per langkah, Tanya/lapor + triage, `step_events`, snapshot, **digest harian** di dasbor + endpoint agent | Agent malam belum terjadwal (token); belum ada 1 ketukan setelah Rapikan AI |
| 4 | Fitur insting terdokumentasi berversi | Hijau | `docs/log-update.md` V2.1.0-V2.16.0 dengan sumber + goal + ukuran | - |
| 5 | AI sesuai ekspektasi (knowledge + eval) | Kuning | Riset ketat bersumber + verifikasi tim, Mentor baca data terverifikasi, `ai:eval` 10/10 | Knowledge tergantung QC Aqilah; eval set belum tumbuh dari kasus nyata |
| 6 | Dasbor per role simpel & informatif | Hijau | 3 tampilan + menu ikut tampilan + *Perlu diperbaiki hari ini* di tiap tampilan | Admin Product masih melihat halaman Operasional (pintasan menu) |
| 7 | Economic moat dari data + perilaku | Kuning | Rumah Data (sekali isi, dipakai semua), Catat Hasil -> sinyal komunitas anonim, tracking pihak pertama | Moat baru terasa saat cukup mentee mencatat hasil (k >= 5 per angka) |
| Uang | Duit mengikuti moat | Kuning | Monetisasi tetap jalan, tidak mengganggu langkah; Pro/Diamond muncul tepat di langkah yang butuh | Cek biaya: AI per langkah, riset malam, penyimpanan berkas Gratis; keputusan penyederhanaan produk dari data |

## Serah terima Database Beasiswa (2026-12-11)

Status Tugas 1/Tugas 2, bottleneck, sisa antrean, dan resep melanjutkan: `docs/database-beasiswa-handoff.md` (alat riset di `database/data/scholarships/tools/`).
