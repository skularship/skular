<?php

namespace App\Contracts;

use App\Models\User;

/**
 * Cari cepat di panel admin (revisi 2026-12-11, Farhan): one search box for admin menus, Pengaturan Situs keys,
 * and scholarships, limited to what the admin may open.
 */
interface AdminSearchServiceInterface
{
    /**
     * Search menus, settings, and scholarships by keyword. Every word of the query must appear.
     *
     * @param  User  $user  The admin searching; results follow their permissions.
     * @param  string  $query  What the admin typed (at least 2 characters).
     * @param  int  $limit  Maximum results.
     * @return list<array{kind: string, label: string, context: string, url: string, dot: string|null}> Best match first; dot is red (new for this admin), amber (changed recently) or null.
     */
    public function search(User $user, string $query, int $limit = 12): array;
}
