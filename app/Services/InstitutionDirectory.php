<?php

namespace App\Services;

use App\Contracts\InstitutionDirectoryInterface;

/**
 * Reads the university lists of the profiling place step from two data files: `indonesia.json` (written by the
 * Skular team, with negeri/swasta) and `world.json` (built by tools/build_world.py from the Hipo
 * university-domains-list). Both are small, so they are read once per request and searched in memory.
 */
class InstitutionDirectory implements InstitutionDirectoryInterface
{
    /**
     * {@inheritDoc}
     */
    public function search(string $country, string $query, int $limit = 8): array
    {
        $needle = self::normalise($query);
        $rows = $this->rows($country);

        if ($rows === []) {
            return [];
        }

        if ($needle === '') {
            return array_slice($rows, 0, $limit);
        }

        $scored = [];

        foreach ($rows as $index => $row) {
            $name = self::normalise($row['name']);
            $short = self::normalise((string) $row['short']);
            $rank = match (true) {
                $short !== '' && $short === $needle, $name === $needle => 0,
                $short !== '' && str_starts_with($short, $needle), str_starts_with($name, $needle) => 1,
                str_contains(' '.$name, ' '.$needle) => 2,
                str_contains($name, $needle) || ($short !== '' && str_contains($short, $needle)) => 3,
                default => null,
            };

            if ($rank !== null) {
                $scored[] = [$rank, $index, $row];
            }
        }

        usort($scored, fn (array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]);

        return array_map(fn (array $item): array => $item[2], array_slice($scored, 0, $limit));
    }

    /**
     * {@inheritDoc}
     */
    public function find(string $country, string $name): ?array
    {
        $needle = self::normalise($name);

        if ($needle === '') {
            return null;
        }

        foreach ($this->rows($country) as $row) {
            if (self::normalise($row['name']) === $needle || ($row['short'] !== null && self::normalise($row['short']) === $needle)) {
                return $row;
            }
        }

        return null;
    }

    /**
     * {@inheritDoc}
     */
    public function hasList(string $country): bool
    {
        return $this->rows($country) !== [];
    }

    /**
     * Universities of one country, in file order.
     *
     * @return list<array{name: string, short: string|null, ownership: string|null}>
     */
    private function rows(string $country): array
    {
        return $this->all()[$country] ?? [];
    }

    /**
     * Every listed university by country, read once per request.
     *
     * @return array<string, list<array{name: string, short: string|null, ownership: string|null}>>
     */
    private function all(): array
    {
        return once(function (): array {
            $lists = [];
            $home = (string) config('regions.home_country', 'Indonesia');
            $indonesia = json_decode((string) @file_get_contents(database_path('data/institutions/indonesia.json')), true);

            foreach ((array) (is_array($indonesia) ? ($indonesia['institutions'] ?? []) : []) as $row) {
                if (is_array($row) && is_string($row['name'] ?? null) && ($row['kind'] ?? 'university') === 'university') {
                    $lists[$home][] = [
                        'name' => $row['name'],
                        'short' => is_string($row['short'] ?? null) ? $row['short'] : null,
                        'ownership' => in_array($row['ownership'] ?? null, ['negeri', 'swasta'], true) ? $row['ownership'] : null,
                    ];
                }
            }

            $world = json_decode((string) @file_get_contents(database_path('data/institutions/world.json')), true);

            foreach ((array) (is_array($world) ? ($world['countries'] ?? []) : []) as $country => $names) {
                foreach ((array) $names as $name) {
                    if (is_string($name)) {
                        $lists[(string) $country][] = ['name' => $name, 'short' => null, 'ownership' => null];
                    }
                }
            }

            return $lists;
        });
    }

    /**
     * Lower case, without punctuation or repeated spaces, for comparing names.
     */
    private static function normalise(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = (string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value);

        return trim($value);
    }
}
