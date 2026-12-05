<?php

namespace App\Services;

use App\Contracts\TryoutScoringStrategyInterface;
use App\Enums\TryoutExamType;
use App\Enums\TryoutSkill;

/**
 * Tes Bakat Skolastik (gaya seleksi LPDP) practice score: each subtest 0-100 from the percent correct, total 0-300
 * (sum of Verbal, Kuantitatif, Penalaran). Real cut-off scores are set by the organiser every year, so this is only
 * a practice estimate. Stored / 10 in the band columns (73 -> 7.3).
 */
class TbsScoringStrategy implements TryoutScoringStrategyInterface
{
    /**
     * Whether this strategy scores the exam type.
     */
    public function supports(TryoutExamType $exam_type): bool
    {
        return $exam_type === TryoutExamType::Tbs;
    }

    /**
     * Percent correct / 10.
     */
    public function bandFromRaw(TryoutSkill $skill, int $raw, int $max): float
    {
        if ($max <= 0) {
            return 0.0;
        }

        return round(max(0, min($raw, $max)) / $max * 100) / 10;
    }

    /**
     * No Writing task; kept for the interface.
     */
    public function writingBand(float $task_one, float $task_two): float
    {
        return $this->roundScore(($task_one + $task_two) / 2);
    }

    /**
     * No criteria; kept for the interface.
     *
     * @param  array<int, float>  $criteria
     */
    public function criteriaBand(array $criteria): float
    {
        return $criteria === [] ? 0.0 : $this->roundScore(array_sum($criteria) / count($criteria));
    }

    /**
     * Average of the stored subtest scores.
     *
     * @param  array<int, float>  $section_scores
     */
    public function overall(array $section_scores): float
    {
        return $section_scores === [] ? 0.0 : round(array_sum($section_scores) / count($section_scores), 1);
    }

    /**
     * Keep one decimal.
     */
    public function roundScore(float $value): float
    {
        return round($value, 1);
    }

    /**
     * Not used by the TBS.
     */
    public function fromAssessmentScale(float $value): float
    {
        return $this->roundScore($value);
    }

    /**
     * Subtest score 0-100 ("73").
     */
    public function sectionDisplay(float $band): string
    {
        return (string) (int) round($band * 10);
    }

    /**
     * Total 0-300 ("214").
     *
     * @param  array<int, float>  $section_bands
     */
    public function overallDisplay(float $overall, array $section_bands): string
    {
        if ($section_bands === []) {
            return (string) (int) round($overall * 30);
        }

        return (string) array_sum(array_map(fn (float $band): int => (int) round($band * 10), $section_bands));
    }

    /**
     * Caption under the total.
     */
    public function overallLabel(): string
    {
        return 'skor total (0-300)';
    }

    /**
     * Ring fill on the 0-300 scale (stored overall = average subtest score / 10).
     */
    public function ringPercent(float $overall): int
    {
        return (int) round(max(0.0, min(10.0, $overall)) * 10);
    }
}
