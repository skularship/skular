<?php

namespace App\Contracts;

use App\Models\EssayBlock;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * The per-scholarship steps of a Jalur: berkas, esai per blok, tes, submit and stage results.
 */
interface ScholarshipTrackServiceInterface
{
    /**
     * Get the selection stages shown on the ticket.
     *
     * @param  ScholarshipApplication  $application  The Jalur.
     * @return array<int, string> Stage names in order.
     */
    public function stages(ScholarshipApplication $application): array;

    /**
     * Get the berkas checklist grouped as otomatis, unggah and khusus with a status per item.
     *
     * @param  ScholarshipApplication  $application  The Jalur (with checklistItems).
     * @param  bool  $profile_complete  Whether Profil Diri is complete.
     * @return array<int, array{id: string, label: string, type: string, source: string, status: string, step: string|null, item_id: int|null}>
     */
    public function berkas(ScholarshipApplication $application, bool $profile_complete): array;

    /**
     * Get the percent of berkas that is ready.
     *
     * @param  ScholarshipApplication  $application  The Jalur.
     * @param  bool  $profile_complete  Whether Profil Diri is complete.
     * @return int 0-100.
     */
    public function progress(ScholarshipApplication $application, bool $profile_complete): int;

    /**
     * Get the berkas progress of many Jalur of one mentee with a fixed number of queries.
     *
     * @param  User  $user  The mentee who owns every Jalur.
     * @param  Collection<int, ScholarshipApplication>  $applications  The mentee's Jalur.
     * @param  bool  $profile_complete  Whether Profil Diri is complete.
     * @return array<int, int> Application id => 0-100.
     */
    public function progressFor(User $user, Collection $applications, bool $profile_complete): array;

    /**
     * Get what the Daftar path needs per Jalur (berkas ready, finished essay blocks) with a fixed number of queries.
     *
     * @param  User  $user  The mentee who owns every Jalur.
     * @param  Collection<int, ScholarshipApplication>  $applications  The mentee's Jalur with scholarship.
     * @param  bool  $profile_complete  Whether Profil Diri is complete.
     * @return array<int, array{berkas_percent: int, essay_done: int}> Application id => summary.
     */
    public function pathSummaries(User $user, Collection $applications, bool $profile_complete): array;

    /**
     * Get the saved essay blocks keyed by block key.
     *
     * @param  ScholarshipApplication  $application  The Jalur.
     * @return array<string, EssayBlock>
     */
    public function essayBlocks(ScholarshipApplication $application): array;

    /**
     * Save one essay block written by the mentee.
     *
     * @param  User  $user  The mentee (must own the application).
     * @param  ScholarshipApplication  $application  The Jalur.
     * @param  string  $block_key  hook | perkenalan | masalah | bukti | kontribusi | penutup.
     * @param  string  $body  The mentee's text.
     * @param  bool  $done  Mark the block as finished.
     * @param  int|null  $draft_id  AI tidy suggestion the mentee started from.
     * @return EssayBlock The saved block.
     */
    public function saveEssayBlock(User $user, ScholarshipApplication $application, string $block_key, string $body, bool $done, ?int $draft_id): EssayBlock;

    /**
     * Save the mentee's language test score for this Jalur.
     *
     * @param  User  $user  The mentee.
     * @param  ScholarshipApplication  $application  The Jalur.
     * @param  string  $score  Score as typed (e.g. "523", "6.5").
     */
    public function saveTestScore(User $user, ScholarshipApplication $application, string $score): void;

    /**
     * Get the reported result per stage.
     *
     * @param  ScholarshipApplication  $application  The Jalur.
     * @return array<string, string> Stage => lolos | tidak.
     */
    public function stageResults(ScholarshipApplication $application): array;

    /**
     * Report the result of one selection stage ("Lapor hasil").
     *
     * @param  User  $user  The mentee.
     * @param  ScholarshipApplication  $application  The Jalur (must be submitted).
     * @param  string  $stage  One of stages().
     * @param  string  $outcome  lolos | tidak.
     */
    public function reportStage(User $user, ScholarshipApplication $application, string $stage, string $outcome): void;

    /**
     * Switch the essay editor between the six blocks and the free canvas (the other mode's text is kept).
     *
     * @param  User  $user  The mentee.
     * @param  ScholarshipApplication  $application  The Jalur.
     * @param  string  $mode  blocks | canvas.
     */
    public function setEssayMode(User $user, ScholarshipApplication $application, string $mode): void;

    /**
     * Save the whole essay written on the free canvas.
     *
     * @param  User  $user  The mentee.
     * @param  ScholarshipApplication  $application  The Jalur.
     * @param  string  $body  The mentee's text.
     * @param  bool  $done  Mark the essay as finished.
     * @param  int|null  $draft_id  The AI draft the mentee started from, if any.
     *
     * @throws ValidationException When a finished essay is empty.
     */
    public function saveEssayCanvas(User $user, ScholarshipApplication $application, string $body, bool $done, ?int $draft_id): void;

    /**
     * Put the berkas the AI found on the scholarship page into the mentee's checklist (once per label), tick the
     * ones the mentee has and mark the checklist as saved (2 halaman, 2026-12-08: done right in Daftar). Never unticks.
     *
     * @param  ScholarshipApplication  $application  The mentee's own Jalur.
     * @param  array<int, string>  $have_keys  Keys of scholarships.research_documents the mentee already has.
     */
    public function adoptResearchDocuments(ScholarshipApplication $application, array $have_keys): void;

    /**
     * Tick or untick one checklist item of this Jalur (free for every plan, AGENTS rule 17).
     *
     * @param  ScholarshipApplication  $application  The mentee's own Jalur.
     * @param  int  $item_id  Checklist item id of this Jalur.
     * @return bool Whether the item is ticked now.
     */
    public function toggleChecklistItem(ScholarshipApplication $application, int $item_id): bool;

    /**
     * Tick one checklist item with where the mentee keeps it (keputusan Farhan 2026-12-08): "sendiri" (on their own
     * device) or "skular" (a Setoran Berkas document of theirs, attached so the next scholarship can reuse it).
     *
     * @param  ScholarshipApplication  $application  The mentee's own Jalur.
     * @param  int  $item_id  Checklist item id of this Jalur.
     * @param  string  $kept_in  sendiri | skular.
     * @param  int|null  $document_id  One of the mentee's own Setoran Berkas documents (required for skular).
     *
     * @throws ModelNotFoundException When the item or the document is not the mentee's.
     * @throws InvalidArgumentException When the place is unknown or skular comes without a document.
     */
    public function keepChecklistItem(ScholarshipApplication $application, int $item_id, string $kept_in, ?int $document_id = null): void;
}
