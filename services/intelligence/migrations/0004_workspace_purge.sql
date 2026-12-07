-- A closed workspace's Brand Brain is deleted with it (privacy policy: account data within 30
-- days). History stays append-only for every other delete: the guard lets a version go only
-- inside the purge of its own workspace, which sets `intelligence.purge_workspace` for its
-- transaction alone (SET LOCAL through set_config(..., true)).
CREATE OR REPLACE FUNCTION brand_entries_guard() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP = 'DELETE' THEN
        IF current_setting('intelligence.purge_workspace', true) = OLD.workspace_id::text THEN
            RETURN OLD;
        END IF;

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
