import type { Option } from '@/types/brand-brain';
import type { SourceNetwork } from '@/types/remix';

/** Create > Saved (English only, DECISIONS.md 017 and 027). */
export interface SavedMedia {
    type: 'image' | 'video';
    url: string | null;
    poster_url: string | null;
    alt: string;
}

export interface SavedItem {
    id: string;
    network: SourceNetwork;
    network_label: string;
    url: string;
    /** The network's official embed of the post ("View original"), when it has one. */
    embed_url: string | null;
    author_name: string;
    author_handle: string;
    text: string;
    media: SavedMedia[];
    posted_at: string | null;
    saved_at: string;
    captured_via: 'extension' | 'link' | 'api';
    idea_id: string | null;
}

export interface SavedItemsScroll {
    data: SavedItem[];
    meta: { hasNextPage: boolean };
}

export interface SavedPageProps {
    items: SavedItemsScroll;
    hasData: boolean;
    filters: { network: SourceNetwork | null; search: string | null };
    networks: Option<SourceNetwork>[];
    canRemix: boolean;
}
