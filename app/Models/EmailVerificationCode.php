<?php

namespace App\Models;

use App\Services\Auth\EmailVerificationService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['email', 'purpose', 'code_hash', 'attempts', 'expires_at', 'verified_at', 'verification_token_hash', 'consumed_at'])]
#[Hidden(['code_hash', 'verification_token_hash'])]
class EmailVerificationCode extends Model
{
    /** Validar el correo antes de crear la cuenta. */
    public const PURPOSE_REGISTER = 'register';

    /** Recuperar la contraseña de una cuenta existente. */
    public const PURPOSE_PASSWORD_RESET = 'password_reset';

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }

    /**
     * Etapa en la que va quien se está registrando:
     * pendiente (esperando el código) → verificado (falta tocar «Registrarme») → usado (cuenta creada).
     */
    public function status(): string
    {
        return match (true) {
            $this->consumed_at !== null => 'used',
            $this->verified_at !== null => 'verified',
            $this->attempts >= EmailVerificationService::MAX_ATTEMPTS => 'blocked',
            $this->expires_at->isPast() => 'expired',
            default => 'pending',
        };
    }

    public static function statusLabel(string $status, string $purpose = self::PURPOSE_REGISTER): string
    {
        return [
            'used' => $purpose === self::PURPOSE_PASSWORD_RESET ? 'Contraseña cambiada' : 'Cuenta creada',
            'verified' => $purpose === self::PURPOSE_PASSWORD_RESET ? 'Código validado' : 'Correo validado',
            'blocked' => 'Bloqueado por intentos',
            'expired' => 'Código vencido',
            'pending' => 'Esperando código',
        ][$status];
    }

    public static function statusColor(string $status): string
    {
        return [
            'used' => 'success',
            'verified' => 'info',
            'blocked' => 'danger',
            'expired' => 'gray',
            'pending' => 'warning',
        ][$status];
    }

    public static function purposeLabel(string $purpose): string
    {
        return $purpose === self::PURPOSE_PASSWORD_RESET ? 'Recuperar contraseña' : 'Registro';
    }
}
