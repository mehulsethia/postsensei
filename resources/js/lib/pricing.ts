import type { FaqEntry } from '@/lib/landing';

/**
 * The pricing page's copy (English only, like the landing page, DECISIONS.md 017 and 028).
 * Prices match the Dodo Payments products (`plans.dodo_*_product_id`) and `billing.subscribe.prices`;
 * change all three together. Every feature listed is in both plans today.
 */
export type PricingInterval = 'monthly' | 'yearly';

export interface PricingPlan {
    slug: 'socials' | 'workspaces';
    name: string;
    tagline: string;
    workspaces: string;
    monthly: string;
    yearlyPerMonth: string;
    yearly: string;
}

export const PRICING_PLANS: PricingPlan[] = [
    {
        slug: 'socials',
        name: 'Socials',
        tagline: 'For creators, founders and consultants building one brand.',
        workspaces: 'One workspace',
        monthly: '$19',
        yearlyPerMonth: '$15.83',
        yearly: '$190',
    },
    {
        slug: 'workspaces',
        name: 'Workspaces',
        tagline:
            'For agencies, ghostwriters and anyone running several brands.',
        workspaces: 'Unlimited workspaces',
        monthly: '$99',
        yearlyPerMonth: '$82.50',
        yearly: '$990',
    },
];

/** What every plan includes, shown on both cards. */
export const PLAN_HIGHLIGHTS: string[] = [
    'Unlimited social accounts and posts',
    'Unlimited team members, with approvals',
    'All 13 networks, LinkedIn and Threads first',
    'Brand Brain: your voice, stories and facts',
    'Connect Claude, ChatGPT or any MCP agent',
    'Remix, carousels, Saved and the media library',
    'Inbox, Insights and What works',
];

export interface PricingFeatureGroup {
    title: string;
    features: string[];
}

export const PRICING_FEATURE_GROUPS: PricingFeatureGroup[] = [
    {
        title: 'Publish',
        features: [
            'Queue, calendar and board views',
            'Posting times per channel',
            'Threads, polls and first comments',
            'Approvals for team members',
            'Labels, notes and templates',
        ],
    },
    {
        title: 'Your brand and your AI',
        features: [
            'Brand Brain with every fact you confirm',
            'Platform playbooks for each network',
            'AI drafts in your voice, from twelve frameworks',
            'MCP server for Claude, ChatGPT and other agents',
            'REST API and webhooks',
        ],
    },
    {
        title: 'Create',
        features: [
            'Remix a post you liked into your own',
            'Saved: keep posts you like from other networks',
            'Carousels as LinkedIn PDFs or images',
            'Ideas, RSS feeds and a media library',
            'Repurpose one network to the others',
        ],
    },
    {
        title: 'Engage and learn',
        features: [
            'Inbox for comments and mentions',
            'Insights per channel and per post',
            'What works: the posts to repeat',
            'Home with this week at a glance',
        ],
    },
];

export const PRICING_FAQ: FaqEntry[] = [
    {
        question: 'Is there a free trial?',
        answer: 'Yes. Every new account starts with 7 days free on Socials. You add a card at checkout and pay nothing today; the first charge comes after 7 days, and nothing is charged if you cancel before then.',
    },
    {
        question: 'What do the plans have in common?',
        answer: 'Everything. Both plans include every feature, unlimited social accounts, posts and team members. The only difference is how many workspaces you get: one on Socials, as many as you need on Workspaces.',
    },
    {
        question: 'What is a workspace?',
        answer: 'One brand or client, kept apart from the rest: its own channels, Brand Brain, posts, team and AI connection.',
    },
    {
        question: 'How does yearly billing work?',
        answer: 'You pay for ten months and get twelve. You can move between monthly and yearly, or between plans, from Billing whenever you like.',
    },
    {
        question: 'Do I pay extra for AI?',
        answer: 'No. Drafts and remixes inside PostSensei are included. When you connect your own Claude or ChatGPT, it works under your plan with them.',
    },
    {
        question: 'How do I pay, and what about tax?',
        answer: 'By card at checkout. Payments go through Dodo Payments, our merchant of record, which handles sales tax and VAT. Prices include tax.',
    },
    {
        question: 'Can I cancel anytime?',
        answer: 'Yes, from Billing. You keep access until the end of the period you paid for.',
    },
];
