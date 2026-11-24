export type CarouselLayout = 'bold' | 'minimal' | 'editorial';
export type CarouselSize = 'portrait' | 'square';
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

export interface CarouselsPageProps {
    templates: CarouselTemplate[];
    defaultTheme: CarouselTheme;
    options: {
        layouts: CarouselOption<CarouselLayout>[];
        sizes: CarouselOption<CarouselSize>[];
        fonts: CarouselOption<CarouselFont>[];
        formats: CarouselOption<CarouselFormat>[];
    };
    limits: CarouselLimits;
}
