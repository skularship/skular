<?php

namespace App\Enums;

use App\Enums\Concerns\HasSelectOptions;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Category of a mentee notification (bell at the top right).
 */
enum NoticeCategory: string implements HasColor, HasLabel
{
    use HasSelectOptions;

    case Event = 'event';
    case Promo = 'promo';
    case Feature = 'fitur';
    case Info = 'info';

    /**
     * Get the Indonesian label shown to mentees and in the Filament admin.
     *
     * @return string Human readable label.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Event => 'Event',
            self::Promo => 'Promo',
            self::Feature => 'Coba fitur baru',
            self::Info => 'Info',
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
            self::Event => 'info',
            self::Promo => 'warning',
            self::Feature => 'success',
            self::Info => 'gray',
        };
    }

    /**
     * Icon name for `<x-icons.app-icon>`.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Event => 'calendar-days',
            self::Promo => 'tag',
            self::Feature => 'sparkles',
            self::Info => 'megaphone',
        };
    }

    /**
     * Brand gradient utility of the icon tile.
     */
    public function gradient(): string
    {
        return match ($this) {
            self::Event => 'sk-grad-ocean',
            self::Promo => 'sk-grad-coral',
            self::Feature => 'sk-grad-leaf',
            self::Info => 'sk-grad-sunrise',
        };
    }
}
