<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\GameStatementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One statement of the "Benar atau Mitos?" game (menu Game), managed in Filament (Materi & Latihan > Soal Game).
 *
 * @property int $id
 * @property string $text The statement the mentee judges.
 * @property bool $is_true True = "Benar", false = "Mitos".
 * @property string $explanation Shown right after the answer.
 * @property bool $is_active
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['text', 'is_true', 'explanation', 'is_active', 'sort_order'])]
class GameStatement extends Model
{
    /** @use HasFactory<GameStatementFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_true' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
