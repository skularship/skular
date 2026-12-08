<?php

namespace App\Contracts;

use App\Models\DiamondEvent;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Free Diamond events set by the team (revisi 2026-12-06 malam, Farhan: "Diamond gratis diatur admin tempat dan
 * event-nya"). The team picks the reward, the places it shows, the window and an optional total cap; an event goes
 * live only after an approver other than its maker approves it, and each mentee claims it once.
 */
interface DiamondEventServiceInterface
{
    /**
     * Places an event can show in (key => admin label).
     */
    public const PLACES = [
        'wallet' => 'Panel Diamond (header)',
        'mentor' => 'Panel Mentor AI',
        'toko' => 'Toko',
        'lonceng' => 'Lonceng notifikasi',
    ];

    /**
     * Places that no longer host events and where their events show now (old key => new key). Keputusan Farhan
     * 2026-12-08 ("rapikan tampilan monetisasi"): step pages only show Pro and Diamond, so events once placed on
     * Daftar show in the Diamond panel.
     */
    public const MOVED_PLACES = [
        'daftar' => 'wallet',
    ];

    /**
     * Live events for one place, each with whether this mentee already claimed it and whether the cap is full.
     *
     * @return Collection<int, array{event: DiamondEvent, claimed: bool, full: bool}>
     */
    public function forPlace(User $user, string $place): Collection;

    /**
     * Every live event (any place), for the "Cara dapat Diamond" list.
     *
     * @return Collection<int, DiamondEvent>
     */
    public function live(): Collection;

    /**
     * Credit the event's reward to the mentee once.
     *
     * @return int Diamond added.
     *
     * @throws ValidationException When the event is not live, already claimed, or full.
     */
    public function claim(User $user, int $event_id): int;

    /**
     * Whether this admin may approve the event: Super Admin or an approver with "Approve:SiteSettingChange", never
     * the maker, unless nobody else can approve yet (same rule as Pengaturan Situs money changes).
     */
    public function canApprove(DiamondEvent $event, User $admin): bool;

    /**
     * Approve the event so it goes live.
     *
     * @throws ValidationException When the admin may not approve it.
     */
    public function approve(DiamondEvent $event, User $admin): void;
}
