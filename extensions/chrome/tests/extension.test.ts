import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { mkdtempSync, readFileSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { after, before, beforeEach, test } from 'node:test';
import { fileURLToPath } from 'node:url';

import { type BrowserContext, chromium, type Worker } from 'playwright';

/**
 * Loads the built extension in Chromium and drives it like a user: the Save button on a post
 * and the popup's import send the posts to PostSensei with the API key. The app is faked at
 * https://postsensei.example; the network page is a fixture served at its real address.
 */
const root = fileURLToPath(new URL('..', import.meta.url));
const dist = `${root}/dist`;
const APP = 'https://postsensei.example';
let context: BrowserContext;
let worker: Worker;
let profile: string;
const requests: {
    headers: Record<string, string>;
    body: { items: { url: string }[] };
}[] = [];

before(async () => {
    execFileSync(process.execPath, [`${root}/build.ts`], { stdio: 'ignore' });
    profile = mkdtempSync(`${tmpdir()}/postsensei-extension-`);
    context = await chromium.launchPersistentContext(profile, {
        channel: 'chromium',
        args: [
            `--disable-extensions-except=${dist}`,
            `--load-extension=${dist}`,
        ],
    });

    await context.route(`${APP}/api/saved-items`, async (route) => {
        const body = route.request().postDataJSON() as {
            items: { url: string }[];
        };

        requests.push({ headers: route.request().headers(), body });
        await route.fulfill({
            status: 201,
            contentType: 'application/json',
            body: JSON.stringify({
                created: body.items.length,
                duplicates: 0,
                data: [],
            }),
        });
    });
    await context.route('https://x.com/home', (route) =>
        route.fulfill({
            contentType: 'text/html',
            body: readFileSync(
                `${root}/tests/fixtures/x-timeline.html`,
                'utf8',
            ),
        }),
    );

    await context.route('https://x.com/i/bookmarks', (route) =>
        route.fulfill({
            contentType: 'text/html; charset=utf-8',
            body: readFileSync(
                `${root}/tests/fixtures/x-bookmarks-infinite.html`,
                'utf8',
            ),
        }),
    );

    worker =
        context.serviceWorkers().at(0) ??
        (await context.waitForEvent('serviceworker'));
    await worker.evaluate(async (app) => {
        await (
            globalThis as unknown as {
                chrome: {
                    storage: {
                        local: { set: (items: object) => Promise<void> };
                    };
                };
            }
        ).chrome.storage.local.set({ appUrl: app, apiKey: 'test-key' });
    }, APP);
});

/** Writes to the extension's storage, as the settings page does. */
const setStorage = async (items: Record<string, unknown>): Promise<void> => {
    await worker.evaluate(async (values) => {
        await (
            globalThis as unknown as {
                chrome: {
                    storage: {
                        local: { set: (items: object) => Promise<void> };
                    };
                };
            }
        ).chrome.storage.local.set(values);
    }, items);
};

const readStorage = async (key: string): Promise<unknown> =>
    worker.evaluate(async (name) => {
        const stored = await (
            globalThis as unknown as {
                chrome: {
                    storage: {
                        local: {
                            get: (
                                keys: string[],
                            ) => Promise<Record<string, unknown>>;
                        };
                    };
                };
            }
        ).chrome.storage.local.get([name]);

        return stored[name];
    }, key);

/** Polls the storage until `key` holds `value` (a settings page saves after the click). */
const waitForStorage = async (key: string, value: unknown): Promise<void> => {
    for (let attempt = 0; attempt < 50; attempt++) {
        if ((await readStorage(key)) === value) {
            return;
        }

        await new Promise((resolve) => setTimeout(resolve, 100));
    }

    assert.fail(`${key} never became ${String(value)}`);
};

/** The browser's calendar day, which the daily limit counts by. */
const today = (): string => new Date().toLocaleDateString('en-CA');

/** Sends a message to the network tab whose address starts with `prefix`, from the popup. */
const sendToTab = async (prefix: string, message: object): Promise<unknown> => {
    const extensionId = new URL(worker.url()).host;
    const popup = await context.newPage();

    await popup.goto(`chrome-extension://${extensionId}/popup.html`);

    const response = await popup.evaluate(
        async ({ start, body }) => {
            const api = (
                globalThis as unknown as {
                    chrome: {
                        tabs: {
                            query: (
                                q: object,
                            ) => Promise<{ id: number; url?: string }[]>;
                            sendMessage: (
                                id: number,
                                m: object,
                            ) => Promise<unknown>;
                        };
                    };
                }
            ).chrome;
            const tabs = await api.tabs.query({});
            const tab = tabs.find((candidate) =>
                (candidate.url ?? '').startsWith(start),
            );

            return api.tabs.sendMessage(tab?.id ?? -1, body);
        },
        { start: prefix, body: message },
    );

    await popup.close();

    return response;
};

beforeEach(async () => {
    requests.length = 0;
    await setStorage({
        saveButtons: true,
        importAll: true,
        dailyUsage: null,
    });
});

after(async () => {
    await context.close();
    rmSync(profile, { recursive: true, force: true });
});

test('the Save button on a post sends that post with the API key', async () => {
    requests.length = 0;
    const page = await context.newPage();

    await page.goto('https://x.com/home');
    await page.waitForSelector('.postsensei-save');
    await page.locator('article').first().hover();
    await page.locator('article').first().locator('.postsensei-save').click();
    await page.waitForFunction(
        () =>
            document.querySelector('.postsensei-save')?.textContent === 'Saved',
    );

    assert.equal(requests.length, 1);
    assert.equal(requests[0].headers.authorization, 'Bearer test-key');
    assert.equal(
        requests[0].headers['x-postsensei-client'],
        'chrome-extension',
    );
    assert.deepEqual(
        requests[0].body.items.map((item) => item.url),
        ['https://x.com/naval/status/1002103360646823936'],
    );
    await page.close();
});

test('the popup imports every post on the page in one request', async () => {
    requests.length = 0;
    const page = await context.newPage();

    await page.goto('https://x.com/home');
    await page.waitForSelector('.postsensei-save');

    const extensionId = new URL(worker.url()).host;
    const popup = await context.newPage();

    await popup.goto(`chrome-extension://${extensionId}/popup.html`);

    // The popup acts on the active tab: bring the network page forward, then import from the popup.
    await page.bringToFront();
    const response = await popup.evaluate(async () => {
        const api = (
            globalThis as unknown as {
                chrome: {
                    tabs: {
                        query: (
                            q: object,
                        ) => Promise<{ id: number; url?: string }[]>;
                        sendMessage: (
                            id: number,
                            m: object,
                        ) => Promise<unknown>;
                    };
                };
            }
        ).chrome;
        const tabs = await api.tabs.query({});
        const tab = tabs.find((candidate) =>
            (candidate.url ?? '').startsWith('https://x.com/'),
        );

        return api.tabs.sendMessage(tab?.id ?? -1, { kind: 'import' });
    });

    assert.deepEqual(response, {
        ok: true,
        created: 2,
        duplicates: 0,
        updated: 0,
        held: 0,
    });
    assert.equal(requests.length, 1);
    assert.deepEqual(
        requests[0].body.items.map((item) => item.url),
        [
            'https://x.com/naval/status/1002103360646823936',
            'https://x.com/someone/status/1901',
        ],
    );
    await popup.close();
    await page.close();
});

test('Import all scrolls the page and saves every post as it loads, then says it is done', async () => {
    requests.length = 0;
    const page = await context.newPage();

    await page.goto('https://x.com/i/bookmarks');
    await page.waitForSelector('.postsensei-save');

    const extensionId = new URL(worker.url()).host;
    const popup = await context.newPage();

    await popup.goto(`chrome-extension://${extensionId}/popup.html`);
    await page.bringToFront();
    const started = await popup.evaluate(async () => {
        const api = (
            globalThis as unknown as {
                chrome: {
                    tabs: {
                        query: (
                            q: object,
                        ) => Promise<{ id: number; url?: string }[]>;
                        sendMessage: (
                            id: number,
                            m: object,
                        ) => Promise<unknown>;
                    };
                };
            }
        ).chrome;
        const tabs = await api.tabs.query({});
        const tab = tabs.find((candidate) =>
            (candidate.url ?? '').startsWith('https://x.com/i/bookmarks'),
        );

        return api.tabs.sendMessage(tab?.id ?? -1, { kind: 'import-all' });
    });

    assert.deepEqual(started, {
        ok: true,
        created: 0,
        duplicates: 0,
        updated: 0,
        held: 0,
    });
    await page.waitForFunction(
        () =>
            document
                .querySelector('#postsensei-import-panel p')
                ?.textContent?.startsWith('PostSensei: done.') === true,
        null,
        { timeout: 90000 },
    );

    const urls = requests.flatMap((request) =>
        request.body.items.map((item) => item.url),
    );

    assert.equal(urls.length, 9);
    assert.equal(new Set(urls).size, 9);
    assert.equal(
        await page.textContent('#postsensei-import-panel p'),
        'PostSensei: done. 9 new.',
    );
    await popup.close();
    await page.close();
});

test('Save buttons stay off the page until they are turned on in the settings', async () => {
    await setStorage({ saveButtons: false });
    const page = await context.newPage();

    await page.goto('https://x.com/home');
    await page.waitForSelector('article');
    await page.waitForTimeout(500);

    assert.equal(await page.locator('.postsensei-save').count(), 0);

    await setStorage({ saveButtons: true });
    await page.waitForSelector('.postsensei-save');

    await setStorage({ saveButtons: false });
    await page.waitForFunction(
        () => document.querySelector('.postsensei-save') === null,
    );
    await page.close();
});

test('Import all is refused until it is turned on in the settings', async () => {
    await setStorage({ importAll: false });
    const page = await context.newPage();

    await page.goto('https://x.com/home');
    await page.waitForSelector('article');

    const response = await sendToTab('https://x.com/', { kind: 'import-all' });

    assert.deepEqual(response, {
        ok: false,
        error: 'Turn on Import all in the extension settings first.',
    });
    assert.equal(await page.locator('#postsensei-import-panel').count(), 0);
    await page.close();
});

test('the daily limit sends only what is left today for that network and holds the rest', async () => {
    await setStorage({ dailyUsage: { day: today(), counts: { x: 99 } } });
    const page = await context.newPage();

    await page.goto('https://x.com/home');
    await page.waitForSelector('article');

    const response = await sendToTab('https://x.com/', { kind: 'import' });

    assert.deepEqual(response, {
        ok: true,
        created: 1,
        duplicates: 0,
        updated: 0,
        held: 1,
    });
    assert.deepEqual(
        requests[0].body.items.map((item) => item.url),
        ['https://x.com/naval/status/1002103360646823936'],
    );
    assert.deepEqual(await readStorage('dailyUsage'), {
        day: today(),
        counts: { x: 100 },
    });
    await page.close();
});

test('at the daily limit nothing is sent, and a new day starts the count again', async () => {
    await setStorage({ dailyUsage: { day: today(), counts: { x: 100 } } });
    const page = await context.newPage();

    await page.goto('https://x.com/home');
    await page.waitForSelector('article');

    const refused = await sendToTab('https://x.com/', { kind: 'import' });

    assert.deepEqual(refused, {
        ok: false,
        error: "You've saved 100 X posts today, the daily limit that keeps your account safe. Try again tomorrow.",
    });
    assert.equal(requests.length, 0);

    await setStorage({ dailyUsage: { day: '2000-01-01', counts: { x: 100 } } });

    const accepted = await sendToTab('https://x.com/', { kind: 'import' });

    assert.equal((accepted as { created: number }).created, 2);
    await page.close();
});

test('the settings page turns Save buttons and Import all on, each behind its warning', async () => {
    await setStorage({ saveButtons: false, importAll: false });
    const extensionId = new URL(worker.url()).host;
    const options = await context.newPage();

    await options.goto(`chrome-extension://${extensionId}/options.html`);
    await options.waitForSelector('#save-buttons');

    assert.equal(await options.isChecked('#save-buttons'), false);
    assert.equal(await options.isChecked('#import-all'), false);
    assert.match(
        (await options.textContent('#save-buttons-warning')) ?? '',
        /restrict/i,
    );
    assert.match(
        (await options.textContent('#import-all-warning')) ?? '',
        /restrict/i,
    );

    await options.check('#save-buttons');
    await options.check('#import-all');
    await waitForStorage('saveButtons', true);
    await waitForStorage('importAll', true);
    await options.close();
});

test('Import all stops at the daily limit, and does not scroll at all once it is reached', async () => {
    await setStorage({ dailyUsage: { day: today(), counts: { x: 97 } } });
    const page = await context.newPage();

    await page.goto('https://x.com/i/bookmarks');
    await page.waitForSelector('article');
    await sendToTab('https://x.com/i/bookmarks', { kind: 'import-all' });
    await page.waitForFunction(
        () =>
            document
                .querySelector('#postsensei-import-panel p')
                ?.textContent?.startsWith('PostSensei: done.') === true,
        null,
        { timeout: 90000 },
    );

    const urls = requests.flatMap((request) =>
        request.body.items.map((item) => item.url),
    );

    assert.equal(urls.length, 3);
    assert.match(
        (await page.textContent('#postsensei-import-panel p')) ?? '',
        /^PostSensei: done\. 3 new, \d+ held for tomorrow \(daily limit\)\.$/,
    );

    requests.length = 0;
    await page.reload();
    await page.waitForSelector('article');
    await page.evaluate(() => window.scrollTo(0, 0));
    await sendToTab('https://x.com/i/bookmarks', { kind: 'import-all' });
    await page.waitForSelector('#postsensei-import-panel');
    // A scroll would come within the first human pause (1.5 to 3 seconds).
    await page.waitForTimeout(3500);

    assert.equal(
        await page.textContent('#postsensei-import-panel p'),
        "PostSensei: You've saved 100 X posts today, the daily limit that keeps your account safe. Try again tomorrow.",
    );
    assert.equal(await page.evaluate(() => window.scrollY), 0);
    assert.equal(requests.length, 0);
    await page.close();
});

test('a lapsed subscription says so and points to billing', async () => {
    await setStorage({ dailyUsage: { day: today(), counts: {} } });
    const lapsed = async (route: import('playwright').Route): Promise<void> => {
        await route.fulfill({
            status: 402,
            contentType: 'application/json',
            body: JSON.stringify({ message: 'Active subscription required.' }),
        });
    };

    await context.route(`${APP}/api/saved-items`, lapsed);
    const page = await context.newPage();

    await page.goto('https://x.com/home');
    await page.waitForSelector('.postsensei-save');
    const response = await sendToTab('https://x.com/home', { kind: 'import' });

    assert.deepEqual(response, {
        ok: false,
        error: `Your PostSensei subscription isn't active, so the extension can't save posts. Renew it at ${APP}/settings/account/billing`,
    });
    await context.unroute(`${APP}/api/saved-items`, lapsed);
    await page.close();
});
