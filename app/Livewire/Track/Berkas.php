<?php

namespace App\Livewire\Track;

use App\Contracts\ApplicationAccessServiceInterface;
use App\Contracts\DocumentExampleServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Contracts\ScholarshipAnalysisServiceInterface;
use App\Contracts\ScholarshipResearchServiceInterface;
use App\Contracts\ScholarshipTrackServiceInterface;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Livewire\Track\Concerns\LoadsOwnApplication;
use App\Models\ScholarshipApplication;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The berkas checklist of one Jalur, shown inside the "Seleksi administrasi" dropdown of Daftar (2 halaman,
 * keputusan Farhan 2026-12-08: Info beasiswa + Langkah, no page hops). Before the mentee has a checklist it lists
 * the berkas the AI found on the official page (the first tick saves them all); after that every administrative
 * item is ticked right here, free for every plan (AGENTS rule 17), with "Siap otomatis" items from the profile.
 * Samples and format per berkas are Pro (berkas_deep); Setoran Berkas is Pro (checklist). Every change asks Daftar
 * to redraw its progress (event daftar-refresh).
 */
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
     * Open the checklist of one of the mentee's own applications.
     *
     * @param  ScholarshipApplication  $application  The Jalur shown on Daftar.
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
    public function toggleItem(int $item_id, ScholarshipTrackServiceInterface $tracks): void
    {
        if ($tracks->toggleChecklistItem($this->application(), $item_id)) {
            $this->dispatch('sfx', name: 'check');
            $this->smallWin(__('Satu berkas beres, mantap!'));
        } else {
            $this->dispatch('sfx', name: 'back');
        }

        $this->dispatch('daftar-refresh');
    }

    /**
     * First tick on the researched list: saves every researched berkas into the checklist with this one done.
     *
     * @param  string  $key  research_documents key.
     */
    public function tickDocument(string $key, ScholarshipTrackServiceInterface $tracks): void
    {
        $this->adopt($tracks, [$key]);
        $this->smallWin(__('Satu berkas beres, mantap!'));
    }

    /**
     * Save the researched list without ticks (the mentee has none of them yet).
     */
    public function saveDocuments(ScholarshipTrackServiceInterface $tracks): void
    {
        $this->adopt($tracks, []);
        $this->smallWin(__('Daftar berkas tersimpan. Centang satu-satu ya!'));
    }

    /**
     * First research of a scholarship nobody studied yet (called by the studying card on load).
     */
    public function runResearch(ScholarshipResearchServiceInterface $research): void
    {
        $scholarship = $this->application()->scholarship;

        if ($research->needsResearch($scholarship) && $research->research($scholarship)) {
            $this->dispatch('sfx', name: 'unlock');
            $this->smallWin(__('Checklist berkasnya udah siap!'));
            $this->dispatch('daftar-refresh');
        }
    }

    /**
     * Save the researched berkas, then let the AI study the selection steps when they are still missing.
     *
     * @param  array<int, string>  $have  Keys the mentee already has.
     */
    private function adopt(ScholarshipTrackServiceInterface $tracks, array $have): void
    {
        $application = $this->application();

        if (($application->scholarship->research_documents ?? []) === []) {
            return;
        }

        $tracks->adoptResearchDocuments($application, $have);
        $this->dispatch('sfx', name: 'check');

        $analysis = app(ScholarshipAnalysisServiceInterface::class);

        if ($analysis->isPending($application->scholarship)) {
            $analysis->analyze($application->scholarship);
        }

        $this->dispatch('daftar-refresh');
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
        $scholarship = $application->scholarship;
        $access = app(ApplicationAccessServiceInterface::class);
        $research = app(ScholarshipResearchServiceInterface::class);
        $deep = $access->can($user, $application, 'berkas_deep');

        $snapshot = app(JourneyServiceInterface::class)->snapshot($user);
        // Esai and tes are steps of their own on Daftar, so the "khusus" group is not repeated here.
        $items = array_values(array_filter(
            app(ScholarshipTrackServiceInterface::class)->berkas($application, $snapshot->profile_complete),
            fn (array $item): bool => $item['type'] !== 'khusus',
        ));
        // "Bukti prestasi" follows the story steps and is never counted, like the Daftar progress (pathSummaries()).
        $counted = array_filter($items, fn (array $item): bool => $item['id'] !== 'prestasi');
        $documents = $scholarship->research_documents ?? [];
        $has_list = collect($items)->contains(fn (array $item): bool => $item['type'] === 'unggah');

        return view('livewire.track.berkas', [
            'application' => $application,
            'scholarship' => $scholarship,
            'items' => $items,
            'has_list' => $has_list,
            'documents' => $has_list ? [] : $documents,
            'researching' => ! $has_list && $documents === [] && ($research->needsResearch($scholarship) || $research->isRunning($scholarship)),
            // Examples and details from the AI research of the scholarship, matched by label.
            'research' => collect($documents)->keyBy(fn (array $document): string => mb_strtolower(trim($document['name'])))->all(),
            // Shared example picture per kind of document (KTP, KK, rapor, ...), matched by the item label (Pro).
            'visuals' => $deep
                ? collect($items)->mapWithKeys(fn (array $item): array => [$item['id'] => app(DocumentExampleServiceInterface::class)->forName((string) $item['label'])])->all()
                : [],
            'ready' => count(array_filter($counted, fn (array $item): bool => $item['status'] === 'siap')),
            'total' => count($counted),
            'deep' => $deep,
            'can_setor' => $access->can($user, $application, 'checklist'),
        ]);
    }
}
