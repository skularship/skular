<?php

namespace App\Enums;

use App\Enums\Concerns\HasSelectOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * How much of the study a scholarship pays for (Pendanaan). Kept apart from the study destination
 * (`scholarships.scope`, dalam/luar negeri) since revisi 2026-12-05.
 */
enum FundingType: string implements HasColor, HasLabel
{
    use HasSelectOptions;

    case Penuh = 'penuh';
    case Parsial = 'parsial';
    case Tunjangan = 'tunjangan';

    /**
     * Get the Indonesian label shown to mentees and in the Filament admin.
     *
     * @return string Human readable label.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Penuh => 'Pendanaan penuh',
            self::Parsial => 'Pendanaan parsial',
            self::Tunjangan => 'Tunjangan saja',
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
            self::Penuh => 'success',
            self::Parsial => 'info',
            self::Tunjangan => 'gray',
        };
    }

    /**
     * Rank used by "Benefit terbesar" when no rupiah estimate was entered (higher is bigger).
     */
    public function rank(): int
    {
        return match ($this) {
            self::Penuh => 3,
            self::Parsial => 2,
            self::Tunjangan => 1,
        };
    }

    /**
     * Map a legacy funding value stored in `scholarships.scope` to this enum.
     *
     * @param  string|null  $scope  Raw scope value.
     */
    public static function fromLegacyScope(?string $scope): ?self
    {
        return match ($scope) {
            'Penuh' => self::Penuh,
            'Parsial' => self::Parsial,
            'Tunjangan saja' => self::Tunjangan,
            default => null,
        };
    }
}
