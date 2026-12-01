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
        // super_admin pasa por Gate::before: tiene todo, incluidos los permisos
        // que se generen después, sin tener que re-sincronizarlos.
        "'define_via_gate' => false," => "'define_via_gate' => true,",
        // Permisos en snake_case: view_any:user, update:user...
        "'case' => 'pascal'," => "'case' => 'snake',",
        // Los métodos de `resources.manage` reemplazan (no se suman a) los de `policies.methods`.
        "'merge' => true," => "'merge' => false,",
        // La auditoría solo se mira: sus únicos permisos son ver la lista y el detalle.
        "        'manage' => [\n            RoleResource::class => [" => "        'manage' => [\n            App\\Filament\\Admin\\Resources\\Activities\\ActivityResource::class => ['viewAny', 'view'],\n            RoleResource::class => [",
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

exit($failed ? 1 : 0);
