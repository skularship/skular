<?php

namespace App\Livewire\Onboarding;

use App\Contracts\EntitlementServiceInterface;
use App\Contracts\ProductTourServiceInterface;
use App\Enums\ProductTour;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * "Panduan" page (route guide.index): the whole Skular journey from landing
 * page to reporting results, with "Ulangi tur" to replay each product tour.
 */
#[Title('Panduan')]
class Guide extends Component
{
    /**
     * Replay one tour: forget it and open the page where it runs.
     *
     * The tour opens there by itself (?tour=<key>). The module tour runs
     * inside a module, so it waits until the mentee opens the next module.
     *
     * @param  string  $tour  ProductTour value.
     */
    public function replay(string $tour, ProductTourServiceInterface $tour_service): void
    {
        $product_tour = ProductTour::tryFrom($tour);

        if ($product_tour === null) {
            return;
        }

        $tour_service->reset($this->user(), $product_tour);

        // The old module tours (Daftar modul, modul) are no longer part of the mentee flow (revisi 2026-12-04).
        if (! in_array($product_tour, $this->listedTours(), true)) {
            $this->redirect(route('dashboard'), navigate: true);

            return;
        }

        $this->redirect(route($product_tour->routeName(), ['tour' => $product_tour->value]), navigate: $product_tour !== ProductTour::Landing);
    }

    /**
     * Render the guide page.
     *
     * @return View The livewire.onboarding.guide view.
     */
    public function render(ProductTourServiceInterface $tour_service): View
    {
        $user = $this->user();

        $stages = array_map(fn (ProductTour $tour): array => [
            'tour' => $tour,
            // The landing tour is remembered in the browser, not on the account.
            'seen' => $tour !== ProductTour::Landing && $tour_service->isCompleted($user, $tour),
        ], $this->listedTours());

        return view('livewire.onboarding.guide', [
            'stages' => $stages,
            'mentor_limit' => (int) config('ai.module_chat.limit', 5),
        ]);
    }

    /**
     * Tours listed on the Panduan page: every tour except those of the retired module curriculum and the old
     * recommendation page (now part of Beasiswa). The Pro tour is listed only while the mentee has Pro.
     *
     * @return array<int, ProductTour>
     */
    private function listedTours(): array
    {
        $is_pro = app(EntitlementServiceInterface::class)->isPro($this->user());

        return array_values(array_filter(
            ProductTour::cases(),
            fn (ProductTour $tour): bool => ! in_array($tour, [ProductTour::Roadmap, ProductTour::Module, ProductTour::Recommendation], true)
                && ($tour !== ProductTour::Pro || $is_pro),
        ));
    }

    /**
     * Get the authenticated mentee.
     */
    private function user(): User
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }
}
