# =====================================================================
# Inventario — atajos de Docker Compose
#
# IMPORTANTE: docker-compose.yml y docker-compose.dev.yml viven dentro de
# docker/, pero deben construirse con la raíz del repo como contexto (ahí
# están composer.json, package.json, app/, etc.). Docker Compose resuelve
# las rutas relativas (context, env_file, volumes) contra el directorio del
# PRIMER archivo -f indicado — que sería docker/, no la raíz — a menos que
# se fuerce con --project-directory. Por eso TODOS los comandos de abajo
# incluyen --project-directory . Si corres "docker compose" a mano sin ese
# flag, el build fallará o los bind mounts apuntarán a las carpetas
# equivocadas.
# =====================================================================

# En dev, www-data del contenedor usa el mismo uid/gid que el usuario del host,
# para que los archivos que crea PHP en storage/ sigan siendo editables desde el host.
export HOST_UID ?= $(shell id -u)
export HOST_GID ?= $(shell id -g)

COMPOSE = docker compose --project-directory . -f docker/docker-compose.yml -f docker/docker-compose.dev.yml

# MinIO vive en un stack separado (docker/minio/ — temporal, ver CLAUDE.md §13.1).
# Se une a la red del stack principal como externa, así que el orden es:
# "make up" primero (crea la red), después "make minio-up". Un "make down"
# con MinIO encendido avisará que no puede borrar la red — es inofensivo.
COMPOSE_MINIO = docker compose --project-directory docker/minio -p inventario-minio -f docker/minio/docker-compose.yml

.PHONY: up down build restart logs shell shell-queue artisan fresh ps test test-filter minio-up minio-down minio-bucket

up: ## Levanta todo el entorno de desarrollo (build incluido la primera vez)
	$(COMPOSE) up -d --build

down: ## Apaga y elimina los contenedores (conserva los volúmenes/datos)
	$(COMPOSE) down

build: ## Reconstruye las imágenes sin levantar contenedores
	$(COMPOSE) build

restart: down up ## Reinicia todo

logs: ## Sigue los logs de todos los servicios
	$(COMPOSE) logs -f

ps: ## Estado de los contenedores
	$(COMPOSE) ps

shell: ## Abre una shell dentro del contenedor "app"
	$(COMPOSE) exec app sh

shell-queue: ## Abre una shell dentro del contenedor "app" (worker corre ahí en dev)
	$(COMPOSE) exec app sh

artisan: ## Uso: make artisan cmd="migrate:fresh --seed"
	$(COMPOSE) exec app php artisan $(cmd)

fresh: ## Migraciones limpias + seeders
	$(COMPOSE) exec app php artisan migrate:fresh --seed

# La suite corre DENTRO del contenedor: el usuario de los tests (www-data) coincide con
# el dueño de storage/ (adiós fricción de permisos tras cada "make up"). Se invoca
# vendor/bin/pest directo — "php artisan test" es un wrapper que necesita proc_open
# (deshabilitado por hardening). Los -e son OBLIGATORIOS: el entorno real del contenedor
# (DB_CONNECTION=mysql inyectado por compose, presente también en $_SERVER) le gana
# incluso al force="true" de phpunit.xml; sin ellos RefreshDatabase arrasaría el MySQL
# de desarrollo. Tercera capa: tests/TestCase.php aborta si la
# conexión no es SQLite en memoria.
TEST_ENV = -e APP_ENV=testing -e DB_CONNECTION=sqlite -e DB_DATABASE=":memory:" \
	-e SESSION_DRIVER=array -e CACHE_STORE=array -e QUEUE_CONNECTION=sync \
	-e MAIL_MAILER=array -e LOG_CHANNEL=null

test: ## Corre la suite completa dentro del contenedor (SQLite en memoria)
	$(COMPOSE) exec $(TEST_ENV) --user www-data app php vendor/bin/pest --compact

test-filter: ## Uso: make test-filter f="nombre del test o archivo"
	$(COMPOSE) exec $(TEST_ENV) --user www-data app php vendor/bin/pest --compact --filter="$(f)"

minio-up: ## Levanta el MinIO autohospedado (requiere "make up" previo — usa su red)
	$(COMPOSE_MINIO) up -d

minio-down: ## Apaga el stack de MinIO (conserva el volumen de datos)
	$(COMPOSE_MINIO) down

minio-bucket: ## Crea el bucket de la app (idempotente — no hay consola web)
	$(COMPOSE_MINIO) exec minio sh -c 'mc alias set local http://127.0.0.1:9000 "$$MINIO_ROOT_USER" "$$MINIO_ROOT_PASSWORD" && mc mb --ignore-existing local/inventario'
