<?php

namespace App\Livewire;

use App\Contracts\CommunitySignalServiceInterface;
use App\Contracts\EventServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Contracts\PricingServiceInterface;
use App\Contracts\ScholarshipAnalysisServiceInterface;
use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Contracts\ScholarshipMatchingServiceInterface;
use App\Contracts\StepAnalyticsServiceInterface;
use App\Contracts\StepFeedbackServiceInterface;
use App\Contracts\UserPreferenceServiceInterface;
use App\Data\PriceQuote;
use App\Data\UserProfileData;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipStep;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Livewire\Attributes\On;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * "Daftar", the mentee home (route dashboard) and the "Langkah" page of the 2 halaman design (keputusan Farhan
 * 2026-12-08: Info beasiswa + Langkah). One stacked scholarship card (up/down or a swipe goes to the previous/next
 * chosen scholarship), then the steps of that scholarship in their real timeline (JourneyService::path(): Cek
 * Kecocokan, berkas checklist inline, what is sent with the application, Paket Daftar, Kirim inline, then the stages
 * after submitting and Catat Hasil inline) and a few small side cards. Two views with a toggle (keputusan Farhan
 * 2026-12-08): "jalan" (Duolingo nodes, a tap opens the step's sheet, default) and "simpel" (numbered dropdowns); both
 * show the same step body. Esai, tes, wawancara and Paket Daftar keep their own page; everything else is done inside
 * its step. ?jalur={id} opens that scholarship (old /jalur links).
 *
 * A "Hanya informasi" scholarship without special steps shows a waiting card while the AI studies it
 * (ScholarshipAnalysisServiceInterface, started from the page with wire:init, one run per scholarship).
 *
 * The old module curriculum (Fase/Modul, /roadmap, /library) is no longer part of the mentee flow; every
 * state shown here comes from JourneyService (Kenali diri answers, essay blocks) and the mentee's own Jalur.
 */
#[Title('Daftar')]
class Dashboard extends Component
{
    use CelebratesSmallWins;

    /**
     * Direction of the last card switch (up | down), so the stacked card slides the right way.
     */
    public string $switch_direction = 'down';

    /**
     * Open Daftar; ?jalur={id} (old /jalur links, step links from other pages) shows that scholarship when it is the
     * mentee's own.
     */
    public function mount(ScholarshipApplicationServiceInterface $application_service): void
    {
        $jalur = filter_var(request()->query('jalur'), FILTER_VALIDATE_INT);

        if ($jalur === false) {
            return;
        }

        $application = $this->user()->scholarshipApplications()->find($jalur);

        if ($application instanceof ScholarshipApplication && ! $application->is_primary) {
            $application_service->setPrimary($this->user(), $application);
        }
    }

    /**
     * Redraw the progress after a change inside a dropdown (berkas ticked, submit recorded).
     */
    #[On('daftar-refresh')]
    public function refreshPath(): void {}

    /**
     * Render the Daftar steps.
     *
     * @return View The livewire.dashboard view.
     */
    public function render(
        ScholarshipApplicationServiceInterface $application_service,
        PricingServiceInterface $pricing,
        EventServiceInterface $events,
        JourneyServiceInterface $journey,
        ScholarshipMatchingServiceInterface $matching,
    ): View {
        $user = $this->user();

        // Ordered by deadline; the main scholarship is the one the mentee marked as primary.
        $queue = $application_service->orderedApplications($user);
        $primary = $this->shownApplication($queue, $application_service);
        $snapshot = $journey->snapshot($user, $queue);

        // One path per chosen scholarship: the switcher shows each one's progress, the page draws the primary.
        $paths = $journey->paths($user, $snapshot, $queue);
        $scholarship = $primary?->scholarship;
        $index = $primary === null ? 0 : (int) $queue->search(fn ($application): bool => $application->id === $primary->id);

        $profile = $scholarship !== null && $user->hasCompletedProfile() ? UserProfileData::fromUser($user->loadMissing('cluster')) : null;
        $match = $profile !== null ? $matching->matchOne($profile, $scholarship) : null;

        return view('livewire.dashboard', [
            'user' => $user,
            'journey' => $snapshot,
            'path' => $primary !== null ? ($paths[$primary->id] ?? $journey->path($snapshot, $primary)) : $journey->path($snapshot, null),
            'paths' => $paths,
            'queue' => $queue,
            'primary' => $primary,
            'selected_count' => $queue->count(),
            'max_selections' => $application_service->maxSelections($user),
            'premium' => $this->premiumCard($user, $pricing),
            'next_event' => $events->nextFor($user),
            'stack_index' => $index,
            'analysis_pending' => $scholarship !== null && app(ScholarshipAnalysisServiceInterface::class)->isPending($scholarship),
            // Langkah v2 "Cek Kecocokan": rule-based match of the shown scholarship (no AI), shown in its step sheet.
            'can_match' => $user->hasCompletedProfile(),
            'match' => $match,
            'out_of_scope_reason' => $profile !== null && $match === null ? $matching->outOfScopeReason($profile, $scholarship) : null,
            // Feedback T1 (2026-12-08): the mentee's "Jelas / Bingung" per step of the shown scholarship.
            'step_verdicts' => $primary === null ? [] : app(StepFeedbackServiceInterface::class)->verdictsFor($user, $primary->id),
            // Each written stage under the Daftar step it belongs to (a selection test after submitting joins "lainnya").
            'special_steps' => $scholarship === null
                ? collect()
                : $scholarship->steps()->get()->groupBy(fn (ScholarshipStep $step): string => $step->pathKey()),
            // Keputusan Farhan 2026-12-08: two views, "jalan" (Duolingo, default) and "simpel" (dropdowns).
            'daftar_view' => $user->daftarView(),
            // P5 2026-12-08 (objektif 7): "N mentee lain lagi menyiapkan ini" on the stacked card (anonymous, k >= 5).
            'community' => $scholarship === null ? null : app(CommunitySignalServiceInterface::class)->forScholarship($scholarship, $user, viewer_chose: true, with_stages: false),
        ]);
    }

    /**
     * Switch the Daftar view (toggle at the top of the steps): jalan | simpel. The choice is kept per mentee and every
     * Daftar visit records which view it used (page_views.variant), so the team can see which one mentees prefer.
     *
     * @param  string  $view  jalan | simpel.
     */
    public function setView(string $view, UserPreferenceServiceInterface $preferences): void
    {
        $preferences->setDaftarView($this->user(), $view);
        $this->dispatch('sfx', name: 'select');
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
     * A step sheet/dropdown was opened (P1 2026-12-08, objektif 3): one "open" step event, no re-render. Unknown steps
     * and other mentees' applications are ignored by the service.
     *
     * @param  int  $application_id  One of the mentee's own applications.
     * @param  string  $step  Path key of the step.
     */
    #[Renderless]
    public function trackStep(int $application_id, string $step, StepAnalyticsServiceInterface $analytics): void
    {
        $analytics->record($this->user(), $application_id, $step, 'open');
    }

    /**
     * "Cek Kecocokan" done from its step sheet (Langkah v2): the mentee saw their match here, no page hop needed.
     *
     * @param  int  $application_id  One of the mentee's own applications.
     */
    public function confirmRequirements(int $application_id, ScholarshipApplicationServiceInterface $application_service): void
    {
        $application = $this->user()->scholarshipApplications()->findOrFail($application_id);

        if ($application_service->markRequirementsChecked($this->user(), $application)) {
            $this->dispatch('sfx', name: 'success');
            $this->smallWin(__('Kecocokan beres dicek. Lanjut siapin berkasnya!'));
        }
    }

    /**
     * "Langkah ini jelas?" under a step sheet (Feedback T1, keputusan Farhan 2026-12-08). "Bingung" also opens the
     * Tanya / lapor sheet with the step named, so the mentee can say what confused them in one sentence.
     *
     * @param  int  $application_id  One of the mentee's own applications.
     * @param  string  $step  Path key of the step.
     * @param  string  $verdict  clear | confused.
     */
    public function rateStep(int $application_id, string $step, string $verdict, StepFeedbackServiceInterface $feedback): void
    {
        $application = $this->user()->scholarshipApplications()->with('scholarship')->findOrFail($application_id);

        try {
            $feedback->record($this->user(), $application, $step, $verdict);
        } catch (InvalidArgumentException) {
            return;
        }

        if ($verdict === 'confused') {
            $this->dispatch('quick-report-open', kind: 'confusing', step: $step, scholarship: $application->scholarship_id, note: __('Bingung di langkah ":step" (:name): ', [
                'step' => (string) (config('journey.path.'.$step.'.title') ?? $step),
                'name' => (string) $application->scholarship->scholarship_name,
            ]));

            return;
        }

        $this->smallWin(__('Makasih, masukanmu dicatat!'));
    }

    /**
     * Go to the previous (-1) or next (+1) chosen scholarship on the stacked card; it wraps around.
     *
     * @param  int  $delta  -1 (up) or 1 (down).
     */
    public function switchStep(int $delta, ScholarshipApplicationServiceInterface $application_service): void
    {
        $user = $this->user();
        $queue = $application_service->orderedApplications($user)->values();

        if ($queue->count() < 2) {
            return;
        }

        $primary = $this->shownApplication($queue, $application_service);
        $index = $primary === null ? 0 : (int) $queue->search(fn ($application): bool => $application->id === $primary->id);
        $target = $queue[($index + ($delta < 0 ? -1 : 1) + $queue->count()) % $queue->count()];

        $application_service->setPrimary($user, $target);
        $this->switch_direction = $delta < 0 ? 'up' : 'down';

        $this->dispatch('sfx', name: 'select');
    }

    /**
     * The scholarship on the front card: the one the mentee switched to, even when it is finished (bug 2026-12-06:
     * a finished pick fell back to the first open one, so prev/next stayed stuck), else the first open one.
     *
     * @param  Collection<int, ScholarshipApplication>  $queue  Ordered applications.
     */
    private function shownApplication(Collection $queue, ScholarshipApplicationServiceInterface $application_service): ?ScholarshipApplication
    {
        $picked = $queue->firstWhere('is_primary', true);

        return $picked instanceof ScholarshipApplication ? $picked : $application_service->activeApplicationFrom($queue);
    }

    /**
     * Let the AI study the main scholarship when it is still "Hanya informasi" (called by the waiting card).
     */
    public function analyzeScholarship(ScholarshipApplicationServiceInterface $application_service, ScholarshipAnalysisServiceInterface $analysis): void
    {
        $scholarship = $application_service->activeApplicationFrom($application_service->orderedApplications($this->user()))?->scholarship;

        if ($scholarship === null || ! $analysis->isPending($scholarship)) {
            return;
        }

        if ($analysis->analyze($scholarship)) {
            $this->dispatch('sfx', name: 'unlock');
            $this->smallWin(__('Tahapan khusus beasiswamu sudah siap!'));
        }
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
