import type { FaqEntry } from '@/lib/landing';
import { Platform, type PlatformValue } from '@/types/platform';

/**
 * The social network pages at `/channels` and `/channels/{slug}` (English only, like the
 * landing page, DECISIONS.md 017 and 028). Every format, limit and metric here is what the
 * app does today: limits come from `ContentType` and `Platform`, metrics from each network's
 * analytics collector. The slugs mirror `App\Enums\Landing\NetworkPage` (`NetworkPagesTest`).
 * Panels and previews show sample content, written as a user's own posts.
 */
export type NetworkSlug =
    | 'instagram'
    | 'facebook'
    | 'linkedin'
    | 'x'
    | 'youtube'
    | 'tiktok'
    | 'threads'
    | 'bluesky'
    | 'mastodon'
    | 'pinterest'
    | 'discord'
    | 'telegram'
    | 'google-business-profile';

export type NetworkGroup =
    | 'video'
    | 'photos'
    | 'conversation'
    | 'professional'
    | 'communities';

export interface NetworkGroupInfo {
    key: NetworkGroup;
    title: string;
}

/** The index page's groups, in order. */
export const NETWORK_GROUPS: NetworkGroupInfo[] = [
    { key: 'professional', title: 'Professional and local' },
    { key: 'conversation', title: 'Text and conversation' },
    { key: 'photos', title: 'Photos and Reels' },
    { key: 'video', title: 'Video' },
    { key: 'communities', title: 'Communities' },
];

/** One row of a settings panel mock: what the composer shows for this network. */
export interface NetworkPanelRow {
    label: string;
    value: string;
}

export interface NetworkFeature {
    heading: string;
    body: string;
    points: string[];
    panelTitle: string;
    panel: NetworkPanelRow[];
}

export interface MarketingNetwork {
    slug: NetworkSlug;
    name: string;
    platform: PlatformValue;
    tagline: string;
    group: NetworkGroup;
    /** The post types PostSensei publishes there. */
    formats: string[];
    /** The page's `<title>`. */
    title: string;
    headline: string;
    intro: string;
    /** The sample post in the hero preview. */
    sample: string;
    features: NetworkFeature[];
    /** The metrics PostSensei reads there, or null for a network without analytics. */
    metrics: string[] | null;
    /** Whether new Instagram or Facebook Reels can be sent here on their own. */
    repurpose: boolean;
    faq: FaqEntry[];
}

const OFFICIAL_API = (name: string): FaqEntry => ({
    question: `Can ${name} ban my account for using PostSensei?`,
    answer: `No. PostSensei publishes through ${name}'s official API and follows its rules, the same way ${name}'s own partner tools do.`,
});

export const MARKETING_NETWORKS: MarketingNetwork[] = [
    {
        slug: 'linkedin',
        name: 'LinkedIn',
        platform: Platform.LinkedIn,
        tagline: 'Personal profiles and company pages',
        group: 'professional',
        formats: ['Post', 'Document', 'First comment'],
        title: 'LinkedIn scheduler for profiles and Pages',
        headline: 'Schedule LinkedIn posts in your own voice, with your AI.',
        intro: 'Plan posts with photos, a video or a PDF for your profile and the Company Pages you manage. Your AI writes them from your Brand Brain, and PostSensei publishes them on time.',
        sample: 'A customer told me today our onboarding felt "like a friend set it up." We used to measure activation. Now we also ask: did it feel human?',
        features: [
            {
                heading: 'Schedule LinkedIn document posts from a PDF',
                body: 'Attach a PDF, give it a title, and LinkedIn shows it as a document people flip through. PostSensei publishes it at the time you pick.',
                points: [
                    'One PDF document per post',
                    'A title for every document',
                    'A preview of how LinkedIn will show it',
                ],
                panelTitle: 'LinkedIn document',
                panel: [
                    { label: 'File', value: '18-month-numbers.pdf' },
                    { label: 'Title', value: 'What 18 months taught us' },
                    { label: 'Publish', value: 'Thu 09:00' },
                ],
            },
            {
                heading: 'Add a first comment to every post',
                body: 'Put the link or the extra detail in a first comment. PostSensei posts it from the same profile or Page right after the post goes live.',
                points: [
                    'Posted right after the post',
                    'From the same profile or Page',
                    'Shown under the post in the preview',
                ],
                panelTitle: 'First comment',
                panel: [
                    {
                        label: 'Post',
                        value: 'What one customer call taught me',
                    },
                    {
                        label: 'Comment',
                        value: 'The full write-up is on my blog.',
                    },
                    { label: 'Posted', value: 'Right after the post' },
                ],
            },
            {
                heading: 'Alt text on every photo',
                body: 'Describe each image for people who use a screen reader. Write it yourself, or let AI write it and adjust.',
                points: [
                    'A description for every photo',
                    'Written with AI in one click',
                    'Up to 10 photos per post',
                ],
                panelTitle: 'Alt text',
                panel: [
                    { label: 'Photo 1', value: 'Our team at the Friday demo' },
                    { label: 'Photo 2', value: 'A whiteboard with the plan' },
                ],
            },
        ],
        metrics: null,
        repurpose: true,
        faq: [
            {
                question: 'Can I post to my profile and to Company Pages?',
                answer: 'Yes. Connect your profile and the Company Pages you manage, and schedule to each one, from PostSensei or from your AI.',
            },
            {
                question: 'What can a LinkedIn post carry?',
                answer: 'Text up to 3,000 characters with up to 10 photos, a video up to 10 minutes, or one PDF document. Every photo can have alt text.',
            },
            {
                question: 'Can I add a first comment?',
                answer: 'Yes. Add one comment to the post and PostSensei publishes it from the same profile or Page right after the post.',
            },
            {
                question: 'Does PostSensei show LinkedIn analytics?',
                answer: 'Not yet. LinkedIn posts are published and tracked on your calendar, but their numbers stay in LinkedIn for now.',
            },
            OFFICIAL_API('LinkedIn'),
        ],
    },
    {
        slug: 'x',
        name: 'X (Twitter)',
        platform: Platform.X,
        tagline: 'Schedule posts, threads and polls',
        group: 'conversation',
        formats: ['Post', 'Thread', 'Poll'],
        title: 'X (Twitter) scheduler for posts, threads and polls',
        headline: 'Schedule posts, threads and polls on X, with your AI.',
        intro: 'Plan single posts, whole threads and polls, preview them, and let PostSensei or your AI publish them to X on time.',
        sample: 'The best onboarding feedback I ever got was 7 words long. 🧵',
        features: [
            {
                heading: 'Write and schedule whole threads in one place',
                body: 'Write the first post and every reply in order. PostSensei publishes them as one thread, and picks up where it stopped if X refuses a reply.',
                points: [
                    'A first post and up to 24 replies',
                    '280 characters per post, or 25,000 with long posts',
                    'Up to 4 photos or a video per post',
                ],
                panelTitle: 'X thread',
                panel: [
                    { label: 'Post 1', value: 'The best onboarding feedback…' },
                    { label: 'Post 2', value: 'It came from a customer call…' },
                    { label: 'Post 3', value: 'Here is what we changed…' },
                ],
            },
            {
                heading: 'Schedule X polls',
                body: 'Ask your followers before a launch. Any post of a thread can be a poll.',
                points: [
                    '2 to 4 choices of up to 25 characters',
                    'Voting from 5 minutes to 7 days',
                    'Results read back into PostSensei',
                ],
                panelTitle: 'X poll',
                panel: [
                    { label: 'Question', value: 'What should we build next?' },
                    { label: 'Choices', value: 'Teams · Mobile · API' },
                    { label: 'Length', value: '1 day' },
                ],
            },
            {
                heading: 'Alt text on every photo',
                body: 'Describe each image for people who use a screen reader. Write it yourself, or let AI write it and adjust.',
                points: [
                    'A description for every photo',
                    'Written with AI in one click',
                    'Shown in the preview before you post',
                ],
                panelTitle: 'Alt text',
                panel: [
                    { label: 'Photo 1', value: 'The new dashboard, dark mode' },
                ],
            },
        ],
        metrics: [
            'Impressions',
            'Likes',
            'Reposts',
            'Replies',
            'Quotes',
            'Bookmarks',
            'Link clicks',
        ],
        repurpose: false,
        faq: [
            {
                question: 'Can I schedule whole threads?',
                answer: 'Yes. A thread is a first post and up to 24 replies, published in order.',
            },
            {
                question: 'How long can a post be?',
                answer: '280 characters, or 25,000 if your account has long posts. PostSensei reads your account to know which.',
            },
            {
                question: 'What media can a post carry?',
                answer: 'Up to 4 photos, or a video up to 20 minutes.',
            },
            {
                question: 'Can I schedule polls?',
                answer: 'Yes. 2 to 4 choices of up to 25 characters each, with voting from 5 minutes to 7 days.',
            },
            OFFICIAL_API('X'),
        ],
    },
    {
        slug: 'threads',
        name: 'Threads',
        platform: Platform.Threads,
        tagline: 'Schedule posts, ghost posts and polls',
        group: 'conversation',
        formats: ['Post', 'Ghost post', 'Poll'],
        title: 'Threads scheduler for posts, ghost posts and polls',
        headline:
            'Schedule posts, ghost posts and polls on Threads, with your AI.',
        intro: 'Plan posts, ghost posts and polls, preview them, and let PostSensei or your AI publish them to Threads on time.',
        sample: '"Like a friend set it up." Best compliment our product ever got.',
        features: [
            {
                heading: 'Schedule Threads posts and ghost posts',
                body: 'Write a post with photos or videos, or a ghost post: text only, archived after 24 hours.',
                points: [
                    'Up to 500 characters per post',
                    'Up to 10 photos or videos',
                    'Ghost posts that disappear after a day',
                ],
                panelTitle: 'Threads post',
                panel: [
                    { label: 'Type', value: 'Ghost post' },
                    { label: 'Text', value: 'Shipping something small today.' },
                    { label: 'Archived', value: 'After 24 hours' },
                ],
            },
            {
                heading: 'Schedule Threads polls',
                body: 'Ask a quick question with up to four choices. Threads sets how long the vote stays open.',
                points: [
                    '2 to 4 choices of up to 25 characters',
                    'Published as a text post',
                    'Results read back into PostSensei',
                ],
                panelTitle: 'Threads poll',
                panel: [
                    { label: 'Question', value: 'Morning or night writer?' },
                    { label: 'Choices', value: 'Morning · Night' },
                ],
            },
        ],
        metrics: ['Views', 'Likes', 'Replies', 'Reposts', 'Quotes'],
        repurpose: true,
        faq: [
            {
                question: 'What can a Threads post carry?',
                answer: 'Up to 500 characters with up to 10 photos or videos.',
            },
            {
                question: 'What is a ghost post?',
                answer: 'A text-only post that Threads archives after 24 hours.',
            },
            {
                question: 'Can I schedule polls?',
                answer: 'Yes. 2 to 4 choices of up to 25 characters each. Threads decides how long voting lasts.',
            },
            {
                question: 'Does PostSensei show Threads analytics?',
                answer: 'Yes: views, likes, replies, reposts and quotes for every post, next to your other networks.',
            },
            OFFICIAL_API('Threads'),
        ],
    },
    {
        slug: 'instagram',
        name: 'Instagram',
        platform: Platform.Instagram,
        tagline: 'Schedule posts, stories and reels',
        group: 'photos',
        formats: ['Feed post', 'Carousel', 'Reel', 'Story'],
        title: 'Instagram scheduler for posts, Reels and Stories',
        headline:
            'Schedule posts, Reels and Stories on Instagram, with your AI.',
        intro: 'Plan feed posts, carousels, Reels and Stories, preview them, and let PostSensei or your AI publish them to Instagram on time.',
        sample: 'Behind the scenes of Friday demo day. Three teams, one room, too much coffee.',
        features: [
            {
                heading: 'Feed posts, carousels, Reels and Stories',
                body: 'Pick the format and PostSensei checks the media against it before you schedule, so nothing fails at publish time.',
                points: [
                    'Carousels of up to 10 photos or videos',
                    'Reels up to 15 minutes, with a cover frame',
                    'Stories with a photo or a video up to 60 seconds',
                ],
                panelTitle: 'Instagram Reel',
                panel: [
                    { label: 'Format', value: 'Reel' },
                    { label: 'Cover', value: 'Frame at 0:03' },
                    { label: 'Share to feed', value: 'On' },
                ],
            },
            {
                heading: 'Music, collaborators and trial Reels',
                body: 'The options you know from the Instagram app, set before the post goes out.',
                points: [
                    'Music on Reels, when Instagram is connected through Facebook',
                    'Up to 3 collaborators on a post, carousel or Reel',
                    'Trial Reels, shown to people who don’t follow you first',
                ],
                panelTitle: 'Reel options',
                panel: [
                    { label: 'Music', value: 'Lo-fi morning' },
                    { label: 'Collaborators', value: '@studio.partner' },
                    { label: 'Trial Reel', value: 'Off' },
                ],
            },
        ],
        metrics: [
            'Views',
            'Reach',
            'Likes',
            'Comments',
            'Saves',
            'Shares',
            'Profile visits',
        ],
        repurpose: true,
        faq: [
            {
                question: 'Can I schedule Reels and Stories?',
                answer: 'Yes. Pick Reel or Story as the format. Reels can carry music, collaborators and a cover frame.',
            },
            {
                question: 'Can I schedule carousels?',
                answer: 'Yes. A feed post holds up to 10 photos or videos.',
            },
            {
                question: 'Why does music need a Facebook connection?',
                answer: 'Instagram only offers music to apps through accounts connected via a Facebook Page. Connect Instagram through Facebook to add music to Reels.',
            },
            {
                question: 'Can a Reel go out to my other networks too?',
                answer: 'Yes. Turn on Repurpose and every new Reel is sent to TikTok, YouTube and the other channels you pick, on its own or as a draft.',
            },
            OFFICIAL_API('Instagram'),
        ],
    },
    {
        slug: 'facebook',
        name: 'Facebook',
        platform: Platform.Facebook,
        tagline: 'Auto-publish to your Pages',
        group: 'photos',
        formats: ['Post', 'Reel', 'Story'],
        title: 'Facebook scheduler for posts, Reels and Stories',
        headline:
            'Schedule posts, Reels and Stories on Facebook, with your AI.',
        intro: 'Plan Page posts, Reels and Stories, preview them, and let PostSensei or your AI publish them to Facebook on time.',
        sample: 'We doubled revenue in 18 months without a single growth hack. Here is the boring list of what actually worked.',
        features: [
            {
                heading: 'Schedule Facebook posts, Reels and Stories',
                body: 'Post to every Page you manage, in the format that fits.',
                points: [
                    'Posts with text, a link, up to 10 photos or a video',
                    'Reels up to 90 seconds',
                    'Stories with a photo or a video up to 60 seconds',
                ],
                panelTitle: 'Facebook post',
                panel: [
                    { label: 'Page', value: 'My studio' },
                    { label: 'Format', value: 'Post' },
                    { label: 'Link preview', value: 'On' },
                ],
            },
        ],
        metrics: [
            'Views',
            'Reach',
            'Impressions',
            'Reactions',
            'Comments',
            'Shares',
            'Clicks',
        ],
        repurpose: true,
        faq: [
            {
                question: 'Can I post to my Facebook Pages?',
                answer: 'Yes, to every Page you manage. Each Page is its own channel with its own queue.',
            },
            {
                question: 'Can I schedule Reels and Stories?',
                answer: 'Yes. Reels up to 90 seconds, and Stories with a photo or a video up to 60 seconds.',
            },
            {
                question: 'Can my Facebook Reels go out to other networks?',
                answer: 'Yes. Repurpose watches your Page for new Reels and sends each one to the channels you pick, on its own or as a draft.',
            },
            {
                question: 'Does PostSensei show Facebook analytics?',
                answer: 'Yes: views, reach, impressions, reactions, comments, shares and clicks, next to your other networks.',
            },
            OFFICIAL_API('Facebook'),
        ],
    },
    {
        slug: 'pinterest',
        name: 'Pinterest',
        platform: Platform.Pinterest,
        tagline: 'Schedule pins and boards',
        group: 'photos',
        formats: ['Pin', 'Video pin', 'Carousel'],
        title: 'Pinterest scheduler for pins, video pins and carousels',
        headline:
            'Schedule pins, video pins and carousels on Pinterest, with your AI.',
        intro: 'Plan pins with a title, a link and a board, preview them, and let PostSensei or your AI publish them to Pinterest on time.',
        sample: 'Four ways to plan a week of posts in one sitting.',
        features: [
            {
                heading: 'Pick the board, title and link of every pin',
                body: 'Choose a board, or create one without leaving the post. The post text becomes the pin description.',
                points: [
                    'Photo pins and video pins up to 15 minutes',
                    'Carousels of 2 to 5 images',
                    'A title and a destination link on every pin',
                ],
                panelTitle: 'Pinterest pin',
                panel: [
                    { label: 'Board', value: 'Content ideas' },
                    { label: 'Title', value: 'Plan a week in one sitting' },
                    { label: 'Link', value: 'yoursite.com/plan' },
                ],
            },
        ],
        metrics: [
            'Impressions',
            'Saves',
            'Pin clicks',
            'Outbound clicks',
            'Video views',
        ],
        repurpose: true,
        faq: [
            {
                question: 'Which pin formats can I schedule?',
                answer: 'Photo pins, video pins up to 15 minutes, and carousels of 2 to 5 images.',
            },
            {
                question: 'Can I choose the board?',
                answer: 'Yes. Pick one of your boards, or create a new one from the post.',
            },
            {
                question: 'Can I set a title and a link?',
                answer: 'Yes. Every pin can have a title and a destination link. The post text becomes its description.',
            },
            {
                question: 'Does PostSensei show Pinterest analytics?',
                answer: 'Yes: impressions, saves, pin clicks, outbound clicks and video views.',
            },
            OFFICIAL_API('Pinterest'),
        ],
    },
    {
        slug: 'youtube',
        name: 'YouTube',
        platform: Platform.YouTube,
        tagline: 'Publish Shorts to your channel',
        group: 'video',
        formats: ['Short'],
        title: 'YouTube Shorts scheduler',
        headline: 'Schedule Shorts on your YouTube channel, with your AI.',
        intro: 'Plan Shorts with their title, category and visibility, preview them, and let PostSensei or your AI publish them to YouTube on time.',
        sample: 'How we run demo day in 30 seconds',
        features: [
            {
                heading:
                    'Set the title, category and visibility of every Short',
                body: 'The title comes from the first line of your caption unless you write one, and the caption becomes the description.',
                points: [
                    'Vertical videos up to 3 minutes',
                    'Public, unlisted or private',
                    'Notify subscribers, or publish quietly',
                ],
                panelTitle: 'YouTube Short',
                panel: [
                    { label: 'Title', value: 'Demo day in 30 seconds' },
                    { label: 'Category', value: 'Science & Technology' },
                    { label: 'Visibility', value: 'Public' },
                ],
            },
        ],
        metrics: [
            'Views',
            'Likes',
            'Comments',
            'Shares',
            'Watch time',
            'Subscribers gained',
        ],
        repurpose: true,
        faq: [
            {
                question: 'Can I schedule Shorts?',
                answer: 'Yes. Vertical videos up to 3 minutes.',
            },
            {
                question: 'Can I upload longer videos?',
                answer: 'Not yet. Upload long videos in YouTube Studio.',
            },
            {
                question: 'Where do the title and description come from?',
                answer: 'The title is the first line of your caption unless you write one, and the caption becomes the description.',
            },
            {
                question: 'Does PostSensei show YouTube analytics?',
                answer: 'Yes: views, likes, comments, shares, watch time and subscribers gained.',
            },
            OFFICIAL_API('YouTube'),
        ],
    },
    {
        slug: 'tiktok',
        name: 'TikTok',
        platform: Platform.TikTok,
        tagline: 'Schedule videos and photo carousels',
        group: 'video',
        formats: ['Video', 'Photo carousel'],
        title: 'TikTok scheduler for videos and photo carousels',
        headline:
            'Schedule videos and photo carousels on TikTok, with your AI.',
        intro: 'Plan videos and photo carousels, preview them, and let PostSensei or your AI publish them to TikTok on time.',
        sample: 'Three things nobody tells you about posting every day.',
        features: [
            {
                heading: 'Pick who watches, and turn on Duet and Stitch',
                body: 'Every post carries the options TikTok asks for, read from your account so they always match it.',
                points: [
                    'Videos up to 10 minutes, or your account’s limit',
                    'Photo carousels of up to 35 photos',
                    'Visibility, comments, Duet, Stitch and branded content labels',
                ],
                panelTitle: 'TikTok video',
                panel: [
                    { label: 'Who can watch', value: 'Everyone' },
                    { label: 'Comments', value: 'On' },
                    { label: 'Duet and Stitch', value: 'On' },
                ],
            },
        ],
        metrics: ['Views', 'Likes', 'Comments', 'Shares'],
        repurpose: true,
        faq: [
            {
                question: 'Can I schedule videos?',
                answer: 'Yes, up to 10 minutes, or your account’s lower limit.',
            },
            {
                question: 'Can I schedule photo carousels?',
                answer: 'Yes, up to 35 photos.',
            },
            {
                question: 'Which TikTok options can I set?',
                answer: 'Who can watch, comments, Duet, Stitch, and the promotional or branded content label. The choices follow your TikTok account settings.',
            },
            {
                question: 'Does PostSensei show TikTok analytics?',
                answer: 'Yes: views, likes, comments and shares for every video.',
            },
            OFFICIAL_API('TikTok'),
        ],
    },
    {
        slug: 'bluesky',
        name: 'Bluesky',
        platform: Platform.Bluesky,
        tagline: 'Schedule posts and threads',
        group: 'conversation',
        formats: ['Post', 'Thread'],
        title: 'Bluesky scheduler for posts and threads',
        headline: 'Schedule posts and threads on Bluesky, with your AI.',
        intro: 'Plan posts and whole threads, preview them, and let PostSensei or your AI publish them to Bluesky on time.',
        sample: 'Write the post you wish someone had sent you a year ago.',
        features: [
            {
                heading: 'Write and schedule whole threads in one place',
                body: 'Write the first post and every reply in order, and PostSensei publishes them as one thread.',
                points: [
                    'A first post and up to 24 replies',
                    '300 characters per post',
                    'Up to 4 photos or a video per post',
                ],
                panelTitle: 'Bluesky thread',
                panel: [
                    { label: 'Post 1', value: 'Write the post you wish…' },
                    { label: 'Post 2', value: 'Mine would have said…' },
                ],
            },
            {
                heading: 'Connect with an app password',
                body: 'Sign in with your handle and an app password you create in Bluesky settings. You can revoke it there at any time.',
                points: [
                    'Your main password is never shared',
                    'Revoke access from Bluesky at any time',
                    'Reconnect in a minute with a new app password',
                ],
                panelTitle: 'Connect Bluesky',
                panel: [
                    { label: 'Handle', value: 'you.bsky.social' },
                    { label: 'App password', value: '••••-••••-••••' },
                ],
            },
        ],
        metrics: ['Likes', 'Replies', 'Reposts', 'Quotes'],
        repurpose: true,
        faq: [
            {
                question: 'Can I schedule threads?',
                answer: 'Yes. A first post and up to 24 replies, published in order.',
            },
            {
                question: 'How long can a post be?',
                answer: '300 characters, with up to 4 photos or a video up to 10 minutes.',
            },
            {
                question: 'How do I connect Bluesky?',
                answer: 'With your handle and an app password you create in Bluesky settings. You can revoke it there.',
            },
            {
                question: 'Does PostSensei show Bluesky analytics?',
                answer: 'Yes: likes, replies, reposts and quotes for every post.',
            },
            OFFICIAL_API('Bluesky'),
        ],
    },
    {
        slug: 'mastodon',
        name: 'Mastodon',
        platform: Platform.Mastodon,
        tagline: 'Schedule posts, threads and polls',
        group: 'conversation',
        formats: ['Post', 'Thread', 'Poll'],
        title: 'Mastodon scheduler for posts, threads and polls',
        headline:
            'Schedule posts, threads and polls on Mastodon, with your AI.',
        intro: 'Plan posts, threads and polls for your server, preview them, and let PostSensei or your AI publish them on time.',
        sample: 'Post less, say more. Here is what changed when I tried it for a month.',
        features: [
            {
                heading: 'Write and schedule whole threads in one place',
                body: 'Write the first post and every reply in order, and PostSensei publishes them as one thread on your server.',
                points: [
                    'A first post and up to 24 replies',
                    '500 characters per post',
                    'Up to 4 photos or a video per post',
                ],
                panelTitle: 'Mastodon thread',
                panel: [
                    { label: 'Server', value: 'mastodon.social' },
                    { label: 'Post 1', value: 'Post less, say more…' },
                    { label: 'Post 2', value: 'Week one felt strange…' },
                ],
            },
            {
                heading: 'Polls and content warnings',
                body: 'Let your community pick the next topic, and hide text and media behind a warning until someone opens it.',
                points: [
                    '2 to 4 choices of up to 50 characters',
                    'Voting from 5 minutes to 30 days, single or multiple choice',
                    'A content warning that counts toward the 500 characters',
                ],
                panelTitle: 'Mastodon poll',
                panel: [
                    { label: 'Choices', value: 'Threads · Polls · Both' },
                    { label: 'Length', value: '3 days' },
                    { label: 'Multiple choice', value: 'On' },
                ],
            },
        ],
        metrics: ['Favourites', 'Replies', 'Boosts'],
        repurpose: true,
        faq: [
            {
                question: 'Can I schedule threads?',
                answer: 'Yes. A first post and up to 24 replies, published in order.',
            },
            {
                question: 'Which server can I use?',
                answer: "Any server. Enter your server's address when you connect.",
            },
            {
                question: 'Can I add a content warning?',
                answer: 'Yes. It counts toward the 500 characters of the post.',
            },
            {
                question: 'Can I schedule polls?',
                answer: "Yes, with Mastodon's own limits, which every server accepts: 2 to 4 choices of up to 50 characters and voting from 5 minutes to 30 days.",
            },
            OFFICIAL_API('Mastodon'),
        ],
    },
    {
        slug: 'telegram',
        name: 'Telegram',
        platform: Platform.Telegram,
        tagline: 'Schedule channel and group posts',
        group: 'communities',
        formats: ['Message', 'Album'],
        title: 'Telegram scheduler for channels and groups',
        headline:
            'Schedule messages to Telegram channels and groups, with your AI.',
        intro: 'Plan messages and albums for a channel or a group, preview them, and let PostSensei or your AI send them on time.',
        sample: "This week's notes: one customer call, three lessons, and the demo recording.",
        features: [
            {
                heading: 'Schedule Telegram messages and albums',
                body: 'Bold, italics and links stay as you wrote them.',
                points: [
                    'Messages up to 4,096 characters',
                    'Albums of up to 10 photos or videos',
                    'Long text under media follows as its own message',
                ],
                panelTitle: 'Telegram message',
                panel: [
                    { label: 'Chat', value: 'My channel' },
                    { label: 'Album', value: '4 photos' },
                    { label: 'Formatting', value: 'Kept' },
                ],
            },
            {
                heading: 'Connect with a bot, no password',
                body: 'Add our bot as an admin of your channel or group, then post the command it gives you.',
                points: [
                    'Channels and groups',
                    'No password shared',
                    'Remove the bot to disconnect',
                ],
                panelTitle: 'Connect Telegram',
                panel: [
                    { label: 'Step 1', value: 'Add the bot as admin' },
                    { label: 'Step 2', value: 'Post the command' },
                ],
            },
        ],
        metrics: null,
        repurpose: true,
        faq: [
            {
                question: 'Can I post to a channel or a group?',
                answer: 'Yes, to both.',
            },
            {
                question: 'Can I send albums?',
                answer: 'Yes, up to 10 photos or videos. Telegram allows 1,024 characters under media, so longer text follows as its own message.',
            },
            {
                question: 'Is my formatting kept?',
                answer: 'Yes. Bold, italics and links go out as you wrote them.',
            },
            {
                question: 'How do I connect Telegram?',
                answer: 'Add our bot as an admin of your channel or group, then post the command it gives you.',
            },
            OFFICIAL_API('Telegram'),
        ],
    },
    {
        slug: 'discord',
        name: 'Discord',
        platform: Platform.Discord,
        tagline: 'Post to your server channels',
        group: 'communities',
        formats: ['Message', 'Embed'],
        title: 'Discord scheduler for server channels',
        headline:
            'Schedule announcements to your Discord channels, with your AI.',
        intro: 'Plan announcements for your server channels, preview them, and let PostSensei or your AI send them on time.',
        sample: 'Demo day is Friday at 3pm. Bring one thing you shipped this week.',
        features: [
            {
                heading: 'Pick the channel, mention a role and add embeds',
                body: 'Every message goes to the text or announcement channel you pick, with the mentions and embeds you set.',
                points: [
                    'Mention @everyone, a role or a member',
                    'Up to 10 embeds with a title, link, image and color',
                    'Up to 10 photos or videos, text up to 2,000 characters',
                ],
                panelTitle: 'Discord message',
                panel: [
                    { label: 'Channel', value: '#announcements' },
                    { label: 'Mention', value: '@everyone' },
                    { label: 'Embeds', value: '1' },
                ],
            },
        ],
        metrics: null,
        repurpose: true,
        faq: [
            {
                question: 'How do I pick the channel?',
                answer: "In each post's Discord options, from the channels of your server.",
            },
            {
                question: 'Can I mention people?',
                answer: 'Yes: @everyone, a role or a member.',
            },
            {
                question: 'Can I add embeds?',
                answer: 'Yes, up to 10 per message, each with a title, description, link, image and color.',
            },
            {
                question: 'What media can a message carry?',
                answer: 'Up to 10 photos or videos, with text up to 2,000 characters.',
            },
            OFFICIAL_API('Discord'),
        ],
    },
    {
        slug: 'google-business-profile',
        name: 'Google Business Profile',
        platform: Platform.GoogleBusiness,
        tagline: 'Schedule Local Posts and offers',
        group: 'professional',
        formats: ["What's New", 'Offer', 'Event'],
        title: 'Google Business Profile scheduler for posts, offers and events',
        headline:
            'Schedule posts, offers and events on Google Business Profile, with your AI.',
        intro: 'Plan updates, offers and events for each location, preview them, and let PostSensei or your AI publish them to Google Search and Maps on time.',
        sample: 'Open late this Friday for our spring launch. Come say hi.',
        features: [
            {
                heading: 'Schedule offers',
                body: 'Give an offer its dates, a coupon code, a link and terms. Google adds a View offer button.',
                points: [
                    'Start and end dates',
                    'Coupon code, link and terms',
                    'Shown on Search and Maps',
                ],
                panelTitle: 'Offer',
                panel: [
                    { label: 'Title', value: 'Spring launch: 20% off' },
                    { label: 'Dates', value: 'Mar 1 – Mar 15' },
                    { label: 'Coupon', value: 'SPRING20' },
                ],
            },
            {
                heading: 'Promote your events',
                body: 'Add the event with its dates and a button such as Book, Order online, Buy, Learn more, Sign up or Call now.',
                points: [
                    'A title up to 58 characters',
                    'Start and end, with or without times',
                    'A button on What’s New posts and events',
                ],
                panelTitle: 'Event',
                panel: [
                    { label: 'Title', value: 'Friday open evening' },
                    { label: 'When', value: 'Fri 18:00 – 21:00' },
                    { label: 'Button', value: 'Sign up' },
                ],
            },
        ],
        metrics: null,
        repurpose: false,
        faq: [
            {
                question: 'Can I post to my Google Business Profile?',
                answer: 'Yes, to every location you connect. Each one has its own queue.',
            },
            {
                question: 'Which kinds of posts can I schedule?',
                answer: "What's New posts, offers and events.",
            },
            {
                question: 'Can I add a button?',
                answer: "Yes, on What's New posts and events. Offers get Google's View offer button.",
            },
            {
                question: 'Why is my post "In review by Google"?',
                answer: 'Google reviews posts before they go live. PostSensei shows the review and tells you if Google rejects a post.',
            },
            OFFICIAL_API('Google'),
        ],
    },
];

export const findNetwork = (slug: string): MarketingNetwork => {
    const network = MARKETING_NETWORKS.find((item) => item.slug === slug);

    if (network === undefined) {
        throw new Error(`Unknown network page: ${slug}`);
    }

    return network;
};

/** The other networks, for the links at the end of a page. */
export const otherNetworks = (slug: NetworkSlug): MarketingNetwork[] =>
    MARKETING_NETWORKS.filter((item) => item.slug !== slug);

export const networksInGroup = (group: NetworkGroup): MarketingNetwork[] =>
    MARKETING_NETWORKS.filter((item) => item.group === group);

/** The networks PostSensei reads analytics from, in page order. */
export const networksWithAnalytics = (): MarketingNetwork[] =>
    MARKETING_NETWORKS.filter((item) => item.metrics !== null);

/** Sample values for an analytics mock, one per metric, in order. */
export const SAMPLE_METRIC_VALUES: string[] = [
    '48.2K',
    '12.9K',
    '3.4K',
    '612',
    '284',
    '157',
    '96',
];

export const SAMPLE_METRIC_CHANGES: string[] = [
    '+24%',
    '+18%',
    '+31%',
    '+12%',
    '+9%',
    '+22%',
    '+15%',
];

/** The posting times of the queue mock, Monday first. */
export const SAMPLE_QUEUE: { day: string; times: string[] }[] = [
    { day: 'Mon', times: ['09:00', '12:30'] },
    { day: 'Tue', times: ['09:00'] },
    { day: 'Wed', times: ['09:00', '12:30'] },
    { day: 'Thu', times: ['09:00'] },
    { day: 'Fri', times: ['10:00', '16:00'] },
    { day: 'Sat', times: [] },
    { day: 'Sun', times: [] },
];

export const NETWORK_INDEX_FAQ: FaqEntry[] = [
    {
        question: 'Which social networks does PostSensei publish to?',
        answer: 'LinkedIn, X, Threads, Instagram, Facebook, Pinterest, YouTube, TikTok, Bluesky, Mastodon, Telegram, Discord and Google Business Profile. Connect each account once.',
    },
    {
        question: 'Can I publish the same post to several networks?',
        answer: 'Yes. Pick your channels and write once, then customize the text for any network that needs it. The preview shows each version.',
    },
    {
        question: 'Are posts published automatically?',
        answer: "Yes, through each network's official API at the time you set. No phone reminders.",
    },
    {
        question: 'Which networks have analytics?',
        answer: 'Instagram, Facebook, Threads, X, Pinterest, YouTube, TikTok, Bluesky and Mastodon. LinkedIn, Discord, Telegram and Google Business Profile are publish only for now.',
    },
    {
        question: 'Are all networks in every plan?',
        answer: 'Yes. Every network comes with every plan.',
    },
];
