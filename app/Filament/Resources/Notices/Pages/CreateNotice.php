<?php

namespace App\Filament\Resources\Notices\Pages;

use App\Filament\Resources\Notices\NoticeResource;
use Filament\Resources\Pages\CreateRecord;

/**
 * Create page of the notification resource (NoticeResource).
 */
class CreateNotice extends CreateRecord
{
    protected static string $resource = NoticeResource::class;
}
