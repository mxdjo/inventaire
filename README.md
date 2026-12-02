# Gestion du patrimoine ECK

Application web de gestion du patrimoine (mobilier et immobilier) des centres ECK. Elle fournit :

- un référentiel par centre ;
- une responsabilité nominative pour chaque article, rattachée à une coordination ;
- des transferts entre responsables ;
- des inventaires périodiques, figés à la clôture ;
- un journal d'audit en ajout seul ;
- des exports Excel.

Cahier des charges : [PATRIMOINE.md](PATRIMOINE.md). Maquette de référence : [maquette/inventaire-eck.html](maquette/inventaire-eck.html).

## Stack

Laravel 13 · PHP 8.3 · PostgreSQL 16 · Livewire 4 · Fortify · Tailwind 4 · Laravel Excel 4 · Intervention Image · spatie/laravel-backup · Pest 4.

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
php artisan db:seed             # données de démonstration (facultatif, jamais en production)
php artisan serve               # http://localhost:9000 (SERVER_PORT dans .env)
```

Comptes de démonstration créés par `db:seed` (mot de passe `demo12345`) :

| Identifiant | Rôle |
|---|---|
| `admin`, `admin2` | Administrateurs (deux comptes, pour tester la séparation des tâches) |
| `awa`, `koffi` | Utilisateurs (coordinations Jeunesse et Logistique) |

Sans données de démonstration, créez le premier administrateur avec `php artisan eck:creer-admin`. Il n'existe aucun compte par défaut.

## Commandes

| Commande | Rôle |
|---|---|
| `./vendor/bin/pest` | Tests (base PostgreSQL `eck_test`) |
| `./vendor/bin/pint` | Mise en forme du code |
| `./vendor/bin/phpstan analyse` | Analyse statique (Larastan) |
| `npm run dev` | Assets en mode développement |
| `php artisan eck:creer-admin` | Créer un administrateur |
| `php artisan eck:referentiel` | Ajouter les centres ECK et emplacements de référence manquants (sans doublon) |
| `php artisan backup:run` | Sauvegarde immédiate (base + photos) |
| `php artisan eck:restaurer <archive.zip> --base=<nom>` | Restaurer une sauvegarde dans une autre base |
| `php artisan eck:tester-sauvegarde` | Sauvegarde, restauration de contrôle et comparaison |

## Organisation du code

| Dossier | Contenu |
|---|---|
| `app/Actions/` | Règles métier : `Materiels`, `Affectations`, `Transferts`, `Inventaires`, `Codes`, `Comptes`, `Centres`. Chaque opération vérifie les droits (Policy), applique les règles dans une transaction et écrit au journal. |
| `app/Policies/` | Droits par rôle : administrateur, responsable de coordination. |
| `app/Livewire/` | Écrans. Ils ne font qu'appeler les actions. |
| `app/Exports/` | Exports Excel : matériel, journal, transferts, rapport d'inventaire. |
| `app/Services/` | Journal, photos, rapport d'inventaire, générateur de codes. |
| `database/migrations/` | Schéma, y compris les triggers PostgreSQL de protection. |

## Règles garanties par la base de données

En plus de l'application, PostgreSQL refuse :

- toute modification ou suppression dans `journal` et `affectations` (ajout seul), et toute date de journal fournie par l'application ;
- toute modification d'un inventaire clos ou de ses lignes (gel irréversible) ;
- deux inventaires ouverts en même temps ;
- deux transferts en attente pour le même article ;
- deux articles avec le même code.

## Codes des articles

Format de la fiche de codification ECK Côte d'Ivoire :

| Type | Format | Exemple |
|---|---|---|
| Mobilier | `CATÉGORIE-SOUSCAT-CENTRE-SALLE-NNN` | `MOB-CHA-PALM-SWZ-002` |
| Immobilier | `IMMO-CENTRE-NNN` | `IMMO-PALM-002` |

- Le code est attribué **automatiquement à l'enregistrement** et **figé**. Changer de salle, de catégorie ou de sous-catégorie ne le modifie pas : l'emplacement actuel se lit dans l'application.
- **Seul un changement de centre** produit un nouveau code. L'ancien est conservé (`anciens_codes`), reste cherchable et n'est jamais réutilisé.
- Les catégories, les sous-catégories (types d'articles) et les codes des emplacements se gèrent dans **Matériel → Nomenclature** et **Matériel → Centres**. Seuls les administrateurs y ajoutent des termes, avec une abréviation proposée selon la règle de la fiche.
- **Scinder un lot** (fiche d'un article) détache une partie du lot vers une nouvelle ligne, avec son propre code : autre salle, autre état ou autre responsable.

## Déploiement

Serveur AlmaLinux 10 (Nginx, PHP-FPM, PostgreSQL) : voir [deploy/GUIDE-DEPLOIEMENT.md](deploy/GUIDE-DEPLOIEMENT.md).
