#!/bin/bash
set -e

# ============================================================
#  docker-entrypoint.sh — Nexora Railway
# ============================================================

PORT="${PORT:-80}"
echo "🚀 Application Nexora démarre sur le port $PORT..."

# --- 1. Configuration du port Apache ---
# On remplace 80 par le port Railway dans toute la config Apache
sed -i "s/Listen 80/Listen $PORT/g" /etc/apache2/ports.conf
sed -i "s/:80/:$PORT/g" /etc/apache2/sites-available/000-default.conf

# --- 2. Initialisation / mise à niveau de la base en arrière-plan (ne bloque pas Apache) ---
# migrate.php importe database.sql si la base est vide, sinon ajoute ce qui manque.
# Il passe par PDO (compatible MySQL 8), contrairement au client mysql de Debian.
if [ -z "$DB_HOST" ]; then
    echo "⚠️  DB_HOST non défini. L'initialisation de la base de données est sautée."
else
    (
        if php /var/www/html/database/migrate.php 20; then
            # DEMO_DATA=1 : prestations d'exemple dans le catalogue
            if [ "$DEMO_DATA" = "1" ]; then php /var/www/html/database/demo.php || true; fi
        else
            echo "❌ Migration de la base échouée."
        fi
    ) &
fi

# --- 3. Lancement d'Apache ---
echo "🌐 Lancement du serveur Web..."
exec "$@"
