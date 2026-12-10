<?php

use App\Contracts\AdminGrantServiceInterface;
use App\Contracts\EntitlementServiceInterface;
use App\Enums\AdminRole;
use App\Enums\EventRegistrationStatus;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\AdminGrant;
use App\Models\CoinTransaction;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\PendingGrant;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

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

    Livewire::actingAs($admin)
        ->test(ListUsers::class)
        ->callAction('sendDiamondByEmail', [
            'emails' => "ANDI@example.com, siti@example.com\nandi@example.com\nnobody@example.com",
            'amount' => 25,
            'reason' => 'Hadiah lomba esai',
        ])
        ->assertHasNoActionErrors();

    expect($first->fresh()->coin_balance)->toBe(25)
        ->and($second->fresh()->coin_balance)->toBe(25)
        ->and(UsersTable::usersFromEmails('x nobody@example.com')['missing'])->toBe(['nobody@example.com'])
        // A Google Form column pasted as is: header, timestamp and names are not emails.
        ->and(UsersTable::usersFromEmails("Email Address\tNama\n10/12/2026 09:00\tANDI@example.com\tAndi\nsiti@example.com. budi@example.com")['missing'])
        ->toBe(['budi@example.com']);
});

test('a gift blast gives Pro and Diamond to the registrants of an event', function () {
    // Keputusan Farhan 2026-12-09: hadiah karena ikut webinar/aktif event.
    // isPro() hanya true selama Premium aktif, sama seperti ProTerbatasGiftTest.
    config(['pricing.enabled' => true]);
    $admin = grantAdmin();
    $event = Event::factory()->create();
    $came = User::factory()->create();
    $registered = User::factory()->create();
    $outsider = User::factory()->create();
    EventRegistration::query()->create(['event_id' => $event->id, 'user_id' => $came->id, 'status' => EventRegistrationStatus::Attended]);
    EventRegistration::query()->create(['event_id' => $event->id, 'user_id' => $registered->id, 'status' => EventRegistrationStatus::Registered]);

    Livewire::actingAs($admin)
        ->test(ListUsers::class)
        ->callAction('sendDiamondByEmail', [
            'source' => 'event',
            'event_id' => $event->id,
            'attended_only' => true,
            'amount' => 10,
            'pro_days' => 7,
            'reason' => 'Hadiah hadir webinar',
        ])
        ->assertHasNoActionErrors();

    expect($came->fresh()->coin_balance)->toBe(10)
        ->and(app(EntitlementServiceInterface::class)->isPro($came->fresh()))->toBeTrue()
        ->and($registered->fresh()->coin_balance)->toBe(0)
        ->and($outsider->fresh()->coin_balance)->toBe(0);
});

test('a gift blast queues emails without an account until they sign up', function () {
    $admin = grantAdmin();

    $result = app(AdminGrantServiceInterface::class)->blast($admin, [], ['baru@example.com', 'bukan-email'], 15, 0, false, 'Hadiah webinar');

    expect($result['queued'])->toBe(1)
        ->and(PendingGrant::query()->where('email', 'baru@example.com')->value('diamond'))->toBe(15);
});
