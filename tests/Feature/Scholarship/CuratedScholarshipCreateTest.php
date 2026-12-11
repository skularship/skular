<?php

use App\Contracts\CuratedScholarshipServiceInterface;
use App\Contracts\ScholarshipDuplicateServiceInterface;
use App\Contracts\ScholarshipQualityServiceInterface;
use App\Enums\AdminRole;
use App\Enums\EducationLevel;
use App\Enums\ScholarshipKnowledge;
use App\Enums\ScholarshipStatus;
use App\Filament\Resources\Scholarships\Pages\ListScholarships;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use App\Services\CuratedScholarshipService;
use Database\Seeders\RoleSeeder;
use Livewire\Livewire;

/**
 * Gelombang 2 (2026-12-10, keputusan Farhan "jangan menambah beasiswa yang sudah ada"): `scholarships:apply-curated
 * --create` adds a curated programme only when no row is the same programme (exact name, a name that means the same,
 * or the same official page) and none looks like it; a similar row stops the creation and is reported.
 */
beforeEach(function () {
    $path = storage_path('framework/testing/curated-create.json');
    @mkdir(dirname($path), 0777, true);
    file_put_contents($path, json_encode(['scholarships' => [[
        'slug' => 'contoh-nusantara',
        'names' => ['Beasiswa Contoh Nusantara', 'Contoh Nusantara Scholarship'],
        'levels' => ['S2'],
        'confidence' => 'tinggi',
        'create' => ['name' => 'Beasiswa Contoh Nusantara', 'location' => 'Jepang'],
        'distinct' => ['Contoh Nusantara Riset'],
        'fields' => [
            'institution' => 'Yayasan Contoh',
            'link' => 'https://contoh.example.org/beasiswa/',
            'funding_type' => 'penuh',
            'minimum_value' => 3.0,
            'study_fields' => ['sains', 'teknik', 'bukan_rumpun'],
            'scope' => 'luar_negeri',
        ],
        'stages' => [
            ['kind' => 'berkas', 'title' => 'Seleksi Berkas', 'needs' => 'Unggah berkas.', 'timing' => null],
            ['kind' => 'wawancara', 'title' => 'Wawancara', 'needs' => null, 'timing' => null, 'after' => true],
        ],
        'documents' => [['name' => 'Transkrip nilai S1', 'detail' => null]],
    ]]]));

    app()->instance(CuratedScholarshipServiceInterface::class, new CuratedScholarshipService(app(ScholarshipDuplicateServiceInterface::class), $path));
});

test('a programme nobody added yet is created as checked team data', function () {
    $this->artisan('scholarships:apply-curated', ['--create' => true, '--apply' => true])
        ->expectsOutputToContain('(baru)')
        ->assertSuccessful();

    $created = Scholarship::query()->where('scholarship_name', 'Beasiswa Contoh Nusantara')->sole();

    expect($created->level)->toBe(EducationLevel::S2)
        ->and($created->status)->toBe(ScholarshipStatus::Active)
        ->and($created->knowledge_status)->toBe(ScholarshipKnowledge::Learned)
        ->and($created->location)->toBe('Jepang')
        ->and($created->link)->toBe('https://contoh.example.org/beasiswa/')
        ->and($created->study_fields)->toBe(['sains', 'teknik'])
        ->and($created->eligibility_source)->toBe('admin')
        ->and($created->eligibility_checked_at)->not->toBeNull()
        ->and($created->requires_essay)->toBeFalse()
        ->and($created->steps()->count())->toBe(2)
        ->and($created->quality_source)->toBe(ScholarshipQualityServiceInterface::SOURCE_CURATED)
        ->and($created->quality_rating)->toBe(4);

    // A second run finds the row it made and only updates it.
    $this->artisan('scholarships:apply-curated', ['--create' => true, '--apply' => true])->assertSuccessful();

    expect(Scholarship::query()->where('scholarship_name', 'Beasiswa Contoh Nusantara')->count())->toBe(1);
});

test('the same programme under another name or with the same official page is updated, not added', function (string $name, ?string $link) {
    $existing = Scholarship::factory()->infoOnly()->create(['scholarship_name' => $name, 'level' => EducationLevel::S2, 'link' => $link]);

    $this->artisan('scholarships:apply-curated', ['--create' => true, '--apply' => true])
        ->expectsOutputToContain('-> #'.$existing->id)
        ->assertSuccessful();

    expect(Scholarship::query()->count())->toBe(1)
        ->and($existing->fresh()->institution)->toBe('Yayasan Contoh')
        ->and($existing->fresh()->link)->toBe('https://contoh.example.org/beasiswa/');
})->with([
    'exact alias' => ['contoh nusantara  scholarship', null],
    'same words without level and year' => ['Beasiswa Contoh Nusantara S2 2026', null],
    'same official page' => ['Program Lain Sama Sekali', 'https://www.contoh.example.org/beasiswa'],
]);

test('a similar programme stops the creation, and a distinct one or another level does not', function () {
    $similar = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Contoh Nusantara Afirmasi', 'level' => EducationLevel::S2]);

    $this->artisan('scholarships:apply-curated', ['--create' => true, '--apply' => true])
        ->expectsOutputToContain('mirip #'.$similar->id)
        ->assertSuccessful();

    expect(Scholarship::query()->where('scholarship_name', 'Beasiswa Contoh Nusantara')->exists())->toBeFalse()
        ->and($similar->fresh()->research_status)->toBeNull();

    $similar->forceFill(['scholarship_name' => 'Beasiswa Contoh Nusantara Riset'])->save();
    Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Contoh Nusantara', 'level' => EducationLevel::S1]);

    $this->artisan('scholarships:apply-curated', ['--create' => true, '--apply' => true])
        ->expectsOutputToContain('(baru)')
        ->assertSuccessful();

    expect(Scholarship::query()->where('scholarship_name', 'Beasiswa Contoh Nusantara')->pluck('level')->map->value->sort()->values()->all())->toBe(['S1', 'S2']);
});

test('a row that differs only by a type word is reported as similar, never written to', function () {
    // "KIP" (school pupils) and "KIP Kuliah" are different programmes: a type word never makes two names equal.
    $other = Scholarship::factory()->infoOnly()->create(['scholarship_name' => 'Beasiswa Contoh Nusantara Luar Negeri', 'level' => EducationLevel::S2]);

    $this->artisan('scholarships:apply-curated', ['--create' => true, '--apply' => true])
        ->expectsOutputToContain('mirip #'.$other->id)
        ->assertSuccessful();

    expect(Scholarship::query()->count())->toBe(1)
        ->and($other->fresh()->institution)->not->toBe('Yayasan Contoh')
        ->and($other->fresh()->eligibility_source)->not->toBe('admin');
});

test('a related scheme stops the creation, and a distinct programme on the same page is never written to', function () {
    $path = storage_path('framework/testing/curated-create.json');
    $data = json_decode((string) file_get_contents($path), true);
    $data['scholarships'][0]['related'] = ['Program Pelangi'];
    file_put_contents($path, json_encode($data));

    $related = Scholarship::factory()->infoOnly()->create(['scholarship_name' => 'Beasiswa Program Pelangi', 'level' => EducationLevel::S2]);
    $distinct = Scholarship::factory()->infoOnly()->create([
        'scholarship_name' => 'Beasiswa Contoh Nusantara Riset',
        'level' => EducationLevel::S2,
        'link' => 'https://contoh.example.org/beasiswa/',
    ]);

    $this->artisan('scholarships:apply-curated', ['--create' => true, '--apply' => true])
        ->expectsOutputToContain('mirip #'.$related->id)
        ->assertSuccessful();

    expect(Scholarship::query()->count())->toBe(2)
        ->and($related->fresh()->institution)->not->toBe('Yayasan Contoh')
        ->and($distinct->fresh()->institution)->not->toBe('Yayasan Contoh');
});

test('a short exact alias matches only its own spelling, never a programme it would read like', function () {
    $path = storage_path('framework/testing/curated-create.json');
    $data = json_decode((string) file_get_contents($path), true);
    // "Contoh-N" reads as "Contoh" once the one-letter word is dropped, like "KIP-K" reads as "KIP".
    $data['scholarships'][0]['exact_names'] = ['Contoh-N'];
    file_put_contents($path, json_encode($data));

    $other = Scholarship::factory()->infoOnly()->create(['scholarship_name' => 'Beasiswa Contoh', 'level' => EducationLevel::S2]);

    $this->artisan('scholarships:apply-curated', ['--create' => true, '--apply' => true])
        ->expectsOutputToContain('mirip #'.$other->id)
        ->assertSuccessful();

    $alias = Scholarship::factory()->infoOnly()->create(['scholarship_name' => 'contoh-n', 'level' => EducationLevel::S2]);

    $this->artisan('scholarships:apply-curated', ['--create' => true, '--apply' => true])
        ->expectsOutputToContain('-> #'.$alias->id)
        ->assertSuccessful();

    expect($alias->fresh()->institution)->toBe('Yayasan Contoh')
        ->and($other->fresh()->institution)->not->toBe('Yayasan Contoh');
});

test('a programme that exists only on its levels is not created again while a row of it is filed on another level', function () {
    $path = storage_path('framework/testing/curated-create.json');
    $data = json_decode((string) file_get_contents($path), true);
    $data['scholarships'][0]['only_levels'] = true;
    // A second entry naming the same programme curates S3, so a row there is not misfiled.
    $data['scholarships'][] = ['slug' => 'contoh-nusantara-s3', 'names' => ['Beasiswa Contoh Nusantara'], 'levels' => ['S3'], 'only_levels' => true];
    file_put_contents($path, json_encode($data));

    $doctoral = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Contoh Nusantara', 'level' => EducationLevel::S3]);

    $this->artisan('scholarships:apply-curated', ['--create' => true, '--apply' => true, '--only' => ['contoh-nusantara']])
        ->expectsOutputToContain('(baru)')
        ->assertSuccessful();

    Scholarship::query()->where('level', EducationLevel::S2)->delete();
    $misfiled = Scholarship::factory()->create(['scholarship_name' => 'Contoh Nusantara Scholarship', 'level' => EducationLevel::S1]);

    $this->artisan('scholarships:apply-curated', ['--create' => true, '--apply' => true, '--only' => ['contoh-nusantara']])
        ->expectsOutputToContain('mirip #'.$misfiled->id)
        ->assertSuccessful();

    expect(Scholarship::query()->where('level', EducationLevel::S2)->exists())->toBeFalse()
        ->and($doctoral->fresh()->institution)->not->toBe('Yayasan Contoh');
});

test('a dry run plans without writing, and --target puts the entry on the row the team picked', function () {
    $picked = Scholarship::factory()->infoOnly()->create(['scholarship_name' => 'Beasiswa Contoh Nusantara Afirmasi', 'level' => EducationLevel::S2]);

    $this->artisan('scholarships:apply-curated', ['--create' => true])
        ->expectsOutputToContain('mirip #'.$picked->id)
        ->assertSuccessful();

    $this->artisan('scholarships:apply-curated', ['--only' => ['contoh-nusantara'], '--target' => (string) $picked->id, '--apply' => true])
        ->expectsOutputToContain('(dipasang manual)')
        ->assertSuccessful();

    expect($picked->fresh()->institution)->toBe('Yayasan Contoh')
        ->and(Scholarship::query()->count())->toBe(1);
});

test('the Tugas 2 queue tells which old rows the curated data covers, most chosen first', function () {
    $similar = Scholarship::factory()->infoOnly()->create(['scholarship_name' => 'Beasiswa Contoh Nusantara Afirmasi', 'level' => EducationLevel::S2]);
    $uncovered = Scholarship::factory()->infoOnly()->create(['scholarship_name' => 'Beasiswa Pelita Desa', 'level' => EducationLevel::S1]);
    $hidden = Scholarship::factory()->infoOnly()->create(['scholarship_name' => 'Beasiswa Pelita Desa ', 'level' => EducationLevel::S1, 'duplicate_of_id' => $uncovered->id]);
    ScholarshipApplication::factory()->count(2)->create(['scholarship_id' => $uncovered->id]);

    $queue = app(CuratedScholarshipServiceInterface::class)->reviewQueue();

    expect(array_column($queue, 'id'))->toBe([$uncovered->id, $similar->id])
        ->and($queue[0])->toMatchArray(['chosen' => 2, 'coverage' => null, 'slugs' => []])
        ->and($queue[1])->toMatchArray(['coverage' => 'similar', 'slugs' => ['contoh-nusantara']])
        ->and(array_column($queue, 'id'))->not->toContain($hidden->id);
});

test('an admin downloads the Tugas 2 queue from the Beasiswa list', function () {
    (new RoleSeeder)->run();
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole(AdminRole::AdminProduct->value);
    Scholarship::factory()->infoOnly()->create(['scholarship_name' => 'Beasiswa Contoh Nusantara', 'level' => EducationLevel::S2]);
    $this->freezeTime();

    Livewire::actingAs($admin)->test(ListScholarships::class)
        ->callAction('reviewQueue')
        ->assertFileDownloaded('antrean-tugas-2-beasiswa-'.now()->format('Ymd-His').'.csv');

    expect(app(CuratedScholarshipServiceInterface::class)->reviewQueue()[0])->toMatchArray(['coverage' => 'curated', 'slugs' => ['contoh-nusantara']]);
});
