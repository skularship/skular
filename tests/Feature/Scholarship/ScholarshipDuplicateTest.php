<?php

use App\Contracts\ScholarshipDuplicateServiceInterface;
use App\Enums\EducationLevel;
use App\Enums\LocationScope;
use App\Enums\ScholarshipStatus;
use App\Livewire\Scholarships\Index;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Livewire\Livewire;

test('rows of the same jenjang with the same normalised name or official page are marked, never deleted', function () {
    $first = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Garuda 2026', 'level' => EducationLevel::S2, 'link' => 'https://garuda.example.id/program/']);
    $second = Scholarship::factory()->create(['scholarship_name' => 'GARUDA (S2)', 'level' => EducationLevel::S2, 'link' => 'https://other.example.id/a']);
    $same_page = Scholarship::factory()->create(['scholarship_name' => 'Program Garuda Pascasarjana', 'level' => EducationLevel::S2, 'link' => 'http://www.garuda.example.id/program']);
    $other_level = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Garuda', 'level' => EducationLevel::S3, 'link' => 'https://garuda.example.id/program']);
    ScholarshipApplication::factory()->create(['scholarship_id' => $second->id]);

    $result = app(ScholarshipDuplicateServiceInterface::class)->markAll();

    expect($result)->toBe(['groups' => 1, 'marked' => 2])
        ->and($second->refresh()->duplicate_of_id)->toBeNull()
        ->and($first->refresh()->duplicate_of_id)->toBe($second->id)
        ->and($same_page->refresh()->duplicate_of_id)->toBe($second->id)
        ->and($other_level->refresh()->duplicate_of_id)->toBeNull()
        ->and(Scholarship::query()->count())->toBe(4);
});

test('a row the team marked as not a duplicate is not marked again', function () {
    Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Nusantara', 'level' => EducationLevel::S1]);
    $kept = Scholarship::factory()->create(['scholarship_name' => 'Nusantara', 'level' => EducationLevel::S1, 'not_duplicate' => true]);

    app(ScholarshipDuplicateServiceInterface::class)->markAll();

    expect($kept->refresh()->duplicate_of_id)->toBeNull();
});

test('mentees do not see a duplicate in the list and its page opens the row that stays', function () {
    // Abroad, like the profiled mentee's destination, so the profile filters keep both rows in the list.
    $stays = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Cendekia', 'level' => EducationLevel::S1, 'scope' => LocationScope::LuarNegeri, 'status' => ScholarshipStatus::Active, 'closing_date' => now()->addMonth()]);
    $copy = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Cendekia Kopi', 'level' => EducationLevel::S1, 'scope' => LocationScope::LuarNegeri, 'status' => ScholarshipStatus::Active, 'closing_date' => now()->addMonth(), 'duplicate_of_id' => $stays->id]);
    $mentee = User::factory()->profiled()->create();

    Livewire::actingAs($mentee)->test(Index::class)
        ->assertSee('Beasiswa Cendekia')
        ->assertDontSee('Beasiswa Cendekia Kopi');

    $this->actingAs($mentee)->get(route('scholarships.show', $copy))->assertRedirect(route('scholarships.show', $stays));
});

test('a draft row never becomes the row that stays, so the live scholarship stays visible', function () {
    $draft = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Mandiri', 'level' => EducationLevel::S1, 'status' => ScholarshipStatus::Draft]);
    ScholarshipApplication::factory()->count(2)->create(['scholarship_id' => $draft->id]);
    $live = Scholarship::factory()->create(['scholarship_name' => 'Mandiri', 'level' => EducationLevel::S1]);

    app(ScholarshipDuplicateServiceInterface::class)->markAll();

    expect($live->refresh()->duplicate_of_id)->toBeNull()
        ->and($draft->refresh()->duplicate_of_id)->toBeNull();
});

test('marks that no longer hold are cleared', function () {
    $stays = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Prestasi', 'level' => EducationLevel::S1]);
    $renamed = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Riset Laut', 'level' => EducationLevel::S1, 'duplicate_of_id' => $stays->id]);
    $behind_draft = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Unggul', 'level' => EducationLevel::S1]);
    $draft = Scholarship::factory()->create(['scholarship_name' => 'Unggul', 'level' => EducationLevel::S1, 'status' => ScholarshipStatus::Draft]);
    $behind_draft->forceFill(['duplicate_of_id' => $draft->id])->saveQuietly();

    app(ScholarshipDuplicateServiceInterface::class)->markAll();

    expect($renamed->refresh()->duplicate_of_id)->toBeNull()
        ->and($behind_draft->refresh()->duplicate_of_id)->toBeNull();
});

test('a duplicate whose row that stays went to draft opens itself instead of a page mentees cannot see', function () {
    $draft = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Bintang', 'level' => EducationLevel::S1, 'status' => ScholarshipStatus::Draft]);
    $copy = Scholarship::factory()->create(['scholarship_name' => 'Bintang', 'level' => EducationLevel::S1, 'duplicate_of_id' => $draft->id]);

    $this->actingAs(User::factory()->profiled()->create())->get(route('scholarships.show', $copy))->assertOk();
});
