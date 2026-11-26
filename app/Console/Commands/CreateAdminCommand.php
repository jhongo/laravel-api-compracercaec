<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Crea (o promueve) una cuenta con acceso al panel /admin.
 * No se usa «make:filament-user» porque la tabla users no tiene columna «name».
 */
#[Signature('admin:create {email? : Correo del administrador} {--password= : Contraseña (si no se indica, se pregunta)}')]
#[Description('Crea una cuenta de administrador para el panel /admin')]
class CreateAdminCommand extends Command
{
    public function handle(): int
    {
        $email = mb_strtolower(trim($this->argument('email') ?? text('Correo del administrador', required: true)));
        $plain = $this->option('password') ?? password('Contraseña (mínimo 8, con letras y números)', required: true);

        $validator = Validator::make(
            ['email' => $email, 'password' => $plain],
            ['email' => ['required', 'email'], 'password' => ['required', Password::min(8)->letters()->numbers()]],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $email]);
        $isNew = ! $user->exists;

        if ($isNew) {
            $user->first_names = 'Administrador';
            $user->last_names = '';
            $user->email_verified_at = now();
        }

        $user->password = $plain;
        $user->is_admin = true;
        $user->save();

        $this->info($isNew
            ? "Administrador creado: {$email}"
            : "La cuenta {$email} ahora es administradora (se actualizó su contraseña).");
        $this->line('Entra en '.rtrim(config('app.url'), '/').'/admin');

        return self::SUCCESS;
    }
}
