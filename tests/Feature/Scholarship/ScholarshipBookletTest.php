<?php

use App\Ai\Agents\BookletSearchAgent;
use App\Contracts\JourneyServiceInterface;
use App\Contracts\ScholarshipBookletServiceInterface;
use App\Livewire\Scholarships\BookletUpload;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\ScholarshipBooklet;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/**
 * Keputusan Farhan 2026-12-08 malam (Beasiswa Garuda): booklet from the official site, else the internet, else a
 * mentee upload; the selection step shows while the stages are unknown.
 */
beforeEach(function () {
    Storage::fake('local');
    Process::fake([
        '*pdftotext*' => Process::result("Booklet Beasiswa Garuda Nusantara\nTahapan seleksi: administrasi, tes, wawancara."),
    ]);
});

test('the official booklet of last year or newer is read and older links are skipped', function () {
    Http::fake([
        '93.184.215.40/files/booklet-2021.pdf' => Http::response('%PDF-1.4 old', 200),
        '93.184.215.40/files/booklet-'.(now()->year - 1).'.pdf' => Http::response('%PDF-1.4 new', 200),
    ]);
    $scholarship = Scholarship::factory()->infoOnly()->create(['scholarship_name' => 'Beasiswa Garuda Nusantara']);

    $booklet = app(ScholarshipBookletServiceInterface::class)->discover($scholarship, [
        ['title' => 'Booklet 2021', 'url' => 'https://93.184.215.40/files/booklet-2021.pdf'],
        ['title' => 'Booklet '.(now()->year - 1), 'url' => 'https://93.184.215.40/files/booklet-'.(now()->year - 1).'.pdf'],
    ]);

    expect($booklet)->not->toBeNull()
        ->and($booklet->source)->toBe(ScholarshipBooklet::SOURCE_OFFICIAL)
        ->and($booklet->year)->toBe(now()->year - 1)
        ->and(app(ScholarshipBookletServiceInterface::class)->text($booklet))->toContain('Tahapan seleksi')
        ->and($scholarship->refresh()->booklet_searched_at)->not->toBeNull();

    Http::assertNotSent(fn ($request): bool => str_contains($request->url(), 'booklet-2021'));
});

test('without an official booklet the internet search is used and only a PDF naming the scholarship is kept', function () {
    config(['ai.scholarship_research.booklet.web_search' => true]);
    $year = now()->year - 1;
    BookletSearchAgent::fake([[
        'results' => [
            ['url' => 'https://93.184.215.41/lain.pdf', 'title' => 'Booklet beasiswa lain '.$year, 'year' => $year],
            ['url' => 'https://93.184.215.42/garuda-'.$year.'.pdf', 'title' => 'Booklet Garuda '.$year, 'year' => $year],
        ],
    ]])->preventStrayPrompts();
    Http::fake([
        '93.184.215.41/*' => Http::response('%PDF-1.4 other', 200),
        '93.184.215.42/*' => Http::response('%PDF-1.4 garuda', 200),
    ]);
    Process::fake([
        '*pdftotext*' => Process::sequence()
            ->push(Process::result('Panduan Beasiswa Mentari '.$year))
            ->push(Process::result('Booklet Beasiswa Garuda Nusantara '.$year.' tahapan seleksi.')),
    ]);
    $scholarship = Scholarship::factory()->infoOnly()->create(['scholarship_name' => 'Beasiswa Garuda Nusantara']);

    $booklet = app(ScholarshipBookletServiceInterface::class)->discover($scholarship, []);

    BookletSearchAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->prompt, 'booklet beasiswa Beasiswa Garuda Nusantara tahun '.$year));

    expect($booklet?->url)->toBe('https://93.184.215.42/garuda-'.$year.'.pdf')
        ->and($booklet?->source)->toBe(ScholarshipBooklet::SOURCE_WEB)
        ->and(ScholarshipBooklet::query()->where('status', ScholarshipBooklet::STATUS_REJECTED)->count())->toBe(1);
});

test('a mentee can upload last year\'s booklet, a wrong one is refused kindly', function () {
    $scholarship = Scholarship::factory()->infoOnly()->create(['scholarship_name' => 'Beasiswa Garuda Nusantara']);
    $mentee = User::factory()->profiled()->create();
    $booklets = app(ScholarshipBookletServiceInterface::class);

    expect($booklets->needsHelp($scholarship))->toBeTrue();

    $booklet = $booklets->upload($scholarship, $mentee, UploadedFile::fake()->createWithContent('garuda.pdf', '%PDF-1.4 garuda'));

    expect($booklet->status)->toBe(ScholarshipBooklet::STATUS_READY)
        ->and($booklet->user_id)->toBe($mentee->id)
        ->and($booklets->current($scholarship)?->id)->toBe($booklet->id)
        ->and($booklets->needsHelp($scholarship))->toBeFalse();

    Process::fake(['*pdftotext*' => Process::result('Pedoman Beasiswa Mentari')]);

    expect(fn () => $booklets->upload($scholarship, $mentee, UploadedFile::fake()->createWithContent('lain.pdf', '%PDF-1.4 lain')))
        ->toThrow(ValidationException::class);
    expect(fn () => $booklets->upload($scholarship, $mentee, UploadedFile::fake()->createWithContent('bukan.pdf', 'bukan pdf')))
        ->toThrow(ValidationException::class);

    Livewire::actingAs($mentee)->test(BookletUpload::class, ['scholarship' => $scholarship])
        ->assertSee('Bantu kami cari booklet-nya?');
});

test('a scholarship without known stages shows the selection step on Daftar until a booklet is read', function () {
    $mentee = User::factory()->profiled()->create();
    // Already studied, no stage found in any source (while the AI still studies it, Daftar shows the waiting card).
    $scholarship = Scholarship::factory()->infoOnly()->create(['analysis_status' => 'unsourced', 'analyzed_at' => now()]);
    $application = ScholarshipApplication::factory()->primary()->create(['user_id' => $mentee->id, 'scholarship_id' => $scholarship->id])->load('scholarship');
    $journey = app(JourneyServiceInterface::class);

    $path = $journey->path($journey->snapshot($mentee), $application);
    $seleksi = collect($path['special'])->firstWhere('key', 'seleksi');

    expect(array_column($path['special'], 'key'))->toBe(['seleksi', 'export', 'kirim', 'hasil'])
        ->and($seleksi['state'])->not->toBe('current');

    $this->actingAs($mentee)->get(route('dashboard', ['jalur' => $application->id]))
        ->assertOk()
        ->assertSee('Cek Tahap Seleksinya');
});
