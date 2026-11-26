<?php

namespace App\Services\Auth;

/** Datos confiables extraídos de un ID token de Firebase ya validado. */
final readonly class FirebaseIdentity
{
    public function __construct(
        public string $uid,
        public ?string $email,
        public bool $emailVerified,
        public ?string $name,
    ) {}
}
