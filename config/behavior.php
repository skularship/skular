<?php

/*
|--------------------------------------------------------------------------
| Behaviour tracking (revisi 2026-12-05)
|--------------------------------------------------------------------------
|
| First-party page-view tracking for the Super Admin "Perilaku Pengguna" page
| (BehaviorTrackerInterface, BehaviorAnalyticsServiceInterface). No IP, no
| third-party tools, no extra cookie: the visit id lives in the session.
| Listed in the Kebijakan Privasi ("Aktivitas di Skular").
|
*/

return [
    'enabled' => (bool) env('BEHAVIOR_TRACKING', true),

    // Rows older than this are removed by `php artisan behavior:prune` (daily).
    'retention_days' => (int) env('BEHAVIOR_RETENTION_DAYS', 395),

    // Visible time per page is capped so a forgotten tab does not skew averages.
    'max_duration_seconds' => 1800,

    // Paths never recorded (prefix match).
    'excluded_prefixes' => ['admin', 'livewire', 'build', 'storage', 'up', 'health', 'perilaku', 'tryout-media', 'games/', 'filament'],

    // Referrer host fragment => source label. First match wins; unknown hosts are "lainnya:host".
    'sources' => [
        'instagram' => 'instagram',
        'tiktok' => 'tiktok',
        'youtube' => 'youtube',
        'youtu.be' => 'youtube',
        'facebook' => 'facebook',
        'fb.' => 'facebook',
        'twitter' => 'x',
        't.co' => 'x',
        'x.com' => 'x',
        'linkedin' => 'linkedin',
        'lnkd.in' => 'linkedin',
        'whatsapp' => 'whatsapp',
        'wa.me' => 'whatsapp',
        't.me' => 'telegram',
        'telegram' => 'telegram',
        'google' => 'google',
        'bing' => 'bing',
        'duckduckgo' => 'duckduckgo',
        'yahoo' => 'yahoo',
        'chatgpt' => 'chatgpt',
        'perplexity' => 'perplexity',
        'mail.' => 'email',
    ],

    // Route names (prefix) that count as the purchase page in the funnel.
    'purchase_routes' => ['premium', 'payment.'],
];
