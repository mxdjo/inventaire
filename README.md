# Inventaire du matériel ECK

Application web de suivi du matériel (mobilier et immobilier) des centres ECK :
référentiel par centre, responsabilité nominative, inventaires périodiques figés
à la clôture, journal d'audit en ajout seul et exports Excel.

Cahier des charges : [PATRIMOINE.md](PATRIMOINE.md). Maquette de référence : [maquette/inventaire-eck.html](maquette/inventaire-eck.html).

## Stack

Laravel 13 · PHP 8.3 · PostgreSQL 16 · Livewire 4 · Fortify · Tailwind 4 · Pest 4.

## Installation (développement, WSL Ubuntu 24.04)

```bash
# Prérequis système
sudo apt install -y postgresql php8.3-pgsql php8.3-gd php8.3-intl php8.3-zip
sudo -u postgres psql -c "CREATE ROLE eck LOGIN PASSWORD 'eck_dev' CREATEDB;"
sudo -u postgres createdb -O eck eck
sudo -u postgres createdb -O eck eck_test

# Application
composer install
npm install && npm run build
cp .env.example .env            # puis renseigner DB_PASSWORD
php artisan key:generate
php artisan migrate
php artisan eck:creer-admin     # crée le premier administrateur (aucun compte par défaut)
php artisan serve               # http://localhost:9000 (SERVER_PORT dans .env)
```

## Commandes utiles

| Commande | Rôle |
|---|---|
| `./vendor/bin/pest` | Tests (base PostgreSQL `eck_test`) |
| `./vendor/bin/pint` | Mise en forme du code |
| `./vendor/bin/phpstan analyse` | Analyse statique (Larastan) |
| `npm run dev` | Assets en mode développement |
| `php artisan eck:creer-admin` | Créer un administrateur |

## Points de sécurité déjà en place

- Connexion par identifiant, mots de passe Argon2id, changement obligatoire à la première connexion.
- 5 tentatives de connexion par minute (identifiant + IP), 20 par IP.
- Session en base, chiffrée, expiration après 120 min d'inactivité.
- Journal d'audit en ajout seul : triggers PostgreSQL (UPDATE, DELETE, TRUNCATE refusés, horodatage imposé par le serveur).

## Déploiement

Cible : serveur AlmaLinux 10 (Nginx, PHP-FPM, PostgreSQL). Procédure détaillée à l'étape 10, dans `deploy/`.
