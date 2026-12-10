<?php

use App\Contracts\CeoDashboardServiceInterface;
use App\Contracts\DashboardInsightsServiceInterface;
use App\Contracts\IssueDrillServiceInterface;
use App\Enums\AdminRole;
use App\Filament\Resources\Users\Pages\TrackUser;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Widgets\IssueBoard;
use App\Filament\Widgets\MenteeBehavior;
use App\Filament\Widgets\UserTrend;
use App\Models\Order;
use App\Models\PageView;
use App\Models\ScholarshipApplication;
use App\Models\StepFeedback;
use App\Models\SupportTicket;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Admin drill-downs (revisi 2026-12-10, Farhan): unique active users, per-day pop-ups, active hours over all time,
 * the two-sentence summary, the Jejak mentee page and the "Keluhan & kebutuhan" drill-down.
 */
function drillAdmin(AdminRole $role = AdminRole::SuperAdmin): User
{
    $admin_role = Role::findOrCreate($role->value, 'web');
    Permission::findOrCreate('ViewAny:User', 'web');
    Permission::findOrCreate('Update:User', 'web');
    Permission::findOrCreate('View:User', 'web');
    $admin_role->syncPermissions(['ViewAny:User', 'Update:User', 'View:User']);

    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole($admin_role);

    return $user;
}

/**
 * Store one page view, minutes ago.
 */
function drillView(?int $user, string $visit, string $path, int $minutes): void
{
    PageView::query()->create([
        'token' => (string) str()->uuid(), 'user_id' => $user, 'visit_key' => $visit, 'path' => $path, 'source' => 'tiktok',
        'device' => 'mobile', 'duration_seconds' => 40, 'viewed_at' => now()->subMinutes($minutes),
    ]);
}

beforeEach(function () {
    $this->travelTo(now()->setTimezone('Asia/Jakarta')->setTime(14, 30)->utc());
});

test('a day pop-up lists who signed up, who was active (not new that day) and who paid, per hour', function () {
    $old = User::factory()->create(['name' => 'Mentee Lama', 'created_at' => now()->subDays(10)]);
    $new = User::factory()->create(['name' => 'Mentee Baru']);
    drillView($old->id, 'a', '/dashboard', 30);
    drillView($new->id, 'b', '/dashboard', 20);
    Order::factory()->for($old)->paid()->create();
    $today = now('Asia/Jakarta')->toDateString();
    $dashboard = app(CeoDashboardServiceInterface::class);

    $active = $dashboard->metricDay('active', $today, true);
    $signups = $dashboard->metricDay('signups', $today, true);
    $purchases = $dashboard->metricDay('purchases', $today, true);

    expect(collect($active['users'])->pluck('name')->all())->toBe(['Mentee Lama'])
        ->and($active['hours'][14])->toBe(1)
        ->and(collect($signups['users'])->pluck('name')->all())->toBe(['Mentee Baru'])
        ->and($purchases['total'])->toBe(1)
        ->and($dashboard->activeUnique($today, $today))->toBe(1);

    $component = Livewire::actingAs(drillAdmin())->test(UserTrend::class);
    $day = $component->instance()->metricDay('active', $today);
    expect($day['users'][0]['url'])->toBe(UserResource::getUrl('track', ['record' => $old->id]));
});

test('active hours default to all time and follow a picked range', function () {
    $mentee = User::factory()->create();
    drillView($mentee->id, 'a', '/', 30);
    PageView::query()->create([
        'token' => (string) str()->uuid(), 'user_id' => $mentee->id, 'visit_key' => 'old', 'path' => '/', 'source' => 'google',
        'device' => 'desktop', 'duration_seconds' => null, 'viewed_at' => now()->subDays(200),
    ]);
    $dashboard = app(CeoDashboardServiceInterface::class);
    $today = now('Asia/Jakarta')->toDateString();

    expect($dashboard->activeHours(null, null)['visits'])->toBe(2)
        ->and($dashboard->activeHours(null, null)['from'])->toBeNull()
        ->and($dashboard->activeHours($today, $today)['visits'])->toBe(1);

    Livewire::actingAs(drillAdmin())->test(MenteeBehavior::class)
        ->assertSee('semua waktu')
        ->set('hours_from', $today)
        ->assertDontSee('semua waktu')
        ->call('allTimeHours')
        ->assertSee('semua waktu');
});

test('the summary is two sentences: what happened, then the conclusion with a flag on the bottleneck', function () {
    $kpis = [
        ['key' => 'signups', 'value' => 50, 'previous' => 10, 'change' => 400],
        ['key' => 'active', 'value' => 80, 'previous' => 70, 'change' => 14],
        ['key' => 'buyers', 'value' => 0, 'previous' => 0, 'change' => null],
    ];
    $path = ['bottleneck' => 'pick', 'steps' => [
        ['key' => 'signup', 'label' => 'Daftar', 'count' => 50, 'of_previous' => null],
        ['key' => 'profiling', 'label' => 'Profiling selesai', 'count' => 40, 'of_previous' => 80],
        ['key' => 'pick', 'label' => 'Pilih beasiswa', 'count' => 4, 'of_previous' => 10],
    ]];

    $summary = app(DashboardInsightsServiceInterface::class)->summary($kpis, $path);
    $first = collect($summary[0])->pluck('text')->implode('');
    $second = collect($summary[1])->pluck('text')->implode('');

    expect($summary)->toHaveCount(2)
        ->and($first)->toStartWith('Minggu ini ada 50 pendaftar baru')
        ->and($first)->toContain('5x lipat minggu lalu')
        ->and($second)->toContain('Kesimpulannya')
        ->and($second)->toContain('"Profiling selesai" ke "Pilih beasiswa"')
        ->and(collect($summary[1])->where('flag', true))->not->toBeEmpty();
});

test('the Super Admin opens the Jejak page of a mentee; other admins cannot', function () {
    $mentee = User::factory()->profiled()->create(['name' => 'Mentee Dilacak']);
    drillView($mentee->id, 'a', '/scholarships', 10);
    ScholarshipApplication::factory()->for($mentee)->create();

    $this->actingAs(drillAdmin())->get(UserResource::getUrl('track', ['record' => $mentee]))
        ->assertOk()
        ->assertSee('Jejak mentee: Mentee Dilacak')
        ->assertSee('Beasiswa dipilih (1)');

    $this->actingAs(drillAdmin(AdminRole::AdminProduct))->get(UserResource::getUrl('track', ['record' => $mentee]))
        ->assertForbidden();
});

test('a popular scholarship drills into its funnel with the biggest drop as the bottleneck', function () {
    $applications = ScholarshipApplication::factory()->count(4)->create();
    $scholarship_id = $applications->first()->scholarship_id;
    ScholarshipApplication::query()->whereKey($applications->pluck('id'))->update(['scholarship_id' => $scholarship_id]);
    ScholarshipApplication::query()->whereKey($applications->take(3)->pluck('id'))->update(['requirements_read_at' => now()]);
    StepFeedback::query()->create(['user_id' => $applications->first()->user_id, 'scholarship_application_id' => $applications->first()->id, 'step_key' => 'berkas', 'verdict' => 'confused']);

    $drill = app(IssueDrillServiceInterface::class)->drill('pick-'.$scholarship_id);

    expect($drill['summary'])->toBe('Bottleneck: dari "Cek syarat" ke "Siapkan berkas" hanya 0% yang lanjut (3 mentee berhenti).')
        ->and(collect($drill['funnel'])->pluck('count')->take(2)->all())->toBe([4, 3])
        ->and(collect($drill['groups'])->firstWhere('key', 'Siapkan berkas')['count'])->toBe(3)
        ->and($drill['rows'])->toHaveCount(4)
        ->and(app(IssueDrillServiceInterface::class)->drill('nothing-here'))->toBeNull();
});

test('a ticket drill shows its repeats, the checks and where the reporter was just before', function () {
    $mentee = User::factory()->create();
    drillView($mentee->id, 'a', '/scholarships', 10);
    drillView($mentee->id, 'a', '/dashboard', 5);
    $ticket = SupportTicket::factory()->for($mentee)->create([
        'subject' => 'Unggah berkas muter terus', 'description' => 'Hubungi aku di budi@example.com ya',
        'page_url' => 'https://skularship.com/dashboard', 'verification' => 'terbukti', 'evidence' => ['step' => 'berkas', 'errors' => ['TypeError: x is null']],
    ]);
    SupportTicket::factory()->create(['duplicate_of_id' => $ticket->id, 'page_url' => 'https://skularship.com/dashboard']);

    $drill = app(IssueDrillServiceInterface::class)->drill('ticket-'.$ticket->id);

    expect($drill['rows'])->toHaveCount(2)
        ->and($drill['rows'][0]['text'])->not->toContain('budi@example.com')
        ->and(collect($drill['trail'])->pluck('label')->all())->toBe(['Beasiswa', 'Daftar (jalan persiapan)'])
        ->and(collect($drill['facts'])->pluck('label'))->toContain('Error di browser', 'Langkah');

    $board = Livewire::actingAs(drillAdmin())->test(IssueBoard::class);
    expect($board->instance()->drill('ticket-'.$ticket->id)['rows'][0]['url'])->toBe(UserResource::getUrl('track', ['record' => $mentee->id]));
});

test('only the Super Admin may load a drill-down', function () {
    $this->actingAs(drillAdmin(AdminRole::AdminProduct));

    expect(TrackUser::canTrack())->toBeFalse();
    (new IssueBoard)->drill('checkout-unpaid');
})->throws(HttpException::class);
