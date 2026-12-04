<?php

namespace App\Enums;

use App\Enums\Concerns\HasSelectOptions;
use Filament\Support\Contracts\HasLabel;

/**
 * Roles of the Filament admin panel (spatie/laravel-permission via Shield).
 *
 * super_admin bypasses every policy; co_admin and staff_divisi only get the
 * permissions assigned by RoleSeeder. staff_modul gets panel access, and its
 * permissions are managed from the Shield role page. admin_product edits
 * mentee-visible content in place on the mentee pages (pencil and "+"),
 * see ContentOverrideService.
 */
enum AdminRole: string implements HasLabel
{
    use HasSelectOptions;

    case SuperAdmin = 'super_admin';
    case CoAdmin = 'co_admin';
    case StaffDivisi = 'staff_divisi';
    case StaffModul = 'staff_modul';
    case AdminProduct = 'admin_product';

    /**
     * Get the Indonesian label shown to mentees and in the Filament admin.
     *
     * @return string Human readable label.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::CoAdmin => 'Co-Admin',
            self::StaffDivisi => 'Staff Divisi',
            self::StaffModul => 'Staff Modul',
            self::AdminProduct => 'Admin Product',
        };
    }

    /**
     * Get every role name as a plain string list.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $role): string => $role->value, self::cases());
    }

    /**
     * Get the roles that may open the Filament panel.
     *
     * Admin Product works on the mentee pages (edit mode), not in /admin.
     *
     * @return array<int, string>
     */
    public static function panelValues(): array
    {
        return array_values(array_diff(self::values(), [self::AdminProduct->value]));
    }
}
