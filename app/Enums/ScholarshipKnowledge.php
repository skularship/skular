<?php

namespace App\Enums;

use App\Enums\Concerns\HasSelectOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Admin-only stage of a scholarship's preparation content (never shown to mentees):
 * Info = the team only entered the facts; special steps come from the AI analysis started by the first mentee who
 * picks it. Learned = the product team wrote or checked the steps; the AI never touches it again.
 */
enum ScholarshipKnowledge: string implements HasColor, HasLabel
{
    use HasSelectOptions;

    case Info = 'info';
    case Learned = 'learned';

    /**
     * Get the Indonesian label shown in the Filament admin.
     *
     * @return string Human readable label.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Info => 'Hanya informasi',
            self::Learned => 'Sudah dipelajari',
        };
    }

    /**
     * Get the Filament color used for badges of this case.
     *
     * @return string Filament color name.
     */
    public function getColor(): string
    {
        return match ($this) {
            self::Info => 'warning',
            self::Learned => 'success',
        };
    }
}
