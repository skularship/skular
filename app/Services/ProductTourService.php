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
     * Get the coach-mark steps of a tour, in order.
     *
     * @param  ProductTour  $tour  The tour.
     * @return array<int, TourStepData>
     */
    public function steps(ProductTour $tour): array
    {
        $rows = match ($tour) {
            ProductTour::Landing => [
                [null, 'Selamat datang di Skular', 'Skular siap nemenin kamu nyiapin beasiswa dari nol: kenali profilmu, pilih beasiswa yang paling cocok, lalu gas latihan terarah sampai siap daftar.'],
                ['#manfaat', 'Apa yang kamu dapat', 'Rekomendasi beasiswa sesuai profilmu, modul praktik langsung anti bosan, plus masukan buat tiap draf tulisanmu.'],
                ['#cara-kerja', 'Empat tahap, satu perjalanan', 'Isi Profil Diri, pilih beasiswa, ikuti Daftar modul, lalu submit dan catat hasilnya. Panduan ini bakal nemenin kamu di tiap tahap.'],
                ['#cek-kesiapan', 'Cek kesiapanmu dulu', 'Penasaran seberapa siap kamu sekarang? Cobain Profiling Kilat di sini tanpa perlu login dulu.'],
                ['#mulai', 'Siap mulai?', 'Daftar gratis sekarang, kepoin info beasiswa, dan biarkan Skular bantu nyusun langkah persiapanmu sampai beres.'],
            ],
            ProductTour::Scholarships => [
                [null, 'Eksplor info beasiswa', 'Semua beasiswa yang bisa kamu kejar ngumpul di sini. Santai, lihat-lihat dulu aja.'],
                ['[data-tour="match-cta"]', 'Biar Skular yang pilihin', 'Klik tombol ini, jawab 8 pertanyaan singkat, dan Skular bakal nyariin beasiswa yang paling klop sama profilmu.'],
                ['[data-tour="scholarship-filters"]', 'Filter sesukamu', 'Saring berdasarkan jenjang, cakupan, atau lokasi studi. Klik "Hapus filter" buat balik lihat semuanya.'],
                ['[data-test="scholarship-grid"]', 'Intip detailnya', 'Klik kartu beasiswa buat ngecek syarat lengkap, deadline, dan link ke situs resminya.'],
            ],
            ProductTour::Profiling => [
                [null, 'Lengkapi Profil Diri', 'Jawab 8 pertanyaan singkat soal jenjang, usia, IPK, dan target studimu. Di halaman ini kamu juga bisa buka tab CV Saya kapan aja.'],
                ['[data-test="profiling-wizard"]', 'Satu pertanyaan per langkah', 'Pilih kondisi yang paling sesuai sama kamu sekarang biar hasil rekomendasinya makin akurat.'],
                ['[data-test="profiling-next"]', 'Auto tersimpan sementara', 'Isianmu aman tersimpan di perangkat ini pas kamu pindah langkah, dan bisa kamu update kapan aja nanti.'],
            ],
            ProductTour::Recommendation => [
                ['[data-test="recommendation-grid"]', 'Beasiswa yang klop buat kamu', 'Tiap kartu punya label Sangat Cocok, Cocok, atau Kurang Cocok sesuai profilmu. Buka detailnya buat lihat alasannya.'],
                ['[data-test="scholarship-card"] label', 'Pilih maksimal 5 beasiswa', 'Centang beasiswa yang pengen kamu kejar. Yang pendaftarannya udah tutup otomatis nggak bisa dipilih ya.'],
                ['[data-test="make-primary"]', 'Tandai fokus utamamu', 'Klik "Jadikan utama" buat nentuin satu beasiswa utama yang bakal diprioritaskan duluan di Beranda dan Daftar modulmu.'],
                ['[data-test="confirm-selection"]', 'Simpan & gas belajar', 'Begitu disimpan, urutan modul belajarmu langsung siap di Beranda dan menu Daftar.'],
            ],
            ProductTour::Dashboard => [
                ['[data-tour="lane"]', 'Lintasan 5 langkahmu', 'Profiling, pilih beasiswa, kenali diri, siapkan jalur, lalu daftar & lapor. Lingkaran emas menunjukkan seberapa jauh kamu di tiap langkah.'],
                ['[data-tour="next"]', 'Fokus satu langkah dulu', 'Kartu emas ini selalu menunjukkan satu hal paling penting yang perlu kamu kerjakan sekarang.'],
                ['[data-test="journey-tiles"]', 'Ringkasan perjalananmu', 'Jumlah pengalaman, jagoan, jalur beasiswa, dan seberapa jauh kamu mengenali dirimu.'],
                ['[data-test="progress-overview"]', 'Modul belajar tetap ada', 'Progres modul dan hasil evaluasi AI dalam bentuk label, dari Perlu diperbaiki sampai Sangat baik.'],
                ['[data-tour="main-nav"]', 'Navigasi cepat', 'Dari sini kamu bisa pindah ke Kenali diri, Profil diri, Daftar, Beasiswa Saya, Panduan, atau Bantuan.'],
            ],
            ProductTour::KenaliDiri => [
                ['[data-tour="hero"]', 'Kenali dirimu lewat cerita', 'Bahan esai dan wawancara terbaik datang dari pengalamanmu sendiri. Di sini kamu mengumpulkannya pelan-pelan.'],
                ['[data-tour="experiences"]', 'Tulis 5 pengalaman', 'Pakai pola STAR+L: situasi, tugas, aksi, hasil, pelajaran. Satu bagian satu layar, jadi tidak terasa berat.'],
                ['[data-tour="steps"]', 'Langkah berikutnya terbuka bertahap', 'Pilih 3-6 jagoan, lalu isi Peta diri dan Arah. AI bisa bantu memberi draf dari jawabanmu sendiri, tapi kamu tetap menulis ulang dengan gayamu.'],
                ['[data-tour="cta"]', 'Mulai dari satu cerita', 'Tidak harus sempurna. Tulis dulu, rapikan nanti.'],
            ],
            ProductTour::Jalur => [
                ['[data-tour="ticket"]', 'Satu jalur, satu beasiswa', 'Setiap beasiswa pilihanmu punya jalurnya sendiri lengkap dengan tenggat dan tahap seleksi.'],
                ['[data-tour="steps"]', 'Berkas, esai, dan tes', 'Kerjakan langkahnya satu per satu. Esai ditulis per blok, dan meter "Kata-katamu" membantu memastikan tulisannya tetap milikmu.'],
                ['[data-tour="submit"]', 'Submit di situs resmi', 'Skular tidak mendaftarkanmu. Setelah submit di situs resmi beasiswa, tandai di sini lalu laporkan hasil tiap tahap.'],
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
                ['[data-tour="tryout-hero"]', 'Try Out IELTS', 'Simulasi empat subtes: Listening, Reading, Writing, dan Speaking. Kerjakan berurutan dalam satu sesi.'],
                ['[data-test="tryout-list"]', 'Pilih Try Out', 'Buka kartunya, pilih mode Latihan atau Ujian, lalu mulai. Waktu berjalan dari server, jadi kamu bisa lanjut kalau koneksi putus.'],
                [null, 'Hasilnya gratis', 'Setelah selesai, kamu langsung melihat band estimasi dan level per subtes. Ini estimasi latihan, bukan skor resmi.'],
            ],
            ProductTour::Iq => [
                ['[data-tour="iq-hero"]', 'Tes IQ Latihan', 'Soal Numerik, Visuospasial, Verbal, Logika, dan Teks dalam waktu terbatas. Ini latihan, bukan tes IQ resmi.'],
                ['[data-test="iq-start"]', 'Mulai kapan saja', 'Waktu dihitung dari server sejak kamu menekan Mulai. Jawabanmu tersimpan setiap kali kamu memilih, jadi aman kalau koneksi putus.'],
                [null, 'Hasilnya', 'Soalnya gratis. Skor per subtes, kategori, pembahasan, materi, dan mentor AI terbuka setelah kamu membuka akses.'],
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
        return ! $this->isCompleted($user, $tour);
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
