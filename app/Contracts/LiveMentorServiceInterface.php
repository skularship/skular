<?php

namespace App\Contracts;

use App\Data\LiveMentorContextData;
use App\Data\LiveMentorReplyData;
use App\Exceptions\AiMentorException;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Live Mentor AI (revisi 2026-12-05): questions without a limit, priced in daily Diamond tiers (config('live_mentor.price')),
 * answers in the mentee's chosen style plus what Skular learned from feedback, and the feedback itself.
 */
interface LiveMentorServiceInterface
{
    /**
     * Whether the mentor is switched on.
     */
    public function enabled(): bool;

    /**
     * Diamond price of the n-th question of a day (1-based): base for the first tier, + step for every next tier.
     *
     * @param  int  $position  Question number of the day.
     * @return int Diamond.
     */
    public function costForPosition(int $position): int;

    /**
     * Price of the mentee's next question today.
     */
    public function nextCost(User $user): int;

    /**
     * Questions the mentee asked today (answered, or still running).
     */
    public function askedToday(User $user): int;

    /**
     * Ask the mentor. Charges the Diamond first (row lock) and gives them back when the model fails.
     *
     * @param  User  $user  The mentee.
     * @param  string  $question  Untrusted question.
     * @param  LiveMentorContextData  $context  Page context.
     * @param  array<int, array{role: string, content: string}>  $history  Earlier turns of this session.
     * @param  string  $session_uuid  Chat session id (feedback is asked once per session).
     * @param  string|null  $template_key  Template question key when tapped.
     * @param  string  $mode  Role mode key of config('live_mentor.modes'); unknown keys fall back to the normal mentor.
     * @return LiveMentorReplyData The answer.
     *
     * @throws ValidationException When the question is empty/too long or Diamond is not enough.
     * @throws AiMentorException When the model gives no answer (Diamond refunded).
     */
    public function ask(User $user, string $question, LiveMentorContextData $context, array $history, string $session_uuid, ?string $template_key = null, string $mode = 'umum'): LiveMentorReplyData;

    /**
     * The mentee's answer style with defaults filled in.
     *
     * @return array{length: string, tone: string, format: string, examples: string, note: string, is_set: bool}
     */
    public function preferences(User $user): array;

    /**
     * Save the answer style (unknown values fall back to the defaults).
     *
     * @param  array<string, mixed>  $input  Posted values.
     * @return array{length: string, tone: string, format: string, examples: string, note: string, is_set: bool}
     */
    public function savePreferences(User $user, array $input): array;

    /**
     * Whether to remind the mentee to set the answer style now (unset, at the configured answer counts).
     */
    public function shouldRemindPreferences(User $user): bool;

    /**
     * Hints learned from feedback: the mentee's own, then the whole Skular crowd's.
     *
     * @return array{own: array<int, string>, crowd: array<int, string>}
     */
    public function learnedHints(User $user): array;

    /**
     * Store the feedback of one session (once per session; a second call updates it).
     *
     * @param  array<int, string>  $tags  Keys of config('live_mentor.feedback_tags').
     *
     * @throws ValidationException When the rating is unknown or the session has no answer.
     */
    public function submitFeedback(User $user, string $session_uuid, string $rating, array $tags = [], ?string $note = null, ?string $context_type = null): void;

    /**
     * Whether the session has answers and no feedback yet.
     */
    public function needsFeedback(User $user, string $session_uuid): bool;

    /**
     * Topic key of a question (config('live_mentor.topics') cue words, no AI); "lainnya" when none fits.
     */
    public function topicOf(string $question): string;

    /**
     * Labels of the topics this mentee asked about most lately (personal knowledge for the prompt).
     *
     * @return list<string>
     */
    public function interests(User $user): array;

    /**
     * Admin aggregate of what mentees ask: questions per topic and the latest masked questions (no names or ids).
     *
     * @return array{topics: list<array{topic: string, label: string, total: int, mentees: int}>, questions: list<array{topic: string, page: string, text: string, at: string}>}
     */
    public function topicInsights(int $days, int $recent = 8): array;
}
