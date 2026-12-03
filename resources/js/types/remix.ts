import type {
    FrameworkOption,
    Generation,
    Option,
    TargetPlatform,
} from '@/types/brand-brain';
import type { MediaItem } from '@/types/media';

/** Create > Remix (English only, DECISIONS.md 017). */
export type SourceNetwork =
    | 'x'
    | 'linkedin'
    | 'instagram'
    | 'threads'
    | 'facebook'
    | 'tiktok'
    | 'youtube'
    | 'bluesky'
    | 'mastodon'
    | 'pinterest'
    | 'web'
    | 'manual';

export type RemixMode = 'replicate' | 'own_take' | 'angle';

/** A post someone published, as read from a link, pasted or read from a screenshot. */
export interface SourcePost {
    network: SourceNetwork;
    url: string | null;
    author_name: string;
    author_handle: string;
    text: string;
    media_notes: string;
}

/** A source post's image or video, imported as a temporary upload. */
export interface SourceMediaItem extends MediaItem {
    /** `video` for a streamed video whose poster frame was imported as an image. */
    original_type: 'image' | 'video';
}

export interface ReadSourceResponse {
    source: SourcePost;
    has_text: boolean;
    media: SourceMediaItem[];
    media_count: number;
}

export interface RemixAngle {
    title: string;
    angle: string;
    hook: string;
    framework: string | null;
}

export interface AngleSuggestion {
    id: string;
    output: {
        why_it_works: string;
        angles: RemixAngle[];
    };
}

export interface ModeOption extends Option<RemixMode> {
    description: string;
}

export interface RemixOptions {
    objectives: Option[];
    platforms: Option<TargetPlatform>[];
    lengths: Option[];
    frameworks: FrameworkOption[];
    modes: ModeOption[];
    networks: Option<SourceNetwork>[];
}

export interface RemixBrand {
    id: string;
    name: string;
}

export interface RemixPageProps {
    unavailable: boolean;
    brands: RemixBrand[];
    can: { generate: boolean };
    options: RemixOptions;
    /** A post from Create > Saved to start from (`?saved=`). */
    savedItemId: string | null;
}

export type { Generation };
