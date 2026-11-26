<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Datos del proveedor que pide la app en el registro, y soporte para cuentas
 * creadas con Google (sin contraseña).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('name', 'first_names');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('last_names')->default('')->after('first_names');
            // Nula en las cuentas que solo usan Google.
            $table->string('password')->nullable()->change();
            // "sub" del token de Firebase: identifica al usuario de Google aunque cambie su correo.
            $table->string('google_uid')->nullable()->unique()->after('password');
            $table->string('province')->nullable()->after('google_uid');
            $table->string('address')->nullable()->after('province');
            $table->string('postal_code', 10)->nullable()->after('address');
            $table->date('birth_date')->nullable()->after('postal_code');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_uid']);
            $table->dropColumn(['last_names', 'google_uid', 'province', 'address', 'postal_code', 'birth_date']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('first_names', 'name');
        });
    }
};
