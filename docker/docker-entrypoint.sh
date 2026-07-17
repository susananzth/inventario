#!/bin/sh
set -e

## chmod +x docker/docker-entrypoint.sh

log() {
    echo "[$(date +'%Y-%m-%d %H:%M:%S')] $1"
}

log "🚀 Iniciando contenedor Inventario para entorno: $APP_ENV"

# ---------------------------------------------------------
# 1. Esperar a la base de datos
# ---------------------------------------------------------
log "⏳ Esperando a la base de datos..."

TIMEOUT=60
COUNTER=0

while ! php -r "try { new PDO('mysql:host=' . getenv('DB_HOST') . ';port=' . getenv('DB_PORT') . ';dbname=' . getenv('DB_DATABASE'), getenv('DB_USERNAME'), getenv('DB_PASSWORD')); } catch (PDOException \$e) { exit(1); }" > /dev/null 2>&1; do
    if [ $COUNTER -ge $TIMEOUT ]; then
        log "❌ Error: la base de datos no respondió después de $TIMEOUT segundos."
        exit 1
    fi
    log "💤 Esperando a la BD ($COUNTER/$TIMEOUT)..."
    sleep 2
    COUNTER=$((COUNTER+1))
done

log "✅ Conexión a base de datos exitosa."

# ---------------------------------------------------------
# 2. Esperar a Redis (colas, cache, sesiones)
# ---------------------------------------------------------
if [ -n "$REDIS_HOST" ]; then
    log "⏳ Esperando a Redis..."
    TIMEOUT=30
    COUNTER=0
    while ! php -r "try { \$r = new Redis(); \$r->connect(getenv('REDIS_HOST'), (int) getenv('REDIS_PORT')); if (getenv('REDIS_PASSWORD')) { \$r->auth(getenv('REDIS_PASSWORD')); } \$r->ping(); } catch (\Throwable \$e) { exit(1); }" > /dev/null 2>&1; do
        if [ $COUNTER -ge $TIMEOUT ]; then
            log "❌ Error: Redis no respondió después de $TIMEOUT segundos."
            exit 1
        fi
        sleep 1
        COUNTER=$((COUNTER+1))
    done
    log "✅ Conexión a Redis exitosa."
fi

# ---------------------------------------------------------
# 3. Producción
# ---------------------------------------------------------
if [ "$APP_ENV" = "production" ] || [ "$APP_ENV" = "prod" ]; then
    log "🏭 Configurando para PRODUCCIÓN..."

    php artisan config:cache
    php artisan event:cache
    php artisan route:cache
    php artisan view:cache

    log "Ejecutando migraciones (--isolated para evitar carreras entre réplicas)..."
    php artisan migrate --force --isolated

    log "✅ Optimización y migración completadas."

# ---------------------------------------------------------
# 4. Desarrollo / local
# ---------------------------------------------------------
else
    log "🛠️  Configurando para DESARROLLO..."

    # El bind mount de docker-compose.dev.yml reemplaza todo /var/www/html por
    # la carpeta real (WSL2/host), así que los permisos que puso el Dockerfile
    # durante el build ya no aplican aquí. Sin esto, Blade no puede escribir
    # vistas compiladas.
    mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
    chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
    chmod -R ug+rwX storage bootstrap/cache

    php artisan optimize:clear

    # Descomentar según se necesite en el flujo de trabajo local:
    # php artisan migrate
    # php artisan db:seed

    log "✅ Entorno de desarrollo listo."
fi

log "🏁 Ejecutando comando principal..."
exec "$@"
