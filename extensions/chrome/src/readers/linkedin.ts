import {
    capMedia,
    first,
    httpsUrl,
    pageOrigin,
    textOf,
} from '@/readers/shared';
import type { CapturedMedia, CapturedPost, Reader } from '@/types';

/**
 * LinkedIn (the feed, a post page and My items > Saved posts). A post is found two ways:
 *
 * 1. By its URN attribute (`data-urn`, `data-id`, `data-chameleon-result-urn`) and LinkedIn's
 *    class names, which give the cleanest text.
 * 2. By its permalink alone, when the page has neither: every link to
 *    `/feed/update/urn:li:activity|ugcPost|share:ID` (or `/posts/…-activity-ID`) marks a post,
 *    and its card is the largest block around that link holding no other post's link. Links
 *    change far less often than class names, so this keeps working through redesigns.
 */
const URN_ATTRIBUTES = ['data-urn', 'data-id', 'data-chameleon-result-urn'];
const POST_SELECTOR = URN_ATTRIBUTES.map(
    (attribute) => `[${attribute}^="urn:li:activity:"]`,
).join(', ');
const URN_PATTERN = /urn:li:(activity|ugcPost|share):(\d+)/;
const POSTS_PATH_PATTERN = /\/posts\/[^/?#]*-(activity|ugcPost|share)-(\d+)/;
/** Labels only screen readers get: never a name. */
const SCREEN_READER_ONLY =
    '.visually-hidden, .a11y-text, [class*="visually-hidden"], [class*="sr-only"]';
const MEMBER_ID = /^ACoAA/;
const PROFILE_LINK = 'a[href*="/in/"], a[href*="/company/"]';
const TEXT_SELECTORS = [
    '.update-components-text',
    '.feed-shared-inline-show-more-text',
    '.feed-shared-update-v2__description',
    '.entity-result__content-summary',
    '.entity-result__summary',
];
const NAME_SELECTORS = [
    '.update-components-actor__title span[aria-hidden="true"]',
    '.update-components-actor__name span[aria-hidden="true"]',
    '.entity-result__title-text a span[aria-hidden="true"]',
    '.entity-result__title-text a',
];
/** LinkedIn's "…see more" toggle, read with the text when it sits inside it. */
const SEE_MORE = /(?:…|\.\.\.)\s*see more\s*$/i;

/** `urn:li:activity:123` from an href, or null. */
const urnInLink = (href: string | null): string | null => {
    if (href === null) {
        return null;
    }

    const urn = href.match(URN_PATTERN);

    if (urn !== null) {
        return `urn:li:${urn[1]}:${urn[2]}`;
    }

    const postsPath = href.match(POSTS_PATH_PATTERN);

    if (postsPath !== null) {
        return `urn:li:${postsPath[1]}:${postsPath[2]}`;
    }

    return null;
};

const postLinks = (root: ParentNode): Element[] =>
    [...root.querySelectorAll('a[href]')].filter(
        (link) => urnInLink(link.getAttribute('href')) !== null,
    );

const urnsIn = (element: Element): Set<string> =>
    new Set(
        postLinks(element).map(
            (link) => urnInLink(link.getAttribute('href')) as string,
        ),
    );

/** The largest block around a post link that holds no other post's link. */
const cardAround = (link: Element): Element => {
    let card: Element = link;

    while (
        card.parentElement !== null &&
        card.parentElement !== document.body
    ) {
        if (urnsIn(card.parentElement).size > 1) {
            break;
        }

        card = card.parentElement;
    }

    return card;
};

const urnOf = (element: Element): string | null => {
    for (const attribute of URN_ATTRIBUTES) {
        const value = element.getAttribute(attribute);

        if (value !== null && value.startsWith('urn:li:activity:')) {
            return value;
        }
    }

    const link = postLinks(element).at(0);

    if (link === undefined) {
        return null;
    }

    return urnInLink(link.getAttribute('href'));
};

/** `/in/justinwelsh/` or `/company/acme/` gives the handle. */
const handleOf = (element: Element): string => {
    const href = httpsUrl(
        first(element, [PROFILE_LINK])?.getAttribute('href'),
        pageOrigin(),
    );

    if (href === null) {
        return '';
    }

    const match = new URL(href).pathname.match(/^\/(?:in|company)\/([^/]+)/);

    if (match === null) {
        return '';
    }

    const handle = decodeURIComponent(match[1]);

    // Saved posts link people by their member id (ACoAA…), which is not a handle anyone uses.
    if (MEMBER_ID.test(handle)) {
        return '';
    }

    return handle;
};

/** The name in the first profile link that shows text (the photo link shows none). */
/**
 * Text a sighted reader sees in a link: the `aria-hidden` copy LinkedIn shows, else the link's
 * text without its screen-reader-only labels ("Status is reachable", "View … profile").
 */
const nameInLink = (link: Element): string => {
    const shown = link.querySelector('span[aria-hidden="true"]');

    if (shown !== null) {
        return firstLine(textOf(shown));
    }

    const walker = document.createTreeWalker(link, NodeFilter.SHOW_TEXT);
    const parts: string[] = [];

    for (
        let node = walker.nextNode();
        node !== null;
        node = walker.nextNode()
    ) {
        if (node.parentElement?.closest(SCREEN_READER_ONLY) === null) {
            parts.push(node.textContent ?? '');
        }
    }

    return firstLine(parts.join(''));
};

const firstLine = (text: string): string => text.trim().split('\n')[0].trim();

const nameOf = (element: Element): string => {
    const tagged = first(element, NAME_SELECTORS);

    if (tagged !== null) {
        return textOf(tagged);
    }

    for (const link of element.querySelectorAll(PROFILE_LINK)) {
        const name = nameInLink(link);

        if (name !== '') {
            return name;
        }
    }

    return '';
};

const cleanText = (text: string): string => text.replace(SEE_MORE, '').trim();

/** The post's words: LinkedIn's text block, else the longest block outside the author's header. */
const textOfPost = (element: Element): string => {
    const tagged = first(element, TEXT_SELECTORS);

    if (tagged !== null) {
        return cleanText(textOf(tagged));
    }

    const candidates = [...element.querySelectorAll('p, span, div, a')]
        .filter((candidate) => candidate.closest(PROFILE_LINK) === null)
        .filter((candidate) => candidate.querySelector(PROFILE_LINK) === null)
        .map((candidate) => cleanText(textOf(candidate)))
        .filter((text) => text.length > 0);

    return candidates.sort((a, b) => b.length - a.length).at(0) ?? '';
};

const isProfilePhoto = (image: Element): boolean => {
    if (image.closest(PROFILE_LINK) !== null) {
        return true;
    }

    if (
        image.closest(
            '.update-components-actor, .entity-result__universal-image, .ivm-image-view-model',
        ) !== null
    ) {
        return (
            image.closest(
                '.update-components-image, .entity-result__content-image',
            ) === null
        );
    }

    return false;
};

const media = (element: Element): CapturedMedia[] => {
    const images: CapturedMedia[] = [...element.querySelectorAll('img')]
        .filter((image) => !isProfilePhoto(image))
        .map((image) => ({
            type: 'image' as const,
            url: httpsUrl(image.getAttribute('src'), pageOrigin()),
            poster_url: null,
            alt: image.getAttribute('alt') ?? '',
        }))
        .filter((item) => item.url !== null);
    const video = element.querySelector('video');

    if (video === null) {
        return capMedia(images);
    }

    return capMedia([
        ...images,
        {
            type: 'video',
            url: null,
            poster_url: httpsUrl(video.getAttribute('poster'), pageOrigin()),
            alt: '',
        },
    ]);
};

const outermost = (elements: Element[]): Element[] =>
    elements.filter(
        (element) =>
            !elements.some(
                (other) => other !== element && other.contains(element),
            ),
    );

/** One card per post found by its links, in page order. */
const cardsByLink = (root: ParentNode): Element[] => {
    const seen = new Set<string>();
    const cards: Element[] = [];

    for (const link of postLinks(root)) {
        const urn = urnInLink(link.getAttribute('href')) as string;

        if (!seen.has(urn)) {
            seen.add(urn);
            cards.push(cardAround(link));
        }
    }

    return outermost(cards);
};

export const linkedinReader: Reader = {
    network: 'linkedin',
    postElements: (root) => {
        const tagged = outermost([...root.querySelectorAll(POST_SELECTOR)]);

        if (tagged.length > 0) {
            return tagged;
        }

        return cardsByLink(root);
    },
    readPost: (element): CapturedPost | null => {
        const urn = urnOf(element);

        if (urn === null) {
            return null;
        }

        return {
            network: 'linkedin',
            url: `https://www.linkedin.com/feed/update/${urn}/`,
            author_name: nameOf(element),
            author_handle: handleOf(element),
            text: textOfPost(element),
            posted_at: null,
            media: media(element),
        };
    },
};
