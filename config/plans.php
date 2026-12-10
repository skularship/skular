<?php

/*
|--------------------------------------------------------------------------
| Plan rules (Gratis vs Pro)
|--------------------------------------------------------------------------
|
| One place for every limit that depends on the plan, so a rule changes here
| and nowhere else. Read them only through EntitlementServiceInterface.
| Revisi 2026-12-06: the scholarship cap is a plan rule too (Gratis 2, Pro 7,
| Max 12 coming soon); ScholarshipApplicationService::MAX_SELECTIONS is only the
| absolute ceiling. Read it through EntitlementServiceInterface::scholarshipLimit().
|
*/

return [
    'free' => [
        'vault' => false,
        'checklist' => false,
        'reminder_applications' => 1,
        // Try Out (revisi 2026-12-05, Farhan): every subtest can be taken for free, but the result (score, band,
        // criteria), the review (key, explanation), study mode, theory and mentor are Pro.
        'tryout_result' => false,
        'tryout_review' => false,
        'tryout_study' => false,
        'tryout_mentor' => false,
        'tryout_theory' => false,
        'tryout_free_attempts' => 1,
        // Tes IQ: questions are free; score, key, explanation, material and mentor need one paid access.
        'iq_premium' => false,
        // Revisi 2026-12-05 (Farhan): deep berkas preparation (per-document sample, tip and detail) and the essay
        // editor (/jalur/{application}/esai) are Pro; the basic berkas list and ticking stay free.
        'berkas_deep' => false,
        'essay' => false,
        'max_scholarships' => 2,
        // Keputusan Farhan 2026-12-08 (B): "Taruh di Skular" is free for the first few berkas, so a Gratis mentee feels
        // the reuse before Pro. Counts every document in Setoran Berkas; reusing a stored one costs nothing.
        'vault_files' => 3,
    ],

    'pro' => [
        'vault' => true,
        'checklist' => true,
        'reminder_applications' => null,
        'tryout_result' => true,
        'tryout_review' => true,
        'tryout_study' => true,
        'tryout_mentor' => true,
        'tryout_theory' => true,
        // Revisi 2026-12-06 (Farhan): Ulangi Sesi costs Diamond for everyone; the price is the Pro price, without Pro 2x (coins.non_pro_multiplier).
        'tryout_free_attempts' => 1,
        'iq_premium' => true,
        'berkas_deep' => true,
        'essay' => true,
        'max_scholarships' => 7,
    ],

    // Pro Terbatas (keputusan Farhan 2026-12-06): Pro given for free by the team (subscriptions.plan "pro_terbatas").
    // Every Pro feature opens, but Diamond is bought at the non-Pro price (EntitlementService::diamondPrice()).
    'pro_limited' => [
        'plan_code' => 'pro_terbatas',
        'default_days' => 365,
    ],

    // Max plan: shown as "Coming soon" in Toko, not sold yet.
    'max' => [
        'available' => false,
        'max_scholarships' => 12,
    ],

    'vault' => [
        'max_files' => 50,
        'max_kb' => 5120,
        'mimes' => ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'],
    ],

    // Days before the closing date that a reminder email is sent.
    'reminder_offsets' => [7, 3, 1],
];
