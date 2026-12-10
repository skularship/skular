<?php

use App\Enums\EducationLevel;
use App\Enums\LocationScope;
use App\Enums\ScholarshipStatus;
use App\Livewire\Scholarships\Index;
use App\Models\Scholarship;
use App\Models\User;
use Livewire\Livewire;

test('all scholarships list what is open now first, then what opens soonest', function () {
    $make = fn (string $name, array $dates): Scholarship => Scholarship::factory()->create([
        'scholarship_name' => $name,
        'status' => ScholarshipStatus::Active,
        'opening_date' => null,
        'closing_date' => null,
        'usual_open_month' => null,
        ...$dates,
    ]);

    $make('Zeta Tanpa Info', []);
    $make('Gamma Buka Bulan Depan', ['opening_date' => now()->addMonth()->toDateString(), 'closing_date' => now()->addMonths(2)->toDateString()]);
    $make('Alfa Buka Lama', ['opening_date' => now()->subMonth()->toDateString(), 'closing_date' => now()->addMonths(3)->toDateString()]);
    $make('Beta Buka Tutup Segera', ['opening_date' => now()->subWeek()->toDateString(), 'closing_date' => now()->addWeek()->toDateString()]);
    $make('Delta Buka Minggu Depan', ['opening_date' => now()->addWeek()->toDateString(), 'closing_date' => now()->addMonths(2)->toDateString()]);
    $make('Epsilon Biasanya', ['usual_open_month' => now()->addMonths(2)->month]);

    Livewire::actingAs(User::factory()->create())
        ->test(Index::class)
        ->assertSeeInOrder([
            'Beta Buka Tutup Segera',
            'Alfa Buka Lama',
            'Delta Buka Minggu Depan',
            'Gamma Buka Bulan Depan',
            'Epsilon Biasanya',
            'Zeta Tanpa Info',
        ]);
});

test('a profiled mentee sees the best match first, open ones before the rest within the same fit', function () {
    // Keputusan Farhan 2026-12-09: the Beasiswa page sorts by "Paling cocok" by default.
    $mentee = User::factory()->profiled()->create([
        'level' => EducationLevel::S1,
        'desired_location' => LocationScope::DalamNegeri,
        'gpa' => 3.2,
    ]);
    $make = fn (string $name, array $attributes): Scholarship => Scholarship::factory()->forLevel(EducationLevel::S1)->withoutRequirements()->create([
        'scholarship_name' => $name,
        'scope' => LocationScope::DalamNegeri,
        'opening_date' => null,
        'closing_date' => null,
        'usual_open_month' => null,
        ...$attributes,
    ]);

    $make('Alfa Kurang Cocok Buka', ['minimum_value' => 3.9, 'opening_date' => now()->subWeek()->toDateString(), 'closing_date' => now()->addMonth()->toDateString()]);
    $make('Beta Cocok Belum Buka', ['opening_date' => now()->addMonth()->toDateString(), 'closing_date' => now()->addMonths(2)->toDateString()]);
    $make('Gamma Cocok Buka', ['opening_date' => now()->subWeek()->toDateString(), 'closing_date' => now()->addMonth()->toDateString()]);

    $component = Livewire::actingAs($mentee)->test(Index::class)->set('show_everything', true);

    expect($component->get('sort'))->toBe('match')
        ->and(collect($component->viewData('scholarships')->items())->pluck('scholarship_name')->all())
        ->toBe(['Gamma Cocok Buka', 'Beta Cocok Belum Buka', 'Alfa Kurang Cocok Buka']);
});
