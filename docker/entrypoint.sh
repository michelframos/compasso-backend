#!/bin/bash
set -e

echo "─────────────────────────────────────────────"
echo " Camerata Backend - Inicializando..."
echo "─────────────────────────────────────────────"

# Aguarda o banco de dados estar disponível
echo "⏳ Aguardando banco de dados..."
until php artisan db:monitor > /dev/null 2>&1; do
    sleep 2
    echo "   ↪ Banco ainda não disponível, tentando novamente..."
done
echo "✅ Banco de dados disponível!"

# Em produção APP_KEY fixa é obrigatória (mesma chave no backend e no queue).
if [ -z "$APP_KEY" ]; then
    if [ "${APP_ENV:-local}" = "production" ]; then
        echo "❌ APP_KEY vazia em production — defina em backend/.env.docker e recrie o container."
        exit 1
    fi
    echo "🔑 APP_KEY vazia — gerando chave efêmera (apenas não-produção)"
    export APP_KEY="base64:$(head -c 32 /dev/urandom | base64)"
fi

if [ -z "${DB_PASSWORD:-}" ] && [ "${APP_ENV:-local}" = "production" ]; then
    echo "❌ DB_PASSWORD vazia em production — defina em backend/.env.docker"
    exit 1
fi

# Garante que o diretório de cache existe
mkdir -p /var/www/html/bootstrap/cache
chown -R www-data:www-data /var/www/html/bootstrap/cache

# Cria o link simbólico do storage
echo "🔗 Criando link do storage..."
php artisan storage:link --force 2>/dev/null || true

# Migrations só no container web (evita corrida com o queue worker)
if [ "${SKIP_MIGRATE:-0}" = "1" ]; then
    echo "⏭️  SKIP_MIGRATE=1 — pulando migrations e caches de boot"
else
    echo "🗄️  Rodando migrations..."
    php artisan migrate --force

    echo "⚡ Otimizando aplicação..."
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

echo "─────────────────────────────────────────────"
echo " Inicialização concluída! Iniciando serviços..."
echo "─────────────────────────────────────────────"

# Verifica se foi passado um comando diferente (ex: queue worker)
if [ "$#" -gt 0 ]; then
    echo "🚀 Executando comando customizado: $@"
    exec "$@"
fi

# Inicia Nginx + PHP-FPM via Supervisor
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
