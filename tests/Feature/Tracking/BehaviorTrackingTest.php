<?php

use App\Contracts\BehaviorAnalyticsServiceInterface;
use App\Enums\AdminRole;
use App\Filament\Pages\BehaviorAnalytics;
use App\Models\Order;
use App\Models\PageView;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

/*
 * Behaviour tracking (revisi 2026-12-05): first-party page views with source, previous page and visible time;
 * first-touch source on new accounts; the Super Admin "Perilaku Pengguna" page.
 */

$browser = ['User-Agent' => 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/140.0 Mobile Safari/537.36'];

test('a page view is recorded with its source, previous page and token on the page', function () use ($browser) {
    $mentee = User::factory()->create();

    $this->actingAs($mentee)
        ->withHeaders($browser + ['Referer' => 'https://l.instagram.com/'])
        ->get('/dashboard?utm_campaign=launch')
        ->assertOk()
        ->assertSee('data-skular-view=', false);

    $this->withHeaders($browser + ['Referer' => url('/dashboard')])->get('/scholarships')->assertOk();

    $views = PageView::query()->orderBy('id')->get();

    expect($views)->toHaveCount(2)
        ->and($views[0]->source)->toBe('instagram')
        ->and($views[0]->utm_campaign)->toBe('launch')
        ->and($views[0]->device)->toBe('mobile')
        ->and($views[0]->user_id)->toBe($mentee->id)
        ->and($views[0]->previous_path)->toBeNull()
        ->and($views[1]->previous_path)->toBe('/dashboard')
        ->and($views[1]->source)->toBe('instagram')
        ->and($views[1]->visit_key)->toBe($views[0]->visit_key)
        ->and($mentee->fresh()->acquisition_source)->toBe('instagram');
});

test('utm_source wins over the referrer and admin pages, bots and posts are not recorded', function () use ($browser) {
    $this->withHeaders($browser + ['Referer' => 'https://www.google.com/'])->get('/?utm_source=TikTok')->assertOk();
    $this->withHeaders(['User-Agent' => 'Googlebot/2.1'])->get('/')->assertOk();
    $this->withHeaders($browser)->get('/admin/login');

    expect(PageView::query()->count())->toBe(1)
        ->and(PageView::query()->value('source'))->toBe('tiktok');
});

test('the visible time is stored only for the same visit, keeps the largest value and is capped', function () use ($browser) {
    $mentee = User::factory()->create();
    $this->actingAs($mentee)->withHeaders($browser)->get('/dashboard')->assertOk();
    $view = PageView::query()->sole();

    $this->post(route('behavior.duration'), ['token' => $view->token, 'seconds' => 42])->assertNoContent();
    $this->post(route('behavior.duration'), ['token' => $view->token, 'seconds' => 10])->assertNoContent();
    expect($view->fresh()->duration_seconds)->toBe(42);

    $this->post(route('behavior.duration'), ['token' => $view->token, 'seconds' => 86000])->assertNoContent();
    expect($view->fresh()->duration_seconds)->toBe(1800);

    // Another browser (another visit) cannot change it.
    $this->flushSession();
    $this->actingAs($mentee)->post(route('behavior.duration'), ['token' => $view->token, 'seconds' => 5]);
    expect($view->fresh()->duration_seconds)->toBe(1800);
});

test('analytics: funnel, sources, purchase page, unpaid checkouts and paid orders', function () {
    $paying = User::factory()->create(['acquisition_source' => 'instagram', 'profile_completed_at' => now()]);
    $leaving = User::factory()->create(['acquisition_source' => 'google', 'phone' => '0812']);

    foreach ([[$paying, 'premium', 120], [$leaving, 'premium', 30], [$leaving, 'dashboard', 15]] as [$user, $route, $seconds]) {
        PageView::query()->create([
            'token' => (string) str()->uuid(), 'user_id' => $user->id, 'visit_key' => 'v'.$user->id, 'path' => '/'.$route,
            'route_name' => $route, 'source' => (string) $user->acquisition_source, 'device' => 'mobile',
            'duration_seconds' => $seconds, 'viewed_at' => now(),
        ]);
    }

    Order::factory()->for($paying)->create(['created_at' => now()->subHour()]);
    Order::factory()->for($paying)->paid()->create();
    Order::factory()->for($leaving)->create(['amount' => 99000]);

    $analytics = app(BehaviorAnalyticsServiceInterface::class);
    $funnel = collect($analytics->funnel(30))->keyBy('label');
    $purchase = $analytics->purchase(30);
    $unpaid = $analytics->unpaidCheckouts(30);
    $paid = $analytics->paidOrders(30);
    $sources = collect($analytics->sources(30))->keyBy('source');

    expect($funnel['Daftar akun']['count'])->toBe(2)
        ->and($funnel['Profiling selesai']['count'])->toBe(1)
        ->and($funnel['Buka Toko']['count'])->toBe(2)
        ->and($funnel['Klik bayar']['count'])->toBe(2)
        ->and($funnel['Bayar']['count'])->toBe(1)
        ->and($funnel['Bayar']['of_first'])->toBe(50)
        ->and($purchase['visits'])->toBe(2)
        ->and($purchase['average_seconds'])->toBe(75)
        ->and($unpaid)->toHaveCount(1)
        ->and($unpaid[0]['user_id'])->toBe($leaving->id)
        ->and($unpaid[0]['amount'])->toBe(99000)
        ->and($paid)->toHaveCount(1)
        ->and($paid[0]['user_id'])->toBe($paying->id)
        ->and($sources['instagram']['paid'])->toBe(1)
        ->and($sources['google']['signups'])->toBe(1);
});

test('retention counts mentees active again in a later week', function () {
    $mentee = User::factory()->create(['created_at' => now()->subDays(10)]);
    User::factory()->create(['created_at' => now()->subDays(10)]);
    PageView::query()->create([
        'token' => (string) str()->uuid(), 'user_id' => $mentee->id, 'visit_key' => 'a', 'path' => '/dashboard',
        'source' => 'direct', 'device' => 'desktop', 'viewed_at' => now(),
    ]);

    $rows = app(BehaviorAnalyticsServiceInterface::class)->retention();
    $cohort = collect($rows)->firstWhere('size', 2);

    expect($cohort)->not->toBeNull()
        ->and($cohort['weeks'][0])->toBe(50);
});

test('only the Super Admin opens the behaviour page', function () {
    $mentee = User::factory()->create();
    $this->actingAs($mentee)->get(BehaviorAnalytics::getUrl())->assertForbidden();

    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate(AdminRole::SuperAdmin->value, 'web'));

    Livewire::actingAs($admin)
        ->test(BehaviorAnalytics::class)
        ->assertSee('Funnel: dari kunjungan sampai kembali lagi')
        ->assertSee('Sudah klik bayar, belum bayar')
        ->assertSee('Retensi mingguan')
        ->set('days', 7)
        ->assertSeeHtml('data-test="behavior-funnel"');
});

test('old page views are pruned', function () {
    PageView::query()->create([
        'token' => (string) str()->uuid(), 'visit_key' => 'old', 'path' => '/', 'source' => 'direct', 'device' => 'desktop',
        'viewed_at' => now()->subDays(400),
    ]);
    PageView::query()->create([
        'token' => (string) str()->uuid(), 'visit_key' => 'new', 'path' => '/', 'source' => 'direct', 'device' => 'desktop',
        'viewed_at' => now(),
    ]);

    $this->artisan('behavior:prune')->assertSuccessful();

    expect(PageView::query()->pluck('visit_key')->all())->toBe(['new']);
});
