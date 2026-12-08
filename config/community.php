<?php

/*
 * Sinyal komunitas (P5 2026-12-08, objektif 7): anonymous aggregates from other mentees on the scholarship page and
 * Daftar (CommunitySignalServiceInterface).
 */
return [
    // A number is shown only when at least this many mentees make it up (never below 3).
    'min_count' => (int) env('COMMUNITY_MIN_COUNT', 5),

    // How long the per-scholarship counts are cached.
    'cache_minutes' => 60,
];
