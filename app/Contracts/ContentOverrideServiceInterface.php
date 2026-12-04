<?php

namespace App\Contracts;

use App\Models\ContentChangeLog;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Admin Product: in-place edits of everything mentees see, with a visual change log.
 */
interface ContentOverrideServiceInterface
{
    /**
     * Get the visible text for an element key, or the default when nobody changed it.
     *
     * @param  string  $key  Element key, e.g. "ui:dashboard.next.eyebrow".
     * @param  string  $default  The text from code or config.
     * @return string The text to show.
     */
    public function get(string $key, string $default): string;

    /**
     * Whether the user may edit content in place (Admin Product or Super Admin).
     *
     * @param  User|null  $user  The signed-in user.
     * @return bool True for content editors.
     */
    public function canEdit(?User $user): bool;

    /**
     * Whether pencils and "+" are shown right now (editor and not "Lihat sebagai user").
     *
     * @param  User|null  $user  The signed-in user.
     * @return bool True when the edit mode is on.
     */
    public function isEditing(?User $user): bool;

    /**
     * Turn the edit mode on or off for this session ("Lihat sebagai user").
     *
     * @param  bool  $on  True to show pencils.
     */
    public function setEditing(bool $on): void;

    /**
     * Save a text override and log the before/after values.
     *
     * @param  User  $editor  Admin Product or Super Admin.
     * @param  string  $key  Element key.
     * @param  string  $value  New visible text (empty = back to default).
     * @param  string  $default  The code/config default, for the log.
     * @param  string|null  $page  Route name of the page.
     * @param  string|null  $label  Human label of the element.
     * @return ContentChangeLog The new log row.
     *
     * @throws AuthorizationException When the user may not edit.
     */
    public function saveText(User $editor, string $key, string $value, string $default, ?string $page, ?string $label): ContentChangeLog;

    /**
     * Save mentee-visible scholarship info and log the before/after values.
     *
     * @param  User  $editor  Admin Product or Super Admin.
     * @param  Scholarship  $scholarship  The scholarship to change.
     * @param  array<string, mixed>  $data  Only fields from editableScholarshipFields().
     * @param  string|null  $page  Route name of the page.
     * @return ContentChangeLog The new log row.
     *
     * @throws AuthorizationException When the user may not edit.
     */
    public function saveScholarship(User $editor, Scholarship $scholarship, array $data, ?string $page): ContentChangeLog;

    /**
     * The scholarship fields Admin Product may change (all are shown to mentees).
     *
     * @return array<string, array{label: string, type: string}>
     */
    public function editableScholarshipFields(): array;

    /**
     * Restore the "before" value of a logged change (Super Admin only).
     *
     * @param  User  $admin  Super Admin.
     * @param  ContentChangeLog  $log  The change to undo.
     * @return ContentChangeLog The new log row for the restore.
     *
     * @throws AuthorizationException When the user is not Super Admin.
     */
    public function revert(User $admin, ContentChangeLog $log): ContentChangeLog;
}
