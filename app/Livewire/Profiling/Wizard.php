<?php

namespace App\Livewire\Profiling;

use App\Concerns\ProfilingRules;
use App\Contracts\ActivityTrackerInterface;
use App\Contracts\CvServiceInterface;
use App\Contracts\EffortRewardServiceInterface;
use App\Contracts\InstitutionDirectoryInterface;
use App\Contracts\ProfilingServiceInterface;
use App\Data\CvSectionData;
use App\Enums\ActivityName;
use App\Enums\EducationLevel;
use App\Enums\StudyField;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Models\Cluster;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The eight question profiling wizard of the onboarding flow: level, scholarship level, place (country + school or
 * campus, revisi 2026-12-11), score, age, SKTM, study field and province, phone.
 *
 * Answers are collected in the browser while the mentee walks the steps and
 * are only sent to the backend once, from submit(), at the end of the wizard.
 * Moving between steps never touches Livewire, the session or the database.
 *
 * @property-read array<int, string> $steps
 * @property-read array<string, string> $stepLabels
 * @property-read string $activeStep
 * @property-read string $currentLabel
 * @property-read Collection<int, Cluster> $clusters
 * @property-read array<string, string> $levelOptions
 * @property-read array<string, mixed> $initialAnswers
 * @property-read string $storageKey
 * @property-read User $profile
 * @property-read Collection<int, CvSectionData> $cvSections
 */
#[Title('Profil Diri')]
class Wizard extends Component
{
    use CelebratesSmallWins;
    use ProfilingRules;

    /**
     * Human readable labels for each profiling step.
     *
     * @var array<string, string>
     */
    public const STEP_LABELS = [
        'level' => 'Jenjang',
        'age' => 'Usia',
        'gpa' => 'Nilai',
        'has_sktm' => 'SKTM',
        'desired_level' => 'Target',
        // Revisi 2026-12-11: the place step (country + school/campus) replaces the old location question.
        'desired_location' => 'Tempat studi',
        'study_field' => 'Jurusan & daerah',
        'phone' => 'Telepon',
    ];

    /**
     * First guess of the rumpun jurusan from the bidang minat (cluster name), for mentees profiled before 2026-12-08.
     *
     * @var array<string, string>
     */
    public const CLUSTER_FIELDS = [
        'teknologi' => 'teknologi',
        'bisnis' => 'ekonomi_bisnis',
        'sosial' => 'sosial_hukum',
        'pendidikan' => 'pendidikan',
        'kesehatan' => 'kesehatan',
        'engineering' => 'teknik',
        'seni' => 'seni_desain',
        'pertanian' => 'pertanian',
    ];

    /**
     * Base browser storage key for an unfinished wizard.
     */
    public const STORAGE_KEY = 'skular.profiling.wizard.v1';

    #[Url(as: 'tab')]
    public string $tab = 'profil';

    #[Url(as: 'step')]
    public int $step = 1;

    /**
     * Seed values for the temporary browser state.
     *
     * @var array<string, mixed>
     */
    public array $answers = [];

    /**
     * Hydrate the wizard from the persisted profile.
     */
    public function mount(ProfilingServiceInterface $profiling_service, ActivityTrackerInterface $tracker): void
    {
        if (! in_array($this->tab, ['profil', 'cv'], true)) {
            $this->tab = 'profil';
        }

        $this->answers = $profiling_service->values($this->user());
        $this->answers['semester'] = $this->user()->current_semester;
        // Revisi 2026-12-10: a school-level mentee with a graduation year answered "Sudah lulus".
        $this->answers['school_grade'] = $this->user()->school_grade
            ?? ($this->user()->level?->isSchool() && $this->user()->graduation_year !== null ? 'lulus' : null);
        $this->answers['graduation_year'] = $this->user()->graduation_year;
        $this->answers['language_score'] = $this->user()->language_score;
        // values() counts a report grade as the "Nilai" answer; the IPK field itself only starts from a real IPK.
        $this->answers['gpa'] = $this->user()->gpa === null ? null : (float) $this->user()->gpa;
        $this->answers = [...$this->answers, ...$profiling_service->studyFieldParts($this->user())];

        // Data beasiswa 2026-12-08: a mentee profiled before the "Kampus & jurusan" step starts from a guess based
        // on their bidang minat, one tap to confirm.
        if (($this->answers['study_field'] ?? null) === null && $this->user()->cluster !== null) {
            $this->answers['study_field'] = self::CLUSTER_FIELDS[$this->user()->cluster->name] ?? null;
        }

        if (! $this->user()->hasCompletedProfile()) {
            $tracker->track(ActivityName::ProfilingStarted);
        }

        $this->step = max(1, min(count($profiling_service->steps()), $this->step));
    }

    /**
     * Validate and persist the whole profile from one batch submission.
     *
     * Called once, from the last step. Nothing is trusted: each answer is
     * re-validated against the backend rules and the profile is written in a
     * single transaction by the service. The redirect only happens after the
     * write succeeded, so a retry never produces a duplicate profile.
     *
     * @param  array<string, mixed>  $answers
     * @return array{ok: bool, step?: int, message?: string}
     */
    public function submit(array $answers, ProfilingServiceInterface $profiling_service): array
    {
        $steps = $profiling_service->steps();
        $payload = [];

        foreach ([...$steps, ...self::STUDY_FIELD_PARTS, ...self::SCORE_PARTS, ...self::PLACE_PARTS] as $step) {
            $payload[$step] = $this->normaliseValue($step, $answers[$step] ?? null);
        }

        $payload['semester'] = $this->normaliseValue('semester', $answers['semester'] ?? null);
        // Revisi 2026-12-10: optional, asked on the level step; the service keeps only values that fit the level.
        $payload['school_grade'] = $this->normaliseValue('school_grade', $answers['school_grade'] ?? null);
        $payload['graduation_year'] = $this->normaliseValue('graduation_year', $answers['graduation_year'] ?? null);
        // Revisi 2026-12-09: optional, answered with the age.
        $payload['gender'] = $this->normaliseValue('gender', $answers['gender'] ?? null);
        // Revisi 2026-12-10: optional language score (kept by the service only when it names a known test).
        $payload['language_score'] = $this->normaliseValue('language_score', $answers['language_score'] ?? null);
        // Permintaan Farhan 2026-12-11: optional other scholarship (SKTM step), disability (age step) and destination
        // countries (location step, abroad only).
        $payload['other_scholarship'] = $this->normaliseValue('other_scholarship', $answers['other_scholarship'] ?? null);
        $payload['has_disability'] = $this->normaliseValue('has_disability', $answers['has_disability'] ?? null);
        // Revisi 2026-12-11: the location and countries are derived from the place step's country by the service.
        $payload['desired_countries'] = is_array($answers['desired_countries'] ?? null)
            ? array_values(array_filter($answers['desired_countries'], 'is_string'))
            : [];

        $validator = $this->withScoreCheck(
            Validator::make($payload, $this->profilingRules(), [], $this->profilingAttributes()),
            $payload,
        );

        if ($validator->fails()) {
            $errors = $validator->errors();
            $this->setErrorBag($errors);

            return [
                'ok' => false,
                'step' => $this->firstInvalidStep($errors->toArray(), $steps),
                'message' => (string) $errors->first(),
            ];
        }

        $this->answers = $payload;
        $this->resetErrorBag();

        $was_profiled = $this->user()->hasCompletedProfile();
        // Profiling ulang (revisi 2026-12-10): a mentee sent here by EnsureCurrentProfiling goes back to the page they opened.
        $intended = $this->user()->needsReprofiling() ? session()->pull('url.intended') : null;

        $profiling_service->complete($this->user(), $payload);

        // Keputusan Farhan 2026-12-07: finishing profiling gives a one-time Diamond gift (coins.effort.milestones.profiling).
        // Revisi 2026-12-10: also for mentees who profiled before the gift existed (paid once per account by reference).
        $profiling_diamond = app(EffortRewardServiceInterface::class)->rewardMilestone($this->user(), 'profiling');

        if (! $was_profiled) {
            app(ActivityTrackerInterface::class)->track(ActivityName::ProfilingCompleted, user: $this->user());

            $this->celebrate(
                title: __('Profilmu jadi, :name!', ['name' => (string) str($this->user()->name)->before(' ')]),
                lines: [
                    __('Semua langkah beres. Sekarang Skular kenal kamu.'),
                    __('Habis ini kamu langsung lihat beasiswa yang paling cocok buatmu.'),
                ],
                badge: 'sparkles',
                cta: __('Lihat rekomendasiku'),
            );
        }

        // The mentee just told us who they are, so the matches are shown without asking to match again.
        session(['scholarships.matched' => true]);

        if ($was_profiled && is_string($intended) && $intended !== '') {
            $this->smallWin($profiling_diamond > 0 ? __('Profilmu sudah diperbarui! +:n Diamond', ['n' => $profiling_diamond]) : __('Profilmu sudah diperbarui!'));
            $this->redirect($intended, navigate: true);

            return ['ok' => true];
        }

        // QC 2026-12-05: straight to the recommendations. The free-access commitment is about module feedback and is
        // asked by ModulePlayer only when a module is opened (modules are no longer part of the mentee flow).
        $this->redirect(route('scholarships.index').'#rekomendasi', navigate: true);

        return ['ok' => true];
    }

    /**
     * Get the ordered step keys.
     *
     * @return array<int, string>
     */
    #[Computed]
    public function steps(): array
    {
        return app(ProfilingServiceInterface::class)->steps();
    }

    /**
     * Get the label of every step, keyed by step.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function stepLabels(): array
    {
        $labels = [];

        foreach ($this->steps as $step) {
            $labels[$step] = self::STEP_LABELS[$step] ?? '';
        }

        return $labels;
    }

    /**
     * Get the active clusters offered during profiling.
     *
     * @return Collection<int, Cluster>
     */
    #[Computed]
    public function clusters(): Collection
    {
        return Cluster::query()->activeOrdered()->get();
    }

    /**
     * Get the education level options.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function levelOptions(): array
    {
        return EducationLevel::options();
    }

    /**
     * Rumpun jurusan options with example majors (data beasiswa 2026-12-08).
     *
     * @return array<string, array{label: string, examples: string}>
     */
    #[Computed]
    public function studyFieldOptions(): array
    {
        $options = [];

        foreach (StudyField::cases() as $field) {
            $options[$field->value] = ['label' => $field->label(), 'examples' => $field->examples()];
        }

        return $options;
    }

    /**
     * Country answers of the place step (revisi 2026-12-11): Indonesia first, the countries abroad, and "luar negeri,
     * belum tahu" for a destination that is not decided yet.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function countryChoices(): array
    {
        $home = (string) config('regions.home_country', 'Indonesia');
        $choices = [$home => $home];

        foreach ((array) config('regions.countries', []) as $country) {
            $choices[(string) $country] = (string) $country;
        }

        return $choices + [self::ABROAD_UNDECIDED => __('Luar negeri, belum tahu')];
    }

    /**
     * The levels each level studies alongside (EducationLevel::matchingLevels()), so the browser knows whether the
     * scholarship the mentee looks for is for the next level (revisi 2026-12-11, place step).
     *
     * @return array<string, list<string>>
     */
    #[Computed]
    public function levelMatches(): array
    {
        $matches = [];

        foreach (EducationLevel::cases() as $level) {
            $matches[$level->value] = array_values(array_map(fn (EducationLevel $match): string => $match->value, $level->matchingLevels()));
        }

        return $matches;
    }

    /**
     * Universities of a country matching what the mentee types on the place step (revisi 2026-12-11).
     *
     * @return list<array{name: string, short: string|null, ownership: string|null}>
     */
    #[Renderless]
    public function searchInstitutions(mixed $country, mixed $query, InstitutionDirectoryInterface $directory): array
    {
        if (! is_string($country) || ! in_array($country, self::countryAnswers(), true) || ! is_string($query)) {
            return [];
        }

        return $directory->search($country, mb_substr($query, 0, 80));
    }

    /**
     * Indonesian provinces for the domicile answer.
     *
     * @return list<string>
     */
    #[Computed]
    public function provinceOptions(): array
    {
        return array_values((array) config('regions.provinces', []));
    }

    /**
     * Get the temporary answers the browser starts from.
     *
     * @return array<string, mixed>
     */
    #[Computed]
    public function initialAnswers(): array
    {
        $answers = [];

        foreach ($this->steps as $step) {
            $value = $this->answers[$step] ?? null;

            $answers[$step] = match ($step) {
                'has_sktm' => $value === true ? '1' : ($value === false ? '0' : null),
                default => $value === null || $value === '' ? null : (string) $value,
            };
        }

        foreach (['other_scholarship', 'has_disability'] as $part) {
            $value = $this->answers[$part] ?? null;
            $answers[$part] = $value === true ? '1' : ($value === false ? '0' : null);
        }

        $answers['desired_countries'] = array_values((array) ($this->answers['desired_countries'] ?? []));

        foreach (['semester', 'school_grade', 'graduation_year', 'language_score'] as $part) {
            $value = $this->answers[$part] ?? null;
            $answers[$part] = $value === null || $value === '' ? null : (string) $value;
        }

        foreach ([...self::STUDY_FIELD_PARTS, ...self::SCORE_PARTS, ...self::PLACE_PARTS] as $part) {
            $value = $this->answers[$part] ?? null;
            $answers[$part] = $value === null || $value === '' ? null : (string) $value;
        }

        return $answers;
    }

    /**
     * Get the key of the step currently displayed.
     */
    #[Computed]
    public function activeStep(): string
    {
        $steps = $this->steps;

        return $steps[$this->step - 1] ?? ($steps[0] ?? 'level');
    }

    /**
     * Get the label of the current step.
     */
    #[Computed]
    public function currentLabel(): string
    {
        return self::STEP_LABELS[$this->activeStep] ?? '';
    }

    /**
     * Get the completion progress of the persisted profile.
     *
     * Only used for the first paint: the wizard repaints its progress from the
     * temporary answers in the browser, without asking the server.
     *
     * @return array{completed: int, total: int, percentage: int}
     */
    #[Computed]
    public function progress(): array
    {
        return app(ProfilingServiceInterface::class)->progress($this->user());
    }

    /**
     * Get the browser storage key of the signed-in mentee's draft.
     */
    #[Computed]
    public function storageKey(): string
    {
        return self::STORAGE_KEY.':'.$this->user()->getKey();
    }

    /**
     * Get the signed-in mentee profile with its cluster loaded for display.
     */
    #[Computed]
    public function profile(): User
    {
        return $this->user()->loadMissing('cluster');
    }

    /**
     * Get the CV sections sourced from practice answers when the CV tab is open.
     *
     * @return Collection<int, CvSectionData>
     */
    #[Computed]
    public function cvSections(): Collection
    {
        if ($this->tab !== 'cv') {
            return collect();
        }

        return app(CvServiceInterface::class)->sections($this->user());
    }

    /**
     * Render the eight question profiling wizard (route profiling).
     *
     * @return View The livewire.profiling.wizard view.
     */
    public function render(): View
    {
        return view('livewire.profiling.wizard');
    }

    /**
     * Find the step index that holds the first validation error.
     *
     * @param  array<string, array<int, string>>  $errors
     * @param  array<int, string>  $steps
     */
    private function firstInvalidStep(array $errors, array $steps): int
    {
        $first = null;

        // The earliest step in the wizard order wins, whatever order the rules report their errors in.
        foreach (array_keys($errors) as $key) {
            $step = explode('.', (string) $key)[0];
            $step = in_array($step, self::STUDY_FIELD_PARTS, true) ? 'study_field' : $step;
            $step = in_array($step, self::PLACE_PARTS, true) ? 'desired_location' : $step;
            $step = in_array($step, self::SCORE_PARTS, true) ? 'gpa' : $step;
            $step = in_array($step, ['gender', 'has_disability'], true) ? 'age' : $step;
            $step = $step === 'other_scholarship' ? 'has_sktm' : $step;
            $step = $step === 'desired_countries' ? 'desired_location' : $step;
            $step = $step === 'semester' ? 'level' : $step;
            $index = array_search($step, $steps, true);

            if ($index !== false) {
                $first = $first === null ? $index : min($first, $index);
            }
        }

        return $first === null ? 1 : $first + 1;
    }

    /**
     * Shape one submitted answer into the type the validation rules expect.
     */
    private function normaliseValue(string $step, mixed $value): mixed
    {
        if (in_array($step, ['has_sktm', 'other_scholarship', 'has_disability'], true)) {
            return match (true) {
                $value === true, $value === '1', $value === 1 => true,
                $value === false, $value === '0', $value === 0 => false,
                default => null,
            };
        }

        if (is_bool($value) || ! is_scalar($value)) {
            return null;
        }

        $normalised = trim((string) $value);

        return $normalised === '' ? null : $normalised;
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
