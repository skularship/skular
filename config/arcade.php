<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Skular Arcade Games Catalog & Shared Diamond Economy
    |--------------------------------------------------------------------------
    | Server-authoritative prices, upgrade caps, boosters, and micro-learning
    | question bank shared across Skular Bird, Skular Run, and Skular vs Zombie.
    */
    'xp_runs_per_day' => 8,
    'xp_per_run' => 10,
    'revive_cost' => 3,

    'games' => [
        'skular-bird' => [
            'slug' => 'skular-bird',
            'title' => 'Skular Bird',
            'genre' => 'Arcade Terbang',
            'tagline' => 'Kepakkan sayap lewati pilar buku kampus, sambar Ring Emas, dan aktifkan Rainbow Dash lewat soal kilat!',
            'image' => 'images/games/skular-bird.webp',
            'asset_path' => 'games/bird/index.html',
            'route' => 'game.bird',
            'default_character' => 'pipit_kampus',
            'items' => [
                // Characters / Skins with minor competitive perks (1 Diamond = Rp67,5 -> ~Rp5rb - Rp10rb)
                'pipit_kampus' => [
                    'type' => 'character',
                    'name' => 'Pipit Kampus',
                    'desc' => 'Burung toga gesit dan seimbang untuk mulai terbang.',
                    'perk' => 'Standar Seimbang',
                    'price' => 0,
                ],
                'hantu_bijak' => [
                    'type' => 'character',
                    'name' => 'Burung Hantu Bijak',
                    'desc' => 'Lebih ramping di celah sempit, jago selap-selip pilar bergerak.',
                    'perk' => 'Hitbox -12% Lebih Aman',
                    'price' => 74,
                ],
                'garuda_emas' => [
                    'type' => 'character',
                    'name' => 'Garuda Emas',
                    'desc' => 'Sayap cahaya emas dengan ekor bintang dan bonus skor ekstra.',
                    'perk' => '+20% Skor & Aura Emas',
                    'price' => 148,
                ],
                // Permanent Upgrades (Lv 1..5, receh mulai ~Rp800/level)
                'upg_ring_magnet' => [
                    'type' => 'upgrade',
                    'name' => 'Magnet Ring Emas',
                    'desc' => 'Menarik Ring Emas lebih dekat saat melewati celah pilar.',
                    'perk' => '+25% Radius/Lv',
                    'base_price' => 12,
                    'step_price' => 12,
                    'max_level' => 5,
                ],
                'upg_fever_dur' => [
                    'type' => 'upgrade',
                    'name' => 'Durasi Rainbow Dash',
                    'desc' => 'Perpanjang mode kebal tembus pilar setelah jawab soal benar.',
                    'perk' => '+1 detik/Lv',
                    'base_price' => 15,
                    'step_price' => 12,
                    'max_level' => 5,
                ],
                // Pre-run Consumable Boosters (~Rp200 - Rp340)
                'boost_shield' => [
                    'type' => 'booster',
                    'name' => 'Bubble Shield',
                    'desc' => 'Tahan 1 kali tabrakan pilar tanpa mati di awal ronde.',
                    'perk' => '1x Anti Tabrak',
                    'price' => 3,
                ],
                'boost_slowmo' => [
                    'type' => 'booster',
                    'name' => 'Sayap Slow-Mo',
                    'desc' => 'Kecepatan pilar 15% lebih kalem sepanjang ronde.',
                    'perk' => '-15% Speed Pilar',
                    'price' => 5,
                ],
            ],
        ],

        'skular-run' => [
            'slug' => 'skular-run',
            // Revisi 2026-12-06: side-scrolling, always played landscape on phones (partials/game-landscape).
            'landscape' => true,
            'title' => 'Skular Run',
            'genre' => '3D Parkour Runner',
            'tagline' => 'Lari tanpa henti di lintasan langit 3 jalur, lompati kereta kampus, dan tembus gerbang Quiz Turbo!',
            'image' => 'images/games/coming/skular-run.webp',
            'asset_path' => 'games/run/index.html',
            'route' => 'game.run',
            'default_character' => 'pelari_kampus',
            'items' => [
                'pelari_kampus' => [
                    'type' => 'character',
                    'name' => 'Pelari Kampus',
                    'desc' => 'Hoodie teal + syal berkibar, siap kejar deadline beasiswa.',
                    'perk' => 'Standar Gesit',
                    'price' => 0,
                ],
                'wanara_dash' => [
                    'type' => 'character',
                    'name' => 'Wanara Dash',
                    'desc' => 'Hero legendaris Arena turun ke lintasan dengan jejak emas.',
                    'perk' => '+15% Multiplier Skor',
                    'price' => 74,
                ],
                'cyber_scholar' => [
                    'type' => 'character',
                    'name' => 'Cyber Scholar',
                    'desc' => 'Kostum neon futuristik dengan perisai hoverboard otomatis.',
                    'perk' => 'Gratis 1 Hoverboard tiap lari',
                    'price' => 185,
                ],
                'upg_magnet' => [
                    'type' => 'upgrade',
                    'name' => 'Magnet Koin',
                    'desc' => 'Durasi sedot koin 3 jalur makin lama.',
                    'perk' => '+2 detik/Lv',
                    'base_price' => 12,
                    'step_price' => 12,
                    'max_level' => 5,
                ],
                'upg_jetpack' => [
                    'type' => 'upgrade',
                    'name' => 'Jetpack Overdrive',
                    'desc' => 'Terbang bebas rintangan lebih lama saat Quiz Gate benar.',
                    'perk' => '+1.5 detik/Lv',
                    'base_price' => 15,
                    'step_price' => 12,
                    'max_level' => 5,
                ],
                'upg_mult' => [
                    'type' => 'upgrade',
                    'name' => 'Skor Multiplier',
                    'desc' => 'Naikkan pengali skor dasar di setiap meter lari.',
                    'perk' => '+0.25x Skor/Lv',
                    'base_price' => 18,
                    'step_price' => 15,
                    'max_level' => 5,
                ],
                'boost_board' => [
                    'type' => 'booster',
                    'name' => 'Hoverboard Shield',
                    'desc' => 'Mulai dengan Hoverboard aktif (tekan B / tombol untuk pakai, tahan 1 tabrakan).',
                    'perk' => '1x Anti Tabrak',
                    'price' => 4,
                ],
                'boost_headstart' => [
                    'type' => 'booster',
                    'name' => 'Turbo Headstart',
                    'desc' => 'Langsung melesat 400m pertama dalam mode Jetpack kebal!',
                    'perk' => 'Jetpack 400m Awal',
                    'price' => 6,
                ],
            ],
        ],

        'skular-vs-zombie' => [
            'slug' => 'skular-vs-zombie',
            // Revisi 2026-12-06: lane defense, always played landscape on phones.
            'landscape' => true,
            'title' => 'Skular vs Zombie',
            'genre' => 'Plants vs Zombies Defense',
            'tagline' => 'Tanam Bunga Surya, Pea Scholar, Tembok Buku, Frost Pea & Bom Ceri di 5 jalur kampus untuk menahan gelombang zombie!',
            'image' => 'images/games/coming/skular-vs-zombie.webp',
            'asset_path' => 'games/zombie/index.html',
            'route' => 'game.zombie',
            'default_character' => 'penjaga_perpus',
            'items' => [
                'penjaga_perpus' => [
                    'type' => 'character',
                    'name' => 'Penjaga Perpus',
                    'desc' => 'Pertahanan kebun kampus seimbang untuk semua gelombang.',
                    'perk' => 'Standar Seimbang',
                    'price' => 0,
                ],
                'gardu_heavy' => [
                    'type' => 'character',
                    'name' => 'Gardu Heavy',
                    'desc' => 'Memperkuat seluruh tanaman & Tembok Buku lebih tebal.',
                    'perk' => '+35% HP Semua Tanaman',
                    'price' => 74,
                ],
                'sniper_beasiswa' => [
                    'type' => 'character',
                    'name' => 'Sniper Beasiswa',
                    'desc' => 'Peluru Pea & Frost Pea mampu menembus 2 zombie sekaligus!',
                    'perk' => 'Peluru Tembus 2 Zombie',
                    'price' => 148,
                ],
                'upg_damage' => [
                    'type' => 'upgrade',
                    'name' => 'Pupuk Plasma',
                    'desc' => 'Naikkan damage semua tembakan Pea & Frost Pea.',
                    'perk' => '+18% Damage/Lv',
                    'base_price' => 15,
                    'step_price' => 12,
                    'max_level' => 5,
                ],
                'upg_hp' => [
                    'type' => 'upgrade',
                    'name' => 'Tembok Tebal',
                    'desc' => 'Tambah darah seluruh tanaman & Tembok Buku.',
                    'perk' => '+20% HP Tanaman/Lv',
                    'base_price' => 12,
                    'step_price' => 12,
                    'max_level' => 5,
                ],
                'upg_firerate' => [
                    'type' => 'upgrade',
                    'name' => 'Tembak Kilat',
                    'desc' => 'Tanaman menembak lebih cepat tanpa jeda.',
                    'perk' => '+12% Fire Rate/Lv',
                    'base_price' => 15,
                    'step_price' => 12,
                    'max_level' => 5,
                ],
                'boost_drone' => [
                    'type' => 'booster',
                    'name' => 'Surya Awal +150',
                    'desc' => 'Mulai ronde dengan ekstra +150 Surya untuk langsung tanam cepat!',
                    'perk' => '+150 Surya Awal',
                    'price' => 4,
                ],
                'boost_nuke' => [
                    'type' => 'booster',
                    'name' => 'Bom Mega Plasma',
                    'desc' => '1x tombol ledakan layar penuh saat halaman kampus terdesak.',
                    'perk' => '1x Screen-Clear Nuke',
                    'price' => 6,
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Fast 2-Choice Micro-Learning Questions (Vocab IELTS/TOEFL, Logic, Beasiswa)
    |--------------------------------------------------------------------------
    | Short enough to read in 2 seconds mid-game (Lemonilo Principle).
    */
    'questions' => [
        ['q' => 'Sinonim kata "Ubiquitous" (IELTS)?', 'a' => 'Ada di mana-mana', 'b' => 'Sangat langka', 'ans' => 'a'],
        ['q' => 'Skor maksimal IELTS Band adalah?', 'a' => '9.0', 'b' => '10.0', 'ans' => 'a'],
        ['q' => 'Arti "Mitigate" dalam esai akademik?', 'a' => 'Memperparah', 'b' => 'Mengurangi dampak', 'ans' => 'b'],
        ['q' => 'LoA Unconditional artinya?', 'a' => 'Diterima tanpa syarat lagi', 'b' => 'Masih tunggu IELTS', 'ans' => 'a'],
        ['q' => 'Sinonim "Resilient"?', 'a' => 'Tangguh / tahan banting', 'b' => 'Mudah menyerah', 'ans' => 'a'],
        ['q' => 'TOEFL ITP menguji skill Speaking?', 'a' => 'Ya, ada Speaking', 'b' => 'Tidak, hanya L/S/R', 'ans' => 'b'],
        ['q' => 'Arti kata "Pragmatic"?', 'a' => 'Praktis & realistis', 'b' => 'Sangat puitis', 'ans' => 'a'],
        ['q' => 'Deret angka: 3, 6, 12, 24, ...?', 'a' => '36', 'b' => '48', 'ans' => 'b'],
        ['q' => 'Sinonim "Ameliorate"?', 'a' => 'Memperbaiki keadaan', 'b' => 'Menghancurkan', 'ans' => 'a'],
        ['q' => 'Metode cerita pengalaman wawancara populer?', 'a' => 'STAR (Situation-Task-Action-Result)', 'b' => 'SWOT-4P', 'ans' => 'a'],
        ['q' => 'Arti "Ephemeral" (TOEFL/GRE)?', 'a' => 'Abadi selamanya', 'b' => 'Sementara / singkat', 'ans' => 'b'],
        ['q' => '25% dari 240 adalah?', 'a' => '60', 'b' => '80', 'ans' => 'a'],
        ['q' => 'Sinonim "Catalyst"?', 'a' => 'Pemicu percepatan', 'b' => 'Penghambat utama', 'ans' => 'a'],
        ['q' => 'Essay "Statement of Purpose" fokus pada?', 'a' => 'Tujuan studi & kontribusi', 'b' => 'Daftar hobi saja', 'ans' => 'a'],
        ['q' => 'Arti "Scrutinize"?', 'a' => 'Memeriksa dengan sangat teliti', 'b' => 'Mengabaikan cepat', 'ans' => 'a'],
        ['q' => 'Antonim "Abundant" (melimpah)?', 'a' => 'Scarce (langka)', 'b' => 'Plentiful', 'ans' => 'a'],
        ['q' => 'Beasiswa Chevening berasal dari negara?', 'a' => 'Inggris (UK)', 'b' => 'Australia', 'ans' => 'a'],
        ['q' => 'Beasiswa MEXT berasal dari negara?', 'a' => 'Korea Selatan', 'b' => 'Jepang', 'ans' => 'b'],
        ['q' => 'Arti "Coherent" dalam IELTS Writing?', 'a' => 'Alur logis & nyambung', 'b' => 'Kalimat super panjang', 'ans' => 'a'],
        ['q' => 'Jika 3x + 4 = 19, nilai x adalah?', 'a' => '5', 'b' => '6', 'ans' => 'a'],
        ['q' => 'Sinonim "Alleviate"?', 'a' => 'Meringankan beban', 'b' => 'Menambah masalah', 'ans' => 'a'],
        ['q' => 'Beasiswa Australia Awards dikenal dengan singkatan?', 'a' => 'AAS', 'b' => 'DAAD', 'ans' => 'a'],
        ['q' => 'Arti "Feasible" untuk proposal riset?', 'a' => 'Mustahil dilakukan', 'b' => 'Layak & bisa dijalankan', 'ans' => 'b'],
        ['q' => 'Huruf R dalam metode STAR artinya?', 'a' => 'Result (Hasil nyata)', 'b' => 'Random', 'ans' => 'a'],
        ['q' => 'Sinonim "Substantial"?', 'a' => 'Signifikan / besar', 'b' => 'Sangat kecil', 'ans' => 'a'],
    ],
];
