<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Responses\AuthTokenResponse;
use App\Models\User;
use App\Services\Auth\EmailVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Registro manual: exige haber validado el correo con el código. */
class RegisterController extends Controller
{
    public function __invoke(RegisterRequest $request, EmailVerificationService $verification): JsonResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data, $verification) {
            if (! $verification->consume($data['email'], $data['verification_token'])) {
                throw ValidationException::withMessages([
                    'verification_token' => 'Valida tu correo con el código antes de registrarte.',
                ]);
            }

            return User::create([
                ...collect($data)->except(['verification_token', 'device_name', 'password_confirmation'])->all(),
                'email_verified_at' => now(),
            ]);
        });

        return AuthTokenResponse::make($user, $data['device_name'], isNewUser: true, status: 201);
    }
}
