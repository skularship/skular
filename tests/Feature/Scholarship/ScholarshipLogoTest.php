<?php

/**
 * Scholarship logos (keputusan Farhan 2026-12-05): the AI takes the logo from the official page by default, the team
 * can upload or replace it, an upload is never replaced automatically, and mentees always see the "tidak berafiliasi"
 * note next to it.
 */

use App\Contracts\ScholarshipLogoServiceInterface;
use App\Enums\AdminRole;
use App\Filament\Resources\Scholarships\Pages\EditScholarship;
use App\Livewire\Scholarships\Index;
use App\Livewire\Scholarships\Show;
use App\Models\Scholarship;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/**
 * A real PNG of the given size, as raw bytes.
 */
function logoPng(int $size = 120): string
{
    $image = imagecreatetruecolor($size, $size);
    imagefill($image, 0, 0, (int) imagecolorallocate($image, 20, 120, 200));
    ob_start();
    imagepng($image);

    return (string) ob_get_clean();
}

beforeEach(function () {
    Storage::fake('public');

    Http::fake([
        '93.184.215.14/beasiswa' => Http::response(
            '<html><head><link rel="icon" href="/favicon.ico"><link rel="apple-touch-icon" href="/touch.svg">'
            .'<meta property="og:image" content="https://93.184.215.14/og.png"></head>'
            .'<body><img src="/assets/header-logo.png" alt="Logo Beasiswa"><img src="/foto.jpg"></body></html>',
            200,
            ['Content-Type' => 'text/html'],
        ),
        '93.184.215.14/assets/header-logo.png' => Http::response(logoPng(), 200, ['Content-Type' => 'image/png']),
        '93.184.215.14/og.png' => Http::response('<html>bukan gambar</html>', 200, ['Content-Type' => 'text/html']),
        '*' => Http::response('', 404),
    ]);
});

test('logo candidates come best first and skip svg and ico files', function () {
    $html = '<link rel="apple-touch-icon" href="/touch.png"><link rel="icon" href="/favicon.ico">'
        .'<meta property="og:image" content="/og.jpg"><img class="site-logo" src="logo.svg"><img alt="Logo" src="/brand.webp">';

    expect(app(ScholarshipLogoServiceInterface::class)->candidates($html, 'https://contoh.id/beasiswa/'))
        ->toBe(['https://contoh.id/touch.png', 'https://contoh.id/brand.webp', 'https://contoh.id/og.jpg']);
});

test('the AI stores the logo from the official page as its own png copy', function () {
    $scholarship = Scholarship::factory()->create(['link' => 'https://93.184.215.14/beasiswa']);

    expect(app(ScholarshipLogoServiceInterface::class)->fetch($scholarship))->toBeTrue();

    $scholarship->refresh();

    expect($scholarship->logo_source)->toBe('ai')
        ->and($scholarship->logo_source_url)->toBe('https://93.184.215.14/assets/header-logo.png')
        ->and($scholarship->logo_path)->toStartWith('scholarship-logos/')->toEndWith('.png');
    Storage::disk('public')->assertExists($scholarship->logo_path);
});

test('a private address or a page without a usable image stores no logo', function () {
    $local = Scholarship::factory()->create(['link' => 'http://127.0.0.1/beasiswa']);
    $service = app(ScholarshipLogoServiceInterface::class);

    expect($service->fetch($local))->toBeFalse()
        ->and($service->captureFromHtml($local, '<img src="http://10.0.0.5/logo.png" alt="logo">', 'http://10.0.0.5/'))->toBeFalse()
        ->and($local->fresh()->logo_path)->toBeNull();
});

test('a logo the team uploaded is never replaced automatically, only on purpose', function () {
    $scholarship = Scholarship::factory()->create(['link' => 'https://93.184.215.14/beasiswa']);
    $scholarship->update(['logo_path' => 'scholarship-logos/tim.png']);
    $service = app(ScholarshipLogoServiceInterface::class);

    expect($scholarship->fresh()->logo_source)->toBe('admin')
        ->and($service->fetch($scholarship->fresh()))->toBeFalse()
        ->and($service->captureFromHtml($scholarship->fresh(), '<img src="/assets/header-logo.png" alt="logo">', 'https://93.184.215.14/'))->toBeFalse()
        ->and($scholarship->fresh()->logo_path)->toBe('scholarship-logos/tim.png');

    expect($service->fetch($scholarship->fresh(), replace_admin: true))->toBeTrue()
        ->and($scholarship->fresh()->logo_source)->toBe('ai');
});

test('Admin Product uploads a logo in the scholarship form and it is marked as the team logo', function () {
    (new RoleSeeder)->run();
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole(AdminRole::AdminProduct->value);
    $scholarship = Scholarship::factory()->create();

    Livewire::actingAs($admin)
        ->test(EditScholarship::class, ['record' => $scholarship->getRouteKey()])
        ->fillForm(['logo_path' => UploadedFile::fake()->image('logo.png', 400, 400)])
        ->call('save')
        ->assertHasNoFormErrors();

    $scholarship->refresh();

    expect($scholarship->logo_source)->toBe('admin')->and($scholarship->logo_path)->toEndWith('.png');
    Storage::disk('public')->assertExists($scholarship->logo_path);
});

test('mentees see the logo on the card and the detail page, always with the not-affiliated note', function () {
    $mentee = User::factory()->profiled()->create();
    $scholarship = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Berlogo']);
    $scholarship->forceFill(['logo_path' => 'scholarship-logos/1-abc.png', 'logo_source' => 'ai', 'logo_fetched_at' => now()])->save();
    $logo_html = 'src="/media/beasiswa/scholarship-logos/1-abc.png"';

    // The list starts on the mentee's profile filters; the factory scholarship may be for another jenjang.
    Livewire::actingAs($mentee)->test(Index::class)
        ->set('level', '')
        ->set('scope', '')
        ->set('include_closed', true)
        ->assertSeeHtml($logo_html)
        ->assertSeeHtml('data-test="scholarship-logo-disclaimer"')
        ->assertSee('Skular tidak berafiliasi dengan penyelenggara.');

    Livewire::actingAs($mentee)->test(Show::class, ['scholarship' => $scholarship])
        ->assertSeeHtml('data-test="detail-logo"')
        ->assertSeeHtml('data-test="scholarship-logo-note"');
});

test('logos and card images are served by the app itself, so they show without storage:link or a matching APP_URL', function () {
    $mentee = User::factory()->profiled()->create();
    Storage::disk('public')->put('scholarship-logos/1-abc.png', logoPng());

    $this->actingAs($mentee)->get('/media/beasiswa/scholarship-logos/1-abc.png')
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');

    $this->actingAs($mentee)->get('/media/beasiswa/scholarship-logos/tidak-ada.png')->assertNotFound();
    $this->actingAs($mentee)->get('/media/beasiswa/avatars/1-abc.png')->assertNotFound();
    auth()->guard('web')->logout();
    $this->get('/media/beasiswa/scholarship-logos/1-abc.png')->assertRedirect();
});

test('a logo that fails to load falls back to the Skular placeholder', function () {
    $mentee = User::factory()->profiled()->create();
    $scholarship = Scholarship::factory()->create();
    $scholarship->forceFill(['logo_path' => 'scholarship-logos/1-abc.png', 'logo_source' => 'ai', 'logo_fetched_at' => now()])->save();

    Livewire::actingAs($mentee)->test(Index::class)
        ->set('level', '')
        ->set('scope', '')
        ->set('include_closed', true)
        ->assertSeeHtml('data-test="scholarship-image-fallback"');
});

test('the scholarship editor shows the live mentee preview next to the form', function () {
    (new RoleSeeder)->run();
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole(AdminRole::AdminProduct->value);
    $scholarship = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Pratinjau']);

    Livewire::actingAs($admin)
        ->test(EditScholarship::class, ['record' => $scholarship->getRouteKey()])
        ->assertSeeHtml('data-test="scholarship-mentee-preview"')
        ->assertSee('Pratinjau mentee')
        ->assertSee('Buka halaman asli');
});
