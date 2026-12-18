#!/usr/bin/env bash
# ==============================================================================
# Script de Atualização Rápida em Produção (VPS Hostinger)
# Projeto: Empório & Adega Express (suaempresa) — Domínio: https://h3.app.br
#
# Uso na VPS (dentro da pasta ~/projetos/suaempresa):
#   bash deploy/deploy.sh
#
# Variáveis opcionais caso o nome do container ou caminho interno mudem:
#   PHP_CONTAINER=flex-php8 CONTAINER_APP_DIR=/var/www/suaempresa bash deploy/deploy.sh
# ==============================================================================

set -euo pipefail

PHP_CONTAINER="${PHP_CONTAINER:-flex-php8}"
HOST_APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
CONTAINER_APP_DIR="${CONTAINER_APP_DIR:-/var/www/suaempresa}"

echo "============================================================"
echo "  Iniciando atualização de produção — suaempresa (h3.app.br)"
echo "  Pasta na VPS:       ${HOST_APP_DIR}"
echo "  Container PHP:      ${PHP_CONTAINER}"
echo "  Pasta no Container: ${CONTAINER_APP_DIR}"
echo "============================================================"

cd "${HOST_APP_DIR}"

echo ""
echo "[1/7] Baixando últimas alterações do GitHub (git pull)..."
git pull origin main

echo ""
echo "[2/7] Instalando dependências PHP de produção (Composer)..."
docker exec -w "${CONTAINER_APP_DIR}" "${PHP_CONTAINER}" \
  composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader

echo ""
echo "[3/7] Compilando assets de frontend (CSS/JS via Vite)..."
if command -v npm >/dev/null 2>&1; then
  npm ci
  npm run build
else
  echo "  -> Node.js não encontrado no host; usando container temporário node:20-alpine..."
  docker run --rm \
    -v "${HOST_APP_DIR}:/app" \
    -w /app \
    node:20-alpine \
    sh -c "npm ci && npm run build"
fi

echo ""
echo "[4/7] Executando migrations incrementais no MariaDB (sem apagar dados)..."
docker exec -w "${CONTAINER_APP_DIR}" "${PHP_CONTAINER}" \
  php artisan migrate --force

echo ""
echo "[5/7] Garantindo link simbólico de imagens (storage:link) e permissões..."
docker exec -w "${CONTAINER_APP_DIR}" "${PHP_CONTAINER}" sh -c \
  "php artisan storage:link || true; chown -R www-data:www-data storage bootstrap/cache && chmod -R 775 storage bootstrap/cache"

echo ""
echo "[6/7] Otimizando caches do Laravel para máxima velocidade..."
docker exec -w "${CONTAINER_APP_DIR}" "${PHP_CONTAINER}" sh -c \
  "php artisan optimize:clear && php artisan optimize"

echo ""
echo "[7/7] Reiniciando worker da fila WhatsApp (queue:restart + systemd)..."
docker exec -w "${CONTAINER_APP_DIR}" "${PHP_CONTAINER}" \
  php artisan queue:restart
if command -v systemctl >/dev/null 2>&1 && systemctl list-unit-files suaempresa-worker.service >/dev/null 2>&1; then
  sudo systemctl restart suaempresa-worker || systemctl restart suaempresa-worker || true
fi

echo ""
echo "============================================================"
echo "  Deploy concluído com sucesso! Acesse: https://h3.app.br"
echo "============================================================"
