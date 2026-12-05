<?php

namespace App\Support;

/**
 * The main menus of the mentee app, shared by the sidebar and the phone bottom bar. Revisi 2026-12-05: Daftar
 * (the path per scholarship), Beasiswa (find, choose and track), Latihan (Try Out, Tes IQ and later tests per
 * scholarship), Game (short learning games), Toko (Pro plans; only while Premium is switched on) and Pengaturan
 * (Profil Diri, CV, account and help). Phones show the five links marked "phone" in the bottom bar; the rest
 * stays in the drawer.
 */
class MainNavigation
{
    /**
     * Get the menus in display order; "pattern" lists the route names that light a menu up.
     *
     * @return array<int, array{key: string, route: string, label: string, icon: string, grad: string, pattern: array<int, string>, phone: bool}>
     */
    public static function links(): array
    {
        $links = [
            [
                'key' => 'daftar',
                'route' => 'dashboard',
                'label' => __('Daftar'),
                'icon' => 'map',
                'grad' => 'sk-grad-sunrise',
                'pattern' => ['dashboard', 'journey.*', 'jalur.*', 'checklist.*'],
                'phone' => true,
            ],
            [
                'key' => 'beasiswa',
                'route' => 'scholarships.index',
                'label' => __('Beasiswa'),
                'icon' => 'academic-cap',
                'grad' => 'sk-grad-ocean',
                'pattern' => ['scholarships.*', 'profiling.recommendation', 'twibbon.*'],
                'phone' => true,
            ],
            [
                'key' => 'latihan',
                'route' => 'practice.index',
                'label' => __('Latihan'),
                'icon' => 'pencil-square',
                'grad' => 'sk-grad-leaf',
                'pattern' => ['practice.*', 'tryout.*', 'iq.*'],
                'phone' => true,
            ],
            [
                'key' => 'game',
                'route' => 'game.index',
                'label' => __('Game'),
                // Revisi 2026-12-06: a real game controller on a strong gradient (the light "dawn" wash hid the icon).
                'icon' => 'gamepad',
                'grad' => 'sk-grad-berry',
                'pattern' => ['game.*'],
                'phone' => true,
            ],
        ];

        if (config('pricing.enabled')) {
            $links[] = [
                'key' => 'toko',
                'route' => 'premium',
                'label' => __('Toko'),
                'icon' => 'shopping-bag',
                'grad' => 'sk-grad-coral',
                'pattern' => ['premium', 'payment.*'],
                // Revisi 2026-12-05 (Farhan): Toko is in the phone bottom bar too (six items while Toko is on).
                'phone' => true,
            ];
        }

        $links[] = [
            'key' => 'pengaturan',
            'route' => 'settings.hub',
            'label' => __('Pengaturan'),
            'icon' => 'cog-6-tooth',
            'grad' => 'sk-grad-night',
            'pattern' => ['settings.hub', 'profile.self', 'profiling', 'cv.show', 'profile.edit', 'security.edit', 'events.*', 'vault.*', 'guide.index', 'support.index'],
            'phone' => true,
        ];

        return $links;
    }

    /**
     * Get the links of the phone bottom bar (five, or six while Toko is on).
     *
     * @return array<int, array{key: string, route: string, label: string, icon: string, grad: string, pattern: array<int, string>, phone: bool}>
     */
    public static function phoneLinks(): array
    {
        return array_values(array_filter(self::links(), fn (array $link): bool => $link['phone']));
    }
}
