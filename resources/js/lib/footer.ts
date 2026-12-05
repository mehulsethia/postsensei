import { type AgentSlug, MARKETING_AGENTS } from '@/lib/agents';
import { MARKETING_NETWORKS, type NetworkSlug } from '@/lib/networks';
import type { PlatformValue } from '@/types/platform';

/**
 * The marketing footer's columns (English only, like the landing page). A link names where it
 * goes: a docs page, a landing section, an app page, or the source code. A link without a
 * target is a page not built yet: it shows as text until it exists, never as a broken link.
 */
export type FooterPage =
    | 'pricing'
    | 'agents'
    | 'networks'
    | 'legal'
    | 'privacy'
    | 'terms'
    | 'login'
    | 'register'
    | 'source';

export interface FooterLink {
    label: string;
    docs?: string;
    section?: string;
    page?: FooterPage;
    platform?: PlatformValue;
    agent?: AgentSlug;
    network?: NetworkSlug;
}

export interface FooterColumn {
    title: string;
    links: FooterLink[];
}

export const FOOTER_COLUMNS: FooterColumn[] = [
    {
        title: 'Features',
        links: [
            { label: 'Brand Brain', section: 'brand-brain' },
            { label: 'Content creation', section: 'create' },
            { label: 'Remix', docs: 'remix' },
            { label: 'Carousels', docs: 'carousels' },
            { label: 'Scheduling', docs: 'publishing' },
            { label: 'Collaboration', docs: 'approvals' },
            { label: 'Inbox', docs: 'inbox' },
            { label: 'Analytics', docs: 'insights' },
            { label: 'Pricing', page: 'pricing' },
        ],
    },
    {
        title: 'Channels',
        links: [
            ...MARKETING_NETWORKS.map(
                (network): FooterLink => ({
                    label: network.name,
                    platform: network.platform,
                    network: network.slug,
                }),
            ),
            { label: 'All networks', page: 'networks' },
        ],
    },
    {
        title: 'AI Agents',
        links: [
            ...MARKETING_AGENTS.map(
                (agent): FooterLink => ({
                    label: agent.name,
                    agent: agent.slug,
                }),
            ),
            { label: 'All AI agents', page: 'agents' },
        ],
    },
    {
        title: 'MCP',
        links: [
            { label: 'Claude', docs: 'ai/introduction' },
            { label: 'Claude Code', docs: 'ai/introduction' },
            { label: 'ChatGPT', docs: 'ai/introduction' },
            { label: 'Codex', docs: 'ai/introduction' },
            { label: 'Cursor', docs: 'ai/introduction' },
            { label: 'VS Code', docs: 'ai/introduction' },
            { label: 'GitHub Copilot', docs: 'ai/introduction' },
            { label: 'Gemini CLI', docs: 'ai/introduction' },
            { label: 'OpenCode', docs: 'ai/introduction' },
            { label: 'Perplexity', docs: 'ai/introduction' },
        ],
    },
    {
        title: 'Resources',
        links: [
            { label: 'Documentation', docs: '' },
            { label: 'FAQ', section: 'faq' },
            { label: 'Knowledge base', docs: 'knowledge-base/media' },
            { label: 'API reference' },
            { label: 'Blog' },
            { label: 'Glossary' },
            { label: 'Use cases' },
            { label: 'Alternatives' },
            { label: 'Comparisons' },
        ],
    },
    {
        title: 'Company',
        links: [
            { label: 'Legal', page: 'legal' },
            { label: 'Privacy', page: 'privacy' },
            { label: 'Terms', page: 'terms' },
            { label: 'Source code', page: 'source' },
        ],
    },
];

export const FOOTER_ACCOUNT: FooterColumn = {
    title: 'Account',
    links: [
        { label: 'Log in', page: 'login' },
        { label: 'Sign up', page: 'register' },
    ],
};
