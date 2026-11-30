import { blank, filled } from '@/lib/helpers';
import type {
    CarouselDesign,
    CarouselPhoto,
    CarouselSlide,
    CarouselSlidePayload,
    CarouselTemplate,
    CarouselTheme,
} from '@/types/carousel';

/** A line this short that leads a paragraph reads as the slide's heading. */
const HEADING_LINE_MAX = 90;

let slideCounter = 0;

export const newSlide = (
    heading = '',
    body = '',
    photo: CarouselPhoto | null = null,
): CarouselSlide => {
    slideCounter += 1;

    return {
        key: `slide-${slideCounter}-${Date.now()}`,
        heading,
        body,
        image_id: photoId(photo),
        image_url: photoUrl(photo),
    };
};

const photoId = (photo: CarouselPhoto | null): string | null => {
    if (photo === null) {
        return null;
    }

    return photo.id;
};

const photoUrl = (photo: CarouselPhoto | null): string | null => {
    if (photo === null) {
        return null;
    }

    return photo.url;
};

/** The photo of an imported slide, when it has one. */
export const importedPhoto = (slide: {
    image_id: string | null;
    image_url: string | null;
}): CarouselPhoto | null => {
    if (!filled(slide.image_id) || !filled(slide.image_url)) {
        return null;
    }

    return { id: slide.image_id, url: slide.image_url };
};

const stripMarkdownHeading = (line: string): string =>
    line.replace(/^#{1,6}\s+/, '').trim();

/** The first sentence of a paragraph, for a heading when no line is short enough. */
const firstSentence = (text: string): { heading: string; rest: string } => {
    const match = /^(.+?[.!?])(\s+|$)([\s\S]*)$/.exec(text);

    if (match === null) {
        return { heading: text, rest: '' };
    }

    return { heading: match[1], rest: match[3].trim() };
};

const paragraphToSlide = (
    paragraph: string,
    headingMax: number,
): CarouselSlide => {
    const lines = paragraph
        .split('\n')
        .map((line) => line.trimEnd())
        .filter((line) => filled(line.trim()));
    const first = stripMarkdownHeading(lines[0]);

    if (lines.length === 1 && first.length <= headingMax) {
        return newSlide(first);
    }

    if (lines.length > 1 && first.length <= HEADING_LINE_MAX) {
        return newSlide(first.slice(0, headingMax), lines.slice(1).join('\n'));
    }

    const { heading, rest } = firstSentence(lines.join('\n'));

    if (heading.length > headingMax) {
        return newSlide(heading.slice(0, headingMax), lines.join('\n'));
    }

    return newSlide(heading, rest);
};

/**
 * Splits pasted text (a post, notes, an article) into slides: one per
 * paragraph, its short first line as the heading. Paragraphs past the
 * slide limit join the last slide, so nothing pasted is lost.
 */
export const splitIntoSlides = (
    text: string,
    maxSlides: number,
    headingMax: number,
): CarouselSlide[] => {
    const paragraphs = text
        .replace(/\r\n/g, '\n')
        .split(/\n\s*\n/)
        .map((paragraph) => paragraph.trim())
        .filter((paragraph) => filled(paragraph));

    if (blank(paragraphs)) {
        return [];
    }

    const slides = paragraphs
        .slice(0, maxSlides)
        .map((paragraph) => paragraphToSlide(paragraph, headingMax));
    const overflow = paragraphs.slice(maxSlides);

    if (filled(overflow)) {
        const last = slides[slides.length - 1];

        last.body = [last.body, ...overflow]
            .filter((part) => filled(part))
            .join('\n\n');
    }

    return slides;
};

export const defaultDesign = (theme: CarouselTheme): CarouselDesign => {
    return { layout: 'bold', size: 'portrait', theme: { ...theme } };
};

export const designOf = (template: CarouselTemplate): CarouselDesign => {
    return {
        layout: template.layout,
        size: template.size,
        theme: { ...template.theme },
    };
};

/** Slides as the server takes them, without the client-side keys. */
export const slidePayload = (
    slides: CarouselSlide[],
): CarouselSlidePayload[] => {
    return slides.map((slide) => ({
        heading: slide.heading,
        body: slide.body,
        image_id: slide.image_id,
    }));
};

/** Sample slides that show off a design in the template editor. */
export const sampleSlides = (): CarouselSlide[] => [
    newSlide(
        'I hired 20 engineers in a year. Here is what **actually** mattered',
        '',
    ),
    newSlide(
        'Speed beats perfect',
        'We lost three great candidates by taking **two weeks** to decide.\n\nNow every loop closes in 5 days.',
    ),
    newSlide(
        'What we screen for',
        '- Ownership over output\n- Writes clearly\n- Ships small, often',
    ),
];

/** Slide heights in pixels, mirroring App\Enums\Carousel\Size. */
export const SLIDE_WIDTH = 1080;

export const slideHeight = (design: CarouselDesign): number => {
    if (design.size === 'square') {
        return 1080;
    }

    if (design.size === 'story') {
        return 1920;
    }

    return 1350;
};

/** The preview document's padding and gap around slides (carousels/document.blade.php). */
export const PREVIEW_GUTTER = 48;
