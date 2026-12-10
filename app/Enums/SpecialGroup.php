<?php

namespace App\Enums;

use App\Enums\Concerns\HasSelectOptions;
use Filament\Support\Contracts\HasLabel;

/**
 * Groups a scholarship is only for (`scholarships.special_groups`, revisi 2026-12-10), e.g. a scholarship for santri
 * or for students from Papua. Only exclusive limits belong here: an affirmation lane next to a general lane is not
 * one. Skular does not ask mentees about these (several are sensitive personal data), so matching only explains the
 * limit and never calls such a scholarship "Sangat Cocok".
 */
enum SpecialGroup: string implements HasLabel
{
    use HasSelectOptions;

    case Santri = 'santri';
    case Papua = 'papua';
    case Daerah3T = 'daerah_3t';
    case Disabilitas = 'disabilitas';
    case Yatim = 'yatim';
    case Hafiz = 'hafiz';
    case AnakGuru = 'anak_guru';
    case AnakTniPolri = 'anak_tni_polri';
    case Atlet = 'atlet';

    /**
     * Get the Indonesian label shown to mentees and in the Filament admin.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Santri => 'Santri',
            self::Papua => 'Putra-putri Papua',
            self::Daerah3T => 'Siswa daerah 3T',
            self::Disabilitas => 'Penyandang disabilitas',
            self::Yatim => 'Yatim / piatu',
            self::Hafiz => 'Penghafal Al-Qur\'an',
            self::AnakGuru => 'Anak guru',
            self::AnakTniPolri => 'Anak TNI / Polri',
            self::Atlet => 'Atlet berprestasi',
        };
    }

    /**
     * Keep only known group values, without duplicates.
     *
     * @param  iterable<int, mixed>|null  $values
     * @return list<self>
     */
    public static function sanitize(?iterable $values): array
    {
        $groups = [];

        foreach ($values ?? [] as $value) {
            $group = is_string($value) ? self::tryFrom($value) : ($value instanceof self ? $value : null);

            if ($group !== null && ! in_array($group, $groups, true)) {
                $groups[] = $group;
            }
        }

        return $groups;
    }
}
