<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\ListRecords;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected static ?string $title = 'Usuarios de la app';

    public function getSubheading(): ?string
    {
        return 'Cuentas creadas desde la app. La lista se actualiza sola cada 10 segundos.';
    }
}
