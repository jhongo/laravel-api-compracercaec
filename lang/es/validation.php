<?php

// Mensajes en español para las reglas que usa la API. La app los muestra tal cual bajo cada campo.
return [
    'before' => 'La :attribute debe ser anterior a hoy.',
    'confirmed' => 'Las contraseñas no coinciden.',
    'date' => 'La :attribute no es una fecha válida.',
    'digits' => 'El :attribute debe tener :digits dígitos.',
    'email' => 'Escribe un correo electrónico válido.',
    'in' => 'Elige una :attribute de la lista.',
    'max' => [
        'string' => 'El :attribute no puede tener más de :max caracteres.',
    ],
    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El :attribute debe ser texto.',
    'unique' => 'Este :attribute ya está registrado.',
    'password' => [
        'letters' => 'La contraseña debe tener al menos una letra.',
        'numbers' => 'La contraseña debe tener al menos un número.',
        'min' => 'La contraseña debe tener al menos :min caracteres.',
        'mixed' => 'La contraseña debe tener mayúsculas y minúsculas.',
        'symbols' => 'La contraseña debe tener al menos un símbolo.',
        'uncompromised' => 'Esta contraseña apareció en una filtración de datos. Elige otra.',
    ],

    'attributes' => [
        'first_names' => 'nombres',
        'last_names' => 'apellidos',
        'email' => 'correo',
        'reset_token' => 'código',
        'password' => 'contraseña',
        'code' => 'código',
        'verification_token' => 'validación del correo',
        'province' => 'provincia',
        'address' => 'dirección',
        'postal_code' => 'código postal',
        'birth_date' => 'fecha de nacimiento',
        'device_name' => 'nombre del dispositivo',
        'id_token' => 'token de Google',
    ],
];
