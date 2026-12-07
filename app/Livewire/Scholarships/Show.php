<?php

namespace App\Livewire\Scholarships;

use App\Contracts\ActivityTrackerInterface;
use App\Contracts\DocumentExampleServiceInterface;
use App\Contracts\ScholarshipAnalysisServiceInterface;
use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Contracts\ScholarshipLogoServiceInterface;
use App\Contracts\ScholarshipMatchingServiceInterface;
use App\Contracts\ScholarshipReportServiceInterface;
use App\Contracts\ScholarshipResearchServiceInterface;
use App\Data\UserProfileData;
use App\Enums\ActivityName;
use App\Enums\EducationLevel;
use App\Enums\ReportedField;
use App\Enums\ScholarshipStatus;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Public-to-mentees detail page for a single scholarship: data, adding it to the selection, and the
 * "Informasi Tidak Akurat?" report form. Revisi 2026-12-06: the AI first studies the berkas list from the official
 * source (shared by every mentee, refresh once a week, reports read by the AI and escalated to the team when still
 * wrong); the mentee ticks what they already have and saves it, and only then the AI studies the selection steps.
 * The match with the profile shows after "Cocokkan dengan profilku".
 */
#[Title('Detail Beasiswa')]
class Show extends Component
{
    use CelebratesSmallWins;

    public Scholarship $scholarship;

    /**
     * Keys of the researched documents the mentee already has.
     *
     * @var array<int, string>
     */
    public array $have = [];

    /**
     * Whether the mentee asked to see the match with their profile.
     */
    public bool $show_match = false;

    /**
     * Whether the report was just sent (the page then guides to "Refresh").
     */
    public bool $report_sent = false;

    /**
     * Whether the "Informasi Tidak Akurat?" modal is open.
     */
    public bool $show_report_modal = false;

    /**
     * Reported part of the page (ReportedField value).
     */
    public string $report_field = '';

    /**
     * What the mentee believes is correct.
     */
    public string $report_suggested_value = '';

    /**
     * Optional evidence link, stored for admins only.
     */
    public string $report_source_url = '';

    /**
     * Optional extra note.
     */
    public string $report_note = '';

    /**
     * Send an "Informasi Tidak Akurat?" report for this scholarship.
     *
     * Validation, sanitising and the anti-spam limits all live in the
     * service, so a crafted request cannot skip them.
     */
    public function submitReport(ScholarshipReportServiceInterface $report_service): void
    {
        /** @var User $user */
        $user = Auth::user();

        try {
            $report_service->submit($user, $this->scholarship, [
                'field' => $this->report_field,
                'suggested_value' => $this->report_suggested_value,
                'source_url' => $this->report_source_url,
                'note' => $this->report_note,
            ]);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $key => $messages) {
                $this->addError($key === 'report' ? 'report' : 'report_'.$key, $messages[0]);
            }

            return;
        }

        $this->reset('report_field', 'report_suggested_value', 'report_source_url', 'report_note', 'show_report_modal');
        $this->resetErrorBag();
        $this->report_sent = true;

        $this->dispatch('toast', variant: 'success', text: __('Makasih! Sekarang tekan "Refresh info" biar AI baca laporanmu.'));
    }

    /**
     * Revisi 2026-12-06: look for a missing logo once the page is on screen (wire:init), so the banner shows it on
     * this visit; the service limits tries per scholarship.
     */
    public function loadLogo(ScholarshipLogoServiceInterface $logos): void
    {
        if (filled($this->scholarship->logo_path)) {
            $this->skipRender();

            return;
        }

        if ($logos->ensure($this->scholarship)) {
            $this->scholarship->refresh();
        } else {
            $this->skipRender();
        }
    }

    /**
     * First research of a scholarship nobody studied yet (called by the studying card on load).
     */
    public function runResearch(ScholarshipResearchServiceInterface $research): void
    {
        if (! $research->needsResearch($this->scholarship)) {
            return;
        }

        if ($research->research($this->scholarship)) {
            $this->scholarship->refresh();
            $this->dispatch('sfx', name: 'unlock');
            $this->smallWin(__('Checklist berkasnya udah siap!'));
        }
    }

    /**
     * Refresh the research: once a week per scholarship for everyone, or once more for a mentee whose report the AI
     * has not read yet. The AI reads every pending report.
     */
    public function refreshResearch(ScholarshipResearchServiceInterface $research): void
    {
        /** @var User $user */
        $user = Auth::user();

        if (! $research->canRefresh($this->scholarship, $user)) {
            $next = $research->nextRefreshAt($this->scholarship);
            $this->dispatch('toast', variant: 'info', text: $next === null
                ? __('Lagi di-refresh, tunggu bentar ya.')
                : __('Info ini baru di-refresh. Refresh lagi bisa :date.', ['date' => CarbonImmutable::instance($next)->translatedFormat('d M Y')]));

            return;
        }

        if (! $research->research($this->scholarship, true)) {
            $this->dispatch('toast', variant: 'warning', text: __('Refresh-nya belum berhasil. Coba lagi beberapa menit lagi ya.'));

            return;
        }

        $this->scholarship->refresh();
        $this->report_sent = false;
        $this->dispatch('sfx', name: 'success');
        $this->smallWin(__('Info terbaru udah masuk, makasih udah bantu yang lain!'));
    }

    /**
     * Save the berkas checklist: puts the scholarship in Pilihanku when needed (plan cap checked by the service),
     * adds every researched document to the application's checklist (ticked = already have), and lets the AI study
     * the selection steps next.
     */
    public function saveDocuments(
        ScholarshipApplicationServiceInterface $application_service,
        ScholarshipAnalysisServiceInterface $analysis,
    ): void {
        /** @var User $user */
        $user = Auth::user();
        $documents = $this->scholarship->research_documents ?? [];

        if ($documents === []) {
            return;
        }

        $application = $this->application($user);

        if (! $application instanceof ScholarshipApplication) {
            $this->addToSelection($application_service);
            $application = $this->application($user);

            if (! $application instanceof ScholarshipApplication) {
                return;
            }
        }

        $keys = array_column($documents, 'key');
        $have = array_values(array_intersect($keys, array_map('strval', $this->have)));

        DB::transaction(function () use ($application, $documents, $have): void {
            $existing = $application->checklistItems()->get()->keyBy(fn ($item): string => mb_strtolower(trim($item->label)));
            $position = (int) $application->checklistItems()->max('position');

            foreach ($documents as $document) {
                $label = mb_substr($document['name'], 0, 160);
                $is_done = in_array($document['key'], $have, true);
                $item = $existing->get(mb_strtolower(trim($label)));

                if ($item === null) {
                    $application->checklistItems()->create(['label' => $label, 'is_done' => $is_done, 'position' => ++$position]);
                } elseif ($is_done && ! $item->is_done) {
                    // Only ever ticks: an item the mentee already ticked is never unticked from here.
                    $item->forceFill(['is_done' => true])->save();
                }
            }

            $application->forceFill(['documents_confirmed_at' => CarbonImmutable::now()])->save();
        });

        $this->dispatch('sfx', name: 'check');
        $this->smallWin(__('Checklist berkas tersimpan. Gas ke langkah berikutnya!'));

        // The steps come after the berkas (revisi 2026-12-06). A closed tab does not stop it.
        if ($analysis->isPending($this->scholarship)) {
            $analysis->analyze($this->scholarship);
            $this->scholarship->refresh();
        }
    }

    /**
     * "Aku sudah baca syaratnya": finishes the "Cek Kecocokan" step of this scholarship's path (Langkah v2) for a
     * mentee without a finished profile. Only for a scholarship the mentee picked; the first tap counts.
     */
    public function markRequirementsRead(ScholarshipApplicationServiceInterface $application_service): void
    {
        /** @var User $user */
        $user = Auth::user();
        $application = $this->application($user);

        if ($application instanceof ScholarshipApplication && $application_service->markRequirementsChecked($user, $application)) {
            $this->dispatch('sfx', name: 'success');
            $this->dispatch('small-win', text: __('Syarat beres dicek. Lanjut siapin berkasnya!'));
        }
    }

    /**
     * Show the match with the profile (after the matching animation in the browser). For a picked scholarship this
     * also finishes its "Cek Kecocokan" step (Langkah v2).
     */
    public function checkMatch(ScholarshipApplicationServiceInterface $application_service): void
    {
        $this->show_match = true;

        /** @var User $user */
        $user = Auth::user();
        $application = $this->application($user);

        if ($application instanceof ScholarshipApplication) {
            $application_service->markRequirementsChecked($user, $application);
        }
    }

    /**
     * Show one scholarship; draft and archived scholarships return 404.
     *
     * @param  Scholarship  $scholarship  Route-bound scholarship.
     */
    public function mount(Scholarship $scholarship, ActivityTrackerInterface $tracker): void
    {
        // Draft and archived scholarships are not mentee-facing.
        if (! in_array($scholarship->status, ScholarshipStatus::publiclyVisible(), true)) {
            abort(404);
        }

        $this->scholarship = $scholarship->loadMissing('cluster');

        /** @var User $user */
        $user = Auth::user();
        $application = $this->application($user);

        if ($application instanceof ScholarshipApplication) {
            $done = $application->checklistItems()->where('is_done', true)->pluck('label')->map(fn (string $label): string => mb_strtolower(trim($label)))->all();

            foreach ($scholarship->research_documents ?? [] as $document) {
                if (in_array(mb_strtolower(trim($document['name'])), $done, true)) {
                    $this->have[] = $document['key'];
                }
            }
        }

        $tracker->track(ActivityName::ScholarshipOpened, ['scholarship_id' => $scholarship->id]);
    }

    /**
     * Add the scholarship to the mentee's preparation list.
     *
     * The cap and the open window are re-checked server-side by the service,
     * so a manipulated request can never bypass them.
     */
    public function addToSelection(ScholarshipApplicationServiceInterface $application_service): void
    {
        /** @var User $user */
        $user = Auth::user();

        if ($this->application($user) instanceof ScholarshipApplication) {
            $this->dispatch('toast', variant: 'info', text: __('Beasiswa ini sudah ada di daftarmu.'));

            return;
        }

        if ($this->select($user, $application_service)) {
            $this->dispatch('toast', variant: 'success', text: __('Beasiswa berhasil ditambahkan ke daftar persiapanmu.'));
        }
    }

    /**
     * "Pelajari" (revisi 2026-12-05): tick the scholarship into Pilihanku when it is not there yet, make it the
     * scholarship Daftar draws the path for, and open its steps. The cap and open window are checked as above.
     */
    public function study(ScholarshipApplicationServiceInterface $application_service): void
    {
        /** @var User $user */
        $user = Auth::user();

        if (! $this->application($user) instanceof ScholarshipApplication && ! $this->select($user, $application_service)) {
            return;
        }

        $application = $this->application($user);

        if (! $application instanceof ScholarshipApplication) {
            return;
        }

        $application_service->setPrimary($user, $application);
        $this->smallWin(__('Yuk mulai langkahnya!'));
        $this->redirectRoute('dashboard', navigate: true);
    }

    /**
     * Add this scholarship to the selection after the server-side checks; errors land on "selection".
     *
     * @return bool Whether it was added.
     */
    private function select(User $user, ScholarshipApplicationServiceInterface $application_service): bool
    {
        if (! $this->scholarship->isOpen()) {
            $this->addError('selection', __('Pendaftaran beasiswa ini sudah ditutup.'));

            return false;
        }

        if ($application_service->hasReachedLimit($user)) {
            $this->addError('selection', __('Kamu hanya boleh memilih maksimal :count beasiswa.', [
                'count' => $application_service->maxSelections($user),
            ]));

            return false;
        }

        $added = $application_service->select($user, [$this->scholarship->id]);

        if ($added === 0) {
            $this->addError('selection', __('Beasiswa ini tidak bisa ditambahkan saat ini.'));

            return false;
        }

        app(ActivityTrackerInterface::class)->track(ActivityName::ScholarshipsSelected, [
            'count' => $added,
            'from' => 'detail',
        ], $user);

        return true;
    }

    /**
     * Render the scholarship detail page (route scholarships.show).
     *
     * @return View The livewire.scholarships.show view.
     */
    public function render(
        ScholarshipApplicationServiceInterface $application_service,
        ScholarshipMatchingServiceInterface $matching_service,
        ScholarshipResearchServiceInterface $research,
        ScholarshipAnalysisServiceInterface $analysis,
        DocumentExampleServiceInterface $examples,
    ): View {
        /** @var User $user */
        $user = Auth::user();

        // The match label and reasons only make sense once the mentee finished profiling. Revisi 2026-12-05: computed with
        // the page (rule-based, no AI) and revealed in the browser after the short animation; show_match only remembers it.
        $match = $user->hasCompletedProfile()
            ? $matching_service->matchOne(UserProfileData::fromUser($user->loadMissing('cluster')), $this->scholarship)
            : null;

        $application = $this->application($user);
        // One shared example picture per kind of document (KTP, KK, rapor, ...), matched by the checklist name.
        $documents = array_map(
            fn (array $document): array => [...$document, 'visual' => $examples->forName($document['name'])],
            $this->scholarship->research_documents ?? [],
        );
        $next_refresh = $research->nextRefreshAt($this->scholarship);

        return view('livewire.scholarships.show', [
            'documents' => $documents,
            'research_files' => $this->scholarship->research_files ?? [],
            'research_sources' => $this->scholarship->research_sources ?? [],
            'research_status' => $this->scholarship->research_status,
            'researching' => $research->needsResearch($this->scholarship) || $research->isRunning($this->scholarship),
            'can_refresh' => $research->canRefresh($this->scholarship, $user),
            'next_refresh' => $next_refresh === null ? null : CarbonImmutable::instance($next_refresh),
            'documents_saved' => $application?->documents_confirmed_at !== null,
            'steps_pending' => $application?->documents_confirmed_at !== null && $analysis->isPending($this->scholarship),
            'can_match' => $user->hasCompletedProfile(),
            'match_chips' => $this->matchChips($user),
            'match' => $match,
            'report_fields' => ReportedField::options(),
            'application' => $application,
            'at_limit' => $application_service->hasReachedLimit($user),
            'remaining_slots' => $application_service->remainingSlots($user),
            'max_selections' => $application_service->maxSelections($user),
            'active_application_id' => $application_service->activeApplication($user)?->scholarship_id,
        ]);
    }

    /**
     * The mentee's own facts that fly into the scholarship during the matching animation.
     *
     * @return array<int, string>
     */
    private function matchChips(User $user): array
    {
        return array_values(array_filter([
            $user->level instanceof EducationLevel ? __('Jenjang :level', ['level' => $user->level->label()]) : null,
            filled($user->gpa) ? __('IPK :gpa', ['gpa' => $user->gpa]) : null,
            $user->age !== null ? __('Usia :age', ['age' => $user->age]) : null,
            $user->desired_location?->label(),
        ], is_string(...)));
    }

    /**
     * Get the mentee's application for this scholarship, when it exists.
     */
    private function application(User $user): ?ScholarshipApplication
    {
        return $user->scholarshipApplications()
            ->where('scholarship_id', $this->scholarship->id)
            ->first();
    }
}
