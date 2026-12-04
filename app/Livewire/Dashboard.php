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
 * "Daftar", the mentee home (route dashboard), Duolingo style (revisi 2026-12-04): a switcher card of the chosen
 * scholarships ("Lagi kamu kejar"), the path of the selected one (JourneyService::path(): shared story steps, a
 * cloud divider, then only the selection steps that scholarship asks for) and a few small side cards.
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
        $snapshot = $journey->snapshot($user, $queue);

        // One path per chosen scholarship: the switcher shows each one's progress, the page draws the primary.
        $paths = $journey->paths($user, $snapshot, $queue);

        return view('livewire.dashboard', [
            'user' => $user,
            'journey' => $snapshot,
            'path' => $primary !== null ? ($paths[$primary->id] ?? $journey->path($snapshot, $primary)) : $journey->path($snapshot, null),
            'paths' => $paths,
            'queue' => $queue,
            'primary' => $primary,
            'selected_count' => $queue->count(),
            'max_selections' => ScholarshipApplicationService::MAX_SELECTIONS,
            'premium' => $this->premiumCard($user, $pricing),
            'next_event' => $events->nextFor($user),
        ]);
    }

    /**
     * Switch the scholarship the path is drawn for ("Lagi kamu kejar"). The choice is kept as the primary
     * scholarship, so Daftar always opens on the last one the mentee picked.
     *
     * @param  int  $application_id  One of the mentee's own applications.
     */
    public function switchTo(int $application_id, ScholarshipApplicationServiceInterface $application_service): void
    {
        $application = $this->user()->scholarshipApplications()->findOrFail($application_id);

        $application_service->setPrimary($this->user(), $application);

        $this->dispatch('sfx', name: 'select');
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
