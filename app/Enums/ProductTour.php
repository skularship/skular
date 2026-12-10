<?php

namespace App\Enums;

use App\Enums\Concerns\HasSelectOptions;
use Filament\Support\Contracts\HasLabel;

/**
 * The guided product tours of the mentee journey, in journey order (Langkah v2):
 * landing → Beasiswa → profiling → (recommendation, retired: now part of Beasiswa) → Daftar → Rumah Data → berkas → Jalur → Beasiswa Saya → Kenali diri (story material) → roadmap → module, plus Event, Try Out, Tes IQ, Latihan, Game and Pro.
 */
enum ProductTour: string implements HasLabel
{
    use HasSelectOptions;

    case Landing = 'landing';
    case Scholarships = 'scholarships';
    case Profiling = 'profiling';
    case Recommendation = 'recommendation';
    case Dashboard = 'dashboard';
    // Langkah v2 (2026-12-07): the Panduan follows the path, so berkas and the Jalur come before the story material.
    case DataHome = 'data_home';
    case Berkas = 'berkas';
    case Jalur = 'jalur';
    case Tracker = 'tracker';
    case KenaliDiri = 'kenali_diri';
    case Roadmap = 'roadmap';
    case Module = 'module';
    case Events = 'events';
    case Tryout = 'tryout';
    case Iq = 'iq';
    case Practice = 'practice';
    case Game = 'game';
    case Pro = 'pro';

    /**
     * Get the Indonesian label shown on the Panduan page.
     *
     * @return string Human readable label.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Landing => 'Kenalan sama Skular',
            self::Scholarships => 'Pilih beasiswamu',
            self::Profiling => 'Lengkapi Profil Diri',
            self::Recommendation => 'Pilih beasiswa yang pas',
            self::Dashboard => 'Kenali menu Daftar',
            self::DataHome => 'Kenali Rumah Data',
            self::KenaliDiri => 'Kenali dirimu lewat cerita',
            self::Roadmap => 'Ikuti Daftar modul',
            self::Module => 'Gas praktik sampai Checkpoint',
            self::Jalur => 'Siapkan jalur beasiswamu',
            self::Berkas => 'Persiapkan berkasnya',
            self::Tracker => 'Daftar & update hasilmu',
            self::Events => 'Ikutan event Skular',
            self::Tryout => 'Simulasi Try Out IELTS',
            self::Iq => 'Coba Tes IQ Latihan',
            self::Practice => 'Pilih latihanmu',
            self::Game => 'Main Benar atau Mitos',
            self::Pro => 'Kenalan sama Pro',
        };
    }

    /**
     * Get the one-line summary of this stage shown on the Panduan page.
     */
    public function summary(): string
    {
        return match ($this) {
            self::Landing => 'Intip apa aja yang ada di Skular dan cek kesiapanmu lewat Profiling Kilat sebelum daftar akun.',
            self::Scholarships => 'Satu halaman: Pilihanku di atas, rekomendasi buatmu, lalu semua beasiswa. Centang sesuai jatah paketmu.',
            self::Profiling => 'Jawab 9 pertanyaan singkat soal jenjang, usia, IPK, kampus, dan rencana studimu di halaman Profil Diri.',
            self::Recommendation => 'Pilih beasiswa yang paling pas sesuai jatah paketmu, lalu tandai satu sebagai fokus utamamu.',
            self::Dashboard => 'Satu jalan per beasiswa: cek kecocokan dan berkas, lalu tahapan seleksi beasiswa itu sesuai urutan aslinya.',
            self::DataHome => 'Profil, cerita, CV, berkas, dan skor tesmu di satu tempat. Isi sekali, kepakai di semua beasiswa.',
            self::KenaliDiri => 'Bahan esai dan wawancara: pengalaman STAR+L, jagoan, peta diri, dan arahmu. Nggak wajib buat mulai daftar.',
            self::Roadmap => 'Cicil modul di fase aktif secara berurutan. Fase berikutnya auto kebuka begitu fase ini kelar.',
            self::Module => 'Pembukaan singkat, langsung Praktik ditemani contekan materi & feedback AI, Quick Question, lalu Checkpoint.',
            self::Jalur => 'Cek berkas, tulis esai per blok dengan kata-katamu sendiri, siapkan tes, lalu submit di situs resmi.',
            self::Berkas => 'Kenali dulu beasiswanya (info umum dan video materi kalau ada), lalu centang berkas yang sudah siap.',
            self::Tracker => 'Simpan bukti submit pendaftaran, catat hasil pengumuman, dan bikin twibbon keren kalau lolos!',
            self::Events => 'Daftar webinar, kelas intensif, atau sesi mentoring sekali klik. Link acara muncul H-1 plus pengingat email.',
            self::Tryout => 'Ukur kemampuan bahasa Inggrismu lewat Listening, Reading, Writing, dan Speaking. Ini estimasi latihan, bukan skor resmi.',
            self::Iq => 'Latihan soal Numerik, Visuospasial, Verbal, Logika, dan Teks berwaktu. Ini latihan mandiri, bukan tes IQ resmi.',
            self::Practice => 'Semua latihan di satu menu: Try Out IELTS, Tes IQ Latihan, game, dan tes khusus beasiswa yang segera hadir.',
            self::Game => 'Tebak fakta seputar beasiswa dalam ronde dua menit. Tiga nyawa, kombo, dan rekor pribadimu.',
            self::Pro => 'Semua yang kebuka setelah kamu Pro: hasil Try Out, esai, berkas mendalam, Setoran Berkas, dan lainnya.',
        };
    }

    /**
     * Get the heroicon that represents this stage.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Landing => 'sparkles',
            self::Scholarships => 'magnifying-glass',
            self::Profiling => 'identification',
            self::Recommendation => 'academic-cap',
            self::Dashboard => 'home',
            self::DataHome => 'circle-stack',
            self::KenaliDiri => 'light-bulb',
            self::Roadmap => 'map',
            self::Module => 'book-open',
            self::Jalur => 'flag',
            self::Berkas => 'folder-open',
            self::Tracker => 'document-arrow-up',
            self::Events => 'video-camera',
            self::Tryout => 'academic-cap',
            self::Iq => 'light-bulb',
            self::Practice => 'pencil-square',
            self::Game => 'puzzle-piece',
            self::Pro => 'sparkles',
        };
    }

    /**
     * Get the named route where this tour runs, used by "Ulangi tur".
     *
     * The module tour runs inside any module, so it points at the roadmap
     * where the mentee picks the module to open; the Jalur tour points at
     * Beasiswa Saya, where the mentee opens one Jalur.
     */
    public function routeName(): string
    {
        return match ($this) {
            self::Landing => 'home',
            self::Scholarships => 'scholarships.index',
            self::Profiling => 'profiling',
            self::Recommendation => 'scholarships.index',
            self::Dashboard, self::Berkas => 'dashboard',
            self::DataHome => 'data.home',
            self::KenaliDiri => 'journey.index',
            self::Roadmap, self::Module => 'dashboard',
            self::Tracker, self::Jalur => 'scholarships.tracker',
            self::Events => 'events.index',
            self::Tryout => 'tryout.index',
            self::Iq => 'iq.index',
            self::Practice => 'practice.index',
            self::Game => 'game.index',
            self::Pro => 'dashboard',
        };
    }
}
