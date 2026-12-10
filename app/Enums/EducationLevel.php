<?php

namespace App\Enums;

use App\Enums\Concerns\HasSelectOptions;
use Filament\Support\Contracts\HasLabel;

/**
 * Education levels used for the mentee profile (current and target level) and scholarship requirements.
 */
enum EducationLevel: string implements HasLabel
{
    use HasSelectOptions;

    case SMP = 'SMP';
    case SMA = 'SMA';
    case SMK = 'SMK';
    case D3 = 'D3';
    case D4 = 'D4';
    case S1 = 'S1';
    case S2 = 'S2';
    case S3 = 'S3';

    /**
     * Get the Indonesian label shown to mentees and in the Filament admin.
     *
     * @return string Human readable label.
     */
    public function getLabel(): string
    {
        return strtoupper($this->value);
    }

    /**
     * Get the scholarship levels a mentee at this education level is eligible for.
     *
     * @return array<int, self>
     */
    public function matchingLevels(): array
    {
        return match ($this) {
            // Keputusan Farhan 2026-12-08: SMP students (scholarships for SMP or to continue to SMA).
            self::SMP => [self::SMP],
            self::SMA, self::SMK => [self::SMA, self::SMK],
            self::D3, self::D4 => [self::D3, self::D4],
            self::S1 => [self::S1],
            self::S2, self::S3 => [self::S2],
        };
    }

    /**
     * Whether a student at this level has report grades (rapor) instead of an IPK.
     */
    public function isSchool(): bool
    {
        return in_array($this, [self::SMP, self::SMA, self::SMK], true);
    }

    /**
     * Get the raw scholarship level values this education level is eligible for.
     *
     * @return array<int, string>
     */
    public function matchingLevelValues(): array
    {
        return array_map(fn (self $level): string => $level->value, $this->matchingLevels());
    }
}
