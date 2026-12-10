<?php

namespace App\Enums;

use App\Enums\Concerns\HasSelectOptions;
use Filament\Support\Contracts\HasLabel;

/**
 * The answer to the "status kamu sekarang?" question of Profiling Kilat. Revisi 2026-12-06 (tim product):
 * SMA/SMK, D4/S1, S2, S3, Gap year. FreshGraduate and Worker stay only to read older answers (not offered).
 */
enum QuickProfilingStatus: string implements HasLabel
{
    use HasSelectOptions;

    case SMA = 'sma';
    case S1 = 's1';
    case S2 = 's2';
    case S3 = 's3';
    case GapYear = 'gap_year';
    case FreshGraduate = 'fresh_graduate';
    case Worker = 'worker';

    /**
     * The options offered to mentees now.
     *
     * @return list<self>
     */
    public static function offered(): array
    {
        return [self::SMA, self::S1, self::S2, self::S3, self::GapYear];
    }

    /**
     * Get the Indonesian label shown to mentees and in the Filament admin.
     *
     * @return string Human readable label.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::SMA => 'SMP/SMA/SMK',
            self::S1 => 'D4/S1',
            self::S2 => 'S2',
            self::S3 => 'S3',
            self::GapYear => 'Gap year',
            self::FreshGraduate => 'Fresh Graduate',
            self::Worker => 'Pekerja',
        };
    }

    /**
     * Get the supporting helper text shown under the option label.
     */
    public function description(): string
    {
        return match ($this) {
            self::SMA => 'Masih sekolah di SMP, SMA, atau SMK.',
            self::S1 => 'Sedang kuliah D4 atau S1.',
            self::S2 => 'Sedang kuliah magister.',
            self::S3 => 'Sedang menempuh doktoral.',
            self::GapYear => 'Lagi jeda sebelum lanjut studi.',
            self::FreshGraduate => 'Baru lulus dan belum menempuh jenjang berikutnya.',
            self::Worker => 'Sudah bekerja atau menekuni karier.',
        };
    }

    /**
     * Get the Heroicon name used on the selection card.
     */
    public function icon(): string
    {
        return match ($this) {
            self::SMA => 'academic-cap',
            self::S1 => 'book-open',
            self::S2 => 'building-library',
            self::S3 => 'beaker',
            self::GapYear => 'sparkles',
            self::FreshGraduate => 'sparkles',
            self::Worker => 'briefcase',
        };
    }
}
