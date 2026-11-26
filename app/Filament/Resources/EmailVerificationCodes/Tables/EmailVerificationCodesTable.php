<?php

namespace App\Filament\Resources\EmailVerificationCodes\Tables;

use App\Models\EmailVerificationCode;
use App\Services\Auth\EmailVerificationService;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EmailVerificationCodesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll('10s')
            ->emptyStateHeading('Nadie ha pedido un código todavía')
            ->emptyStateDescription('Aparecerá aquí cuando alguien toque «Validar» en el registro de la app.')
            ->columns([
                TextColumn::make('email')
                    ->label('Correo')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('purpose')
                    ->label('Para')
                    ->formatStateUsing(fn (string $state): string => EmailVerificationCode::purposeLabel($state))
                    ->badge()
                    ->color(fn (string $state): string => $state === EmailVerificationCode::PURPOSE_PASSWORD_RESET ? 'warning' : 'primary'),
                TextColumn::make('status')
                    ->label('Paso')
                    ->state(fn (EmailVerificationCode $record): string => $record->status())
                    ->formatStateUsing(fn (string $state, EmailVerificationCode $record): string => EmailVerificationCode::statusLabel($state, $record->purpose))
                    ->color(fn (string $state): string => EmailVerificationCode::statusColor($state))
                    ->badge(),
                TextColumn::make('attempts')
                    ->label('Intentos fallidos')
                    ->formatStateUsing(fn (int $state): string => $state.' de '.EmailVerificationService::MAX_ATTEMPTS)
                    ->alignCenter(),
                TextColumn::make('created_at')
                    ->label('Código enviado')
                    ->since()
                    ->dateTimeTooltip('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('expires_at')
                    ->label('Vence')
                    ->dateTime('H:i')
                    ->dateTimeTooltip('d/m/Y H:i'),
            ])
            ->filters([
                SelectFilter::make('purpose')
                    ->label('Para')
                    ->options([
                        EmailVerificationCode::PURPOSE_REGISTER => 'Registro',
                        EmailVerificationCode::PURPOSE_PASSWORD_RESET => 'Recuperar contraseña',
                    ]),
                SelectFilter::make('status')
                    ->label('Paso')
                    ->options([
                        'pending' => 'Esperando código',
                        'verified' => 'Código validado',
                        'used' => 'Completado',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'pending' => $query->whereNull('verified_at')->where('expires_at', '>', now())
                            ->where('attempts', '<', EmailVerificationService::MAX_ATTEMPTS),
                        'verified' => $query->whereNotNull('verified_at')->whereNull('consumed_at'),
                        'used' => $query->whereNotNull('consumed_at'),
                        default => $query,
                    }),
            ])
            ->recordActions([
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
