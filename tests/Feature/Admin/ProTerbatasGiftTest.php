<?php

use App\Contracts\AdminGrantServiceInterface;
use App\Contracts\EntitlementServiceInterface;
use App\Contracts\NoticeServiceInterface;
use App\Enums\AdminRole;
use App\Livewire\Notifications\GiftWelcome;
use App\Models\PendingGrant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Events\Verified;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    config(['pricing.enabled' => true, 'coins.non_pro_multiplier' => 2]);
});

test('Pro Terbatas opens Pro features but keeps the non-Pro Diamond price', function () {
    $admin = User::factory()->create();
    $admin->assignRole(AdminRole::SuperAdmin->value);
    $limited = User::factory()->create();
    $paid = User::factory()->create();
    $grants = app(AdminGrantServiceInterface::class);
    $entitlements = app(EntitlementServiceInterface::class);

    $grants->grantPro($admin, $limited, 30, 'Hadiah komunitas', null, true);
    $grants->grantPro($admin, $paid, 30, 'Hadiah juara lomba');

    expect($entitlements->isPro($limited->fresh()))->toBeTrue()
        ->and($entitlements->can($limited->fresh(), 'essay'))->toBeTrue()
        ->and($entitlements->isLimitedPro($limited->fresh()))->toBeTrue()
        ->and($entitlements->diamondPrice($limited->fresh(), 3))->toBe(6)
        ->and($entitlements->diamondPrice($paid->fresh(), 3))->toBe(3);
});

test('a queued grant reaches the mentee once after verification, with bell notices and a one-time celebration', function () {
    PendingGrant::query()->create(['email' => 'calon@example.com', 'pro_days' => 365, 'pro_limited' => true, 'diamond' => 100, 'reason' => 'Pro Terbatas batch tes']);
    $user = User::factory()->unverified()->create(['email' => 'calon@example.com']);

    expect($user->fresh()->hasPro())->toBeFalse();

    $user->markEmailAsVerified();
    event(new Verified($user));
    event(new Verified($user));

    $user = $user->fresh();
    expect($user->hasPro())->toBeTrue()
        ->and($user->coin_balance)->toBe(100)
        ->and(app(EntitlementServiceInterface::class)->isLimitedPro($user))->toBeTrue()
        ->and(app(NoticeServiceInterface::class)->unreadCount($user))->toBeGreaterThanOrEqual(2);

    $this->actingAs($user);
    Livewire::test(GiftWelcome::class)
        ->assertSet('pro_tour', true)
        ->assertSet('celebration.title', 'Paket Pro sudah dikirim ke akunmu!');

    Livewire::test(GiftWelcome::class)->assertSet('celebration', null);
});

test('diamond sent by an admin celebrates on the next page and lands in the bell', function () {
    $admin = User::factory()->create();
    $admin->assignRole(AdminRole::SuperAdmin->value);
    $mentee = User::factory()->create();

    app(AdminGrantServiceInterface::class)->sendDiamond($admin, [$mentee], 50, 'Hadiah event komunitas');

    $this->actingAs($mentee->fresh());
    Livewire::test(GiftWelcome::class)
        ->assertSet('celebration.title', 'Kamu dikirimi 50 Diamond!')
        ->assertSet('pro_tour', false);

    expect(app(NoticeServiceInterface::class)->forUser($mentee->fresh())->pluck('title'))->toContain('Kamu dikirimi 50 Diamond 💎');
});
