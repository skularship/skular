<?php

namespace App\Enums;

use App\Enums\Concerns\HasSelectOptions;
use Filament\Support\Contracts\HasLabel;

/**
 * Kind of campus (data beasiswa 2026-12-08): the mentee's campus now, or the one they aim for when not in college
 * yet (`users.campus_type`), and the kinds a scholarship accepts (`scholarships.campus_types`, empty = every kind).
 * "Belum" is only a mentee answer.
 */
enum CampusType: string implements HasLabel
{
    use HasSelectOptions;

    case Negeri = 'negeri';
    case Swasta = 'swasta';
    case LuarNegeri = 'luar_negeri';
    case Belum = 'belum';

    /**
     * Get the Indonesian label shown to mentees and in the Filament admin.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Negeri => 'Negeri (PTN)',
            self::Swasta => 'Swasta (PTS)',
            self::LuarNegeri => 'Kampus luar negeri',
            self::Belum => 'Belum kuliah / belum tahu',
        };
    }

    /**
     * The kinds a scholarship can limit itself to, as value => label.
     *
     * @return array<string, string>
     */
    public static function scholarshipOptions(): array
    {
        return array_diff_key(self::options(), [self::Belum->value => true]);
    }

    /**
     * Keep only the kinds a scholarship can accept, without duplicates.
     *
     * @param  array<int, mixed>|null  $values
     * @return list<string>
     */
    public static function sanitize(?array $values): array
    {
        $known = array_keys(self::scholarshipOptions());

        return array_values(array_unique(array_filter($values ?? [], fn (mixed $value): bool => is_string($value) && in_array($value, $known, true))));
    }
}
