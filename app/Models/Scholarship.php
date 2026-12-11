<?php

namespace App\Models;

use App\Contracts\ScholarshipImageServiceInterface;
use App\Contracts\ScholarshipLogoServiceInterface;
use App\Contracts\ScholarshipResearchServiceInterface;
use App\Enums\CampusType;
use App\Enums\DoubleFunding;
use App\Enums\EducationLevel;
use App\Enums\FundingType;
use App\Enums\Gender;
use App\Enums\LocationScope;
use App\Enums\ScholarshipKnowledge;
use App\Enums\ScholarshipRequirement;
use App\Enums\ScholarshipStatus;
use App\Enums\SpecialGroup;
use App\Enums\StudyField;
use App\Http\Controllers\ScholarshipMediaController;
use App\Services\ContentCache;
use App\Support\FundingAmount;
use App\Support\LanguageScore;
use Carbon\CarbonImmutable;
use Database\Factories\ScholarshipFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $scholarship_name
 * @property string|null $institution
 * @property int|null $cluster_id
 * @property EducationLevel $level
 * @property string|null $location
 * @property LocationScope|null $scope
 * @property bool $sktm_require
 * @property string|null $minimum_value
 * @property int|null $duplicate_of_id The row this one repeats (hidden from mentees, never deleted, 2026-12-08).
 * @property bool $not_duplicate Marked by the team: never treated as a duplicate.
 * @property CarbonImmutable|null $booklet_searched_at Last time the booklet was looked for (official site, then internet).
 * @property int|null $minimum_report Minimum average report grade 0-100 for school-level scholarships (2026-12-08).
 * @property int|null $maximum_age
 * @property Gender|null $gender Gender the scholarship is limited to (revisi 2026-12-09), null = everyone.
 * @property int|null $min_semester Lowest current semester accepted (null = no lower limit).
 * @property int|null $max_semester Highest current semester accepted (null = no upper limit).
 * @property array<int, int|string>|null $school_grades School grades (7-12) accepted while still at school (revisi 2026-12-10, null/empty = no limit).
 * @property int|null $max_graduate_years Graduates accepted up to this many years after graduating (null = no limit, or no graduates when school_grades is set).
 * @property array<string, float>|null $language_minimums Minimum language score per test key of App\Support\LanguageScore (any one is enough).
 * @property array<int, string>|null $special_groups SpecialGroup values the scholarship is only for (null/empty = everyone).
 * @property array<int, string>|null $study_fields StudyField values accepted (null/empty = every field).
 * @property array<int, string>|null $campus_types CampusType values accepted (null/empty = every kind).
 * @property array<int, string>|null $campuses Only these campuses (names, null/empty = any campus).
 * @property array<int, string>|null $provinces Only mentees from these provinces (config/regions.php, null/empty = all).
 * @property array<int, string>|null $destination_countries Countries the study takes place in (config regions.countries, null/empty = any or in Indonesia).
 * @property DoubleFunding|null $double_funding Whether it may be held with another scholarship (null = the source does not say).
 * @property bool $disability_lane Has a lane/quota for students with a disability next to the general lane.
 * @property string|null $eligibility_source Who checked the eligibility limits: ai | admin (admin is never overwritten by the AI).
 * @property CarbonImmutable|null $eligibility_checked_at When the eligibility limits were last checked (null = never: matching never calls it "Sangat Cocok").
 * @property CarbonImmutable|null $opening_date
 * @property CarbonImmutable|null $closing_date
 * @property int|null $usual_open_month Month (1-12) it usually opens, for the Kalender Beasiswa.
 * @property int|null $estimated_quota
 * @property string|null $link
 * @property string|null $image_path Optional card image on the public disk (never an organiser logo).
 * @property string|null $logo_path Scholarship logo on the public disk (ScholarshipLogoService), shown small with the "tidak berafiliasi" note.
 * @property string|null $logo_source Who set the logo: ai | admin (an admin logo is never replaced automatically).
 * @property string|null $logo_source_url Address the AI took the logo from, for the team to check.
 * @property CarbonImmutable|null $logo_fetched_at When the AI last stored a logo.
 * @property CarbonImmutable|null $verification_date
 * @property string|null $note
 * @property array<int, string>|null $key_benefits
 * @property array<int, string>|null $values_sought
 * @property ScholarshipStatus $status
 * @property bool $requires_essay Whether the selection asks for an essay or motivation letter.
 * @property bool $requires_interview Whether the selection has an interview.
 * @property bool $requires_language_test Whether the selection asks for a language test score.
 * @property string|null $video_url Optional material video (YouTube link) shown on "Seleksi Berkas".
 * @property FundingType|null $funding_type Pendanaan (penuh/parsial/tunjangan), apart from the destination in scope.
 * @property string|null $funding_summary Short benefit line on the card, e.g. "Kuliah + Rp3 jt/bulan".
 * @property int|null $benefit_value Rupiah value of the whole benefit (the lower bound of a range), for the funding headline and "Benefit terbesar".
 * @property int|null $benefit_value_max Upper bound of the total when only a range is known (permintaan Farhan 2026-12-09).
 * @property string|null $funding_precision exact | around, null = no trusted total (the headline shows the funding type).
 * @property string|null $funding_basis What the total covers, e.g. "selama 1 tahun", "per tahun".
 * @property int|null $funding_year The year the funding figures were published for.
 * @property array<int, array{label: string, amount: int|null, amount_max?: int|null, unit?: string|null, currency?: string|null, note?: string|null, source_url?: string|null, confirmations?: int|null, origin?: string|null}>|null $funding_breakdown Itemised funding, each with its source and the number of independent sites that state the amount.
 * @property string|null $funding_source Who wrote the funding detail: ai | admin (admin is never replaced by the AI).
 * @property array<int, string>|null $requirement_tags ScholarshipRequirement values.
 * @property int $requirement_count Cached number of requirements, for "Syarat paling sedikit".
 * @property ScholarshipKnowledge $knowledge_status Admin-only stage: info | learned.
 * @property string|null $analysis_status AI analysis: processing | done | failed | unsourced (no stage with a source, general knowledge not used), null = not started.
 * @property CarbonImmutable|null $analyzed_at
 * @property CarbonImmutable|null $learned_at
 * @property array<int, array{key: string, name: string, detail: string|null, required: bool, example: string|null, source_url: string|null, source_quote?: string|null, verified?: bool}>|null $research_documents Berkas checklist (AI or team); AI rows always have a source; verified = checked by the team, never replaced by the AI.
 * @property array<int, array{label: string, url: string|null, note: string}>|null $research_sources What the AI read ("Cek sumber").
 * @property array<int, array{title: string, url: string, kind: string}>|null $research_files Official files (guidebook, juknis).
 * @property array<int, array{kind: string, title: string, body: string|null, example: string|null, timing: string|null, source_url: string|null, after_submit?: bool|null, source_quote?: string|null}>|null $research_stages Selection stages and what each needs, read by the AI (revisi 2026-12-05), with their phase and source quote (2026-12-08).
 * @property string|null $research_status processing | done | failed | unverified (the AI found no berkas at all) | admin (written by the team, never replaced), null = never researched.
 * @property CarbonImmutable|null $research_started_at
 * @property CarbonImmutable|null $researched_at "Last updated" of the AI research.
 * @property array<string, array{url: string|null, quote: string|null}>|null $research_field_sources Where each eligibility/schedule value the AI filled was read (url null = general knowledge).
 * @property CarbonImmutable|null $deep_researched_at When the one-time deep research (pages + booklet) finished; the nightly job skips it afterwards.
 * @property int $deep_research_attempts Deep research runs tried (a failing site is tried at most ai.scholarship_research.deep.max_attempts times).
 * @property int|null $quality_rating Data quality 1-5 (rating kualitas data, revisi 2026-12-10); null = not rated yet (needs Tugas 2).
 * @property string|null $quality_source curated (automatic, from the curation confidence) | admin (an admin checked the data).
 * @property CarbonImmutable|null $quality_rated_at When the current rating was given; mentee reports after it question the rating.
 * @property int|null $quality_rated_by Admin who gave the current rating.
 * @property string|null $quality_note Why the admin gave the current rating.
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read string|null $image_url Public URL of the card image, or null for the placeholder.
 * @property-read string|null $logo_url Public URL of the scholarship logo, or null.
 * @property-read Cluster|null $cluster
 * @property-read Collection<int, ScholarshipApplication> $applications
 * @property-read Collection<int, Module> $templateModules
 * @property-read Collection<int, User> $applicants
 * @property-read Collection<int, ScholarshipInfoReport> $infoReports
 * @property-read Collection<int, ScholarshipStep> $steps
 * @property-read Collection<int, ScholarshipQualityRating> $qualityRatings
 * @property-read User|null $qualityRater
 */
#[Fillable([
    'scholarship_name',
    'institution',
    'cluster_id',
    'level',
    'location',
    'scope',
    'sktm_require',
    'minimum_value',
    'minimum_report',
    'duplicate_of_id',
    'not_duplicate',
    'maximum_age',
    'gender',
    'min_semester',
    'max_semester',
    'school_grades',
    'max_graduate_years',
    'language_minimums',
    'special_groups',
    'study_fields',
    'campus_types',
    'campuses',
    'provinces',
    'destination_countries',
    'double_funding',
    'disability_lane',
    'eligibility_source',
    'eligibility_checked_at',
    'opening_date',
    'closing_date',
    'usual_open_month',
    'estimated_quota',
    'link',
    'image_path',
    'logo_path',
    'logo_source',
    'logo_source_url',
    'logo_fetched_at',
    'verification_date',
    'note',
    'key_benefits',
    'values_sought',
    'status',
    'requires_essay',
    'requires_interview',
    'requires_language_test',
    'video_url',
    'funding_type',
    'funding_summary',
    'benefit_value',
    'benefit_value_max',
    'funding_precision',
    'funding_basis',
    'funding_year',
    'funding_breakdown',
    'funding_source',
    'requirement_tags',
    'knowledge_status',
    'analysis_status',
    'analyzed_at',
    'learned_at',
    'research_documents',
    'research_sources',
    'research_files',
    'research_stages',
    'research_status',
    'research_started_at',
    'researched_at',
    'research_field_sources',
    'deep_researched_at',
    'deep_research_attempts',
])]
class Scholarship extends Model
{
    /** @use HasFactory<ScholarshipFactory> */
    use HasFactory;

    /**
     * SQL expression of the grouping key of a scholarship name: one card per name whatever its letter case or
     * surrounding spaces (bug "BSI muncul 2 kali", masukan mentee 2026-12-09). Must stay in step with nameKey().
     */
    public const NAME_KEY_SQL = 'lower(trim(scholarship_name))';

    /**
     * Lowest admin data quality rating that locks the scholarship's data from the AI (rating kualitas data).
     */
    public const QUALITY_LOCK_MIN = 3;

    /**
     * Requirement tags that are a language score the mentee brings (revisi 2026-12-09: they add the Tes Bahasa step).
     *
     * @var list<string>
     */
    public const LANGUAGE_SCORE_TAGS = ['ielts', 'toefl_ibt', 'toefl_itp', 'duolingo', 'toeic'];

    /**
     * A berkas named like an essay or motivation letter (revisi 2026-12-09: it adds the Esai / Motlet step).
     */
    public const ESSAY_DOCUMENT_PATTERN = '/\b(esai|essay|motlet|motivation letter|surat motivasi|letter of motivation|personal statement|statement of purpose|karya tulis)\b/i';

    /**
     * Default attribute values (mirrors the column defaults so a fresh model reads them before a refresh).
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'knowledge_status' => 'info',
        'requirement_count' => 0,
        'deep_research_attempts' => 0,
    ];

    /**
     * Flush cached public catalog data when a scholarship changes.
     */
    protected static function booted(): void
    {
        // Applications cascade on delete, so removing a scholarship that
        // mentees selected would silently erase their submissions, proofs and
        // reported results. Such scholarships are closed or archived instead.
        static::deleting(function (Scholarship $scholarship): bool {
            return ! $scholarship->hasMenteeHistory();
        });

        // The cached requirement count drives "Syarat paling sedikit" without JSON functions in SQL.
        static::saving(function (Scholarship $scholarship): void {
            $scholarship->requirement_count = $scholarship->countRequirements();

            // Data beasiswa 2026-12-08: limits the team marks as checked (or edits while marked) are stamped checked
            // now; clearing the mark means "not checked" again, so matching stops calling it "Sangat Cocok".
            if ($scholarship->eligibility_source === 'admin' && $scholarship->isDirty(['eligibility_source', 'study_fields', 'campus_types', 'campuses', 'provinces', 'minimum_value', 'minimum_report', 'maximum_age', 'gender', 'sktm_require', 'min_semester', 'max_semester', 'school_grades', 'max_graduate_years', 'language_minimums', 'special_groups', 'destination_countries', 'double_funding', 'disability_lane'])) {
                $scholarship->eligibility_checked_at = CarbonImmutable::now();
            } elseif ($scholarship->eligibility_source === null && $scholarship->isDirty('eligibility_source')) {
                $scholarship->eligibility_checked_at = null;
            }

            // A logo saved from the admin form (not by the AI fetcher, which also stamps logo_fetched_at) belongs to
            // the team from now on, so the AI never replaces it; clearing it lets the AI pick one again.
            if ($scholarship->isDirty('logo_path') && ! $scholarship->isDirty('logo_fetched_at')) {
                $scholarship->logo_source = filled($scholarship->logo_path) ? ScholarshipLogoServiceInterface::SOURCE_ADMIN : null;
                $scholarship->logo_source_url = null;
            }

            // Verifikasi bertahap (keputusan Farhan 2026-12-08, replaces "any admin save owns the whole list"): each
            // document saved from the admin form is verified (locked from the AI) when the team ticks it, and a row the
            // team added itself is verified. The list is the team's (status admin) once every row is verified; until
            // then the AI may still add documents next to the verified ones. Emptying it lets the AI research again.
            if ($scholarship->isDirty('research_documents') && ! $scholarship->isDirty('research_status')) {
                $documents = [];

                // The admin form sends raw rows (any key may be missing), so they are read from the raw attribute.
                $raw = json_decode((string) ($scholarship->getAttributes()['research_documents'] ?? '[]'), true);

                foreach (is_array($raw) ? array_values($raw) : [] as $document) {
                    if (! is_array($document)) {
                        continue;
                    }

                    $name = trim((string) ($document['name'] ?? ''));

                    if ($name === '') {
                        continue;
                    }

                    $documents[] = [
                        // A row without a key was added by the team.
                        'verified' => blank($document['key'] ?? null) || filter_var($document['verified'] ?? false, FILTER_VALIDATE_BOOLEAN),
                        'key' => filled($document['key'] ?? null) ? (string) $document['key'] : substr(md5(mb_strtolower($name)), 0, 10),
                        'name' => mb_substr($name, 0, 80),
                        'detail' => filled($document['detail'] ?? null) ? (string) $document['detail'] : null,
                        'required' => (bool) ($document['required'] ?? true),
                        'example' => filled($document['example'] ?? null) ? (string) $document['example'] : null,
                        'source_url' => filled($document['source_url'] ?? null) ? (string) $document['source_url'] : null,
                        'source_quote' => filled($document['source_quote'] ?? null) ? (string) $document['source_quote'] : null,
                    ];
                }

                $all_verified = $documents !== [] && array_filter($documents, fn (array $document): bool => ! $document['verified']) === [];

                $scholarship->research_documents = $documents;
                $scholarship->research_status = match (true) {
                    $documents === [] => null,
                    $all_verified => ScholarshipResearchServiceInterface::STATUS_ADMIN,
                    $scholarship->getOriginal('research_status') === ScholarshipResearchServiceInterface::STATUS_ADMIN => 'done',
                    default => $scholarship->getOriginal('research_status') ?? 'done',
                };
            }
        });

        static::saved(function (): void {
            ContentCache::bump();
        });

        // A replaced or cleared card image is removed from the public disk so
        // orphaned files never pile up.
        static::updated(function (Scholarship $scholarship): void {
            if ($scholarship->wasChanged('image_path')) {
                $previous = $scholarship->getOriginal('image_path');

                app(ScholarshipImageServiceInterface::class)->delete(is_string($previous) ? $previous : null);
            }

            if ($scholarship->wasChanged('logo_path') && is_string($previous_logo = $scholarship->getOriginal('logo_path')) && $previous_logo !== '') {
                Storage::disk(ScholarshipLogoServiceInterface::DISK)->delete($previous_logo);
            }
        });

        static::deleted(function (Scholarship $scholarship): void {
            app(ScholarshipImageServiceInterface::class)->delete($scholarship->image_path);

            if (filled($scholarship->logo_path)) {
                Storage::disk(ScholarshipLogoServiceInterface::DISK)->delete((string) $scholarship->logo_path);
            }

            ContentCache::bump();
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => EducationLevel::class,
            'scope' => LocationScope::class,
            'status' => ScholarshipStatus::class,
            'sktm_require' => 'boolean',
            'requires_essay' => 'boolean',
            'requires_interview' => 'boolean',
            'requires_language_test' => 'boolean',
            'minimum_value' => 'decimal:2',
            'minimum_report' => 'integer',
            'duplicate_of_id' => 'integer',
            'not_duplicate' => 'boolean',
            'booklet_searched_at' => 'immutable_datetime',
            'maximum_age' => 'integer',
            'gender' => Gender::class,
            'min_semester' => 'integer',
            'max_semester' => 'integer',
            'school_grades' => 'array',
            'max_graduate_years' => 'integer',
            'language_minimums' => 'array',
            'special_groups' => 'array',
            'study_fields' => 'array',
            'campus_types' => 'array',
            'campuses' => 'array',
            'provinces' => 'array',
            'destination_countries' => 'array',
            'double_funding' => DoubleFunding::class,
            'disability_lane' => 'boolean',
            'eligibility_checked_at' => 'immutable_datetime',
            'estimated_quota' => 'integer',
            'opening_date' => 'date',
            'closing_date' => 'date',
            'usual_open_month' => 'integer',
            'verification_date' => 'date',
            'key_benefits' => 'array',
            'values_sought' => 'array',
            'funding_type' => FundingType::class,
            'benefit_value' => 'integer',
            'benefit_value_max' => 'integer',
            'funding_year' => 'integer',
            'funding_breakdown' => 'array',
            'requirement_tags' => 'array',
            'requirement_count' => 'integer',
            'knowledge_status' => ScholarshipKnowledge::class,
            'analyzed_at' => 'immutable_datetime',
            'learned_at' => 'immutable_datetime',
            'research_documents' => 'array',
            'research_sources' => 'array',
            'research_files' => 'array',
            'research_stages' => 'array',
            'research_started_at' => 'immutable_datetime',
            'researched_at' => 'immutable_datetime',
            'research_field_sources' => 'array',
            'deep_researched_at' => 'immutable_datetime',
            'deep_research_attempts' => 'integer',
            'logo_fetched_at' => 'immutable_datetime',
            'quality_rating' => 'integer',
            'quality_rated_at' => 'immutable_datetime',
        ];
    }

    /**
     * Get the public URL of the card image, or null when the placeholder should be shown.
     *
     * @return Attribute<string|null, never>
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => filled($this->image_path)
            ? ScholarshipMediaController::urlFor((string) $this->image_path)
            : null);
    }

    /**
     * Get the public URL of the scholarship logo, or null when there is none.
     *
     * @return Attribute<string|null, never>
     */
    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => filled($this->logo_path)
            ? ScholarshipMediaController::urlFor((string) $this->logo_path)
            : null);
    }

    /**
     * Scope the query to scholarships mentees can apply for.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->whereIn('status', [ScholarshipStatus::Active, ScholarshipStatus::Closed])->whereNull('duplicate_of_id');
    }

    /**
     * Booklets read for this scholarship (keputusan Farhan 2026-12-08 malam).
     *
     * @return HasMany<ScholarshipBooklet, $this>
     */
    public function booklets(): HasMany
    {
        return $this->hasMany(ScholarshipBooklet::class);
    }

    /**
     * Scope the query to rows that repeat no other scholarship (keputusan Farhan 2026-12-08: "beasiswa double").
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function original(Builder $query): void
    {
        $query->whereNull('duplicate_of_id');
    }

    /**
     * Scope the query to scholarships currently accepting registrations.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where('status', ScholarshipStatus::Active)
            ->whereNull('duplicate_of_id')
            ->where(fn (Builder $query) => $query
                ->whereNull('closing_date')
                ->orWhereDate('closing_date', '>=', CarbonImmutable::today()));
    }

    /**
     * Scope the query to scholarships a mentee may add to Pilihanku (keputusan Farhan 2026-12-09, "masuk belum
     * dibuka"): every active, non-duplicate scholarship, including one whose window already closed, because it is
     * prepared for its next cycle.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function selectable(Builder $query): void
    {
        $query->where('status', ScholarshipStatus::Active)->whereNull('duplicate_of_id');
    }

    /**
     * Determine whether the scholarship is currently accepting registrations.
     */
    public function isOpen(): bool
    {
        return $this->status->isOpen($this->closing_date);
    }

    /**
     * Determine whether a mentee may add this scholarship to Pilihanku (same rule as the selectable() scope).
     */
    public function isSelectable(): bool
    {
        return $this->status === ScholarshipStatus::Active && $this->duplicate_of_id === null;
    }

    /**
     * Determine whether this cycle's registration already closed (closing date before today), so the scholarship
     * waits for its next cycle ("Belum dibuka").
     */
    public function hasClosedThisCycle(?CarbonImmutable $today = null): bool
    {
        $today = ($today ?? CarbonImmutable::today())->startOfDay();

        return $this->closing_date !== null && $this->closing_date->startOfDay()->lessThan($today);
    }

    /**
     * Month the next cycle usually opens (1-12): the usual month, else the month of the last opening date, else null.
     */
    public function nextOpenMonth(): ?int
    {
        if ($this->usual_open_month !== null && $this->usual_open_month >= 1 && $this->usual_open_month <= 12) {
            return $this->usual_open_month;
        }

        return $this->opening_date?->month;
    }

    /**
     * Registration window as a short range (keputusan Farhan 2026-12-08: show when it opens, not only when it
     * closes): "1 Feb - 31 Mar 2027", "Biasanya buka Feb, tutup 31 Mar 2027", "Biasanya buka Februari", or null.
     */
    public function windowLabel(): ?string
    {
        $open = $this->opening_date;
        $close = $this->closing_date;
        $usual = $this->usual_open_month !== null && $this->usual_open_month >= 1 && $this->usual_open_month <= 12
            ? CarbonImmutable::create(2000, $this->usual_open_month, 1)
            : null;

        // Keputusan Farhan 2026-12-09: a cycle that already closed waits for the next one, so the old range is not shown.
        if ($this->hasClosedThisCycle()) {
            $next = $this->nextOpenMonth();

            return $next !== null
                ? __('Biasanya buka :month', ['month' => self::indonesianDate(CarbonImmutable::create(2000, $next, 1), 'F')])
                : __('Terakhir tutup :date', ['date' => self::indonesianDate($close, 'j M Y')]);
        }

        if ($open !== null && $close !== null) {
            $same_year = $open->year === $close->year;

            return self::indonesianDate($open, $same_year ? 'j M' : 'j M Y').' - '.self::indonesianDate($close, 'j M Y');
        }

        if ($open !== null) {
            return __('Buka :date', ['date' => self::indonesianDate($open, 'j M Y')]);
        }

        if ($close !== null) {
            return $usual !== null
                ? __('Biasanya buka :month, tutup :date', ['month' => self::indonesianDate($usual, 'M'), 'date' => self::indonesianDate($close, 'j M Y')])
                : __('Tutup :date', ['date' => self::indonesianDate($close, 'j M Y')]);
        }

        return $usual !== null ? (string) __('Biasanya buka :month', ['month' => self::indonesianDate($usual, 'F')]) : null;
    }

    /**
     * Registration timing for the Daftar card (revisi 2026-12-11, Farhan: tell open and not-open scholarships apart,
     * registration dates only): open with a known closing date = days until it closes; opening date ahead = days
     * until it opens; otherwise the usual registration range from the last cycle or the usual month.
     *
     * @return array{state: 'open'|'soon'|'usual'|'unknown', open: bool, days: int|null, text: string, short: string|null}
     */
    public function registrationTiming(?CarbonImmutable $today = null): array
    {
        $today = ($today ?? CarbonImmutable::today())->startOfDay();
        $open = $this->opening_date?->startOfDay();
        $close = $this->closing_date?->startOfDay();

        if ($open !== null && $open->greaterThan($today)) {
            $days = (int) $today->diffInDays($open);

            return [
                'state' => 'soon', 'open' => false, 'days' => $days,
                'text' => $days === 1 ? __('buka besok') : __('buka :count hari lagi', ['count' => $days]),
                'short' => __('Buka :count hari', ['count' => $days]),
            ];
        }

        if ($close !== null && ! $close->lessThan($today)) {
            $days = (int) $today->diffInDays($close);

            return [
                'state' => 'open', 'open' => true, 'days' => $days,
                'text' => $days === 0 ? __('tutup hari ini') : __('tutup :count hari lagi', ['count' => $days]),
                'short' => $days === 0 ? __('Tutup hari ini') : __('Tutup :count hari', ['count' => $days]),
            ];
        }

        if ($open !== null && $close === null) {
            return ['state' => 'open', 'open' => true, 'days' => null, 'text' => __('tanggal tutup belum ada kabar'), 'short' => null];
        }

        $usual = $this->nextOpenMonth();

        // Both dates are known here (an open date without a close date returned above): last cycle's range.
        if ($open !== null) {
            return [
                'state' => 'usual', 'open' => false, 'days' => null,
                'text' => __('biasanya :from - :to', ['from' => self::indonesianDate($open, 'j M'), 'to' => self::indonesianDate($close, 'j M')]),
                'short' => self::indonesianDate($open, 'M') === self::indonesianDate($close, 'M')
                    ? __('Biasanya :month', ['month' => self::indonesianDate($open, 'M')])
                    : __('Biasanya :from-:to', ['from' => self::indonesianDate($open, 'M'), 'to' => self::indonesianDate($close, 'M')]),
            ];
        }

        if ($usual !== null) {
            $month = CarbonImmutable::create(2000, $usual, 1);

            return [
                'state' => 'usual', 'open' => false, 'days' => null,
                'text' => $close !== null
                    ? __('biasanya buka :month, tutup :date', ['month' => self::indonesianDate($month, 'M'), 'date' => self::indonesianDate($close, 'j M')])
                    : __('biasanya buka :month', ['month' => self::indonesianDate($month, 'F')]),
                'short' => __('Biasanya :month', ['month' => self::indonesianDate($month, 'M')]),
            ];
        }

        if ($close !== null) {
            return ['state' => 'usual', 'open' => false, 'days' => null, 'text' => __('terakhir tutup :date', ['date' => self::indonesianDate($close, 'j M')]), 'short' => null];
        }

        return ['state' => 'unknown', 'open' => false, 'days' => null, 'text' => __('jadwal daftar belum ada kabar'), 'short' => null];
    }

    /**
     * A date written in Indonesian ("Februari", "31 Mar 2027"), or an empty string without a date.
     */
    private static function indonesianDate(?CarbonImmutable $date, string $format): string
    {
        $localized = $date?->locale('id');

        return $localized instanceof CarbonImmutable ? $localized->translatedFormat($format) : '';
    }

    /**
     * Where the window stands today: open (registration running), soon (opens in the future, with days), usual
     * (only the usual month is known), closed, or unknown.
     *
     * @return array{state: string, days: int|null}
     */
    public function windowState(?CarbonImmutable $today = null): array
    {
        $today = ($today ?? CarbonImmutable::today())->startOfDay();

        if ($this->closing_date !== null && $this->closing_date->startOfDay()->lessThan($today)) {
            return ['state' => 'closed', 'days' => null];
        }

        if ($this->opening_date !== null && $this->opening_date->startOfDay()->greaterThan($today)) {
            return ['state' => 'soon', 'days' => (int) $today->diffInDays($this->opening_date->startOfDay())];
        }

        if ($this->opening_date !== null || $this->closing_date !== null) {
            return ['state' => 'open', 'days' => null];
        }

        if ($this->usual_open_month !== null && $this->usual_open_month >= 1 && $this->usual_open_month <= 12) {
            return ['state' => 'usual', 'days' => $this->daysToMonth($today, $this->usual_open_month)];
        }

        return ['state' => 'unknown', 'days' => null];
    }

    /**
     * The one openness label a mentee sees (keputusan Farhan 2026-12-09): "Sedang buka", "Belum dibuka" (opens later,
     * only the usual month is known, or this cycle already closed) or "Belum ada kabar". Admin-closed stays "Ditutup".
     */
    public function opennessLabel(?CarbonImmutable $today = null): string
    {
        if ($this->status === ScholarshipStatus::Closed) {
            return __('Ditutup');
        }

        return match ($this->windowState($today)['state']) {
            'open' => __('Sedang buka'),
            'soon', 'usual', 'closed' => __('Belum dibuka'),
            default => __('Belum ada kabar'),
        };
    }

    /**
     * Days from the start of this month to the start of the next given month (0 when it is this month).
     */
    private function daysToMonth(CarbonImmutable $today, int $month): int
    {
        $next = $today->startOfMonth()->setMonth($month);
        $next = $next->lessThan($today->startOfMonth()) ? $next->addYear() : $next;

        return (int) $today->startOfMonth()->diffInDays($next);
    }

    /**
     * Sort key "buka paling dekat": open now first (closing soonest), then the nearest opening date, then the nearest
     * usual month, then unknown. Lower is sooner.
     */
    public function opensSoonKey(?CarbonImmutable $today = null): int
    {
        $today = ($today ?? CarbonImmutable::today())->startOfDay();
        ['state' => $state, 'days' => $days] = $this->windowState($today);

        return match ($state) {
            'open' => $this->closing_date !== null ? min(999, (int) $today->diffInDays($this->closing_date->startOfDay())) : 999,
            'soon' => 1000 + (int) $days,
            'usual' => 2000 + (int) $days,
            'closed' => $this->nextOpenMonth() !== null ? 2000 + $this->daysToMonth($today, (int) $this->nextOpenMonth()) : 5000,
            default => 5000,
        };
    }

    /**
     * Benefit per effort (keputusan Farhan 2026-12-08: recommend the highest benefit-to-berkas-difficulty ratio).
     * Benefit = benefit_value in millions of rupiah when known, else a funding weight; difficulty = requirement tags +
     * berkas found by the research (at least 1).
     */
    public function valueRatio(): float
    {
        $benefit = $this->benefit_value !== null && $this->benefit_value > 0
            ? max(1.0, $this->benefit_value / 1_000_000)
            : match ($this->funding_type) {
                FundingType::Penuh => 60.0,
                FundingType::Parsial => 25.0,
                FundingType::Tunjangan => 10.0,
                default => 15.0,
            };
        $documents = is_array($this->research_documents) ? count($this->research_documents) : 0;
        $difficulty = max(1, (int) $this->requirement_count + $documents);

        return round($benefit / $difficulty, 4);
    }

    /**
     * Get the sanitised list of benefits the scholarship provides.
     *
     * @return array<int, string>
     */
    public function keyBenefits(): array
    {
        return $this->sanitisedList($this->key_benefits);
    }

    /**
     * Get the sanitised list of values the organisers look for.
     *
     * @return array<int, string>
     */
    public function valuesSought(): array
    {
        return $this->sanitisedList($this->values_sought);
    }

    /**
     * Determine whether the scholarship has any benefit information to show.
     */
    public function hasKeyBenefits(): bool
    {
        return $this->keyBenefits() !== [];
    }

    /**
     * Determine whether the scholarship has any values information to show.
     */
    public function hasValuesSought(): bool
    {
        return $this->valuesSought() !== [];
    }

    /**
     * Trim and drop empty entries from a stored JSON list.
     *
     * @param  array<int, mixed>|null  $list
     * @return array<int, string>
     */
    private function sanitisedList(?array $list): array
    {
        if ($list === null) {
            return [];
        }

        $items = [];

        foreach ($list as $item) {
            if (! is_scalar($item)) {
                continue;
            }

            $value = trim((string) $item);

            if ($value !== '') {
                $items[] = $value;
            }
        }

        return $items;
    }

    /**
     * Get the remaining days until the registration deadline.
     */
    public function daysRemaining(): ?int
    {
        if ($this->closing_date === null) {
            return null;
        }

        return max(0, (int) CarbonImmutable::today()->diffInDays($this->closing_date, false));
    }

    /**
     * Get the minimum GPA required, or null when unrestricted.
     */
    public function minimumGpa(): ?float
    {
        return $this->minimum_value === null ? null : (float) $this->minimum_value;
    }

    /**
     * Get the field of study this scholarship targets, when specified.
     *
     * @return BelongsTo<Cluster, $this>
     */
    public function cluster(): BelongsTo
    {
        return $this->belongsTo(Cluster::class);
    }

    /**
     * Get the mentee applications for this scholarship.
     *
     * @return HasMany<ScholarshipApplication, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(ScholarshipApplication::class);
    }

    /**
     * Determine whether any mentee has selected this scholarship.
     *
     * Always asks the database so a delete never relies on a stale count.
     */
    public function hasMenteeHistory(): bool
    {
        // Info reports count as history too: their FK restricts deletion,
        // so refusing here keeps the admin from hitting a database error.
        return $this->applications()->exists() || $this->infoReports()->exists();
    }

    /**
     * Get the mentee reports of inaccurate information about this scholarship.
     *
     * @return HasMany<ScholarshipInfoReport, $this>
     */
    public function infoReports(): HasMany
    {
        return $this->hasMany(ScholarshipInfoReport::class);
    }

    /**
     * Get every data quality rating given to this scholarship, newest first (append-only history).
     *
     * @return HasMany<ScholarshipQualityRating, $this>
     */
    public function qualityRatings(): HasMany
    {
        return $this->hasMany(ScholarshipQualityRating::class)->latest('id');
    }

    /**
     * Get the admin who gave the current data quality rating.
     *
     * @return BelongsTo<User, $this>
     */
    public function qualityRater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'quality_rated_by');
    }

    /**
     * Whether an admin checked this scholarship's data and rated it 3 or more (rating kualitas data, keputusan Farhan
     * 2026-12-10): the AI research, the AI analysis and the curated installer never change it again.
     */
    public function qualityLocked(): bool
    {
        return $this->quality_source === 'admin' && (int) $this->quality_rating >= self::QUALITY_LOCK_MIN;
    }

    /**
     * Whether an admin rated the data low (1-2), which invites the AI to research it again.
     */
    public function qualityReopened(): bool
    {
        return $this->quality_source === 'admin' && $this->quality_rating !== null && $this->quality_rating < self::QUALITY_LOCK_MIN;
    }

    /**
     * Get the template learning modules tailored to this scholarship.
     *
     * @return HasMany<Module, $this>
     */
    public function templateModules(): HasMany
    {
        return $this->hasMany(Module::class)->orderBy('modul_order')->orderBy('id');
    }

    /**
     * Get the mentees applying for this scholarship.
     *
     * @return BelongsToMany<User, $this>
     */
    public function applicants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'scholarship_applications')
            ->withPivot(['id', 'status', 'is_primary', 'selected_at', 'submitted_at', 'result'])
            ->withTimestamps();
    }

    /**
     * Whether this scholarship needs the Kenali diri story: only an essay, motivation letter or interview uses it.
     *
     * @param  array<int, string>|null  $written_kinds  Kinds of its written steps when the caller already read them (see selectionNeeds()).
     */
    public function needsStory(?array $written_kinds = null): bool
    {
        $needs = $this->selectionNeeds($written_kinds);

        return $needs['esai'] || $needs['wawancara'];
    }

    /**
     * Which selection stages this scholarship asks for (Langkah v2, 2026-12-07). Once the team or the AI research
     * wrote at least one selection stage (esai, tes, wawancara, lainnya) in `scholarship_steps`, those stages are the
     * truth; the `requires_*` flags (default on) are only the fallback while nothing is written, and only for a
     * scholarship the team marked "Sudah dipelajari".
     *
     * Revisi 2026-12-09: the sourced requirements fill the gaps. An essay or motivation letter asked as a berkas
     * (requirement tag or a berkas in the checklist) adds the Esai / Motlet step, and a language score tag adds
     * Tes Bahasa, even when no such stage is written; an interview tag adds Wawancara while no stage is written.
     *
     * @param  array<int, string>|null  $written_kinds  Kinds (or path keys) of the written steps when the caller already read them (null = read them now).
     * @return array{esai: bool, tes: bool, wawancara: bool, lainnya: bool}
     */
    public function selectionNeeds(?array $written_kinds = null): array
    {
        // Loaded once per model, so the several readers of one page share one query.
        $written_kinds ??= $this->loadMissing('steps')->steps
            ->map(fn (ScholarshipStep $step): string => $step->pathKey())
            ->all();

        $written = array_values(array_intersect($written_kinds, ['esai', 'tes', 'wawancara', 'lainnya']));
        $asked = $this->askedSelectionNeeds();

        if ($written !== []) {
            return [
                'esai' => in_array('esai', $written, true) || $asked['esai'],
                'tes' => in_array('tes', $written, true) || $asked['tes'],
                'wawancara' => in_array('wawancara', $written, true),
                'lainnya' => in_array('lainnya', $written, true),
            ];
        }

        // Keputusan Farhan 2026-12-08 (Esai di KIP-K): the flags default to on, so for a scholarship the team has not
        // learned yet they say nothing. Nothing written = only what the sourced requirements ask for.
        if ($this->knowledge_status !== ScholarshipKnowledge::Learned) {
            return [...$asked, 'lainnya' => false];
        }

        return [
            'esai' => $this->requires_essay !== false || $asked['esai'],
            'tes' => $this->requires_language_test !== false || $asked['tes'],
            'wawancara' => $this->requires_interview !== false,
            'lainnya' => false,
        ];
    }

    /**
     * What the sourced requirements ask for (revisi 2026-12-09): an essay or motivation letter (requirement tag, or a
     * berkas in the checklist named like one), a language score (requirement tag) and an interview (requirement tag).
     *
     * @return array{esai: bool, tes: bool, wawancara: bool}
     */
    public function askedSelectionNeeds(): array
    {
        $tags = ScholarshipRequirement::sanitize($this->requirement_tags);
        $documents = is_array($this->research_documents) ? $this->research_documents : [];
        $essay_document = collect($documents)->contains(fn (array $document): bool => preg_match(self::ESSAY_DOCUMENT_PATTERN, $document['name']) === 1);

        return [
            'esai' => in_array(ScholarshipRequirement::Essay->value, $tags, true) || $essay_document,
            'tes' => array_intersect(self::LANGUAGE_SCORE_TAGS, $tags) !== [] || $this->languageMinimums() !== [],
            'wawancara' => in_array(ScholarshipRequirement::Interview->value, $tags, true),
        ];
    }

    /**
     * The sources of the eligibility and schedule values the AI filled (keputusan Farhan 2026-12-08: every value names
     * where it was read), in reading order, for the "Sumber syarat" fold. Values the team checked (eligibility_source
     * admin) need no AI source and return nothing.
     *
     * @return array<int, array{label: string, url: string|null, quote: string|null}> url null = general knowledge, check again.
     */
    public function fieldSourceRows(): array
    {
        if ($this->eligibility_source !== 'ai' || ! is_array($this->research_field_sources)) {
            return [];
        }

        $labels = [
            'min_gpa' => 'IPK minimum',
            'max_age' => 'Usia maksimal',
            'sktm_required' => 'SKTM/KHI',
            'semester' => 'Semester',
            'study_fields' => 'Jurusan',
            'campus_types' => 'Jenis kampus',
            'campuses' => 'Kampus',
            'provinces' => 'Provinsi',
            'opening_date' => 'Tanggal buka',
            'closing_date' => 'Tanggal tutup',
            'usual_open_month' => 'Biasanya buka',
        ];
        $rows = [];

        foreach ($labels as $field => $label) {
            $source = $this->research_field_sources[$field] ?? null;

            if (is_array($source)) {
                $rows[] = [
                    'label' => $label,
                    'url' => is_string($source['url'] ?? null) && $source['url'] !== '' ? $source['url'] : null,
                    'quote' => is_string($source['quote'] ?? null) && $source['quote'] !== '' ? $source['quote'] : null,
                ];
            }
        }

        return $rows;
    }

    /**
     * Get the iframe-ready URL of the material video (privacy-enhanced YouTube player), or null.
     *
     * @return string|null Null when no usable YouTube link is set.
     */
    public function videoEmbedUrl(): ?string
    {
        $youtube_id = Module::youtubeVideoId($this->video_url);

        return $youtube_id === null ? null : 'https://www.youtube-nocookie.com/embed/'.$youtube_id.'?rel=0';
    }

    /**
     * Get the special selection steps ("Tahapan khusus"), in order.
     *
     * @return HasMany<ScholarshipStep, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(ScholarshipStep::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Get the requirement tags as enum cases (unknown values are dropped).
     *
     * @return array<int, ScholarshipRequirement>
     */
    public function requirements(): array
    {
        return array_map(
            fn (string $value): ScholarshipRequirement => ScholarshipRequirement::from($value),
            ScholarshipRequirement::sanitize($this->requirement_tags),
        );
    }

    /**
     * Count the requirements a mentee must meet: tags plus SKTM, minimum GPA and maximum age.
     */
    public function countRequirements(): int
    {
        $tags = ScholarshipRequirement::sanitize($this->requirement_tags);

        return count($tags)
            + ($this->sktm_require && ! in_array(ScholarshipRequirement::Sktm->value, $tags, true) ? 1 : 0)
            + ($this->minimum_value !== null ? 1 : 0)
            + ($this->maximum_age !== null ? 1 : 0);
    }

    /**
     * The benefit line under the name on a card: the admin summary, else the funding type, else the first benefit.
     */
    public function benefitLine(): ?string
    {
        $summary = trim((string) $this->funding_summary);

        if ($summary !== '') {
            return $summary;
        }

        return $this->funding_type?->label() ?? ($this->keyBenefits()[0] ?? null);
    }

    /**
     * The funding headline of the detail page (permintaan Farhan 2026-12-09): the exact total ("Rp6,1 juta"), a range
     * ("Rp12-18 juta"), an estimate ("±Rp110 juta"), else the first rupiah item with its unit ("Rp1-1,5 juta per
     * bulan"), else only the funding type ("Pendanaan penuh"). Null when nothing is known.
     *
     * @return array{amount: string|null, kind: string, label: string|null, basis: string|null, year: int|null}|null
     */
    public function fundingHeadline(): ?array
    {
        $year = $this->funding_year;
        $type = $this->funding_type?->label();

        if ($this->benefit_value !== null && $this->benefit_value > 0 && $this->funding_precision !== null) {
            $range = $this->benefit_value_max !== null && $this->benefit_value_max > $this->benefit_value;
            $kind = $range ? 'range' : ($this->funding_precision === 'around' ? 'around' : 'exact');
            $amount = FundingAmount::format($this->benefit_value, $range ? $this->benefit_value_max : null);

            return ['amount' => ($this->funding_precision === 'around' ? '±' : '').$amount, 'kind' => $kind, 'label' => $type, 'basis' => $this->funding_basis, 'year' => $year];
        }

        foreach ($this->fundingItems() as $item) {
            if ($item['currency'] === 'IDR' && $item['amount'] !== null) {
                return ['amount' => $item['value'], 'kind' => 'item', 'label' => $type, 'basis' => $this->funding_basis ?? $item['label'], 'year' => $year];
            }
        }

        return $type !== null ? ['amount' => null, 'kind' => 'type', 'label' => $type, 'basis' => null, 'year' => $year] : null;
    }

    /**
     * The funding breakdown ready to show: label, formatted value with its unit, note, source and how many
     * independent sites state the amount. Rows without a label are skipped.
     *
     * @return list<array{label: string, amount: int|null, currency: string, value: string|null, note: string|null, source_url: string|null, confirmations: int, origin: string}>
     */
    public function fundingItems(): array
    {
        $items = [];

        foreach (is_array($this->funding_breakdown) ? $this->funding_breakdown : [] as $item) {
            if (trim($item['label']) === '') {
                continue;
            }

            $amount = is_numeric($item['amount'] ?? null) && (int) $item['amount'] > 0 ? (int) $item['amount'] : null;
            $max = is_numeric($item['amount_max'] ?? null) ? (int) $item['amount_max'] : null;
            $currency = strtoupper(is_string($item['currency'] ?? null) && $item['currency'] !== '' ? $item['currency'] : 'IDR');
            $unit = FundingAmount::unitLabel(is_string($item['unit'] ?? null) ? $item['unit'] : null);
            $value = $amount !== null ? trim(FundingAmount::format($amount, $max, $currency).' '.($unit ?? '')) : null;
            $url = is_string($item['source_url'] ?? null) && preg_match('#^https?://#i', $item['source_url']) === 1 ? $item['source_url'] : null;

            $items[] = [
                'label' => trim($item['label']),
                'amount' => $amount,
                'currency' => $currency,
                'value' => $value,
                'note' => is_string($item['note'] ?? null) && trim($item['note']) !== '' ? trim($item['note']) : null,
                'source_url' => $url,
                'confirmations' => max(0, (int) ($item['confirmations'] ?? 0)),
                'origin' => ($item['origin'] ?? 'admin') === 'ai' ? 'ai' : 'admin',
            ];
        }

        return $items;
    }

    /**
     * Whether the AI should study this scholarship: still "Hanya informasi", no special steps yet and no analysis
     * running or finished. A failed analysis may be retried.
     */
    public function needsAnalysis(): bool
    {
        return $this->knowledge_status === ScholarshipKnowledge::Info
            && in_array($this->analysis_status, [null, 'failed'], true)
            && ! $this->steps()->exists();
    }

    /**
     * Whether the team marked this scholarship as "Sudah dipelajari".
     */
    public function isLearned(): bool
    {
        return $this->knowledge_status === ScholarshipKnowledge::Learned;
    }

    /**
     * Short label of the semester requirement, e.g. "semester 3-6", or null when every semester is accepted.
     */
    public function semesterLabel(): ?string
    {
        $min = $this->min_semester;
        $max = $this->max_semester;

        // Revisi 2026-12-10: a scholarship from the last year on (tugas akhir) reads as "semester akhir".
        $final_from = $this->level === EducationLevel::D3 ? 5 : 7;

        return match (true) {
            $min === null && $max === null => null,
            $min !== null && $max === null && $min >= $final_from => sprintf('semester akhir (%d ke atas)', $min),
            $min !== null && $max !== null && $min === $max => sprintf('semester %d', $min),
            $min !== null && $max !== null => sprintf('semester %d-%d', $min, $max),
            $min !== null => sprintf('semester %d ke atas', $min),
            default => sprintf('maksimal semester %d', $max),
        };
    }

    /**
     * Whether a mentee in this semester may apply. A null semester (unknown) is never ruled out here.
     */
    public function acceptsSemester(?int $semester): bool
    {
        if ($semester === null) {
            return true;
        }

        return ($this->min_semester === null || $semester >= $this->min_semester)
            && ($this->max_semester === null || $semester <= $this->max_semester);
    }

    /**
     * School grades (7-12) accepted while still at school (revisi 2026-12-10), empty = no limit.
     *
     * @return list<int>
     */
    public function schoolGrades(): array
    {
        $grades = [];

        foreach (is_array($this->school_grades) ? $this->school_grades : [] as $grade) {
            if (is_numeric($grade) && (int) $grade >= 7 && (int) $grade <= 12 && ! in_array((int) $grade, $grades, true)) {
                $grades[] = (int) $grade;
            }
        }

        sort($grades);

        return $grades;
    }

    /**
     * Short label of the school grade / graduate limit, e.g. "kelas 12 atau lulusan maksimal 2 tahun", null = none.
     */
    public function schoolGradeLabel(): ?string
    {
        $grades = $this->schoolGrades();
        $years = $this->max_graduate_years;
        $grade_part = match (true) {
            $grades === [] => null,
            count($grades) === 1 => sprintf('kelas %d', $grades[0]),
            $grades === range($grades[0], $grades[count($grades) - 1]) => sprintf('kelas %d-%d', $grades[0], $grades[count($grades) - 1]),
            default => 'kelas '.implode(', ', $grades),
        };
        $graduate_part = $years === null ? null : ($years === 0 ? 'lulusan tahun ini' : sprintf('lulusan maksimal %d tahun terakhir', $years));

        return match (true) {
            $grade_part !== null && $graduate_part !== null => $grade_part.' atau '.$graduate_part,
            $grade_part !== null => $grade_part.' (belum lulus)',
            default => $graduate_part,
        };
    }

    /**
     * Minimum language score per test (revisi 2026-12-10); any one of them is enough. Empty = none asked.
     *
     * @return array<string, float>
     */
    public function languageMinimums(): array
    {
        return LanguageScore::sanitize($this->language_minimums);
    }

    /**
     * Groups this scholarship is only for (revisi 2026-12-10), empty = everyone.
     *
     * @return list<SpecialGroup>
     */
    public function specialGroups(): array
    {
        return SpecialGroup::sanitize($this->special_groups);
    }

    /**
     * Study fields this scholarship is limited to (empty = every field).
     *
     * @return list<StudyField>
     */
    public function acceptedStudyFields(): array
    {
        return array_map(fn (string $value): StudyField => StudyField::from($value), StudyField::sanitize($this->study_fields));
    }

    /**
     * Campus kinds this scholarship is limited to (empty = every kind, also when all three are ticked).
     *
     * @return list<CampusType>
     */
    public function acceptedCampusTypes(): array
    {
        $types = CampusType::sanitize($this->campus_types);

        if (count($types) === count(CampusType::scholarshipOptions())) {
            return [];
        }

        return array_map(fn (string $value): CampusType => CampusType::from($value), $types);
    }

    /**
     * Campuses this scholarship is limited to (empty = any campus).
     *
     * @return list<string>
     */
    public function campusList(): array
    {
        return array_values(array_filter(array_map(
            fn (string $name): string => trim($name),
            $this->campuses ?? [],
        ), fn (string $name): bool => $name !== ''));
    }

    /**
     * Provinces this scholarship is limited to (empty = every province).
     *
     * @return list<string>
     */
    public function provinceList(): array
    {
        $known = (array) config('regions.provinces', []);

        return array_values(array_unique(array_filter($this->provinces ?? [], fn (string $name): bool => in_array($name, $known, true))));
    }

    /**
     * Countries the study takes place in (permintaan Farhan 2026-12-11), empty = any country or not abroad.
     *
     * @return list<string>
     */
    public function destinationCountries(): array
    {
        return self::knownCountries($this->destination_countries);
    }

    /**
     * Keep only the countries of config regions.countries, without duplicates.
     *
     * @param  iterable<int, mixed>|null  $values
     * @return list<string>
     */
    public static function knownCountries(?iterable $values): array
    {
        $known = (array) config('regions.countries', []);
        $countries = [];

        foreach ($values ?? [] as $value) {
            if (is_string($value) && in_array($value, $known, true) && ! in_array($value, $countries, true)) {
                $countries[] = $value;
            }
        }

        return $countries;
    }

    /**
     * Whether a student with a disability has a place here: a scholarship only for them, or a lane next to the general one.
     */
    public function isForDisability(): bool
    {
        return $this->disability_lane || in_array(SpecialGroup::Disabilitas, $this->specialGroups(), true);
    }

    /**
     * Narrow a catalog query by the audience filters shared by the Beasiswa list and the calendar (permintaan Farhan
     * 2026-12-11). JSON lists are matched as text (values are plain ASCII), like the requirement filter.
     *
     * @param  Builder<self>  $query
     * @param  string  $country  Destination country ('' = any).
     * @param  string  $province  Only scholarships limited to this province ('' = any).
     * @param  string  $special  'disabilitas' | 'boleh_ganda' | ''.
     * @return Builder<self>
     */
    public static function applyAudienceFilters(Builder $query, string $country, string $province, string $special): Builder
    {
        $country = in_array($country, (array) config('regions.countries', []), true) ? $country : '';
        $province = in_array($province, (array) config('regions.provinces', []), true) ? $province : '';

        return $query
            ->when($country !== '', fn (Builder $inner) => $inner->whereRaw('cast(destination_countries as char) like ?', ['%"'.$country.'"%']))
            ->when($province !== '', fn (Builder $inner) => $inner->whereRaw('cast(provinces as char) like ?', ['%"'.$province.'"%']))
            ->when($special === 'disabilitas', fn (Builder $inner) => $inner->where(fn (Builder $either) => $either
                ->where('disability_lane', true)
                ->orWhereRaw('cast(special_groups as char) like ?', ['%"'.SpecialGroup::Disabilitas->value.'"%'])))
            ->when($special === 'boleh_ganda', fn (Builder $inner) => $inner->where('double_funding', DoubleFunding::Boleh->value));
    }

    /**
     * Whether the named campus is on this scholarship's campus list. Lenient on purpose: "UGM", "Universitas Gadjah
     * Mada" and "Universitas Gadjah Mada (UGM)" match each other; an empty list accepts every campus.
     */
    public function acceptsCampus(?string $campus): bool
    {
        $list = $this->campusList();

        if ($list === []) {
            return true;
        }

        $mine = self::campusVariants((string) $campus);

        if ($mine === []) {
            return false;
        }

        foreach ($list as $entry) {
            foreach (self::campusVariants($entry) as $variant) {
                foreach ($mine as $own) {
                    if ($own === $variant || (mb_strlen($own) >= 8 && mb_strlen($variant) >= 8 && (str_contains($own, $variant) || str_contains($variant, $own)))) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * Whether the eligibility limits were ever checked by the AI research or the team.
     */
    public function eligibilityChecked(): bool
    {
        return $this->eligibility_checked_at !== null;
    }

    /**
     * Comparable forms of a campus name: the full name without the generic words, its acronym in brackets, and the
     * initials of its words.
     *
     * @return list<string>
     */
    private static function campusVariants(string $name): array
    {
        $name = mb_strtolower(trim($name));

        if ($name === '') {
            return [];
        }

        $variants = [];

        if (preg_match('/\(([^)]+)\)/u', $name, $match) === 1) {
            $variants[] = preg_replace('/[^a-z0-9]/u', '', $match[1]) ?? '';
            $name = trim((string) preg_replace('/\([^)]*\)/u', ' ', $name));
        }

        $words = array_values(array_filter(preg_split('/[^\p{L}\p{N}]+/u', $name) ?: [], fn (string $word): bool => $word !== ''));
        $core = array_values(array_filter($words, fn (string $word): bool => ! in_array($word, ['universitas', 'university', 'institut', 'institute', 'politeknik', 'sekolah', 'tinggi', 'negeri', 'of', 'the', 'dan'], true)));

        $variants[] = implode('', $words);

        if ($core !== []) {
            $variants[] = implode('', $core);
        }

        if (count($words) > 1) {
            $variants[] = implode('', array_map(fn (string $word): string => mb_substr($word, 0, 1), $words));
        }

        return array_values(array_unique(array_filter($variants, fn (string $variant): bool => mb_strlen($variant) >= 2)));
    }

    /**
     * Grouping key of a scholarship name, the PHP twin of NAME_KEY_SQL.
     *
     * @param  string|null  $name  Scholarship name.
     * @return string Lower-cased, trimmed name.
     */
    public static function nameKey(?string $name): string
    {
        return mb_strtolower(trim((string) $name));
    }
}
