<?php

use App\Contracts\ApplicationAccessServiceInterface;
use App\Contracts\CoinServiceInterface;
use App\Models\Module;
use App\Models\ModuleFeedback;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Store the mandatory end-of-module feedback, which ProgressService::completeModule() requires.
 */
function giveModuleFeedback(User $user, Module $module): ModuleFeedback
{
    return ModuleFeedback::factory()->create([
        'user_id' => $user->id,
        'module_id' => $module->id,
    ]);
}

/**
 * Open the Pro-only Esai and Checklist Berkas of one application with Diamond (revisi 2026-12-06 malam).
 */
function unlockApplicationFor(ScholarshipApplication $application): void
{
    $user = $application->user;
    app(CoinServiceInterface::class)->credit($user, (int) config('coins.unlock.application'), 'admin', 'test:unlock:'.$application->id);
    app(ApplicationAccessServiceInterface::class)->unlock($user, $application);
}

/**
 * A complete, valid profiling batch as the browser sends it.
 *
 * @return array<string, string>
 */
function validProfilingAnswers(int $cluster_id): array
{
    return [
        'level' => 'S1',
        'age' => '21',
        'gpa' => '3.75',
        'has_sktm' => '1',
        'desired_level' => 'S2',
        'desired_location' => 'luar_negeri',
        'cluster' => (string) $cluster_id,
        'study_field' => 'sains',
        'campus_type' => 'negeri',
        'province' => 'Jawa Barat',
        'phone' => '081234567890',
    ];
}
