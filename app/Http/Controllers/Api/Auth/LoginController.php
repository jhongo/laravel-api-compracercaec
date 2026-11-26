<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Responses\AuthTokenResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function __invoke(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if ($user !== null && ! $user->hasPassword()) {
            throw ValidationException::withMessages([
                'email' => 'Esta cuenta se creó con Google. Usa «Continuar con Google».',
            ]);
        }

        // Mismo mensaje si el correo no existe o la contraseña está mal: no revela qué correos están registrados.
        if ($user === null || ! Hash::check($request->validated('password'), $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Correo o contraseña incorrectos.',
            ]);
        }

        return AuthTokenResponse::make($user, $request->validated('device_name'));
    }
}
