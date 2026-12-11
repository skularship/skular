<?php

namespace App\Services;

use App\Contracts\ScholarshipAudienceServiceInterface;
use App\Contracts\ScholarshipQualityServiceInterface;
use App\Enums\LocationScope;
use App\Models\Scholarship;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Fills the audience columns of scholarships outside curated.json from `database/data/scholarships/audience.json`:
 * only programmes whose country, region or campus is plain from their name and official site. Columns that already
 * hold a value are kept (the AI research or the team may know more); the scope is only set when empty or, for a row
 * the team did not check, when it contradicts the programme. `"scope": "keduanya"` clears a wrong single destination
 * of a programme that funds study at home and abroad (a null scope matches both). Afterwards every unchecked row
 * that names a destination country but still says dalam negeri is set to luar negeri. Rows an admin rated are skipped.
 */
class ScholarshipAudienceService implements ScholarshipAudienceServiceInterface
{
    /**
     * Data-file scope for a programme that funds study in Indonesia and abroad.
     */
    public const BOTH = 'keduanya';

    /**
     * @param  string  $path  Data file, empty = database/data/scholarships/audience.json.
     */
    public function __construct(private string $path = '') {}

    /**
     * {@inheritDoc}
     */
    public function apply(bool $write): array
    {
        $changed = [];
        $missing = [];

        foreach ($this->entries() as $entry) {
            $keys = array_map(fn (string $name): string => Scholarship::nameKey($name), $entry['names']);
            $rows = Scholarship::query()
                ->whereIn(DB::raw(Scholarship::NAME_KEY_SQL), $keys)
                ->orderBy('id')
                ->get();

            if ($rows->isEmpty()) {
                $missing[] = $entry['names'][0];

                continue;
            }

            foreach ($rows as $scholarship) {
                if ($scholarship->quality_source === ScholarshipQualityServiceInterface::SOURCE_ADMIN) {
                    continue;
                }

                $updates = $this->updatesFor($scholarship, $entry);

                if ($updates === []) {
                    continue;
                }

                $changed[] = ['id' => (int) $scholarship->id, 'name' => (string) $scholarship->scholarship_name, 'level' => $scholarship->level->value, 'columns' => array_keys($updates)];

                if ($write) {
                    $scholarship->forceFill($updates)->save();
                }
            }
        }

        foreach ($this->abroadContradictions() as $scholarship) {
            $changed[] = ['id' => (int) $scholarship->id, 'name' => (string) $scholarship->scholarship_name, 'level' => $scholarship->level->value, 'columns' => ['scope']];

            if ($write) {
                $scholarship->forceFill(['scope' => LocationScope::LuarNegeri])->save();
            }
        }

        return ['changed' => $changed, 'missing' => $missing];
    }

    /**
     * Unchecked rows that name a destination country abroad but say the study is in Indonesia.
     *
     * @return list<Scholarship>
     */
    private function abroadContradictions(): array
    {
        return array_values(Scholarship::query()
            ->where('scope', LocationScope::DalamNegeri->value)
            ->orderBy('id')
            ->get()
            ->filter(fn (Scholarship $scholarship): bool => $scholarship->quality_source !== ScholarshipQualityServiceInterface::SOURCE_ADMIN
                && $scholarship->eligibility_source !== 'admin'
                && array_diff(array_filter((array) $scholarship->destination_countries), [config('regions.home_country', 'Indonesia')]) !== [])
            ->all());
    }

    /**
     * The columns of one row that this entry fills.
     *
     * @param  array{names: list<string>, scope: LocationScope|null, both: bool, destination_countries: list<string>, provinces: list<string>, campuses: list<string>}  $entry
     * @return array<string, mixed>
     */
    private function updatesFor(Scholarship $scholarship, array $entry): array
    {
        $updates = [];
        $team_checked = $scholarship->eligibility_source === 'admin';

        if ($entry['both'] && ! $team_checked && $scholarship->scope?->isStudyDestination()) {
            $updates['scope'] = null;
        }

        if ($entry['scope'] !== null && ($scholarship->scope === null || (! $team_checked && $scholarship->scope !== $entry['scope']))) {
            $updates['scope'] = $entry['scope'];
        }

        foreach (['destination_countries', 'provinces', 'campuses'] as $column) {
            if ($entry[$column] !== [] && array_filter((array) $scholarship->{$column}) === []) {
                $updates[$column] = $entry[$column];
            }
        }

        return $updates;
    }

    /**
     * The cleaned entries of the data file.
     *
     * @return list<array{names: list<string>, scope: LocationScope|null, both: bool, destination_countries: list<string>, provinces: list<string>, campuses: list<string>}>
     *
     * @throws RuntimeException When the file cannot be read.
     */
    private function entries(): array
    {
        $path = $this->path !== '' ? $this->path : database_path('data/scholarships/audience.json');
        $data = json_decode((string) @file_get_contents($path), true);

        if (! is_array($data) || ! is_array($data['scholarships'] ?? null)) {
            throw new RuntimeException('File data audiens beasiswa tidak terbaca: '.$path);
        }

        $provinces = (array) config('regions.provinces', []);
        $entries = [];

        foreach ($data['scholarships'] as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $names = array_values(array_filter((array) ($entry['names'] ?? []), fn (mixed $name): bool => is_string($name) && trim($name) !== ''));

            if ($names === []) {
                continue;
            }

            $entries[] = [
                'names' => $names,
                'scope' => LocationScope::tryFrom(is_string($entry['scope'] ?? null) ? $entry['scope'] : ''),
                'both' => ($entry['scope'] ?? null) === self::BOTH,
                'destination_countries' => Scholarship::knownCountries((array) ($entry['destination_countries'] ?? [])),
                'provinces' => array_values(array_filter((array) ($entry['provinces'] ?? []), fn (mixed $province): bool => is_string($province) && in_array($province, $provinces, true))),
                'campuses' => array_values(array_filter((array) ($entry['campuses'] ?? []), fn (mixed $campus): bool => is_string($campus) && trim($campus) !== '')),
            ];
        }

        return $entries;
    }
}
