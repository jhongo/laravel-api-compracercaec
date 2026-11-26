<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use App\Support\EcuadorProvinces;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll('10s')
            ->emptyStateHeading('Todavía no hay registros')
            ->emptyStateDescription('Cuando alguien cree una cuenta desde la app aparecerá aquí.')
            ->columns([
                ImageColumn::make('avatar_url')
                    ->label('')
                    ->circular()
                    ->imageSize(36)
                    ->defaultImageUrl(fn (User $record): string => self::initialsAvatar($record)),
                TextColumn::make('full_name')
                    ->label('Nombre')
                    ->description(fn (User $record): string => $record->email)
                    ->searchable(['first_names', 'last_names', 'email'])
                    ->sortable(['first_names', 'last_names']),
                TextColumn::make('method')
                    ->label('Registro')
                    ->state(fn (User $record): string => $record->isGoogleAccount() ? 'Google' : 'Correo')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Google' ? 'info' : 'gray'),
                IconColumn::make('email_verified_at')
                    ->label('Correo verificado')
                    ->state(fn (User $record): bool => $record->email_verified_at !== null)
                    ->boolean()
                    ->alignCenter(),
                TextColumn::make('province')
                    ->label('Provincia')
                    ->placeholder('Sin elegir')
                    ->sortable(),
                TextColumn::make('tokens_count')
                    ->label('Dispositivos')
                    ->counts('tokens')
                    ->tooltip('Sesiones abiertas en la app (una por teléfono)')
                    ->alignCenter(),
                TextColumn::make('created_at')
                    ->label('Registrado')
                    ->since()
                    ->dateTimeTooltip('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('google')
                    ->label('Método de registro')
                    ->placeholder('Todos')
                    ->trueLabel('Google')
                    ->falseLabel('Correo y contraseña')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('google_uid'),
                        false: fn (Builder $query) => $query->whereNull('google_uid'),
                    ),
                SelectFilter::make('province')
                    ->label('Provincia')
                    ->options(array_combine(EcuadorProvinces::ALL, EcuadorProvinces::ALL)),
                TernaryFilter::make('today')
                    ->label('Fecha')
                    ->placeholder('Cualquier fecha')
                    ->trueLabel('Registrados hoy')
                    ->falseLabel('Antes de hoy')
                    ->queries(
                        true: fn (Builder $query) => $query->whereDate('created_at', today()),
                        false: fn (Builder $query) => $query->whereDate('created_at', '<', today()),
                    ),
            ])
            ->recordActions([
                ViewAction::make(),
                static::revokeSessionsAction(),
                DeleteAction::make()
                    ->modalDescription('Se borra la cuenta y sus sesiones. El correo queda libre para registrarse de nuevo.'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /** Revoca todos los tokens: la app pedirá iniciar sesión otra vez (y apagará el inicio rápido). */
    public static function revokeSessionsAction(): Action
    {
        return Action::make('revokeSessions')
            ->label('Cerrar sesiones')
            ->icon(Heroicon::OutlinedArrowRightStartOnRectangle)
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading('¿Cerrar todas las sesiones?')
            ->modalDescription('El usuario tendrá que volver a iniciar sesión en la app. El inicio rápido con Face ID o huella se desactivará.')
            ->modalSubmitActionLabel('Cerrar sesiones')
            ->visible(fn (User $record): bool => $record->tokens()->exists())
            ->action(function (User $record): void {
                $count = $record->tokens()->delete();

                Notification::make()
                    ->title($count === 1 ? 'Se cerró 1 sesión' : "Se cerraron {$count} sesiones")
                    ->success()
                    ->send();
            });
    }

    /** Avatar con la inicial (SVG en línea, sin servicios externos) para quien no subió foto. */
    public static function initialsAvatar(User $user): string
    {
        $initial = mb_strtoupper(mb_substr($user->first_names ?: $user->email, 0, 1));
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="#445B74"/>'
            .'<text x="32" y="42" font-family="sans-serif" font-size="28" font-weight="600" fill="#F4EFE6" text-anchor="middle">'
            .htmlspecialchars($initial).'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
