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
