<?php

use App\Contracts\CuratedScholarshipServiceInterface;
use App\Contracts\ScholarshipQualityServiceInterface;
use App\Enums\DoubleFunding;
use App\Models\Scholarship;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

/**
 * Permintaan Farhan 2026-12-11: fill the new destination country, double funding and disability lane columns from
 * database/data/scholarships/curated.json. Only these three columns are written, so nothing else the team changed on
 * a row is re-applied; rows an admin rated (quality_source admin) are left alone.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Test databases have none of these rows; the installer itself is covered by CuratedScholarshipTest.
        if (app()->runningUnitTests()) {
            return;
        }

        $curated = app(CuratedScholarshipServiceInterface::class);
        $written = 0;

        foreach ($curated->entries() as $entry) {
            $fields = (array) ($entry['fields'] ?? []);
            $updates = array_filter([
                'destination_countries' => isset($fields['destination_countries']) ? (Scholarship::knownCountries((array) $fields['destination_countries']) ?: null) : null,
                'double_funding' => isset($fields['double_funding']) ? DoubleFunding::tryFrom((string) $fields['double_funding']) : null,
                'disability_lane' => ($fields['disability_lane'] ?? false) === true ? true : null,
            ], fn (mixed $value): bool => $value !== null);

            if ($updates === []) {
                continue;
            }

            // Exact names only for the rules (a row matched by meaning, e.g. "LPDP (Beasiswa Indonesia Bangkit)", may be
            // another scheme with other rules); the country also goes to rows of the same programme matched by meaning.
            $exact_ids = $curated->candidates($entry)->pluck('id')->all();
            $rows = $curated->candidates($entry);

            foreach ($curated->plan($entry) as $level_plan) {
                if ($level_plan['action'] === 'update') {
                    $rows = $rows->merge($level_plan['rows']);
                }
            }

            foreach ($rows->unique('id') as $scholarship) {
                $row_updates = in_array($scholarship->id, $exact_ids, true)
                    ? $updates
                    : array_intersect_key($updates, ['destination_countries' => true]);

                if ($row_updates === [] || $scholarship->quality_source === ScholarshipQualityServiceInterface::SOURCE_ADMIN) {
                    continue;
                }

                $scholarship->forceFill($row_updates)->save();
                $written++;
            }
        }

        Log::info('curated destination/double funding/disability: '.$written.' rows');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The columns are dropped by the schema migration.
    }
};
