<?php

use App\Models\Scholarship;
use App\Models\ScholarshipBooklet;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Permintaan Farhan 2026-12-09: booklets open inside the detail page (Skular's own copy of the official PDF, viewer
 * sheet), and the page shows the funding amount with its source.
 */
beforeEach(function () {
    Storage::fake('local');
});

function viewerScholarship(array $attributes = []): Scholarship
{
    return Scholarship::factory()->create([
        'research_files' => [
            ['title' => 'Buku Panduan 2026', 'url' => 'https://93.184.215.40/files/panduan-2026.pdf', 'kind' => 'panduan'],
            ['title' => 'Formulir', 'url' => 'https://93.184.215.40/files/formulir.docx', 'kind' => 'formulir'],
        ],
        ...$attributes,
    ]);
}

test('the detail page offers the booklet in the page viewer and keeps other files as links', function () {
    $scholarship = viewerScholarship();

    $this->actingAs(User::factory()->create())
        ->get(route('scholarships.show', $scholarship))
        ->assertOk()
        ->assertSee('data-test="read-booklet"', false)
        ->assertSee('data-test="booklet-viewer"', false)
        // @js encodes the address inside JSON.parse, so only the file key is checked.
        ->assertSee('f'.substr(md5('https://93.184.215.40/files/panduan-2026.pdf'), 0, 12), false)
        ->assertSee('https://93.184.215.40/files/formulir.docx', false);
});

test('a booklet is fetched once, kept, and served inline from the same origin', function () {
    Http::fake(['93.184.215.40/files/panduan-2026.pdf' => Http::response('%PDF-1.4 panduan', 200)]);
    $scholarship = viewerScholarship();
    $key = 'f'.substr(md5('https://93.184.215.40/files/panduan-2026.pdf'), 0, 12);
    $user = User::factory()->create();

    $first = $this->actingAs($user)->get(route('scholarships.file', [$scholarship, $key]));
    $first->assertOk()->assertHeader('Content-Type', 'application/pdf');

    expect(str_contains((string) $first->headers->get('Content-Disposition'), 'inline'))->toBeTrue()
        ->and(Storage::disk('local')->exists('booklets/'.$scholarship->id.'/files/'.$key.'.pdf'))->toBeTrue();

    $this->actingAs($user)->get(route('scholarships.file', [$scholarship, $key]))->assertOk();

    Http::assertSentCount(1);
});

test('unknown keys, non-PDF responses and mentee uploads are not served', function () {
    Http::fake(['93.184.215.40/*' => Http::response('<html>not a pdf</html>', 200)]);
    $scholarship = viewerScholarship();
    $user = User::factory()->create();
    Storage::disk('local')->put('booklets/x/upload.pdf', '%PDF-1.4 upload');
    $upload = ScholarshipBooklet::query()->create([
        'scholarship_id' => $scholarship->id, 'user_id' => $user->id, 'source' => ScholarshipBooklet::SOURCE_MENTEE,
        'path' => 'booklets/x/upload.pdf', 'status' => ScholarshipBooklet::STATUS_READY, 'chars' => 10,
    ]);

    $this->actingAs($user)->get(route('scholarships.file', [$scholarship, 'fabcdefabcdef']))->assertNotFound();
    $this->actingAs($user)->get(route('scholarships.file', [$scholarship, 'f'.substr(md5('https://93.184.215.40/files/panduan-2026.pdf'), 0, 12)]))->assertNotFound();
    $this->actingAs($user)->get(route('scholarships.file', [$scholarship, 'b'.$upload->id]))->assertNotFound();
});

test('the funding card shows the amount, its kind, the year and the item source', function () {
    $scholarship = viewerScholarship([
        'funding_type' => 'tunjangan',
        'benefit_value' => 18000000,
        'funding_precision' => 'exact',
        'funding_basis' => 'Rp1,5 juta x 12 bulan',
        'funding_year' => now()->year - 2,
        'funding_breakdown' => [['label' => 'Uang saku', 'amount' => 1500000, 'unit' => 'bulan', 'currency' => 'IDR', 'source_url' => 'https://93.184.215.40/berita', 'confirmations' => 2, 'origin' => 'admin']],
        'funding_source' => 'admin',
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('scholarships.show', $scholarship))
        ->assertOk()
        ->assertSee('data-test="funding-card"', false)
        ->assertSee('Rp18 juta')
        ->assertSee('Angka pasti')
        ->assertSee('Data '.(now()->year - 2))
        ->assertSee('Rp1,5 juta per bulan')
        ->assertSee('2 sumber sepakat');
});
