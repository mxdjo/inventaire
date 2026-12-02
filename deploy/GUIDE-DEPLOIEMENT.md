# Déploiement sur AlmaLinux 10 (LEMP)

Cible : un serveur AlmaLinux 10 vierge, accessible en SSH avec un compte sudo.
Pile : Nginx, PHP-FPM 8.3 (AppStream), PostgreSQL 16, SELinux actif, firewalld, Let's Encrypt.

> Ces scripts ont été vérifiés syntaxiquement mais **pas encore exécutés sur le serveur réel**.
> Faites la première installation pas à pas et signalez toute erreur.

## 1. Préparer le serveur (une fois)

```bash
sudo dnf -y install git
git clone <url-du-depot> /tmp/eck && cd /tmp/eck
sudo bash deploy/1-installer-serveur.sh
```

Le script installe les paquets et configure :

- PostgreSQL : connexions locales par mot de passe (scram-sha-256), écoute locale uniquement ;
- PHP-FPM : utilisateur `nginx`, limites de téléversement, OPcache ;
- Nginx, avec `deploy/nginx/eck.conf` ;
- firewalld : HTTP et HTTPS ouverts ;
- SELinux : accès à la base, dossiers `storage` et `bootstrap/cache` en écriture ;
- l'utilisateur de déploiement `eck`, avec des droits sudo limités ;
- les dossiers `/var/www/eck-patrimoine` et `/var/backups/eck` ;
- le timer systemd du planificateur.

## 2. Créer la base et les rôles (une fois)

```bash
sudo bash deploy/2-base-de-donnees.sh
```

Le script crée deux rôles :

| Rôle | Usage | Droits |
|---|---|---|
| `eck_owner` | Migrations, restaurations | Propriétaire du schéma |
| `eck_app` | Application (PHP-FPM) | Lecture et écriture, mais **ajout seul** sur `journal` et `affectations` |

## 3. Installer l'application

```bash
sudo -u eck bash /tmp/eck/deploy/3-deployer.sh <url-du-depot> main
sudo -u eck nano /var/www/eck-patrimoine/.env
```

Dans `.env`, renseignez :

- `APP_URL` ;
- les mots de passe `DB_PASSWORD` et `DB_OWNER_PASSWORD` ;
- `BACKUP_ARCHIVE_PASSWORD`.

Relancez ensuite le script :

```bash
sudo -u eck bash /var/www/eck-patrimoine/deploy/3-deployer.sh
cd /var/www/eck-patrimoine && sudo -u nginx php artisan eck:creer-admin   # premier administrateur
```

## 4. Nom de domaine et HTTPS

1. Remplacez `inventaire.exemple.ci` dans `/etc/nginx/conf.d/eck.conf`.
2. Lancez :

```bash
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d <domaine>        # certificat + redirection HTTP → HTTPS
```

Le renouvellement du certificat est automatique (timer `certbot-renew`).

## Mises à jour

```bash
sudo -u eck bash /var/www/eck-patrimoine/deploy/3-deployer.sh
```

Le script exécute, dans l'ordre :

1. passage en maintenance ;
2. `git pull` ;
3. `composer` et compilation des assets ;
4. migrations (rôle propriétaire) ;
5. réapplication des droits du rôle `eck_app` ;
6. mise en cache ;
7. remise en service.

## Sauvegardes

Le planificateur tourne chaque minute (`eck-planificateur.timer`) et lance :

| Heure (Abidjan) | Tâche |
|---|---|
| 01:00 | `backup:clean`, rotation : tout sur 7 jours, puis 1 par jour (16 j), 1 par semaine (8 sem.), 1 par mois (4 mois) |
| 01:30 | `backup:run` : base + photos, archive chiffrée AES-256 dans `/var/backups/eck` |
| 07:00 | `backup:monitor` : alerte dans les journaux si la dernière sauvegarde a plus d'un jour |
| 1er du mois, 03:00 | `eck:tester-sauvegarde` : restauration de contrôle dans une base temporaire |

**Important** :

- les sauvegardes restent sur le serveur, et sont perdues si le serveur l'est. Copiez régulièrement `/var/backups/eck` ailleurs (autre machine, disque externe) ;
- conservez `BACKUP_ARCHIVE_PASSWORD` et le fichier `.env` **hors du serveur** ; sans eux, les archives ne sont pas lisibles.

Vérifier l'état des sauvegardes :

```bash
cd /var/www/eck-patrimoine
sudo -u nginx php artisan backup:list
sudo -u nginx php artisan eck:tester-sauvegarde     # test complet immédiat
```

## Restauration

```bash
cd /var/www/eck-patrimoine
# 1. Restaurer dans une base séparée pour vérifier (sans toucher à la production) :
sudo -u nginx php artisan eck:restaurer /var/backups/eck/inventaire-eck/<date>.zip --base=eck_verif

# 2. Restaurer en production (remplace les données actuelles) :
sudo -u nginx php artisan down
sudo -u nginx php artisan eck:restaurer /var/backups/eck/inventaire-eck/<date>.zip --ecraser
sudo -u eck bash deploy/3-deployer.sh     # réapplique les droits du rôle eck_app
sudo -u nginx php artisan up
```

Après une restauration en production, relancez `3-deployer.sh` : le schéma est recréé par le rôle propriétaire, et les droits du rôle `eck_app` doivent être réappliqués.

## Journaux

- Application : `/var/www/eck-patrimoine/storage/logs/laravel-AAAA-MM-JJ.log` (30 jours).
- Nginx : `/var/log/nginx/`.
- PHP-FPM : `/var/log/php-fpm/`.
- Planificateur : `journalctl -u eck-planificateur`.
