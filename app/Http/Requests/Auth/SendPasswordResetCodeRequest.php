<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class SendPasswordResetCodeRequest extends FormRequest
{
    use NormalizesEmail;

    public function rules(): array
    {
        // Sin «exists:users»: la respuesta no debe revelar si el correo tiene cuenta.
        return [
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ];
    }
}
