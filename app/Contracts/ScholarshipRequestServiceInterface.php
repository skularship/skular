<?php

namespace App\Contracts;

use App\Enums\ReportStatus;
use App\Models\ScholarshipRequest;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * "Beasiswa yang kamu cari tidak ada?" (revisi 2026-12-10): mentees ask the team to add a scholarship they could not
 * find; admins review the requests (grouped by name) in Filament.
 */
interface ScholarshipRequestServiceInterface
{
    /**
     * Most requests one mentee may send within 24 hours.
     */
    public const DAILY_LIMIT = 5;

    /**
     * Longest note, in characters.
     */
    public const MAX_NOTE_LENGTH = 500;

    /**
     * Store a request. The same mentee asking for the same name again (while it is open) returns the open request.
     *
     * @param  User  $user  The mentee.
     * @param  array<string, mixed>  $input  Keys: name (required), search, level, link, note.
     * @return ScholarshipRequest The stored or already open request.
     *
     * @throws ValidationException When the input is invalid or the daily limit is reached.
     */
    public function submit(User $user, array $input): ScholarshipRequest;

    /**
     * Number of mentees who asked for the same name (open requests).
     *
     * @param  string  $name_key  Normalised name.
     */
    public function demandFor(string $name_key): int;

    /**
     * Record the admin decision on every open request with the same name.
     *
     * @param  ScholarshipRequest  $request  One request of the group.
     * @param  User  $admin  The reviewer.
     * @param  ReportStatus  $status  New status.
     * @param  string|null  $note  Internal note.
     * @param  int|null  $scholarship_id  The scholarship added for it, if any.
     * @return int Number of requests updated.
     */
    public function review(ScholarshipRequest $request, User $admin, ReportStatus $status, ?string $note = null, ?int $scholarship_id = null): int;
}
