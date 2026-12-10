<?php

/*
| Latihan bareng Skular di langkah seleksi (revisi 2026-12-10, Farhan): every selection test a mentee prepares for in
| Daftar (Tes Bahasa, Tes & Tahap Lain) leads with practice in Skular (Try Out, Tes IQ) and the official place to take
| the real certificate. Official URLs can be changed by the team in Pengaturan Situs (Latihan > Tautan tes resmi).
| Skular is not affiliated with any test organiser; the links only point to the official sources.
*/

return [
    // Official registration pages per test key of App\Support\LanguageScore (+ sat).
    'official_urls' => [
        'ielts' => env('PRACTICE_URL_IELTS', 'https://ielts.org/take-a-test/booking-your-test'),
        'toefl_ibt' => env('PRACTICE_URL_TOEFL_IBT', 'https://www.ets.org/toefl/test-takers/ibt/register.html'),
        'toefl_itp' => env('PRACTICE_URL_TOEFL_ITP', 'https://www.itc-indonesia.com/'),
        'duolingo' => env('PRACTICE_URL_DUOLINGO', 'https://englishtest.duolingo.com/'),
        'toeic' => env('PRACTICE_URL_TOEIC', 'https://www.itc-indonesia.com/'),
        'sat' => env('PRACTICE_URL_SAT', 'https://satsuite.collegeboard.org/sat/registration'),
    ],

    // Tests shown when a scholarship does not say which language test it accepts.
    'default_language_tests' => ['ielts', 'toefl_ibt'],
];
