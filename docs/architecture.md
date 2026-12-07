# Arsitektur Skular

Dokumen ini menjelaskan bagaimana request mengalir di Skular dan tiga alur utama: profiling, modul pembelajaran, dan penilaian AI. Untuk tabel lihat [`database.md`](database.md), untuk AI lihat [`ai-features.md`](ai-features.md), untuk route lihat [`routes.md`](routes.md).

## 1. Dua permukaan aplikasi

| Permukaan | Teknologi | Lokasi kode | Pengguna |
|---|---|---|---|
| Aplikasi mentee (publik) | Livewire 4 page components, Alpine, Blade | `app/Livewire`, `resources/views/livewire`, `routes/web.php` | Mentee (auth + verified) dan pengunjung (landing, FAQ) |
| Panel admin | Filament 5 di `/admin` | `app/Filament`, `app/Policies` | `super_admin`, `co_admin`, `staff_divisi`, `staff_modul` |

Keduanya memakai lapisan yang sama: **Service** di `app/Services` (di balik interface `app/Contracts`), **Model** Eloquent, dan **DTO** di `app/Data`.

## 2. Alur request

```mermaid
flowchart LR
    B[Browser] -->|GET halaman| R[routes/web.php<br/>Route::livewire]
    R --> MW[Middleware<br/>web, auth, verified,<br/>SecurityHeaders]
    MW --> LC[Komponen Livewire<br/>mount / render]
    LC -->|inject interface| S[Service<br/>app/Services]
    S --> M[(Model / DB)]
    S --> AI[Agent AI<br/>app/Ai/Agents]
    AI -->|model dari config/ai.php| OR[OpenRouter]
    LC --> V[Blade view<br/>resources/views/livewire]
    B -->|aksi wire:click / wire:model| LW[POST /livewire-*/update]
    LW --> LC
```

- Halaman mentee **tidak memakai controller**; controller hanya untuk Google OAuth, sitemap, health check, endpoint passkey, dan unduh bukti pendaftaran.
- Setiap aksi Livewire memvalidasi dan mengotorisasi ulang di server (state di browser tidak dipercaya).
- Panel admin melewati middleware Filament (`Authenticate`, `SetUpPanel:admin`) dan Shield policy di `app/Policies`.
- Bacaan kurikulum di-cache per versi dengan `ContentCache` (hanya scalar/array). Model Fase, Module, Scholarship, dan ModuleCoreSection memanggil `ContentCache::bump()` saat disimpan/dihapus.

## 3. Alur Beasiswa → profiling → rekomendasi → Daftar

Mentee baru tidak langsung diarahkan ke profiling. Setelah daftar (dan login bila profil belum lengkap) mentee mendarat di **Beasiswa** (`/scholarships`, satu halaman: Pilihanku, Rekomendasi, semua beasiswa), yang bisa dipakai penuh tanpa profiling. Kartu "Bingung pilih yang mana?" dengan tombol **Cari beasiswa yang cocok untukku** (`Scholarships\Index::findMatches()`, dicatat `match_cta_clicked`) membuka profiling; setelah profiling, bagian Rekomendasi (berbingkai, maks 6 kartu) muncul di halaman yang sama.

```mermaid
sequenceDiagram
    actor M as Mentee
    participant F as Fortify (register/login)
    participant I as Scholarships\Index
    participant W as Profiling\Wizard
    participant PS as ProfilingService
    participant SM as ScholarshipMatchingService
    participant SA as ScholarshipApplicationService
    participant D as Dashboard (Daftar)
    participant J as JourneyService

    M->>F: daftar / login
    F-->>M: RegisterResponse / LoginResponse → /scholarships<br/>(atau /dashboard bila profil lengkap)
    M->>I: lihat, cari & filter beasiswa (tanpa profiling)
    M->>I: "Cari beasiswa yang cocok untukku" → /profiling
    M->>W: isi 8 langkah (state Alpine + sessionStorage, tanpa request)
    M->>W: submit(answers) sekali di langkah terakhir
    W->>PS: complete(user, payload)
    PS->>PS: validasi ulang (ProfilingRules) + simpan dalam 1 transaksi
    W-->>M: redirect /scholarships#rekomendasi
    I->>SM: match(UserProfileData)
    SM-->>I: kandidat + MatchTier (label, tanpa skor)
    M->>I: centang kartu → toggle(id)
    I->>SA: select(user, [id], primary tetap) / deselect(user, id)
    SA->>SA: lockForUpdate baris user, cek MAX_SELECTIONS = 5;<br/>deselect ditolak bila sudah ada persiapan
    M->>D: kartu pengganti beasiswa + jalan per beasiswa
    D->>J: paths(user, snapshot, antrean)
    J-->>D: Cek Kecocokanmu + berkas + tahapan asli (scholarship_steps, requires_* cadangan) + paket + kirim; cerita = pintasan
```

## 4. Alur modul pembelajaran

`app/Livewire/Learning/ModulePlayer.php` memutar satu modul. Daftar langkah datang dari `ModuleOutlineService::stepLabels()`; langkah `quick` dan `praktik` hanya muncul bila modul punya Quick Question / latihan aktif.

```mermaid
flowchart TD
    A[GET /modules/{module}] --> B{Modul published?}
    B -- tidak --> X404[404]
    B -- ya --> C{checkpointFor: terkunci<br/>atau di luar jalur?}
    C -- ya --> X403[AuthorizationException]
    C -- tidak --> K{Sudah setuju komitmen<br/>akses gratis?}
    K -- belum --> KM[/akses-gratis<br/>Saya setuju/]
    KM --> O
    K -- ya --> O[Pembukaan<br/>tujuan, durasi, output]
    O --> P[Pahami<br/>Kata Pengantar → Inti Materi kolom<br/>→ Ringkasan & Insight]
    P --> Q[Quick Question<br/>Benar/Salah, dikoreksi sistem]
    Q --> PR[Praktik<br/>form dinamis + Brainstorming + AI Mentor]
    PR -->|submitPractice| S[(user_practice_responses<br/>status processing)]
    S --> J[[Penilaian AI sinkron<br/>PracticeSubmissionService]]
    J --> FB{ai_status}
    FB -- completed --> LBL[Label hasil AI<br/>Sangat baik/Baik/Cukup/Perlu diperbaiki]
    FB -- failed / macet > 75 detik --> RT[Tombol Nilai ulang]
    RT --> J
    LBL --> G{Gate checkpoint:<br/>semua form tersimpan<br/>dan selesai dinilai?}
    G -- belum --> PR
    G -- ya --> CP[Checkpoint<br/>masukan wajib: skor 1-5, bagian tersulit,<br/>pertanyaan terbuka, alasan bila skor 1-3]
    CP -->|Kirim masukan & lanjut:<br/>ModuleFeedbackService::submit<br/>lalu ProgressService::completeModule| N[Modul berikutnya terbuka]
```

Catatan:

- **Komitmen akses gratis** (`users.feedback_commitment_at`): mentee menyetujui sekali bahwa akses gratis dibayar dengan masukan jujur di akhir setiap modul. Tampil hanya saat pertama membuka modul (QC 2026-12-05: profiling langsung ke rekomendasi beasiswa). `ModulePlayer::mount()` mengalihkan ke `/akses-gratis?modul={id}` selama belum setuju.
- **Masukan wajib per modul** (`ModuleFeedbackService::submit()`): skor membantu 1-5, bagian tersulit (`FeedbackDifficulty`), satu pertanyaan terbuka (min 20 karakter; `modules.feedback_question` bila diisi admin, selain itu bergilir `modul_order % 3`), dan alasan wajib bila skor 1-3. Teks yang hanya huruf/pola/tanda baca berulang ditolak. Tombol tunggal **Kirim masukan & lanjut** (`submitFeedbackAndContinue()`) menyimpan masukan lalu menyelesaikan modul. `confirmCheckpoint()` dan `ProgressService::completeModule()` (`assertFeedbackSubmitted()`) menolak modul tanpa masukan ber-`helpful_score`. Modul yang sudah selesai sebelum aturan ini tidak diminta mengisi mundur (`completeModule` mengembalikan checkpoint selesai sebelum cek masukan).
- **Ringkasan masukan untuk admin:** widget `ModuleFeedbackSummary` (sejak revisi 2026-12-06 tidak tampil di dashboard karena kurikulum modul diarsipkan; data tetap di *Arsip Modul Lama* > Feedback Modul) (data dari `ModuleFeedbackInsightsService`, hanya baris ber-`helpful_score`) menampilkan jumlah masukan, rata-rata skor membantu, jumlah mentee per bagian tersulit, sebaran skor 1-5, modul dengan rata-rata terendah, dan alasan skor rendah terbaru; bisa difilter per rentang waktu (7/30/90 hari/semua) dan per modul. Terlihat bagi admin dengan izin `ViewAny:ModuleFeedback`.
- **Gate checkpoint** ditegakkan di server (`ModulePlayer::guardCheckpointSection()` untuk `mount`, `goToSection`, dan perubahan `?section=`; serta `confirmCheckpoint()` dan `saveModuleFeedback()`). Lapisan kedua ada di `ProgressService::completeModule()`: modul tidak bisa diselesaikan oleh pemanggil mana pun selama ada jawaban yang belum tersimpan atau belum berstatus `completed`. UI hanya mencerminkan status (langkah terkunci, tombol nonaktif selama request penilaian berjalan, polling 5 detik hanya bila penilaian dipegang request lain).
- **Panel "Data dirimu"** (langkah Praktik, hanya bila admin menautkan sumber lewat `module_cv_sources`): `ModulePlayer::cvSources` memanggil `CvServiceInterface::sectionsForModule()` untuk user yang login; `toggleCvSource()` memverifikasi id terhadap sumber modul itu dan `open_cv_source` dikunci (`#[Locked]`). Read-only: tidak menulis `$answers`, tidak membuat `UserPracticeResponse`, tidak memanggil AI, tidak menampilkan skor/label, dan tidak memengaruhi gate checkpoint.
- **AI Mentor** (`MentorChat`) tampil di langkah Praktik: saran pertanyaan admin (jawaban tim gratis) lalu chat LLM dengan kuota per modul (`MentorQuotaService`).
- **Brainstorming** menampilkan pertanyaan pemancing buatan admin; AI hanya menyusun kerangka dari jawaban mentee, tidak pernah menimpa jawaban praktik.
- Modul **Perpustakaan** dibuka dari `/library` dan tidak menghalangi jalur beasiswa.

## 5. Alur penilaian AI praktik

Penilaian berjalan **sinkron di dalam request Livewire** (tanpa queue/worker). Penilaian pertama dan *Nilai ulang* memakai satu jalur: `PracticeSubmissionService::evaluate()`.

```mermaid
sequenceDiagram
    actor M as Mentee
    participant MP as ModulePlayer
    participant PSS as PracticeSubmissionService
    participant DB as user_practice_responses
    participant AF as AiFeedbackService
    participant AG as PracticeFeedbackAgent

    M->>MP: submitPractice(form_id) (rate limit 10/menit)
    Note over M,MP: tombol nonaktif + "AI sedang menilai jawabanmu, biasanya 10–30 detik"
    MP->>PSS: submit(user, form, answers)
    PSS->>DB: transaksi: firstOrCreate + lockForUpdate,<br/>validasi PracticeFieldRules, simpan jawaban,<br/>attempts+1, ai_status=processing (commit)
    PSS->>PSS: Cache::lock ai-feedback:{id} 60s (gagal dapat lock → kembalikan processing)
    loop maks 2 percobaan, jeda jitter 1-2,5s (rate limit 3-5s), heartbeat updated_at
        PSS->>AF: generate(module, form, answers)
        AF->>AG: prompt (model dari config/ai.php, timeout 22s)
    end
    alt sukses (skor + minimal satu teks)
        AG-->>AF: {score, strengths, improvements, feedback, next_steps}
        AF-->>PSS: AiFeedbackData
        PSS->>DB: lockForUpdate, cek attempts sama → ai_feedback, ai_score (0-100), completed
    else gagal (configuration / rate_limited / timeout / unavailable / invalid_response)
        AF-->>PSS: AiFeedbackException (pesan ramah, log ai.feedback.attempt dengan reason)
        PSS->>DB: ai_status=failed, ai_error
    else Throwable lain (bug, DB putus)
        PSS->>DB: processing (attempts versi ini) → failed + "Penilaian AI terhenti…"
    end
    opt mentee kirim ulang dari tab lain saat model menjawab
        PSS->>PSS: hasil lama dibuang, jawaban terbaru dinilai sekali lagi di lock yang sama
    end
    PSS->>PSS: finally: lepas lock
    PSS-->>MP: response (completed / failed)
    MP-->>M: toast + label hasil atau tombol Nilai ulang
    opt lock dipegang tab lain / request mati di tengah
        loop tiap 5s selama processing
            M->>MP: wire:poll (render ulang status)
        end
        Note over M,MP: tanpa heartbeat > 75 detik → macet → tombol Nilai ulang
    end
    M->>MP: retryFeedback() bila failed atau macet
    MP->>PSS: retryAiFeedback(): lock bebas → processing → evaluasi sinkron yang sama
```

## 6. Otorisasi

| Lapisan | Mekanisme |
|---|---|
| Mentee | Middleware `auth` + `verified`; akses modul lewat `ProgressService::checkpointFor()` / `authorisedStatus()`; kepemilikan aplikasi beasiswa dicek di komponen/controller terkait |
| Admin | `User::canAccessPanel()` + Shield policy (`app/Policies`), permission `{Aksi}:{Model}` dari `RoleSeeder`; `super_admin` melewati semua cek (Gate, `define_via_gate`) |
| Draft konten | `Module::isPublished()`; draf → 404 di player dan disaring dari jalur belajar |

## 7. Alur pembayaran (Midtrans Snap)

Prepaid tanpa auto-renew. Browser tidak pernah menentukan harga atau status bayar.

```mermaid
sequenceDiagram
    participant M as Mentee
    participant P as Premium\Index
    participant C as CheckoutService
    participant G as MidtransGateway
    participant W as PaymentWebhookService
    M->>P: pilih paket, klik bayar
    P->>C: start(user, kode paket)
    C->>C: hitung harga di server (PricingService), buat/reuse Order pending
    C->>G: createSnapToken (Http, server key)
    G-->>P: snap token, dibuka lewat snap.js
    G->>W: POST /payments/midtrans/notification
    W->>W: receive(): cek SHA512 + gross_amount, simpan PaymentEvent, dispatch job
    W-->>G: 200 cepat
    W->>W: antrean payments: ProcessMidtransNotification, process() menandai Order paid + SubscriptionService::activate
    M->>M: /pembayaran/{order} polling sampai status berubah
```

Aturan: webhook satu-satunya sumber kebenaran, dan order berubah hanya di dalam job `ProcessMidtransNotification` (antrean `payments`, 5 percobaan dengan backoff, tidak berjalan bersamaan untuk order yang sama). Worker wajib hidup: `php artisan queue:work --queue=payments,reminders,default`. Jaring pengaman: `payments:requeue-stuck` tiap 5 menit, dan `payments:reconcile-pending` tiap jam untuk order `pending` yang lebih tua dari 25 jam (`PaymentWebhookService::EXPIRE_AFTER_HOURS`; sesi Snap berakhir 24 jam). Perintah ini menanyakan status ke API Midtrans (`GET /v2/{order_id}/status`): tidak ada transaksi (404) = mentee menutup Snap tanpa bayar, order jadi `expired`; status final disimpan sebagai `PaymentEvent` dan diproses lewat job yang sama; status `pending` dibiarkan karena Midtrans akan mengirim notifikasi sendiri. `paid` bersifat final (notifikasi ulang tidak memperpanjang dua kali), sedangkan order `expired` tetap bisa menjadi `paid` bila settlement datang belakangan; pembelian saat Pro aktif melanjutkan dari `active_until`.

Di browser: sukses/pending Snap membuka `/pembayaran/{order}`. Error Snap (`onError`) tidak lagi ke halaman status; mentee tetap di `/premium` dengan pesan (`Index::paymentFailed()`), dan klik berikutnya membuat order baru (`CheckoutService::start(reuse_pending: false)`) alih-alih memakai ulang sesi yang gagal. Skrip `snap.js` yang gagal dimuat dihapus dan memunculkan pesan (`Index::snapUnavailable()`, dicatat di log). Checkout ditolak sebelum memanggil Midtrans bila server key atau client key kosong. Selama order `pending`, halaman `/pembayaran/{order}` punya tombol **Cek status pembayaran** (`Status::checkStatus()`, sekali per 10 detik per order): `PaymentWebhookService::refresh()` menanyakan status ke Midtrans dan, bila sudah final, menyimpan `PaymentEvent` lalu langsung menjalankan `process()` di request itu (tanpa menunggu queue; kunci baris order mencegah aktivasi ganda bila job webhook berjalan bersamaan). Tombol ini tidak pernah mengedaluwarsakan order. Gunanya: pembayaran sudah lunas tapi notifikasi terlambat/tidak sampai (server sempat mati, worker mati, atau uji dari `localhost` yang tidak bisa dijangkau Midtrans).

## 8. Paket Pro: aturan dan fitur

Semua batas Gratis vs Pro ada di `config/plans.php` dan hanya dibaca lewat `EntitlementService` (`can()`, `isPro()`, `reminderLimit()`). Pro yang berakhir dihitung Gratis; data tidak dihapus.

| Fitur | Gratis | Pro |
|---|---|---|
| Vault dokumen (`/vault`) | Terkunci (halaman tampil dengan tombol upgrade) | Sampai 50 file, 5 MB |
| Checklist berkas | Terkunci | Semua beasiswa pilihan |
| Reminder deadline email (H-7, H-3, H-1) | Beasiswa utama saja | Semua |

Reminder: `reminders:dispatch` (harian 07:00 WIB) mengantrekan `SendDeadlineReminder` per aplikasi di antrean `reminders`; `reminder_logs` mencegah kirim ganda. Belum ada WhatsApp.

Konten terkunci tidak disembunyikan total: halaman menampilkan **contoh** isi yang memudar di balik awan (`<x-premium.cloud-lock>`) dengan tombol Pro; data asli tidak pernah dirender untuk Gratis. Halaman Toko (`/premium`) tampil di dalam shell aplikasi untuk mentee yang login; bukti sosial hanya dari data asli (`PremiumShowcaseService`: testimoni berizin, jumlah mentee di atas `pricing.social_proof_min`). Setelah pembayaran sukses, halaman status membuka perayaan layar penuh sekali per pesanan.

Sengaja tidak dikunci: cek kecocokan dan rekomendasi (dipakai alur profiling dan batas beasiswa per paket) dan modul template (bagian roadmap). Keduanya tetap penuh untuk Gratis.

Referral: kode diketik di `/premium` (atau `?kode=`), divalidasi `ReferralService::apply()` di server saat checkout: hanya paket 12 bulan selama harga launching, 10% dari harga launching (Rp74.500 jadi Rp67.050), tidak boleh kode sendiri, satu akun satu kali (order paid dengan referrer). Order menyimpan `promo_code`, `referrer_user_id`, `discount_amount`. Pengingat Pro berakhir (H-7 dan H-1): `subscriptions:remind-expiry` harian 07:10 WIB mengantrekan `SendProExpiryReminder` (antrean `reminders`).

## 9. Panel admin pembayaran

Grup menu **Pembayaran** di `/admin`: Paket Pro (edit harga dan status jual, tanpa buat atau hapus), Pesanan (hanya baca), Langganan Pro (beri Pro manual atau ubah tanggal berakhir), Notifikasi Midtrans (log mentah, aksi "Antrekan ulang" untuk yang belum diproses). Widget `PaymentStats` di dashboard: pendapatan 30 hari (sebelum biaya Midtrans), pesanan lunas, Pro aktif, notifikasi tertahan. Izin dari `RoleSeeder`: `co_admin` membaca pesanan, mengelola langganan, dan ikut menyetujui perubahan harga (harga diubah di Pengaturan Situs dengan persetujuan ganda, form Produk hanya baca); `staff_divisi` tidak punya akses; `super_admin` semuanya. Tanggal akhir promo launching tetap di `PRICING_LAUNCHING_UNTIL`, bukan di panel.
