<?php

namespace App\Contracts;

/**
 * Reads the messages of the rotating announcement bar on the landing page.
 */
interface LandingAnnouncementServiceInterface
{
    /**
     * Get the announcements to show right now, in admin order.
     *
     * Only active rows inside their time window are returned, and a link is
     * only kept when it is a safe http(s), root-relative or in-page address.
     *
     * @return array<int, array{id: int, message: string, link_url: string|null, link_label: string|null}>
     */
    public function current(): array;
}
