.PHONY: install up down restart logs shell db-shell tinker fresh admin test lint analyse check backup dev assets-build track-src lang-es

# app, worker y scheduler corren con tu UID/GID (archivos de src/ a tu nombre, en Mac y Linux).
export HOST_UID := $(shell id -u)
export HOST_GID := $(shell id -g)
# Nombre del proyecto de Compose (y de la imagen de desarrollo): la carpeta, en minúsculas.
export COMPOSE_PROJECT_NAME ?= $(shell basename "$(CURDIR)" | tr 'A-Z' 'a-z' | tr -cd 'a-z0-9_-')

# Nombre real de la base (el que usa el contenedor postgres), leído en el host.
DB_NAME = $$(docker compose exec -T postgres sh -c 'echo $$POSTGRES_DB')

install:
	docker compose build app
	docker compose up -d postgres redis mailpit
	@if [ ! -f src/artisan ]; then \
		echo "==> src/ vacío: creando el proyecto (Laravel + Filament + stubs del starter)..."; \
		mkdir -p src; \
		docker compose run --rm -e APP_PORT="$${APP_PORT:-8000}" -v "$(PWD)":/starter:ro app \
			sh /starter/docker/install.sh "$(DB_NAME)"; \
	elif [ ! -d src/vendor ]; then \
		echo "==> Proyecto existente sin vendor/: composer install..."; \
		docker compose run --rm app composer install --no-interaction; \
	else \
		echo "==> Proyecto ya instalado, solo levantando."; \
	fi
	@echo "==> .env: se crea desde .env.example si falta (proyecto recién clonado) y se ajusta a este stack."
	docker compose run --rm -e APP_PORT="$${APP_PORT:-8000}" -e DB_NAME="$(DB_NAME)" \
		-v "$(PWD)/docker/patch-env.sh":/tmp/patch-env.sh:ro app sh -c '\
		[ -f .env ] || cp .env.example .env; \
		sh /tmp/patch-env.sh "$$DB_NAME"; \
		grep -q "^APP_KEY=base64:" .env || php artisan key:generate --no-interaction'
	docker compose up -d
	docker compose exec app php artisan migrate --seed --force
	@echo "==> Permisos de Shield para los recursos del panel admin..."
	docker compose exec app php artisan shield:generate --all --panel=admin --ignore-existing-policies --no-interaction
	docker compose exec app vendor/bin/pint --quiet app/Policies
	@# worker y scheduler arrancaron antes de que .env apuntara a Postgres/Redis: se reinician.
	docker compose restart worker scheduler
	@echo ""
	@echo "Listo -> http://localhost:$${APP_PORT:-8000}/admin   (emails de desarrollo: http://localhost:$${MAILPIT_PORT:-8025})"
	@echo "Usuario local: admin@example.com / password (pide configurar 2FA al entrar). Otro admin: make admin"

up:
	docker compose up -d

down:
	docker compose down

restart:
	docker compose restart app worker scheduler

logs:
	docker compose logs -f app worker scheduler

shell:
	docker compose exec app bash

db-shell:
	docker compose exec postgres sh -c 'psql -U "$$POSTGRES_USER" -d "$$POSTGRES_DB"'

tinker:
	docker compose exec app php artisan tinker

fresh:
	@read -p "Esto borra TODOS los datos con migrate:fresh. Escribí 'yes' para continuar: " confirm; \
	if [ "$$confirm" = "yes" ]; then \
		docker compose exec app php artisan migrate:fresh --seed && \
		docker compose exec app php artisan shield:generate --all --panel=admin --ignore-existing-policies --no-interaction; \
	else \
		echo "Cancelado."; \
	fi

# Crea un usuario (pide nombre, email y contraseña) y le da el rol super_admin.
admin:
	docker compose exec app php artisan make:filament-user --panel=admin
	docker compose exec app php artisan shield:super-admin --panel=admin

test:
	docker compose exec app php artisan test

lint:
	docker compose exec app vendor/bin/pint

analyse:
	docker compose exec app vendor/bin/phpstan analyse --memory-limit=1G

# Lo mismo que corre el CI: estilo, análisis estático y tests.
check:
	docker compose exec app vendor/bin/pint --test
	docker compose exec app vendor/bin/phpstan analyse --memory-limit=1G --no-progress
	docker compose exec app php artisan test

backup:
	docker compose exec app php artisan backup:run --only-db

# Español neutro con "tú": reemplaza las frases de Filament en usted (lang/vendor)
# y ajusta las de Laravel. Volver a correrlo después de actualizar Filament.
lang-es:
	docker compose exec app php scripts/lang-es-tu.php

# Vite (solo si el proyecto suma un tema propio de Filament o assets propios).
dev:
	docker compose --profile dev run --rm node npm install
	docker compose --profile dev up -d node
	@echo "Vite dev server en http://localhost:$${VITE_PORT:-5173} -- 'docker compose logs -f node'"

assets-build:
	docker compose --profile dev run --rm node sh -c 'npm install && npm run build'

# En un proyecto creado desde el template: deja de ignorar src/ para versionar
# el código de la app (vendor/, .env y demás los sigue ignorando src/.gitignore).
track-src:
	@if grep -qx 'src/' .gitignore; then \
		sed -i.bak '/^src\/$$/d' .gitignore && rm -f .gitignore.bak; \
		echo "src/ ya no está en .gitignore. Siguiente paso: git add src && git commit"; \
	else \
		echo "src/ ya se versiona."; \
	fi
