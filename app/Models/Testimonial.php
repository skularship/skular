<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\TestimonialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One real quote from a Skular user, shown on the Toko (Premium) page. Posted by the team in Filament
 * (Konten Publik > Testimoni) only with the owner's permission; never written by the team or by AI.
 *
 * @property int $id
 * @property string $name Display name or handle, as the owner agreed.
 * @property string|null $context For example "Mentee S2, 2026".
 * @property string $quote The owner's own words.
 * @property string|null $source Where it was said, for example "Instagram" or "Form masukan".
 * @property bool $has_permission The owner agreed to be quoted.
 * @property bool $is_active
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'context', 'quote', 'source', 'has_permission', 'is_active', 'sort_order'])]
class Testimonial extends Model
{
    /** @use HasFactory<TestimonialFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'has_permission' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Scope to the quotes that may be shown: active and permitted, in the admin's order.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function shown(Builder $query): void
    {
        $query->where('is_active', true)->where('has_permission', true)->orderBy('sort_order')->orderByDesc('id');
    }
}
