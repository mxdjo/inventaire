#!/usr/bin/env bash
# Première installation et mises à jour de l'application.
#   sudo -u eck bash deploy/3-deployer.sh [url-du-depot-git] [branche]
# Lancé depuis n'importe où ; l'application est dans /var/www/eck-patrimoine.
set -euo pipefail
umask 0002

APP=/var/www/eck-patrimoine
DEPOT="${1:-}"
BRANCHE="${2:-main}"

if [[ ! -d "$APP/.git" ]]; then
  [[ -n "$DEPOT" ]] || { echo "Première installation : indiquez l'URL du dépôt git."; exit 1; }
  git clone --branch "$BRANCHE" "$DEPOT" "$APP"
  cp "$APP/deploy/env.production.exemple" "$APP/.env"
  echo "Complétez $APP/.env (mots de passe, APP_URL, BACKUP_ARCHIVE_PASSWORD) puis relancez ce script."
  exit 0
fi

cd "$APP"
grep -q '^APP_KEY=base64:' .env || php artisan key:generate --force

PREMIERE=0
[[ -f storage/framework/down || ! -f public/build/manifest.json ]] && PREMIERE=1
[[ $PREMIERE -eq 0 ]] && php artisan down --retry=30 || true

git fetch --quiet origin "$BRANCHE"
git reset --hard "origin/$BRANCHE"

composer install --no-dev --optimize-autoloader --no-interaction
npm ci --no-audit --no-fund
npm run build
rm -rf node_modules

# Migrations avec le rôle propriétaire, puis droits restreints du rôle de l'application.
php artisan migrate --database=pgsql_owner --force
set -a; . ./.env; set +a
PGPASSWORD="$DB_OWNER_PASSWORD" psql -h "${DB_HOST:-127.0.0.1}" -U "$DB_OWNER_USERNAME" -d "$DB_DATABASE" \
  -v ON_ERROR_STOP=1 -q -f deploy/sql/02-droits-apres-migration.sql

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# Droits d'écriture pour PHP-FPM (groupe nginx) et contexte SELinux. Les fichiers
# créés par PHP-FPM appartiennent à nginx : les erreurs de chmod sur ceux-ci sont sans effet.
chgrp -R nginx storage bootstrap/cache 2>/dev/null || true
chmod -R ug+rwX storage bootstrap/cache 2>/dev/null || true
find storage bootstrap/cache -type d -user "$(id -un)" -exec chmod g+s {} + 2>/dev/null || true
chgrp nginx .env && chmod 640 .env
sudo /usr/sbin/restorecon -R /var/www/eck-patrimoine/storage /var/www/eck-patrimoine/bootstrap/cache

php artisan up
sudo /usr/bin/systemctl reload php-fpm
sudo /usr/bin/systemctl enable --now eck-planificateur.timer

echo "Déploiement terminé ($(git rev-parse --short HEAD))."
