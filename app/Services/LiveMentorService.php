<?php

namespace App\Services;

use App\Ai\Agents\LiveMentorAgent;
use App\Ai\AiConfiguration;
use App\Ai\Tools\MenteeProfileTool;
use App\Contracts\CoinServiceInterface;
use App\Contracts\EffortRewardServiceInterface;
use App\Contracts\EntitlementServiceInterface;
use App\Contracts\LiveMentorContextServiceInterface;
use App\Contracts\LiveMentorServiceInterface;
use App\Data\LiveMentorContextData;
use App\Data\LiveMentorReplyData;
use App\Enums\AiFailureReason;
use App\Exceptions\AiMentorException;
use App\Models\LiveMentorFeedback;
use App\Models\LiveMentorMessage;
use App\Models\User;
use App\Support\TextRedactor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Messages\AssistantMessage;
use Laravel\Ai\Messages\UserMessage;
use Throwable;

/**
 * Live Mentor AI (revisi 2026-12-05). Every question is charged in daily Diamond tiers before the model is called
 * (user row lock, so two quick questions never share a tier) and refunded when the model fails. Only metadata is
 * stored (live_mentor_messages), never the question or answer text. The answer style comes from the mentee's
 * preferences plus hints learned from feedback: their own tags first, then tags shared by many Skular mentees.
 */
class LiveMentorService implements LiveMentorServiceInterface
{
    /**
     * A pending question older than this no longer counts toward the tier (the request died).
     */
    private const PENDING_MINUTES = 5;

    /**
     * Longest kept turn of the session history.
     */
    private const MAX_HISTORY_TURN_LENGTH = 2000;

    public function __construct(
        private readonly CoinServiceInterface $coins,
        private readonly LiveMentorContextServiceInterface $contexts,
    ) {}

    /**
     * Whether the mentor is switched on.
     */
    public function enabled(): bool
    {
        return (bool) config('live_mentor.enabled', true);
    }

    /**
     * Diamond price of the n-th question of a day.
     *
     * @param  int  $position  Question number of the day (1-based).
     * @return int Diamond.
     */
    public function costForPosition(int $position): int
    {
        $base = max(0, (int) config('live_mentor.price.base', 1));
        $step = max(0, (int) config('live_mentor.price.step', 2));
        $per_tier = max(1, (int) config('live_mentor.price.per_tier', 3));

        return $base + $step * intdiv(max(1, $position) - 1, $per_tier);
    }

    /**
     * Price of the mentee's next question today.
     */
    public function nextCost(User $user): int
    {
        // Revisi 2026-12-06: Pro pays less (EntitlementService::diamondPrice()).
        return app(EntitlementServiceInterface::class)->diamondPrice($user, $this->costForPosition($this->askedToday($user) + 1));
    }

    /**
     * Questions the mentee asked today (answered, or still running).
     */
    public function askedToday(User $user): int
    {
        return LiveMentorMessage::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', now()->startOfDay())
            ->where(fn ($query) => $query
                ->where('status', LiveMentorMessage::STATUS_ANSWERED)
                ->orWhere(fn ($pending) => $pending
                    ->where('status', LiveMentorMessage::STATUS_PENDING)
                    ->where('created_at', '>=', now()->subMinutes(self::PENDING_MINUTES))))
            ->count();
    }

    /**
     * Ask the mentor.
     *
     * @param  User  $user  The mentee.
     * @param  string  $question  Untrusted question.
     * @param  LiveMentorContextData  $context  Page context.
     * @param  array<int, array{role: string, content: string}>  $history  Earlier turns of this session.
     * @param  string  $session_uuid  Chat session id.
     * @param  string|null  $template_key  Template question key when tapped.
     * @param  string  $mode  Role mode key of config('live_mentor.modes'); unknown keys fall back to the normal mentor.
     * @return LiveMentorReplyData The answer.
     *
     * @throws ValidationException When the question is empty/too long or Diamond is not enough.
     * @throws AiMentorException When the model gives no answer (Diamond refunded).
     */
    public function ask(User $user, string $question, LiveMentorContextData $context, array $history, string $session_uuid, ?string $template_key = null, string $mode = 'umum'): LiveMentorReplyData
    {
        $question = trim($question);
        $max = (int) config('live_mentor.max_question_length', 600);

        if ($question === '') {
            throw ValidationException::withMessages(['question' => __('Tulis pertanyaanmu dulu ya.')]);
        }

        if (mb_strlen($question) > $max) {
            throw ValidationException::withMessages(['question' => __('Pertanyaanmu terlalu panjang. Ringkas jadi maksimal :n huruf ya.', ['n' => $max])]);
        }

        $reference = 'live_mentor:'.Str::uuid()->toString();
        $message = $this->charge($user, $reference, $context, $session_uuid, $template_key, $question);

        $preferences = $this->preferences($user);
        $role = (string) data_get(config('live_mentor.modes'), $mode.'.instructions', '');
        // Role modes are about the mentee themselves, so the profile summary (no name/email/phone) always goes in.
        $profile = $role !== '' || $this->asksAboutSelf($question) ? $this->contexts->profileSummary($user) : null;
        $tool = $profile === null && (bool) config('live_mentor.profile_tool', true)
            ? new MenteeProfileTool(fn (): string => $this->contexts->profileSummary($user))
            : null;

        $agent = new LiveMentorAgent($context->text, $this->styleText($user, $preferences), $profile, $tool, $preferences['note'], $role);
        $messages = $this->historyMessages($history);
        $started = microtime(true);

        try {
            AiConfiguration::ensureTextModelConfigured();

            $response = $messages === []
                ? $agent->prompt($agent->buildPrompt($question))
                : $agent->withMessages($messages)->prompt($agent->buildPrompt($question));

            // Farhan's house style (and the eval set): no em-dash in what mentees read; a comma reads the same.
            $answer = trim((string) preg_replace('/\s*—\s*/u', ', ', trim((string) $response)));
            [$answer, $choices] = $this->splitChoices($answer);

            if ($answer === '') {
                throw new AiMentorException(__('Mentor belum memberi jawaban. Diamond-mu sudah dikembalikan, coba kirim lagi ya.'));
            }
        } catch (Throwable $exception) {
            $this->fail($user, $message);

            if ($exception instanceof AiMentorException) {
                throw $exception;
            }

            $reason = AiFailureReason::fromThrowable($exception);
            Log::warning('live_mentor.failed', ['user_id' => $user->id, 'reason' => $reason->value, 'exception' => $exception::class]);

            throw new AiMentorException(match ($reason) {
                AiFailureReason::Configuration => __('Layanan AI belum dikonfigurasi dengan lengkap. Diamond-mu sudah dikembalikan.'),
                AiFailureReason::RateLimited => __('Mentor sedang ramai. Tunggu sekitar satu menit lalu coba lagi ya, Diamond-mu sudah dikembalikan.'),
                AiFailureReason::Timeout => __('Mentor butuh waktu lebih lama dari biasanya. Diamond-mu sudah dikembalikan, coba kirim lagi ya.'),
                AiFailureReason::Unavailable, AiFailureReason::InvalidResponse => __('Mentor sedang tidak bisa dihubungi. Diamond-mu sudah dikembalikan, coba lagi sebentar lagi ya.'),
            }, 0, $exception);
        }

        $used_profile = $profile !== null || ($tool->used ?? false);

        $message->forceFill([
            'status' => LiveMentorMessage::STATUS_ANSWERED,
            'answer_chars' => mb_strlen($answer),
            'used_profile' => $used_profile,
            'latency_ms' => (int) round((microtime(true) - $started) * 1000),
        ])->save();

        return new LiveMentorReplyData(answer: $answer, cost: $message->cost, used_profile: $used_profile, choices: $choices);
    }

    /**
     * {@inheritDoc}
     */
    public function topicOf(string $question): string
    {
        $text = ' '.Str::lower($question).' ';
        $best = 'lainnya';
        $best_hits = 0;

        foreach ((array) config('live_mentor.topics', []) as $key => $topic) {
            $hits = 0;

            foreach ((array) ($topic['cues'] ?? []) as $cue) {
                $hits += preg_match_all('/(?<![\p{L}])'.preg_quote(Str::lower((string) $cue), '/').'(?![\p{L}])/u', $text);
            }

            if ($hits > $best_hits) {
                $best = (string) $key;
                $best_hits = $hits;
            }
        }

        return $best;
    }

    /**
     * {@inheritDoc}
     */
    public function interests(User $user): array
    {
        $days = max(1, (int) config('live_mentor.knowledge.window_days', 60));

        return array_values(LiveMentorMessage::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', now()->subDays($days))
            ->whereNotNull('topic')
            ->where('topic', '!=', 'lainnya')
            ->selectRaw('topic, COUNT(*) as total')
            ->groupBy('topic')
            ->orderByDesc('total')
            ->limit(max(1, (int) config('live_mentor.knowledge.top', 3)))
            ->pluck('topic')
            ->map(fn (mixed $topic): string => (string) data_get(config('live_mentor.topics'), $topic.'.label', $topic))
            ->all());
    }

    /**
     * {@inheritDoc}
     */
    public function topicInsights(int $days, int $recent = 8): array
    {
        $since = now()->subDays(max(1, $days));
        $labels = fn (string $topic): string => (string) data_get(config('live_mentor.topics'), $topic.'.label', $topic === 'lainnya' ? 'Lainnya' : $topic);

        $topics = array_values(LiveMentorMessage::query()
            ->where('created_at', '>=', $since)
            ->whereNotNull('topic')
            ->selectRaw('topic, COUNT(*) as total, COUNT(DISTINCT user_id) as mentees')
            ->groupBy('topic')
            ->orderByDesc('total')
            ->get()
            ->map(fn (LiveMentorMessage $row): array => ['topic' => (string) $row->topic, 'label' => $labels((string) $row->topic), 'total' => (int) $row->getAttribute('total'), 'mentees' => (int) $row->getAttribute('mentees')])
            ->all());

        $questions = array_values(LiveMentorMessage::query()
            ->where('created_at', '>=', $since)
            ->whereNotNull('question_text')
            ->latest('id')
            ->limit(max(0, $recent))
            ->get(['topic', 'context_type', 'question_text', 'created_at'])
            ->map(fn (LiveMentorMessage $row): array => [
                'topic' => $labels((string) ($row->topic ?? 'lainnya')),
                'page' => $row->context_type,
                'text' => (string) $row->question_text,
                'at' => $row->created_at?->toIso8601String() ?? '',
            ])
            ->all());

        return ['topics' => $topics, 'questions' => $questions];
    }

    /**
     * Take the [[pilihan]] block off the answer and return its choices (keputusan Farhan 2026-12-10).
     *
     * @return array{0: string, 1: list<string>}
     */
    private function splitChoices(string $answer): array
    {
        if (preg_match('/\[\[pilihan\]\](.*?)(?:\[\[\/pilihan\]\]|$)/isu', $answer, $match, PREG_OFFSET_CAPTURE) !== 1) {
            return [$answer, []];
        }

        $max = max(1, (int) config('live_mentor.choices.max', 4));
        $chars = max(10, (int) config('live_mentor.choices.max_chars', 60));
        $choices = [];

        foreach (preg_split('/\R/u', (string) $match[1][0]) ?: [] as $line) {
            $line = trim((string) preg_replace('/^\s*(?:[-*•]|[a-zA-Z0-9][.)])\s*/u', '', $line));

            if ($line !== '' && ! str_contains(Str::lower($line), 'tulis sendiri') && count($choices) < $max) {
                $choices[] = Str::limit($line, $chars, '…');
            }
        }

        $text = trim(substr($answer, 0, (int) $match[0][1]).substr($answer, (int) $match[0][1] + strlen((string) $match[0][0])));

        return [$text !== '' ? $text : $answer, count($choices) >= 2 ? array_values(array_unique($choices)) : []];
    }

    /**
     * The mentee's answer style with defaults filled in.
     *
     * @return array{length: string, tone: string, format: string, examples: string, note: string, is_set: bool}
     */
    public function preferences(User $user): array
    {
        $stored = is_array($user->mentor_preferences) ? $user->mentor_preferences : [];

        return [...$this->normalise($stored), 'is_set' => $stored !== []];
    }

    /**
     * Save the answer style.
     *
     * @param  array<string, mixed>  $input  Posted values.
     * @return array{length: string, tone: string, format: string, examples: string, note: string, is_set: bool}
     */
    public function savePreferences(User $user, array $input): array
    {
        $values = $this->normalise($input);
        $user->forceFill(['mentor_preferences' => [...$values, 'saved_at' => now()->toIso8601String()]])->save();

        return [...$values, 'is_set' => true];
    }

    /**
     * Whether to remind the mentee to set the answer style now.
     */
    public function shouldRemindPreferences(User $user): bool
    {
        if ($this->preferences($user)['is_set']) {
            return false;
        }

        $answered = LiveMentorMessage::query()
            ->where('user_id', $user->id)
            ->where('status', LiveMentorMessage::STATUS_ANSWERED)
            ->count();

        return in_array($answered, array_map('intval', (array) config('live_mentor.preference_reminders_at', [1, 3, 7])), true);
    }

    /**
     * Hints learned from feedback.
     *
     * @return array{own: array<int, string>, crowd: array<int, string>}
     */
    public function learnedHints(User $user): array
    {
        /** @var array<string, array{label: string, hint: string|null}> $tags */
        $tags = (array) config('live_mentor.feedback_tags', []);
        $own_min = max(1, (int) config('live_mentor.learning.own_min', 2));

        $own_counts = LiveMentorFeedback::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(max(1, (int) config('live_mentor.learning.own_window', 10)))
            ->pluck('tags')
            ->flatMap(fn ($row): array => is_array($row) ? $row : [])
            ->countBy();

        $own = $own_counts
            ->filter(fn (int $count, string $tag): bool => $count >= $own_min && filled($tags[$tag]['hint'] ?? null))
            ->keys()
            ->map(fn (string $tag): string => (string) $tags[$tag]['hint'])
            ->values()
            ->all();

        $crowd = collect($this->crowdTags())
            ->reject(fn (string $tag): bool => $own_counts->has($tag))
            ->map(fn (string $tag): ?string => $tags[$tag]['hint'] ?? null)
            ->filter()
            ->values()
            ->all();

        return ['own' => $own, 'crowd' => $crowd];
    }

    /**
     * Store the feedback of one session.
     *
     * @param  array<int, string>  $tags  Keys of config('live_mentor.feedback_tags').
     *
     * @throws ValidationException When the rating is unknown or the session has no answer.
     */
    public function submitFeedback(User $user, string $session_uuid, string $rating, array $tags = [], ?string $note = null, ?string $context_type = null): void
    {
        if (! array_key_exists($rating, (array) config('live_mentor.ratings', []))) {
            throw ValidationException::withMessages(['feedback' => __('Pilih dulu seberapa membantu sesinya ya.')]);
        }

        $answers = LiveMentorMessage::query()
            ->where('user_id', $user->id)
            ->where('session_uuid', $session_uuid)
            ->where('status', LiveMentorMessage::STATUS_ANSWERED)
            ->count();

        if ($answers === 0) {
            throw ValidationException::withMessages(['feedback' => __('Belum ada jawaban mentor di sesi ini.')]);
        }

        $known = array_keys((array) config('live_mentor.feedback_tags', []));
        $note = trim((string) $note);

        LiveMentorFeedback::query()->updateOrCreate(
            ['user_id' => $user->id, 'session_uuid' => $session_uuid],
            [
                'context_type' => $context_type !== null ? Str::limit($context_type, 40, '') : null,
                'rating' => $rating,
                'tags' => array_values(array_intersect(array_unique($tags), $known)),
                'note' => $note !== '' ? Str::limit($note, 300, '') : null,
                'answers_count' => $answers,
            ],
        );

        // Keputusan Farhan 2026-12-09: every feedback sent earns 1 Diamond, once per mentor session (the feedback row is
        // one per session, and the ledger reference is unique, so resending never pays twice).
        app(EffortRewardServiceInterface::class)->rewardMilestone($user, 'mentor_feedback', Str::limit($session_uuid, 60, ''));
    }

    /**
     * Whether the session has answers and no feedback yet.
     */
    public function needsFeedback(User $user, string $session_uuid): bool
    {
        return LiveMentorMessage::query()->where('user_id', $user->id)->where('session_uuid', $session_uuid)->where('status', LiveMentorMessage::STATUS_ANSWERED)->exists()
            && ! LiveMentorFeedback::query()->where('user_id', $user->id)->where('session_uuid', $session_uuid)->exists();
    }

    /**
     * Charge the next tier and record the pending question, under the user row lock.
     */
    private function charge(User $user, string $reference, LiveMentorContextData $context, string $session_uuid, ?string $template_key, string $question): LiveMentorMessage
    {
        // Keputusan Farhan 2026-12-10: the question becomes knowledge (topic + masked text, never the answer).
        $topic = $this->topicOf($question);
        $question_text = (bool) config('live_mentor.knowledge.store_text', true)
            ? TextRedactor::redact($question, max(40, (int) config('live_mentor.knowledge.max_chars', 300)))
            : null;
        $question_chars = mb_strlen($question);

        return DB::transaction(function () use ($user, $reference, $context, $session_uuid, $template_key, $question_chars, $topic, $question_text): LiveMentorMessage {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $cost = $this->nextCost($user);

            if ($cost > 0) {
                try {
                    $this->coins->debit($user, $cost, 'live_mentor', $reference);
                } catch (ValidationException) {
                    throw ValidationException::withMessages(['question' => __('Pertanyaan ini butuh :n Diamond dan Diamond-mu belum cukup. Isi dulu di Toko atau kumpulkan dari misi ya.', ['n' => $cost])]);
                }
            }

            return LiveMentorMessage::query()->create([
                'user_id' => $user->id,
                'session_uuid' => $session_uuid,
                'context_type' => Str::limit($context->type, 40, ''),
                'context_ref' => $context->ref !== null ? Str::limit($context->ref, 80, '') : null,
                'template_key' => $template_key !== null ? Str::limit($template_key, 40, '') : null,
                'topic' => $topic,
                'question_text' => $question_text !== '' ? $question_text : null,
                'question_chars' => min(65535, $question_chars),
                'cost' => $cost,
                'status' => LiveMentorMessage::STATUS_PENDING,
                'coin_reference' => $cost > 0 ? $reference : null,
            ]);
        });
    }

    /**
     * Mark a question failed and give its Diamond back (once).
     */
    private function fail(User $user, LiveMentorMessage $message): void
    {
        DB::transaction(function () use ($user, $message): void {
            $locked = LiveMentorMessage::query()->whereKey($message->id)->lockForUpdate()->first();

            if (! $locked instanceof LiveMentorMessage || $locked->status !== LiveMentorMessage::STATUS_PENDING) {
                return;
            }

            $locked->forceFill(['status' => LiveMentorMessage::STATUS_FAILED])->save();

            if ($locked->cost > 0 && $locked->coin_reference !== null) {
                $this->coins->credit($user, $locked->cost, 'live_mentor_refund', $locked->coin_reference.':refund');
            }
        });
    }

    /**
     * Whether the question is about the mentee themself (the profile goes in directly).
     */
    private function asksAboutSelf(string $question): bool
    {
        $text = ' '.Str::lower($question).' ';

        foreach ((array) config('live_mentor.profile_cues', []) as $cue) {
            if (preg_match('/(?<![\p{L}])'.preg_quote(Str::lower((string) $cue), '/').'(?![\p{L}])/u', $text) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Style lines for the prompt: preferences, then learned hints.
     *
     * @param  array{length: string, tone: string, format: string, examples: string, note: string, is_set: bool}  $preferences
     */
    private function styleText(User $user, array $preferences): string
    {
        $lines = [
            'Panjang: '.match ($preferences['length']) {
                'detail' => 'detail, boleh sampai sekitar 250 kata',
                'sedang' => 'sedang, sekitar 150 kata',
                default => 'singkat, sekitar 80-120 kata',
            },
            'Nada: '.match ($preferences['tone']) {
                'profesional' => 'rapi dan profesional, tetap hangat',
                'galak' => 'GALAK DAN SLANG (pilihan mentee sendiri): pakai "gue/lu", buka dengan satu sindiran pedas ala mentor keras yang gemas (misal "Hadeh, masa gini doang lu belum ngerti? Sini gue ajarin."), lalu ajari dengan jelas dan benar. Sindir ketidaktahuannya saja, jangan pernah menghina fisik, keluarga, agama, suku, ekonomi, atau mimpi beasiswanya, tanpa kata kasar/makian. Tutup dengan dorongan tegas',
                default => 'santai seperti kakak tingkat yang suportif',
            },
            'Bentuk: '.match ($preferences['format']) {
                'paragraf' => 'paragraf pendek',
                'langkah' => 'langkah bernomor 1-2-3',
                default => 'poin-poin singkat',
            },
            'Contoh: '.($preferences['examples'] === 'ya' ? 'selalu beri satu contoh singkat' : 'beri contoh hanya bila perlu'),
        ];

        $hints = $this->learnedHints($user);

        if ($hints['own'] !== []) {
            $lines[] = 'Dari masukan mentee ini sebelumnya: '.implode(' ', $hints['own']);
        }

        if ($hints['crowd'] !== []) {
            $lines[] = 'Dari masukan banyak mentee Skular: '.implode(' ', $hints['crowd']);
        }

        // Keputusan Farhan 2026-12-10: the mentor learns what this mentee keeps asking about.
        $interests = $this->interests($user);

        if ($interests !== []) {
            $lines[] = 'Mentee ini sering bertanya soal: '.implode(', ', $interests).'. Bila nyambung, kaitkan tanpa menyebut bahwa kamu mencatatnya.';
        }

        return implode("\n", $lines);
    }

    /**
     * Tags shared by many mentees recently (cached), as the crowd learning.
     *
     * @return array<int, string>
     */
    private function crowdTags(): array
    {
        $minutes = max(1, (int) config('live_mentor.learning.cache_minutes', 360));

        /** @var array<int, string> $tags */
        $tags = Cache::remember('live_mentor.crowd_tags', now()->addMinutes($minutes), function (): array {
            $rows = LiveMentorFeedback::query()
                ->where('created_at', '>=', now()->subDays(max(1, (int) config('live_mentor.learning.global_days', 60))))
                ->pluck('tags');

            if ($rows->count() < max(1, (int) config('live_mentor.learning.global_min_feedback', 30))) {
                return [];
            }

            $share = (float) config('live_mentor.learning.global_share', 0.35);
            $total = $rows->count();

            return $rows
                ->flatMap(fn ($row): array => is_array($row) ? array_unique($row) : [])
                ->countBy()
                ->filter(fn (int $count): bool => $count / $total >= $share)
                ->keys()
                ->values()
                ->all();
        });

        return $tags;
    }

    /**
     * Preference values limited to the configured options.
     *
     * @param  array<string, mixed>  $input  Raw values.
     * @return array{length: string, tone: string, format: string, examples: string, note: string}
     */
    private function normalise(array $input): array
    {
        /** @var array<string, string> $defaults */
        $defaults = (array) config('live_mentor.preferences.defaults', []);
        $pick = function (string $key) use ($input, $defaults): string {
            $value = is_string($input[$key] ?? null) ? $input[$key] : '';

            return array_key_exists($value, (array) config("live_mentor.preferences.{$key}", [])) ? $value : (string) ($defaults[$key] ?? '');
        };

        $note = is_string($input['note'] ?? null) ? trim(strip_tags($input['note'])) : '';

        return [
            'length' => $pick('length'),
            'tone' => $pick('tone'),
            'format' => $pick('format'),
            'examples' => $pick('examples'),
            'note' => Str::limit($note, (int) config('live_mentor.preferences.note_max', 200), ''),
        ];
    }

    /**
     * Earlier turns as model messages.
     *
     * @param  array<int, array{role: string, content: string}>  $history  Turns.
     * @return array<int, UserMessage|AssistantMessage>
     */
    private function historyMessages(array $history): array
    {
        $messages = [];

        foreach (array_slice($history, -max(0, (int) config('live_mentor.history_turns', 8))) as $turn) {
            $content = mb_substr(trim($turn['content']), 0, self::MAX_HISTORY_TURN_LENGTH);

            if ($content !== '') {
                $messages[] = $turn['role'] === 'assistant' ? new AssistantMessage($content) : new UserMessage($content);
            }
        }

        return $messages;
    }
}
