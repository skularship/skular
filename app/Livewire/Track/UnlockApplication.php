<?php

namespace App\Livewire\Track;

use App\Contracts\ApplicationAccessServiceInterface;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Restricted -> solusi for the Pro-only Esai and Checklist Berkas of one scholarship (revisi 2026-12-06 malam,
 * Farhan): "Buka Pro" goes straight to Toko, "Buka beasiswa ini saja" spends coins.unlock.application Diamond for
 * this application only. A short balance opens the top-up sheet through the global diamond-short hook. Kept as its
 * own component because the locked host pages refuse every other request.
 */
class UnlockApplication extends Component
{
    /**
     * The mentee's application.
     */
    #[Locked]
    public int $application_id = 0;

    /**
     * Page to reload after unlocking.
     */
    #[Locked]
    public string $return_url = '';

    /**
     * Bind to one of the mentee's applications.
     *
     * @param  ScholarshipApplication  $application  The application.
     * @param  string  $return_url  Page to reload after unlocking.
     */
    public function mount(ScholarshipApplication $application, string $return_url): void
    {
        abort_unless($application->user_id === $this->mentee()->id, 404);

        $this->application_id = $application->id;
        $this->return_url = $return_url;
    }

    /**
     * Spend Diamond to open this scholarship's Esai and Checklist Berkas, then reload the page.
     */
    public function unlockApplication(ApplicationAccessServiceInterface $access): void
    {
        $application = ScholarshipApplication::query()->where('user_id', $this->mentee()->id)->findOrFail($this->application_id);

        try {
            $access->unlock($this->mentee(), $application);
        } catch (ValidationException $exception) {
            $this->addError('unlock', (string) collect($exception->errors())->flatten()->first());

            return;
        }

        $this->dispatch('sfx', name: 'unlock');
        $this->redirect($this->return_url, navigate: true);
    }

    /**
     * The signed-in mentee.
     */
    private function mentee(): User
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }

    /**
     * Render the two solution buttons.
     *
     * @return View The livewire.track.unlock-application view.
     */
    public function render(ApplicationAccessServiceInterface $access): View
    {
        return view('livewire.track.unlock-application', ['cost' => $access->unlockCost()]);
    }
}
