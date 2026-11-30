<?php

namespace App\Enums;

use App\Enums\Concerns\HasSelectOptions;
use Filament\Support\Contracts\HasLabel;

/**
 * The guided product tours of the mentee journey, in journey order:
 * landing → Info Beasiswa → profiling → recommendation → dashboard → roadmap → module → Beasiswa Saya, plus Event, Try Out and Tes IQ.
 */
enum ProductTour: string implements HasLabel
{
    use HasSelectOptions;

    case Landing = 'landing';
    case Scholarships = 'scholarships';
    case Profiling = 'profiling';
    case Recommendation = 'recommendation';
    case Dashboard = 'dashboard';
    case Roadmap = 'roadmap';
    case Module = 'module';
    case Tracker = 'tracker';
    case Events = 'events';
    case Tryout = 'tryout';
    case Iq = 'iq';

    /**
     * Get the Indonesian label shown on the Panduan page.
     *
     * @return string Human readable label.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Landing => 'Kenalan sama Skular',
            self::Scholarships => 'Kepoin info beasiswa',
            self::Profiling => 'Lengkapi Profil Diri',
            self::Recommendation => 'Pilih beasiswa yang pas',
            self::Dashboard => 'Kenali ruang belajarmu',
            self::Roadmap => 'Ikuti Daftar modul',
            self::Module => 'Gas praktik sampai Checkpoint',
            self::Tracker => 'Daftar & update hasilmu',
            self::Events => 'Ikutan event Skular',
            self::Tryout => 'Simulasi Try Out IELTS',
            self::Iq => 'Coba Tes IQ Latihan',
        };
    }

    /**
     * Get the one-line summary of this stage shown on the Panduan page.
     */
    public function summary(): string
    {
        return match ($this) {
            self::Landing => 'Intip apa aja yang ada di Skular dan cek kesiapanmu lewat Profiling Kilat sebelum daftar akun.',
            self::Scholarships => 'Cek semua beasiswa yang lagi buka, filter sesukamu, atau minta Skular carikan yang paling cocok.',
            self::Profiling => 'Jawab 8 pertanyaan singkat soal jenjang, usia, IPK, dan rencana studimu di halaman Profil Diri.',
            self::Recommendation => 'Pilih maksimal 5 beasiswa yang paling pas, lalu tandai satu sebagai fokus utamamu.',
            self::Dashboard => 'Pantau progres belajarmu, cek label evaluasi AI, dan lihat langkah paling penting selanjutnya.',
            self::Roadmap => 'Cicil modul di fase aktif secara berurutan. Fase berikutnya auto kebuka begitu fase ini kelar.',
            self::Module => 'Pembukaan singkat, langsung Praktik ditemani contekan materi & feedback AI, Quick Question, lalu Checkpoint.',
            self::Tracker => 'Simpan bukti submit pendaftaran, catat hasil pengumuman, dan bikin twibbon keren kalau lolos!',
            self::Events => 'Daftar webinar, kelas intensif, atau sesi mentoring sekali klik. Link acara muncul H-1 plus pengingat email.',
            self::Tryout => 'Ukur kemampuan bahasa Inggrismu lewat Listening, Reading, Writing, dan Speaking. Band estimasi bisa dicek gratis.',
            self::Iq => 'Latihan soal Numerik, Visuospasial, Verbal, Logika, dan Teks berwaktu. Ini latihan mandiri, bukan tes IQ resmi.',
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
            self::Roadmap => 'map',
            self::Module => 'book-open',
            self::Tracker => 'document-arrow-up',
            self::Events => 'video-camera',
            self::Tryout => 'academic-cap',
            self::Iq => 'light-bulb',
        };
    }

    /**
     * Get the named route where this tour runs, used by "Ulangi tur".
     *
     * The module tour runs inside any module, so it points at the roadmap
     * where the mentee picks the module to open.
     */
    public function routeName(): string
    {
        return match ($this) {
            self::Landing => 'home',
            self::Scholarships => 'scholarships.index',
            self::Profiling => 'profiling',
            self::Recommendation => 'profiling.recommendation',
            self::Dashboard => 'dashboard',
            self::Roadmap, self::Module => 'roadmap.show',
            self::Tracker => 'scholarships.tracker',
            self::Events => 'events.index',
            self::Tryout => 'tryout.index',
            self::Iq => 'iq.index',
        };
    }
}
