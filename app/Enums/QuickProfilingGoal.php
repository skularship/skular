<?php

namespace App\Enums;

use App\Enums\Concerns\HasSelectOptions;
use Filament\Support\Contracts\HasLabel;

/**
 * The answer to the "apa yang mau kamu kejar?" question of Profiling Kilat. Revisi 2026-12-06 (tim product):
 * beasiswa SMA/SMK, D4/S1, S2, S3, and kompetisi. S2DalamNegeri and S2LuarNegeri stay only to read older answers.
 */
enum QuickProfilingGoal: string implements HasLabel
{
    use HasSelectOptions;

    case BeasiswaSma = 'beasiswa_sma';
    case BeasiswaS1 = 'beasiswa_s1';
    case BeasiswaS2 = 'beasiswa_s2';
    case BeasiswaS3 = 'beasiswa_s3';
    case Lomba = 'lomba';
    case S2DalamNegeri = 's2_dalam_negeri';
    case S2LuarNegeri = 's2_luar_negeri';

    /**
     * The options offered to mentees now.
     *
     * @return list<self>
     */
    public static function offered(): array
    {
        return [self::BeasiswaSma, self::BeasiswaS1, self::BeasiswaS2, self::BeasiswaS3, self::Lomba];
    }

    /**
     * Get the Indonesian label shown to mentees and in the Filament admin.
     *
     * @return string Human readable label.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::BeasiswaSma => 'Beasiswa SMA/SMK',
            self::BeasiswaS1 => 'Beasiswa D4/S1',
            self::BeasiswaS2 => 'Beasiswa S2',
            self::BeasiswaS3 => 'Beasiswa S3',
            self::Lomba => 'Kompetisi',
            self::S2DalamNegeri => 'S2 Dalam Negeri',
            self::S2LuarNegeri => 'S2 Luar Negeri',
        };
    }

    /**
     * Get the supporting helper text shown under the option label.
     */
    public function description(): string
    {
        return match ($this) {
            self::BeasiswaSma => 'Beasiswa untuk jenjang SMA atau SMK.',
            self::BeasiswaS1 => 'Beasiswa untuk jenjang D4 atau sarjana.',
            self::BeasiswaS2 => 'Beasiswa magister, dalam atau luar negeri.',
            self::BeasiswaS3 => 'Beasiswa doktoral, dalam atau luar negeri.',
            self::Lomba => 'Ikut kompetisi untuk menambah prestasi.',
            self::S2DalamNegeri => 'Melanjutkan magister di kampus Indonesia.',
            self::S2LuarNegeri => 'Melanjutkan magister di kampus luar negeri.',
        };
    }

    /**
     * Get the Heroicon name used on the selection card.
     */
    public function icon(): string
    {
        return match ($this) {
            self::BeasiswaSma => 'pencil-square',
            self::BeasiswaS1 => 'academic-cap',
            self::BeasiswaS2 => 'globe-alt',
            self::BeasiswaS3 => 'beaker',
            self::Lomba => 'trophy',
            self::S2DalamNegeri => 'flag',
            self::S2LuarNegeri => 'globe-alt',
        };
    }

    /**
     * The study level the goal aims at (1 = SMA/SMK, 2 = D4/S1, 3 = S2, 4 = S3), or null for a competition.
     */
    public function level(): ?int
    {
        return match ($this) {
            self::BeasiswaSma => 1,
            self::BeasiswaS1 => 2,
            self::BeasiswaS2, self::S2DalamNegeri, self::S2LuarNegeri => 3,
            self::BeasiswaS3 => 4,
            self::Lomba => null,
        };
    }
}
