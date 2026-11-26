<?php

namespace App\Services\Auth;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * No se pudo entregar el correo con el código. Al usuario se le muestra un mensaje
 * genérico (503); el detalle técnico (servidor, usuario SMTP) queda solo en el log.
 */
class VerificationEmailNotSentException extends RuntimeException
{
    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => 'No pudimos enviar el correo con el código. Inténtalo en unos minutos.',
        ], 503);
    }
}
