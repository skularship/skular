<?php

use App\Enums\LegalDocument;
use App\Http\Controllers\ArcadeController;
use App\Http\Controllers\ArenaWalletController;
use App\Http\Controllers\Auth\ChangeUnverifiedEmailController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\BehaviorDurationController;
use App\Http\Controllers\EventCalendarController;
use App\Http\Controllers\GameSaveController;
use App\Http\Controllers\HealthCheckController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\IqMaterialPdfController;
use App\Http\Controllers\OfficialLinkController;
use App\Http\Controllers\ScholarshipFileController;
use App\Http\Controllers\ScholarshipMediaController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SubmissionProofController;
use App\Http\Controllers\TryoutMediaController;
use App\Http\Controllers\TryoutTheoryPdfController;
use App\Http\Controllers\TwibbonMediaController;
use App\Http\Controllers\VaultDownloadController;
use App\Livewire\Checklist\Show as ChecklistShow;
use App\Livewire\Cv\Show as CvShow;
use App\Livewire\Dashboard;
use App\Livewire\DataHome;
use App\Livewire\Events\Index as EventsIndex;
use App\Livewire\Events\Show as EventShow;
use App\Livewire\Faq\Index as FaqIndex;
use App\Livewire\Game\Arena as GameArena;
use App\Livewire\Game\Index as GameIndex;
use App\Livewire\Game\Play as GamePlay;
use App\Livewire\Iq\Index as IqIndex;
use App\Livewire\Iq\Material as IqMaterial;
use App\Livewire\Iq\Result as IqResult;
use App\Livewire\Iq\Runner as IqRunner;
use App\Livewire\Journey\ExperienceEditor as JourneyExperienceEditor;
use App\Livewire\Journey\Index as JourneyIndex;
use App\Livewire\Journey\PetaDiri as JourneyPetaDiri;
use App\Livewire\Journey\ProfilDiri as JourneyProfilDiri;
use App\Livewire\Journey\Question as JourneyQuestion;
use App\Livewire\Journey\StepOverview as JourneyStepOverview;
use App\Livewire\Journey\StoryBank as JourneyStoryBank;
use App\Livewire\Journey\StoryBankDocument as JourneyStoryBankDocument;
use App\Livewire\Learning\FeedbackCommitment;
use App\Livewire\Learning\ModulePlayer;
use App\Livewire\Legal\Consent as LegalConsent;
use App\Livewire\Onboarding\Guide;
use App\Livewire\Practice\Hub as PracticeHub;
use App\Livewire\Premium\Billing as PremiumBilling;
use App\Livewire\Premium\Index as PremiumIndex;
use App\Livewire\Premium\Status as PremiumStatus;
use App\Livewire\Profiling\Wizard;
use App\Livewire\Scholarships\Calendar;
use App\Livewire\Scholarships\Index as ScholarshipsIndex;
use App\Livewire\Scholarships\Show as ScholarshipShow;
use App\Livewire\Scholarships\Tracker;
use App\Livewire\Settings\Hub as SettingsHub;
use App\Livewire\Support\Help;
use App\Livewire\Track\Essay as TrackEssay;
use App\Livewire\Track\Package as TrackPackage;
use App\Livewire\Track\Test as TrackTest;
use App\Livewire\Tryout\Index as TryoutIndex;
use App\Livewire\Tryout\Result as TryoutResult;
use App\Livewire\Tryout\Review as TryoutReview;
use App\Livewire\Tryout\Runner as TryoutRunner;
use App\Livewire\Tryout\Show as TryoutShow;
use App\Livewire\Tryout\Study as TryoutStudy;
use App\Livewire\Tryout\Theory as TryoutTheory;
use App\Livewire\Twibbon\Generator;
use App\Livewire\Vault\Index as VaultIndex;
use App\Livewire\Wallet\Index as DiamondIndex;
use Illuminate\Support\Facades\Route;

// Under construction switch (UNDER_CONSTRUCTION, config/app.php). Read once
// when the routes load, so `php artisan optimize` is required after changing it.
// The affected routes stay registered under their own names (route('home'),
// route('dashboard') keep resolving); they only gain the under.construction
// middleware. Health, legal pages, Google sign-in, Fortify, Filament (/admin),
// /up and the Midtrans webhook (routes/payments.php) are never wrapped.
$under_construction = (bool) config('app.under_construction');
$under_construction_middleware = $under_construction ? ['under.construction'] : [];

// Behaviour tracking (revisi 2026-12-05): visible time of a page view, sent by resources/js/behavior.js.
Route::post('perilaku/durasi', BehaviorDurationController::class)
    ->middleware('throttle:120,1')
    ->name('behavior.duration');

Route::get('health', HealthCheckController::class)->name('health');

// Legal pages: static Blade views (changes go through commits), always public,
// also while PREMIUM_ENABLED is false. Texts read config/legal.php.
foreach (LegalDocument::cases() as $legalDocument) {
    Route::view($legalDocument->path(), $legalDocument->view())->name($legalDocument->routeName());
}

Route::middleware('throttle:30,1')->group(function () {
    Route::get('auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

// Fix a mistyped address on the verification notice. Part of Fortify's verification flow, so like Fortify's own
// routes it stays outside the under construction group (unverified mentees must still be able to finish sign-up).
Route::post('email/verify/ganti-email', ChangeUnverifiedEmailController::class)
    ->middleware(['auth', 'throttle:6,1'])
    ->name('verification.email.update');

// Public and mentee pages: show the under construction page while the switch is on.
Route::middleware($under_construction_middleware)->group(function () {
    // Revisi 2026-12-10 (Farhan): signed-in visitors go straight to Daftar.
    Route::get('/', HomeController::class)->name('home');

    // Only pages reachable without authenticating are listed. Scholarship and
    // module pages sit behind auth + verified, so crawlers would only see a login
    // redirect; listing them would waste crawl budget and leak no value.
    Route::get('sitemap.xml', SitemapController::class)->name('sitemap');

    Route::livewire('faq', FaqIndex::class)->name('faq.index');

    // Public price page; returns 404 until PREMIUM_ENABLED is true.
    Route::livewire('premium', PremiumIndex::class)->name('premium');

    // Consent screen for mentees without consent to the current Terms/Privacy
    // (first Google sign-in, accounts from before the consent log, new versions).
    Route::livewire('persetujuan', LegalConsent::class)->middleware('auth')->name('legal.consent');

    Route::middleware(['auth', 'verified', 'legal.consent', 'profiling.current'])->group(function () {
        Route::livewire('profiling', Wizard::class)->name('profiling');
        // Recommendations live on the Beasiswa page now (revisi 2026-12-04 malam); old links land on its section.
        Route::redirect('profiling/recommendation', '/scholarships#rekomendasi')->name('profiling.recommendation');
        Route::livewire('dashboard', Dashboard::class)->name('dashboard');

        // Kenali diri (ESTAFET flow): experiences with STAR+L, Jagoan, Langkah 2/3, Profil diri.
        Route::livewire('kenali-diri', JourneyIndex::class)->name('journey.index');
        Route::livewire('kenali-diri/pengalaman/baru', JourneyExperienceEditor::class)->name('journey.experience.new');
        Route::livewire('kenali-diri/pengalaman/{experience}/{part?}', JourneyExperienceEditor::class)
            ->whereNumber('experience')
            ->whereIn('part', [...JourneyExperienceEditor::PARTS, 'selesai'])
            ->name('journey.experience');
        // Jagoan is picked on the Langkah 1 page itself (revisi 2026-12-07); the old URL keeps working.
        Route::get('kenali-diri/jagoan', fn () => redirect()->to(route('journey.index').'#jagoan'))->name('journey.jagoan');
        Route::livewire('kenali-diri/peta-diri', JourneyPetaDiri::class)->name('journey.map');
        Route::livewire('kenali-diri/langkah/{step}', JourneyStepOverview::class)->where('step', 'l2|l3a|l3b|l5')->name('journey.step');
        Route::livewire('kenali-diri/tanya/{key}', JourneyQuestion::class)->where('key', '[a-z_.]+')->name('journey.question');
        Route::livewire('profil-diri', JourneyProfilDiri::class)->name('profile.self');
        // Bank cerita (revisi 2026-12-11): the story steps at a glance and the printable "Profil Diri ala Skular".
        Route::livewire('bank-cerita', JourneyStoryBank::class)->name('story-bank');
        Route::livewire('bank-cerita/profil', JourneyStoryBankDocument::class)->name('story-bank.document');
        // Rumah Data (Langkah v2): everything filled once and reused by every chosen scholarship.
        Route::livewire('data-saya', DataHome::class)->name('data.home');

        // Jalur beasiswa per chosen scholarship: esai per blok, tes bahasa, Paket Daftar. 2 halaman (keputusan Farhan
        // 2026-12-08): the ticket/submit page and the berkas checklist live in the Daftar dropdowns; old links land there.
        Route::get('jalur/{application}', fn (string $application) => redirect()->route('dashboard', ['jalur' => $application]))->whereNumber('application')->name('jalur.show');
        Route::get('jalur/{application}/berkas', fn (string $application) => redirect()->to(route('dashboard', ['jalur' => $application]).'#langkah-berkas'))->whereNumber('application')->name('jalur.berkas');
        Route::livewire('jalur/{application}/esai', TrackEssay::class)->name('jalur.esai');
        Route::livewire('jalur/{application}/tes', TrackTest::class)->name('jalur.tes');
        Route::livewire('jalur/{application}/paket', TrackPackage::class)->name('jalur.paket');
        // The old module curriculum (Daftar modul, Latihan) is retired (revisi 2026-12-04): old links land on Daftar.
        // The module player and akses-gratis are archived too (2026-12-08): they redirect unless content.module_player.
        Route::redirect('roadmap', '/dashboard')->name('roadmap.show');
        Route::livewire('modules/{module}', ModulePlayer::class)->name('modules.show');
        Route::livewire('akses-gratis', FeedbackCommitment::class)->name('feedback.commitment');
        Route::redirect('library', '/dashboard')->name('library.index');
        Route::livewire('scholarships', ScholarshipsIndex::class)->name('scholarships.index');
        Route::livewire('scholarships/saya', Tracker::class)->name('scholarships.tracker');
        Route::livewire('scholarships/kalender', Calendar::class)->name('scholarships.calendar');
        Route::livewire('scholarships/{application}/twibbon', Generator::class)->name('twibbon.show');
        // Twibbon frames and the mentee's own result, same origin (no storage:link dependency, QA 2026-12-08).
        Route::get('media/twibbon/{path}', TwibbonMediaController::class)->where('path', 'twibbon/(templates|results)/[A-Za-z0-9._-]+')->middleware('throttle:300,1')->name('twibbon.media');
        // Card images and organiser logos, same origin (no storage:link / APP_URL dependency).
        Route::get('media/beasiswa/{path}', ScholarshipMediaController::class)->where('path', 'scholarship(s|-logos)/[A-Za-z0-9._-]+')->middleware('throttle:600,1')->name('scholarships.media');
        // P1 2026-12-08: "Situs resmi" goes through here so the click is counted (step event official_link).
        Route::get('scholarships/{scholarship}/situs-resmi', OfficialLinkController::class)->middleware('throttle:60,1')->name('scholarships.official');
        // Permintaan Farhan 2026-12-09: booklets and official PDFs open in the page's own viewer (Skular's copy).
        Route::get('scholarships/{scholarship}/file/{key}', ScholarshipFileController::class)->where('key', '[fb][a-z0-9]{1,12}')->middleware('throttle:60,1')->name('scholarships.file');
        Route::livewire('scholarships/{scholarship}', ScholarshipShow::class)->name('scholarships.show');
        Route::livewire('cv', CvShow::class)->name('cv.show');
        Route::livewire('bantuan', Help::class)->name('support.index');
        Route::livewire('pembayaran', PremiumBilling::class)->name('payment.index');
        Route::livewire('pembayaran/{order}', PremiumStatus::class)->name('payment.status');
        Route::livewire('vault', VaultIndex::class)->name('vault.index');
        Route::get('vault/{document}/unduh', VaultDownloadController::class)->name('vault.download');
        Route::livewire('scholarships/{application}/checklist', ChecklistShow::class)->name('checklist.show');
        Route::livewire('panduan', Guide::class)->name('guide.index');
        Route::livewire('pengaturan', SettingsHub::class)->name('settings.hub');
        // Main menus Latihan and Game (revisi 2026-12-05).
        Route::livewire('latihan', PracticeHub::class)->name('practice.index');
        Route::livewire('game', GameIndex::class)->name('game.index');
        // Diamond Skular (revisi 2026-12-08): missions, Diamond shop for extra services, and top-up.
        Route::livewire('diamond', DiamondIndex::class)->name('diamond.index');
        // Skular Arena (revisi 2026-12-06): the frame page and the JSON wallet the game calls (Koin Skular, XP).
        Route::livewire('game/arena', GameArena::class)->name('game.arena');
        Route::middleware('throttle:90,1')->group(function () {
            Route::get('game/arena/wallet', [ArenaWalletController::class, 'show'])->name('game.arena.wallet');
            Route::post('game/arena/earn', [ArenaWalletController::class, 'earn'])->name('game.arena.earn');
            Route::post('game/arena/spend', [ArenaWalletController::class, 'spend'])->name('game.arena.spend');
            Route::post('game/arena/match', [ArenaWalletController::class, 'match'])->name('game.arena.match');
            Route::get('game/arena/leaderboard', [ArenaWalletController::class, 'leaderboard'])->name('game.arena.leaderboard');
            // Save game per account (revisi 2026-12-10): heroes and skins follow the mentee, not the browser.
            Route::get('game/{game}/save', [GameSaveController::class, 'show'])->name('game.save.show');
            Route::post('game/{game}/save', [GameSaveController::class, 'store'])->name('game.save.store');
        });
        // Skular Arcade (Skular Bird, Skular Run, Skular vs Zombie): shared Diamond economy, upgrades, & weekly leaderboards.
        Route::livewire('game/bird', GamePlay::class)->defaults('game', 'skular-bird')->name('game.bird');
        Route::livewire('game/run', GamePlay::class)->defaults('game', 'skular-run')->name('game.run');
        Route::livewire('game/zombie', GamePlay::class)->defaults('game', 'skular-vs-zombie')->name('game.zombie');
        Route::middleware('throttle:120,1')->group(function () {
            Route::get('game/arcade/{game}/state', [ArcadeController::class, 'state'])->name('game.arcade.state');
            Route::post('game/arcade/{game}/buy', [ArcadeController::class, 'buy'])->name('game.arcade.buy');
            Route::post('game/arcade/{game}/equip', [ArcadeController::class, 'equip'])->name('game.arcade.equip');
            Route::post('game/arcade/{game}/consume', [ArcadeController::class, 'consume'])->name('game.arcade.consume');
            Route::post('game/arcade/{game}/finish', [ArcadeController::class, 'finish'])->name('game.arcade.finish');
        });
        Route::livewire('event', EventsIndex::class)->name('events.index');
        Route::livewire('event/{event}', EventShow::class)->name('events.show');
        Route::get('event/{event}/kalender', EventCalendarController::class)->name('events.calendar');
        Route::get('scholarships/{application}/proof', [SubmissionProofController::class, 'show'])->name('applications.proof');

        // Try Out (simulasi IELTS). Ownership and Pro access are checked in each component/controller.
        Route::livewire('tryout', TryoutIndex::class)->name('tryout.index');
        Route::livewire('tryout/sesi/{attempt}', TryoutRunner::class)->name('tryout.runner');
        // Audio and images of the test, same origin (no storage:link / APP_URL dependency).
        Route::get('tryout/media/{path}', TryoutMediaController::class)->where('path', 'tryout/[A-Za-z0-9/._-]+')->middleware('throttle:240,1')->name('tryout.media');
        Route::livewire('tryout/hasil/{attempt}', TryoutResult::class)->name('tryout.result');
        Route::livewire('tryout/hasil/{attempt}/pembahasan', TryoutReview::class)->name('tryout.review');
        Route::livewire('tryout/{tryout}/teori', TryoutTheory::class)->name('tryout.theory');
        Route::livewire('tryout/{tryout}/pelajari', TryoutStudy::class)->name('tryout.study');
        // Masked bytes for the in-page PDF viewer only (Pro); the PDF is never downloadable.
        Route::get('tryout/{tryout}/teori/berkas', TryoutTheoryPdfController::class)->middleware('throttle:30,1')->name('tryout.theory.pdf');
        Route::livewire('tryout/{tryout}', TryoutShow::class)->name('tryout.show');

        // Tes IQ Latihan: questions free; score, review, material and mentor need paid access (checked in each component).
        Route::livewire('tes-iq', IqIndex::class)->name('iq.index');
        Route::livewire('tes-iq/sesi/{attempt}', IqRunner::class)->name('iq.runner');
        Route::livewire('tes-iq/hasil/{attempt}', IqResult::class)->name('iq.result');
        Route::livewire('tes-iq/materi', IqMaterial::class)->name('iq.material');
        // Masked bytes for the in-page PDF viewer only; the slides are never downloadable.
        Route::get('tes-iq/materi/berkas', IqMaterialPdfController::class)->middleware('throttle:30,1')->name('iq.material.pdf');
    });

    require __DIR__.'/settings.php';
});
