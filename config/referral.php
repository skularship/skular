<?php

/*
|--------------------------------------------------------------------------
| Referral program (revisi 2026-12-10, keputusan Farhan)
|--------------------------------------------------------------------------
|
| A friend who types a referral code gets 10% off (ReferralService::PERCENT, unchanged). When the code owner is
| Pro at the moment the friend's payment lands, the owner earns `commission_percent` of what the friend actually
| paid (the closing), credited by the payment webhook once per order. Commissions are paid out on request from
| `payout_min` rupiah; the team pays manually and marks the request in Filament (Toko & Diamond > Pencairan
| referral). Percent and minimum are money settings (Pengaturan Situs, double approval).
|
*/

return [

    'commission_percent' => (int) env('REFERRAL_COMMISSION_PERCENT', 5),

    'payout_min' => (int) env('REFERRAL_PAYOUT_MIN', 100000),

    // A code can be renamed this many times while no paid order has used it yet.
    'max_code_changes' => 3,

    // Custom code length (letters and digits only).
    'code_min' => 4,
    'code_max' => 16,

    // Cute words for a generated code: first name + one of these (e.g. SINTAJUARA). Gender-neutral on purpose.
    'cute_words' => ['JUARA', 'KEREN', 'HEBAT', 'CERIA', 'SAKTI', 'JAGOAN', 'BINTANG', 'PINTAR', 'TANGGUH', 'BERSINAR', 'MANTAP', 'GEMILANG'],

    // Words a custom code may not contain (impersonating the team or an official offer).
    'blocked_words' => ['SKULAR', 'ADMIN', 'RESMI', 'OFFICIAL', 'PROMO', 'GRATIS', 'FREE', 'MIDTRANS'],

    // Where a payout can go (the mentee picks one; the team transfers manually).
    'payout_methods' => ['Transfer bank', 'GoPay', 'OVO', 'DANA', 'ShopeePay'],

];
