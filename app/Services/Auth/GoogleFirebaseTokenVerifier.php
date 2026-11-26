<?php

namespace App\Services\Auth;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Valida un ID token de Firebase Authentication sin el SDK de administración,
 * siguiendo https://firebase.google.com/docs/auth/admin/verify-id-tokens:
 * firma RS256 con los certificados públicos de Google, "aud" = ID del proyecto,
 * "iss" = https://securetoken.google.com/{proyecto} y "sub" no vacío.
 */
class GoogleFirebaseTokenVerifier implements FirebaseTokenVerifier
{
    private const CERTS_URL = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';

    private const CERTS_CACHE_KEY = 'firebase.securetoken.certs';

    public function __construct(private readonly ?string $projectId) {}

    public function verify(string $idToken): FirebaseIdentity
    {
        if (blank($this->projectId)) {
            throw new FirebaseNotConfiguredException('Falta FIREBASE_PROJECT_ID en el .env.');
        }

        try {
            // Tolera pequeñas diferencias de reloj entre el servidor y Google.
            JWT::$leeway = 60;
            $claims = JWT::decode($idToken, $this->publicKeys());
        } catch (FirebaseNotConfiguredException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new InvalidFirebaseTokenException('Token de Firebase inválido: '.$e->getMessage(), previous: $e);
        }

        if (($claims->aud ?? null) !== $this->projectId
            || ($claims->iss ?? null) !== "https://securetoken.google.com/{$this->projectId}"
            || blank($claims->sub ?? null)) {
            throw new InvalidFirebaseTokenException('El token no pertenece a este proyecto de Firebase.');
        }

        return new FirebaseIdentity(
            uid: $claims->sub,
            email: isset($claims->email) ? mb_strtolower($claims->email) : null,
            emailVerified: (bool) ($claims->email_verified ?? false),
            name: $claims->name ?? null,
        );
    }

    /** @return array<string, Key> Certificados por "kid", en caché el tiempo que indica Google. */
    private function publicKeys(): array
    {
        $certs = Cache::get(self::CERTS_CACHE_KEY);

        if (! is_array($certs)) {
            $response = Http::timeout(10)->get(self::CERTS_URL)->throw();
            $certs = $response->json();

            preg_match('/max-age=(\d+)/', $response->header('Cache-Control'), $maxAge);
            Cache::put(self::CERTS_CACHE_KEY, $certs, (int) ($maxAge[1] ?? 3600));
        }

        return array_map(fn (string $pem) => new Key($pem, 'RS256'), $certs);
    }
}
