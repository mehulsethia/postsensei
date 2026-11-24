-- The append-only guard from 0001 compared every column of NEW and OLD. In a BEFORE UPDATE
-- trigger PostgreSQL has not yet computed the stored generated `search` column on NEW, so the
-- guard saw a difference on every supersede. Generated columns derive from the compared ones,
-- so leaving `search` out keeps the guarantee.
CREATE OR REPLACE FUNCTION brand_entries_guard() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP = 'DELETE' THEN
        RAISE EXCEPTION 'brand entry versions are append-only and cannot be deleted'
            USING ERRCODE = 'restrict_violation';
    END IF;

    IF OLD.status = 'superseded'
        OR NEW.status <> 'superseded'
        OR (to_jsonb(NEW) - 'status' - 'search') IS DISTINCT FROM (to_jsonb(OLD) - 'status' - 'search') THEN
        RAISE EXCEPTION 'brand entry versions are immutable; add a new version instead'
            USING ERRCODE = 'restrict_violation';
    END IF;

    RETURN NEW;
END;
$$;
