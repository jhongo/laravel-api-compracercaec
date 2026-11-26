<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\SendPasswordResetCodeRequest;
use App\Http\Requests\Auth\VerifyEmailCodeRequest;
use App\Http\Responses\AuthTokenResponse;
use App\Models\EmailVerificationCode;
use App\Models\User;
use App\Services\Auth\EmailVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Recuperar la contraseña con un código por correo:
 *  1. send-code: si el correo tiene cuenta, envía un código (la respuesta es la misma exista o no).
 *  2. verify-code: el código correcto entrega un token de un solo uso.
 *  3. reset: con ese token se guarda la contraseña nueva, se cierran las demás sesiones
 *     y se inicia sesión en este teléfono.
 * Las cuentas creadas con Google también pueden usarlo para tener contraseña.
 */
class PasswordResetController extends Controller
{
    private const PURPOSE = EmailVerificationCode::PURPOSE_PASSWORD_RESET;

    public function __construct(private readonly EmailVerificationService $verification) {}

    public function send(SendPasswordResetCodeRequest $request): JsonResponse
    {
        $email = $request->validated('email');

        if (User::where('email', $email)->where('is_admin', false)->exists()) {
            $this->verification->send($email, self::PURPOSE);
        }

        return response()->json([
            'message' => 'Si hay una cuenta con ese correo, te enviamos un código de 6 dígitos.',
            'expires_in' => EmailVerificationService::CODE_TTL_MINUTES * 60,
            'resend_in' => 60,
        ]);
    }

    public function verify(VerifyEmailCodeRequest $request): JsonResponse
    {
        $token = $this->verification->verify($request->validated('email'), $request->validated('code'), self::PURPOSE);

        return response()->json([
            'message' => 'Código correcto. Ahora elige tu nueva contraseña.',
            'reset_token' => $token,
            'expires_in' => EmailVerificationService::TOKEN_TTL_MINUTES * 60,
        ]);
    }

    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $user = User::where('email', $data['email'])->where('is_admin', false)->first();

            if ($user === null || ! $this->verification->consume($data['email'], $data['reset_token'], self::PURPOSE)) {
                throw ValidationException::withMessages([
                    'reset_token' => 'El código venció o ya se usó. Solicita uno nuevo.',
                ]);
            }

            $user->forceFill([
                'password' => $data['password'],
                // Quien recibió el código demostró que el correo es suyo.
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();

            // La contraseña cambió: se cierran todas las sesiones (y el inicio rápido de otros teléfonos).
            $user->tokens()->delete();

            return $user;
        });

        return AuthTokenResponse::make($user, $data['device_name']);
    }
}
