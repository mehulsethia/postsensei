/** A post read from the page, in the shape `POST /api/saved-items` takes. Everything in it is untrusted. */
export type CapturedNetwork = 'x' | 'linkedin' | 'instagram' | 'threads';

export interface CapturedMedia {
    type: 'image' | 'video';
    url: string | null;
    poster_url: string | null;
    alt: string;
}

export interface CapturedPost {
    network: CapturedNetwork;
    url: string;
    author_name: string;
    author_handle: string;
    text: string;
    posted_at: string | null;
    media: CapturedMedia[];
}

/** Reads one network's markup: which elements are posts, and what one post holds. */
export interface Reader {
    network: CapturedNetwork;
    postElements: (root: ParentNode) => Element[];
    readPost: (element: Element) => CapturedPost | null;
}

export interface SaveResult {
    ok: true;
    created: number;
    /** Posts already in Saved, `updated` of them changed by this save. */
    duplicates: number;
    updated: number;
    /** Posts not sent because today's limit for their network was reached (`DAILY_LIMIT`). */
    held: number;
}

export interface SaveFailure {
    ok: false;
    error: string;
}

export type SaveResponse = SaveResult | SaveFailure;

export type ExtensionMessage =
    | { kind: 'save'; posts: CapturedPost[] }
    | { kind: 'import' }
    | { kind: 'import-all' }
    | { kind: 'count' };

export interface Settings {
    appUrl: string;
    apiKey: string;
}

/** The page tools a user turns on in the settings, each behind its warning. Both start off. */
export interface Features {
    saveButtons: boolean;
    importAll: boolean;
}
