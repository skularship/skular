<?php

namespace Database\Factories;

use App\Models\DocumentExample;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory for DocumentExample (one example picture per kind of document).
 *
 * @extends Factory<DocumentExample>
 */
class DocumentExampleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $key = fake()->unique()->slug(2);

        return [
            'key' => $key,
            'title' => ucfirst(str_replace('-', ' ', $key)),
            'aliases' => [str_replace('-', ' ', $key)],
            'image_path' => DocumentExample::ASSET_DIRECTORY.'/ktp.svg',
            'alt_text' => 'Contoh dokumen fiktif',
            'note' => null,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
