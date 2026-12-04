<?php

namespace App\Services;

use App\Contracts\PremiumShowcaseServiceInterface;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Reads testimonials and the mentee count for the Toko page. Nothing here is invented: an empty table hides the
 * testimonial section, and a small user base hides the counter.
 */
class PremiumShowcaseService implements PremiumShowcaseServiceInterface
{
    /**
     * Active, permitted testimonials in the admin's order.
     *
     * @param  int  $limit  Most quotes to return.
     * @return array<int, array{name: string, context: string|null, quote: string, source: string|null}>
     */
    public function testimonials(int $limit = 12): array
    {
        return Testimonial::query()
            ->shown()
            ->limit($limit)
            ->get()
            ->map(fn (Testimonial $testimonial): array => [
                'name' => $testimonial->name,
                'context' => $testimonial->context,
                'quote' => $testimonial->quote,
                'source' => $testimonial->source,
            ])
            ->all();
    }

    /**
     * Number of mentee accounts, rounded down, or null while below the threshold. Cached for an hour.
     *
     * @return int|null The rounded count.
     */
    public function menteeCount(): ?int
    {
        $count = (int) Cache::remember('premium:mentee-count', 3600, fn (): int => User::query()->whereNotNull('email_verified_at')->count());
        $minimum = (int) config('pricing.social_proof_min', 100);

        if ($count < max(1, $minimum)) {
            return null;
        }

        $step = $count >= 1000 ? 100 : 10;

        return intdiv($count, $step) * $step;
    }
}
