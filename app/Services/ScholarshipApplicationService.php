<?php

namespace App\Services;

use App\Contracts\EntitlementServiceInterface;
use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Enums\ApplicationResult;
use App\Enums\ApplicationStatus;
use App\Models\ApplicationStageResult;
use App\Models\EssayBlock;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Manages a mentee's scholarship selections. Enforces the plan cap (maxSelections(): Gratis 2, Pro 7, never more
 * than MAX_SELECTIONS) with lockForUpdate inside select() so parallel requests cannot exceed it.
 */
class ScholarshipApplicationService implements ScholarshipApplicationServiceInterface
{
    /**
     * Absolute ceiling of scholarships a single mentee may prepare (the Max plan); the real cap comes from the
     * plan, see maxSelections().
     */
    public const MAX_SELECTIONS = 12;

    /**
     * Private disk folder holding submission screenshots.
     */
    private const PROOF_FOLDER = 'submissions';

    /**
     * Store the mentee's scholarship selection and return how many were added.
     *
     * The five scholarship cap is enforced here, inside a transaction with a
     * pessimistic lock, so two near-simultaneous requests can never push a
     * mentee past the limit or create duplicate applications.
     *
     * @param  array<int, int>  $scholarship_ids
     */
    public function select(User $user, array $scholarship_ids, ?int $primary_id = null): int
    {
        $ids = $this->normaliseIds($scholarship_ids);

        if ($ids === []) {
            // The mentee only reordered their existing selection.
            $this->applyPrimary($user, $primary_id);

            return 0;
        }

        // Only active, non-duplicate scholarships may be chosen. Keputusan Farhan 2026-12-09 ("masuk belum dibuka"):
        // one whose window already closed is still chosen, to be prepared for its next cycle.
        $scholarships = Scholarship::query()
            ->whereIn('id', $ids)
            ->selectable()
            ->orderBy('closing_date')
            ->get();

        if ($scholarships->isEmpty()) {
            return 0;
        }

        $added = DB::transaction(function () use ($user, $scholarships): int {
            // Locking the existing application rows alone does not serialise a
            // mentee with no applications yet (there is nothing to lock), so
            // the user row is locked first: concurrent selections of the same
            // mentee queue up here and always see each other's inserts.
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            /** @var Collection<int, int> $existing */
            $existing = $user->scholarshipApplications()
                ->lockForUpdate()
                ->pluck('scholarship_id');

            $slots = $this->maxSelections($user) - $existing->count();
            $added = 0;

            foreach ($scholarships as $scholarship) {
                if ($slots <= 0) {
                    break;
                }

                if ($existing->contains($scholarship->id)) {
                    continue;
                }

                ScholarshipApplication::query()->create([
                    'user_id' => $user->id,
                    'scholarship_id' => $scholarship->id,
                    'status' => ApplicationStatus::Selected,
                    'is_primary' => false,
                    'selected_at' => now(),
                ]);

                $slots--;
                $added++;
            }

            return $added;
        });

        $this->applyPrimary($user, $primary_id);

        return $added;
    }

    /**
     * Take a scholarship out of the mentee's selection ("uncheck" on the Beasiswa page).
     *
     * Mentee data is an asset: only a selection without any preparation yet is removed (status Dipilih or
     * Persiapan, no essay block, no test score, no checked or uploaded document, no reported stage). Untouched
     * template checklist rows go with it. When the removed one was the primary scholarship, the next one by
     * deadline becomes primary.
     *
     * @param  User  $user  The mentee.
     * @param  int  $scholarship_id  The scholarship to remove.
     *
     * @throws ValidationException When the selection already holds preparation.
     */
    public function deselect(User $user, int $scholarship_id): void
    {
        DB::transaction(function () use ($user, $scholarship_id): void {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $application = $user->scholarshipApplications()->where('scholarship_id', $scholarship_id)->lockForUpdate()->first();

            if (! $application instanceof ScholarshipApplication) {
                return;
            }

            if ($this->hasPreparation($application)) {
                throw ValidationException::withMessages([
                    'scholarship' => __('Persiapanmu di beasiswa ini sudah jalan, jadi nggak bisa dilepas biar datamu aman.'),
                ]);
            }

            $was_primary = $application->is_primary;
            $application->delete();

            if ($was_primary) {
                $next = $this->defaultPrimary($user);

                if ($next instanceof ScholarshipApplication) {
                    $next->forceFill(['is_primary' => true])->save();
                }
            }
        });
    }

    /**
     * Whether the mentee already prepared anything for this scholarship.
     */
    private function hasPreparation(ScholarshipApplication $application): bool
    {
        return ! in_array($application->status, [ApplicationStatus::Selected, ApplicationStatus::InProgress], true)
            || filled($application->test_score)
            || $application->submission_proof !== null
            || $application->checklistItems()->where(fn ($query) => $query->where('is_done', true)->orWhereNotNull('vault_document_id'))->exists()
            || EssayBlock::query()->where('scholarship_application_id', $application->id)->exists()
            || ApplicationStageResult::query()->where('scholarship_application_id', $application->id)->exists();
    }

    /**
     * Get the given scholarship ids that are no longer open for application.
     *
     * @param  array<int, int>  $scholarship_ids
     * @return array<int, int>
     */
    public function unavailableIds(array $scholarship_ids): array
    {
        $ids = $this->normaliseIds($scholarship_ids);

        if ($ids === []) {
            return [];
        }

        /** @var array<int, int> $available */
        $available = Scholarship::query()
            ->whereIn('id', $ids)
            ->selectable()
            ->pluck('id')
            ->all();

        return array_values(array_diff($ids, $available));
    }

    /**
     * Count how many scholarships the mentee has already selected.
     */
    public function selectedCount(User $user): int
    {
        return $user->scholarshipApplications()->count();
    }

    /**
     * Count how many more scholarships the mentee may still add.
     */
    public function remainingSlots(User $user): int
    {
        return max(0, $this->maxSelections($user) - $this->selectedCount($user));
    }

    /**
     * How many scholarships this mentee may keep (plan rule, capped at MAX_SELECTIONS).
     */
    public function maxSelections(User $user): int
    {
        return min(self::MAX_SELECTIONS, app(EntitlementServiceInterface::class)->scholarshipLimit($user));
    }

    /**
     * Determine whether the mentee reached the scholarship cap of their plan.
     */
    public function hasReachedLimit(User $user): bool
    {
        return $this->remainingSlots($user) === 0;
    }

    /**
     * Get every application ordered by the closest registration deadline.
     *
     * Applications without a deadline are pushed to the end and ties fall back
     * to the application id, so the ordering is always deterministic.
     *
     * @return Collection<int, ScholarshipApplication>
     */
    public function orderedApplications(User $user): Collection
    {
        return ScholarshipApplication::query()
            ->select('scholarship_applications.*')
            ->with('scholarship')
            ->where('scholarship_applications.user_id', $user->id)
            ->join('scholarships', 'scholarships.id', '=', 'scholarship_applications.scholarship_id')
            ->orderByRaw('scholarships.closing_date is null')
            ->orderBy('scholarships.closing_date')
            ->orderBy('scholarship_applications.id')
            ->get();
    }

    /**
     * Get the scholarship the mentee is currently preparing.
     *
     * The mentee's explicit primary choice wins while its cycle is still open
     * and its learning path has not been finished yet. Otherwise the nearest
     * deadline application still awaiting a result becomes the active one.
     */
    public function activeApplication(User $user): ?ScholarshipApplication
    {
        return $this->activeApplicationFrom($this->orderedApplications($user));
    }

    /**
     * Resolve the active application from an already loaded ordered collection.
     *
     * The dashboard loads the queue once and uses this method, so the active
     * scholarship never costs a second identical query.
     *
     * @param  Collection<int, ScholarshipApplication>  $applications
     */
    public function activeApplicationFrom(Collection $applications): ?ScholarshipApplication
    {
        $primary = $applications->firstWhere('is_primary', true);

        if ($primary instanceof ScholarshipApplication
            && $primary->status !== ApplicationStatus::ResultReported
            && ! $primary->hasCompletedLearning()) {
            return $primary;
        }

        return $applications->first(
            fn (ScholarshipApplication $application): bool => $application->status !== ApplicationStatus::ResultReported
                && ! $application->hasCompletedLearning(),
        );
    }

    /**
     * Get the scholarship queued right after the active one.
     */
    public function nextApplication(User $user): ?ScholarshipApplication
    {
        $applications = $this->orderedApplications($user);

        return $this->nextApplicationFrom($applications, $this->activeApplicationFrom($applications));
    }

    /**
     * Resolve the next application from an already loaded ordered collection.
     *
     * @param  Collection<int, ScholarshipApplication>  $applications
     */
    public function nextApplicationFrom(
        Collection $applications,
        ?ScholarshipApplication $active = null,
    ): ?ScholarshipApplication {
        $active_id = $active?->id;

        return $applications->first(
            fn (ScholarshipApplication $application): bool => $application->id !== $active_id
                && $application->status !== ApplicationStatus::ResultReported
                && ! $application->hasCompletedLearning(),
        );
    }

    /**
     * Promote an application to be the mentee's primary scholarship.
     */
    public function setPrimary(User $user, ScholarshipApplication $application): void
    {
        $this->authorizeOwnership($user, $application);

        DB::transaction(function () use ($user, $application): void {
            // Clear the others only: clearing every row and then saving a model that was already primary in memory
            // would write nothing and leave the mentee without a primary scholarship.
            $user->scholarshipApplications()->whereKeyNot($application->id)->update(['is_primary' => false]);
            $application->forceFill(['is_primary' => true])->save();
        });
    }

    /**
     * Finish the "Cek Kecocokan" step (Langkah v2): the mentee saw the requirements and their match. The first call
     * counts, later calls change nothing.
     *
     * @param  User  $user  The mentee; must own the application.
     * @param  ScholarshipApplication  $application  The picked scholarship.
     * @return bool True when this call finished the step.
     *
     * @throws AuthorizationException When the application belongs to another mentee.
     */
    public function markRequirementsChecked(User $user, ScholarshipApplication $application): bool
    {
        $this->authorizeOwnership($user, $application);

        if ($application->requirements_read_at !== null) {
            return false;
        }

        $application->forceFill(['requirements_read_at' => CarbonImmutable::now()])->save();

        return true;
    }

    /**
     * Record the mentee's confirmation that they submitted the application externally.
     */
    public function confirmSubmission(
        User $user,
        ScholarshipApplication $application,
        ?UploadedFile $proof,
        ?string $note,
    ): ScholarshipApplication {
        $this->authorizeOwnership($user, $application);

        // Once a result is reported the cycle is closed. Re-confirming would
        // move the status back to "submitted" while the old result stays on the
        // record, leaving the history and the twibbon eligibility inconsistent.
        if ($application->status === ApplicationStatus::ResultReported) {
            throw ValidationException::withMessages([
                'proof' => 'Hasil beasiswa ini sudah dilaporkan, jadi konfirmasi pendaftarannya tidak bisa diubah lagi.',
            ]);
        }

        $path = null;

        if ($proof !== null) {
            $stored = $proof->store(self::PROOF_FOLDER.'/'.$user->id, 'local');

            if (is_string($stored)) {
                $path = $stored;
            }
        }

        if ($path !== null && $application->hasSubmissionProof()) {
            Storage::disk('local')->delete((string) $application->submission_proof);
        }

        $application->fill([
            'status' => ApplicationStatus::Submitted,
            'submitted_at' => now(),
            'submission_confirmed_at' => now(),
            'submission_note' => $note,
        ]);

        if ($path !== null) {
            $application->submission_proof = $path;
        }

        $application->save();

        return $application;
    }

    /**
     * Record the mentee's reported scholarship result and advance the queue.
     *
     * Reporting the same result twice is idempotent: the transition only runs
     * when the application has not already captured that result, so the next
     * scholarship is never skipped by a duplicated submit.
     */
    public function reportResult(
        User $user,
        ScholarshipApplication $application,
        ApplicationResult $result,
    ): ScholarshipApplication {
        $this->authorizeOwnership($user, $application);

        // The mentee must confirm the external submission before a result can be
        // reported, so an accepted result can never be claimed from a selection
        // that was never submitted.
        if (! in_array($application->status, [ApplicationStatus::Submitted, ApplicationStatus::ResultReported], true)) {
            throw ValidationException::withMessages([
                'result' => 'Konfirmasi dulu bahwa kamu sudah mendaftar di website beasiswa sebelum melaporkan hasilnya.',
            ]);
        }

        $already_reported = $application->status === ApplicationStatus::ResultReported
            && $application->result === $result;

        if ($already_reported) {
            return $application;
        }

        $application->fill([
            'status' => ApplicationStatus::ResultReported,
            'result' => $result,
            'result_reported_at' => now(),
        ])->save();

        $this->advancePrimary($user);

        return $application;
    }

    /**
     * Move the primary flag to the next scholarship once the active cycle ends.
     */
    private function advancePrimary(User $user): void
    {
        $ordered = $this->orderedApplications($user);

        $primary = $ordered->firstWhere('is_primary', true);

        // Keep the finished application as the primary when nothing else is
        // left to prepare, so the result and its twibbon stay reachable.
        if ($primary instanceof ScholarshipApplication
            && $primary->status !== ApplicationStatus::ResultReported
            && ! $primary->hasCompletedLearning()) {
            return;
        }

        $next = $ordered->first(
            fn (ScholarshipApplication $application): bool => $application->status !== ApplicationStatus::ResultReported
                && ! $application->hasCompletedLearning(),
        );

        if (! $next instanceof ScholarshipApplication) {
            return;
        }

        $this->setPrimary($user, $next);
    }

    /**
     * Cast, de-duplicate and re-index the given scholarship ids.
     *
     * @param  array<int, int>  $scholarship_ids
     * @return array<int, int>
     */
    private function normaliseIds(array $scholarship_ids): array
    {
        return array_values(array_unique(array_map(
            fn (mixed $id): int => (int) $id,
            $scholarship_ids,
        )));
    }

    /**
     * Resolve and promote the primary application.
     */
    private function applyPrimary(User $user, ?int $primary_id): void
    {
        $primary = $primary_id === null
            ? null
            : $user->scholarshipApplications()->where('scholarship_id', $primary_id)->first();

        $primary ??= $this->defaultPrimary($user);

        if ($primary instanceof ScholarshipApplication) {
            $this->setPrimary($user, $primary);
        }
    }

    /**
     * Pick the application that should lead the queue by default.
     *
     * The closest deadline among the applications still awaiting a result wins;
     * ties and deadline-less records fall back to the application id.
     */
    private function defaultPrimary(User $user): ?ScholarshipApplication
    {
        $ordered = $this->orderedApplications($user);

        return $ordered->first(
            fn (ScholarshipApplication $application): bool => $application->status !== ApplicationStatus::ResultReported
                && ! $application->hasCompletedLearning(),
        ) ?? $ordered->first();
    }

    /**
     * Ensure the application belongs to the given mentee.
     *
     * @throws AuthorizationException
     */
    private function authorizeOwnership(User $user, ScholarshipApplication $application): void
    {
        if ($application->user_id !== $user->id) {
            throw new AuthorizationException('Anda tidak berhak mengubah data ini.');
        }
    }
}
