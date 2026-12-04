<?php

namespace App\Services;

use App\Contracts\TryoutScoringStrategyInterface;
use App\Enums\TryoutExamType;
use App\Enums\TryoutSkill;

/**
 * Digital SAT scoring estimate: Reading and Writing and Math each 200-800 (steps of 10) from the percent correct
 * (config('tryout.sat.percent_scores')), total 400-1600. The band columns hold one decimal, so a section score is
 * stored as score / 100 (630 -> 6.3) and the total is shown as the sum of the sections. No Writing/Speaking.
 */
class SatScoringStrategy implements TryoutScoringStrategyInterface
{
    /**
     * Whether this strategy scores the exam type.
     */
    public function supports(TryoutExamType $exam_type): bool
    {
        return $exam_type === TryoutExamType::Sat;
    }

    /**
     * Section score / 100 from the percent correct.
     */
    public function bandFromRaw(TryoutSkill $skill, int $raw, int $max): float
    {
        $percent = $max <= 0 ? 0.0 : $raw / $max * 100;
        $table = (array) config('tryout.sat.percent_scores', []);
        krsort($table, SORT_NUMERIC);
        $score = 200;

        foreach ($table as $minimum => $value) {
            if ($percent >= (float) $minimum) {
                $score = (int) $value;
                break;
            }
        }

        return max(200, min(800, $score)) / 100;
    }

    /**
     * The SAT has no Writing task; kept for the interface.
     */
    public function writingBand(float $task_one, float $task_two): float
    {
        return $this->roundScore(($task_one + $task_two) / 2);
    }

    /**
     * The SAT has no criteria; kept for the interface.
     *
     * @param  array<int, float>  $criteria
     */
    public function criteriaBand(array $criteria): float
    {
        return $criteria === [] ? 0.0 : $this->roundScore(array_sum($criteria) / count($criteria));
    }

    /**
     * Average of the two stored section scores (the total shown is their sum, see overallDisplay()).
     *
     * @param  array<int, float>  $section_scores
     */
    public function overall(array $section_scores): float
    {
        return $section_scores === [] ? 2.0 : round(array_sum($section_scores) / count($section_scores), 1);
    }

    /**
     * Keep one decimal (a stored section score is already a multiple of 0.1).
     */
    public function roundScore(float $value): float
    {
        return round($value, 1);
    }

    /**
     * Not used by the SAT.
     */
    public function fromAssessmentScale(float $value): float
    {
        return $this->roundScore($value);
    }

    /**
     * Section score on the 200-800 scale ("630").
     */
    public function sectionDisplay(float $band): string
    {
        return (string) (int) round($band * 100);
    }

    /**
     * Total of the sections on the 400-1600 scale ("1250").
     *
     * @param  array<int, float>  $section_bands
     */
    public function overallDisplay(float $overall, array $section_bands): string
    {
        $total = array_sum(array_map(fn (float $band): int => (int) round($band * 100), $section_bands));

        return (string) ($total > 0 ? $total : (int) round($overall * 200));
    }

    /**
     * Caption under the total.
     */
    public function overallLabel(): string
    {
        return 'skor total (400-1600)';
    }

    /**
     * Ring fill on the 400-1600 scale (stored overall = average section / 100, 2.0-8.0).
     */
    public function ringPercent(float $overall): int
    {
        return (int) round(max(0.0, min(1.0, ($overall - 2.0) / 6.0)) * 100);
    }
}
