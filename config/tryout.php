<?php

/*
|--------------------------------------------------------------------------
| Try Out (simulasi IELTS, nanti SAT)
|--------------------------------------------------------------------------
|
| Every rule of the Try Out feature that is not plan dependent. Plan rules
| (review, mentor, theory, free attempts) live in config/plans.php and are
| read through EntitlementServiceInterface.
|
*/

return [
    // Exams offered to admins and mentees (revisi 2026-12-06: TOEFL iBT format 2026 and the digital SAT open).
    'enabled_exam_types' => ['ielts', 'toefl', 'sat', 'toefl_itp', 'tbs'],

    // Difficulty tiers of the packages (revisi 2026-12-11, Farhan): Easy, Medium, Pro, Max. Max is shown as
    // "Segera hadir" on every exam page and cannot be started until the team opens it (paket Max).
    'difficulty' => [
        'max_open' => (bool) env('TRYOUT_MAX_OPEN', false),
    ],

    // Equating SEMENTARA antar tingkat (revisi 2026-12-11, Farhan: "kerjakan semua"). Paket Easy lebih mudah dan paket
    // Pro lebih sulit dari Medium (Set 1), jadi jumlah benar yang sama tidak setara. Sebelum tabel skor dibaca, jumlah
    // benar subtes objektif digeser sebesar `raw_shift` x jumlah soal (dibulatkan, dibatasi 0..jumlah soal): Easy
    // dikurangi, Pro/Max ditambah. Raw score yang dilihat mentee tetap jumlah benar asli; hanya band/skor yang
    // disetarakan. Angka ini PERKIRAAN tim tanpa data uji (belum ada attempt nyata per tingkat): ganti setelah minimal
    // 30 mentee mengerjakan Medium dan tingkat lain (bandingkan persen benar rata-rata). Writing/Speaking tidak digeser
    // karena dinilai dengan rubrik yang sama di semua tingkat. Mati = skor per tingkat dibaca langsung dari tabel.
    'equating' => [
        'enabled' => (bool) env('TRYOUT_EQUATING', true),
        'raw_shift' => ['easy' => -0.12, 'medium' => 0.0, 'pro' => 0.08, 'max' => 0.08],
    ],

    // D2: admins choose the number of options freely; A to D is ideal.
    'options' => ['recommended' => 4, 'min' => 2],

    'adaptive' => [
        'start_level' => 3,
        'min_level' => 1,
        'max_level' => 5,
        'min_pool_per_level' => 8,
    ],

    // "Lewati dulu": exams whose real computer test lets the candidate leave a question and come back within the
    // section (IELTS on computer, digital SAT per module, TOEFL ITP, Tes Bakat Skolastik). TOEFL iBT 2026 is
    // adaptive without going back, so it is not listed. Skipped questions count 0 when the subtest closes.
    'skip' => [
        'exam_types' => ['ielts', 'sat', 'toefl_itp', 'tbs'],
    ],

    // Answers arriving after deadline_at + this many seconds are refused.
    'answer_grace_seconds' => 5,

    // D12: false = an answer over the word limit is stored and still compared with the key.
    'strict_word_limit' => false,

    // D13: start = Writing/Speaking prompts use the start level; final_lr = later.
    'productive_level_source' => 'start',

    /*
    | Raw score (out of 40) => band. Read from the highest raw_min down; the
    | first row with raw >= raw_min wins. A section with another question
    | count is scaled to 40 first.
    |
    | SEMENTARA (D3): tabel umum IELTS Academic sampai dokumen
    | TO_IELTS_Academic_Set1_v0.2 dikirim. Ganti angka di sini saja.
    */
    'band_tables' => [
        'listening' => [39 => 9.0, 37 => 8.5, 35 => 8.0, 32 => 7.5, 30 => 7.0, 26 => 6.5, 23 => 6.0, 18 => 5.5, 16 => 5.0, 13 => 4.5, 10 => 4.0, 8 => 3.5, 6 => 3.0, 4 => 2.5, 2 => 2.0, 1 => 1.0, 0 => 0.0],
        'reading' => [39 => 9.0, 37 => 8.5, 35 => 8.0, 33 => 7.5, 30 => 7.0, 27 => 6.5, 23 => 6.0, 19 => 5.5, 15 => 5.0, 13 => 4.5, 10 => 4.0, 8 => 3.5, 6 => 3.0, 4 => 2.5, 2 => 2.0, 1 => 1.0, 0 => 0.0],
    ],

    /*
    | TOEFL iBT (format sejak Januari 2026, ToeflScoringStrategy). Estimasi latihan, bukan tabel resmi ETS.
    | percent_bands: persen benar Reading/Listening => band 1-6. from_assessment: band kriteria AI (0-9) => band 1-6,
    | diselaraskan lewat level CEFR (6 = C2, 5 = C1, 4 = B2, 3 = B1, 2 = A2).
    */
    'toefl' => [
        'percent_bands' => [95 => 6.0, 88 => 5.5, 80 => 5.0, 70 => 4.5, 60 => 4.0, 50 => 3.5, 40 => 3.0, 30 => 2.5, 20 => 2.0, 10 => 1.5, 0 => 1.0],
        'from_assessment' => ['8.5' => 6.0, '8' => 5.5, '7.5' => 5.5, '7' => 5.0, '6.5' => 4.5, '6' => 4.5, '5.5' => 4.0, '5' => 3.5, '4.5' => 3.0, '4' => 3.0, '3.5' => 2.5, '3' => 2.0, '2.5' => 2.0, '2' => 1.5, '0' => 1.0],
    ],

    /*
    | Digital SAT (SatScoringStrategy). Persen benar per bagian => skor 200-800. Estimasi kasar untuk set linear
    | (tanpa modul adaptif); bukan tabel resmi College Board.
    */
    'sat' => [
        'percent_scores' => [98 => 800, 95 => 770, 92 => 740, 88 => 710, 84 => 680, 80 => 650, 75 => 620, 70 => 590, 65 => 560, 60 => 530, 55 => 500, 50 => 480, 45 => 460, 40 => 440, 35 => 410, 30 => 390, 25 => 360, 20 => 330, 15 => 300, 10 => 270, 5 => 240, 0 => 200],
    ],

    /*
    | TOEFL ITP Level 1 (ToeflItpScoringStrategy): jumlah benar => skor konversi per section, total = jumlah x 10 / 3
    | (310-677). Tabel perkiraan dari pola konversi yang umum dipakai lembaga persiapan; bukan tabel resmi ETS.
    | Section yang lebih pendek dari aslinya diskalakan dulu ke jumlah soal asli (50/40/50).
    */
    'toefl_itp' => [
        'conversion' => [
            'listening' => [50 => 68, 49 => 67, 48 => 66, 47 => 65, 46 => 63, 45 => 62, 44 => 61, 43 => 60, 42 => 59, 41 => 58, 40 => 57, 39 => 57, 38 => 56, 37 => 55, 36 => 54, 35 => 54, 34 => 53, 33 => 52, 32 => 52, 31 => 51, 30 => 51, 29 => 50, 28 => 49, 27 => 49, 26 => 48, 25 => 48, 24 => 47, 23 => 47, 22 => 46, 21 => 45, 20 => 45, 19 => 44, 18 => 43, 17 => 42, 16 => 41, 15 => 41, 14 => 39, 13 => 38, 12 => 37, 11 => 35, 10 => 33, 9 => 32, 8 => 32, 0 => 31],
            'structure' => [40 => 68, 39 => 67, 38 => 65, 37 => 63, 36 => 61, 35 => 60, 34 => 58, 33 => 57, 32 => 56, 31 => 55, 30 => 54, 29 => 53, 28 => 52, 27 => 51, 26 => 50, 25 => 49, 24 => 48, 23 => 47, 22 => 46, 21 => 45, 20 => 44, 19 => 43, 18 => 42, 17 => 41, 16 => 40, 15 => 40, 14 => 38, 13 => 37, 12 => 36, 11 => 35, 10 => 33, 9 => 31, 0 => 31],
            'reading' => [50 => 67, 49 => 66, 48 => 65, 47 => 63, 46 => 61, 45 => 60, 44 => 59, 43 => 58, 42 => 57, 41 => 56, 40 => 55, 39 => 54, 38 => 54, 37 => 53, 36 => 52, 35 => 52, 34 => 51, 33 => 50, 32 => 49, 31 => 48, 30 => 48, 29 => 47, 28 => 46, 27 => 46, 26 => 45, 25 => 44, 24 => 43, 23 => 43, 22 => 42, 21 => 41, 20 => 40, 19 => 39, 18 => 38, 17 => 37, 16 => 36, 15 => 35, 14 => 34, 13 => 32, 12 => 31, 0 => 31],
        ],
    ],

    'writing' => [
        // Autosave interval of the essay editor, in seconds (US5).
        'autosave_seconds' => 10,
        'max_characters' => 8000,
    ],

    'speaking' => [
        // Transcribed in the browser (Web Speech API); no audio is uploaded or stored.
        'recognition_language' => 'en-US',
        'max_transcript_characters' => 6000,
        // Upper bound of a spoken part accepted from the browser (seconds).
        'max_part_seconds' => 600,
    ],

    'ai' => [
        // "Nilai ulang" costs a provider call, so it is capped per answer.
        'max_retries_per_answer' => 2,
    ],

    'mentor' => [
        'limit' => (int) env('TRYOUT_MENTOR_LIMIT', 10),
    ],

    'theory_pdf' => [
        'disk' => 'local',
        'directory' => 'tryout-theory',
        'max_kb' => 20480,
    ],

    // Sample questions on the start page ("Coba soal contoh dulu", <x-practice.sample-quiz>). Written by the team in
    // the real format; never questions of the live test, so their answers may be shown to every account.
    'samples' => [
        [
            'context' => 'Reading. Many cities now plant trees along busy roads. Researchers found that streets with trees were up to 2°C cooler in summer, although the trees did little to reduce noise.',
            'question' => 'Street trees help reduce traffic noise. TRUE, FALSE, or NOT GIVEN?',
            'options' => ['TRUE', 'FALSE', 'NOT GIVEN'],
            'answer' => 1,
            'why' => 'Teksnya bilang pohon "did little to reduce noise", jadi pernyataannya bertentangan dengan teks: FALSE. NOT GIVEN dipakai kalau teks sama sekali tidak membahasnya.',
        ],
        [
            'context' => 'Reading. The library opens at 8 a.m. on weekdays. On Saturdays it opens two hours later, and it is closed on Sundays.',
            'question' => 'On Saturdays, the library opens at ____ a.m. (ONE NUMBER ONLY)',
            'options' => ['8', '10', '12'],
            'answer' => 1,
            'why' => 'Hari kerja buka jam 8, Sabtu "two hours later" berarti jam 10. Soal completion sering menyembunyikan jawabannya dalam hitungan kecil seperti ini.',
        ],
        [
            'context' => 'Writing Task 2. "Some people think students should study abroad, while others believe studying in their home country is better. Discuss both views and give your opinion."',
            'question' => 'Kalimat pembuka mana yang paling cocok buat esai ini?',
            'options' => [
                'Studying abroad is very good and everyone should do it.',
                'While studying abroad offers global exposure, many argue that local universities provide equally strong education; this essay discusses both views before explaining why I lean towards studying abroad.',
                'In this essay I will write about studying.',
            ],
            'answer' => 1,
            'why' => 'Pembuka yang kuat menyebut dua sisi (sesuai perintah "discuss both views") dan langsung memberi posisimu. Dua pilihan lain terlalu umum dan tidak menjawab perintah soal.',
        ],
    ],

    'disclaimer' => 'Latihan tidak resmi, tidak berafiliasi dengan IELTS, IDP, British Council, Cambridge, ETS (TOEFL iBT dan TOEFL ITP), College Board (SAT), atau penyelenggara seleksi beasiswa (Tes Bakat Skolastik). Skor adalah estimasi latihan; ambang lolos ditetapkan penyelenggara.',
];
