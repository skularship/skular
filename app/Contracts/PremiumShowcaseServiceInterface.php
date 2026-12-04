<?php

namespace App\Contracts;

/**
 * Social proof for the Toko (Premium) page that is always true: real testimonials posted with permission in
 * Filament, and the real number of mentees (shown only above a threshold).
 */
interface PremiumShowcaseServiceInterface
{
    /**
     * Active, permitted testimonials in the admin's order.
     *
     * @param  int  $limit  Most quotes to return.
     * @return array<int, array{name: string, context: string|null, quote: string, source: string|null}>
     */
    public function testimonials(int $limit = 12): array;

    /**
     * Number of mentee accounts, rounded down to a friendly figure, or null while below config('pricing.social_proof_min').
     *
     * @return int|null For example 1200 for 1.234 mentees.
     */
    public function menteeCount(): ?int;
}
