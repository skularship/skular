<?php

/*
 * Tanya / lapor feedback pipeline (Feedback T2, 2026-12-08). Every ticket is checked automatically and sorted by
 * SupportTriageAgent (model from config/ai.php), then answered back to the mentee. Cost: at most one AI call per
 * ticket plus retries, and a mentee can send at most SupportTicketServiceInterface::DAILY_LIMIT tickets a day.
 */
return [
    'triage' => [
        // Off: tickets are still checked for evidence and duplicates, only the AI call is skipped.
        'enabled' => (bool) env('SUPPORT_TRIAGE_ENABLED', true),

        // Show the AI's short answer to the mentee right away (labelled Mentor AI; an admin reply replaces it).
        'auto_reply' => (bool) env('SUPPORT_TRIAGE_AUTO_REPLY', true),

        // AI calls per ticket before it waits for a human (support:triage retries failed ones every 5 minutes).
        'max_attempts' => 3,

        // Window and size of "the same report from other mentees" (same kind, same page or step).
        'duplicate_days' => 14,
        'pattern_min_mentees' => 2,

        // Tickets handled per support:triage run.
        'batch' => 10,
    ],

    // T3: the nightly repair agent reads verified tickets through /agent/support with this bearer token (at least 32
    // characters, docs/agent-perbaikan-malam.md). Empty = the endpoints answer 404.
    'agent' => [
        'token' => env('SUPPORT_AGENT_TOKEN'),
    ],
];
