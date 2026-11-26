<?php

namespace App\Models;

use App\Services\Profile\AvatarService;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'first_names', 'last_names', 'email', 'password', 'google_uid',
    'province', 'address', 'postal_code', 'birth_date', 'email_verified_at',
])]
#[Hidden(['password', 'remember_token', 'google_uid', 'avatar_path'])]
class User extends Authenticatable implements FilamentUser, HasName
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'birth_date' => 'date',
            'is_admin' => 'boolean',
            'avatar_updated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Al borrar la cuenta (p. ej. desde el panel) también se borra su foto.
        static::deleting(function (User $user) {
            if ($user->avatar_path !== null) {
                AvatarService::disk()->delete($user->avatar_path);
            }
        });
    }

    /**
     * URL firmada de la foto, con el host de quien pregunta (la app por la red local, el
     * panel por .test). Cambia con cada foto nueva (?v=), así las cachés no muestran la vieja.
     */
    protected function avatarUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->avatar_path === null ? null : url(URL::signedRoute(
            'avatars.show',
            ['user' => $this->id, 'v' => $this->avatar_updated_at?->timestamp ?? 0],
            absolute: false,
        )));
    }

    /** Nombre completo para mostrar. */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn () => trim("{$this->first_names} {$this->last_names}"));
    }

    public function hasPassword(): bool
    {
        return $this->password !== null;
    }

    /** Se registró con Google (aunque luego haya puesto contraseña). */
    public function isGoogleAccount(): bool
    {
        return $this->google_uid !== null;
    }

    /** Solo los administradores entran al panel; los usuarios de la app no. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_admin === true;
    }

    public function getFilamentName(): string
    {
        return $this->full_name !== '' ? $this->full_name : $this->email;
    }
}
