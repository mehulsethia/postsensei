import { capMedia, httpsUrl, pageOrigin, textOf } from '@/readers/shared';
import type { CapturedMedia, CapturedPost, Reader } from '@/types';

/**
 * X (the timeline, a profile, a post page and Bookmarks). Every post is an `article`; X has
 * shipped two layouts, one with `data-testid` hooks and one without, and both are read. A
 * quoted post is an `article` inside the post, so only what the outer article owns is read.
 */
const STATUS_PATH = /^\/([A-Za-z0-9_]{1,15})\/status\/(\d+)/;
const ARTICLE = 'article';

const owns = (post: Element, inner: Element): boolean =>
    inner.closest(ARTICLE) === post;

const ownedAll = (post: Element, selector: string): Element[] =>
    [...post.querySelectorAll(selector)].filter((inner) => owns(post, inner));

const ownedFirst = (post: Element, selector: string): Element | null => {
    const found = ownedAll(post, selector).at(0);

    if (found === undefined) {
        return null;
    }

    return found;
};

/** The link around the post's time is its permalink; without one, its first status link. */
const statusLink = (post: Element): Element | null => {
    const links = ownedAll(post, 'a[href*="/status/"]');
    const timed = links.find((link) => link.querySelector('time') !== null);

    if (timed !== undefined) {
        return timed;
    }

    const firstLink = links.at(0);

    if (firstLink === undefined) {
        return null;
    }

    return firstLink;
};

const permalink = (post: Element): { url: string; handle: string } | null => {
    const link = statusLink(post);

    if (link === null) {
        return null;
    }

    const href = httpsUrl(link.getAttribute('href'), pageOrigin());

    if (href === null) {
        return null;
    }

    const match = new URL(href).pathname.match(STATUS_PATH);

    if (match === null) {
        return null;
    }

    return {
        url: `https://x.com/${match[1]}/status/${match[2]}`,
        handle: match[1],
    };
};

/** `?name=small` or `medium` thumbnails become the large rendition. */
const largeImage = (src: string): string => {
    const url = new URL(src);

    if (url.searchParams.has('name')) {
        url.searchParams.set('name', 'large');
    }

    return url.toString();
};

const isPhoto = (src: string): boolean =>
    src.startsWith('https://pbs.twimg.com/media/');

const media = (post: Element): CapturedMedia[] => {
    const images: CapturedMedia[] = [];

    for (const image of ownedAll(post, 'img')) {
        const src = httpsUrl(image.getAttribute('src'), pageOrigin());

        if (src !== null && isPhoto(src)) {
            images.push({
                type: 'image',
                url: largeImage(src),
                poster_url: null,
                alt: image.getAttribute('alt') ?? '',
            });
        }
    }

    const video = ownedFirst(post, 'video');

    if (video === null) {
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

const postText = (post: Element): string => {
    const tagged = ownedFirst(post, '[data-testid="tweetText"]');

    if (tagged !== null) {
        return textOf(tagged);
    }

    return textOf(ownedFirst(post, 'div[lang]'));
};

/** The display name: the tagged name, else the profile link whose text is not the @handle. */
const authorName = (post: Element, handle: string): string => {
    const tagged = ownedFirst(post, '[data-testid="User-Name"] a span');

    if (tagged !== null) {
        return textOf(tagged);
    }

    const names = ownedAll(post, `a[href="/${handle}"]`)
        .map((link) => textOf(link))
        .filter((text) => text !== '' && !text.startsWith('@'));

    return names.at(0) ?? '';
};

const postedAt = (post: Element): string | null => {
    const time = ownedFirst(post, 'time[datetime]');

    if (time === null) {
        return null;
    }

    return time.getAttribute('datetime');
};

export const xReader: Reader = {
    network: 'x',
    postElements: (root) =>
        [...root.querySelectorAll(ARTICLE)].filter(
            (article) => article.parentElement?.closest(ARTICLE) === null,
        ),
    readPost: (element): CapturedPost | null => {
        const link = permalink(element);

        if (link === null) {
            return null;
        }

        return {
            network: 'x',
            url: link.url,
            author_name: authorName(element, link.handle),
            author_handle: link.handle,
            text: postText(element),
            posted_at: postedAt(element),
            media: media(element),
        };
    },
};
