<?php

namespace App\Enums;

use App\Enums\Concerns\HasSelectOptions;
use Filament\Support\Contracts\HasLabel;

/**
 * Whether a scholarship may be held together with another scholarship (`scholarships.double_funding`, permintaan
 * Farhan 2026-12-11). Null = the source does not say. Only what the official source states is stored.
 */
enum DoubleFunding: string implements HasLabel
{
    use HasSelectOptions;

    case Boleh = 'boleh';
    case TidakBoleh = 'tidak_boleh';

    /**
     * Get the Indonesian label shown to mentees and in the Filament admin.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Boleh => 'Boleh double funding',
            self::TidakBoleh => 'Tidak boleh double funding',
        };
    }

    /**
     * One short line for the mentee.
     */
    public function line(): string
    {
        return match ($this) {
            self::Boleh => 'Boleh diterima bersamaan dengan beasiswa lain.',
            self::TidakBoleh => 'Tidak boleh sambil menerima beasiswa lain.',
        };
    }
}
