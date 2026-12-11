<?php

namespace App\Models;

use App\Contracts\EmailVerificationServiceInterface;
use App\Enums\AdminRole;
use App\Enums\CampusType;
use App\Enums\EducationLevel;
use App\Enums\Gender;
use App\Enums\LocationScope;
use App\Enums\StudyField;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string|null $google_id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string|null $avatar_url
 * @property EducationLevel|null $level
 * @property int|null $current_semester Current college semester from profiling (null = not in college / not answered).
 * @property int|null $school_grade School grade 7-12 from profiling (revisi 2026-12-10, null = not at school / not answered).
 * @property int|null $graduation_year Year the mentee finished their current level (null = still studying / not answered).
 * @property CampusType|null $campus_type Campus kind now, or of the campus aimed for when the scholarship is for the next level (profiling, 2026-12-08; revisi 2026-12-11: derived from the listed campus or the country).
 * @property string|null $campus_name University now, or the one aimed for when the scholarship is for the next level (revisi 2026-12-11).
 * @property string|null $school_name SMP/SMA/SMK now, or the one aimed for when the scholarship is for the next school level (revisi 2026-12-11).
 * @property bool|null $campus_is_target Whether the campus/school is the aimed one (true) or the current one (false); null = answered before the place step.
 * @property StudyField|null $study_field Rumpun jurusan, current or planned.
 * @property string|null $major Major as typed (optional).
 * @property string|null $province Domicile province (config/regions.php).
 * @property int|null $age
 * @property Gender|null $gender Optional answer in profiling (revisi 2026-12-09), null = not answered.
 * @property bool|null $has_disability Optional, sensitive (permintaan Farhan 2026-12-11): only used to match disability lanes, null = not answered.
 * @property string|null $gpa
 * @property string|null $report_average Average report grade 0-100 for school / first semester students (2026-12-08).
 * @property bool|null $has_sktm
 * @property bool|null $other_scholarship Optional: receiving another scholarship now (double funding check), null = not answered.
 * @property EducationLevel|null $desired_level
 * @property LocationScope|null $desired_location
 * @property array<int, string>|null $desired_countries Optional destination countries when studying abroad (config regions.countries).
 * @property int|null $cluster_id
 * @property string|null $phone
 * @property string|null $subscription
 * @property Carbon|null $profile_completed_at
 * @property int|null $profiling_version Profiling version last answered (config('profiling.version'), revisi 2026-12-10).
 * @property string|null $language_score Optional language score from profiling, e.g. "IELTS 6.5" (revisi 2026-12-10).
 * @property array<int, string>|null $tags Admin labels such as "alumni_akademi_unggulan" (invitation-only events, feedback segments).
 * @property Carbon|null $notices_seen_at When the mentee last opened the notification bell.
 * @property string $ui_density Text size of the app (App\Enums\UiDensity value: compact, normal, large).
 * @property Carbon|null $ui_density_chosen_at When the mentee picked a text size (null = phones get small).
 * @property bool $tours_enabled Whether page tours open by themselves (default true).
 * @property Carbon|null $support_reply_unread_at When a Tanya / lapor answer arrived that the mentee has not opened yet.
 * @property bool $promo_banner_enabled Whether promo banners and the Pro offer pop-up show (default true, revisi 2026-12-05).
 * @property bool $leaderboard_visible Whether the name shows on the leaderboards (default true, revisi 2026-12-10).
 * @property Carbon|null $site_settings_seen_at When this admin last opened Pengaturan Situs (dots for newer changes).
 * @property string|null $daftar_view Daftar view the mentee picked: jalan (Duolingo, default) | simpel (dropdowns); null = not picked.
 * @property int $daftar_view_switches How often the mentee switched the Daftar view.
 * @property string|null $acquisition_source First-touch traffic source before sign-up (BehaviorTracker), e.g. instagram, google.
 * @property string|null $acquisition_campaign First-touch utm_campaign, if any.
 * @property string|null $acquisition_landing First page of that visit.
 * @property array<string, mixed>|null $mentor_preferences Live Mentor AI answer style (LiveMentorServiceInterface::preferences()), null = not set yet.
 * @property int $coin_balance Koin Skular balance (1 Koin = Rp100), changed only through CoinServiceInterface.
 * @property Carbon|null $feedback_commitment_at When the mentee agreed to give honest feedback at the end of every module (required before opening modules).
 * @property array<array-key, mixed>|null $onboarding_tours Raw JSON of finished or skipped product tours, {tour key: ISO timestamp}; read through ProductTourService.
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Cluster|null $cluster
 * @property-read Collection<int, ScholarshipApplication> $scholarshipApplications
 * @property-read Collection<int, ScholarshipInfoReport> $scholarshipInfoReports
 * @property-read Collection<int, SupportTicket> $supportTickets
 * @property-read Collection<int, Scholarship> $scholarships
 * @property-read ScholarshipApplication|null $primaryApplication
 * @property-read Collection<int, Checkpoint> $checkpoints
 * @property-read Collection<int, UserPracticeResponse> $practiceResponses
 * @property-read Collection<int, UserBrainstormingSession> $brainstormingSessions
 * @property-read Collection<int, ModuleFeedback> $moduleFeedbacks
 * @property-read Subscription|null $proSubscription
 * @property-read Collection<int, Order> $orders
 * @property-read Collection<int, UserConsent> $consents
 * @property-read Collection<int, EventRegistration> $eventRegistrations
 * @property-read Collection<int, TryoutAttempt> $tryoutAttempts
 * @property-read Collection<int, IqAttempt> $iqAttempts
 */
#[Fillable([
    'name',
    'email',
    'email_verified_at',
    'password',
    'google_id',
    'avatar_url',
    'level',
    'age',
    'gender',
    'has_disability',
    'gpa',
    'report_average',
    'has_sktm',
    'other_scholarship',
    'desired_level',
    'desired_location',
    'desired_countries',
    'cluster_id',
    'phone',
    'profiling_version',
    'language_score',
    'subscription',
    'profile_completed_at',
    'tags',
])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasLocalePreference, MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Daftar views (keputusan Farhan 2026-12-08): "jalan" (Duolingo style, the default) and "simpel" (dropdowns).
     */
    public const DAFTAR_VIEWS = ['jalan', 'simpel'];

    /**
     * The Daftar view to show: the one the mentee picked, else "jalan".
     */
    public function daftarView(): string
    {
        return in_array($this->daftar_view, self::DAFTAR_VIEWS, true) ? (string) $this->daftar_view : 'jalan';
    }

    /**
     * Locale every email and notification to this user is rendered in.
     *
     * Emails are always Indonesian (Laravel's built-in strings live in lang/id.json, dates use
     * Indonesian month names) without changing the app locale used by the admin panel.
     */
    public function preferredLocale(): string
    {
        return 'id';
    }

    /**
     * Send the account verification email through EmailVerificationService (cooldown, hourly cap, mailer failures
     * reported instead of thrown). Used by the Registered listener, Fortify's resend route and the settings page.
     */
    public function sendEmailVerificationNotification(): void
    {
        app(EmailVerificationServiceInterface::class)->send($this);
    }

    /**
     * Get the mentee's Pro subscription row, if they ever bought Pro.
     *
     * @return HasOne<Subscription, $this>
     */
    public function proSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }

    /**
     * Get the Premium orders the mentee has placed.
     *
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Get the legal documents the mentee accepted (consent log).
     *
     * @return HasMany<UserConsent, $this>
     */
    public function consents(): HasMany
    {
        return $this->hasMany(UserConsent::class);
    }

    /**
     * Get the mentee's own referral code, if it was ever created.
     *
     * @return HasOne<ReferralCode, $this>
     */
    public function referralCode(): HasOne
    {
        return $this->hasOne(ReferralCode::class);
    }

    /**
     * Get the documents the mentee keeps in the vault.
     *
     * @return HasMany<VaultDocument, $this>
     */
    public function vaultDocuments(): HasMany
    {
        return $this->hasMany(VaultDocument::class);
    }

    /**
     * Determine whether the mentee has an active Pro plan right now.
     *
     * The single entry point every paid feature should call.
     */
    public function hasPro(): bool
    {
        $subscription = $this->proSubscription;

        return $subscription !== null && $subscription->active_until->isFuture();
    }

    /**
     * Determine whether the mentee may access the Filament admin panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        // Read the loaded relation so the sidebar (rendered on every page) and
        // Filament share one query per request. Spatie unsets this relation
        // whenever roles are assigned or removed, so it never goes stale.
        return $this->loadMissing('roles')
            ->roles
            ->whereIn('name', AdminRole::panelValues())
            ->isNotEmpty();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'level' => EducationLevel::class,
            'current_semester' => 'integer',
            'school_grade' => 'integer',
            'graduation_year' => 'integer',
            'campus_type' => CampusType::class,
            'study_field' => StudyField::class,
            'desired_level' => EducationLevel::class,
            'desired_location' => LocationScope::class,
            'gpa' => 'decimal:2',
            'report_average' => 'decimal:2',
            'has_sktm' => 'boolean',
            'other_scholarship' => 'boolean',
            'has_disability' => 'boolean',
            'campus_is_target' => 'boolean',
            'desired_countries' => 'array',
            'age' => 'integer',
            'gender' => Gender::class,
            'profile_completed_at' => 'datetime',
            'feedback_commitment_at' => 'datetime',
            'notices_seen_at' => 'datetime',
            'tours_enabled' => 'boolean',
            'ui_density_chosen_at' => 'datetime',
            'support_reply_unread_at' => 'datetime',
            'promo_banner_enabled' => 'boolean',
            'leaderboard_visible' => 'boolean',
            'site_settings_seen_at' => 'datetime',
            'daftar_view_switches' => 'integer',
            'coin_balance' => 'integer',
            'tags' => 'array',
            'onboarding_tours' => 'array',
            'mentor_preferences' => 'array',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }

    /**
     * Determine whether the mentee has finished the profiling wizard.
     */
    public function hasCompletedProfile(): bool
    {
        return $this->profile_completed_at !== null;
    }

    /**
     * Whether the mentee finished profiling before the current version and should walk it once more (revisi
     * 2026-12-10, config('profiling.version')).
     */
    public function needsReprofiling(): bool
    {
        return $this->hasCompletedProfile() && (int) $this->profiling_version < (int) config('profiling.version', 1);
    }

    /**
     * Determine whether the mentee agreed to the free-access feedback commitment.
     */
    public function hasFeedbackCommitment(): bool
    {
        return $this->feedback_commitment_at !== null;
    }

    /**
     * Determine whether an admin gave the mentee this tag.
     */
    public function hasTag(string $tag): bool
    {
        return in_array($tag, $this->tags ?? [], true);
    }

    /**
     * Get the mentee's event registrations.
     *
     * @return HasMany<EventRegistration, $this>
     */
    public function eventRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    /**
     * Get the mentee's Try Out attempts.
     *
     * @return HasMany<TryoutAttempt, $this>
     */
    public function tryoutAttempts(): HasMany
    {
        return $this->hasMany(TryoutAttempt::class);
    }

    /**
     * Get the mentee's Tes IQ attempts.
     *
     * @return HasMany<IqAttempt, $this>
     */
    public function iqAttempts(): HasMany
    {
        return $this->hasMany(IqAttempt::class);
    }

    /**
     * Get the cluster this mentee is interested in.
     *
     * @return BelongsTo<Cluster, $this>
     */
    public function cluster(): BelongsTo
    {
        return $this->belongsTo(Cluster::class);
    }

    /**
     * Get the scholarship applications belonging to the mentee.
     *
     * @return HasMany<ScholarshipApplication, $this>
     */
    public function scholarshipApplications(): HasMany
    {
        return $this->hasMany(ScholarshipApplication::class);
    }

    /**
     * Get the "Informasi Tidak Akurat?" reports the mentee sent.
     *
     * @return HasMany<ScholarshipInfoReport, $this>
     */
    public function scholarshipInfoReports(): HasMany
    {
        return $this->hasMany(ScholarshipInfoReport::class);
    }

    /**
     * Get the help requests and bug reports the mentee sent from "Bantuan".
     *
     * @return HasMany<SupportTicket, $this>
     */
    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    /**
     * Get the scholarship applications with their scholarship attached.
     *
     * @return BelongsToMany<Scholarship, $this>
     */
    public function scholarships(): BelongsToMany
    {
        return $this->belongsToMany(Scholarship::class, 'scholarship_applications')
            ->withPivot(['id', 'status', 'is_primary', 'selected_at', 'submitted_at', 'submission_proof', 'result'])
            ->withTimestamps();
    }

    /**
     * Get the application selected as the mentee's primary scholarship.
     *
     * @return HasOne<ScholarshipApplication, $this>
     */
    public function primaryApplication(): HasOne
    {
        return $this->hasOne(ScholarshipApplication::class)->where('is_primary', true);
    }

    /**
     * Get the learning checkpoints belonging to the mentee.
     *
     * @return HasMany<Checkpoint, $this>
     */
    public function checkpoints(): HasMany
    {
        return $this->hasMany(Checkpoint::class);
    }

    /**
     * Get the practice submissions belonging to the mentee.
     *
     * @return HasMany<UserPracticeResponse, $this>
     */
    public function practiceResponses(): HasMany
    {
        return $this->hasMany(UserPracticeResponse::class);
    }

    /**
     * Get the brainstorming sessions belonging to the mentee.
     *
     * @return HasMany<UserBrainstormingSession, $this>
     */
    public function brainstormingSessions(): HasMany
    {
        return $this->hasMany(UserBrainstormingSession::class);
    }

    /**
     * Get the module feedback submitted by the mentee.
     *
     * @return HasMany<ModuleFeedback, $this>
     */
    public function moduleFeedbacks(): HasMany
    {
        return $this->hasMany(ModuleFeedback::class);
    }
}
