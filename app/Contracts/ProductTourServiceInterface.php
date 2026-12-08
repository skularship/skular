<?php

namespace App\Contracts;

use App\Data\TourStepData;
use App\Enums\ProductTour;
use App\Models\User;

/**
 * Defines the onboarding product tours of the mentee journey and remembers
 * which ones a mentee already finished or skipped.
 */
interface ProductTourServiceInterface
{
    /**
     * Get the coach-mark steps of a tour, in order.
     *
     * @param  ProductTour  $tour  The tour.
     * @return array<int, TourStepData>
     */
    public function steps(ProductTour $tour): array;

    /**
     * Determine whether the tour should open by itself for this mentee.
     *
     * True until the mentee finishes or skips it once.
     *
     * @param  User  $user  The signed-in mentee.
     * @param  ProductTour  $tour  The tour on the current page.
     */
    public function shouldAutoStart(User $user, ProductTour $tour): bool;

    /**
     * Determine whether the page shows what the tour explains yet, so an automatic tour never describes empty parts.
     *
     * @param  User  $user  The signed-in mentee.
     * @param  ProductTour  $tour  The tour on the current page.
     */
    public function isRelevantNow(User $user, ProductTour $tour): bool;

    /**
     * Remember that the mentee finished or skipped a tour.
     *
     * @param  User  $user  The signed-in mentee.
     * @param  ProductTour  $tour  The finished tour.
     */
    public function markCompleted(User $user, ProductTour $tour): void;

    /**
     * Forget a finished tour so it opens again on its page ("Ulangi tur").
     *
     * @param  User  $user  The signed-in mentee.
     * @param  ProductTour  $tour  The tour to replay.
     */
    public function reset(User $user, ProductTour $tour): void;

    /**
     * Determine whether the mentee finished or skipped a tour.
     *
     * @param  User  $user  The signed-in mentee.
     * @param  ProductTour  $tour  The tour.
     */
    public function isCompleted(User $user, ProductTour $tour): bool;

    /**
     * Whether the short "Welcome to Skular" onboarding should open (keputusan Farhan 2026-12-08): a new account that
     * has not finished profiling and has not seen or skipped it yet. It replaces the first long tour.
     *
     * @param  User  $user  The signed-in mentee.
     */
    public function shouldWelcome(User $user): bool;

    /**
     * Remember that the mentee finished or skipped the welcome (stored as "welcome" in users.onboarding_tours).
     *
     * @param  User  $user  The signed-in mentee.
     */
    public function markWelcomed(User $user): void;
}
