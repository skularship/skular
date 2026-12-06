<?php

use App\Contracts\PricingServiceInterface;
use App\Contracts\SiteSettingServiceInterface;
use App\Enums\AdminRole;
use App\Exceptions\SiteSettingException;
use App\Filament\Pages\Operational;
use App\Filament\Pages\SiteSettings;
use App\Filament\Resources\Modules\ModuleResource;
use App\Filament\Resources\SiteSettingChanges\SiteSettingChangeResource;
use App\Filament\Widgets\ActionInbox;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\SiteSettingChange;
use App\Models\User;
use App\Services\SiteSettingService;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    config(['site_settings.money_approvals' => 2]);

    // Data migrations (price changes decided by Farhan) log their own applied rows; start each test from a clean log.
    SiteSettingChange::query()->delete();
});

function settingsAdmin(AdminRole $role): User
{
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole($role->value);

    return $user;
}

function siteSettings(): SiteSettingServiceInterface
{
    return app(SiteSettingServiceInterface::class);
}

test('admin product changes a normal setting and it applies at once, also after the next boot', function () {
    $editor = settingsAdmin(AdminRole::AdminProduct);

    $result = siteSettings()->save($editor, ['loading.matching_ms' => '8000', 'coins.missions.main.title' => 'Main satu game dulu']);

    expect($result)->toBe(['applied' => 2, 'proposed' => 0])
        ->and(config('loading.matching_ms'))->toBe(8000)
        ->and(config('coins.missions.main.title'))->toBe('Main satu game dulu')
        ->and(SiteSettingChange::query()->where('status', SiteSettingChange::STATUS_APPLIED)->count())->toBe(2);

    // A new request starts from the config files and reads the stored overrides again.
    config(['loading.matching_ms' => 6000]);
    (new SiteSettingService)->applyOverrides();

    expect(config('loading.matching_ms'))->toBe(8000);
});

test('putting the code value back removes the override but keeps the history', function () {
    $editor = settingsAdmin(AdminRole::AdminProduct);

    siteSettings()->save($editor, ['game.hearts' => 5]);
    siteSettings()->save($editor, ['game.hearts' => 3]);

    expect(SiteSetting::query()->where('key', 'game.hearts')->exists())->toBeFalse()
        ->and(config('game.hearts'))->toBe(3)
        ->and(SiteSettingChange::query()->where('key', 'game.hearts')->count())->toBe(2);
});

test('values are checked on the server', function (string $key, mixed $value, string $message) {
    $editor = settingsAdmin(AdminRole::AdminProduct);

    expect(fn () => siteSettings()->save($editor, [$key => $value]))->toThrow(SiteSettingException::class, $message);
})->with([
    'too long animation' => ['loading.matching_ms', 99999, 'paling besar'],
    'not a number' => ['game.hearts', 'tiga', 'angka bulat'],
    'empty text' => ['coins.missions.main.title', '   ', 'tidak boleh kosong'],
    'unknown key' => ['app.key', 'x', 'tidak dikenali'],
    'min above max' => ['journey.jagoan_min', 7, 'Minimal jagoan'],
]);

test('a money change waits for two different approvers and the proposer can never approve it', function () {
    $proposer = settingsAdmin(AdminRole::AdminProduct);
    $super = settingsAdmin(AdminRole::SuperAdmin);
    $co_admin = settingsAdmin(AdminRole::CoAdmin);

    expect(fn () => siteSettings()->save($proposer, ['coins.shop.coaching.cost' => 1500]))
        ->toThrow(SiteSettingException::class, 'alasan');

    $result = siteSettings()->save($proposer, ['coins.shop.coaching.cost' => 1500], 'Fee coach naik jadi Rp150.000 per sesi.');
    $change = SiteSettingChange::query()->sole();

    expect($result)->toBe(['applied' => 0, 'proposed' => 1])
        ->and($change->status)->toBe(SiteSettingChange::STATUS_PENDING)
        ->and(config('coins.shop.coaching.cost'))->toBe(1200)
        ->and(siteSettings()->canApprove($proposer, $change))->toBeFalse();

    expect(fn () => siteSettings()->approve($proposer, $change))->toThrow(SiteSettingException::class, 'sendiri');

    // A second proposal for the same key waits until the first is decided.
    expect(fn () => siteSettings()->save($proposer, ['coins.shop.coaching.cost' => 1300], 'Coba harga lain dulu ya.'))
        ->toThrow(SiteSettingException::class, 'menunggu');

    $after_first = siteSettings()->approve($super, $change);

    expect($after_first->status)->toBe(SiteSettingChange::STATUS_PENDING)
        ->and(config('coins.shop.coaching.cost'))->toBe(1200);

    expect(fn () => siteSettings()->approve($super, $change))->toThrow(SiteSettingException::class, 'sudah menyetujui');

    $done = siteSettings()->approve($co_admin, $change);

    expect($done->status)->toBe(SiteSettingChange::STATUS_APPLIED)
        ->and(config('coins.shop.coaching.cost'))->toBe(1500)
        ->and($done->approvals()->count())->toBe(2);
});

test('with a single approver one approval is enough, and a second approver makes it two automatically', function () {
    $proposer = settingsAdmin(AdminRole::AdminProduct);
    $super = settingsAdmin(AdminRole::SuperAdmin);

    siteSettings()->save($proposer, ['coins.shop.coaching.cost' => 1500], 'Fee coach naik jadi Rp150.000 per sesi.');
    $first = SiteSettingChange::query()->sole();

    expect(siteSettings()->approvalsRequired($first))->toBe(1)
        ->and(siteSettings()->approve($super, $first)->status)->toBe(SiteSettingChange::STATUS_APPLIED)
        ->and(config('coins.shop.coaching.cost'))->toBe(1500);

    settingsAdmin(AdminRole::CoAdmin);
    siteSettings()->save($proposer, ['coins.shop.coaching.cost' => 1600], 'Fee coach naik lagi bulan depan.');
    $second = SiteSettingChange::query()->where('status', SiteSettingChange::STATUS_PENDING)->sole();

    expect(siteSettings()->approvalsRequired($second))->toBe(2)
        ->and(siteSettings()->approve($super, $second)->status)->toBe(SiteSettingChange::STATUS_PENDING);
});

test('admin product and staff cannot approve money changes', function () {
    $proposer = settingsAdmin(AdminRole::CoAdmin);
    siteSettings()->save($proposer, ['voucher.spins_per_day' => 2], 'Kurangi Lucky Draw biar margin aman.');
    $change = SiteSettingChange::query()->sole();

    foreach ([AdminRole::AdminProduct, AdminRole::StaffDivisi] as $role) {
        expect(fn () => siteSettings()->approve(settingsAdmin($role), $change))->toThrow(SiteSettingException::class);
    }

    expect($change->fresh()->status)->toBe(SiteSettingChange::STATUS_PENDING);
});

test('a product price goes live only after approval and the shop quote follows', function () {
    $proposer = settingsAdmin(AdminRole::AdminProduct);
    [$super, $co_admin] = [settingsAdmin(AdminRole::SuperAdmin), settingsAdmin(AdminRole::CoAdmin)];
    $before = Product::query()->where('code', 'pro_1bln')->value('price_normal');

    siteSettings()->save($proposer, ['product:pro_1bln:price_normal' => 45000], 'Harga bulanan disesuaikan riset kompetitor.');

    expect(Product::query()->where('code', 'pro_1bln')->value('price_normal'))->toBe($before);

    $change = SiteSettingChange::query()->sole();
    siteSettings()->approve($super, $change);
    siteSettings()->approve($co_admin, $change);

    expect(Product::query()->where('code', 'pro_1bln')->value('price_normal'))->toBe(45000)
        ->and(app(PricingServiceInterface::class)->quote('pro_1bln')->amount)->toBe(45000);
});

test('the Diamond rate takes a decimal with a comma, waits for approval, and the custom Diamond price follows', function () {
    $proposer = settingsAdmin(AdminRole::AdminProduct);
    [$super, $co_admin] = [settingsAdmin(AdminRole::SuperAdmin), settingsAdmin(AdminRole::CoAdmin)];

    expect(fn () => siteSettings()->save($proposer, ['coins.rate_idr' => '67,555'], 'Tiga desimal.'))->toThrow(SiteSettingException::class, 'dua angka');

    siteSettings()->save($proposer, ['coins.rate_idr' => '72,5'], 'Biaya AI naik, kurs Diamond disesuaikan.');
    $change = SiteSettingChange::query()->sole();

    expect(config('coins.rate_idr'))->toBe(67.5)
        ->and(siteSettings()->display($change->new_value))->toBe('72,5');

    siteSettings()->approve($super, $change);
    siteSettings()->approve($co_admin, $change);

    expect(config('coins.rate_idr'))->toBe(72.5)
        ->and(app(PricingServiceInterface::class)->coinCustomSettings()['rate'])->toBe(72.5);
});

test('a launching price must stay below the normal price', function () {
    $proposer = settingsAdmin(AdminRole::AdminProduct);
    $normal = (int) Product::query()->where('code', 'pro_12bln')->value('price_normal');

    expect(fn () => siteSettings()->save($proposer, ['product:pro_12bln:price_launching' => $normal + 1000], 'Promo launching baru.'))
        ->toThrow(SiteSettingException::class, 'lebih murah');
});

test('a proposal turns stale when the live value moved before the last approval', function () {
    $proposer = settingsAdmin(AdminRole::AdminProduct);
    siteSettings()->save($proposer, ['product:pro_1bln:price_normal' => 45000], 'Harga bulanan disesuaikan riset kompetitor.');
    $change = SiteSettingChange::query()->sole();

    [$super, $co_admin] = [settingsAdmin(AdminRole::SuperAdmin), settingsAdmin(AdminRole::CoAdmin)];
    Product::query()->where('code', 'pro_1bln')->update(['price_normal' => 52000]);

    siteSettings()->approve($super, $change);
    $result = siteSettings()->approve($co_admin, $change);

    expect($result->status)->toBe(SiteSettingChange::STATUS_STALE)
        ->and(Product::query()->where('code', 'pro_1bln')->value('price_normal'))->toBe(52000);
});

test('rejecting needs a note and the proposer can withdraw instead', function () {
    $proposer = settingsAdmin(AdminRole::AdminProduct);
    siteSettings()->save($proposer, ['coins.mission_diamond.chance' => 30], 'Biar misi lebih seru minggu ini.');
    $change = SiteSettingChange::query()->sole();
    $super = settingsAdmin(AdminRole::SuperAdmin);

    expect(fn () => siteSettings()->reject($super, $change, ' '))->toThrow(SiteSettingException::class);

    siteSettings()->reject($super, $change, 'Terlalu banyak Diamond gratis.');

    expect($change->fresh()->status)->toBe(SiteSettingChange::STATUS_REJECTED);

    siteSettings()->save($proposer, ['coins.mission_diamond.chance' => 15], 'Naik sedikit saja untuk uji coba.');
    $second = SiteSettingChange::query()->where('status', SiteSettingChange::STATUS_PENDING)->sole();

    expect(fn () => siteSettings()->cancel($super, $second))->toThrow(SiteSettingException::class);

    siteSettings()->cancel($proposer, $second);

    expect($second->fresh()->status)->toBe(SiteSettingChange::STATUS_CANCELLED)
        ->and(config('coins.mission_diamond.chance'))->toBe(5);
});

test('reverting a normal change applies at once, reverting a money change needs approval again', function () {
    $editor = settingsAdmin(AdminRole::AdminProduct);
    siteSettings()->save($editor, ['game.round_size' => 20]);
    $normal = SiteSettingChange::query()->sole();

    siteSettings()->revert($editor, $normal);

    expect(config('game.round_size'))->toBe(15);

    siteSettings()->save($editor, ['voucher.spin_weights' => [['percent' => 0, 'weight' => 50], ['percent' => 5, 'weight' => 50]]], 'Lucky Draw lebih hemat bulan ini.');
    $money = SiteSettingChange::query()->where('key', 'voucher.spin_weights')->sole();
    [$super, $co_admin] = [settingsAdmin(AdminRole::SuperAdmin), settingsAdmin(AdminRole::CoAdmin)];
    siteSettings()->approve($super, $money);
    siteSettings()->approve($co_admin, $money);

    expect(config('voucher.spin_weights'))->toBe([0 => 50, 5 => 50]);

    $revert = siteSettings()->revert($editor, $money->fresh(), 'Kembali ke peluang awal.');

    expect($revert->status)->toBe(SiteSettingChange::STATUS_PENDING)
        ->and(config('voucher.spin_weights'))->toBe([0 => 50, 5 => 50]);
});

test('admin product reaches the curriculum, the settings page and the approvals log; staff divisi does not reach settings', function () {
    $editor = settingsAdmin(AdminRole::AdminProduct);
    $staff = settingsAdmin(AdminRole::StaffDivisi);

    $this->actingAs($editor)->get(ModuleResource::getUrl('index'))->assertOk();
    $this->actingAs($editor)->get(SiteSettings::getUrl())->assertOk()->assertSee('Persetujuan ganda');
    $this->actingAs($editor)->get(SiteSettingChangeResource::getUrl('index'))->assertOk();
    $this->actingAs($staff)->get(SiteSettings::getUrl())->assertForbidden();
});

test('the settings form saves normal values and turns money values into proposals', function () {
    $editor = settingsAdmin(AdminRole::AdminProduct);
    $hearts = siteSettings()->definition('game.hearts');
    $coaching = siteSettings()->definition('coins.shop.coaching.cost');

    Livewire::actingAs($editor)
        ->test(SiteSettings::class)
        ->fillForm([$hearts->field() => 4, $coaching->field() => 1400, 'reason' => 'Coaching ikut fee coach baru.'])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified('Tersimpan');

    expect(config('game.hearts'))->toBe(4)
        ->and(config('coins.shop.coaching.cost'))->toBe(1200)
        ->and(SiteSettingChange::query()->where('status', SiteSettingChange::STATUS_PENDING)->value('key'))->toBe('coins.shop.coaching.cost');
});

test('loading copy keys that hold dots can be changed', function () {
    $editor = settingsAdmin(AdminRole::AdminProduct);

    siteSettings()->save($editor, ['loading.copy|profiling.save' => 'Sabar ya, lagi disimpan…']);

    expect(config('loading.copy')['profiling.save'])->toBe('Sabar ya, lagi disimpan…')
        ->and(config('loading.copy')['send'])->toBe('Oke, lagi dikirim…');
});

test('the Operasional & teknis page shows the shortcuts per mentee menu', function () {
    $editor = settingsAdmin(AdminRole::AdminProduct);
    siteSettings()->save(settingsAdmin(AdminRole::CoAdmin), ['voucher.spins_per_day' => 2], 'Kurangi Lucky Draw biar margin aman.');

    $this->actingAs($editor)->get(Operational::getUrl())
        ->assertOk()
        ->assertSee('Ubah apa yang mentee lihat')
        ->assertSee('Toko &amp; Diamond', false)
        ->assertSee('Pengaturan Daftar');
});

test('the action inbox counts waiting money proposals', function () {
    siteSettings()->save(settingsAdmin(AdminRole::CoAdmin), ['voucher.spins_per_day' => 2], 'Kurangi Lucky Draw biar margin aman.');

    Livewire::actingAs(settingsAdmin(AdminRole::AdminProduct))
        ->test(ActionInbox::class)
        ->assertSee('Persetujuan uang')
        ->assertDontSee('Modul draf');
});
