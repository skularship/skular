<?php

namespace App\Enums;

use App\Enums\Concerns\HasSelectOptions;
use Filament\Support\Contracts\HasLabel;

/**
 * Kind of a special scholarship step (`scholarship_steps.kind`), matching a place on the Daftar path.
 */
enum ScholarshipStepKind: string implements HasLabel
{
    use HasSelectOptions;

    case Berkas = 'berkas';
    case Esai = 'esai';
    case Tes = 'tes';
    case Wawancara = 'wawancara';
    case Kirim = 'kirim';
    case Lainnya = 'lainnya';

    /**
     * Get the Indonesian label shown to mentees and in the Filament admin.
     *
     * @return string Human readable label.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Berkas => 'Berkas',
            self::Esai => 'Esai / motlet',
            self::Tes => 'Tes',
            self::Wawancara => 'Wawancara',
            self::Kirim => 'Kirim & pengumuman',
            self::Lainnya => 'Lainnya',
        };
    }

    /**
     * Icon name for `<x-icons.app-icon>`.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Berkas => 'document-text',
            self::Esai => 'pencil',
            self::Tes => 'language',
            self::Wawancara => 'chat-bubble-left-right',
            self::Kirim => 'paper-airplane',
            self::Lainnya => 'sparkles',
        };
    }
}
