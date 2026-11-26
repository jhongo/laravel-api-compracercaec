<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Datos personales')
                    ->columns(2)
                    ->schema([
                        ImageEntry::make('avatar_url')
                            ->label('Foto de perfil')
                            ->circular()
                            ->imageSize(96)
                            ->defaultImageUrl(fn (User $record): string => UsersTable::initialsAvatar($record))
                            ->columnSpanFull(),
                        TextEntry::make('first_names')->label('Nombres'),
                        TextEntry::make('last_names')->label('Apellidos')->placeholder('—'),
                        TextEntry::make('email')->label('Correo')->copyable(),
                        TextEntry::make('birth_date')->label('Fecha de nacimiento')->date('d/m/Y')->placeholder('No indicó'),
                        TextEntry::make('province')->label('Provincia')->placeholder('Sin elegir'),
                        TextEntry::make('postal_code')->label('Código postal')->placeholder('No indicó'),
                        TextEntry::make('address')->label('Dirección')->placeholder('No indicó')->columnSpanFull(),
                    ]),
                Section::make('Cuenta')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('method')
                            ->label('Registro')
                            ->state(fn (User $record): string => $record->isGoogleAccount() ? 'Google' : 'Correo')
                            ->badge()
                            ->color(fn (string $state): string => $state === 'Google' ? 'info' : 'gray'),
                        IconEntry::make('has_password')
                            ->label('Tiene contraseña')
                            ->state(fn (User $record): bool => $record->hasPassword())
                            ->boolean(),
                        TextEntry::make('email_verified_at')
                            ->label('Correo verificado')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('Sin verificar'),
                        TextEntry::make('created_at')->label('Registrado')->dateTime('d/m/Y H:i'),
                    ]),
                Section::make('Dispositivos con sesión abierta')
                    ->description('Una sesión por teléfono. Cada una vence a los 30 días.')
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('tokens')
                            ->hiddenLabel()
                            ->placeholder('Sin sesiones abiertas')
                            ->columns(4)
                            ->schema([
                                TextEntry::make('name')->label('Dispositivo'),
                                TextEntry::make('created_at')->label('Inició sesión')->dateTime('d/m/Y H:i'),
                                TextEntry::make('last_used_at')->label('Último uso')->since()->placeholder('Nunca'),
                                TextEntry::make('expires_at')->label('Vence')->date('d/m/Y')->placeholder('—'),
                            ]),
                    ]),
            ]);
    }
}
