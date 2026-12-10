<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Premium switch
    |--------------------------------------------------------------------------
    |
    | Off by default: while false, /premium returns 404 and the landing price
    | section, dashboard card and sidebar link stay hidden. Turn on (PREMIUM_ENABLED=true)
    | only after the Pro features exist and Midtrans keys are set.
    |
    */

    'enabled' => (bool) env('PREMIUM_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Launching promo
    |--------------------------------------------------------------------------
    |
    | Products with a price_launching use it until this moment (ISO 8601, e.g.
    | 2026-12-15T23:59:00+07:00). Leave empty to switch the promo off: every plan
    | then sells at its normal price. The end date must be a real one, because
    | the Premium page shows it to visitors.
    |
    */

    'launching_until' => env('PRICING_LAUNCHING_UNTIL'),

    // Keputusan Farhan 2026-12-08: a Pro order never goes below this after referral + voucher + Lucky Draw stack
    // (closing target Rp25.000-75.000). Checked on the server (CheckoutService::start()) and shown in Toko.
    'min_pro_price' => (int) env('PRICING_MIN_PRO_PRICE', 25000),

    /*
    |--------------------------------------------------------------------------
    | Default plan
    |--------------------------------------------------------------------------
    |
    | Product code preselected on the Premium page and the landing price cards.
    |
    */

    'default_plan' => 'pro_12bln',

    /*
    |--------------------------------------------------------------------------
    | Social proof
    |--------------------------------------------------------------------------
    |
    | The Toko page says "N+ pejuang beasiswa" only once at least this many
    | verified accounts exist, so a young product never shows a small number.
    |
    */

    'social_proof_min' => (int) env('PRICING_SOCIAL_PROOF_MIN', 100),
];
