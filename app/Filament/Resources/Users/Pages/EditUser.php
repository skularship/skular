<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Actions\ResendVerificationEmailAction;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

/**
 * Edit page of the Pengguna resource (UserResource).
 */
class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ResendVerificationEmailAction::make(),
            DeleteAction::make(),
        ];
    }
}
