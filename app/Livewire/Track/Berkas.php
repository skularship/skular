<?php

namespace App\Livewire\Track;

use App\Contracts\ApplicationAccessServiceInterface;
use App\Contracts\DocumentExampleServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Contracts\ScholarshipTrackServiceInterface;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Livewire\Track\Concerns\LoadsOwnApplication;
use App\Models\ChecklistItem;
use App\Models\ScholarshipApplication;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Berkas checklist of one track (/jalur/{application}/berkas), ESTAFET
 * BerkasView: "Siap otomatis" from Profiling and Profil Diri, "Berkas
 * administrasi" (the list the AI found on the scholarship page plus the Pro
 * checklist, one upload in Setoran Berkas reused across tracks) and "Berkas
 * khusus" (esai, tes) prepared on their own pages. Revisi 2026-12-06: the
 * administrative list comes first, each item can be ticked here and shows an
 * example of a good document.
 */
#[Title('Checklist berkas')]
class Berkas extends Component
{
    use CelebratesSmallWins;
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
     * Tick or untick one administrative item of this application (only the mentee's own items). An item with a
     * document from Setoran Berkas stays ready.
     *
     * @param  int  $item_id  Checklist item id.
     */
    public function toggleItem(int $item_id): void
    {
        abort_unless(app(ApplicationAccessServiceInterface::class)->can($this->mentee(), $this->application(), 'checklist'), 403);

        $item = ChecklistItem::query()
            ->where('scholarship_application_id', $this->application()->id)
            ->whereKey($item_id)
            ->firstOrFail();

        $item->forceFill(['is_done' => ! $item->is_done])->save();

        if ($item->is_done) {
            $this->dispatch('sfx', name: 'check');
            $this->smallWin(__('Satu berkas beres, mantap!'));
        } else {
            $this->dispatch('sfx', name: 'back');
        }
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
        $access = app(ApplicationAccessServiceInterface::class);

        // Revisi 2026-12-06 malam (Farhan): the Checklist Berkas is Pro, or Diamond for this one scholarship.
        if (! $access->can($user, $application, 'checklist')) {
            return view('livewire.track.berkas-locked', ['application' => $application]);
        }

        $snapshot = app(JourneyServiceInterface::class)->snapshot($user);
        $items = app(ScholarshipTrackServiceInterface::class)->berkas($application, $snapshot->profile_complete);
        $groups = [];

        foreach ((array) config('journey.berkas_groups', []) as $type => $group) {
            $groups[] = [...$group, 'type' => $type, 'items' => array_values(array_filter($items, fn (array $item): bool => $item['type'] === $type))];
        }

        // Examples and details from the AI research of the scholarship, matched by label.
        $research = collect($application->scholarship->research_documents ?? [])
            ->keyBy(fn (array $document): string => mb_strtolower(trim($document['name'])))
            ->all();

        return view('livewire.track.berkas', [
            'application' => $application,
            'research' => $research,
            // Shared example picture per kind of document (KTP, KK, rapor, ...), matched by the item label.
            'visuals' => collect($items)->mapWithKeys(fn (array $item): array => [$item['id'] => app(DocumentExampleServiceInterface::class)->forName((string) $item['label'])])->all(),
            'items' => $items,
            'groups' => $groups,
            'ready' => count(array_filter($items, fn (array $item): bool => $item['status'] === 'siap')),
            'others' => $user->scholarshipApplications()->whereKeyNot($application->id)->count(),
            'is_pro' => true,
            // Revisi 2026-12-05: per-document samples, tips and details are Pro (plans.*.berkas_deep).
            'deep' => $access->can($user, $application, 'berkas_deep'),
        ]);
    }
}
