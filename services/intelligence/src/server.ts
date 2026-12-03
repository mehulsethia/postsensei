import { loadConfig } from './config.ts';
import { createPool } from './db/pool.ts';
import { providersFrom } from './gateway/providers/index.ts';
import { buildApp } from './http/app.ts';

const config = loadConfig();
const pool = createPool(config.database);
const app = buildApp({ config, pool, providers: providersFrom(config.gateway) });

const shutdown = async (signal: string): Promise<void> => {
    app.log.info({ signal }, 'shutting down');
    await app.close();
    await pool.end();
    process.exit(0);
};

process.once('SIGINT', () => void shutdown('SIGINT'));
process.once('SIGTERM', () => void shutdown('SIGTERM'));

await app.listen({ host: config.server.host, port: config.server.port });
