<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\DocumentExampleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * One example picture of a kind of document (KTP, KK, rapor, ijazah, ...), stored once and shown next to every
 * scholarship checklist row whose name matches one of its aliases. The default pictures are fictional replicas in
 * public/images/contoh-berkas marked CONTOH; the team may upload a better one (Filament: Beasiswa > Contoh Berkas).
 * Never a real person's document.
 *
 * @property int $id
 * @property string $key Slug, e.g. "ktp".
 * @property string $title Name shown to mentees.
 * @property array<int, string>|null $aliases Words a checklist may use for this document (lowercase).
 * @property string|null $image_path Uploaded picture on the public disk, or a bundled asset path "images/...".
 * @property string|null $alt_text Description of the picture.
 * @property string|null $note Short tip shown under the picture.
 * @property bool $is_active
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['key', 'title', 'aliases', 'image_path', 'alt_text', 'note', 'is_active', 'sort_order'])]
class DocumentExample extends Model
{
    /** @use HasFactory<DocumentExampleFactory> */
    use HasFactory;

    /**
     * Folder of the bundled fictional pictures (under public/).
     */
    public const ASSET_DIRECTORY = 'images/contoh-berkas';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aliases' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * URL of the picture: a bundled asset or an upload on the public disk, or null.
     */
    public function imageUrl(): ?string
    {
        $path = (string) $this->image_path;

        if ($path === '') {
            return null;
        }

        if (str_starts_with($path, self::ASSET_DIRECTORY.'/')) {
            return asset($path);
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * Scope to the active examples in the admin's order.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }
}
