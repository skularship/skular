<?php

namespace App\Enums;

use App\Models\User;

/**
 * Text size of the mentee app (users.ui_density), set with the slider in Pengaturan and Profil Diri. The layout
 * writes it to <html data-density>, and app.css scales the root font size: clearly small or clearly big, never a
 * size in between (revisi 2026-12-05).
 */
enum UiDensity: string
{
    case Compact = 'compact';
    case Normal = 'normal';
    case Large = 'large';

    /**
     * Get the label under the slider.
     */
    public function label(): string
    {
        return match ($this) {
            self::Compact => __('Kecil'),
            self::Normal => __('Sedang'),
            self::Large => __('Besar'),
        };
    }

    /**
     * Get the value written to <html data-density> for a user (guests and unknown values get "normal").
     *
     * @param  User|null  $user  The signed-in user, if any.
     */
    public static function forUser(?User $user): string
    {
        return (self::tryFrom((string) ($user?->ui_density ?? '')) ?? self::Normal)->value;
    }
}
