import { randomUUID } from 'node:crypto';

import { describe, expect, it } from 'vitest';

import { admin, call, makeBrand, makeEntry, useHarness, type Identity } from './helpers.ts';

const h = useHarness();

const exporter = (workspaceId: string): Identity => ({ userId: randomUUID(), workspaceId, abilities: ['context.export'] });

type Exported = {
    data: {
        brand: { id: string; name: string };
        identity: Array<{ ref: string; title: string; body: string }>;
        use_terms: string[];
        avoid_terms: string[];
        exclusions: Array<{ ref: string; body: string }>;
        pillars: Array<{ entry_id: string; title: string }>;
        knowledge: Array<{ ref: string }>;
        samples: Array<{ ref: string }>;
        references: Array<{ entry_version_id: string }>;
        warnings: string[];
    };
};

const exportFor = async (identity: Identity, brandId: string, body: Record<string, unknown> = {}) =>
    call(h, identity, 'POST', `/v1/brands/${brandId}/context`, body);

describe('brand context export', () => {
    it('returns the brand context with exact versions and the pillars to pick from', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);
        const identity = await makeEntry(h, owner, brandId, { kind: 'identity', title: 'Who I am', body: 'Founder of an AI agency.' });
        const story = await makeEntry(h, owner, brandId, { kind: 'story', title: 'First hire', body: 'Hiring our first engineer took 40 interviews.' });
        const pillar = await makeEntry(h, owner, brandId, { kind: 'pillar', title: 'Building in public', body: '' });
        await makeEntry(h, owner, brandId, { kind: 'lexicon_use', title: 'Words', attributes: { terms: ['ship it'] } });

        const response = await exportFor(exporter(owner.workspaceId), brandId, { topic: 'hiring engineer', platform: 'linkedin' });
        const { data } = response.json() as Exported;

        expect(response.statusCode).toBe(200);
        expect(data.brand.id).toBe(brandId);
        expect(data.identity.map((item) => item.ref)).toContain(identity.id);
        expect(data.knowledge.map((item) => item.ref)).toContain(story.id);
        expect(data.pillars).toEqual([{ entry_id: pillar.entry_id, title: 'Building in public' }]);
        expect(data.use_terms).toEqual(['ship it']);
        expect(data.references.map((reference) => reference.entry_version_id)).toContain(story.id);
    });

    it('never exports private entries, private terms or unconfirmed facts', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);
        await makeEntry(h, owner, brandId, { kind: 'story', title: 'Divorce', body: 'A private hiring story.', sensitivity: 'private' });
        await makeEntry(h, owner, brandId, { kind: 'fact', title: 'Revenue', body: 'Hiring budget of 2M.', verification: 'unverified' });
        await makeEntry(h, owner, brandId, { kind: 'exclusion', title: 'Health', body: 'Never mention my surgery.', attributes: { terms: ['surgery'] }, sensitivity: 'private' });
        await makeEntry(h, owner, brandId, { kind: 'lexicon_use', title: 'Secret words', attributes: { terms: ['codename falcon'] }, sensitivity: 'private' });
        await makeEntry(h, owner, brandId, { kind: 'pillar', title: 'Private pillar', sensitivity: 'private' });

        const response = await exportFor(exporter(owner.workspaceId), brandId, { topic: 'hiring' });
        const body = response.body;

        expect(response.statusCode).toBe(200);
        expect(body).not.toContain('private hiring story');
        expect(body).not.toContain('2M');
        expect(body).not.toContain('surgery');
        expect(body).not.toContain('codename falcon');
        expect(body).not.toContain('Private pillar');
        expect((response.json() as Exported).data.warnings.length).toBeGreaterThan(0);
    });

    it('does not warn about an unmatched topic when no topic is given', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);
        await makeEntry(h, owner, brandId, { kind: 'identity', title: 'Who I am', body: 'Founder.' });

        const { data } = (await exportFor(exporter(owner.workspaceId), brandId)).json() as Exported;

        expect(data.warnings.some((warning) => warning.includes('matched this topic'))).toBe(false);
    });

    it('requires the context.export ability', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);
        const reader: Identity = { userId: randomUUID(), workspaceId: owner.workspaceId, abilities: ['brand.read', 'draft.generate'] };

        expect((await exportFor(reader, brandId)).statusCode).toBe(403);
    });

    it("hides another workspace's brand", async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);

        expect((await exportFor(exporter(randomUUID()), brandId)).statusCode).toBe(404);
    });

    it('refuses an archived brand and an unknown field', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);

        expect((await exportFor(exporter(owner.workspaceId), brandId, { secret: 'x' })).statusCode).toBe(422);

        await call(h, owner, 'PATCH', `/v1/brands/${brandId}`, { status: 'archived' });

        expect((await exportFor(exporter(owner.workspaceId), brandId)).statusCode).toBe(409);
    });
});
