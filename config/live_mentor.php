<?php

/*
|--------------------------------------------------------------------------
| Live Mentor AI (revisi 2026-12-05)
|--------------------------------------------------------------------------
|
| The floating mentor chat on every mentee page (App\Livewire\Mentor\LiveChat,
| LiveMentorServiceInterface). It reads the page the mentee is on (step,
| question in view, scholarship, module) and can look at the mentee's profile
| summary when the question needs it. The AI model comes only from
| config/ai.php.
|
| Pricing (keputusan Farhan 2026-12-05): no question limit; questions cost
| Diamond in tiers that reset every day (app timezone): the first `per_tier`
| questions cost `base`, every next group of `per_tier` costs `step` more
| (1, 1, 1, 3, 3, 3, 5, 5, 5, ...). Money settings (Pengaturan Situs, double
| approval). Check the AI cost per call against coins.rate_idr before
| lowering them.
|
*/

return [

    'enabled' => (bool) env('LIVE_MENTOR_ENABLED', true),

    'price' => [
        'base' => (int) env('LIVE_MENTOR_PRICE_BASE', 1),
        'step' => (int) env('LIVE_MENTOR_PRICE_STEP', 2),
        'per_tier' => (int) env('LIVE_MENTOR_PRICE_PER_TIER', 3),
    ],

    // Routes where the mentor is hidden: graded tests (no help while answering) and full-screen games.
    'hidden_routes' => ['tryout.runner', 'iq.runner', 'game.arena', 'game.bird', 'game.run', 'game.zombie', 'legal.consent'],

    'max_question_length' => 600,

    // Turns (question + answer = 2) the model reads as the conversation so far (server session, not stored in the
    // database). Masukan mentee 2026-12-09: 8 felt like "tiap chat beda konteks", now the last 8 exchanges.
    'history_turns' => 16,

    // After this many idle minutes the next question starts a new feedback session (and the feedback is asked). The
    // conversation itself stays until the mentee taps "Obrolan baru" (masukan mentee 2026-12-09).
    'session_idle_minutes' => 30,

    // Words that show the mentee asks about themself: the profile summary goes in directly (otherwise a tool lets
    // the model fetch it only when it decides it is needed).
    'profile_cues' => [
        'profilku', 'profil saya', 'pilihanku', 'beasiswaku', 'beasiswa pilihan', 'cocok buat aku', 'cocok untuk aku',
        'cocok buat saya', 'cocok untuk saya', 'cocok nggak', 'cocok gak', 'peluangku', 'peluang saya', 'jurusanku',
        'rencanaku', 'kondisiku', 'ipk', 'ipk-ku', 'deadline', 'tenggat', 'jadwalku', 'progresku', 'progres saya',
        'langkahku', 'aku harus mulai', 'saya harus mulai',
    ],

    // Whether the model may call the "lihat profil mentee" tool. Off = only the cue words above add the profile.
    'profile_tool' => (bool) env('LIVE_MENTOR_PROFILE_TOOL', true),

    // Template questions per page kind (the first fits most pages). Tapping one sends it like a typed question.
    /*
    | Role modes (masukan mentee 2026-12-06): the same Live Mentor with a training role. "umum" is the normal mentor.
    | instructions are trusted lines added to the prompt; starter is the first question tapped when picking the mode.
    | Every mode still follows the rules: no personal answers/essays written for the mentee (AGENTS.md rule 2).
    */
    'modes' => [
        'umum' => [
            'label' => 'Mentor',
            'icon' => 'sparkles',
            'instructions' => '',
            'starter' => null,
        ],
        'kenal_diri' => [
            'label' => 'Kenal Diri',
            'icon' => 'user-circle',
            'instructions' => 'Peranmu: pelatih kenal diri. Bantu mentee menemukan nilai, kekuatan, dan motivasinya sendiri dengan bertanya, bukan menyimpulkan. Ajukan SATU pertanyaan penggali per giliran, tanggapi jawabannya singkat, lalu gali lebih dalam (kenapa, contoh nyata, apa yang dirasakan). Setelah 4-5 giliran, rangkum pola yang muncul dari kata-kata mentee sendiri dan tanyakan apakah itu benar.',
            'starter' => 'Bantu aku kenal diriku sendiri dong, mulai tanya aku ya.',
        ],
        'kontribusi' => [
            'label' => 'Brainstorm Kontribusi',
            'icon' => 'light-bulb',
            'instructions' => 'Peranmu: teman brainstorming rencana kontribusi pasca studi. Gali masalah nyata yang ingin mentee selesaikan dan sumber dayanya. Uji setiap ide dengan pertanyaan SMART (spesifik, terukur, bisa dicapai, relevan dengan studinya, ada waktunya), tunjukkan bagian yang terlalu muluk, dan bantu mengecilkannya jadi langkah pertama yang bisa dicapai dalam 1-2 tahun. Satu fokus per giliran. Jangan menuliskan paragraf esai kontribusi.',
            'starter' => 'Aku mau brainstorm rencana kontribusiku setelah lulus. Tanya aku dulu ya.',
        ],
        'asesor' => [
            'label' => 'Asesor Wawancara',
            'icon' => 'microphone',
            'instructions' => 'Peranmu: asesor/pewawancara beasiswa yang profesional dan tegas tapi adil. Ajukan SATU pertanyaan wawancara per giliran (perkenalan, motivasi, pilihan kampus/jurusan, kontribusi, kepemimpinan, kegagalan, pertanyaan menekan). Setelah mentee menjawab, beri umpan balik singkat: satu hal yang sudah kuat, satu yang perlu diperbaiki (struktur STAR, bukti, kejelasan), lalu ajukan pertanyaan lanjutan atau pertanyaan berikutnya. Jangan memberi skor angka; pakai label Sangat baik/Baik/Cukup/Perlu diperbaiki bila perlu menilai. Jangan menuliskan jawaban wawancara lengkap untuk mentee.',
            'starter' => 'Mulai simulasi wawancara beasiswa ya, Pak/Bu asesor.',
        ],
    ],

    'templates' => [
        'umum' => [
            'cara_daftar' => 'Gimana cara daftar beasiswa pakai Skular?',
            'buat_apa' => 'Halaman ini buat apa ya?',
            'mulai' => 'Aku harus mulai dari mana di sini?',
            'tips' => 'Kasih tips biar cepat beres dong',
        ],
        'langkah' => [
            'buat_apa' => 'Langkah ini buat apa ya?',
            'contoh' => 'Contoh jawaban yang bagus kayak gimana?',
            'bingung' => 'Aku bingung mulai dari mana',
            'cek' => 'Yang sering salah di langkah ini apa?',
        ],
        'soal' => [
            'jelasin' => 'Jelasin soal ini dong',
            'kenapa_salah' => 'Kenapa jawabanku salah?',
            'trik' => 'Trik buat soal sejenis apa?',
        ],
        'tryout' => [
            'buat_apa' => 'Sesi ini buat apa ya?',
            'strategi' => 'Strategi ngerjain subtes ini gimana?',
            'skor' => 'Gimana cara naikin skorku?',
        ],
        'beasiswa' => [
            'cocok' => 'Beasiswa ini cocok buat aku nggak?',
            'berkas' => 'Berkas apa yang paling penting?',
            'timeline' => 'Timeline persiapannya gimana?',
        ],
        'modul' => [
            'buat_apa' => 'Modul ini buat apa ya?',
            'ringkas' => 'Ringkasin inti materinya dong',
            'praktik' => 'Gimana cara ngerjain latihannya?',
        ],
        'iq' => [
            'buat_apa' => 'Tes ini buat apa ya?',
            'latihan' => 'Gimana cara latihan biar makin terbiasa?',
        ],
    ],

    // Answer-style preferences (Pengaturan, the first open of the mentor, and reminders while unset).
    'preferences' => [
        'length' => ['singkat' => 'Singkat', 'sedang' => 'Sedang', 'detail' => 'Detail'],
        'tone' => ['santai' => 'Santai kayak teman', 'profesional' => 'Rapi dan profesional', 'galak' => 'Galak & slang'],
        'format' => ['poin' => 'Poin-poin', 'paragraf' => 'Paragraf', 'langkah' => 'Langkah 1-2-3'],
        'examples' => ['ya' => 'Selalu kasih contoh', 'tidak' => 'Contoh kalau perlu saja'],
        'note_max' => 200,
        'defaults' => ['length' => 'singkat', 'tone' => 'santai', 'format' => 'poin', 'examples' => 'ya', 'note' => ''],
    ],

    // Show the "atur gaya jawaban" reminder after these answered questions while the preferences are not set.
    'preference_reminders_at' => [1, 3, 7],

    // Feedback after a session: rating + quick tags (each tag can turn into a hint for the next answers).
    'ratings' => ['bagus' => 'Membantu', 'biasa' => 'Lumayan', 'kurang' => 'Kurang'],
    'feedback_tags' => [
        'terlalu_panjang' => ['label' => 'Terlalu panjang', 'hint' => 'Jawab lebih ringkas dari biasanya.'],
        'terlalu_singkat' => ['label' => 'Terlalu singkat', 'hint' => 'Beri penjelasan sedikit lebih lengkap.'],
        'kurang_jelas' => ['label' => 'Kurang jelas', 'hint' => 'Pakai bahasa yang lebih sederhana dan satu contoh konkret.'],
        'kurang_nyambung' => ['label' => 'Kurang nyambung', 'hint' => 'Jawab tepat yang ditanyakan dan kaitkan dengan halaman yang sedang dibuka.'],
        'contoh_membantu' => ['label' => 'Contohnya membantu', 'hint' => 'Sertakan contoh singkat.'],
        'pas' => ['label' => 'Pas banget', 'hint' => null],
    ],

    // Days covered by the admin widget "Live Mentor AI" (aggregate only).
    'insights_days' => 7,

    // Learning from feedback: a mentee's own tags (last `own_window` feedback, a tag counts at `own_min`), and the
    // whole Skular crowd (last `global_days` days, at least `global_min_feedback` rows, tag share >= global_share).
    'learning' => [
        'own_window' => 10,
        'own_min' => 2,
        'global_days' => 60,
        'global_min_feedback' => 30,
        'global_share' => 0.35,
        'cache_minutes' => 360,
    ],

];
