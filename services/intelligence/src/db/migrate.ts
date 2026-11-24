import { loadConfig } from '../config.ts';
import { migrate } from './migrator.ts';
import { createPool } from './pool.ts';

const pool = createPool(loadConfig().database);

try {
    const { applied, skipped } = await migrate(pool);

    console.log(`Applied ${applied.length} migration(s)${applied.length > 0 ? `: ${applied.join(', ')}` : ''}. ${skipped.length} already applied.`);
} finally {
    await pool.end();
}
