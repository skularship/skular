<?php

/**
 * Revisi 2026-12-06: a scholarship without a logo keeps getting a new try while mentees open it (official page, then
 * the site's home page), at most once every few hours per scholarship.
 */

use App\Contracts\ScholarshipLogoServiceInterface;
use App\Livewire\Scholarships\Show;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/**
 * A real PNG, as raw bytes.
 */
function retryLogoPng(): string
{
    $image = imagecreatetruecolor(120, 120);
    imagefill($image, 0, 0, (int) imagecolorallocate($image, 20, 120, 200));
    ob_start();
    imagepng($image);

    return (string) ob_get_clean();
}

test('a missing logo is looked for again when the scholarship is opened, falling back to the site home page, a few times a day at most', function () {
    Storage::fake('public');
    Http::fake([
        '93.184.215.14/berita/beasiswa-2027' => Http::response('<html><body>Tanpa logo</body></html>', 200, ['Content-Type' => 'text/html']),
        '93.184.215.14' => Http::response('<html><body><img src="/assets/header-logo.png" alt="Logo"></body></html>', 200, ['Content-Type' => 'text/html']),
        '93.184.215.14/assets/header-logo.png' => Http::response(retryLogoPng(), 200, ['Content-Type' => 'image/png']),
        '*' => Http::response('', 404),
    ]);
    $scholarship = Scholarship::factory()->create(['link' => 'https://93.184.215.14/berita/beasiswa-2027']);
    $logos = app(ScholarshipLogoServiceInterface::class);

    Livewire::actingAs(User::factory()->profiled()->create())
        ->test(Show::class, ['scholarship' => $scholarship])
        ->assertSeeHtml('wire:init="loadLogo"')
        ->call('loadLogo')
        ->assertSeeHtml('data-test="scholarship-logo"');

    expect($scholarship->fresh()->logo_path)->toEndWith('.png');

    $other = Scholarship::factory()->create(['link' => 'https://93.184.215.15/kosong']);
    expect($logos->ensure($other))->toBeFalse()
        ->and($logos->ensure($other))->toBeFalse();
    Http::assertSentCount(5);
});
