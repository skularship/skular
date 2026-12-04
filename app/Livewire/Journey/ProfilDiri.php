<?php

namespace App\Livewire\Journey;

use App\Contracts\JourneyContentServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Enums\EducationLevel;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Profil diri (/profil-diri), ESTAFET ProfilDiriView: one self profile built
 * from Kenali Diri (kalimat arah, benang merah, jagoan, rencana kontribusi),
 * reused for every scholarship and printable. "Tampilkan untuk" switches the
 * view per chosen scholarship (the contribution plan only where it is asked).
 */
#[Title('Profil diri')]
class ProfilDiri extends Component
{
    /**
     * Application the profile is shown for (null = umum).
     */
    #[Url(as: 'untuk')]
    public ?int $for_application = null;

    /**
     * Show the profile for one chosen scholarship.
     *
     * @param  int|null  $application_id  The mentee's application, or null for "Umum".
     */
    public function showFor(?int $application_id): void
    {
        $this->for_application = $application_id;
    }

    /**
     * Render the profile.
     *
     * @return View The livewire.journey.profil-diri view.
     */
    public function render(): View
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        $snapshot = app(JourneyServiceInterface::class)->snapshot($user);
        $applications = $user->scholarshipApplications()->with('scholarship')->orderByDesc('is_primary')->orderBy('id')->get();
        $for = $applications->firstWhere('id', $this->for_application);
        $primary = $applications->firstWhere('is_primary', true) ?? $applications->first();

        $missing = [];

        if (! $snapshot->l1_done) {
            $missing[] = __('Pengalaman dan jagoan');
        }

        if (! $snapshot->l2_done) {
            $missing[] = __('Peta diri');
        }

        if (! $snapshot->l3a_done) {
            $missing[] = __('Arah');
        }

        if ($snapshot->needs_3b && ! $snapshot->l3b_done) {
            $missing[] = __('Rencana kontribusi');
        }

        $asks_contribution = ! $for instanceof ScholarshipApplication
            || in_array($for->scholarship->level, [EducationLevel::S2, EducationLevel::S3], true);

        return view('livewire.journey.profil-diri', [
            'user' => $user->loadMissing('cluster'),
            'snapshot' => $snapshot,
            'applications' => $applications,
            'missing' => $missing,
            'show_contribution' => $snapshot->answer('kontribusi.solusi') !== '' && $asks_contribution,
            'primary' => $primary,
            'labels' => collect(app(JourneyContentServiceInterface::class)->categories())->pluck('label', 'key'),
        ]);
    }
}
