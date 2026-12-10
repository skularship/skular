<?php

namespace App\Services;

use App\Contracts\CvServiceInterface;
use App\Contracts\DataHomeServiceInterface;
use App\Contracts\EntitlementServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipStep;
use App\Models\User;

/**
 * Builds "Rumah Data": what the mentee has stored once (Profil Diri, bank cerita, CV, Setoran Berkas, skor tes) and
 * how many chosen scholarships use it. Read only, a fixed number of queries, never another mentee's data.
 */
class DataHomeService implements DataHomeServiceInterface
{
    public function __construct(
        private readonly ScholarshipApplicationServiceInterface $applications,
        private readonly JourneyServiceInterface $journey,
        private readonly CvServiceInterface $cv,
        private readonly EntitlementServiceInterface $entitlements,
    ) {}

    /**
     * The data items of one mentee, in the order they matter for applying.
     *
     * @param  User  $user  The signed-in mentee; only their own data is read.
     * @return array<int, array{key: string, title: string, note: string, status: string, used_by: int, url: string, icon: string, grad: string}> Status: siap | sebagian | kosong | pro.
     */
    public function items(User $user): array
    {
        $applications = $this->applications->orderedApplications($user);
        $snapshot = $this->journey->snapshot($user, $applications);
        $picked = $applications->count();
        $min = max(1, (int) config('journey.min_experiences', 5));
        $jagoan_min = max(1, (int) config('journey.jagoan_min', 3));

        // Langkah v2: a stage the team/AI wrote always counts, even when its fallback flag is off (one query).
        $written = ScholarshipStep::query()
            ->whereIn('scholarship_id', $applications->pluck('scholarship_id')->filter()->unique()->values())
            ->get(['scholarship_id', 'kind', 'title', 'after_submit'])
            ->groupBy('scholarship_id')
            // Keyed by the Daftar step (a selection test is not a language score, revisi 2026-12-09).
            ->map(fn ($steps): array => $steps->map(fn (ScholarshipStep $step): string => $step->pathKey())->unique()->values()->all());
        $has = fn (ScholarshipApplication $application, string $kind): bool => in_array($kind, $written->get($application->scholarship_id, []), true);

        $needs_story = $applications->filter(fn (ScholarshipApplication $application): bool => $application->scholarship->needsStory()
            || $has($application, 'esai') || $has($application, 'wawancara'));
        $needs_test = $applications->filter(fn (ScholarshipApplication $application): bool => $application->scholarship->selectionNeeds($written->get($application->scholarship_id, []))['tes']
            || $has($application, 'tes'));
        $scores = $applications->pluck('test_score')->filter(fn ($score): bool => filled($score))->unique()->values();

        $items = [
            [
                'key' => 'profil',
                'title' => __('Profil Diri'),
                'note' => __('Jenjang, IPK, usia, dan target studimu'),
                'status' => $user->hasCompletedProfile() ? 'siap' : 'kosong',
                'used_by' => $picked,
                'url' => route('profiling'),
                'icon' => 'user-circle',
                'grad' => 'sk-grad-sunrise',
            ],
            [
                'key' => 'cerita',
                'title' => __('Bank cerita'),
                'note' => __(':count cerita lengkap, :jagoan jagoan', ['count' => $snapshot->complete_count, 'jagoan' => $snapshot->champions->count()]),
                'status' => match (true) {
                    $snapshot->complete_count >= $min && $snapshot->champions->count() >= $jagoan_min => 'siap',
                    $snapshot->complete_count > 0 || $snapshot->experiences->isNotEmpty() => 'sebagian',
                    default => 'kosong',
                },
                'used_by' => $needs_story->count(),
                'url' => route('journey.index'),
                'icon' => 'book-open',
                'grad' => 'sk-grad-coral',
            ],
            [
                'key' => 'cv',
                'title' => __('CV Saya'),
                'note' => __('Data diri rapi dalam satu halaman'),
                // The CV header is built from Profil Diri; the old module sections are extra, never required.
                'status' => $user->hasCompletedProfile() ? 'siap' : ($this->cv->sections($user)->isNotEmpty() ? 'sebagian' : 'kosong'),
                'used_by' => 0,
                'url' => route('cv.show'),
                'icon' => 'document-text',
                'grad' => 'sk-grad-ocean',
            ],
        ];

        // Setoran Berkas lives behind the Premium switch, like its own page.
        if (config('pricing.enabled')) {
            $documents = $user->vaultDocuments()->count();

            $items[] = [
                'key' => 'berkas',
                'title' => __('Setoran Berkas'),
                'note' => $documents > 0 ? __(':count berkas tersimpan', ['count' => $documents]) : __('Setor sekali, dipakai di semua beasiswa'),
                'status' => match (true) {
                    // Gratis has plans.free.vault_files free slots (keputusan Farhan 2026-12-08), so Pro only when none.
                    $documents === 0 && (int) config('plans.free.vault_files') <= 0 && ! $this->entitlements->can($user, 'vault') => 'pro',
                    $documents > 0 => 'siap',
                    default => 'kosong',
                },
                'used_by' => $picked,
                'url' => route('vault.index'),
                'icon' => 'folder',
                'grad' => 'sk-grad-leaf',
            ];
        }

        // Language scores only matter once a chosen scholarship asks for a test or a score was saved.
        if ($needs_test->isNotEmpty() || $scores->isNotEmpty()) {
            $target = $needs_test->first() ?? $applications->first(fn (ScholarshipApplication $application): bool => filled($application->test_score));

            $items[] = [
                'key' => 'skor',
                'title' => __('Skor tes bahasa'),
                'note' => $scores->isNotEmpty() ? (string) $scores->implode(', ') : __('Belum ada skor tercatat'),
                'status' => match (true) {
                    $scores->isEmpty() => 'kosong',
                    $needs_test->every(fn (ScholarshipApplication $application): bool => filled($application->test_score)) => 'siap',
                    default => 'sebagian',
                },
                'used_by' => $needs_test->count(),
                'url' => $target instanceof ScholarshipApplication ? route('jalur.tes', $target) : route('practice.index'),
                'icon' => 'language',
                'grad' => 'sk-grad-mist',
            ];
        }

        return $items;
    }
}
