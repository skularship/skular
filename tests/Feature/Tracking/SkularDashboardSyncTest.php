<?php

use App\Contracts\SkularDashboardReportsInterface;
use App\Enums\AdminRole;
use App\Models\JourneyExperience;
use App\Models\MatchFeedback;
use App\Models\Order;
use App\Models\PageView;
use App\Models\ScholarshipApplication;
use App\Models\SupportTicket;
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
        ->and($events['signup'][0]['id'])->toMatch('/^signup_[0-9a-f]{24}$/')->not->toBe('signup_'.$mentee->id);

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer skw_test') && $request->url() === 'https://dashboard.test/api/ingest');

    // A second run only re-reads the short overlap; nothing new happened, so no counted event is sent again
    // (the upsert reports behavior_day and issues are rebuilt every run by design).
    $counted = fn (): int => collect(sentDashboardEvents())->whereIn('type', ['visit', 'signup', 'activated', 'purchase'])->count();
    $count = $counted();
    $this->travel(30)->minutes();
    $this->artisan('dashboard:sync')->assertSuccessful();
    expect($counted())->toBe($count);
});

test('a refused batch keeps the cursor so the next run sends it again', function () {
    Http::fake(['dashboard.test/*' => Http::response(['error' => 'Kunci integrasi salah.'], 401)]);
    User::factory()->create(['created_at' => now()->subHour()]);

    $this->artisan('dashboard:sync')->assertFailed();

    expect(DB::table('dashboard_sync_cursors')->where('type', 'signup')->value('synced_until'))->toBeNull()
        ->and(DB::table('dashboard_sync_cursors')->where('type', 'signup')->value('last_error'))->toContain('401');
});

test('the snapshot sends totals, buyers, weekly active mentees and retention cohorts', function () {
    Http::fake(['dashboard.test/*' => Http::response(['ok' => true])]);
    [$buyer, $quiet] = User::factory()->count(2)->create(['created_at' => now()->subDays(3)]);
    Order::factory()->for($buyer)->paid()->count(2)->create();
    PageView::query()->create([
        'token' => (string) str()->uuid(), 'user_id' => $buyer->id, 'visit_key' => 'v1', 'path' => '/dashboard',
        'source' => 'direct', 'device' => 'desktop', 'viewed_at' => now()->subDay(),
    ]);

    $this->artisan('dashboard:sync --snapshot')->assertSuccessful();

    $events = collect(sentDashboardEvents());
    $snapshot = $events->firstWhere('type', 'snapshot');
    $retention = $events->firstWhere('type', 'retention');
    expect($snapshot['users'])->toBe(2)->and($snapshot['proActive'])->toBe(0)
        ->and($snapshot['buyers'])->toBe(1)
        ->and($snapshot['wau'])->toBe(1)
        ->and(collect($retention['cohorts'])->sum('size'))->toBe(2)
        ->and($retention['cohorts'][0]['week'])->toMatch('/^\d{4}-\d{2}-\d{2}$/');
});

test('behaviour reports count mentees per day with pages, flows, paths and active hours, never admins', function () {
    Http::fake(['dashboard.test/*' => Http::response(['ok' => true])]);
    $this->travelTo(now()->setTimezone('Asia/Jakarta')->setTime(12, 0)->utc());
    $mentee = User::factory()->create();
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate(AdminRole::SuperAdmin->value, 'web'));

    $view = fn (?int $user, string $visit, string $path, int $minutes, ?int $seconds = null) => PageView::query()->create([
        'token' => (string) str()->uuid(), 'user_id' => $user, 'visit_key' => $visit, 'path' => $path, 'source' => 'instagram',
        'device' => 'mobile', 'duration_seconds' => $seconds, 'viewed_at' => now()->subMinutes($minutes),
    ]);
    $view($mentee->id, 'a', '/', 30);
    $view($mentee->id, 'a', '/scholarships', 29, 40);
    $view($mentee->id, 'a', '/scholarships/12', 28, 90);
    $view(null, 'b', '/', 20, 5);
    $view($admin->id, 'c', '/admin', 10);

    $this->artisan('dashboard:sync')->assertSuccessful();

    $today = collect(sentDashboardEvents())->where('type', 'behavior_day')->firstWhere('date', now()->setTimezone('Asia/Jakarta')->toDateString());
    $pages = collect($today['pages'])->keyBy('page');
    expect($today['dau'])->toBe(1)
        ->and($today['visits'])->toBe(2)
        ->and($today['pageviews'])->toBe(4)
        ->and($pages->keys()->all())->not->toContain('/admin')
        ->and($pages['/scholarships/{id}']['label'])->toBe('Detail beasiswa')
        ->and($pages['/scholarships/{id}']['exits'])->toBe(1)
        ->and($pages['/']['entries'])->toBe(2)
        ->and($today['flows'])->toContain(['from' => '/', 'to' => '/scholarships', 'count' => 1])
        ->and($today['paths'])->toContain(['steps' => ['/', '/scholarships', '/scholarships/{id}'], 'count' => 1])
        ->and($today['sources'][0])->toBe(['source' => 'instagram', 'visits' => 2])
        ->and($today['hours'])->toHaveCount(24)
        ->and($today['hours'][11])->toBe(2);
});

test('the issue list redacts contact details and turns feedback into complaints and needs', function () {
    Http::fake(['dashboard.test/*' => Http::response(['ok' => true])]);
    $mentee = User::factory()->create(['name' => 'Rahasia Nama']);
    SupportTicket::factory()->for($mentee)->create([
        'subject' => 'Tombol simpan error',
        'description' => 'Hubungi saya di rahasia@contoh.id atau 0812-3456-7890, lihat https://contoh.id/x',
        'page_url' => 'https://skularship.com/kenali-diri',
    ]);
    MatchFeedback::query()->create(['user_id' => $mentee->id, 'context' => 'rekomendasi', 'rating' => 1]);
    Order::factory()->for($mentee)->create();

    $this->artisan('dashboard:sync')->assertSuccessful();

    $items = collect(collect(sentDashboardEvents())->firstWhere('type', 'issues')['items'])->keyBy('id');
    $ticket = $items->first(fn (array $item): bool => str_starts_with($item['id'], 'ticket-'));
    expect($ticket['kind'])->toBe('keluhan')
        ->and($ticket['severity'])->toBe('tinggi')
        ->and($ticket['page'])->toBe('/kenali-diri')
        ->and($ticket['detail'])->toContain('[email]')->toContain('[nomor]')->toContain('[tautan]')
        ->and($items['match-low-rekomendasi']['count'])->toBe(1)
        ->and($items['checkout-unpaid']['kind'])->toBe('kebutuhan');

    $payload = json_encode($items->all());
    expect($payload)->not->toContain('rahasia@contoh.id')->not->toContain('3456')->not->toContain('Rahasia Nama');
});

test('without a url and key nothing is sent', function () {
    config(['skular_dashboard.url' => '', 'skular_dashboard.key' => '']);
    Http::fake();
    User::factory()->create();

    $this->artisan('dashboard:sync')->assertSuccessful();

    Http::assertNothingSent();
});

test('retention counts work in the app as a return, not only page views', function () {
    $this->travelTo(now()->setTimezone('Asia/Jakarta')->startOfWeek()->addDays(2)->setTime(12, 0)->utc());
    $mentee = User::factory()->create(['created_at' => now()->subDays(9)]);
    // No page views at all (tracking had not started yet), but the mentee wrote a story last week and this week.
    JourneyExperience::factory()->for($mentee)->create(['created_at' => now()->subDays(9), 'updated_at' => now()->subDay()]);

    $cohort = collect(app(SkularDashboardReportsInterface::class)->retention(4)['cohorts'])->firstWhere('size', 1);

    expect($cohort['weeks'][0])->toBe(100)->and($cohort['weeks'][1])->toBe(100);
});
