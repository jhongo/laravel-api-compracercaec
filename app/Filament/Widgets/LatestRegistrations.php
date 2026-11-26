<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestRegistrations extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Últimos registros';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => User::query()->where('is_admin', false)->latest()->limit(5))
            ->paginated(false)
            ->poll('10s')
            ->emptyStateHeading('Todavía no hay registros')
            ->columns([
                TextColumn::make('full_name')
                    ->label('Nombre')
                    ->description(fn (User $record): string => $record->email),
                TextColumn::make('method')
                    ->label('Registro')
                    ->state(fn (User $record): string => $record->isGoogleAccount() ? 'Google' : 'Correo')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Google' ? 'info' : 'gray'),
                TextColumn::make('province')->label('Provincia')->placeholder('Sin elegir'),
                TextColumn::make('created_at')->label('Registrado')->since(),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Ver')
                    ->url(fn (User $record): string => UserResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
