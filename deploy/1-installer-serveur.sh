#!/usr/bin/env bash
# Installation du serveur AlmaLinux 10 (LEMP) pour la Gestion du patrimoine ECK.
# À lancer UNE fois, en root, sur un serveur vierge :
#   sudo bash deploy/1-installer-serveur.sh
set -euo pipefail

[[ $EUID -eq 0 ]] || { echo "À lancer en root (sudo)."; exit 1; }
. /etc/os-release
[[ "${ID:-}" == "almalinux" && "${VERSION_ID%%.*}" == "10" ]] || echo "Attention : prévu pour AlmaLinux 10 (détecté : ${PRETTY_NAME:-inconnu})."

echo "==> Mises à jour et dépôts"
dnf -y upgrade
dnf -y install epel-release
dnf config-manager --set-enabled crb || true

echo "==> Paquets : Nginx, PHP 8.3 (AppStream), PostgreSQL 16, outils"
dnf -y install nginx \
  php php-fpm php-cli php-pgsql php-gd php-intl php-zip php-mbstring php-xml php-opcache php-bcmath php-process php-sodium \
  postgresql-server postgresql-contrib \
  git unzip nodejs npm \
  certbot python3-certbot-nginx \
  firewalld policycoreutils-python-utils

php -r 'exit(defined("PASSWORD_ARGON2ID") ? 0 : 1);' || { echo "PHP sans Argon2id : vérifiez php-sodium."; exit 1; }

echo "==> Composer (installateur vérifié par signature)"
if ! command -v composer >/dev/null; then
  ATTENDU="$(curl -fsSL https://composer.github.io/installer.sig)"
  php -r "copy('https://getcomposer.org/installer', '/tmp/composer-setup.php');"
  OBTENU="$(php -r "echo hash_file('sha384', '/tmp/composer-setup.php');")"
  [[ "$ATTENDU" == "$OBTENU" ]] || { echo "Signature de Composer invalide."; rm -f /tmp/composer-setup.php; exit 1; }
  php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
  rm -f /tmp/composer-setup.php
fi

echo "==> PostgreSQL"
if [[ ! -f /var/lib/pgsql/data/PG_VERSION ]]; then
  postgresql-setup --initdb
fi
# Connexions locales par mot de passe (scram) au lieu de « ident ».
PGHBA=/var/lib/pgsql/data/pg_hba.conf
sed -i -E 's/^(host\s+all\s+all\s+127\.0\.0\.1\/32\s+)\S+/\1scram-sha-256/; s/^(host\s+all\s+all\s+::1\/128\s+)\S+/\1scram-sha-256/' "$PGHBA"
grep -q "^password_encryption" /var/lib/pgsql/data/postgresql.conf || echo "password_encryption = 'scram-sha-256'" >> /var/lib/pgsql/data/postgresql.conf
# Écoute locale uniquement (valeur par défaut, rappelée explicitement).
grep -q "^listen_addresses" /var/lib/pgsql/data/postgresql.conf || echo "listen_addresses = 'localhost'" >> /var/lib/pgsql/data/postgresql.conf
systemctl enable --now postgresql
systemctl restart postgresql

echo "==> PHP-FPM (utilisateur nginx) et php.ini"
sed -i -E 's/^user = .*/user = nginx/; s/^group = .*/group = nginx/' /etc/php-fpm.d/www.conf
cat > /etc/php.d/99-eck.ini <<'INI'
; Gestion du patrimoine ECK
date.timezone = Africa/Abidjan
expose_php = Off
memory_limit = 256M
upload_max_filesize = 12M
post_max_size = 64M
max_file_uploads = 20
max_execution_time = 120
opcache.enable = 1
opcache.memory_consumption = 128
opcache.validate_timestamps = 0
INI
# Fichiers créés par PHP modifiables par le groupe (déploiement par l'utilisateur eck).
mkdir -p /etc/systemd/system/php-fpm.service.d
printf '[Service]\nUMask=0002\n' > /etc/systemd/system/php-fpm.service.d/umask.conf
systemctl daemon-reload
systemctl enable --now php-fpm

echo "==> Nginx"
cp "$(dirname "$0")/nginx/eck.conf" /etc/nginx/conf.d/eck.conf
nginx -t
systemctl enable --now nginx

echo "==> Pare-feu"
systemctl enable --now firewalld
firewall-cmd --permanent --add-service=http --add-service=https
firewall-cmd --reload

echo "==> Utilisateur de déploiement et dossiers"
id eck >/dev/null 2>&1 || useradd --system --create-home --shell /bin/bash --groups nginx eck
mkdir -p /var/www/eck-patrimoine /var/backups/eck
chown eck:nginx /var/www/eck-patrimoine
chown nginx:nginx /var/backups/eck
chmod 750 /var/backups/eck

echo "==> Droits sudo limités pour le déploiement"
cat > /etc/sudoers.d/eck <<'SUDO'
eck ALL=(root) NOPASSWD: /usr/sbin/restorecon -R /var/www/eck-patrimoine/storage /var/www/eck-patrimoine/bootstrap/cache, /usr/bin/systemctl reload php-fpm, /usr/bin/systemctl enable --now eck-planificateur.timer
SUDO
chmod 440 /etc/sudoers.d/eck
visudo -cf /etc/sudoers.d/eck

echo "==> SELinux"
setsebool -P httpd_can_network_connect_db 1
semanage fcontext -a -t httpd_sys_rw_content_t "/var/www/eck-patrimoine/storage(/.*)?" 2>/dev/null || semanage fcontext -m -t httpd_sys_rw_content_t "/var/www/eck-patrimoine/storage(/.*)?"
semanage fcontext -a -t httpd_sys_rw_content_t "/var/www/eck-patrimoine/bootstrap/cache(/.*)?" 2>/dev/null || semanage fcontext -m -t httpd_sys_rw_content_t "/var/www/eck-patrimoine/bootstrap/cache(/.*)?"

echo "==> Planificateur (sauvegardes) : timer systemd"
cp "$(dirname "$0")/systemd/eck-planificateur.service" "$(dirname "$0")/systemd/eck-planificateur.timer" /etc/systemd/system/
systemctl daemon-reload

echo
echo "Serveur prêt. Étapes suivantes :"
echo "  1. sudo bash deploy/2-base-de-donnees.sh"
echo "  2. sudo -u eck bash deploy/3-deployer.sh <url-du-depot-git>"
echo "  3. Renseigner le nom de domaine dans /etc/nginx/conf.d/eck.conf puis : sudo certbot --nginx -d <domaine>"
