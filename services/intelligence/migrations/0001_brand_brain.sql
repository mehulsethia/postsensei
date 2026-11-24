-- Brand Brain: brands and append-only, versioned entries.
--
-- workspace_id and user ids are Laravel's immutable UUIDs. They are references by contract,
-- not foreign keys: Laravel owns those tables and this role cannot read them.
-- Every child row carries workspace_id and joins its parent on (workspace_id, id), so a row
-- can never point at another workspace's brand or entry.

CREATE TABLE brands (
    id          uuid        PRIMARY KEY,
    workspace_id uuid       NOT NULL,
    name        text        NOT NULL CHECK (char_length(btrim(name)) BETWEEN 1 AND 120),
    description text        NOT NULL DEFAULT '' CHECK (char_length(description) <= 2000),
    status      text        NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'archived')),
    created_by  uuid        NOT NULL,
    created_at  timestamptz NOT NULL DEFAULT now(),
    updated_at  timestamptz NOT NULL DEFAULT now(),
    UNIQUE (workspace_id, id)
);

CREATE INDEX brands_workspace_status_idx ON brands (workspace_id, status, created_at);

-- Brand-level changes (create, rename, archive, restore) for the change history.
CREATE TABLE brand_events (
    id           uuid        PRIMARY KEY,
    workspace_id uuid        NOT NULL,
    brand_id     uuid        NOT NULL,
    actor_id     uuid        NOT NULL,
    action       text        NOT NULL CHECK (action IN ('created', 'updated', 'archived', 'restored')),
    details      jsonb       NOT NULL DEFAULT '{}'::jsonb,
    created_at   timestamptz NOT NULL DEFAULT now(),
    FOREIGN KEY (workspace_id, brand_id) REFERENCES brands (workspace_id, id)
);

CREATE INDEX brand_events_brand_idx ON brand_events (workspace_id, brand_id, created_at);

-- One row per version of an entry. entry_id is the entry's stable identity; id names one
-- exact version, and that id is what generations record as their provenance.
CREATE TABLE brand_entries (
    id               uuid        PRIMARY KEY,
    workspace_id     uuid        NOT NULL,
    brand_id         uuid        NOT NULL,
    entry_id         uuid        NOT NULL,
    version          integer     NOT NULL CHECK (version >= 1),
    kind             text        NOT NULL CHECK (kind IN (
        'identity', 'positioning', 'biography', 'expertise', 'audience', 'pillar', 'voice',
        'sample', 'story', 'fact', 'opinion', 'achievement', 'lexicon_use', 'lexicon_avoid',
        'exclusion', 'correction'
    )),
    title            text        NOT NULL CHECK (char_length(btrim(title)) BETWEEN 1 AND 200),
    body             text        NOT NULL CHECK (char_length(body) <= 20000),
    attributes       jsonb       NOT NULL DEFAULT '{}'::jsonb CHECK (jsonb_typeof(attributes) = 'object'),
    status           text        NOT NULL CHECK (status IN ('active', 'archived', 'superseded')),
    verification     text        NOT NULL DEFAULT 'confirmed' CHECK (verification IN ('confirmed', 'unverified')),
    sensitivity      text        NOT NULL DEFAULT 'normal' CHECK (sensitivity IN ('normal', 'private')),
    source_type      text        NOT NULL CHECK (source_type IN ('user_entered', 'imported', 'correction')),
    source_reference text        NULL CHECK (char_length(source_reference) <= 2000),
    supplied_by      uuid        NOT NULL,
    approved_by      uuid        NULL,
    approved_at      timestamptz NULL,
    change_reason    text        NULL CHECK (char_length(change_reason) <= 1000),
    supersedes_id    uuid        NULL,
    created_at       timestamptz NOT NULL DEFAULT now(),
    search           tsvector    GENERATED ALWAYS AS (
        setweight(to_tsvector('english', title), 'A') || setweight(to_tsvector('english', body), 'B')
    ) STORED,
    UNIQUE (workspace_id, id),
    UNIQUE (entry_id, version),
    FOREIGN KEY (workspace_id, brand_id) REFERENCES brands (workspace_id, id),
    FOREIGN KEY (workspace_id, supersedes_id) REFERENCES brand_entries (workspace_id, id),
    CHECK ((approved_by IS NULL) = (approved_at IS NULL)),
    CHECK (version = 1 OR supersedes_id IS NOT NULL),
    CHECK (source_type <> 'correction' OR change_reason IS NOT NULL)
);

-- At most one current (non-superseded) version per entry.
CREATE UNIQUE INDEX brand_entries_one_current_idx ON brand_entries (entry_id) WHERE status <> 'superseded';
CREATE INDEX brand_entries_current_idx ON brand_entries (workspace_id, brand_id, kind) WHERE status <> 'superseded';
CREATE INDEX brand_entries_history_idx ON brand_entries (workspace_id, entry_id, version);
CREATE INDEX brand_entries_search_idx ON brand_entries USING gin (search);

-- History is append-only: a version is never deleted, and the only change a version may
-- receive is being marked superseded by its successor.
CREATE FUNCTION brand_entries_guard() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP = 'DELETE' THEN
        RAISE EXCEPTION 'brand entry versions are append-only and cannot be deleted'
            USING ERRCODE = 'restrict_violation';
    END IF;

    IF OLD.status = 'superseded'
        OR NEW.status <> 'superseded'
        OR (to_jsonb(NEW) - 'status') IS DISTINCT FROM (to_jsonb(OLD) - 'status') THEN
        RAISE EXCEPTION 'brand entry versions are immutable; add a new version instead'
            USING ERRCODE = 'restrict_violation';
    END IF;

    RETURN NEW;
END;
$$;

CREATE TRIGGER brand_entries_append_only
    BEFORE UPDATE OR DELETE ON brand_entries
    FOR EACH ROW EXECUTE FUNCTION brand_entries_guard();
