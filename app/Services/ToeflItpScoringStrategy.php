<?php

namespace App\Services;

use App\Contracts\TryoutScoringStrategyInterface;
use App\Enums\TryoutExamType;
use App\Enums\TryoutSkill;

/**
 * TOEFL ITP (Level 1) scoring estimate: each section's correct answers are converted to 31-68 (Reading 31-67) with
 * the tables in config('tryout.toefl_itp.conversion'), total = sum x 10 / 3 (310-677). The band columns hold one
 * decimal, so a converted score is stored / 10 (57 -> 5.7) and the total is computed when shown.
 */
class ToeflItpScoringStrategy implements TryoutScoringStrategyInterface
{
    /**
     * Whether this strategy scores the exam type.
     */
    public function supports(TryoutExamType $exam_type): bool
    {
        return $exam_type === TryoutExamType::ToeflItp;
    }

    /**
     * Converted section score / 10. A section shorter than the real one is scaled to the real question count first.
     */
    public function bandFromRaw(TryoutSkill $skill, int $raw, int $max): float
    {
        $key = match ($skill) {
            TryoutSkill::Listening => 'listening',
            TryoutSkill::Structure => 'structure',
            default => 'reading',
        };
        /** @var array<int, int> $table */
        $table = (array) config('tryout.toefl_itp.conversion.'.$key, []);

        if ($table === [] || $max <= 0) {
            return 3.1;
        }

        $full = max(array_keys($table));
        $equivalent = (int) round(max(0, min($raw, $max)) / $max * $full);
        krsort($table, SORT_NUMERIC);
        $score = 31;

        foreach ($table as $minimum => $value) {
            if ($equivalent >= (int) $minimum) {
                $score = (int) $value;
                break;
            }
        }

        return $score / 10;
    }

    /**
     * TOEFL ITP has no Writing task; kept for the interface.
     */
    public function writingBand(float $task_one, float $task_two): float
    {
        return $this->roundScore(($task_one + $task_two) / 2);
    }

    /**
     * TOEFL ITP has no criteria; kept for the interface.
     *
     * @param  array<int, float>  $criteria
     */
    public function criteriaBand(array $criteria): float
    {
        return $criteria === [] ? 0.0 : $this->roundScore(array_sum($criteria) / count($criteria));
    }

    /**
     * Average of the stored section scores (the total shown is computed in overallDisplay()).
     *
     * @param  array<int, float>  $section_scores
     */
    public function overall(array $section_scores): float
    {
        return $section_scores === [] ? 3.1 : round(array_sum($section_scores) / count($section_scores), 1);
    }

    /**
     * Keep one decimal.
     */
    public function roundScore(float $value): float
    {
        return round($value, 1);
    }

    /**
     * Not used by TOEFL ITP.
     */
    public function fromAssessmentScale(float $value): float
    {
        return $this->roundScore($value);
    }

    /**
     * Converted section score ("57").
     */
    public function sectionDisplay(float $band): string
    {
        return (string) (int) round($band * 10);
    }

    /**
     * Total on the 310-677 scale ("523").
     *
     * @param  array<int, float>  $section_bands
     */
    public function overallDisplay(float $overall, array $section_bands): string
    {
        if ($section_bands === []) {
            return (string) (int) round($overall * 100);
        }

        $sum = array_sum(array_map(fn (float $band): int => (int) round($band * 10), $section_bands));

        return (string) (int) round($sum * 10 / 3);
    }

    /**
     * Caption under the total.
     */
    public function overallLabel(): string
    {
        return 'skor total (310-677)';
    }

    /**
     * Ring fill on the 310-677 scale (stored overall = average converted score / 10).
     */
    public function ringPercent(float $overall): int
    {
        $total = $overall * 100;

        return (int) round(max(0.0, min(1.0, ($total - 310) / 367)) * 100);
    }
}
