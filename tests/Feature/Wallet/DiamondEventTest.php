<?php

use App\Contracts\DiamondEventServiceInterface;
use App\Enums\AdminRole;
use App\Filament\Resources\DiamondEvents\DiamondEventResource;
use App\Livewire\Wallet\DiamondEvents;
use App\Models\DiamondEvent;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->events = app(DiamondEventServiceInterface::class);
});

function diamondEventAdmin(AdminRole $role): User
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole($role->value);

    return $user;
}

test('an event shows only in its places once approved, and a mentee claims it once', function () {
    $mentee = User::factory()->create();
    $event = DiamondEvent::factory()->create(['reward' => 7, 'places' => ['daftar']]);

    Livewire::actingAs($mentee)->test(DiamondEvents::class, ['place' => 'wallet'])->assertDontSee($event->title);

    $event->forceFill(['approved_at' => now()])->save();

    Livewire::actingAs($mentee)->test(DiamondEvents::class, ['place' => 'toko'])->assertDontSee($event->title);
    // Events once placed on Daftar now show in the Diamond panel (keputusan Farhan 2026-12-08).
    Livewire::actingAs($mentee)->test(DiamondEvents::class, ['place' => 'wallet'])
        ->assertSee($event->title)
        ->call('claim', $event->id)
        ->assertDispatched('wallet-updated')
        ->assertSee('Sudah diklaim');

    expect($mentee->fresh()->coin_balance)->toBe(7)
        ->and(fn () => $this->events->claim($mentee->fresh(), $event->id))->toThrow(ValidationException::class);
    expect($mentee->fresh()->coin_balance)->toBe(7);
});

test('the total cap and the window are enforced on the server', function () {
    $event = DiamondEvent::factory()->approved()->create(['max_claims' => 1]);
    $this->events->claim(User::factory()->create(), $event->id);

    expect(fn () => $this->events->claim(User::factory()->create(), $event->id))->toThrow(ValidationException::class, 'kuota');

    $ended = DiamondEvent::factory()->approved()->create(['ends_at' => now()->subMinute()]);
    expect(fn () => $this->events->claim(User::factory()->create(), $ended->id))->toThrow(ValidationException::class);
});

test('changing the reward takes the approval back and the maker cannot approve when another approver exists', function () {
    $maker = diamondEventAdmin(AdminRole::CoAdmin);
    $super = diamondEventAdmin(AdminRole::SuperAdmin);
    $event = DiamondEvent::factory()->create(['created_by' => $maker->id]);

    expect($this->events->canApprove($event, $maker))->toBeFalse()
        ->and($this->events->canApprove($event, diamondEventAdmin(AdminRole::AdminProduct)))->toBeFalse();

    $this->events->approve($event, $super);
    expect($event->fresh()->approved_at)->not->toBeNull();

    $event->fresh()->update(['reward' => 50]);
    expect($event->fresh()->approved_at)->toBeNull();

    $event->fresh()->update(['title' => 'Judul baru']);
    $this->events->approve($event->fresh(), $super);
    $event->fresh()->update(['title' => 'Judul lagi']);
    expect($event->fresh()->approved_at)->not->toBeNull();
});

test('admin product can open the event list', function () {
    $this->actingAs(diamondEventAdmin(AdminRole::AdminProduct))
        ->get(DiamondEventResource::getUrl('index'))
        ->assertOk();
});
