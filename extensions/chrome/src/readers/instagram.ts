import { capMedia, httpsUrl, pageOrigin, textOf } from '@/readers/shared';
import type { CapturedMedia, CapturedPost, Reader } from '@/types';

/**
 * Instagram (the feed, a post page and the Saved grid). A feed post is an `article`; a grid tile
 * is a link to `/p/…` or `/reel/…` holding one image, whose alt text is often the caption.
 */
const POST_PATH = /^\/(?:[A-Za-z0-9._]+\/)?(p|reel|reels)\/([A-Za-z0-9_-]+)/;

const permalinkOf = (link: Element | null): string | null => {
    const href = httpsUrl(link?.getAttribute('href'), pageOrigin());

    if (href === null) {
        return null;
    }

    const match = new URL(href).pathname.match(POST_PATH);

    if (match === null) {
        return null;
    }

    const kind = match[1] === 'p' ? 'p' : 'reel';

    return `https://www.instagram.com/${kind}/${match[2]}/`;
};

const isGridTile = (element: Element): boolean => element.tagName === 'A';

const postImages = (element: Element): CapturedMedia[] =>
    [...element.querySelectorAll('img')]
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

const handleOf = (article: Element): string => {
    const header = article.querySelector('header a[href^="/"]');
    const match = header
        ?.getAttribute('href')
        ?.match(/^\/([A-Za-z0-9._]+)\/?$/);

    if (match === null || match === undefined) {
        return '';
    }

    return match[1];
};

/** The caption is the text block next to the author's name under the photo. */
const captionOf = (article: Element): string => {
    const candidates = [
        ...article.querySelectorAll('h1, ul li span, div > span[dir="auto"]'),
    ]
        .map((element) => textOf(element))
        .filter((text) => text.length > 0);

    return candidates.sort((a, b) => b.length - a.length).at(0) ?? '';
};

export const instagramReader: Reader = {
    network: 'instagram',
    postElements: (root) => {
        const articles = [...root.querySelectorAll('article')];

        if (articles.length > 0) {
            return articles;
        }

        return [...root.querySelectorAll('a[href*="/p/"], a[href*="/reel/"]')];
    },
    readPost: (element): CapturedPost | null => {
        if (isGridTile(element)) {
            const url = permalinkOf(element);
            const images = postImages(element);

            if (url === null) {
                return null;
            }

            return {
                network: 'instagram',
                url,
                author_name: '',
                author_handle: '',
                text: images.at(0)?.alt ?? '',
                posted_at: null,
                media: capMedia(images),
            };
        }

        const url = permalinkOf(
            element.querySelector('a[href*="/p/"], a[href*="/reel/"]'),
        );

        if (url === null) {
            return null;
        }

        const handle = handleOf(element);
        const video = element.querySelector('video');
        const media: CapturedMedia[] = postImages(element);

        if (video !== null) {
            media.push({
                type: 'video',
                url: null,
                poster_url: httpsUrl(
                    video.getAttribute('poster'),
                    pageOrigin(),
                ),
                alt: '',
            });
        }

        return {
            network: 'instagram',
            url,
            author_name: handle,
            author_handle: handle,
            text: captionOf(element),
            posted_at:
                element
                    .querySelector('time[datetime]')
                    ?.getAttribute('datetime') ?? null,
            media: capMedia(media),
        };
    },
};
