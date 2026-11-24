-- Provision the Intelligence role and schema in one database.
--
-- Run as a PostgreSQL superuser, once per database (development and test):
--
--   psql -h 127.0.0.1 -d <database> -v ON_ERROR_STOP=1 \
--     -v role=personal_brand_os_intel -v password="$INTELLIGENCE_DB_PASSWORD" \
--     -f services/intelligence/db/provision.sql
--
-- Idempotent. Never drops or rewrites existing data. What it does:
--   1. Creates a login role with no superuser, database or role rights (cluster-wide, first run only).
--   2. Lets that role connect to this database.
--   3. Creates the `intelligence` schema owned by that role, closed to everyone else.
--   4. Removes the default USAGE every role has on `public`, so the Intelligence role cannot
--      reach Laravel's tables. Laravel keeps full access: it owns the database, and through
--      pg_database_owner it owns `public`.
--   5. Pins the role's search_path to `intelligence` in this database.
--
-- Laravel's role receives no grant on `intelligence`. Rollback: db/rollback.sql.

\set ON_ERROR_STOP on

SELECT format(
    'CREATE ROLE %I LOGIN PASSWORD %L NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS CONNECTION LIMIT 20',
    :'role', :'password'
)
WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = :'role')
\gexec

SELECT format('GRANT CONNECT ON DATABASE %I TO %I', current_database(), :'role')
\gexec

SELECT format('CREATE SCHEMA IF NOT EXISTS intelligence AUTHORIZATION %I', :'role')
\gexec

REVOKE ALL ON SCHEMA intelligence FROM PUBLIC;
REVOKE USAGE ON SCHEMA public FROM PUBLIC;

SELECT format('ALTER ROLE %I IN DATABASE %I SET search_path = intelligence', :'role', current_database())
\gexec
