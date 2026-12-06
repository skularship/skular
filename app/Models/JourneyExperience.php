<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\JourneyExperienceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One experience in Kenali Diri Langkah 1 (Jejak Pengalaman), told with STAR+L.
 *
 * An experience is "complete" once Situasi, Tugas and Aksi are filled; Hasil
 * and Pelajaran are optional but strongly suggested. Champions (Jagoan) are
 * 3-6 complete experiences the mentee picks for essays and interviews.
 *
 * @property int $id
 * @property int $user_id
 * @property string|null $category
 * @property string|null $name
 * @property string|null $role
 * @property string|null $level
 * @property string|null $stage Education stage it happened in (config('journey.stages')).
 * @property string|null $year
 * @property string|null $status
 * @property string|null $situation
 * @property string|null $task
 * @property string|null $action
 * @property string|null $result
 * @property string|null $lesson
 * @property string|null $evidence
 * @property bool $is_champion
 * @property int|null $champion_position
 * @property array<string, array{originality?: int|null, ai_draft_id?: int|null}>|null $assist
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at Set when the mentee removes it from the list (soft delete, data kept).
 * @property-read User $user
 */
#[Fillable([
    'user_id',
    'category',
    'name',
    'role',
    'level',
    'stage',
    'year',
    'status',
    'situation',
    'task',
    'action',
    'result',
    'lesson',
    'evidence',
    'is_champion',
    'champion_position',
    'assist',
])]
class JourneyExperience extends Model
{
    /** @use HasFactory<JourneyExperienceFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * STAR+L part key (route/config) to column name.
     *
     * @var array<string, string>
     */
    public const PART_COLUMNS = [
        'situasi' => 'situation',
        'tugas' => 'task',
        'aksi' => 'action',
        'hasil' => 'result',
        'pelajaran' => 'lesson',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_champion' => 'boolean',
            'champion_position' => 'integer',
            'assist' => 'array',
        ];
    }

    /**
     * Get the mentee who owns this experience.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Read one STAR+L part by its Indonesian key (situasi, tugas, aksi, hasil, pelajaran).
     *
     * @param  string  $part  Part key.
     * @return string The trimmed text, empty when unknown or blank.
     */
    public function part(string $part): string
    {
        $column = self::PART_COLUMNS[$part] ?? null;

        return $column === null ? '' : trim((string) $this->getAttribute($column));
    }

    /**
     * Whether Situasi, Tugas and Aksi are filled (the minimum for a complete experience).
     *
     * @return bool True when the experience counts toward the 5 needed for Jagoan.
     */
    public function isComplete(): bool
    {
        return $this->part('situasi') !== '' && $this->part('tugas') !== '' && $this->part('aksi') !== '';
    }

    /**
     * Count how many STAR+L parts are filled.
     *
     * @return int Between 0 and 5.
     */
    public function completeness(): int
    {
        return count(array_filter(array_keys(self::PART_COLUMNS), fn (string $part): bool => $this->part($part) !== ''));
    }

    /**
     * The first screen the mentee still needs to fill, for "Lanjut" links.
     *
     * @return string A key of config('journey.experience_parts').
     */
    public function nextPart(): string
    {
        return match (true) {
            blank($this->category) => 'kategori',
            blank($this->name) => 'info',
            $this->part('situasi') === '' => 'situasi',
            $this->part('tugas') === '' => 'tugas',
            $this->part('aksi') === '' => 'aksi',
            $this->part('hasil') === '' => 'hasil',
            default => 'pelajaran',
        };
    }
}
