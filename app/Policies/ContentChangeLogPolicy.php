<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ContentChangeLog;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Shield policy for ContentChangeLog ("Riwayat konten"). The history is read-only:
 * rows come only from the Admin Product pencil editor and are never edited or deleted.
 * No role is seeded with these permissions, so only super_admin (Gate::before in Shield) sees it.
 */
class ContentChangeLogPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the admin may list ContentChangeLog records.
     *
     * @param  AuthUser  $authUser  The signed-in admin.
     * @return bool True when the admin holds the "ViewAny:ContentChangeLog" permission.
     */
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ContentChangeLog');
    }

    /**
     * Determine whether the admin may view one ContentChangeLog record.
     *
     * @param  AuthUser  $authUser  The signed-in admin.
     * @param  ContentChangeLog  $contentChangeLog  The record being authorized.
     * @return bool True when the admin holds the "View:ContentChangeLog" permission.
     */
    public function view(AuthUser $authUser, ContentChangeLog $contentChangeLog): bool
    {
        return $authUser->can('View:ContentChangeLog');
    }

    /**
     * Changes are only created by the pencil editor.
     *
     * @param  AuthUser  $authUser  The signed-in admin.
     * @return bool Always false.
     */
    public function create(AuthUser $authUser): bool
    {
        return false;
    }

    /**
     * The history is never edited.
     *
     * @param  AuthUser  $authUser  The signed-in admin.
     * @param  ContentChangeLog  $contentChangeLog  The record being authorized.
     * @return bool Always false.
     */
    public function update(AuthUser $authUser, ContentChangeLog $contentChangeLog): bool
    {
        return false;
    }

    /**
     * The history is never deleted.
     *
     * @param  AuthUser  $authUser  The signed-in admin.
     * @param  ContentChangeLog  $contentChangeLog  The record being authorized.
     * @return bool Always false.
     */
    public function delete(AuthUser $authUser, ContentChangeLog $contentChangeLog): bool
    {
        return false;
    }

    /**
     * The history is never deleted in bulk.
     *
     * @param  AuthUser  $authUser  The signed-in admin.
     * @return bool Always false.
     */
    public function deleteAny(AuthUser $authUser): bool
    {
        return false;
    }
}
