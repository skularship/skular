<?php

namespace App\Livewire;

use App\Contracts\EventServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Contracts\PricingServiceInterface;
use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Data\PriceQuote;
use App\Models\User;
use App\Services\ScholarshipApplicationService;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * "Daftar", the mentee home (route dashboard), Duolingo style (revisi 2026-12-04): one banner for the main
 * scholarship, the five-Langkah path (Jejak & jagoan, SWOT & Ikigai, Merancang kontribusi, Menyusun esai,
 * Wawancara) and a few small side cards (streak/XP, chosen scholarships, next event, Pro).
 *
 * The old module curriculum (Fase/Modul, /roadmap, /library) is no longer part of the mentee flow; every
 * state shown here comes from JourneyService (Kenali diri answers, essay blocks) and the mentee's own Jalur.
 */
#[Title('Daftar')]
class Dashboard extends Component
{
    /**
     * Render the Daftar path.
     *
     * @return View The livewire.dashboard view.
     */
    public function render(
        ScholarshipApplicationServiceInterface $application_service,
        PricingServiceInterface $pricing,
        EventServiceInterface $events,
        JourneyServiceInterface $journey,
    ): View {
        $user = $this->user();

        // Ordered by deadline; the main scholarship is the one the mentee marked as primary.
        $queue = $application_service->orderedApplications($user);
        $primary = $application_service->activeApplicationFrom($queue);

        return view('livewire.dashboard', [
            'user' => $user,
            'journey' => $journey->snapshot($user, $queue),
            'queue' => $queue,
            'primary' => $primary,
            'selected_count' => $queue->count(),
            'max_selections' => ScholarshipApplicationService::MAX_SELECTIONS,
            'premium' => $this->premiumCard($user, $pricing),
            'next_event' => $events->nextFor($user),
        ]);
    }

    /**
     * Get what the small "Paket kamu" card shows, or null while Premium is switched off.
     *
     * @return array{has_pro: bool, active_until: CarbonInterface|null, days_left: int|null, quote: PriceQuote|null}|null
     */
    private function premiumCard(User $user, PricingServiceInterface $pricing): ?array
    {
        if (! config('pricing.enabled')) {
            return null;
        }

        $subscription = $user->proSubscription;
        $has_pro = $user->hasPro();

        return [
            'has_pro' => $has_pro,
            'active_until' => $subscription?->active_until,
            'days_left' => $has_pro && $subscription !== null
                ? (int) ceil(now()->diffInDays($subscription->active_until))
                : null,
            'quote' => $pricing->quote((string) config('pricing.default_plan')),
        ];
    }

    /**
     * The signed-in mentee.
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
