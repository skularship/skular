<?php

use App\Contracts\AdminGrantServiceInterface;
use App\Enums\AdminRole;
use App\Models\AdminGrant;
use App\Models\CoinTransaction;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

function grantAdmin(AdminRole $role = AdminRole::SuperAdmin): User
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole($role->value);

    return $user;
}

function grants(): AdminGrantServiceInterface
{
    return app(AdminGrantServiceInterface::class);
}

test('an admin turns Pro on by hand, extends it from the current end date, and switches it off without deleting the row', function () {
    $admin = grantAdmin();
    $mentee = User::factory()->create();

    $subscription = grants()->grantPro($admin, $mentee, 30, 'Hadiah juara lomba esai');

    expect($mentee->fresh()->hasPro())->toBeTrue()
        ->and($subscription->plan)->toBe('manual')
        ->and($subscription->active_until->toDateString())->toBe(now()->addDays(30)->toDateString());

    grants()->grantPro($admin, $mentee, 10, 'Tambahan karena error pembayaran');
    expect($subscription->fresh()->active_until->toDateString())->toBe(now()->addDays(40)->toDateString());

    expect(grants()->revokePro($admin, $mentee, 'Salah akun, dipindah ke email lain'))->toBeTrue()
        ->and($mentee->fresh()->hasPro())->toBeFalse()
        ->and(Subscription::query()->where('user_id', $mentee->id)->exists())->toBeTrue()
        ->and(grants()->revokePro($admin, $mentee, 'Dicabut lagi'))->toBeFalse();

    expect(AdminGrant::query()->where('user_id', $mentee->id)->pluck('type')->all())
        ->toBe([AdminGrant::TYPE_PRO_GRANT, AdminGrant::TYPE_PRO_GRANT, AdminGrant::TYPE_PRO_REVOKE]);
});

test('extending a paid plan keeps its plan code', function () {
    $mentee = User::factory()->create();
    Subscription::query()->create(['user_id' => $mentee->id, 'plan' => 'pro_12bln', 'active_until' => now()->addDays(5)]);

    $subscription = grants()->grantPro(grantAdmin(AdminRole::CoAdmin), $mentee, 7, 'Kompensasi server down');

    expect($subscription->plan)->toBe('pro_12bln')
        ->and($subscription->active_until->toDateString())->toBe(now()->addDays(12)->toDateString());
});

test('Diamond goes to many mentees at once, once each, through the ledger', function () {
    $admin = grantAdmin();
    $mentees = User::factory()->count(3)->create();

    $sent = grants()->sendDiamond($admin, [...$mentees, $mentees[0]], 50, 'Event Hari Guru');

    expect($sent)->toBe(3)
        ->and($mentees->map(fn (User $user): int => $user->fresh()->coin_balance)->all())->toBe([50, 50, 50])
        ->and(CoinTransaction::query()->where('reason', 'admin_gift')->count())->toBe(3)
        ->and(AdminGrant::query()->where('type', AdminGrant::TYPE_DIAMOND)->distinct()->count('batch'))->toBe(1);
});

test('only Super Admin and Co-Admin may grant, a reason is required and amounts are capped', function () {
    $mentee = User::factory()->create();
    config(['coins.admin_gift.max_per_user' => 1000]);

    foreach ([AdminRole::AdminProduct, AdminRole::StaffDivisi] as $role) {
        expect(fn () => grants()->sendDiamond(grantAdmin($role), [$mentee], 10, 'Coba kirim'))->toThrow(ValidationException::class);
    }

    $admin = grantAdmin();
    expect(fn () => grants()->sendDiamond($admin, [$mentee], 10, ' '))->toThrow(ValidationException::class)
        ->and(fn () => grants()->sendDiamond($admin, [$mentee], 1001, 'Salah ketik nol'))->toThrow(ValidationException::class)
        ->and(fn () => grants()->grantPro($admin, $mentee, 0, 'Nol hari'))->toThrow(ValidationException::class)
        ->and($mentee->fresh()->coin_balance)->toBe(0)
        ->and(AdminGrant::query()->count())->toBe(0);
});

test('an admin sends Diamond to many accounts by pasting emails, unknown emails are reported', function () {
    $admin = grantAdmin();
    $first = User::factory()->create(['email' => 'andi@example.com']);
    $second = User::factory()->create(['email' => 'siti@example.com']);

    \Livewire\Livewire::actingAs($admin)
        ->test(\App\Filament\Resources\Users\Pages\ListUsers::class)
        ->callAction('sendDiamondByEmail', [
            'emails' => "ANDI@example.com, siti@example.com\nandi@example.com\nnobody@example.com",
            'amount' => 25,
            'reason' => 'Hadiah lomba esai',
        ])
        ->assertHasNoActionErrors();

    expect($first->fresh()->coin_balance)->toBe(25)
        ->and($second->fresh()->coin_balance)->toBe(25)
        ->and(\App\Filament\Resources\Users\Tables\UsersTable::usersFromEmails('x nobody@example.com')['missing'])->toBe(['x', 'nobody@example.com']);
});
