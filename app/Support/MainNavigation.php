<?php

namespace App\Support;

/**
 * The three main menus of the mentee app (revisi 2026-12-04, Duolingo style), shared by the sidebar and the phone
 * bottom bar: Daftar (the five-Langkah path), Beasiswa (find, choose and track scholarships) and Pengaturan
 * (Profil Diri, CV, extra practice, account and help).
 */
class MainNavigation
{
    /**
     * Get the menus in display order; "pattern" lists the route names that light a menu up.
     *
     * @return array<int, array{key: string, route: string, label: string, icon: string, grad: string, pattern: array<int, string>}>
     */
    public static function links(): array
    {
        return [
            [
                'key' => 'daftar',
                'route' => 'dashboard',
                'label' => __('Daftar'),
                'icon' => 'map',
                'grad' => 'sk-grad-sunrise',
                'pattern' => ['dashboard', 'journey.*', 'jalur.esai'],
            ],
            [
                'key' => 'beasiswa',
                'route' => 'scholarships.index',
                'label' => __('Beasiswa'),
                'icon' => 'academic-cap',
                'grad' => 'sk-grad-ocean',
                'pattern' => ['scholarships.*', 'profiling.recommendation', 'jalur.show', 'jalur.berkas', 'jalur.tes', 'checklist.*', 'twibbon.*'],
            ],
            [
                'key' => 'pengaturan',
                'route' => 'settings.hub',
                'label' => __('Pengaturan'),
                'icon' => 'cog-6-tooth',
                'grad' => 'sk-grad-coral',
                'pattern' => ['settings.hub', 'profile.self', 'profiling', 'cv.show', 'profile.edit', 'security.edit', 'tryout.*', 'iq.*', 'events.*', 'vault.*', 'payment.*', 'guide.index', 'support.index'],
            ],
        ];
    }
}
