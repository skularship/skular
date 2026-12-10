<?php

/*
|--------------------------------------------------------------------------
| Kenali Diri journey (ESTAFET learning flow)
|--------------------------------------------------------------------------
|
| Default content and limits for the Kenali Diri journey: Langkah 1 (Jejak
| Pengalaman with STAR+L, Jagoan), Langkah 2 (Peta diri: Ikigai, SWOT,
| Benang merah), Langkah 3A (Arah, required) and 3B (Rencana kontribusi,
| optional), Langkah 5 (Wawancara), plus the per-scholarship steps (berkas,
| esai per blok, tes) and the Daftar path texts ('path').
|
| Every visible text here is the DEFAULT. Admin Product can override any of
| it in place on the mentee pages (content_overrides, see
| App\Services\ContentOverrideService); code always reads it through
| JourneyContentServiceInterface so overrides apply everywhere.
|
| Answer modes:
|  M1  the mentee writes it alone (facts or feelings only they know), no AI.
|  M2  the mentee writes first, AI can tidy it without adding facts.
|  M3  "Jawab sendiri" or "Minta bantuan AI": AI drafts ONLY from facts the
|      mentee already saved, after the prerequisites are met.
|  M4  AI prepares non-personal material (sources, options), the mentee still
|      writes the answer.
|
| AI output is never saved as an answer by itself: drafts are stored apart
| (journey_ai_drafts) and the mentee rewrites them in their own words. The
| "Kata-katamu" meter only informs; it never blocks saving
| (originality.blocking = false, Farhan's decision 4 Dec 2026).
|
*/

return [

    'min_experiences' => 5,
    'jagoan_min' => 3,
    'jagoan_max' => 6,

    'ai' => [
        // Draft/tidy requests per mentee per day (AI_JOURNEY_DAILY_LIMIT).
        'daily_limit' => (int) env('AI_JOURNEY_DAILY_LIMIT', 20),
        // Minimum characters before "Rapikan dengan AI" is offered (M2).
        'tidy_min_chars' => 40,
        // Essay blocks need this many sentences before tidying.
        'essay_tidy_min_sentences' => 3,
        // Diamond per "Rapikan dengan AI" or "Minta bantuan AI" request (keputusan Farhan 2026-12-05: writing or
        // speaking yourself is free, the AI shortcut costs Diamond). Charged before the call, refunded when it fails.
        // 0 = free. Check the AI cost per request against config('coins.rate_idr') before changing it. Revisi
        // 2026-12-05 (Farhan): 3 Diamond per request (was 1).
        'diamond_cost' => 3,
    ],

    'originality' => [
        // Share of the answer (word 3-grams) that is NOT copied from the AI
        // text; below the target the meter turns amber with tips.
        'target_percent' => 60,
        'short_target_percent' => 40,
        // Farhan chose option C: the meter is a warning only.
        'blocking' => false,
    ],

    'xp' => [
        'category' => 5,
        'info' => 5,
        'starl_required' => 10,
        'starl_optional' => 15,
        'experience_complete' => 20,
        'jagoan' => 30,
        'answer' => 10,
        'answer_detail_bonus' => 5,
        'step_3a' => 50,
        'step_3b' => 80,
        'profile_complete' => 100,
        'berkas' => 5,
        'essay_block' => 20,
        'test_score' => 10,
        'submitted' => 50,
        'stage_result' => 50,
    ],

    // XP thresholds for the badge shown in the hero (highest reached wins).
    'badges' => [
        0 => 'Pemula',
        60 => 'Penjelajah',
        200 => 'Pencerita',
        400 => 'Fondasi kuat',
        700 => 'Siap daftar',
        1000 => 'Pejuang beasiswa',
    ],

    // Each category carries a few example names, shown on hover or long-press (revisi 2026-12-05).
    'categories' => [
        ['key' => 'organisasi', 'label' => 'Organisasi', 'icon' => 'user-group', 'examples' => ['Ketua divisi di BEM', 'Pengurus himpunan jurusan', 'Anggota UKM pecinta alam']],
        ['key' => 'kepanitiaan', 'label' => 'Kepanitiaan', 'icon' => 'calendar-days', 'examples' => ['Sie acara ospek fakultas', 'Panitia seminar nasional', 'Koordinator konsumsi bazar amal']],
        ['key' => 'volunteer', 'label' => 'Volunteer', 'icon' => 'map-pin', 'examples' => ['Mengajar di desa saat KKN', 'Relawan tanggap bencana', 'Pendamping komunitas baca anak']],
        ['key' => 'lomba', 'label' => 'Lomba', 'icon' => 'trophy', 'examples' => ['Lomba karya tulis ilmiah', 'Hackathon tingkat nasional', 'Debat bahasa Inggris antarkampus']],
        ['key' => 'akademik', 'label' => 'Akademik', 'icon' => 'academic-cap', 'examples' => ['Asisten dosen mata kuliah', 'Penelitian skripsi di lapangan', 'Pertukaran pelajar satu semester']],
        ['key' => 'kerja', 'label' => 'Kerja dan magang', 'icon' => 'briefcase', 'examples' => ['Magang di startup', 'Kerja paruh waktu di kafe', 'Staf admin di kantor desa']],
        ['key' => 'karya', 'label' => 'Karya', 'icon' => 'pencil', 'examples' => ['Bikin aplikasi untuk UMKM', 'Menulis artikel di media', 'Konten edukasi di media sosial']],
        ['key' => 'sertifikasi', 'label' => 'Sertifikasi', 'icon' => 'document-text', 'examples' => ['Kursus data analisis daring', 'Sertifikat bahasa asing', 'Pelatihan kepemimpinan']],
    ],

    // "Lainnya" opens a small text box so the mentee can type the level (revisi 2026-12-05).
    // Masa/jenjang when it happened (masukan mentee 2026-12-06): any stage is fine, school experiences included.
    'stages' => ['SD/SMP', 'SMA/SMK', 'Kuliah D3/S1', 'S2/S3', 'Kerja', 'Lainnya'],

    'levels' => ['Sekolah', 'Kampus', 'Kota/Kabupaten', 'Provinsi', 'Nasional', 'Internasional', 'Lainnya'],

    // Short, playful lines for the small win after each STAR+L part and the big celebration (revisi 2026-12-05).
    'cheers' => [
        'Anjay, satu bagian beres!',
        'Bhap, ceritamu makin hidup!',
        'Asek, lanjut terus!',
        'Jujur, ini bagus banget.',
        'Gas, dikit lagi!',
        'Mantul, kebayang banget ceritanya.',
        'Nah gitu, makin jelas!',
    ],

    'statuses' => ['Selesai', 'Masih berjalan'],

    // Order of one experience: kategori, info, then S T A R L.
    'experience_parts' => ['kategori', 'info', 'situasi', 'tugas', 'aksi', 'hasil', 'pelajaran'],

    'experience_questions' => [
        'kategori' => [
            'title' => 'Ini pengalaman apa?',
            'help' => 'Pilih satu aja. Nanti masih bisa kamu ganti kok.',
        ],
        'info' => [
            'title' => 'Kenalin dulu kegiatannya',
            'help' => 'Nama kegiatannya apa, kamu jadi apa di sana, levelnya, dan kapan.',
        ],
        'situasi' => [
            'mode' => 'M1',
            'name' => 'Situasi',
            'title' => 'Waktu itu lagi ada apa?',
            'help' => 'Ada masalah, kebutuhan, atau kesempatan apa? Ceritain kayak ke teman yang nggak ikut.',
            'placeholder' => 'Tulis 1-2 kalimat',
            'example' => 'Anak SD di desa tempatku KKN belum pernah belajar di luar kelas karena sekolahnya tidak punya kebun.',
            'examples' => [
                'Anak SD di desa tempatku KKN belum pernah belajar di luar kelas karena sekolahnya tidak punya kebun.',
                'Bazar amal fakultas tahun lalu sepi pengunjung dan dananya cuma cukup untuk separuh target beasiswa adik tingkat.',
                'UMKM keripik milik tetanggaku omzetnya turun karena pembeli beralih ke toko daring, sementara pencatatan penjualannya masih di buku tulis.',
            ],
            'prompts' => ['Siapa yang terdampak?', 'Apa yang kurang saat itu?'],
        ],
        'tugas' => [
            'mode' => 'M1',
            'name' => 'Tugas',
            'title' => 'Kamu kebagian tugas apa?',
            'help' => 'Tugas atau target yang kamu pegang waktu itu.',
            'placeholder' => 'Tulis 1 kalimat',
            'example' => 'Aku diminta menyusun program belajar 6 minggu untuk 30 siswa kelas 4.',
            'examples' => [
                'Aku diminta menyusun program belajar 6 minggu untuk 30 siswa kelas 4.',
                'Sebagai koordinator acara, aku ditargetkan menaikkan pengunjung dua kali lipat dalam 2 bulan persiapan.',
                'Selama magang 3 bulan, aku ditugasi membantu 5 UMKM mencatat penjualan dan mulai jualan daring.',
            ],
            'prompts' => ['Apa peranmu?', 'Apa target yang diminta?'],
        ],
        'aksi' => [
            'mode' => 'M2',
            'name' => 'Aksi',
            'min_chars' => 60,
            'title' => 'Terus, apa yang kamu lakuin?',
            'help' => 'Ceritain aksimu sendiri, mulai dari kata kerja. 2-4 kalimat cukup.',
            'placeholder' => 'Mulai dengan kata kerja: merancang, mengajak, menghubungi',
            'example' => 'Merancang 6 sesi kelas kebun dan menyusun materi lewat permainan. Mengajak 5 teman satu angkatan jadi fasilitator. Meminjam lahan kosong milik balai desa.',
            'examples' => [
                'Merancang 6 sesi kelas kebun dan menyusun materi lewat permainan. Mengajak 5 teman satu angkatan jadi fasilitator. Meminjam lahan kosong milik balai desa.',
                'Menyebar survei ke 120 mahasiswa soal acara yang mereka mau. Mengganti konsep jadi bazar plus panggung musik kampus. Menghubungi 8 tenant makanan lokal dan membagi tugas promosi ke 4 divisi.',
                'Membuat templat pencatatan di spreadsheet yang bisa diisi lewat HP. Melatih pemilik UMKM tiap Sabtu selama 4 minggu. Memotret produk dan membuka toko di dua lokapasar.',
            ],
            'prompts' => ['Apa langkah pertamamu?', 'Siapa yang kamu ajak?'],
        ],
        'hasil' => [
            'mode' => 'M2',
            'name' => 'Hasil',
            'optional' => true,
            'min_chars' => 40,
            'title' => 'Hasilnya gimana?',
            'help' => 'Apa yang berubah buat orang lain, timmu, atau dirimu. Nggak harus angka.',
            'placeholder' => 'Perubahan yang kamu lihat',
            'example' => 'Siswa mulai merawat tanaman sendiri dan sekolah menjadikan kebun itu kegiatan rutin tiap Jumat.',
            'examples' => [
                'Siswa mulai merawat tanaman sendiri dan sekolah menjadikan kebun itu kegiatan rutin tiap Jumat.',
                'Pengunjung naik dari sekitar 300 jadi 750 orang dan dana yang terkumpul cukup untuk 6 beasiswa adik tingkat.',
                'Tiga dari lima UMKM rutin mencatat penjualan, dan satu UMKM dapat pesanan dari luar kota untuk pertama kalinya.',
            ],
            'prompts' => ['Apa yang berbeda setelahnya?', 'Siapa yang merasakan?'],
        ],
        'pelajaran' => [
            'mode' => 'M2',
            'name' => 'Pelajaran',
            'optional' => true,
            'min_chars' => 30,
            'title' => 'Kamu jadi belajar apa?',
            'help' => 'Hal yang sekarang kamu tahu atau bisa, padahal dulu belum. Satu-dua kalimat aja.',
            'placeholder' => 'Aku belajar bahwa',
            'example' => 'Aku belajar bahwa anak lebih cepat paham lewat praktik daripada ceramah.',
            'examples' => [
                'Aku belajar bahwa anak lebih cepat paham lewat praktik daripada ceramah.',
                'Aku belajar bahwa mendengar dulu apa yang orang mau itu lebih ampuh daripada menebak ide sendiri.',
                'Aku belajar bahwa teknologi sederhana yang dipakai rutin lebih berguna daripada aplikasi canggih yang ditinggal.',
            ],
            'prompts' => ['Apa yang mengejutkanmu?', 'Apa yang akan kamu ulang?'],
        ],
    ],

    'steps' => [
        'l2' => [
            'number' => '2',
            'title' => 'Peta diri',
            'subtitle' => 'Ikigai dan SWOT',
            'description' => 'Temukan titik temu antara yang kamu suka, kamu kuasai, dan dibutuhkan sekitarmu.',
            'questions' => [
                'ikigai.suka' => [
                    'group' => 'Ikigai',
                    'mode' => 'M3',
                    'title' => 'Kegiatan apa yang bikin kamu lupa waktu?',
                    'help' => 'Yang tetap mau kamu kerjakan walau tidak dinilai.',
                    'placeholder' => 'Aku suka',
                    'example' => 'Aku suka menjelaskan hal rumit jadi sederhana, terutama ke anak-anak.',
                    'prompts' => ['Kapan terakhir kamu lupa makan karena asyik?', 'Kegiatan apa yang kamu tawarkan sendiri?'],
                    'prereq' => ['aksi' => 3],
                    'sources' => ['aksi'],
                ],
                'ikigai.kuasai' => [
                    'group' => 'Ikigai',
                    'mode' => 'M3',
                    'title' => 'Hal apa yang sering orang minta bantuan darimu?',
                    'help' => 'Bisa keahlian atau sifat. Lihat lagi aksi di jagoanmu.',
                    'placeholder' => 'Orang sering minta aku',
                    'example' => 'Teman sering minta aku merapikan rencana acara dan memimpin rapat.',
                    'prompts' => ['Teman biasanya chat kamu soal apa?', 'Tugas apa yang sering dilempar ke kamu?'],
                    'prereq' => ['aksi' => 3],
                    'sources' => ['aksi'],
                ],
                'ikigai.butuh' => [
                    'group' => 'Ikigai',
                    'mode' => 'M3',
                    'title' => 'Masalah apa di sekitarmu yang ingin kamu bantu?',
                    'help' => 'Lihat lagi situasi di pengalamanmu. Masalah kecil juga boleh.',
                    'placeholder' => 'Di sekitarku',
                    'example' => 'Banyak anak di kampungku tidak tahu ada beasiswa untuk mereka.',
                    'prompts' => ['Apa yang bikin kamu geregetan?', 'Siapa yang paling terdampak?'],
                    'prereq' => ['situasi' => 2],
                    'sources' => ['situasi'],
                ],
                'ikigai.titik_temu' => [
                    'group' => 'Ikigai',
                    'mode' => 'M3',
                    'title' => 'Di mana ketiganya bertemu?',
                    'help' => 'Satu kalimat yang menyatukan suka, kuasai, dan butuh.',
                    'placeholder' => 'Aku ingin',
                    'example' => 'Aku ingin memakai kemampuanku mengajar untuk membuka jalan kuliah bagi anak di daerahku.',
                    'prompts' => [],
                    'prereq' => ['answers' => ['ikigai.suka', 'ikigai.kuasai', 'ikigai.butuh']],
                    'sources' => ['answers'],
                ],
                'swot.s' => [
                    'group' => 'SWOT',
                    'mode' => 'M3',
                    'title' => 'Apa yang kamu bisa lebih baik dari kebanyakan orang?',
                    'help' => 'Kekuatan yang terlihat di jagoanmu.',
                    'placeholder' => 'Kekuatanku',
                    'example' => 'Membuat materi jadi seru dan mengajak orang ikut bergerak.',
                    'prompts' => [],
                    'prereq' => ['jagoan' => 3],
                    'sources' => ['jagoan'],
                ],
                'swot.w' => [
                    'group' => 'SWOT',
                    'mode' => 'M1',
                    'title' => 'Apa yang masih sering menyulitkanmu?',
                    'help' => 'Jujur saja. Ini hanya untukmu.',
                    'placeholder' => 'Aku masih',
                    'example' => 'Sering ambil terlalu banyak tugas sekaligus, jadi beberapa selesai mepet.',
                    'prompts' => [],
                ],
                'swot.o' => [
                    'group' => 'SWOT',
                    'mode' => 'M4',
                    'title' => 'Kesempatan apa yang ada di sekitarmu?',
                    'help' => 'Program, komunitas, atau beasiswa yang bisa kamu pakai.',
                    'placeholder' => 'Kesempatanku',
                    'example' => 'Kampus membuka hibah pengabdian mahasiswa, dan desa punya lahan kosong.',
                    'prompts' => [],
                    'sources' => ['profile', 'scholarships'],
                ],
                'swot.t' => [
                    'group' => 'SWOT',
                    'mode' => 'M1',
                    'title' => 'Apa yang bisa menghambat rencanamu?',
                    'help' => 'Hal di luar kendalimu.',
                    'placeholder' => 'Hambatanku',
                    'example' => 'Harus membantu ekonomi keluarga, jadi waktu belajar terbatas.',
                    'prompts' => [],
                ],
                'benang_merah' => [
                    'group' => 'Benang merah',
                    'mode' => 'M3',
                    'rows' => 6,
                    'title' => 'Apa benang merah ceritamu?',
                    'help' => 'Tiga kalimat: dari mana kamu tumbuh, siapa kamu sekarang, dan ke mana kamu mau.',
                    'placeholder' => 'Akar: ... Sekarang: ... Arah: ...',
                    'example' => 'Akar: aku tumbuh di daerah yang jauh dari informasi kuliah. Sekarang: aku pengajar yang membuat sains terasa dekat. Arah: aku ingin membuka jalan kuliah bagi anak di daerahku.',
                    'prompts' => [],
                    'prereq' => ['answers' => ['ikigai.titik_temu', 'swot.s']],
                    'sources' => ['answers', 'jagoan'],
                ],
            ],
        ],
        'l3a' => [
            'number' => '3A',
            'title' => 'Arah',
            'subtitle' => 'Wajib',
            'description' => 'Masa depan yang personal dan peduli pada sekitarmu.',
            'questions' => [
                'arah.keresahan' => [
                    'group' => 'Arah',
                    'mode' => 'M1',
                    'title' => 'Hal apa yang paling bikin kamu resah?',
                    'help' => 'Kejadian nyata yang kamu lihat sendiri.',
                    'placeholder' => 'Aku resah karena',
                    'example' => 'Teman-teman SMA-ku berhenti sekolah karena tidak tahu ada beasiswa untuk mereka.',
                    'prompts' => ['Kapan terakhir kamu kesal melihat temanmu menyerah?'],
                ],
                'arah.alasan' => [
                    'group' => 'Arah',
                    'mode' => 'M1',
                    'title' => 'Kenapa ini penting buatmu?',
                    'help' => 'Hubungan masalah ini dengan hidupmu.',
                    'placeholder' => 'Ini penting karena',
                    'example' => 'Aku sendiri bisa kuliah karena beasiswa. Kalau tidak tahu jalannya, aku juga mungkin berhenti.',
                    'prompts' => [],
                ],
                'arah.masa_depan' => [
                    'group' => 'Arah',
                    'mode' => 'M3',
                    'title' => '10 tahun lagi, kamu ingin jadi siapa dan berkontribusi apa?',
                    'help' => 'Personal dan peduli. Boleh besar, asal jujur.',
                    'placeholder' => 'Aku ingin',
                    'example' => 'Aku ingin memimpin sekolah yang membuat setiap lulusannya tahu jalan kuliahnya.',
                    'prompts' => [],
                    'prereq' => ['answers' => ['arah.keresahan', 'ikigai.titik_temu']],
                    'sources' => ['answers'],
                ],
                'arah.langkah' => [
                    'group' => 'Arah',
                    'mode' => 'M1',
                    'title' => 'Langkah kecil apa yang bisa kamu mulai tahun ini?',
                    'help' => 'Satu langkah nyata, sekecil apa pun.',
                    'placeholder' => 'Tahun ini aku',
                    'example' => 'Membuka kelas info kuliah sebulan sekali di SMA asalku.',
                    'prompts' => [],
                ],
                'arah.kalimat' => [
                    'group' => 'Arah',
                    'mode' => 'M3',
                    'title' => 'Kalimat arahmu',
                    'help' => 'Satu kalimat yang akan kamu pakai di esai dan wawancara.',
                    'placeholder' => 'Aku',
                    'example' => 'Aku ingin memastikan anak di daerahku tidak berhenti di SMA karena tidak tahu jalannya.',
                    'prompts' => [],
                    'prereq' => ['answers' => ['arah.masa_depan']],
                    'sources' => ['answers'],
                ],
            ],
        ],
        'l3b' => [
            'number' => '3B',
            'title' => 'Rencana kontribusi',
            'subtitle' => 'Opsional',
            'description' => 'Disarankan untuk beasiswa yang meminta rencana kontribusi.',
            'questions' => [
                'kontribusi.masalah' => [
                    'group' => 'Masalah',
                    'mode' => 'M2',
                    'min_chars' => 40,
                    'title' => 'Masalah apa yang mau kamu selesaikan?',
                    'help' => 'Spesifik: siapa dan di mana.',
                    'placeholder' => 'Masalahnya',
                    'example' => 'Siswa SMA di kabupatenku banyak yang tidak melanjutkan kuliah karena tidak mendapat info beasiswa.',
                    'prompts' => [],
                ],
                'kontribusi.ukuran' => [
                    'group' => 'Masalah',
                    'mode' => 'M4',
                    'no_numbers' => true,
                    'title' => 'Seberapa besar masalahnya?',
                    'help' => 'Data primer (survei atau wawancaramu) atau sekunder (BPS, jurnal). AI hanya menyarankan sumber. Angkanya dari kamu.',
                    'placeholder' => 'Angka dan sumbernya',
                    'example' => '[angka] lulusan SMA di kabupatenku melanjutkan kuliah, menurut [sumber], [tahun]',
                    'prompts' => [],
                    'sources' => ['answers'],
                ],
                'kontribusi.akar' => [
                    'group' => 'Masalah',
                    'mode' => 'M3',
                    'title' => 'Kenapa masalah ini terjadi?',
                    'help' => 'Akar masalah, bukan gejala. Tanya "kenapa" beberapa kali.',
                    'placeholder' => 'Karena',
                    'example' => 'Sekolah tidak punya pembimbing beasiswa dan alumni yang berhasil jarang kembali berbagi.',
                    'prompts' => [],
                    'prereq' => ['answers' => ['kontribusi.masalah']],
                    'sources' => ['answers'],
                ],
                'kontribusi.solusi_ada' => [
                    'group' => 'Solusi',
                    'mode' => 'M4',
                    'title' => 'Solusi apa yang sudah ada?',
                    'help' => 'Program pemerintah, komunitas, atau aplikasi.',
                    'placeholder' => 'Yang sudah ada',
                    'example' => 'Pameran beasiswa di kota besar dan akun info beasiswa di media sosial.',
                    'prompts' => [],
                    'sources' => ['answers'],
                ],
                'kontribusi.solusi' => [
                    'group' => 'Solusi',
                    'mode' => 'M3',
                    'title' => 'Apa solusimu untuk celahnya?',
                    'help' => 'Bagian yang belum dijawab solusi yang sudah ada.',
                    'placeholder' => 'Solusiku',
                    'example' => 'Kelas keliling info beasiswa yang dibawakan alumni dari sekolah itu sendiri.',
                    'prompts' => [],
                    'prereq' => ['answers' => ['kontribusi.akar']],
                    'sources' => ['answers'],
                ],
                'kontribusi.smart' => [
                    'group' => 'Solusi',
                    'mode' => 'M4',
                    'rows' => 6,
                    'no_numbers' => true,
                    'title' => 'Rencanakan dengan SMART',
                    'help' => 'Spesifik, terukur, bisa dicapai, relevan, dan ada waktunya. Bagian [jumlah] kamu isi sendiri.',
                    'placeholder' => 'S: ... M: ... A: ... R: ... T: ...',
                    'example' => 'S: kelas info beasiswa. M: [jumlah] siswa dari 3 SMA. A: bersama 5 teman fasilitator. R: menjawab keresahanku soal akses informasi. T: semester pertama setelah diterima.',
                    'prompts' => [],
                    'sources' => ['answers'],
                ],
            ],
        ],
        // Langkah 5 (revisi Aqilah 2026-12-04): interview practice on top of the mentee's own story.
        'l5' => [
            'number' => '5',
            'title' => 'Wawancara',
            'subtitle' => 'Latihan jawab',
            'description' => 'Latih jawaban pertanyaan wawancara yang paling sering keluar, pakai ceritamu sendiri.',
            'questions' => [
                'wawancara.perkenalan' => [
                    'group' => 'Wawancara',
                    'mode' => 'M3',
                    'rows' => 5,
                    'title' => 'Coba kenalin dirimu dalam satu menit',
                    'help' => 'Pertanyaan pembuka yang hampir selalu keluar. Ambil dari benang merah ceritamu.',
                    'placeholder' => 'Halo, aku',
                    'example' => 'Aku tumbuh di daerah yang jauh dari info kuliah. Sekarang aku pengajar sains di komunitas belajar, dan aku ingin membuka jalan kuliah bagi anak di daerahku.',
                    'prompts' => ['Dari mana kamu tumbuh?', 'Apa yang lagi kamu kerjakan sekarang?'],
                    'prereq' => ['answers' => ['benang_merah']],
                    'sources' => ['answers', 'jagoan'],
                ],
                'wawancara.alasan' => [
                    'group' => 'Wawancara',
                    'mode' => 'M3',
                    'title' => 'Kenapa kamu pilih beasiswa dan jurusan ini?',
                    'help' => 'Hubungkan arahmu dengan yang ditawarkan beasiswanya.',
                    'placeholder' => 'Aku pilih ini karena',
                    'example' => 'Jurusan ini mengajarkan perencanaan pendidikan, persis yang aku butuhkan untuk membangun kelas info kuliah di daerahku.',
                    'prompts' => ['Apa yang cuma kamu dapat di sini?'],
                    'prereq' => ['answers' => ['arah.kalimat']],
                    'sources' => ['answers', 'scholarships'],
                ],
                'wawancara.kontribusi' => [
                    'group' => 'Wawancara',
                    'mode' => 'M3',
                    'title' => 'Apa yang bakal kamu lakukan setelah lulus?',
                    'help' => 'Pewawancara mau dengar rencana nyata, bukan janji besar.',
                    'placeholder' => 'Setelah lulus aku',
                    'example' => 'Aku pulang dan membuka kelas info beasiswa di tiga SMA, bareng alumni dari sekolah itu sendiri.',
                    'prompts' => [],
                    'prereq' => ['answers' => ['arah.masa_depan']],
                    'sources' => ['answers'],
                ],
                'wawancara.tantangan' => [
                    'group' => 'Wawancara',
                    'mode' => 'M3',
                    'title' => 'Ceritakan saat kamu hampir menyerah',
                    'help' => 'Pilih satu jagoanmu. Ceritakan masalahnya, apa yang kamu lakukan, dan pelajarannya.',
                    'placeholder' => 'Waktu itu',
                    'example' => 'Waktu acara kami kekurangan dana dua minggu sebelum hari H, aku mengajak tim menawarkan kerja sama ke warung sekitar. Acaranya jalan, dan aku belajar minta bantuan lebih awal.',
                    'prompts' => ['Apa yang paling bikin kamu deg-degan?', 'Apa yang kamu ulang kalau terjadi lagi?'],
                    'prereq' => ['jagoan' => 3],
                    'sources' => ['jagoan'],
                ],
                'wawancara.kelemahan' => [
                    'group' => 'Wawancara',
                    'mode' => 'M1',
                    'title' => 'Apa kelemahanmu, dan gimana kamu memperbaikinya?',
                    'help' => 'Jujur aja, lalu tunjukkan langkah yang sudah kamu ambil.',
                    'placeholder' => 'Aku masih',
                    'example' => 'Aku sering ambil terlalu banyak tugas. Sekarang aku menulis daftar prioritas tiap Senin dan berani bilang belum bisa.',
                    'prompts' => [],
                ],
            ],
        ],
    ],

    /*
    | The Daftar path (revisi 2026-12-04 malam, Langkah v2 2026-12-07). Each scholarship's path is its own stages:
    | "syarat" (Cek Kecocokanmu), "berkas", what is sent with the application (esai, tes), "export" and "kirim",
    | then what happens after submitting (wawancara, lainnya) and "hasil", each phase in the scholarship's real order
    | (scholarship_steps.position + after_submit, scholarships.requires_* as fallback). "cerita", "nyambung" and "mimpi"
    | are the story material, a helper inside the essay and interview sheets that never gates the path. Revisi 2026-12-05: every text is short and casual; "example"
    | is a filled, good result the mentee can copy the shape of (shown instead of long explanations), "why",
    | "inside" and "result" stay folded until tapped. Admin Product can override every text in place
    | (ui:langkah.{key}.{field}).
    */
    'path' => [
        'cerita' => [
            'title' => 'Ceritain Pengalaman Kamu',
            'subtitle' => 'Kumpulin 5 cerita, pilih 3 jagoan',
            'why' => 'Juri kenal kamu dari cerita, bukan dari IPK. Kumpulin sekarang, nanti esai dan wawancara tinggal comot.',
            'inside' => '5 pengalaman pakai pola STAR+L, sekitar 5 menit per cerita.',
            'result' => 'Bank cerita yang bisa dipakai di semua beasiswamu.',
            'example' => 'Ketua panitia donor darah kampus. Pendonor cuma 40 orang tiap tahun, jadi aku bikin jadwal jemput bola ke 6 fakultas. Hasilnya 132 pendonor. Pelajarannya: orang mau bantu kalau caranya dibikin gampang.',
            'icon' => 'map',
        ],
        'nyambung' => [
            'title' => 'Jadikan Cerita yang Nyambung',
            'subtitle' => 'Cari benang merahmu',
            'why' => 'Cerita yang banyak tapi tercecer bikin juri bingung kamu siapa. Di sini kamu ikat jadi satu.',
            'inside' => '9 pertanyaan singkat soal suka, jago, kekuatan, dan tantanganmu.',
            'result' => 'Satu kalimat benang merah.',
            'example' => 'Dari kecil aku lihat puskesmas di desaku sepi karena warga takut biaya. Sekarang aku kuliah keperawatan dan aktif di penyuluhan. Ke depan aku mau bikin layanan cek kesehatan keliling yang murah.',
            'icon' => 'light-bulb',
        ],
        'mimpi' => [
            'title' => 'Kamu, Mau Jadi Apa?',
            'subtitle' => 'Arah 10 tahun dan kontribusimu',
            'why' => 'Pemberi beasiswa itu investasi. Mereka pengin tahu uangnya jadi apa.',
            'inside' => '5 pertanyaan soal arahmu. S2/S3 ditambah rencana kontribusi.',
            'result' => 'Rencana yang punya nama, angka, dan waktu.',
            'example' => 'Tahun 2030 aku mau jalanin program literasi keuangan untuk 500 UMKM di Lampung, mulai dari 20 UMKM binaan kampusku tahun depan.',
            'icon' => 'flag',
        ],
        'berkas' => [
            'title' => 'Seleksi Berkas',
            'subtitle' => 'Centang berkas yang diminta',
            'why' => 'Banyak yang gugur bukan karena kurang hebat, tapi berkasnya kurang atau telat.',
            'inside' => 'Info beasiswa, video materi, dan checklist berkas.',
            'result' => 'Semua berkas siap sebelum tenggat.',
            'example' => 'KTP sudah, transkrip legalisir sudah, surat rekomendasi dosen minta minggu ini, sertifikat TOEFL nunggu hasil tanggal 12.',
            'icon' => 'document-text',
        ],
        'esai' => [
            'title' => 'Esai / Motlet',
            'subtitle' => 'Blok demi blok, pakai ceritamu',
            'why' => 'Esai itu tempat juri dengar suaramu sebelum ketemu kamu.',
            'inside' => '6 blok: hook, perkenalan, masalah, bukti, kontribusi, penutup.',
            'result' => 'Draf esai utuh dengan kata-katamu sendiri.',
            'example' => 'Hook: "Tiap musim hujan, jalan ke sekolahku berubah jadi sungai cokelat setinggi lutut. Di situ aku belajar kalau infrastruktur kecil bisa menentukan masa depan satu desa."',
            'icon' => 'pencil',
        ],
        'tes' => [
            'title' => 'Tes Bahasa',
            'subtitle' => 'Skor IELTS, TOEFL, atau tes yang diminta',
            'why' => 'Hasil tes butuh waktu keluar. Telat tes, berkas lain jadi sia-sia.',
            'inside' => 'Rencana latihan sekitar 9 minggu dan tempat catat skormu.',
            'result' => 'Skor tercatat dan siap dilampirkan.',
            'example' => 'Target IELTS 6.5. Minggu 1-3 listening dan reading, minggu 4-6 writing task 2, minggu 7-9 simulasi penuh. Tes tanggal 20 Januari.',
            'icon' => 'language',
        ],
        // Keputusan Farhan 2026-12-09: step names are the common selection-stage words (Seleksi Berkas, Esai / Motlet,
        // Tes Bahasa, Wawancara, Kirim Pendaftaran, Pengumuman), short and known by every applicant.
        // Keputusan Farhan 2026-12-08 malam: "seleksi" is shown while the selection stages of the scholarship are
        // still unknown.
        'seleksi' => [
            'title' => 'Cek Tahap Seleksi',
            'subtitle' => 'Tahapnya belum ketemu',
            'why' => 'Tahu tahapnya dari awal bikin kamu siap: esai, tes, atau wawancara.',
            'inside' => 'Tahapan seleksi beasiswa ini dari booklet atau situs resminya.',
            'result' => 'Kamu tahu urutan seleksinya.',
            'example' => 'Seleksi berkas, lalu tes online, lalu wawancara.',
            'icon' => 'queue-list',
        ],
        // Langkah v2 (2026-12-07): the scholarship's other written stages (selection tests, LGD, psikotes, ...), shown
        // only when scholarship_steps has them; its sheet lists them in order with their timing.
        'lainnya' => [
            'title' => 'Tes & Tahap Lain',
            'subtitle' => 'Tes seleksi, psikotes, atau diskusi kelompok',
            'why' => 'Tiap beasiswa punya tahap sendiri, misalnya diskusi kelompok atau psikotes. Tahu dari awal bikin kamu nggak kaget.',
            'inside' => 'Daftar tahap khusus beasiswa ini lengkap dengan perkiraan waktunya.',
            'result' => 'Kamu tahu urutan tahapnya dan kapan harus siap.',
            'example' => 'Diskusi kelompok (LGD) sekitar 2 minggu setelah lolos berkas. Latihan: ringkas pendapatmu dalam 1 menit, dengarkan dulu, lalu tanggapi.',
            'icon' => 'user-group',
        ],
        'wawancara' => [
            'title' => 'Wawancara',
            'subtitle' => 'Latihan pertanyaan yang paling sering keluar',
            'why' => 'Wawancara ngecek kamu sama nggak dengan berkasmu. Latihan bikin kamu nggak gampang gugup.',
            'inside' => '5 pertanyaan yang hampir selalu keluar.',
            'result' => 'Jawaban siap pakai yang nyambung dengan esaimu.',
            'example' => '"Kenapa kami harus pilih kamu?" Karena aku sudah mulai: 2 tahun ngajar baca 30 anak di desaku. Beasiswa ini bikin programnya bisa jalan di 5 desa lagi.',
            'icon' => 'chat-bubble-left-right',
        ],
        // Keputusan Farhan 2026-12-08: "Kirim" is only the moment the mentee submits on the official site; what
        // happens after it (wawancara, LGD, ...) comes next on the path, and "hasil" records every stage at the end.
        'kirim' => [
            'title' => 'Kirim Pendaftaran',
            'subtitle' => 'Kamu yang kirim di situs resminya',
            'why' => 'Skular nggak pernah daftar atas namamu. Kamu kirim sendiri sebelum tenggat, lalu tandai di sini biar tahap berikutnya kepantau.',
            'inside' => 'Ambil paket, buka situs resmi, lalu tandai sudah kirim.',
            'result' => 'Pendaftaranmu masuk sebelum tenggat.',
            'example' => 'Dikirim 3 Maret jam 20.15, nomor pendaftaran disimpan.',
            'icon' => 'paper-airplane',
        ],
        'hasil' => [
            'title' => 'Pengumuman',
            'subtitle' => 'Catat lolos atau belum tiap tahap',
            'why' => 'Tiap pengumuman dicatat biar kamu tahu tahap berikutnya, dan pengalamanmu bantu mentee lain.',
            'inside' => 'Daftar tahap seleksi beasiswa ini, tinggal tap Lolos atau Nggak lolos.',
            'result' => 'Riwayat seleksi yang rapi, plus twibbon kalau lolos.',
            'example' => 'Lolos administrasi 20 Maret. Wawancara 2 April. Pengumuman akhir 30 April.',
            'icon' => 'trophy',
        ],
        'syarat' => [
            'title' => 'Cek Syarat',
            'subtitle' => 'Syarat dan benefitnya pas buatmu?',
            'why' => 'Sebelum capek nyiapin, pastikan kamu masuk kriterianya (jenjang, IPK, usia, tes) dan benefitnya memang kamu butuhkan.',
            'inside' => 'Syarat beasiswa dicocokkan dengan Profil Diri-mu, plus ringkasan benefitnya.',
            'result' => 'Kamu tahu cocok atau belum, dan apa yang masih kurang.',
            'example' => 'S1 aktif semester 3-7, IPK minimal 3,00, usia maksimal 23 tahun, wajib esai dan wawancara.',
            'icon' => 'clipboard-document-check',
        ],
        'export' => [
            'title' => 'Paket Daftar',
            'subtitle' => 'Semua hasilmu dalam satu halaman',
            'why' => 'Formulir pendaftarannya minta esai, data, dan berkas. Di sini semuanya udah rapi, tinggal salin atau unduh.',
            'inside' => 'Esai, checklist berkas, skor tes, dan cerita jagoanmu, siap disalin atau disimpan PDF.',
            'result' => 'Paket siap tempel ke formulir pendaftarannya.',
            'example' => 'Esai 612 kata disalin, 7 dari 8 berkas siap, skor IELTS 6.5 dicatat, PDF paket tersimpan.',
            'icon' => 'arrow-down-tray',
        ],
        'pilih' => [
            'title' => 'Pilih Beasiswa',
            'subtitle' => 'Simpan beberapa beasiswa sekaligus',
            'why' => 'Tiap beasiswa minta langkah beda. Begitu kamu pilih, jalannya langsung menyesuaikan.',
            'inside' => 'Rekomendasi sesuai profilmu dan semua beasiswa yang masih buka.',
            'result' => 'Jalan persiapan khusus untuk tiap beasiswa.',
            'example' => 'Pilihanku: 1 beasiswa S1 dalam negeri pendanaan penuh, 2 beasiswa daerah, dan 1 beasiswa swasta tanpa tes bahasa.',
            'icon' => 'academic-cap',
        ],
    ],

    'berkas' => [
        ['id' => 'data_diri', 'label' => 'KTP dan data diri', 'type' => 'otomatis', 'source' => 'Profiling'],
        ['id' => 'prestasi', 'label' => 'Bukti prestasi', 'type' => 'otomatis', 'source' => 'Bukti di jagoanmu'],
        ['id' => 'esai', 'label' => 'Esai', 'type' => 'khusus', 'source' => 'Profil Diri', 'step' => 'esai'],
        ['id' => 'tes', 'label' => 'Sertifikat tes bahasa', 'type' => 'khusus', 'source' => 'Rencana tes', 'step' => 'tes'],
    ],

    'berkas_groups' => [
        'otomatis' => ['title' => 'Siap otomatis', 'note' => 'Diambil dari data yang sudah kamu isi'],
        'unggah' => ['title' => 'Berkas administrasi', 'note' => 'Sekali setor di Setoran Berkas, dipakai di semua jalur'],
        'khusus' => ['title' => 'Berkas khusus', 'note' => 'Disiapkan lewat langkah tersendiri'],
    ],

    // Paket Daftar .zip (keputusan Farhan 2026-12-08 malam): the files the mentee uploaded, at most this many MB.
    'package' => [
        'max_mb' => 100,
    ],

    'essay' => [
        'target' => 1750,
        'min' => 1500,
        'max' => 2000,
        'insight' => 'Dari esai awardee: rencana kontribusinya punya nama, angka, dan waktu, dan setiap prestasi dikaitkan ke tema. Referensi, bukan rumus.',
        'blocks' => [
            'hook' => [
                'title' => 'Hook',
                'share' => [5, 8],
                'sources' => ['Pilihanmu sendiri'],
                'source_keys' => [],
                'tip' => 'Kutipan, kejadian, atau pertanyaan yang membuat pembaca ingin lanjut.',
                'color' => 'tangerine',
            ],
            'perkenalan' => [
                'title' => 'Perkenalan',
                'share' => [10, 15],
                'sources' => ['Arah · keresahan', 'Arah · alasan'],
                'source_keys' => ['arah.keresahan', 'arah.alasan'],
                'tip' => 'Siapa kamu dan kenapa kamu peduli pada masalah ini.',
                'color' => 'coral',
            ],
            'masalah' => [
                'title' => 'Masalah',
                'share' => [20, 25],
                'sources' => ['Kontribusi · ukuran masalah', 'Kontribusi · akar masalah'],
                'source_keys' => ['kontribusi.ukuran', 'kontribusi.akar', 'kontribusi.masalah'],
                'tip' => 'Kalau kamu memakai data di sini, pakai lagi di bagian kontribusi atau penutup.',
                'color' => 'honey',
            ],
            'bukti' => [
                'title' => 'Bukti kapasitas',
                'share' => [20, 25],
                'sources' => ['Jagoan · STAR+L'],
                'source_keys' => ['jagoan'],
                'tip' => 'Tutup setiap cerita jagoan dengan satu kalimat: apa hubungannya dengan tema?',
                'color' => 'leaf',
            ],
            'kontribusi' => [
                'title' => 'Kontribusi',
                'share' => [25, 30],
                'sources' => ['Kontribusi · solusi', 'Kontribusi · SMART'],
                'source_keys' => ['kontribusi.solusi', 'kontribusi.smart'],
                'tip' => 'Cek tiap kalimat rencana: berapa, kapan, apa namanya?',
                'color' => 'sky',
            ],
            'penutup' => [
                'title' => 'Penutup',
                'share' => [5, 10],
                'sources' => ['Arah · kalimat arah', 'Benang merah'],
                'source_keys' => ['arah.kalimat', 'benang_merah'],
                'tip' => 'Sambungkan penutup ke cerita atau kutipan di pembukamu.',
                'color' => 'navy',
            ],
        ],

        // Real excerpts from essays that passed Beasiswa Unggulan 2023-2025 (from the team's RnD corpus, names
        // removed, shortened with "..."), one or two per block, with why each one works (revisi 2026-12-05).
        'real_examples' => [
            'hook' => [
                ['from' => 'Esai lolos 2025, S1 Keperawatan', 'text' => '"Anak-anak kita tidak hanya lahir di zaman digital. Mereka sedang dibesarkan oleh algoritma." (Sherry Turkle). Tahun 2025 menjadi saksi bagaimana dunia bergerak semakin cepat, sementara manusia justru makin kesulitan untuk berhenti sejenak dan merenung.', 'why' => 'Kutipannya jelas sumbernya, lalu langsung masuk ke isu yang ia angkat.'],
                ['from' => 'Esai lolos 2024, S1 Akuntansi', 'text' => 'Investasi kian naik daun di kalangan milenial dan Gen Z ... Namun, saya menyadari bahwa tantangan yang dihadapi investor muda masa kini salah satunya adalah sifat kepribadian mereka sendiri yang terkadang membuat keputusan investasi menjadi tidak optimal dan impulsif.', 'why' => 'Kata "saya" dan isu spesifiknya sudah muncul di paragraf pertama.'],
            ],
            'perkenalan' => [
                ['from' => 'Esai lolos 2025, S1 Keperawatan', 'text' => 'Saya memiliki pengalaman dalam merawat keluarga, yakni ayah saya yang merupakan pasien gagal ginjal kronis. Saya menyaksikan langsung bagaimana proses medis yang canggih tidak selalu cukup untuk menguatkan seseorang secara batin.', 'why' => 'Akar personalnya nyata, jadi pembaca paham kenapa ia peduli.'],
            ],
            'masalah' => [
                ['from' => 'Esai lolos 2025, S1 Keperawatan', 'text' => 'Sebuah studi dari American Psychological Association (2021) menemukan bahwa tingkat empati mahasiswa keperawatan menurun hingga 30% setelah tahun kedua pendidikan klinis, terutama karena dominasi teknologi dalam praktik.', 'why' => 'Satu data bersumber jelas, lalu dipanggil lagi di tengah esai sebagai penguat solusinya.'],
            ],
            'bukti' => [
                ['from' => 'Esai lolos 2025, S1 Bisnis Digital', 'text' => 'Dalam uji validitas, saya melakukan survei langsung kepada beberapa UMKM ... Penyebab permasalahan mereka: tidak adanya sistem keuangan yang mudah dipahami ... Melihat celah itu, kami menawarkan aplikasi keuangan interaktif ... Hasilnya, 8 dari 10 UMKM merasa aplikasi ini membantu usaha mereka.', 'why' => 'Polanya STAR+L lengkap dan hasilnya terukur, bukan sekadar daftar juara.'],
                ['from' => 'Esai lolos 2023, S2 Pendidikan Kimia', 'text' => 'Saat kuliah S1, saya mendapatkan amanah untuk menjadi ketua KKN dan ketua Departemen Pemberdayaan Perempuan ... Dari amanah tersebut saya belajar bagaimana caranya memimpin, bekerja sama dalam tim, dan mengajak teman-teman perempuan untuk peduli pada keilmuan dan kesehatannya.', 'why' => 'Peran dan pelajarannya disebut jelas, lalu diikat ke tema kebermanfaatan.'],
            ],
            'kontribusi' => [
                ['from' => 'Esai lolos 2025, S1 Bisnis Digital', 'text' => 'Hingga pertengahan 2025 ini, KOLlab sedang memasuki tahap pre-launch ... Dalam tahun pertama, target kami: membina 100 anggota aktif, melibatkan 10 brand UMKM lokal, dan menciptakan minimal 50 portofolio digital bagi para anggota.', 'why' => 'Tiap rencana menjawab berapa, kapan, dan apa namanya, plus bukti sudah berjalan.'],
                ['from' => 'Esai lolos 2023, S2 Pendidikan Kimia', 'text' => 'Peningkatan literasi kimia bisa dilakukan dengan banyak cara, di antaranya: menjadi guru atau dosen kimia yang kreatif dan suportif; meningkatkan kualitas pembelajaran lewat penelitian dan forum guru; berbagi informasi sains lewat media sosial ...', 'why' => 'Rencananya dirinci satu per satu dan sesuai latar belakang studinya.'],
            ],
            'penutup' => [
                ['from' => 'Esai lolos 2025, S1 Bisnis Digital', 'text' => 'Di sinilah Beasiswa Unggulan hadir sebagai jembatan antara potensi dan realisasi kontribusi saya ... Dari keterbatasan keluarga, saya belajar tentang daya juang; dari organisasi, tanggung jawab kolektif; dan dari dunia digital, bahwa perubahan bisa dimulai dari ruang sekecil komunitas.', 'why' => 'Beasiswa diposisikan sebagai pemercepat, dan penutupnya merangkum perjalanan di awal.'],
            ],
        ],

        // What the essays that did not pass had in common (same RnD corpus, paraphrased, no names).
        'pitfalls' => [
            'Membuka dengan tumpukan statistik umum, dan kata "saya" baru muncul di paragraf kelima.',
            'Rencana kontribusi tanpa angka, waktu, atau nama program, misalnya "membentuk komunitas" saja.',
            'Lima paragraf berturut-turut berisi daftar lomba tanpa kalimat yang mengikatnya ke tema.',
            'Data di pembuka tidak pernah dipakai lagi, jadi hanya menghabiskan kuota kata.',
        ],

        // "Isi dengan AI": the checklist the mentee ticks while rewriting the AI draft in their own words.
        'paraphrase_checklist' => [
            'Ganti kalimat pembuka dengan kejadian versimu sendiri.',
            'Isi semua [penanda] dengan data dan angka milikmu.',
            'Cek tiap kalimat rencana: berapa, kapan, apa namanya?',
            'Pastikan data di pembuka muncul lagi di kontribusi atau penutup.',
            'Tambah satu detail yang cuma kamu yang tahu di tiap cerita jagoan.',
            'Baca keras-keras, lalu ganti kata yang bukan gayamu.',
        ],
    ],

    'test_plan' => [
        ['week' => 'Minggu 1-2', 'task' => 'Tes diagnostik dan kenali tipe soal'],
        ['week' => 'Minggu 3-6', 'task' => 'Latihan listening dan structure, 45 menit per hari'],
        ['week' => 'Minggu 7-8', 'task' => 'Dua kali simulasi penuh'],
        ['week' => 'Minggu 9', 'task' => 'Tes resmi, sisakan 4 minggu sampai hasil keluar'],
    ],

    // Selection stages shown on the ticket when a scholarship has none set.
    'default_stages' => ['Administrasi', 'Wawancara', 'Pengumuman'],

    // P1 2026-12-08 (objektif 3): Daftar step measurement (StepAnalyticsService, steps:snapshot 23:50 WIB).
    'analytics' => [
        // A step that stays "Langkah hari ini" this many days counts as stuck.
        'stuck_days' => 7,
        // The same event of the same step is recorded at most once per this many minutes.
        'dedupe_minutes' => 30,
        // Steps on fewer paths than this are left out of "langkah terburuk" (too little data).
        'min_on_path' => 3,
    ],

    // Revisi 2026-12-10 (Farhan: "video pembelajaran placeholder di hampir setiap langkah, biar lebih serius"): a step
    // without an active video (Filament "Video langkah & Kelas") shows one "segera tayang" class frame with this title.
    // Empty title = no frame for that step. Changed in Pengaturan Situs > Daftar > Video langkah.
    'videos' => [
        'placeholders_enabled' => true,
        'placeholders' => [
            'cerita' => 'Kelas cerita: ubah pengalaman jadi bukti dengan STAR+L',
            'nyambung' => 'Kelas benang merah: satu cerita yang nyambung',
            'mimpi' => 'Kelas arah: menjawab "Kamu, mau jadi apa?"',
            'syarat' => 'Cara membaca syarat beasiswa dalam 5 menit',
            'berkas' => 'Kelas berkas: rapi, lengkap, sesuai format',
            'esai' => 'Kelas esai: dari cerita jadi esai yang kuat',
            'tes' => 'Kelas tes bahasa: strategi skor aman',
            'lainnya' => 'Kelas tes seleksi: TPA, psikotes, dan LGD',
            'wawancara' => 'Kelas wawancara: jawab tenang dan meyakinkan',
            'export' => 'Cara cek Paket Daftar sebelum dikirim',
            'kirim' => 'Kelas kirim: cek ulang sebelum klik submit',
            'hasil' => 'Setelah pengumuman: lolos atau belum, lalu apa?',
        ],
    ],

];
