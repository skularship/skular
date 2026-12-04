<?php

/**
 * Koin Skular (revisi 2026-12-06): one paid currency for the whole app, first used in the Skular Arena game (it
 * replaces the game's "Berlian"). Every balance change goes through CoinServiceInterface on the server.
 *
 * Rate: 1 Koin = Rp100 (easy math for mentees: 60 Koin = Rp6.000). Packs live in the products table
 * (products.coin_amount, seeded by the 2026_12_06_130000 migration): Rp10.000 = 100, Rp25.000 = 260,
 * Rp50.000 = 550, Rp100.000 = 1.150. Check costs before changing them: Midtrans fee per method, tax, and that
 * bonus Koin are a real discount on the same Rp100 rate.
 */
return [
    'rupiah_per_coin' => 100,

    // Skular Arena: free Koin the game may add per account per day (login streak, season, chests, missions).
    // The game runs in the browser, so whatever it reports is capped here.
    'arena' => [
        'daily_free_coins' => 60,
        // XP Skular for one finished match, and how many matches a day give XP.
        'xp_per_match' => 10,
        'xp_matches_per_day' => 5,
        // Largest single spend the game may ask for (the most expensive item is a 899 Koin skin).
        'max_spend' => 2000,
    ],
];
