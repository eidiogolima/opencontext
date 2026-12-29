#!/bin/sh
set -e

echo "──────────────────────────────────────────"
echo "  OpenContext — iniciando container"
echo "──────────────────────────────────────────"

# ── Validação de variáveis obrigatórias ───────────────────────────────────────
MISSING=""
[ -z "$APP_KEY" ]    && MISSING="$MISSING APP_KEY"
[ -z "$DB_HOST" ]    && MISSING="$MISSING DB_HOST"
[ -z "$DB_DATABASE" ] && MISSING="$MISSING DB_DATABASE"
[ -z "$DB_USERNAME" ] && MISSING="$MISSING DB_USERNAME"

if [ -n "$MISSING" ]; then
    echo "ERRO: variáveis não definidas:$MISSING"
    echo "Configure no EasyPanel → Environment."
    exit 1
fi

# ── Aguarda o banco (PostgreSQL ou MySQL) ficar disponível ───────────────────
if [ "${DB_CONNECTION:-mysql}" = "pgsql" ]; then
    DB_PORT="${DB_PORT:-5432}"
    DB_DSN="pgsql:host=${DB_HOST};port=${DB_PORT};dbname=${DB_DATABASE}"
else
    DB_PORT="${DB_PORT:-3306}"
    DB_DSN="mysql:host=${DB_HOST};port=${DB_PORT};dbname=${DB_DATABASE}"
fi
echo "→ Aguardando o banco em $DB_HOST:$DB_PORT..."
until php -r "new PDO('${DB_DSN}', '${DB_USERNAME}', '${DB_PASSWORD:-}');" 2>/dev/null; do
    sleep 2
done
echo "→ Banco disponível."

# ── Permissões (seguro para volumes montados em runtime) ──────────────────────
mkdir -p \
    /var/www/html/storage/logs \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/bootstrap/cache

chown -R www-data:www-data \
    /var/www/html/storage \
    /var/www/html/bootstrap/cache

chmod -R 775 \
    /var/www/html/storage \
    /var/www/html/bootstrap/cache

# ── Migrations ────────────────────────────────────────────────────────────────
echo "→ Rodando migrations..."
php /var/www/html/artisan migrate --force --no-interaction

# ── Admin inicial (opcional): defina ADMIN_EMAIL e ADMIN_PASSWORD ────────────
# Para redefinir a senha de um admin existente, defina ADMIN_RESET_PASSWORD=1 por um deploy e depois remova.
if [ -n "$ADMIN_EMAIL" ]; then
    echo "→ Garantindo usuário admin..."
    php /var/www/html/artisan users:create-admin "$ADMIN_EMAIL" ${ADMIN_PASSWORD:+--password="$ADMIN_PASSWORD"} ${ADMIN_RESET_PASSWORD:+--reset-password} --no-interaction || true
fi

# ── Corrige tabelas Markdown que ficaram como texto em páginas (idempotente) ──
php /var/www/html/artisan context:fix-tables --no-interaction || true

# ── Dados de exemplo (uma única vez): cria bases de exemplo para o admin ─────
# O marcador fica em storage (volume persistente) para não recriar após o usuário apagar.
if [ -n "$ADMIN_EMAIL" ] && [ ! -f /var/www/html/storage/app/.sample-seeded ]; then
    echo "→ Criando dados de exemplo para $ADMIN_EMAIL..."
    if php /var/www/html/artisan context:seed-sample "$ADMIN_EMAIL" --no-interaction; then
        mkdir -p /var/www/html/storage/app
        touch /var/www/html/storage/app/.sample-seeded
    fi
fi

# ── Cache de config, rotas e views ────────────────────────────────────────────
echo "→ Gerando caches de produção..."
php /var/www/html/artisan optimize --no-interaction

echo "→ Serviços iniciando..."
echo "──────────────────────────────────────────"

exec /usr/bin/supervisord -c /etc/supervisord.conf
