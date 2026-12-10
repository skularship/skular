<?php

namespace App\Services;

use App\Contracts\ScholarshipDuplicateServiceInterface;
use App\Enums\ScholarshipKnowledge;
use App\Enums\ScholarshipStatus;
use App\Models\Scholarship;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Keputusan Farhan 2026-12-08 ("ada beberapa beasiswa yang double"): two rows of the same jenjang are one scholarship
 * when their names match once normalised (case, "beasiswa", years, punctuation) or they point to the same official
 * page. The row that stays is the one mentees use most (then team-learned, checked, oldest); the others get
 * duplicate_of_id and disappear from every mentee list, while mentees who already picked one keep it (aturan 9).
 * Runs after every nightly research batch (`scholarships:research`) and from `scholarships:dedupe`.
 */
class ScholarshipDuplicateService implements ScholarshipDuplicateServiceInterface
{
    /**
     * Words that say nothing about which scholarship it is.
     *
     * @var list<string>
     */
    private const FILLER = ['beasiswa', 'scholarship', 'scholarships', 'program', 'the', 'dan', 'and', 'tahun', 'batch', 'periode', 'gelombang'];

    /**
     * {@inheritDoc}
     */
    public function markAll(bool $force = false): array
    {
        $rows = Scholarship::query()
            ->withCount('applications')
            ->orderBy('id')
            ->get(['id', 'scholarship_name', 'level', 'link', 'status', 'knowledge_status', 'eligibility_checked_at', 'duplicate_of_id', 'not_duplicate']);

        // Only rows mentees can see take part: a draft or archived row must never become the row that stays, or the
        // live scholarship would vanish. A row the team marked "Bukan duplikat" is out of every group (it and its
        // look-alike both stay), unless $force.
        $groups = $this->groups($rows->filter(fn (Scholarship $row): bool => $this->takesPart($row, $force))->values());
        $target = [];

        foreach ($groups as $group) {
            $canonical = $this->pick($group);

            foreach ($group as $row) {
                if ($row->id !== $canonical->id) {
                    $target[$row->id] = $canonical->id;
                }
            }
        }

        $marked = 0;
        $changed = false;

        // Every row ends up exactly as this run says: stale marks (renamed rows, a row that left its group, a row whose
        // canonical went to draft) are cleared, so a scholarship is never hidden behind a row mentees cannot open.
        foreach ($rows as $row) {
            $wanted = $target[$row->id] ?? null;

            if ($row->duplicate_of_id === $wanted) {
                continue;
            }

            $row->forceFill(['duplicate_of_id' => $wanted])->saveQuietly();
            $changed = true;

            if ($wanted !== null) {
                $marked++;
            }
        }

        if ($changed) {
            // saveQuietly skips the model hooks, so the content cache is refreshed here once.
            ContentCache::bump();
            Log::info('Scholarship duplicates marked', ['groups' => count($groups), 'marked' => $marked]);
        }

        return ['groups' => count($groups), 'marked' => $marked];
    }

    /**
     * {@inheritDoc}
     */
    public function canonicalFor(Scholarship $scholarship): ?Scholarship
    {
        $name = $this->nameKey($scholarship->scholarship_name);
        $link = $this->linkKey($scholarship->link);

        $rows = Scholarship::query()
            ->withCount('applications')
            ->where('level', $scholarship->level)
            ->get(['id', 'scholarship_name', 'level', 'link', 'status', 'knowledge_status', 'eligibility_checked_at', 'duplicate_of_id', 'not_duplicate'])
            ->filter(fn (Scholarship $row): bool => $this->takesPart($row, false)
                && ($this->nameKey($row->scholarship_name) === $name || ($link !== null && $this->linkKey($row->link) === $link)));

        if ($rows->count() < 2) {
            return null;
        }

        $canonical = $this->pick(array_values($rows->all()));

        return $canonical->id === $scholarship->id ? null : $canonical;
    }

    /**
     * {@inheritDoc}
     */
    public function nameKey(string $name): string
    {
        $text = mb_strtolower($name);
        // "(S1)", "2026/2027", "Tahun 2025" say nothing about which scholarship it is.
        $text = (string) preg_replace('/\((?:[^)]*)\)/u', ' ', $text);
        $text = (string) preg_replace('/\b(19|20)\d{2}\b/u', ' ', $text);
        $text = (string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);
        $words = array_values(array_filter(
            explode(' ', $text),
            fn (string $word): bool => $word !== '' && ! in_array($word, self::FILLER, true),
        ));

        return implode(' ', $words);
    }

    /**
     * {@inheritDoc}
     */
    public function linkKey(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $host = strtolower((string) parse_url(trim($url), PHP_URL_HOST));
        $host = (string) preg_replace('/^www\./', '', $host);
        $path = rtrim(strtolower((string) parse_url(trim($url), PHP_URL_PATH)), '/');

        // A bare home page of a big site (e.g. kemdikbud.go.id) is shared by many scholarships: not a key.
        if ($host === '' || $path === '') {
            return null;
        }

        return $host.$path;
    }

    /**
     * Whether a row takes part in duplicate groups: mentee-facing (active or closed) and not marked "Bukan duplikat".
     */
    private function takesPart(Scholarship $row, bool $force): bool
    {
        return in_array($row->status, ScholarshipStatus::publiclyVisible(), true) && ($force || ! $row->not_duplicate);
    }

    /**
     * Group rows of the same jenjang that share a name key or a link key (union of both, transitively).
     *
     * @param  Collection<int, Scholarship>  $rows
     * @return list<list<Scholarship>> Only groups of two or more.
     */
    private function groups(Collection $rows): array
    {
        $parent = [];
        $find = function (int $id) use (&$parent, &$find): int {
            if (($parent[$id] ?? $id) === $id) {
                return $id;
            }

            return $parent[$id] = $find($parent[$id]);
        };
        $first_by_key = [];

        foreach ($rows as $row) {
            $parent[$row->id] = $row->id;
            $level = $row->level->value;
            $keys = array_filter([
                'n:'.$level.':'.$this->nameKey($row->scholarship_name),
                ($link = $this->linkKey($row->link)) === null ? null : 'l:'.$level.':'.$link,
            ], fn (?string $key): bool => $key !== null && ! str_ends_with($key, ':'));

            foreach ($keys as $key) {
                if (isset($first_by_key[$key])) {
                    $parent[$find($row->id)] = $find($first_by_key[$key]);
                } else {
                    $first_by_key[$key] = $row->id;
                }
            }
        }

        $groups = [];

        foreach ($rows as $row) {
            $groups[$find($row->id)][] = $row;
        }

        return array_values(array_filter($groups, fn (array $group): bool => count($group) > 1));
    }

    /**
     * The row that stays: most mentee picks, then learned by the team, then checked, then the oldest.
     *
     * @param  list<Scholarship>  $group
     */
    private function pick(array $group): Scholarship
    {
        usort($group, fn (Scholarship $a, Scholarship $b): int => [
            -(int) ($a->applications_count ?? 0),
            $a->knowledge_status === ScholarshipKnowledge::Learned ? 0 : 1,
            $a->eligibility_checked_at === null ? 1 : 0,
            $a->id,
        ] <=> [
            -(int) ($b->applications_count ?? 0),
            $b->knowledge_status === ScholarshipKnowledge::Learned ? 0 : 1,
            $b->eligibility_checked_at === null ? 1 : 0,
            $b->id,
        ]);

        return $group[0];
    }
}
