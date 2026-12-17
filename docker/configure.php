<?php

/*
 * Ajusta los config/*.php que publican los paquetes (Shield, activitylog,
 * backup) a lo que pide el starter. Se corre una vez, desde src/, después de
 * vendor:publish.
 *
 * Cada reemplazo es exacto: si el texto original no aparece (porque una versión
 * nueva del paquete cambió su config), el script falla y avisa, en vez de dejar
 * la config a medio ajustar. Si ya está ajustado, lo saltea (idempotente).
 */

$patches = [
    'config/filament-shield.php' => [
        // super_admin por Gate (sin permisos asignados): tiene todo, incluidos los
        // permisos que se generen después, sin tener que re-sincronizarlos.
        "'define_via_gate' => false," => "'define_via_gate' => true,",
        // ...pero después de las policies (Gate::after): cuando una policy dice que
        // no (por ejemplo, borrar el rol super_admin o la auditoría), vale el no.
        "'intercept_gate' => 'before'," => "'intercept_gate' => 'after',",
        // Permisos en snake_case: view_any:user, update:user...
        "'case' => 'pascal'," => "'case' => 'snake',",
        // Los métodos de `resources.manage` reemplazan (no se suman a) los de `policies.methods`.
        "'merge' => true," => "'merge' => false,",
        // La auditoría solo se mira: sus únicos permisos son ver la lista y el detalle.
        "        'manage' => [\n            RoleResource::class => [" => "        'manage' => [\n            App\\Filament\\Admin\\Resources\\Activities\\ActivityResource::class => ['viewAny', 'view'],\n            RoleResource::class => [",
    ],
    'config/auth.php' => [
        // Login y recuperación de contraseña sin distinguir mayúsculas en el email.
        "'driver' => 'eloquent'," => "'driver' => 'eloquent-ci',",
    ],
    'config/activitylog.php' => [
        // Retención de la auditoría: 3 años (ver 07-seguridad).
        "'clean_after_days' => 365," => "'clean_after_days' => env('ACTIVITYLOG_CLEAN_AFTER_DAYS', 1095),",
    ],
    'config/backup.php' => [
        // Destinos por .env: en local `local`; en producción, por ejemplo `s3`.
        "'disks' => [\n                'local',\n            ]," => "'disks' => explode(',', env('BACKUP_DISKS', 'local')),",
        "'disks' => ['local']," => "'disks' => explode(',', env('BACKUP_DISKS', 'local')),",
        "'to' => 'your@example.com'," => "'to' => env('BACKUP_NOTIFICATION_EMAIL', 'admin@example.com'),",
        // Nombre fijo (carpeta de los backups), no derivado de APP_NAME: si cambiara,
        // el monitor y la limpieza dejarían de ver los backups anteriores.
        "'name' => env('APP_NAME', 'laravel-backup')," => "'name' => env('BACKUP_NAME', 'laravel-backup'),",
        // Solo los archivos subidos (storage/app). El código está en git: respaldarlo
        // no sirve y metería el .env (con secretos) dentro del zip.
        "                    base_path(),\n                    // storage_path(),  // Include if you use zero downtime deployments and don't follow symlinks\n" => "                    storage_path('app'),\n",
        "                    base_path('vendor'),\n                    base_path('node_modules'),\n                    storage_path('framework'),\n" => "                    storage_path('app/backup-temp'),\n                    // Los backups del disco `local` viven acá: no respaldar los backups.\n                    storage_path('app/private/'.env('BACKUP_NAME', 'laravel-backup')),\n",
        // Rutas relativas a storage/app en el zip: iguales en cualquier entorno.
        "'relative_path' => null," => "'relative_path' => storage_path('app'),",
        // Después de crear el zip, verifica que se pueda abrir.
        "'verify_backup' => false," => "'verify_backup' => true,",
        // Solo se avisa cuando algo falla: un mail diario de que salió bien es ruido.
        "BackupWasSuccessfulNotification::class => ['mail']," => "BackupWasSuccessfulNotification::class => [],",
        "HealthyBackupWasFoundNotification::class => ['mail']," => "HealthyBackupWasFoundNotification::class => [],",
        "CleanupWasSuccessfulNotification::class => ['mail']," => "CleanupWasSuccessfulNotification::class => [],",
        // Retención: 7 diarios, 4 semanales, 6 mensuales.
        "'keep_daily_backups_for_days' => 16," => "'keep_daily_backups_for_days' => 7,",
        "'keep_weekly_backups_for_weeks' => 8," => "'keep_weekly_backups_for_weeks' => 4,",
        "'keep_monthly_backups_for_months' => 4," => "'keep_monthly_backups_for_months' => 6,",
    ],
];

$failed = false;

foreach ($patches as $file => $replacements) {
    $content = file_get_contents($file);

    foreach ($replacements as $search => $replace) {
        if (str_contains($content, $search)) {
            $content = str_replace($search, $replace, $content);
        } elseif (! str_contains($content, $replace)) {
            fwrite(STDERR, "configure.php: no se encontró en {$file}:\n  {$search}\n");
            $failed = true;
        }
    }

    file_put_contents($file, $content);
    echo "configure.php: {$file} ajustado.\n";
}

// activitylog publica su migración sin down(): migrate:rollback dejaba la tabla.
foreach (glob('database/migrations/*_create_activity_log_table.php') as $file) {
    $content = file_get_contents($file);

    if (! str_contains($content, 'function down')) {
        $content = preg_replace(
            '/\n};\s*$/',
            "\n\n    public function down(): void\n    {\n        Schema::dropIfExists('activity_log');\n    }\n};\n",
            $content,
            1,
            $count,
        );

        if ($count !== 1) {
            fwrite(STDERR, "configure.php: no se pudo agregar down() a {$file}\n");
            $failed = true;
        }

        file_put_contents($file, $content);
        echo "configure.php: {$file} con down().\n";
    }
}

exit($failed ? 1 : 0);
