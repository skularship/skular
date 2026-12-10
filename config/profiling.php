<?php

/**
 * Profiling version (revisi 2026-12-10, Farhan: "LAKUKAN PROFILING ULANG KE SELURUH USER, karena struktur databasenya
 * sudah berbeda"). A mentee whose `users.profiling_version` is lower than `version` is sent once to a short
 * "Profiling ulang" (answers prefilled, every step can be jumped to) before the app pages
 * (App\Http\Middleware\EnsureCurrentProfiling). Raise `version` whenever the profiling questions change what the
 * scholarship matching and filters read.
 */
return [
    'version' => (int) env('PROFILING_VERSION', 2),

    // Switch the redirect off without code (e.g. during an incident); the version is still recorded.
    'enforce' => (bool) env('PROFILING_REDO_ENFORCED', true),
];
