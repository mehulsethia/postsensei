import { randomUUID } from 'node:crypto';

import { describe, expect, it } from 'vitest';

import { admin, call, draftRequest, json, makeBrand, makeEntry, member, useHarness } from './helpers.ts';

const h = useHarness();

type Entry = { id: string; entry_id: string; version: number; status: string; title: string; source_type: string; supersedes_id: string | null; approved_by: string | null; supplied_by: string; change_reason: string | null };

const fact = { kind: 'fact', title: 'Founded Kaizen Ventures', body: 'I founded Kaizen Ventures in 2021.' };
/** A revision body: the same fields without `kind`, which never changes across versions. */
const { kind: _kind, ...factFields } = fact;

describe('brands', () => {
    it('creates and lists brands in the caller workspace only', async () => {
        const owner = admin();
        const other = admin();
        await makeBrand(h, owner, 'Mine');
        await makeBrand(h, other, 'Theirs');

        const listed = json<{ data: Array<{ name: string; entry_count: number }> }>(await call(h, owner, 'GET', '/v1/brands')).data;

        expect(listed.map((brand) => brand.name)).toEqual(['Mine']);
    });

    it('supports several brands per workspace', async () => {
        const owner = admin();
        await makeBrand(h, owner, 'Founder');
        await makeBrand(h, owner, 'Company');

        expect(json<{ data: unknown[] }>(await call(h, owner, 'GET', '/v1/brands')).data).toHaveLength(2);
    });

    it('records brand events for rename and archive', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);

        await call(h, owner, 'PATCH', `/v1/brands/${brandId}`, { name: 'Renamed' });
        await call(h, owner, 'PATCH', `/v1/brands/${brandId}`, { status: 'archived' });

        const changes = json<{ data: { events: Array<{ action: string; details: Record<string, unknown> }> } }>(
            await call(h, owner, 'GET', `/v1/brands/${brandId}/changes`),
        ).data;

        expect(changes.events.map((event) => event.action)).toEqual(['archived', 'updated', 'created']);
        expect(changes.events[1]?.details).toMatchObject({ fields: ['name'], previous: { name: 'Personal brand' } });
    });

    it('rejects invalid brand input', async () => {
        const response = await call(h, admin(), 'POST', '/v1/brands', { name: '', workspace_id: randomUUID() });

        expect(response.statusCode).toBe(422);
        expect(json<{ error: { code: string } }>(response).error.code).toBe('validation_failed');
    });
});

describe('workspace isolation', () => {
    it('never shows or changes another workspace brand, entry, history or generation', async () => {
        const owner = admin();
        const intruder = admin();
        const brandId = await makeBrand(h, owner);
        const entry = await makeEntry(h, owner, brandId, fact);
        const generated = await call(h, owner, 'POST', '/v1/generations', draftRequest(brandId));
        const generationId = json<{ data: { id: string } }>(generated).data.id;

        const attempts = await Promise.all([
            call(h, intruder, 'GET', `/v1/brands/${brandId}`),
            call(h, intruder, 'PATCH', `/v1/brands/${brandId}`, { name: 'Taken' }),
            call(h, intruder, 'GET', `/v1/brands/${brandId}/changes`),
            call(h, intruder, 'GET', `/v1/brands/${brandId}/generations`),
            call(h, intruder, 'POST', `/v1/brands/${brandId}/entries`, fact),
            call(h, intruder, 'POST', `/v1/brands/${brandId}/entries/${entry.entry_id}/versions`, { ...factFields, expected_version: 1 }),
            call(h, intruder, 'POST', `/v1/brands/${brandId}/entries/${entry.entry_id}/status`, { status: 'archived', expected_version: 1 }),
            call(h, intruder, 'GET', `/v1/brands/${brandId}/entries/${entry.entry_id}/history`),
            call(h, intruder, 'GET', `/v1/generations/${generationId}`),
            call(h, intruder, 'POST', '/v1/generations', draftRequest(brandId)),
        ]);

        expect(attempts.map((response) => response.statusCode)).toEqual(Array(attempts.length).fill(404));

        const untouched = json<{ data: { name: string; entries: Entry[] } }>(await call(h, owner, 'GET', `/v1/brands/${brandId}`)).data;

        expect(untouched.name).toBe('Personal brand');
        expect(untouched.entries).toHaveLength(1);
        expect(untouched.entries[0]?.version).toBe(1);
    });

    it('ignores a workspace id smuggled into the body', async () => {
        const owner = admin();
        const victim = admin();
        const response = await call(h, owner, 'POST', '/v1/brands', { name: 'x', workspace_id: victim.workspaceId });

        expect(response.statusCode).toBe(422);
        expect(json<{ data: unknown[] }>(await call(h, victim, 'GET', '/v1/brands')).data).toHaveLength(0);
    });

    it('treats a malformed id as missing', async () => {
        expect((await call(h, admin(), 'GET', '/v1/brands/not-a-uuid')).statusCode).toBe(404);
    });
});

describe('entries and versions', () => {
    it('records who supplied and approved an entry', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);
        const confirmed = (await makeEntry(h, owner, brandId, fact)) as unknown as Entry;
        const unverified = (await makeEntry(h, owner, brandId, { ...fact, verification: 'unverified' })) as unknown as Entry;

        expect(confirmed.supplied_by).toBe(owner.userId);
        expect(confirmed.approved_by).toBe(owner.userId);
        expect(unverified.approved_by).toBeNull();
    });

    it('requires words for a words-to-use or words-to-avoid entry', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);
        const response = await call(h, owner, 'POST', `/v1/brands/${brandId}/entries`, { kind: 'lexicon_avoid', title: 'Avoid' });

        expect(response.statusCode).toBe(422);
    });

    it('rejects unknown attributes and non-http source links', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);

        expect((await call(h, owner, 'POST', `/v1/brands/${brandId}/entries`, { ...fact, attributes: { prompt: 'x' } })).statusCode).toBe(422);
        expect((await call(h, owner, 'POST', `/v1/brands/${brandId}/entries`, { ...fact, attributes: { source_url: 'javascript:alert(1)' } })).statusCode).toBe(422);
    });

    it('revises an entry into a new version and keeps the old one as history', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);
        const first = await makeEntry(h, owner, brandId, fact);

        const revised = await call(h, owner, 'POST', `/v1/brands/${brandId}/entries/${first.entry_id}/versions`, {
            ...factFields,
            body: 'I founded Kaizen Ventures in 2020.',
            expected_version: 1,
            change_reason: 'Wrong year',
            is_correction: true,
        });

        expect(revised.statusCode).toBe(201);

        const second = json<{ data: Entry }>(revised).data;

        expect(second).toMatchObject({ entry_id: first.entry_id, version: 2, status: 'active', source_type: 'correction', supersedes_id: first.id });

        const history = json<{ data: Entry[] }>(await call(h, owner, 'GET', `/v1/brands/${brandId}/entries/${first.entry_id}/history`)).data;

        expect(history.map((entry) => [entry.version, entry.status])).toEqual([
            [2, 'active'],
            [1, 'superseded'],
        ]);

        const current = json<{ data: { entries: Entry[] } }>(await call(h, owner, 'GET', `/v1/brands/${brandId}`)).data.entries;

        expect(current.map((entry) => entry.id)).toEqual([second.id]);
    });

    it('requires a reason for a correction', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);
        const first = await makeEntry(h, owner, brandId, fact);
        const response = await call(h, owner, 'POST', `/v1/brands/${brandId}/entries/${first.entry_id}/versions`, {
            ...factFields,
            expected_version: 1,
            change_reason: '   ',
            is_correction: true,
        });

        expect(response.statusCode).toBe(422);
    });

    it('refuses an edit based on a stale version', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);
        const first = await makeEntry(h, owner, brandId, fact);
        const url = `/v1/brands/${brandId}/entries/${first.entry_id}/versions`;

        expect((await call(h, owner, 'POST', url, { ...factFields, title: 'One', expected_version: 1 })).statusCode).toBe(201);

        const stale = await call(h, owner, 'POST', url, { ...factFields, title: 'Two', expected_version: 1 });

        expect(stale.statusCode).toBe(409);
        expect(json<{ error: { code: string; details: { current_version: number } } }>(stale).error).toMatchObject({
            code: 'version_conflict',
            details: { current_version: 2 },
        });
    });

    it('serialises concurrent edits so only one wins', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);
        const first = await makeEntry(h, owner, brandId, fact);
        const url = `/v1/brands/${brandId}/entries/${first.entry_id}/versions`;

        const results = await Promise.all(
            ['A', 'B', 'C'].map((title) => call(h, owner, 'POST', url, { ...factFields, title, expected_version: 1 })),
        );

        expect(results.map((r) => r.statusCode).sort()).toEqual([201, 409, 409]);
    });

    it('archives and restores through new versions', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);
        const first = await makeEntry(h, owner, brandId, fact);
        const url = `/v1/brands/${brandId}/entries/${first.entry_id}/status`;

        const archived = json<{ data: Entry }>(await call(h, owner, 'POST', url, { status: 'archived', expected_version: 1, change_reason: 'Outdated' })).data;
        const restored = json<{ data: Entry }>(await call(h, owner, 'POST', url, { status: 'active', expected_version: 2 })).data;

        expect([archived.version, archived.status, archived.change_reason]).toEqual([2, 'archived', 'Outdated']);
        expect([restored.version, restored.status]).toEqual([3, 'active']);
    });

    it('treats archiving an archived entry as a no-op', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);
        const first = await makeEntry(h, owner, brandId, fact);
        const url = `/v1/brands/${brandId}/entries/${first.entry_id}/status`;

        await call(h, owner, 'POST', url, { status: 'archived', expected_version: 1 });
        const again = json<{ data: Entry }>(await call(h, owner, 'POST', url, { status: 'archived', expected_version: 2 })).data;

        expect(again.version).toBe(2);
    });

    it('freezes entries of an archived brand', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);
        await call(h, owner, 'PATCH', `/v1/brands/${brandId}`, { status: 'archived' });

        const response = await call(h, owner, 'POST', `/v1/brands/${brandId}/entries`, fact);

        expect(response.statusCode).toBe(409);
        expect(json<{ error: { code: string } }>(response).error.code).toBe('brand_archived');
    });

    it('lets a member read entries but not change them', async () => {
        const owner = admin();
        const reader = member(owner.workspaceId);
        const brandId = await makeBrand(h, owner);
        const first = await makeEntry(h, owner, brandId, fact);

        expect((await call(h, reader, 'GET', `/v1/brands/${brandId}`)).statusCode).toBe(200);
        expect((await call(h, reader, 'POST', `/v1/brands/${brandId}/entries/${first.entry_id}/versions`, { ...factFields, expected_version: 1 })).statusCode).toBe(403);
    });
});

describe('append-only history in the database', () => {
    it('refuses to rewrite or delete a version, even with direct SQL', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);
        const first = await makeEntry(h, owner, brandId, fact);

        await expect(h.pool.query("UPDATE brand_entries SET body = 'rewritten' WHERE id = $1", [first.id])).rejects.toThrow(/immutable/);
        await expect(h.pool.query('DELETE FROM brand_entries WHERE id = $1', [first.id])).rejects.toThrow(/append-only/);
        await expect(h.pool.query("UPDATE brand_entries SET status = 'archived' WHERE id = $1", [first.id])).rejects.toThrow(/immutable/);
    });

    it('allows at most one current version per entry', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);
        const first = await makeEntry(h, owner, brandId, fact);

        await expect(
            h.pool.query(
                `INSERT INTO brand_entries (id, workspace_id, brand_id, entry_id, version, kind, title, body, status, source_type, supplied_by, supersedes_id)
                 VALUES ($1, $2, $3, $4, 2, 'fact', 't', 'b', 'active', 'user_entered', $5, $6)`,
                [randomUUID(), owner.workspaceId, brandId, first.entry_id, owner.userId, first.id],
            ),
        ).rejects.toThrow(/brand_entries_one_current_idx/);
    });

    it('refuses an entry pointing at another workspace brand', async () => {
        const owner = admin();
        const brandId = await makeBrand(h, owner);

        await expect(
            h.pool.query(
                `INSERT INTO brand_entries (id, workspace_id, brand_id, entry_id, version, kind, title, body, status, source_type, supplied_by)
                 VALUES ($1, $2, $3, $4, 1, 'fact', 't', 'b', 'active', 'user_entered', $5)`,
                [randomUUID(), randomUUID(), brandId, randomUUID(), owner.userId],
            ),
        ).rejects.toThrow(/foreign key/);
    });
});
