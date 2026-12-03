import type { CapturedMedia } from '@/types';

/** Limits the server applies too; trimming here keeps a request small. */
export const MAX_TEXT = 10000;
export const MAX_IMAGES = 4;

/** Visible text of an element, line breaks kept, nothing parsed as markup. */
export const textOf = (element: Element | null): string => {
    if (element === null) {
        return '';
    }

    const html = element as HTMLElement;
    const text = html.innerText ?? element.textContent ?? '';

    return text.trim().slice(0, MAX_TEXT);
};

export const first = (
    root: ParentNode,
    selectors: string[],
): Element | null => {
    for (const selector of selectors) {
        const found = root.querySelector(selector);

        if (found !== null) {
            return found;
        }
    }

    return null;
};

/** An absolute https link, or null: the server takes nothing else. */
export const httpsUrl = (
    value: string | null | undefined,
    base: string,
): string | null => {
    if (value === null || value === undefined || value === '') {
        return null;
    }

    try {
        const url = new URL(value, base);

        if (url.protocol !== 'https:') {
            return null;
        }

        return url.toString();
    } catch {
        return null;
    }
};

export const unique = <T>(values: T[]): T[] => [...new Set(values)];

/** Images first, at most four, then one video: what the server keeps. */
export const capMedia = (media: CapturedMedia[]): CapturedMedia[] => {
    const images = media
        .filter((item) => item.type === 'image')
        .slice(0, MAX_IMAGES);
    const video = media.find((item) => item.type === 'video');

    if (video === undefined) {
        return images;
    }

    return [...images, video];
};

export const datetimeOf = (root: ParentNode): string | null => {
    const time = root.querySelector('time[datetime]');

    if (time === null) {
        return null;
    }

    return time.getAttribute('datetime');
};

export const pageOrigin = (): string => {
    if (typeof location === 'undefined') {
        return 'https://example.com';
    }

    return location.origin;
};
