export type CarouselLayout = 'bold' | 'minimal' | 'editorial' | 'tweet';
export type CarouselSize = 'portrait' | 'square' | 'story';
export type CarouselFont = 'sans' | 'serif' | 'rounded' | 'mono';
export type CarouselFormat = 'pdf' | 'images';

export interface CarouselTheme {
    background: string;
    text: string;
    accent: string;
    font: CarouselFont;
    author_name: string;
    author_handle: string;
    show_author: boolean;
    show_page_numbers: boolean;
    show_swipe_hint: boolean;
    /** The author's profile photo, a workspace image id ('' for the initials disc). */
    author_avatar_id: string;
    author_verified: boolean;
}

export interface CarouselDesign {
    layout: CarouselLayout;
    size: CarouselSize;
    theme: CarouselTheme;
}

export interface CarouselTemplate extends CarouselDesign {
    id: string;
    name: string;
    updated_at: string | null;
}

export interface CarouselSlide {
    /** Client-side key so a reordered list keeps each editor's state. */
    key: string;
    heading: string;
    body: string;
    /** A workspace image drawn on the slide, and its URL for the editor's thumbnail. */
    image_id: string | null;
    image_url: string | null;
}

/** A photo uploaded for a slide (CarouselPhotoController). */
export interface CarouselPhoto {
    id: string;
    url: string;
}

/** A slide as the server takes it. */
export interface CarouselSlidePayload {
    heading: string;
    body: string;
    image_id: string | null;
}

export interface CarouselOption<T extends string> {
    value: T;
    label: string;
    description?: string;
}

export interface CarouselLimits {
    minSlides: number;
    maxSlides: number;
    headingMax: number;
    bodyMax: number;
}

export type CarouselPresetName =
    | 'dark'
    | 'light'
    | 'tweet_dark'
    | 'tweet_light';

/** A built-in design offered next to the templates (App\Enums\Carousel\Preset). */
export interface CarouselPreset {
    value: CarouselPresetName;
    label: string;
    design: CarouselDesign;
}

export interface CarouselsPageProps {
    templates: CarouselTemplate[];
    presets: CarouselPreset[];
    defaultTheme: CarouselTheme;
    options: {
        layouts: CarouselOption<CarouselLayout>[];
        sizes: CarouselOption<CarouselSize>[];
        fonts: CarouselOption<CarouselFont>[];
        formats: CarouselOption<CarouselFormat>[];
    };
    limits: CarouselLimits;
}

export type CarouselThreadSource = 'x' | 'threads';

/** The thread an import read, mirroring CarouselImportController. */
export interface ImportedThread {
    source: CarouselThreadSource;
    author_name: string;
    author_handle: string;
    /** The author's profile photo, copied into a workspace upload, or null. */
    author_avatar_id: string | null;
    author_avatar_url: string | null;
    author_verified: boolean;
    url: string;
    post_count: number;
}

export interface CarouselThreadImportResult {
    thread: ImportedThread;
    slides: (CarouselSlidePayload & { image_url: string | null })[];
    caption: string;
    notice: string | null;
}

/** Whose name signs an imported thread's slides. */
export type CarouselCredit = 'author' | 'template';
