<?php

use App\Contracts\CeoDashboardServiceInterface;
use App\Enums\AdminRole;
use App\Filament\Pages\Operational;
use App\Filament\Widgets\IssueBoard;
use App\Filament\Widgets\MenteeBehavior;
use App\Filament\Widgets\MoneyClosing;
use App\Filament\Widgets\UserTrend;
use App\Models\LiveMentorMessage;
use App\Models\Order;
use App\Models\PageView;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\SupportTicket;
use App\Models\User;
use App\Support\IssuePlaybook;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Create the CEO: a super admin who may list mentees.
 */
function ceoAdmin(): User
{
    $role = Role::findOrCreate(AdminRole::SuperAdmin->value, 'web');
    Permission::findOrCreate('ViewAny:User', 'web');
    $role->syncPermissions(['ViewAny:User']);

    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole($role);

    return $user;
}

/**
 * Store one page view, minutes ago.
 */
function ceoView(?int $user, string $visit, string $path, int $minutes, ?int $seconds = null): void
{
    PageView::query()->create([
        'token' => (string) str()->uuid(), 'user_id' => $user, 'visit_key' => $visit, 'path' => $path, 'source' => 'instagram',
        'device' => 'mobile', 'duration_seconds' => $seconds, 'viewed_at' => now()->subMinutes($minutes),
    ]);
}

beforeEach(function () {
    $this->travelTo(now()->setTimezone('Asia/Jakarta')->setTime(14, 30)->utc());
});

test('the daily chart counts sign-ups, daily active mentees, purchases and visits per WIB day without admins', function () {
    $ceo = ceoAdmin();
    $mentee = User::factory()->create();
    Order::factory()->for($mentee)->paid()->create();
    ceoView($mentee->id, 'a', '/', 30);
    ceoView($mentee->id, 'a', '/scholarships', 29);
    ceoView(null, 'b', '/', 20);
    ceoView($ceo->id, 'c', '/admin', 10);

    $rows = app(CeoDashboardServiceInterface::class)->daily(true);
    $today = collect($rows)->firstWhere('date', now('Asia/Jakarta')->toDateString());

    expect($rows)->toHaveCount(30)
        // Pengguna aktif (unik) leaves out whoever signed up that same day (revisi 2026-12-10, Farhan).
        ->and($today)->toBe(['date' => now('Asia/Jakarta')->toDateString(), 'signups' => 1, 'dau' => 0, 'purchases' => 1, 'visits' => 2])
        ->and(app(CeoDashboardServiceInterface::class)->daily(false)[29]['purchases'])->toBeNull();
});

test('the chart widget renders the four lines and drills into one day without re-rendering', function () {
    $mentee = User::factory()->create();
    ceoView($mentee->id, 'a', '/', 30, 20);
    ceoView($mentee->id, 'a', '/scholarships', 29, 90);

    $component = Livewire::actingAs(ceoAdmin())->test(UserTrend::class)
        ->assertSeeHtml('data-test="user-trend"')
        ->assertSee('Grafik pengguna')
        ->call('setDays', 999)
        ->assertSet('days', 30);

    $detail = $component->instance()->dayDetail(now('Asia/Jakarta')->toDateString());

    expect($detail['hours'][14])->toBe(1)
        ->and(collect($detail['pages'])->firstWhere('page', '/scholarships')['exit_pct'])->toBe(100)
        ->and($detail['sources'][0])->toBe(['source' => 'instagram', 'visits' => 1]);
});

test('behaviour gives active hours, page flows with exits and the numbers for the CEO only', function () {
    $mentee = User::factory()->create();
    ceoView($mentee->id, 'a', '/', 30, 10);
    ceoView($mentee->id, 'a', '/scholarships', 29, 120);
    ceoView(null, 'b', '/', 20, 5);

    $data = app(CeoDashboardServiceInterface::class)->behavior(7);

    expect($data['visits'])->toBe(2)
        ->and($data['pages_per_visit'])->toBe(1.5)
        ->and($data['mobile_pct'])->toBe(100)
        ->and($data['hours'][14])->toBe(2)
        ->and(array_sum($data['weekdays'][(int) now('Asia/Jakarta')->format('N') - 1]))->toBe(2)
        ->and($data['flows'])->toContain(['from' => '/', 'to' => '/scholarships', 'count' => 1])
        ->and($data['exits'])->toContain(['page' => '/scholarships', 'count' => 1]);

    Livewire::actingAs(ceoAdmin())->test(MenteeBehavior::class)
        ->assertSee('Jam aktif')
        ->assertSee('Paling bikin betah')
        ->assertSee('Retensi mingguan');

    $staff = User::factory()->create();
    $staff->assignRole(Role::findOrCreate(AdminRole::AdminProduct->value, 'web'));
    $this->actingAs($staff);
    expect(MenteeBehavior::canView())->toBeFalse()
        ->and(IssueBoard::canView())->toBeFalse();
});

test('the complaint board keeps technical failures off and lists them on the Teknis page', function () {
    $mentee = User::factory()->create();
    SupportTicket::factory()->for($mentee)->create(['subject' => 'Tombol simpan error']);
    LiveMentorMessage::query()->create(['user_id' => $mentee->id, 'session_uuid' => (string) str()->uuid(), 'context_type' => 'umum', 'question_chars' => 20, 'cost' => 1, 'status' => 'failed']);

    $issues = app(CeoDashboardServiceInterface::class)->issues();

    expect(collect($issues['keluhan'])->pluck('title'))->toContain('Tombol simpan error')
        ->and(collect($issues['keluhan'])->pluck('source'))->not->toContain('Sistem')
        ->and(collect(app(CeoDashboardServiceInterface::class)->technicalIssues())->pluck('id'))->toContain('mentor-failed');

    Livewire::actingAs(ceoAdmin())->test(IssueBoard::class)
        ->assertSee('Tombol simpan error')
        ->assertSeeHtml('data-test="issue-fix"')
        ->assertSeeHtml('data-test="ai-autofix-note"');
});

test('every complaint and need carries a concrete suggested fix', function () {
    $bug = IssuePlaybook::for(['id' => 'ticket-1', 'source' => 'Laporan mentee', 'category' => 'Bug / tampilan tidak sesuai']);
    $other = IssuePlaybook::for(['id' => 'ticket-2', 'source' => 'Laporan mentee', 'category' => 'Lainnya']);
    $pick = IssuePlaybook::for(['id' => 'pick-9', 'source' => 'Pilihan beasiswa', 'category' => 'Beasiswa']);
    $unpaid = IssuePlaybook::for(['id' => 'checkout-unpaid', 'source' => 'Checkout belum bayar', 'category' => 'Pembayaran']);

    expect($bug['action'])->toContain('ulangi di HP')
        ->and($other['action'])->not->toContain('status AI')
        ->and($pick['action'])->toContain('scholarships:apply-curated')
        ->and($unpaid['action'])->toContain('Midtrans');
});

test('the CEO dashboard is the only dashboard: insight, charts and no link out', function () {
    $ceo = ceoAdmin();

    $this->actingAs($ceo)->get('/admin')
        ->assertOk()
        ->assertSee('data-test="weekly-insight"', false)
        ->assertSee('data-test="user-trend"', false)
        ->assertDontSee('Insight lengkap')
        ->assertDontSee('dashboard.skularship.com')
        ->assertDontSee('Ubah apa yang mentee lihat');

    $this->actingAs($ceo)->get(Operational::getUrl())
        ->assertOk()
        ->assertSee('Ubah apa yang mentee lihat');
});

test('the CEO sees revenue and the Pro closing price against the Rp25-75 rb target', function () {
    config(['pricing.enabled' => true]);
    $ceo = ceoAdmin();
    Permission::findOrCreate('ViewAny:Order', 'web');
    $ceo->givePermissionTo('ViewAny:Order');

    Order::factory()->paid()->create(['amount' => 50000]);
    Order::factory()->paid()->create(['amount' => 150000]);
    Order::factory()->create(['amount' => 30000]);

    Livewire::actingAs($ceo)->test(MoneyClosing::class)
        ->assertSee('Rp200.000')
        ->assertSee('Rp100.000')
        ->assertSee('50%')
        ->assertSee('1 dari 2 penjualan Pro');
});

test('scholarship interest counts detail visits and ticks per scholarship, without admins', function () {
    $scholarship = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Contoh']);
    $mentee = User::factory()->create();
    $admin = ceoAdmin();

    $view = fn (?int $user, string $visit, string $path) => PageView::query()->create([
        'token' => (string) str()->uuid(), 'user_id' => $user, 'visit_key' => $visit, 'path' => $path,
        'source' => 'direct', 'device' => 'mobile', 'viewed_at' => now()->subHour(),
    ]);
    $view($mentee->id, 'a', '/scholarships/'.$scholarship->id);
    $view($mentee->id, 'a', '/scholarships/'.$scholarship->id);
    $view(null, 'b', '/scholarships/'.$scholarship->id);
    $view(null, 'b', '/scholarships/'.$scholarship->id.'/twibbon');
    $view($admin->id, 'c', '/scholarships/'.$scholarship->id);
    ScholarshipApplication::factory()->for($mentee)->for($scholarship)->create();
    ScholarshipApplication::factory()->for($admin)->for($scholarship)->create();

    $row = collect(app(CeoDashboardServiceInterface::class)->scholarshipInterest(30))->firstWhere('id', $scholarship->id);

    expect($row)->toMatchArray(['views' => 3, 'visitors' => 2, 'checked' => 1, 'checked_new' => 1, 'conversion_pct' => 50]);
});

test('scholarship interest lists a viewed scholarship nobody has ticked yet', function () {
    $scholarship = Scholarship::factory()->create();
    PageView::query()->create([
        'token' => (string) str()->uuid(), 'user_id' => null, 'visit_key' => 'a', 'path' => '/scholarships/'.$scholarship->id,
        'source' => 'direct', 'device' => 'mobile', 'viewed_at' => now()->subHour(),
    ]);

    $row = collect(app(CeoDashboardServiceInterface::class)->scholarshipInterest(30))->firstWhere('id', $scholarship->id);

    expect($row)->toMatchArray(['views' => 1, 'visitors' => 1, 'checked' => 0, 'checked_new' => 0, 'conversion_pct' => 0]);
});
