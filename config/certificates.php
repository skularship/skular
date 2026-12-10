<?php

/*
 * Official certificate tests (revisi 2026-12-10, keputusan Farhan: every selection shows that the mentee can
 * prepare with Skular, with a button to the matching Try Out or Tes IQ and the official site where the real
 * certificate is booked). Keys follow the test tags of App\Enums\ScholarshipRequirement / App\Support\LanguageScore.
 *
 * - label: test name shown to mentees.
 * - url: the test owner's own booking/registration page (checked 2026-12-10). Skular sells none of these tests.
 * - host: short name of the site, shown on the link.
 * - tryout: the TryoutExamType value whose Try Out practises this test, null = no Skular Try Out for it.
 * - group: bahasa (language score) or kampus (admission test).
 */
return [
    'tests' => [
        'ielts' => [
            'label' => 'IELTS',
            'url' => 'https://ielts.org/take-a-test/booking-your-test',
            'host' => 'ielts.org',
            'tryout' => 'ielts',
            'group' => 'bahasa',
        ],
        'toefl_ibt' => [
            'label' => 'TOEFL iBT',
            'url' => 'https://www.ets.org/toefl/test-takers/ibt/register.html',
            'host' => 'ets.org',
            'tryout' => 'toefl',
            'group' => 'bahasa',
        ],
        'toefl_itp' => [
            'label' => 'TOEFL ITP',
            // ITC is the ETS representative in Indonesia that runs TOEFL ITP and TOEIC public tests.
            'url' => 'https://itc-indonesia.com',
            'host' => 'itc-indonesia.com',
            'tryout' => 'toefl_itp',
            'group' => 'bahasa',
        ],
        'duolingo' => [
            'label' => 'Duolingo English Test',
            'url' => 'https://englishtest.duolingo.com',
            'host' => 'englishtest.duolingo.com',
            'tryout' => null,
            'group' => 'bahasa',
        ],
        'toeic' => [
            'label' => 'TOEIC',
            'url' => 'https://itc-indonesia.com',
            'host' => 'itc-indonesia.com',
            'tryout' => null,
            'group' => 'bahasa',
        ],
        'pte' => [
            'label' => 'PTE Academic',
            'url' => 'https://www.pearsonpte.com',
            'host' => 'pearsonpte.com',
            'tryout' => null,
            'group' => 'bahasa',
        ],
        'sat' => [
            'label' => 'SAT',
            'url' => 'https://satsuite.collegeboard.org/sat/registration',
            'host' => 'collegeboard.org',
            'tryout' => 'sat',
            'group' => 'kampus',
        ],
    ],

    // Language Try Outs offered when a scholarship names no test of its own (the two most asked in Indonesia).
    'default_tryouts' => ['ielts', 'toefl_itp'],
];
