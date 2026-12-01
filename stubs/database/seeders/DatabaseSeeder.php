<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesSeeder::class);

        // Solo en local: un super admin de prueba para entrar enseguida.
        // En staging o producción el primero se crea con `make admin`.
        if (app()->isLocal()) {
            User::query()->firstOrCreate(
                ['email' => 'admin@example.com'],
                ['name' => 'Admin', 'password' => 'password', 'email_verified_at' => now()],
            )->assignRole(config('filament-shield.super_admin.name'));
        }
    }
}
