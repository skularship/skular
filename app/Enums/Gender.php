<?php

namespace App\Enums;

use App\Enums\Concerns\HasSelectOptions;
use Filament\Support\Contracts\HasLabel;

/**
 * Gender a scholarship is limited to (`scholarships.gender`, null = everyone) and the mentee's optional answer in
 * profiling (`users.gender`, null = not answered). Revisi 2026-12-09: some scholarships are for women only.
 */
enum Gender: string implements HasLabel
{
    use HasSelectOptions;

    case Perempuan = 'perempuan';
    case LakiLaki = 'laki_laki';

    /**
     * Get the Indonesian label shown to mentees and in the Filament admin.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Perempuan => 'Perempuan',
            self::LakiLaki => 'Laki-laki',
        };
    }
}
