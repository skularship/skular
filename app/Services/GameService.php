<?php

namespace App\Services;

use App\Contracts\GameServiceInterface;
use App\Enums\EducationLevel;
use App\Enums\FundingType;
use App\Enums\LocationScope;
use App\Enums\ScholarshipStatus;
use App\Models\GameStatement;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Reads the game statements from the database (Filament, Latihan > Soal Game) with the config list as a fallback,
 * so the game never runs out of statements while the team is still filling the table. The "Kuis Beasiswa" mode
 * builds its statements from the scholarship knowledge itself, so it grows with every scholarship the team adds.
 */
class GameService implements GameServiceInterface
{
    /**
     * Indonesian month names for the closing-month statements.
     *
     * @var array<int, string>
     */
    private const array MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    /**
     * The statements one round draws from.
     *
     * @return array<int, array{text: string, answer: bool, why: string}>
     */
    public function statements(): array
    {
        $rows = GameStatement::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (GameStatement $statement): array => [
                'text' => $statement->text,
                'answer' => $statement->is_true,
                'why' => $statement->explanation,
            ])
            ->all();

        if (count($rows) >= max(1, (int) config('game.min_statements', 10))) {
            return array_values($rows);
        }

        return $this->defaults();
    }

    /**
     * Copy the built-in statements into the table, skipping texts that already exist.
     *
     * @return int Number of statements added.
     */
    public function importDefaults(): int
    {
        $existing = GameStatement::query()->pluck('text')->all();
        $added = 0;

        foreach ($this->defaults() as $index => $statement) {
            if (in_array($statement['text'], $existing, true)) {
                continue;
            }

            GameStatement::query()->create([
                'text' => $statement['text'],
                'is_true' => $statement['answer'],
                'explanation' => $statement['why'],
                'is_active' => true,
                'sort_order' => $index,
            ]);
            $added++;
        }

        return $added;
    }

    /**
     * Statements built from the scholarship knowledge in the database. Scholarships sharing a name are read as
     * one (the list merges them), and a fact is only asked when every row of that name agrees, so a "Mitos"
     * answer is never true for a sibling row. Essay/interview/language flags are only used once the team or
     * the AI research has confirmed them.
     *
     * @param  User|null  $user  The signed-in mentee, to put their chosen scholarships first.
     * @return array<int, array{text: string, answer: bool, why: string}>
     */
    public function scholarshipStatements(?User $user = null): array
    {
        $chosen = $user === null ? [] : $user->scholarshipApplications()->pluck('scholarship_id')->all();

        $groups = Scholarship::query()
            ->whereIn('status', [ScholarshipStatus::Active->value, ScholarshipStatus::Closed->value])
            ->whereNull('duplicate_of_id')
            ->latest('updated_at')
            ->limit(200)
            ->get()
            ->groupBy(fn (Scholarship $scholarship): string => mb_strtolower(trim($scholarship->scholarship_name)))
            ->sortByDesc(fn (Collection $rows): bool => $rows->contains(fn (Scholarship $row): bool => in_array($row->id, $chosen, true)))
            ->take((int) config('game.scholarship_quiz.max_scholarships', 40));

        $statements = [];
        $per_scholarship = (int) config('game.scholarship_quiz.per_scholarship', 3);

        foreach ($groups as $rows) {
            $facts = $this->factsFor($rows);
            shuffle($facts);
            array_push($statements, ...array_slice($facts, 0, $per_scholarship));
        }

        return $statements;
    }

    /**
     * Every statement one scholarship (all rows of one name) can give.
     *
     * @param  Collection<int, Scholarship>  $rows
     * @return array<int, array{text: string, answer: bool, why: string}>
     */
    private function factsFor(Collection $rows): array
    {
        /** @var Scholarship $first */
        $first = $rows->first();
        $name = trim($first->scholarship_name);
        $facts = [];
        $check = __('Cek lagi di situs resminya sebelum daftar ya.');

        // Level: a "Mitos" level is one none of the rows of this name has.
        $levels = $rows->map(fn (Scholarship $row): string => $row->level->value)->unique()->values()->all();
        $level_names = implode(', ', $levels);
        $other = collect([EducationLevel::S1, EducationLevel::S2, EducationLevel::S3, EducationLevel::D4])
            ->reject(fn (EducationLevel $level): bool => in_array($level->value, $levels, true))
            ->values();

        if (random_int(0, 1) === 1 || $other->isEmpty()) {
            $level = $levels[array_rand($levels)];
            $facts[] = $this->fact(__(':name bisa didaftar buat jenjang :level.', ['name' => $name, 'level' => $level]), true, __('Benar, jenjangnya: :levels. :check', ['levels' => $level_names, 'check' => $check]));
        } else {
            $level = $other->random()->value;
            $facts[] = $this->fact(__(':name bisa didaftar buat jenjang :level.', ['name' => $name, 'level' => $level]), false, __('Mitos. Jenjang yang dibuka: :levels. :check', ['levels' => $level_names, 'check' => $check]));
        }

        // Selection stages, only once the team learned the scholarship (keputusan Farhan 2026-12-08: the default-on
        // flags and unchecked AI stages taught myths such as "KIP-K minta esai").
        $confirmed = $rows->every(fn (Scholarship $row): bool => $row->isLearned());

        if ($confirmed) {
            foreach ([
                'esai' => [__('Seleksi :name minta esai atau motivation letter.'), __('esai/motivation letter')],
                'wawancara' => [__('Seleksi :name ada tahap wawancara.'), __('wawancara')],
                'tes' => [__('Daftar :name butuh skor tes bahasa (TOEFL/IELTS dan sejenisnya).'), __('skor tes bahasa')],
            ] as $stage => [$text, $thing]) {
                $values = $rows->map(fn (Scholarship $row): bool => $row->selectionNeeds()[$stage])->unique();

                if ($values->count() === 1) {
                    $answer = (bool) $values->first();
                    $facts[] = $this->fact(
                        __($text, ['name' => $name]),
                        $answer,
                        $answer
                            ? __('Benar, :name memang minta :thing. Siapin dari jauh hari ya.', ['name' => $name, 'thing' => $thing])
                            : __('Mitos. Dari data kami, :name nggak minta :thing. :check', ['name' => $name, 'thing' => $thing, 'check' => $check]),
                    );
                }
            }
        }

        // Age limit: the "Mitos" number is a few years off.
        $ages = $rows->pluck('maximum_age')->unique();

        if ($ages->count() === 1 && is_int($ages->first()) && $ages->first() > 0) {
            $age = (int) $ages->first();
            $true = random_int(0, 1) === 1;
            $asked = $true ? $age : $age + (random_int(0, 1) === 1 ? 3 : -3);
            $facts[] = $this->fact(
                __('Batas usia :name maksimal :age tahun.', ['name' => $name, 'age' => $asked]),
                $true,
                $true ? __('Benar, maksimal :age tahun. :check', ['age' => $age, 'check' => $check]) : __('Mitos. Batas usianya :age tahun, bukan :asked.', ['age' => $age, 'asked' => $asked]),
            );
        }

        // SKTM.
        $sktm = $rows->map(fn (Scholarship $row): bool => (bool) $row->sktm_require)->unique();

        if ($sktm->count() === 1) {
            $answer = (bool) $sktm->first();
            $facts[] = $this->fact(
                __(':name wajib melampirkan SKTM (surat keterangan tidak mampu).', ['name' => $name]),
                $answer,
                $answer ? __('Benar, SKTM termasuk syaratnya. Urus dari kelurahan jauh hari ya.') : __('Mitos. Dari data kami, :name nggak mewajibkan SKTM.', ['name' => $name]),
            );
        }

        // Destination: only the two clear scopes.
        $scopes = $rows->map(fn (Scholarship $row): ?string => $row->scope?->value)->unique();

        if ($scopes->count() === 1 && in_array($scopes->first(), [LocationScope::DalamNegeri->value, LocationScope::LuarNegeri->value], true)) {
            $abroad = $scopes->first() === LocationScope::LuarNegeri->value;
            $ask_abroad = random_int(0, 1) === 1;
            $facts[] = $this->fact(
                $ask_abroad ? __(':name buat kuliah di luar negeri.', ['name' => $name]) : __(':name buat kuliah di dalam negeri.', ['name' => $name]),
                $ask_abroad === $abroad,
                $abroad ? __('Tujuannya kampus luar negeri.') : __('Tujuannya kampus dalam negeri.'),
            );
        }

        // Funding: "Mitos" names a funding type this scholarship does not have.
        $fundings = $rows->map(fn (Scholarship $row): ?string => $row->funding_type?->value)->unique();

        if ($fundings->count() === 1 && $fundings->first() !== null) {
            $real = FundingType::from((string) $fundings->first());
            $true = random_int(0, 1) === 1;
            $asked = $true ? $real : collect(FundingType::cases())->reject(fn (FundingType $type): bool => $type === $real)->random();
            $facts[] = $this->fact(
                __(':name memberi :funding.', ['name' => $name, 'funding' => mb_strtolower($asked->getLabel())]),
                $true,
                $true ? __('Benar, :funding. Rinciannya cek di situs resminya.', ['funding' => mb_strtolower($real->getLabel())]) : __('Mitos. Yang benar: :funding.', ['funding' => mb_strtolower($real->getLabel())]),
            );
        }

        // Closing month, only when every row closes in the same month.
        $months = $rows->map(fn (Scholarship $row): ?int => $row->closing_date?->month)->unique();

        if ($months->count() === 1 && $months->first() !== null) {
            $month = (int) $months->first();
            $true = random_int(0, 1) === 1;
            $asked = $true ? $month : (($month + random_int(2, 10) - 1) % 12) + 1;
            $facts[] = $this->fact(
                __('Pendaftaran :name tutup di bulan :month.', ['name' => $name, 'month' => self::MONTHS[$asked - 1]]),
                $true,
                $true ? __('Benar, tutupnya bulan :month. Pasang pengingat dari sekarang!', ['month' => self::MONTHS[$month - 1]]) : __('Mitos. Tutupnya bulan :month.', ['month' => self::MONTHS[$month - 1]]),
            );
        }

        return $facts;
    }

    /**
     * One statement row.
     *
     * @return array{text: string, answer: bool, why: string}
     */
    private function fact(string $text, bool $answer, string $why): array
    {
        return ['text' => $text, 'answer' => $answer, 'why' => $why];
    }

    /**
     * The built-in statements from config/game.php, cleaned.
     *
     * @return array<int, array{text: string, answer: bool, why: string}>
     */
    private function defaults(): array
    {
        return collect((array) config('game.statements', []))
            ->filter(fn (mixed $row): bool => is_array($row) && is_string($row['text'] ?? null) && isset($row['answer']))
            ->map(fn (array $row): array => ['text' => (string) $row['text'], 'answer' => (bool) $row['answer'], 'why' => (string) ($row['why'] ?? '')])
            ->values()
            ->all();
    }
}
