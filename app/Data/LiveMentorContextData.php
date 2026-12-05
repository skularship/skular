<?php

namespace App\Data;

use Spatie\LaravelData\Data;

/**
 * What Live Mentor AI knows about the page the mentee is on (revisi 2026-12-05).
 */
class LiveMentorContextData extends Data
{
    /**
     * @param  string  $type  Page kind, a key of config('live_mentor.templates') (umum, langkah, soal, tryout, beasiswa, modul, iq).
     * @param  string  $label  Short chip text shown to the mentee ("Pembahasan · Reading Soal 3").
     * @param  string  $text  Trusted context for the prompt.
     * @param  string|null  $ref  Short reference kept in the metadata ("tryout:R-12", "journey:l2").
     */
    public function __construct(
        public string $type,
        public string $label,
        public string $text,
        public ?string $ref = null,
    ) {}
}
