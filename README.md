# laravel-docker-starter-filament-admin

Plantilla de GitHub para arrancar una **plataforma de gestión institucional** con Laravel dockerizado: **Filament 5** como interfaz (paneles `/admin` y `/portal`), **PostgreSQL 17**, **Redis**, roles y permisos, auditoría, backups, **2FA** y la interfaz en **inglés y español** desde el primer commit. Todo con un solo comando.

No tiene nada específico de ninguna institución. Lo propio de cada una (nombre, roles, módulos) se agrega en el proyecto creado desde el template.

Igual que el resto de la familia, este repo **no contiene código de Laravel**. Versiona la receta (Docker, Makefile, scripts y `stubs/`) y `make install` genera el proyecto con las últimas versiones estables.

## Qué trae

| Área | Qué | Paquete |
|---|---|---|
| Framework | Laravel 13, PHP 8.4 | `laravel/laravel` |
| Interfaz | Panel `/admin` (dirección y administración) y panel `/portal` (resto de los roles, pensado para el celular) | `filament/filament` ^5 |
| Acceso | Login, recuperación de contraseña y perfil, sin registro abierto (los usuarios los crea la institución). Usuarios activos e inactivos | Filament |
| 2FA | App TOTP con códigos de recuperación, o código por email. **Obligatorio en `/admin`** y opcional en `/portal` | Filament |
| Roles y permisos | Roles (`super_admin`, `panel_user`), permisos por recurso y acción (`view_any:user`, `update:user`...), pantalla de roles y policies | `spatie/laravel-permission` ^8 + `bezhansalleh/filament-shield` ^4 |
| Usuarios | Recurso con roles, idioma, zona horaria, activo/inactivo y la acción "restablecer 2FA". **Invitaciones por email:** link firmado de 7 días y de un solo uso para que la persona elija su contraseña | — |
| Auditoría | Quién cambió qué y cuándo (antes/después), más un log `auth` de ingresos, salidas e intentos fallidos. Visor de solo lectura | `spatie/laravel-activitylog` ^5 |
| Backups | `pg_dump` + archivos subidos (`storage/app`, nunca el código ni el `.env`), cifrado opcional, retención y monitor, programados en el scheduler. Solo avisa cuando algo falla | `spatie/laravel-backup` ^10 |
| Idiomas | EN (por defecto) y ES. Idioma por usuario, por navegador o elegido en el menú. Los emails salen en el idioma de cada persona | `laravel-lang/common` + traducciones de Filament |
| Calidad | Pest 5 (tests de arquitectura, acceso, idioma, auditoría y usuarios), Pint con `strict_types`, Larastan nivel 6 y CI en GitHub Actions | — |

## Requisitos

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (o Docker Engine + el plugin de Compose) corriendo.
- [GitHub CLI](https://cli.github.com/) (`gh`) para crear proyectos desde la terminal. También sirve el botón **"Use this template"** de GitHub.

No hace falta tener PHP, Composer, Node ni PostgreSQL instalados: todo corre en contenedores.

## Crear un proyecto nuevo

```bash
gh repo create mi-proyecto --template harikirtandas/laravel-docker-starter-filament-admin --private --clone
cd mi-proyecto
make install      # ~1 minuto la primera vez (más si hay que bajar las imágenes)
make track-src    # empieza a versionar src/ (el código de tu app)
git add -A && git commit -m "Proyecto inicial desde laravel-docker-starter-filament-admin"
```

- App: **http://localhost:8000/admin**. En local hay un usuario `admin@example.com` con contraseña `password`. Al entrar pide configurar el 2FA; el código por email llega a Mailpit.
- Emails de desarrollo (Mailpit): **http://localhost:8025**
- Portal: http://localhost:8000/portal

### `make track-src`: de receta a proyecto

En el template, `src/` está en `.gitignore` porque el repo es solo la receta. En el proyecto que creás, `src/` **es tu aplicación** y tiene que versionarse. `make track-src` saca `src/` del `.gitignore` de la raíz. Lo que no va al repo (`vendor/`, `.env`, `node_modules/`) lo sigue ignorando el `.gitignore` propio de Laravel dentro de `src/`.

Desde ese momento, quien clone el proyecto corre `make install` y cae en la rama "composer install". No se vuelve a generar nada.

## Qué hace `make install`

Es idempotente. Revisa `src/` y actúa según lo que encuentra:

| Estado de `src/` | Acción |
|---|---|
| Vacío o no existe | Corre `docker/install.sh` (ver abajo) |
| Tiene el proyecto pero no `vendor/` (proyecto recién clonado) | `composer install` |
| Ya instalado | Solo levanta los contenedores |

Siempre, al final: crea `src/.env` desde `.env.example` si falta, lo ajusta a este stack (`docker/patch-env.sh`), genera `APP_KEY` si no hay, levanta todo, migra y siembra los roles, genera los permisos de Shield y reinicia `worker` y `scheduler`.

### `docker/install.sh` (solo la primera vez)

1. `composer create-project laravel/laravel` (Laravel 13).
2. `composer require` de Filament, Shield, permission, activitylog y backup, más Pest, Larastan y laravel-lang en dev. **Las versiones mayores quedan fijas** porque los stubs están escritos para esas APIs.
3. `filament:install --panels`, `vendor:publish` de cada paquete y `docker/configure.php`, que ajusta las configs publicadas. Si una versión nueva de un paquete cambia su config, el script **falla y avisa** en vez de dejarla a medio ajustar.
4. `lang:add en es` (traducciones base de Laravel).
5. Copia `stubs/` encima del proyecto (ver la tabla siguiente) y corre Pint.

### Qué hay en `stubs/`

| Archivo | Para qué |
|---|---|
| `app/Models/User.php` | 2FA (app + email), roles, auditoría, `canAccessPanel()` por rol y estado, idioma preferido para emails |
| `app/Providers/Filament/*` | Los dos paneles. Lo común (login, perfil, 2FA, idioma, middleware) está en `Concerns/ConfiguresPanel.php` |
| `app/Http/Middleware/SetLocale.php` | Idioma por usuario → sesión → navegador → por defecto |
| `app/Http/Controllers/SwitchLocaleController.php` | `/locale/{es,en}`, usado por el menú de usuario |
| `app/Listeners/LogAuthenticationActivity.php` | Log `auth`: login, logout e intentos fallidos (con IP y user agent, sin la contraseña) |
| `app/Filament/Admin/Resources/{Users,Activities}` | Usuarios y visor de auditoría |
| `app/Policies/{Activity,Role}Policy.php` | Auditoría de solo lectura; pantalla de roles |
| `config/starter.php` | Idiomas habilitados y roles que entran a `/admin` (`ADMIN_ROLES`) |
| `database/` | Columnas de idioma, zona horaria, activo y 2FA en `users`; factory con `withRole()`; `RolesSeeder` |
| `lang/{en,es}/app.php` | Textos propios. Cada clave tiene que existir en los dos idiomas (lo verifica un test) |
| `routes/console.php` | Scheduler: backups diarios, monitor y limpieza de la auditoría |
| `tests/` | Arch, acceso a paneles, 2FA, idioma, traducciones, auditoría, usuarios |
| `phpunit.xml`, `phpstan.neon`, `pint.json` | Tests contra PostgreSQL, Larastan nivel 6, Pint con `declare(strict_types=1)` |

## Arquitectura

| Servicio | Imagen | Rol |
|---|---|---|
| `nginx` | `nginx:alpine` | Único puerto publicado para la app (`APP_PORT`, 8000). Pasa PHP a `app` por FastCGI |
| `app` | build propio (`php:8.4-fpm`) | PHP-FPM con `pdo_pgsql`, `intl`, `redis`, `gd`, `pcntl` y `pg_dump` 17 |
| `worker` | misma imagen | `queue:work`: emails (incluidos los códigos 2FA) y todo lo que va por cola |
| `scheduler` | misma imagen | `schedule:work`: backups, monitor y limpieza de la auditoría |
| `postgres` | `postgres:17` | Base de desarrollo, más una base `testing` aparte para los tests |
| `redis` | `redis:7-alpine` | Colas, caché y sesiones |
| `mailpit` | `axllent/mailpit` | Atrapa los emails de desarrollo (`MAILPIT_PORT`, 8025) |
| `node` | `node:22-alpine` | Bajo demanda (`profiles: ["dev"]`), solo para un tema propio de Filament o assets con Vite |

`app`, `worker` y `scheduler` comparten la imagen y el código; solo cambia el comando.

## Decisiones no obvias

**Tests sobre PostgreSQL, no SQLite.** Se comportan distinto (tipos, `jsonb`, restricciones), así que los tests corren sobre el mismo motor que producción, en la base `testing` que crea `docker/postgres/init-testing-db.sh` la primera vez que arranca el volumen. Si borraste el volumen a mano y la base no existe, `docker compose down -v && make install` la recrea.

**Qué variables van en `environment:` y cuáles en `src/.env`.** Igual que en los otros starters de Laravel: una variable de entorno real del contenedor gana sobre `phpunit.xml`, porque Laravel lee `$_SERVER` primero. Por eso `DB_HOST`, `REDIS_HOST` y `MAIL_HOST` van en `docker-compose.yml`, y `DB_CONNECTION`, `DB_DATABASE`, `CACHE_STORE`, `QUEUE_CONNECTION`, `SESSION_DRIVER` y `MAIL_MAILER` van **solo** en `src/.env`. Así `phpunit.xml` pasa los tests a la base `testing`, la caché `array` y la cola `sync` sin configuración extra.

**`super_admin` por `Gate::after`** (`define_via_gate` e `intercept_gate = 'after'` de Shield). Tiene todos los permisos, incluidos los de recursos que se agreguen después, sin re-sincronizar nada; pero cuando una policy dice que no (borrar el rol `super_admin`, editar la auditoría), vale el no. Con `Gate::before` se salteaba esas reglas.

**Los permisos de cada recurso los define `resources.manage`** (`merge: false`). Por eso la auditoría tiene solo `view_any:activity` y `view:activity`, y su policy devuelve `false` para crear, editar o borrar, sin importar el rol.

**Contraseñas de 12 caracteres como mínimo.** En producción, además, se verifican contra filtraciones conocidas. `Model::shouldBeStrict()` fuera de producción avisa de N+1 y de atributos inexistentes.

**Los emails salen por la cola.** El idioma lo da `User::preferredLocale()`, porque en el worker no hay request de donde sacarlo.

## Comandos (Makefile)

| Comando | Qué hace |
|---|---|
| `make install` | Instala (o retoma) el proyecto, levanta todo, migra, siembra y genera permisos |
| `make track-src` | En un proyecto: empieza a versionar `src/` |
| `make up` / `make down` | Levanta o apaga los contenedores. `down` **no borra datos** (volúmenes con nombre) |
| `make restart` | Reinicia `app`, `worker` y `scheduler` (por ejemplo, después de tocar `.env`) |
| `make logs` | Logs de `app`, `worker` y `scheduler` |
| `make shell` / `make tinker` | Bash o Tinker dentro de `app` |
| `make db-shell` | `psql` conectado a la base del proyecto |
| `make admin` | Crea un usuario y le da `super_admin` |
| `make fresh` | `migrate:fresh --seed` + permisos, con confirmación |
| `make test` | Tests (Pest) |
| `make lint` / `make analyse` | Pint (corrige) / Larastan |
| `make check` | Lo mismo que el CI: `pint --test`, Larastan y tests |
| `make backup` | Backup de la base ahora |
| `make dev` / `make assets-build` | Vite (solo si sumás un tema propio o assets) |

## Primeros pasos en un proyecto nuevo

- **Roles propios:** agregalos en `database/seeders/RolesSeeder.php` y, si entran a `/admin`, en `ADMIN_ROLES` (`src/.env`). Los permisos se asignan desde `/admin/shield/roles`.
- **Recurso nuevo:** `php artisan make:filament-resource Model --panel=admin`, después `php artisan shield:generate --all --panel=admin --ignore-existing-policies` y `make lint`.
- **Idiomas:** cada texto nuevo va en `lang/en/*.php` y en `lang/es/*.php`. El test de traducciones avisa si falta alguno.
- **Nombre:** `APP_NAME` en `src/.env` (es la marca de los paneles).

## Qué no incluye (a propósito)

Producción: imagen final, Caddy o TLS, deploy y hardening del servidor. Tampoco `spatie/laravel-settings`, contenido traducible (`spatie/laravel-translatable`), montos (`brick/money`), tema visual propio ni invitaciones por enlace. Dependen del proyecto y se suman ahí.

## Puertos y datos

- `APP_PORT` (8000), `MAILPIT_PORT` (8025), `DB_FORWARD_PORT` (5433) y `VITE_PORT` (5173) se cambian copiando `.env.example` a `.env` en la raíz (no en `src/`).
- Los datos viven en los volúmenes `postgres-data` y `redis-data`. Para borrarlos de verdad: `docker compose down -v`.
- **Los volúmenes llevan el nombre de la carpeta del repo** (`<carpeta>_postgres-data`). Si renombrás la carpeta, Compose arranca con una base vacía y los datos quedan en los volúmenes viejos (`docker volume ls`).
- **Después de cambiar `src/.env`, reiniciá el worker y el scheduler** (`docker compose restart worker scheduler`): son procesos largos y siguen con la configuración que leyeron al arrancar. Si los mails no llegan a Mailpit, empezá por acá. `REDIS_PREFIX` y `CACHE_PREFIX` quedan fijos en `src/.env` para que cambiar `APP_NAME` no mueva las claves de la cola.
- **Después de cambiar código que corre en la cola** (notificaciones, jobs), también: `docker compose restart worker`. El worker carga las clases una vez y sigue con las viejas; los trabajos fallan con errores que no se explican mirando el código nuevo. En producción, `php artisan queue:restart` al desplegar.
- **Después de actualizar paquetes de Filament** (o de sumar un plugin con assets propios), `docker compose exec app php artisan filament:assets`: si no, las pantallas nuevas se ven sin estilos.

## Base de datos (PostgreSQL)

Hay dos bases en el mismo servidor: **`laravel`**, la de desarrollo, y **`testing`**, que usan los tests y se vacía en cada `make check`. Para mirar datos, usá siempre `laravel`.

**Desde la terminal:** `make db-shell` abre `psql` en `laravel`. `\dt` lista las tablas, `\d users` muestra la estructura de una tabla y `\q` sale.

**Con DBeaver (o TablePlus, DataGrip):** Postgres escucha en el puerto `5433`, solo en `127.0.0.1`. No se expone a la red.

1. *Nueva conexión* → **PostgreSQL**.
2. Host `localhost`, puerto `5433`, base de datos `laravel`, usuario `laravel`, contraseña `secret`.
3. La primera vez, aceptá descargar el driver. *Probar conexión* → *Finalizar*.
4. Las tablas están en **laravel → Schemas → public → Tables**. Para ver también la base `testing`, en la pestaña *PostgreSQL* de la conexión marcá *Mostrar todas las bases de datos*.

Si el puerto choca con otro servicio, cambiá `DB_FORWARD_PORT` en el `.env` de la raíz y corré `docker compose up -d postgres`.

**Mailpit** (los mails de desarrollo, incluidos los códigos de 2FA): <http://localhost:8025>.
- `app`, `worker` y `scheduler` corren con tu UID/GID, así los archivos de `src/` quedan a tu nombre en Mac y en Linux. El Dockerfile reutiliza el grupo si el GID ya existe (en Mac, el 20 es `dialout` en Debian).

## Variantes relacionadas

- [laravel-docker-starter-nginx-mysql-auth](https://github.com/harikirtandas/laravel-docker-starter-nginx-mysql-auth): Laravel + MySQL con el starter kit de Livewire (login, sin panel de administración).
- [laravel-docker-starter-nginx-mysql](https://github.com/harikirtandas/laravel-docker-starter-nginx-mysql): la misma infraestructura, sin login.
- [laravel-docker-starter-sqlite](https://github.com/harikirtandas/laravel-docker-starter-sqlite): un solo contenedor, SQLite.
