<?php

namespace App\Contracts;

use App\Models\User;

/**
 * Built-in promo slides of the mentee app (revisi 2026-12-07): the running banners next to the notification bell,
 * in the bell panel, and on the card above the account in the sidebar. Lucky Draw discount, real testimonials, and
 * Skular Arena; no admin data needed, so the banners are never empty.
 */
interface PromoBannerServiceInterface
{
    /**
     * The slides for a mentee, in display order.
     *
     * @param  User  $user  The mentee.
     * @return array<int, array{id: string, kind: string, label: string, title: string, body: string|null, url: string|null, cta: string, icon: string, grad: string, image: string|null}>
     */
    public function slides(User $user): array;
}
