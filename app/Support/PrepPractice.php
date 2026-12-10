<?php

namespace App\Support;

use App\Enums\TryoutExamType;
use App\Models\Scholarship;

/**
 * "Latihan bareng Skular" for one selection (revisi 2026-12-10, keputusan Farhan): the Skular practice that fits
 * a scholarship's selection (Try Out for the language test it asks, Tes IQ and Tes Bakat Skolastik for the other
 * tests) and the official sites where the real certificates (IELTS, Duolingo, TOEFL, ...) are booked.
 * Reads only config('certificates') and the scholarship's own requirement tags and language minimums.
 */
final class PrepPractice
{
    /**
     * Certificate test keys a scholarship names, in config order (language minimums and test requirement tags).
     *
     * @return list<string>
     */
    public static function askedTests(?Scholarship $scholarship): array
    {
        if ($scholarship === null) {
            return [];
        }

        $tags = is_array($scholarship->requirement_tags) ? $scholarship->requirement_tags : [];
        $asked = [...array_keys($scholarship->languageMinimums()), ...array_filter($tags, 'is_string')];

        return array_values(array_filter(
            array_keys(self::tests()),
            fn (string $key): bool => in_array($key, $asked, true),
        ));
    }

    /**
     * Practice buttons for a scholarship's selection.
     *
     * @param  string  $focus  bahasa (language score step), potensi (other tests step) or semua (scholarship info).
     * @return list<array{key: string, label: string, url: string, icon: string}>
     */
    public static function practices(?Scholarship $scholarship, string $focus = 'semua'): array
    {
        $buttons = [];

        if ($focus !== 'potensi') {
            $exams = array_values(array_unique(array_filter(array_map(
                fn (string $key): ?string => self::tests()[$key]['tryout'] ?? null,
                self::askedTests($scholarship),
            ))));

            if ($exams === []) {
                $exams = array_values(array_filter((array) config('certificates.default_tryouts', []), 'is_string'));
            }

            foreach ($exams as $value) {
                $exam = TryoutExamType::tryFrom($value);

                if ($exam !== null && $exam->isEnabled()) {
                    $buttons[] = [
                        'key' => 'tryout-'.$exam->value,
                        'label' => __('Try Out :exam', ['exam' => $exam->getLabel()]),
                        'url' => route('tryout.index', ['ujian' => $exam->value]),
                        'icon' => 'academic-cap',
                    ];
                }
            }
        }

        if ($focus !== 'bahasa') {
            $buttons[] = [
                'key' => 'iq',
                'label' => __('Tes IQ'),
                'url' => route('iq.index'),
                'icon' => 'light-bulb',
            ];

            if (TryoutExamType::Tbs->isEnabled()) {
                $buttons[] = [
                    'key' => 'tryout-tbs',
                    'label' => __('Try Out :exam', ['exam' => TryoutExamType::Tbs->getLabel()]),
                    'url' => route('tryout.index', ['ujian' => TryoutExamType::Tbs->value]),
                    'icon' => 'academic-cap',
                ];
            }
        }

        return $buttons;
    }

    /**
     * Official certificate sites: the tests the scholarship names first, then the other language tests
     * (without a scholarship: every configured test).
     *
     * @return list<array{key: string, label: string, url: string, host: string, asked: bool}>
     */
    public static function certificates(?Scholarship $scholarship = null): array
    {
        $asked = self::askedTests($scholarship);
        $rows = [];

        foreach (self::tests() as $key => $test) {
            $is_asked = in_array($key, $asked, true);

            // On a scholarship, admission tests (SAT) are only listed when it asks for them; Latihan lists every test.
            if ($scholarship !== null && ! $is_asked && $test['group'] !== 'bahasa') {
                continue;
            }

            $rows[] = ['key' => $key, 'label' => $test['label'], 'url' => $test['url'], 'host' => $test['host'], 'asked' => $is_asked];
        }

        usort($rows, fn (array $a, array $b): int => (int) $b['asked'] <=> (int) $a['asked']);

        return $rows;
    }

    /**
     * Configured certificate tests with an http(s) url only.
     *
     * @return array<string, array{label: string, url: string, host: string, tryout: string|null, group: string}>
     */
    private static function tests(): array
    {
        $tests = [];

        foreach ((array) config('certificates.tests', []) as $key => $test) {
            if (is_string($key) && is_array($test) && is_string($test['url'] ?? null) && preg_match('#^https?://#i', $test['url']) === 1) {
                $tests[$key] = [
                    'label' => (string) ($test['label'] ?? $key),
                    'url' => $test['url'],
                    'host' => (string) ($test['host'] ?? parse_url($test['url'], PHP_URL_HOST)),
                    'tryout' => is_string($test['tryout'] ?? null) ? $test['tryout'] : null,
                    'group' => (string) ($test['group'] ?? 'bahasa'),
                ];
            }
        }

        return $tests;
    }
}
