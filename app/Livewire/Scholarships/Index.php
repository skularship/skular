<?php

namespace App\Livewire\Scholarships;

use App\Contracts\ActivityTrackerInterface;
use App\Contracts\EntitlementServiceInterface;
use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Contracts\ScholarshipLogoServiceInterface;
use App\Contracts\ScholarshipMatchingServiceInterface;
use App\Data\ScholarshipMatchData;
use App\Data\UserProfileData;
use App\Enums\ActivityName;
use App\Enums\EducationLevel;
use App\Enums\FundingType;
use App\Enums\LocationScope;
use App\Enums\MatchTier;
use App\Enums\ScholarshipRequirement;
use App\Enums\ScholarshipStatus;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Models\Scholarship;
use App\Models\User;
use App\Services\ContentCache;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * "Beasiswa", one page for every scholarship (revisi 2026-12-04 malam): "Pilihanku" on top (the mentee's chosen
 * scholarships, plan cap 2/7/12), then "Rekomendasi" (matched to Profil Diri, with a special border, only while no search
 * or filter is active), then every other open scholarship. A tap on the check moves a card into "Pilihanku"
 * (select) or out of it (deselect, only while nothing was prepared yet); the five-scholarship cap and every rule
 * are enforced by ScholarshipApplicationService.
 *
 * Draft and archived scholarships are never listed. Closed scholarships are hidden by default and can be revealed
 * with an explicit filter. Mentees without a profile see the "Cari beasiswa yang cocok untukku" card instead of
 * recommendations. Filters stay folded behind one "Filter" button.
 *
 * Revisi 2026-12-05: a profiled mentee opens the page with the filters of their profile already on (jenjang and
 * cakupan, shown as chips); they see everything only after removing them. Funding (Pendanaan) is a filter apart from
 * the destination, requirement tags filter by "Syarat" (any of the chosen), and the list can be sorted by the
 * biggest benefit or the fewest requirements.
 *
 * Revisi 2026-12-06: scholarships with the same name show once, with a badge per jenjang; "Filter" and "Urutkan" are
 * two buttons; "Syarat" starts with every requirement checked ("syarat yang kamu punya") and unchecking one hides the
 * scholarships that ask for it; recommendations open behind a "Cocokkan dengan profilku" button with a matching
 * animation; the cap follows the plan (Gratis 2, Pro 7).
 */
#[Title('Beasiswa')]
class Index extends Component
{
    use CelebratesSmallWins;
    use WithPagination;

    /**
     * Number of recommendations shown on top.
     */
    public const RECOMMENDATIONS = 6;

    /**
     * Size of the pool the shown recommendations are drawn from (revisi 2026-12-06 malam: a varied pick every time).
     */
    public const RECOMMENDATION_POOL = 18;

    /**
     * Layouts the recommendations rotate through.
     */
    public const RECOMMENDATION_LAYOUTS = ['grid', 'spotlight', 'carousel'];

    /**
     * The scholarship the mentee just checked or unchecked, so its card pops in at its new place.
     */
    public ?int $just_moved = null;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'jenjang', except: '')]
    public string $level = '';

    #[Url(as: 'cakupan', except: '')]
    public string $scope = '';

    #[Url(as: 'lokasi', except: '')]
    public string $location = '';

    /** Permintaan Farhan 2026-12-11: destination country, regional (province) scholarships, disability / double funding. */
    #[Url(as: 'negara', except: '')]
    public string $country = '';

    #[Url(as: 'provinsi', except: '')]
    public string $province = '';

    #[Url(as: 'khusus', except: '')]
    public string $special = '';

    #[Url(as: 'ditutup', except: false)]
    public bool $include_closed = false;

    #[Url(as: 'dana', except: '')]
    public string $funding = '';

    /** Revisi 2026-12-07: the mentee's current semester; hides scholarships whose semester range excludes it. */
    #[Url(as: 'semester', except: '')]
    public string $semester = '';

    /**
     * Requirements the mentee does NOT have (ScholarshipRequirement values). Every requirement starts checked; an
     * unchecked one hides the scholarships that ask for it.
     *
     * @var array<int, string>
     */
    #[Url(as: 'tanpa', except: [])]
    public array $lacking = [];

    /**
     * Whether the mentee asked to see the recommendations ("Cocokkan dengan profilku"). Revisi 2026-12-06 malam
     * (Farhan): closed again on every new visit, so the matching animation and a fresh pick run each time.
     */
    public bool $show_recommendations = false;

    /**
     * The recommendations drawn for this visit (a random pick from the top matches).
     *
     * @var list<int>
     */
    #[Locked]
    public array $recommended_ids = [];

    /**
     * Layout of the recommendations for this visit (RECOMMENDATION_LAYOUTS).
     */
    #[Locked]
    public string $recommend_layout = 'grid';

    /**
     * Sort of the list. Keputusan Farhan 2026-12-09: "Paling cocok" by default (for a mentee without a profile it is
     * the same as "Buka terdekat").
     */
    #[Url(as: 'urut', except: 'match')]
    public string $sort = 'match';

    /**
     * Whether the mentee removed the profile filters on purpose (kept in the URL so a refresh keeps "semua").
     */
    #[Url(as: 'semua', except: false)]
    public bool $show_everything = false;

    /**
     * Audience filters (permintaan Farhan 2026-12-11): value => label, see Scholarship::applyAudienceFilters().
     *
     * @var array<string, string>
     */
    public const SPECIALS = [
        'disabilitas' => 'Untuk disabilitas',
        'boleh_ganda' => 'Boleh double funding',
    ];

    /**
     * Sort options: value => label.
     *
     * @var array<string, string>
     */
    public const SORTS = [
        'match' => 'Paling cocok',
        'opening' => 'Buka terdekat',
        'deadline' => 'Tenggat terdekat',
        'benefit' => 'Benefit terbesar',
        'requirements' => 'Syarat paling sedikit',
        'name' => 'Nama A-Z',
    ];

    /**
     * Filters whose change is tracked; the search text itself is never stored.
     *
     * @var array<int, string>
     */
    /**
     * Cards without a logo tried per page view (after the response).
     */
    private const LOGO_TRIES_PER_VIEW = 3;

    /**
     * Match keys of this request (matchRanks()); never part of the Livewire state.
     *
     * @var array{tier: array<int, int>, score: array<int, int>}|array{}|null
     */
    private ?array $match_ranks = null;

    private const FILTERS = ['search', 'level', 'scope', 'location', 'country', 'province', 'special', 'funding', 'semester', 'lacking', 'include_closed', 'sort'];

    /**
     * Record that the mentee opened the catalog and, for a profiled mentee opening it without filters, start with
     * the filters of their profile.
     */
    public function mount(ActivityTrackerInterface $tracker): void
    {
        $tracker->track(ActivityName::ScholarshipsViewed);

        $untouched = $this->search === '' && $this->level === '' && $this->scope === '' && $this->location === ''
            && $this->funding === '' && $this->lacking === [] && ! $this->include_closed;

        if ($untouched && ! $this->show_everything) {
            foreach ($this->profileDefaults() as $property => $value) {
                $this->{$property} = $value;
            }
        }

        // Revisi 2026-12-06 (restricted -> solusi): "Carikan beasiswa yang cocok untuk saya" on a scholarship outside
        // the mentee's level lands here with ?cocokkan=1 and opens the recommendations right away.
        if (request()->boolean('cocokkan') && $this->user()->hasCompletedProfile()) {
            $this->revealRecommendations($tracker);
        }
    }

    /**
     * The filters that match the mentee's profile, the same hard filters as the recommendations: the scholarship
     * level the mentee is eligible for (only when that is a single level) and the study destination.
     *
     * @return array<string, string>
     */
    public function profileDefaults(): array
    {
        $user = $this->user();

        if (! $user->hasCompletedProfile() || ! $user->level instanceof EducationLevel) {
            return [];
        }

        $eligible = UserProfileData::fromUser($user)->eligibleLevelValues();

        return array_filter([
            'level' => count($eligible) === 1 ? $eligible[0] : '',
            'scope' => $user->desired_location?->isStudyDestination() ? $user->desired_location->value : '',
            'semester' => $user->current_semester === null ? '' : (string) $user->current_semester,
        ]);
    }

    /**
     * "Lihat semua beasiswa": drop every filter, including the profile ones.
     */
    public function showEverything(): void
    {
        $this->resetFilters();
        $this->show_everything = true;
    }

    /**
     * "Sesuai profilku": put the profile filters back.
     */
    public function applyProfileFilters(): void
    {
        $this->resetFilters();

        foreach ($this->profileDefaults() as $property => $value) {
            $this->{$property} = $value;
        }
    }

    /**
     * Check or uncheck one requirement in "Syarat" (unchecked = "aku nggak punya ini").
     *
     * @param  string  $tag  A ScholarshipRequirement value.
     */
    public function toggleRequirement(string $tag): void
    {
        if (ScholarshipRequirement::tryFrom($tag) === null) {
            return;
        }

        $this->lacking = in_array($tag, $this->lacking, true)
            ? array_values(array_diff($this->lacking, [$tag]))
            : [...$this->lacking, $tag];

        $this->resetPage();
    }

    /**
     * Check every requirement again ("Aku punya semua").
     */
    public function checkAllRequirements(): void
    {
        $this->lacking = [];
        $this->resetPage();
    }

    /**
     * "Cocokkan dengan profilku": show the recommendations (after the matching animation) for this session.
     */
    public function revealRecommendations(ActivityTrackerInterface $tracker): void
    {
        $this->show_recommendations = true;
        $this->recommended_ids = $this->drawRecommendations();
        $this->recommend_layout = self::RECOMMENDATION_LAYOUTS[array_rand(self::RECOMMENDATION_LAYOUTS)];
        $tracker->track(ActivityName::MatchCtaClicked, ['from' => 'scholarships-match']);
    }

    /**
     * Record which filter the mentee changed (search text is reduced to "used").
     */
    public function updated(string $property): void
    {
        if (! in_array($property, self::FILTERS, true)) {
            return;
        }

        $value = $property === 'search' ? ($this->search !== '') : $this->{$property};

        app(ActivityTrackerInterface::class)->track(ActivityName::ScholarshipsFiltered, [
            'filter' => $property,
            'value' => $value,
        ]);
    }

    /**
     * "Cari beasiswa yang cocok untukku": record the click and open profiling,
     * or the recommendations when the mentee already finished profiling.
     */
    public function findMatches(ActivityTrackerInterface $tracker): void
    {
        $tracker->track(ActivityName::MatchCtaClicked, ['from' => 'scholarships']);

        $user = $this->user();

        $this->redirect(
            $user->hasCompletedProfile() ? route('scholarships.index').'#rekomendasi' : route('profiling'),
            navigate: true,
        );
    }

    /**
     * Check or uncheck a scholarship: checked cards move into "Pilihanku", unchecked ones back to the list.
     *
     * @param  int  $scholarship_id  The scholarship tapped.
     */
    public function toggle(int $scholarship_id, ScholarshipApplicationServiceInterface $applications, ActivityTrackerInterface $tracker): void
    {
        $user = $this->user();
        $selected = $user->scholarshipApplications()->where('scholarship_id', $scholarship_id)->exists();

        if ($selected) {
            try {
                $applications->deselect($user, $scholarship_id);
            } catch (ValidationException $exception) {
                $this->dispatch('toast', variant: 'info', text: (string) collect($exception->errors())->flatten()->first());

                return;
            }

            $this->just_moved = $scholarship_id;
            $this->dispatch('sfx', name: 'back');

            return;
        }

        if ($applications->hasReachedLimit($user)) {
            $this->dispatch('toast', variant: 'warning', text: __('Pilihanmu sudah :max. Lepas salah satu dulu, atau upgrade ke Pro biar slotnya nambah.', ['max' => $applications->maxSelections($user)]));

            return;
        }

        if ($applications->unavailableIds([$scholarship_id]) !== []) {
            $this->dispatch('toast', variant: 'warning', text: __('Beasiswa ini belum bisa dipilih.'));

            return;
        }

        // Checking one more scholarship never moves the main one: only the very first pick becomes primary.
        $primary_id = $user->scholarshipApplications()->where('is_primary', true)->value('scholarship_id');
        $added = $applications->select($user, [$scholarship_id], is_numeric($primary_id) ? (int) $primary_id : $scholarship_id);

        if ($added > 0) {
            $tracker->track(ActivityName::ScholarshipsSelected, ['count' => $added, 'from' => 'scholarships'], $user);
            $this->just_moved = $scholarship_id;
            $this->dispatch('sfx', name: 'success');
            $this->smallWin(__('Masuk Pilihanku! Jalannya sudah siap di Daftar.'));
        }
    }

    /**
     * Make one of the chosen scholarships the main one (the one Daftar opens on).
     *
     * @param  int  $scholarship_id  A scholarship in "Pilihanku".
     */
    public function makePrimary(int $scholarship_id, ScholarshipApplicationServiceInterface $applications): void
    {
        $user = $this->user();
        $application = $user->scholarshipApplications()->where('scholarship_id', $scholarship_id)->firstOrFail();

        $applications->setPrimary($user, $application);
        $this->dispatch('sfx', name: 'select');
    }

    /**
     * Reset to the first page whenever a filter changes.
     */
    public function updating(string $property): void
    {
        if (in_array($property, self::FILTERS, true)) {
            $this->resetPage();
        }
    }

    /**
     * Clear every filter ("Hapus filter").
     */
    public function resetFilters(): void
    {
        $this->search = '';
        $this->level = '';
        $this->scope = '';
        $this->location = '';
        $this->country = '';
        $this->province = '';
        $this->special = '';
        $this->funding = '';
        $this->semester = '';
        $this->lacking = [];
        $this->include_closed = false;
        $this->sort = 'match';
        $this->resetPage();
    }

    /**
     * Revisi 2026-12-06: keep looking for logos while mentees browse. A few cards without a logo are tried after the
     * response is sent (the page never waits); the service limits tries per scholarship.
     *
     * @param  Collection<int, mixed>  $shown  Scholarships on screen.
     */
    private function findMissingLogos(Collection $shown): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $ids = $shown->filter(fn (mixed $scholarship): bool => $scholarship instanceof Scholarship
            && blank($scholarship->logo_path) && filled($scholarship->link))
            ->pluck('id')->unique()->take(self::LOGO_TRIES_PER_VIEW)->values()->all();

        if ($ids === []) {
            return;
        }

        dispatch(function () use ($ids): void {
            $logos = app(ScholarshipLogoServiceInterface::class);
            Scholarship::query()->whereIn('id', $ids)->get()->each(fn (Scholarship $scholarship): bool => $logos->ensure($scholarship));
        })->afterResponse();
    }

    /**
     * Render the Beasiswa page (route scholarships.index).
     *
     * @return View The livewire.scholarships.index view.
     */
    public function render(ScholarshipApplicationServiceInterface $applications): View
    {
        $user = $this->user();
        $mine = $applications->orderedApplications($user);
        $selected_ids = array_map('intval', $mine->pluck('scholarship_id')->all());
        $selected_count = count($selected_ids);
        $profile_filters = $this->profileDefaults();
        $on_profile = $profile_filters !== [] && $this->level === ($profile_filters['level'] ?? '') && $this->scope === ($profile_filters['scope'] ?? '');
        $any_filter = $this->search !== '' || $this->level !== '' || $this->scope !== '' || $this->location !== ''
            || $this->funding !== '' || $this->lacking !== [] || $this->include_closed;
        // The profile filters alone still count as "browsing": recommendations stay on top.
        $filtering = $any_filter && ! ($on_profile && $this->search === '' && $this->location === '' && $this->funding === '' && $this->lacking === [] && ! $this->include_closed);
        $can_match = ! $filtering && $user->hasCompletedProfile();
        $recommended = $can_match && $this->show_recommendations ? $this->recommendations($user, $selected_ids) : collect();
        $hidden_ids = $filtering ? $selected_ids : [...$selected_ids, ...$recommended->pluck('scholarship.id')->all()];
        $hidden = $filtering ? $mine->pluck('scholarship') : $mine->pluck('scholarship')->merge($recommended->pluck('scholarship'));
        // Masukan mentee 2026-12-09 ("BSI muncul 2 kali"): a name already shown in Pilihanku or Rekomendasi is
        // hidden from the list as a whole, not only its own row, so another jenjang of it never shows twice.
        $hidden_keys = $hidden->filter()->map(fn (Scholarship $scholarship): string => Scholarship::nameKey($scholarship->scholarship_name))->unique()->values()->all();
        $max = $applications->maxSelections($user);

        // One card per scholarship name (revisi 2026-12-06): the lowest id of each name in the filtered list
        // stands for the group, the other jenjang become badges on it. Names are compared case- and
        // space-insensitively (Scholarship::NAME_KEY_SQL).
        $representatives = (clone $this->query())->whereNotIn('id', $hidden_ids)
            ->when($hidden_keys !== [], fn (Builder $query) => $query->whereNotIn(DB::raw(Scholarship::NAME_KEY_SQL), $hidden_keys))
            ->reorder()->selectRaw('min(id)')->groupByRaw(Scholarship::NAME_KEY_SQL);
        $scholarships = $this->query()->whereIn('id', $representatives)->paginate(9);
        $variant_keys = collect($scholarships->items())->merge($recommended->pluck('scholarship'))->merge($mine->pluck('scholarship'))->filter()
            ->map(fn (Scholarship $scholarship): string => Scholarship::nameKey($scholarship->scholarship_name))->unique()->values()->all();
        $variants = $variant_keys === [] ? collect() : Scholarship::query()
            ->whereIn(DB::raw(Scholarship::NAME_KEY_SQL), $variant_keys)
            ->whereIn('status', $this->include_closed ? [ScholarshipStatus::Active, ScholarshipStatus::Closed] : [ScholarshipStatus::Active])
            ->whereNull('duplicate_of_id')
            ->get(['id', 'scholarship_name', 'level', 'status'])
            ->groupBy(fn (Scholarship $scholarship): string => Scholarship::nameKey($scholarship->scholarship_name));

        $this->findMissingLogos(collect($scholarships->items())->merge($recommended->pluck('scholarship')));

        return view('livewire.scholarships.index', [
            'mine' => $mine,
            'recommended' => $recommended,
            'scholarships' => $scholarships,
            'variants' => $variants,
            'can_match' => $can_match,
            'match_chips' => $can_match ? $this->matchChips($user) : [],
            'filtering' => $filtering,
            'on_profile' => $on_profile,
            // Empty on the profile filter while other open scholarships exist: offer "Lihat semua beasiswa".
            'others_beyond_profile' => $on_profile && $scholarships->isEmpty()
                && Scholarship::query()->where('status', ScholarshipStatus::Active)->whereNull('duplicate_of_id')->whereNotIn('id', $hidden_ids)->exists(),
            'has_profile_filters' => $profile_filters !== [],
            'active_filters' => $this->activeFilters(),
            'levels' => EducationLevel::cases(),
            // Funding now has its own filter (scholarships.funding_type), so the destination filter only offers
            // dalam/luar negeri.
            'scopes' => LocationScope::studyDestinations(),
            'fundings' => FundingType::cases(),
            'requirement_groups' => ScholarshipRequirement::grouped(),
            'sorts' => self::SORTS,
            'locations' => $this->locations(),
            'countries' => (array) config('regions.countries', []),
            'provinces' => (array) config('regions.provinces', []),
            'specials' => self::SPECIALS,
            'selected_ids' => $selected_ids,
            // "Cara daftar" links follow the main pick; reuse the loaded picks instead of a second query.
            'primary_application' => $mine->firstWhere('is_primary', true),
            'selected_count' => $selected_count,
            'max_selections' => $max,
            'at_limit' => $selected_count >= $max,
            'is_pro' => app(EntitlementServiceInterface::class)->isPro($user),
            'premium_enabled' => (bool) config('pricing.enabled'),
            'has_profile' => $user->hasCompletedProfile(),
        ]);
    }

    /**
     * Top matches for the mentee's profile that are still open and not chosen yet, with their scholarship model.
     *
     * @param  array<int, int>  $selected_ids  Already chosen scholarships.
     * @return Collection<int, array{scholarship: Scholarship, tier: string, tier_variant: string}>
     */
    private function recommendations(User $user, array $selected_ids): Collection
    {
        $pool = $this->matchPool($user, $selected_ids);
        $matches = $this->recommended_ids === []
            ? $pool->take(self::RECOMMENDATIONS)->values()
            // QA 2026-12-08: the draw is random; the cards are then ordered by the nearest opening below.
            : $pool->filter(fn (ScholarshipMatchData $match): bool => in_array($match->scholarship->id, $this->recommended_ids, true))
                ->values();

        $models = Scholarship::query()->whereIn('id', $matches->map(fn (ScholarshipMatchData $match): int => $match->scholarship->id)->all())->get()->keyBy('id');

        // Keputusan Farhan 2026-12-09: open now first, then the best match, then the nearest opening.
        $matches = $matches->sortBy([
            fn (ScholarshipMatchData $a, ScholarshipMatchData $b): int => $this->isOpenNow($models->get($a->scholarship->id)) <=> $this->isOpenNow($models->get($b->scholarship->id)),
            fn (ScholarshipMatchData $a, ScholarshipMatchData $b): int => $b->tier->weight() <=> $a->tier->weight(),
            fn (ScholarshipMatchData $a, ScholarshipMatchData $b): int => $b->score <=> $a->score,
            fn (ScholarshipMatchData $a, ScholarshipMatchData $b): int => ($models->get($a->scholarship->id)?->opensSoonKey() ?? 99999) <=> ($models->get($b->scholarship->id)?->opensSoonKey() ?? 99999),
        ])->values();

        $recommendations = [];

        foreach ($matches as $match) {
            $scholarship = $models->get($match->scholarship->id);

            if ($scholarship === null) {
                continue;
            }

            $recommendations[] = [
                'scholarship' => $scholarship,
                'tier' => $match->tier->label(),
                'tier_variant' => match ($match->tier->getColor()) {
                    'success' => 'leaf',
                    'warning' => 'honey',
                    default => 'sky',
                },
            ];
        }

        return collect($recommendations);
    }

    /**
     * Open, not-yet-chosen top matches of the mentee's profile (one per scholarship name), best first.
     *
     * @param  array<int, int>  $selected_ids  Already chosen scholarships.
     * @return Collection<int, ScholarshipMatchData>
     */
    private function matchPool(User $user, array $selected_ids): Collection
    {
        // Another jenjang of a chosen scholarship is not recommended either (it would show twice).
        $chosen_keys = $selected_ids === [] ? [] : Scholarship::query()->whereIn('id', $selected_ids)->pluck('scholarship_name')
            ->map(fn (string $name): string => Scholarship::nameKey($name))->unique()->values()->all();

        $matches = app(ScholarshipMatchingServiceInterface::class)
            ->match(UserProfileData::fromUser($user->loadMissing('cluster')))
            ->filter(fn (ScholarshipMatchData $match): bool => $match->scholarship->is_open
                && ! in_array($match->scholarship->id, $selected_ids, true)
                && ! in_array(Scholarship::nameKey($match->scholarship->scholarship_name), $chosen_keys, true))
            ->unique(fn (ScholarshipMatchData $match): string => Scholarship::nameKey($match->scholarship->scholarship_name))
            ->values();
        // "Kurang Cocok" only fills in when nothing better is left.
        $fitting = $matches->reject(fn (ScholarshipMatchData $match): bool => $match->tier === MatchTier::Low)->values();
        $matches = $fitting->isNotEmpty() ? $fitting : $matches;

        // Keputusan Farhan 2026-12-08: among the matches, the highest benefit-to-berkas-difficulty ratio first.
        $ratios = Scholarship::query()
            ->whereIn('id', $matches->map(fn (ScholarshipMatchData $match): int => $match->scholarship->id)->all())
            ->get(['id', 'benefit_value', 'funding_type', 'requirement_count', 'research_documents'])
            ->mapWithKeys(fn (Scholarship $scholarship): array => [$scholarship->id => $scholarship->valueRatio()]);

        return $matches
            ->sortBy([
                fn (ScholarshipMatchData $a, ScholarshipMatchData $b): int => ($ratios[$b->scholarship->id] ?? 0) <=> ($ratios[$a->scholarship->id] ?? 0),
                fn (ScholarshipMatchData $a, ScholarshipMatchData $b): int => $b->score <=> $a->score,
            ])
            ->take(self::RECOMMENDATION_POOL)
            ->values();
    }

    /**
     * Draw this visit's recommendations: a random pick from the top matches, so each visit shows a different mix.
     *
     * @return list<int>
     */
    private function drawRecommendations(): array
    {
        $user = $this->user();
        $selected = $user->scholarshipApplications()->pluck('scholarship_id')->map(fn (mixed $id): int => (int) $id)->all();

        return array_values($this->matchPool($user, $selected)
            ->map(fn (ScholarshipMatchData $match): int => $match->scholarship->id)
            ->shuffle()
            ->take(self::RECOMMENDATIONS)
            ->all());
    }

    /**
     * Short labels of the mentee's saved data, flying into the scholarship in the matching animation.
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
            __('Target studi'),
        ]));
    }

    /**
     * The filters in use, as removable chips.
     *
     * @return array<int, array{property: string, label: string}>
     */
    private function activeFilters(): array
    {
        $chips = [];

        if ($this->level !== '') {
            $chips[] = ['property' => 'level', 'label' => EducationLevel::tryFrom($this->level)?->label() ?? $this->level];
        }

        if ($this->scope !== '') {
            $chips[] = ['property' => 'scope', 'label' => LocationScope::tryFrom($this->scope)?->label() ?? $this->scope];
        }

        if ($this->location !== '') {
            $chips[] = ['property' => 'location', 'label' => $this->location];
        }

        if ($this->country !== '') {
            $chips[] = ['property' => 'country', 'label' => __('Di :country', ['country' => $this->country])];
        }

        if ($this->province !== '') {
            $chips[] = ['property' => 'province', 'label' => __('Khusus warga :province', ['province' => $this->province])];
        }

        if (isset(self::SPECIALS[$this->special])) {
            $chips[] = ['property' => 'special', 'label' => __(self::SPECIALS[$this->special])];
        }

        if ($this->funding !== '') {
            $chips[] = ['property' => 'funding', 'label' => FundingType::tryFrom($this->funding)?->label() ?? $this->funding];
        }

        if ($this->semesterFilter() !== null) {
            $chips[] = ['property' => 'semester', 'label' => __('Semester :n', ['n' => $this->semesterFilter()])];
        }

        foreach ($this->lacking as $tag) {
            $chips[] = ['property' => 'requirement:'.$tag, 'label' => __('Tanpa :tag', ['tag' => ScholarshipRequirement::tryFrom($tag)?->label() ?? $tag])];
        }

        if ($this->include_closed) {
            $chips[] = ['property' => 'include_closed', 'label' => __('Termasuk yang ditutup')];
        }

        return $chips;
    }

    /**
     * Remove one filter chip.
     *
     * @param  string  $property  level | scope | location | country | province | special | funding | requirement:{tag} | include_closed.
     */
    public function clearFilter(string $property): void
    {
        if (str_starts_with($property, 'requirement:')) {
            $this->lacking = array_values(array_diff($this->lacking, [substr($property, 12)]));
            $this->resetPage();

            return;
        }

        match ($property) {
            'level' => $this->level = '',
            'scope' => $this->scope = '',
            'location' => $this->location = '',
            'country' => $this->country = '',
            'province' => $this->province = '',
            'special' => $this->special = '',
            'funding' => $this->funding = '',
            'semester' => $this->semester = '',
            'include_closed' => $this->include_closed = false,
            default => null,
        };

        if (in_array($property, ['level', 'scope'], true)) {
            $this->show_everything = true;
        }

        $this->resetPage();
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

    /**
     * Build the filtered, sorted scholarship query.
     *
     * @return Builder<Scholarship>
     */
    private function query(): Builder
    {
        return Scholarship::query()
            ->whereNull('duplicate_of_id')
            ->whereIn('status', $this->include_closed
                ? [ScholarshipStatus::Active, ScholarshipStatus::Closed]
                : [ScholarshipStatus::Active])
            ->when($this->search !== '', function (Builder $query): void {
                $term = '%'.$this->search.'%';

                $query->where(function (Builder $inner) use ($term): void {
                    $inner->where('scholarship_name', 'like', $term)
                        ->orWhere('institution', 'like', $term);
                });
            })
            ->when($this->level !== '', fn (Builder $query) => $query->where('level', $this->level))
            ->when($this->scope !== '', fn (Builder $query) => $query->where('scope', $this->scope))
            ->when($this->location !== '', fn (Builder $query) => $query->where('location', $this->location))
            ->when($this->funding !== '', fn (Builder $query) => $query->where('funding_type', $this->funding))
            ->tap(fn (Builder $query) => Scholarship::applyAudienceFilters($query, $this->country, $this->province, $this->special))
            ->when($this->semesterFilter() !== null, fn (Builder $query) => $query
                ->where(fn (Builder $inner) => $inner->whereNull('min_semester')->orWhere('min_semester', '<=', $this->semesterFilter()))
                ->where(fn (Builder $inner) => $inner->whereNull('max_semester')->orWhere('max_semester', '>=', $this->semesterFilter())))
            // Unchecked requirements: hide every scholarship that asks for one of them. Matched as text on the
            // stored JSON list (tags are plain slugs) instead of JSON_CONTAINS, which errors on rows whose value
            // is not valid JSON and emptied the whole list (bug "filter dokumen", revisi 2026-12-06).
            ->when(ScholarshipRequirement::sanitize($this->lacking) !== [], function (Builder $query): void {
                foreach (ScholarshipRequirement::sanitize($this->lacking) as $tag) {
                    $query->where(fn (Builder $inner) => $inner
                        ->whereNull('requirement_tags')
                        ->orWhereRaw('cast(requirement_tags as char) not like ?', ['%"'.$tag.'"%']));
                }
            })
            ->when($this->sort === 'benefit', fn (Builder $query) => $query
                ->orderByRaw('benefit_value is null')
                ->orderByDesc('benefit_value')
                ->orderByRaw("case funding_type when 'penuh' then 3 when 'parsial' then 2 when 'tunjangan' then 1 else 0 end desc"))
            // Keputusan Farhan 2026-12-09: best match first (tier, then open now, then score); the rest follow the
            // "Buka terdekat" order below.
            ->when($this->sort === 'match', function (Builder $query): void {
                $ranks = $this->matchRanks();

                if ($ranks === []) {
                    return;
                }

                $today = CarbonImmutable::today()->toDateString();
                $by_id = fn (array $values, int $else): array => [
                    'case id '.implode(' ', array_fill(0, count($values), 'when ? then ?')).' else ? end',
                    [...array_merge(...array_map(fn (int $id, int $value): array => [$id, $value], array_keys($values), $values)), $else],
                ];

                $query->orderByRaw(...$by_id($ranks['tier'], 9))
                    ->orderByRaw('case when (opening_date is null or opening_date <= ?) and (closing_date >= ? or (closing_date is null and opening_date is not null)) then 0 else 1 end', [$today, $today])
                    ->orderByRaw(...$by_id($ranks['score'], 999));
            })
            ->when($this->sort === 'requirements', fn (Builder $query) => $query->orderBy('requirement_count'))
            ->when($this->sort === 'name', fn (Builder $query) => $query->orderBy('scholarship_name'))
            ->when($this->sort === 'deadline', fn (Builder $query) => $query
                ->orderByRaw('closing_date is null')
                ->orderBy('closing_date'))
            // Keputusan Farhan 2026-12-08 (default): open now first (closing soonest), then the nearest opening date,
            // then the nearest usual month, then the rest. Same order as Scholarship::opensSoonKey().
            ->when(in_array($this->sort, ['match', 'opening'], true) || ! array_key_exists($this->sort, self::SORTS), function (Builder $query): void {
                $today = CarbonImmutable::today()->toDateString();
                $month = CarbonImmutable::today()->month;

                // Keputusan Farhan 2026-12-08: open now first (closing soonest first, no closing date last), then the
                // ones opening soonest (a set date, then the usual month), then unknown, and closed ones last.
                $open = '(opening_date is null or opening_date <= ?) and (closing_date >= ? or (closing_date is null and opening_date is not null))';
                $soon = 'opening_date > ?';
                $usual = 'usual_open_month is not null';
                $closed = 'closing_date < ?';

                $query
                    ->orderByRaw("case when {$open} then 0 when {$soon} then 1 when {$usual} then 2 when {$closed} then 4 else 3 end", [$today, $today, $today, $today])
                    ->orderByRaw("case when {$open} then (case when closing_date is null then '9999-12-31' else closing_date end) when {$soon} then opening_date else '9999-12-31' end", [$today, $today, $today])
                    ->orderByRaw('case when usual_open_month is null then 99 else (usual_open_month + 12 - ?) % 12 end', [$month])
                    ->orderByDesc('closing_date');
            })
            ->orderBy('id');
    }

    /**
     * Match keys of every scholarship matched to the mentee's profile, best first: the tier group (0 = Sangat Cocok)
     * and 100 minus the score, both keyed by id. Empty when the mentee has no completed profile. Computed once per
     * request; the list orders by tier, then open now, then score, then the nearest opening.
     *
     * @return array{tier: array<int, int>, score: array<int, int>}|array{}
     */
    private function matchRanks(): array
    {
        if ($this->match_ranks !== null) {
            return $this->match_ranks;
        }

        $user = $this->user();

        if (! $user->hasCompletedProfile()) {
            return $this->match_ranks = [];
        }

        $matches = app(ScholarshipMatchingServiceInterface::class)->match(UserProfileData::fromUser($user->loadMissing('cluster')));

        if ($matches->isEmpty()) {
            return $this->match_ranks = [];
        }

        return $this->match_ranks = [
            'tier' => $matches->mapWithKeys(fn (ScholarshipMatchData $match): array => [$match->scholarship->id => 3 - $match->tier->weight()])->all(),
            'score' => $matches->mapWithKeys(fn (ScholarshipMatchData $match): array => [$match->scholarship->id => 100 - $match->score])->all(),
        ];
    }

    /**
     * 0 when registration is running today, 1 otherwise (a sort key).
     */
    private function isOpenNow(?Scholarship $scholarship): int
    {
        return $scholarship !== null && $scholarship->windowState()['state'] === 'open' ? 0 : 1;
    }

    /**
     * The semester filter as a number, or null when empty or not a valid semester (it comes from the URL).
     */
    private function semesterFilter(): ?int
    {
        $semester = filter_var($this->semester, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 14]]);

        return $semester === false ? null : $semester;
    }

    /**
     * Get the distinct locations offered for the location filter.
     *
     * @return array<int, string>
     */
    private function locations(): array
    {
        /** @var array<int, string> $locations */
        $locations = ContentCache::remember(
            'scholarship-locations',
            fn (): array => Scholarship::query()
                ->whereNotNull('location')
                ->where('location', '!=', '')
                ->distinct()
                ->orderBy('location')
                ->pluck('location')
                ->all(),
        );

        return $locations;
    }
}
