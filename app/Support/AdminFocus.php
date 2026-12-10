<?php

namespace App\Support;

use App\Enums\AdminRole;
use App\Models\User;
use Filament\Navigation\NavigationGroup;

/**
 * Which admin view (CEO, Teknis, Konten & QC) an admin is working in, and the menu groups that view needs
 * (keputusan Farhan 2026-12-08, objektif 6 "hanya menampilkan yang dibutuhkan role"). The dashboard switches the view;
 * the left menu then only shows the groups of that view. Super Admin can open "Semua menu" (?menu=semua) and go back
 * with ?menu=ringkas. Hidden menus are never a permission: every URL still follows the role's Shield permissions.
 */
final class AdminFocus
{
    /**
     * Views, the roles that may open them and the menu groups each one shows (ungrouped items always show).
     *
     * @var array<string, array{label: string, roles: list<string>, groups: list<string>}>
     */
    public const VIEWS = [
        // Farhan: angka inti, uang + persetujuan, marketing (lonceng, event, landing, testimoni), keluhan.
        'ceo' => [
            'label' => 'CEO',
            'roles' => [AdminRole::SuperAdmin->value, AdminRole::CoAdmin->value],
            'groups' => ['Toko & Diamond', 'Pengaturan Situs', 'Lonceng & Event', 'Landing & Bantuan', 'Pemantauan Mentee'],
        ],
        // Rafi: akun, operasional (error, sinkron), pembayaran teknis, tiket bug, persetujuan pengaturan uang.
        'teknis' => [
            'label' => 'Teknis',
            'roles' => [AdminRole::SuperAdmin->value, AdminRole::CoAdmin->value],
            'groups' => ['Administrasi Sistem', 'Toko & Diamond', 'Pemantauan Mentee', 'Pengaturan Situs'],
        ],
        // Aqilah (Admin Product/Staff): QC beasiswa, bank soal, konten mentee, aduan.
        'konten' => [
            'label' => 'Konten & QC',
            'roles' => [AdminRole::SuperAdmin->value, AdminRole::CoAdmin->value, AdminRole::AdminProduct->value, AdminRole::StaffDivisi->value, AdminRole::StaffModul->value],
            'groups' => ['Beasiswa', 'Latihan', 'Game', 'Landing & Bantuan', 'Lonceng & Event', 'Pemantauan Mentee', 'Pengaturan Situs'],
        ],
    ];

    private const SESSION_VIEW = 'admin_focus.view';

    private const SESSION_ALL = 'admin_focus.all';

    /**
     * Views the admin may open, in VIEWS order.
     *
     * @return list<string>
     */
    public static function views(?User $user): array
    {
        if (! $user instanceof User) {
            return [];
        }

        return array_values(array_filter(
            array_keys(self::VIEWS),
            fn (string $view): bool => $user->hasAnyRole(self::VIEWS[$view]['roles']),
        ));
    }

    /**
     * The view the admin works in: the requested one when allowed (then remembered), else the remembered one, else
     * the first view of their role.
     *
     * @param  string|null  $requested  ?tampilan= value, when the page has one.
     * @return string ceo | teknis | konten.
     */
    public static function current(?User $user, ?string $requested = null): string
    {
        $allowed = self::views($user);

        if ($requested !== null && in_array($requested, $allowed, true)) {
            session()->put(self::SESSION_VIEW, $requested);

            return $requested;
        }

        $remembered = session(self::SESSION_VIEW);

        if (is_string($remembered) && in_array($remembered, $allowed, true)) {
            return $remembered;
        }

        return $allowed[0] ?? 'konten';
    }

    /**
     * Whether a Super Admin asked for every menu (?menu=semua, back with ?menu=ringkas).
     */
    public static function showsAll(?User $user): bool
    {
        if (! $user instanceof User || ! $user->hasRole(AdminRole::SuperAdmin->value)) {
            return false;
        }

        $asked = request()->query('menu');

        if ($asked === 'semua' || $asked === 'ringkas') {
            session()->put(self::SESSION_ALL, $asked === 'semua');
        }

        return (bool) session(self::SESSION_ALL, false);
    }

    /**
     * Keep the groups of the current view (plus ungrouped items and the group of the open page). Admins with one
     * view (Admin Product, Staff) are not narrowed: their Shield permissions already cut the menu to their job
     * (e.g. Admin Product still needs Tukar Diamond in Toko & Diamond).
     *
     * @param  array<NavigationGroup>  $groups  The built navigation.
     * @return array<NavigationGroup>
     */
    public static function filter(array $groups, ?User $user): array
    {
        if (! $user instanceof User || count(self::views($user)) < 2 || self::showsAll($user)) {
            return $groups;
        }

        $keep = self::VIEWS[self::current($user)]['groups'];

        return array_values(array_filter(
            $groups,
            fn (NavigationGroup $group): bool => blank($group->getLabel()) || in_array($group->getLabel(), $keep, true) || $group->isActive(),
        ));
    }
}
