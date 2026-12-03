import {
    capMedia,
    datetimeOf,
    httpsUrl,
    pageOrigin,
    textOf,
    unique,
} from '@/readers/shared';
import type { CapturedMedia, CapturedPost, Reader } from '@/types';

/**
 * Threads (threads.com and threads.net): a post is a pressable container whose permalink is
 * `/@handle/post/CODE`, the link around its time.
 */
const POST_PATH = /^\/@([A-Za-z0-9._]+)\/post\/([A-Za-z0-9_-]+)/;
const CONTAINER = 'div[data-pressable-container="true"]';

/** A quoted post is a container inside the post: its words and media are not this post's. */
const ownsElement = (post: Element, inner: Element): boolean =>
    inner.closest(CONTAINER) === post;

const permalink = (
    element: Element,
): { url: string; handle: string } | null => {
    const links = [...element.querySelectorAll('a[href*="/post/"]')];

    for (const link of links) {
        const href = httpsUrl(link.getAttribute('href'), pageOrigin());

        if (href === null) {
            continue;
        }

        const match = new URL(href).pathname.match(POST_PATH);

        if (match !== null) {
            return {
                url: `https://www.threads.com/@${match[1]}/post/${match[2]}`,
                handle: match[1],
            };
        }
    }

    return null;
};

/** The post's own words: text blocks outside links (the author's name, the time and the counts are links or buttons). */
const textOfPost = (element: Element): string => {
    const blocks = [...element.querySelectorAll('span[dir="auto"]')]
        .filter((span) => ownsElement(element, span))
        .filter((span) => span.closest('a, button, [role="button"]') === null)
        .filter((span) => span.querySelector('time, a') === null)
        .filter(
            (span) => span.parentElement?.closest('span[dir="auto"]') === null,
        )
        .map((span) => textOf(span))
        .filter((text) => text.length > 0);

    return unique(blocks).join('\n');
};

const media = (element: Element): CapturedMedia[] => {
    const images: CapturedMedia[] = [...element.querySelectorAll('img')]
        .filter((image) => ownsElement(element, image))
        .filter(
            (image) =>
                !(image.getAttribute('alt') ?? '')
                    .toLowerCase()
                    .includes('profile picture'),
        )
        .map((image) => ({
            type: 'image' as const,
            url: httpsUrl(image.getAttribute('src'), pageOrigin()),
            poster_url: null,
            alt: image.getAttribute('alt') ?? '',
        }))
        .filter((item) => item.url !== null);
    const video = [...element.querySelectorAll('video')].find((candidate) =>
        ownsElement(element, candidate),
    );

    if (video === undefined) {
        return capMedia(images);
    }

    return capMedia([
        ...images,
        {
            type: 'video',
            url: httpsUrl(video.getAttribute('src'), pageOrigin()),
            poster_url: httpsUrl(video.getAttribute('poster'), pageOrigin()),
            alt: '',
        },
    ]);
};

export const threadsReader: Reader = {
    network: 'threads',
    // A quoted post is a container inside its post: keep the outer one only.
    postElements: (root) =>
        [...root.querySelectorAll(CONTAINER)].filter(
            (element) => element.parentElement?.closest(CONTAINER) === null,
        ),
    readPost: (element): CapturedPost | null => {
        const link = permalink(element);

        if (link === null) {
            return null;
        }

        return {
            network: 'threads',
            url: link.url,
            author_name: link.handle,
            author_handle: link.handle,
            text: textOfPost(element),
            posted_at: datetimeOf(element),
            media: media(element),
        };
    },
};
