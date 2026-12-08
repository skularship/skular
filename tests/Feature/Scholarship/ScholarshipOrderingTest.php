<?php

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
