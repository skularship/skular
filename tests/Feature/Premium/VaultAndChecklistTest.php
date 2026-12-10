<?php

use App\Contracts\VaultServiceInterface;
use App\Exceptions\VaultException;
use App\Livewire\Checklist\Show as ChecklistShow;
use App\Livewire\Track\Berkas;
use App\Livewire\Vault\Index as VaultIndex;
use App\Models\ChecklistItem;
use App\Models\ScholarshipApplication;
use App\Models\Subscription;
use App\Models\User;
use App\Models\VaultDocument;
use Database\Factories\ScholarshipFactory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    config(['pricing.enabled' => true]);
    Storage::fake('local');
});

/**
 * Create a mentee with an active Pro plan.
 */
function proUser(): User
{
    $user = User::factory()->create();
    Subscription::query()->create(['user_id' => $user->id, 'plan' => 'pro_12bln', 'active_until' => now()->addMonth()]);

    return $user->fresh();
}

test('while Premium is off the vault, checklist and download do not exist', function () {
    config(['pricing.enabled' => false]);
    $user = User::factory()->create();
    $application = ScholarshipApplication::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)->get(route('vault.index'))->assertNotFound();
    $this->actingAs($user)->get(route('checklist.show', $application))->assertNotFound();
});

test('a Gratis mentee stores 3 berkas free, then sees the vault locked (keputusan Farhan 2026-12-08, B)', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('vault.index'))->assertOk()
        ->assertSee('vault-free-left', false)
        ->assertSee('Gratis 3 lagi')
        ->assertDontSee('vault-locked', false);

    foreach (['Transkrip', 'KTP', 'CV'] as $title) {
        Livewire::actingAs($user)->test(VaultIndex::class)
            ->set('title', $title)
            ->set('file', UploadedFile::fake()->create(mb_strtolower($title).'.pdf', 100, 'application/pdf'))
            ->call('save')
            ->assertHasNoErrors();
    }

    Livewire::actingAs($user)->test(VaultIndex::class)
        ->assertSeeHtml('data-test="vault-locked"')
        ->assertSee('Jatah 3 berkas gratismu sudah kepakai')
        ->set('title', 'Ijazah')
        ->set('file', UploadedFile::fake()->create('ijazah.pdf', 100, 'application/pdf'))
        ->call('save')
        ->assertHasErrors('file');

    expect(VaultDocument::query()->where('user_id', $user->id)->count())->toBe(3);

    // With no free slots configured, Setoran Berkas is Pro only again.
    config(['plans.free.vault_files' => 0]);
    $other = User::factory()->create();
    Livewire::actingAs($other)->test(VaultIndex::class)
        ->assertSeeHtml('data-test="vault-locked"')
        ->set('title', 'KTP')
        ->set('file', UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf'))
        ->call('save')
        ->assertHasErrors('file');
});

test('a Pro mentee uploads to the private disk and downloads their own file', function () {
    $user = proUser();

    Livewire::actingAs($user)->test(VaultIndex::class)
        ->set('title', 'Transkrip semester 5')
        ->set('file', UploadedFile::fake()->create('transkrip.pdf', 100, 'application/pdf'))
        ->call('save')
        ->assertHasNoErrors();

    $document = VaultDocument::query()->first();
    Storage::disk('local')->assertExists($document->path);
    expect($document->user_id)->toBe($user->id)->and($document->size_kb)->toBe(100);

    $this->actingAs($user)->get(route('vault.download', $document))->assertOk()->assertDownload('transkrip.pdf');
});

test('nobody else can download or delete someone elses document', function () {
    $owner = proUser();
    $document = VaultDocument::query()->create([
        'user_id' => $owner->id, 'title' => 'KTP', 'path' => 'vault/1/ktp.pdf', 'original_name' => 'ktp.pdf', 'size_kb' => 10,
    ]);
    Storage::disk('local')->put($document->path, 'x');
    $other = proUser();

    $this->actingAs($other)->get(route('vault.download', $document))->assertNotFound();

    Livewire::actingAs($other)->test(VaultIndex::class)->call('delete', $document->id)->assertNotFound();
    expect(VaultDocument::query()->count())->toBe(1);
});

test('wrong file types and files over the size limit are refused', function () {
    $user = proUser();

    Livewire::actingAs($user)->test(VaultIndex::class)
        ->set('title', 'Skrip')
        ->set('file', UploadedFile::fake()->create('virus.exe', 10))
        ->call('save')
        ->assertHasErrors('file');

    Livewire::actingAs($user)->test(VaultIndex::class)
        ->set('title', 'Besar')
        ->set('file', UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf'))
        ->call('save')
        ->assertHasErrors('file');
});

test('the vault stops at the configured number of files', function () {
    config(['plans.vault.max_files' => 1]);
    $user = proUser();

    Livewire::actingAs($user)->test(VaultIndex::class)
        ->set('title', 'Satu')->set('file', UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'))->call('save')
        ->set('title', 'Dua')->set('file', UploadedFile::fake()->create('b.pdf', 10, 'application/pdf'))->call('save')
        ->assertHasErrors('file');

    expect(VaultDocument::query()->count())->toBe(1);
});

test('after Pro ends the mentee keeps the files and can still delete them, uploads follow the Gratis slots', function () {
    $user = proUser();
    $document = VaultDocument::query()->create([
        'user_id' => $user->id, 'title' => 'CV', 'path' => 'vault/1/cv.pdf', 'original_name' => 'cv.pdf', 'size_kb' => 10,
    ]);
    foreach (['KTP', 'KK'] as $title) {
        VaultDocument::query()->create(['user_id' => $user->id, 'title' => $title, 'path' => "vault/1/{$title}.pdf", 'original_name' => "{$title}.pdf", 'size_kb' => 10]);
    }
    Storage::disk('local')->put($document->path, 'x');
    Subscription::query()->where('user_id', $user->id)->update(['active_until' => now()->subDay()]);

    $this->actingAs($user->fresh())->get(route('vault.download', $document))->assertOk();

    expect(fn () => app(VaultServiceInterface::class)->store($user->fresh(), UploadedFile::fake()->create('b.pdf', 10, 'application/pdf'), 'B'))
        ->toThrow(VaultException::class);

    Livewire::actingAs($user->fresh())->test(VaultIndex::class)->call('delete', $document->id);
    expect(VaultDocument::query()->count())->toBe(2);
    Storage::disk('local')->assertMissing($document->path);
});

test('the checklist is created once from defaults and adds SKTM only when the scholarship requires it', function () {
    $user = proUser();
    $application = ScholarshipApplication::factory()->create(['user_id' => $user->id]);

    Livewire::actingAs($user)->test(ChecklistShow::class, ['application' => $application]);
    Livewire::actingAs($user)->test(ChecklistShow::class, ['application' => $application]);

    $without = $application->checklistItems()->count();
    expect($without)->toBe(6);

    $sktm = ScholarshipApplication::factory()->create([
        'user_id' => $user->id,
        'scholarship_id' => ScholarshipFactory::new()->requiringSktm()->create()->id,
    ]);
    Livewire::actingAs($user)->test(ChecklistShow::class, ['application' => $sktm]);

    expect($sktm->checklistItems()->count())->toBe(7);
});

test('a Pro mentee ticks, adds, attaches a vault file to, and removes checklist items', function () {
    $user = proUser();
    $application = ScholarshipApplication::factory()->create(['user_id' => $user->id]);
    $document = VaultDocument::query()->create([
        'user_id' => $user->id, 'title' => 'CV', 'path' => 'vault/1/cv.pdf', 'original_name' => 'cv.pdf', 'size_kb' => 10,
    ]);

    $component = Livewire::actingAs($user)->test(ChecklistShow::class, ['application' => $application]);
    $item = $application->checklistItems()->first();

    $component->call('toggle', $item->id);
    expect($item->fresh()->is_done)->toBeTrue();

    $component->call('attach', $item->id, $document->id);
    expect($item->fresh()->vault_document_id)->toBe($document->id);

    $component->set('new_label', 'Portofolio')->call('add')->assertHasNoErrors();
    expect($application->checklistItems()->where('label', 'Portofolio')->exists())->toBeTrue();

    $component->call('remove', $item->id);
    expect(ChecklistItem::query()->whereKey($item->id)->exists())->toBeFalse();
});

test('a checklist cannot use or be opened with someone elses data', function () {
    $user = proUser();
    $mine = ScholarshipApplication::factory()->create(['user_id' => $user->id]);
    $theirs = ScholarshipApplication::factory()->create();
    $strangers_document = VaultDocument::query()->create([
        'user_id' => $theirs->user_id, 'title' => 'X', 'path' => 'vault/9/x.pdf', 'original_name' => 'x.pdf', 'size_kb' => 1,
    ]);

    $this->actingAs($user)->get(route('checklist.show', $theirs))->assertNotFound();

    $component = Livewire::actingAs($user)->test(ChecklistShow::class, ['application' => $mine]);
    $item = $mine->checklistItems()->first();
    $component->call('attach', $item->id, $strangers_document->id)->assertNotFound();
});

test('a Gratis mentee sees the checklist locked and cannot change it', function () {
    $user = User::factory()->create();
    $application = ScholarshipApplication::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)->get(route('checklist.show', $application))->assertOk()
        ->assertSee('checklist-locked', false);

    Livewire::actingAs($user)->test(ChecklistShow::class, ['application' => $application])
        ->set('new_label', 'Apa saja')->call('add')->assertForbidden();

    expect($application->checklistItems()->count())->toBe(0);
});

test('the berkas list and ticks are free, samples are Pro, Taruh di Skular is free for 3 berkas', function () {
    $free = User::factory()->profiled()->create();
    $free_application = ScholarshipApplication::factory()->primary()->create(['user_id' => $free->id]);
    $item = $free_application->checklistItems()->create(['label' => 'Ijazah', 'is_done' => false, 'position' => 1]);

    Livewire::actingAs($free)->test(Berkas::class, ['application' => $free_application])
        ->assertSee('Ijazah')
        ->assertSee('Contoh & format tiap berkas ada di Pro')
        ->assertSee('Buka beasiswa ini saja')
        ->assertSeeHtml('data-test="upload-berkas"')
        ->assertSee('Gratis 3 lagi')
        ->assertDontSeeHtml('data-test="keep-skular-pro"')
        ->call('keepOwn', $item->id)
        ->assertDispatched('daftar-refresh')
        ->assertSeeHtml('data-test="berkas-kept-own"');

    expect($item->fresh())->is_done->toBeTrue()->kept_in->toBe('sendiri');

    $pro = proUser();
    $pro_application = ScholarshipApplication::factory()->primary()->create(['user_id' => $pro->id]);
    $pro_application->checklistItems()->create(['label' => 'Ijazah', 'is_done' => false, 'position' => 1]);

    Livewire::actingAs($pro)->test(Berkas::class, ['application' => $pro_application])
        ->assertSeeHtml('data-test="upload-berkas"')
        ->assertDontSeeHtml('data-test="keep-skular-free"')
        ->assertDontSeeHtml('data-test="keep-skular-pro"')
        ->assertDontSee('Contoh & format tiap berkas ada di Pro');
});

test('a Gratis mentee puts 3 berkas in Skular from Daftar, the 4th asks for Pro, reuse stays free', function () {
    $free = User::factory()->profiled()->create();
    $application = ScholarshipApplication::factory()->primary()->create(['user_id' => $free->id]);
    $items = collect(['KTP', 'KK', 'Ijazah', 'Transkrip'])->map(fn (string $label, int $position) => $application->checklistItems()->create(['label' => $label, 'is_done' => false, 'position' => $position]));

    foreach ($items->take(3) as $item) {
        Livewire::actingAs($free)->test(Berkas::class, ['application' => $application])
            ->set('upload', UploadedFile::fake()->create('berkas.pdf', 50, 'application/pdf'))
            ->call('storeUpload', $item->id)
            ->assertHasNoErrors();
    }

    $last = $items->last();
    $component = Livewire::actingAs($free)->test(Berkas::class, ['application' => $application])
        ->assertSeeHtml('data-test="keep-skular-pro"')
        ->assertDontSeeHtml('data-test="upload-berkas"')
        ->set('upload', UploadedFile::fake()->create('transkrip.pdf', 50, 'application/pdf'))
        ->call('storeUpload', $last->id)
        ->assertHasErrors('upload');

    expect(VaultDocument::query()->where('user_id', $free->id)->count())->toBe(3)
        ->and($last->fresh()->is_done)->toBeFalse();

    // Reusing a stored berkas on the next scholarship costs no slot.
    $ktp = VaultDocument::query()->where('user_id', $free->id)->where('title', 'KTP')->sole();
    $next = ScholarshipApplication::factory()->create(['user_id' => $free->id]);
    $next_ktp = $next->checklistItems()->create(['label' => 'Scan KTP', 'is_done' => false, 'position' => 1]);

    Livewire::actingAs($free)->test(Berkas::class, ['application' => $next])
        ->assertSeeHtml('data-test="use-document"')
        ->call('useDocument', $next_ktp->id, $ktp->id);

    expect($next_ktp->fresh())->kept_in->toBe('skular')->vault_document_id->toBe($ktp->id);
});

test('a berkas put in Skular lands in Setoran Berkas and is offered again on the next scholarship (2026-12-08)', function () {
    $pro = proUser();
    $first = ScholarshipApplication::factory()->primary()->create(['user_id' => $pro->id]);
    $ktp = $first->checklistItems()->create(['label' => 'KTP', 'is_done' => false, 'position' => 1]);

    Livewire::actingAs($pro)->test(Berkas::class, ['application' => $first])
        ->set('upload', UploadedFile::fake()->create('ktp.pdf', 120, 'application/pdf'))
        ->call('storeUpload', $ktp->id)
        ->assertHasNoErrors()
        ->assertDispatched('daftar-refresh')
        ->assertSeeHtml('data-test="berkas-kept-skular"');

    $document = VaultDocument::query()->where('user_id', $pro->id)->sole();

    expect($document->title)->toBe('KTP')
        ->and($ktp->fresh())->kept_in->toBe('skular')->vault_document_id->toBe($document->id);
    Storage::disk('local')->assertExists($document->path);

    // The next scholarship offers the same document, one tap.
    $second = ScholarshipApplication::factory()->create(['user_id' => $pro->id]);
    $next_ktp = $second->checklistItems()->create(['label' => 'Scan KTP', 'is_done' => false, 'position' => 1]);
    // Same label on another scholarship is already ready; this one has another label, so it asks.
    Livewire::actingAs($pro)->test(Berkas::class, ['application' => $second])
        ->assertSeeHtml('data-test="use-document"')
        ->call('useDocument', $next_ktp->id, $document->id)
        ->call('toggleItem', $next_ktp->id);

    // Unticking detaches the document but keeps it in Setoran Berkas.
    expect($next_ktp->fresh())->is_done->toBeFalse()->kept_in->toBeNull()->vault_document_id->toBeNull()
        ->and(VaultDocument::query()->whereKey($document->id)->exists())->toBeTrue();

    // Someone else's document is never attached.
    $foreign = VaultDocument::query()->create(['user_id' => User::factory()->create()->id, 'title' => 'KTP', 'path' => 'vault/x/ktp.pdf', 'original_name' => 'ktp.pdf', 'mime' => 'application/pdf', 'size_kb' => 1]);
    Livewire::actingAs($pro)->test(Berkas::class, ['application' => $second])
        ->call('useDocument', $next_ktp->id, $foreign->id)
        ->assertNotFound();
});
