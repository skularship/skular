<?php

use App\Contracts\PackageExportServiceInterface;
use App\Livewire\Dashboard;
use App\Livewire\Scholarships\Show as ScholarshipShow;
use App\Livewire\Track\Package;
use App\Models\ChecklistItem;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use App\Models\VaultDocument;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/**
 * "Cara daftar pakai Skular" (revisi 2026-12-06 malam): the six-stop picture on Daftar, the "Cek Kecocokan" step
 * (Langkah v2) done from the scholarship page or right in its Daftar sheet, and the Paket Daftar export that
 * finishes its own step.
 */
beforeEach(function () {
    $this->mentee = User::factory()->profiled()->create();
    $this->application = ScholarshipApplication::factory()->primary()->create([
        'user_id' => $this->mentee->id,
        'scholarship_id' => Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Paket Uji'])->id,
    ]);
});

test('Daftar shows how to apply with Skular and where the mentee is', function () {
    $this->actingAs($this->mentee)->get(route('dashboard'))
        ->assertOk()
        ->assertSeeHtml('data-test="how-it-works"')
        ->assertSeeHtml('data-test="how-here"')
        ->assertSee('Export berkas & daftar')
        ->assertSeeHtml('data-test="how-link-3"')
        ->assertSeeHtml(e(route('dashboard', ['jalur' => $this->application->id]).'#langkah-berkas'));
});

test('reading the requirements finishes the Cek Kecocokan step', function () {
    Livewire::actingAs($this->mentee)
        ->test(ScholarshipShow::class, ['scholarship' => $this->application->scholarship])
        ->assertSeeHtml('data-test="requirements-read-button"')
        ->call('markRequirementsRead');

    expect($this->application->fresh()->requirements_read_at)->not->toBeNull();
});

test('checking the match on the scholarship page finishes the Cek Kecocokan step', function () {
    Livewire::actingAs($this->mentee)
        ->test(ScholarshipShow::class, ['scholarship' => $this->application->scholarship])
        ->call('checkMatch');

    expect($this->application->fresh()->requirements_read_at)->not->toBeNull();
});

test('the Daftar sheet shows the match and finishes the step without leaving the page', function () {
    $component = Livewire::actingAs($this->mentee)->test(Dashboard::class)
        ->assertSeeHtml('data-test="sheet-match"');

    $component->call('confirmRequirements', $this->application->id);

    expect($this->application->fresh()->requirements_read_at)->not->toBeNull();

    $foreign = ScholarshipApplication::factory()->create(['user_id' => User::factory()->create()->id]);

    $component->call('confirmRequirements', $foreign->id)->assertStatus(404);

    expect($foreign->fresh()->requirements_read_at)->toBeNull();
});

test('a mentee without a finished profile is sent to Profil Diri from the sheet', function () {
    $fresh = User::factory()->create();
    ScholarshipApplication::factory()->primary()->create(['user_id' => $fresh->id]);

    Livewire::actingAs($fresh)->test(Dashboard::class)
        ->assertSeeHtml('data-test="sheet-need-profile"');
});

test('the Paket Daftar belongs to its owner and exporting finishes its step', function () {
    $this->actingAs(User::factory()->profiled()->create())
        ->get(route('jalur.paket', $this->application))
        ->assertNotFound();

    // Nothing uploaded yet: a nudge, not an empty zip, and the step stays open.
    Livewire::actingAs($this->mentee)
        ->test(Package::class, ['application' => $this->application])
        ->call('download')
        ->assertDispatched('toast')
        ->assertNoFileDownloaded();

    expect($this->application->fresh()->exported_at)->toBeNull();

    Storage::fake('local');
    Storage::disk('local')->put('vault/1/rapor.pdf', 'PDF-RAPOR');
    VaultDocument::query()->create(['user_id' => $this->mentee->id, 'title' => 'Rapor', 'path' => 'vault/1/rapor.pdf', 'original_name' => 'rapor.pdf', 'mime' => 'application/pdf', 'size_kb' => 1]);

    Livewire::actingAs($this->mentee)
        ->test(Package::class, ['application' => $this->application])
        ->assertSee('Beasiswa Paket Uji')
        ->assertSeeHtml('data-test="reuse-fold"')
        ->assertDontSeeHtml('data-test="package-copy-all"')
        ->call('download')
        ->assertFileDownloaded('paket-daftar-beasiswa-paket-uji.zip');

    expect($this->application->fresh()->exported_at)->not->toBeNull();
});

test('the package zip holds the files the mentee uploaded and the essay as .docx, never a .txt summary', function () {
    Storage::fake('local');
    Storage::disk('local')->put('vault/1/ijazah.pdf', 'PDF-IJAZAH');
    Storage::disk('local')->put('vault/2/lain.pdf', 'PDF-ORANG-LAIN');
    Storage::disk('local')->put('vault/1/ktp.jpg', 'JPG-KTP');
    $own = VaultDocument::query()->create(['user_id' => $this->mentee->id, 'title' => 'Ijazah', 'path' => 'vault/1/ijazah.pdf', 'original_name' => 'ijazah.pdf', 'mime' => 'application/pdf', 'size_kb' => 1]);
    $foreign = VaultDocument::query()->create(['user_id' => User::factory()->create()->id, 'title' => 'Lain', 'path' => 'vault/2/lain.pdf', 'original_name' => 'lain.pdf', 'mime' => 'application/pdf', 'size_kb' => 1]);
    VaultDocument::query()->create(['user_id' => $this->mentee->id, 'title' => 'KTP', 'path' => 'vault/1/ktp.jpg', 'original_name' => 'ktp.jpg', 'mime' => 'image/jpeg', 'size_kb' => 1]);
    ChecklistItem::query()->create(['scholarship_application_id' => $this->application->id, 'label' => 'Ijazah / SKL', 'is_done' => true, 'vault_document_id' => $own->id, 'position' => 1]);
    ChecklistItem::query()->create(['scholarship_application_id' => $this->application->id, 'label' => 'Bukan miliknya', 'is_done' => true, 'vault_document_id' => $foreign->id, 'position' => 2]);

    $zip_file = app(PackageExportServiceInterface::class)->zip($this->application, ['Esai' => "Paragraf satu\nParagraf dua\n", 'Kosong' => '']);
    $zip = new ZipArchive;
    $zip->open($zip_file['path']);
    $names = collect(range(0, $zip->numFiles - 1))->map(fn (int $i): string => (string) $zip->getNameIndex($i))->all();

    expect($zip_file['files'])->toBe(2)
        ->and($names)->toBe(['Esai.docx', 'Berkas/01 - Ijazah SKL.pdf', 'Berkas lain/KTP.jpg'])
        ->and($zip->getFromName('Berkas/01 - Ijazah SKL.pdf'))->toBe('PDF-IJAZAH')
        ->and(collect($names)->contains(fn (string $name): bool => str_ends_with($name, '.txt')))->toBeFalse();

    $zip->close();
    unlink($zip_file['path']);
});
