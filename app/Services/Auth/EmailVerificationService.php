<?php

namespace App\Services\Auth;

use App\Mail\VerificationCodeMail;
use App\Models\EmailVerificationCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Códigos de 6 dígitos por correo, para dos flujos (EmailVerificationCode::PURPOSE_*):
 * validar el correo antes del registro y recuperar la contraseña.
 *  1. send(): genera un código de 6 dígitos y lo envía por correo.
 *  2. verify(): comprueba el código y entrega un token de un solo uso.
 *  3. consume(): el registro (o el cambio de contraseña) canjea ese token.
 * Un código o token de un flujo no sirve en el otro.
 */
class EmailVerificationService
{
    public const CODE_TTL_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    /** Tiempo para completar el registro después de validar el código. */
    public const TOKEN_TTL_MINUTES = 30;

    public function send(string $email, string $purpose = EmailVerificationCode::PURPOSE_REGISTER): void
    {
        $code = (string) random_int(100000, 999999);

        $pending = DB::transaction(function () use ($email, $code, $purpose) {
            // Un código nuevo invalida los anteriores que aún no se validaron.
            EmailVerificationCode::where('email', $email)->where('purpose', $purpose)->whereNull('verified_at')->delete();

            return EmailVerificationCode::create([
                'email' => $email,
                'purpose' => $purpose,
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
            ]);
        });

        try {
            Mail::to($email)->send(new VerificationCodeMail($code, self::CODE_TTL_MINUTES, $purpose));
        } catch (TransportExceptionInterface $e) {
            // El correo no salió (SMTP caído, credenciales mal…): el código no debe quedar vigente.
            $pending->delete();

            throw new VerificationEmailNotSentException(previous: $e);
        }
    }

    /**
     * @return string Token para enviar en el registro.
     *
     * @throws ValidationException Si el código no existe, venció, es incorrecto o se agotaron los intentos.
     */
    public function verify(string $email, string $code, string $purpose = EmailVerificationCode::PURPOSE_REGISTER): string
    {
        $pending = EmailVerificationCode::where('email', $email)
            ->where('purpose', $purpose)
            ->whereNull('verified_at')
            ->latest('id')
            ->first();

        if ($pending === null || $pending->expires_at->isPast()) {
            throw ValidationException::withMessages([
                'code' => 'El código venció o no existe. Solicita uno nuevo.',
            ]);
        }

        if ($pending->attempts >= self::MAX_ATTEMPTS) {
            throw ValidationException::withMessages([
                'code' => 'Demasiados intentos. Solicita un código nuevo.',
            ]);
        }

        if (! Hash::check($code, $pending->code_hash)) {
            $pending->increment('attempts');
            $remaining = self::MAX_ATTEMPTS - $pending->attempts;

            throw ValidationException::withMessages([
                'code' => $remaining > 0
                    ? "Código incorrecto. Te quedan {$remaining} ".($remaining === 1 ? 'intento.' : 'intentos.')
                    : 'Demasiados intentos. Solicita un código nuevo.',
            ]);
        }

        $token = Str::random(64);
        $pending->update([
            'verified_at' => now(),
            'verification_token_hash' => hash('sha256', $token),
        ]);

        return $token;
    }

    /**
     * Canjea el token de verificación. Devuelve false si no corresponde al correo,
     * ya se usó o venció.
     */
    public function consume(string $email, string $token, string $purpose = EmailVerificationCode::PURPOSE_REGISTER): bool
    {
        return DB::transaction(function () use ($email, $token, $purpose) {
            $verified = EmailVerificationCode::where('email', $email)
                ->where('purpose', $purpose)
                ->where('verification_token_hash', hash('sha256', $token))
                ->whereNull('consumed_at')
                ->where('verified_at', '>=', now()->subMinutes(self::TOKEN_TTL_MINUTES))
                ->lockForUpdate()
                ->first();

            if ($verified === null) {
                return false;
            }

            $verified->update(['consumed_at' => now()]);

            return true;
        });
    }
}
