<?php

namespace App\Contracts;

use App\Models\Tryout;
use App\Models\User;

/**
 * Papan peringkat (revisi 2026-12-10, Farhan): playful leaderboards for mentees (most active days, most steps done,
 * most Diamond "Orang Paling Have"), an admin-only one (longest time on the site), the top 10 of each Try Out and the
 * weekly Arena board. Names are shortened ("Farhan A."), a mentee who hides their name shows as "Pejuang anonim",
 * and team accounts never rank. Boards are cached for a few minutes; the viewer's own position is always computed.
 */
interface LeaderboardServiceInterface
{
    /**
     * Categories mentees see, in tab order.
     *
     * @var list<string>
     */
    public const array CATEGORIES = ['steps', 'login_days', 'diamond'];

    /**
     * Categories only the team sees on the admin dashboard.
     *
     * @var list<string>
     */
    public const array ADMIN_CATEGORIES = ['time_on_site'];

    /**
     * A leaderboard of one category.
     *
     * @param  string  $category  One of CATEGORIES or ADMIN_CATEGORIES.
     * @param  User|null  $viewer  The mentee looking (for is_me and their own position).
     * @param  bool  $admin  Full names and the admin-only categories (team dashboard).
     * @return array{rows: list<array{rank: int, name: string, value: int, label: string, is_me: bool}>, me: array{rank: int, value: int, label: string}|null}
     */
    public function board(string $category, ?User $viewer = null, int $limit = 10, bool $admin = false): array;

    /**
     * Top scores of one Try Out (best completed attempt per mentee). The viewer's own position is only included when
     * $show_me (their result is open to them, Pro or unlocked).
     *
     * @return array{rows: list<array{rank: int, name: string, value: int, label: string, is_me: bool}>, me: array{rank: int, value: int, label: string}|null}
     */
    public function tryoutBoard(Tryout $tryout, ?User $viewer = null, bool $show_me = false, int $limit = 10): array;

    /**
     * This week's Arena board: battles finished (server-recorded, capped per day).
     *
     * @return array{rows: list<array{rank: int, name: string, value: int, label: string, is_me: bool}>, me: array{rank: int, value: int, label: string}|null}
     */
    public function arenaBoard(?User $viewer = null, int $limit = 10): array;

    /**
     * Title, unit and icon of a category, for the tabs.
     *
     * @return array{title: string, unit: string, icon: string}
     */
    public function meta(string $category): array;
}
