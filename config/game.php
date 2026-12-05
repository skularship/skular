<?php

/*
|--------------------------------------------------------------------------
| Game "Benar atau Mitos?" (menu Game, App\Livewire\Game\Index)
|--------------------------------------------------------------------------
|
| A short, original learning game: one statement about scholarship prep at a
| time, the mentee taps Benar or Mitos before the timer runs out and sees the
| reason at once. Three hearts, combo streaks, a level every five answers; the
| best score is kept in the browser only (nothing is stored on the server).
| Statements must stay general and true for most scholarships; always remind
| the mentee to check the official source for specifics.
|
*/

return [

    'seconds_per_question' => 12,

    'hearts' => 3,

    'round_size' => 15,

    // The game switches from the built-in list below to the admin's statements (Filament, Materi & Latihan > Soal Game)
    // once at least this many are active.
    'min_statements' => 10,

    // "Kuis Beasiswa" mode (GameService::scholarshipStatements()): statements built from the scholarship data.
    // The mode only shows once at least min_statements can be built.
    'scholarship_quiz' => [
        'max_scholarships' => 40,
        'per_scholarship' => 3,
        'min_statements' => 6,
    ],

    'statements' => [
        ['text' => 'Skor IELTS umumnya dianggap berlaku dua tahun sejak tanggal tes.', 'answer' => true, 'why' => 'Kebanyakan kampus dan beasiswa memakai batas dua tahun. Cek lagi syarat tiap beasiswa ya.'],
        ['text' => 'IPK tinggi pasti bikin kamu lolos beasiswa.', 'answer' => false, 'why' => 'IPK biasanya cuma syarat minimal. Esai, wawancara, dan rekam jejakmu yang membedakan.'],
        ['text' => 'Esai beasiswa sebaiknya penuh kata-kata indah biar terlihat pintar.', 'answer' => false, 'why' => 'Reviewer lebih suka cerita konkret: apa yang kamu lakukan, hasilnya, dan pelajarannya.'],
        ['text' => 'Pola STAR (Situation, Task, Action, Result) bisa dipakai buat jawab pertanyaan wawancara.', 'answer' => true, 'why' => 'STAR bikin jawabanmu runtut dan ada buktinya. Tambah L (Learning) biar makin kuat.'],
        ['text' => 'Satu esai bisa dikirim apa adanya ke semua beasiswa.', 'answer' => false, 'why' => 'Bahan ceritamu boleh sama, tapi tiap beasiswa punya nilai dan pertanyaan sendiri. Sesuaikan sudutnya.'],
        ['text' => 'Ada beasiswa yang menerima pendaftar tanpa LoA (surat penerimaan kampus) dulu.', 'answer' => true, 'why' => 'Beberapa beasiswa membolehkan LoA menyusul. Tapi ada juga yang wajib LoA unconditional sejak awal.'],
        ['text' => 'Daftar di hari terakhir itu aman, yang penting masih sebelum tenggat.', 'answer' => false, 'why' => 'Situs sering lambat di hari terakhir dan berkas bisa ada yang kurang. Targetkan submit beberapa hari lebih awal.'],
        ['text' => 'Surat rekomendasi paling kuat datang dari orang yang benar-benar kenal kerjamu.', 'answer' => true, 'why' => 'Jabatan tinggi tanpa contoh nyata kalah sama dosen atau atasan yang bisa cerita detail kontribusimu.'],
        ['text' => 'Pengalaman organisasi kecil nggak ada gunanya buat esai.', 'answer' => false, 'why' => 'Yang dilihat dampak dan pelajaranmu, bukan besar kecilnya organisasi.'],
        ['text' => 'Kamu boleh daftar beberapa beasiswa sekaligus selama periodenya berbeda atau aturannya membolehkan.', 'answer' => true, 'why' => 'Banyak pejuang beasiswa mengejar 3 sampai 5 target. Baca aturan tiap beasiswa soal pendaftaran ganda.'],
        ['text' => 'Wawancara beasiswa cuma menguji bahasa Inggrismu.', 'answer' => false, 'why' => 'Pewawancara juga menilai motivasi, rencana kontribusi, dan kecocokanmu dengan nilai beasiswa.'],
        ['text' => 'Rencana kontribusi setelah lulus sering ditanyakan di esai dan wawancara.', 'answer' => true, 'why' => 'Beasiswa ingin tahu dampak yang akan kamu bawa pulang. Siapkan contoh yang spesifik.'],
        ['text' => 'Semakin panjang esai, semakin besar peluang lolos.', 'answer' => false, 'why' => 'Ikuti batas kata. Esai padat yang tepat sasaran lebih enak dibaca reviewer.'],
        ['text' => 'Menyebut kegagalan di esai itu boleh, asal ada pelajaran dan perubahannya.', 'answer' => true, 'why' => 'Cerita gagal yang jujur menunjukkan kamu bisa belajar dan bangkit.'],
        ['text' => 'TOEFL ITP diterima semua beasiswa luar negeri.', 'answer' => false, 'why' => 'Banyak beasiswa luar negeri meminta IELTS atau TOEFL iBT. ITP lebih sering dipakai untuk seleksi dalam negeri.'],
        ['text' => 'Pendanaan penuh biasanya mencakup biaya kuliah dan biaya hidup.', 'answer' => true, 'why' => 'Rinciannya beda-beda, jadi cek komponen yang ditanggung di situs resmi beasiswanya.'],
        ['text' => 'Kalau gagal sekali, kamu nggak boleh daftar beasiswa yang sama lagi.', 'answer' => false, 'why' => 'Banyak beasiswa membolehkan daftar ulang di periode berikutnya. Banyak awardee lolos di percobaan kedua.'],
        ['text' => 'Menyalin esai orang lain lalu ganti nama itu berisiko besar.', 'answer' => true, 'why' => 'Esai yang mirip mudah terdeteksi dan ceritanya nggak akan nyambung saat wawancara.'],
        ['text' => 'CV beasiswa sebaiknya memuat semua kegiatan sejak SD.', 'answer' => false, 'why' => 'Pilih yang relevan dan terbaru. CV ringkas lebih mudah dipindai reviewer.'],
        ['text' => 'Membaca nilai atau misi penyelenggara beasiswa membantu menulis esai yang nyambung.', 'answer' => true, 'why' => 'Tunjukkan bagaimana ceritamu cocok dengan nilai yang mereka cari.'],
        ['text' => 'Latihan wawancara cukup dilakukan sehari sebelum jadwal.', 'answer' => false, 'why' => 'Latihan bertahap beberapa minggu bikin jawabanmu lebih natural dan nggak hafalan.'],
        ['text' => 'Tes potensi atau tes skolastik dipakai di beberapa seleksi beasiswa dalam negeri.', 'answer' => true, 'why' => 'Bentuknya bisa numerik, verbal, dan logika. Latihan soal berwaktu membantu.'],
        ['text' => 'Beasiswa hanya untuk mahasiswa dengan prestasi lomba internasional.', 'answer' => false, 'why' => 'Banyak beasiswa menilai potensi, kepemimpinan, dan kontribusi, bukan cuma piala.'],
        ['text' => 'Menyiapkan berkas umum (KTP, ijazah, transkrip) lebih awal bikin daftar lebih santai.', 'answer' => true, 'why' => 'Berkas yang sama dipakai berulang. Sekali siap, tinggal pakai di beasiswa berikutnya.'],
        ['text' => 'Writing IELTS dinilai dari jumlah kata sulit yang kamu pakai.', 'answer' => false, 'why' => 'Penilaiannya meliputi isi tugas, keruntutan, kosakata yang tepat, dan tata bahasa.'],
        ['text' => 'Situs resmi beasiswa adalah sumber paling tepat buat cek syarat terbaru.', 'answer' => true, 'why' => 'Syarat bisa berubah tiap tahun. Selalu cocokkan info dengan situs resminya.'],
        ['text' => 'Jawaban wawancara yang dihafal kata per kata terdengar paling meyakinkan.', 'answer' => false, 'why' => 'Hafalan sering terdengar kaku. Kuasai poinnya, lalu ceritakan dengan kata-katamu.'],
        ['text' => 'Ikigai bisa membantu kamu menemukan benang merah antara minat, keahlian, dan kebutuhan sekitar.', 'answer' => true, 'why' => 'Benang merah ini bikin esai dan jawaban wawancaramu terasa konsisten.'],
        ['text' => 'Kalau syaratnya IPK minimal 3,0, IPK 2,95 masih pasti diterima.', 'answer' => false, 'why' => 'Syarat minimal biasanya dicek ketat. Cari beasiswa lain yang syaratnya cocok.'],
        ['text' => 'Mencatat hasil tiap tahap seleksi membantu kamu belajar untuk percobaan berikutnya.', 'answer' => true, 'why' => 'Catatan tahap mana yang lolos dan gagal jadi bahan evaluasi yang berharga.'],
    ],

    // Upcoming 3D games shown in the Game gallery with live wishlist voting (real database counts in game_wishlists).
    'upcoming' => [
        [
            'slug' => 'grand-theft-skular',
            'title' => 'Grand Theft Skular',
            'genre' => 'Open-City Action',
            'tagline' => 'Jelajahi kota neon, kebut mobil sport, dan selesaikan misi rahasia pemburu beasiswa.',
            'image' => 'images/games/coming/grand-theft-skular.webp',
            'scene' => 'gts',
            'accent' => 'sk-grad-sunrise',
        ],
        [
            'slug' => 'skular-shooting',
            'title' => 'Skular Shooting',
            'genre' => 'Tactical Arena FPS',
            'tagline' => 'Bidik presisi di arena futuristik dengan blaster energi, perisai taktis, dan adu cepat refleks.',
            'image' => 'images/games/coming/skular-shooting.webp',
            'scene' => 'shooting',
            'accent' => 'sk-grad-coral',
        ],
        [
            'slug' => 'skular-run',
            'title' => 'Skular Run',
            'genre' => '3D Parkour Runner',
            'tagline' => 'Lari tanpa henti di lintasan langit 3 jalur, lompati rintangan, dan sambar deretan Diamond.',
            'image' => 'images/games/coming/skular-run.webp',
            'scene' => 'run',
            'accent' => 'sk-grad-ocean',
        ],
        [
            'slug' => 'skular-vs-zombie',
            'title' => 'Skular vs Zombie',
            'genre' => 'Survival Defense',
            'tagline' => 'Pasang menara plasma dan tahan gelombang zombie kocak sebelum mereka menembus kampusmu.',
            'image' => 'images/games/coming/skular-vs-zombie.webp',
            'scene' => 'zombie',
            'accent' => 'sk-grad-leaf',
        ],
        [
            'slug' => 'skular-open-world',
            'title' => 'Skular Open World Multiplayer',
            'genre' => 'Co-op World',
            'tagline' => 'Pulau kampus terapung tempat ribuan pejuang beasiswa nongkrong, mabar quest, dan bikin komunitas.',
            'image' => 'images/games/coming/skular-open-world.webp',
            'scene' => 'openworld',
            'accent' => 'sk-grad-ocean',
        ],
        [
            'slug' => 'skular-combat',
            'title' => 'Skular Combat',
            'genre' => '1v1 Arena Fighter',
            'tagline' => 'Duel 1 lawan 1 penuh kombo, parry presisi, dan jurus pamungkas di ring bercahaya.',
            'image' => 'images/games/coming/skular-combat.webp',
            'scene' => 'combat',
            'accent' => 'sk-grad-berry',
        ],
        [
            'slug' => 'skocer',
            'title' => 'Skocer',
            'genre' => 'Arcade 3D Soccer',
            'tagline' => 'Sepak bola jalanan 3D super cepat dengan tendangan melengkung jurus super ke pojok gawang.',
            'image' => 'images/games/coming/skocer.webp',
            'scene' => 'skocer',
            'accent' => 'sk-grad-leaf',
        ],
    ],

];
