<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\Schemas\UserInfolist;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Cuentas creadas desde la app móvil. Solo lectura: los usuarios se registran en la app,
 * aquí se consultan, se les cierran las sesiones o se borran (útil para repetir pruebas).
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $modelLabel = 'usuario';

    protected static ?string $pluralModelLabel = 'usuarios';

    protected static ?string $navigationLabel = 'Usuarios de la app';

    // Títulos en español: solo la primera letra en mayúscula.
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $breadcrumb = 'Usuarios de la app';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'email';

    /** Los administradores del panel no son usuarios de la app. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('is_admin', false);
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getEloquentQuery()->whereDate('created_at', today())->count() ?: null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Registrados hoy';
    }

    public static function infolist(Schema $schema): Schema
    {
        return UserInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'view' => ViewUser::route('/{record}'),
        ];
    }
}
