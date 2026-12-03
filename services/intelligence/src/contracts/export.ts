import { writeFileSync } from 'node:fs';

import { z } from 'zod';

import * as v1 from './v1.ts';

/**
 * Writes contracts/v1.json: the enums and JSON Schemas of contract v1. Laravel's test suite
 * reads it to keep its enums and request builders in step with this service. Run after any
 * change to src/contracts/v1.ts; tests/contract.test.ts fails while the file is stale.
 */
export const buildContractDocument = (): Record<string, unknown> => ({
    contract_version: v1.CONTRACT_VERSION,
    abilities: v1.ABILITIES,
    entry_kinds: v1.ENTRY_KINDS,
    term_list_kinds: v1.TERM_LIST_KINDS,
    entry_statuses: v1.ENTRY_STATUSES,
    verifications: v1.VERIFICATIONS,
    sensitivities: v1.SENSITIVITIES,
    source_types: v1.SOURCE_TYPES,
    brand_statuses: v1.BRAND_STATUSES,
    objectives: v1.OBJECTIVES,
    target_platforms: v1.TARGET_PLATFORMS,
    lengths: v1.LENGTHS,
    frameworks: v1.FRAMEWORK_DEFINITIONS,
    source_networks: v1.SOURCE_NETWORKS,
    remix_modes: v1.REMIX_MODES,
    error_codes: v1.ERROR_CODES,
    requests: {
        create_brand: z.toJSONSchema(v1.createBrandRequest, { io: 'input' }),
        update_brand: z.toJSONSchema(v1.updateBrandRequest, { io: 'input' }),
        create_entry: z.toJSONSchema(v1.createEntryRequest, { io: 'input' }),
        revise_entry: z.toJSONSchema(v1.reviseEntryRequest, { io: 'input' }),
        change_entry_status: z.toJSONSchema(v1.changeEntryStatusRequest, { io: 'input' }),
        generate_draft: z.toJSONSchema(v1.generateDraftRequest, { io: 'input' }),
        suggest_angles: z.toJSONSchema(v1.suggestAnglesRequest, { io: 'input' }),
        update_budget: z.toJSONSchema(v1.updateBudgetRequest, { io: 'input' }),
        brand_context: z.toJSONSchema(v1.brandContextRequest, { io: 'input' }),
    },
    responses: {
        brand: z.toJSONSchema(v1.brandSchema),
        entry: z.toJSONSchema(v1.entrySchema),
        generation: z.toJSONSchema(v1.generationSchema),
        angle_suggestion: z.toJSONSchema(v1.angleSuggestionSchema),
        usage_summary: z.toJSONSchema(v1.usageSummarySchema),
        error: z.toJSONSchema(v1.errorSchema),
    },
});

export const CONTRACT_PATH = new URL('../../contracts/v1.json', import.meta.url);

if (import.meta.main) {
    writeFileSync(CONTRACT_PATH, `${JSON.stringify(buildContractDocument(), null, 4)}\n`);
    console.log(`Wrote ${CONTRACT_PATH.pathname}`);
}
