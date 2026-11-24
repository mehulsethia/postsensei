import { randomUUID } from 'node:crypto';

import { describe, expect, it } from 'vitest';

import type { Actor } from '../src/auth/assertion.ts';
import { findBrand } from '../src/brand/service.ts';
import { assembleContext } from '../src/context/assemble.ts';
import { admin, call, makeBrand, makeEntry, useHarness, type Identity } from './helpers.ts';

const h = useHarness();

const actorOf = (identity: Identity): Actor => ({
    userId: identity.userId,
    workspaceId: identity.workspaceId,
    abilities: new Set(identity.abilities),
    assertionId: randomUUID(),
    expiresAt: new Date(Date.now() + 60_000),
});

const assemble = async (identity: Identity, brandId: string, overrides: Record<string, unknown> = {}) => {
    const actor = actorOf(identity);
    const brand = await findBrand(h.pool, actor, brandId);

    return assembleContext(h.pool, actor, brand, {
        topic: 'Hiring the first engineer',
        instructions: '',
        objective: 'educate',
        pillar_entry_id: null,
        platform: 'linkedin',
        ...overrides,
    });
};

const refs = (items: Array<{ ref: string }>): string[] => items.map((item) => item.ref);

describe('context assembly', () => {
    it('ranks entries matching the topic into knowledge and records exact versions', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);
        const hiring = await makeEntry(h, owner, brandId, { kind: 'story', title: 'Hiring our first engineer', body: 'We hired our first engineer after 40 interviews.' });
        const unrelated = await makeEntry(h, owner, brandId, { kind: 'fact', title: 'Marathon', body: 'I ran a marathon in Berlin.' });

        const context = await assemble(owner, brandId);

        expect(refs(context.knowledge)).toContain(hiring.id);
        expect(refs(context.knowledge)).not.toContain(unrelated.id);
        expect(context.references).toContainEqual(expect.objectContaining({ entry_version_id: hiring.id, entry_id: hiring.entry_id, version: 1, kind: 'story' }));
    });

    it('uses the current version only, never superseded or archived ones', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);
        const first = await makeEntry(h, owner, brandId, { kind: 'fact', title: 'Team size', body: 'We are 5 engineers hiring.' });
        const revised = await call(h, owner, 'POST', `/v1/brands/${brandId}/entries/${first.entry_id}/versions`, {
            title: 'Team size',
            body: 'We are 12 engineers hiring.',
            expected_version: 1,
            change_reason: 'Grew',
            is_correction: true,
        });
        const second = (revised.json() as { data: { id: string } }).data;
        const archived = await makeEntry(h, owner, brandId, { kind: 'fact', title: 'Old office hiring', body: 'Hiring in our old office.' });
        await call(h, owner, 'POST', `/v1/brands/${brandId}/entries/${archived.entry_id}/status`, { status: 'archived', expected_version: 1 });

        const context = await assemble(owner, brandId);
        const used = context.references.map((reference) => reference.entry_version_id);

        expect(used).toContain(second.id);
        expect(used).not.toContain(first.id);
        expect(context.references.some((reference) => reference.entry_id === archived.entry_id)).toBe(false);
    });

    it('puts corrections and exclusions in the rules', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);
        const correction = await makeEntry(h, owner, brandId, { kind: 'correction', title: 'Not a CTO', body: 'I am no longer CTO at Acme.' });
        const exclusion = await makeEntry(h, owner, brandId, { kind: 'exclusion', title: 'Family', body: 'Never mention my children.', attributes: { terms: ['my kids'] } });

        const context = await assemble(owner, brandId);

        expect(refs(context.corrections)).toEqual([correction.id]);
        expect(refs(context.exclusions)).toEqual([exclusion.id]);
        expect(context.forbiddenTerms).toContain('my kids');
    });

    it('keeps private entries out of the prompt but still enforces their terms', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);
        const secretStory = await makeEntry(h, owner, brandId, { kind: 'story', title: 'Hiring during my divorce', body: 'Private hiring story.', sensitivity: 'private' });
        await makeEntry(h, owner, brandId, { kind: 'exclusion', title: 'Health', body: 'My diagnosis.', sensitivity: 'private', attributes: { terms: ['diagnosis'] } });

        const context = await assemble(owner, brandId);
        const prompt = JSON.stringify(context);

        expect(context.references.some((reference) => reference.entry_version_id === secretStory.id)).toBe(false);
        expect(prompt).not.toContain('Private hiring story');
        expect(prompt).not.toContain('My diagnosis');
        expect(context.forbiddenTerms).toContain('diagnosis');
        expect(context.warnings.join(' ')).toContain('2 private entries were kept out');
    });

    it('leaves unverified facts and stories out until confirmed', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);
        const rumour = await makeEntry(h, owner, brandId, { kind: 'fact', title: 'Hiring award', body: 'We won an award for hiring.', verification: 'unverified' });
        const opinion = await makeEntry(h, owner, brandId, { kind: 'opinion', title: 'Hiring take', body: 'Hiring slowly beats hiring fast.', verification: 'unverified' });

        const context = await assemble(owner, brandId);

        expect(refs(context.knowledge)).not.toContain(rumour.id);
        expect(refs(context.knowledge)).toContain(opinion.id);
        expect(context.warnings.join(' ')).toContain('unverified');
    });

    it('never draws on another workspace, even with matching words', async () => {
        const owner = admin();
        const other = admin();
        const brandId = await makeBrand(h, owner);
        const otherBrand = await makeBrand(h, other);
        await makeEntry(h, other, otherBrand, { kind: 'story', title: 'Hiring the first engineer', body: 'Their hiring story.' });

        const context = await assemble(owner, brandId);

        expect(context.references).toEqual([]);
        expect(JSON.stringify(context)).not.toContain('Their hiring story');
    });

    it('refuses a pillar from another brand', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);
        const otherBrand = await makeBrand(h, owner, 'Second');
        const pillar = await makeEntry(h, owner, otherBrand, { kind: 'pillar', title: 'Leadership' });

        await expect(assemble(owner, brandId, { pillar_entry_id: pillar.entry_id })).rejects.toMatchObject({ code: 'validation_failed' });
    });

    it('redacts secrets pasted into brand entries', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);
        await makeEntry(h, owner, brandId, { kind: 'expertise', title: 'Hiring engineers', body: 'Our key is sk-proj-abcdefghijklmnopqrstuvwx for hiring tools.' });

        const context = await assemble(owner, brandId);

        expect(JSON.stringify(context)).not.toContain('sk-proj-abcdefghijklmnopqrstuvwx');
        expect(JSON.stringify(context)).toContain('[REDACTED:api_key]');
        expect(context.secretsRedacted).toBe(1);
    });

    it('asks for more context when nothing matches a story request', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);

        const context = await assemble(owner, brandId, { objective: 'share_story' });

        expect(context.warnings.some((warning) => warning.startsWith('No saved story'))).toBe(true);
        expect(context.warnings.some((warning) => warning.includes('no identity or voice'))).toBe(true);
    });
});
