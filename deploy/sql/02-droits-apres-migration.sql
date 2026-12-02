-- À exécuter APRÈS chaque « migrate » (le script deploy/deployer.sh le fait) :
--   psql -U eck_owner -d eck -f deploy/sql/02-droits-apres-migration.sql
--
-- Tables d'audit en ajout seul : le rôle de l'application peut lire et ajouter,
-- jamais modifier ni supprimer (en plus des triggers de protection).

GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO eck_app;
GRANT USAGE, SELECT, UPDATE ON ALL SEQUENCES IN SCHEMA public TO eck_app;

REVOKE UPDATE, DELETE, TRUNCATE ON journal FROM eck_app;
REVOKE UPDATE, DELETE, TRUNCATE ON affectations FROM eck_app;

-- L'application ne touche jamais à la table des migrations.
REVOKE INSERT, UPDATE, DELETE, TRUNCATE ON migrations FROM eck_app;
