<?php

namespace App\Http\Requests\Auth;

use App\Support\EcuadorProvinces;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    use NormalizesEmail;

    public function rules(): array
    {
        return [
            'first_names' => ['required', 'string', 'max:100'],
            'last_names' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', 'unique:users,email'],
            // max:72: bcrypt ignora lo que pase de 72 bytes.
            'password' => ['required', 'string', 'max:72', 'confirmed', Password::min(8)->letters()->numbers()],
            'verification_token' => ['required', 'string'],
            'province' => ['required', Rule::in(EcuadorProvinces::ALL)],
            'address' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'digits:6'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'device_name' => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Ya existe una cuenta con este correo. Inicia sesión.',
        ];
    }
}
