<?php

/**
 * Vouchers (revisi 2026-12-06). Every discount is computed on the server from these numbers; the browser only sends
 * a voucher id or a code. Keep the percentages small: check the margin of each plan before raising them.
 */
return [
    // Smallest and largest discount any voucher may give (claimed codes are clamped too).
    'min_percent' => 5,
    'max_percent' => 15,

    // Gacha / mini game at checkout: chances per day per account, and how long a won voucher lasts.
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

    // A voucher and a referral code cannot be combined in one order.
    'stack_with_referral' => false,
];
