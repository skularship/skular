# Serah terima: Database Beasiswa Gelombang 2 (Tugas 1 dan Tugas 2)

Status per 11 Desember 2026. Baca ini sebelum melanjutkan pekerjaan data beasiswa. Aturan teknis riset AI ada di
`docs/riset-beasiswa-ai.md` (bagian 11-12), rencana dan keputusan Farhan ada di Claude Doc
"Rancangan Proyek: Database Beasiswa Gelombang 2" (bagian *Status Tugas 2*).

## 1. Dua tugas, dengan bahasa sederhana

**Aturan Farhan yang berlaku untuk keduanya:**
- Jangan menambah beasiswa yang sudah ada (cek nama, alias, tautan resmi). Tidak boleh dobel.
- Yang sudah diperiksa admin (rating admin 3+) tidak diubah lagi. Rating admin 1-2 = admin mempersilakan riset ulang.
- Teliti dan akurat nomor 1: hanya sumber resmi (situs penyelenggara, kampus, kementerian, kedutaan). Agregator
  (schoters, indbeasiswa, dsb.) tidak pernah dipakai sebagai sumber.
- Semua langsung ke branch `staging`.

**Tugas 1: menambah program baru yang belum ada di Skular.** Program beasiswa populer yang belum punya baris
dicari dari sumber resmi, ditulis ke `database/data/scholarships/curated.json` dengan kunci `create`, lalu dipasang
`php artisan scholarships:apply-curated --create --only=<slug>`. Selesai di batch 1-7 (V2.26-V2.29): 53 entri
`create` (LPDP, Fulbright, AAS, GKS, KAIST, DAAD, Manaaki, Knight-Hennessy, TaiwanICDF, KJMU, Yenching, Jardine,
dll.). Penjaga duplikat: `names`, `exact_names`, `distinct`, `related`, `only_levels`.

**Tugas 2: melengkapi baris lama yang datanya belum terverifikasi.** Beasiswa yang sudah ada di staging tetapi di
luar 50 beasiswa teratas (yang sudah di-QC) disusun ulang dari sumber resmi: syarat, besaran dana, tahapan, berkas,
dan kutipan sumber. Antrean diambil dari tombol admin *Unduh antrean Tugas 2 (CSV)*. Entri ditulis ke
`curated.json` tanpa `create` (hanya memperbarui baris yang ada) dan dipasang lewat migration per batch.

## 2. Yang sudah berhasil

| Batch | Versi | Migration | Isi |
| --- | --- | --- | --- |
| Tugas 1, batch 1-7 | V2.26-V2.29 | `2026_12_2x_*` | 53 program baru |
| Tugas 2, A-D | V2.30.1-V2.30.4 | `2026_12_29_1x0000_*` | program teratas di CSV (Gudang Garam, BSI Unggulan, OSC, BRILiaN, BAZNAS-Muhammadiyah, dll.) |
| E | V2.30.5 | `2026_12_29_170000` | 24 baris: Fast Retailing, JISPA, BAZNAS DIY, LPDP-France, ACYLS, China-AUN, SEARCA, Berani Cerdas Sulteng, Elemenesia, Tut Wuri Handayani, IASP |
| F | V2.30.6 | `2026_12_29_180000` | 15 baris: KIP Kuliah D3/D4/S1, ADik, Perintis, GKS-U, u-Go, Mahaghora, Astra Politeknik |
| G | V2.30.7 | `2026_12_29_190000` | 16 baris: Bakti BCA, Amartha STEAM, Arryman, MTCP, SCG Sharing the Dream, BeSMART Surabaya, Cendekia BAZNAS, NL Scholarship S1 |
| H | V2.30.8 | `2026_12_29_200000` | 10 baris: Latvia S1-S3, Danish Government, TIPP Thailand, Pembangunan Jaya IPB, Kartu Sarjana Jepara, GrabScholar, SEMESTA, Ernst Mach |
| I + J | V2.30.9-10 | `2026_12_29_210000`, `220000` | KAIST S1/S2/S3, MEXT S1, Danish S1 |

Hasil: **218 dari 431 baris** antrean Tugas 2 kini berisi data bersumber; `curated.json` berisi 151 entri.
Setiap batch lulus `tests/Feature/Scholarship` (267 test).

## 3. Bottleneck dan yang sudah dicoba tapi belum tuntas

- **Situs hanya JavaScript / menolak bot** (konten tidak ada di HTML): Gratispol Kaltim, Gojek, BSI Scholarship
  (Inspirasi, Berdampak, Afirmasi, Maslahat), Slovakia (wizard JS), Italia MAECI, IFI SSHN/France Excellence (hash
  route), Kazakhstan, Azerbaijan, Mesir, Serbia (beranda saja), Brunei MFA, Bakti Nusa, Kalla (124 B), Mega Syariah
  (403), Telkomsel, ITSB, Prima Bankaltimtara, DataPrint, Paragon, Rotary.
- **Koneksi diputus situsnya** (bukan proxy, jangan diulang): KOICA, education.gov.au (RTP), kepriprov,
  sobatkesra.riau, beasiswa.kemendikbud / beasiswa.kemendikdasmen (BPI, Indonesia Maju), dli.ac.id, isif.co.id,
  suppliers.thiess.co.id, beasiswainovasinegeri.org.
- **Data sebagian** (sudah dipasang dengan keyakinan rendah/sedang): GrabScholar (syarat S1 tidak terbaca),
  Cendekia BAZNAS (hanya ringkasan), Latvia dan Ernst Mach (besaran bulanan di tabel/halaman lain), KAIST
  pascasarjana (halaman Timeline gagal), Danish (tergantung kampus).
- **Siklus belum terbit:** GOI-IES Irlandia 2027, VLIR-UOS ICP Connect (kelayakan WNI belum jelas). Cek Januari 2027.
- **Batas jaringan sesi cloud:** host baru harus diizinkan lewat `update_environment` (maks 20 tambah + 20 hapus per
  panggilan, total sekitar 128 host). Jangan mencari isi yang sama di host lain bila host diblokir.
- **Pencocokan beda jenjang:** program untuk siswa kelas 12 hanya boleh diperluas ke baris D3/D4/S1 bila entri punya
  `school_grades` atau `max_graduate_years` (lihat `ScholarshipMatchingService::gradeFit()`); tanpa itu mahasiswa
  aktif akan terlihat cocok. Contoh yang sengaja tidak diperluas: SDM Sawit, MOE Taiwan S1, OSC S1.

## 4. Yang belum dikerjakan

1. **176 baris aktif tanpa data** (daftar lengkap: `database/data/scholarships/tools/queue/groups.txt`, baris
   dengan angka depan 0). Dikelompokkan untuk admin di Claude Doc:
   - Tidak terlacak / hanya Instagram atau bit.ly -> sarankan *Jadikan draf*: Tiebymin, Supersemar, Bukalapak, PPA,
     BNI Reguler, Cargill, Yayasan Salim, Charoen Pokphand, Bantuan Belajar Mahasiswa, Mandala Finance, XL Future
     Leader, Erlangga, Talenta Indonesia, Adaro, MPM Berbagi, Satu Keluarga Satu Sarjana Bali, AMgala, Beasiswa untuk
     Negeri, Maudy Ayunda Foundation, Sinergi DDTC Jentera.
   - Jenjang tidak ada di sumber -> *Jadikan draf* baris itu: KJMU S2/S3, Cendekia BAZNAS Luar Negeri, Pembangunan
     Jaya D4, Grab Kuliah D4, Orbit D4, YBM BRI D4.
   - Situs tidak terbaca otomatis -> cek manual tim, unggah booklet, atau riset AI harian (`scholarships:research`).
2. **37 baris draf/arsip** tidak diriset (memang tidak tampil ke mentee).
3. Keputusan admin atas daftar *Jadikan draf* di atas (belum dilakukan; agent tidak menghapus/menyembunyikan baris).

## 5. Cara melanjutkan (resep)

Alat ada di `database/data/scholarships/tools/` (path di dalam skrip menunjuk ke scratchpad sesi lama; sesuaikan):

- `fetch.sh NAMA URL` -> simpan HTML/PDF + teks (`totext.py`, `pdftotext`).
- `wave2_batch3.py` -> helper `doc()`, `stage()`, `item()`, `check()` (tahap terakhir wajib `kirim` + kata
  "Pengumuman"; unit dana: bulan/semester/tahun/sekali/total). Batch lain mengimpor dari sini.
- `tugas2_<batch>.py curated.json` -> pola satu batch: `EXTEND` (tambah jenjang/nama), `EXACT` (`exact_names`),
  `NEW` (entri baru/diganti per slug).
- `t2_import.php` (impor CSV antrean ke SQLite cermin), `t2_queue.php` (hitung curated/similar/none),
  `t2_groups.php` (kelompokkan sisa per program -> `groups.txt`).

Alur per batch:
1. Riset dari situs resmi; setiap berkas wajib punya kutipan persis dari sumber (cek dengan normalisasi tanda baca).
2. Jalankan skrip batch, lalu dry-run di SQLite cermin:
   `php artisan scholarships:apply-curated --only=<slug> --only=<slug>` dan pastikan hanya baris yang dituju yang cocok.
3. `--apply` di cermin, lalu test di shell bersih (JANGAN ada `DB_DATABASE` cermin di env, RefreshDatabase akan
   menghapusnya): `vendor/bin/pest tests/Feature/Scholarship`.
4. Migration baru `apply_curated_tugas2_batch_<x>.php` (lewati saat `runningUnitTests()`, panggil
   `scholarships:apply-curated --apply --only=[...]`), entri `docs/log-update.md`, pint, commit, merge
   `origin/staging`, push `HEAD:staging`.
5. Jangan pernah menjalankan migrate/seed/tinker tulis ke `.env` (bisa menunjuk DB bersama).

## 6. Pengetahuan riset per sumber (ringkas)

- BCA: kriteria + jadwal di laman CSR, panduan/FAQ PDF di `pustaka.bca.co.id`.
- MTCP: panduan PDF + daftar negara di `mtcp.kln.gov.my/storage/scholarship/admin/...` (Indonesia no. 58).
- TIPP: panduan dan daftar negara di `image.mfa.go.th` (Indonesia = dukungan penuh); tenggat lewat kedutaan.
- VIAA Latvia: Indonesia kelompok II; detail di `/en/studies`, tabel besaran tidak ikut di HTML.
- Study in Denmark: `/study-options/scholarships` (bukan `/how-to-apply/...`).
- OeAD: `www.oead.at` mengalihkan ke `oead.at` (izinkan host tanpa www); FAQ ASEA-UNINET berisi syarat lengkap.
- KAIST pascasarjana: `/intl-graduate/FinancialSupport/Scholarship/KAISTScholarship` dan `/Admission/Eligibility`.
- BeSMART Surabaya: pengumuman PDF `besmart.surabaya.go.id/files/pengumuman.pdf` (nomor surat, jadwal, berkas).
- IPB Kemahasiswaan: info beasiswa mitra per pembukaan (Pembangunan Jaya).
- Pemkab Jepara: berita resmi `berita.jepara.go.id` dipakai sebagai sumber (Diskominfo).
- GrabScholar: halaman Next.js; tab kriteria S1 tidak ada di HTML.

## 7. Negara tujuan, double funding, disabilitas (V2.31.0, 2026-12-11)

- Kolom baru di `curated.json` `fields`: `destination_countries` (nama dari `config('regions.countries')`, ASCII,
  hanya bila program jelas di satu/beberapa negara; kosong untuk LPDP, Erasmus, Garuda LN, ADB, IsDB, SEARCA, CIMB),
  `double_funding` (`tidak_boleh`/`boleh`, hanya bila sumber menulisnya, mis. berkas "surat pernyataan tidak menerima
  beasiswa lain"), `disability_lane` (`true` bila ada jalur/kuota afirmasi disabilitas di samping jalur umum; bila
  KHUSUS disabilitas pakai `special_groups: ["disabilitas"]`).
- Aturan sebagian (mis. "kecuali KIP Kuliah" di Tanoto, "APBN/APBD lain" di KJMU/ADik, "bukan beasiswa pemerintah
  Tiongkok lain" di ACYLS) sengaja TIDAK diisi `tidak_boleh` karena pencocokan akan salah menolak; tulis di catatan.
- Migration `2026_12_30_100100` hanya menulis tiga kolom ini (bukan pasang ulang seluruh entri). Aturan double
  funding dan jalur disabilitas hanya ke baris bernama persis (`candidates()`), negara juga ke baris yang sama artinya.
- Saat menambah batch baru: isi tiga kolom ini sekalian bila sumbernya menyebut.

## 8. Audit audiens seluruh database (V2.32.0, 2026-12-11)

- `database/data/scholarships/audience.json`: kolom audiens (lingkup, negara tujuan, provinsi, kampus) untuk
  beasiswa DI LUAR `curated.json`, hanya bila negara/daerah/kampus jelas dari nama program dan situs resminya
  (`evidence` per entri). Dipasang `php artisan scholarships:apply-audience --apply` (dan sekali lewat migration
  `2026_12_30_110100`); tanpa `--apply` hanya laporan.
- Aturan: hanya kolom yang masih kosong; lingkup diganti hanya bila kosong atau belum dicek tim
  (`eligibility_source` bukan `admin`); baris yang dirating admin tidak disentuh; `"scope": "keduanya"` mengosongkan
  lingkup tunggal yang salah untuk program dalam + luar negeri (LPDP); setelah itu baris belum dicek tim yang punya
  negara tujuan tetapi masih "dalam negeri" dijadikan luar negeri.
- Hasil di salinan staging: 76 baris diisi dari entri, 17 lingkup diperbaiki, 0 nama tidak ketemu, 0 baris tidak
  konsisten tersisa. Sengaja tidak diisi (perlu riset resmi): negara SEARCA; provinsi Bestari, Prima Bankaltimtara,
  BAZNAS DIY S1, MDJ; kampus Pembangunan Jaya D4 dan YAPI IPB; lingkup BPI dan Beasiswa Indonesia Maju (sumber resmi
  2026 belum ketemu); double funding dan jalur disabilitas di luar curated.json (tidak ada sumber tertulis).
- CIMB ASEAN Scholarship (dicek tim) tetap "dalam negeri" walau negaranya Malaysia: perlu dicek admin.
- Daftar kampus untuk saran profiling: `database/data/institutions/indonesia.json` (173 kampus, disusun tim karena
  PDDikti/Kemendikdasmen tidak bisa dibuka dari lingkungan kerja) dan `world.json` (dibangun
  `tools/build_world.py` dari Hipo university-domains-list, MIT). Sekolah SMP/SMA belum punya daftar (teks bebas).

