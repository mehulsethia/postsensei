import { randomUUID } from 'node:crypto';

import type { z } from 'zod';

import type { Actor } from '../auth/assertion.ts';
import type {
    brandEventSchema,
    brandSchema,
    ChangeEntryStatusRequest,
    CreateBrandRequest,
    CreateEntryRequest,
    entrySchema,
    ReviseEntryRequest,
    UpdateBrandRequest,
} from '../contracts/v1.ts';
import { transaction, type Pool, type PoolClient, type Queryable } from '../db/pool.ts';
import { notFound, ServiceError } from '../http/errors.ts';

export type Brand = z.infer<typeof brandSchema>;
export type Entry = z.infer<typeof entrySchema>;
export type BrandEvent = z.infer<typeof brandEventSchema>;

type Row = Record<string, unknown>;

const iso = (value: unknown): string => (value as Date).toISOString();
const isoOrNull = (value: unknown): string | null => (value === null ? null : iso(value));

const BRAND_COLUMNS = 'id, name, description, status, created_by, created_at, updated_at';
const ENTRY_COLUMNS = `id, entry_id, version, kind, title, body, attributes, status, verification, sensitivity,
    source_type, source_reference, supplied_by, approved_by, approved_at, change_reason, supersedes_id, created_at`;

export const toBrand = (row: Row): Brand => ({
    id: row.id as string,
    name: row.name as string,
    description: row.description as string,
    status: row.status as Brand['status'],
    created_by: row.created_by as string,
    created_at: iso(row.created_at),
    updated_at: iso(row.updated_at),
});

export const toEntry = (row: Row): Entry => ({
    id: row.id as string,
    entry_id: row.entry_id as string,
    version: row.version as number,
    kind: row.kind as Entry['kind'],
    title: row.title as string,
    body: row.body as string,
    attributes: row.attributes as Entry['attributes'],
    status: row.status as Entry['status'],
    verification: row.verification as Entry['verification'],
    sensitivity: row.sensitivity as Entry['sensitivity'],
    source_type: row.source_type as Entry['source_type'],
    source_reference: row.source_reference as string | null,
    supplied_by: row.supplied_by as string,
    approved_by: row.approved_by as string | null,
    approved_at: isoOrNull(row.approved_at),
    change_reason: row.change_reason as string | null,
    supersedes_id: row.supersedes_id as string | null,
    created_at: iso(row.created_at),
});

const toEvent = (row: Row): BrandEvent => ({
    id: row.id as string,
    actor_id: row.actor_id as string,
    action: row.action as BrandEvent['action'],
    details: row.details as Record<string, unknown>,
    created_at: iso(row.created_at),
});

const recordEvent = async (db: Queryable, actor: Actor, brandId: string, action: BrandEvent['action'], details: Record<string, unknown>): Promise<void> => {
    await db.query('INSERT INTO brand_events (id, workspace_id, brand_id, actor_id, action, details) VALUES ($1, $2, $3, $4, $5, $6)', [
        randomUUID(),
        actor.workspaceId,
        brandId,
        actor.userId,
        action,
        details,
    ]);
};

// ---- Brands -----------------------------------------------------------------------------

export type BrandSummary = Brand & { entry_count: number };

export const listBrands = async (pool: Pool, actor: Actor): Promise<BrandSummary[]> => {
    const { rows } = await pool.query(
        `SELECT ${BRAND_COLUMNS.split(', ').map((c) => `b.${c}`).join(', ')},
                (SELECT count(*) FROM brand_entries e
                  WHERE e.workspace_id = b.workspace_id AND e.brand_id = b.id AND e.status = 'active')::int AS entry_count
           FROM brands b
          WHERE b.workspace_id = $1
          ORDER BY b.status, b.created_at`,
        [actor.workspaceId],
    );

    return rows.map((row: Row) => ({ ...toBrand(row), entry_count: row.entry_count as number }));
};

export const findBrand = async (db: Queryable, actor: Actor, brandId: string, lock = false): Promise<Brand> => {
    const { rows } = await db.query(
        `SELECT ${BRAND_COLUMNS} FROM brands WHERE workspace_id = $1 AND id = $2${lock ? ' FOR UPDATE' : ''}`,
        [actor.workspaceId, brandId],
    );
    const row = rows[0] as Row | undefined;

    if (row === undefined) {
        throw notFound('Brand');
    }

    return toBrand(row);
};

export const createBrand = async (pool: Pool, actor: Actor, input: CreateBrandRequest): Promise<Brand> =>
    transaction(pool, async (client) => {
        const id = randomUUID();
        const { rows } = await client.query(
            `INSERT INTO brands (id, workspace_id, name, description, created_by) VALUES ($1, $2, $3, $4, $5) RETURNING ${BRAND_COLUMNS}`,
            [id, actor.workspaceId, input.name, input.description, actor.userId],
        );
        await recordEvent(client, actor, id, 'created', { name: input.name });

        return toBrand(rows[0] as Row);
    });

export const updateBrand = async (pool: Pool, actor: Actor, brandId: string, input: UpdateBrandRequest): Promise<Brand> =>
    transaction(pool, async (client) => {
        const current = await findBrand(client, actor, brandId, true);
        const next = {
            name: input.name ?? current.name,
            description: input.description ?? current.description,
            status: input.status ?? current.status,
        };

        const { rows } = await client.query(
            `UPDATE brands SET name = $3, description = $4, status = $5, updated_at = now()
              WHERE workspace_id = $1 AND id = $2 RETURNING ${BRAND_COLUMNS}`,
            [actor.workspaceId, brandId, next.name, next.description, next.status],
        );

        if (next.status !== current.status) {
            await recordEvent(client, actor, brandId, next.status === 'archived' ? 'archived' : 'restored', {});
        }

        const changed = (['name', 'description'] as const).filter((field) => next[field] !== current[field]);

        if (changed.length > 0) {
            await recordEvent(client, actor, brandId, 'updated', {
                fields: changed,
                previous: Object.fromEntries(changed.map((field) => [field, current[field]])),
            });
        }

        return toBrand(rows[0] as Row);
    });

const assertBrandActive = (brand: Brand): void => {
    if (brand.status === 'archived') {
        throw new ServiceError('brand_archived', 'Restore this brand before changing its entries.');
    }
};

// ---- Entries ----------------------------------------------------------------------------

/** Every entry's current version (active and archived), never superseded history. */
export const listCurrentEntries = async (db: Queryable, actor: Actor, brandId: string): Promise<Entry[]> => {
    await findBrand(db, actor, brandId);

    const { rows } = await db.query(
        `SELECT ${ENTRY_COLUMNS} FROM brand_entries
          WHERE workspace_id = $1 AND brand_id = $2 AND status <> 'superseded'
          ORDER BY kind, created_at`,
        [actor.workspaceId, brandId],
    );

    return rows.map(toEntry);
};

const insertVersion = async (
    client: PoolClient,
    actor: Actor,
    brandId: string,
    values: {
        entryId: string;
        version: number;
        kind: Entry['kind'];
        title: string;
        body: string;
        attributes: Entry['attributes'];
        status: 'active' | 'archived';
        verification: Entry['verification'];
        sensitivity: Entry['sensitivity'];
        sourceType: Entry['source_type'];
        sourceReference: string | null;
        changeReason: string | null;
        supersedesId: string | null;
    },
): Promise<Entry> => {
    // An admin writing confirmed information is its approver. Unverified material carries no
    // approval and is kept out of factual context until someone confirms it.
    const approved = values.verification === 'confirmed';
    const { rows } = await client.query(
        `INSERT INTO brand_entries (id, workspace_id, brand_id, entry_id, version, kind, title, body, attributes, status,
                verification, sensitivity, source_type, source_reference, supplied_by, approved_by, approved_at,
                change_reason, supersedes_id)
         VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11, $12, $13, $14, $15, $16, $17, $18, $19)
         RETURNING ${ENTRY_COLUMNS}`,
        [
            randomUUID(),
            actor.workspaceId,
            brandId,
            values.entryId,
            values.version,
            values.kind,
            values.title,
            values.body,
            values.attributes,
            values.status,
            values.verification,
            values.sensitivity,
            values.sourceType,
            values.sourceReference,
            actor.userId,
            approved ? actor.userId : null,
            approved ? new Date() : null,
            values.changeReason,
            values.supersedesId,
        ],
    );

    return toEntry(rows[0] as Row);
};

export const createEntry = async (pool: Pool, actor: Actor, brandId: string, input: CreateEntryRequest): Promise<Entry> =>
    transaction(pool, async (client) => {
        assertBrandActive(await findBrand(client, actor, brandId, true));

        return insertVersion(client, actor, brandId, {
            entryId: randomUUID(),
            version: 1,
            kind: input.kind,
            title: input.title,
            body: input.body,
            attributes: input.attributes,
            status: 'active',
            verification: input.verification,
            sensitivity: input.sensitivity,
            sourceType: 'user_entered',
            sourceReference: input.source_reference,
            changeReason: null,
            supersedesId: null,
        });
    });

/**
 * Locks the entry's current version and checks the caller edited what is current now, so two
 * admins editing at once cannot silently overwrite each other.
 */
const lockCurrentVersion = async (client: PoolClient, actor: Actor, brandId: string, entryId: string, expectedVersion: number): Promise<Entry> => {
    const { rows } = await client.query(
        `SELECT ${ENTRY_COLUMNS} FROM brand_entries
          WHERE workspace_id = $1 AND brand_id = $2 AND entry_id = $3 AND status <> 'superseded'
          FOR UPDATE`,
        [actor.workspaceId, brandId, entryId],
    );
    const row = rows[0] as Row | undefined;

    if (row === undefined) {
        throw notFound('Entry');
    }

    const current = toEntry(row);

    if (current.version !== expectedVersion) {
        throw new ServiceError('version_conflict', 'This entry changed since you opened it. Reload to see the latest version.', {
            current_version: current.version,
        });
    }

    return current;
};

const supersede = async (client: PoolClient, actor: Actor, versionId: string): Promise<void> => {
    await client.query(`UPDATE brand_entries SET status = 'superseded' WHERE workspace_id = $1 AND id = $2`, [actor.workspaceId, versionId]);
};

export const reviseEntry = async (pool: Pool, actor: Actor, brandId: string, entryId: string, input: ReviseEntryRequest): Promise<Entry> =>
    transaction(pool, async (client) => {
        assertBrandActive(await findBrand(client, actor, brandId, true));

        const current = await lockCurrentVersion(client, actor, brandId, entryId, input.expected_version);

        if (current.kind === 'lexicon_use' || current.kind === 'lexicon_avoid') {
            if ((input.attributes.terms ?? []).length === 0) {
                throw new ServiceError('validation_failed', 'The request is invalid.', {
                    issues: [{ path: 'attributes.terms', message: 'Add at least one word or phrase.' }],
                });
            }
        }

        await supersede(client, actor, current.id);

        return insertVersion(client, actor, brandId, {
            entryId,
            version: current.version + 1,
            kind: current.kind,
            title: input.title,
            body: input.body,
            attributes: input.attributes,
            status: current.status === 'archived' ? 'archived' : 'active',
            verification: input.verification,
            sensitivity: input.sensitivity,
            sourceType: input.is_correction ? 'correction' : 'user_entered',
            sourceReference: input.source_reference,
            changeReason: input.change_reason,
            supersedesId: current.id,
        });
    });

/**
 * A status change keeps the content's origin. A correction must state its reason, so a
 * status change without one records the new version as the admin's own entry; the earlier
 * correction stays visible in the history through supersedes_id.
 */
const statusChangeSourceType = (current: Entry, changeReason: string | null): Entry['source_type'] => {
    if (current.source_type !== 'correction') {
        return current.source_type;
    }

    if (changeReason === null) {
        return 'user_entered';
    }

    return 'correction';
};

/** Archiving or restoring is a new version too, so the history shows who did it and why. */
export const changeEntryStatus = async (pool: Pool, actor: Actor, brandId: string, entryId: string, input: ChangeEntryStatusRequest): Promise<Entry> =>
    transaction(pool, async (client) => {
        assertBrandActive(await findBrand(client, actor, brandId, true));

        const current = await lockCurrentVersion(client, actor, brandId, entryId, input.expected_version);

        if (current.status === input.status) {
            return current;
        }

        await supersede(client, actor, current.id);

        return insertVersion(client, actor, brandId, {
            entryId,
            version: current.version + 1,
            kind: current.kind,
            title: current.title,
            body: current.body,
            attributes: current.attributes,
            status: input.status,
            verification: current.verification,
            sensitivity: current.sensitivity,
            sourceType: statusChangeSourceType(current, input.change_reason),
            sourceReference: current.source_reference,
            changeReason: input.change_reason,
            supersedesId: current.id,
        });
    });

export const entryHistory = async (pool: Pool, actor: Actor, brandId: string, entryId: string): Promise<Entry[]> => {
    await findBrand(pool, actor, brandId);

    const { rows } = await pool.query(
        `SELECT ${ENTRY_COLUMNS} FROM brand_entries
          WHERE workspace_id = $1 AND brand_id = $2 AND entry_id = $3
          ORDER BY version DESC`,
        [actor.workspaceId, brandId, entryId],
    );

    if (rows.length === 0) {
        throw notFound('Entry');
    }

    return rows.map(toEntry);
};

/** The latest changes to a brand: entry versions written and brand-level events. */
export const brandChanges = async (pool: Pool, actor: Actor, brandId: string, limit = 100): Promise<{ versions: Entry[]; events: BrandEvent[] }> => {
    await findBrand(pool, actor, brandId);

    const [versions, events] = await Promise.all([
        pool.query(
            `SELECT ${ENTRY_COLUMNS} FROM brand_entries WHERE workspace_id = $1 AND brand_id = $2 ORDER BY created_at DESC, version DESC LIMIT $3`,
            [actor.workspaceId, brandId, limit],
        ),
        pool.query(
            `SELECT id, actor_id, action, details, created_at FROM brand_events WHERE workspace_id = $1 AND brand_id = $2 ORDER BY created_at DESC LIMIT $3`,
            [actor.workspaceId, brandId, limit],
        ),
    ]);

    return { versions: versions.rows.map(toEntry), events: events.rows.map(toEvent) };
};
