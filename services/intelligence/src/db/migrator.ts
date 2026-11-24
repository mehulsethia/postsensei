import { createHash } from 'node:crypto';
import { readdir, readFile } from 'node:fs/promises';
import { join } from 'node:path';

import { transaction, type Pool } from './pool.ts';

const MIGRATIONS_DIR = new URL('../../migrations/', import.meta.url).pathname;
const LOCK_KEY = 'personal-brand-os-intelligence-migrations';

export type MigrationResult = { applied: string[]; skipped: string[] };

/**
 * Applies every migrations/*.sql not yet recorded, in filename order, each in its own
 * transaction, under an advisory lock so two instances never migrate at once. A file that
 * changed after it was applied stops the run instead of drifting silently.
 */
export const migrate = async (pool: Pool): Promise<MigrationResult> => {
    const files = (await readdir(MIGRATIONS_DIR)).filter((file) => /^\d{4}_[a-z0-9_]+\.sql$/.test(file)).sort();
    const result: MigrationResult = { applied: [], skipped: [] };

    await transaction(pool, async (client) => {
        await client.query('SELECT pg_advisory_xact_lock(hashtext($1))', [LOCK_KEY]);
        await client.query(`CREATE TABLE IF NOT EXISTS schema_migrations (
            version    text        PRIMARY KEY,
            checksum   text        NOT NULL,
            applied_at timestamptz NOT NULL DEFAULT now()
        )`);

        const { rows } = await client.query<{ version: string; checksum: string }>('SELECT version, checksum FROM schema_migrations');
        const applied = new Map(rows.map((row) => [row.version, row.checksum]));

        for (const file of files) {
            const sql = await readFile(join(MIGRATIONS_DIR, file), 'utf8');
            const checksum = createHash('sha256').update(sql).digest('hex');
            const recorded = applied.get(file);

            if (recorded !== undefined) {
                if (recorded !== checksum) {
                    throw new Error(`Migration ${file} changed after it was applied. Add a new migration instead.`);
                }

                result.skipped.push(file);
                continue;
            }

            await client.query('SAVEPOINT migration');
            await client.query(sql);
            await client.query('INSERT INTO schema_migrations (version, checksum) VALUES ($1, $2)', [file, checksum]);
            await client.query('RELEASE SAVEPOINT migration');
            result.applied.push(file);
        }
    });

    return result;
};
