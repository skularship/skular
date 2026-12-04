<?php

namespace App\Livewire\Track;

use App\Contracts\EntitlementServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Contracts\ScholarshipTrackServiceInterface;
use App\Livewire\Track\Concerns\LoadsOwnApplication;
use App\Models\ScholarshipApplication;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Berkas checklist of one track (/jalur/{application}/berkas), ESTAFET
 * BerkasView: "Siap otomatis" from Profiling and Profil Diri, "Perlu kamu
 * unggah" from the Pro checklist and Vault (one upload reused across tracks),
 * and "Berkas khusus" (esai, tes) prepared on their own pages.
 */
#[Title('Checklist berkas')]
class Berkas extends Component
{
    use LoadsOwnApplication;

    /**
     * The mentee's application.
     */
    #[Locked]
    public int $application_id = 0;

    /**
     * Open the checklist.
     *
     * @param  ScholarshipApplication  $application  Route model.
     */
    public function mount(ScholarshipApplication $application): void
    {
        abort_unless($application->user_id === $this->mentee()->id, 404);

        $this->application_id = $application->id;
    }

    /**
     * Render the checklist.
     *
     * @return View The livewire.track.berkas view.
     */
    public function render(): View
    {
        $user = $this->mentee();
        $application = $this->application();
        $snapshot = app(JourneyServiceInterface::class)->snapshot($user);
        $items = app(ScholarshipTrackServiceInterface::class)->berkas($application, $snapshot->profile_complete);
        $groups = [];

        foreach ((array) config('journey.berkas_groups', []) as $type => $group) {
            $groups[] = [...$group, 'type' => $type, 'items' => array_values(array_filter($items, fn (array $item): bool => $item['type'] === $type))];
        }

        return view('livewire.track.berkas', [
            'application' => $application,
            'items' => $items,
            'groups' => $groups,
            'ready' => count(array_filter($items, fn (array $item): bool => $item['status'] === 'siap')),
            'others' => $user->scholarshipApplications()->whereKeyNot($application->id)->count(),
            'is_pro' => app(EntitlementServiceInterface::class)->can($user, 'checklist'),
        ]);
    }
}
