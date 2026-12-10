<?php

namespace App\Livewire\Vault;

use App\Contracts\EntitlementServiceInterface;
use App\Contracts\VaultServiceInterface;
use App\Exceptions\VaultException;
use App\Models\User;
use App\Models\VaultDocument;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * "Setoran Berkas" (the Vault, renamed in revisi 2026-12-06): private storage for application documents, organised
 * around what the mentee's scholarships still ask for ("Yang lagi ditagih"): deposit once, reuse in every checklist.
 * Pro can add files; Gratis gets plans.free.vault_files documents free (keputusan Farhan 2026-12-08, B), then sees
 * the upload locked with an upgrade button. Every plan can still download and delete what is already there.
 */
#[Title('Setoran Berkas')]
class Index extends Component
{
    use WithFileUploads;

    /** @var TemporaryUploadedFile|null */
    public $file;

    public string $title = '';

    /**
     * Hide the page while Premium is switched off.
     */
    public function mount(): void
    {
        abort_unless(config('pricing.enabled'), 404);
    }

    /**
     * Validate and store the chosen file in the vault.
     */
    public function save(VaultServiceInterface $vault): void
    {
        $user = $this->user();

        $this->validate([
            'title' => ['required', 'string', 'max:120'],
            'file' => ['required', 'file', 'mimes:'.implode(',', (array) config('plans.vault.mimes')), 'max:'.(int) config('plans.vault.max_kb')],
        ], [
            'title.required' => __('Beri nama dokumen dulu.'),
            'file.required' => __('Pilih file dulu.'),
            'file.mimes' => __('Format file harus PDF, JPG, PNG, DOC, atau DOCX.'),
            'file.max' => __('Ukuran file maksimal :mb MB.', ['mb' => (int) config('plans.vault.max_kb') / 1024]),
        ]);

        try {
            $vault->store($user, $this->file, $this->title);
        } catch (VaultException $exception) {
            $this->addError('file', $exception->getMessage());

            return;
        }

        $this->reset('file', 'title');
        $this->dispatch('sfx', name: 'upload');
        $this->dispatch('small-win', text: __('Berkas tersetor! Tinggal tempel di checklist tiap beasiswa.'));
    }

    /**
     * Delete one of the mentee's own documents.
     */
    public function delete(int $document_id, VaultServiceInterface $vault): void
    {
        $document = VaultDocument::query()->where('user_id', $this->user()->id)->findOrFail($document_id);

        $vault->delete($document);
    }

    /**
     * Render the vault and the mentee's scholarships (links to their checklists).
     *
     * @return View The livewire.vault.index view.
     */
    public function render(EntitlementServiceInterface $entitlements, VaultServiceInterface $vault): View
    {
        $user = $this->user();
        $applications = $user->scholarshipApplications()->with(['scholarship', 'checklistItems'])->orderByDesc('is_primary')->orderBy('id')->get();
        $items = $applications->flatMap(fn ($application) => $application->checklistItems);

        // What the scholarships still ask for: open items grouped by label, with the scholarships that need them.
        $wanted = [];

        foreach ($applications as $application) {
            foreach ($application->checklistItems as $item) {
                if ($item->is_done || $item->vault_document_id !== null) {
                    continue;
                }

                $key = mb_strtolower(trim($item->label));
                $wanted[$key] ??= ['label' => $item->label, 'scholarships' => []];
                $wanted[$key]['scholarships'][] = $application->scholarship->scholarship_name;
            }
        }

        $free_left = $vault->freeSlotsLeft($user);

        uasort($wanted, fn (array $a, array $b): int => count($b['scholarships']) <=> count($a['scholarships']));

        return view('livewire.vault.index', [
            // Pro, or Gratis with free slots left (plans.free.vault_files, keputusan Farhan 2026-12-08).
            'is_pro' => $entitlements->can($user, 'vault'),
            'free_left' => $free_left,
            'can_upload' => $free_left === null || $free_left > 0,
            'free_files' => (int) config('plans.free.vault_files'),
            'documents' => $user->vaultDocuments()->latest('id')->get(),
            'applications' => $applications,
            'wanted' => array_slice(array_values($wanted), 0, 12),
            'usage' => $items->whereNotNull('vault_document_id')->countBy('vault_document_id')->all(),
            'max_files' => (int) config('plans.vault.max_files'),
        ]);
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
