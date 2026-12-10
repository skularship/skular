<?php

namespace App\Services;

use App\Contracts\ApplicationAccessServiceInterface;
use App\Contracts\EffortRewardServiceInterface;
use App\Contracts\JourneyContentServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Contracts\OriginalityCheckerInterface;
use App\Contracts\ScholarshipTrackServiceInterface;
use App\Contracts\XpServiceInterface;
use App\Data\JourneySnapshot;
use App\Enums\ApplicationStatus;
use App\Enums\EducationLevel;
use App\Models\JourneyAiDraft;
use App\Models\JourneyAnswer;
use App\Models\JourneyExperience;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipStep;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Kenali Diri, the ESTAFET learning flow: Langkah 1 (Jejak Pengalaman with
 * STAR+L and Jagoan), Langkah 2 (Peta diri), 3A (Arah) and 3B (Rencana
 * kontribusi) and Wawancara, with gradual unlocking and one next step, plus
 * the Daftar path per scholarship (path(): shared story steps, then only the
 * selection steps the scholarship asks for).
 *
 * Mentee data is an asset: experiences and answers are only updated, never
 * deleted here. AI text is never saved as an answer by itself; when the
 * mentee starts from an AI draft the saved answer records how much of it is
 * in their own words (originality), which the mentee sees as "Kata-katamu".
 */
class JourneyService implements JourneyServiceInterface
{
    /**
     * Experience info fields and their maximum lengths.
     *
     * @var array<string, int>
     */
    private const INFO_FIELDS = ['name' => 160, 'role' => 120, 'level' => 40, 'stage' => 40, 'year' => 8, 'status' => 40];

    /**
     * Info-only legs: never "Langkah hari ini" and not counted in the progress ("Tes & Tahap Lain", and "Cek Tahap
     * Seleksinya" while no selection stage is written yet).
     *
     * @var list<string>
     */
    private const INFO_LEGS = ['lainnya', 'seleksi'];

    /**
     * @param  JourneyContentServiceInterface  $content  Questions and texts.
     * @param  OriginalityCheckerInterface  $originality  "Kata-katamu" meter.
     * @param  XpServiceInterface  $xp  Small wins.
     * @param  ScholarshipTrackServiceInterface  $tracks  Per-scholarship progress.
     */
    public function __construct(
        private readonly JourneyContentServiceInterface $content,
        private readonly OriginalityCheckerInterface $originality,
        private readonly XpServiceInterface $xp,
        private readonly ScholarshipTrackServiceInterface $tracks,
        private readonly EffortRewardServiceInterface $rewards,
        private readonly ApplicationAccessServiceInterface $access,
    ) {}

    /**
     * Build the mentee's journey state for one request.
     *
     * @param  User  $user  The mentee.
     * @param  Collection<int, ScholarshipApplication>|null  $applications  The mentee's Jalur with scholarship, when the caller already loaded them.
     * @return JourneySnapshot State.
     */
    public function snapshot(User $user, ?Collection $applications = null): JourneySnapshot
    {
        $min = (int) config('journey.min_experiences', 5);
        $jagoan_min = (int) config('journey.jagoan_min', 3);
        $jagoan_max = (int) config('journey.jagoan_max', 6);

        $experiences = JourneyExperience::query()->where('user_id', $user->id)->orderBy('id')->get();
        $complete = $experiences->filter(fn (JourneyExperience $experience): bool => $experience->isComplete());
        $champions = $experiences
            ->filter(fn (JourneyExperience $experience): bool => $experience->is_champion && $experience->isComplete())
            ->sortBy(fn (JourneyExperience $experience): int => $experience->champion_position ?? 99)
            ->values();

        /** @var array<string, string> $answers */
        $answers = JourneyAnswer::query()->where('user_id', $user->id)->pluck('body', 'question_key')->all();

        $steps = $this->content->steps();
        $step_progress = [];

        foreach ($steps as $step_key => $step) {
            $total = count($step['questions']);
            $done = count(array_filter(array_keys($step['questions']), fn (string $key): bool => trim($answers[$key] ?? '') !== ''));
            $step_progress[$step_key] = ['done' => $done, 'total' => $total];
        }

        $step_done = fn (string $key): bool => isset($step_progress[$key]) && $step_progress[$key]['total'] > 0
            && $step_progress[$key]['done'] >= $step_progress[$key]['total'];

        $can_pick = $complete->count() >= $min;
        $l1_done = $can_pick && $champions->count() >= $jagoan_min && $champions->count() <= $jagoan_max;
        $l2_done = $step_done('l2');
        $l3a_done = $step_done('l3a');
        $l3b_done = $step_done('l3b');

        $applications ??= $user->scholarshipApplications()->with('scholarship')->get();
        $needs_3b = $applications->contains(
            fn (ScholarshipApplication $application): bool => in_array($application->scholarship->level, [EducationLevel::S2, EducationLevel::S3], true),
        );

        $profile_complete = $l1_done && $l2_done && $l3a_done && (! $needs_3b || $l3b_done);

        $parts = [
            min($complete->count(), $min) / max(1, $min),
            min($champions->count(), $jagoan_min) / max(1, $jagoan_min),
            ($step_progress['l2']['done'] ?? 0) / max(1, $step_progress['l2']['total'] ?? 1),
            ($step_progress['l3a']['done'] ?? 0) / max(1, $step_progress['l3a']['total'] ?? 1),
        ];
        $kenali_percent = (int) round(array_sum($parts) / count($parts) * 100);

        $xp = $this->xp->total($user);

        $primary = $applications->firstWhere('is_primary', true) ?? $applications->sortBy('id')->first();

        $snapshot = new JourneySnapshot(
            experiences: $experiences,
            complete_count: $complete->count(),
            champions: $champions,
            answers: $answers,
            unlocked: [
                'l1' => true,
                'jagoan' => $can_pick,
                'l2' => $l1_done,
                'l3a' => $l2_done,
                'l3b' => $l3a_done,
                // Langkah v2: interview practice is a selection stage, never gated by the story steps; writing an
                // answer yourself stays free and open, only AI help per question keeps its prerequisites.
                'l5' => true,
            ],
            step_progress: $step_progress,
            l1_done: $l1_done,
            l2_done: $l2_done,
            l3a_done: $l3a_done,
            l3b_done: $l3b_done,
            needs_3b: $needs_3b,
            profile_complete: $profile_complete,
            kenali_diri_percent: $kenali_percent,
            xp: $xp,
            badge: $this->xp->badge($xp),
            streak: $this->xp->streak($user),
            next_action: ['title' => '', 'note' => '', 'url' => '', 'label' => '', 'icon' => ''],
        );

        return $snapshot->withNextAction($this->nextAction($user, $snapshot, $applications, $primary));
    }

    /**
     * Start a new, empty experience.
     *
     * @param  User  $user  The mentee.
     * @return JourneyExperience The new row.
     */
    public function createExperience(User $user): JourneyExperience
    {
        return JourneyExperience::query()->create(['user_id' => $user->id]);
    }

    /**
     * Load one of the mentee's experiences.
     *
     * @param  User  $user  The mentee.
     * @param  int  $id  Experience id.
     * @return JourneyExperience The row.
     */
    public function experience(User $user, int $id): JourneyExperience
    {
        return JourneyExperience::query()->where('user_id', $user->id)->findOrFail($id);
    }

    /**
     * Save the category of an experience.
     *
     * @param  User  $user  The mentee.
     * @param  JourneyExperience  $experience  The experience.
     * @param  string  $category  Category key.
     *
     * @throws ValidationException When the category is unknown.
     */
    public function saveCategory(User $user, JourneyExperience $experience, string $category): void
    {
        $this->assertOwner($user, $experience);

        $keys = array_column((array) config('journey.categories', []), 'key');

        if (! in_array($category, $keys, true)) {
            throw ValidationException::withMessages(['category' => 'Pilih salah satu kategori ya.']);
        }

        $experience->forceFill(['category' => $category])->save();

        $this->xp->award($user, 'experience:'.$experience->id.':kategori', (int) config('journey.xp.category', 5));
    }

    /**
     * Save name, role, level, year and status of an experience.
     *
     * @param  User  $user  The mentee.
     * @param  JourneyExperience  $experience  The experience.
     * @param  array{name?: string, role?: string, level?: string, stage?: string, year?: string, status?: string}  $info  Input.
     *
     * @throws ValidationException When required fields are missing.
     */
    public function saveInfo(User $user, JourneyExperience $experience, array $info): void
    {
        $this->assertOwner($user, $experience);

        $clean = [];

        foreach (self::INFO_FIELDS as $field => $max) {
            $clean[$field] = mb_substr(trim((string) ($info[$field] ?? '')), 0, $max);
        }

        $errors = [];

        if ($clean['name'] === '') {
            $errors['info.name'] = 'Isi nama kegiatannya dulu.';
        }

        if ($clean['role'] === '') {
            $errors['info.role'] = 'Isi peranmu dulu.';
        }

        // A listed level, or the mentee's own words after "Lainnya" (revisi 2026-12-05).
        if (mb_strlen($clean['level']) < 2 || $clean['level'] === 'Lainnya') {
            $errors['info.level'] = 'Pilih tingkat kegiatannya, atau tulis sendiri lewat Lainnya.';
        }

        if ($clean['stage'] !== '' && ! in_array($clean['stage'], (array) config('journey.stages', []), true)) {
            $errors['info.stage'] = 'Pilih jenjangnya dari daftar.';
        }

        if (! preg_match('/^\d{4}$/', $clean['year'])) {
            $errors['info.year'] = 'Tulis tahunnya 4 angka, misalnya 2025.';
        }

        if ($clean['status'] !== '' && ! in_array($clean['status'], (array) config('journey.statuses', []), true)) {
            $errors['info.status'] = 'Pilih status kegiatannya.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $experience->forceFill(array_map(fn (string $value): ?string => $value === '' ? null : $value, $clean))->save();

        $this->xp->award($user, 'experience:'.$experience->id.':info', (int) config('journey.xp.info', 5));
    }

    /**
     * Save one STAR+L part written by the mentee.
     *
     * @param  User  $user  The mentee.
     * @param  JourneyExperience  $experience  The experience.
     * @param  string  $part  Part key.
     * @param  string  $text  The mentee's text.
     * @param  int|null  $draft_id  AI tidy suggestion the mentee started from.
     *
     * @throws ValidationException When a required part is empty.
     */
    public function savePart(User $user, JourneyExperience $experience, string $part, string $text, ?int $draft_id): void
    {
        $this->assertOwner($user, $experience);

        $column = JourneyExperience::PART_COLUMNS[$part] ?? null;

        if ($column === null) {
            throw ValidationException::withMessages(['answer' => 'Bagian pengalaman tidak dikenal.']);
        }

        $question = $this->content->experienceQuestion($part);
        $text = trim(mb_substr($text, 0, 4000));

        if ($text === '' && ! ($question['optional'] ?? false)) {
            throw ValidationException::withMessages(['answer' => 'Tulis jawabanmu dulu ya, satu kalimat juga boleh.']);
        }

        $was_complete = $experience->isComplete();
        $draft = $this->ownedDraft($user, $draft_id);

        $assist = $experience->assist ?? [];

        if ($draft instanceof JourneyAiDraft) {
            $assist[$part] = ['originality' => $this->originality->percent($text, $draft->body, $draft->ownText()), 'ai_draft_id' => $draft->id];
        } else {
            unset($assist[$part]);
        }

        $experience->forceFill([$column => $text === '' ? null : $text, 'assist' => $assist === [] ? null : $assist])->save();

        if ($text !== '') {
            $points = ($question['optional'] ?? false) ? (int) config('journey.xp.starl_optional', 15) : (int) config('journey.xp.starl_required', 10);
            $this->xp->award($user, 'experience:'.$experience->id.':'.$part, $points);
        }

        if (! $was_complete && $experience->isComplete()) {
            $this->xp->award($user, 'experience:'.$experience->id.':complete', (int) config('journey.xp.experience_complete', 20));
        }

        // Revisi 2026-12-06 malam: Diamond only for a complete, detailed story (EffortRewardService).
        $this->rewards->rewardExperience($user, $experience);
    }

    /**
     * Remove an experience (soft delete) and close the gap in the Jagoan order.
     *
     * @param  User  $user  The mentee.
     * @param  int  $id  Experience id.
     *
     * @throws ModelNotFoundException When it is not the mentee's.
     */
    public function deleteExperience(User $user, int $id): void
    {
        DB::transaction(function () use ($user, $id): void {
            $experience = JourneyExperience::query()->where('user_id', $user->id)->lockForUpdate()->findOrFail($id);
            $was_champion = $experience->is_champion;

            $experience->forceFill(['is_champion' => false, 'champion_position' => null])->save();
            $experience->delete();

            if (! $was_champion) {
                return;
            }

            $champions = JourneyExperience::query()->where('user_id', $user->id)->where('is_champion', true)->orderBy('champion_position')->get();

            foreach ($champions as $position => $champion) {
                $champion->forceFill(['champion_position' => $position + 1])->save();
            }
        });
    }

    /**
     * Set the Jagoan (3-6 complete experiences, in order).
     *
     * @param  User  $user  The mentee.
     * @param  array<int, int>  $experience_ids  Chosen ids.
     *
     * @throws ValidationException When the selection is invalid.
     */
    public function setChampions(User $user, array $experience_ids): void
    {
        $min = (int) config('journey.jagoan_min', 3);
        $max = (int) config('journey.jagoan_max', 6);
        $ids = array_values(array_unique(array_map('intval', $experience_ids)));

        $complete = JourneyExperience::query()
            ->where('user_id', $user->id)
            ->get()
            ->filter(fn (JourneyExperience $experience): bool => $experience->isComplete());

        if ($complete->count() < (int) config('journey.min_experiences', 5)) {
            throw ValidationException::withMessages(['jagoan' => 'Lengkapi dulu 5 pengalaman, baru pilih jagoan.']);
        }

        $valid = array_values(array_intersect($ids, $complete->pluck('id')->all()));

        if (count($valid) < $min || count($valid) > $max) {
            throw ValidationException::withMessages(['jagoan' => "Pilih {$min} sampai {$max} jagoan ya."]);
        }

        DB::transaction(function () use ($user, $valid): void {
            JourneyExperience::query()->where('user_id', $user->id)->update(['is_champion' => false, 'champion_position' => null]);

            foreach ($valid as $position => $id) {
                JourneyExperience::query()->where('user_id', $user->id)->whereKey($id)->update([
                    'is_champion' => true,
                    'champion_position' => $position + 1,
                ]);
            }
        });

        $this->xp->award($user, 'jagoan', (int) config('journey.xp.jagoan', 30));
        $this->rewards->rewardMilestone($user, 'jagoan');
    }

    /**
     * Suggest Jagoan: complete experiences with the most STAR+L parts filled.
     *
     * @param  User  $user  The mentee.
     * @return array<int, int> Up to four ids.
     */
    public function suggestedChampions(User $user): array
    {
        $scores = $this->championScores($user);

        uasort($scores, fn (array $a, array $b): int => $b['total'] <=> $a['total']);

        return array_slice(array_keys($scores), 0, 4);
    }

    /**
     * {@inheritDoc}
     */
    public function championReasons(User $user): array
    {
        $scores = $this->championScores($user);
        $reasons = [];

        foreach (['prestige' => __('Paling bergengsi'), 'complete' => __('Ceritanya paling lengkap'), 'link' => __('Paling nyambung')] as $key => $label) {
            $best = collect($scores)->filter(fn (array $score): bool => $score[$key] > 0)->sortByDesc($key)->keys()->first();

            if ($best !== null) {
                $reasons[(int) $best][] = $label;
            }
        }

        return $reasons;
    }

    /**
     * Score every complete experience by rule (revisi 2026-12-06, no AI call): prestige (level of the event and a
     * winning result), completeness (STAR+L parts, depth, evidence) and how it connects with the other stories
     * (shared words and category).
     *
     * @return array<int, array{prestige: float, complete: float, link: float, total: float}>
     */
    private function championScores(User $user): array
    {
        $experiences = JourneyExperience::query()
            ->where('user_id', $user->id)
            ->get()
            ->filter(fn (JourneyExperience $experience): bool => $experience->isComplete())
            ->values();

        $levels = ['Sekolah' => 1, 'Kampus' => 1, 'Kota/Kabupaten' => 2, 'Provinsi' => 3, 'Nasional' => 4, 'Internasional' => 5];
        $tokens = [];

        foreach ($experiences as $experience) {
            $text = mb_strtolower(implode(' ', array_map(fn (string $part): string => $experience->part($part), array_keys(JourneyExperience::PART_COLUMNS))).' '.$experience->name);
            preg_match_all('/\p{L}{5,}/u', $text, $words);
            $tokens[$experience->id] = array_unique($words[0]);
        }

        $scores = [];

        foreach ($experiences as $experience) {
            $result = mb_strtolower($experience->part('hasil').' '.$experience->name.' '.(string) $experience->role);
            $wins = preg_match_all('/juara|winner|medali|emas|terbaik|finalis|award|penghargaan|terpilih|lolos|ketua|founder|pendiri|delegasi/u', $result);
            $prestige = ($levels[$experience->level ?? ''] ?? 1) + min(2, (int) $wins);

            $depth = array_sum(array_map(fn (string $part): int => mb_strlen($experience->part($part)), array_keys(JourneyExperience::PART_COLUMNS)));
            $complete = $experience->completeness() + min(2.0, $depth / 600) + (filled($experience->evidence) ? 1 : 0);

            $link = 0.0;

            foreach ($experiences as $other) {
                if ($other->id === $experience->id) {
                    continue;
                }

                $shared = count(array_intersect($tokens[$experience->id], $tokens[$other->id]));
                $link += min(1.0, $shared / 4) + ($other->category === $experience->category ? 0.3 : 0);
            }

            $scores[$experience->id] = [
                'prestige' => (float) $prestige,
                'complete' => round($complete, 2),
                'link' => round($link, 2),
                'total' => $prestige * 2 + $complete * 1.5 + $link * 1.5 - $experience->id / 1_000_000,
            ];
        }

        return $scores;
    }

    /**
     * Check what is missing before AI may help with a question.
     *
     * @param  JourneySnapshot  $snapshot  The mentee's state.
     * @param  string  $key  Question key.
     * @return array{ok: bool, missing: array<int, string>, links: array<int, array{label: string, url: string}>}
     */
    public function prerequisites(JourneySnapshot $snapshot, string $key): array
    {
        $question = $this->content->question($key);
        /** @var array<string, mixed> $rule */
        $rule = $question['prereq'] ?? [];
        $missing = [];
        $links = [];

        foreach (['aksi' => 'aksi', 'situasi' => 'situasi'] as $part => $label) {
            if (isset($rule[$part])) {
                $needed = (int) $rule[$part];
                $count = $snapshot->experiences->filter(fn (JourneyExperience $experience): bool => $experience->part($part) !== '')->count();

                if ($count < $needed) {
                    $missing[] = "{$label} di {$needed} pengalaman (baru {$count})";
                    $links[] = ['label' => __('Tulis pengalaman'), 'url' => $snapshot->experiences->count() < $needed ? route('journey.experience.new') : route('journey.index')];
                }
            }
        }

        if (isset($rule['jagoan']) && $snapshot->champions->count() < (int) $rule['jagoan']) {
            $missing[] = 'pilih minimal '.(int) $rule['jagoan'].' jagoan';
            $links[] = ['label' => __('Pilih jagoan'), 'url' => route('journey.index').'#jagoan'];
        }

        /** @var array<int, string> $needed_answers */
        $needed_answers = $rule['answers'] ?? [];

        foreach ($needed_answers as $needed_key) {
            if (trim($snapshot->answer($needed_key)) === '') {
                $missing[] = (string) ($this->content->question($needed_key)['title'] ?? $needed_key);
                $links[] = ['label' => __('Isi sekarang'), 'url' => route('journey.question', ['key' => $needed_key])];
            }
        }

        return ['ok' => $missing === [], 'missing' => $missing, 'links' => $links];
    }

    /**
     * Save the mentee's answer to a Langkah 2/3 question.
     *
     * @param  User  $user  The mentee.
     * @param  string  $key  Question key.
     * @param  string  $body  The mentee's text.
     * @param  int|null  $draft_id  AI text the mentee started from.
     * @return JourneyAnswer The saved answer.
     *
     * @throws ValidationException When the step is locked or the answer is empty.
     */
    public function saveAnswer(User $user, string $key, string $body, ?int $draft_id): JourneyAnswer
    {
        $question = $this->content->question($key);

        if ($question === null) {
            throw ValidationException::withMessages(['answer' => 'Pertanyaan tidak ditemukan.']);
        }

        $snapshot = $this->snapshot($user);

        if (! ($snapshot->unlocked[$question['step']] ?? false)) {
            throw ValidationException::withMessages(['answer' => 'Selesaikan langkah sebelumnya dulu ya.']);
        }

        $body = trim(mb_substr($body, 0, 6000));

        if ($body === '') {
            throw ValidationException::withMessages(['answer' => 'Tulis jawabanmu dulu ya.']);
        }

        $draft = $this->ownedDraft($user, $draft_id);
        $was_done = [
            'l2' => $snapshot->l2_done,
            'l3a' => $snapshot->l3a_done,
            'l3b' => $snapshot->l3b_done,
        ];
        $was_profile_complete = $snapshot->profile_complete;

        $answer = DB::transaction(function () use ($user, $key, $body, $draft): JourneyAnswer {
            $existing = JourneyAnswer::query()->where('user_id', $user->id)->where('question_key', $key)->lockForUpdate()->first();

            $values = [
                'body' => $body,
                'mode' => $draft instanceof JourneyAiDraft ? 'ai' : 'self',
                'journey_ai_draft_id' => $draft?->id,
                'originality' => $draft instanceof JourneyAiDraft ? $this->originality->percent($body, $draft->body, $draft->ownText()) : null,
            ];

            if ($existing instanceof JourneyAnswer) {
                $existing->fill([...$values, 'attempts' => $existing->attempts + 1])->save();

                return $existing;
            }

            return JourneyAnswer::query()->create([...$values, 'user_id' => $user->id, 'question_key' => $key, 'attempts' => 1]);
        });

        $this->xp->award($user, 'answer:'.$key, (int) config('journey.xp.answer', 10));

        if (preg_match('/\d|\p{Lu}\p{Ll}+\s\p{Lu}/u', $body)) {
            $this->xp->award($user, 'answer:'.$key.':detail', (int) config('journey.xp.answer_detail_bonus', 5));
        }

        $after = $this->snapshot($user);

        // Keputusan Farhan 2026-12-10: the benang merah (Ikigai) is part of the moat too, so it earns Diamond as well.
        if (! $was_done['l2'] && $after->l2_done) {
            $this->rewards->rewardMilestone($user, 'step_l2');
        }

        if (! $was_done['l3a'] && $after->l3a_done) {
            $this->xp->award($user, 'step:l3a', (int) config('journey.xp.step_3a', 50));
            $this->rewards->rewardMilestone($user, 'step_l3a');
        }

        if (! $was_done['l3b'] && $after->l3b_done) {
            $this->xp->award($user, 'step:l3b', (int) config('journey.xp.step_3b', 80));
            $this->rewards->rewardMilestone($user, 'step_l3b');
        }

        if (! $was_profile_complete && $after->profile_complete) {
            $this->xp->award($user, 'profile:complete', (int) config('journey.xp.profile_complete', 100));
            $this->rewards->rewardMilestone($user, 'profile');
        }

        return $answer;
    }

    /**
     * Build the Daftar path for one scholarship (or for none yet): the shared Kenali diri steps when the
     * scholarship asks for an essay/motlet or an interview, then only the selection steps it needs.
     *
     * Langkah v2 (keputusan Farhan 2026-12-07: daftar banyak beasiswa, lebih cepat, lebih tepat): the path is the
     * scholarship's own selection stages and nothing else. The story steps (Kenali Diri) no longer sit on the path
     * or lock anything; they are a helper inside the essay and interview steps ("story" in the result). Stages
     * follow the order of the scholarship's `scholarship_steps` when the team or the AI research wrote them; the
     * `requires_*` flags are the fallback. Every leg is open because deadlines do not wait; only AI help on a
     * question keeps its prerequisites (with solution links). "Tes & Tahap Lain" (LGD, psikotes, ...) happens
     * after submitting, so it is never the current leg.
     *
     * @param  JourneySnapshot  $snapshot  The mentee's state.
     * @param  ScholarshipApplication|null  $application  The scholarship the path is for (with scholarship loaded), or null.
     * @return array{needs_story: bool, story: array{percent: int, done: bool, url: string, parts: list<array{key: string, label: string, hint: string, done: bool, url: string, icon: string}>}, intro: array<int, array<string, mixed>>, shared: array<int, array<string, mixed>>, special: array<int, array<string, mixed>>, done: int, total: int, percent: int, current: string|null}
     */
    public function path(JourneySnapshot $snapshot, ?ScholarshipApplication $application): array
    {
        $summary = $application === null
            ? null
            : ($this->tracks->pathSummaries($application->user, collect([$application]), $snapshot->profile_complete)[$application->id] ?? null);

        $stages = $application === null ? [] : ($this->stageOrders([$application->scholarship_id])[$application->scholarship_id] ?? []);

        return $this->buildPath($snapshot, $application, $summary, $stages);
    }

    /**
     * First position and phase of each path stage per scholarship, from `scholarship_steps`, in one query. A stage is
     * keyed by its place on the path (ScholarshipStep::pathKey(): a selection test after submitting joins "lainnya").
     *
     * @param  array<int, int|null>  $scholarship_ids  Scholarships to read.
     * @return array<int, array<string, array{position: int, after_submit: bool}>> Scholarship id => [path key => first position + phase].
     */
    private function stageOrders(array $scholarship_ids): array
    {
        $ids = array_values(array_unique(array_filter($scholarship_ids)));

        if ($ids === []) {
            return [];
        }

        $orders = [];

        foreach (ScholarshipStep::query()->whereIn('scholarship_id', $ids)->orderBy('position')->orderBy('id')->get(['id', 'scholarship_id', 'kind', 'title', 'position', 'after_submit']) as $step) {
            $orders[$step->scholarship_id][$step->pathKey()] ??= ['position' => $step->position, 'after_submit' => $step->happensAfterSubmit()];
        }

        return $orders;
    }

    /**
     * Build the Daftar path of every chosen scholarship with a fixed number of queries.
     *
     * @param  User  $user  The mentee.
     * @param  JourneySnapshot  $snapshot  The mentee's state.
     * @param  Collection<int, ScholarshipApplication>  $applications  The mentee's applications with scholarship.
     * @return array<int, array{needs_story: bool, story: array{percent: int, done: bool, url: string, parts: list<array{key: string, label: string, hint: string, done: bool, url: string, icon: string}>}, intro: array<int, array<string, mixed>>, shared: array<int, array<string, mixed>>, special: array<int, array<string, mixed>>, done: int, total: int, percent: int, current: string|null}> Application id => path.
     */
    public function paths(User $user, JourneySnapshot $snapshot, Collection $applications): array
    {
        $summaries = $this->tracks->pathSummaries($user, $applications, $snapshot->profile_complete);
        $stages = $this->stageOrders($applications->map(fn (ScholarshipApplication $application): int => (int) $application->scholarship_id)->all());
        $paths = [];

        foreach ($applications as $application) {
            // The applications are this mentee's own: reuse the loaded user instead of one query per application.
            if (! $application->relationLoaded('user') && (int) $application->user_id === (int) $user->id) {
                $application->setRelation('user', $user);
            }

            $paths[$application->id] = $this->buildPath($snapshot, $application, $summaries[$application->id] ?? null, $stages[$application->scholarship_id] ?? []);
        }

        return $paths;
    }

    /**
     * Build one path from the snapshot and the scholarship's summary (see path()).
     *
     * @param  JourneySnapshot  $snapshot  The mentee's state.
     * @param  ScholarshipApplication|null  $application  The scholarship, or null before choosing one.
     * @param  array{berkas_percent: int, essay_done: int}|null  $summary  Berkas and essay progress of that scholarship.
     * @param  array<string, array{position: int, after_submit: bool}>  $stages  First position and phase of each path stage of the scholarship (see stageOrders()).
     * @return array{needs_story: bool, story: array{percent: int, done: bool, url: string, parts: list<array{key: string, label: string, hint: string, done: bool, url: string, icon: string}>}, intro: array<int, array<string, mixed>>, shared: array<int, array<string, mixed>>, special: array<int, array<string, mixed>>, done: int, total: int, percent: int, current: string|null}
     */
    private function buildPath(JourneySnapshot $snapshot, ?ScholarshipApplication $application, ?array $summary, array $stages = []): array
    {
        $scholarship = $application?->scholarship;
        $needs_3b = $scholarship !== null && in_array($scholarship->level, [EducationLevel::S2, EducationLevel::S3], true);
        $min = max(1, (int) config('journey.min_experiences', 5));
        $jagoan_min = max(1, (int) config('journey.jagoan_min', 3));
        $steps = $this->content->steps();
        $answers = $snapshot->answers;

        $percent = function (array $step_keys) use ($snapshot): int {
            $answered = 0;
            $total = 0;

            foreach ($step_keys as $step_key) {
                $answered += $snapshot->step_progress[$step_key]['done'] ?? 0;
                $total += $snapshot->step_progress[$step_key]['total'] ?? 0;
            }

            return $total > 0 ? (int) floor($answered / $total * 100) : 0;
        };

        // First unanswered question of the given steps, so a tap resumes where the mentee stopped. A step nobody has
        // started yet opens its overview first (revisi 2026-12-05: see what you will make, then "Mulai!").
        $resume = function (array $step_keys, string $fallback) use ($steps, $answers): string {
            $first_step = $step_keys[0] ?? null;
            $untouched = $first_step !== null && collect(array_keys($steps[$first_step]['questions'] ?? []))
                ->every(fn (string $key): bool => trim($answers[$key] ?? '') === '');

            if ($untouched) {
                return route('journey.step', ['step' => $first_step]);
            }

            foreach ($step_keys as $step_key) {
                foreach (array_keys($steps[$step_key]['questions'] ?? []) as $key) {
                    if (trim($answers[$key] ?? '') === '') {
                        return route('journey.question', ['key' => $key]);
                    }
                }
            }

            return $fallback;
        };

        $mimpi_steps = $needs_3b ? ['l3a', 'l3b'] : ['l3a'];
        $mimpi_done = $snapshot->l3a_done && ($snapshot->l3b_done || ! $needs_3b);
        $story_done = $snapshot->l1_done && $snapshot->l2_done && $mimpi_done;
        $l1_progress = (int) floor((min($snapshot->complete_count, $min) / $min * 0.7 + min($snapshot->champions->count(), $jagoan_min) / $jagoan_min * 0.3) * 100);

        // Revisi 2026-12-06 malam (masukan mentee: "cara daftarnya gimana?"): the path follows the real order of
        // applying. Langkah v2 (2026-12-07): this scholarship first (pick it, read its requirements, start the berkas),
        // then its own selection stages, the Paket Daftar export and finally applying on the official site.
        $intro = [];
        $shared = [];
        $selection = [];
        $special = [];
        $has_scholarship = $application !== null && $scholarship !== null;

        if (! $has_scholarship) {
            $intro[] = $this->leg('pilih', 0, route('scholarships.index'), true, null, false);
        } else {
            // 2 halaman (keputusan Farhan 2026-12-08): syarat, berkas, tahap lain and kirim are done inside their own
            // dropdown on Daftar; only esai, tes, wawancara and Paket Daftar keep a page of their own.
            $intro[] = $this->leg('syarat', $application->requirements_read_at !== null ? 100 : 0, $this->daftarAnchor($application, 'syarat'), true, null, false);
            $intro[] = $this->leg('berkas', $summary['berkas_percent'] ?? 0, $this->daftarAnchor($application, 'berkas'), true, null, false);
        }

        if ($has_scholarship) {
            // Written stages decide; the requires_* flags are only the fallback (Scholarship::selectionNeeds()).
            $needs = $scholarship->selectionNeeds(array_keys($stages));

            if ($needs['esai']) {
                $total = count((array) config('journey.essay.blocks', []));
                $finished = $summary['essay_done'] ?? 0;
                $selection[] = [...$this->leg('esai', $total > 0 ? (int) floor(min($finished, $total) / $total * 100) : 0, route('jalur.esai', $application), true, null, false),
                    'pro' => ! $this->access->can($application->user, $application, 'essay')];
            }

            if ($needs['tes']) {
                $selection[] = $this->leg('tes', filled($application->test_score) ? 100 : 0, route('jalur.tes', $application), true, null, false);
            }

            if ($needs['wawancara']) {
                $selection[] = $this->leg('wawancara', min(100, $percent(['l5'])), $resume(['l5'], route('profile.self')), true, null, true);
            }

            // Other written stages (LGD, psikotes, a selection test, ...): one leg listing them. They happen after
            // submitting, are info only and never the "current" step; done once the final result is in.
            if ($needs['lainnya']) {
                $selection[] = $this->leg('lainnya', $application->result !== null ? 100 : 0, $this->daftarAnchor($application, 'lainnya'), true, null, false);
            }

            // Keputusan Farhan 2026-12-08 malam ("kenapa langkah-langkah sekarang ini gak ada seleksi"): with no written
            // stage yet (no booklet read) on a scholarship the team has not learned, the path still shows the selection as one step. It is info only: it shows
            // what is known, the official site, and lets the mentee upload last year's booklet so the system reads the
            // real stages, which then replace this step.
            // Revisi 2026-12-09: an essay or language score asked in the requirements adds its own step, and the stages
            // are still unknown, so this info step stays next to it.
            if ($stages === [] && ! $scholarship->isLearned()) {
                $selection[] = $this->leg('seleksi', 0, $this->daftarAnchor($application, 'seleksi'), true, null, false);
            }

            // Keputusan Farhan 2026-12-08 ("wawancara itu setelah pengumuman seleksi, sistem kita harus jeli"): the path
            // follows the real timeline. What is prepared and sent with the application (berkas, esai, a test score)
            // comes before Kirim; what happens after submitting (wawancara, LGD, psikotes, selection tests) comes after
            // it, then the results. Within each phase the scholarship's own order wins.
            $default_after = ['esai' => false, 'tes' => false, 'wawancara' => true, 'lainnya' => true, 'seleksi' => false];
            $default_order = array_flip(array_column($selection, 'key'));
            $order = fn (array $a, array $b): int => [$stages[$a['key']]['position'] ?? PHP_INT_MAX, $default_order[$a['key']]]
                <=> [$stages[$b['key']]['position'] ?? PHP_INT_MAX, $default_order[$b['key']]];
            $after = fn (array $leg): bool => $stages[$leg['key']]['after_submit'] ?? $default_after[$leg['key']] ?? false;
            $before_submit = array_values(array_filter($selection, fn (array $leg): bool => ! $after($leg)));
            $after_submit = array_values(array_filter($selection, $after));
            usort($before_submit, $order);
            usort($after_submit, $order);
            $submitted = in_array($application->status, [ApplicationStatus::Submitted, ApplicationStatus::ResultReported], true);

            $special = $before_submit;
            $special[] = $this->leg('export', $application->exported_at !== null ? 100 : 0, route('jalur.paket', $application), true, null, false);
            $special[] = [...$this->leg('kirim', $submitted ? 100 : 0, $this->daftarAnchor($application, 'kirim'), true, null, false), 'phase' => 'submit'];

            foreach ($after_submit as $leg) {
                $special[] = [...$leg, 'phase' => 'after'];
            }

            $special[] = [...$this->leg('hasil', match (true) {
                $application->result !== null => 100,
                $application->status === ApplicationStatus::ResultReported => 50,
                default => 0,
            }, $this->daftarAnchor($application, 'hasil'), true, null, false), 'phase' => 'after'];
        }

        $needs_story = collect($selection)->contains(fn (array $leg): bool => in_array($leg['key'], ['esai', 'wawancara'], true));

        // Story material (Kenali Diri) as a helper inside the essay and interview steps: one progress for every
        // scholarship, and a tap resumes where the mentee stopped.
        $story = [
            'percent' => $story_done ? 100 : (int) floor((($snapshot->l1_done ? 100 : min(99, $l1_progress))
                + ($snapshot->l2_done ? 100 : $percent(['l2']))
                + ($mimpi_done ? 100 : $percent($mimpi_steps))) / 3),
            'done' => $story_done,
            'url' => match (true) {
                ! $snapshot->l1_done => route('journey.index'),
                ! $snapshot->l2_done => $resume(['l2'], route('journey.map')),
                default => $resume($mimpi_steps, route('profile.self')),
            },
            // Keputusan Farhan 2026-12-10 (economic moat): the three pieces shown in the essay and interview steps,
            // past + present experience, the benang merah (Ikigai), and the future, each with its own door.
            'parts' => [
                ['key' => 'pengalaman', 'label' => __('Pengalaman'), 'hint' => __('Masa lalu & sekarang'), 'done' => $snapshot->l1_done, 'url' => route('journey.index'), 'icon' => 'clock'],
                ['key' => 'benang_merah', 'label' => __('Benang merah'), 'hint' => __('Ikigai-mu'), 'done' => $snapshot->l2_done, 'url' => $resume(['l2'], route('journey.map')), 'icon' => 'link'],
                ['key' => 'masa_depan', 'label' => __('Masa depan'), 'hint' => __('Mau jadi apa'), 'done' => $mimpi_done, 'url' => $resume($mimpi_steps, route('profile.self')), 'icon' => 'rocket-launch'],
            ],
        ];

        // Number the legs across both zones, then mark done / current / open / locked.
        $numbers = [];
        $number = 0;

        foreach ([...$intro, ...$shared, ...$special] as $leg) {
            $numbers[$leg['key']] = ++$number;
        }

        $has_current = false;
        $current = null;
        $done = 0;
        $sum = 0;
        $zones = ['intro' => $intro, 'shared' => $shared, 'special' => $special];

        foreach ($zones as $zone => $legs) {
            foreach ($legs as $index => $leg) {
                $state = match (true) {
                    $leg['progress'] >= 100 => 'done',
                    ! $leg['open'] => 'locked',
                    // Info-only and Pro-locked legs never hold "Langkah hari ini" back.
                    in_array($leg['key'], self::INFO_LEGS, true), $leg['pro'] ?? false => 'open',
                    ! $has_current => 'current',
                    default => 'open',
                };

                if ($state === 'current') {
                    $has_current = true;
                    $current = $leg['key'];
                }

                // "Tes & Tahap Lain" is info only, so it does not count toward completion.
                if (! in_array($leg['key'], self::INFO_LEGS, true)) {
                    $done += $state === 'done' ? 1 : 0;
                    $sum += min(100, $leg['progress']);
                }
                $after = $leg['after'];

                unset($leg['open'], $leg['after']);
                $zones[$zone][$index] = [
                    ...$leg,
                    'number' => $numbers[$leg['key']],
                    'state' => $state,
                    'unlock' => $state === 'locked' && $after !== null && isset($numbers[$after])
                        ? __('Selesaikan Langkah :number dulu, langkah ini langsung terbuka.', ['number' => $numbers[$after]])
                        : null,
                ];
            }
        }

        $total = max(1, count(array_filter([...$intro, ...$shared, ...$special], fn (array $leg): bool => ! in_array($leg['key'], self::INFO_LEGS, true))));

        return [
            'needs_story' => $needs_story,
            'story' => $story,
            'intro' => $zones['intro'],
            'shared' => $zones['shared'],
            'special' => $zones['special'],
            'done' => $done,
            'total' => $total,
            'percent' => (int) floor($sum / $total),
            'current' => $current,
        ];
    }

    /**
     * One leg of the Daftar path with its default texts from config('journey.path').
     *
     * @param  string  $key  Path key (pilih, syarat, berkas, esai, tes, wawancara, lainnya, export, kirim; cerita, nyambung and mimpi are legacy).
     * @param  int  $progress  0-100.
     * @param  string  $url  Where a tap leads.
     * @param  bool  $open  Whether the leg is unlocked.
     * @param  string|null  $after  The leg that unlocks this one.
     * @param  bool  $shared  Whether the progress is shared by every scholarship.
     * @return array{key: string, title: string, subtitle: string, why: string, inside: string, result: string, example: string, icon: string, progress: int, url: string, open: bool, after: string|null, shared: bool}
     */
    private function leg(string $key, int $progress, string $url, bool $open, ?string $after, bool $shared): array
    {
        /** @var array{title?: string, subtitle?: string, why?: string, inside?: string, result?: string, example?: string, icon?: string} $text */
        $text = (array) config("journey.path.{$key}", []);

        return [
            'key' => $key,
            'title' => (string) ($text['title'] ?? $key),
            'subtitle' => (string) ($text['subtitle'] ?? ''),
            'why' => (string) ($text['why'] ?? ''),
            'inside' => (string) ($text['inside'] ?? ''),
            'result' => (string) ($text['result'] ?? ''),
            'example' => (string) ($text['example'] ?? ''),
            'icon' => (string) ($text['icon'] ?? 'sparkles'),
            'progress' => max(0, $progress),
            'url' => $url,
            'open' => $open,
            'after' => $after,
            'shared' => $shared,
        ];
    }

    /**
     * Pick the one most important next step.
     *
     * @param  Collection<int, ScholarshipApplication>  $applications
     * @return array{title: string, note: string, url: string, label: string, icon: string}
     */
    private function nextAction(User $user, JourneySnapshot $snapshot, Collection $applications, ?ScholarshipApplication $primary): array
    {
        $min = (int) config('journey.min_experiences', 5);

        if (! $user->hasCompletedProfile()) {
            return ['title' => 'Isi profiling dulu', 'note' => 'Sembilan pertanyaan singkat untuk mencari beasiswa yang cocok.', 'url' => route('profiling'), 'label' => 'Mulai profiling', 'icon' => 'user'];
        }

        if ($applications->isEmpty()) {
            return ['title' => 'Pilih beasiswamu', 'note' => 'Pilih yang paling cocok dari rekomendasi.', 'url' => route('scholarships.index').'#rekomendasi', 'label' => 'Lihat rekomendasi', 'icon' => 'magnifying-glass'];
        }

        if ($snapshot->complete_count < $min) {
            $left = $min - $snapshot->complete_count;
            $unfinished = $snapshot->experiences->first(fn (JourneyExperience $experience): bool => ! $experience->isComplete());

            return [
                'title' => "Tambah {$left} pengalaman lagi",
                'note' => 'Situasi, tugas, dan aksi cukup untuk mulai. Sekitar 5 menit.',
                'url' => $unfinished instanceof JourneyExperience
                    ? route('journey.experience', ['experience' => $unfinished->id, 'part' => $unfinished->nextPart()])
                    : route('journey.experience.new'),
                'label' => 'Lanjutkan',
                'icon' => 'map',
            ];
        }

        if ($snapshot->champions->count() < (int) config('journey.jagoan_min', 3)) {
            return ['title' => 'Pilih 3-6 jagoanmu', 'note' => 'Pengalaman yang paling ingin kamu ceritakan.', 'url' => route('journey.index').'#jagoan', 'label' => 'Lanjutkan', 'icon' => 'trophy'];
        }

        foreach (['l2' => 'Lanjutkan SWOT & Ikigai', 'l3a' => 'Temukan arahmu', 'l3b' => 'Susun rencana kontribusi'] as $step_key => $title) {
            $done = match ($step_key) {
                'l2' => $snapshot->l2_done,
                'l3a' => $snapshot->l3a_done,
                default => $snapshot->l3b_done || ! $snapshot->needs_3b,
            };

            if ($done) {
                continue;
            }

            $step = $this->content->steps()[$step_key];

            foreach ($step['questions'] as $key => $question) {
                if (trim($snapshot->answer($key)) === '') {
                    return ['title' => $title, 'note' => (string) $question['title'], 'url' => route('journey.question', ['key' => $key]), 'label' => 'Lanjutkan', 'icon' => 'sparkles'];
                }
            }
        }

        if ($primary instanceof ScholarshipApplication) {
            $name = $primary->scholarship->scholarship_name;

            if (! in_array($primary->status, [ApplicationStatus::Submitted, ApplicationStatus::ResultReported], true)) {
                return ['title' => 'Siapkan berkas '.$name, 'note' => 'Profil Diri sudah lengkap. Saatnya jalur beasiswa.', 'url' => $this->daftarAnchor($primary, 'berkas'), 'label' => 'Lanjutkan', 'icon' => 'squares-2x2'];
            }

            if ($primary->status === ApplicationStatus::Submitted) {
                return ['title' => 'Lapor hasil '.$name, 'note' => 'Isi hasil tiap tahap seleksi begitu keluar.', 'url' => $this->daftarAnchor($primary, 'hasil'), 'label' => 'Lapor hasil', 'icon' => 'paper-airplane'];
            }
        }

        return ['title' => 'Siapkan jalur berikutnya', 'note' => 'Bahan yang sama dipakai lagi untuk beasiswa lain.', 'url' => route('scholarships.index').'#rekomendasi', 'label' => 'Lanjutkan', 'icon' => 'squares-2x2'];
    }

    /**
     * Refuse experiences that belong to another mentee.
     *
     * @throws ValidationException
     */
    private function assertOwner(User $user, JourneyExperience $experience): void
    {
        if ($experience->user_id !== $user->id) {
            throw ValidationException::withMessages(['answer' => 'Pengalaman tidak ditemukan.']);
        }
    }

    /**
     * Load an AI draft only when it belongs to the mentee.
     */
    private function ownedDraft(User $user, ?int $draft_id): ?JourneyAiDraft
    {
        if ($draft_id === null) {
            return null;
        }

        return JourneyAiDraft::query()->where('user_id', $user->id)->find($draft_id);
    }

    /**
     * The dropdown of one step of a Jalur on Daftar (2 halaman, 2026-12-08): ?jalur= shows that scholarship.
     *
     * @param  ScholarshipApplication  $application  The Jalur.
     * @param  string  $key  Path key of the step.
     */
    private function daftarAnchor(ScholarshipApplication $application, string $key): string
    {
        return route('dashboard', ['jalur' => $application->id]).'#langkah-'.$key;
    }
}
