import pg from 'pg';

import type { Config } from '../config.ts';

export type Pool = pg.Pool;
export type PoolClient = pg.PoolClient;
export type Queryable = Pick<pg.Pool, 'query'> | Pick<pg.PoolClient, 'query'>;

// bigint columns (micro-USD) come back as strings by default; they stay well inside
// Number.MAX_SAFE_INTEGER for any realistic budget.
pg.types.setTypeParser(pg.types.builtins.INT8, (value: string): number => Number(value));

export const createPool = (database: Config['database']): Pool =>
    new pg.Pool({
        host: database.host,
        port: database.port,
        database: database.database,
        user: database.user,
        password: database.password,
        max: database.max,
        ssl: database.ssl ? { rejectUnauthorized: true } : false,
        application_name: 'personal-brand-os-intelligence',
        options: '-c search_path=intelligence',
        statement_timeout: 10_000,
        idleTimeoutMillis: 30_000,
        connectionTimeoutMillis: 3_000,
    });

/** Runs the callback in one transaction, rolling back on any error. */
export const transaction = async <T>(pool: Pool, callback: (client: PoolClient) => Promise<T>): Promise<T> => {
    const client = await pool.connect();

    try {
        await client.query('BEGIN');
        const result = await callback(client);
        await client.query('COMMIT');

        return result;
    } catch (error) {
        await client.query('ROLLBACK');

        throw error;
    } finally {
        client.release();
    }
};
