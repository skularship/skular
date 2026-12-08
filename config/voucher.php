<?php

/**
 * Vouchers (revisi 2026-12-06). Every discount is computed on the server from these numbers; the browser only sends
 * a voucher id or a code. Keep the percentages small: check the margin of each plan before raising them.
 */
return [
    // Smallest and largest discount any voucher may give (claimed codes are clamped too).
    'min_percent' => 5,
    'max_percent' => 15,

    // Lucky Draw at checkout (revisi 2026-12-06): an extra discount ("diskon tambahan") that stacks with a claimed
    // voucher and a referral code, meant to replace the launching campaign (leave PRICING_LAUNCHING_UNTIL empty).
    // Worst case per order = voucher max_percent, then this on what is left: check the plan margins.
    // Chances per day per account, and how long a win lasts.
    'spins_per_day' => 3,
    'spin_valid_hours' => 3,

    // Outcome weights of one spin (percent => weight; 0 = zonk). Most spins give a small discount.
    'spin_weights' => [
        0 => 35,
        5 => 30,
        7 => 15,
        10 => 12,
        12 => 5,
        15 => 3,
    ],

    // Pro nudge (revisi 2026-12-07): non-Pro mentees get a personal discount code every few minutes and after a
    // finished step (the full-screen celebration). Drawn on the server, capped per day; it behaves like a claimed
    // voucher (no stacking with referral, gacha still stacks). Check the plan margins before raising the weights.
    'nudge' => [
        'interval_minutes' => 7,
        'step_cooldown_minutes' => 2,
        'per_day' => 5,
        'valid_hours' => 24,
        'weights' => [
            5 => 30,
            7 => 30,
            8 => 18,
            10 => 14,
            12 => 6,
            15 => 2,
        ],
    ],

    // Surprise voucher (revisi 2026-12-06): once per account, when a non-Pro mentee taps the info on the referral or
    // discount-code field in Toko. Behaves like a claimed voucher. Check the plan margins before raising the weights.
    'surprise' => [
        'enabled' => true,
        'valid_hours' => 24,
        'weights' => [
            5 => 60,
            7 => 30,
            10 => 10,
        ],
    ],

    // Revisi 2026-12-05: a claimed voucher and a referral code stack in one order (the gacha discount always stacks).
    'stack_with_referral' => true,

    // Diamond Lucky Draw (keputusan Farhan 2026-12-08: "diamond tetap", Diamond has a variable cost): its own weights
    // and cap, never touched by the Pro promo below.
    'diamond_spin_weights' => [
        0 => 35,
        5 => 30,
        7 => 15,
        10 => 12,
        12 => 5,
        15 => 3,
    ],
    'diamond_max_percent' => 15,
    'diamond_spins_per_day' => 3,

    // Promo Desember (keputusan Farhan 2026-12-08): Pro 12 bulan Rp150.000, closing target Rp25.000-75.000 after the
    // stacked discounts. Until `until` (WIB) these values replace the ones above at boot (AppServiceProvider, after
    // the Pengaturan Situs overrides), then everything goes back by itself. Diamond is never boosted.
    // Worst case: 150.000 x 0,9 (referral) x 0,4 (voucher 60%) x 0,6 (gacha 40%) = 32.400, and the order is never
    // below config('pricing.min_pro_price'). Cek biaya: Midtrans fee + AI cost of an active Pro user.
    'boost' => [
        'until' => env('VOUCHER_BOOST_UNTIL', '2026-12-31 23:59:59'),
        'min_percent' => 10,
        'max_percent' => 60,
        'spins_per_day' => 5,
        'spin_weights' => [
            0 => 10,
            10 => 25,
            15 => 20,
            20 => 20,
            25 => 12,
            30 => 8,
            40 => 5,
        ],
        'nudge' => [
            'interval_minutes' => 5,
            'per_day' => 8,
            'weights' => [
                50 => 45,
                55 => 30,
                60 => 25,
            ],
        ],
        'surprise' => [
            'weights' => [
                50 => 40,
                55 => 35,
                60 => 25,
            ],
        ],
    ],

    // Fun personal codes for vouchers made by the system (keputusan Farhan 2026-12-08): {NAMA}-{KATA}{PERSEN}.
    // Never words that promise a result (no "LOLOS", rule 11).
    'code_words' => ['GASPOL', 'GACOR', 'CUAN', 'HOKI', 'SULTAN', 'MANTUL', 'SIKAT', 'NGEBUT', 'KECE', 'JUARA', 'BERKAH', 'PECAH'],
];
