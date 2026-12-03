import { readdirSync, readFileSync } from 'node:fs';

import { describe, expect, it } from 'vitest';

import { buildContractDocument, CONTRACT_PATH } from '../src/contracts/export.ts';
import * as v1 from '../src/contracts/v1.ts';

const FIXTURES = new URL('../contracts/fixtures/', import.meta.url);

const SCHEMAS: Record<string, { safeParse: (value: unknown) => { success: boolean } }> = {
    create_brand: v1.createBrandRequest,
    update_brand: v1.updateBrandRequest,
    create_entry: v1.createEntryRequest,
    revise_entry: v1.reviseEntryRequest,
    change_entry_status: v1.changeEntryStatusRequest,
    generate_draft: v1.generateDraftRequest,
    suggest_angles: v1.suggestAnglesRequest,
    update_budget: v1.updateBudgetRequest,
    brand_context: v1.brandContextRequest,
};

describe('contract v1', () => {
    it('matches the exported contracts/v1.json (run npm run contract:export)', () => {
        const committed = JSON.parse(readFileSync(CONTRACT_PATH, 'utf8')) as unknown;

        expect(committed).toEqual(JSON.parse(JSON.stringify(buildContractDocument())));
    });

    const fixtures = readdirSync(FIXTURES).filter((file) => file.endsWith('.json'));

    it('has a golden request fixture for every request schema', () => {
        const covered = new Set(fixtures.map((file) => file.replace(/\.[a-z0-9_-]+\.json$/, '').replace(/\.json$/, '')));

        expect([...covered].sort()).toEqual(Object.keys(SCHEMAS).sort());
    });

    it.each(fixtures)('accepts the golden request %s that Laravel sends', (file) => {
        const schema = SCHEMAS[file.split('.')[0] ?? ''];
        const body = JSON.parse(readFileSync(new URL(file, FIXTURES), 'utf8')) as unknown;

        expect(schema?.safeParse(body).success).toBe(true);
    });
});
