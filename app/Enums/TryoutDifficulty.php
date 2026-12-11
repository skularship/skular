<?php

namespace App\Enums;

use App\Enums\Concerns\HasSelectOptions;
use Filament\Support\Contracts\HasLabel;

/**
 * Difficulty tier of a Try Out package (revisi 2026-12-11, Farhan): Easy, Medium, Pro, Max. The tiers follow the
 * plan ladder: Easy and Medium are open to every account, Pro packages are normally marked requires_pro, and Max is
 * shown on the Try Out page as "Segera hadir" (Skular rule: always show what is coming) and cannot be started while
 * config('tryout.difficulty.max_open') is false.
 */
enum TryoutDifficulty: string implements HasLabel
{
    use HasSelectOptions;

    case Easy = 'easy';
    case Medium = 'medium';
    case Pro = 'pro';
    case Max = 'max';

    /**
     * Get the label shown to mentees and admins.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Easy => 'Easy',
            self::Medium => 'Medium',
            self::Pro => 'Pro',
            self::Max => 'Max',
        };
    }

    /**
     * One short line about who the tier is for (shown under the tier heading).
     */
    public function description(): string
    {
        return match ($this) {
            self::Easy => 'Pemanasan. Format asli, soal lebih ramah. Skor disetarakan sementara ke Medium (perkiraan tim, belum dari data mentee).',
            self::Medium => 'Setara ujian asli rata-rata.',
            self::Pro => 'Lebih sulit dari rata-rata ujian asli. Buat yang ngejar skor tinggi. Skor disetarakan sementara ke Medium.',
            self::Max => 'Level tersulit, ikut paket Max.',
        };
    }

    /**
     * Pill variant of <x-ui.pill> for this tier.
     */
    public function pillVariant(): string
    {
        return match ($this) {
            self::Easy => 'success',
            self::Medium => 'info',
            self::Pro => 'peach',
            self::Max => 'warning',
        };
    }

    /**
     * Whether packages of this tier may be started now (Max stays locked until the team opens it).
     */
    public function isOpen(): bool
    {
        return $this !== self::Max || (bool) config('tryout.difficulty.max_open', false);
    }
}
