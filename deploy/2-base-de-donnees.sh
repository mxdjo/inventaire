#!/usr/bin/env bash
# Création des rôles et de la base PostgreSQL (une seule fois, en root).
#   sudo bash deploy/2-base-de-donnees.sh
set -euo pipefail
[[ $EUID -eq 0 ]] || { echo "À lancer en root (sudo)."; exit 1; }

read -rsp "Mot de passe du rôle eck_owner (migrations) : " OWNER; echo
read -rsp "Mot de passe du rôle eck_app (application) : " APP; echo
[[ ${#OWNER} -ge 16 && ${#APP} -ge 16 ]] || { echo "Utilisez au moins 16 caractères."; exit 1; }

sudo -u postgres psql -v ON_ERROR_STOP=1 \
  -v owner_mdp="$OWNER" -v app_mdp="$APP" \
  -f "$(dirname "$0")/sql/01-roles.sql"

echo "Rôles et base « eck » créés. Reportez ces mots de passe dans /var/www/eck-patrimoine/.env :"
echo "  DB_USERNAME=eck_app        DB_PASSWORD=<mot de passe eck_app>"
echo "  DB_OWNER_USERNAME=eck_owner DB_OWNER_PASSWORD=<mot de passe eck_owner>"
