import { IconPaperclip, IconRobot } from '@tabler/icons-vue';
import Claude from '@thesvg/vue/claude';
import Cursor from '@thesvg/vue/cursor';
import Gemini from '@thesvg/vue/gemini';
import Grok from '@thesvg/vue/grok';
import OpenaiChatgpt from '@thesvg/vue/openai-chatgpt';
import Openclaw from '@thesvg/vue/openclaw-moltbot-clawdbot';
import type { Component } from 'vue';

import type { ComingSoon } from '@/composables/useComingSoon';
import { blank } from '@/lib/helpers';
import { register } from '@/routes';
import { Platform, type PlatformValue } from '@/types/platform';

/**
 * The landing page's copy and demo scripts (English only, like the PostSensei features,
 * DECISIONS.md 017 and 028). Every claim is something the app does today: no testimonials,
 * user counts or prices. The demos show sample content, written as a user's own posts.
 */
/**
 * Every sign-up from the marketing pages takes the 7-day trial with a card (`ft7d`, founder
 * decision December 5, 2026), which is what makes "Start for $0" true: nothing is charged
 * before day 8. The offer row must exist in each environment's database.
 */
export const SIGNUP_OFFER = 'ft7d';

export const signupHref = (): string =>
    register.url({ query: { offer: SIGNUP_OFFER } });

export interface LandingSection {
    id: string;
    label: string;
}

export const LANDING_SECTIONS: LandingSection[] = [
    { id: 'brand-brain', label: 'Brand Brain' },
    { id: 'create', label: 'Create' },
    { id: 'publish', label: 'Publish' },
    { id: 'your-ai', label: 'Your AI' },
    { id: 'faq', label: 'FAQ' },
];

export interface LandingAgent {
    name: string;
    logo: Component;
    /** Classes for a one-color logo drawn in white by its package, so it follows the text color. */
    logoClass?: string;
}

/** The AIs the hero names and its demo switches between, one per pass. */
export const LANDING_AGENTS: LandingAgent[] = [
    { name: 'Claude', logo: Claude },
    { name: 'ChatGPT', logo: OpenaiChatgpt },
];

/**
 * The names the hero headline cycles through on its own clock: AI agents in general first,
 * then agents that connect to PostSensei over MCP. Paperclip has no logo of its own here, so
 * it shows a paperclip. OpenClaw uses the package's `openclaw-moltbot-clawdbot` artwork: its
 * `openclaw` file holds only a gradient and draws nothing.
 */
export const HERO_AGENTS: LandingAgent[] = [
    { name: 'AI agents', logo: IconRobot },
    { name: 'Claude', logo: Claude },
    { name: 'ChatGPT', logo: OpenaiChatgpt },
    { name: 'OpenClaw', logo: Openclaw },
    { name: 'Paperclip', logo: IconPaperclip },
    { name: 'Cursor', logo: Cursor },
    { name: 'Gemini', logo: Gemini },
    {
        name: 'Grok',
        logo: Grok,
        logoClass: 'text-foreground [&_path]:fill-current',
    },
];

/** How long each name stays in the hero headline. */
export const HERO_AGENT_INTERVAL_MS = 2200;

/** Network tiles floating around the hero, placed by `position`. */
export interface FloatingNetwork {
    platform: PlatformValue;
    position: string;
    delay: string;
}

export const FLOATING_NETWORKS: FloatingNetwork[] = [
    {
        platform: Platform.LinkedIn,
        position: 'left-[5%] top-[16%]',
        delay: '0s',
    },
    {
        platform: Platform.Instagram,
        position: 'left-[10%] top-[48%]',
        delay: '-2s',
    },
    {
        platform: Platform.YouTube,
        position: 'left-[4%] top-[76%]',
        delay: '-4s',
    },
    { platform: Platform.X, position: 'right-[6%] top-[14%]', delay: '-1s' },
    {
        platform: Platform.Threads,
        position: 'right-[11%] top-[46%]',
        delay: '-3s',
    },
    {
        platform: Platform.Bluesky,
        position: 'right-[5%] top-[74%]',
        delay: '-5s',
    },
];

export interface DemoPost {
    platform: PlatformValue;
    /** Column in the demo calendar, Monday first. */
    day: number;
    /** Row in the demo calendar: 0 morning, 1 midday, 2 afternoon. */
    slot: number;
    time: string;
    title: string;
}

export const DEMO_WEEKDAYS: string[] = [
    'Mon',
    'Tue',
    'Wed',
    'Thu',
    'Fri',
    'Sat',
    'Sun',
];

export const DEMO_SLOTS: string[] = ['9 AM', '12 PM', '3 PM'];

export const DEMO_REQUEST =
    "Plan next week from my notes: the onboarding call, our 18-month numbers and Friday's demo. Keep it in my voice.";

export const DEMO_TOOLS: string[] = [
    'Read your Brand Brain in PostSensei',
    'Read the LinkedIn, X and Threads playbooks',
];

export const DEMO_POSTS: DemoPost[] = [
    {
        platform: Platform.LinkedIn,
        day: 0,
        slot: 0,
        time: 'Mon 09:00',
        title: 'What one customer call taught me about onboarding',
    },
    {
        platform: Platform.Bluesky,
        day: 1,
        slot: 1,
        time: 'Tue 12:00',
        title: '18 months of building in public, in 6 posts',
    },
    {
        platform: Platform.Threads,
        day: 2,
        slot: 0,
        time: 'Wed 09:00',
        title: 'Post less, say more',
    },
    {
        platform: Platform.LinkedIn,
        day: 3,
        slot: 0,
        time: 'Thu 09:00',
        title: 'How we doubled revenue without growth hacks',
    },
    {
        platform: Platform.Instagram,
        day: 4,
        slot: 2,
        time: 'Fri 15:00',
        title: 'Behind the scenes of Friday demo day',
    },
];

export const DEMO_DONE =
    'Five posts, Monday to Friday, each written from your stories and facts and placed in an open slot.';

export interface Audience {
    name: string;
    description: string;
    tint: string;
    platforms: PlatformValue[];
}

export const AUDIENCES: Audience[] = [
    {
        name: 'Founders',
        description:
            'Build in public between meetings. Your AI turns notes into posts that sound like you.',
        tint: 'bg-landing-lime',
        platforms: [Platform.LinkedIn, Platform.X],
    },
    {
        name: 'Creators',
        description:
            'One idea, every network, each in its own format. Reels go out everywhere on their own.',
        tint: 'bg-landing-sand',
        platforms: [Platform.Instagram, Platform.TikTok, Platform.YouTube],
    },
    {
        name: 'Consultants and coaches',
        description:
            'Turn client lessons into posts, grounded in what you have actually done.',
        tint: 'bg-landing-sky',
        platforms: [Platform.LinkedIn, Platform.Threads],
    },
    {
        name: 'Small teams',
        description:
            'A workspace per brand, and nothing goes out until someone approves it.',
        tint: 'bg-landing-sage',
        platforms: [Platform.Facebook, Platform.Pinterest, Platform.LinkedIn],
    },
];

export interface AccordionItem {
    title: string;
    body: string;
    /** Builds the body from the coming-soon list, so it names only networks that work today. */
    bodyFor?: (comingSoon: ComingSoon) => string;
}

/** The body to show: built from the coming-soon list when the item has a builder. */
export const accordionBody = (
    item: AccordionItem,
    comingSoon: ComingSoon,
): string => {
    if (item.bodyFor === undefined) {
        return item.body;
    }

    return item.bodyFor(comingSoon);
};

const THREAD_NETWORKS: PlatformValue[] = [
    Platform.X,
    Platform.Bluesky,
    Platform.Mastodon,
];

const POLL_NETWORKS: PlatformValue[] = [
    Platform.X,
    Platform.Mastodon,
    Platform.Threads,
];

const INBOX_NETWORKS: PlatformValue[] = [
    Platform.X,
    Platform.Threads,
    Platform.Bluesky,
    Platform.Mastodon,
    Platform.Facebook,
    Platform.Instagram,
];

export const BRAND_BRAIN_ITEMS: AccordionItem[] = [
    {
        title: 'Your voice, learned',
        body: "How you sound, the words you use and the ones you never would. Every draft, yours or your AI's, starts here.",
    },
    {
        title: 'Stories and facts, never invented',
        body: 'Your experiences and results are the only ones it uses. Anything new stays unverified until you confirm it.',
    },
    {
        title: 'Private stays private',
        body: 'Mark an entry private and it is never sent to an AI. You decide what your writing can draw on.',
    },
];

export type BrandEntryStatus = 'confirmed' | 'unverified' | 'private' | 'none';

export interface BrandEntry {
    kind: string;
    text: string;
    status: BrandEntryStatus;
    /** The accordion item this entry illustrates. */
    item: number;
}

export const BRAND_ENTRIES: BrandEntry[] = [
    {
        kind: 'Voice',
        text: 'Short sentences. Plain words. No hype.',
        status: 'none',
        item: 0,
    },
    {
        kind: 'Rule',
        text: 'Never say "game-changer" or "synergy".',
        status: 'none',
        item: 0,
    },
    {
        kind: 'Story',
        text: 'Left a stable job in 2021 to start a two-person studio.',
        status: 'confirmed',
        item: 1,
    },
    {
        kind: 'Fact',
        text: 'Doubled revenue in 18 months.',
        status: 'confirmed',
        item: 1,
    },
    {
        kind: 'Fact',
        text: 'Spoke at a product conference in Berlin.',
        status: 'unverified',
        item: 1,
    },
    {
        kind: 'Story',
        text: 'The month we almost shut down.',
        status: 'private',
        item: 2,
    },
];

export const COMPOSER_ITEMS: AccordionItem[] = [
    {
        title: 'Every network in its own format',
        body: 'One idea becomes a long LinkedIn post, a Bluesky thread and a short Threads post. Your AI can write each version for you.',
    },
    {
        title: 'Threads, polls and first comments',
        body: 'Threads on X, Bluesky and Mastodon, polls on X, Mastodon and Threads, and a first comment on LinkedIn.',
        bodyFor: (comingSoon) =>
            `Threads on ${comingSoon.availableNames(THREAD_NETWORKS)}, polls on ${comingSoon.availableNames(POLL_NETWORKS)}, and a first comment on LinkedIn.`,
    },
    {
        title: 'Approval before publishing',
        body: 'Teammates draft. Nothing is published until someone who can approve says yes.',
    },
];

export interface NetworkVersion {
    platform: PlatformValue;
    label: string;
    text: string;
}

export const COMPOSER_SOURCE =
    'A customer told me our onboarding felt "like a friend set it up". That line is worth more than any metric we track.';

export const COMPOSER_VERSIONS: NetworkVersion[] = [
    {
        platform: Platform.LinkedIn,
        label: 'LinkedIn post',
        text: 'A customer told me today our onboarding felt "like a friend set it up." We used to measure activation. Now we also ask: did it feel human?',
    },
    {
        platform: Platform.Bluesky,
        label: 'Bluesky thread, 1 of 3',
        text: 'The best onboarding feedback I ever got was 7 words long. 🧵',
    },
    {
        platform: Platform.Threads,
        label: 'Threads post',
        text: '"Like a friend set it up." Best compliment our product ever got.',
    },
];

export const REMIX_ITEMS: AccordionItem[] = [
    {
        title: 'Save posts as you scroll',
        body: 'The Chrome extension saves the posts you choose from LinkedIn, X, Instagram and Threads, only when you click.',
    },
    {
        title: 'Remix them into your own',
        body: 'Pick a saved post, add your take and get a draft with your experience in it, never a copy of theirs.',
    },
    {
        title: 'Twelve proven structures',
        body: 'Write to AIDA, PAS, Before-After-Bridge, STAR and eight more when you want a shape to follow.',
    },
];

export interface SavedSample {
    platform: PlatformValue;
    author: string;
    text: string;
}

export const SAVED_SAMPLES: SavedSample[] = [
    {
        platform: Platform.LinkedIn,
        author: 'A founder you follow',
        text: 'Most founders post too much. Post less, say more.',
    },
    {
        platform: Platform.X,
        author: 'A designer you follow',
        text: 'Your first 100 customers are a design team you never hired.',
    },
    {
        platform: Platform.Threads,
        author: 'A writer you follow',
        text: 'Write the post you wish someone had sent you a year ago.',
    },
];

export const REMIX_DRAFT =
    'I posted every day for a year and grew slower than the months I posted twice a week. The weeks I had something to say were the weeks that worked.';

export const FRAMEWORKS: string[] = [
    'AIDA',
    'PAS',
    'Before-After-Bridge',
    'STAR',
    'FAB',
    'HERO',
    'SCQA',
    'HEAR',
    'PREP',
    'CARS',
    'QUEST',
    'SDS',
];

export interface CarouselSlide {
    title: string;
    body: string;
}

export const CAROUSEL_SLIDES: CarouselSlide[] = [
    { title: 'How we doubled revenue', body: 'without a single growth hack' },
    { title: 'Answer every email', body: 'the same day, even on Sundays' },
    { title: 'Ship on Fridays', body: 'and show it to customers live' },
    { title: 'Post less', body: 'only when you have something to say' },
];

export const CAROUSEL_POINTS: string[] = [
    'Turn a thread or your own text into slides',
    'A PDF for LinkedIn, images for Instagram, Threads and X',
    'Your colors, your photo and your handle on every slide',
];

export const CALENDAR_ITEMS: AccordionItem[] = [
    {
        title: 'Calendar and queue',
        body: "Plan by date, or drop posts into each channel's posting times and let the queue fill them.",
    },
    {
        title: 'Repurpose on autopilot',
        body: 'Post a reel, video or story on Instagram or Facebook and it goes out to your other channels on its own.',
    },
    {
        title: 'One inbox for replies',
        body: 'Read and answer comments and replies from X, Threads, Bluesky, Mastodon, Facebook and Instagram in one place.',
        bodyFor: (comingSoon) =>
            `Read and answer comments and replies from ${comingSoon.availableNames(INBOX_NETWORKS)} in one place.`,
    },
];

export interface CalendarChip {
    platform: PlatformValue;
    day: number;
    row: number;
    time: string;
    media: boolean;
    /** The accordion item this chip illustrates (repurposed posts light up together). */
    item: number;
}

export const CALENDAR_CHIPS: CalendarChip[] = [
    {
        platform: Platform.LinkedIn,
        day: 0,
        row: 0,
        time: '09:00',
        media: false,
        item: 0,
    },
    {
        platform: Platform.Instagram,
        day: 0,
        row: 2,
        time: '15:00',
        media: true,
        item: 1,
    },
    {
        platform: Platform.Facebook,
        day: 0,
        row: 3,
        time: '15:05',
        media: true,
        item: 1,
    },
    {
        platform: Platform.Bluesky,
        day: 1,
        row: 1,
        time: '12:00',
        media: false,
        item: 0,
    },
    {
        platform: Platform.Threads,
        day: 2,
        row: 0,
        time: '09:00',
        media: false,
        item: 2,
    },
    {
        platform: Platform.Instagram,
        day: 2,
        row: 2,
        time: '16:00',
        media: true,
        item: 1,
    },
    {
        platform: Platform.LinkedIn,
        day: 3,
        row: 0,
        time: '09:00',
        media: true,
        item: 0,
    },
    {
        platform: Platform.Bluesky,
        day: 3,
        row: 1,
        time: '12:30',
        media: false,
        item: 2,
    },
    {
        platform: Platform.Mastodon,
        day: 4,
        row: 1,
        time: '11:00',
        media: false,
        item: 2,
    },
    {
        platform: Platform.Facebook,
        day: 5,
        row: 0,
        time: '10:00',
        media: true,
        item: 1,
    },
];

export const CALENDAR_ROWS: string[] = ['9 AM', '12 PM', '3 PM', ''];

export const INSIGHTS_POINTS: string[] = [
    'Followers, reach and engagement for every network in one report',
    'Your top posts, and the change from the period before',
    'Ask your AI what worked, and it plans the next week from it',
];

export interface InsightStat {
    label: string;
    value: string;
    change: string;
}

/** Sample numbers for the insights mock. */
export const INSIGHT_STATS: InsightStat[] = [
    { label: 'Followers', value: '12.4K', change: '+842' },
    { label: 'Impressions', value: '318K', change: '+27%' },
    { label: 'Engagement', value: '4.6%', change: '+0.9 pt' },
];

/** Points of the insights chart, 0 to 100, left to right. */
export const INSIGHT_SERIES: number[] = [
    22, 28, 25, 34, 31, 40, 38, 47, 52, 49, 60, 66, 63, 74,
];

export const NETWORKS: PlatformValue[] = [
    Platform.LinkedIn,
    Platform.X,
    Platform.Threads,
    Platform.Instagram,
    Platform.Facebook,
    Platform.TikTok,
    Platform.YouTube,
    Platform.Bluesky,
    Platform.Mastodon,
    Platform.Pinterest,
    Platform.Telegram,
    Platform.Discord,
];

/** MCP tools a connected AI calls, by their real names. */
export const AI_TOOLS: string[] = [
    'get-brand-context-tool',
    'get-platform-playbook-tool',
    'create-posts-tool',
    'list-saved-items-tool',
    'get-analytics-report-tool',
    'add-brand-entry-tool',
];

export interface AssistantStep {
    name: string;
    description: string;
}

/** Connecting an AI is a real sequence, so these steps are numbered on the page. */
export const ASSISTANT_STEPS: AssistantStep[] = [
    {
        name: 'Connect',
        description:
            'Add PostSensei to Claude, ChatGPT or any app that speaks MCP. It takes a minute.',
    },
    {
        name: 'Ask',
        description:
            'Ask for a week of posts, a remix of something you saved, or what worked last month.',
    },
    {
        name: 'Approve',
        description:
            'Your AI writes from your Brand Brain and schedules. You see every post before it goes out.',
    },
];

export interface FaqEntry {
    question: string;
    /** The answer, or what is shown while the coming-soon list is unknown when `answerFor` is set. */
    answer: string;
    /** Builds the answer from the coming-soon list, so it stays true as each network ships. */
    answerFor?: (comingSoon: ComingSoon) => string;
}

/** The answer to show: built from the coming-soon list when the entry has a builder. */
export const faqAnswer = (entry: FaqEntry, comingSoon: ComingSoon): string => {
    if (entry.answerFor === undefined) {
        return entry.answer;
    }

    return entry.answerFor(comingSoon);
};

/** Names of the networks of the list that work today, ending with " today" when some are still coming. */
const todayClause = (
    platforms: PlatformValue[],
    comingSoon: ComingSoon,
): string => {
    const available = comingSoon.availableNames(platforms);

    if (blank(comingSoon.comingSoonNames(platforms))) {
        return available;
    }

    return `${available} today`;
};

/** "X is coming soon." or "X and Y are coming soon." for the list's networks still coming, or nothing. */
const comingSoonSentence = (
    platforms: PlatformValue[],
    comingSoon: ComingSoon,
): string[] => {
    const soon = comingSoon.comingSoonOf(platforms);

    if (blank(soon)) {
        return [];
    }

    if (soon.length === 1) {
        return [`${comingSoon.comingSoonNames(soon)} is coming soon.`];
    }

    return [`${comingSoon.comingSoonNames(soon)} are coming soon.`];
};

/** The networks PostSensei publishes to today, then the ones still coming (`Platform::comingSoon()`). */
export const networksAnswer = (comingSoon: ComingSoon): string => {
    const sentences = [
        `${todayClause(NETWORKS, comingSoon)}.`,
        ...comingSoonSentence(NETWORKS, comingSoon),
    ];

    if (comingSoon.isComingSoon(Platform.LinkedInPage)) {
        sentences.push('LinkedIn Company Pages are coming soon too.');
    }

    return sentences.join(' ');
};

/** One sentence listing the given networks that work today, then the ones still coming. */
export const networkListAnswer = (
    platforms: PlatformValue[],
    comingSoon: ComingSoon,
    lead: string,
): string =>
    [
        `${lead} ${todayClause(platforms, comingSoon)}.`,
        ...comingSoonSentence(platforms, comingSoon),
    ].join(' ');

export const FAQ: FaqEntry[] = [
    {
        question: 'What is PostSensei?',
        answer: 'A place to run your personal brand: it keeps what is true about you in a Brand Brain, helps you turn ideas and saved posts into your own posts, and schedules and publishes them across your networks.',
    },
    {
        question: 'How does it work with Claude or ChatGPT?',
        answer: "You add PostSensei to your AI as a connector (MCP). Your AI can then read your Brand Brain and each network's playbook, write posts in your voice and schedule them, all from the conversation.",
    },
    {
        question: 'Do I need Claude or ChatGPT?',
        answer: 'No. You can write, remix, plan and publish in PostSensei on its own. Connecting your AI lets it do the same work for you in a conversation.',
    },
    {
        question: 'Will it make things up about me?',
        answer: 'Drafts are written from your Brand Brain. A story or result your AI picks up from a chat is saved as unverified until you confirm it, and entries you mark private are never sent to an AI.',
    },
    {
        question: 'Is my content used to train AI models?',
        answer: 'No. PostSensei does not use your posts or your Brand Brain to train AI models.',
    },
    {
        question: 'Which networks can I publish to?',
        answer: 'LinkedIn, X, Threads, Instagram, Facebook, TikTok, YouTube, Bluesky, Mastodon, Pinterest, Telegram and Discord.',
        answerFor: networksAnswer,
    },
    {
        question: 'What does the Chrome extension do?',
        answer: 'It saves the posts you choose from LinkedIn, X, Instagram and Threads to Saved. It only reads a page when you click, and saves at most 100 posts per network a day.',
    },
];
