<?php

namespace App\Services;

use App\Contracts\CoinServiceInterface;
use App\Contracts\EntitlementServiceInterface;
use App\Contracts\TryoutResultServiceInterface;
use App\Data\CriterionBandData;
use App\Data\TryoutAssessmentData;
use App\Data\TryoutResultData;
use App\Data\TryoutReviewItemData;
use App\Data\TryoutSectionResultData;
use App\Enums\AiFeedbackStatus;
use App\Enums\ContentStatus;
use App\Enums\TryoutAttemptStatus;
use App\Enums\TryoutSkill;
use App\Exceptions\TryoutReviewLockedException;
use App\Models\CoinTransaction;
use App\Models\Tryout;
use App\Models\TryoutAnswer;
use App\Models\TryoutAttempt;
use App\Models\TryoutAttemptSection;
use App\Models\TryoutQuestion;
use App\Models\TryoutSection;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Result page data of a Try Out attempt, the review and the study mode, all
 * Pro (revisi 2026-12-05: Gratis may take every subtest but sees no score).
 * The key and explanation only leave this service through review() and
 * study(), which refuse Gratis mentees, so they never reach a Gratis browser.
 */
class TryoutResultService implements TryoutResultServiceInterface
{
    private const UNLOCK_REASON = 'tryout_review';

    /**
     * @param  EntitlementServiceInterface  $entitlements  Plan rules (tryout_review).
     * @param  CoinServiceInterface  $coins  Diamond wallet (opening one attempt without Pro).
     */
    public function __construct(
        private readonly EntitlementServiceInterface $entitlements,
        private readonly CoinServiceInterface $coins,
    ) {}

    /**
     * {@inheritDoc}
     */
    public function canSeeResult(User $user, ?TryoutAttempt $attempt = null): bool
    {
        // With premium switched off there is nothing to buy, so the result stays open.
        return ! $this->entitlements->premiumEnabled()
            || $this->entitlements->can($user, 'tryout_result')
            || ($attempt !== null && $this->hasUnlocked($user, $attempt));
    }

    /**
     * {@inheritDoc}
     */
    public function unlockCost(User $user): int
    {
        // Flat non-Pro price (Pro has it included), so the non-Pro multiplier is not applied.
        return max(0, (int) config('coins.unlock.tryout_review', 296));
    }

    /**
     * {@inheritDoc}
     */
    public function hasUnlocked(User $user, TryoutAttempt $attempt): bool
    {
        return $attempt->user_id === $user->id && CoinTransaction::query()
            ->where('user_id', $user->id)
            ->where('reference', self::UNLOCK_REASON.':'.$attempt->id)
            ->exists();
    }

    /**
     * {@inheritDoc}
     */
    public function unlock(User $user, TryoutAttempt $attempt): void
    {
        $cost = $this->unlockCost($user);

        if ($attempt->user_id !== $user->id || $cost <= 0 || $attempt->status === TryoutAttemptStatus::InProgress) {
            throw ValidationException::withMessages(['unlock' => __('Hasil ini belum bisa dibuka.')]);
        }

        DB::transaction(function () use ($user, $attempt, $cost): void {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            if ($this->hasUnlocked($user, $attempt)) {
                return;
            }

            $this->coins->debit($user, $cost, self::UNLOCK_REASON, self::UNLOCK_REASON.':'.$attempt->id);
        });
    }

    /**
     * {@inheritDoc}
     */
    public function study(User $user, Tryout $tryout): Collection
    {
        if (! $this->entitlements->can($user, 'tryout_study')) {
            throw new TryoutReviewLockedException;
        }

        $exam_type = $tryout->exam_type;
        $items = collect();

        foreach ($tryout->sections()->orderBy('ordering')->get() as $section) {
            /** @var TryoutSection $section */
            $skill = $section->skill;
            $productive = ! $skill->isObjective();
            $sequence = 0;

            $questions = $section->poolQuestions()
                ->where('tryout_questions.status', ContentStatus::Published->value)
                ->with('unit')
                ->get()
                ->sortBy(fn (TryoutQuestion $question): array => [$question->tryout_unit_id ?? 0, $question->part ?? 0, $question->level, $question->number ?? 0, $question->id])
                ->values();

            foreach ($questions as $question) {
                $unit = $question->unit;

                $items->push(new TryoutReviewItemData(
                    skill: $skill->value,
                    sequence: ++$sequence,
                    code: $question->code,
                    prompt: $question->prompt,
                    options: $question->optionList(),
                    response: null,
                    is_correct: false,
                    answer_key: $question->answer_key,
                    accepted_answers: array_values(array_filter($question->accepted_answers ?? [], 'is_string')),
                    explanation: $question->explanation,
                    level_at_answer: $question->level,
                    unit_title: $unit?->title,
                    source_type: $question->source_type,
                    skill_label: $skill->labelFor($exam_type),
                    answered: false,
                    is_productive: $productive,
                    outline: array_values(array_filter($question->answer_outline ?? [], 'is_string')),
                    reached: true,
                    unit_code: $unit?->code,
                    unit_context: $unit?->context,
                    passage: filled($unit?->passage) ? $unit->passage : null,
                    transcript: filled($unit?->transcript) ? $unit->transcript : null,
                    audio_url: $unit?->audioUrl(),
                    image_url: $unit?->imageUrl(),
                ));
            }
        }

        return $items->values()->toBase();
    }

    /**
     * The result: bands, raw scores, final levels and W/S criteria (Pro; callers check canSeeResult()).
     */
    public function result(TryoutAttempt $attempt, User $viewer): TryoutResultData
    {
        $attempt->loadMissing(['tryout', 'sections.answers.question']);

        $sections = $attempt->sections
            ->map(fn (TryoutAttemptSection $section): TryoutSectionResultData => $this->sectionResult($section))
            ->values()
            ->all();

        $with_band = collect($sections)->filter(fn (TryoutSectionResultData $section): bool => $section->band !== null);
        $all_scored = $with_band->count() === count($sections) && $sections !== [];

        return new TryoutResultData(
            attempt_id: $attempt->id,
            tryout_title: $attempt->tryout->title,
            overall_band: $all_scored ? $attempt->overall_band : null,
            sections: $sections,
            is_estimate: true,
            can_review: $this->entitlements->can($viewer, 'tryout_review') || $this->hasUnlocked($viewer, $attempt),
            strongest: $with_band->count() >= 2 ? $with_band->sortByDesc('band')->first()?->label : null,
            weakest: $with_band->count() >= 2 ? $with_band->sortBy('band')->first()?->label : null,
            needs_assessment: collect($sections)->contains(fn (TryoutSectionResultData $section): bool => $section->needs_assessment),
        );
    }

    /**
     * Every question of the attempt with key and explanation (Pro only): all objective subtests, unanswered, skipped
     * and never-reached questions included (shown as "tidak dijawab"), with the passage/audio/transcript of their
     * unit, plus the Writing/Speaking prompts with the outline.
     *
     * @return Collection<int, TryoutReviewItemData>
     *
     * @throws TryoutReviewLockedException
     */
    public function review(User $user, TryoutAttempt $attempt): Collection
    {
        if (! $this->entitlements->can($user, 'tryout_review') && ! $this->hasUnlocked($user, $attempt)) {
            throw new TryoutReviewLockedException;
        }

        $attempt->loadMissing('tryout');
        $exam_type = $attempt->tryout->exam_type;

        return $attempt->answers()
            ->with(['question.unit', 'attemptSection'])
            ->orderBy('tryout_attempt_section_id')
            ->orderBy('sequence')
            ->get()
            ->map(function (TryoutAnswer $answer) use ($exam_type): TryoutReviewItemData {
                $question = $answer->question;
                $skill = $answer->attemptSection->skill;
                $productive = ! $skill->isObjective();
                $response = $productive && $skill === TryoutSkill::Speaking ? ($answer->transcript ?? $answer->response) : $answer->response;
                $unit = $question->unit;

                return new TryoutReviewItemData(
                    skill: $skill->value,
                    sequence: $answer->sequence,
                    code: $question->code,
                    prompt: $question->prompt,
                    options: $question->optionList(),
                    response: $response,
                    is_correct: (bool) $answer->is_correct,
                    answer_key: $question->answer_key,
                    accepted_answers: array_values(array_filter($question->accepted_answers ?? [], 'is_string')),
                    explanation: $question->explanation,
                    level_at_answer: $answer->level_at_answer,
                    unit_title: $question->unit?->title,
                    source_type: $question->source_type,
                    skill_label: $skill->labelFor($exam_type),
                    answered: $answer->answered_at !== null || filled($response),
                    is_productive: $productive,
                    outline: array_values(array_filter($question->answer_outline ?? [], 'is_string')),
                    reached: $answer->served_at !== null || $answer->answered_at !== null || $answer->skipped_at !== null,
                    unit_code: $unit?->code,
                    unit_context: $unit?->context,
                    passage: filled($unit?->passage) ? $unit->passage : null,
                    transcript: filled($unit?->transcript) ? $unit->transcript : null,
                    audio_url: $unit?->audioUrl(),
                    image_url: $unit?->imageUrl(),
                );
            })
            ->values()
            ->toBase();
    }

    /**
     * Result card of one subtest.
     */
    private function sectionResult(TryoutAttemptSection $section): TryoutSectionResultData
    {
        $skill = $section->skill;

        if ($skill->isObjective()) {
            return new TryoutSectionResultData(
                skill: $skill->value,
                label: $skill->labelFor($section->attempt->tryout->exam_type),
                raw_score: $section->raw_score,
                max_score: $section->max_score,
                band: $section->band,
                final_level: $section->final_level,
                ai_status: null,
            );
        }

        $items = [];
        $criteria = [];
        $summary = '';

        foreach ($section->answers as $answer) {
            $part = $answer->question->part ?? $answer->sequence;

            $items[] = [
                'label' => $skill->itemLabel($part),
                'band' => $skill === TryoutSkill::Writing ? $answer->band : null,
                'status' => $answer->ai_status?->value,
                'answer_id' => $answer->id,
                'can_retry' => $answer->canRetryAi(),
            ];
        }

        if ($skill === TryoutSkill::Writing) {
            // Criteria of the Writing subtest = weighted like the band (Task 2 counts twice).
            $criteria = $this->writingCriteria($section);
            $summary = (string) (TryoutAssessmentData::fromStored($section->answers->sortByDesc(fn (TryoutAnswer $answer): int => $answer->question->part ?? 0)->first()?->ai_assessment)->summary ?? '');
            $statuses = $section->answers->map(fn (TryoutAnswer $answer): ?AiFeedbackStatus => $answer->ai_status);
            $ai_status = $this->combinedStatus($statuses->all());
            $can_retry = collect($items)->contains(fn (array $item): bool => $item['can_retry']);
        } else {
            $assessment = TryoutAssessmentData::fromStored($section->ai_assessment);
            $criteria = $assessment->criteria ?? [];
            $summary = $assessment->summary ?? '';
            $ai_status = $section->ai_status;
            $max = (int) config('tryout.ai.max_retries_per_answer', 2);
            $can_retry = ($section->ai_status === AiFeedbackStatus::Failed || $section->isStalled()) && $section->ai_attempts <= $max;
        }

        return new TryoutSectionResultData(
            skill: $skill->value,
            label: $skill->labelFor($section->attempt->tryout->exam_type),
            raw_score: null,
            max_score: null,
            band: $section->band,
            final_level: null,
            ai_status: $ai_status?->value,
            criteria: $criteria,
            items: $items,
            summary: $summary,
            needs_assessment: $section->band === null && in_array($ai_status, [AiFeedbackStatus::Pending, AiFeedbackStatus::Processing], true),
            can_retry: $can_retry,
        );
    }

    /**
     * Writing criteria averaged over the tasks with Task 2 counted twice.
     *
     * @return array<int, CriterionBandData>
     */
    private function writingCriteria(TryoutAttemptSection $section): array
    {
        $weighted = [];

        foreach ($section->answers as $answer) {
            $assessment = TryoutAssessmentData::fromStored($answer->ai_assessment);

            if ($assessment === null) {
                return [];
            }

            $weight = ($answer->question->part ?? 1) === 2 ? 2 : 1;

            foreach ($assessment->criteria as $criterion) {
                $weighted[$criterion->key]['label'] ??= $criterion->label;
                $weighted[$criterion->key]['sum'] = ($weighted[$criterion->key]['sum'] ?? 0) + $criterion->band * $weight;
                $weighted[$criterion->key]['weight'] = ($weighted[$criterion->key]['weight'] ?? 0) + $weight;
                // Task 2 reason wins: it is the task that counts most.
                if ($weight === 2 || ! isset($weighted[$criterion->key]['reason'])) {
                    $weighted[$criterion->key]['reason'] = $criterion->reason;
                }
                if ($criterion->key === 'task') {
                    $weighted[$criterion->key]['label'] = 'Task Achievement / Response';
                }
            }
        }

        $strategy = new IeltsScoringStrategy;
        $criteria = [];

        foreach ($weighted as $key => $row) {
            $criteria[] = new CriterionBandData(
                key: (string) $key,
                label: (string) ($row['label'] ?? $key),
                band: $strategy->roundScore((float) ($row['sum'] ?? 0) / max(1, (int) ($row['weight'] ?? 1))),
                reason: (string) ($row['reason'] ?? ''),
            );
        }

        return $criteria;
    }

    /**
     * One status for several AI steps: failed > processing > pending > completed.
     *
     * @param  array<int, AiFeedbackStatus|null>  $statuses
     */
    private function combinedStatus(array $statuses): ?AiFeedbackStatus
    {
        $statuses = array_values(array_filter($statuses));

        foreach ([AiFeedbackStatus::Failed, AiFeedbackStatus::Processing, AiFeedbackStatus::Pending] as $status) {
            if (in_array($status, $statuses, true)) {
                return $status;
            }
        }

        return $statuses === [] ? null : AiFeedbackStatus::Completed;
    }
}
