<?php

namespace App\Support;

use App\Enums\TryoutExamType;
use App\Models\Scholarship;

/**
 * Latihan bareng Skular (revisi 2026-12-10, Farhan): the practice buttons and official test links of one Daftar
 * step. Tes Bahasa leads with the Try Out of the language tests the scholarship accepts (language_minimums, then its
 * requirement tags, else config practice.default_language_tests); Tes & Tahap Lain leads with Tes IQ and the Tes
 * Bakat Skolastik Try Out. Official links come from config practice.official_urls (http/https only).
 */
class PracticeLinks
{
    /**
     * Labels of the tests that have an official link.
     */
    public const LABELS = [
        'ielts' => 'IELTS',
        'toefl_ibt' => 'TOEFL iBT',
        'toefl_itp' => 'TOEFL ITP',
        'duolingo' => 'Duolingo English Test',
        'toeic' => 'TOEIC',
        'sat' => 'SAT',
    ];

    /**
     * Try Out exam type per test key (tests without a Try Out practise on the full Try Out list).
     */
    private const TRYOUT = [
        'ielts' => TryoutExamType::Ielts,
        'toefl_ibt' => TryoutExamType::Toefl,
        'toefl_itp' => TryoutExamType::ToeflItp,
        'sat' => TryoutExamType::Sat,
    ];

    /**
     * Practice and official links for a Daftar step, or null when the step has none.
     *
     * @param  string  $step  Daftar step key (tes | lainnya).
     * @return array{practice: list<array{label: string, url: string, icon: string}>, official: list<array{label: string, url: string}>}|null
     */
    public static function forStep(string $step, ?Scholarship $scholarship): ?array
    {
        return match ($step) {
            'tes' => self::language($scholarship),
            'lainnya' => [
                'practice' => [
                    ['label' => __('Latihan Tes IQ'), 'url' => route('iq.index'), 'icon' => 'light-bulb'],
                    ['label' => __('Try Out Tes Bakat Skolastik'), 'url' => route('tryout.index', ['ujian' => TryoutExamType::Tbs->value]), 'icon' => 'academic-cap'],
                ],
                'official' => [],
            ],
            default => null,
        };
    }

    /**
     * Test keys the scholarship accepts, in a stable order.
     *
     * @return list<string>
     */
    public static function languageTests(?Scholarship $scholarship): array
    {
        $keys = array_keys(LanguageScore::sanitize($scholarship?->language_minimums));

        if ($keys === []) {
            $tags = array_map('strval', (array) ($scholarship->requirement_tags ?? []));
            $keys = array_values(array_intersect(array_keys(self::LABELS), $tags));
        }

        if ($keys === []) {
            $keys = array_map('strval', (array) config('practice.default_language_tests', ['ielts', 'toefl_ibt']));
        }

        return array_values(array_intersect(array_keys(self::LABELS), $keys));
    }

    /**
     * Tes Bahasa: one Try Out per accepted test that has one (else the whole Try Out list), plus official links.
     *
     * @return array{practice: list<array{label: string, url: string, icon: string}>, official: list<array{label: string, url: string}>}
     */
    private static function language(?Scholarship $scholarship): array
    {
        $practice = [];
        $official = [];

        foreach (self::languageTests($scholarship) as $key) {
            $exam = self::TRYOUT[$key] ?? null;

            if ($exam !== null) {
                $practice[$exam->value] = ['label' => __('Try Out :test', ['test' => self::LABELS[$key]]), 'url' => route('tryout.index', ['ujian' => $exam->value]), 'icon' => 'play'];
            }

            $url = self::officialUrl($key);

            if ($url !== null) {
                $official[] = ['label' => self::LABELS[$key], 'url' => $url];
            }
        }

        if ($practice === []) {
            $practice[] = ['label' => __('Latihan Try Out bahasa'), 'url' => route('tryout.index'), 'icon' => 'play'];
        }

        return ['practice' => array_values($practice), 'official' => $official];
    }

    /**
     * The official registration page of a test, only when it is a plain http/https address.
     */
    public static function officialUrl(string $key): ?string
    {
        $url = config("practice.official_urls.{$key}");

        if (! is_string($url) || preg_match('#^https?://[^\s<>"]+$#i', trim($url)) !== 1) {
            return null;
        }

        return trim($url);
    }
}
