-- Rôles PostgreSQL de la Gestion du patrimoine ECK (à exécuter UNE fois, en superutilisateur) :
--   sudo -u postgres psql -v owner_mdp=... -v app_mdp=... -f deploy/sql/01-roles.sql
-- (:'variable' fait échapper la valeur par psql).
--
--  eck_owner : propriétaire du schéma. Sert uniquement aux migrations et restaurations.
--  eck_app   : rôle de l'application. Lit et écrit les données, mais ne peut
--              qu'AJOUTER au journal et à l'historique des affectations.

CREATE ROLE eck_owner LOGIN PASSWORD :'owner_mdp' CREATEDB;
CREATE ROLE eck_app LOGIN PASSWORD :'app_mdp';

CREATE DATABASE eck OWNER eck_owner ENCODING 'UTF8' TEMPLATE template0;

\connect eck

REVOKE ALL ON SCHEMA public FROM PUBLIC;
GRANT USAGE, CREATE ON SCHEMA public TO eck_owner;
GRANT USAGE ON SCHEMA public TO eck_app;

-- Droits par défaut sur les tables et séquences que créeront les migrations.
ALTER DEFAULT PRIVILEGES FOR ROLE eck_owner IN SCHEMA public
    GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO eck_app;
ALTER DEFAULT PRIVILEGES FOR ROLE eck_owner IN SCHEMA public
    GRANT USAGE, SELECT, UPDATE ON SEQUENCES TO eck_app;
ALTER DEFAULT PRIVILEGES FOR ROLE eck_owner IN SCHEMA public
    GRANT EXECUTE ON FUNCTIONS TO eck_app;
