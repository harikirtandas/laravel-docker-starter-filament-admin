<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Preferencias: idioma de la interfaz y zona horaria (la base guarda en UTC).
            $table->string('locale', 5)->nullable()->after('email');
            $table->string('timezone', 64)->nullable()->after('locale');
            $table->boolean('is_active')->default(true)->after('timezone');

            // 2FA de Filament: app TOTP (con códigos de recuperación) o código por email.
            // Los traits del modelo los castean como `encrypted`.
            $table->text('app_authentication_secret')->nullable();
            $table->text('app_authentication_recovery_codes')->nullable();
            $table->boolean('has_email_authentication')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'locale',
                'timezone',
                'is_active',
                'app_authentication_secret',
                'app_authentication_recovery_codes',
                'has_email_authentication',
            ]);
        });
    }
};
