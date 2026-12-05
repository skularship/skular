<?php

namespace App\Services;

use App\Contracts\AdaptiveQuestionSelectorInterface;
use App\Contracts\AnswerCheckerInterface;
use App\Contracts\TryoutAnswerServiceInterface;
use App\Contracts\TryoutAttemptServiceInterface;
use App\Data\TryoutAnswerResultData;
use App\Data\TryoutQuestionViewData;
use App\Data\TryoutUnitViewData;
use App\Enums\TryoutMode;
use App\Enums\TryoutSectionStatus;
use App\Enums\TryoutSkill;
use App\Exceptions\TryoutAnswerRejectedException;
use App\Exceptions\TryoutSectionExpiredException;
use App\Models\TryoutAnswer;
use App\Models\TryoutAttemptSection;
use App\Models\TryoutQuestion;
use App\Models\TryoutUnit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Serves questions and stores answers of a Try Out subtest.
 *
 * A question row is written before it is shown, so refreshing, reconnecting
 * or switching device shows the same question (and refreshing never finds
 * an easier one). Answers are accepted only for the active question, only
 * before the deadline (+ grace), under a lock on the subtest row, and are
 * stored before they are checked.
 */
class TryoutAnswerService implements TryoutAnswerServiceInterface
{
    /**
     * @param  AdaptiveQuestionSelectorInterface  $selector  Picks the next question.
     * @param  AnswerCheckerInterface  $checker  Checks answers against the key.
     * @param  TryoutAttemptServiceInterface  $attempts  Closes finished/expired subtests.
     */
    public function __construct(
        private readonly AdaptiveQuestionSelectorInterface $selector,
        private readonly AnswerCheckerInterface $checker,
        private readonly TryoutAttemptServiceInterface $attempts,
    ) {}

    /**
     * The question served but not answered yet, serving a new one when needed.
     */
    public function currentQuestion(TryoutAttemptSection $attempt_section): ?TryoutQuestionViewData
    {
        if ($this->attempts->closeExpired($attempt_section) || $attempt_section->status !== TryoutSectionStatus::InProgress) {
            return null;
        }

        $row = DB::transaction(function () use ($attempt_section): ?TryoutAnswer {
            $locked = TryoutAttemptSection::query()->whereKey($attempt_section->id)->lockForUpdate()->firstOrFail();

            return $this->nextActive($locked)['row'];
        });

        $attempt_section->refresh();

        if ($row === null) {
            // Pool exhausted or question count reached: close the subtest.
            if ($attempt_section->status === TryoutSectionStatus::InProgress) {
                $this->attempts->submitSection($attempt_section);
            }

            return null;
        }

        return $this->viewOf($attempt_section, $row);
    }

    /**
     * Every prompt of a Writing/Speaking subtest in task/part order.
     *
     * @return array<int, TryoutQuestionViewData>
     */
    public function productivePrompts(TryoutAttemptSection $attempt_section): array
    {
        $rows = $attempt_section->answers()->with('question')->get();
        $total = $rows->count();

        return $rows->map(fn (TryoutAnswer $row): TryoutQuestionViewData => TryoutQuestionViewData::fromQuestion($row->question, $row->sequence, $total))
            ->values()
            ->all();
    }

    /**
     * Store and check a Listening/Reading answer, then serve the next question.
     *
     * @throws TryoutSectionExpiredException
     * @throws TryoutAnswerRejectedException
     */
    public function answerObjective(TryoutAttemptSection $attempt_section, string $code, string $response): TryoutAnswerResultData
    {
        $response = mb_substr(trim($response), 0, 500);

        $this->guardDeadline($attempt_section);

        $outcome = DB::transaction(function () use ($attempt_section, $code, $response): array {
            $locked = $this->lockOpenSection($attempt_section);

            if (! $locked->skill->isObjective()) {
                throw new TryoutAnswerRejectedException('Subtes ini tidak memakai jawaban pilihan.');
            }

            $row = $this->pendingRow($locked);

            if ($row === null || $row->question->code !== $code) {
                throw new TryoutAnswerRejectedException;
            }

            $question = $row->question;
            $level = $locked->current_level ?? $locked->section->start_level;

            // Store first (AGENTS rule 9), then check.
            $row->forceFill([
                'response' => $response,
                'answered_at' => now(),
                'word_count' => $this->checker->countWords($response),
                'over_word_limit' => $question->word_limit !== null && $this->checker->countWords($response) > $question->word_limit,
                'time_spent_seconds' => $row->served_at === null ? null : (int) $row->served_at->diffInSeconds(now()),
            ])->save();

            $correct = $this->checker->isCorrect($question, $response);

            $row->forceFill(['is_correct' => $correct, 'score' => $correct ? $question->max_score : 0])->save();

            $locked->forceFill(['current_level' => $this->selector->nextLevel($level, $correct)])->save();

            $answered = $locked->answers()->whereNotNull('answered_at')->count();
            $finished = $answered >= $locked->section->question_count;
            $next = $finished ? ['row' => null, 'new_block' => false] : $this->nextActive($locked);

            return [
                'answered' => $answered,
                'next' => $next['row'],
                'finished' => $finished || $next['row'] === null,
                'new_block' => $next['new_block'],
            ];
        });

        $attempt_section->refresh();

        if ($outcome['finished']) {
            $this->attempts->submitSection($attempt_section);

            return new TryoutAnswerResultData(null, true, $outcome['answered']);
        }

        /** @var TryoutAnswer $next */
        $next = $outcome['next'];

        return new TryoutAnswerResultData(
            next_question: $this->viewOf($attempt_section, $next),
            section_finished: false,
            answered_count: $outcome['answered'],
            new_block: $outcome['new_block'],
        );
    }

    /**
     * "Lewati dulu": set the active question aside (still unanswered) and show the next one. Allowed only for exams
     * whose real test lets candidates come back to a question (config tryout.skip.exam_types). When nothing new is
     * left, the earliest skipped question comes back; skipping the only question left is refused.
     *
     * @throws TryoutSectionExpiredException
     * @throws TryoutAnswerRejectedException
     */
    public function skipObjective(TryoutAttemptSection $attempt_section, string $code): TryoutAnswerResultData
    {
        $this->guardDeadline($attempt_section);

        $outcome = DB::transaction(function () use ($attempt_section, $code): array {
            $locked = $this->lockOpenSection($attempt_section);
            $this->assertSkippable($locked);

            $row = $this->pendingRow($locked);

            if ($row === null || $row->question->code !== $code) {
                throw new TryoutAnswerRejectedException;
            }

            $row->forceFill(['skipped_at' => now()])->save();

            $next = $this->nextActive($locked, except: $row->id);

            if ($next['row'] === null || $next['row']->id === $row->id) {
                $row->forceFill(['skipped_at' => null])->save();

                throw new TryoutAnswerRejectedException('Ini soal terakhir yang tersisa. Jawab dulu ya, atau selesaikan subtesnya.');
            }

            return [
                'answered' => $locked->answers()->whereNotNull('answered_at')->count(),
                'next' => $next['row'],
                'new_block' => $next['new_block'],
            ];
        });

        $attempt_section->refresh();

        /** @var TryoutAnswer $next */
        $next = $outcome['next'];

        return new TryoutAnswerResultData(
            next_question: $this->viewOf($attempt_section, $next),
            section_finished: false,
            answered_count: $outcome['answered'],
            new_block: $outcome['new_block'],
        );
    }

    /**
     * Open a skipped question again; the question that was active is set aside as skipped.
     *
     * @throws TryoutSectionExpiredException
     * @throws TryoutAnswerRejectedException
     */
    public function openSkipped(TryoutAttemptSection $attempt_section, string $code): TryoutQuestionViewData
    {
        $this->guardDeadline($attempt_section);

        $row = DB::transaction(function () use ($attempt_section, $code): TryoutAnswer {
            $locked = $this->lockOpenSection($attempt_section);
            $this->assertSkippable($locked);

            $target = $locked->answers()
                ->whereNull('answered_at')
                ->whereNotNull('skipped_at')
                ->whereHas('question', fn ($query) => $query->where('code', $code))
                ->with('question')
                ->first();

            if ($target === null) {
                throw new TryoutAnswerRejectedException('Soal ini sudah dijawab atau bukan soal yang kamu lewati.');
            }

            $this->pendingRow($locked)?->forceFill(['skipped_at' => now()])->save();
            $target->forceFill(['skipped_at' => null])->save();

            return $target;
        });

        $attempt_section->refresh();

        return $this->viewOf($attempt_section, $row);
    }

    /**
     * Open an answered objective question again (revisi 2026-12-05): exams whose real test lets candidates go back to
     * a question (config tryout.skip.exam_types) may change an answer while the subtest is still open. The active
     * question stays active; this only returns the view and the stored answer.
     *
     * @return array{question: TryoutQuestionViewData, response: string}
     *
     * @throws TryoutSectionExpiredException
     * @throws TryoutAnswerRejectedException
     */
    public function openAnswered(TryoutAttemptSection $attempt_section, string $code): array
    {
        $this->guardDeadline($attempt_section);

        if ($attempt_section->status !== TryoutSectionStatus::InProgress) {
            throw new TryoutAnswerRejectedException;
        }

        $this->assertSkippable($attempt_section);

        $row = $this->answeredRow($attempt_section, $code);

        return ['question' => $this->viewOf($attempt_section, $row), 'response' => (string) $row->response];
    }

    /**
     * Change the answer of an answered objective question. The routing level chosen when it was first answered stays
     * (like a multistage test: routing is done); the stored answer, correctness and score follow the new answer.
     *
     * @throws TryoutSectionExpiredException
     * @throws TryoutAnswerRejectedException
     */
    public function reviseObjective(TryoutAttemptSection $attempt_section, string $code, string $response): void
    {
        $response = mb_substr(trim($response), 0, 500);

        if ($response === '') {
            throw new TryoutAnswerRejectedException('Pilih atau tulis jawabanmu dulu ya.');
        }

        $this->guardDeadline($attempt_section);

        DB::transaction(function () use ($attempt_section, $code, $response): void {
            $locked = $this->lockOpenSection($attempt_section);
            $this->assertSkippable($locked);

            $row = $this->answeredRow($locked, $code);
            $question = $row->question;
            $correct = $this->checker->isCorrect($question, $response);

            $row->forceFill([
                'response' => $response,
                'word_count' => $this->checker->countWords($response),
                'over_word_limit' => $question->word_limit !== null && $this->checker->countWords($response) > $question->word_limit,
                'is_correct' => $correct,
                'score' => $correct ? $question->max_score : 0,
            ])->save();
        });

        $attempt_section->refresh();
    }

    /**
     * The answered row of a question in this subtest.
     *
     * @throws TryoutAnswerRejectedException
     */
    private function answeredRow(TryoutAttemptSection $attempt_section, string $code): TryoutAnswer
    {
        $row = $attempt_section->answers()
            ->whereNotNull('answered_at')
            ->whereHas('question', fn ($query) => $query->where('code', $code))
            ->with('question')
            ->first();

        if ($row === null) {
            throw new TryoutAnswerRejectedException('Soal ini belum kamu jawab.');
        }

        return $row;
    }

    /**
     * Number panel of an objective subtest: one entry per served question.
     *
     * @return array<int, array{sequence: int, code: string, state: string}> state: answered|skipped|current
     */
    public function questionSlots(TryoutAttemptSection $attempt_section): array
    {
        return $attempt_section->answers()
            ->with('question:id,code')
            ->orderBy('sequence')
            ->get()
            ->map(fn (TryoutAnswer $row): array => [
                'sequence' => $row->sequence,
                'code' => $row->question->code,
                'state' => match (true) {
                    $row->answered_at !== null => 'answered',
                    $row->skipped_at !== null => 'skipped',
                    default => 'current',
                },
            ])
            ->values()
            ->all();
    }

    /**
     * Autosave a Writing task (every few seconds and when switching tasks).
     *
     * @throws TryoutSectionExpiredException
     * @throws TryoutAnswerRejectedException
     */
    public function saveEssay(TryoutAttemptSection $attempt_section, string $code, string $text): TryoutAnswer
    {
        $text = mb_substr($text, 0, (int) config('tryout.writing.max_characters', 8000));

        $this->guardDeadline($attempt_section);

        return DB::transaction(function () use ($attempt_section, $code, $text): TryoutAnswer {
            $locked = $this->lockOpenSection($attempt_section);

            if ($locked->skill !== TryoutSkill::Writing) {
                throw new TryoutAnswerRejectedException('Subtes ini bukan Writing.');
            }

            $row = $this->rowByCode($locked, $code);

            $row->forceFill([
                'response' => $text,
                'word_count' => $this->checker->countWords($text),
                'answered_at' => now(),
            ])->save();

            return $row;
        });
    }

    /**
     * Store the transcript of a Speaking part, made by the mentee's browser (Web Speech API).
     *
     * No audio reaches the server. A new take of the same part replaces the
     * previous transcript. The text is untrusted data: it is trimmed, length
     * capped and only ever read by the assessor as data.
     *
     * @throws ValidationException
     * @throws TryoutSectionExpiredException
     * @throws TryoutAnswerRejectedException
     */
    public function saveSpokenAnswer(TryoutAttemptSection $attempt_section, string $code, string $transcript, int $seconds): TryoutAnswer
    {
        $transcript = trim((string) preg_replace('/\s+/u', ' ', $transcript));

        Validator::make(['transcript' => $transcript, 'seconds' => $seconds], [
            'transcript' => ['nullable', 'string', 'max:'.(int) config('tryout.speaking.max_transcript_characters', 6000)],
            'seconds' => ['integer', 'min:0', 'max:'.(int) config('tryout.speaking.max_part_seconds', 600)],
        ], [], ['transcript' => 'transkrip', 'seconds' => 'durasi'])->validate();

        $this->guardDeadline($attempt_section);

        return DB::transaction(function () use ($attempt_section, $code, $transcript, $seconds): TryoutAnswer {
            $locked = $this->lockOpenSection($attempt_section);

            if ($locked->skill !== TryoutSkill::Speaking) {
                throw new TryoutAnswerRejectedException('Subtes ini bukan Speaking.');
            }

            $row = $this->rowByCode($locked, $code);

            $row->forceFill([
                'transcript' => $transcript,
                'word_count' => $this->checker->countWords($transcript),
                'time_spent_seconds' => $seconds,
                'answered_at' => now(),
            ])->save();

            return $row;
        });
    }

    /**
     * Count one Listening audio play of the active unit when the mode still allows it.
     */
    public function registerAudioPlay(TryoutAttemptSection $attempt_section, string $unit_code): bool
    {
        return DB::transaction(function () use ($attempt_section, $unit_code): bool {
            $locked = TryoutAttemptSection::query()->whereKey($attempt_section->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== TryoutSectionStatus::InProgress || $locked->isExpired()) {
                return false;
            }

            if ($locked->currentUnit?->code !== $unit_code) {
                return false;
            }

            $allowed = $this->playsAllowed($locked);
            $plays = $locked->audio_plays ?? [];
            $used = (int) ($plays[$unit_code] ?? 0);

            if ($used >= $allowed) {
                return false;
            }

            $plays[$unit_code] = $used + 1;
            $locked->forceFill(['audio_plays' => $plays])->save();
            $attempt_section->audio_plays = $plays;

            return true;
        });
    }

    /**
     * Lock the subtest row and make sure it still accepts answers.
     *
     * @throws TryoutSectionExpiredException
     * @throws TryoutAnswerRejectedException
     */
    private function lockOpenSection(TryoutAttemptSection $attempt_section): TryoutAttemptSection
    {
        $locked = TryoutAttemptSection::query()->whereKey($attempt_section->id)->lockForUpdate()->firstOrFail();

        // guardDeadline() already closed an expired subtest before the transaction;
        // this only catches a deadline passing in between.
        if ($locked->isExpired()) {
            throw new TryoutSectionExpiredException;
        }

        if ($locked->status !== TryoutSectionStatus::InProgress) {
            throw new TryoutAnswerRejectedException('Subtes ini sudah selesai.');
        }

        return $locked;
    }

    /**
     * Close an expired subtest and refuse the answer (the deadline is the server's, not the browser's).
     *
     * @throws TryoutSectionExpiredException
     */
    private function guardDeadline(TryoutAttemptSection $attempt_section): void
    {
        $fresh = $attempt_section->fresh() ?? $attempt_section;

        if ($fresh->status === TryoutSectionStatus::InProgress && $this->attempts->closeExpired($fresh)) {
            $attempt_section->refresh();

            throw new TryoutSectionExpiredException;
        }
    }

    /**
     * The served row of a question in a Writing/Speaking subtest.
     *
     * @throws TryoutAnswerRejectedException
     */
    private function rowByCode(TryoutAttemptSection $attempt_section, string $code): TryoutAnswer
    {
        $row = $attempt_section->answers()
            ->whereHas('question', fn ($query) => $query->where('code', $code))
            ->first();

        if ($row === null) {
            throw new TryoutAnswerRejectedException('Soal ini bukan bagian dari subtesmu.');
        }

        return $row;
    }

    /**
     * The served, unanswered row of an objective subtest.
     */
    private function pendingRow(TryoutAttemptSection $attempt_section): ?TryoutAnswer
    {
        return $attempt_section->answers()
            ->whereNull('answered_at')
            ->whereNull('skipped_at')
            ->orderBy('sequence')
            ->with('question')
            ->first();
    }

    /**
     * The question to show now: the active one, else a newly served one, else the earliest skipped one (opened
     * again). new_block is true only when a fresh question opens another unit.
     *
     * @param  int|null  $except  Skipped row to bring back only when no other is left.
     * @return array{row: TryoutAnswer|null, new_block: bool}
     */
    private function nextActive(TryoutAttemptSection $attempt_section, ?int $except = null): array
    {
        $active = $this->pendingRow($attempt_section);

        if ($active !== null) {
            return ['row' => $active, 'new_block' => false];
        }

        $previous_unit = $attempt_section->current_unit_id;
        $served = $this->serveNext($attempt_section);

        if ($served !== null) {
            return ['row' => $served, 'new_block' => $previous_unit !== null && $served->question->tryout_unit_id !== $previous_unit];
        }

        $skipped = $attempt_section->answers()
            ->whereNull('answered_at')
            ->whereNotNull('skipped_at')
            ->with('question')
            ->orderByRaw('CASE WHEN id = ? THEN 1 ELSE 0 END', [$except ?? 0])
            ->orderBy('sequence')
            ->first();

        $skipped?->forceFill(['skipped_at' => null])->save();

        return ['row' => $skipped, 'new_block' => false];
    }

    /**
     * Refuse skipping for exams whose real test does not allow it.
     *
     * @throws TryoutAnswerRejectedException
     */
    private function assertSkippable(TryoutAttemptSection $attempt_section): void
    {
        if (! $attempt_section->skill->isObjective() || ! $attempt_section->attempt->tryout->exam_type->allowsSkipping()) {
            throw new TryoutAnswerRejectedException('Di tes aslinya soal tidak bisa dilewati, jadi di sini juga tidak.');
        }
    }

    /**
     * Pick and store the next question of an objective subtest.
     */
    private function serveNext(TryoutAttemptSection $attempt_section): ?TryoutAnswer
    {
        if (! $attempt_section->skill->isObjective()) {
            return null;
        }

        $served = $attempt_section->answers()->count();

        if ($served >= $attempt_section->section->question_count) {
            return null;
        }

        $question = $this->selector->next($attempt_section);

        if (! $question instanceof TryoutQuestion) {
            return null;
        }

        $level = $attempt_section->current_level ?? $attempt_section->section->start_level;

        $row = TryoutAnswer::query()->create([
            'tryout_attempt_section_id' => $attempt_section->id,
            'tryout_question_id' => $question->id,
            'sequence' => $served + 1,
            'level_at_answer' => $level,
            'served_at' => now(),
        ]);

        if ($attempt_section->current_unit_id !== $question->tryout_unit_id) {
            $attempt_section->forceFill(['current_unit_id' => $question->tryout_unit_id])->save();
        }

        return $row->setRelation('question', $question);
    }

    /**
     * Build the mentee view of a served row (no key, no transcript).
     */
    private function viewOf(TryoutAttemptSection $attempt_section, TryoutAnswer $row): TryoutQuestionViewData
    {
        $question = $row->question;
        $unit = $question->unit;
        $section = $attempt_section->section;

        $unit_view = null;

        if ($unit instanceof TryoutUnit) {
            $block_total = max(1, (int) ceil($section->question_count / $section->perUnit()));

            $unit_view = TryoutUnitViewData::fromUnit(
                $unit,
                block_number: min($block_total, $this->blockNumber($attempt_section, $row->sequence)),
                block_total: $block_total,
                // A skipped question of an earlier Listening unit: its audio has passed, like the real test.
                plays_used: $attempt_section->current_unit_id !== null && $attempt_section->current_unit_id !== $unit->id
                    ? $this->playsAllowed($attempt_section)
                    : $attempt_section->playsOf($unit->code),
                plays_allowed: $this->playsAllowed($attempt_section),
            );
        }

        return TryoutQuestionViewData::fromQuestion($question, $row->sequence, $section->question_count, $unit_view);
    }

    /**
     * 1-based number of the block the served question at this sequence belongs to.
     */
    private function blockNumber(TryoutAttemptSection $attempt_section, int $sequence): int
    {
        $blocks = 0;
        $previous = null;

        foreach ($attempt_section->answers()->where('sequence', '<=', $sequence)->orderBy('sequence')->with('question:id,tryout_unit_id')->get() as $row) {
            $unit_id = $row->question->tryout_unit_id;

            if ($unit_id !== $previous) {
                $blocks++;
                $previous = $unit_id;
            }
        }

        return max(1, $blocks);
    }

    /**
     * Audio plays per unit allowed by the attempt mode.
     */
    private function playsAllowed(TryoutAttemptSection $attempt_section): int
    {
        $section = $attempt_section->section;

        return $attempt_section->attempt->mode === TryoutMode::Exam
            ? $section->audio_plays_exam
            : $section->audio_plays_practice;
    }
}
