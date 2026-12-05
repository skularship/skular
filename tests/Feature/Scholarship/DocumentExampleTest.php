<?php

use App\Contracts\DocumentExampleServiceInterface;
use App\Models\DocumentExample;
use Database\Seeders\DocumentExampleSeeder;

/**
 * Contoh berkas (revisi 2026-12-05): one shared fictional picture per kind of document, matched by checklist name.
 */
beforeEach(function () {
    (new DocumentExampleSeeder)->run();
});

test('a checklist name finds its shared example picture by whole words', function () {
    $examples = app(DocumentExampleServiceInterface::class);

    expect($examples->forName('Fotokopi KTP yang masih berlaku')['key'])->toBe('ktp')
        ->and($examples->forName('Scan Kartu Keluarga (KK)')['key'])->toBe('kartu-keluarga')
        ->and($examples->forName('Surat Keterangan Tidak Mampu')['key'])->toBe('sktm')
        ->and($examples->forName('Sertifikat IELTS/TOEFL')['key'])->toBe('sertifikat-bahasa')
        ->and($examples->forName('Rapor semester 1-5')['image_url'])->toContain('images/contoh-berkas/rapor.svg')
        ->and($examples->forName('Jaket almamater'))->toBeNull();
});

test('the seeder never overwrites a picture the team changed and keeps one row per document', function () {
    DocumentExample::query()->where('key', 'ktp')->update(['note' => 'Catatan tim']);

    (new DocumentExampleSeeder)->run();

    expect(DocumentExample::query()->where('key', 'ktp')->value('note'))->toBe('Catatan tim')
        ->and(DocumentExample::query()->count())->toBe(count(DocumentExampleSeeder::defaults()));
});

test('an inactive example is not shown', function () {
    DocumentExample::query()->where('key', 'ktp')->update(['is_active' => false]);

    expect(app(DocumentExampleServiceInterface::class)->forName('KTP'))->toBeNull();
});
