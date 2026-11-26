<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SendEmailCodeRequest;
use App\Http\Requests\Auth\VerifyEmailCodeRequest;
use App\Services\Auth\EmailVerificationService;
use Illuminate\Http\JsonResponse;

/** Paso previo al registro: validar que el correo es del usuario. */
class EmailCodeController extends Controller
{
    public function __construct(private readonly EmailVerificationService $verification) {}

    public function send(SendEmailCodeRequest $request): JsonResponse
    {
        $this->verification->send($request->validated('email'));

        return response()->json([
            'message' => 'Te enviamos un código de 6 dígitos a tu correo.',
            'expires_in' => EmailVerificationService::CODE_TTL_MINUTES * 60,
            'resend_in' => 60,
        ]);
    }

    public function verify(VerifyEmailCodeRequest $request): JsonResponse
    {
        $token = $this->verification->verify($request->validated('email'), $request->validated('code'));

        return response()->json([
            'message' => 'Correo validado.',
            'verification_token' => $token,
            'expires_in' => EmailVerificationService::TOKEN_TTL_MINUTES * 60,
        ]);
    }
}
