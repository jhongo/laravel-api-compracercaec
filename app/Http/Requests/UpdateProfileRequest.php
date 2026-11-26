<?php

namespace App\Http\Requests;

use App\Support\EcuadorProvinces;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Actualización parcial (PATCH): solo se validan los campos enviados. */
class UpdateProfileRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'first_names' => ['sometimes', 'required', 'string', 'max:100'],
            'last_names' => ['sometimes', 'required', 'string', 'max:100'],
            'province' => ['sometimes', 'required', Rule::in(EcuadorProvinces::ALL)],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'postal_code' => ['sometimes', 'nullable', 'digits:6'],
            'birth_date' => ['sometimes', 'nullable', 'date', 'before:today'],
        ];
    }
}
