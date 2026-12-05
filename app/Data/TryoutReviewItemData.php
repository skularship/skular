<?php

namespace App\Data;

use Spatie\LaravelData\Data;

/**
 * One served question of a finished attempt with its key and explanation: every objective subtest (Listening,
 * Reading, SAT Math, TOEFL ITP Structure, Tes Bakat Skolastik) including unanswered/skipped questions, and the
 * Writing/Speaking prompts with the mentee's text and the answer outline, plus the passage, audio and transcript of
 * the unit so the mentee can recheck the source. Only built for Pro mentees (TryoutResultService::review()).
 */
class TryoutReviewItemData extends Data
{
    /**
     * @param  string  $skill  TryoutSkill value.
     * @param  int  $sequence  Serving number.
     * @param  string  $code  Question code (used by the mentor).
     * @param  string  $prompt  Question text.
     * @param  array<string, string>  $options  Letter => text.
     * @param  string|null  $response  Mentee answer.
     * @param  bool  $is_correct  Whether the answer matched.
     * @param  string|null  $answer_key  Correct answer.
     * @param  array<int, string>  $accepted_answers  Alternatives for short text.
     * @param  string|null  $explanation  Indonesian explanation.
     * @param  int  $level_at_answer  Adaptive level when served.
     * @param  string|null  $unit_title  Passage/audio title.
     * @param  string|null  $source_type  Question type label.
     * @param  string  $skill_label  Subtest name for this exam ("Reading and Writing" on the SAT).
     * @param  bool  $answered  Whether the mentee sent an answer.
     * @param  bool  $is_productive  Writing/Speaking: no key, an outline instead.
     * @param  array<int, string>  $outline  Points a good Writing/Speaking answer covers.
     * @param  bool  $reached  Whether the question appeared during the test (false: the subtest closed before it).
     * @param  string|null  $unit_code  Code of the passage/audio, to group questions of one block.
     * @param  string|null  $unit_context  Who talks / what the text is about.
     * @param  string|null  $passage  Reading text (Markdown).
     * @param  string|null  $transcript  Listening script (Pro review only).
     * @param  string|null  $audio_url  Listening audio, to replay while reviewing.
     * @param  string|null  $image_url  Map or chart of the unit.
     */
    public function __construct(
        public string $skill,
        public int $sequence,
        public string $code,
        public string $prompt,
        public array $options,
        public ?string $response,
        public bool $is_correct,
        public ?string $answer_key,
        public array $accepted_answers,
        public ?string $explanation,
        public int $level_at_answer,
        public ?string $unit_title,
        public ?string $source_type,
        public string $skill_label = '',
        public bool $answered = true,
        public bool $is_productive = false,
        public array $outline = [],
        public bool $reached = true,
        public ?string $unit_code = null,
        public ?string $unit_context = null,
        public ?string $passage = null,
        public ?string $transcript = null,
        public ?string $audio_url = null,
        public ?string $image_url = null,
    ) {}
}
