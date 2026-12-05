<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SiteSettingChange;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Shield policy for SiteSettingChange ("Persetujuan dan riwayat"). The log is read-only for every role: rows come
 * from SiteSettingService. Approving is the "Approve:SiteSettingChange" permission, checked again by the service
 * (which also refuses the proposer, even a Super Admin). super_admin bypasses these checks (Gate::before in Shield).
 */
class SiteSettingChangePolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the admin may list changes.
     *
     * @param  AuthUser  $authUser  The signed-in admin.
     * @return bool True when the admin holds "ViewAny:SiteSettingChange".
     */
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:SiteSettingChange');
    }

    /**
     * Determine whether the admin may view one change.
     *
     * @param  AuthUser  $authUser  The signed-in admin.
     * @param  SiteSettingChange  $siteSettingChange  The record being authorized.
     * @return bool True when the admin holds "View:SiteSettingChange".
     */
    public function view(AuthUser $authUser, SiteSettingChange $siteSettingChange): bool
    {
        return $authUser->can('View:SiteSettingChange');
    }

    /**
     * Changes are only created by SiteSettingService.
     *
     * @param  AuthUser  $authUser  The signed-in admin.
     * @return bool Always false.
     */
    public function create(AuthUser $authUser): bool
    {
        return false;
    }

    /**
     * The log is never edited.
     *
     * @param  AuthUser  $authUser  The signed-in admin.
     * @param  SiteSettingChange  $siteSettingChange  The record being authorized.
     * @return bool Always false.
     */
    public function update(AuthUser $authUser, SiteSettingChange $siteSettingChange): bool
    {
        return false;
    }

    /**
     * The log is never deleted.
     *
     * @param  AuthUser  $authUser  The signed-in admin.
     * @param  SiteSettingChange  $siteSettingChange  The record being authorized.
     * @return bool Always false.
     */
    public function delete(AuthUser $authUser, SiteSettingChange $siteSettingChange): bool
    {
        return false;
    }

    /**
     * The log is never deleted.
     *
     * @param  AuthUser  $authUser  The signed-in admin.
     * @return bool Always false.
     */
    public function deleteAny(AuthUser $authUser): bool
    {
        return false;
    }
}
