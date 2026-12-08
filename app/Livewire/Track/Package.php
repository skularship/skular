<?php

namespace App\Livewire\Track;

use App\Contracts\ApplicationAccessServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Contracts\PackageExportServiceInterface;
use App\Contracts\ScholarshipTrackServiceInterface;
use App\Contracts\StepAnalyticsServiceInterface;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Paket Daftar (/jalur/{application}/paket, revisi 2026-12-06 malam, "export hasilnya"): everything the mentee made
 * for one scholarship on one page: each part ready to copy, everything as one .zip (uploaded berkas + texts), or
 * saved as PDF (print).
 * Also shows what carries over to the next scholarship. Only the mentee's own data; the essay text only when the
 * essay is open for them (plans.*.essay), otherwise a lock with the way to open it.
 */
#[Title('Paket Daftar')]
class Package extends Component
{
    use CelebratesSmallWins;

    /**
     * The mentee's application.
     */
    #[Locked]
    public int $application_id = 0;

    /**
     * Shown inside its Daftar step sheet (P3 2026-12-08, objektif 1): no back link, "Tandai sudah kirim" opens the Kirim
     * step on the same page.
     */
    #[Locked]
    public bool $inline = false;

    /**
     * Open the package; other mentees' applications are 404.
     *
     * @param  ScholarshipApplication  $application  Route model.
     */
    public function mount(ScholarshipApplication $application): void
    {
        abort_unless($application->user_id === $this->user()->id, 404);

        $this->application_id = $application->id;
    }

    /**
     * Mark the package as exported (first copy, download or print), which finishes the "Ambil Paket Daftarmu" step.
     */
    public function markExported(): void
    {
        $application = $this->application();
        app(StepAnalyticsServiceInterface::class)->record($this->user(), $application->id, 'export', 'export');

        if ($application->exported_at === null) {
            $application->forceFill(['exported_at' => now()])->save();
            $this->dispatch('daftar-refresh');
            $this->smallWin(__('Paketmu siap dibawa ke situs resmi!'));
        }
    }

    /**
     * Download the package as one .zip (keputusan Farhan 2026-12-08, revisi malam: "isi .zip berkas yang pernah
     * diunggah, bukan .txt"): the files the mentee uploaded (this scholarship's berkas first, then the rest of Setoran
     * Berkas) plus the essay as a Word .docx. Nothing uploaded and no essay yet = a nudge instead of an empty zip.
     */
    public function download(PackageExportServiceInterface $export): ?StreamedResponse
    {
        $data = $this->package();
        $documents = $data['needs_essay'] && $data['essay'] !== '' ? ['Esai' => $data['essay']."\n"] : [];
        $zip = $export->zip($this->application(), $documents);

        if ($zip['files'] === 0 && $documents === []) {
            @unlink($zip['path']);
            $this->dispatch('toast', variant: 'info', text: __('Belum ada berkas yang kamu unggah. Taruh berkasmu di langkah Persiapkan Berkasnya dulu ya.'));

            return null;
        }

        $this->markExported();
        $name = 'paket-daftar-'.Str::slug($data['scholarship']->scholarship_name).'.zip';

        return response()->streamDownload(function () use ($zip): void {
            readfile($zip['path']);
            @unlink($zip['path']);
        }, $name, ['Content-Type' => 'application/zip']);
    }

    /**
     * Render the package.
     */
    public function render(): View
    {
        return view('livewire.track.package', [...$this->package(), 'plain' => $this->plainText()]);
    }

    /**
     * Collect the package for the view and the text download.
     *
     * @return array<string, mixed>
     */
    private function package(): array
    {
        $user = $this->user();
        $application = $this->application();
        $scholarship = $application->scholarship;
        $tracks = app(ScholarshipTrackServiceInterface::class);
        $snapshot = app(JourneyServiceInterface::class)->snapshot($user);
        $essay_open = app(ApplicationAccessServiceInterface::class)->can($user, $application, 'essay');

        $saved_blocks = $tracks->essayBlocks($application);
        $blocks = collect((array) config('journey.essay.blocks', []))
            ->map(fn (array $block, string $key): array => [
                'title' => (string) ($block['title'] ?? $key),
                'body' => trim((string) (($saved_blocks[$key] ?? null)?->body)),
            ])
            ->filter(fn (array $block): bool => $block['body'] !== '')
            ->values()
            ->all();

        $essay = $application->essay_mode === 'canvas' && filled($application->essay_canvas)
            ? trim((string) $application->essay_canvas)
            : implode("\n\n", array_column($blocks, 'body'));

        $berkas = $tracks->berkas($application, $snapshot->profile_complete);
        $needs = $scholarship->selectionNeeds();

        return [
            'application' => $application,
            'scholarship' => $scholarship,
            // Keputusan Farhan 2026-12-08 (Esai di KIP-K): the written stages decide, not the default-on flags.
            'needs_essay' => $needs['esai'],
            'essay_open' => $essay_open,
            'essay' => $essay_open ? $essay : '',
            'essay_words' => $essay === '' ? 0 : str_word_count(preg_replace('/[^\pL\pN\s]/u', ' ', $essay) ?? ''),
            'berkas' => $berkas,
            'berkas_ready' => count(array_filter($berkas, fn (array $item): bool => $item['status'] === 'siap')),
            'test_score' => $application->test_score,
            'needs_test' => $needs['tes'],
            'champions' => $snapshot->champions->map(fn ($experience): array => [
                'name' => (string) $experience->name,
                'role' => (string) $experience->role,
                'year' => (string) $experience->year,
            ])->all(),
            'benang_merah' => trim((string) ($snapshot->answers['benang_merah'] ?? '')),
            'arah' => trim((string) ($snapshot->answers['arah.kalimat'] ?? '')),
            'exported' => $application->exported_at !== null,
        ];
    }

    /**
     * The package as plain text.
     */
    private function plainText(): string
    {
        $data = $this->package();
        $lines = [
            'PAKET DAFTAR: '.$data['scholarship']->scholarship_name,
            'File berkas yang sudah kamu lampirkan ada di folder Berkas.',
            'Dibuat di Skular. Daftar tetap lewat situs resmi'.($data['scholarship']->link ? ': '.$data['scholarship']->link : '.'),
            '',
        ];

        if ($data['needs_essay'] && $data['essay'] !== '') {
            $lines = [...$lines, '== ESAI ==', $data['essay'], ''];
        }

        $lines[] = '== BERKAS ==';

        foreach ($data['berkas'] as $item) {
            $lines[] = ($item['status'] === 'siap' ? '[x] ' : '[ ] ').$item['label'];
        }

        if ($data['needs_test']) {
            $lines = [...$lines, '', '== SKOR TES ==', $data['test_score'] ?: '-'];
        }

        if ($data['benang_merah'] !== '' || $data['arah'] !== '') {
            $lines = [...$lines, '', '== BENANG MERAH & ARAH ==', $data['benang_merah'], $data['arah']];
        }

        if ($data['champions'] !== []) {
            $lines = [...$lines, '', '== CERITA JAGOAN =='];

            foreach ($data['champions'] as $story) {
                $lines[] = '- '.$story['name'].' ('.$story['role'].', '.$story['year'].')';
            }
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * The mentee's application with its scholarship.
     */
    private function application(): ScholarshipApplication
    {
        return ScholarshipApplication::query()
            ->with('scholarship')
            ->where('user_id', $this->user()->id)
            ->findOrFail($this->application_id);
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
