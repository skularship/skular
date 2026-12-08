<?php

namespace App\Livewire\Track;

use App\Contracts\ApplicationAccessServiceInterface;
use App\Contracts\DocumentExampleServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Contracts\ScholarshipAnalysisServiceInterface;
use App\Contracts\ScholarshipResearchServiceInterface;
use App\Contracts\ScholarshipTrackServiceInterface;
use App\Contracts\VaultServiceInterface;
use App\Exceptions\VaultException;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Livewire\Track\Concerns\LoadsOwnApplication;
use App\Models\ScholarshipApplication;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * The berkas checklist of one Jalur, shown inside the "Seleksi administrasi" dropdown of Daftar (2 halaman,
 * keputusan Farhan 2026-12-08: Info beasiswa + Langkah, no page hops). Before the mentee has a checklist it lists
 * the berkas the AI found on the official page (the first tick saves them all); after that every administrative
 * item is ticked right here, free for every plan (AGENTS rule 17), with "Siap otomatis" items from the profile.
 * Samples and format per berkas are Pro (berkas_deep). Ticking asks where the berkas is kept (keputusan Farhan
 * 2026-12-08): "Sudah kusimpan sendiri", or "Taruh di Skular" = uploaded right here into Setoran Berkas (Pro, or the
 * first plans.free.vault_files berkas on Gratis) or an earlier Setoran Berkas document, so the next scholarship can reuse it. Every change asks Daftar to redraw its
 * progress (event daftar-refresh).
 */
class Berkas extends Component
{
    use CelebratesSmallWins;
    use LoadsOwnApplication;
    use WithFileUploads;

    /**
     * The mentee's application.
     */
    #[Locked]
    public int $application_id = 0;

    /**
     * The file being put in Setoran Berkas for one item ("Taruh di Skular").
     *
     * @var TemporaryUploadedFile|null
     */
    public $upload = null;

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
     * Tick or untick one administrative item of this application (only the mentee's own items). Unticking an item
     * kept in Skular only detaches its Setoran Berkas document (the document stays in the vault).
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
     * Tick an item the mentee keeps on their own ("Sudah kusimpan sendiri").
     *
     * @param  int  $item_id  Checklist item id.
     */
    public function keepOwn(int $item_id, ScholarshipTrackServiceInterface $tracks): void
    {
        $tracks->keepChecklistItem($this->application(), $item_id, 'sendiri');
        $this->ticked();
    }

    /**
     * Tick an item with one of the mentee's earlier Setoran Berkas documents ("Taruh di Skular", reuse).
     *
     * @param  int  $item_id  Checklist item id.
     * @param  int  $document_id  One of the mentee's own vault documents.
     */
    public function useDocument(int $item_id, int $document_id, ScholarshipTrackServiceInterface $tracks): void
    {
        $tracks->keepChecklistItem($this->application(), $item_id, 'skular', $document_id);
        $this->ticked(__('Berkas dari Setoran Berkas terpasang!'));
    }

    /**
     * Put the uploaded file into Setoran Berkas under the item's name, then tick the item with it ("Taruh di Skular").
     *
     * @param  int  $item_id  Checklist item id.
     */
    public function storeUpload(int $item_id, VaultServiceInterface $vault, ScholarshipTrackServiceInterface $tracks): void
    {
        $item = $this->application()->checklistItems()->whereKey($item_id)->firstOrFail();

        $this->validate([
            'upload' => ['required', 'file', 'mimes:'.implode(',', (array) config('plans.vault.mimes')), 'max:'.(int) config('plans.vault.max_kb')],
        ], [
            'upload.required' => __('Pilih file dulu.'),
            'upload.mimes' => __('Format file harus PDF, JPG, PNG, DOC, atau DOCX.'),
            'upload.max' => __('Ukuran file maksimal :mb MB.', ['mb' => (int) config('plans.vault.max_kb') / 1024]),
        ]);

        $file = $this->upload;

        if (! $file instanceof UploadedFile) {
            return;
        }

        try {
            $document = $vault->store($this->mentee(), $file, $item->label);
        } catch (VaultException $exception) {
            $this->addError('upload', $exception->getMessage());

            return;
        }

        $this->reset('upload');
        $tracks->keepChecklistItem($this->application(), $item->id, 'skular', $document->id);
        $this->dispatch('sfx', name: 'upload');
        $this->ticked(__('Tersimpan di Skular. Beasiswa berikutnya tinggal pakai!'));
    }

    /**
     * Celebrate a ticked berkas and ask Daftar to redraw.
     */
    private function ticked(?string $message = null): void
    {
        $this->dispatch('sfx', name: 'check');
        $this->smallWin($message ?? __('Satu berkas beres, mantap!'));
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
        $offer_store = (bool) config('pricing.enabled');
        $free_left = app(VaultServiceInterface::class)->freeSlotsLeft($user);

        $snapshot = app(JourneyServiceInterface::class)->snapshot($user);
        // Esai and tes are steps of their own on Daftar, so the "khusus" group is not repeated here.
        $items = array_values(array_filter(
            app(ScholarshipTrackServiceInterface::class)->berkas($application, $snapshot->profile_complete),
            fn (array $item): bool => $item['type'] !== 'khusus',
        ));
        $documents = $scholarship->research_documents ?? [];
        // Keputusan Farhan 2026-12-08: optional berkas and the ones that are only a guess (no source, not checked by
        // the team) go to the bottom, folded, and are not counted in "N dari M siap".
        $uncertain = collect($documents)
            ->filter(fn (array $document): bool => ! ($document['required'] ?? true) || (blank($document['source_url'] ?? null) && ! ($document['verified'] ?? false)))
            ->map(fn (array $document): string => mb_strtolower(trim($document['name'])))
            ->all();
        $optional_items = array_values(array_filter($items, fn (array $item): bool => $item['type'] === 'unggah' && in_array(mb_strtolower(trim((string) $item['label'])), $uncertain, true)));
        $items = array_values(array_filter($items, fn (array $item): bool => ! in_array($item, $optional_items, true)));
        // "Bukti prestasi" follows the story steps and is never counted, like the Daftar progress (pathSummaries()).
        $counted = array_filter($items, fn (array $item): bool => $item['id'] !== 'prestasi');
        // Before the list exists: the sure berkas first, the guesses last (same rule).
        $documents = collect($documents)->sortBy(fn (array $document): int => in_array(mb_strtolower(trim($document['name'])), $uncertain, true) ? 1 : 0)->values()->all();
        $has_list = collect([...$items, ...$optional_items])->contains(fn (array $item): bool => $item['type'] === 'unggah');

        return view('livewire.track.berkas', [
            'application' => $application,
            'scholarship' => $scholarship,
            'items' => $items,
            'optional_items' => $optional_items,
            'uncertain' => $uncertain,
            'has_list' => $has_list,
            'documents' => $has_list ? [] : $documents,
            'researching' => ! $has_list && $documents === [] && ($research->needsResearch($scholarship) || $research->isRunning($scholarship)),
            // Examples and details from the AI research of the scholarship, matched by label.
            'research' => collect($documents)->keyBy(fn (array $document): string => mb_strtolower(trim($document['name'])))->all(),
            // Shared example picture per kind of document (KTP, KK, rapor, ...), matched by the item label (Pro).
            'visuals' => $deep
                ? collect([...$items, ...$optional_items])->mapWithKeys(fn (array $item): array => [$item['id'] => app(DocumentExampleServiceInterface::class)->forName((string) $item['label'])])->all()
                : [],
            'ready' => count(array_filter($counted, fn (array $item): bool => $item['status'] === 'siap')),
            'total' => count($counted),
            'deep' => $deep,
            // Where each ticked item is kept, and the mentee's Setoran Berkas documents to reuse (reuse is free on every
            // plan; storing a new one is Pro, or one of the plans.free.vault_files free slots, keputusan Farhan 2026-12-08).
            'kept' => $application->checklistItems()->with('document:id,title')->get(['id', 'is_done', 'kept_in', 'vault_document_id'])->keyBy('id'),
            'offer_store' => $offer_store,
            'can_store' => $offer_store && ($free_left === null || $free_left > 0),
            'free_left' => $free_left,
            'vault_documents' => $offer_store ? $user->vaultDocuments()->latest('id')->get(['id', 'title']) : collect(),
        ]);
    }
}
