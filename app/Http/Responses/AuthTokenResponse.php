<?php

namespace App\Http\Responses;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/**
 * Respuesta común de registro y login: un token Sanctum por dispositivo.
 * La app lo guarda en el almacenamiento seguro del teléfono (Keychain / Keystore).
 */
final class AuthTokenResponse
{
    public const TOKEN_TTL_DAYS = 30;

    public static function make(User $user, string $deviceName, bool $isNewUser = false, int $status = 200): JsonResponse
    {
        $expiresAt = now()->addDays(self::TOKEN_TTL_DAYS);
        $token = $user->createToken($deviceName, ['*'], $expiresAt);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_expires_at' => $expiresAt->toIso8601String(),
            'is_new_user' => $isNewUser,
            'user' => new UserResource($user),
        ], $status);
    }
}
