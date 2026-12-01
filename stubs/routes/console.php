<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

// Copias de seguridad (spatie/laravel-backup). Destino y retención en config/backup.php.
Schedule::command('backup:clean')->daily()->at('02:30');
Schedule::command('backup:run')->daily()->at('03:00');
Schedule::command('backup:monitor')->daily()->at('09:00');

// Auditoría: borra lo que supera la retención de config/activitylog.php.
Schedule::command('activitylog:clean')->monthly();
