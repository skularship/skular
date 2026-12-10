<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A learning video shown inside one Daftar step (keputusan Farhan 2026-12-09). Videos with the same series on a step
 * form a class (e.g. "Kelas esai"), played in order like an event recording.
 *
 * @property int $id
 * @property string $step_key Key of config('journey.path'), e.g. esai, berkas, wawancara.
 * @property string|null $series Class name grouping the videos, e.g. "Kelas esai".
 * @property string $title
 * @property string|null $description
 * @property string $video_url YouTube or Google Drive link.
 * @property int $position Order inside the step.
 * @property bool $is_pro Only Pro mentees can play it.
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['step_key', 'series', 'title', 'description', 'video_url', 'position', 'is_pro', 'is_active'])]
class StepVideo extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_pro' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
