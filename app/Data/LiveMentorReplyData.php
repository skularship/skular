<?php

namespace App\Data;

use Spatie\LaravelData\Data;

/**
 * One Live Mentor AI answer with what it cost (revisi 2026-12-05).
 */
class LiveMentorReplyData extends Data
{
    /**
     * @param  string  $answer  Trimmed, non-empty answer.
     * @param  int  $cost  Diamond charged for the question.
     * @param  bool  $used_profile  Whether the mentee's profile summary was read for this answer.
     */
    public function __construct(
        public string $answer,
        public int $cost,
        public bool $used_profile = false,
    ) {}
}
