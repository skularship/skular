<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One booklet / guide PDF read for a scholarship (keputusan Farhan 2026-12-08 malam): from the official site, found on
 * the internet, or uploaded by a mentee. The PDF and its extracted text live on the private local disk; rows are
 * never deleted (a wrong one is "rejected").
 *
 * @property int $id
 * @property int $scholarship_id
 * @property int|null $user_id Mentee who uploaded it (source mentee).
 * @property string $source official | web | mentee
 * @property string|null $url Where it was downloaded from (null for an upload).
 * @property string|null $path Stored PDF on the local disk.
 * @property string|null $text_path Stored extracted text on the local disk.
 * @property string|null $original_name
 * @property int|null $year Booklet year read from its name or text.
 * @property string $status ready | rejected
 * @property string|null $note Why it was rejected (for the team).
 * @property int $chars Length of the extracted text.
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Scholarship $scholarship
 * @property-read User|null $user
 */
#[Fillable(['scholarship_id', 'user_id', 'source', 'url', 'path', 'text_path', 'original_name', 'year', 'status', 'note', 'chars'])]
class ScholarshipBooklet extends Model
{
    public const SOURCE_OFFICIAL = 'official';

    public const SOURCE_WEB = 'web';

    public const SOURCE_MENTEE = 'mentee';

    public const STATUS_READY = 'ready';

    public const STATUS_REJECTED = 'rejected';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'chars' => 'integer',
        ];
    }

    /**
     * Label of where the booklet came from, shown in the sources list.
     */
    public function sourceLabel(): string
    {
        return match ($this->source) {
            self::SOURCE_OFFICIAL => 'Booklet resmi dari situs penyelenggara',
            self::SOURCE_WEB => 'Booklet yang ditemukan di internet',
            default => 'Booklet yang diunggah pengguna',
        };
    }

    /**
     * The scholarship this booklet describes.
     *
     * @return BelongsTo<Scholarship, $this>
     */
    public function scholarship(): BelongsTo
    {
        return $this->belongsTo(Scholarship::class);
    }

    /**
     * The mentee who uploaded it.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
