<?php

namespace App\Contracts;

use App\Enums\TryoutExamType;
use App\Enums\TryoutSkill;

/**
 * Score formulas of one exam type (IELTS, TOEFL iBT, SAT). Adding an exam
 * means adding a strategy, never editing another exam's formulas (PRD 2.3).
 */
interface TryoutScoringStrategyInterface
{
    /**
     * Whether this strategy scores the exam type.
     */
    public function supports(TryoutExamType $exam_type): bool;

    /**
     * Score of an objective subtest from its raw score.
     *
     * @param  int  $raw  Correct answers.
     * @param  int  $max  Question count of the subtest.
     */
    public function bandFromRaw(TryoutSkill $skill, int $raw, int $max): float;

    /**
     * Score of the Writing subtest from its two task bands.
     */
    public function writingBand(float $task_one, float $task_two): float;

    /**
     * Score of one AI-assessed item from its criteria bands.
     *
     * @param  array<int, float>  $criteria
     */
    public function criteriaBand(array $criteria): float;

    /**
     * Overall score from the subtest scores.
     *
     * @param  array<int, float>  $section_scores
     */
    public function overall(array $section_scores): float;

    /**
     * Round a score the way this exam reports it.
     */
    public function roundScore(float $value): float;

    /**
     * Section band of a Writing/Speaking subtest from the AI assessment, which always grades on the 0-9 criteria
     * scale (IELTS: the same band rounded; TOEFL: converted to 1-6).
     */
    public function fromAssessmentScale(float $value): float;

    /**
     * How a stored section score is shown ("6,5", "4,5", "630").
     */
    public function sectionDisplay(float $band): string;

    /**
     * How the overall score is shown, from the stored overall and the section scores (SAT shows the sum).
     *
     * @param  array<int, float>  $section_bands
     */
    public function overallDisplay(float $overall, array $section_bands): string;

    /**
     * Caption under the overall score ("band overall", "skor total").
     */
    public function overallLabel(): string;

    /**
     * How full the result ring is (0-100) for an overall score.
     */
    public function ringPercent(float $overall): int;
}
