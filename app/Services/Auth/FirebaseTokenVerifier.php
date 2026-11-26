<?php

namespace App\Services\Auth;

interface FirebaseTokenVerifier
{
    /**
     * @throws InvalidFirebaseTokenException Si el token no es válido para este proyecto.
     * @throws FirebaseNotConfiguredException Si falta FIREBASE_PROJECT_ID.
     */
    public function verify(string $idToken): FirebaseIdentity;
}
