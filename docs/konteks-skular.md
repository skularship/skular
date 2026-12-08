# Konteks Skular (file hidup untuk melanjutkan di chat lain)

**Versi konteks:** 1.7 | **Diperbarui:** 2026-12-08 (mega-proyek P1-P6: V2.11.0-V2.15.0, semua objektif V2 punya fondasi) | **Pemilik:** Farhan (CEO + Design System)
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
5. **Sinyal komunitas (network effect):** "N mentee dengan jurusan mirip lagi menyiapkan ini", "yang lolos administrasi tahun lalu biasanya ...". Hanya agregat anonim.
6. **Minta feedback di momen tepat** (selesai langkah, setelah pakai AI, setelah catat hasil): 1 ketukan.

### 4.5 Memastikan user paham & benar-benar memakai langkah
- Setiap langkah: **1 tujuan, 1 contoh, 1 tombol**. "Kenapa penting" dilipat.
- **Paham = ada output tersimpan** (cerita, blok esai, berkas dicentang), bukan sekadar membaca.
- **Definition of done langkah terlihat** (apa yang harus ada supaya selesai).
- **Ukur:** completion rate per langkah, waktu macet per pertanyaan, tombol "Bingung?" per langkah -> Aqilah merevisi copy langkah terburuk tiap minggu.

---

## 5. User flow (kondisi kode per 2026-12-07, V2.3.0)

```mermaid
flowchart TD
  A[Landing /] -->|Profiling Kilat tanpa login| B[Daftar akun / Google]
  B --> C[Verifikasi email] --> D[Persetujuan S&K /persetujuan]
  D --> E[Profiling 8 langkah /profiling +30 Diamond]
  E --> F[Beasiswa /scholarships: Pilihanku, Rekomendasi, Semua]
  F -->|centang, batas Gratis 2 / Pro 7| G[Daftar /dashboard: Langkah hari ini + ringkasan semua pilihan]
  G --> S1[1 Cek Kecocokanmu: hasil cocok + yang kurang + benefit di lembar Daftar]
  S1 -->|Kurang Cocok| F
  S1 --> S2[2 Persiapkan Berkas /jalur/id/berkas]
  S2 --> T{Tahapan asli beasiswa: scholarship_steps, flag requires_* cadangan}
  subgraph Tahapan seleksi sesuai urutan aslinya
    J1[Tulis Esai /jalur/id/esai - Pro]
    J2[Skor Bahasa /jalur/id/tes]
    J3[Latihan Wawancara l5, selalu terbuka]
    J6[Siapkan Tahap Lainnya: LGD, psikotes, info saja]
  end
  T --> J1 & J2 & J3 & J6
  J1 & J3 -.->|pintasan kecil, tidak mengunci| K[Butuh bahan cerita? Kenali Diri STAR+L, l2, l3a/l3b]
  J1 & J2 & J3 & J6 --> J4[Ambil Paket Daftar /jalur/id/paket]
  J4 --> J5[Daftar di situs resmi & Catat hasil per tahap asli /jalur/id]
  J5 -->|hasil tahap = data outcome| F
  R[Rumah Data /data-saya: profil, cerita, CV, berkas, skor] -.->|isi sekali, dipakai semua beasiswa| G
```

**Pendukung di sekitar jalur utama:** Latihan (Try Out, Tes IQ), Game (+ Arena), Toko (Pro, Diamond, voucher, Lucky Draw), Pengaturan (Profil Diri, CV, Event, Setoran Berkas, paket, tampilan, Panduan, Bantuan), lonceng + banner promo, badge Diamond/EXP + misi, tombol Mentor AI + Laporkan melayang, tur produk, small win, perayaan layar penuh, musik ambience, SFX.

**Desain Langkah v2 (logika disetujui Farhan 2026-12-07, implementasi Fase 1):**

```mermaid
flowchart LR
  P[Profil sekali isi] --> M{Cocok? syarat + benefit}
  M -->|belum cocok| R[Solusi: yang kurang apa + rekomendasi lain]
  M -->|cocok| T[Tahapan seleksi asli beasiswa itu, urut + jadwal]
  T --> A[Administrasi / berkas: Setoran Berkas sekali upload]
  T --> Te[Tes: skor yang dimiliki + Try Out]
  T --> E[Esai / motlet: editor + bahan cerita di dalamnya]
  T --> W[Wawancara: latihan + bahan cerita]
  T --> L[Tahap lain: LGD, psikotes, rekomendasi, dll.]
  A & Te & E & W & L --> K[Paket Daftar -> daftar di situs resmi -> catat hasil per tahap]
  K -->|data dipakai ulang| T2[Beasiswa berikutnya sudah sebagian siap]
```

| Bagian | Sekarang di kode | Jadi |
|---|---|---|
| Langkah 1 | (sebelum V2.2.0) "Baca syarat" (tautan ke detail #syarat, dicentang manual) | **Cek kecocokan**: syarat dicek otomatis dari profil + benefit ringkas; status Cocok / Kurang X (dengan tombol solusi) |
| Urutan langkah | (sebelum V2.1.0) Legs tetap dari flag `requires_*` (default `true`) | **Urut tahapan asli** dari `scholarship_steps` (`position`, `kind` berkas/tes/esai/wawancara/lainnya/kirim, `timing`); flag hanya cadangan bila tahapan belum ada |
| Cerita (Kenali Diri) | (sebelum V2.1.0) 3 langkah bersama di depan, Esai terkunci sampai selesai | Alat bantu **di dalam** tahap esai/wawancara, tidak mengunci apa pun; progresnya tetap tersimpan (aturan 9) |
| Banyak beasiswa | (sebelum V2.3.0) Satu jalan per beasiswa, pindah lewat switcher | Ringkasan semua pilihan di kolom samping Daftar: progres, langkah berikutnya, tenggat (V2.3.0) + Rumah Data `/data-saya` |
| North Star | `percent` dari legs + funnel Ringkasan admin (V2.3.0: daftar -> profiling -> pilih -> cek kecocokan -> mulai berkas -> Paket Daftar -> kirim -> bayar) | Completion = tahap selesai / tahap beasiswa itu, + snapshot harian (belum) |

**Tes ChatGPT:** AI biasa bisa menyebut tahapan umum. Tidak bisa: mencocokkan syarat dengan profil tersimpan di banyak beasiswa sekaligus, memakai ulang berkas/skor/cerita lintas beasiswa, melacak status tiap tahap + tenggat banyak beasiswa, dan belajar dari hasil tahap mentee lain. **Lolos, dengan syarat data tahapan & syarat dicek Aqilah.**

**Visual lengkap (HTML):** lihat artifact "Skular V2: Samakan Pikiran & Rencana Perapihan" (link dikirim di chat 2026-12-07).

---

## 6. Temuan audit (2026-12-07, dari kode `staging`)

**Skala:** ~85 komponen Livewire, 102 service, 116 migration (~85 tabel), 12 agent AI, admin 38 resource + 5 halaman + 19 widget dalam 10 grup menu, 5 role.

1. **Jalur utama tersebar di ~12 halaman** untuk satu beasiswa (Daftar -> detail #syarat -> berkas -> kenali-diri -> editor pengalaman 8 bagian -> gambaran langkah -> tanya/{key} -> profil-diri -> esai -> tes -> paket -> jalur). Banyak pindah halaman = loading + hilang arah.
2. **"Manajemen Database" user tercecer:** Profil Diri, CV, Setoran Berkas (di Pengaturan), Kenali Diri. Belum ada satu "Rumah Data" yang terasa sebagai aset user. **Selesai V2.3.0:** `/data-saya` (Rumah Data) + kartu di Daftar.
3. **Kebisingan di sekitar inti:** >12 lapisan melayang/pop-up/gamifikasi/monetisasi bersaing dengan langkah utama. Bertentangan dengan "emak-emak bisa pakai".
4. **Monetisasi berlapis:** Pro, Max (segera), Diamond (harga Pro, 2x non-Pro), voucher, referral, 2 Lucky Draw, penyelamat, nudge, voucher kejutan, event Diamond, misi, Arena, Tukar Diamond. Sulit dijelaskan dalam 1 kalimat. (Cek biaya AI/coach sebelum mengubah harga.)
5. **Tracking perilaku:** `page_views` (pihak pertama, bagus) + `activity_logs` 28 event yang mayoritas era modul/Try Out/IQ. **Belum ada event level-langkah untuk jalur utama** (buka langkah, macet, tinggalkan, AI dipakai vs ditulis ulang, paket diekspor, klik ke situs resmi). Progres jalur hanya terbaca tidak langsung dari `xp_events`.
6. **Feedback tersurat terpecah 6 kanal** (tiket Bantuan, aduan info beasiswa, rating kecocokan, masukan Live Mentor, masukan modul lama, masukan event). Belum ada tombol 1-ketuk "Bingung?/Berguna?" per langkah. **2026-12-08 (Farhan: belum ada mentee yang lapor lewat tombol, semua manual ke WA Farhan):** akar masalah = tidak ada balasan balik ke mentee, bingkai "lapor bug", ikon bendera tidak jelas, dan jalan pintas WA di dalam sheet. **T1 selesai (V2.4.0):** tombol jadi *Tanya / lapor* (tiket dulu, lalu WA membawa nomor tiket) + "Langkah ini jelas? Jelas / Bingung" di tiap lembar langkah Daftar (`step_feedbacks`), masuk daftar keluhan dashboard tim. **T2 selesai (V2.5.0):** cek otomatis (terbukti/pola/diteruskan/ragu), pemilahan + jawaban pertama AI, balasan admin, *Laporanmu* + titik balasan, Kebijakan Privasi 1.8. **T3 fondasi selesai (V2.6.0):** antrean `/agent/support` (token) + lapor balik + panduan `docs/agent-perbaikan-malam.md`; aktif setelah token diisi di server dan jadwal malam dibuat.
7. **Insight terbelah** antara `/admin` dan dashboard.skularship.com; belum ada digest harian yang langsung jadi daftar perbaikan.
8. **AI belum punya knowledge Skular bersama:** agent membaca prompt + halaman scrape + data user. Belum ada knowledge per beasiswa yang sudah di-QC (masukan Aqilah) yang dipakai semua agent, dan belum ada eval set (pertanyaan emas) sebelum rilis. Risiko reverse-thinking #2.
9. **Role tidak cocok dengan tim nyata:** 5 role (Super Admin, Co-Admin, Staff Divisi, Staff Modul tanpa permission, Admin Product) untuk 3 orang. Staff Divisi ~ duplikat Admin Product.
10. **Sisa kurikulum modul lama** masih hidup di kode/admin (Fase, Modul, Praktik, Quick Question, Checkpoint, `/akses-gratis`, Brainstorming) walau mentee tidak memakainya. **Diarsipkan 2026-12-08:** pintu masuk terakhir (`/modules/{id}`, `/akses-gratis`) mengalihkan ke Daftar (`MODULE_PLAYER_ENABLED`); kode, data, dan test tetap ada.
11. **Dokumentasi drift:** `docs/product-blueprint.md` masih menulis "Koin belum ada" dan "maks 5 beasiswa" (kode: Diamond ada, batas 2/7/12 di `config/plans.php`). `docs/routes.md` masih menyebut `/kenali-diri/jagoan` sebagai halaman (sekarang redirect). **Selesai V2.3.0** (blueprint, routes, README, architecture, Kebijakan Privasi 1.7).
12. **QA otomatis ke staging terblokir** oleh proteksi bot kita sendiri (`BlockAbusiveBots`). Solusi (2026-12-07): token `BOT_QA_TOKEN` + crawler `tests/Qa/crawl.mjs` (lihat bagian 9).
13. **Akar "kenapa harus cerita dulu":** `scholarships.requires_essay` default `true` (migration 2026-12-04), jadi hampir semua beasiswa dianggap butuh esai -> 3 langkah cerita selalu muncul; lalu leg Esai di Daftar **terkunci sampai 3 langkah cerita selesai** (`JourneyService::path()`, `$story_done`). Halaman esai sendiri tidak terkunci (hanya Pro). Perbaikan = Fase 1 + QC flag syarat oleh Aqilah.
14. **Halaman login/daftar/lupa password masih bahasa Inggris** ("Log in", "Forgot your password?", "Sign up") karena `APP_LOCALE=en`. Diperbaiki 2026-12-07 (copy langsung Indonesia di view auth).
15. **QA crawler pertama (halaman publik staging):** landing di HP butuh ~9 detik sampai jaringan tenang, Beasiswa ~6,6 detik; tautan kecil di footer (<32px) di HP. Halaman login belum dicek (butuh akun uji).
16. **Batas sesi cloud:** sesi Claude di cloud tidak bisa mengunduh paket PHP dari GitHub (akses GitHub dibatasi ke repo skular), jadi `composer install` dan `composer test` tidak bisa jalan di sini. **Teratasi 2026-12-08:** paket diunduh lewat mirror Composer (persetujuan Farhan), suite penuh bisa dijalankan di sesi cloud. Perubahan PHP dari sesi cloud wajib dites dulu oleh Rafi (`composer test`) atau dikerjakan dari Claude Code di laptop.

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
| 2026-12-07 | Logika desain Langkah: tepat (syarat & benefit cocok) -> cepat (tahapan seleksi asli) -> banyak (data dipakai ulang). Cerita hanya alat bantu esai/wawancara | Farhan |
| 2026-12-07 | Login/daftar: Google dulu, form email disembunyikan di balik tautan kecil (akun email lama tetap bisa masuk) | Farhan |
| 2026-12-07 | Training/evaluasi AI Skular memakai AI Skular langsung (OpenRouter, model dari `config/ai.php`). Kunci disimpan sebagai network secret environment cloud, tidak pernah di repo | Farhan |
| 2026-12-08 | QA per user flow: perbaiki sendiri otomatis, A1 (landing -> profiling) lalu A2 (Beasiswa -> Daftar -> Paket) lalu A3 (Toko -> bayar) | Farhan |
| 2026-12-08 | Fase B (bersih-bersih) berurutan: C (arsipkan modul lama), A (lapisan melayang), lalu B (monetisasi) | Farhan |
| 2026-12-08 | Sistem feedback 3 tahap: T1 feedback masuk sistem (tiket dulu baru WA, "Bingung?" per langkah), T2 triage AI + cek otomatis + balasan ke mentee, T3 AI Agent malam memperbaiki laporan terbukti di `staging` lalu manusia menyetujui. Pop-up kode diskon (ProNudge) dibiarkan | Farhan |
| 2026-12-08 | *Taruh di Skular* untuk akun Gratis: opsi B, gratis sampai 3 berkas (`plans.free.vault_files`), selebihnya Pro; pakai ulang berkas selalu gratis | Farhan |
| 2026-12-08 | Langkah mengikuti urutan asli seleksi (wawancara/tes seleksi/LGD setelah kirim), riset beasiswa sekali per beasiswa tapi maksimal (booklet dibaca), setiap data AI bersumber, Daftar punya 2 tampilan (Jalan default, Simpel) dengan saklar + tracking, centang berkas memberi pilihan simpan sendiri / taruh di Skular | Farhan |
| 2026-12-07 | Kerjakan seluruh Jalur Inti sekaligus (Informasi Beasiswa, Langkah, Rumah Data, Bantuan AI, Export & Submit), QC agent 3 putaran (catat -> perbaiki -> ulangi), push `staging`, Farhan hanya lihat hasil akhir | Farhan |

Keputusan lama yang masih berlaku ada di `AGENTS.md` (aturan 1-22, tiap aturan bertanggal "keputusan Farhan").

**Menunggu Farhan:**
1. Cara menjalankan test PHP untuk Fase 1 (temuan 16): Rafi, laptop Farhan (Claude Code desktop), atau sambungkan laptop ke sesi cloud (Remote Control).
2. Role admin disederhanakan jadi 3 beranda (CEO/Produk, Teknis, Konten)?
3. Seberapa jauh monetisasi disederhanakan (temuan 4)?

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
  - **Butuh keputusan Farhan:** kalimat "angka gabungan anonim bisa tampil ke mentee lain" di Kebijakan Privasi berikutnya; menu admin per role belum dipangkas (baru dasbor).
- **Berikutnya:** (2) antrean QC Aqilah untuk tahapan + flag syarat (kesesuaian langkah >= 80%); (3) snapshot harian completion rate + event per langkah (buka, macet, ekspor, klik situs resmi); (4) crawl penuh staging dengan akun uji -> daftar bug berperingkat; (5) keputusan monetisasi + role (Menunggu Farhan).
