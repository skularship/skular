<?php

/*
|--------------------------------------------------------------------------
| Pengaturan Situs (revisi 2026-12-05)
|--------------------------------------------------------------------------
|
| Admin Product changes the settings listed in App\Support\SiteSettings\SettingRegistry from /admin without code.
| Money settings wait for the double approval: this many different approvers (Super Admin or Co-Admin, never the
| proposer) must approve before the change takes effect, capped by the approvers that exist: with one Super Admin and
| no Co-Admin yet one approval is enough, and it becomes two as soon as a second approver is added (Farhan's decision
| 2026-12-05). These values are not editable from the admin themselves.
|
*/

return [
    'money_approvals' => max(1, (int) env('SITE_SETTINGS_MONEY_APPROVALS', 2)),

    // A money proposal needs a reason of at least this many characters.
    'reason_min_chars' => 10,

    // Pengaturan Situs shows a dot on settings changed within this many days (revisi 2026-12-11).
    'recent_days' => 7,

    'cache_key' => 'site_settings.overrides.v1',
];
