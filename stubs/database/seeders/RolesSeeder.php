<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Roles base del starter. Cada proyecto agrega los suyos acá (y, si deben
 * entrar a /admin, también en ADMIN_ROLES / config('starter.admin_roles')).
 * Los permisos por recurso los genera Shield: `php artisan shield:generate --all --panel=admin`.
 */
class RolesSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Soporte técnico: todo, vía Gate::before (config filament-shield.super_admin).
        Role::findOrCreate(config('filament-shield.super_admin.name'), 'web');

        // Acceso mínimo al portal, sin permisos extra.
        Role::findOrCreate(config('filament-shield.panel_user.name'), 'web');
    }
}
