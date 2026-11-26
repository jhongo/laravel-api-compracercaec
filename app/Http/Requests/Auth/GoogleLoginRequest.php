<?php

namespace App\Http\Requests\Auth;

use App\Support\EcuadorProvinces;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GoogleLoginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'id_token' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
            // Opcional: si la app ya conoce la provincia, se guarda al crear la cuenta.
            'province' => ['nullable', Rule::in(EcuadorProvinces::ALL)],
        ];
    }
}
