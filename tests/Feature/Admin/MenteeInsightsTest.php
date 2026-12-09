<?php

use App\Contracts\MenteeInsightsServiceInterface;
use App\Enums\AdminRole;
use App\Filament\Widgets\MenteeProfileInsight;
use App\Filament\Widgets\ScholarshipStepProgress;
use App\Models\Cluster;
use App\Models\Order;
use App\Models\Scholarship;
use App\Models\ScholarshipApplication;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

test('steps per scholarship count who finished each step of that scholarship, without admins', function () {
    $scholarship = Scholarship::factory()->create(['requires_essay' => false, 'requires_interview' => false, 'requires_language_test' => false]);
    [$reader, $starter] = User::factory()->count(2)->create();
    ScholarshipApplication::factory()->for($reader)->for($scholarship)->create(['requirements_read_at' => now()]);
    ScholarshipApplication::factory()->for($starter)->for($scholarship)->create();
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate(AdminRole::SuperAdmin->value, 'web'));
    ScholarshipApplication::factory()->for($admin)->for($scholarship)->create(['requirements_read_at' => now()]);

    $data = app(MenteeInsightsServiceInterface::class)->stepCompletion();
    $row = collect($data['rows'])->firstWhere('id', $scholarship->id);

    expect($data['total']['mentees'])->toBe(2)
        ->and($row['picks'])->toBe(2)
        ->and($row['cells']['syarat'])->toBe(['done' => 1, 'of' => 2])
        // No essay or interview: the story steps and the essay step do not exist for this scholarship.
        ->and($row['cells']['cerita']['of'])->toBe(0)
        ->and($row['cells']['esai']['of'])->toBe(0)
        ->and($row['stuck'])->not->toBeNull();
});

test('the mentee profile spread finds the typical mentee and the top persona with buyers', function () {
    $cluster = Cluster::factory()->create(['label' => 'Teknologi']);
    $profile = ['level' => 'S1', 'desired_level' => 'S2', 'desired_location' => 'luar_negeri', 'cluster_id' => $cluster->id, 'age' => 22, 'gpa' => '3.60', 'profile_completed_at' => now()];
    [$buyer] = User::factory()->count(3)->create($profile);
    User::factory()->create([...$profile, 'level' => 'SMA', 'desired_level' => 'S1', 'desired_location' => 'dalam_negeri', 'age' => 17]);
    User::factory()->create(['level' => null, 'profile_completed_at' => null]);
    Order::factory()->for($buyer)->paid()->create();

    $data = app(MenteeInsightsServiceInterface::class)->profiles();
    $typical = collect($data['typical'])->keyBy('label');

    expect($data['mentees'])->toBe(5)
        ->and($data['profiled'])->toBe(4)
        ->and($typical['Jenjang sekarang']['value'])->toBe('S1')
        ->and($typical['Mau lanjut ke']['pct'])->toBe(75)
        ->and($data['personas'][0])->toMatchArray(['label' => 'S1 → S2 · Luar Negeri · Teknologi', 'count' => 3, 'pct' => 75, 'buyers_pct' => 33])
        ->and(collect($data['groups'])->firstWhere('key', 'gpa')['rows'][0]['label'])->toBe('3,50-3,74');
});

test('both insight widgets render for the Super Admin', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate(AdminRole::SuperAdmin->value, 'web'));
    ScholarshipApplication::factory()->for(User::factory()->create(['profile_completed_at' => now(), 'level' => 'S1']))->create();

    Livewire::actingAs($admin)->test(ScholarshipStepProgress::class)->assertOk()->assertSee('Langkah per beasiswa');
    Livewire::actingAs($admin)->test(MenteeProfileInsight::class)->assertOk()->assertSee('Mentee paling umum');
});
