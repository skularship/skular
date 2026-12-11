<?php

namespace App\Livewire\Scholarships;

use App\Contracts\ScholarshipCalendarServiceInterface;
use App\Enums\EducationLevel;
use App\Enums\FundingType;
use App\Enums\LocationScope;
use App\Enums\ScholarshipRequirement;
use App\Enums\ScholarshipStatus;
use App\Models\Scholarship;
use App\Services\ContentCache;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Kalender Beasiswa (masukan mentee 2026-12-06; keputusan Farhan 2026-12-08: layout like a real wall calendar). One
 * month at a time: a Monday-Sunday grid with the scholarships that open (green) or close (red) on each day, the ones
 * that usually open this month (estimate), and on phones an agenda list under a compact grid. Months move from last
 * January to next December. Revisi 2026-12-10 (Farhan): the same filters as the Beasiswa list (shared partial
 * scholarships/partials/filter-fields, same URL keys, so switching views keeps the filter) plus "Pilihanku saja".
 */
#[Title('Kalender Beasiswa')]
class Calendar extends Component
{
    /**
     * Shown year (URL ?tahun=).
     */
    #[Url(as: 'tahun')]
    public int $year = 0;

    /**
     * Shown month 1-12 (URL ?bulan=).
     */
    #[Url(as: 'bulan')]
    public int $month = 0;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'jenjang', except: '')]
    public string $level = '';

    #[Url(as: 'cakupan', except: '')]
    public string $scope = '';

    #[Url(as: 'lokasi', except: '')]
    public string $location = '';

    #[Url(as: 'negara', except: '')]
    public string $country = '';

    #[Url(as: 'provinsi', except: '')]
    public string $province = '';

    #[Url(as: 'khusus', except: '')]
    public string $special = '';

    #[Url(as: 'dana', except: '')]
    public string $funding = '';

    #[Url(as: 'semester', except: '')]
    public string $semester = '';

    /**
     * Requirement tags the mentee does not have (same key as the Beasiswa list).
     *
     * @var list<string>
     */
    #[Url(as: 'tanpa', except: [])]
    public array $lacking = [];

    /**
     * Only the mentee's own scholarships.
     */
    #[Url(as: 'pilihanku', except: false)]
    public bool $only_mine = false;

    /**
     * Start on the current month unless the URL says otherwise.
     */
    public function mount(): void
    {
        $this->year = $this->year === 0 ? now()->year : $this->year;
        $this->month = $this->month === 0 ? now()->month : $this->month;
        $this->clamp();
    }

    /**
     * Move one month back (-1) or forward (+1).
     */
    public function shiftMonth(int $step): void
    {
        $index = $this->year * 12 + ($this->month - 1) + ($step < 0 ? -1 : 1);
        $this->year = intdiv($index, 12);
        $this->month = $index % 12 + 1;
        $this->clamp();
    }

    /**
     * Back to this month.
     */
    public function today(): void
    {
        $this->year = now()->year;
        $this->month = now()->month;
    }

    /**
     * Toggle one requirement the mentee does not have.
     */
    public function toggleRequirement(string $tag): void
    {
        if (ScholarshipRequirement::tryFrom($tag) === null) {
            return;
        }

        $this->lacking = in_array($tag, $this->lacking, true)
            ? array_values(array_diff($this->lacking, [$tag]))
            : [...$this->lacking, $tag];
    }

    /**
     * Check every requirement again.
     */
    public function checkAllRequirements(): void
    {
        $this->lacking = [];
    }

    /**
     * Clear every filter.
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
        $this->only_mine = false;
    }

    /**
     * Kept for old links/tests: move a whole year.
     */
    public function shiftYear(int $step): void
    {
        $this->year += $step < 0 ? -1 : 1;
        $this->clamp();
    }

    /**
     * Press-and-hold preview of one scholarship (revisi 2026-12-10, Farhan: "tap & hold nama untuk lihat preview").
     * Only scholarships the calendar can show (active or closed, not drafts); no mentee data.
     *
     * @param  int  $id  Scholarship id.
     * @return array{id: int, name: string, institution: string|null, level: string, logo: string|null, benefit: string|null, openness: string, closes: string|null, gpa: string|null, age: int|null, url: string}|null
     */
    #[Renderless]
    public function preview(int $id): ?array
    {
        $scholarship = Scholarship::query()
            ->whereKey($id)
            ->whereIn('status', [ScholarshipStatus::Active, ScholarshipStatus::Closed])
            ->first();

        if (! $scholarship instanceof Scholarship) {
            return null;
        }

        $gpa = $scholarship->minimumGpa();

        return [
            'id' => $scholarship->id,
            'name' => (string) $scholarship->scholarship_name,
            'institution' => filled($scholarship->institution) ? (string) $scholarship->institution : null,
            'level' => $scholarship->level->label(),
            'logo' => $scholarship->logo_url,
            'benefit' => $scholarship->benefitLine(),
            'openness' => $scholarship->opennessLabel(),
            'closes' => $scholarship->closing_date?->translatedFormat('j F Y'),
            'gpa' => $gpa === null ? null : number_format($gpa, 2),
            'age' => $scholarship->maximum_age,
            'url' => route('scholarships.show', $scholarship),
        ];
    }

    /**
     * Render the month.
     */
    public function render(ScholarshipCalendarServiceInterface $calendar): View
    {
        $index = $this->year * 12 + $this->month - 1;
        $semester = filter_var($this->semester, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 14]]);
        $filters = [
            'search' => $this->search,
            'level' => $this->level,
            'scope' => $this->scope,
            'funding' => $this->funding,
            'location' => $this->location,
            'country' => $this->country,
            'province' => $this->province,
            'special' => $this->special,
            'semester' => $semester === false ? null : $semester,
            'lacking' => array_values(ScholarshipRequirement::sanitize($this->lacking)),
            'mine' => $this->only_mine,
        ];
        $filter_count = count(array_filter([$this->level, $this->scope, $this->funding, $this->location, $this->country, $this->province, $this->special, $semester !== false, $this->lacking !== [], $this->only_mine]));

        return view('livewire.scholarships.calendar', [
            'calendar' => $calendar->month($this->year, $this->month, Auth::id() === null ? null : (int) Auth::id(), $filters),
            'filter_count' => $filter_count,
            'levels' => EducationLevel::cases(),
            'scopes' => LocationScope::studyDestinations(),
            'fundings' => FundingType::cases(),
            'requirement_groups' => ScholarshipRequirement::grouped(),
            'locations' => $this->locations(),
            'countries' => (array) config('regions.countries', []),
            'provinces' => (array) config('regions.provinces', []),
            'specials' => Index::SPECIALS,
            // The list keeps the same filter when the mentee switches back.
            'list_url' => route('scholarships.index', array_filter([
                'q' => $this->search, 'jenjang' => $this->level, 'cakupan' => $this->scope, 'lokasi' => $this->location,
                'negara' => $this->country, 'provinsi' => $this->province, 'khusus' => $this->special,
                'dana' => $this->funding, 'semester' => $this->semester, 'tanpa' => $this->lacking,
            ], fn (mixed $value): bool => $value !== '' && $value !== [])),
            'is_this_month' => $this->year === now()->year && $this->month === now()->month,
            'can_back' => $index > $this->minIndex(),
            'can_forward' => $index < $this->maxIndex(),
            'weekdays' => ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],
        ]);
    }

    /**
     * Distinct locations for the location filter (same cache as the Beasiswa list).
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

    /**
     * Keep the month between January last year and December next year.
     */
    private function clamp(): void
    {
        $this->month = max(1, min(12, $this->month));
        $index = max($this->minIndex(), min($this->maxIndex(), $this->year * 12 + $this->month - 1));
        $this->year = intdiv($index, 12);
        $this->month = $index % 12 + 1;
    }

    /**
     * January of last year as a month index (year * 12 + month - 1).
     */
    private function minIndex(): int
    {
        return (now()->year - 1) * 12;
    }

    /**
     * December of next year as a month index.
     */
    private function maxIndex(): int
    {
        return (now()->year + 1) * 12 + 11;
    }
}
