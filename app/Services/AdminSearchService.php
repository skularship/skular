<?php

namespace App\Services;

use App\Contracts\AdminSearchServiceInterface;
use App\Contracts\SiteSettingServiceInterface;
use App\Filament\Pages\SiteSettings;
use App\Filament\Resources\Scholarships\ScholarshipResource;
use App\Models\Scholarship;
use App\Models\User;
use App\Support\SiteSettings\SettingRegistry;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Resources\Resource;
use Illuminate\Support\Str;
use Throwable;
use UnitEnum;

/**
 * Cari cepat di panel admin (revisi 2026-12-11): ranks admin menus, Pengaturan Situs keys, and scholarships against
 * a keyword. Menus and settings are matched in memory (a few hundred entries), scholarships with one LIKE query.
 */
class AdminSearchService implements AdminSearchServiceInterface
{
    /**
     * Create the service.
     *
     * @param  SiteSettingServiceInterface  $settings  Setting definitions and their recent changes.
     */
    public function __construct(private readonly SiteSettingServiceInterface $settings) {}

    /**
     * {@inheritDoc}
     */
    public function search(User $user, string $query, int $limit = 12): array
    {
        $needle = $this->normalize($query);

        if (mb_strlen($needle) < 2) {
            return [];
        }

        $words = array_values(array_filter(explode(' ', $needle), fn (string $word): bool => $word !== ''));
        $results = [];

        foreach ($this->menus($user) as $entry) {
            $score = $this->score($needle, $words, $entry['label'], $entry['context']);

            if ($score > 0) {
                $results[] = $entry + ['score' => $score + 5, 'dot' => null];
            }
        }

        foreach ($this->settingEntries($user) as $entry) {
            $score = $this->score($needle, $words, $entry['label'], $entry['haystack']);

            if ($score > 0) {
                $results[] = ['kind' => $entry['kind'], 'label' => $entry['label'], 'context' => $entry['context'], 'url' => $entry['url'], 'dot' => $entry['dot'], 'score' => $score];
            }
        }

        foreach ($this->scholarships($user, $words) as $entry) {
            $results[] = $entry + ['score' => $this->score($needle, $words, $entry['label'], $entry['context']), 'dot' => null];
        }

        usort($results, fn (array $a, array $b): int => [$b['score'], $a['label']] <=> [$a['score'], $b['label']]);

        return array_map(
            fn (array $result): array => ['kind' => $result['kind'], 'label' => $result['label'], 'context' => $result['context'], 'url' => $result['url'], 'dot' => $result['dot']],
            array_slice($results, 0, max(1, $limit)),
        );
    }

    /**
     * Menu pages and resources the admin can open (archived ones that left the menu are skipped).
     *
     * @return list<array{kind: string, label: string, context: string, url: string}>
     */
    private function menus(User $user): array
    {
        $panel = Filament::getPanel('admin');
        $entries = [];

        foreach ($panel->getResources() as $resource) {
            /** @var class-string<resource> $resource */
            try {
                if (! $resource::shouldRegisterNavigation() || ! $resource::canAccess()) {
                    continue;
                }

                $entries[] = [
                    'kind' => 'Menu',
                    'label' => $resource::getNavigationLabel(),
                    'context' => $this->groupName($resource::getNavigationGroup()).' '.$resource::getPluralModelLabel(),
                    'url' => $resource::getUrl('index', panel: 'admin'),
                ];
            } catch (Throwable) {
                continue;
            }
        }

        foreach ($panel->getPages() as $page) {
            /** @var class-string<Page> $page */
            try {
                if (! $page::shouldRegisterNavigation() || ! $page::canAccess()) {
                    continue;
                }

                $entries[] = [
                    'kind' => 'Menu',
                    'label' => $page::getNavigationLabel(),
                    'context' => $this->groupName($page::getNavigationGroup()),
                    'url' => $page::getUrl(panel: 'admin'),
                ];
            } catch (Throwable) {
                continue;
            }
        }

        return $entries;
    }

    /**
     * Every Pengaturan Situs key, linked to its tab and field, with the change dot.
     *
     * @return list<array{kind: string, label: string, context: string, haystack: string, url: string, dot: string|null}>
     */
    private function settingEntries(User $user): array
    {
        if (! $user->can('View:SiteSetting')) {
            return [];
        }

        $recent = $this->settings->recentChanges();
        $unseen = array_flip($this->settings->unseenKeys($user));
        $entries = [];

        foreach ($this->settings->definitions() as $definition) {
            $tab = SettingRegistry::GROUPS[$definition->group] ?? $definition->group;
            $dot = isset($unseen[$definition->key]) ? 'red' : (isset($recent[$definition->key]) ? 'amber' : null);

            $entries[] = [
                'kind' => 'Pengaturan',
                'label' => $definition->label,
                'context' => "Pengaturan Situs · {$tab} · {$definition->section}",
                'haystack' => implode(' ', [$tab, $definition->section, $definition->help, $definition->key, $definition->money ? 'uang persetujuan ganda' : '']),
                'url' => SiteSettings::getUrl(['tab' => $definition->group, 'cari' => $definition->key], panel: 'admin').'#setting-'.$definition->field(),
                'dot' => $dot,
            ];
        }

        return $entries;
    }

    /**
     * Scholarships whose name contains every word (hidden duplicates left out).
     *
     * @param  list<string>  $words  Normalized query words.
     * @return list<array{kind: string, label: string, context: string, url: string}>
     */
    private function scholarships(User $user, array $words): array
    {
        if (! $user->can('viewAny', Scholarship::class)) {
            return [];
        }

        $query = Scholarship::query()->whereNull('duplicate_of_id');

        foreach ($words as $word) {
            $query->where('scholarship_name', 'like', '%'.addcslashes($word, '%_\\').'%');
        }

        return array_values($query->orderBy('scholarship_name')->orderBy('id')->limit(6)->get(['id', 'scholarship_name', 'level'])
            ->map(fn (Scholarship $scholarship): array => [
                'kind' => 'Beasiswa',
                'label' => $scholarship->scholarship_name,
                'context' => 'Beasiswa · '.$scholarship->level->value,
                'url' => ScholarshipResource::getUrl('edit', ['record' => $scholarship->id], panel: 'admin'),
            ])
            ->all());
    }

    /**
     * Rank one entry: 0 = no match, higher = better (label start > whole phrase in label > words in label > words anywhere).
     *
     * @param  list<string>  $words
     */
    private function score(string $needle, array $words, string $label, string $extra): int
    {
        $label = $this->normalize($label);
        $haystack = $label.' '.$this->normalize($extra);

        foreach ($words as $word) {
            if (! str_contains($haystack, $word)) {
                return 0;
            }
        }

        return match (true) {
            str_starts_with($label, $needle) => 100,
            str_contains($label, $needle) => 80,
            array_filter($words, fn (string $word): bool => ! str_contains($label, $word)) === [] => 60,
            default => 40,
        };
    }

    /**
     * Lowercase ASCII with single spaces, so "Türkiye" matches "turkiye".
     */
    private function normalize(string $text): string
    {
        return Str::of($text)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->squish()->toString();
    }

    /**
     * Readable menu group name.
     */
    private function groupName(string|UnitEnum|null $group): string
    {
        return match (true) {
            $group instanceof UnitEnum => $group->name,
            default => (string) $group,
        };
    }
}
