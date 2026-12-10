<?php

namespace App\Support;

/**
 * Language test scores for matching (revisi 2026-12-10): the minimum scores a scholarship asks for
 * (`scholarships.language_minimums`, keyed like the test tags of ScholarshipRequirement) and the scores a mentee
 * wrote in the Tes Bahasa step (`scholarship_applications.test_score`, free text such as "IELTS 6.5").
 */
final class LanguageScore
{
    /**
     * Known tests: label and the valid score range.
     *
     * @var array<string, array{label: string, min: float, max: float}>
     */
    public const TESTS = [
        'ielts' => ['label' => 'IELTS', 'min' => 0.0, 'max' => 9.0],
        'toefl_ibt' => ['label' => 'TOEFL iBT', 'min' => 0.0, 'max' => 120.0],
        'toefl_itp' => ['label' => 'TOEFL ITP', 'min' => 310.0, 'max' => 677.0],
        'duolingo' => ['label' => 'Duolingo', 'min' => 10.0, 'max' => 160.0],
        'toeic' => ['label' => 'TOEIC', 'min' => 10.0, 'max' => 990.0],
    ];

    /**
     * Read the scores out of a free text answer, e.g. "IELTS 6,5 dan TOEFL ITP 550".
     *
     * A plain "TOEFL" score of 310 or more is read as ITP (the paper test common in Indonesia), a lower one as iBT.
     *
     * @return array<string, float> Score per test key.
     */
    public static function parse(?string $text): array
    {
        $text = mb_strtolower((string) $text);
        $scores = [];
        $patterns = [
            'ielts' => '/ielts\D{0,15}?(\d(?:[.,]\d)?)(?!\d)/u',
            'toefl_itp' => '/toefl\s*-?\s*itp\D{0,15}?(\d{3})/u',
            'toefl_ibt' => '/(?:toefl\s*-?\s*)?ibt\D{0,15}?(\d{1,3})/u',
            'duolingo' => '/(?:duolingo|\bdet\b)\D{0,20}?(\d{2,3})/u',
            'toeic' => '/toeic\D{0,15}?(\d{2,3})/u',
        ];

        foreach ($patterns as $key => $pattern) {
            if (preg_match($pattern, $text, $match) === 1) {
                self::keep($scores, $key, (float) str_replace(',', '.', $match[1]));
            }
        }

        if (! isset($scores['toefl_itp']) && ! isset($scores['toefl_ibt'])
            && preg_match('/toefl(?!\s*-?\s*(?:itp|ibt))\D{0,15}?(\d{2,3})/u', $text, $match) === 1) {
            $score = (float) $match[1];
            self::keep($scores, $score >= 310 ? 'toefl_itp' : 'toefl_ibt', $score);
        }

        return $scores;
    }

    /**
     * Keep only known tests with a score inside their range.
     *
     * @return array<string, float>
     */
    public static function sanitize(mixed $values): array
    {
        $scores = [];

        foreach (is_array($values) ? $values : [] as $key => $value) {
            if (is_string($key) && is_numeric($value)) {
                self::keep($scores, $key, (float) $value);
            }
        }

        return $scores;
    }

    /**
     * Human label of one score, e.g. "IELTS 6,5".
     */
    public static function label(string $key, float $score): string
    {
        $number = rtrim(rtrim(number_format($score, 1, ',', ''), '0'), ',');

        return sprintf('%s %s', self::TESTS[$key]['label'] ?? strtoupper($key), $number);
    }

    /**
     * All minimums as one line, e.g. "IELTS 6,5 atau TOEFL iBT 80".
     *
     * @param  array<string, float>  $minimums
     */
    public static function line(array $minimums): string
    {
        $parts = [];

        foreach ($minimums as $key => $score) {
            $parts[] = self::label($key, $score);
        }

        return implode(' atau ', $parts);
    }

    /**
     * Add a score when the test is known and the value is in range; the higher score wins.
     *
     * @param  array<string, float>  $scores
     */
    private static function keep(array &$scores, string $key, float $score): void
    {
        $test = self::TESTS[$key] ?? null;

        if ($test === null || $score < $test['min'] || $score > $test['max']) {
            return;
        }

        $scores[$key] = max($scores[$key] ?? 0.0, $score);
    }
}
