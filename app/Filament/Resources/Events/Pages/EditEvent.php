<?php

namespace App\Filament\Resources\Events\Pages;

use App\Filament\Resources\Events\EventResource;
use Filament\Resources\Pages\EditRecord;

/**
 * Edit page of the Event resource (EventResource), with the participants table below the form.
 */
class EditEvent extends EditRecord
{
    protected static string $resource = EventResource::class;

    /**
     * Keep a unique slug when the admin cleared it.
     *
     * @param  array<string, mixed>  $data  The validated form data.
     * @return array<string, mixed> The data to store.
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (blank($data['slug'] ?? null)) {
            $data['slug'] = CreateEvent::uniqueSlug(null, (string) ($data['title'] ?? ''), (int) $this->getRecord()->getKey());
        }

        return $data;
    }
}
