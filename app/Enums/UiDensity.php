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
     * Value written to <html data-density> while the mentee never picked a size (revisi 2026-12-06): small on phones,
     * normal on wider screens (app.css). Not a stored value.
     */
    public const AUTO = 'auto';

    /**
     * Get the value written to <html data-density> for a user. A mentee who never picked a size gets "auto" (small on
     * phones); a stored Kecil/Besar from before the choice was recorded still counts as picked. Guests get "normal".
     *
     * @param  User|null  $user  The signed-in user, if any.
     */
    public static function forUser(?User $user): string
    {
        if ($user === null) {
            return self::Normal->value;
        }

        $density = self::tryFrom((string) ($user->ui_density ?? '')) ?? self::Normal;

        return $density === self::Normal && $user->ui_density_chosen_at === null ? self::AUTO : $density->value;
    }
}
