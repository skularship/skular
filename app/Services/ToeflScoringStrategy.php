<?php

namespace App\Services;

use App\Contracts\TryoutScoringStrategyInterface;
use App\Enums\TryoutExamType;
use App\Enums\TryoutSkill;

/**
 * TOEFL iBT scoring, format since January 2026: every section on the 1-6 band scale (steps of 0.5), overall = the
 * average rounded to the nearest half band. Reading/Listening come from the percent correct
 * (config('tryout.toefl.percent_bands')); Writing/Speaking are graded by the AI on the 0-9 criteria scale and
 * converted with config('tryout.toefl.from_assessment'). Estimates for practice, not ETS scores.
 */
class ToeflScoringStrategy implements TryoutScoringStrategyInterface
{
    /**
     * Whether this strategy scores the exam type.
     */
    public function supports(TryoutExamType $exam_type): bool
    {
        return $exam_type === TryoutExamType::Toefl;
    }

    /**
     * Band from the percent correct.
     */
    public function bandFromRaw(TryoutSkill $skill, int $raw, int $max): float
    {
        if ($max <= 0) {
            return 1.0;
        }

        return $this->lookup((array) config('tryout.toefl.percent_bands', []), $raw / $max * 100, 1.0);
    }

    /**
     * Writing band: Email and Academic Discussion count the same, then converted to 1-6.
     */
    public function writingBand(float $task_one, float $task_two): float
    {
        return $this->fromAssessmentScale(($task_one + $task_two) / 2);
    }

    /**
     * Average of the criteria on the 0-9 assessment scale.
     *
     * @param  array<int, float>  $criteria
     */
    public function criteriaBand(array $criteria): float
    {
        if ($criteria === []) {
            return 0.0;
        }

        return $this->roundScore(array_sum($criteria) / count($criteria));
    }

    /**
     * Average of the four sections, rounded to the nearest half band (1-6).
     *
     * @param  array<int, float>  $section_scores
     */
    public function overall(array $section_scores): float
    {
        if ($section_scores === []) {
            return 1.0;
        }

        $average = round(array_sum($section_scores) / count($section_scores), 4);

        return max(1.0, min(6.0, floor($average * 2 + 0.5) / 2));
    }

    /**
     * Round an assessment criterion to the nearest half on the 0-9 scale.
     */
    public function roundScore(float $value): float
    {
        return max(0.0, min(9.0, floor(round($value, 4) * 2 + 0.5) / 2));
    }

    /**
     * Convert a 0-9 assessment band to the TOEFL 1-6 band.
     */
    public function fromAssessmentScale(float $value): float
    {
        return $this->lookup((array) config('tryout.toefl.from_assessment', []), $this->roundScore($value), 1.0);
    }

    /**
     * One decimal with a comma ("4,5").
     */
    public function sectionDisplay(float $band): string
    {
        return number_format($band, 1, ',', '');
    }

    /**
     * The overall band ("4,5").
     *
     * @param  array<int, float>  $section_bands
     */
    public function overallDisplay(float $overall, array $section_bands): string
    {
        return $this->sectionDisplay($overall);
    }

    /**
     * Caption under the overall band.
     */
    public function overallLabel(): string
    {
        return 'band overall (1-6)';
    }

    /**
     * Ring fill on the 1-6 scale.
     */
    public function ringPercent(float $overall): int
    {
        return (int) round(max(0.0, min(6.0, $overall)) / 6 * 100);
    }

    /**
     * Highest row whose minimum is reached ([minimum => value], read from the top).
     *
     * @param  array<int|string, float|int>  $table
     */
    private function lookup(array $table, float $value, float $floor): float
    {
        krsort($table, SORT_NUMERIC);

        foreach ($table as $minimum => $band) {
            if ($value >= (float) $minimum) {
                return (float) $band;
            }
        }

        return $floor;
    }
}
