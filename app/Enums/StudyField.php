<?php

namespace App\Enums;

use App\Enums\Concerns\HasSelectOptions;
use Filament\Support\Contracts\HasLabel;

/**
 * Rumpun jurusan (data beasiswa 2026-12-08): the mentee's study field (`users.study_field`, current or planned) and
 * the fields a scholarship accepts (`scholarships.study_fields`, empty = every field). Fixed on purpose so the
 * research AI can map "STEM only" or "khusus jurusan pendidikan" onto it.
 */
enum StudyField: string implements HasLabel
{
    use HasSelectOptions;

    case Sains = 'sains';
    case Teknologi = 'teknologi';
    case Teknik = 'teknik';
    case Kesehatan = 'kesehatan';
    case Pertanian = 'pertanian';
    case EkonomiBisnis = 'ekonomi_bisnis';
    case SosialHukum = 'sosial_hukum';
    case Humaniora = 'humaniora';
    case Pendidikan = 'pendidikan';
    case Agama = 'agama';
    case SeniDesain = 'seni_desain';

    /**
     * Get the Indonesian label shown to mentees and in the Filament admin.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Sains => 'Sains (MIPA)',
            self::Teknologi => 'Teknologi & komputer',
            self::Teknik => 'Teknik',
            self::Kesehatan => 'Kesehatan',
            self::Pertanian => 'Pertanian & lingkungan',
            self::EkonomiBisnis => 'Ekonomi & bisnis',
            self::SosialHukum => 'Sosial, hukum & politik',
            self::Humaniora => 'Bahasa & humaniora',
            self::Pendidikan => 'Pendidikan',
            self::Agama => 'Agama',
            self::SeniDesain => 'Seni & desain',
        };
    }

    /**
     * Example majors, so the mentee recognises their rumpun.
     */
    public function examples(): string
    {
        return match ($this) {
            self::Sains => 'Matematika, Fisika, Kimia, Biologi, Statistika',
            self::Teknologi => 'Informatika, Sistem Informasi, Data Science',
            self::Teknik => 'Sipil, Mesin, Elektro, Industri, Arsitektur',
            self::Kesehatan => 'Kedokteran, Keperawatan, Farmasi, Gizi, Kesmas',
            self::Pertanian => 'Agroteknologi, Kehutanan, Kelautan, Lingkungan',
            self::EkonomiBisnis => 'Manajemen, Akuntansi, Ekonomi, Bisnis',
            self::SosialHukum => 'Hukum, HI, Ilmu Politik, Komunikasi, Psikologi',
            self::Humaniora => 'Sastra, Bahasa, Sejarah, Filsafat',
            self::Pendidikan => 'Keguruan, PGSD, Pendidikan Bahasa',
            self::Agama => 'Studi Islam, Teologi, Ekonomi Syariah',
            self::SeniDesain => 'DKV, Seni Rupa, Musik, Film',
        };
    }

    /**
     * The fields usually meant by "STEM".
     *
     * @return list<self>
     */
    public static function stem(): array
    {
        return [self::Sains, self::Teknologi, self::Teknik];
    }

    /**
     * Keep only known values, without duplicates.
     *
     * @param  array<int, mixed>|null  $values
     * @return list<string>
     */
    public static function sanitize(?array $values): array
    {
        $known = array_map(fn (self $field): string => $field->value, self::cases());

        return array_values(array_unique(array_filter($values ?? [], fn (mixed $value): bool => is_string($value) && in_array($value, $known, true))));
    }
}
