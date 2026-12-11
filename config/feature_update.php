<?php

/**
 * The LAST feature change in Skular (revisi 2026-12-10, Farhan: "setiap ada update/perubahan fitur kasih dot merah,
 * ONLY LAST CHANGE aja, gak numpuk"). One entry only: every release that changes what mentees see replaces it with a
 * new key, so the old dot disappears and only the newest one shows (App\Support\FeatureUpdate,
 * <x-ui.feature-dot>). The dot sits on the main menu item `nav` (App\Support\MainNavigation key) until the mentee
 * opens that menu, or until `until` (WIB) has passed.
 */
return [
    'key' => env('FEATURE_UPDATE_KEY', '2026-12-11-negara-double-funding-disabilitas'),
    'nav' => 'beasiswa',
    'title' => 'Baru: filter negara tujuan, beasiswa daerah, disabilitas, dan double funding',
    'until' => '2026-12-31',
];
