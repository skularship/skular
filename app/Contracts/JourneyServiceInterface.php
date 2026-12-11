<?php

namespace App\Contracts;

use App\Data\JourneySnapshot;
use App\Models\JourneyAnswer;
use App\Models\JourneyExperience;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Kenali Diri: experiences (STAR+L), Jagoan, Langkah 2/3 answers, unlock rules and the next step.
 */
interface JourneyServiceInterface
{
    /**
     * Build the mentee's journey state for one request.
     *
     * @param  User  $user  The mentee.
     * @param  Collection<int, ScholarshipApplication>|null  $applications  The mentee's Jalur with scholarship, when the caller already loaded them.
     * @return JourneySnapshot Counts, flags, answers, lane and next action.
     */
    public function snapshot(User $user, ?Collection $applications = null): JourneySnapshot;

    /**
     * Build the Daftar path for one scholarship (or none yet): its requirements, berkas and own selection stages; the
     * story material (Kenali Diri) is a helper inside the essay and interview steps.
     *
     * @param  JourneySnapshot  $snapshot  The mentee's state.
     * @param  ScholarshipApplication|null  $application  The scholarship the path is for, or null.
     * @return array{needs_story: bool, story: array{percent: int, done: bool, url: string, parts: list<array{key: string, label: string, hint: string, done: bool, url: string, icon: string}>}, intro: array<int, array<string, mixed>>, shared: array<int, array<string, mixed>>, special: array<int, array<string, mixed>>, done: int, total: int, percent: int, current: string|null}
     */
    public function path(JourneySnapshot $snapshot, ?ScholarshipApplication $application): array;

    /**
     * Build the Daftar path of every chosen scholarship with a fixed number of queries.
     *
     * @param  User  $user  The mentee.
     * @param  JourneySnapshot  $snapshot  The mentee's state.
     * @param  Collection<int, ScholarshipApplication>  $applications  The mentee's applications with scholarship.
     * @return array<int, array{needs_story: bool, story: array{percent: int, done: bool, url: string, parts: list<array{key: string, label: string, hint: string, done: bool, url: string, icon: string}>}, intro: array<int, array<string, mixed>>, shared: array<int, array<string, mixed>>, special: array<int, array<string, mixed>>, done: int, total: int, percent: int, current: string|null}> Application id => path.
     */
    public function paths(User $user, JourneySnapshot $snapshot, Collection $applications): array;

    /**
     * Start a new, empty experience.
     *
     * @param  User  $user  The mentee.
     * @return JourneyExperience The new row.
     */
    public function createExperience(User $user): JourneyExperience;

    /**
     * Load one of the mentee's experiences.
     *
     * @param  User  $user  The mentee.
     * @param  int  $id  Experience id.
     * @return JourneyExperience The row.
     *
     * @throws ModelNotFoundException When it is not the mentee's.
     */
    public function experience(User $user, int $id): JourneyExperience;

    /**
     * Save the category of an experience.
     *
     * @param  User  $user  The mentee.
     * @param  JourneyExperience  $experience  The experience.
     * @param  string  $category  A key from config('journey.categories').
     *
     * @throws ValidationException When the category is unknown.
     */
    public function saveCategory(User $user, JourneyExperience $experience, string $category): void;

    /**
     * Save name, role, level, year and status of an experience.
     *
     * @param  User  $user  The mentee.
     * @param  JourneyExperience  $experience  The experience.
     * @param  array{name?: string, role?: string, level?: string, year?: string, status?: string}  $info  Input.
     *
     * @throws ValidationException When required fields are missing.
     */
    public function saveInfo(User $user, JourneyExperience $experience, array $info): void;

    /**
     * Save one STAR+L part written by the mentee.
     *
     * @param  User  $user  The mentee.
     * @param  JourneyExperience  $experience  The experience.
     * @param  string  $part  situasi | tugas | aksi | hasil | pelajaran.
     * @param  string  $text  The mentee's text.
     * @param  int|null  $draft_id  AI tidy suggestion the mentee started from.
     *
     * @throws ValidationException When a required part is empty.
     */
    public function savePart(User $user, JourneyExperience $experience, string $part, string $text, ?int $draft_id): void;

    /**
     * Remove an experience from the mentee's list (soft delete: the row is kept). A Jagoan loses its place and the
     * remaining Jagoan keep their order.
     *
     * @param  User  $user  The mentee.
     * @param  int  $id  Experience id.
     *
     * @throws ModelNotFoundException When it is not the mentee's.
     */
    public function deleteExperience(User $user, int $id): void;

    /**
     * Set the Jagoan (3-6 complete experiences, in order).
     *
     * @param  User  $user  The mentee.
     * @param  array<int, int>  $experience_ids  Chosen ids.
     *
     * @throws ValidationException When fewer than 3, more than 6 or incomplete.
     */
    public function setChampions(User $user, array $experience_ids): void;

    /**
     * Suggest Jagoan (revisi 2026-12-06): complete experiences ranked by prestige, completeness and how well they
     * connect with the other stories. Rule-based, no AI call.
     *
     * @param  User  $user  The mentee.
     * @return array<int, int> Up to four experience ids.
     */
    public function suggestedChampions(User $user): array;

    /**
     * Why an experience stands out: "Paling bergengsi", "Ceritanya paling lengkap", "Paling nyambung".
     *
     * @param  User  $user  The mentee.
     * @return array<int, array<int, string>> Experience id => labels.
     */
    public function championReasons(User $user): array;

    /**
     * Check what is missing before AI may help with a question.
     *
     * @param  JourneySnapshot  $snapshot  The mentee's state.
     * @param  string  $key  Question key.
     * @return array{ok: bool, missing: array<int, string>, links: array<int, array{label: string, url: string}>}
     */
    public function prerequisites(JourneySnapshot $snapshot, string $key): array;

    /**
     * Save the mentee's answer to a Langkah 2/3 question.
     *
     * @param  User  $user  The mentee.
     * @param  string  $key  Question key.
     * @param  string  $body  The mentee's text.
     * @param  int|null  $draft_id  AI text the mentee started from.
     * @return JourneyAnswer The saved answer with its originality.
     *
     * @throws ValidationException When the step is locked or the answer is empty.
     */
    public function saveAnswer(User $user, string $key, string $body, ?int $draft_id): JourneyAnswer;
}
