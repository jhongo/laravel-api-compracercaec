<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\Tables\UsersTable;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;

class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UsersTable::revokeSessionsAction(),
            DeleteAction::make()
                ->modalDescription('Se borra la cuenta y sus sesiones. El correo queda libre para registrarse de nuevo.'),
        ];
    }
}
