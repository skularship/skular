<?php

namespace Database\Seeders;

use App\Contracts\ConsentServiceInterface;
use App\Contracts\IqAttemptServiceInterface;
use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Contracts\TryoutAnswerServiceInterface;
use App\Contracts\TryoutAttemptServiceInterface;
use App\Contracts\TryoutScoringServiceInterface;
use App\Contracts\XpServiceInterface;
use App\Enums\AiFeedbackStatus;
use App\Enums\ApplicationResult;
use App\Enums\ApplicationStatus;
use App\Enums\CheckpointStatus;
use App\Enums\ConsentSource;
use App\Enums\EducationLevel;
use App\Enums\LocationScope;
use App\Enums\TryoutAttemptStatus;
use App\Enums\TryoutExamType;
use App\Enums\TryoutMode;
use App\Enums\TryoutSkill;
use App\Models\ApplicationStageResult;
use App\Models\ChecklistItem;
use App\Models\Checkpoint;
use App\Models\Cluster;
use App\Models\EssayBlock;
use App\Models\IqAttempt;
use App\Models\JourneyAnswer;
use App\Models\JourneyExperience;
use App\Models\Module;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\Subscription;
use App\Models\Tryout;
use App\Models\TryoutAnswer;
use App\Models\TryoutAttempt;
use App\Models\TryoutAttemptSection;
use App\Models\TryoutQuestion;
use App\Models\User;
use Illuminate\Database\Seeder;
use Throwable;

/**
 * Fills admin@skular.test as a mentee who finished every step (as Farhan Ar Raziq), so the team can see every
 * result page with real-looking data: strong and weak experiences, Langkah 2/3/5 answers, three Jalur with a
 * good and a weak essay, one accepted and one rejected result, Try Out attempts with right and wrong answers,
 * and a Tes IQ attempt. Local/staging demo only: run with `php artisan db:seed --class=DemoShowcaseSeeder`.
 * Idempotent: rows are matched by key and attempts are only created once.
 */
class DemoShowcaseSeeder extends Seeder
{
    public const EMAIL = 'admin@skular.test';

    /**
     * Account filled by this run; defaults to the admin showcase, `skular:qc-account` points it at a test mentee.
     */
    private string $email = self::EMAIL;

    private string $name = 'Farhan Ar Raziq';

    private ?string $password = 'password';

    /**
     * Fill another account instead of the admin showcase.
     *
     * @param  string|null  $password  Null keeps the account's current password.
     * @return $this
     */
    public function forAccount(string $email, string $name, ?string $password): static
    {
        $this->email = $email;
        $this->name = $name;
        $this->password = $password;

        return $this;
    }

    /**
     * Seed the showcase account.
     */
    public function run(): void
    {
        $user = $this->account();

        $this->experiences($user);
        $this->answers($user);
        $this->modules($user);
        $applications = $this->applications($user);
        $this->essays($applications);
        $this->tryouts($user);
        $this->iq($user);

        $xp = app(XpServiceInterface::class);

        foreach (['profiling:done' => 40, 'experience:demo' => 60, 'answer:demo' => 60, 'tryout:demo' => 30] as $source => $points) {
            $xp->award($user, $source, $points);
        }
    }

    /**
     * The admin account, profiled as Farhan, with consent, the free-access commitment and an active Pro plan.
     */
    private function account(): User
    {
        $user = User::query()->updateOrCreate(
            ['email' => $this->email],
            array_filter([
                'name' => $this->name,
                'password' => $this->password,
                'email_verified_at' => now(),
                'level' => EducationLevel::S1,
                'age' => 26,
                'gpa' => 3.68,
                'has_sktm' => false,
                'desired_level' => EducationLevel::S2,
                'desired_location' => LocationScope::LuarNegeri,
                'cluster_id' => Cluster::query()->where('name', 'pendidikan')->value('id') ?? Cluster::query()->value('id'),
                'phone' => '081200000001',
                'profile_completed_at' => now()->subDays(60),
                'profiling_version' => (int) config('profiling.version'),
            ], fn (mixed $value): bool => $value !== null),
        );

        $user->forceFill(['feedback_commitment_at' => now()->subDays(60), 'coin_balance' => max(320, $user->coin_balance)])->save();

        $consents = app(ConsentServiceInterface::class);
        $consents->record($user, $consents->requiredDocuments(), ConsentSource::Register, true);

        Subscription::query()->updateOrCreate(['user_id' => $user->id], ['plan' => 'pro_12bln', 'active_until' => now()->addYear()]);

        return $user->fresh() ?? $user;
    }

    /**
     * Six experiences: four strong STAR+L stories (three picked as jagoan), one vague but complete, one unfinished.
     */
    private function experiences(User $user): void
    {
        $rows = [
            [
                'name' => 'Mendirikan komunitas mentoring beasiswa', 'category' => 'karya', 'role' => 'Pendiri', 'level' => 'nasional', 'year' => '2021',
                'situation' => 'Di kampung saya, banyak teman SMA yang pintar tapi tidak lanjut kuliah karena mengira beasiswa hanya untuk anak kota. Tahun 2021 dari 40 lulusan angkatan adik saya, hanya 3 yang mendaftar beasiswa.',
                'task' => 'Saya ingin membuktikan bahwa informasi dan pendampingan yang rapi bisa menaikkan jumlah pendaftar dan yang lolos.',
                'action' => 'Saya membuat kelas daring gratis tiap Sabtu, menyusun template esai dan jadwal berkas, lalu merekrut 6 alumni penerima beasiswa sebagai mentor sukarela. Setiap mentee punya satu mentor dan satu tenggat mingguan.',
                'result' => 'Dalam 12 bulan, 214 mentee ikut kelas dan 37 lolos beasiswa (S1 dan S2). Komunitas ini kemudian menjadi Akademi Unggulan.',
                'lesson' => 'Masalah utamanya bukan kemampuan, tapi struktur dan rasa percaya diri. Sistem kecil yang konsisten mengalahkan motivasi sesaat.',
                'evidence' => 'Rekap pendaftar dan pengumuman kelulusan 2021-2022', 'champion' => 1,
            ],
            [
                'name' => 'Ketua divisi pendidikan BEM fakultas', 'category' => 'organisasi', 'role' => 'Ketua divisi', 'level' => 'kampus', 'year' => '2019',
                'situation' => 'Program les gratis BEM untuk anak sekitar kampus sepi: pesertanya turun dari 60 menjadi 18 anak dalam satu semester.',
                'task' => 'Sebagai ketua divisi saya harus menghidupkan lagi program itu tanpa tambahan dana.',
                'action' => 'Saya mewawancarai 15 orang tua, memindahkan jadwal ke sore hari setelah mereka pulang kerja, dan mengganti materi hafalan dengan proyek kecil yang hasilnya dipamerkan tiap akhir bulan.',
                'result' => 'Peserta naik lagi ke 72 anak dalam tiga bulan dan program ini dilanjutkan pengurus berikutnya.',
                'lesson' => 'Sebelum mengubah program, dengarkan dulu orang yang memakainya.',
                'evidence' => 'SK kepengurusan dan laporan pertanggungjawaban', 'champion' => 2,
            ],
            [
                'name' => 'Riset skripsi literasi digital guru desa', 'category' => 'akademik', 'role' => 'Peneliti', 'level' => 'kampus', 'year' => '2020',
                'situation' => 'Saat sekolah daring, banyak guru SD di Kabupaten Garut kesulitan memakai aplikasi pembelajaran.',
                'task' => 'Skripsi saya mengukur kesiapan digital 120 guru dan mencari pelatihan yang paling berdampak.',
                'action' => 'Saya menyebar survei, mengamati 8 kelas, lalu menguji pelatihan singkat 3 sesi berbasis praktik langsung di ponsel guru.',
                'result' => 'Skor kesiapan digital naik dari 48 ke 71 (skala 100) pada kelompok pelatihan. Skripsi mendapat nilai A dan dipresentasikan di seminar nasional.',
                'lesson' => 'Pelatihan pendek yang langsung dipraktikkan lebih efektif daripada modul tebal.',
                'evidence' => 'Sertifikat presentasi seminar nasional', 'champion' => 3,
            ],
            [
                'name' => 'Magang di startup edukasi', 'category' => 'kerja', 'role' => 'Product intern', 'level' => 'nasional', 'year' => '2020',
                'situation' => 'Fitur kuis aplikasi jarang dipakai siswa: hanya 12% pengguna aktif yang mencobanya.',
                'task' => 'Saya ditugasi mencari penyebabnya dan mengusulkan perbaikan dalam 6 minggu.',
                'action' => 'Saya menganalisis data penggunaan, mewawancarai 20 siswa, lalu mengusulkan kuis 3 soal dengan umpan balik instan.',
                'result' => 'Setelah diluncurkan, pemakaian kuis naik ke 31% pengguna aktif.',
                'lesson' => 'Data memberi tahu apa yang terjadi, wawancara memberi tahu kenapa.',
                'evidence' => 'Surat keterangan magang', 'champion' => null,
            ],
            // Contoh kurang tepat: lengkap secara isian, tapi tanpa angka, peran, dan pelajaran yang spesifik.
            [
                'name' => 'Panitia seminar', 'category' => 'kepanitiaan', 'role' => 'Anggota', 'level' => 'kampus', 'year' => '2018',
                'situation' => 'Ada seminar di kampus.',
                'task' => 'Saya jadi panitia.',
                'action' => 'Saya membantu acara supaya lancar.',
                'result' => 'Acaranya sukses.',
                'lesson' => 'Saya belajar banyak hal.',
                'evidence' => null, 'champion' => null,
            ],
            // Belum selesai: aksi belum diisi, jadi belum dihitung.
            [
                'name' => 'Relawan banjir Bandung Selatan', 'category' => 'volunteer', 'role' => 'Relawan logistik', 'level' => 'daerah', 'year' => '2023',
                'situation' => 'Banjir merendam tiga kecamatan dan posko kekurangan pencatatan bantuan.',
                'task' => 'Saya diminta merapikan pencatatan logistik posko.',
                'action' => null, 'result' => null, 'lesson' => null,
                'evidence' => null, 'champion' => null,
            ],
        ];

        foreach ($rows as $row) {
            JourneyExperience::query()->updateOrCreate(
                ['user_id' => $user->id, 'name' => $row['name']],
                [
                    'category' => $row['category'],
                    'role' => $row['role'],
                    'level' => $row['level'],
                    'year' => $row['year'],
                    'situation' => $row['situation'],
                    'task' => $row['task'],
                    'action' => $row['action'],
                    'result' => $row['result'],
                    'lesson' => $row['lesson'],
                    'evidence' => $row['evidence'],
                    'is_champion' => $row['champion'] !== null,
                    'champion_position' => $row['champion'],
                ],
            );
        }
    }

    /**
     * Langkah 2 (SWOT, Ikigai, benang merah), Langkah 3 (Arah, Kontribusi) and Langkah 5 (Wawancara) answers.
     */
    private function answers(User $user): void
    {
        $answers = [
            'ikigai.suka' => 'Aku paling senang saat melihat orang yang tadinya ragu akhirnya berani mendaftar beasiswa. Mengajar, menyusun materi, dan membedah esai bareng orang lain bikin aku lupa waktu.',
            'ikigai.kuasai' => 'Aku terbiasa memecah proses panjang jadi langkah kecil: jadwal berkas, kerangka esai, simulasi wawancara. Aku juga bisa membaca data sederhana dari kelas untuk tahu bagian mana yang macet.',
            'ikigai.butuh' => 'Banyak anak daerah yang tidak punya akses ke mentor beasiswa. Informasinya ada, tapi tersebar dan menakutkan.',
            'ikigai.titik_temu' => 'Membangun sistem pendampingan beasiswa yang murah, terstruktur, dan bisa dipakai siapa saja dari daerah mana pun.',
            'swot.s' => 'Pengalaman 4 tahun mendampingi lebih dari 200 mentee, jaringan alumni penerima beasiswa, terbiasa bekerja dengan data kelas.',
            'swot.w' => 'Masih sering mengerjakan semuanya sendiri dan belum punya latar belakang formal di kebijakan pendidikan.',
            'swot.o' => 'Kebutuhan talenta Indonesia Emas 2045, makin banyak beasiswa pemerintah dan swasta, dan alat AI yang bisa memperluas jangkauan mentor.',
            'swot.t' => 'Jasa joki esai yang merusak kepercayaan, dan kesenjangan internet di daerah 3T.',
            'benang_merah' => 'Semua pengalamanku bermuara di satu hal: membuka pintu pendidikan untuk orang yang mengira pintu itu bukan untuk mereka.',
            'arah.keresahan' => 'Dari 40 lulusan SMA di kampungku, hanya 3 yang mendaftar beasiswa. Yang tidak mendaftar bukan karena tidak mampu, tapi karena tidak tahu caranya.',
            'arah.alasan' => 'Aku sendiri hampir tidak kuliah. Satu kakak tingkat yang mau menjelaskan berkas beasiswa mengubah jalan hidupku.',
            'arah.masa_depan' => 'Sepuluh tahun lagi aku ingin pendampingan beasiswa berkualitas tersedia gratis untuk siswa di setiap kabupaten.',
            'arah.langkah' => 'S2 Education Policy, lalu membangun program pendampingan bersama dinas pendidikan di tiga provinsi sebagai percontohan.',
            'arah.kalimat' => 'Aku ingin memastikan anak daerah tidak lagi kalah sebelum mendaftar.',
            'kontribusi.masalah' => 'Rendahnya angka pendaftar beasiswa dari daerah, padahal kuotanya tersedia.',
            'kontribusi.ukuran' => 'Data komunitasku: kurang dari 10% lulusan SMA di desa sampel pernah mendaftar beasiswa, dibanding lebih dari 30% di kota.',
            'kontribusi.akar' => 'Informasi tersebar, tidak ada pendamping, dan rasa minder karena merasa bukan "anak berprestasi".',
            'kontribusi.solusi_ada' => 'Webinar beasiswa sudah banyak, tapi sekali jalan dan tidak ada tindak lanjut per orang.',
            'kontribusi.solusi' => 'Program pendampingan 12 minggu berbasis sekolah: guru BK sebagai fasilitator, mentor alumni, dan platform yang memecah persiapan jadi langkah mingguan.',
            'kontribusi.smart' => 'Dalam 2 tahun setelah lulus: 30 SMA di Jawa Barat, 1.500 siswa terdampingi, dan minimal 300 siswa mendaftar beasiswa, diukur dari data pendaftaran tiap semester.',
            'wawancara.perkenalan' => 'Nama saya Farhan, lulusan S1 Pendidikan. Empat tahun terakhir saya membangun komunitas pendampingan beasiswa yang sudah membantu 37 mentee lolos.',
            'wawancara.alasan' => 'Saya butuh kerangka kebijakan yang kuat agar program kecil yang terbukti berhasil bisa diadopsi sekolah negeri secara luas.',
            'wawancara.kontribusi' => 'Membawa model pendampingan berbasis sekolah ke 30 SMA dalam dua tahun pertama, bekerja sama dengan dinas pendidikan.',
            'wawancara.tantangan' => 'Saat mentor sukarela berhenti di tengah program, saya menyusun ulang jadwal dan membuat modul rekaman agar mentee tetap jalan.',
            // Contoh kurang tepat: jawaban klise tanpa bukti atau rencana perbaikan.
            'wawancara.kelemahan' => 'Kelemahan saya terlalu perfeksionis.',
        ];

        foreach ($answers as $key => $body) {
            JourneyAnswer::query()->updateOrCreate(
                ['user_id' => $user->id, 'question_key' => $key],
                ['body' => $body, 'mode' => 'self'],
            );
        }
    }

    /**
     * Mark every curriculum module done, so the history pages are full.
     */
    private function modules(User $user): void
    {
        $modules = Module::query()->orderBy('fase_id')->orderBy('modul_order')->get();

        foreach ($modules as $index => $module) {
            Checkpoint::query()->updateOrCreate(
                ['user_id' => $user->id, 'module_id' => $module->id],
                [
                    'fase_id' => $module->fase_id,
                    'status' => CheckpointStatus::Completed,
                    'score' => 62 + ($index * 7) % 35,
                    'attempts' => 1,
                    'available_at' => now()->subDays(50),
                    'completed_at' => now()->subDays(max(1, 45 - $index)),
                ],
            );
        }
    }

    /**
     * Three Jalur: an S2 primary still in preparation, one submitted and accepted, one rejected at the interview.
     *
     * @return array<int, ScholarshipApplication> Primary, accepted, rejected (missing ones are left out).
     */
    private function applications(User $user): array
    {
        $active = Scholarship::query()->where('status', 'active')->get();
        $picked = $active->where('level', EducationLevel::S2)->take(2)->merge($active->where('level', '!=', EducationLevel::S2))->unique('id')->take(3)->values();

        if ($picked->isEmpty()) {
            return [];
        }

        $service = app(ScholarshipApplicationServiceInterface::class);
        $existing = ScholarshipApplication::query()->where('user_id', $user->id)->pluck('scholarship_id')->all();
        $new_ids = $picked->pluck('id')->diff($existing)->values()->all();

        if ($new_ids !== []) {
            $service->select($user, $new_ids, $existing === [] ? (int) $picked->first()->id : null);
        }

        $applications = [];

        foreach ($picked as $index => $scholarship) {
            $application = ScholarshipApplication::query()->where('user_id', $user->id)->where('scholarship_id', $scholarship->id)->first();

            if ($application === null) {
                continue;
            }

            $values = match ($index) {
                0 => ['status' => ApplicationStatus::InProgress, 'test_score' => 'IELTS 7.0', 'documents_confirmed_at' => now()->subDays(10)],
                1 => [
                    'status' => ApplicationStatus::ResultReported, 'submitted_at' => now()->subDays(30), 'submission_confirmed_at' => now()->subDays(30),
                    'submission_note' => 'Dikirim lewat portal, nomor pendaftaran tersimpan di email.', 'result' => ApplicationResult::Accepted, 'result_reported_at' => now()->subDays(3),
                ],
                default => [
                    'status' => ApplicationStatus::ResultReported, 'submitted_at' => now()->subDays(45), 'submission_confirmed_at' => now()->subDays(45),
                    'result' => ApplicationResult::Rejected, 'result_reported_at' => now()->subDays(12),
                ],
            };

            $application->forceFill(['selected_at' => $application->selected_at ?? now()->subDays(40), ...$values])->save();
            $applications[] = $application;

            $stages = match ($index) {
                1 => ['Administrasi' => 'lolos', 'Wawancara' => 'lolos', 'Pengumuman' => 'lolos'],
                2 => ['Administrasi' => 'lolos', 'Wawancara' => 'tidak'],
                default => ['Administrasi' => 'lolos'],
            };

            foreach ($stages as $stage => $outcome) {
                ApplicationStageResult::query()->updateOrCreate(
                    ['scholarship_application_id' => $application->id, 'stage' => $stage],
                    ['outcome' => $outcome],
                );
            }

            foreach (['Ijazah dan transkrip', 'KTP', 'Sertifikat IELTS', 'Surat rekomendasi', 'Esai'] as $position => $label) {
                ChecklistItem::query()->updateOrCreate(
                    ['scholarship_application_id' => $application->id, 'label' => $label],
                    ['is_done' => $index > 0 || $position < 3, 'position' => $position],
                );
            }
        }

        return $applications;
    }

    /**
     * A strong essay on the primary Jalur and a weak one (generic, no numbers) on the rejected one.
     *
     * @param  array<int, ScholarshipApplication>  $applications  Primary, accepted, rejected.
     */
    private function essays(array $applications): void
    {
        $strong = [
            'hook' => 'Dari 40 teman seangkatan adik saya, hanya 3 yang mendaftar beasiswa. Bukan karena mereka tidak pintar, tapi karena tidak ada yang memberi tahu caranya.',
            'perkenalan' => 'Saya Farhan, lulusan S1 Pendidikan dari Garut. Saya hampir tidak kuliah, sampai seorang kakak tingkat mau duduk satu jam menjelaskan berkas beasiswa. Satu jam itu mengubah jalan hidup saya, dan sejak itu saya ingin memberi satu jam yang sama untuk sebanyak mungkin anak daerah.',
            'masalah' => 'Di desa sampel komunitas kami, kurang dari 10% lulusan SMA pernah mendaftar beasiswa, dibanding lebih dari 30% di kota. Akar masalahnya tiga: informasi yang tersebar, tidak adanya pendamping, dan rasa minder. Webinar sekali jalan tidak menyelesaikannya karena tidak ada tindak lanjut per orang.',
            'bukti' => 'Tahun 2021 saya mendirikan kelas daring gratis dengan 6 mentor alumni. Dalam 12 bulan, 214 mentee ikut dan 37 lolos beasiswa. Saat memimpin divisi pendidikan BEM, saya menaikkan peserta les gratis dari 18 menjadi 72 anak hanya dengan mendengarkan orang tua dan mengubah jadwal. Dua pengalaman itu mengajarkan hal yang sama: struktur kecil yang konsisten lebih kuat daripada motivasi sesaat.',
            'kontribusi' => 'Setelah lulus, saya akan membawa model pendampingan 12 minggu berbasis sekolah ke 30 SMA di Jawa Barat dalam 2 tahun, bekerja sama dengan dinas pendidikan. Targetnya 1.500 siswa terdampingi dan minimal 300 siswa mendaftar beasiswa, diukur tiap semester. Studi kebijakan pendidikan akan membantu saya merancang program ini agar bisa diadopsi sekolah negeri, bukan hanya komunitas.',
            'penutup' => 'Saya ingin memastikan anak daerah tidak lagi kalah sebelum mendaftar. Beasiswa ini adalah jembatan agar satu jam yang dulu saya terima bisa menjadi sistem yang menjangkau ribuan siswa.',
        ];

        // Contoh kurang tepat: pembuka statistik umum, tanpa "saya" di awal, tanpa angka atau nama program.
        $weak = [
            'hook' => 'Pendidikan adalah kunci kemajuan bangsa. Menurut berbagai sumber, pendidikan di Indonesia masih memiliki banyak masalah.',
            'perkenalan' => 'Saya adalah orang yang rajin, disiplin, dan bertanggung jawab.',
            'masalah' => 'Banyak siswa yang tidak mendapatkan pendidikan yang layak.',
            'bukti' => 'Saya pernah menjadi panitia seminar, anggota organisasi, dan mengikuti berbagai lomba.',
            'kontribusi' => 'Setelah lulus saya akan berkontribusi untuk Indonesia dan membentuk komunitas.',
            'penutup' => 'Demikian esai ini saya buat, semoga saya bisa lolos beasiswa ini.',
        ];

        $sets = [0 => $strong, 1 => $strong, 2 => $weak];

        foreach ($applications as $index => $application) {
            foreach ($sets[$index] ?? [] as $block => $body) {
                EssayBlock::query()->updateOrCreate(
                    ['scholarship_application_id' => $application->id, 'block_key' => $block],
                    ['body' => $body, 'is_done' => true],
                );
            }
        }
    }

    /**
     * One finished practice attempt per exam type (IELTS with Writing/Speaking; objective-only for the others).
     * About two in three objective answers are right, the rest wrong, so the review shows both.
     */
    private function tryouts(User $user): void
    {
        $tryouts = Tryout::query()->published()->get()->unique(fn (Tryout $tryout): string => $tryout->exam_type->value);

        foreach ($tryouts as $tryout) {
            $productive = $tryout->sections()->get()->contains(fn ($section): bool => ! $section->skill->isObjective());

            if ($productive && $tryout->exam_type !== TryoutExamType::Ielts) {
                continue;
            }

            if (TryoutAttempt::query()->where('user_id', $user->id)->where('tryout_id', $tryout->id)->exists()) {
                continue;
            }

            try {
                $this->runTryout($user, $tryout);
            } catch (Throwable $exception) {
                $this->command->warn("Try Out {$tryout->title} dilewati: {$exception->getMessage()}");
            }
        }
    }

    /**
     * Work through every subtest of one attempt.
     */
    private function runTryout(User $user, Tryout $tryout): void
    {
        $attempts = app(TryoutAttemptServiceInterface::class);
        $answers = app(TryoutAnswerServiceInterface::class);
        $scoring = app(TryoutScoringServiceInterface::class);

        $attempt = $attempts->start($user, $tryout, TryoutMode::Practice);
        $guard = 0;

        while ($attempt->fresh()?->status === TryoutAttemptStatus::InProgress && $guard++ < 10) {
            $section = $attempts->startSection($attempt->fresh());

            if ($section === null) {
                break;
            }

            if ($section->skill->isObjective()) {
                $count = 0;

                while (($view = $answers->currentQuestion($section->fresh() ?? $section)) !== null && $count < 200) {
                    $question = TryoutQuestion::query()->where('code', $view->code)->firstOrFail();
                    $answers->answerObjective($section->fresh() ?? $section, $view->code, $this->responseFor($question, $count % 3 !== 2));
                    $count++;
                }

                $attempts->submitSection($section->fresh() ?? $section);

                continue;
            }

            foreach ($answers->productivePrompts($section) as $index => $prompt) {
                if ($section->skill === TryoutSkill::Writing) {
                    $answers->saveEssay($section->fresh() ?? $section, $prompt->code, $index === 0 ? self::WRITING_TASK_ONE : self::WRITING_TASK_TWO);
                } else {
                    $answers->saveSpokenAnswer($section->fresh() ?? $section, $prompt->code, self::SPEAKING[$index % 3], 75 + $index * 20);
                }
            }

            $attempts->submitSection($section->fresh() ?? $section);
            $this->fakeAssessment($section->fresh() ?? $section);
            $scoring->scoreProductive($section->fresh() ?? $section);
        }

        $scoring->overall($attempt->fresh() ?? $attempt);
    }

    /**
     * A right or a wrong response to an objective question.
     */
    private function responseFor(TryoutQuestion $question, bool $correct): string
    {
        $key = (string) ($question->answer_key ?? ($question->accepted_answers[0] ?? ''));
        $options = array_keys($question->options ?? []);

        if ($correct && $key !== '') {
            return $key;
        }

        $wrong = array_values(array_filter($options, fn ($letter): bool => (string) $letter !== $key));

        return (string) ($wrong[0] ?? 'not sure');
    }

    /**
     * Store a written-out assessment for Writing/Speaking instead of calling the AI (demo data only).
     */
    private function fakeAssessment(TryoutAttemptSection $section): void
    {
        if ($section->skill === TryoutSkill::Writing) {
            foreach ($section->answers()->with('question:id,part')->get() as $answer) {
                /** @var TryoutAnswer $answer */
                $strong = $answer->question->part === 2;
                $band = $strong ? 7.0 : 5.5;
                $criteria = [
                    ['key' => 'task', 'label' => $strong ? 'Task Response' : 'Task Achievement', 'band' => $band, 'reason' => $strong ? 'Posisi jelas dan setiap paragraf mendukungnya dengan contoh.' : 'Overview belum ada, jadi tren utama tidak terlihat.'],
                    ['key' => 'coherence', 'label' => 'Coherence and Cohesion', 'band' => $band, 'reason' => $strong ? 'Alur antarparagraf rapi.' : 'Kalimat sering melompat tanpa kata penghubung.'],
                    ['key' => 'lexical', 'label' => 'Lexical Resource', 'band' => $band, 'reason' => $strong ? 'Kosakata bervariasi dan tepat.' : 'Kata "increase" diulang terus.'],
                    ['key' => 'grammar', 'label' => 'Grammatical Range and Accuracy', 'band' => $band, 'reason' => $strong ? 'Kalimat kompleks dipakai dengan akurat.' : 'Beberapa kesalahan tenses.'],
                ];

                $answer->forceFill([
                    'ai_status' => AiFeedbackStatus::Completed,
                    'ai_assessment' => ['criteria' => $criteria, 'band' => $band, 'summary' => $strong ? 'Esai kuat: argumen jelas dan contoh relevan.' : 'Tambahkan overview dan bandingkan angka, bukan hanya menyebutkan satu per satu.'],
                    'band' => $band,
                ])->save();
            }

            return;
        }

        $section->forceFill([
            'ai_status' => AiFeedbackStatus::Completed,
            'ai_assessment' => [
                'criteria' => [
                    ['key' => 'fluency', 'label' => 'Fluency and Coherence', 'band' => 7.0, 'reason' => 'Bicara lancar dengan sedikit jeda.'],
                    ['key' => 'lexical', 'label' => 'Lexical Resource', 'band' => 6.5, 'reason' => 'Kosakata cukup, sesekali mengulang kata.'],
                    ['key' => 'grammar', 'label' => 'Grammatical Range and Accuracy', 'band' => 6.0, 'reason' => 'Masih ada kesalahan bentuk lampau.'],
                    ['key' => 'pronunciation', 'label' => 'Pronunciation (estimasi)', 'band' => 6.5, 'reason' => 'Perkiraan dari transkrip.'],
                ],
                'band' => 6.5,
                'summary' => 'Jawaban Part 1 dan 3 kuat; Part 2 masih terlalu pendek.',
                'pronunciation_is_estimate' => true,
            ],
        ])->save();
    }

    /**
     * One Tes IQ attempt, about three in four answers right.
     */
    private function iq(User $user): void
    {
        $service = app(IqAttemptServiceInterface::class);
        $test = $service->currentTest();

        if ($test === null || IqAttempt::query()->where('user_id', $user->id)->exists()) {
            return;
        }

        try {
            $attempt = $service->start($user, $test);
            $keys = $test->questions()->pluck('answer_key', 'id');

            foreach (array_values($attempt->question_ids) as $index => $question_id) {
                $key = (string) ($keys[$question_id] ?? 'A');
                $choice = $index % 4 === 3 ? ($key === 'A' ? 'B' : 'A') : $key;
                $service->answer($attempt, $index + 1, $choice);
            }

            $service->finish($attempt->fresh() ?? $attempt);
        } catch (Throwable $exception) {
            $this->command->warn("Tes IQ dilewati: {$exception->getMessage()}");
        }
    }

    private const WRITING_TASK_ONE = 'The chart shows the number of students who applied for scholarships between 2019 and 2023. The number increase in 2019. Then it increase again in 2020. In 2021 it increase. In 2022 the number is high. In 2023 the number increase more. So the number of students increase every year.';

    private const WRITING_TASK_TWO = 'Some people argue that scholarships should be awarded only on academic merit, while others believe financial need matters more. In my view, the fairest system weighs both, because talent is evenly spread but opportunity is not.'
        ."\n\nOn the one hand, merit-based awards reward effort and help institutions select students who are likely to complete demanding programmes. A student who has consistently achieved high grades has already shown discipline, and funding such a student is a relatively safe investment for a government or foundation."
        ."\n\nOn the other hand, grades often reflect the resources a student had rather than raw ability. In rural Indonesia, for example, many capable students attend schools without laboratories or experienced teachers, so their results understate their potential. If scholarships ignored need, they would mainly fund families who could already afford tuition, and the gap between regions would widen."
        ."\n\nA combined approach solves both problems. Committees can set a minimum academic threshold and then prioritise applicants from low-income households or underserved regions. Mentoring during the application stage is also essential, because many eligible students never apply at all."
        ."\n\nIn conclusion, scholarships should not choose between merit and need. Using both criteria, together with outreach to students who would otherwise not apply, makes the system both efficient and fair.";

    /** @var array<int, string> */
    private const SPEAKING = [
        'I am from Garut, a small town in West Java. I really like living there because people are friendly and the air is fresh, but sometimes it is hard to find good internet for studying.',
        'I want to describe a teacher who helped me. She was my senior in university. She explained scholarship documents to me for one hour. That hour changed my life.',
        'I think online learning can reduce inequality only if the government also invests in internet access and teacher training. Otherwise students in rural areas will fall further behind, because technology amplifies the gaps that already exist.',
    ];
}
