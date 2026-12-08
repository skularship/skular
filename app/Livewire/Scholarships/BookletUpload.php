<?php

namespace App\Livewire\Scholarships;

use App\Contracts\ScholarshipBookletServiceInterface;
use App\Contracts\ScholarshipResearchServiceInterface;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Models\Scholarship;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * "Bantu cari booklet-nya" (keputusan Farhan 2026-12-08 malam): when the AI found no booklet and so cannot build the
 * selection steps or the berkas, a mentee can upload last year's booklet (PDF) and the system reads it. Shown on Info
 * beasiswa and inside the Daftar selection step. The upload is checked (PDF that names this scholarship) by
 * ScholarshipBookletServiceInterface; the research then runs after the response.
 */
class BookletUpload extends Component
{
    use CelebratesSmallWins;
    use WithFileUploads;

    /**
     * The scholarship the booklet is for.
     */
    #[Locked]
    public int $scholarship_id = 0;

    /**
     * Compact look inside a Daftar step.
     */
    #[Locked]
    public bool $compact = false;

    /**
     * The uploaded PDF.
     */
    public ?TemporaryUploadedFile $booklet = null;

    /**
     * Whether this mentee just sent a booklet that is being read.
     */
    public bool $sent = false;

    /**
     * @param  Scholarship  $scholarship  The scholarship.
     */
    public function mount(Scholarship $scholarship, bool $compact = false): void
    {
        $this->scholarship_id = $scholarship->id;
        $this->compact = $compact;
    }

    /**
     * Read the uploaded booklet, then let the research use it (after the response, so the mentee never waits).
     */
    public function save(ScholarshipBookletServiceInterface $booklets): void
    {
        $this->validate(
            ['booklet' => ['required', 'file', 'mimes:pdf', 'max:'.(int) round((int) config('ai.scholarship_research.deep.booklet_max_bytes', 15000000) / 1024)]],
            ['booklet.mimes' => __('Unggah file PDF ya.'), 'booklet.max' => __('File-nya kegedean. Maks 15 MB ya.'), 'booklet.required' => __('Pilih file PDF booklet-nya dulu ya.')],
        );

        $scholarship = Scholarship::query()->findOrFail($this->scholarship_id);
        $file = $this->booklet;
        abort_unless($file instanceof TemporaryUploadedFile, 422);

        // The box only shows while help is needed; the server checks again so a stale page cannot keep starting
        // paid research runs once a booklet is already there.
        if (! $booklets->needsHelp($scholarship)) {
            $this->reset('booklet');
            $this->sent = true;

            return;
        }

        try {
            $booklet = $booklets->upload($scholarship, $this->user(), $file);
        } catch (ValidationException $exception) {
            $this->addError('booklet', (string) collect($exception->errors())->flatten()->first());

            return;
        }

        $this->reset('booklet');
        $this->sent = true;
        $id = $scholarship->id;

        // Only a booklet that is now the one research reads starts a run (an older year changes nothing).
        if ($booklets->current($scholarship)?->id !== $booklet->id) {
            $this->smallWin(__('Makasih! Booklet-nya sudah kami simpan.'));

            return;
        }

        dispatch(function () use ($id): void {
            $scholarship = Scholarship::query()->find($id);

            if ($scholarship instanceof Scholarship) {
                app(ScholarshipResearchServiceInterface::class)->research($scholarship, force: true);
            }
        })->afterResponse();

        $this->dispatch('sfx', name: 'upload');
        $this->smallWin(__('Makasih! Booklet-nya lagi dibaca.'));
    }

    /**
     * Render the upload card.
     */
    public function render(): View
    {
        $scholarship = Scholarship::query()->findOrFail($this->scholarship_id);
        $year = CarbonImmutable::now()->year - 1;

        return view('livewire.scholarships.booklet-upload', [
            'scholarship' => $scholarship,
            'year' => $year,
            'search_url' => 'https://www.google.com/search?q='.rawurlencode('booklet beasiswa '.$scholarship->scholarship_name.' '.$year.' filetype:pdf'),
        ]);
    }

    /**
     * The signed-in mentee.
     */
    private function user(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
