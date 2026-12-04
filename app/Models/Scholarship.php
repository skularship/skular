<?php

namespace App\Models;

use App\Contracts\ScholarshipImageServiceInterface;
use App\Enums\EducationLevel;
use App\Enums\LocationScope;
use App\Enums\ScholarshipStatus;
use App\Services\ContentCache;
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
 * @property int|null $maximum_age
 * @property CarbonImmutable|null $opening_date
 * @property CarbonImmutable|null $closing_date
 * @property int|null $estimated_quota
 * @property string|null $link
 * @property string|null $image_path Optional card image on the public disk (never an organiser logo).
 * @property CarbonImmutable|null $verification_date
 * @property string|null $note
 * @property array<int, string>|null $key_benefits
 * @property array<int, string>|null $values_sought
 * @property ScholarshipStatus $status
 * @property bool $requires_essay Whether the selection asks for an essay or motivation letter.
 * @property bool $requires_interview Whether the selection has an interview.
 * @property bool $requires_language_test Whether the selection asks for a language test score.
 * @property string|null $video_url Optional material video (YouTube link) shown on "Persiapkan Berkasnya".
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read string|null $image_url Public URL of the card image, or null for the placeholder.
 * @property-read Cluster|null $cluster
 * @property-read Collection<int, ScholarshipApplication> $applications
 * @property-read Collection<int, Module> $templateModules
 * @property-read Collection<int, User> $applicants
 * @property-read Collection<int, ScholarshipInfoReport> $infoReports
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
    'maximum_age',
    'opening_date',
    'closing_date',
    'estimated_quota',
    'link',
    'image_path',
    'verification_date',
    'note',
    'key_benefits',
    'values_sought',
    'status',
    'requires_essay',
    'requires_interview',
    'requires_language_test',
    'video_url',
])]
class Scholarship extends Model
{
    /** @use HasFactory<ScholarshipFactory> */
    use HasFactory;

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
        });

        static::deleted(function (Scholarship $scholarship): void {
            app(ScholarshipImageServiceInterface::class)->delete($scholarship->image_path);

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
            'maximum_age' => 'integer',
            'estimated_quota' => 'integer',
            'opening_date' => 'date',
            'closing_date' => 'date',
            'verification_date' => 'date',
            'key_benefits' => 'array',
            'values_sought' => 'array',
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
            ? Storage::disk(ScholarshipImageServiceInterface::DISK)->url((string) $this->image_path)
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
        $query->whereIn('status', [ScholarshipStatus::Active, ScholarshipStatus::Closed]);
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
            ->where(fn (Builder $query) => $query
                ->whereNull('closing_date')
                ->orWhereDate('closing_date', '>=', CarbonImmutable::today()));
    }

    /**
     * Determine whether the scholarship is currently accepting registrations.
     */
    public function isOpen(): bool
    {
        return $this->status->isOpen($this->closing_date);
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
     * Whether this scholarship needs the Kenali diri story (Langkah 1-3): only an essay, motivation letter or
     * interview uses it.
     */
    public function needsStory(): bool
    {
        return $this->requires_essay !== false || $this->requires_interview !== false;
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
}
