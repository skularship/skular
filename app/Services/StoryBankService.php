<?php

namespace App\Services;

use App\Contracts\JourneyServiceInterface;
use App\Contracts\StoryBankServiceInterface;
use App\Data\JourneySnapshot;
use App\Models\JourneyExperience;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Bank cerita (revisi 2026-12-11, Farhan "tampilan seperti beranda dulu, urutan langkah + overview, bisa export jadi
 * profil diri ala Skular"): reads the Kenali Diri snapshot and arranges it as four ordered steps (pengalaman + jagoan,
 * benang merah, arah, kontribusi) and as a printable profile. Only the mentee's own saved text, never AI drafts.
 */
class StoryBankService implements StoryBankServiceInterface
{
    /**
     * Longest preview text per line on the overview.
     */
    private const int PREVIEW_CHARS = 140;

    public function __construct(private readonly JourneyServiceInterface $journey) {}

    /**
     * {@inheritDoc}
     */
    public function overview(User $user): array
    {
        $snapshot = $this->journey->snapshot($user);
        $progress = fn (string $step): array => $snapshot->step_progress[$step] ?? ['done' => 0, 'total' => 0];
        $path = (array) config('journey.path');
        $title = fn (string $key, string $fallback): string => (string) ($path[$key]['title'] ?? $fallback);
        $short = fn (string $text): string => Str::limit($text, self::PREVIEW_CHARS);
        $kept = fn (array $rows): array => array_values(array_filter($rows, fn (array $row): bool => $row['text'] !== ''));

        $experiences = $snapshot->experiences;
        $l2 = $progress('l2');
        $l3a = $progress('l3a');
        $l3b = $progress('l3b');

        $steps = [
            [
                'key' => 'pengalaman',
                'title' => $title('cerita', 'Ceritain Pengalaman Kamu'),
                'subtitle' => (string) __('Pengalaman pakai pola STAR+L, lalu pilih jagoan'),
                'icon' => 'map',
                'done' => $snapshot->l1_done,
                'started' => $experiences->isNotEmpty(),
                'optional' => false,
                'meta' => (string) __(':count pengalaman, :complete lengkap, :jagoan jagoan', [
                    'count' => $experiences->count(),
                    'complete' => $snapshot->complete_count,
                    'jagoan' => $snapshot->champions->count(),
                ]),
                'preview' => [],
                'url' => route('journey.index'),
            ],
            [
                'key' => 'benang_merah',
                'title' => $title('nyambung', 'Jadikan Cerita yang Nyambung'),
                'subtitle' => (string) __('Ikigai, kekuatan, dan benang merahmu'),
                'icon' => 'light-bulb',
                'done' => $snapshot->l2_done,
                'started' => $l2['done'] > 0,
                'optional' => false,
                'meta' => (string) __(':done dari :total pertanyaan', $l2),
                'preview' => $kept([
                    ['label' => __('Titik temu'), 'text' => $short($snapshot->answer('ikigai.titik_temu'))],
                    ['label' => __('Benang merah'), 'text' => $short($snapshot->answer('benang_merah'))],
                ]),
                'url' => $snapshot->l2_done ? route('journey.map') : route('journey.step', ['step' => 'l2']),
            ],
            [
                'key' => 'arah',
                'title' => $title('mimpi', 'Kamu, Mau Jadi Apa?'),
                'subtitle' => (string) __('Arah 10 tahun dan kalimat arahmu'),
                'icon' => 'flag',
                'done' => $snapshot->l3a_done,
                'started' => $l3a['done'] > 0,
                'optional' => false,
                'meta' => (string) __(':done dari :total pertanyaan', $l3a),
                'preview' => $kept([
                    ['label' => __('Kalimat arah'), 'text' => $short($snapshot->answer('arah.kalimat'))],
                    ['label' => __('10 tahun lagi'), 'text' => $short($snapshot->answer('arah.masa_depan'))],
                ]),
                'url' => route('journey.step', ['step' => 'l3a']),
            ],
            [
                'key' => 'kontribusi',
                'title' => (string) __('Rencana Kontribusi'),
                'subtitle' => (string) ($snapshot->needs_3b ? __('Diminta beasiswa pilihanmu') : __('Untuk S2/S3, boleh dilewati')),
                'icon' => 'rocket-launch',
                'done' => $snapshot->l3b_done,
                'started' => $l3b['done'] > 0,
                'optional' => ! $snapshot->needs_3b,
                'meta' => (string) __(':done dari :total pertanyaan', $l3b),
                'preview' => $kept([
                    ['label' => __('Solusimu'), 'text' => $short($snapshot->answer('kontribusi.solusi'))],
                ]),
                'url' => route('journey.step', ['step' => 'l3b']),
            ],
        ];

        $counted = array_filter($steps, fn (array $step): bool => ! $step['optional']);
        $done = count(array_filter($counted, fn (array $step): bool => $step['done']));
        $numbered = [];

        foreach ($steps as $index => $step) {
            $numbered[] = [
                ...$step,
                'number' => $index + 1,
                'cta' => match (true) {
                    $step['done'] => __('Lihat'),
                    $step['started'] => __('Lanjut'),
                    default => __('Mulai'),
                },
            ];
        }

        return [
            'percent' => (int) floor($done / count($counted) * 100),
            'done' => $done,
            'total' => count($counted),
            'steps' => $numbered,
            'champions' => array_values($snapshot->champions
                ->map(fn (JourneyExperience $experience): array => [
                    'name' => (string) $experience->name,
                    'meta' => $this->experienceMeta($experience),
                    'experience' => $experience,
                ])
                ->all()),
            'has_content' => $experiences->isNotEmpty() || $snapshot->answers !== [],
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function document(User $user): array
    {
        $snapshot = $this->journey->snapshot($user);
        $labels = collect((array) config('journey.categories'))->pluck('label', 'key')->all();
        $champion_ids = $snapshot->champions->pluck('id')->all();

        $tags = array_values(array_filter([
            $user->desired_level !== null ? (string) __('Mengejar beasiswa :level', ['level' => $user->desired_level->getLabel()]) : '',
            trim(implode(' ', array_filter([(string) $user->major, $user->campus_name !== null ? '@ '.$user->campus_name : '']))),
            $user->study_field?->getLabel() ?? '',
            (string) $user->province,
        ], fn (string $tag): bool => $tag !== ''));

        return [
            'name' => (string) $user->name,
            'initials' => $user->initials(),
            'tags' => $tags,
            'direction' => $snapshot->answer('arah.kalimat'),
            'thread' => $this->filled($snapshot->thread()),
            'ikigai' => $this->filled([
                ['label' => __('Yang aku suka'), 'text' => $snapshot->answer('ikigai.suka')],
                ['label' => __('Yang aku kuasai'), 'text' => $snapshot->answer('ikigai.kuasai')],
                ['label' => __('Yang dibutuhkan sekitarku'), 'text' => $snapshot->answer('ikigai.butuh')],
                ['label' => __('Titik temunya'), 'text' => $snapshot->answer('ikigai.titik_temu')],
            ]),
            'strengths' => $this->filled([
                ['label' => __('Kekuatanku'), 'text' => $snapshot->answer('swot.s')],
                ['label' => __('Peluang di sekitarku'), 'text' => $snapshot->answer('swot.o')],
                ['label' => __('10 tahun lagi'), 'text' => $snapshot->answer('arah.masa_depan')],
                ['label' => __('Langkah tahun ini'), 'text' => $snapshot->answer('arah.langkah')],
            ]),
            'champions' => array_values($snapshot->champions
                ->map(fn (JourneyExperience $experience): array => [
                    'title' => (string) $experience->name,
                    'meta' => $this->experienceMeta($experience),
                    'category' => (string) ($labels[$experience->category] ?? ''),
                    'situation' => $experience->part('situasi'),
                    'action' => $experience->part('aksi'),
                    'result' => $experience->part('hasil'),
                    'lesson' => $experience->part('pelajaran'),
                ])
                ->all()),
            'others' => array_values($snapshot->experiences
                ->reject(fn (JourneyExperience $experience): bool => in_array($experience->id, $champion_ids, true) || blank($experience->name))
                ->map(fn (JourneyExperience $experience): array => [
                    'title' => (string) $experience->name,
                    'meta' => $this->experienceMeta($experience),
                ])
                ->all()),
            'contribution' => $this->contribution($snapshot),
            'date' => $this->today(),
        ];
    }

    /**
     * Today written in Indonesian ("11 Desember 2026").
     */
    private function today(): string
    {
        $today = CarbonImmutable::now()->locale('id');

        return $today instanceof CarbonImmutable ? $today->translatedFormat('j F Y') : '';
    }

    /**
     * "Ketua panitia · Kampus · 2025" under an experience title.
     */
    private function experienceMeta(JourneyExperience $experience): string
    {
        return implode(' · ', array_filter([(string) $experience->role, (string) $experience->level, (string) $experience->year], fn (string $part): bool => trim($part) !== ''));
    }

    /**
     * The contribution plan when the mentee wrote a solution.
     *
     * @return array{solution: string, smart: list<array{label: string, text: string}>}|null
     */
    private function contribution(JourneySnapshot $snapshot): ?array
    {
        $solution = $snapshot->answer('kontribusi.solusi');

        if ($solution === '') {
            return null;
        }

        return ['solution' => $solution, 'smart' => $this->filled($snapshot->smart())];
    }

    /**
     * Drop the rows the mentee has not written yet.
     *
     * @param  array<int, array{label: string, text: string}>  $rows
     * @return list<array{label: string, text: string}>
     */
    private function filled(array $rows): array
    {
        return array_values(array_filter($rows, fn (array $row): bool => trim($row['text']) !== ''));
    }
}
