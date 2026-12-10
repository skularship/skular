<?php

use App\Contracts\CuratedScholarshipServiceInterface;
use App\Enums\LocationScope;
use App\Models\Scholarship;
use Illuminate\Database\Migrations\Migration;

/**
 * Revisi 2026-12-10: the hand-checked scholarships get their study destination (dalam/luar negeri) so the location
 * preference filters them correctly. Only the scope column of the curated rows is written; mentee data is untouched.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $curated = app(CuratedScholarshipServiceInterface::class);

        foreach ($curated->entries() as $entry) {
            $scope = LocationScope::tryFrom((string) ($entry['fields']['scope'] ?? ''));

            if ($scope === null || ! $scope->isStudyDestination()) {
                continue;
            }

            $curated->candidates($entry)->each(fn (Scholarship $scholarship) => $scholarship->forceFill(['scope' => $scope])->save());
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Team data on the scholarship rows; the team edits it in the admin.
    }
};
