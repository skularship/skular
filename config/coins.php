<?php

/**
 * Diamond Skular (revisi 2026-12-08, dulu "Koin"): one paid currency for the whole app, used in Skular Arena and in
 * the Diamond shop (extra AI help, private event seat, private coaching). Every balance change goes through
 * CoinServiceInterface on the server; code and tables keep the "coin" names (users.coin_balance, coin_transactions).
 *
 * Pricing is abstract on purpose (keputusan Farhan 2026-12-08): the UI never shows a rupiah-per-Diamond rate (since
 * 2026-12-05 it may show the volume discount "Hemat N%" of the custom amount, see 'custom'). Packs
 * live in the products table (products.coin_amount). Since 2026-12-05 the internal rate is Rp67,5 per Diamond
 * (migration 2026_12_10_120000): Rp9.900 = 146, Rp24.900 = 368, Rp49.900 = 739, Rp99.900 = 1.480. Check costs before
 * changing packs or shop prices: Midtrans fee per method, tax, the coach's fee per session, and the AI cost of the
 * extra requests (1 Diamond = Rp67,5 must stay above the AI cost of one Rapikan/Bantuan AI request).
 */
return [
    // Internal rupiah value of one Diamond, for the team (admin, cost checks). Never shown to mentees.
    'rate_idr' => 67.5,

    // Rate history (append only). Since 2026-12-06 the rate is changed in Pengaturan Situs (Toko & Diamond, money
    // setting with double approval); those changes are logged in site_setting_changes. Code changes add a line here.
    'rate_log' => [
        ['date' => '2026-12-08', 'rate_idr' => 113.0, 'note' => 'Paket Diamond pertama: Rp9.900 = 88 sampai Rp99.900 = 1.088 (sekitar Rp92-113 per Diamond).'],
        ['date' => '2026-12-05', 'rate_idr' => 67.5, 'note' => 'Keputusan Farhan: 1 Diamond = Rp67,5. Harga paket tetap, jumlah Diamond dinaikkan (146 / 368 / 739 / 1.480).'],
        ['date' => '2026-12-05', 'rate_idr' => 67.5, 'note' => 'Isi Diamond sesukamu + diskon volume 5/10/15/20% mulai 300/750/1.500/3.000 Diamond; isi paket mengikuti kurva yang sama (388 / 821 / 1.741).'],
        ['date' => '2026-12-05', 'rate_idr' => 67.5, 'note' => 'Tambah paket receh Rp5.000 (74 Diamond) dan Rp15.000 (222 Diamond) agar mentee bisa jajan receh Rp5rb-Rp25rb.'],
    ],

    // Diamond sent by hand from Filament (Pengguna > Kirim Diamond, Super Admin / Co-Admin only, revisi 2026-12-06):
    // a ceiling per mentee per send and per bulk send, against typos like 100000 instead of 100.
    'admin_gift' => [
        'max_per_user' => 10000,
        'max_users_per_send' => 2000,
    ],

    // Skular Arena: free Diamond the game may add per account per day (login streak, season, chests, missions).
    // The game runs in the browser, so whatever it reports is capped here.
    'arena' => [
        // Revisi 2026-12-06 malam (Farhan): games give little; Diamond comes mostly from real effort (coins.effort).
        'daily_free_coins' => 5,
        // XP Skular for one finished match, and how many matches a day give XP.
        'xp_per_match' => 10,
        'xp_matches_per_day' => 5,
        // Largest single spend the game may ask for (the most expensive item is a 899 Diamond skin).
        'max_spend' => 2000,
    ],

    // "Ulangi Sesi" (revisi 2026-12-05, Farhan: 65 Diamond): one more attempt of a Try Out package once the plan's
    // attempt limit is used up (1 free attempt per package for every plan; the price is the Pro price, coins.non_pro_multiplier). An attempt still in
    // progress is set aside (abandoned, never deleted). 0 switches it off. Check the AI cost of Writing/Speaking
    // scoring per attempt.
    // Revisi 2026-12-06 malam (Farhan): every Diamond price in config is the Pro price. A non-Pro mentee buys
    // "ketengan" at this many times the price, rounded up (EntitlementService::diamondPrice()): Rapikan AI, Live
    // Mentor, Ulangi Sesi, Tukar Diamond and arcade items. Arena and the Try Out unlock below are not multiplied.
    'non_pro_multiplier' => 2,

    // Revisi 2026-12-06 (Farhan): a non-Pro mentee can open the result + review of one Try Out attempt with Diamond
    // (TryoutResultService::unlock(), reference tryout_review:{attempt}). Pro gets it included, so this is a flat
    // non-Pro price (not multiplied). 0 switches it off.
    'unlock' => [
        'tryout_review' => 296,
        // Revisi 2026-12-06 malam (Farhan): Esai + Checklist Berkas of ONE scholarship without Pro (flat, not 2x).
        // Check the AI cost of essay help before lowering it.
        'application' => 3000,
    ],

    // tryout = Pro price; tryout_non_pro = flat price without Pro (revisi 2026-12-06 malam, Farhan: 296, not 2x).
    'retake' => [
        'tryout' => 65,
        'tryout_non_pro' => 296,
    ],

    // Revisi 2026-12-05 (Farhan): a mentee whose report (Laporkan / Bantuan) is marked fixed gets this many Diamond,
    // once per ticket (reference support_ticket:{id}:fixed, SupportTicketService::updateStatus()).
    'report_fixed_reward' => 1,

    // Isi Diamond sesukamu (keputusan Farhan 2026-12-05): the mentee picks any amount with a slider or a number. One
    // Diamond is worth rate_idr at the base; bigger amounts get the volume discount of the highest tier reached
    // ("makin banyak, makin murah"). Price = ceil(diamonds x rate x (100 - discount) / 100 / round_to) x round_to,
    // always recalculated on the server (PricingService::coinQuote()). The fixed packs follow the same curve
    // (migration 2026_12_12_110000) so a pack is never dearer than the same amount picked by hand.
    'custom' => [
        'enabled' => true,
        // Product row the custom orders are attached to (not listed as a pack).
        'product_code' => 'diamond_custom',
        // Smallest amount: about Rp5.000, the smallest pack (Midtrans fees eat smaller payments).
        'min' => 74,
        'max' => 15000,
        'round_to' => 100,
        // Volume discount (percent) from this many Diamond; highest tier reached wins.
        'tiers' => [
            ['from' => 300, 'discount' => 5],
            ['from' => 750, 'discount' => 10],
            ['from' => 1500, 'discount' => 15],
            ['from' => 3000, 'discount' => 20],
        ],
        // Quick picks shown under the slider.
        'presets' => [100, 300, 750, 1500, 3000],
    ],

    // Tag shown on each pack in Toko, cheapest first (never a rate or a "bonus" number).
    'pack_tags' => ['Receh', 'Starter', 'Pas buat coba', 'Paling laris', 'Favorit', 'Paling hemat'],

    // Effort rewards (revisi 2026-12-06 malam, Farhan: "kasih Diamond saat kita diuntungkan"). The main way to earn
    // Diamond: a complete, detailed experience story and finished steps, each once (EffortRewardService). A half-done
    // story earns little or nothing. Shown from the start (ranked biggest first) so the reward is visible; scarce on
    // purpose: one-time, and only the first `max_experiences` stories pay. Pengaturan Situs (money).
    'effort' => [
        'enabled' => true,
        'experience' => [
            // All five STAR+L parts with at least this many words each.
            'good_words' => 15,
            'good' => 4,
            // All five parts with at least this many words, a concrete detail (a number) in Aksi or Hasil, and
            // mostly the mentee's own words where AI helped (assist originality at least `own_percent`).
            'great_words' => 35,
            'own_percent' => 60,
            'great' => 8,
            'max_experiences' => 7,
        ],
        // One-time milestones (key => [title, Diamond]).
        'milestones' => [
            // Keputusan Farhan 2026-12-07: gift for finishing the profiling right after signing up.
            'profiling' => ['title' => 'Selesaikan profiling beasiswa', 'diamond' => 30, 'url' => '/profiling'],
            'jagoan' => ['title' => 'Pilih pengalaman jagoanmu', 'diamond' => 10, 'url' => '/kenali-diri#jagoan'],
            // Keputusan Farhan 2026-12-10: the benang merah (Ikigai) earns Diamond like the other Kenali Diri steps.
            'step_l2' => ['title' => 'Temukan benang merahmu (Ikigai)', 'diamond' => 15, 'url' => '/kenali-diri/langkah/l2'],
            'step_l3a' => ['title' => 'Selesaikan langkah Arah (mau jadi apa)', 'diamond' => 15, 'url' => '/kenali-diri/langkah/l3a'],
            'step_l3b' => ['title' => 'Selesaikan langkah Kontribusi', 'diamond' => 20, 'url' => '/kenali-diri/langkah/l3b'],
            'profile' => ['title' => 'Tuntaskan semua langkah Kenali Diri', 'diamond' => 25, 'url' => '/kenali-diri'],
            'submitted' => ['title' => 'Kirim pendaftaran beasiswa dan catat buktinya', 'diamond' => 10, 'url' => '/dashboard'],
            'stage' => ['title' => 'Catat hasil tiap tahap seleksi', 'diamond' => 5, 'url' => '/dashboard'],
            // Keputusan Farhan 2026-12-09: 1 Diamond for every feedback about our AI (once per mentor session, once per
            // rated recommendation). Not counted as effort for the voucher tiers (VoucherService::effortScore()).
            'mentor_feedback' => ['title' => 'Kasih masukan ke Mentor AI', 'diamond' => 1],
            'match_feedback' => ['title' => 'Nilai rekomendasi beasiswa dari AI', 'diamond' => 1, 'url' => '/scholarships?cocokkan=1#rekomendasi'],
            // Keputusan Farhan 2026-12-10: "Langkah ini jelas?" answered, once per step (not per scholarship).
            'step_feedback' => ['title' => 'Jawab "Langkah ini jelas?" di tiap langkah', 'diamond' => 1, 'url' => '/dashboard'],
        ],
    ],

    // Daily missions (App\Services\MissionService). A mission is done when the mentee earned XP today from one of the
    // listed source prefixes; claiming gives the XP below and sometimes a few Diamond (rare on purpose).
    'missions' => [
        'langkah' => [
            'title' => 'Isi satu bagian persiapanmu',
            'hint' => 'Cerita pengalaman, jawaban, esai, atau skor tes.',
            'xp' => 15,
            'diamond' => 0,
            'route' => 'dashboard',
            'sources' => ['experience:', 'answer:', 'essay:', 'jagoan', 'test:', 'stage:', 'submitted:'],
        ],
        'main' => [
            'title' => 'Main satu ronde game',
            'hint' => 'Benar atau Mitos, Kuis Beasiswa, atau Skular Arena.',
            'xp' => 10,
            'diamond' => 0,
            'route' => 'game.index',
            'sources' => ['game:', 'arena:'],
        ],
        'pilihanku' => [
            'title' => 'Tengok beasiswa pilihanmu',
            'hint' => 'Gulir sampai bagian Pilihanku di menu Beasiswa.',
            'xp' => 5,
            'diamond' => 0,
            'route' => 'scholarships.index',
            'sources' => ['browse:'],
        ],
    ],

    // Chance (percent) that claiming one mission also gives Diamond, and how many.
    'mission_diamond' => ['chance' => 5, 'min' => 1, 'max' => 2],

    // Claiming every mission of the day always gives this (small, but sure).
    'all_missions_bonus' => ['min' => 1, 'max' => 1],

    // XP for small actions reported by the browser (capped on the server).
    'xp' => [
        'browse' => 5,
        'game_round' => 5,
        'game_rounds_per_day' => 3,
    ],

    // Diamond shop. type ai_quota adds today's Kenali Diri AI requests; type request opens a ticket the team handles
    // in Filament (Pembayaran > Tukar Diamond). Check the real cost of each item before changing a price.
    'shop' => [
        'ai_boost' => [
            'title' => 'Tambahan 5 bantuan AI',
            'description' => 'Kuota Rapikan/Bantu AI di Kenali Diri naik 5 untuk hari ini.',
            'cost' => 45,
            'type' => 'ai_quota',
            'amount' => 5,
            'icon' => 'sparkles',
        ],
        'private_event' => [
            'title' => 'Kursi event berbayar',
            'description' => 'Satu kursi di kelas kecil bareng mentor. Kursinya terbatas, tim Skular menghubungimu untuk jadwalnya.',
            'cost' => 350,
            'type' => 'request',
            'icon' => 'calendar-days',
            // Revisi 2026-12-06 malam (Farhan): locked unless the team opens it with seats in "Event berbayar & Coaching"
            // (shop_stocks, keputusan Farhan 2026-12-09); this flag is only the fallback without a stock row.
            'locked' => true,
        ],
        'coaching' => [
            'title' => 'Private coaching 1:1',
            'description' => 'Sesi 30 menit bareng coach untuk bedah esai atau wawancaramu.',
            'cost' => 1200,
            'type' => 'request',
            'icon' => 'academic-cap',
            'locked' => true,
        ],
    ],

    // Diamond rescue (revisi 2026-12-06, Farhan): when a Diamond payment fails for lack of balance, a top-up sheet
    // slides up on that page with a real, time-limited discount on buying Diamond (stacks after a referral code,
    // replaces a smaller Lucky Draw win). Pengaturan Situs (money). Check the pack margins before raising it.
    'rescue' => [
        'enabled' => true,
        'percent' => 20,
        'valid_minutes' => 30,
        'per_day' => 1,
    ],
];
