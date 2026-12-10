# Skular

## 1. Tentang Skular

Skular ([skularship.com](https://skularship.com)) adalah platform persiapan beasiswa berbasis AI untuk mahasiswa dan Gen Z. Setelah daftar, mentee melihat Info Beasiswa (bisa difilter tanpa profiling), lalu lewat tombol "Cari beasiswa yang cocok untukku" mengisi profiling 8 langkah, mendapat rekomendasi beasiswa yang cocok (Gratis 2, Pro 7 beasiswa sekaligus), lalu belajar lewat roadmap modul: materi, Quick Question, praktik menulis yang dinilai AI, AI Mentor dengan kuota, dan checkpoint. AI hanya membantu (menjelaskan, menilai, memberi kerangka); jawaban akhir selalu ditulis mentee sendiri.

Dokumen lain:

| Dokumen | Isi |
|---|---|
| [`AGENTS.md`](AGENTS.md) | Aturan produk, konvensi kode, area sensitif, checklist sebelum commit (untuk developer dan AI agent) |
| [`docs/architecture.md`](docs/architecture.md) | Alur request dan diagram Mermaid (profiling, modul, penilaian AI) |
| [`docs/database.md`](docs/database.md) | Tabel, kolom penting, relasi, ERD |
| [`docs/ai-features.md`](docs/ai-features.md) | Setiap fitur AI: file, prompt, limit, penanganan error |
| [`docs/routes.md`](docs/routes.md) | Daftar route penting |

---

## 2. Tech Stack

Versi diambil dari `composer.json` dan `package.json`.

| Lapisan | Teknologi |
|---|---|
| Bahasa & framework | PHP `^8.3` (diuji 8.5), Laravel `^13.17` |
| UI publik | Livewire `^4.1` (halaman didaftarkan dengan `Route::livewire()`), Alpine.js (bawaan Livewire), Flux `^2.13` |
| Admin | Filament `^5.0` di `/admin` + filament-shield `^4.3` (role/permission), filament-breezy `^3.2` (2FA admin), filament-google-analytics `^3.3` (hanya sebagai penyedia klien GA4; halaman analitik = `App\Filament\Pages\SiteAnalytics`) |
| CSS & build | Tailwind CSS `^4` (`@tailwindcss/vite`), Vite Plus `0.3.3` (`vp build` / `vp dev`), laravel-vite-plugin `^3.1` |
| Render Blade | livewire/blaze `^1.0` (mengompilasi `resources/views/components`) |
| Autentikasi | Laravel Fortify `^1.37` (email/password, verifikasi email, 2FA TOTP, passkey via `@laravel/passkeys`), Socialite `^5.31` (Google) |
| AI | laravel/ai `^1.1`, driver OpenRouter. Model teks ditetapkan di `config/ai.php` |
| Data | Eloquent, spatie/laravel-data `^4.23` (DTO). Production: MySQL 8+ / PostgreSQL 15+. Lokal/test: SQLite |
| Queue / cache / session | Default driver `database` (bisa diganti Redis tanpa ubah kode) |
| Kualitas | Pest `^5.3`, Larastan `^3.9` (PHPStan level 7), Pint `^1.27`, Laravel Boost `^2.2` (dev) |

---

## 3. Cara Setup Lokal

**Prasyarat:** PHP 8.3+ dengan ekstensi `gd` dan `pdo`, Composer, Node.js 22.18+ atau 24.11+ (syarat Vite Plus), SQLite.

### Otomatis

```bash
git clone <url-repo> skular && cd skular
composer setup
```

`composer setup` menjalankan: `composer install` → salin `.env.example` ke `.env` (bila belum ada) → `php artisan key:generate` → membuat `database/database.sqlite` → `php artisan migrate --force` → `npm ci` → `npm run build`.

### Manual

```bash
composer install
cp .env.example .env
php artisan key:generate

touch database/database.sqlite      # DB_CONNECTION=sqlite di .env
php artisan migrate
php artisan db:seed                 # role, cluster, beasiswa, modul contoh, akun admin & mentee demo

npm ci
npm run build
composer dev                        # http://localhost:8000
```

> **Penting:** sebelum menjalankan `migrate`, `db:seed`, atau `tinker` yang menulis data, pastikan `DB_*` di `.env` Anda mengarah ke database lokal, bukan ke server bersama/production.

**Akun hasil seed (khusus lokal).** `AdminUserSeeder` membuat `admin@skular.test` (super_admin), `coadmin@skular.test` (co_admin), dan `staff@skular.test` (staff_divisi). `DemoMenteeSeeder` membuat `mentee.baru@`, `mentee.progress@`, dan `mentee.lulus@skular.test` untuk menguji tiap tahap perjalanan mentee. Password ada di file seeder dan **hanya untuk development**; jangan menjalankan seeder akun di production. Login admin: `/admin/login`. **Akun uji coba mentee (lokal/staging):** `php artisan skular:qc-account` membuat `qc.mentee@skular.test` yang sudah menyelesaikan semua langkah (contoh kuat dan lemah), Pro aktif, dan 5.000 Diamond (`--diamonds=`), lalu mencetak password acak baru setiap dijalankan. Email akun admin ditolak agar akun admin tidak berubah; production butuh `--force`.

---

## 4. Environment Variables

Nilai rahasia tidak pernah ditulis di dokumentasi. Daftar lengkap ada di [`.env.example`](.env.example).

| Variabel | Fungsi | Wajib? |
|---|---|---|
| `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL` | Identitas dan mode aplikasi. Production: `APP_ENV=production`, `APP_DEBUG=false` | Wajib |
| `APP_KEY` | Kunci enkripsi. Buat sekali per environment, jangan dirotasi saat deploy rutin | Wajib |
| `APP_LOCALE`, `APP_FALLBACK_LOCALE`, `APP_FAKER_LOCALE` | Locale framework (copy UI ditulis langsung dalam Bahasa Indonesia) | Opsional |
| `SEO_CANONICAL_URL` | Host kanonik untuk canonical URL, sitemap, Open Graph. Kosong = pakai `APP_URL` | Opsional |
| `SEO_HOME_LASTMOD`, `SEO_FAQ_LASTMOD` | Override `lastmod` sitemap (`YYYY-MM-DD`) untuk `/` dan `/faq`. Default di `config/seo.php` (`pages.*.lastmod`), diubah manual hanya saat isi halaman berubah. `/faq` memakai `updated_at` FAQ terbit terbaru bila ada | Opsional |
| `SEO_SAME_AS` | URL profil resmi Skular untuk `sameAs` pada JSON-LD Organization di landing, dipisah koma. Default `https://www.instagram.com/skulars` (`config/seo.php`, `same_as`) | Opsional |
| `TRUSTED_PROXIES` | IP/CIDR reverse proxy agar HTTPS dan cookie aman terdeteksi | Wajib bila di belakang proxy |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Koneksi database | Wajib |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | Default `database`. Untuk trafik tinggi gunakan `redis` | Wajib |
| `SESSION_*` lainnya | Lifetime, domain, secure cookie, same-site | Opsional |
| `REDIS_*`, `MEMCACHED_HOST` | Bila memakai Redis/Memcached | Opsional |
| `OPENROUTER_API_KEY` | Kunci AI untuk feedback praktik, AI Mentor, Brainstorming. Test tidak membutuhkannya (AI di-fake) | Wajib untuk fitur AI |
| `AI_MODULE_CHAT_LIMIT` | Jumlah pertanyaan AI Mentor ke model per mentee per modul. Default `5` | Opsional |
| `AI_JOURNEY_DAILY_LIMIT` | Jumlah permintaan bantuan AI (draf/rapikan) di Kenali diri dan Jalur per mentee per hari. Default `20` | Opsional |
| `TRYOUT_MENTOR_LIMIT` | Pertanyaan mentor AI Try Out per attempt (Pro). Default `10` | Opsional |
| `IQ_MENTOR_DAILY_LIMIT` | Pertanyaan mentor AI Tes IQ per akun per hari (akses berbayar). Default `10` (angka sementara) | Opsional |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` | Login Google. Bila kosong, tombol Google mengembalikan ke halaman login | Opsional |
| `PASSKEYS_USER_HANDLE_SECRET` | Secret user handle passkey. Default `APP_KEY`; biarkan dikomentari bila tidak dipakai | Opsional |
| `ANALYTICS_PROPERTY_ID` | ID numerik property GA4 (bukan `G-XXXX`) untuk halaman Google Analytics admin (`SiteAnalyticsService`) + file kredensial `storage/app/analytics/service-account-credentials.json`. Email service account wajib ditambahkan sebagai **Viewer** di GA4 → Admin → Property access management; tanpa itu halaman menampilkan pesan "belum punya akses". Cache: hari ini 5 menit, periode lain 1 jam | Opsional |
| `GA_MEASUREMENT_ID` | Tag tracking GA4 di halaman publik (format `G-XXXXXXXXXX`, hanya production, tidak di `/admin`); beda dengan `ANALYTICS_PROPERTY_ID` | Opsional |
| `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_IS_PRODUCTION` | Kunci Midtrans Snap (sandbox dulu, production setelah akun disetujui). Server key rahasia, jangan di repo | Wajib bila `PREMIUM_ENABLED=true` |
| `QUEUE_CONNECTION` (worker) | Pembayaran dan reminder (termasuk pengingat event) berjalan di antrean. Production wajib menjalankan `php artisan queue:work --queue=payments,reminders,default` (Supervisor) dan scheduler (`schedule:run` tiap menit) | Wajib bila `PREMIUM_ENABLED=true` atau ada event terbit |
| `SUPPORT_WHATSAPP_NUMBER` | Nomor WhatsApp untuk tombol bantuan di `/bantuan` dan `/premium` | Opsional |
| `PREMIUM_ENABLED` | Saklar fitur Premium (`/premium` dan kartu paket di dashboard; landing tidak menampilkan harga). Default `false` | Opsional |
| `UNDER_CONSTRUCTION` | Mode "Skular sedang diperbarui": halaman publik & mentee menjawab 503 + `Retry-After`; admin, `/health`, `/up`, halaman legal, login, dan webhook Midtrans tetap jalan. Default `false`. Wajib `php artisan optimize` setelah diubah | Opsional |
| `PRICING_LAUNCHING_UNTIL` | Akhir promo launching (ISO 8601). Kosong atau lewat = harga normal | Opsional |
| `PRICING_SOCIAL_PROOF_MIN` | Jumlah akun terverifikasi minimal sebelum halaman Toko menampilkan "N+ pejuang beasiswa" (default 100) | Opsional |
| `AI_ANALYSIS_MODEL` | Model khusus untuk analisa Tahapan khusus beasiswa; kosong = model default (keputusan tim) | Opsional |
| `BLAZE_ENABLED` | Default `true`. `false` hanya untuk debugging komponen Blade, lalu `php artisan view:clear` | Opsional |
| `PERFORMANCE_LOG_SLOW_REQUESTS`, `PERFORMANCE_SLOW_REQUEST_MS`, `PERFORMANCE_LOG_SLOW_QUERIES`, `PERFORMANCE_SLOW_QUERY_MS` | Log request/query lambat (`config/performance.php`) | Opsional |
| `MAIL_*` | Pengiriman email (verifikasi, reset password, pengingat). Semua email berbahasa Indonesia lewat `User::preferredLocale()` + `lang/id.json`. Production memakai Resend: `MAIL_MAILER=resend` + `RESEND_API_KEY` (API HTTPS, tidak kena batas email per jam hosting), `MAIL_FROM_ADDRESS` di domain yang sudah diverifikasi di Resend | Wajib di production |
| `AUTH_EMAIL_DNS_CHECK` | Tolak domain email tanpa server email saat daftar/ganti email (default `true`, `false` di test). Jeda dan batas kirim ulang verifikasi di `config/auth.php` `email_verification` | Opsional |
| `FILESYSTEM_DISK`, `AWS_*` | Penyimpanan file bila memakai S3 | Opsional |
| `LOG_*`, `BCRYPT_ROUNDS`, `BROADCAST_CONNECTION`, `VITE_APP_NAME` | Default framework | Opsional |

> **Tidak ada variabel untuk model AI.** Model teks ditetapkan di `config/ai.php` (`providers.openrouter.models.text.default`) dan dipakai oleh semua agent.

---

## 5. Struktur Folder

```
app/
├── Ai/                    # AiConfiguration (validasi config AI) + Agents/ (Mentor, Brainstorming, PracticeFeedback)
├── Actions/Fortify/       # Registrasi & reset password (Fortify)
├── Concerns/              # Trait bersama: aturan validasi, pembaca respons AI terstruktur
├── Contracts/             # Interface service; di-bind di AppServiceProvider
├── Data/                  # DTO (spatie/laravel-data)
├── Enums/                 # Enum domain (status, kategori, label skor AI, alasan gagal AI, ...)
├── Exceptions/            # Exception domain dengan pesan ramah (AiMentorException, AiFeedbackException, ...)
├── Filament/              # Panel admin: Resources/{Nama}/{Pages,Schemas,Tables,RelationManagers}, Widgets, Actions
├── Http/                  # Controller tipis (Google OAuth, sitemap, health, bukti pendaftaran), middleware, respons Fortify
├── Livewire/              # Halaman & komponen publik (Profiling, Learning, Scholarships, Cv, Twibbon, Settings, Faq)
├── Models/                # Model Eloquent
├── Policies/              # Policy Shield (hasil generate)
├── Providers/             # AppServiceProvider (binding), FortifyServiceProvider, Filament/AdminPanelProvider
├── Services/              # Business logic (lihat daftar fitur)
└── Support/               # Helper (Seo, dst.)
config/                    # ai.php (provider, model, kuota chat), performance.php, seo.php, loading.php, ...
database/{migrations,factories,seeders}/
resources/
├── css/app.css            # Tailwind 4 + token warna brand
├── js/app.js, passkeys.js # Progressive enhancement (lihat JSDoc di file)
└── views/                 # layouts/, components/, partials/, livewire/ (setiap file punya komentar header)
routes/web.php, settings.php, console.php
tests/Feature/             # Pest (SQLite in-memory); tests/Load/ berisi skrip k6
docs/                      # Dokumentasi arsitektur, database, AI, routes
public/build/              # Aset Vite hasil build (DI-COMMIT)
```

---

## 6. Daftar Fitur

| Fitur | Route | File utama |
|---|---|---|
| Landing + Profiling Kilat (tanpa login, tidak disimpan) + ticker pengumuman yang diatur admin (Konten Publik > Pengumuman landing) | `GET /` (`home`) | `resources/views/welcome.blade.php`, `partials/landing-ticker.blade.php`, `partials/landing-art.blade.php`, `app/Livewire/Profiling/QuickAssessment.php`, `app/Services/ReadinessScoringService.php`, `LandingAnnouncementService.php` |
| FAQ publik | `/faq` | `app/Livewire/Faq/Index.php`, `LandingSection.php` |
| Registrasi, login, verifikasi email, reset password, 2FA | `/register`, `/login`, ... (Fortify) | `app/Providers/FortifyServiceProvider.php`, `app/Actions/Fortify/*`, `app/Http/Responses/*`, `resources/views/livewire/auth/*` |
| Login Google | `/auth/google/redirect`, `/auth/google/callback` | `app/Http/Controllers/Auth/GoogleAuthController.php`, `app/Services/GoogleAuthService.php` |
| Passkey | `/passkeys/*`, `/user/passkeys*` (Fortify) | `resources/js/passkeys.js`, `components/auth/passkey-*.blade.php` |
| Profiling 8 langkah | `/profiling` | `app/Livewire/Profiling/Wizard.php`, `app/Services/ProfilingService.php`, `app/Concerns/ProfilingRules.php` |
| Beasiswa satu halaman: Pilihanku (Gratis 2, Pro 7, Max 12, "Jadikan utama") di atas, Rekomendasi berbingkai (label kecocokan tanpa skor) lalu semua beasiswa; centang bulat dengan animasi keluar/masuk; cari + Filter terlipat (bottom sheet di HP). `/profiling/recommendation` dialihkan ke `/scholarships#rekomendasi` | `/scholarships`, `/scholarships/{scholarship}` | `app/Livewire/Scholarships/Index.php`, `Show.php`, `components/scholarships/pick-card.blade.php`, `app/Services/ScholarshipMatchingService.php`, `ScholarshipApplicationService.php` (`select`, `deselect`), `ScholarshipImageService.php` |
| Daftar (Langkah v2, 2026-12-07): kartu pengganti beasiswa + *Langkah hari ini* + jalan per beasiswa (Cek Kecocokanmu dengan hasil kecocokan di lembarnya, Persiapkan Berkasnya, awan, lalu tahapan seleksi asli beasiswa itu: esai/tes/wawancara/Siapkan Tahap Lainnya sesuai `scholarship_steps`, Paket Daftar, Kirim; semua langkah terbuka; bahan cerita hanya pintasan di lembar Esai/Wawancara; lipatan "Kenapa langkah ini penting?"), ringkasan semua beasiswa pilihan, dan kartu Rumah Data. Syarat per beasiswa (esai, wawancara, tes bahasa) + video materi diatur admin di *Beasiswa → Tahap seleksi* | `/dashboard` | `app/Livewire/Dashboard.php`, `JourneyService::path()`, `config/journey.php` (`path`), `components/journey/{why,cloud-divider}.blade.php` |
| Product Tour onboarding (coach marks landing → Beasiswa → profiling → Daftar → Kenali diri → Persiapkan Berkasnya → Jalur → Beasiswa Saya; muncul sekali per halaman; tur modul lama tidak lagi ditampilkan) + halaman Panduan dengan "Ulangi tur" | `/panduan` | `ProductTourService.php`, `app/Livewire/Onboarding`, `components/onboarding/tour-overlay.blade.php`, `resources/js/product-tour.js` |
| Bantuan: WhatsApp (`SUPPORT_WHATSAPP_NUMBER`, default +62 896-0488-3024) + form lapor bug/error dengan tangkapan layar opsional (maks 5 tiket/24 jam); admin menangani di *Pemantauan Mentee → Tiket bantuan* | `/bantuan`, `/admin/support-tickets` | `app/Livewire/Support/Help.php`, `SupportTicketService.php`, `app/Filament/Resources/SupportTickets` |
| Laporan "Informasi Tidak Akurat?" (mentee lapor dari detail beasiswa; admin tinjau di *Beasiswa → Laporan info beasiswa*) | `/scholarships/{scholarship}`, `/admin/scholarship-info-reports` | `ScholarshipReportService.php`, `app/Filament/Resources/ScholarshipInfoReports` |
| Beasiswa Saya (tracker, bukti, hasil) | `/scholarships/saya`, `/scholarships/{application}/proof` | `app/Livewire/Scholarships/Tracker.php`, `app/Http/Controllers/SubmissionProofController.php`, `app/Services/ScholarshipPathService.php` |
| Daftar (Beranda) gaya Duolingo: kartu beasiswa yang sedang dikejar, satu jalan per beasiswa (selesai/sekarang/terbuka), ringkasan semua pilihan (progres + langkah berikutnya + tenggat), Rumah Data (`/data-saya`), event berikutnya, Pro. Navigasi: Daftar, Beasiswa, Latihan, Game, Toko, Pengaturan | `/dashboard`, `/pengaturan` | `app/Livewire/Dashboard.php`, `JourneyService::legs()`, `app/Support/MainNavigation.php`, `app/Livewire/Settings/Hub.php` |
| Kenali diri: 5 pengalaman STAR+L (satu bagian per layar), pilih 3-6 jagoan, Peta diri (Ikigai + SWOT), Arah, rencana kontribusi, Latihan wawancara (langkah `l5`, 5 pertanyaan); mode jawaban M1 tulis sendiri, M2 tulis dulu lalu "Rapikan dengan AI", M3 "Jawab sendiri / Minta bantuan AI" setelah prasyarat, M4 AI menyiapkan bahan; draf AI tidak pernah tersimpan sebagai jawaban, mentee menulis ulang lewat "Tulis ulang dengan gayamu" dengan meter "Kata-katamu" (label, tanpa angka, hanya peringatan) | `/kenali-diri`, `/kenali-diri/pengalaman/{id}/{bagian}`, `/kenali-diri/jagoan`, `/kenali-diri/peta-diri`, `/kenali-diri/tanya/{key}` | `app/Livewire/Journey/*`, `JourneyService.php`, `JourneyAiService.php`, `OriginalityChecker.php`, `app/Ai/Agents/JourneyWritingAgent.php`, `config/journey.php`, `resources/js/journey.js` |
| Profil diri (tab pertama di halaman Profil Diri, di samping Profiling dan CV) | `/profil-diri` | `app/Livewire/Journey/ProfilDiri.php` |
| Jalur beasiswa per pilihan: tiket + tahap seleksi, checklist berkas (unggahan dipakai ulang lintas jalur), esai per blok (hook selalu ditulis sendiri), rencana tes, submit di situs resmi, laporan hasil tiap tahap | `/jalur/{application}`, `/berkas`, `/esai`, `/tes` | `app/Livewire/Track/*`, `ScholarshipTrackService.php` |
| Admin Product: "Mode edit konten" di halaman mentee, pensil membuka panel samping, simpan langsung tampil; Super Admin melihat *Pengaturan → Riwayat konten* (sebelum/sesudah berdampingan) dan bisa "Kembalikan versi ini" | (semua halaman mentee), `/admin/content-change-logs` | `app/Livewire/AdminProduct/ContentEditor.php`, `components/edit/text.blade.php`, `ContentOverrideService.php`, `app/Filament/Resources/ContentChangeLogs` |
| Kurikulum modul lama (Daftar modul, Latihan): tidak dipakai mentee sejak revisi 2026-12-04; `/roadmap` dan `/library` dialihkan ke Daftar, data modul tetap tersimpan | `/roadmap`, `/library` | `routes/web.php` |
| Module player, **diarsipkan 2026-12-08** (`MODULE_PLAYER_ENABLED`) (Pembukaan → Pahami → Quick Question → Praktik → Checkpoint) | `/modules/{module}?section=...` | `app/Livewire/Learning/ModulePlayer.php`, `resources/views/livewire/learning/partials/*`, `app/Services/ModuleOutlineService.php` |
| Pengantar (Markdown) + Inti Materi multi-kolom bergaya dokumen: tiap kolom = "Bagian X dari N", daftar isi sticky, editor WYSIWYG di admin dengan 4 ukuran huruf, 9 warna teks, dan 6 jenis huruf dari `config/content.php`; HTML dirender lewat sanitizer allowlist, kolom lama berformat Markdown tetap tampil | (di langkah Pahami) | `app/Models/ModuleCoreSection.php` (`body_format`), `partials/pahami.blade.php`, `components/learning/rich-content.blade.php`, `RichContentRenderer.php`, `app/Filament/RichEditor/`, `resources/css/prose.css` |
| Quick Question (benar/salah, dikoreksi sistem) | (di langkah Quick) | `app/Models/QuickQuestion.php`, `partials/quick.blade.php` |
| Praktik + penilaian AI sinkron di request (label, bukan skor) | (di langkah Praktik) | `app/Services/PracticeSubmissionService.php`, `app/Services/AiFeedbackService.php`, `app/Enums/AiScoreLabel.php` |
| AI Mentor (saran pertanyaan admin + kuota 5/modul) | (di langkah Praktik) | `app/Livewire/Learning/MentorChat.php`, `app/Services/ModuleMentorService.php`, `MentorQuotaService.php` |
| AI Brainstorming (kerangka draf dari jawaban mentee) | (di form praktik) | `app/Livewire/Learning/Brainstorming.php`, `app/Services/ModuleBrainstormingService.php`, `BrainstormingSessionService.php` |
| Gate tahap Feedback/Checkpoint + masukan wajib per modul (skor 1-5, bagian tersulit, pertanyaan terbuka, alasan bila skor 1-3; tombol "Kirim masukan & lanjut") | (di langkah Checkpoint) | `ModulePlayer::checkpointBlock()` / `guardCheckpointSection()` / `submitFeedbackAndContinue()`, `ModuleFeedbackService.php`, `ProgressService::completeModule()` |
| Komitmen akses gratis (sekali, saat pertama membuka modul) | `/akses-gratis` | `app/Livewire/Learning/FeedbackCommitment.php`, `users.feedback_commitment_at` |
| Event: webinar, kelas intensif, mentoring personal (daftar + pertanyaan singkat pengganti Google Form, kapasitas, audiens Semua/Pro/Undangan lewat tag mentee, link acara hanya untuk peserta mulai H-1, file .ics, pengingat email H-1 hari & H-1 jam, masukan 1-5 setelah acara, rekaman; mentee Gratis bisa menonton satu rekaman event Pro yang ditandai admin "Pratinjau gratis", rekaman Pro lain tampil terkunci dengan tautan ke `/premium`) | `/event`, `/event/{slug}`, `/event/{slug}/kalender` | `app/Livewire/Events/*`, `app/Services/EventService.php`, `app/Console/Commands/DispatchEventReminders.php`, `app/Mail/EventReminderMail.php`, `app/Filament/Resources/Events/**` |
| Admin memberi/mencabut Pro manual dan mengirim Diamond ke satu atau banyak mentee sekaligus (Super Admin/Co-Admin, wajib alasan, tercatat di `admin_grants`); kurs Diamond ke Rupiah diubah di Pengaturan Situs dengan persetujuan ganda | Filament Pengguna, Pengaturan Situs | `app/Services/AdminGrantService.php`, `app/Filament/Resources/Users/Tables/UsersTable.php` |
| Tracking perilaku mentee (tanpa pihak ketiga); ringkasan di dashboard admin (`WeeklyInsight`) dan sinkron ke dashboard tim lewat `dashboard:sync` (event visit/signup/activated/purchase, snapshot harian dengan pembeli unik + WAU, laporan perilaku harian, retensi, dan daftar keluhan/kebutuhan yang disamarkan; id di-hash, tanpa nama/email/HP) | (semua alur utama) | `app/Services/ActivityTracker.php`, `app/Services/DashboardInsightsService.php`, `app/Services/SkularDashboardSync.php`, `app/Services/SkularDashboardReports.php` |
| Try Out IELTS, TOEFL iBT (format 2026, band 1-6), SAT digital (Reading and Writing + Math, skor 400-1600), TOEFL ITP (Listening, Structure, Reading; 310-677) dan Tes Bakat Skolastik (Verbal, Kuantitatif, Penalaran; 0-300); satu set lengkap per ujian dengan pembahasan bahasa Indonesia (`php artisan tryout:sync-sets` saat deploy, sumber `database/data/tryout`). IELTS: 4 subtes berurutan (Listening, Reading adaptif per soal dengan blok unit; Writing dan Speaking dinilai AI; Speaking ditranskripsi gratis di browser lewat Web Speech API, hanya Chrome/Edge/Safari), timer dari server, mode Latihan/Ujian, hasil gratis (band estimasi, skor mentah, level), pembahasan + mentor AI + teori + attempt ulang untuk Pro. Admin: *Try Out → Paket Try Out, Unit Teks & Audio, Bank Soal (impor/ekspor JSON), Hasil Mentee* + widget kesehatan bank soal | `/tryout`, `/tryout/{slug}`, `/tryout/sesi/{attempt}`, `/tryout/hasil/{attempt}`, `/tryout/hasil/{attempt}/pembahasan`, `/tryout/{slug}/teori` | `app/Livewire/Tryout/**`, `app/Services/Tryout*.php`, `AdaptiveQuestionSelector.php`, `AnswerChecker.php`, `WritingAssessmentService.php`, `SpeakingAssessmentService.php`, `IeltsScoringStrategy.php`, `ToeflScoringStrategy.php`, `SatScoringStrategy.php`, `ToeflItpScoringStrategy.php`, `TbsScoringStrategy.php`, `database/seeders/TryoutSetSeeder.php`, `config/tryout.php`, `app/Filament/Resources/Tryout*/**` |
| Tes IQ Latihan: 35 soal pilihan ganda A-D (Numerik, Visuospasial bergambar, Verbal, Logika, Teks) dalam 20 menit, timer dari server, jawaban tersimpan setiap dipilih dan bisa diganti sampai Kirim, satu percobaan aktif per akun, pesan dukungan di 25/50/75% hanya dari hitungan jawaban mentee. Soal gratis; skor per subtes (benar/jumlah + persen), kategori, pembahasan, materi (PPT sebagai PDF di viewer tanpa unduh), dan mentor AI hanya dengan akses berbayar (`plans.*.iq_premium`, saat ini = Pro). Tidak pernah menampilkan angka IQ. Admin: *Tes IQ → Tes IQ, Bank Soal IQ (impor/ekspor JSON)* | `/tes-iq`, `/tes-iq/sesi/{attempt}`, `/tes-iq/hasil/{attempt}`, `/tes-iq/materi` | `app/Livewire/Iq/**`, `app/Services/Iq*.php`, `config/iq.php`, `app/Filament/Resources/Iq*/**`, `database/data/iq/bank-soal-v0.1.json` |
| CV otomatis dari jawaban praktik (hanya latihan aktif di modul terbit, mengikuti urutan pertanyaan, tanpa file unggahan) | `/cv` | `app/Livewire/Cv/Show.php`, `app/Services/CvService.php` |
| Panel "Data dirimu" di langkah Praktik: tombol "Tampilkan ..." membuka jawaban CV mentee dari modul lain sebagai referensi + tombol Salin + tautan "Perbaiki di modul asal"; tidak pernah mengisi jawaban otomatis; sumber dipilih admin di editor modul (section 6) | (di langkah Praktik) | `CvService::sectionsForModule()`, `ModulePlayer::toggleCvSource()`, `partials/cv-reference-panel.blade.php`, tabel `module_cv_sources`, `practice_forms.cv_button_label` |
| Navigasi baru (revisi 2026-12-05): Latihan (hub Try Out, Tes IQ, Game), Game, Toko, lonceng notifikasi kanan atas (Event, Promo, Coba fitur baru, Info; admin di *Konten Publik → Notifikasi mentee*) | `/latihan`, `/game`, `/premium` | `app/Support/MainNavigation.php`, `app/Livewire/Practice/Hub.php`, `app/Livewire/Game/Index.php`, `app/Livewire/Notifications/Bell.php`, `NoticeService.php`, `app/Filament/Resources/Notices` |
| Game "Benar atau Mitos?" (timer, nyawa, combo, skor terbaik di browser); soal dikelola di *Materi & Latihan → Soal Game* (tombol "Salin soal bawaan"), soal bawaan `config/game.php` dipakai sampai `game.min_statements` soal aktif | `/game`, `/admin/game-statements` | `GameService.php`, `app/Models/GameStatement.php`, `app/Filament/Resources/GameStatements` |
| Ukuran tampilan (kecil/normal/besar) + tur otomatis on/off di Pengaturan dan di profiling | `/pengaturan` | `app/Livewire/Settings/DisplayPreferences.php`, `UserPreferenceService.php`, `app/Enums/UiDensity.php` |
| Pengalaman STAR+L: tombol suara (curhat, dikte gratis di browser), contoh per kategori saat hover/tekan lama, tingkat "Lainnya" diketik sendiri, 3 contoh cerita dibuka satu per satu, ucapan acak, perayaan layar penuh | `/kenali-diri/pengalaman/{id}/{bagian}` | `ExperienceEditor.php`, `partials/answer-card.blade.php`, `resources/js/voice-dictation.js`, `config/journey.php` (`examples`, `cheers`) |
| Esai: contoh asli dari esai yang lolos (disamarkan) + jebakan, "Isi dengan AI" (draf utuh mengikuti pola kelolosan, terbuka setelah pengalaman + jagoan + benang merah, dengan checklist parafrase), mode Kanvas bebas vs Per blok, tanpa persen | `/jalur/{application}/esai` | `app/Livewire/Track/Essay.php`, `app/Ai/Agents/EssayDraftAgent.php`, `JourneyAiService::draftFullEssay()`, `config/journey.php` (`essay.*`) |
| Toko (harga Pro) gaya toko game: kartu harga sticky, Paling hemat, harga per hari, hitung mundur promo, testimoni asli dari admin (*Konten Publik → Testimoni*), perayaan setelah bayar; perayaan layar penuh juga setelah profiling, Try Out, dan Tes IQ | `/premium`, `/payment/{order}` | `app/Livewire/Premium/*`, `PremiumShowcaseService.php`, `app/Filament/Resources/Testimonials`, `resources/js/celebrate.js` |
| Diamond Skular (dulu Koin, revisi 2026-12-08): badge Diamond + EXP selalu tampil di header, misi harian (EXP, Diamond langka, bonus pasti bila semua misi beres), Tukar Diamond (bantuan AI ekstra, kursi event privat, private coaching; permintaan ditangani tim di *Pembayaran → Tukar Diamond*), paket isi Diamond berharga abstrak + *Isi sesukamu* (slider jumlah bebas, diskon volume 5-20%, `coins.custom`) | `/diamond`, `/premium#diamond`, `/admin/diamond-redemptions` | `app/Livewire/Wallet/*`, `MissionService.php`, `DiamondShopService.php`, `config/coins.php`, `resources/views/components/icons/diamond.blade.php` |
| Cek kecocokan 6 detik (`loading.matching_ms`) dengan bar progres lalu pop "congrats" di badge hasil; preview kartu beasiswa membesar di tempat dan memudar mengikuti jarak mouse ke judul/logo | `/scholarships`, `/scholarships/{id}` | `components/ui/matching.blade.php`, `resources/js/congrats.js`, `resources/js/fx.js` (`skPeek`) |
| Suara & musik di Pengaturan: volume efek suara, musik ambience tenang (dibuat langsung di browser, mati bawaan, mulai setelah tap pertama), musik sendiri disimpan di browser (IndexedDB, tidak diunggah) | `/pengaturan` | `resources/js/ambient.js`, `resources/js/sfx.js`, `livewire/settings/partials/sound-music.blade.php` |
| Widget admin "Progres Daftar mentee" (jumlah mentee per langkah Daftar, tanpa isi tulisan) | `/admin` | `app/Filament/Widgets/JourneyProgress.php` |
| Twibbon | `/scholarships/{application}/twibbon` | `app/Livewire/Twibbon/Generator.php`, `app/Services/TwibbonService.php` |
| Pengaturan akun (profil, keamanan, passkey, 2FA) | `/settings/profile`, `/settings/security` | `app/Livewire/Settings/*` |
| Panel admin (kurikulum, beasiswa, pemantauan mentee, pengguna) | `/admin/*` | `app/Filament/**`, `app/Policies/*` |
| Pratinjau modul untuk admin (read-only) | `/admin/modules/{record}/preview` | `app/Filament/Resources/Modules/Pages/PreviewModule.php` |
| Halaman legal (Kebijakan Privasi, Syarat & Ketentuan, Kebijakan Cookie, Kebijakan Pengembalian Dana): Blade statis, isi dari `config/legal.php`, versi + tanggal berlaku per dokumen | `/kebijakan-privasi`, `/syarat-ketentuan`, `/kebijakan-cookie`, `/kebijakan-pengembalian-dana` | `resources/views/legal/*`, `components/legal/*`, `config/legal.php`, `app/Enums/LegalDocument.php`, `php artisan legal:check` |
| Banner persetujuan cookie (Esensial selalu aktif, Analitik/GA4 opsional); GA4 tidak dimuat sebelum izin, dibuka ulang dari "Pengaturan cookie" di footer | semua halaman publik, auth, dan aplikasi | `partials/cookie-consent.blade.php`, `resources/js/cookie-consent.js`, `partials/analytics.blade.php`, `app/Support/CookieConsent.php` |
| Pencatatan persetujuan (daftar, login Google pertama, checkout, persetujuan ulang saat versi naik); admin melihat riwayat di halaman edit pengguna | `/register`, `/persetujuan`, `/premium` | `ConsentService.php`, `EnsureLegalConsent.php`, `app/Livewire/Legal/Consent.php`, `CreateNewUser.php`, `Users/RelationManagers/ConsentsRelationManager.php` |
| Live Mentor AI: tombol *Mentor* melayang di semua halaman mentee, paham halaman/soal yang sedang dibuka, template pertanyaan, harga Diamond bertingkat per hari, gaya jawaban (Pengaturan + saat pertama dibuka), masukan setelah sesi | semua halaman aplikasi, `/pengaturan` | `app/Livewire/Mentor/LiveChat.php`, `LiveMentorService.php`, `LiveMentorContextService.php`, `app/Ai/Agents/LiveMentorAgent.php`, `config/live_mentor.php`, `resources/js/mentor-focus.js` |
| SEO, sitemap, health check | `/sitemap.xml`, `/up`, `/health` | `app/Http/Controllers/SitemapController.php`, `HealthCheckController.php`, `config/seo.php` |

### Aturan bisnis ringkas

- **Batas beasiswa per paket** (Gratis 2, Pro 7, Max 12, `config('plans.*.max_scholarships')`, tidak pernah melebihi `ScholarshipApplicationService::MAX_SELECTIONS` 12), dikunci dengan `lockForUpdate` di `select()`; duplikat dicegah unique index `(user_id, scholarship_id)`.
- **Antrean beasiswa** diurutkan deadline terdekat; setelah jalur belajar satu beasiswa selesai, `ScholarshipPathService` membuka beasiswa berikutnya (idempoten).
- **Tiga atribut modul berbeda:** `modules.type` (format penyajian, kolom lama), `modules.category` (`inti` / `template` / `perpustakaan`), `modules.content_status` (`draft` / `published`). Draf 404 di player dan tidak masuk jalur belajar; publikasi hanya lewat aksi Filament yang lolos `ModuleReadinessService`.
- **Jalur belajar personal** = modul Inti + modul Template beasiswa yang sedang difokuskan. Progres Inti dibagi lintas beasiswa.
- **Histori mentee tidak bisa terhapus:** Scholarship/Module/Fase yang sudah punya histori menolak `delete()`; gunakan status Closed/Archived atau *Jadikan draf*.
- **Persetujuan legal:** daftar wajib mencentang S&K + Kebijakan Privasi dan pernyataan usia (divalidasi di `CreateNewUser`). Mentee tanpa persetujuan versi terkini (akun Google baru, akun lama, versi naik) diarahkan ke `/persetujuan` oleh middleware `legal.consent`. Menaikkan `legal.documents.{terms,privacy}.version` = semua mentee menyetujui ulang; menaikkan `cookies` = banner muncul lagi.
- **Bantuan AI menulis harus dimiliki ulang mentee:** draf AI Kenali diri/Jalur hanya dari fakta yang sudah disimpan mentee, disimpan di `journey_ai_drafts` (bukan jawaban), dan mentee menulis ulang dengan gayanya sendiri; meter "Kata-katamu" memberi peringatan bila masih mirip teks AI.
- **AI hanya untuk konten** (feedback, mentor, kerangka, draf yang ditulis ulang mentee). Urutan beasiswa, batas 5, unlock modul, dan gate checkpoint dihitung deterministik dari database.

Detail lengkap: [`AGENTS.md`](AGENTS.md) dan [`docs/architecture.md`](docs/architecture.md).

### Alur kerja penyusun kurikulum (admin)

1. Buat modul (selalu tersimpan sebagai **Draf**).
2. Isi informasi dasar, kata pengantar, materi Pahami (ringkasan, poin penting, **kolom Inti Materi**, link video YouTube opsional — link tonton/youtu.be/shorts otomatis diubah jadi pemutar, modul tanpa link menampilkan "Tidak ada materi video"; kata pengantar dan ringkasan memakai editor Markdown; isi kolom Inti Materi memakai editor WYSIWYG (subjudul H2/H3, tebal, daftar, ukuran huruf, jenis huruf, warna teks, sorot, kutipan, tabel, link) yang tampil sama dengan halaman mentee; modul lama dikonversi otomatis saat disimpan; cek hasilnya di *Pratinjau*), pertanyaan brainstorming, **saran pertanyaan AI Mentor** (jawaban tim opsional), dan rubrik AI.
3. Tambah Quick Question dan Latihan praktik dari tabel di halaman modul.
4. Buka **Pratinjau**, perbaiki item merah di checklist kelengkapan, lalu **Terbitkan**.

Menu admin dikelompokkan sama dengan menu mentee (revisi 2026-12-05): Beasiswa, Latihan, Game, Toko & Diamond, Lonceng & Event, Landing & Bantuan, Pemantauan Mentee, Pengaturan Situs, Administrasi Sistem; kurikulum modul lama (Fase, form praktik, Quick Question, checkpoint, jawaban praktik, feedback modul) tidak tampil di menu lagi (URL lama tetap bisa dibuka), Modul pindah ke Latihan sebagai *Modul teori Try Out*, Google Analytics dan Peran ada di Administrasi Sistem (revisi 2026-12-06 malam). Dashboard (revisi 2026-12-06, gaya tampilan CEO skular-dashboard): **Ringkasan** (`WeeklyInsight`, `DashboardInsightsServiceInterface`: sapaan + rentang yang bisa diklik untuk kalender interaktif (preset Hari ini/7/30/90 hari/Bulan ini/Bulan lalu/Tahun ini + pilih dua tanggal, zona WIB, default 7 hari), satu kalimat inti, satu baris total (total pengguna, total pembeli, pengguna aktif mingguan) per tanggal akhir, empat angka rentang vs rentang sebelumnya dengan grafik di dalam rentang (klik angka untuk ganti grafik), lalu perjalanan mentee yang daftar di rentang itu Daftar akun → Profiling → Pilih beasiswa → Cek kecocokan → Mulai siapkan berkas → Ambil Paket Daftar → kirim pendaftaran → bayar (North Star Langkah v2) dengan titik macet ditandai merah; angka uang hanya untuk admin yang boleh membaca Pesanan), lalu **Grafik pengguna** (pendaftar, DAU, pembelian, kunjungan; klik titik untuk rincian hari: halaman, sumber, jam aktif), **Perilaku & retensi** (jam aktif, peta hari × jam, halaman sering dibuka/paling lama/paling ditinggal dengan asal & tujuan, sumber, retensi mingguan) dan **Keluhan & kebutuhan** (keduanya terlipat, Super Admin), lalu kartu "Perlu ditindak" (persetujuan uang, aduan beasiswa, tiket, Tukar Diamond). Revisi 2026-12-09: **Langkah per beasiswa** (berapa mentee menyelesaikan tiap langkah Daftar per beasiswa, titik macet) dan **Profil mentee** (sebaran jawaban profiling, mentee paling umum, persona + % pembeli) ikut di dashboard; retensi menghitung semua aktivitas mentee (`App\Support\MenteeActivity`); *Keluhan & kebutuhan* ada di Operasional & teknis dengan saran solusi per item. Dashboard ini khusus angka dan grafik untuk CEO; pintasan per menu mentee, error sistem, status sinkron ke dashboard tim, dan widget operasional ada di **Operasional & teknis** (`/admin/operasional`). Widget era modul (`StatsOverview`, `CurriculumOverview`, `ContentReadiness`, `ModuleFeedbackSummary`, `MenteeFunnel`, `JourneyProgress`) tidak lagi tampil di dashboard (`Dashboard::RETIRED_WIDGETS`). **Pengaturan Situs** (`/admin/pengaturan-situs`): Admin Product mengubah teks loading, misi/EXP, aturan game, Daftar, Beasiswa, Latihan, dan Toko tanpa coding; perubahan uang (harga, Diamond, voucher, batas paket, kuota AI) berlaku setelah persetujuan ganda (`SITE_SETTINGS_MONEY_APPROVALS`, default 2 penyetuju berbeda; selama baru ada satu Super Admin/Co-Admin cukup 1, otomatis 2 begitu penyetuju kedua ditambahkan), di *Persetujuan dan riwayat*. **Ukuran tampilan** admin (revisi 2026-12-06): tombol Kecil/Sedang/Besar di bar atas panel, disimpan per browser; Besar (default) tampil lega seperti pratinjau yang dipilih tim, Kecil memakai huruf lebih kecil dan halaman lebih lebar. Semua grup menu admin terlipat dulu.

Role: `super_admin` (melewati semua cek izin), `co_admin` (ikut menyetujui perubahan uang), `admin_product` (kurikulum + produk), `staff_divisi` (izin dari `RoleSeeder`), `staff_modul` (izin diatur di halaman Role Shield). Role baru hanya bisa masuk panel bila namanya terdaftar di `App\Enums\AdminRole`; field "Role admin" di form Pengguna hanya menawarkan (dan memvalidasi di server) role tersebut.

---

## 7. Perintah Penting

```bash
composer dev              # php artisan serve + vite (paralel)
npm run dev               # Vite dev server saja (vp dev)
npm run build             # build aset production (vp build) — hasilnya di-commit
php artisan migrate       # jalankan migration

composer test             # config:clear + Pint (test) + PHPStan + seluruh test — gerbang sebelum merge
composer ci:check         # rantai yang sama dengan CI
composer lint             # Pint (perbaiki format)
composer types:check      # PHPStan / Larastan level 7

vendor/bin/pest tests/Feature/Learning/MentorChatQuotaTest.php     # satu file test
vendor/bin/pest --filter "the default limit is five questions"      # satu test

# Setelah menambah/mengganti nama resource Filament:
php artisan shield:generate --all --panel=admin
php artisan db:seed --class=RoleSeeder
```

Scheduler dibutuhkan (`php artisan schedule:run` tiap menit) untuk task di `routes/console.php`, termasuk `tryout:close-expired` (tiap menit) dan `iq:close-expired` (tiap 5 menit). Impor bank soal Try Out dari CLI: `php artisan tryout:import bank.json --dry-run`; bank soal Tes IQ: `php artisan iq:import database/data/iq/bank-soal-v0.1.json --dry-run` (soal Visuospasial tersimpan nonaktif sampai gambar + teks alternatif diunggah di admin). Bila PHPStan kehabisan memori di mesin lokal, jalankan `vendor/bin/phpstan analyse --memory-limit=2G`. Data beasiswa yang dicek manual tim (besaran dana, berkas, tahapan, sumber) ada di `database/data/scholarships/curated.json` dan dipasang otomatis oleh migration; pasang ulang dengan `php artisan scholarships:apply-curated --apply` (tanpa `--apply` = pratinjau, `--only=slug` untuk satu beasiswa, `--force` untuk mengganti checklist buatan tim). Riset AI mendalam (`scholarships:research`) juga mencari halaman pembanding di internet untuk cek silang besaran dana (`AI_RESEARCH_CROSS_CHECK`, default aktif).

---

## 8. Deployment

Repo tidak berisi skrip deploy otomatis; langkah yang dipakai saat ini:

### Gerbang sebelum rilis

```bash
composer ci:check         # Pint + PHPStan + seluruh test
npm ci && npm run build   # lalu commit SEMUA file baru di public/build/assets + manifest.json
composer audit --locked
npm audit --omit=dev
```

### Gerbang halaman legal (sebelum `PREMIUM_ENABLED=true` dan aktivasi Midtrans production)

1. Isi env `LEGAL_*` (lihat `.env.example`) dan keputusan terbuka di `PROGRES-LEGAL.md`.
2. `php artisan legal:check` di server production harus lulus (gagal bila halaman legal masih memuat `[ISI` atau `[KEPUTUSAN`).
3. Tinjauan konsultan hukum atas keempat halaman.
4. Refund belum punya alur di aplikasi: ikuti [`docs/refund-manual.md`](docs/refund-manual.md).

### Langkah setiap deploy

```bash
php artisan down                               # opsional untuk rilis besar
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan db:seed --class=RoleSeeder --force  # izin admin baru (Pembayaran)
php artisan tryout:sync-sets                   # set Try Out lengkap dari database/data/tryout (idempoten)
php artisan queue:restart                      # worker memuat kode job terbaru
php artisan optimize                           # cache config, route, event, view
php artisan view:cache                         # wajib: hindari kompilasi view di request pertama
php artisan filament:optimize
php artisan legal:check                        # production: gagal bila halaman legal masih ada [ISI]
php artisan up
```

### Mode under construction (`UNDER_CONSTRUCTION`)

Untuk pembaruan yang membuat halaman mentee belum layak dibuka, tapi tim tetap harus bisa bekerja di `/admin`:

1. Ubah `UNDER_CONSTRUCTION=true` di `.env` server.
2. Jalankan `php artisan optimize`. **Wajib**: config dan route di-cache, dan kondisi dibaca di `routes/web.php` saat route dimuat. Tanpa langkah ini perubahan env tidak terbaca.
3. Reload PHP-FPM bila OPcache `validate_timestamps=0`.
4. Untuk mematikan: `UNDER_CONSTRUCTION=false`, lalu `php artisan optimize` (dan reload PHP-FPM bila perlu).

Saat aktif, `/`, `/faq`, `/premium`, `/sitemap.xml`, `/persetujuan`, `/settings/*`, dan seluruh halaman mentee menampilkan halaman "Skular sedang diperbarui" (503, `Retry-After: 3600`, `noindex`; request JSON mendapat JSON 503). Yang tetap jalan: `/up`, `/health`, webhook Midtrans, panel `/admin`, empat halaman legal, login/daftar/reset password, dan login Google (setelah login mentee mendarat di halaman pemeliharaan).

Bedanya dengan `php artisan down`: mode bawaan Laravel memblokir **semua** request, termasuk admin dan webhook Midtrans (kecuali `/up` dan `/health`), dan tidak memakai env. Pakai `down` untuk jeda singkat saat deploy; pakai `UNDER_CONSTRUCTION` untuk pemeliharaan yang lebih lama.

Risiko yang tersisa: tab yang sudah terbuka sebelum mode aktif masih bisa mengirim aksi Livewire (`POST /livewire-*/update`, mis. menyimpan jawaban praktik), karena endpoint itu juga dipakai panel admin dan tidak diblokir.

### Kebutuhan runtime

| Komponen | Keterangan |
|---|---|
| Queue worker | Wajib bila `PREMIUM_ENABLED=true` atau ada event terbit (email pengingat event masuk antrean `reminders`): `php artisan queue:work --queue=payments,reminders,default` di bawah Supervisor (restart otomatis). Tanpa worker, pembayaran masuk tapi Pro belum aktif dan email tidak terkirim; panel admin menampilkan "Notifikasi tertahan" |
| Scheduler | Cron `* * * * * php artisan schedule:run`: pengingat deadline dan Pro berakhir, pengingat event (`events:remind` tiap 15 menit), antrean ulang pembayaran tertahan (`payments:requeue-stuck`), pengecekan order pending lebih dari 25 jam ke API Midtrans (`payments:reconcile-pending` tiap jam; order yang tidak pernah dibayar menjadi kedaluwarsa), dan sinkron ke dashboard tim (`dashboard:sync` tiap 10 menit, `--snapshot` 23:55 WIB) |
| Email | `MAIL_MAILER=resend` + `RESEND_API_KEY`, domain pengirim terverifikasi di Resend (bukan SMTP hosting: email domain dibuang sejam bila beberapa pengiriman gagal) |
| URL notifikasi Midtrans | Isi di dashboard Midtrans: `{APP_URL}/payments/midtrans/notification` |
| PHP | 8.3+ dengan OPcache aktif; reload PHP-FPM setiap deploy bila `validate_timestamps=0` |
| Database | MySQL 8+ atau PostgreSQL 15+ (bukan SQLite) |
| Queue worker | **Tidak wajib** untuk penilaian AI praktik: penilaian pertama dan *Nilai ulang* berjalan sinkron di request web. Saat ini tidak ada job lain di codebase. Job `EvaluatePracticeFeedback` lama yang masih tersisa di tabel `jobs` tidak bisa dijalankan lagi (kelasnya dihapus) dan akan masuk `failed_jobs` bila ada worker; jawaban terkait tampil macet lalu mendapat tombol *Nilai ulang* setelah 75 detik |
| Timeout request | Penilaian praktik menahan request Livewire paling lama ±49 detik (22 dtk × 2 percobaan + jeda 5 dtk). Batas request di depan PHP harus **≥ 60 detik** (`PracticeSubmissionService::REQUEST_TIME_LIMIT_SECONDS`): nginx `fastcgi_read_timeout`/`proxy_read_timeout` (default 60), PHP-FPM `request_terminate_timeout` (0 atau ≥ 60), Apache/LiteSpeed (default 300), Cloudflare (100). Evaluasi menaikkan `max_execution_time` ke 60 bila lebih kecil. Bila batas server lebih pendek, turunkan dulu anggaran di kode (lihat `docs/ai-features.md`) |
| Storage | Persisten & privat: bukti pendaftaran di disk `local`; twibbon dan gambar kartu beasiswa (`scholarships/`, WebP ≤512 px hasil resize GD) di disk `public` (`php artisan storage:link`). GD dengan dukungan WebP disarankan; tanpa WebP gambar disimpan sebagai JPEG |
| HTTPS | Wajib; isi `TRUSTED_PROXIES` bila di belakang load balancer |
| Health check | `GET /up` (liveness), `GET /health` (database + cache, 503 bila gagal). Probe `/health/queue` sudah dihapus karena penilaian praktik tidak lagi lewat queue |
| Uji beban | `tests/Load/skular-smoke.js` (k6), jalankan ke staging |

> CI didefinisikan di `.github/workflows/tests.yml`, tetapi folder `/.github` saat ini tercantum di `.gitignore`, sehingga workflow tidak ikut ter-push. Lihat laporan dokumentasi.
