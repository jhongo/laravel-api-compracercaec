<?php

namespace App\Http\Requests\Auth;

/** Compara correos sin importar mayúsculas ni espacios: "Ana@Gmail.com " = "ana@gmail.com". */
trait NormalizesEmail
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }
}
