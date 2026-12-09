<?php

use App\Contracts\ProfileInsightServiceInterface;
use App\Enums\AdminRole;
use App\Enums\CampusType;
use App\Enums\EducationLevel;
use App\Enums\StudyField;
use App\Filament\Widgets\ProfileInsight;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

/**
 * Keputusan Farhan 2026-12-09: the admin sees how profiled mentees spread over the profiling answers and the most
 * common mentee shape, aggregates only, admins never counted.
 */
test('the summary counts profiled mentees only and names the most common shape first', function () {
    User::factory()->profiled()->count(3)->create(['study_field' => StudyField::Teknik, 'campus_type' => CampusType::Negeri, 'province' => 'Jawa Barat', 'gpa' => '3.60']);
    User::factory()->profiled()->create(['level' => EducationLevel::SMA, 'study_field' => StudyField::Kesehatan, 'campus_type' => CampusType::Belum, 'report_average' => '88', 'gpa' => null]);
    User::factory()->create(['profile_completed_at' => null]);
    $admin = User::factory()->profiled()->create();
    $admin->assignRole(Role::findOrCreate(AdminRole::SuperAdmin->value, 'web'));

    $summary = app(ProfileInsightServiceInterface::class)->summary();
    $groups = collect($summary['groups'])->keyBy('key');

    expect($summary['total'])->toBe(5)
        ->and($summary['profiled'])->toBe(4)
        ->and($summary['persona'][0])->toMatchArray(['count' => 3, 'percent' => 75])
        ->and($summary['persona'][0]['label'])->toContain('S1')
        ->and($groups['level']['rows'][0])->toMatchArray(['label' => 'S1', 'count' => 3])
        ->and($groups['province']['rows'][0])->toMatchArray(['label' => 'Jawa Barat', 'count' => 3])
        ->and($groups['gpa']['rows'][0])->toMatchArray(['label' => '3,50-3,74', 'count' => 3])
        ->and($groups['report_average']['rows'][0]['label'])->toBe('85-89');
});

test('only Super Admin, Co-Admin and Admin Product see the profile insight widget', function () {
    $staff = User::factory()->create(['email_verified_at' => now()]);
    $staff->assignRole(Role::findOrCreate(AdminRole::StaffDivisi->value, 'web'));
    $product = User::factory()->create(['email_verified_at' => now()]);
    $product->assignRole(Role::findOrCreate(AdminRole::AdminProduct->value, 'web'));

    $this->actingAs($staff);
    expect(ProfileInsight::canView())->toBeFalse();

    $this->actingAs($product);
    expect(ProfileInsight::canView())->toBeTrue();
    Livewire::test(ProfileInsight::class)->assertSee('Sebaran profil mentee');
});
