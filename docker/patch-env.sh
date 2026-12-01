#!/bin/sh
# Ajusta src/.env (y src/.env.example) para este stack, una sola vez e idempotente.
#
# Estas variables viven SOLO en .env, nunca como `environment:` del contenedor:
# Laravel lee $_SERVER antes que .env, y una variable real del contenedor no la
# puede pisar phpunit.xml. Dejándolas acá, phpunit.xml manda en los tests
# (base `testing`, cache array, cola sync, mail array) sin configuración extra.
# DB_HOST, REDIS_HOST, MAIL_HOST, etc. sí van por environment: en docker-compose.yml.
set -eu
DB_NAME="$1"

set_var() {
    file="$1"; key="$2"; value="$3"
    if grep -q "^${key}=" "$file"; then
        sed -i "s|^${key}=.*|${key}=${value}|" "$file"
    elif grep -q "^# *${key}=" "$file"; then
        sed -i "s|^# *${key}=.*|${key}=${value}|" "$file"
    else
        echo "${key}=${value}" >> "$file"
    fi
}

for f in .env .env.example; do
    [ -f "$f" ] || continue
    set_var "$f" DB_CONNECTION pgsql
    set_var "$f" DB_HOST postgres
    set_var "$f" DB_PORT 5432
    set_var "$f" DB_DATABASE "$DB_NAME"
    set_var "$f" DB_USERNAME laravel
    set_var "$f" DB_PASSWORD secret
    set_var "$f" SESSION_DRIVER redis
    set_var "$f" QUEUE_CONNECTION redis
    set_var "$f" CACHE_STORE redis
    set_var "$f" REDIS_HOST redis
    set_var "$f" MAIL_MAILER smtp
    set_var "$f" MAIL_HOST mailpit
    set_var "$f" MAIL_PORT 1025
    set_var "$f" APP_LOCALE en
    set_var "$f" APP_FALLBACK_LOCALE en
    set_var "$f" APP_FAKER_LOCALE en_US
    set_var "$f" APP_URL "http://localhost:${APP_PORT:-8000}"
    # Roles que entran a /admin (coma separados). Ver config/starter.php.
    set_var "$f" ADMIN_ROLES super_admin
    # Backups (spatie/laravel-backup): destino(s), cifrado del zip y a quién avisar.
    set_var "$f" BACKUP_DISKS local
    grep -q '^BACKUP_ARCHIVE_PASSWORD=' "$f" || echo "BACKUP_ARCHIVE_PASSWORD=" >> "$f"
    set_var "$f" BACKUP_NOTIFICATION_EMAIL admin@example.com
done

echo ".env: pgsql (${DB_NAME}), redis para sesión/cola/caché, mail a Mailpit."
