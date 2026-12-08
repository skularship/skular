<?php

namespace App\Contracts;

use App\Exceptions\VaultException;
use App\Models\ChecklistItem;
use App\Models\ScholarshipApplication;
use App\Models\User;
use App\Models\VaultDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

/**
 * Document vault and per-scholarship checklist for Pro mentees.
 */
interface VaultServiceInterface
{
    /**
     * Store an uploaded file in the mentee's private vault.
     *
     * @throws VaultException When the plan, file count or file size does not allow it.
     */
    public function store(User $user, UploadedFile $file, string $title): VaultDocument;

    /**
     * Delete a document and its file; checklist items that used it are detached.
     */
    public function delete(VaultDocument $document): void;

    /**
     * How many more documents a mentee without the vault feature may still put in Setoran Berkas for free
     * (plans.free.vault_files, keputusan Farhan 2026-12-08). Null when the plan has the vault (only the file cap applies).
     *
     * @return int|null Free slots left, never negative, or null for Pro.
     */
    public function freeSlotsLeft(User $user): ?int;

    /**
     * Create the default checklist for an application the first time it is opened.
     *
     * @return Collection<int, ChecklistItem>
     */
    public function checklistFor(ScholarshipApplication $application): Collection;
}
