# =====================================================================
# Inventario — Dockerfile multi-stage
# =====================================================================

# --------------------------------------
# Etapa 1: Dependencias de Backend (Composer)
# --------------------------------------
FROM composer:2 AS backend_build

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --ignore-platform-reqs \
    --no-interaction \
    --no-plugins \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader

# --------------------------------------
# Etapa 1b: Dependencias de Backend para DESARROLLO (con require-dev incluido)
# Necesaria porque bootstrap/cache y bootstrap/providers.php del HOST se montan
# tal cual dentro del contenedor de dev (docker-compose.dev.yml).
# --------------------------------------
FROM composer:2 AS backend_build_dev

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
    --ignore-platform-reqs \
    --no-interaction \
    --no-plugins \
    --no-scripts \
    --prefer-dist

# --------------------------------------
# Etapa 2: Construcción del Frontend (Node)
# --------------------------------------
FROM node:25-alpine AS frontend_build

WORKDIR /app

COPY package*.json ./
RUN npm ci

COPY . .

# Traemos vendor ANTES de compilar (Vite puede necesitar acceder a assets de paquetes PHP)
COPY --from=backend_build /app/vendor ./vendor

RUN npm run build

# --------------------------------------
# Etapa 3: Imagen Final de Producción (PHP-FPM)
# --------------------------------------
FROM php:8.6-fpm AS app_prod

RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    zip \
    libzip-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libonig-dev \
    libxml2-dev \
    libxslt1-dev \
    libcurl4-openssl-dev \
    libicu-dev \
    curl \
    g++ \
    supervisor \
    procps \
    && rm -rf /var/lib/apt/lists/*

# 💡 Decisión: "opcache" NO va en esta lista. Desde PHP 8.5 viene compilado en el
# núcleo (ya no es un módulo instalable por separado); docker-php-ext-install
# opcache falla con "cp: cannot stat 'modules/*'" porque no genera ningún .so
# que copiar — no es un error de configuración, es el comportamiento esperado
# de 8.5. Sigue activo por defecto; el .ini de abajo solo ajusta sus valores.
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
    pdo_mysql \
    mysqli \
    zip \
    mbstring \
    bcmath \
    ctype \
    xml \
    gd \
    intl \
    pcntl \
    soap

# Tuning de producción para OPcache (antes vivía implícito en el módulo que ya
# no se instala; ahora que está siempre presente, hay que fijar sus valores
# explícitamente en vez de dejar los defaults de desarrollo).
RUN { \
        echo 'opcache.enable=1'; \
        echo 'opcache.enable_cli=0'; \
        echo 'opcache.memory_consumption=128'; \
        echo 'opcache.interned_strings_buffer=16'; \
        echo 'opcache.max_accelerated_files=10000'; \
        echo 'opcache.revalidate_freq=0'; \
        echo 'opcache.validate_timestamps=0'; \
        echo 'opcache.fast_shutdown=1'; \
    } > /usr/local/etc/php/conf.d/99-opcache.ini

# Extensión Redis (necesaria para cache/colas/sesiones en Redis).
# 💡 Decisión: las imágenes php:8.6 ya no traen `pecl` y la última versión publicada de
# phpredis (6.3.0) no compila con PHP 8.6. Se compila desde un commit fijo del repositorio
# oficial (phpize viene en la imagen). Cuando salga una versión estable compatible,
# volver a `pecl install redis` o fijar su etiqueta aquí.
ARG PHPREDIS_COMMIT=4b2f460a81916fcca2323c10296f73eaff7e90e3
RUN apt-get update && apt-get install -y --no-install-recommends autoconf make \
    && git init -q /tmp/phpredis \
    && git -C /tmp/phpredis fetch -q --depth 1 https://github.com/phpredis/phpredis.git "${PHPREDIS_COMMIT}" \
    && git -C /tmp/phpredis checkout -q FETCH_HEAD \
    && cd /tmp/phpredis && phpize && ./configure && make -j"$(nproc)" && make install \
    && docker-php-ext-enable redis \
    && cd / && rm -rf /tmp/phpredis \
    && apt-get purge -y --auto-remove autoconf make \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY . .

COPY docker/supervisord-app.conf /etc/supervisor/conf.d/supervisord.conf

RUN rm -rf bootstrap/cache/*.php \
    && mkdir -p storage/framework/cache/data \
    && mkdir -p storage/framework/sessions \
    && mkdir -p storage/framework/views \
    && mkdir -p storage/logs \
    && touch storage/logs/worker.log storage/logs/scheduler.log

COPY --from=backend_build /app/vendor ./vendor
COPY --from=frontend_build /app/public ./public

RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 775 /var/www/html/storage \
    && chmod -R 775 /var/www/html/bootstrap/cache

COPY docker/zz-docker.conf /usr/local/etc/php-fpm.d/zz-docker.conf

# Deshabilitar funciones peligrosas en producción (endurecimiento)
RUN { \
        echo 'disable_functions=exec,passthru,shell_exec,system,proc_open,popen'; \
        echo 'expose_php=Off'; \
        echo 'display_errors=Off'; \
        echo 'log_errors=On'; \
    } > /usr/local/etc/php/conf.d/99-hardening.ini

EXPOSE 9000

COPY docker/docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD php artisan --version > /dev/null 2>&1 || exit 1

ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]

# --------------------------------------
# Etapa 4: Imagen de colas (queue worker) — reutiliza la misma base que app_prod
# --------------------------------------
FROM app_prod AS queue_prod

COPY docker/supervisord-queue.conf /etc/supervisor/conf.d/supervisord.conf

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD pgrep -f "queue:work" || exit 1

CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]

# --------------------------------------
# Etapa 5: Imagen de scheduler — reutiliza la misma base que app_prod
# --------------------------------------
FROM app_prod AS scheduler_prod

COPY docker/supervisord-scheduler.conf /etc/supervisor/conf.d/supervisord.conf

CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]

# --------------------------------------
# Etapa 6: Imagen de DESARROLLO del contenedor "app"
# Mismo runtime que app_prod, pero corre php-fpm + worker + scheduler juntos
# en un solo contenedor (supervisord-dev.conf), para simplificar el entorno
# local. NUNCA usar este target en docker-compose.yml de producción.
# --------------------------------------
FROM app_prod AS app_dev

# 💡 Decisión: reemplaza el vendor "solo producción" (sin --dev) por el
# completo, para que Boost y cualquier otra dependencia --dev estén realmente
# presentes dentro del contenedor — ver nota en la Etapa 1b.
COPY --from=backend_build_dev /app/vendor ./vendor

COPY docker/supervisord-dev.conf /etc/supervisor/conf.d/supervisord.conf

# 💡 Decisión: en dev el código es un bind mount del host. Si www-data conserva
# el uid 33, todo lo que PHP crea en storage/ (caché, pruebas, logs) queda con un
# dueño que el usuario del host no puede escribir. Se le da el uid/gid del
# usuario del host (el Makefile los pasa; por defecto 1000) para que ambos sean
# el mismo usuario. -o permite el id aunque ya exista en la imagen.
ARG HOST_UID=1000
ARG HOST_GID=1000
RUN groupmod -o -g "${HOST_GID}" www-data \
    && usermod -o -u "${HOST_UID}" -g "${HOST_GID}" www-data \
    && chown -R www-data:www-data /var/www/html

# Sobreescribe el tuning de OPcache de producción: en dev el código vive en un
# volumen montado (docker-compose.dev.yml), así que necesitamos que revise
# timestamps en cada request o los cambios de código nunca se reflejarían.
RUN { \
        echo 'opcache.enable=1'; \
        echo 'opcache.enable_cli=0'; \
        echo 'opcache.validate_timestamps=1'; \
        echo 'opcache.revalidate_freq=0'; \
    } > /usr/local/etc/php/conf.d/99-opcache.ini

CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]

# --------------------------------------
# Etapa 7: Imagen Final de WEB (Nginx)
# --------------------------------------
FROM nginx:alpine AS web_prod

RUN rm /etc/nginx/conf.d/default.conf

COPY docker/nginx.conf /etc/nginx/conf.d/default.conf

COPY --from=frontend_build /app/public /var/www/html/public

# 127.0.0.1 y no localhost: dentro del contenedor localhost resuelve primero a ::1
# (IPv6) y nginx solo escucha IPv4 → el check fallaba siempre con connection refused.
HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD wget -q --spider http://127.0.0.1/ || exit 1
