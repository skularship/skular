<?php

/**
 * The showcase account (admin@skular.test as Farhan) has every step filled, with strong and weak examples.
 */

use App\Contracts\JourneyServiceInterface;
use App\Models\EssayBlock;
use App\Models\JourneyExperience;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\ClusterSeeder;
use Database\Seeders\DemoShowcaseSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ScholarshipSeeder;

it('fills the showcase account and can run twice', function (): void {
    $this->seed([RoleSeeder::class, ClusterSeeder::class, ScholarshipSeeder::class, AdminUserSeeder::class, DemoShowcaseSeeder::class]);
    $this->seed(DemoShowcaseSeeder::class);

    $user = User::query()->where('email', DemoShowcaseSeeder::EMAIL)->firstOrFail();
    $snapshot = app(JourneyServiceInterface::class)->snapshot($user);

    expect($user->name)->toBe('Farhan Ar Raziq')
        ->and(JourneyExperience::query()->where('user_id', $user->id)->count())->toBe(6)
        ->and($snapshot->l1_done)->toBeTrue()
        ->and($snapshot->l2_done)->toBeTrue()
        ->and($snapshot->l3a_done)->toBeTrue()
        ->and(EssayBlock::query()->count())->toBeGreaterThan(0);
});

it('creates a finished QC mentee with many diamonds and leaves admin accounts alone', function (): void {
    $this->seed([RoleSeeder::class, ClusterSeeder::class, ScholarshipSeeder::class, AdminUserSeeder::class]);

    $this->artisan('skular:qc-account', ['--diamonds' => 5000])
        ->expectsOutputToContain('Password :')
        ->assertSuccessful();

    $user = User::query()->where('email', 'qc.mentee@skular.test')->firstOrFail();

    expect($user->coin_balance)->toBe(5000)
        ->and($user->roles()->exists())->toBeFalse()
        ->and(app(JourneyServiceInterface::class)->snapshot($user)->l1_done)->toBeTrue();

    $this->artisan('skular:qc-account', ['email' => DemoShowcaseSeeder::EMAIL])->assertFailed();
});
