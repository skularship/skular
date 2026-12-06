<?php

namespace App\Services;

use App\Ai\Agents\EssayDraftAgent;
use App\Ai\Agents\JourneyWritingAgent;
use App\Ai\AiConfiguration;
use App\Concerns\ExtractsStructuredResponse;
use App\Contracts\CoinServiceInterface;
use App\Contracts\EntitlementServiceInterface;
use App\Contracts\JourneyAiServiceInterface;
use App\Contracts\JourneyContentServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Data\JourneySnapshot;
use App\Enums\AiFailureReason;
use App\Exceptions\JourneyAiException;
use App\Models\JourneyAiDraft;
use App\Models\JourneyAiUsage;
use App\Models\JourneyExperience;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Runs JourneyWritingAgent for Kenali Diri, the essay blocks and Langkah 3.
 *
 * Rules: the mentee must write first (M2) or meet the prerequisites (M3);
 * drafts only use facts the mentee already saved; results are stored in
 * journey_ai_drafts and never as answers; one daily quota per mentee is
 * reserved under a row lock before the model is called and given back when
 * the call fails. Each request also costs config('journey.ai.diamond_cost')
 * Diamond (revisi 2026-12-05: writing or speaking yourself stays free), taken
 * before the call and refunded when it fails.
 */
class JourneyAiService implements JourneyAiServiceInterface
{
    use ExtractsStructuredResponse;

    /**
     * Maximum characters kept from the model text.
     */
    private const MAX_TEXT_LENGTH = 6000;

    /**
     * Phrases that make text sound machine-written; removed from outputs.
     *
     * @var array<string, string>
     */
    private const SLOP = [
        '—' => ', ',
        '–' => '-',
        'Tentunya, ' => '',
        'Selain itu, ' => 'Lalu, ',
    ];

    /**
     * @param  JourneyServiceInterface  $journey  Snapshot and prerequisites.
     * @param  JourneyContentServiceInterface  $content  Questions.
     * @param  CoinServiceInterface  $coins  Diamond wallet (one AI request costs journey.ai.diamond_cost).
     */
    public function __construct(
        private readonly JourneyServiceInterface $journey,
        private readonly JourneyContentServiceInterface $content,
        private readonly CoinServiceInterface $coins,
    ) {}

    /**
     * Diamond this mentee pays for one AI request (revisi 2026-12-06: Pro pays less, EntitlementService::diamondPrice()).
     */
    public function priceFor(User $user): int
    {
        return app(EntitlementServiceInterface::class)->diamondPrice($user, $this->diamondCost());
    }

    /**
     * Diamond one AI request costs (0 = free).
     */
    public function diamondCost(): int
    {
        $cost = config('journey.ai.diamond_cost', 3);

        return is_numeric($cost) ? max(0, (int) $cost) : 1;
    }

    /**
     * Requests the mentee may still make today.
     *
     * @param  User  $user  The mentee.
     * @return int Remaining requests.
     */
    public function remaining(User $user): int
    {
        $usage = JourneyAiUsage::query()
            ->where('user_id', $user->id)
            ->where('usage_date', now()->startOfDay())
            ->first(['used', 'bonus']);

        return max(0, $this->limit() + (int) $usage?->bonus - (int) $usage?->used);
    }

    /**
     * Draft (M3) or prepare material (M4) for a Langkah 2/3 question.
     *
     * @param  User  $user  The mentee.
     * @param  string  $key  Question key.
     * @return JourneyAiDraft The suggestion.
     *
     * @throws JourneyAiException
     */
    public function draftAnswer(User $user, string $key): JourneyAiDraft
    {
        $question = $this->content->question($key);

        if ($question === null || ! in_array($question['mode'] ?? 'M1', ['M3', 'M4'], true)) {
            throw new JourneyAiException('Pertanyaan ini dijawab sendiri ya, karena hanya kamu yang tahu jawabannya.');
        }

        $snapshot = $this->journey->snapshot($user);

        if (! ($snapshot->unlocked[$question['step']] ?? false)) {
            throw new JourneyAiException('Selesaikan langkah sebelumnya dulu ya.');
        }

        $check = $this->journey->prerequisites($snapshot, $key);

        if (! $check['ok']) {
            throw new JourneyAiException('AI bisa bantu setelah kamu mengisi: '.implode(', ', $check['missing']).'.');
        }

        /** @var array<int, string> $sources */
        $sources = $question['sources'] ?? [];
        /** @var array<int, string> $prereq_answers */
        $prereq_answers = $question['prereq']['answers'] ?? [];
        $facts = $this->facts($user, $snapshot, $sources, $prereq_answers, $key);

        if ($facts === [] && $question['mode'] === 'M3') {
            throw new JourneyAiException('Belum ada bahan dari jawabanmu untuk dijadikan draf. Isi dulu langkah sebelumnya ya.');
        }

        $task = $question['mode'] === 'M4' ? 'material' : 'draft';
        $no_numbers = (bool) ($question['no_numbers'] ?? false);

        $agent = new JourneyWritingAgent(
            task: $task,
            title: (string) $question['title'],
            help: (string) ($question['help'] ?? ''),
            facts: $facts,
            no_numbers: $no_numbers,
        );

        return $this->run($user, $agent, 'question', $key, 'draft', $facts, $no_numbers);
    }

    /**
     * Tidy the mentee's own text (revisi 2026-12-05: every question the mentee writes or talks through, not only M2,
     * unless the question sets no_tidy).
     *
     * @param  User  $user  The mentee.
     * @param  string  $key  Question key.
     * @param  string  $text  The mentee's text.
     * @return JourneyAiDraft The suggestion.
     *
     * @throws JourneyAiException
     */
    public function tidyAnswer(User $user, string $key, string $text): JourneyAiDraft
    {
        $question = $this->content->question($key);

        if ($question === null || ($question['no_tidy'] ?? false)) {
            throw new JourneyAiException('Pertanyaan ini dijawab sendiri ya.');
        }

        $snapshot = $this->journey->snapshot($user);

        if (! ($snapshot->unlocked[$question['step']] ?? false)) {
            throw new JourneyAiException('Selesaikan langkah sebelumnya dulu ya.');
        }

        $this->assertWritten($text, (int) ($question['min_chars'] ?? config('journey.ai.tidy_min_chars', 40)));

        $agent = new JourneyWritingAgent(
            task: 'tidy',
            title: (string) $question['title'],
            help: (string) ($question['help'] ?? ''),
            facts: [],
            mentee_text: $text,
            no_numbers: (bool) ($question['no_numbers'] ?? false),
        );

        return $this->run($user, $agent, 'question', $key, 'tidy', [], (bool) ($question['no_numbers'] ?? false), $text);
    }

    /**
     * Tidy and sort the mentee's own story for one STAR+L part (revisi 2026-12-05: every part, often a long voice
     * "curhat"). The model keeps what belongs to this part, moves what belongs to a LATER part into the draft's
     * facts.carry, and drops what belongs to an earlier part. Nothing is written into the experience here.
     *
     * @param  User  $user  The mentee.
     * @param  JourneyExperience  $experience  The experience.
     * @param  string  $part  Part key (situasi, tugas, aksi, hasil, pelajaran).
     * @param  string  $text  The mentee's text.
     * @return JourneyAiDraft The suggestion (facts.carry holds the moved parts).
     *
     * @throws JourneyAiException
     */
    public function tidyExperiencePart(User $user, JourneyExperience $experience, string $part, string $text): JourneyAiDraft
    {
        if ($experience->user_id !== $user->id) {
            throw new JourneyAiException('Pengalaman tidak ditemukan.');
        }

        $parts = array_keys(JourneyExperience::PART_COLUMNS);
        $index = array_search($part, $parts, true);

        if (! is_int($index)) {
            throw new JourneyAiException('Bagian ini ditulis sendiri ya.');
        }

        $question = $this->content->experienceQuestion($part);

        $this->assertWritten($text, (int) ($question['min_chars'] ?? config('journey.ai.tidy_min_chars', 40)));

        // Earlier parts tell the model what is "already written" (so it can drop repeats); later parts are where it may move text.
        $facts = [['label' => 'Kegiatan', 'text' => trim(($experience->name ?? '').' sebagai '.($experience->role ?? ''))]];

        foreach (array_slice($parts, 0, $index) as $earlier) {
            $facts[] = ['label' => 'Sudah ditulis di '.$earlier, 'text' => $experience->part($earlier)];
        }

        $facts = array_values(array_filter($facts, fn (array $fact): bool => trim($fact['text']) !== '' && trim($fact['text']) !== 'sebagai'));
        $later = array_slice($parts, $index + 1);

        $agent = (new JourneyWritingAgent(
            task: 'tidy',
            title: (string) ($question['title'] ?? $part),
            help: (string) ($question['help'] ?? ''),
            facts: $facts,
            mentee_text: $text,
        ))->sortingStarl($part, $later);

        return $this->run($user, $agent, 'experience', $experience->id.'.'.$part, 'tidy', array_column($facts, 'label'), false, $text, $later);
    }

    /**
     * {@inheritDoc}
     */
    public function keepCarriedParts(User $user, JourneyExperience $experience, JourneyAiDraft $draft): array
    {
        if ($draft->user_id !== $user->id || $experience->user_id !== $user->id || $draft->kind !== 'tidy'
            || ! str_starts_with($draft->subject_key, $experience->id.'.')) {
            return [];
        }

        $from = (string) str($draft->subject_key)->after('.');
        $parts = array_keys(JourneyExperience::PART_COLUMNS);
        $later = array_slice($parts, ((int) array_search($from, $parts, true)) + 1);
        $kept = [];

        foreach ($draft->carry() as $part => $text) {
            if (! in_array($part, $later, true) || trim($text) === '') {
                continue;
            }

            JourneyAiDraft::query()->create([
                'user_id' => $user->id,
                'subject_type' => 'experience',
                'subject_key' => $experience->id.'.'.$part,
                'kind' => 'carry',
                'body' => mb_substr($text, 0, self::MAX_TEXT_LENGTH),
                // The mentee's own story stays the "own words" source, so the meter never counts it as copied.
                'facts' => ['original' => $draft->ownText(), 'from' => $from],
            ]);

            $kept[] = $part;
        }

        return $kept;
    }

    /**
     * {@inheritDoc}
     */
    public function carriedDraft(User $user, JourneyExperience $experience, string $part): ?JourneyAiDraft
    {
        if ($experience->user_id !== $user->id || ! isset(JourneyExperience::PART_COLUMNS[$part])) {
            return null;
        }

        return JourneyAiDraft::query()
            ->where('user_id', $user->id)
            ->where('subject_type', 'experience')
            ->where('subject_key', $experience->id.'.'.$part)
            ->where('kind', 'carry')
            ->latest('id')
            ->first();
    }

    /**
     * Draft one essay block from the mentee's Profil Diri answers.
     *
     * @param  User  $user  The mentee.
     * @param  ScholarshipApplication  $application  The application.
     * @param  string  $block  Block key.
     * @return JourneyAiDraft The suggestion.
     *
     * @throws JourneyAiException
     */
    public function draftEssayBlock(User $user, ScholarshipApplication $application, string $block): JourneyAiDraft
    {
        $config = $this->essayBlock($user, $application, $block);

        /** @var array<int, string> $keys */
        $keys = $config['source_keys'] ?? [];

        if ($keys === []) {
            throw new JourneyAiException('Bagian ini paling kuat kalau kamu tulis sendiri. Setelah menulis, kamu bisa minta AI merapikannya.');
        }

        $snapshot = $this->journey->snapshot($user);
        $facts = $this->facts($user, $snapshot, in_array('jagoan', $keys, true) ? ['jagoan'] : ['answers'], array_values(array_diff($keys, ['jagoan'])), null);

        if ($facts === []) {
            throw new JourneyAiException('Sumber bagian ini di Profil Diri masih kosong. Isi dulu ya, lalu minta bantuan AI.');
        }

        $essay = $this->content->essay();
        $share = $config['share'] ?? [10, 15];
        $target = (int) round($essay['target'] * ((($share[0] ?? 10) + ($share[1] ?? 15)) / 2) / 100);

        $agent = new JourneyWritingAgent(
            task: 'essay',
            title: 'Blok esai: '.$config['title'].' untuk '.($application->scholarship->scholarship_name ?? 'beasiswa'),
            help: (string) ($config['tip'] ?? ''),
            facts: $facts,
            target_words: max(60, $target),
        );

        return $this->run($user, $agent, 'essay', $application->id.'.'.$block, 'draft', $facts);
    }

    /**
     * {@inheritDoc}
     */
    public function fullEssayReadiness(User $user): array
    {
        $snapshot = $this->journey->snapshot($user);
        $min = (int) config('journey.min_experiences', 5);
        $missing = [];
        $links = [];

        if ($snapshot->complete_count < $min) {
            $missing[] = __('Tulis :left pengalaman lagi (minimal :min)', ['left' => $min - $snapshot->complete_count, 'min' => $min]);
            $links[] = ['label' => __('Tulis pengalaman'), 'url' => route('journey.index')];
        }

        if ($snapshot->champions->isEmpty()) {
            $missing[] = __('Pilih jagoanmu');
            $links[] = ['label' => __('Pilih jagoan'), 'url' => route('journey.index').'#jagoan'];
        }

        if (trim($snapshot->answer('benang_merah')) === '') {
            $missing[] = __('Isi benang merah ceritamu');
            $links[] = ['label' => __('Isi benang merah'), 'url' => route('journey.question', ['key' => 'benang_merah'])];
        }

        return ['ok' => $missing === [], 'missing' => $missing, 'links' => $links];
    }

    /**
     * {@inheritDoc}
     */
    public function draftFullEssay(User $user, ScholarshipApplication $application): JourneyAiDraft
    {
        if ($application->user_id !== $user->id) {
            throw new JourneyAiException('Jalur beasiswa tidak ditemukan.');
        }

        $readiness = $this->fullEssayReadiness($user);

        if (! $readiness['ok']) {
            throw new JourneyAiException('Isi dengan AI terbuka setelah semua pengalaman dan benang merahmu selesai.');
        }

        $snapshot = $this->journey->snapshot($user);
        $facts = $this->facts($user, $snapshot, ['profile', 'jagoan', 'answers'], [], null);
        $essay = $this->content->essay();
        $blocks = [];

        foreach ($essay['blocks'] as $config) {
            $share = $config['share'] ?? [10, 15];
            $blocks[] = [
                'title' => (string) $config['title'],
                'words' => (int) round($essay['target'] * ((($share[0] ?? 10) + ($share[1] ?? 15)) / 2) / 100),
                'tip' => (string) ($config['tip'] ?? ''),
            ];
        }

        $agent = new EssayDraftAgent(
            scholarship: (string) ($application->scholarship->scholarship_name ?? 'beasiswa'),
            facts: $facts,
            target_words_total: (int) $essay['target'],
            blocks: $blocks,
        );

        return $this->run($user, $agent, 'essay', $application->id.'.full', 'draft', $facts);
    }

    /**
     * Tidy an essay block the mentee wrote.
     *
     * @param  User  $user  The mentee.
     * @param  ScholarshipApplication  $application  The application.
     * @param  string  $block  Block key.
     * @param  string  $text  The mentee's text.
     * @return JourneyAiDraft The suggestion.
     *
     * @throws JourneyAiException
     */
    public function tidyEssayBlock(User $user, ScholarshipApplication $application, string $block, string $text): JourneyAiDraft
    {
        $config = $this->essayBlock($user, $application, $block);
        $min_sentences = (int) config('journey.ai.essay_tidy_min_sentences', 3);
        $sentences = count(array_filter(preg_split('/[.!?]+/u', $text) ?: [], fn (string $sentence): bool => mb_strlen(trim($sentence)) > 3));

        if ($sentences < $min_sentences) {
            throw new JourneyAiException("Tulis dulu minimal {$min_sentences} kalimat versimu, baru minta AI merapikan.");
        }

        $agent = new JourneyWritingAgent(
            task: 'tidy',
            title: 'Blok esai: '.$config['title'],
            help: (string) ($config['tip'] ?? ''),
            facts: [],
            mentee_text: $text,
        );

        return $this->run($user, $agent, 'essay', $application->id.'.'.$block, 'tidy', [], false, $text);
    }

    /**
     * Load and authorize an essay block config.
     *
     * @return array<string, mixed>
     *
     * @throws JourneyAiException
     */
    private function essayBlock(User $user, ScholarshipApplication $application, string $block): array
    {
        if ($application->user_id !== $user->id) {
            throw new JourneyAiException('Jalur beasiswa tidak ditemukan.');
        }

        $blocks = $this->content->essay()['blocks'];

        if (! isset($blocks[$block])) {
            throw new JourneyAiException('Bagian esai tidak dikenal.');
        }

        return $blocks[$block];
    }

    /**
     * Require the mentee to write first.
     *
     * @throws JourneyAiException
     */
    private function assertWritten(string $text, int $min_chars): void
    {
        if (mb_strlen(trim($text)) < $min_chars) {
            throw new JourneyAiException("Tulis dulu versimu minimal {$min_chars} huruf, baru AI bisa merapikan.");
        }
    }

    /**
     * Collect the mentee's own saved facts for the given sources.
     *
     * @param  array<int, string>  $sources  aksi | situasi | jagoan | answers | profile | scholarships.
     * @param  array<int, string>  $answer_keys  Answers to include for "answers".
     * @return array<int, array{label: string, text: string}>
     */
    private function facts(User $user, JourneySnapshot $snapshot, array $sources, array $answer_keys, ?string $current_key): array
    {
        $facts = [];

        foreach ($sources as $source) {
            if ($source === 'aksi' || $source === 'situasi') {
                foreach ($snapshot->experiences as $experience) {
                    if ($experience->part($source) !== '') {
                        $facts[] = ['label' => ucfirst($source).' di '.($experience->name ?? 'pengalaman'), 'text' => $experience->part($source)];
                    }
                }
            }

            if ($source === 'jagoan') {
                foreach ($snapshot->champions as $experience) {
                    $parts = [];

                    foreach (array_keys(JourneyExperience::PART_COLUMNS) as $part) {
                        if ($experience->part($part) !== '') {
                            $parts[] = ucfirst($part).': '.$experience->part($part);
                        }
                    }

                    $facts[] = [
                        'label' => 'Jagoan: '.($experience->name ?? 'pengalaman').' ('.($experience->role ?? '-').', '.($experience->year ?? '-').')',
                        'text' => implode(' ', $parts),
                    ];
                }
            }

            if ($source === 'answers') {
                $keys = $answer_keys !== [] ? $answer_keys : array_keys($snapshot->answers);

                // Revisi 2026-12-05 malam (efisiensi): without declared keys, answers of the same step go first so
                // the bounded fact budget is spent on what this question builds on, not on the oldest answers.
                if ($answer_keys === [] && $current_key !== null) {
                    $step = $this->content->question($current_key)['step'] ?? null;
                    usort($keys, fn (string $a, string $b): int => (int) (($this->content->question($b)['step'] ?? null) === $step)
                        <=> (int) (($this->content->question($a)['step'] ?? null) === $step));
                }

                foreach ($keys as $key) {
                    if ($key === $current_key || trim($snapshot->answer($key)) === '') {
                        continue;
                    }

                    $facts[] = ['label' => (string) ($this->content->question($key)['title'] ?? $key), 'text' => $snapshot->answer($key)];
                }
            }

            if ($source === 'profile') {
                $profile = array_filter([
                    'Jenjang sekarang' => $user->level?->getLabel(),
                    'Jenjang tujuan' => $user->desired_level?->getLabel(),
                    'Lokasi studi tujuan' => $user->desired_location?->getLabel(),
                    'Rumpun ilmu' => $user->cluster?->label,
                ]);

                foreach ($profile as $label => $value) {
                    $facts[] = ['label' => $label, 'text' => (string) $value];
                }
            }

            if ($source === 'scholarships') {
                $names = $user->scholarshipApplications()->with('scholarship')->get()
                    ->map(fn (ScholarshipApplication $application): string => $application->scholarship->scholarship_name)
                    ->filter()
                    ->implode(', ');

                if ($names !== '') {
                    $facts[] = ['label' => 'Beasiswa yang dipilih', 'text' => $names];
                }
            }
        }

        return $facts;
    }

    /**
     * Reserve quota, call the model, store the draft; give the quota back on failure.
     *
     * @param  array<int, mixed>  $facts  Facts used (labels are stored).
     * @param  string  $original  The mentee's own text for a tidy request.
     * @param  array<int, string>  $carry_parts  STAR+L parts a "sort" may move text into (kept in facts.carry).
     *
     * @throws JourneyAiException
     */
    private function run(User $user, JourneyWritingAgent $agent, string $subject_type, string $subject_key, string $kind, array $facts, bool $no_numbers = false, string $original = '', array $carry_parts = []): JourneyAiDraft
    {
        if (! $this->reserve($user)) {
            throw new JourneyAiException('Jatah bantuan AI hari ini sudah habis. Kamu tetap bisa menulis sendiri, dan jatahnya terisi lagi besok.');
        }

        $charge = $this->charge($user);
        $started_at = microtime(true);

        try {
            AiConfiguration::ensureTextModelConfigured();

            $payload = $this->structuredPayload($agent->prompt($agent->buildPrompt()));
        } catch (Throwable $exception) {
            $this->release($user);
            $this->refund($user, $charge);

            Log::warning('Journey AI request failed', [
                'subject_type' => $subject_type,
                'kind' => $kind,
                'reason' => AiFailureReason::fromThrowable($exception)->value,
                'user_id' => $user->id,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            throw new JourneyAiException($this->failureMessage($exception), 0, $exception);
        }

        $text = $this->clean(is_string($payload['text'] ?? null) ? $payload['text'] : '', $no_numbers);

        if ($text === '') {
            $this->release($user);
            $this->refund($user, $charge);

            throw new JourneyAiException('AI belum memberi hasil yang bisa dipakai. Tulisanmu tetap aman, coba lagi ya.');
        }

        $notes = [];

        foreach ((array) ($payload['notes'] ?? []) as $note) {
            if (is_string($note) && trim($note) !== '' && count($notes) < 3) {
                $notes[] = mb_substr($this->clean($note, $no_numbers), 0, 300);
            }
        }

        Log::debug('ai.request', [
            'feature' => 'journey',
            'operation' => $subject_type.'.'.$kind,
            'provider' => AiConfiguration::provider(),
            'model' => AiConfiguration::textModel(),
            'duration_ms' => (int) round((microtime(true) - $started_at) * 1000),
        ]);

        $suggestions = [];

        foreach ((array) ($payload['suggestions'] ?? []) as $suggestion) {
            if (is_string($suggestion) && trim($suggestion) !== '' && count($suggestions) < 6) {
                $suggestions[] = mb_substr($this->clean($suggestion, false), 0, 240);
            }
        }

        $labels = array_values(array_map(
            fn (mixed $fact): string => is_array($fact) ? (string) ($fact['label'] ?? '') : (string) $fact,
            $facts,
        ));

        // Moved text only for the allowed LATER parts; one text per part, never back into an earlier part.
        $carry = [];

        foreach ((array) ($payload['carry'] ?? []) as $item) {
            $part = is_array($item) ? ($item['part'] ?? null) : null;
            $carried = is_array($item) && is_string($item['text'] ?? null) ? $this->clean($item['text'], $no_numbers) : '';

            if (is_string($part) && in_array($part, $carry_parts, true) && $carried !== '') {
                $carry[$part] = trim(($carry[$part] ?? '').' '.$carried);
            }
        }

        return JourneyAiDraft::query()->create([
            'user_id' => $user->id,
            'subject_type' => $subject_type,
            'subject_key' => mb_substr($subject_key, 0, 120),
            'kind' => $kind,
            'body' => $text,
            'facts' => array_filter([
                'sources' => array_slice($labels, 0, 20),
                'notes' => $notes,
                'suggestions' => $suggestions,
                'original' => mb_substr(trim($original), 0, 6000),
                'carry' => $carry,
            ], fn (mixed $value): bool => $value !== '' && $value !== []),
        ]);
    }

    /**
     * Strip machine-sounding punctuation and, when asked, numbers.
     */
    private function clean(string $text, bool $no_numbers): string
    {
        $text = strtr(trim($text), self::SLOP);

        if ($no_numbers) {
            $text = (string) preg_replace('/\d+(?:[.,]\d+)*\s*%?/u', '[angka]', $text);
        }

        return mb_substr(trim($text), 0, self::MAX_TEXT_LENGTH);
    }

    /**
     * Configured daily limit.
     */
    private function limit(): int
    {
        $limit = config('journey.ai.daily_limit', 20);

        return is_numeric($limit) ? max(0, (int) $limit) : 20;
    }

    /**
     * Reserve one request under a row lock.
     */
    private function reserve(User $user): bool
    {
        $limit = $this->limit();

        return DB::transaction(function () use ($user, $limit): bool {
            $usage = JourneyAiUsage::query()->firstOrCreate(
                ['user_id' => $user->id, 'usage_date' => now()->startOfDay()],
                ['used' => 0],
            );

            $usage = JourneyAiUsage::query()->whereKey($usage->getKey())->lockForUpdate()->firstOrFail();

            // Extra requests bought in the Diamond shop count for this day only.
            if ($usage->used >= $limit + $usage->bonus) {
                return false;
            }

            $usage->increment('used');

            return true;
        });
    }

    /**
     * Take the Diamond for one request; gives the daily quota back and stops when the balance is too low.
     *
     * @return string|null Ledger reference of the charge (null when the request is free).
     *
     * @throws JourneyAiException
     */
    private function charge(User $user): ?string
    {
        $cost = $this->priceFor($user);

        if ($cost === 0) {
            return null;
        }

        $reference = 'journey_ai:'.Str::uuid()->toString();

        try {
            $this->coins->debit($user, $cost, 'journey_ai', $reference);
        } catch (ValidationException) {
            $this->release($user);

            throw new JourneyAiException("Bantuan AI butuh {$cost} Diamond, dan Diamond-mu belum cukup. Menulis atau bercerita pakai suara tetap gratis, atau isi Diamond dulu di Toko.");
        }

        return $reference;
    }

    /**
     * Give the Diamond back after a failed call (once per charge).
     */
    private function refund(User $user, ?string $reference): void
    {
        if ($reference !== null) {
            $this->coins->credit($user, $this->priceFor($user), 'journey_ai_refund', $reference.':refund');
        }
    }

    /**
     * Give one request back after a failed call.
     */
    private function release(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $usage = JourneyAiUsage::query()
                ->where('user_id', $user->id)
                ->where('usage_date', now()->startOfDay())
                ->lockForUpdate()
                ->first();

            if ($usage instanceof JourneyAiUsage && $usage->used > 0) {
                $usage->decrement('used');
            }
        });
    }

    /**
     * Friendly message for a provider failure.
     */
    private function failureMessage(Throwable $exception): string
    {
        return match (AiFailureReason::fromThrowable($exception)) {
            AiFailureReason::Configuration => 'Layanan AI belum siap. Kamu tetap bisa menulis sendiri ya.',
            AiFailureReason::RateLimited => 'AI sedang ramai. Tulisanmu aman, coba lagi sekitar satu menit lagi ya.',
            AiFailureReason::Timeout => 'AI butuh waktu lebih lama. Tulisanmu aman, coba lagi ya.',
            AiFailureReason::Unavailable, AiFailureReason::InvalidResponse => 'AI belum berhasil membantu. Tulisanmu aman, coba lagi ya.',
        };
    }
}
