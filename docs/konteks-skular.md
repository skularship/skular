# Konteks Skular (file hidup untuk melanjutkan di chat lain)

**Versi konteks:** 1.1 | **Diperbarui:** 2026-12-07 (malam) | **Pemilik:** Farhan (CEO + Design System)
**Cara pakai di chat baru:** tempel kalimat ini: *"Baca `docs/konteks-skular.md`, lalu `AGENTS.md`. Lanjutkan dari bagian 9 (Status & langkah berikutnya)."*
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

**Reverse thinking: cara bikin Skular gagal (hindari):**
1. Langkah dibuat asal dan disamakan untuk semua beasiswa (kesesuaian dengan proses asli < 80%). -> **KPI: kesesuaian langkah per beasiswa >= 80%, diukur QC Aqilah.**
2. AI tidak pernah dilatih, tanpa personalisasi & network effect. -> **AI wajib baca knowledge terverifikasi + data diri user + eval set sebelum rilis.**
3. Desain sesuai selera sendiri, tidak dengar user. -> **Setiap revisi punya sumber (feedback / perilaku / insting) yang dicatat di log update.**

---

## 4. Samakan pikiran (draft jawaban, tunggu konfirmasi Farhan)

### 4.1 Pesan & kesan (dikoreksi Farhan 2026-12-07)
- **Inti Skular:** user **tembus lebih banyak beasiswa dengan lebih gampang**. Bukan "cerita mereka". Langkah cerita (pengalaman, SWOT/Ikigai, arah) hanya alat untuk beasiswa yang meminta **esai atau wawancara**.
- **Pesan (draft):** *"Daftar lebih banyak beasiswa, lebih gampang."* Skular menunjukkan langkah yang benar untuk tiap beasiswa, menyiapkan berkasnya dari data yang sudah kamu isi sekali, dan mencatat sampai hasilnya.
- **Kesan yang dicari:** gampang dan jelas ("aku tahu harus ngapain hari ini"), cepat ("data sekali isi, kepakai di mana-mana"), aman ("dataku rapi dan tidak hilang").
- **Bukan:** toko yang ramai, game, ensiklopedia beasiswa, atau kelas menulis cerita.
- **Pelajaran:** banyak user bingung "kenapa mau daftar beasiswa harus ceritain pengalaman dulu?". Penyebab di kode: lihat temuan 13.

### 4.2 Fitur unggulan (lolos tes ChatGPT)
| Fitur | AI biasa bisa? | Kenapa Skular tidak tergantikan |
|---|---|---|
| **Daftar (jalan per beasiswa)** = fitur utama | Bisa kasih checklist umum | Langkah sesuai syarat beasiswa itu (flag esai/tes/wawancara, tahapan riset), progres tersimpan, tenggat, langkah berikutnya selalu jelas |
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
5. **Sinyal komunitas (network effect):** "N mentee dengan jurusan mirip lagi menyiapkan ini", "yang lolos administrasi tahun lalu biasanya ...". Hanya agregat anonim.
6. **Minta feedback di momen tepat** (selesai langkah, setelah pakai AI, setelah catat hasil): 1 ketukan.

### 4.5 Memastikan user paham & benar-benar memakai langkah
- Setiap langkah: **1 tujuan, 1 contoh, 1 tombol**. "Kenapa penting" dilipat.
- **Paham = ada output tersimpan** (cerita, blok esai, berkas dicentang), bukan sekadar membaca.
- **Definition of done langkah terlihat** (apa yang harus ada supaya selesai).
- **Ukur:** completion rate per langkah, waktu macet per pertanyaan, tombol "Bingung?" per langkah -> Aqilah merevisi copy langkah terburuk tiap minggu.

---

## 5. User flow (kondisi kode per 2026-12-07)

```mermaid
flowchart TD
  A[Landing /] -->|Profiling Kilat tanpa login| B[Daftar akun / Google]
  B --> C[Verifikasi email] --> D[Persetujuan S&K /persetujuan]
  D --> E[Profiling 8 langkah /profiling +30 Diamond]
  E --> F[Beasiswa /scholarships: Pilihanku, Rekomendasi, Semua]
  F -->|centang, batas Gratis 2 / Pro 7| G[Daftar /dashboard: jalan per beasiswa]
  G --> S1[1 Baca Syarat: detail beasiswa #syarat]
  S1 --> S2[2 Persiapkan Berkas /jalur/id/berkas]
  S2 --> C1{Butuh esai atau wawancara?}
  C1 -->|ya| K1[Ceritain Pengalaman /kenali-diri STAR+L x5, pilih jagoan]
  K1 --> K2[Jadikan Cerita yang Nyambung SWOT+Ikigai l2]
  K2 --> K3[Kamu Mau Jadi Apa? Arah l3a + Kontribusi l3b]
  K3 --> J1
  C1 -->|tidak| J4
  subgraph Khusus beasiswa
    J1[Tulis Esai /jalur/id/esai - Pro]
    J2[Skor Bahasa /jalur/id/tes]
    J3[Latihan Wawancara l5]
    J4[Ambil Paket Daftar /jalur/id/paket]
    J5[Daftar di situs resmi & Catat Hasil /jalur/id]
    J1 --> J2 --> J3 --> J4 --> J5
  end
  J5 -->|hasil tahap = data outcome| F
```

**Pendukung di sekitar jalur utama:** Latihan (Try Out, Tes IQ), Game (+ Arena), Toko (Pro, Diamond, voucher, Lucky Draw), Pengaturan (Profil Diri, CV, Event, Setoran Berkas, paket, tampilan, Panduan, Bantuan), lonceng + banner promo, badge Diamond/EXP + misi, tombol Mentor AI + Laporkan melayang, tur produk, small win, perayaan layar penuh, musik ambience, SFX.

**Usulan alur baru Fase 1 (menunggu persetujuan desain Farhan):**
1. Cek syarat (aku memenuhi atau belum, per syarat, termasuk semester)
2. Siapkan berkas (terisi otomatis dari Rumah Data)
3. Skor bahasa (bila diminta)
4. Esai / motlet (bila diminta): **langsung terbuka**; bahan cerita muncul di dalam langkah esai sebagai bantuan ("butuh bahan? ceritain 1 pengalaman"), bukan gerbang di depan
5. Latihan wawancara (bila diminta), memakai bahan yang sama
6. Ambil Paket Daftar -> daftar di situs resmi -> catat hasil

**Visual lengkap (HTML):** lihat artifact "Skular V2: Samakan Pikiran & Rencana Perapihan" (link dikirim di chat 2026-12-07).

---

## 6. Temuan audit (2026-12-07, dari kode `staging`)

**Skala:** ~85 komponen Livewire, 102 service, 116 migration (~85 tabel), 12 agent AI, admin 38 resource + 5 halaman + 19 widget dalam 10 grup menu, 5 role.

1. **Jalur utama tersebar di ~12 halaman** untuk satu beasiswa (Daftar -> detail #syarat -> berkas -> kenali-diri -> editor pengalaman 8 bagian -> gambaran langkah -> tanya/{key} -> profil-diri -> esai -> tes -> paket -> jalur). Banyak pindah halaman = loading + hilang arah.
2. **"Manajemen Database" user tercecer:** Profil Diri, CV, Setoran Berkas (di Pengaturan), Kenali Diri. Belum ada satu "Rumah Data" yang terasa sebagai aset user.
3. **Kebisingan di sekitar inti:** >12 lapisan melayang/pop-up/gamifikasi/monetisasi bersaing dengan langkah utama. Bertentangan dengan "emak-emak bisa pakai".
4. **Monetisasi berlapis:** Pro, Max (segera), Diamond (harga Pro, 2x non-Pro), voucher, referral, 2 Lucky Draw, penyelamat, nudge, voucher kejutan, event Diamond, misi, Arena, Tukar Diamond. Sulit dijelaskan dalam 1 kalimat. (Cek biaya AI/coach sebelum mengubah harga.)
5. **Tracking perilaku:** `page_views` (pihak pertama, bagus) + `activity_logs` 28 event yang mayoritas era modul/Try Out/IQ. **Belum ada event level-langkah untuk jalur utama** (buka langkah, macet, tinggalkan, AI dipakai vs ditulis ulang, paket diekspor, klik ke situs resmi). Progres jalur hanya terbaca tidak langsung dari `xp_events`.
6. **Feedback tersurat terpecah 6 kanal** (tiket Bantuan, aduan info beasiswa, rating kecocokan, masukan Live Mentor, masukan modul lama, masukan event). Belum ada tombol 1-ketuk "Bingung?/Berguna?" per langkah.
7. **Insight terbelah** antara `/admin` dan dashboard.skularship.com; belum ada digest harian yang langsung jadi daftar perbaikan.
8. **AI belum punya knowledge Skular bersama:** agent membaca prompt + halaman scrape + data user. Belum ada knowledge per beasiswa yang sudah di-QC (masukan Aqilah) yang dipakai semua agent, dan belum ada eval set (pertanyaan emas) sebelum rilis. Risiko reverse-thinking #2.
9. **Role tidak cocok dengan tim nyata:** 5 role (Super Admin, Co-Admin, Staff Divisi, Staff Modul tanpa permission, Admin Product) untuk 3 orang. Staff Divisi ~ duplikat Admin Product.
10. **Sisa kurikulum modul lama** masih hidup di kode/admin (Fase, Modul, Praktik, Quick Question, Checkpoint, `/akses-gratis`, Brainstorming) walau mentee tidak memakainya.
11. **Dokumentasi drift:** `docs/product-blueprint.md` masih menulis "Koin belum ada" dan "maks 5 beasiswa" (kode: Diamond ada, batas 2/7/12 di `config/plans.php`). `docs/routes.md` masih menyebut `/kenali-diri/jagoan` sebagai halaman (sekarang redirect).
12. **QA otomatis ke staging terblokir** oleh proteksi bot kita sendiri (`BlockAbusiveBots`). Solusi (2026-12-07): token `BOT_QA_TOKEN` + crawler `tests/Qa/crawl.mjs` (lihat bagian 9).
13. **Akar "kenapa harus cerita dulu":** `scholarships.requires_essay` default `true` (migration 2026-12-04), jadi hampir semua beasiswa dianggap butuh esai -> 3 langkah cerita selalu muncul; lalu leg Esai di Daftar **terkunci sampai 3 langkah cerita selesai** (`JourneyService::path()`, `$story_done`). Halaman esai sendiri tidak terkunci (hanya Pro). Perbaikan = Fase 1 + QC flag syarat oleh Aqilah.
14. **Halaman login/daftar/lupa password masih bahasa Inggris** ("Log in", "Forgot your password?", "Sign up") karena `APP_LOCALE=en`. Diperbaiki 2026-12-07 (copy langsung Indonesia di view auth).
15. **QA crawler pertama (halaman publik staging):** landing di HP butuh ~9 detik sampai jaringan tenang, Beasiswa ~6,6 detik; tautan kecil di footer (<32px) di HP. Halaman login belum dicek (butuh akun uji).
16. **Batas sesi cloud:** sesi Claude di cloud tidak bisa mengunduh paket PHP dari GitHub (akses GitHub dibatasi ke repo skular), jadi `composer install` dan `composer test` tidak bisa jalan di sini. Perubahan PHP dari sesi cloud wajib dites dulu oleh Rafi (`composer test`) atau dikerjakan dari Claude Code di laptop.

---

## 7. Rencana perapihan (draft, urut user flow, fitur utama dulu)

Setiap fase memakai kartu blueprint: **Mentee | Admin + role | Tangga (Gratis/Pro/Diamond) | Sinyal | Moat | Aturan | Tes**, dan selesai dengan QA HP+desktop.

| Fase | Isi | Hasil yang bisa dicek |
|---|---|---|
| **0. Fondasi** | File konteks + log update (selesai), QA crawler lokal semua halaman mentee (HP 390px + desktop, deteksi tumpang tindih/overflow/error), daftar bug | Laporan bug berperingkat |
| **1. Pilih -> Syarat -> Berkas** | Info beasiswa dengan badge "Dicek tim" (status Learned), antrean QC Aqilah, berkas dalam satu layar | Kesesuaian langkah >= 80% untuk beasiswa teratas |
| **2. Cerita -> Nyambung -> Mimpi** | Kurangi lompatan halaman (sheet/lipatan + `wire:navigate`), contoh 1 per langkah, AI dengan knowledge | Completion rate langkah 1-3 naik |
| **3. Esai/Tes/Wawancara -> Paket -> Kirim & Hasil** | Paket Daftar jadi pusat "export & submit", catat hasil = outcome data, carry-over ke beasiswa berikutnya | Jumlah paket diekspor & hasil dicatat |
| **4. Rumah Data** | Satu tempat "Data Saya": profil, CV, berkas, bank cerita, plus kontrol "yang Skular tahu tentangmu" | User menemukan datanya dalam 1 klik |
| **5. Admin per role + iterasi harian** | Beranda admin per role (Farhan/Rafi/Aqilah), event langkah + tombol "Bingung?", digest harian -> usulan perbaikan | Digest pagi berisi 5 masalah teratas |
| **6. Bersih-bersih** | Rapikan lapisan melayang & monetisasi (keputusan Farhan), arsipkan kode modul lama, perbaiki doc drift | Navigasi & layar inti lebih sepi |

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

Keputusan lama yang masih berlaku ada di `AGENTS.md` (aturan 1-22, tiap aturan bertanggal "keputusan Farhan").

**Menunggu Farhan:**
1. Setujui usulan alur baru Fase 1 (bagian 5): Esai langsung terbuka, bahan cerita pindah ke dalam langkah esai/wawancara.
2. Kalimat pesan final (4.1).
3. Role admin disederhanakan jadi 3 beranda (CEO/Produk, Teknis, Konten)?
4. Seberapa jauh monetisasi disederhanakan (temuan 4)?

---

## 9. Status & langkah berikutnya

- **2026-12-07 (siang):** audit kode selesai, file konteks + log update dibuat, visual flow dipublikasikan.
- **2026-12-07 (malam), Fase 0 jalan:** aturan push -> `staging`; jalur QA staging (`BOT_QA_TOKEN` di `config/bots.php`, header `X-Skular-QA`); crawler `tests/Qa/crawl.mjs` (HP 390px + desktop: status, error, tumpang tindih, melebar, terpotong, lambat, target kecil; laporan `qa-report/report.md`); copy halaman auth jadi Indonesia.
- **Butuh Rafi di server staging (sekali):** (1) isi `BOT_QA_TOKEN=<rahasia acak>` di `.env` staging lalu `php artisan config:cache`; (2) `php artisan skular:qc-account` (cetak password akun uji `qc.mentee@skular.test`); (3) `composer test` untuk commit PHP dari sesi cloud (temuan 16). Token + password disimpan Farhan/Rafi, jangan ditulis di repo.
- **Berikutnya:** crawl penuh staging dengan akun uji -> daftar bug berperingkat -> perbaiki; desain Fase 1 setelah Farhan setuju (Menunggu no. 1).
