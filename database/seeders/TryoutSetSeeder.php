<?php

namespace Database\Seeders;

use App\Contracts\TryoutBankImportServiceInterface;
use App\Enums\ContentStatus;
use App\Enums\TryoutDifficulty;
use App\Models\Tryout;
use App\Models\TryoutQuestion;
use App\Models\TryoutSection;
use App\Models\TryoutUnit;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Seeds the full Try Out sets written by the team (revisi 2026-12-06): IELTS Academic, TOEFL iBT (format 2026) and
 * the digital SAT, one JSON file each in database/data/tryout/*.json (revisi 2026-12-11: plus the Easy and Pro
 * packages; `difficulty` in the tryout meta, default medium). Units and questions go through the normal bank
 * importer (upsert by code; a question with mentee answers is never changed), media (Listening audio, Writing Task 1
 * chart) is copied to the public disk, then the Try Out and its sections are upserted by code. Safe to run again:
 * `php artisan db:seed --class=TryoutSetSeeder`.
 */
class TryoutSetSeeder extends Seeder
{
    /**
     * Folder of the set files and their media.
     */
    public const DATA_DIR = 'database/data/tryout';

    /**
     * Seed every set file.
     */
    public function run(TryoutBankImportServiceInterface $importer): void
    {
        foreach (File::glob(base_path(self::DATA_DIR.'/*.json')) as $path) {
            $this->seedSet($importer, $path);
        }
    }

    /**
     * Seed one set file.
     *
     * @throws RuntimeException When the file is not valid JSON or the import reports errors.
     */
    private function seedSet(TryoutBankImportServiceInterface $importer, string $path): void
    {
        /** @var array<string, mixed>|null $set */
        $set = json_decode((string) file_get_contents($path), true);

        if (! is_array($set) || ! is_array($set['tryout'] ?? null)) {
            throw new RuntimeException('Set Try Out tidak valid: '.basename($path));
        }

        $report = $importer->import(['units' => $set['units'] ?? [], 'questions' => $set['questions'] ?? []]);

        // A question already answered by mentees is kept as it is (AGENTS rule 9); only real errors stop the seed.
        $errors = array_values(array_filter($report->errors, fn (string $error): bool => ! str_contains($error, 'sudah dijawab mentee')));

        if ($errors !== []) {
            throw new RuntimeException(basename($path).': '.implode(' | ', array_slice($errors, 0, 5)));
        }

        $media_ready = $this->copyMedia((array) ($set['media'] ?? []));

        /** @var array<string, mixed> $meta */
        $meta = $set['tryout'];
        // On a refresh the status the admin chose (for example draft) is kept; see the publish rule below.
        $tryout = Tryout::query()->firstOrNew(['code' => $meta['code']]);
        $tryout->fill([
            'exam_type' => $meta['exam_type'],
            'title' => $meta['title'],
            'slug' => $meta['slug'],
            'description' => $meta['description'] ?? null,
            'instructions' => $meta['instructions'] ?? null,
            'is_trial' => (bool) ($meta['is_trial'] ?? false),
            'difficulty' => TryoutDifficulty::tryFrom((string) ($meta['difficulty'] ?? '')) ?? TryoutDifficulty::Medium,
            'requires_pro' => (bool) ($meta['requires_pro'] ?? false),
            'ordering' => (int) ($meta['ordering'] ?? 0),
        ]);

        // A set whose Listening audio is not in the repository yet stays a draft (the recordings are made outside,
        // see docs/listening-audio-brief.md) and is published by the first sync after the audio arrives, as long
        // as it was never published before (published_at null: an admin draft after publishing is respected).
        if (! $tryout->exists || ($tryout->status === ContentStatus::Draft && $tryout->published_at === null)) {
            $tryout->status = $media_ready ? ContentStatus::Published : ContentStatus::Draft;
            $tryout->published_at = $media_ready ? now() : null;
        }

        $tryout->save();

        foreach ((array) ($set['sections'] ?? []) as $index => $row) {
            $section = TryoutSection::query()->updateOrCreate(
                ['tryout_id' => $tryout->id, 'skill' => $row['skill']],
                [
                    'ordering' => $index + 1,
                    'duration_seconds' => (int) $row['duration_seconds'],
                    'transfer_seconds' => (int) ($row['transfer_seconds'] ?? 0),
                    'question_count' => (int) $row['question_count'],
                    'is_adaptive' => false,
                    'start_level' => 3,
                    'questions_per_unit' => $row['questions_per_unit'] ?? null,
                    'audio_plays_practice' => 2,
                    'audio_plays_exam' => 1,
                    'instructions' => $row['instructions'] ?? null,
                ],
            );

            $ids = [];

            foreach (array_values((array) $row['units']) as $order => $code) {
                $unit_id = TryoutUnit::query()->where('code', $code)->value('id');

                if ($unit_id !== null) {
                    $ids[(int) $unit_id] = ['ordering' => $order + 1];
                }
            }

            $section->units()->sync($ids);
        }
    }

    /**
     * Copy audio and images to the public disk and point the units/questions at them. A file that is not in the
     * repository yet is skipped (the unit keeps what it had) and makes the set "not ready".
     *
     * @param  array<string, mixed>  $media
     * @return bool Whether every referenced file exists.
     */
    private function copyMedia(array $media): bool
    {
        $ready = true;

        $disk = Storage::disk(TryoutUnit::MEDIA_DISK);

        foreach ((array) ($media['units'] ?? []) as $code => $files) {
            $unit = TryoutUnit::query()->where('code', $code)->first();

            if (! $unit instanceof TryoutUnit) {
                continue;
            }

            foreach (['audio', 'image'] as $kind) {
                if (filled($files[$kind] ?? null) && ! $this->hasSource((string) $files[$kind])) {
                    $ready = false;
                    unset($files[$kind]);
                }
            }

            if (filled($files['audio'] ?? null)) {
                $unit->audio_path = $this->put($disk, (string) $files['audio']);
                $unit->audio_duration_seconds = isset($files['duration']) ? (int) $files['duration'] : $unit->audio_duration_seconds;
            }

            if (filled($files['image'] ?? null)) {
                $unit->image_path = $this->put($disk, (string) $files['image']);
            }

            $unit->save();
        }

        foreach ((array) ($media['questions'] ?? []) as $code => $files) {
            if (filled($files['image'] ?? null) && ! $this->hasSource((string) $files['image'])) {
                $ready = false;

                continue;
            }

            if (filled($files['image'] ?? null)) {
                TryoutQuestion::query()->where('code', $code)->update(['prompt_image_path' => $this->put($disk, (string) $files['image'])]);
            }
        }

        return $ready;
    }

    /**
     * Whether a media file of a set is in the repository.
     */
    private function hasSource(string $file): bool
    {
        return is_file(base_path(self::DATA_DIR.'/media/'.$file));
    }

    /**
     * Copy one media file and return its path on the disk. A file replaced in the repository (for example a new
     * Listening recording under the same name) is copied again; an unchanged one is left alone.
     */
    private function put(Filesystem $disk, string $file): string
    {
        $target = 'tryout/sets/'.$file;
        $source = base_path(self::DATA_DIR.'/media/'.$file);

        if (! is_file($source)) {
            return $target;
        }

        $contents = (string) file_get_contents($source);

        if (! $disk->exists($target) || md5((string) $disk->get($target)) !== md5($contents)) {
            $disk->put($target, $contents);
        }

        return $target;
    }
}
