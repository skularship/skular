<?php

namespace App\Contracts;

use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Mentee notifications under the bell: team notices plus the mentee's next event.
 */
interface NoticeServiceInterface
{
    /**
     * The newest visible notices, newest first.
     *
     * @return Collection<int, array{id: string, category: string, label: string, icon: string, grad: string, title: string, body: string|null, url: string|null, cta: string|null, at: string|null, unread: bool}>
     */
    public function forUser(User $user, int $limit = 12): Collection;

    /**
     * How many visible notices appeared after the mentee last opened the bell.
     */
    public function unreadCount(User $user): int;

    /**
     * Remember that the mentee opened the bell now.
     */
    public function markSeen(User $user): void;
}
