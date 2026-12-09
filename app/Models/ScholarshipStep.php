<?php

namespace App\Models;

use App\Enums\ScholarshipStepKind;
use App\Services\ContentCache;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One special selection step of a scholarship ("Tahapan khusus"): written by the product team, or by the AI analysis
 * while the scholarship is still "Hanya informasi" (source = ai, not checked by the team yet). Mentees see every
 * step the same way; the source is only shown in the admin.
 *
 * @property int $id
 * @property int $scholarship_id
 * @property int $position
 * @property ScholarshipStepKind $kind
 * @property string $title
 * @property string|null $body What to do, in short casual sentences.
 * @property string|null $example A filled, good example of the result.
 * @property string|null $timing When it usually happens (free text, e.g. "2 minggu setelah berkas ditutup").
 * @property bool|null $after_submit Whether the stage happens after the mentee submits (null = decided by kind, see happensAfterSubmit()).
 * @property string|null $source_url Where the stage was read (null = common for this kind of scholarship).
 * @property string|null $source_quote The sentence of that source naming the stage.
 * @property string $source ai | team
 * @property CarbonImmutable|null $verified_at When the team checked this stage against the official source (locks the stages from the AI).
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Scholarship $scholarship
 */
#[Fillable(['scholarship_id', 'position', 'kind', 'title', 'body', 'example', 'timing', 'after_submit', 'source_url', 'source_quote', 'source', 'verified_at'])]
class ScholarshipStep extends Model
{
    /**
     * Words that mark a test stage as a language score (revisi 2026-12-09); any other test is a selection test.
     */
    public const LANGUAGE_TEST_PATTERN = '/\b(ielts|toefl|toeic|duolingo|pte|ukbi|hsk|jlpt|delf|dalf|testdaf|goethe|bahasa|english|language|skor bahasa)\b/i';

    public const SOURCE_AI = 'ai';

    public const SOURCE_TEAM = 'team';

    /**
     * Flush cached catalog data when a step changes.
     */
    protected static function booted(): void
    {
        static::saved(fn () => ContentCache::bump());
        static::deleted(fn () => ContentCache::bump());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ScholarshipStepKind::class,
            'position' => 'integer',
            'after_submit' => 'boolean',
            'verified_at' => 'immutable_datetime',
        ];
    }

    /**
     * Whether the team has checked this stage (written by the team, or an AI stage the team verified).
     */
    public function isVerified(): bool
    {
        return $this->source === self::SOURCE_TEAM || $this->verified_at !== null;
    }

    /**
     * Get the scholarship this step belongs to.
     *
     * @return BelongsTo<Scholarship, $this>
     */
    public function scholarship(): BelongsTo
    {
        return $this->belongsTo(Scholarship::class);
    }

    /**
     * Whether the stage happens after the mentee submits the application (keputusan Farhan 2026-12-08: "wawancara itu
     * setelah pengumuman seleksi"). The stored answer wins (AI research or the team); otherwise interviews and other
     * stages (LGD, psikotes) come after submitting, while berkas, esai and a test score are prepared before it. A
     * "tes" written as a selection test (not a language score) is after submitting too.
     */
    public function happensAfterSubmit(): bool
    {
        if ($this->after_submit !== null) {
            return $this->after_submit;
        }

        return match ($this->kind) {
            ScholarshipStepKind::Wawancara, ScholarshipStepKind::Lainnya => true,
            // Revisi 2026-12-09: any test that is not a language score (tes online, TPA, psikotes, tes kesehatan)
            // is a selection stage held after the berkas round.
            ScholarshipStepKind::Tes => ! $this->isLanguageTest(),
            default => false,
        };
    }

    /**
     * Whether a "tes" stage is a language score the mentee brings (IELTS, TOEFL, UKBI, ...), read from its title.
     */
    public function isLanguageTest(): bool
    {
        return preg_match(self::LANGUAGE_TEST_PATTERN, $this->title) === 1;
    }

    /**
     * The Daftar step this stage belongs to: its kind, except a test that is not a language score or is held after
     * submitting, which is listed with the other selection stages ("lainnya", Tes & Tahap Lain) instead of the
     * language-score step ("tes", Tes Bahasa).
     *
     * @return string berkas | esai | tes | wawancara | lainnya | kirim.
     */
    public function pathKey(): string
    {
        if ($this->kind === ScholarshipStepKind::Tes && (! $this->isLanguageTest() || $this->happensAfterSubmit())) {
            return ScholarshipStepKind::Lainnya->value;
        }

        return $this->kind->value;
    }

    /**
     * Whether the AI wrote this step and the team has not checked it yet.
     */
    public function isFromAi(): bool
    {
        return $this->source === self::SOURCE_AI;
    }
}
