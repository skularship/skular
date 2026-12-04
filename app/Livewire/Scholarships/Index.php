<?php

namespace App\Livewire\Scholarships;

use App\Contracts\ActivityTrackerInterface;
use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Contracts\ScholarshipMatchingServiceInterface;
use App\Data\ScholarshipMatchData;
use App\Data\UserProfileData;
use App\Enums\ActivityName;
use App\Enums\EducationLevel;
use App\Enums\LocationScope;
use App\Enums\ScholarshipStatus;
use App\Livewire\Concerns\CelebratesSmallWins;
use App\Models\Scholarship;
use App\Models\User;
use App\Services\ContentCache;
use App\Services\ScholarshipApplicationService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * "Beasiswa", one page for every scholarship (revisi 2026-12-04 malam): "Pilihanku" on top (the mentee's chosen
 * scholarships, max five), then "Rekomendasi" (matched to Profil Diri, with a special border, only while no search
 * or filter is active), then every other open scholarship. A tap on the check moves a card into "Pilihanku"
 * (select) or out of it (deselect, only while nothing was prepared yet); the five-scholarship cap and every rule
 * are enforced by ScholarshipApplicationService.
 *
 * Draft and archived scholarships are never listed. Closed scholarships are hidden by default and can be revealed
 * with an explicit filter. Mentees without a profile see the "Cari beasiswa yang cocok untukku" card instead of
 * recommendations. Filters stay folded behind one "Filter" button.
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

    #[Url(as: 'ditutup', except: false)]
    public bool $include_closed = false;

    #[Url(as: 'urut', except: 'deadline')]
    public string $sort = 'deadline';

    /**
     * Filters whose change is tracked; the search text itself is never stored.
     *
     * @var array<int, string>
     */
    private const FILTERS = ['search', 'level', 'scope', 'location', 'include_closed', 'sort'];

    /**
     * Record that the mentee opened the catalog.
     */
    public function mount(ActivityTrackerInterface $tracker): void
    {
        $tracker->track(ActivityName::ScholarshipsViewed);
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
            $this->dispatch('toast', variant: 'warning', text: __('Pilihanmu sudah :max. Lepas salah satu dulu ya.', ['max' => ScholarshipApplicationService::MAX_SELECTIONS]));

            return;
        }

        if ($applications->unavailableIds([$scholarship_id]) !== []) {
            $this->dispatch('toast', variant: 'warning', text: __('Beasiswa ini sudah tidak dibuka untuk pendaftaran.'));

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
        $this->include_closed = false;
        $this->sort = 'deadline';
        $this->resetPage();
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
        $filtering = $this->search !== '' || $this->level !== '' || $this->scope !== '' || $this->location !== '' || $this->include_closed;
        $recommended = $filtering || ! $user->hasCompletedProfile() ? collect() : $this->recommendations($user, $selected_ids);
        $hidden_ids = $filtering ? $selected_ids : [...$selected_ids, ...$recommended->pluck('scholarship.id')->all()];

        return view('livewire.scholarships.index', [
            'mine' => $mine,
            'recommended' => $recommended,
            'scholarships' => $this->query()->whereNotIn('id', $hidden_ids)->paginate(9),
            'filtering' => $filtering,
            'active_filters' => $this->activeFilters(),
            'levels' => EducationLevel::cases(),
            // Every stored scope is offered: production records mostly hold a
            // funding category (Penuh, Parsial, Tunjangan saja), so a filter
            // limited to study destinations would always return nothing.
            'scopes' => LocationScope::cases(),
            'locations' => $this->locations(),
            'selected_ids' => $selected_ids,
            'selected_count' => $selected_count,
            'max_selections' => ScholarshipApplicationService::MAX_SELECTIONS,
            'at_limit' => $selected_count >= ScholarshipApplicationService::MAX_SELECTIONS,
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
        $matches = app(ScholarshipMatchingServiceInterface::class)
            ->match(UserProfileData::fromUser($user->loadMissing('cluster')))
            ->filter(fn (ScholarshipMatchData $match): bool => $match->scholarship->is_open && ! in_array($match->scholarship->id, $selected_ids, true))
            ->take(self::RECOMMENDATIONS)
            ->values();

        $models = Scholarship::query()->whereIn('id', $matches->map(fn (ScholarshipMatchData $match): int => $match->scholarship->id)->all())->get()->keyBy('id');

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

        if ($this->include_closed) {
            $chips[] = ['property' => 'include_closed', 'label' => __('Termasuk yang ditutup')];
        }

        return $chips;
    }

    /**
     * Remove one filter chip.
     *
     * @param  string  $property  level | scope | location | include_closed.
     */
    public function clearFilter(string $property): void
    {
        match ($property) {
            'level' => $this->level = '',
            'scope' => $this->scope = '',
            'location' => $this->location = '',
            'include_closed' => $this->include_closed = false,
            default => null,
        };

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
            ->when($this->sort === 'name', fn (Builder $query) => $query->orderBy('scholarship_name'))
            ->when($this->sort === 'deadline', fn (Builder $query) => $query
                ->orderByRaw('closing_date is null')
                ->orderBy('closing_date'))
            ->orderBy('id');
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
