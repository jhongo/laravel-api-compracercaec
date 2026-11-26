<?php

namespace App\Filament\Resources\EmailVerificationCodes;

use App\Filament\Resources\EmailVerificationCodes\Pages\ListEmailVerificationCodes;
use App\Filament\Resources\EmailVerificationCodes\Tables\EmailVerificationCodesTable;
use App\Models\EmailVerificationCode;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Registros en curso: cada fila es un «Validar» tocado en la app.
 * Muestra en qué paso va cada persona antes de que exista su cuenta.
 */
class EmailVerificationCodeResource extends Resource
{
    protected static ?string $model = EmailVerificationCode::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?string $modelLabel = 'verificación de correo';

    protected static ?string $pluralModelLabel = 'verificaciones de correo';

    protected static ?string $navigationLabel = 'Verificaciones de correo';

    // Títulos en español: solo la primera letra en mayúscula.
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $breadcrumb = 'Verificaciones de correo';

    protected static ?int $navigationSort = 2;

    public static function table(Table $table): Table
    {
        return EmailVerificationCodesTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmailVerificationCodes::route('/'),
        ];
    }
}
