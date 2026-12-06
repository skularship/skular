<?php

use App\Enums\AdminRole;
use App\Models\Order;
use App\Models\PageView;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    config([
        'skular_dashboard.url' => 'https://dashboard.test',
        'skular_dashboard.key' => 'skw_test',
        'skular_dashboard.hash_salt' => 'garam',
    ]);
});

/**
 * Every event the fake dashboard received, in order.
 *
 * @return list<array<string, mixed>>
 */
function sentDashboardEvents(): array
{
    return Http::recorded()->flatMap(fn (array $pair) => $pair[0]->data()['events'] ?? [])->values()->all();
}

test('the sync sends visits, sign-ups, activations and purchases without personal data, once', function () {
    Http::fake(['dashboard.test/*' => Http::response(['ok' => true, 'added' => 1])]);

    $mentee = User::factory()->create(['name' => 'Rahasia Nama', 'email' => 'rahasia@contoh.id', 'acquisition_source' => 'instagram', 'created_at' => now()->subDays(3)]);
    ScholarshipApplication::factory()->for($mentee)->create(['created_at' => now()->subDays(2)]);
    $mentee->forceFill(['profile_completed_at' => now()->subDay()])->save();
    Order::factory()->for($mentee)->paid()->create(['amount' => 250000, 'paid_at' => now()->subHours(5)]);

    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate(AdminRole::SuperAdmin->value, 'web'));

    foreach ([[$mentee->id, 'v1'], [$mentee->id, 'v1'], [null, 'v2'], [$admin->id, 'v3']] as [$user_id, $visit]) {
        PageView::query()->create([
            'token' => (string) str()->uuid(), 'user_id' => $user_id, 'visit_key' => $visit, 'path' => '/',
            'source' => 'instagram', 'device' => 'mobile', 'viewed_at' => now()->subHours(2),
        ]);
    }

    $this->artisan('dashboard:sync')->assertSuccessful();

    $events = collect(sentDashboardEvents())->groupBy('type');

    expect($events['visit'])->toHaveCount(2)
        ->and($events['signup'])->toHaveCount(1)
        ->and($events['signup'][0]['source'])->toBe('instagram')
        ->and($events['activated'])->toHaveCount(1)
        // The first valuable action was picking a scholarship, two days ago.
        ->and(substr($events['activated'][0]['ts'], 0, 10))->toBe(now()->subDays(2)->toDateString())
        ->and($events['purchase'][0]['amount'])->toBe(250000)
        ->and($events['purchase'][0]['plan'])->toBe('pro_12bln');

    $payload = json_encode(sentDashboardEvents());
    expect($payload)->not->toContain('Rahasia')->not->toContain('rahasia@contoh.id')
        ->and($events['signup'][0]['id'])->not->toContain((string) $mentee->id);

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer skw_test') && $request->url() === 'https://dashboard.test/api/ingest');

    // A second run only re-reads the short overlap; nothing new happened, so nothing older is sent again.
    $count = count(Http::recorded());
    $this->travel(30)->minutes();
    $this->artisan('dashboard:sync')->assertSuccessful();
    expect(count(Http::recorded()))->toBe($count);
});

test('a refused batch keeps the cursor so the next run sends it again', function () {
    Http::fake(['dashboard.test/*' => Http::response(['error' => 'Kunci integrasi salah.'], 401)]);
    User::factory()->create();

    $this->artisan('dashboard:sync')->assertFailed();

    expect(DB::table('dashboard_sync_cursors')->where('type', 'signup')->value('synced_until'))->toBeNull()
        ->and(DB::table('dashboard_sync_cursors')->where('type', 'signup')->value('last_error'))->toContain('401');
});

test('the snapshot sends mentee and active Pro totals', function () {
    Http::fake(['dashboard.test/*' => Http::response(['ok' => true])]);
    User::factory()->count(2)->create();

    $this->artisan('dashboard:sync --snapshot')->assertSuccessful();

    $snapshot = collect(sentDashboardEvents())->firstWhere('type', 'snapshot');
    expect($snapshot['users'])->toBe(2)->and($snapshot['proActive'])->toBe(0);
});

test('without a url and key nothing is sent', function () {
    config(['skular_dashboard.url' => '', 'skular_dashboard.key' => '']);
    Http::fake();
    User::factory()->create();

    $this->artisan('dashboard:sync')->assertSuccessful();

    Http::assertNothingSent();
});
