<?php

/*
|--------------------------------------------------------------------------
| Sinkron ke dashboard.skularship.com (revisi 2026-12-06)
|--------------------------------------------------------------------------
|
| SkularDashboardSyncInterface sends short events to the team dashboard
| (repo skular-dashboard, POST /api/ingest): visit, signup, activated,
| purchase, plus a daily snapshot. No name, email or phone: user ids and
| visit ids are hashed with hash_salt. Sync is off until url + key are set.
| The key (skw_...) is made by the CEO in the dashboard (Pengguna &
| pembelian -> Hubungkan website) and lives only in the server env.
|
*/

return [
    'url' => rtrim((string) env('SKULAR_DASHBOARD_URL', ''), '/'),

    'key' => (string) env('SKULAR_DASHBOARD_KEY', ''),

    // Address the "Insight lengkap" admin menu opens (revisi 2026-12-07); defaults to the sync url.
    'public_url' => rtrim((string) env('SKULAR_DASHBOARD_PUBLIC_URL', env('SKULAR_DASHBOARD_URL', 'https://dashboard.skularship.com')), '/'),

    'hash_salt' => (string) env('SKULAR_HASH_SALT', ''),

    // The dashboard accepts at most 500 events per request.
    'batch_size' => 500,

    // Each run re-reads this many minutes before the last cursor; the dashboard drops duplicate ids.
    'overlap_minutes' => 15,

    'timeout_seconds' => 8,
];
