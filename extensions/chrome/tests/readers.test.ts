import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { after, before, describe, test } from 'node:test';
import { fileURLToPath } from 'node:url';

import { type Browser, chromium, type Page } from 'playwright';
import { build } from 'vite';

/**
 * Runs the extension's readers in a real Chromium against saved pages of each network. Each
 * fixture is served at the network's own address so links resolve as they do on the site.
 */
const root = fileURLToPath(new URL('..', import.meta.url));
let browser: Browser;
let bundle: string;

const fixture = (name: string): string =>
    readFileSync(`${root}/tests/fixtures/${name}`, 'utf8');

const readPage = async (url: string, html: string): Promise<unknown> => {
    const page: Page = await browser.newPage();

    await page.route(url, (route) =>
        route.fulfill({ contentType: 'text/html; charset=utf-8', body: html }),
    );
    await page.goto(url);
    await page.addScriptTag({ content: bundle });

    const posts = await page.evaluate(() => {
        const readers = (
            globalThis as unknown as {
                PostSenseiReaders: {
                    readerFor: (host: string) => unknown;
                    readAll: (reader: unknown, root: ParentNode) => unknown;
                };
            }
        ).PostSenseiReaders;

        return readers.readAll(readers.readerFor(location.hostname), document);
    });
    const ran = await page.evaluate(
        () => (globalThis as unknown as { __ran?: boolean }).__ran === true,
    );

    await page.close();
    assert.equal(ran, false, 'captured text must never run');

    return posts;
};

before(async () => {
    const output = await build({
        configFile: false,
        logLevel: 'silent',
        root,
        resolve: { alias: { '@': `${root}/src` } },
        build: {
            write: false,
            minify: false,
            lib: {
                entry: `${root}/src/readers/global.ts`,
                formats: ['iife'],
                name: 'PostSenseiReadersBundle',
                fileName: () => 'readers.js',
            },
        },
    });
    const outputs = Array.isArray(output) ? output : [output];

    bundle = (outputs[0] as { output: { code: string }[] }).output[0].code;
    browser = await chromium.launch();
});

after(async () => {
    await browser.close();
});

describe('X', () => {
    test('reads each post with its permalink, author, text and large images; skips one without a permalink', async () => {
        const posts = await readPage(
            'https://x.com/home',
            fixture('x-timeline.html'),
        );

        assert.deepEqual(posts, [
            {
                network: 'x',
                url: 'https://x.com/naval/status/1002103360646823936',
                author_name: 'Naval',
                author_handle: 'naval',
                text: 'Seek wealth, not money or status.\nWealth is assets that earn while you sleep.',
                posted_at: '2018-05-31T07:51:00.000Z',
                media: [
                    {
                        type: 'image',
                        url: 'https://pbs.twimg.com/media/Fa1.jpg?format=jpg&name=large',
                        poster_url: null,
                        alt: 'A chart',
                    },
                    {
                        type: 'image',
                        url: 'https://pbs.twimg.com/media/Fa2.jpg?format=jpg&name=large',
                        poster_url: null,
                        alt: '',
                    },
                ],
            },
            {
                network: 'x',
                url: 'https://x.com/someone/status/1901',
                author_name: 'Some <b>One</b>',
                author_handle: 'someone',
                text: '<script>alert(1)</script> is just text here',
                posted_at: '2026-11-01T10:00:00.000Z',
                media: [
                    {
                        type: 'video',
                        url: null,
                        poster_url:
                            'https://pbs.twimg.com/amplify_video_thumb/1/img/a.jpg',
                        alt: '',
                    },
                ],
            },
        ]);
    });
});

describe('LinkedIn', () => {
    test('reads feed posts by their activity URN, keeping a reshare as one post', async () => {
        const posts = await readPage(
            'https://www.linkedin.com/feed/',
            fixture('linkedin-feed.html'),
        );

        assert.deepEqual(posts, [
            {
                network: 'linkedin',
                url: 'https://www.linkedin.com/feed/update/urn:li:activity:7300000000000000001/',
                author_name: 'Justin Welsh',
                author_handle: 'justinwelsh',
                text: "Build once, sell twice.\nThat's the whole model.",
                posted_at: null,
                media: [
                    {
                        type: 'image',
                        url: 'https://media.licdn.com/dms/image/post-1.jpg',
                        poster_url: null,
                        alt: 'Revenue chart',
                    },
                ],
            },
            {
                network: 'linkedin',
                url: 'https://www.linkedin.com/feed/update/urn:li:activity:7300000000000000002/',
                author_name: 'Acme',
                author_handle: 'acme',
                text: "We're hiring.",
                posted_at: null,
                media: [
                    {
                        type: 'video',
                        url: null,
                        poster_url:
                            'https://media.licdn.com/dms/image/video-thumb.jpg',
                        alt: '',
                    },
                ],
            },
        ]);
    });

    test('reads the Saved posts list, without the author photo', async () => {
        const posts = await readPage(
            'https://www.linkedin.com/my-items/saved-posts/',
            fixture('linkedin-saved.html'),
        );

        assert.deepEqual(posts, [
            {
                network: 'linkedin',
                url: 'https://www.linkedin.com/feed/update/urn:li:activity:7111111111111111111/',
                author_name: 'Sahil Bloom',
                author_handle: 'sahilbloom',
                text: 'The 5 types of wealth nobody teaches you.',
                posted_at: null,
                media: [
                    {
                        type: 'image',
                        url: 'https://media.licdn.com/dms/image/wealth.jpg',
                        poster_url: null,
                        alt: '',
                    },
                ],
            },
        ]);
    });
});

describe('Instagram', () => {
    test('reads the Saved grid: each post and reel link with its image, the alt text as the caption', async () => {
        const posts = await readPage(
            'https://www.instagram.com/mehul/saved/all-posts/',
            fixture('instagram-saved.html'),
        );

        assert.deepEqual(posts, [
            {
                network: 'instagram',
                url: 'https://www.instagram.com/p/C1aBcD2eFgH/',
                author_name: '',
                author_handle: '',
                text: 'Photo by Alex on May 1, 2026. Morning routine that changed my year.',
                posted_at: null,
                media: [
                    {
                        type: 'image',
                        url: 'https://scontent.cdninstagram.com/v/t51/a.jpg',
                        poster_url: null,
                        alt: 'Photo by Alex on May 1, 2026. Morning routine that changed my year.',
                    },
                ],
            },
            {
                network: 'instagram',
                url: 'https://www.instagram.com/reel/C9zYxW8vUtS/',
                author_name: '',
                author_handle: '',
                text: '',
                posted_at: null,
                media: [
                    {
                        type: 'image',
                        url: 'https://scontent.cdninstagram.com/v/t51/b.jpg',
                        poster_url: null,
                        alt: '',
                    },
                ],
            },
        ]);
    });
});

describe('Threads', () => {
    test('reads a post: its own words, not the name, time or counts, and not the profile picture', async () => {
        const posts = await readPage(
            'https://www.threads.com/',
            fixture('threads-feed.html'),
        );

        assert.deepEqual(posts, [
            {
                network: 'threads',
                url: 'https://www.threads.com/@zuck/post/C4abc123',
                author_name: 'zuck',
                author_handle: 'zuck',
                text: 'Threads just hit a new milestone.\nThank you all.',
                posted_at: '2026-10-02T09:00:00.000Z',
                media: [
                    {
                        type: 'image',
                        url: 'https://scontent.cdninstagram.com/t.jpg',
                        poster_url: null,
                        alt: 'Photo by Mark',
                    },
                ],
            },
        ]);
    });
});

describe('Hosts', () => {
    test('another site has no reader', async () => {
        const posts = await (async (): Promise<unknown> => {
            const page = await browser.newPage();

            await page.route('https://example.com/', (route) =>
                route.fulfill({ contentType: 'text/html', body: '<p>hi</p>' }),
            );
            await page.goto('https://example.com/');
            await page.addScriptTag({ content: bundle });

            const reader = await page.evaluate(() =>
                (
                    globalThis as unknown as {
                        PostSenseiReaders: {
                            readerFor: (host: string) => unknown;
                        };
                    }
                ).PostSenseiReaders.readerFor(location.hostname),
            );

            await page.close();

            return reader;
        })();

        assert.equal(posts, null);
    });
});

describe('X, current layout', () => {
    test('reads posts without test ids, leaving the quoted post out of the post that quotes it', async () => {
        const posts = await readPage(
            'https://x.com/naval',
            fixture('x-profile-2026.html'),
        );

        assert.deepEqual(posts, [
            {
                network: 'x',
                url: 'https://x.com/naval/status/2127857433678958677',
                author_name: 'Naval',
                author_handle: 'naval',
                text: 'The team that built VIGA, extending to 4D.',
                posted_at: null,
                media: [],
            },
            {
                network: 'x',
                url: 'https://x.com/naval/status/2126726524942565670',
                author_name: 'Naval',
                author_handle: 'naval',
                text: 'Read what you love until you love to read.',
                posted_at: null,
                media: [
                    {
                        type: 'image',
                        url: 'https://pbs.twimg.com/media/GzA1.jpg?format=jpg&name=large',
                        poster_url: null,
                        alt: 'Image',
                    },
                ],
            },
        ]);
    });
});

describe('LinkedIn, by permalinks', () => {
    test('reads the Saved posts page by its post links when no known class names are there', async () => {
        const posts = await readPage(
            'https://www.linkedin.com/my-items/saved-posts/',
            fixture('linkedin-saved-classless.html'),
        );

        assert.deepEqual(posts, [
            {
                network: 'linkedin',
                url: 'https://www.linkedin.com/feed/update/urn:li:activity:7360000000000000001/',
                author_name: 'Tanay Kothari',
                author_handle: 'tanaykothari',
                text: "Starting a company alone is a mistake I'll never make again.\n\nHere's why.",
                posted_at: null,
                media: [
                    {
                        type: 'image',
                        url: 'https://media.licdn.com/dms/image/tanay-post.jpg',
                        poster_url: null,
                        alt: '',
                    },
                ],
            },
            {
                network: 'linkedin',
                url: 'https://www.linkedin.com/feed/update/urn:li:ugcPost:7350000000000000002/',
                author_name: 'Vatsal Sanghvi',
                author_handle: 'vatsalsanghvi',
                text: 'this brilliant young friend of mine just made it to yc',
                posted_at: null,
                media: [],
            },
            {
                network: 'linkedin',
                url: 'https://www.linkedin.com/feed/update/urn:li:activity:7340000000000000003/',
                author_name: 'Rohan Rao',
                author_handle: '',
                text: "We're moving into a new world.",
                posted_at: null,
                media: [],
            },
        ]);
    });
});
