<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\GoogleLoginRequest;
use App\Http\Responses\AuthTokenResponse;
use App\Models\User;
use App\Services\Auth\FirebaseIdentity;
use App\Services\Auth\FirebaseNotConfiguredException;
use App\Services\Auth\FirebaseTokenVerifier;
use App\Services\Auth\InvalidFirebaseTokenException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Login y registro con Google en un solo paso. La app inicia sesión con
 * Google/Firebase y envía el ID token; aquí se valida y se busca o crea la cuenta.
 */
class GoogleLoginController extends Controller
{
    public function __invoke(GoogleLoginRequest $request, FirebaseTokenVerifier $verifier): JsonResponse
    {
        try {
            $identity = $verifier->verify($request->validated('id_token'));
        } catch (FirebaseNotConfiguredException $e) {
            Log::error($e->getMessage());

            return response()->json(['message' => 'El inicio de sesión con Google no está configurado en el servidor.'], 503);
        } catch (InvalidFirebaseTokenException $e) {
            Log::warning($e->getMessage());

            return response()->json(['message' => 'No pudimos validar tu cuenta de Google. Inténtalo de nuevo.'], 401);
        }

        if ($identity->email === null || ! $identity->emailVerified) {
            return response()->json(['message' => 'Tu cuenta de Google no tiene un correo verificado.'], 422);
        }

        [$user, $isNew] = DB::transaction(fn () => $this->findOrCreateUser($identity, $request->validated('province')));

        return AuthTokenResponse::make($user, $request->validated('device_name'), $isNew, $isNew ? 201 : 200);
    }

    /** @return array{0: User, 1: bool} Usuario y si se acaba de crear. */
    private function findOrCreateUser(FirebaseIdentity $identity, ?string $province): array
    {
        $user = User::where('google_uid', $identity->uid)->first();
        if ($user !== null) {
            return [$user, false];
        }

        // Ya se registró con correo y contraseña: se vincula Google a esa cuenta
        // (Google garantiza que el correo es suyo), en vez de duplicarla.
        $user = User::where('email', $identity->email)->first();
        if ($user !== null) {
            $user->forceFill([
                'google_uid' => $identity->uid,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();

            return [$user, false];
        }

        [$firstNames, $lastNames] = $this->splitName($identity->name ?? '');

        $user = User::create([
            'first_names' => $firstNames !== '' ? $firstNames : 'Proveedor',
            'last_names' => $lastNames,
            'email' => $identity->email,
            'google_uid' => $identity->uid,
            'province' => $province,
            'email_verified_at' => now(),
        ]);

        return [$user, true];
    }

    /**
     * Google entrega el nombre completo en un solo texto. En Ecuador lo usual son dos
     * nombres y dos apellidos, así que se divide por la mitad: "Ana María Pérez López"
     * → ["Ana María", "Pérez López"]. El usuario lo puede corregir en su perfil.
     *
     * @return array{0: string, 1: string}
     */
    private function splitName(string $fullName): array
    {
        $words = preg_split('/\s+/', trim($fullName), flags: PREG_SPLIT_NO_EMPTY);
        $half = intdiv(count($words), 2) ?: count($words);

        return [implode(' ', array_slice($words, 0, $half)), implode(' ', array_slice($words, $half))];
    }
}
