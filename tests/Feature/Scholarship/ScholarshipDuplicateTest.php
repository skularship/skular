<?php

use App\Contracts\ScholarshipDuplicateServiceInterface;
use App\Enums\EducationLevel;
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
    $stays = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Cendekia', 'level' => EducationLevel::S1, 'status' => ScholarshipStatus::Active, 'closing_date' => now()->addMonth()]);
    $copy = Scholarship::factory()->create(['scholarship_name' => 'Beasiswa Cendekia Kopi', 'level' => EducationLevel::S1, 'status' => ScholarshipStatus::Active, 'closing_date' => now()->addMonth(), 'duplicate_of_id' => $stays->id]);
    $mentee = User::factory()->profiled()->create();

    Livewire::actingAs($mentee)->test(Index::class)
        ->assertSee('Beasiswa Cendekia')
        ->assertDontSee('Beasiswa Cendekia Kopi');

    $this->actingAs($mentee)->get(route('scholarships.show', $copy))->assertRedirect(route('scholarships.show', $stays));
});
