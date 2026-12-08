<?php

namespace App\Services;

use App\Contracts\ProductTourServiceInterface;
use App\Data\TourStepData;
use App\Enums\ProductTour;
use App\Models\User;

/**
 * Coach-mark content of every onboarding tour and the per-mentee record of
 * finished tours (users.onboarding_tours).
 *
 * Copy follows the product rules: "kamu", plain language, labels instead of
 * AI scores, at most 5 scholarships, and the AI only helps; it never writes
 * the mentee's answer. Targets are CSS selectors on stable data-test /
 * data-tour hooks; a missing target falls back to a centred card.
 */
class ProductTourService implements ProductTourServiceInterface
{
    /**
     * Key of the "Welcome to Skular" onboarding in users.onboarding_tours (not a page tour).
     */
    public const WELCOME = 'welcome';

    /**
     * Get the coach-mark steps of a tour, in order.
     *
     * @param  ProductTour  $tour  The tour.
     * @return array<int, TourStepData>
     */
    public function steps(ProductTour $tour): array
    {
        $rows = match ($tour) {
            ProductTour::Landing => [
                [null, 'Selamat datang di Skular', 'Di sini kamu nyiapin banyak beasiswa sekaligus: temukan yang cocok, siapkan berkasnya sekali, lalu latihan sampai pede.'],
                ['#manfaat', 'Tiga langkah, itu aja', 'Temukan beberapa beasiswa yang pas, siapkan berkasnya bareng kami, lalu latihan sampai siap wawancara.'],
                ['#cek-kesiapan', 'Cek kesiapanmu dulu', 'Penasaran seberapa siap kamu sekarang? Cobain Profiling Kilat di sini tanpa perlu login.'],
                ['#beda', 'Kenapa Skular beda', 'Data dan berkasmu disiapkan sekali, lalu dipakai ulang buat banyak beasiswa. AI cuma bantu merapikan, kamu yang nulis.'],
                ['#mulai', 'Siap mulai?', 'Daftar gratis, isi Profil Diri, dan biar Skular yang urutin langkah persiapanmu.'],
            ],
            ProductTour::Scholarships => [
                [null, 'Semua beasiswa di satu halaman', 'Pilihanmu di paling atas, lalu rekomendasi buatmu, lalu semua beasiswa lain. Santai, lihat-lihat dulu aja.'],
                // One step for both states (Fase B 2026-12-08): the profiling invitation and the recommendations
                // never show together, and a missing target used to open a centred card with the wrong copy.
                ['[data-tour="list"]', 'Rekomendasi buatmu', 'Skular nyocokin beasiswa sama Profil Dirimu, lalu kasih label Sangat Cocok, Cocok, atau Kurang Cocok.'],
                ['[data-tour="mine"]', 'Centang, langsung naik ke Pilihanku', 'Tekan tombol bulat di kartu buat masukin beasiswa ke Pilihanku, sesuai jatah paketmu. Tiap beasiswa langsung dapat jalannya sendiri di Daftar.'],
                ['[data-tour="scholarship-filters"]', 'Cari dan filter', 'Ketik nama beasiswa, atau buka Filter buat saring jenjang, cakupan, dan lokasi. Filternya rapi terlipat biar halamannya tetap lega.'],
            ],
            ProductTour::Profiling => [
                [null, 'Lengkapi Profil Diri', 'Jawab 9 pertanyaan singkat soal jenjang, usia, IPK, kampus, dan target studimu. Di halaman ini kamu juga bisa buka tab CV Saya kapan aja.'],
                ['[data-test="profiling-wizard"]', 'Satu pertanyaan per langkah', 'Pilih kondisi yang paling sesuai sama kamu sekarang biar hasil rekomendasinya makin akurat.'],
                ['[data-test="profiling-next"]', 'Auto tersimpan sementara', 'Isianmu aman tersimpan di perangkat ini pas kamu pindah langkah, dan bisa kamu update kapan aja nanti.'],
            ],
            ProductTour::Recommendation => [
                ['[data-test="recommendation-grid"]', 'Beasiswa yang klop buat kamu', 'Tiap kartu punya label Sangat Cocok, Cocok, atau Kurang Cocok sesuai profilmu. Buka detailnya buat lihat alasannya.'],
                ['[data-test="scholarship-card"] label', 'Pilih beasiswa incaranmu', 'Centang beasiswa yang pengen kamu kejar, sesuai jatah paketmu. Yang pendaftarannya udah tutup otomatis nggak bisa dipilih ya.'],
                ['[data-test="make-primary"]', 'Tandai fokus utamamu', 'Klik "Jadikan utama" buat nentuin beasiswa yang jalannya tampil duluan di Daftar.'],
                ['[data-test="confirm-selection"]', 'Simpan & gas', 'Begitu disimpan, jalan tiap beasiswa langsung siap di menu Daftar.'],
            ],
            ProductTour::Dashboard => [
                ['[data-tour="dashboard-hero"]', 'Ganti beasiswa di sini', 'Tiap kartu adalah beasiswa pilihanmu. Ketuk salah satu, jalannya langsung berganti. Yang sudah kamu isi kepakai lagi di beasiswa lain.'],
                ['[data-test="how-it-works"]', 'Cara daftar pakai Skular', 'Pilih beasiswa, baca syarat & alurnya, isi berkas dan latihan bareng Skular, export, lalu daftar sendiri di situs resmi. Tiap langkah bisa diketuk.'],
                ['[data-tour="lane"]', 'Semua langkah di satu halaman', 'Ketuk langkah buat buka isinya. Berkas dicentang dan hasil seleksi dicatat langsung di sini, sesuai urutan seleksi aslinya.'],
                ['[data-test="today-step"]', 'Langkah hari ini', 'Bingung mulai dari mana? Ketuk ini, Skular langsung bukain langkah berikutnya.'],
                ['[data-test="daftar-data-home"]', 'Rumah Data', 'Profil, cerita, CV, dan berkasmu ngumpul di sini. Isi sekali, kepakai di semua beasiswa.'],
                ['[data-tour="tracks"]', 'Semua beasiswamu', 'Progres, langkah berikutnya, dan tenggat tiap beasiswa ada di sini. Ketuk satu buat ganti jalannya.'],
                ['[data-tour="main-nav"]', 'Menu utamamu', 'Daftar buat langkah persiapanmu, Beasiswa buat cari target, Latihan dan Game buat asah kemampuan, Pengaturan buat sisanya. Kabar baru muncul di lonceng kanan atas.'],
                ['[data-tour="live-mentor"]', 'Bingung? Tanya Mentor', 'Mentor AI tahu halaman dan soal yang lagi kamu buka.'],
            ],
            ProductTour::DataHome => [
                ['[data-test="data-home-hero"]', 'Rumah Datamu', 'Semua yang kamu isi sekali ngumpul di sini, lalu dipakai ulang buat tiap beasiswa pilihanmu.'],
                ['[data-test="data-home-items"]', 'Siap, Sebagian, atau Belum', 'Ketuk satu baris buat melengkapinya. "Dipakai di N beasiswamu" nunjukin seberapa sering data itu kepakai.'],
            ],
            ProductTour::KenaliDiri => [
                ['[data-tour="hero"]', 'Kenali dirimu lewat cerita', 'Bahan esai dan wawancara terbaik datang dari pengalamanmu sendiri. Di sini kamu mengumpulkannya pelan-pelan.'],
                ['[data-tour="experiences"]', 'Tulis 5 pengalaman', 'Pakai pola STAR+L: situasi, tugas, aksi, hasil, pelajaran. Satu bagian satu layar, jadi tidak terasa berat.'],
                ['[data-tour="jagoan"]', 'Pilih jagoan di sini juga', 'Setelah 5 pengalaman lengkap, ketuk piala di kartu untuk memilih 3-6 jagoan. Salah tulis? Pengalaman bisa dihapus dari daftar.'],
                ['[data-tour="cta"]', 'Mulai dari satu cerita', 'Tidak harus sempurna. Tulis dulu, rapikan nanti.'],
            ],
            ProductTour::Jalur => [
                ['[data-tour="ticket"]', 'Satu jalur, satu beasiswa', 'Setiap beasiswa pilihanmu punya jalurnya sendiri lengkap dengan tenggat dan tahap seleksi.'],
                ['[data-tour="steps"]', 'Berkas, esai, dan tes', 'Kerjakan langkahnya satu per satu. Esai ditulis per blok, dan meter "Kata-katamu" membantu memastikan tulisannya tetap milikmu.'],
                ['[data-tour="submit"]', 'Submit di situs resmi', 'Skular tidak mendaftarkanmu. Setelah submit di situs resmi beasiswa, tandai di sini lalu laporkan hasil tiap tahap.'],
            ],
            ProductTour::Berkas => [
                ['[data-tour="why"]', 'Kenapa berkas duluan?', 'Buka lipatan ini buat tahu gunanya langkah ini. Berkas yang beres lebih awal bikin kamu nggak panik dekat tenggat.'],
                ['[data-test="berkas-info"]', 'Kenali beasiswanya', 'Jenjang, tanggal, kuota, yang ditanggung, dan nilai yang dicari. Tetap cek syarat terbaru di situs resminya ya.'],
                ['[data-tour="ring"]', 'Centang yang sudah siap', 'Dokumen yang sama dipakai lagi untuk beasiswa lain, jadi sekali siap, jalur lain ikut maju.'],
            ],
            ProductTour::Roadmap => [
                ['[data-test="roadmap-active-fase"]', 'Fase yang lagi kamu garap', 'Kerjain modulnya berurutan ya. Begitu satu modul kelar, modul di bawahnya langsung kebuka.'],
                ['[data-test="roadmap-upcoming-fase"]', 'Fase selanjutnya', 'Fase ini bakal kebuka otomatis begitu semua modul di fase aktifmu beres.'],
                ['[data-test="roadmap-locked"]', 'Masih ketutup awan', 'Fase sisanya sengaja disimpan dulu biar kamu nggak kewalahan. Klik tombolnya kalau penasaran sama nama fasenya.'],
            ],
            ProductTour::Module => [
                ['[data-module-steps]', 'Alur ringkas langsung praktik', 'Cukup Pembukaan singkat, langsung Praktik (ditemani video & contekan materi), Quick Question kalau ada, lalu Checkpoint.'],
                ['[data-test="practice-material"]', 'Video & contekan materi', 'Malas baca panjang? Cek poin penting di atas atau buka lipatan Contekan Materi kapan aja sambil kamu ngetik latihan.'],
                [null, 'Praktik personal & AI Mentor', 'Tulis jawaban versimu sendiri. Kalau modul memakai evaluasi AI, kamu dapat label dan saran perbaikan tanpa AI menuliskan jawaban untukmu. AI Mentor juga siap diajak diskusi maksimal '.$this->mentorLimit().' pertanyaan per modul.'],
                ['[data-tour="cv-reference-panel"]', 'Intip data dirimu', 'Di modul tertentu ada tombol buat ngintip jawaban yang udah pernah kamu isi di modul lain sebagai bahan referensi, tanpa ngisi otomatis.'],
                [null, 'Kunci di Checkpoint', 'Begitu semua latihan beres disimpan, isi masukan singkat di Checkpoint dan klik "Kirim masukan & lanjut" buat buka modul berikutnya.'],
            ],
            ProductTour::Events => [
                [null, 'Event Skular', 'Di sini ada webinar, kelas intensif, dan mentoring bersama tim Skular. Daftarnya cukup sekali tekan.'],
                ['[data-tour="event-tabs"]', 'Akan datang dan rekaman', 'Lihat acara yang akan datang, atau tonton rekaman acara yang sudah lewat.'],
                [null, 'Link muncul H-1', 'Setelah daftar, link acara muncul di halaman acara mulai H-1. Kami juga mengirim pengingat ke emailmu.'],
            ],
            ProductTour::Tryout => [
                ['[data-tour="tryout-hero"]', 'Try Out', 'Simulasi IELTS, TOEFL, SAT, TOEFL ITP, dan Tes Bakat Skolastik dengan format mirip aslinya.'],
                ['[data-test="exam-list"]', 'Pilih jenis tes', 'Ketuk satu jenis tes untuk melihat paket soalnya, pilih mode Latihan atau Ujian, lalu mulai. Waktu berjalan dari server, jadi kamu bisa lanjut kalau koneksi putus.'],
                [null, 'Lihat hasilmu', 'Setelah selesai, hasil dan pembahasannya ada di halaman hasil (dibuka dengan Pro atau Diamond). Ini estimasi latihan, bukan skor resmi.'],
            ],
            ProductTour::Iq => [
                ['[data-tour="iq-hero"]', 'Tes IQ Latihan', 'Soal Numerik, Visuospasial, Verbal, Logika, dan Teks dalam waktu terbatas. Ini latihan, bukan tes IQ resmi.'],
                ['[data-test="iq-start"]', 'Mulai kapan saja', 'Waktu dihitung dari server sejak kamu menekan Mulai. Jawabanmu tersimpan setiap kali kamu memilih, jadi aman kalau koneksi putus.'],
                [null, 'Hasilnya', 'Soalnya gratis. Skor per subtes, kategori, pembahasan, materi, dan mentor AI terbuka setelah kamu membuka akses.'],
            ],
            ProductTour::Practice => [
                [null, 'Semua latihan di sini', 'Try Out IELTS, Tes IQ Latihan, dan game ada di satu menu. Tes khusus per beasiswa nyusul.'],
                ['[data-tour="practice-cards"]', 'Pilih satu kartu', 'Tiap kartu ada contoh hasilnya, jadi kamu tahu bakal dapat apa sebelum mulai.'],
            ],
            ProductTour::Game => [
                ['[data-tour="game-board"]', 'Benar atau Mitos?', 'Baca satu kalimat, tebak benar atau mitos sebelum waktunya habis. Tiap jawaban langsung ada alasannya.'],
                [null, 'Kejar rekormu', 'Kamu punya tiga nyawa. Jawab beruntun buat kombo. Rekor terbaikmu tersimpan di perangkat ini.'],
            ],
            // Pro tour (revisi 2026-12-06): after buying or receiving Pro. Only features that exist in config/plans.php.
            ProductTour::Pro => [
                [null, 'Selamat datang di Pro! ✨', 'Ini yang sekarang kebuka buat kamu. Yuk kenalan bentar, cuma sebentar kok.'],
                [null, 'Pilih sampai 7 beasiswa', 'Di menu Beasiswa kamu bisa mencentang sampai 7 beasiswa sekaligus, masing-masing dengan jalannya sendiri.'],
                [null, 'Tulis esai bareng contoh', 'Langkah Tulis Esai / Motlet-mu sekarang terbuka penuh, lengkap dengan contoh dan mode Kanvas.'],
                [null, 'Berkas sampai detail', 'Di Persiapkan Berkasnya, tiap berkas punya contoh dan detail formatnya. Simpan filenya di Setoran Berkas, plus pengingat deadline lewat email.'],
                [null, 'Hasil Try Out lengkap', 'Skor estimasi, kunci, pembahasan, mode Pelajari soal, teori, dan mentor Try Out kebuka semua. Tes IQ Latihan juga.'],
                [null, 'Soal Diamond', 'Pro berbayar beli fitur Diamond dengan harga Pro. Kalau Pro-mu hadiah dari tim (Pro Terbatas), harga Diamond-nya tetap harga biasa.'],
                ['[data-test="bottom-nav"]', 'Gas mulai!', 'Mulai dari menu Daftar ya. Tur ini bisa kamu ulang kapan saja dari Pengaturan > Panduan.'],
            ],
            ProductTour::Tracker => [
                ['[data-test="application-card"]', 'Beasiswa Saya', 'Pantau status setiap beasiswa yang kamu pilih, dari persiapan sampai hasil.'],
                ['[data-test="open-confirm"]', 'Konfirmasi pendaftaran', 'Sudah mendaftar di situs penyelenggara? Unggah bukti pendaftarannya di sini.'],
                [null, 'Laporkan hasilnya', 'Setelah pengumuman, laporkan hasilmu. Kalau lolos, kamu bisa membuat twibbon untuk merayakannya.'],
                [null, 'Perjalananmu lengkap 🎉', 'Itu seluruh alur Skular. Kalau ada kendala, buka menu Bantuan. Panduan ini bisa kamu ulang kapan saja dari menu Panduan.'],
            ],
        };

        return array_map(
            fn (array $row): TourStepData => new TourStepData(target: $row[0], title: $row[1], body: $row[2]),
            $rows,
        );
    }

    /**
     * Determine whether the tour should open by itself for this mentee.
     *
     * @param  User  $user  The signed-in mentee.
     * @param  ProductTour  $tour  The tour on the current page.
     */
    public function shouldAutoStart(User $user, ProductTour $tour): bool
    {
        // Pengaturan > "Tur otomatis" off (users.tours_enabled): tours open only through "Ulangi tur".
        if ($user->tours_enabled === false) {
            return false;
        }

        return ! $this->isCompleted($user, $tour);
    }

    /**
     * Fase B 2026-12-08 (fewer floating layers): onboarding profiling already says what to do, so its tour waits;
     * the Daftar tour explains the scholarship stack and path, so it waits for the first chosen scholarship.
     * "Ulangi tur" in Pengaturan still opens any tour.
     *
     * @param  User  $user  The signed-in mentee.
     * @param  ProductTour  $tour  The tour on the current page.
     */
    public function isRelevantNow(User $user, ProductTour $tour): bool
    {
        return match ($tour) {
            ProductTour::Profiling => $user->hasCompletedProfile(),
            ProductTour::Dashboard => $user->scholarshipApplications()->exists(),
            default => true,
        };
    }

    /**
     * Remember that the mentee finished or skipped a tour.
     *
     * @param  User  $user  The signed-in mentee.
     * @param  ProductTour  $tour  The finished tour.
     */
    public function markCompleted(User $user, ProductTour $tour): void
    {
        if ($this->isCompleted($user, $tour)) {
            return;
        }

        $tours = $this->completedTours($user);
        $tours[$tour->value] = now()->toIso8601String();

        $user->forceFill(['onboarding_tours' => $tours])->save();
    }

    /**
     * {@inheritDoc}
     */
    public function shouldWelcome(User $user): bool
    {
        return ! array_key_exists(self::WELCOME, $this->completedTours($user)) && ! $user->hasCompletedProfile();
    }

    /**
     * {@inheritDoc}
     */
    public function markWelcomed(User $user): void
    {
        $tours = $this->completedTours($user);

        if (array_key_exists(self::WELCOME, $tours)) {
            return;
        }

        $tours[self::WELCOME] = now()->toIso8601String();
        $user->forceFill(['onboarding_tours' => $tours])->save();
    }

    /**
     * Forget a finished tour so it opens again on its page.
     *
     * @param  User  $user  The signed-in mentee.
     * @param  ProductTour  $tour  The tour to replay.
     */
    public function reset(User $user, ProductTour $tour): void
    {
        $tours = $this->completedTours($user);

        if (! array_key_exists($tour->value, $tours)) {
            return;
        }

        unset($tours[$tour->value]);

        $user->forceFill(['onboarding_tours' => $tours === [] ? null : $tours])->save();
    }

    /**
     * Determine whether the mentee finished or skipped a tour.
     *
     * @param  User  $user  The signed-in mentee.
     * @param  ProductTour  $tour  The tour.
     */
    public function isCompleted(User $user, ProductTour $tour): bool
    {
        return array_key_exists($tour->value, $this->completedTours($user));
    }

    /**
     * Get the stored {tour key: timestamp} map, ignoring malformed data.
     *
     * @return array<string, string>
     */
    private function completedTours(User $user): array
    {
        $tours = $user->onboarding_tours;

        if (! is_array($tours)) {
            return [];
        }

        $completed = [];

        foreach ($tours as $key => $value) {
            if (is_string($key) && is_string($value)) {
                $completed[$key] = $value;
            }
        }

        return $completed;
    }

    /**
     * Get the per-module AI Mentor quota so the copy never drifts from the config.
     */
    private function mentorLimit(): int
    {
        $limit = config('ai.module_chat.limit', 5);

        return is_numeric($limit) ? (int) $limit : 5;
    }
}
