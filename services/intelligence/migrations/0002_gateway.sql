-- AI Gateway ledger: generation runs, provider attempts, workspace budgets and the
-- one-time-use record of service assertions.
--
-- Money is stored in micro-USD (1 USD = 1 000 000). Estimated cost is what the gateway
-- computed from its own price table; actual cost is only what a provider reported, and stays
-- NULL when the provider reports nothing. The two are never mixed.

CREATE TABLE generation_runs (
    id                    uuid        PRIMARY KEY,
    workspace_id          uuid        NOT NULL,
    brand_id              uuid        NOT NULL,
    user_id               uuid        NOT NULL,
    request_id            text        NOT NULL CHECK (char_length(request_id) <= 100),
    idempotency_key       text        NOT NULL CHECK (char_length(idempotency_key) BETWEEN 8 AND 100),
    request_hash          text        NOT NULL,
    task                  text        NOT NULL,
    task_version          text        NOT NULL,
    prompt_hash           text        NOT NULL,
    output_schema_version text        NOT NULL,
    status                text        NOT NULL CHECK (status IN ('reserved', 'succeeded', 'failed')),
    provider              text        NOT NULL,
    model                 text        NOT NULL,
    input                 jsonb       NOT NULL,
    output                jsonb       NULL,
    context               jsonb       NOT NULL DEFAULT '[]'::jsonb CHECK (jsonb_typeof(context) = 'array'),
    context_warnings      jsonb       NOT NULL DEFAULT '[]'::jsonb CHECK (jsonb_typeof(context_warnings) = 'array'),
    input_tokens          integer     NULL CHECK (input_tokens >= 0),
    output_tokens         integer     NULL CHECK (output_tokens >= 0),
    reserved_cost_micros  bigint      NOT NULL DEFAULT 0 CHECK (reserved_cost_micros >= 0),
    estimated_cost_micros bigint      NULL CHECK (estimated_cost_micros >= 0),
    actual_cost_micros    bigint      NULL CHECK (actual_cost_micros >= 0),
    price_version         text        NOT NULL,
    attempts              integer     NOT NULL DEFAULT 0 CHECK (attempts >= 0),
    latency_ms            integer     NULL CHECK (latency_ms >= 0),
    error_code            text        NULL,
    error_message         text        NULL CHECK (char_length(error_message) <= 1000),
    created_at            timestamptz NOT NULL DEFAULT now(),
    completed_at          timestamptz NULL,
    UNIQUE (workspace_id, id),
    UNIQUE (workspace_id, idempotency_key),
    FOREIGN KEY (workspace_id, brand_id) REFERENCES brands (workspace_id, id),
    CHECK ((status = 'reserved') = (completed_at IS NULL))
);

CREATE INDEX generation_runs_ledger_idx ON generation_runs (workspace_id, created_at);
CREATE INDEX generation_runs_brand_idx ON generation_runs (workspace_id, brand_id, created_at);

-- Every provider call, successful or not: an attempt that timed out may still have cost money.
CREATE TABLE generation_attempts (
    id                  uuid        PRIMARY KEY,
    workspace_id        uuid        NOT NULL,
    run_id              uuid        NOT NULL,
    attempt             integer     NOT NULL CHECK (attempt >= 1),
    provider            text        NOT NULL,
    model               text        NOT NULL,
    outcome             text        NOT NULL CHECK (outcome IN ('succeeded', 'invalid_output', 'provider_error', 'timeout')),
    error_code          text        NULL,
    input_tokens        integer     NULL CHECK (input_tokens >= 0),
    output_tokens       integer     NULL CHECK (output_tokens >= 0),
    estimated_cost_micros bigint    NULL CHECK (estimated_cost_micros >= 0),
    actual_cost_micros  bigint      NULL CHECK (actual_cost_micros >= 0),
    provider_request_id text        NULL,
    latency_ms          integer     NOT NULL CHECK (latency_ms >= 0),
    created_at          timestamptz NOT NULL DEFAULT now(),
    UNIQUE (run_id, attempt),
    FOREIGN KEY (workspace_id, run_id) REFERENCES generation_runs (workspace_id, id)
);

-- Per-workspace monthly limits. A workspace without a row uses the service defaults.
CREATE TABLE workspace_budgets (
    workspace_id               uuid        PRIMARY KEY,
    monthly_cost_limit_micros  bigint      NOT NULL CHECK (monthly_cost_limit_micros >= 0),
    monthly_request_limit      integer     NOT NULL CHECK (monthly_request_limit >= 0),
    per_minute_request_limit   integer     NOT NULL CHECK (per_minute_request_limit >= 1),
    updated_by                 uuid        NULL,
    updated_at                 timestamptz NOT NULL DEFAULT now()
);

-- Service assertions are single use: each jti is recorded until it expires.
CREATE TABLE used_assertions (
    jti        text        PRIMARY KEY CHECK (char_length(jti) BETWEEN 16 AND 100),
    expires_at timestamptz NOT NULL
);

CREATE INDEX used_assertions_expiry_idx ON used_assertions (expires_at);
