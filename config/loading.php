<?php

/**
 * Central loading copy for the whole application.
 *
 * Every reusable loading component resolves its message from here, so the
 * wording stays consistent and can be revised (or translated) in one place
 * instead of being scattered across Blade views.
 *
 * Guidelines for the copy:
 * - Short, warm Indonesian that a student reads in one glance.
 * - Describe what the system is doing, never promise a duration or a
 *   percentage the backend cannot actually measure.
 * - Keep the main action label untouched; this copy only appears while the
 *   request is genuinely running.
 */
return [

    // Length of the "cek kecocokan" animation in ms (revisi 2026-12-05: 2,5 s; it runs while the server answers and is
    // capped, so it always ends, then a congrats pop on the result badge).
    'matching_ms' => 2500,

    'copy' => [
        // Generic
        'save' => 'Bentar, lagi disimpan biar aman…',
        'send' => 'Oke, lagi dikirim…',
        'upload' => 'Lagi upload, jangan tutup dulu ya…',
        'page' => 'Lagi nyiapin halaman…',

        // Profiling & rekomendasi
        'profiling.save' => 'Bentar ya, jawabanmu lagi disimpan…',
        'profiling.recommendation' => 'Lagi nyusun rekomendasi buat kamu…',
        'profiling.readiness' => 'Lagi ngitung kesiapanmu…',

        // Dashboard & pembelajaran
        'dashboard.advance' => 'Lagi pindahin jalur belajarmu…',
        'module.open' => 'Bentar, kita buka materinya dulu…',
        'module.section' => 'Lagi buka bagian ini…',
        'module.practice' => 'Lagi nyiapin halaman praktik…',
        'module.quick' => 'Lagi cek jawabanmu…',
        'module.checkpoint' => 'Lagi nyimpen progres belajarmu…',
        'module.feedback' => 'Lagi kirim masukanmu…',

        // Beasiswa & dokumen
        'scholarship.search' => 'Lagi nyari peluang buat kamu, gaspol…',
        'scholarship.save' => 'Lagi nyimpen pilihan beasiswamu…',
        'scholarship.confirm' => 'Lagi nyimpen konfirmasi pendaftaranmu…',
        'scholarship.result' => 'Lagi nyimpen hasilnya…',
        'document.twibbon' => 'Lagi merapikan twibbon kamu…',
        'cv.generate' => 'Lagi merapikan CV kamu…',
        'faq.search' => 'Lagi nyari jawaban yang pas…',

        // AI
        'ai.brainstorm' => 'Lagi brainstorming bareng kamu, otak lagi on fire…',
        'ai.brainstorm_summary' => 'Lagi ngerangkum idemu…',
        'ai.mentor' => 'Minskul lagi mikir keras, sampe ngebul…',
        'ai.draft' => 'Lagi meracik draf dari ceritamu, bukan kaleng-kaleng…',
        'ai.tidy' => 'Lagi dirapihin biar makin slay…',
        'ai.feedback' => 'Lagi nge-review jawabanmu, detail parah…',
        'ai.feedback_submit' => 'Lagi nilai jawabanmu…',
        'ai.feedback_retry' => 'Lagi nilai ulang jawabanmu…',
        // Practice evaluation runs inside the request: the mentee waits on the page.
        'ai.feedback_grading' => 'AI sedang menilai jawabanmu, biasanya 10–30 detik.',

        // Auth
        'auth.submit' => 'Bentar ya, lagi diproses…',
    ],

    /*
    |--------------------------------------------------------------------------
    | Slang lines for long waits (revisi 2026-12-06)
    |--------------------------------------------------------------------------
    |
    | <x-ui.thinking> shuffles one group and swaps the line every few seconds so a long wait never feels the same
    | twice. Casual Gen-Z Indonesian, "kamu", no emoji, never a promise of the result or a fake percentage.
    |
    */
    'slang' => [
        'general' => [
            'Bentar ya, lagi loading tipis-tipis…',
            'Sabar, bestie. Lagi dimasak…',
            'Otw, jangan ke mana-mana dulu…',
            'Lagi gaspol di belakang layar…',
            'Dikit lagi, no debat…',
            'Santuy, sistem lagi kerja rodi…',
            'Lagi beresin, biar hasilnya cakep…',
            'Tunggu bentar, lagi ngebut kayak ojol…',
        ],
        'ai' => [
            'AI lagi mikir keras, sampe ngebul…',
            'Lagi meracik jawaban, bukan kaleng-kaleng…',
            'Otak AI lagi overthinking dikit, wajar…',
            'Lagi nyusun kata, biar nggak cringe…',
            'Bentar, AI-nya lagi ngopi dulu…',
            'Lagi baca ceritamu pelan-pelan, no skip…',
            'Lagi cari kalimat yang paling ngena…',
            'Proses ini lagi on fire, tunggu ya…',
            'Lagi dirapihin biar makin slay…',
        ],
        'scholarship' => [
            'Lagi kepoin beasiswa ini sampe ke akar-akarnya…',
            'Lagi baca guidebook, biar kamu nggak perlu…',
            'Lagi bongkar syaratnya satu-satu, detail parah…',
            'Lagi stalking situs resminya, legal kok…',
            'Lagi ngerangkum tahapan, biar nggak zonk…',
            'Lagi nyusun strategi, auto siap tempur…',
            'Bentar, lagi deep dive ke info terbarunya…',
            'Lagi nyocokin info, biar nggak hoax…',
            'Santai, kamu boleh buka tab lain. Prosesnya jalan terus…',
        ],
        'matching' => [
            'Lagi nyocokin profilmu sama syaratnya…',
            'Jenjang, IPK, usia, lagi dicek satu-satu…',
            'Lagi cari jodoh beasiswamu, eaa…',
            'Data kamu lagi kenalan sama beasiswanya…',
            'Lagi ngitung seberapa klop kalian…',
            'Bentar, lagi ngecek vibes-nya cocok atau nggak…',
        ],
        'berkas' => [
            'Lagi nyari daftar berkas yang beneran dibutuhin…',
            'Lagi cek dokumen wajib, biar nggak ada yang ketinggalan…',
            'Lagi ngintip guidebook-nya…',
            'Lagi bikin checklist yang rapi jali…',
            'Lagi pilah mana berkas wajib, mana opsional…',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Supporting detail lines
    |--------------------------------------------------------------------------
    |
    | Optional second lines that reassure the user without over-promising.
    | Only rendered by the loading components when the caller asks for it.
    |
    */
    'detail' => [
        'ai.brainstorm' => 'Biasanya cuma butuh beberapa detik. Jawaban praktikmu tetap aman.',
        'ai.mentor' => 'Jawabanmu tetap aman selama Minskul menyiapkan balasan.',
        'ai.feedback' => 'Jawabanmu sudah tersimpan. Feedback muncul begitu AI selesai menilai.',
        'ai.feedback_retry' => 'Proses ini tidak mengubah jawaban yang sudah kamu kirim.',
        'ai.feedback_grading' => 'Tetap di halaman ini ya. Jawabanmu disimpan dulu, jadi tetap aman.',
    ],
];
