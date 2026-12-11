# Database Skular

Sumber: migration di `database/migrations` (dijalankan pada SQLite) dan relasi di `app/Models`. Tipe kolom di bagian 3 adalah tipe hasil migration pada SQLite; di MySQL/PostgreSQL production nama tipenya sedikit berbeda (mis. `json` → `json`, di SQLite tampil `text`). Tabel framework (`migrations`, `cache*`, `jobs`, `job_batches`, `failed_jobs`, `sessions`, `password_reset_tokens`) tidak dicantumkan.

> Aturan: migration hanya boleh **additive**. Jangan mengubah migration lama; buat migration baru. Uji di salinan data sebelum production.

## 1. ERD (tabel domain)

```mermaid
erDiagram
    users ||--o{ scholarship_applications : memilih
    scholarships ||--o{ scholarship_applications : dipilih
    clusters ||--o{ users : "bidang mentee"
    clusters ||--o{ scholarships : "bidang beasiswa"
    fases ||--o{ modules : berisi
    scholarships ||--o{ modules : "modul template"
    modules ||--o{ module_core_sections : "inti materi"
    modules ||--o{ quick_questions : punya
    modules ||--o{ practice_forms : punya
    modules ||--o{ module_cv_sources : "referensi CV"
    practice_forms ||--o{ module_cv_sources : "sumber CV"
    users ||--o{ checkpoints : progres
    modules ||--o{ checkpoints : progres
    fases ||--o{ checkpoints : progres
    users ||--o{ user_practice_responses : menjawab
    practice_forms ||--o{ user_practice_responses : dijawab
    modules ||--o{ user_practice_responses : ""
    users ||--o{ user_brainstorming_sessions : brainstorming
    practice_forms ||--o{ user_brainstorming_sessions : ""
    modules ||--o{ user_brainstorming_sessions : ""
    users ||--o{ module_feedbacks : memberi
    modules ||--o{ module_feedbacks : menerima
    users ||--o{ module_mentor_usages : kuota
    modules ||--o{ module_mentor_usages : kuota
    faq_categories ||--o{ faqs : berisi
    users ||--o{ passkeys : punya
    users |o--o{ scholarship_info_reports : melaporkan
    scholarships ||--o{ scholarship_info_reports : dilaporkan
    users |o--o{ support_tickets : "minta bantuan"
```

Role & permission memakai tabel spatie/laravel-permission: `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`.

## 2. Catatan per tabel (aturan yang tidak terlihat dari skema)

| Tabel | Catatan |
|---|---|
| `users` | Akun mentee dan admin. `tags` = JSON list label admin (mis. `alumni_akademi_unggulan`) untuk event undangan dan memisahkan data masukan. `feedback_commitment_at` = waktu mentee menyetujui komitmen akses gratis (masukan jujur di akhir setiap modul); null = modul belum bisa dibuka. Kolom profiling (`level`, `age`, `gpa`, `has_sktm`, `desired_level`, `desired_location`, `cluster_id`, `phone`, `profile_completed_at`) diisi sekali oleh `ProfilingService::complete()`. `onboarding_tours` = JSON `{kunci tur: waktu}` tur Product Tour yang sudah selesai/dilewati (`ProductTourService`); tur landing untuk pengunjung disimpan di localStorage. Admin = user dengan role Shield; `canAccessPanel()` menolak mentee. |
| `scholarships` | Katalog beasiswa. `status` (`draft`/`active`/`closed`/`archived`): hanya `active` & `closed` yang tampil ke mentee. `link` = tautan sumber resmi. `key_benefits`, `values_sought` = JSON list. `image_path` = gambar kartu opsional di disk `public` (bukan logo penyelenggara, lihat aturan 10 AGENTS.md); upload ≤5 MB di-resize ke WebP ≤512 px dan file asli dibuang; file lama dihapus saat diganti. Menolak `delete()` bila sudah dipilih mentee. `requires_essay`/`requires_interview`/`requires_language_test` (default aktif) menentukan langkah khusus di Daftar; bila esai dan wawancara mati, langkah cerita bersama disembunyikan. `video_url` = video materi YouTube opsional di Persiapkan Berkasnya. Riset AI (revisi 2026-12-06): `research_documents` (`[{key, name, detail, required, example, source_url}]`), `research_files`, `research_sources`, `research_status`, `research_started_at`, `researched_at` ("Last updated", refresh maks sekali per `ai.scholarship_research.refresh_days`). |
| `scholarship_info_reports` | Laporan "Informasi Tidak Akurat?" dari halaman detail beasiswa. `field` = `ReportedField` (tanggal buka, deadline, persyaratan, kuota, benefit, tautan, lainnya), `status` = `ReportStatus` (`new`/`in_review`/`accepted`/`rejected`). Teks disimpan polos (tag dibuang). Anti-spam di `ScholarshipReportService`: maks 5 laporan per mentee per 24 jam dan 1 laporan terbuka per (mentee, beasiswa, bagian). `user_id` dan `reviewed_by` di-*null*-kan saat akun dihapus (laporan tetap ada); `scholarship_id` *restrict* dan dihitung di `hasMenteeHistory()`, jadi beasiswa yang punya laporan tidak bisa dihapus. `source_url` hanya untuk admin. Menerima laporan **tidak** mengubah data beasiswa otomatis. `ai_read_at` = kapan riset AI membaca laporan ini; `escalated_at` = laporan lanjutan dari mentee yang sama setelah AI membaca (jalur "Perlu tim" di Filament). |
| `scholarship_quality_ratings` | Riwayat rating kualitas data beasiswa (V2.25.0, append-only, `ScholarshipQualityService`): `rating` 1-5, `source` `curated`/`admin`, `note`, `reports_count` (laporan mentee sejak rating sebelumnya). Rating yang berlaku ada di `scholarships.quality_rating`/`quality_source`/`quality_rated_at`/`quality_rated_by`/`quality_note`; rating admin 3+ mengunci data dari AI, 1-2 membukanya untuk riset ulang. `user_id` di-*null*-kan saat akun dihapus. |
| `support_tickets` | Tiket dari halaman Bantuan (`/bantuan`): `category` = `SupportTicketCategory` (bug, error, akun, modul, AI, beasiswa, lainnya), `status` = `SupportTicketStatus` (`new`/`in_progress`/`resolved`/`closed`). Teks disimpan polos; `screenshot_path` di disk `local` (privat, hanya bisa diunduh admin); `user_agent` dicatat dari request. Maks 5 tiket per mentee per 24 jam (`SupportTicketService`). `user_id`/`handled_by` di-*null*-kan saat akun dihapus. `admin_note` tidak pernah tampil ke mentee. |
| `voucher_codes` | Kode voucher dari admin (Filament Pembayaran): `code` unik, `percent`, periode `starts_at`/`ends_at`, `max_claims`/`claimed_count`, `valid_hours` setelah diklaim, `is_active`. |
| `user_vouchers` | Voucher milik mentee (dari klaim kode atau gacha): `code` unik, `percent`, `source`, `expires_at`, `used_at` (diisi webhook setelah bayar). `orders.user_voucher_id` menunjuk voucher yang dipakai. |
| `voucher_spins` | Riwayat putaran gacha/tebak kotak per mentee (`game`, `percent`, `user_voucher_id`), dipakai untuk batas harian `voucher.spins_per_day`. |
| `coin_transactions` | Buku besar Koin Skular (revisi 2026-12-06): `amount` (+ isi/hadiah, - belanja), `balance_after`, `reason` (topup, game_earn, game_spend, admin), `reference` unik per user (mis. `order:12`). Saldo cepat di `users.coin_balance`; keduanya berubah dalam satu transaksi di bawah `lockForUpdate`. `products.coin_amount` terisi = paket isi Diamond (revisi 2026-12-08, dulu Koin; harga abstrak, tanpa kurs di UI). Reason tambahan: `mission` (misi harian, `mission:{key}:{tanggal}`), `shop` (Tukar Diamond, `shop:{redemption}`). |
| `site_settings` | Override nilai config dari Pengaturan Situs (revisi 2026-12-05): `key` unik (dot notation, atau `path|item`), `value` JSON, `updated_by`. Baris dihapus bila nilai kembali sama dengan kode. |
| `site_setting_changes` | Log setiap perubahan Pengaturan Situs: `key`, `label`, `group`, `is_money`, `old_value`/`new_value` JSON, `status` (applied/pending/rejected/cancelled/stale), `reason`, `decision_note`, `proposed_by`, `decided_by`, `reverts_change_id`, `applied_at`, `decided_at`. Tidak pernah diedit atau dihapus. |
| `site_setting_approvals` | Persetujuan ganda: satu baris per penyetuju per usulan (unik `site_setting_change_id` + `user_id`). |
| `diamond_redemptions` | Penukaran Diamond (revisi 2026-12-08): `item` (key `coins.shop`), `cost`, `status` (pending/done/cancelled), `note`, `handled_at`. Layanan instan (bantuan AI) langsung `done`; permintaan (event privat, coaching) `pending` sampai tim menanganinya di Filament. `journey_ai_usages.bonus` = tambahan kuota AI hari itu dari Diamond. |
| `scholarship_applications` | Pilihan beasiswa mentee (`test_score` = skor tes bahasa yang dicatat di Jalur): batas per paket (Gratis 2, Pro 7, Max 12; `ScholarshipApplicationService::maxSelections()`, plafon `MAX_SELECTIONS` 12); `documents_confirmed_at` = kapan mentee menyimpan checklist berkas hasil riset AI, unique `(user_id, scholarship_id)`, satu `is_primary`. Status `selected → submitted → result_reported` + `result`. Bukti pendaftaran di disk `local` (privat). |
| `fases` | Pengelompokan modul; urutan fase menentukan roadmap. Menolak `delete()` bila salah satu modulnya punya histori mentee. |
| `modules` | `is_tryout_theory` (bool): modul teori Try Out, disembunyikan dari Perpustakaan dan 404 di `ModulePlayer`, hanya dibaca Pro di `/tryout/{slug}/teori` dan oleh mentor AI Try Out. Tiga atribut berbeda: `type` (format penyajian, kolom lama), `category` (`inti`/`template`/`perpustakaan`), `content_status` (`draft`/`published`). `scholarship_id` hanya untuk `template` (dikosongkan otomatis untuk kategori lain). JSON: `insights` (list string), `brainstorming_questions`, `mentor_suggestions` (`[{question, answer|null}]`, maks 5). `inti_material` = teks Inti Materi lama (fallback bila belum ada `module_core_sections`). `ai_knowledge` = rubrik/basis pengetahuan untuk AI. Menolak `delete()` bila punya checkpoint/jawaban praktik. Sumber data diri CV untuk panel "Data dirimu" di langkah Praktik lewat `module_cv_sources` (`Module::cvSources()`). |
| `module_core_sections` | Kolom Inti Materi (subjudul + isi), urut `ordering`. Dikelola lewat Repeater di editor modul. `body_format` (`App\Enums\MaterialFormat`): `markdown` untuk data lama, `html` setelah disimpan dari editor WYSIWYG (RichEditor). Body HTML tanpa teks (`<p></p>`) dianggap kosong (`ModuleCoreSection::hasBody()`). |
| `quick_questions` | Pernyataan Benar/Salah (`answer` boolean) + `explanation`, dikoreksi sistem di langkah Quick Question. |
| `practice_forms` | Latihan praktik. `fields` = skema JSON pertanyaan (`name`, `label`, `type`, `required`, `placeholder`, `help_text`, `options`). `include_in_cv` + `cv_ordering` untuk halaman CV. Halaman CV dan panel referensi hanya membaca form `is_active` milik modul `published` (`PracticeForm::cvSources()`), mengikuti urutan `fields` saat ini, dan melewati field `file`. `cv_button_label` (maks 60, nullable) = teks tombol "Tampilkan {label}" di modul lain; kosong = judul form. |
| `module_cv_sources` | Pivot modul ↔ latihan `include_in_cv` (bukan milik modul itu sendiri) yang jawabannya ditampilkan ke mentee sebagai **referensi saja** di langkah Praktik; tidak pernah mengisi atau mengirim jawaban. Unique `(module_id, practice_form_id)`, cascade dari kedua sisi. Dipilih admin di editor modul (section "6. Data diri dari CV mentee"); aturan sumber divalidasi di server. Sync pivot tidak memicu event model, jadi halaman Create/Edit Modul memanggil `ContentCache::bump()`. |
| `user_practice_responses` | Jawaban praktik, **satu baris per (user, practice_form)** (unique). Resubmit memperbarui baris dan menambah `attempts`. `ai_status` (`pending`/`processing`/`completed`/`failed`), `ai_feedback` (JSON), `ai_score` (0–100, hanya untuk admin; mentee melihat label), `ai_error`. |
| `journey_experiences` | Pengalaman STAR+L mentee (Kenali diri): kategori, info (peran, tahun, level, status), `situasi`/`tugas`/`aksi`/`hasil`/`pelajaran`, `is_champion` + `champion_position` (urutan jagoan, 3-6 pengalaman), `assist` = JSON per bagian `{originality, ai_draft_id}` bila mentee berangkat dari draf AI. Lengkap = S, T, dan A terisi. |
| `journey_answers` | Jawaban Langkah 2/3, **satu baris per (user, question_key)**; simpan ulang menambah `attempts`. `mode` = `self`/`ai`, `journey_ai_draft_id` + `originality` (0-100, hanya internal; mentee melihat label) bila berangkat dari draf AI milik mentee sendiri. |
| `journey_ai_drafts` | Draf/rapian AI (Kenali diri, esai). **Tidak pernah dipakai sebagai jawaban.** `facts` = `{sources, notes, original}`; `original` = teks mentee sebelum dirapikan, tidak dihitung tersalin oleh meter. |
| `journey_ai_usages` | Kuota bantuan AI per mentee per hari (`AI_JOURNEY_DAILY_LIMIT`), direservasi dengan `lockForUpdate`, dikembalikan bila panggilan gagal. |
| `essay_blocks` | Esai per jalur per blok (`hook`, `perkenalan`, ...), unique `(scholarship_application_id, block_key)`; `is_done`, `originality` (internal). |
| `application_stage_results` | Hasil tiap tahap seleksi yang dilaporkan mentee, unique `(scholarship_application_id, stage)`; hasil akhir diteruskan ke `ScholarshipApplicationService::reportResult()`. |
| `xp_events` | XP kecil per pencapaian, unique per `(user_id, source)` agar tidak dobel; dipakai untuk total XP, lencana, dan streak. |
| `content_overrides` | Teks halaman mentee yang diubah Admin Product (`key` = `ui:<nama>` atau `journey.<tipe>:<id>:<field>`). Kosong/sama dengan bawaan = baris dihapus. |
| `content_change_logs` | Log setiap simpan Admin Product (siapa, halaman, elemen, `before`/`after`), `reverted_at`/`reverted_by` saat Super Admin mengembalikan versi. Tidak pernah diubah/dihapus dari panel. |
| `checkpoints` | Progres modul per mentee (`locked`/`available`/`in_progress`/`completed`), `score` = rata-rata skor AI saat modul diselesaikan. Progres modul Inti dibagi lintas beasiswa. |
| `module_feedbacks` | Masukan mentee untuk modul, satu per user per modul. Form wajib (sejak Nov 2026): `helpful_score` 1-5, `difficulty` = `FeedbackDifficulty`, `open_question` (teks pertanyaan yang ditampilkan), `open_answer`, `low_score_reason` (wajib bila skor 1-3). Baris lama hanya berisi checklist `ratings` JSON + `suggestion` dan `helpful_score` null. Modul tidak bisa diselesaikan tanpa baris ber-`helpful_score` (`ProgressService::assertFeedbackSubmitted()`). Nama tabel di-set manual (`$table`). |
| `module_mentor_usages` | Kuota AI Mentor: `used` per `(user_id, module_id)` (unique). Direservasi dengan `lockForUpdate` sebelum memanggil LLM, dikurangi lagi bila gagal. |
| `user_brainstorming_sessions` | Jawaban brainstorming + kerangka AI, satu baris per (user, practice_form) (unique), agar bisa dilanjutkan di perangkat lain. |
| `twibbon_templates` | Gambar template + `placements` (JSON posisi teks) untuk generator twibbon. |
| `products` | Katalog paket berbayar (`pro_1bln`, `pro_12bln`): `price`, `launching_price`, `duration_days`. Harga dihitung ulang di server oleh `PricingService`, tidak pernah dari browser. |
| `orders` | Satu transaksi Midtrans. `promo_code`, `referrer_user_id`, `discount_amount` mencatat kode referral yang dipakai (pemilik kode disimpan untuk reward di masa depan; reward belum ada). `order_id` unik (`SKL-ymd-XXXXXXXX`), `status` = `OrderStatus`, `amount` dikunci saat checkout dan dicocokkan dengan `gross_amount` webhook. |
| `subscriptions` | Satu baris per user (unique `user_id`): `plan`, `active_until`, `reminded_7_for`/`reminded_1_for` (tanggal berakhir yang sudah diingatkan, perpanjangan mengulang siklus otomatis). Pro aktif bila `active_until` di masa depan. Pembelian saat Pro aktif melanjutkan dari `active_until`. |
| `payment_events` | Log mentah semua notifikasi Midtrans yang lolos tanda tangan dan cek nominal, untuk audit. `processed_at` terisi saat job selesai menerapkannya; yang masih kosong lama akan diantrekan ulang oleh `payments:requeue-stuck`. Juga berisi status yang diambil `payments:reconcile-pending` dari API status Midtrans untuk order yang notifikasinya tidak pernah datang. |
| `referral_codes` | Satu kode per mentee (unique `user_id`), 7 karakter tanpa karakter mirip. Dibuat saat pertama dibutuhkan (halaman Paket dan Tagihan atau saat dipakai). |
| `vault_documents` | Dokumen privat mentee Pro (disk `local`, tanpa URL publik, diunduh lewat controller milik pemilik). Batas di `config/plans.php` (50 file, 5 MB). Setelah Pro berakhir file tetap ada: bisa diunduh dan dihapus, tidak bisa menambah. |
| `checklist_items` | Checklist berkas per `scholarship_applications`; dibuat dari daftar bawaan saat pertama dibuka (plus SKTM bila beasiswa mensyaratkan). `vault_document_id` boleh null dan di-null-kan saat dokumen dihapus. |
| `reminder_logs` | Bukti pengingat deadline terkirim, unique `(application, days_before)` agar tidak terkirim dua kali. |
| `faq_categories`, `faqs` | FAQ publik; kategori berisi FAQ menolak `delete()`. |
| `landing_announcements` | Pesan ticker di atas landing page (`message` maks 160, `link_url` opsional: hanya https/`/`/`#`, `link_label`, `is_active`, `sort_order`, `starts_at`/`ends_at`). Diatur tim di Filament (Konten Publik > Pengumuman landing); dibaca `LandingAnnouncementService::current()` lewat `ContentCache`, maks 5 pesan. |
| `clusters` | Bidang studi untuk profiling & pencocokan. |
| `passkeys` | Kredensial WebAuthn (Laravel passkeys). |
| `user_consents` | Log persetujuan dokumen legal: satu baris per (user, `document`, `version`, `source`). `document` = `LegalDocument` (`privacy`/`terms`/`cookies`/`refund`), `source` = `ConsentSource` (`register`/`google`/`checkout`/`reconsent`), `age_confirmed` = pernyataan "18+ atau diizinkan orang tua/wali" (null bila tidak ditanya). Ditulis hanya oleh `ConsentService::record()` (tidak pernah di-update; versi baru = baris baru). **Tanpa alamat IP.** Ikut terhapus (cascade) saat akun dihapus. Pilihan cookie tidak disimpan di sini, melainkan di cookie browser `skular_cookie_consent`. |
| `events` | Event Skular (`type` = `EventType`: webinar/kelas_intensif/mentoring_personal). `slug` unik untuk URL `/event/{slug}`. `starts_at`/`ends_at` disimpan UTC, tampil WIB. `location_url` (Zoom/Meet) hanya tampil untuk peserta terdaftar mulai H-1 (`EventService::canSeeLink()`), tidak pernah masuk file .ics. `capacity` null = tanpa batas. `audience` = `EventAudience` (`semua`/`pro`/`undangan`); `undangan` memakai `invite_tag` yang dicocokkan dengan `users.tags`. `registration_questions` = list string, maks 3. `status` = `EventStatus` (`draft`/`published`/`cancelled`; hanya `published` tampil). `recording_url` diisi setelah acara (tab Rekaman). `is_free_preview` (bool, default false): rekaman event `pro` ini boleh ditonton mentee Gratis (`EventService::canWatchRecording()`); paling banyak satu event bertanda (hook `saved` di model melepas tanda event lain, *Duplikat event* tidak menyalinnya). Menolak `delete()` bila sudah punya pendaftar. |
| `event_registrations` | Satu baris per (event, mentee) (unique), dibuat hanya oleh `EventService::register()` di bawah `lockForUpdate` baris event (kapasitas tidak bisa terlewati; daftar dua kali mengembalikan baris yang sama). `answers` = `[{question, answer}]`. `status` = `EventRegistrationStatus` (`registered`/`cancelled`/`attended`/`no_show`; batal membebaskan kursi). `reminded_at` = `{day, hour}` pengingat yang sudah diantrekan (`events:remind`, idempoten). `feedback_score` 1-5 + `feedback_text` setelah acara. Event *restrict*, user *cascade*. |
| `activity_logs` | Log perilaku mentee (tanpa tool pihak ketiga): satu baris per aksi, `name` = `ActivityName` (`registered`, `scholarships_viewed`, `scholarships_filtered`, `scholarship_opened`, `match_cta_clicked`, `profiling_started`/`_completed`, `scholarships_selected`, `module_opened`/`_completed`, `practice_submitted`, `feedback_submitted`, `event_registered`/`_attended`, `premium_viewed`, `checkout_started`), `properties` = konteks kecil (mis. `module_id`, filter apa). Ditulis hanya lewat `ActivityTrackerInterface::track()` (satu insert sinkron, error ditelan dan dicatat ke log). `user_id` null untuk pengunjung; `session_key` = SHA-256 id sesi (bukan token sesi). Teks pencarian tidak disimpan. **Tanpa IP/user agent.** Tidak pernah di-update; ikut terhapus (cascade) saat akun dihapus. Dipakai widget admin "Funnel Mentee". |
| `page_views` | Revisi 2026-12-05: satu baris per tampilan halaman penuh (juga `wire:navigate`), ditulis middleware `TrackPageView` lewat `BehaviorTrackerInterface`. `token` (UUID untuk beacon durasi), `visit_key` (id kunjungan acak di session, 30 menit diam = kunjungan baru), `path`, `route_name`, `previous_path` (alur), `source` (utm_source / host referrer dipetakan `config('behavior.sources')` / `direct`), `referrer_host`, `utm_campaign`, `device`, `duration_seconds` (waktu tab terlihat dari `resources/js/behavior.js`, hanya kunjungan yang sama, maks 1800), `viewed_at`. **Tanpa IP, tanpa cookie tambahan.** Admin, aset, bot, dan POST tidak dicatat. Dihapus `behavior:prune` setelah `behavior.retention_days`; cascade saat akun dihapus. Kolom `users.acquisition_source/_campaign/_landing` = sumber pertama sebelum daftar. Dibaca `BehaviorAnalyticsService` untuk halaman Super Admin *Perilaku Pengguna*. |
| `tryouts` | Paket Try Out. `exam_type` = `TryoutExamType` (`ielts`; `sat` disiapkan, disembunyikan lewat `tryout.enabled_exam_types`). `status` = `ContentStatus`, diubah hanya lewat aksi *Terbitkan* (cek `TryoutReadinessService`). Teori 3 lapis: `theory_module_id` (modul `is_tryout_theory`), `theory_pdf_path` (disk `local`, privat; Pro hanya membacanya di viewer website, tidak bisa diunduh; `theory_pdf_name` = judul viewer), `materials_url`/`materials_label` (link jual PDF materi). Menolak `delete()` bila sudah punya attempt. |
| `tryout_sections` | Subtes per Try Out, unique `(tryout_id, skill)`, urut `ordering` (IELTS: L, R, W, S). Durasi disimpan detik (`duration_seconds` + `transfer_seconds`). `is_adaptive`, `start_level`, `questions_per_unit` (null = otomatis), batas putar audio per mode. Pool soal = unit di pivot `tryout_section_unit`. |
| `tryout_units` | Bank konten bersama: teks Reading (`passage`, Markdown), audio Listening (`audio_path` disk `public`, `transcript` **hidden**, hanya Pro/admin), tabel/peta, atau grup prompt W/S. Menolak `delete()` bila soalnya sudah dijawab. |
| `tryout_questions` | Satu soal; `question_type` = `TryoutQuestionType` (nilai = `tipe_ui` spesifikasi). `options` selalu `{A: teks, ...}` (dinormalisasi di hook `saving`). `answer_key`, `accepted_answers`, `answer_outline`, `explanation` **hidden**. `code` terkunci setelah dijawab; soal yang sudah dijawab diarsipkan (draf), tidak dihapus. |
| `tryout_attempts` | Satu kali mengerjakan Try Out (`mode` latihan/ujian, `status` = `TryoutAttemptStatus`, `overall_band`). Dibuat di bawah `lockForUpdate` baris user: satu attempt aktif per Try Out; Gratis 1 attempt per Try Out (`plans.free.tryout_free_attempts`). |
| `tryout_attempt_sections` | Satu baris per subtes attempt: `deadline_at` dari server, `current_level`/`final_level`, `current_unit_id` (blok aktif), `raw_score`, `band`, `audio_plays` (hitungan putar per unit, dari server), status penilaian AI Speaking (`ai_*`). |
| `tryout_answers` | Satu baris per soal yang **disajikan** (dibuat sebelum soal tampil, `response` null) lalu diisi saat dijawab, sehingga refresh menampilkan soal yang sama. Soal objektif yang belum dijawab saat subtes ditutup tetap punya baris (dihitung 0), dan slot yang belum sempat muncul diisi pemilih adaptif di level akhir (`served_at` kosong) agar Pembahasan Pro memuat semua soal (`TryoutAttemptService::fillReviewSlots()`, juga dijalankan saat Pembahasan attempt lama dibuka). Writing: esai + `band` per task + `ai_*`. Speaking: `transcript` dari browser mentee (Web Speech API) + `time_spent_seconds`; `audio_path`/`audio_deleted_at` tidak dipakai (tidak ada audio yang diunggah). |
| `tryout_mentor_usages` | Kuota mentor AI Try Out per `(user_id, tryout_attempt_id)` (unique), pola sama dengan `module_mentor_usages`. |
| `iq_tests` | Tes IQ Latihan: `code` unik (kunci impor), `duration_minutes` (20), `status` = `ContentStatus` (tes terbit terbaru yang dikerjakan), `material_pdf_path` (disk privat, **hidden**, hanya viewer), `mentor_notes` (**hidden**, konteks mentor AI). Tidak bisa dihapus bila ada percobaan. |
| `iq_questions` | Soal A-D per tes, unique `(iq_test_id, number)`. `subtest` = `IqSubtest`, `passage` (bacaan Teks), `image_path` (disk `public`) + `image_alt`, `answer_key` dan `explanation` **hidden**. `is_active` hanya bisa true bila `activationErrors()` kosong (soal, 4 pilihan, kunci A-D, gambar + alt untuk Visuospasial). Soal yang sudah dipakai percobaan tidak bisa dihapus. |
| `iq_attempts` | Satu percobaan: `question_ids` (soal aktif dibekukan saat mulai), `started_at`/`deadline_at` dari server, `status` = `IqAttemptStatus` (`in_progress`, `completed`, `expired` = waktu habis), `current_question_id`/`current_viewed_at` (pengukur waktu per soal), lalu saat ditutup: `answered_count`, `correct_count`, `score_percent`, `category`, `subtest_scores` (JSON `{subtes: {correct, total}}`). Tidak ada kolom angka IQ. Satu `in_progress` per akun (dijaga `lockForUpdate` di baris user). |
| `iq_answers` | Satu baris per soal percobaan (dibuat saat mulai): `choice` (pilihan terakhir), `changes`, `answered_at`, `time_spent_seconds` (data internal), `is_correct` diisi saat percobaan ditutup dengan kunci saat itu. |
| `iq_mentor_usages` | Kuota mentor AI Tes IQ per `(user_id, usage_date)` (unique, tanggal Asia/Jakarta). |
| `notices` | Notifikasi lonceng mentee (`category` Event/Promo/Fitur baru/Info, `url` hanya path internal atau https, jendela `starts_at`/`ends_at`). `users.notices_seen_at` menandai kapan mentee terakhir membuka lonceng; badge memakai cache jendela tayang yang dihapus setiap notifikasi disimpan. |
| `testimonials` | Kutipan asli pengguna untuk halaman Toko. Tampil hanya bila `is_active` **dan** `has_permission` (izin pemilik); form admin menolak simpan tanpa izin. |
| `game_statements` | Soal game "Benar atau Mitos?" (`is_true`, `explanation`). Game memakainya bila minimal `game.min_statements` aktif, selain itu soal bawaan `config/game.php`. |
| `users.ui_density`, `users.tours_enabled` | Preferensi tampilan (`compact`/`normal`/`large`) dan tur otomatis (default aktif). |
| `users.mentor_preferences` | Gaya jawaban Live Mentor AI (json: `length`, `tone`, `format`, `examples`, `note`, `saved_at`); kosong = gaya bawaan. |
| `scholarship_applications.essay_*` | `essay_mode` (`blocks`/`canvas`), `essay_canvas` (teks bebas, terpisah dari blok sehingga blok tidak pernah tertimpa), `essay_canvas_draft_id`, `essay_canvas_originality`, `essay_canvas_done_at` (kanvas selesai = esai selesai). |
| `admin_grants` | Log Pro manual (`pro_grant`/`pro_revoke`, hari + tanggal berakhir sebelum/sesudah) dan Diamond kiriman admin (`diamond`, jumlah, `batch` per kiriman massal); selalu dengan alasan dan admin pelakunya. Hanya ditulis `AdminGrantService`. |
| `agent_conversations`, `agent_conversation_messages` | Dibuat oleh migration laravel/ai. **Tidak dipakai** kode aplikasi saat ini (riwayat chat AI Mentor hanya di state komponen). |

## 3. Kolom per tabel

### `admin_grants`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `admin_id` | integer | ya |  |
| `user_id` | integer |  |  |
| `type` | varchar |  |  |
| `amount` | integer | ya |  |
| `reason` | varchar |  |  |
| `batch` | varchar | ya |  |
| `pro_until_before` | datetime | ya |  |
| `pro_until_after` | datetime | ya |  |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |

### `agent_conversation_messages`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | varchar |  |  |
| `conversation_id` | varchar |  |  |
| `participant_type` | varchar | ya |  |
| `participant_id` | integer | ya |  |
| `agent` | varchar |  |  |
| `role` | varchar |  |  |
| `content` | text |  |  |
| `attachments` | text |  |  |
| `steps` | text |  |  |
| `usage` | text |  |  |
| `meta` | text |  |  |
| `status` | varchar |  |  |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |

### `agent_conversations`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | varchar |  |  |
| `participant_type` | varchar | ya |  |
| `participant_id` | integer | ya |  |
| `title` | varchar |  |  |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |

### `checkpoints`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `user_id` | integer |  |  |
| `module_id` | integer |  |  |
| `fase_id` | integer |  |  |
| `status` | varchar |  | 'available' |
| `score` | integer | ya |  |
| `attempts` | integer |  | '0' |
| `metadata` | text | ya |  |
| `available_at` | datetime | ya |  |
| `started_at` | datetime | ya |  |
| `completed_at` | datetime | ya |  |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |

FK: `fase_id` → `fases.id` (on delete cascade); `module_id` → `modules.id` (on delete cascade); `user_id` → `users.id` (on delete cascade)

Unique: `(user_id, module_id)`

### `clusters`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `name` | varchar |  |  |
| `label` | varchar |  |  |
| `description` | varchar | ya |  |
| `icon` | varchar | ya |  |
| `ordering` | integer |  | '0' |
| `is_active` | tinyint |  | '1' |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |

Unique: `(name)`

### `faq_categories`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `name` | varchar |  |  |
| `slug` | varchar |  |  |
| `description` | text | ya |  |
| `sort_order` | integer |  | '0' |
| `is_active` | tinyint |  | '1' |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |

Unique: `(slug)`

### `faqs`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `faq_category_id` | integer |  |  |
| `question` | text |  |  |
| `answer` | text |  |  |
| `is_published` | tinyint |  | '0' |
| `is_featured` | tinyint |  | '0' |
| `sort_order` | integer |  | '0' |
| `published_at` | datetime | ya |  |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |

FK: `faq_category_id` → `faq_categories.id` (on delete restrict)

### `fases`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `title` | varchar |  |  |
| `subtitle` | varchar | ya |  |
| `fase_order` | integer |  | '0' |
| `short_description` | text | ya |  |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |

### `model_has_permissions`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `permission_id` | integer |  |  |
| `model_type` | varchar |  |  |
| `model_id` | integer |  |  |

FK: `permission_id` → `permissions.id` (on delete cascade)

### `model_has_roles`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `role_id` | integer |  |  |
| `model_type` | varchar |  |  |
| `model_id` | integer |  |  |

FK: `role_id` → `roles.id` (on delete cascade)

### `module_core_sections`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `module_id` | integer |  |  |
| `subtitle` | varchar |  |  |
| `body` | text |  |  |
| `body_format` | varchar |  | 'markdown' |
| `ordering` | integer |  | '0' |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |

FK: `module_id` → `modules.id` (on delete cascade)

### `module_feedbacks`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `user_id` | integer |  |  |
| `module_id` | integer |  |  |
| `ratings` | text | ya |  |
| `suggestion` | text | ya |  |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |

FK: `module_id` → `modules.id` (on delete cascade); `user_id` → `users.id` (on delete cascade)

Unique: `(user_id, module_id)`

### `module_cv_sources`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `module_id` | integer |  |  |
| `practice_form_id` | integer |  |  |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |

FK: `module_id` → `modules.id` (on delete cascade); `practice_form_id` → `practice_forms.id` (on delete cascade)

Unique: `(module_id, practice_form_id)` (`module_cv_sources_module_form_unique`)

### `module_mentor_usages`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `user_id` | integer |  |  |
| `module_id` | integer |  |  |
| `used` | integer |  | '0' |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |

FK: `module_id` → `modules.id` (on delete cascade); `user_id` → `users.id` (on delete cascade)

Unique: `(user_id, module_id)`

### `modules`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `fase_id` | integer |  |  |
| `title` | varchar |  |  |
| `modul_order` | integer |  | '0' |
| `summary_material` | text | ya |  |
| `insights` | text | ya |  |
| `inti_material` | text | ya |  |
| `type` | varchar |  | 'reading' |
| `duration` | integer | ya |  |
| `goal` | text | ya |  |
| `link_video` | varchar | ya |  |
| `ai_knowledge` | text | ya |  |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |
| `introduction` | text | ya |  |
| `category` | varchar |  | 'inti' |
| `scholarship_id` | integer | ya |  |
| `content_status` | varchar |  | 'draft' |
| `brainstorming_questions` | text | ya |  |
| `mentor_suggestions` | text | ya |  |

FK: `scholarship_id` → `scholarships.id` (on delete restrict); `fase_id` → `fases.id` (on delete cascade)

### `passkeys`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `user_id` | integer |  |  |
| `name` | varchar |  |  |
| `credential_id` | varchar |  |  |
| `credential` | text |  |  |
| `last_used_at` | datetime | ya |  |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |

FK: `user_id` → `users.id` (on delete cascade)

Unique: `(credential_id)`

### `permissions`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `name` | varchar |  |  |
| `guard_name` | varchar |  |  |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |

Unique: `(name, guard_name)`

### `practice_forms`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `module_id` | integer |  |  |
| `title` | varchar |  |  |
| `description` | text | ya |  |
| `fields` | text | ya |  |
| `ordering` | integer |  | '0' |
| `is_active` | tinyint |  | '1' |
| `include_in_cv` | tinyint |  | '0' |
| `cv_ordering` | integer |  | '0' |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |
| `cv_button_label` | varchar(60) | ya |  |

FK: `module_id` → `modules.id` (on delete cascade)

### `quick_questions`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `module_id` | integer |  |  |
| `question` | text |  |  |
| `answer` | tinyint |  | '1' |
| `explanation` | text | ya |  |
| `ordering` | integer |  | '0' |
| `is_active` | tinyint |  | '1' |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |

FK: `module_id` → `modules.id` (on delete cascade)

### `role_has_permissions`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `permission_id` | integer |  |  |
| `role_id` | integer |  |  |

FK: `role_id` → `roles.id` (on delete cascade); `permission_id` → `permissions.id` (on delete cascade)

### `live_mentor_messages`

Metadata setiap pertanyaan Live Mentor AI (revisi 2026-12-05). **Tidak menyimpan isi pertanyaan atau jawaban.**

| Kolom | Tipe | Nullable | Catatan |
|---|---|---|---|
| `id` | integer | tidak | PK |
| `user_id` | integer | tidak | FK `users.id` (cascade) |
| `session_uuid` | varchar | tidak | sesi chat (masukan diminta sekali per sesi) |
| `context_type` | varchar | ya | jenis halaman (`umum`, `langkah`, `soal`, `tryout`, `beasiswa`, `modul`, `iq`) |
| `context_ref` | varchar | ya | rujukan halaman/soal (mis. `tryout:R-12`) |
| `template_key` | varchar | ya | kunci template pertanyaan bila diketuk |
| `question_chars`, `answer_chars` | integer | tidak | panjang teks saja |
| `cost` | integer | tidak | Diamond yang dipotong |
| `status` | varchar | tidak | `pending` / `answered` / `failed` (gagal = Diamond dikembalikan) |
| `coin_reference` | varchar | ya | `live_mentor:{uuid}` di `coin_transactions` |
| `used_profile` | boolean | tidak | ringkasan profil ikut dikirim |
| `latency_ms` | integer | ya |  |
| `created_at`, `updated_at` | datetime | ya | harga bertingkat dihitung dari baris hari ini |

### `live_mentor_feedback`

Masukan setelah sesi Live Mentor: `user_id`, `session_uuid` (unik per user), `context_type`, `rating` (`bagus`/`biasa`/`kurang`), `tags` (json, kunci `live_mentor.feedback_tags`), `note` (≤300), `answers_count`. Tag yang berulang menjadi petunjuk gaya untuk mentee itu; tag yang dominan di semua mentee (`live_mentor.learning`) menjadi petunjuk umum.

### `roles`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `name` | varchar |  |  |
| `guard_name` | varchar |  |  |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |

Unique: `(name, guard_name)`

### `scholarship_applications`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `user_id` | integer |  |  |
| `scholarship_id` | integer |  |  |
| `status` | varchar |  | 'selected' |
| `is_primary` | tinyint |  | '0' |
| `selected_at` | datetime | ya |  |
| `submitted_at` | datetime | ya |  |
| `submission_proof` | varchar | ya |  |
| `submission_note` | text | ya |  |
| `submission_confirmed_at` | datetime | ya |  |
| `result` | varchar | ya |  |
| `result_reported_at` | datetime | ya |  |
| `metadata` | text | ya |  |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |
| `learning_completed_at` | datetime | ya |  |

FK: `scholarship_id` → `scholarships.id` (on delete cascade); `user_id` → `users.id` (on delete cascade)

Unique: `(user_id, scholarship_id)`

### `scholarship_info_reports`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `user_id` | integer | ya |  |
| `scholarship_id` | integer |  |  |
| `field` | varchar |  |  |
| `suggested_value` | text |  |  |
| `source_url` | varchar | ya |  |
| `note` | text | ya |  |
| `status` | varchar |  | 'new' |
| `reviewed_by` | integer | ya |  |
| `reviewed_at` | datetime | ya |  |
| `admin_note` | text | ya |  |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |

FK: `user_id` → `users.id` (on delete set null); `scholarship_id` → `scholarships.id` (on delete restrict); `reviewed_by` → `users.id` (on delete set null)

Index: `(scholarship_id, status)`; `(user_id, created_at)`

### `support_tickets`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `user_id` | integer | ya |  |
| `category` | varchar |  |  |
| `subject` | varchar |  |  |
| `description` | text |  |  |
| `page_url` | varchar | ya |  |
| `screenshot_path` | varchar | ya |  |
| `user_agent` | varchar | ya |  |
| `status` | varchar |  | 'new' |
| `handled_by` | integer | ya |  |
| `resolved_at` | datetime | ya |  |
| `admin_note` | text | ya |  |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |

FK: `user_id` → `users.id` (on delete set null); `handled_by` → `users.id` (on delete set null)

Index: `(status, created_at)`; `(user_id, created_at)`

### `scholarships`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `scholarship_name` | varchar |  |  |
| `institution` | varchar | ya |  |
| `level` | varchar |  |  |
| `location` | varchar | ya |  |
| `scope` | varchar | ya |  |
| `sktm_require` | tinyint |  | '0' |
| `minimum_value` | numeric | ya |  |
| `maximum_age` | integer | ya |  |
| `gender` | varchar(20) | ya |  |
| `school_grades` | json | ya |  |
| `max_graduate_years` | tinyint | ya |  |
| `language_minimums` | json | ya |  |
| `special_groups` | json | ya |  |
| `destination_countries` | json | ya |  |
| `double_funding` | varchar(20) | ya |  |
| `disability_lane` | tinyint |  | '0' |
| `opening_date` | date | ya |  |
| `closing_date` | date | ya |  |
| `estimated_quota` | integer | ya |  |
| `link` | varchar | ya |  |
| `image_path` | varchar | ya |  |
| `verification_date` | date | ya |  |
| `note` | text | ya |  |
| `status` | varchar |  | 'draft' |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |
| `cluster_id` | integer | ya |  |
| `key_benefits` | text | ya |  |
| `values_sought` | text | ya |  |
| `requires_essay` | tinyint |  | '1' |
| `requires_interview` | tinyint |  | '1' |
| `requires_language_test` | tinyint |  | '1' |
| `video_url` | varchar | ya |  |

### `twibbon_templates`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `name` | varchar |  |  |
| `description` | text | ya |  |
| `image_path` | varchar |  |  |
| `font_path` | varchar | ya |  |
| `placements` | text | ya |  |
| `is_active` | tinyint |  | '1' |
| `ordering` | integer |  | '0' |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |

### `user_brainstorming_sessions`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `user_id` | integer |  |  |
| `module_id` | integer |  |  |
| `practice_form_id` | integer |  |  |
| `answers` | text | ya |  |
| `outline` | text | ya |  |
| `summary` | text | ya |  |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |

FK: `practice_form_id` → `practice_forms.id` (on delete cascade); `module_id` → `modules.id` (on delete cascade); `user_id` → `users.id` (on delete cascade)

Unique: `(user_id, practice_form_id)`

### `user_practice_responses`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `user_id` | integer |  |  |
| `module_id` | integer |  |  |
| `practice_form_id` | integer |  |  |
| `answers` | text |  |  |
| `ai_feedback` | text | ya |  |
| `ai_score` | integer | ya |  |
| `ai_status` | varchar |  | 'pending' |
| `ai_error` | text | ya |  |
| `attempts` | integer |  | '1' |
| `submitted_at` | datetime | ya |  |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |

FK: `practice_form_id` → `practice_forms.id` (on delete cascade); `module_id` → `modules.id` (on delete cascade); `user_id` → `users.id` (on delete cascade)

Unique: `(user_id, practice_form_id)`

### `user_consents`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `user_id` | integer |  |  |
| `document` | varchar(20) |  |  |
| `version` | varchar(20) |  |  |
| `source` | varchar(20) |  |  |
| `age_confirmed` | tinyint(1) | ya |  |
| `accepted_at` | datetime |  |  |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |

FK: `user_id` → `users.id` (on delete cascade)

Index: `(user_id, document, version)`

### `users`

| Kolom | Tipe | Null | Default |
|---|---|---|---|
| `id` | integer |  |  |
| `name` | varchar |  |  |
| `email` | varchar |  |  |
| `email_verified_at` | datetime | ya |  |
| `password` | varchar |  |  |
| `remember_token` | varchar | ya |  |
| `created_at` | datetime | ya |  |
| `updated_at` | datetime | ya |  |
| `two_factor_secret` | text | ya |  |
| `two_factor_recovery_codes` | text | ya |  |
| `two_factor_confirmed_at` | datetime | ya |  |
| `google_id` | varchar | ya |  |
| `avatar_url` | varchar | ya |  |
| `level` | varchar | ya |  |
| `age` | integer | ya |  |
| `gender` | varchar(20) | ya |  |
| `has_disability` | tinyint | ya |  |
| `school_grade` | tinyint | ya |  |
| `graduation_year` | smallint | ya |  |
| `gpa` | numeric | ya |  |
| `has_sktm` | tinyint | ya |  |
| `other_scholarship` | tinyint | ya |  |
| `desired_level` | varchar | ya |  |
| `desired_location` | varchar | ya |  |
| `desired_countries` | json | ya |  |
| `school_name` | varchar(120) | ya | Nama sekolah (SMP/SMA/SMK) sekarang atau tujuan, langkah *Tempat studi* (revisi 2026-12-11) |
| `campus_is_target` | tinyint | ya | 1 = kampus di profil adalah kampus tujuan (mentee pindah jenjang), 0 = kampus sekarang, null = profil lama (dianggap kampus sekarang) |
| `cluster_id` | integer | ya |  |
| `phone` | varchar | ya |  |
| `subscription` | varchar | ya |  |
| `profile_completed_at` | datetime | ya |  |
| `onboarding_tours` | text | ya |  |

Unique: `(email)`; `(google_id)`

