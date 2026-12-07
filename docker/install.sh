#!/bin/sh
# Crea el proyecto desde cero dentro del contenedor `app` (lo llama `make install`
# cuando src/ está vacío). Corre en /var/www/html (= src/) con el repo del starter
# montado en /starter (solo lectura).
#
# Las versiones mayores quedan fijas a propósito: los stubs están escritos para
# estas APIs. Para subir de versión mayor, cambiar acá, probar y ajustar stubs/.
set -eu

LARAVEL="^13.0"
REQUIRE="filament/filament:^5.0 bezhansalleh/filament-shield:^4.0 spatie/laravel-permission:^8.0 spatie/laravel-activitylog:^5.0 spatie/laravel-backup:^10.0"
REQUIRE_DEV="phpunit/phpunit:^13.0 pestphp/pest:^5.0 pestphp/pest-plugin-laravel:^5.0 pestphp/pest-plugin-livewire:^5.0 larastan/larastan:^3.0 laravel-lang/common:^6.0"
DB_NAME="$1"

step() { printf '\n==> %s\n' "$1"; }

step "Laravel ${LARAVEL} (composer create-project)"
composer create-project laravel/laravel . "$LARAVEL" --prefer-dist --no-interaction

step "Conexión a PostgreSQL, Redis y Mailpit en .env"
sh /starter/docker/patch-env.sh "$DB_NAME"
# El skeleton migra una SQLite de prueba al crearse; acá no se usa.
rm -f database/database.sqlite
# Archivos del skeleton que no aplican: guías para instalar PHP local (acá todo
# corre en Docker) y los tests de ejemplo.
rm -f AGENTS.md CLAUDE.md tests/Feature/ExampleTest.php tests/Unit/ExampleTest.php

step "Paquetes: Filament, Shield, permission, activitylog, backup"
# shellcheck disable=SC2086
composer require --no-interaction -W $REQUIRE

step "Paquetes de desarrollo: Pest, Larastan, traducciones (laravel-lang)"
# shellcheck disable=SC2086
composer require --dev --no-interaction -W $REQUIRE_DEV

step "Filament: panel builder y assets"
php artisan filament:install --panels --no-interaction

step "Configs y migraciones de los paquetes"
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider" --no-interaction
php artisan vendor:publish --tag=activitylog-migrations --no-interaction
php artisan vendor:publish --tag=activitylog-config --no-interaction
php artisan vendor:publish --provider="Spatie\Backup\BackupServiceProvider" --tag=backup-config --no-interaction
php artisan vendor:publish --tag=filament-shield-config --no-interaction
php /starter/docker/configure.php

step "Traducciones base de Laravel en inglés y español"
php artisan lang:add en es

step "Stubs del starter (modelo User, paneles, idioma, auditoría, tests...)"
cp -R /starter/stubs/. .

step "Español neutro con tú (Filament y Laravel)"
php scripts/lang-es-tu.php >/dev/null

step "Formato (Pint)"
vendor/bin/pint --quiet

printf '\n==> Proyecto creado en src/.\n'
