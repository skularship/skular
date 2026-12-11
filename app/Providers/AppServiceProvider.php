<?php

namespace App\Providers;

use App\Contracts\ActivityTrackerInterface;
use App\Contracts\AdaptiveQuestionSelectorInterface;
use App\Contracts\AdminGrantServiceInterface;
use App\Contracts\AdminSearchServiceInterface;
use App\Contracts\AiEvalServiceInterface;
use App\Contracts\AiFeedbackServiceInterface;
use App\Contracts\AnswerCheckerInterface;
use App\Contracts\ApplicationAccessServiceInterface;
use App\Contracts\ArcadeServiceInterface;
use App\Contracts\ArenaServiceInterface;
use App\Contracts\BehaviorAnalyticsServiceInterface;
use App\Contracts\BehaviorTrackerInterface;
use App\Contracts\BrainstormingSessionServiceInterface;
use App\Contracts\CeoDashboardServiceInterface;
use App\Contracts\CheckoutServiceInterface;
use App\Contracts\CoinServiceInterface;
use App\Contracts\CommunitySignalServiceInterface;
use App\Contracts\ConsentServiceInterface;
use App\Contracts\ContentOverrideServiceInterface;
use App\Contracts\CuratedScholarshipServiceInterface;
use App\Contracts\CvServiceInterface;
use App\Contracts\DailyDigestServiceInterface;
use App\Contracts\DashboardInsightsServiceInterface;
use App\Contracts\DataHomeServiceInterface;
use App\Contracts\DiamondEventServiceInterface;
use App\Contracts\DiamondShopServiceInterface;
use App\Contracts\DocumentExampleServiceInterface;
use App\Contracts\EffortRewardServiceInterface;
use App\Contracts\EmailVerificationServiceInterface;
use App\Contracts\EntitlementServiceInterface;
use App\Contracts\EventServiceInterface;
use App\Contracts\GameSaveServiceInterface;
use App\Contracts\GameServiceInterface;
use App\Contracts\GoogleAuthServiceInterface;
use App\Contracts\InstitutionDirectoryInterface;
use App\Contracts\IqAttemptServiceInterface;
use App\Contracts\IqBankImportServiceInterface;
use App\Contracts\IqMentorQuotaServiceInterface;
use App\Contracts\IqMentorServiceInterface;
use App\Contracts\IqResultServiceInterface;
use App\Contracts\IqScoringServiceInterface;
use App\Contracts\IssueDrillServiceInterface;
use App\Contracts\JourneyAiServiceInterface;
use App\Contracts\JourneyContentServiceInterface;
use App\Contracts\JourneyServiceInterface;
use App\Contracts\LandingAnnouncementServiceInterface;
use App\Contracts\LeaderboardServiceInterface;
use App\Contracts\LearningPathServiceInterface;
use App\Contracts\LiveMentorContextServiceInterface;
use App\Contracts\LiveMentorServiceInterface;
use App\Contracts\MatchFeedbackServiceInterface;
use App\Contracts\MenteeInsightsServiceInterface;
use App\Contracts\MenteeTrackServiceInterface;
use App\Contracts\MentorQuotaServiceInterface;
use App\Contracts\MissionServiceInterface;
use App\Contracts\ModuleBrainstormingServiceInterface;
use App\Contracts\ModuleFeedbackInsightsServiceInterface;
use App\Contracts\ModuleFeedbackServiceInterface;
use App\Contracts\ModuleMentorServiceInterface;
use App\Contracts\ModuleOutlineServiceInterface;
use App\Contracts\ModuleReadinessServiceInterface;
use App\Contracts\NoticeServiceInterface;
use App\Contracts\OriginalityCheckerInterface;
use App\Contracts\PackageExportServiceInterface;
use App\Contracts\PaymentGatewayInterface;
use App\Contracts\PaymentWebhookServiceInterface;
use App\Contracts\PracticeSubmissionServiceInterface;
use App\Contracts\PremiumShowcaseServiceInterface;
use App\Contracts\PricingServiceInterface;
use App\Contracts\ProductTourServiceInterface;
use App\Contracts\ProfileInsightServiceInterface;
use App\Contracts\ProfilingServiceInterface;
use App\Contracts\ProgressServiceInterface;
use App\Contracts\PromoBannerServiceInterface;
use App\Contracts\ReadinessScoringServiceInterface;
use App\Contracts\ReferralServiceInterface;
use App\Contracts\RichContentRendererInterface;
use App\Contracts\ScholarshipAnalysisServiceInterface;
use App\Contracts\ScholarshipApplicationServiceInterface;
use App\Contracts\ScholarshipAudienceServiceInterface;
use App\Contracts\ScholarshipBookletServiceInterface;
use App\Contracts\ScholarshipCalendarServiceInterface;
use App\Contracts\ScholarshipDataHealthServiceInterface;
use App\Contracts\ScholarshipDuplicateServiceInterface;
use App\Contracts\ScholarshipImageServiceInterface;
use App\Contracts\ScholarshipLogoServiceInterface;
use App\Contracts\ScholarshipMatchingServiceInterface;
use App\Contracts\ScholarshipPathServiceInterface;
use App\Contracts\ScholarshipQualityServiceInterface;
use App\Contracts\ScholarshipReportServiceInterface;
use App\Contracts\ScholarshipRequestServiceInterface;
use App\Contracts\ScholarshipResearchServiceInterface;
use App\Contracts\ScholarshipTrackServiceInterface;
use App\Contracts\SiteAnalyticsServiceInterface;
use App\Contracts\SiteSettingServiceInterface;
use App\Contracts\SkularDashboardReportsInterface;
use App\Contracts\SpeakingAssessmentServiceInterface;
use App\Contracts\StepAnalyticsServiceInterface;
use App\Contracts\StepFeedbackServiceInterface;
use App\Contracts\StepVideoServiceInterface;
use App\Contracts\StoryBankServiceInterface;
use App\Contracts\SubscriptionServiceInterface;
use App\Contracts\SupportAgentServiceInterface;
use App\Contracts\SupportTicketServiceInterface;
use App\Contracts\SupportTriageServiceInterface;
use App\Contracts\TeamDashboardServiceInterface;
use App\Contracts\TryoutAnswerServiceInterface;
use App\Contracts\TryoutAttemptServiceInterface;
use App\Contracts\TryoutBankImportServiceInterface;
use App\Contracts\TryoutCatalogServiceInterface;
use App\Contracts\TryoutMentorQuotaServiceInterface;
use App\Contracts\TryoutMentorServiceInterface;
use App\Contracts\TryoutReadinessServiceInterface;
use App\Contracts\TryoutResultServiceInterface;
use App\Contracts\TryoutScoringServiceInterface;
use App\Contracts\TwibbonServiceInterface;
use App\Contracts\UserPreferenceServiceInterface;
use App\Contracts\VaultServiceInterface;
use App\Contracts\VoucherServiceInterface;
use App\Contracts\WritingAssessmentServiceInterface;
use App\Contracts\XpServiceInterface;
use App\Filament\Navigation\FocusedNavigationManager;
use App\Filament\RichEditor\FontFamilyPlugin;
use App\Filament\RichEditor\FontSizePlugin;
use App\Models\User;
use App\Services\ActivityTracker;
use App\Services\AdaptiveQuestionSelector;
use App\Services\AdminGrantService;
use App\Services\AdminSearchService;
use App\Services\AiEvalService;
use App\Services\AiFeedbackService;
use App\Services\AnswerChecker;
use App\Services\ApplicationAccessService;
use App\Services\ArcadeService;
use App\Services\ArenaService;
use App\Services\BehaviorAnalyticsService;
use App\Services\BehaviorTracker;
use App\Services\BrainstormingSessionService;
use App\Services\CeoDashboardService;
use App\Services\CheckoutService;
use App\Services\CoinService;
use App\Services\CommunitySignalService;
use App\Services\ConsentService;
use App\Services\ContentOverrideService;
use App\Services\CuratedScholarshipService;
use App\Services\CvService;
use App\Services\DailyDigestService;
use App\Services\DashboardInsightsService;
use App\Services\DataHomeService;
use App\Services\DiamondEventService;
use App\Services\DiamondShopService;
use App\Services\DocumentExampleService;
use App\Services\EffortRewardService;
use App\Services\EmailVerificationService;
use App\Services\EntitlementService;
use App\Services\EventService;
use App\Services\GameSaveService;
use App\Services\GameService;
use App\Services\GoogleAuthService;
use App\Services\InstitutionDirectory;
use App\Services\IqAttemptService;
use App\Services\IqBankImportService;
use App\Services\IqMentorQuotaService;
use App\Services\IqMentorService;
use App\Services\IqResultService;
use App\Services\IqScoringService;
use App\Services\IssueDrillService;
use App\Services\JourneyAiService;
use App\Services\JourneyContentService;
use App\Services\JourneyService;
use App\Services\LandingAnnouncementService;
use App\Services\LeaderboardService;
use App\Services\LearningPathService;
use App\Services\LiveMentorContextService;
use App\Services\LiveMentorService;
use App\Services\MatchFeedbackService;
use App\Services\MenteeInsightsService;
use App\Services\MenteeTrackService;
use App\Services\MentorQuotaService;
use App\Services\MidtransGateway;
use App\Services\MissionService;
use App\Services\ModuleBrainstormingService;
use App\Services\ModuleFeedbackInsightsService;
use App\Services\ModuleFeedbackService;
use App\Services\ModuleMentorService;
use App\Services\ModuleOutlineService;
use App\Services\ModuleReadinessService;
use App\Services\NoticeService;
use App\Services\OriginalityChecker;
use App\Services\PackageExportService;
use App\Services\PaymentWebhookService;
use App\Services\PracticeSubmissionService;
use App\Services\PremiumShowcaseService;
use App\Services\PricingService;
use App\Services\ProductTourService;
use App\Services\ProfileInsightService;
use App\Services\ProfilingService;
use App\Services\ProgressService;
use App\Services\PromoBannerService;
use App\Services\ReadinessScoringService;
use App\Services\ReferralService;
use App\Services\RichContentRenderer;
use App\Services\ScholarshipAnalysisService;
use App\Services\ScholarshipApplicationService;
use App\Services\ScholarshipAudienceService;
use App\Services\ScholarshipBookletService;
use App\Services\ScholarshipCalendarService;
use App\Services\ScholarshipDataHealthService;
use App\Services\ScholarshipDuplicateService;
use App\Services\ScholarshipImageService;
use App\Services\ScholarshipLogoService;
use App\Services\ScholarshipMatchingService;
use App\Services\ScholarshipPathService;
use App\Services\ScholarshipQualityService;
use App\Services\ScholarshipReportService;
use App\Services\ScholarshipRequestService;
use App\Services\ScholarshipResearchService;
use App\Services\ScholarshipTrackService;
use App\Services\SiteAnalyticsService;
use App\Services\SiteSettingService;
use App\Services\SkularDashboardReports;
use App\Services\SpeakingAssessmentService;
use App\Services\StepAnalyticsService;
use App\Services\StepFeedbackService;
use App\Services\StepVideoService;
use App\Services\StoryBankService;
use App\Services\SubscriptionService;
use App\Services\SupportAgentService;
use App\Services\SupportTicketService;
use App\Services\SupportTriageService;
use App\Services\TeamDashboardService;
use App\Services\TryoutAnswerService;
use App\Services\TryoutAttemptService;
use App\Services\TryoutBankImportService;
use App\Services\TryoutCatalogService;
use App\Services\TryoutMentorQuotaService;
use App\Services\TryoutMentorService;
use App\Services\TryoutReadinessService;
use App\Services\TryoutResultService;
use App\Services\TryoutScoringService;
use App\Services\TwibbonService;
use App\Services\UserPreferenceService;
use App\Services\VaultService;
use App\Services\VoucherService;
use App\Services\WritingAssessmentService;
use App\Services\XpService;
use App\Support\DiamondEarned;
use App\Support\DiamondShortfall;
use App\Support\MaterialStyles;
use App\Support\VoucherBoost;
use Carbon\CarbonImmutable;
use Filament\Navigation\NavigationManager;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Events\LocaleUpdated;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Livewire\Blaze\Blaze;
use Livewire\Component;

/**
 * Application bootstrapping: binds every App\Contracts interface to its
 * App\Services implementation, configures framework defaults, Blaze for Blade
 * components, and the optional slow request/query logging.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->registerServiceBindings();
        // Objektif 6 (keputusan Farhan 2026-12-08): the admin menu only shows the groups of the current view.
        $this->app->scoped(NavigationManager::class, fn (): NavigationManager => new FocusedNavigationManager);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Pengaturan Situs: admin overrides replace config values before anything reads them.
        $this->app->make(SiteSettingServiceInterface::class)->applyOverrides();
        // Promo Desember (keputusan Farhan 2026-12-08): bigger Pro vouchers until voucher.boost.until, then normal.
        VoucherBoost::apply();
        $this->configureDefaults();
        $this->registerPerformanceInstrumentation();
        $this->optimizeBladeComponents();
        $this->registerFilamentAssets();
        $this->bootDiamondShortfall();
        $this->bootPendingGrants();
    }

    /**
     * Grants queued for an email (pending_grants, e.g. Pro Terbatas batches) reach the mentee once the account is
     * verified: right at creation (Google sign-in) or when the email is verified.
     */
    private function bootPendingGrants(): void
    {
        User::created(function (User $user): void {
            if ($user->email_verified_at !== null) {
                $this->app->make(AdminGrantServiceInterface::class)->applyPendingGrants($user);
            }
        });

        Event::listen(Verified::class, function (Verified $event): void {
            if ($event->user instanceof User) {
                $this->app->make(AdminGrantServiceInterface::class)->applyPendingGrants($event->user);
            }
        });
    }

    /**
     * Revisi 2026-12-06 (Farhan): when any Livewire action fails for lack of Diamond, the browser gets
     * "diamond-short" and the top-up sheet (App\Livewire\Wallet\TopUpSheet) slides up on that page.
     */
    protected function bootDiamondShortfall(): void
    {
        DiamondShortfall::pull();
        DiamondEarned::pull();

        $announce = function (mixed $component): void {
            $need = DiamondShortfall::pull();

            if ($need !== null && $component instanceof Component) {
                $component->dispatch('diamond-short', need: $need);
            }

            // Revisi 2026-12-06 malam: Diamond earned from effort shows at once (small win + badge refresh).
            $earned = DiamondEarned::pull();

            if ($earned > 0 && $component instanceof Component) {
                $component->dispatch('small-win', text: __('+:n Diamond buat usahamu!', ['n' => $earned]));
                $component->dispatch('sfx', name: 'coins');
                $component->dispatch('wallet-updated');
            }
        };

        \Livewire\on('call', fn (mixed $component): \Closure => function (mixed $return = null) use ($component, $announce): mixed {
            $announce($component);

            return $return;
        });
        \Livewire\on('exception', function (mixed $component) use ($announce): void {
            $announce($component);
        });
    }

    /**
     * Register the Inti Materi font family and font size marks for the Filament rich editor.
     *
     * The scripts are loaded on request by FontFamilyPlugin and FontSizePlugin;
     * the font stacks and sizes are shared as window.filamentData.skularMaterialFonts
     * and skularMaterialFontSizes so the JS marks render the same whitelist as
     * the server (config/content.php).
     */
    protected function registerFilamentAssets(): void
    {
        FilamentAsset::register([
            Js::make(FontFamilyPlugin::SCRIPT_ID, resource_path('js/filament/rich-content-plugins/font-family.js'))->loadedOnRequest(),
            Js::make(FontSizePlugin::SCRIPT_ID, resource_path('js/filament/rich-content-plugins/font-size.js'))->loadedOnRequest(),
        ]);

        FilamentAsset::registerScriptData([
            'skularMaterialFonts' => array_map(fn (array $font): string => $font['stack'], MaterialStyles::fonts()),
            'skularMaterialFontSizes' => array_map(fn (array $size): string => $size['size'], MaterialStyles::fontSizes()),
        ], package: 'app');
    }

    /**
     * Compile the app's anonymous Blade components into plain PHP functions.
     *
     * Pages render 200-460 component instances (icons, pills, buttons) and
     * Blade's component factory dominated render time: measured on the
     * dashboard, p50 went from ~118ms to ~36ms. Only Blaze's "compile"
     * strategy is enabled; memoization and folding stay off because several
     * components read request state ($errors, Livewire). Vendor components
     * (Flux, Filament) are untouched. Set BLAZE_ENABLED=false to fall back
     * to plain Blade, then run `php artisan view:clear`.
     */
    protected function optimizeBladeComponents(): void
    {
        Blaze::optimize()->in(resource_path('views/components'));
    }

    /**
     * Log slow requests and (optionally) slow queries without private data.
     *
     * Only the path, status, duration and SQL text are recorded. Bindings,
     * request bodies, mentee answers and AI prompts are never logged here.
     */
    protected function registerPerformanceInstrumentation(): void
    {
        if (config('performance.log_slow_requests') === true) {
            $threshold = (int) config('performance.slow_request_ms', 1000);

            Event::listen(RequestHandled::class, function (RequestHandled $event) use ($threshold): void {
                // Prefer the per-request timestamp so long-running workers
                // (Octane, queue) never report the worker boot time.
                $started_at = $event->request->server('REQUEST_TIME_FLOAT')
                    ?? (defined('LARAVEL_START') ? LARAVEL_START : null);

                if (! is_numeric($started_at)) {
                    return;
                }

                $started_at = (float) $started_at;

                $duration_ms = (int) round((microtime(true) - $started_at) * 1000);

                if ($duration_ms < $threshold) {
                    return;
                }

                Log::warning('slow.request', [
                    'method' => $event->request->getMethod(),
                    'path' => $event->request->path(),
                    'status' => $event->response->getStatusCode(),
                    'duration_ms' => $duration_ms,
                ]);
            });
        }

        if (config('performance.log_slow_queries') === true) {
            $threshold = (int) config('performance.slow_query_ms', 200);

            DB::listen(function (QueryExecuted $query) use ($threshold): void {
                if ($query->time < $threshold) {
                    return;
                }

                Log::warning('slow.query', [
                    'connection' => $query->connectionName,
                    'sql' => $query->sql,
                    'duration_ms' => $query->time,
                ]);
            });
        }
    }

    /**
     * Bind every business service to its interface so consumers depend on abstractions.
     */
    protected function registerServiceBindings(): void
    {
        $this->app->bind(ActivityTrackerInterface::class, ActivityTracker::class);
        $this->app->bind(BehaviorTrackerInterface::class, BehaviorTracker::class);
        $this->app->bind(BehaviorAnalyticsServiceInterface::class, BehaviorAnalyticsService::class);
        $this->app->bind(DashboardInsightsServiceInterface::class, DashboardInsightsService::class);
        $this->app->bind(CeoDashboardServiceInterface::class, CeoDashboardService::class);
        $this->app->bind(MenteeTrackServiceInterface::class, MenteeTrackService::class);
        $this->app->bind(IssueDrillServiceInterface::class, IssueDrillService::class);
        $this->app->bind(MenteeInsightsServiceInterface::class, MenteeInsightsService::class);
        $this->app->bind(CuratedScholarshipServiceInterface::class, CuratedScholarshipService::class);
        $this->app->bind(InstitutionDirectoryInterface::class, InstitutionDirectory::class);
        $this->app->bind(ScholarshipAudienceServiceInterface::class, ScholarshipAudienceService::class);
        $this->app->bind(AdminGrantServiceInterface::class, AdminGrantService::class);
        $this->app->bind(SkularDashboardReportsInterface::class, SkularDashboardReports::class);
        $this->app->scoped(DocumentExampleServiceInterface::class, DocumentExampleService::class);
        // Scoped: the Fortify response reads the outcome of the send made earlier in the same request.
        $this->app->scoped(EmailVerificationServiceInterface::class, EmailVerificationService::class);
        $this->app->bind(AiFeedbackServiceInterface::class, AiFeedbackService::class);
        $this->app->bind(CheckoutServiceInterface::class, CheckoutService::class);
        $this->app->bind(ConsentServiceInterface::class, ConsentService::class);
        $this->app->bind(ScholarshipAnalysisServiceInterface::class, ScholarshipAnalysisService::class);
        $this->app->bind(ScholarshipResearchServiceInterface::class, ScholarshipResearchService::class);
        $this->app->bind(ScholarshipDuplicateServiceInterface::class, ScholarshipDuplicateService::class);
        $this->app->bind(ScholarshipBookletServiceInterface::class, ScholarshipBookletService::class);
        $this->app->bind(ScholarshipDataHealthServiceInterface::class, ScholarshipDataHealthService::class);
        $this->app->bind(ScholarshipQualityServiceInterface::class, ScholarshipQualityService::class);
        $this->app->bind(ScholarshipLogoServiceInterface::class, ScholarshipLogoService::class);
        $this->app->bind(ScholarshipCalendarServiceInterface::class, ScholarshipCalendarService::class);
        $this->app->bind(VoucherServiceInterface::class, VoucherService::class);
        $this->app->bind(NoticeServiceInterface::class, NoticeService::class);
        $this->app->bind(PremiumShowcaseServiceInterface::class, PremiumShowcaseService::class);
        $this->app->bind(PromoBannerServiceInterface::class, PromoBannerService::class);
        $this->app->bind(GameServiceInterface::class, GameService::class);
        $this->app->bind(CoinServiceInterface::class, CoinService::class);
        $this->app->bind(DiamondEventServiceInterface::class, DiamondEventService::class);
        $this->app->bind(ApplicationAccessServiceInterface::class, ApplicationAccessService::class);
        $this->app->bind(EffortRewardServiceInterface::class, EffortRewardService::class);
        $this->app->bind(ArcadeServiceInterface::class, ArcadeService::class);
        $this->app->bind(ArenaServiceInterface::class, ArenaService::class);
        $this->app->bind(GameSaveServiceInterface::class, GameSaveService::class);
        $this->app->bind(LeaderboardServiceInterface::class, LeaderboardService::class);
        $this->app->bind(UserPreferenceServiceInterface::class, UserPreferenceService::class);
        $this->app->bind(MatchFeedbackServiceInterface::class, MatchFeedbackService::class);
        $this->app->bind(StepFeedbackServiceInterface::class, StepFeedbackService::class);
        $this->app->bind(StepAnalyticsServiceInterface::class, StepAnalyticsService::class);
        $this->app->bind(ProfileInsightServiceInterface::class, ProfileInsightService::class);
        $this->app->bind(TeamDashboardServiceInterface::class, TeamDashboardService::class);
        $this->app->bind(DailyDigestServiceInterface::class, DailyDigestService::class);
        $this->app->bind(AiEvalServiceInterface::class, AiEvalService::class);
        $this->app->bind(CommunitySignalServiceInterface::class, CommunitySignalService::class);
        $this->app->bind(PaymentGatewayInterface::class, MidtransGateway::class);
        $this->app->bind(PaymentWebhookServiceInterface::class, PaymentWebhookService::class);
        $this->app->bind(PricingServiceInterface::class, PricingService::class);
        $this->app->bind(EntitlementServiceInterface::class, EntitlementService::class);
        $this->app->bind(EventServiceInterface::class, EventService::class);
        $this->app->bind(ReferralServiceInterface::class, ReferralService::class);
        $this->app->bind(VaultServiceInterface::class, VaultService::class);
        $this->app->bind(SubscriptionServiceInterface::class, SubscriptionService::class);
        $this->app->bind(SiteAnalyticsServiceInterface::class, SiteAnalyticsService::class);
        $this->app->bind(BrainstormingSessionServiceInterface::class, BrainstormingSessionService::class);
        $this->app->bind(CvServiceInterface::class, CvService::class);
        $this->app->bind(GoogleAuthServiceInterface::class, GoogleAuthService::class);
        $this->app->bind(LandingAnnouncementServiceInterface::class, LandingAnnouncementService::class);
        $this->app->bind(LearningPathServiceInterface::class, LearningPathService::class);
        $this->app->bind(ModuleBrainstormingServiceInterface::class, ModuleBrainstormingService::class);
        $this->app->bind(ModuleFeedbackServiceInterface::class, ModuleFeedbackService::class);
        $this->app->bind(ModuleFeedbackInsightsServiceInterface::class, ModuleFeedbackInsightsService::class);
        $this->app->bind(MentorQuotaServiceInterface::class, MentorQuotaService::class);
        $this->app->bind(ModuleMentorServiceInterface::class, ModuleMentorService::class);
        $this->app->bind(ModuleOutlineServiceInterface::class, ModuleOutlineService::class);
        $this->app->bind(ModuleReadinessServiceInterface::class, ModuleReadinessService::class);
        $this->app->bind(PracticeSubmissionServiceInterface::class, PracticeSubmissionService::class);
        $this->app->bind(ProductTourServiceInterface::class, ProductTourService::class);
        $this->app->bind(ProfilingServiceInterface::class, ProfilingService::class);
        $this->app->bind(ProgressServiceInterface::class, ProgressService::class);
        $this->app->bind(ReadinessScoringServiceInterface::class, ReadinessScoringService::class);
        // Scoped: one CommonMark environment and memo per request/job, reset afterwards.
        $this->app->scoped(RichContentRendererInterface::class, RichContentRenderer::class);
        $this->app->bind(ScholarshipApplicationServiceInterface::class, ScholarshipApplicationService::class);
        $this->app->bind(ScholarshipImageServiceInterface::class, ScholarshipImageService::class);
        $this->app->bind(ScholarshipMatchingServiceInterface::class, ScholarshipMatchingService::class);
        $this->app->bind(ScholarshipPathServiceInterface::class, ScholarshipPathService::class);
        $this->app->bind(ScholarshipReportServiceInterface::class, ScholarshipReportService::class);
        $this->app->bind(ScholarshipRequestServiceInterface::class, ScholarshipRequestService::class);
        $this->app->bind(SupportTicketServiceInterface::class, SupportTicketService::class);
        $this->app->bind(SupportTriageServiceInterface::class, SupportTriageService::class);
        $this->app->bind(SupportAgentServiceInterface::class, SupportAgentService::class);
        $this->app->bind(TwibbonServiceInterface::class, TwibbonService::class);

        // Kenali Diri journey, scholarship tracks and Admin Product in-place editing.
        $this->app->bind(ContentOverrideServiceInterface::class, ContentOverrideService::class);
        $this->app->bind(JourneyAiServiceInterface::class, JourneyAiService::class);
        $this->app->bind(JourneyContentServiceInterface::class, JourneyContentService::class);
        $this->app->bind(JourneyServiceInterface::class, JourneyService::class);
        $this->app->bind(DataHomeServiceInterface::class, DataHomeService::class);
        $this->app->bind(StoryBankServiceInterface::class, StoryBankService::class);
        $this->app->bind(OriginalityCheckerInterface::class, OriginalityChecker::class);
        $this->app->bind(ScholarshipTrackServiceInterface::class, ScholarshipTrackService::class);
        $this->app->bind(PackageExportServiceInterface::class, PackageExportService::class);
        $this->app->bind(XpServiceInterface::class, XpService::class);

        // Diamond Skular: daily missions and the Diamond shop (revisi 2026-12-08).
        $this->app->scoped(MissionServiceInterface::class, MissionService::class);
        // Singleton: it remembers the values from code that the overrides replaced.
        $this->app->singleton(SiteSettingServiceInterface::class, SiteSettingService::class);
        $this->app->bind(AdminSearchServiceInterface::class, AdminSearchService::class);
        $this->app->bind(DiamondShopServiceInterface::class, DiamondShopService::class);
        // Scoped: one read of every active video per request, shared by all step bodies of Daftar.
        $this->app->scoped(StepVideoServiceInterface::class, StepVideoService::class);

        // Try Out (simulasi IELTS): domain separate from the module flow.
        $this->app->bind(AdaptiveQuestionSelectorInterface::class, AdaptiveQuestionSelector::class);
        $this->app->bind(AnswerCheckerInterface::class, AnswerChecker::class);
        $this->app->bind(SpeakingAssessmentServiceInterface::class, SpeakingAssessmentService::class);
        $this->app->bind(IqAttemptServiceInterface::class, IqAttemptService::class);
        $this->app->bind(IqBankImportServiceInterface::class, IqBankImportService::class);
        $this->app->bind(IqMentorQuotaServiceInterface::class, IqMentorQuotaService::class);
        $this->app->bind(IqMentorServiceInterface::class, IqMentorService::class);
        $this->app->bind(IqResultServiceInterface::class, IqResultService::class);
        $this->app->bind(IqScoringServiceInterface::class, IqScoringService::class);
        $this->app->bind(TryoutAnswerServiceInterface::class, TryoutAnswerService::class);
        $this->app->bind(TryoutAttemptServiceInterface::class, TryoutAttemptService::class);
        $this->app->bind(TryoutBankImportServiceInterface::class, TryoutBankImportService::class);
        $this->app->bind(TryoutCatalogServiceInterface::class, TryoutCatalogService::class);
        $this->app->bind(TryoutMentorQuotaServiceInterface::class, TryoutMentorQuotaService::class);
        $this->app->bind(TryoutMentorServiceInterface::class, TryoutMentorService::class);
        $this->app->bind(LiveMentorServiceInterface::class, LiveMentorService::class);
        $this->app->bind(LiveMentorContextServiceInterface::class, LiveMentorContextService::class);
        $this->app->bind(TryoutReadinessServiceInterface::class, TryoutReadinessService::class);
        $this->app->bind(TryoutResultServiceInterface::class, TryoutResultService::class);
        $this->app->bind(TryoutScoringServiceInterface::class, TryoutScoringService::class);
        $this->app->bind(WritingAssessmentServiceInterface::class, WritingAssessmentService::class);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // QC mobile 2026-12-06: the UI is Indonesian, so translatedFormat()/diffForHumans() read "Des", "Desember",
        // "2 minggu lagi" instead of English month names. APP_LOCALE itself stays as configured (AGENTS.md).
        Date::setLocale('id');
        // QA 2026-12-08: every Livewire update calls app()->setLocale() with APP_LOCALE, and Laravel then resets
        // Carbon to it, so dates re-rendered after a click read "May" instead of "Mei". Keep Carbon Indonesian.
        Event::listen(LocaleUpdated::class, fn () => Date::setLocale('id'));

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
