<?php

namespace App\Services;

use App\Contracts\OriginalityCheckerInterface;

/**
 * Word 3-gram overlap between a mentee's text and the AI text it started from.
 *
 * Used by the "Kata-katamu" meter: AI may draft from the mentee's own facts,
 * but the saved essay must be paraphrased by the mentee. The same algorithm
 * runs in the browser (resources/js/originality.js) for live feedback; the
 * server value is the one stored with the answer.
 */
class OriginalityChecker implements OriginalityCheckerInterface
{
    /**
     * A sentence counts as copied when this share of its 3-grams appears in the source.
     */
    private const COPIED_SENTENCE_SHARE = 0.6;

    /**
     * Get the share of the answer that is NOT copied from the source text.
     *
     * @param  string  $answer  The mentee's text.
     * @param  string  $source  The AI text.
     * @param  string  $own  The mentee's own text the AI tidied.
     * @return int Percent 0-100; 100 when nothing is copied.
     */
    public function percent(string $answer, string $source, string $own = ''): int
    {
        $answer_grams = $this->grams($this->words($answer));
        $source_grams = $this->copiedGrams($source, $own);

        if ($answer_grams === [] || $source_grams === []) {
            return 100;
        }

        $copied = 0;

        foreach ($answer_grams as $gram) {
            if (isset($source_grams[$gram])) {
                $copied++;
            }
        }

        return (int) max(0, min(100, round(100 - ($copied / count($answer_grams)) * 100)));
    }

    /**
     * Get the sentences of the answer that are still (almost) the same as the source.
     *
     * @param  string  $answer  The mentee's text.
     * @param  string  $source  The AI text.
     * @param  string  $own  The mentee's own text the AI tidied.
     * @return array<int, string> Sentences to rewrite, in answer order.
     */
    public function copiedSentences(string $answer, string $source, string $own = ''): array
    {
        $source_grams = $this->copiedGrams($source, $own);

        if ($source_grams === []) {
            return [];
        }

        $copied = [];

        foreach ($this->sentences($answer) as $sentence) {
            $grams = $this->grams($this->words($sentence));

            if ($grams === []) {
                continue;
            }

            $hits = count(array_filter($grams, fn (string $gram): bool => isset($source_grams[$gram])));

            if ($hits / count($grams) >= self::COPIED_SENTENCE_SHARE) {
                $copied[] = $sentence;
            }
        }

        return $copied;
    }

    /**
     * Grams of the AI text that were not already in the mentee's own text, as a lookup set.
     *
     * @return array<string, int>
     */
    private function copiedGrams(string $source, string $own): array
    {
        $grams = array_flip($this->grams($this->words($source)));

        foreach ($this->grams($this->words($own)) as $gram) {
            unset($grams[$gram]);
        }

        return $grams;
    }

    /**
     * Normalise text into lowercase words without punctuation.
     *
     * @return array<int, string>
     */
    private function words(string $text): array
    {
        $clean = mb_strtolower($text);
        $clean = (string) preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $clean);

        return array_values(array_filter(preg_split('/\s+/u', $clean) ?: [], fn (string $word): bool => $word !== ''));
    }

    /**
     * Build word 3-grams; texts shorter than three words become one gram.
     *
     * @param  array<int, string>  $words
     * @return array<int, string>
     */
    private function grams(array $words): array
    {
        $count = count($words);

        if ($count === 0) {
            return [];
        }

        if ($count < 3) {
            return [implode(' ', $words)];
        }

        $grams = [];

        for ($i = 0; $i <= $count - 3; $i++) {
            $grams[] = $words[$i].' '.$words[$i + 1].' '.$words[$i + 2];
        }

        return $grams;
    }

    /**
     * Split text into trimmed sentences.
     *
     * @return array<int, string>
     */
    private function sentences(string $text): array
    {
        $parts = preg_split('/(?<=[.!?])\s+|\n+/u', trim($text)) ?: [];

        return array_values(array_filter(array_map('trim', $parts), fn (string $part): bool => $part !== ''));
    }
}
