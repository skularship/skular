<?php

namespace App\Contracts;

/**
 * Measures how much of a mentee's text is in their own words compared with an AI text.
 */
interface OriginalityCheckerInterface
{
    /**
     * Get the share of the answer that is NOT copied from the source text.
     *
     * @param  string  $answer  The mentee's text.
     * @param  string  $source  The AI draft or tidy suggestion the mentee started from.
     * @param  string  $own  The mentee's own text the AI tidied; its words never count as copied.
     * @return int Percent 0-100; 100 when nothing is copied.
     */
    public function percent(string $answer, string $source, string $own = ''): int;

    /**
     * Get the sentences of the answer that are still (almost) the same as the source.
     *
     * @param  string  $answer  The mentee's text.
     * @param  string  $source  The AI text.
     * @param  string  $own  The mentee's own text the AI tidied.
     * @return array<int, string> Sentences to rewrite, in answer order.
     */
    public function copiedSentences(string $answer, string $source, string $own = ''): array;
}
