-- Undo db/provision.sql in one database. Run as a PostgreSQL superuser:
--
--   psql -h 127.0.0.1 -d <database> -v ON_ERROR_STOP=1 -v role=personal_brand_os_intel \
--     -f services/intelligence/db/rollback.sql
--
-- This DELETES every Brand Brain entry, generation run and budget in this database's
-- `intelligence` schema. Take a backup first:
--
--   pg_dump -h 127.0.0.1 -Fc -n intelligence -f intelligence-<database>.dump <database>
--
-- Laravel's tables in `public` are not touched. After running it in every database, drop the
-- role once: DROP ROLE personal_brand_os_intel;

\set ON_ERROR_STOP on

DROP SCHEMA IF EXISTS intelligence CASCADE;

GRANT USAGE ON SCHEMA public TO PUBLIC;

SELECT format('ALTER ROLE %I IN DATABASE %I RESET search_path', :'role', current_database())
WHERE EXISTS (SELECT 1 FROM pg_roles WHERE rolname = :'role')
\gexec

SELECT format('REVOKE CONNECT ON DATABASE %I FROM %I', current_database(), :'role')
WHERE EXISTS (SELECT 1 FROM pg_roles WHERE rolname = :'role')
\gexec
