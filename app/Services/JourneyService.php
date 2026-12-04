<?php

namespace App\Services;

use App\Contracts\JourneyContentServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Contracts\OriginalityCheckerInterface;
use App\Contracts\ScholarshipTrackServiceInterface;
use App\Contracts\XpServiceInterface;
use App\Data\JourneySnapshot;
use App\Enums\ApplicationStatus;
use App\Enums\EducationLevel;
use App\Models\EssayBlock;
use App\Models\JourneyAiDraft;
use App\Models\JourneyAnswer;
use App\Models\JourneyExperience;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Kenali Diri, the ESTAFET learning flow: Langkah 1 (Jejak Pengalaman with
 * STAR+L and Jagoan), Langkah 2 (Peta diri), 3A (Arah) and 3B (Rencana
 * kontribusi), Langkah 4 (esai of the main scholarship, via Jalur) and
 * Langkah 5 (Wawancara), with gradual unlocking and one next step.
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
    private const INFO_FIELDS = ['name' => 160, 'role' => 120, 'level' => 40, 'year' => 8, 'status' => 40];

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

        $legs = $this->legs($step_progress, $complete->count(), $champions->count(), $answers, $primary, [
            'l1' => $l1_done,
            'l2' => $l2_done,
            'l3' => $l3a_done && ($l3b_done || ! $needs_3b),
            'l3a' => $l3a_done,
            'needs_3b' => $needs_3b,
        ]);
        $current_leg = count($legs) - 1;

        foreach ($legs as $index => $leg) {
            if ($leg['state'] === 'current') {
                $current_leg = $index;
                break;
            }
        }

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
                'l5' => $l3a_done,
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
            legs: $legs,
            current_leg: $current_leg,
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
     * @param  array{name?: string, role?: string, level?: string, year?: string, status?: string}  $info  Input.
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

        if (! in_array($clean['level'], (array) config('journey.levels', []), true)) {
            $errors['info.level'] = 'Pilih tingkat kegiatannya.';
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
    }

    /**
     * Suggest Jagoan: complete experiences with the most STAR+L parts filled.
     *
     * @param  User  $user  The mentee.
     * @return array<int, int> Up to four ids.
     */
    public function suggestedChampions(User $user): array
    {
        return JourneyExperience::query()
            ->where('user_id', $user->id)
            ->get()
            ->filter(fn (JourneyExperience $experience): bool => $experience->isComplete())
            ->sortByDesc(fn (JourneyExperience $experience): int => $experience->completeness() * 1000 - $experience->id)
            ->take(4)
            ->pluck('id')
            ->values()
            ->all();
    }

    /**
     * Check what is missing before AI may help with a question.
     *
     * @param  JourneySnapshot  $snapshot  The mentee's state.
     * @param  string  $key  Question key.
     * @return array{ok: bool, missing: array<int, string>}
     */
    public function prerequisites(JourneySnapshot $snapshot, string $key): array
    {
        $question = $this->content->question($key);
        /** @var array<string, mixed> $rule */
        $rule = $question['prereq'] ?? [];
        $missing = [];

        foreach (['aksi' => 'aksi', 'situasi' => 'situasi'] as $part => $label) {
            if (isset($rule[$part])) {
                $needed = (int) $rule[$part];
                $count = $snapshot->experiences->filter(fn (JourneyExperience $experience): bool => $experience->part($part) !== '')->count();

                if ($count < $needed) {
                    $missing[] = "{$label} di {$needed} pengalaman (baru {$count})";
                }
            }
        }

        if (isset($rule['jagoan']) && $snapshot->champions->count() < (int) $rule['jagoan']) {
            $missing[] = 'pilih minimal '.(int) $rule['jagoan'].' jagoan';
        }

        /** @var array<int, string> $needed_answers */
        $needed_answers = $rule['answers'] ?? [];

        foreach ($needed_answers as $needed_key) {
            if (trim($snapshot->answer($needed_key)) === '') {
                $missing[] = (string) ($this->content->question($needed_key)['title'] ?? $needed_key);
            }
        }

        return ['ok' => $missing === [], 'missing' => $missing];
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

        if (! $was_done['l3a'] && $after->l3a_done) {
            $this->xp->award($user, 'step:l3a', (int) config('journey.xp.step_3a', 50));
        }

        if (! $was_done['l3b'] && $after->l3b_done) {
            $this->xp->award($user, 'step:l3b', (int) config('journey.xp.step_3b', 80));
        }

        if (! $was_profile_complete && $after->profile_complete) {
            $this->xp->award($user, 'profile:complete', (int) config('journey.xp.profile_complete', 100));
        }

        return $answer;
    }

    /**
     * The five Langkah of the Daftar path (revisi Aqilah 2026-12-04): Jejak pengalaman & jagoan, SWOT & Ikigai,
     * Merancang kontribusi, Menyusun esai (Jalur of the main scholarship) and Wawancara.
     *
     * A leg is "done" at 100%, "current" when it is the first open leg that is not done, "open" when it is
     * unlocked but not the focus, and "locked" until the Langkah before it is done.
     *
     * @param  array<string, array{done: int, total: int}>  $step_progress  Answers per Kenali diri step.
     * @param  int  $complete  Complete experiences.
     * @param  int  $champions  Chosen Jagoan.
     * @param  array<string, string>  $answers  Saved answers by question key.
     * @param  ScholarshipApplication|null  $primary  The main scholarship, if any.
     * @param  array{l1: bool, l2: bool, l3: bool, l3a: bool, needs_3b: bool}  $done  Which steps are finished.
     * @return array<int, array{key: string, number: int, title: string, subtitle: string, progress: int, url: string, icon: string, state: string}>
     */
    private function legs(array $step_progress, int $complete, int $champions, array $answers, ?ScholarshipApplication $primary, array $done): array
    {
        $min = max(1, (int) config('journey.min_experiences', 5));
        $jagoan_min = max(1, (int) config('journey.jagoan_min', 3));
        $steps = $this->content->steps();

        $percent = function (array $step_keys) use ($step_progress): int {
            $answered = 0;
            $total = 0;

            foreach ($step_keys as $step_key) {
                $answered += $step_progress[$step_key]['done'] ?? 0;
                $total += $step_progress[$step_key]['total'] ?? 0;
            }

            return $total > 0 ? (int) floor($answered / $total * 100) : 0;
        };

        // First unanswered question of the given steps, so a tap on the leg resumes where the mentee stopped.
        $resume = function (array $step_keys, string $fallback) use ($steps, $answers): string {
            foreach ($step_keys as $step_key) {
                foreach (array_keys($steps[$step_key]['questions'] ?? []) as $key) {
                    if (trim($answers[$key] ?? '') === '') {
                        return route('journey.question', ['key' => $key]);
                    }
                }
            }

            return $fallback;
        };

        $l1_progress = (int) floor((min($complete, $min) / $min * 0.7 + min($champions, $jagoan_min) / $jagoan_min * 0.3) * 100);

        $kontribusi_steps = $done['needs_3b'] ? ['l3a', 'l3b'] : ['l3a'];

        $essay_progress = 0;

        if ($primary instanceof ScholarshipApplication) {
            $blocks = $this->tracks->essayBlocks($primary);
            $total = count((array) config('journey.essay.blocks', []));
            $finished = count(array_filter($blocks, fn (EssayBlock $block): bool => $block->is_done));
            $essay_progress = $total > 0 ? (int) floor(min($finished, $total) / $total * 100) : 0;
        }

        $legs = [
            [
                'key' => 'jejak',
                'title' => 'Jejak pengalaman & capaian terkuatmu',
                'subtitle' => 'Tulis 5 pengalaman, lalu pilih jagoanmu',
                'progress' => $done['l1'] ? 100 : min(99, $l1_progress),
                'url' => $complete >= $min ? route('journey.jagoan') : route('journey.index'),
                'icon' => 'map',
                'open' => true,
            ],
            [
                'key' => 'peta',
                'title' => 'SWOT dirimu & Ikigai-mu',
                'subtitle' => 'Kenali kekuatan dan arahmu',
                'progress' => $done['l2'] ? 100 : min(99, $percent(['l2'])),
                'url' => $resume(['l2'], route('journey.map')),
                'icon' => 'light-bulb',
                'open' => $done['l1'],
            ],
            [
                'key' => 'kontribusi',
                'title' => 'Merancang kontribusi',
                'subtitle' => 'Arah dan rencana nyatamu',
                'progress' => $done['l3'] ? 100 : min(99, $percent($kontribusi_steps)),
                'url' => $resume($kontribusi_steps, route('profile.self')),
                'icon' => 'flag',
                'open' => $done['l2'],
            ],
            [
                'key' => 'esai',
                'title' => 'Menyusun esai',
                'subtitle' => 'Ikuti panduan struktur, blok demi blok',
                'progress' => $essay_progress,
                'url' => $primary instanceof ScholarshipApplication ? route('jalur.esai', $primary) : route('profiling.recommendation'),
                'icon' => 'pencil',
                'open' => $done['l3a'],
            ],
            [
                'key' => 'wawancara',
                'title' => 'Latihan wawancara',
                'subtitle' => 'Jawab pertanyaan yang paling sering keluar',
                'progress' => min(100, $percent(['l5'])),
                'url' => $resume(['l5'], route('profile.self')),
                'icon' => 'chat-bubble-left-right',
                'open' => $done['l3a'],
            ],
        ];

        $has_current = false;
        $result = [];

        foreach ($legs as $index => $leg) {
            $state = match (true) {
                $leg['progress'] >= 100 => 'done',
                ! $leg['open'] => 'locked',
                ! $has_current => 'current',
                default => 'open',
            };

            $has_current = $has_current || $state === 'current';

            unset($leg['open']);
            $result[] = [...$leg, 'number' => $index + 1, 'state' => $state];
        }

        return $result;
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
            return ['title' => 'Isi profiling dulu', 'note' => 'Delapan pertanyaan singkat untuk mencari beasiswa yang cocok.', 'url' => route('profiling'), 'label' => 'Mulai profiling', 'icon' => 'user'];
        }

        if ($applications->isEmpty()) {
            return ['title' => 'Pilih beasiswamu', 'note' => 'Pilih sampai 5 jalur dari rekomendasi.', 'url' => route('profiling.recommendation'), 'label' => 'Lihat rekomendasi', 'icon' => 'magnifying-glass'];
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
            return ['title' => 'Pilih 3-6 jagoanmu', 'note' => 'Pengalaman yang paling ingin kamu ceritakan.', 'url' => route('journey.jagoan'), 'label' => 'Lanjutkan', 'icon' => 'trophy'];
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
                return ['title' => 'Siapkan berkas '.$name, 'note' => 'Profil Diri sudah lengkap. Saatnya jalur beasiswa.', 'url' => route('jalur.show', $primary), 'label' => 'Lanjutkan', 'icon' => 'squares-2x2'];
            }

            if ($primary->status === ApplicationStatus::Submitted) {
                return ['title' => 'Lapor hasil '.$name, 'note' => 'Isi hasil tiap tahap seleksi begitu keluar.', 'url' => route('jalur.show', $primary), 'label' => 'Lapor hasil', 'icon' => 'paper-airplane'];
            }
        }

        return ['title' => 'Siapkan jalur berikutnya', 'note' => 'Bahan yang sama dipakai lagi untuk beasiswa lain.', 'url' => route('profiling.recommendation'), 'label' => 'Lanjutkan', 'icon' => 'squares-2x2'];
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
}
