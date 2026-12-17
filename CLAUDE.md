# laravel-docker-starter-filament-admin

Contexto para Claude Code (y para quien llegue al repo). Idioma de trabajo: español. Nombres de clases, tablas y variables en inglés.

## Qué es

- Starter de la familia `laravel-docker-starter-*`: Laravel 13 + **Filament 5** (paneles `/admin` y `/portal`) + **PostgreSQL 17** + Redis + Mailpit, con Shield/permission, activitylog, backup, 2FA y EN/ES.
- **En el repo del template**, `src/` está en `.gitignore`: se versiona la receta (`docker/`, `stubs/`, `Makefile`), no el código. **En un proyecto creado desde el template**, después de `make track-src`, `src/` es la app y se versiona.
- Antes de tocar algo, mirá si estás en el template (no hay `src/` versionado) o en un proyecto (sí lo hay). Las mejoras del andamiaje van en el template; las de la app, en `src/` del proyecto.

## Qué entra al template y qué no

El template es la base de **cualquier** plataforma de gestión con Laravel + Filament, no la copia de un
proyecto. Los proyectos creados desde él **no reciben sus cambios** (copian `src/` una sola vez): lo que
se agrega acá solo le sirve al próximo proyecto y se mantiene dos veces. Por eso:

1. **Siempre:** errores y fallas de seguridad en lo que el template ya trae.
2. **Siempre:** mejoras de la infraestructura de desarrollo (Docker, Makefile, CI, convenciones).
3. **Funcionalidades nuevas, solo si cualquier proyecto de la familia las necesita desde el primer
   día** (por ejemplo, las invitaciones: no hay registro abierto).
4. **Lo demás, con la "regla de dos":** recién cuando un segundo proyecto lo necesite de verdad (por
   ejemplo, una imagen de producción o backups a S3 con prueba de restauración).
5. **Nunca** nada de una institución o un dominio concreto (personas, perfiles, roles de negocio).

Los cambios desde un proyecto se traen **juntos, al cerrar una fase del proyecto**, con una sola
instalación de prueba (`docker compose down -v && rm -rf src && make install && make check`).

## Cómo se trabaja

- Todo corre en Docker: `docker compose exec app php artisan ...`, `make shell`, `make tinker`, `make db-shell` (psql). No hace falta PHP local.
- Antes de dar algo por terminado: `make check` (Pint `--test`, Larastan nivel 6, Pest). Es lo mismo que corre el CI.
- Recurso nuevo de Filament: `php artisan make:filament-resource Model --panel=admin`, después `php artisan shield:generate --all --panel=admin --ignore-existing-policies` y `make lint` (Pint agrega `declare(strict_types=1)`, que el test de arquitectura exige en `App\`).
- **Español neutro con *tú*** ("Elige tu contraseña"): ni voseo ni *usted*. Filament viene en *usted*: `scripts/lang-es-tu.php` (`make lang-es`, lo corre `make install`) genera `lang/vendor/<paquete>/es/…` con solo las frases reemplazadas y ajusta las de Laravel; falla si una frase ya no existe. Correrlo después de actualizar Filament.
- Textos visibles siempre con `__()`, con la clave en `lang/en/*.php` **y** en `lang/es/*.php`. `tests/Feature/TranslationsTest.php` falla si falta alguna.

## Decisiones que no hay que deshacer sin pensarlo

- **`DB_CONNECTION`, `DB_DATABASE`, `CACHE_STORE`, `QUEUE_CONNECTION`, `SESSION_DRIVER` y `MAIL_MAILER` NUNCA van en `environment:` del compose.** Viven en `src/.env` (los escribe `docker/patch-env.sh`). Laravel lee `$_SERVER` antes que `.env`, y una variable real del contenedor no la puede pisar `phpunit.xml`: los tests dejarían de ir a la base `testing`. `DB_HOST`, `REDIS_HOST` y `MAIL_HOST` sí van en `environment:`.
- **Tests contra PostgreSQL** (base `testing`, creada por `docker/postgres/init-testing-db.sh` al iniciar el volumen), no SQLite.
- **`super_admin` vía `Gate::after`** (`filament-shield.super_admin.define_via_gate = true` e `intercept_gate = 'after'`): todos los permisos, pero las reglas de las policies valen también para él. Con `before` las salteaba. Las policies que protegen a `super_admin` lo dejan pasar a él mismo (`RolePolicy`, `UserPolicy`). Permisos en `snake` con `:` (`view_any:user`). Los métodos por recurso salen de `resources.manage` con `policies.merge = false`.
- **Auditoría de solo lectura:** `App\Policies\ActivityPolicy` devuelve `false` en create/update/delete. Está en `stubs/` para que Shield no la regenere (`--ignore-existing-policies`). `ActivityPolicy` y `RolePolicy` (modelos de paquetes) se registran a mano en `AppServiceProvider`.
- **Acceso por panel con redirección:** quien no puede usar `/admin` pero sí `/portal` va a `/portal` (`App\Http\Middleware\Authenticate`, que reemplaza al de Filament en `ConfiguresPanel`). El login de `/admin` es propio (`App\Filament\Admin\Pages\Auth\Login`) y acepta a esos usuarios: con el de Filament recibían "credenciales incorrectas" con la contraseña correcta.
- **`super_admin` protegido:** solo un `super_admin` puede dar ese rol, editar o borrar a un usuario `super_admin` (incluido resetearle el 2FA) y editar ese rol. `UserPolicy` está en `stubs/` por eso; Shield no la regenera (`--ignore-existing-policies`).
- **`REDIS_PREFIX` y `CACHE_PREFIX` fijos** en `src/.env` (los escribe `patch-env.sh`), no derivados de `APP_NAME`: si no, cambiar el nombre deja al worker escuchando una cola vieja.
- **Backups solo de `storage/app` y la base**, con rutas relativas en el zip y `BACKUP_NAME` fijo (no `APP_NAME`). El default del paquete respaldaba todo `base_path()`, `.env` incluido.
- **Invitaciones:** `App\Actions\Users\InviteUser` arma un link firmado (vence en `starter.invitation_days`) que lleva `invited_at`: al reenviar, los links viejos dejan de valer. La firma la valida `ValidateInvitationLink` en la ruta (no la página: en los tests de Livewire no hay request firmado). La página (`AcceptInvitation`) extiende la de restablecer contraseña de Filament.
- **Nginx resuelve `app` por el DNS de Docker cada 10 s** (`resolver` + upstream en variable). Con `fastcgi_pass app:9000` fijo, recrear el contenedor daba 502 hasta reiniciar Nginx.
- **Una sola imagen de desarrollo** (`<proyecto>-php:dev`) para app, worker y scheduler. El Makefile exporta `COMPOSE_PROJECT_NAME`.
- **`activity_log` con `down()`:** el paquete publica la migración sin él; lo agrega `configure.php`.
- **`LogAuthenticationActivity` no se registra a mano:** Laravel lo descubre en `app/Listeners`. Registrarlo con `Event::subscribe` duplicaba cada entrada del log `auth`.
- **`User::$attributes` con los defaults de las columnas nuevas:** con `Model::shouldBeStrict()`, un usuario recién creado sin esas claves lanza `MissingAttributeException` al consultar el 2FA.
- **`User::preferredLocale()`:** los emails (incluido el código 2FA) salen por la cola, donde no hay request. Sin esto llegan en el idioma por defecto.
- **`docker/configure.php` hace reemplazos exactos** sobre las configs publicadas y falla si no encuentra el texto. Si falla después de subir un paquete, revisá la config nueva y actualizá el reemplazo; no lo hagas tolerante.
- **Versiones mayores fijas en `docker/install.sh`.** Para subir una (Filament 6, por ejemplo): cambiá la versión, `rm -rf src && docker compose down -v && make install`, `make check` y ajustá `stubs/`.
- El `Dockerfile` reutiliza el grupo si el GID ya existe (GID 20 de Mac = `dialout` en Debian), como el resto de la familia.

## Probar un cambio en la receta (template)

```bash
docker compose down -v && rm -rf src && make install && make check
```

Si cambiaste un stub, Pint lo reformatea al instalar: copiá de vuelta a `stubs/` la versión formateada para que la receta quede limpia.
