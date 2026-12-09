<?php

namespace App\Filament\Resources\Events\Pages;

use App\Filament\Resources\Events\EventResource;
use App\Models\Event;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

/**
 * Create page of the Event resource (EventResource). The slug is optional in
 * the simplified form and is generated from the title when left empty.
 */
class CreateEvent extends CreateRecord
{
    protected static string $resource = EventResource::class;

    /**
     * Fill a unique slug from the title when the admin left it empty.
     *
     * @param  array<string, mixed>  $data  The validated form data.
     * @return array<string, mixed> The data to store.
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['slug'] = self::uniqueSlug($data['slug'] ?? null, (string) ($data['title'] ?? ''));

        return $data;
    }

    /**
     * A slug that is not used by another event yet.
     *
     * @param  mixed  $slug  The slug typed by the admin, if any.
     * @param  string  $title  The event title used when the slug is empty.
     * @param  int|null  $ignore_id  Event id to ignore (the one being edited).
     * @return string The unique slug.
     */
    public static function uniqueSlug(mixed $slug, string $title, ?int $ignore_id = null): string
    {
        $base = Str::slug(filled($slug) ? (string) $slug : $title) ?: 'event';
        $base = Str::limit($base, 140, '');
        $candidate = $base;
        $suffix = 2;

        while (Event::query()->where('slug', $candidate)->when($ignore_id, fn ($query) => $query->whereKeyNot($ignore_id))->exists()) {
            $candidate = $base.'-'.$suffix++;
        }

        return $candidate;
    }
}
