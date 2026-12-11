<?php

/*
|--------------------------------------------------------------------------
| Legal pages (Kebijakan Privasi, Syarat & Ketentuan, Cookie, Pengembalian Dana)
|--------------------------------------------------------------------------
|
| One source for every fact the legal pages print. The repository is public,
| so the company identity and contact addresses come from the environment;
| a value nobody has decided yet stays as an "[ISI: ...]" marker and
| `php artisan legal:check` fails in production until it is filled.
|
| Raise a document's `version` and `effective_at` whenever its content
| changes. Raising terms or privacy makes every signed-in mentee accept the
| new version once (EnsureLegalConsent); raising cookies asks every visitor
| for their cookie choice again.
|
*/

return [

    'company' => [
        'name' => env('LEGAL_COMPANY_NAME', '[ISI: nama badan usaha]'),
        'address' => env('LEGAL_COMPANY_ADDRESS', '[ISI: alamat badan usaha]'),
        'registration' => env('LEGAL_COMPANY_NIB', '[ISI: NIB]'),
    ],

    'contact' => [
        'email' => env('LEGAL_CONTACT_EMAIL', '[ISI: email bantuan]'),
        'privacy_email' => env('LEGAL_PRIVACY_EMAIL', '[ISI: email privasi]'),
    ],

    // Pengadilan negeri for disputes (Bagian A no. 8).
    'jurisdiction_city' => env('LEGAL_JURISDICTION_CITY', '[ISI: kota pengadilan negeri]'),

    // Where the production server and the mail provider are (Bagian A no. 9).
    'hosting' => [
        'server_location' => env('LEGAL_SERVER_LOCATION', '[ISI: lokasi server]'),
        'mail_provider' => env('LEGAL_MAIL_PROVIDER', '[ISI: penyedia email]'),
    ],

    /*
    | Version and effective date per document. Dates are Y-m-d.
    */
    'documents' => [
        'privacy' => [
            // 1.4 (2026-12-05): Live Mentor AI (page context, a profile summary when needed, feedback learning).
            // 1.5 (2026-12-05): first-party page-view tracking (source, previous page, visible time, device).
            // 1.6 (2026-12-07): Laporkan attaches a snapshot of the open page automatically (sent only with the report).
            // 1.7 (2026-12-07): the scholarship cap follows the plan, match check and stage results are named.
            // 1.8 (2026-12-08): Tanya / lapor (automatic check, AI sorting and answer, "Langkah ini jelas?").
            // 1.9 (2026-12-08): profiling asks campus kind, campus, study field, major and province (matching).
            // 1.10 (2026-12-08): Setoran Berkas also on Gratis, up to plans.free.vault_files documents.
            // 1.11 (2026-12-08): anonymous community numbers (sinyal komunitas) may show to other mentees.
            // 1.12 (2026-12-10): optional gender, school grade and graduation year in profiling; the language score
            // written in Tes Bahasa is also used for matching.
            // 1.13 (2026-12-10): Live Mentor keeps each question's topic and masked text (knowledge, cleared later);
            // the conversation lasts while the mentee stays on one page; Skular Arena progress (game_saves) is
            // stored per account.
            // 1.14 (2026-12-10): leaderboards show first name + initial (can be hidden in Pengaturan); referral
            // commissions and payout requests (destination, account name and number).
            // 1.15 (2026-12-11): optional destination countries, other scholarship (double funding) and disability
            // status in profiling, used only for matching.
            // 1.16 (2026-12-11): profiling asks the country and the school or campus (now or aimed for) instead of a
            // study-location preference; the school name is stored too.
            'version' => '1.16',
            'effective_at' => '2026-12-11',
        ],
        'terms' => [
            // 1.1 (2026-12-06): the scholarship cap now follows the plan (Gratis 2, Pro 7).
            // 1.2 (2026-12-05): referral no longer needs launching pricing and stacks with voucher and Lucky Draw.
            // 1.3 (2026-12-05): scholarship logos are shown for identification only; organisers can ask for removal.
            // 1.4 (2026-12-08): after Pro ends, new Setoran Berkas documents follow the Gratis free slots.
            // 1.5 (2026-12-10): referral code renames, commission for Pro code owners, and payouts.
            'version' => '1.5',
            'effective_at' => '2026-12-10',
        ],
        'cookies' => [
            'version' => '1.1',
            'effective_at' => '2026-12-09',
        ],
        'refund' => [
            // 1.1 (2026-12-08): only Setoran Berkas uploads beyond the Gratis free slots count as using Pro.
            'version' => '1.1',
            'effective_at' => '2026-12-08',
        ],
    ],

    /*
    | Refund rules (Bagian A no. 4 and 5, default proposal until the owner confirms).
    */
    'refund' => [
        // Full refund within this many days of payment while Pro is unused.
        'window_days' => 7,
        // Working days to review a request.
        'review_days' => 5,
        // true: the gateway fee is not deducted from a refund.
        'full_amount_including_fees' => true,
    ],

    /*
    | First-party cookie that keeps the visitor's cookie choice. It is set by
    | resources/js/cookie-consent.js, so it is excluded from cookie encryption
    | (bootstrap/app.php) and read on the server by partials/analytics.
    */
    'consent_cookie' => [
        'name' => 'skular_cookie_consent',
        'days' => 180,
    ],

    'features' => [
        // "Lolos dibayar kembali" appreciation programme: not built yet (Bagian A no. 6).
        'success_appreciation' => false,
    ],

    // Markers that must never reach production on a rendered legal page.
    'placeholder_markers' => ['[ISI', '[KEPUTUSAN'],

];
