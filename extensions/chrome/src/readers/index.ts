import { instagramReader } from '@/readers/instagram';
import { linkedinReader } from '@/readers/linkedin';
import { threadsReader } from '@/readers/threads';
import { xReader } from '@/readers/x';
import type { CapturedPost, Reader } from '@/types';

/** Which reader a page uses, by its host. */
const READERS: { hosts: string[]; reader: Reader }[] = [
    { hosts: ['x.com', 'twitter.com'], reader: xReader },
    { hosts: ['linkedin.com'], reader: linkedinReader },
    { hosts: ['instagram.com'], reader: instagramReader },
    { hosts: ['threads.com', 'threads.net'], reader: threadsReader },
];

const matchesHost = (hostname: string, host: string): boolean => {
    if (hostname === host) {
        return true;
    }

    return hostname.endsWith(`.${host}`);
};

export const readerFor = (hostname: string): Reader | null => {
    const entry = READERS.find((candidate) =>
        candidate.hosts.some((host) => matchesHost(hostname, host)),
    );

    if (entry === undefined) {
        return null;
    }

    return entry.reader;
};

/** Every post currently on the page, once each. */
export const readAll = (reader: Reader, root: ParentNode): CapturedPost[] => {
    const posts = reader
        .postElements(root)
        .map((element) => reader.readPost(element))
        .filter((post) => post !== null);
    const seen = new Set<string>();

    return posts.filter((post) => {
        if (seen.has(post.url)) {
            return false;
        }

        seen.add(post.url);

        return true;
    });
};
