import {
    IconBox,
    IconBrain,
    IconBulb,
    IconMessages,
    IconPaperclip,
    IconRepeat,
    IconRobot,
    IconRotateClockwise,
} from '@tabler/icons-vue';
import Grok from '@thesvg/vue/grok';
import Metaai from '@thesvg/vue/metaai';
import NousresearchHermes from '@thesvg/vue/nousresearch-hermes';
import Openai from '@thesvg/vue/openai';
import Openclaw from '@thesvg/vue/openclaw-moltbot-clawdbot';
import type { Component } from 'vue';

import { type FaqEntry, networksAnswer } from '@/lib/landing';
import { Platform, type PlatformValue } from '@/types/platform';

/**
 * The AI agent pages at `/agents` and `/agents/{slug}` (English only, like the landing page,
 * DECISIONS.md 017 and 028). Each agent connects to PostSensei over MCP, so every page tells
 * the same story with that agent's name, how it is set up, and what it looks like in its chat.
 * The slugs mirror `App\Enums\Landing\AgentPage` (`AgentPagesTest`). Every claim is something
 * PostSensei does today through its MCP tools; nothing here is a testimonial or a count.
 */
export type AgentSlug =
    | 'muse'
    | 'openclaw'
    | 'nanoclaw'
    | 'paperclip'
    | 'grok-bot'
    | 'hermes-agent'
    | 'dots'
    | 'agentes-chat'
    | 'openbot';

export interface AgentSetupStep {
    title: string;
    body: string;
}

export interface MarketingAgent {
    slug: AgentSlug | typeof ANY_AGENT_SLUG;
    /** The name inside a sentence ("Ask Muse", "ask your AI agent"). */
    name: string;
    /** The name at the start of a sentence, when it differs from `name` ("Your AI agent"). */
    sentenceName?: string;
    /** One line under the name, in the menu and on the cards. */
    tagline: string;
    logo: Component;
    /** Classes for a one-color logo, so it follows the text color. */
    logoClass?: string;
    headline: string;
    intro: string;
    /** What the agent is, in a sentence: the first FAQ answer. */
    about: string;
    /** Who answers in the chat demo: the agent itself, or the role it plays. */
    chatName: string;
    /** The label under the name in the chat demo. */
    chatRole: string;
    /** The app that asks for access on PostSensei's authorize screen. */
    authorizes: string;
    setup: AgentSetupStep[];
    /** What to send the agent to connect it, `{url}` standing for the MCP URL. Null when the setup is a settings form. */
    connectMessage: string | null;
}

const SIGN_IN_STEP = (name: string): AgentSetupStep => ({
    title: 'Sign in to PostSensei',
    body: `${name} opens PostSensei in your browser. Pick the workspace it will work in and authorize it.`,
});

const ASK_STEP = (name: string): AgentSetupStep => ({
    title: 'Ask for anything',
    body: `Ask about last month's numbers, your calendar or next week's posts. ${name} calls PostSensei for you.`,
});

const MCP_URL_STEP = (name: string): AgentSetupStep => ({
    title: 'Connect the MCP',
    body: `Send ${name} PostSensei's MCP URL and ask it to connect. No code, no API keys.`,
});

const CONNECT_MESSAGE = 'Connect PostSensei for me through this MCP: {url}';

/** A page that follows the usual three steps: paste the URL, sign in, ask. */
const standardSetup = (name: string): AgentSetupStep[] => [
    MCP_URL_STEP(name),
    SIGN_IN_STEP(name),
    ASK_STEP(name),
];

/** An agent with a page of its own at `/agents/{slug}`. */
export type AgentWithPage = MarketingAgent & { slug: AgentSlug };

export const MARKETING_AGENTS: AgentWithPage[] = [
    {
        slug: 'muse',
        name: 'Muse AI Agent',
        tagline: "Meta's personal AI agent",
        logo: Metaai,
        headline: 'Run your personal brand from Muse.',
        intro: "Connect PostSensei's MCP to Muse and it plans, writes and schedules your posts in your own voice, then tells you what worked.",
        about: "Muse is Meta's personal AI agent. Connected to PostSensei, it can read your Brand Brain, plan your calendar and schedule posts on every network you connect.",
        chatName: 'Muse',
        chatRole: 'Personal agent',
        authorizes: 'Muse',
        setup: standardSetup('Muse'),
        connectMessage: CONNECT_MESSAGE,
    },
    {
        slug: 'openclaw',
        name: 'OpenClaw',
        tagline: 'Post from WhatsApp and Telegram',
        logo: Openclaw,
        headline: 'Post to social media from OpenClaw.',
        intro: "Connect PostSensei's MCP to OpenClaw and plan, write and schedule your posts from the chat app you already use.",
        about: 'OpenClaw is an AI agent you talk to from chat apps like WhatsApp and Telegram. Connected to PostSensei, it can plan your week and schedule posts from a message.',
        chatName: 'OpenClaw',
        chatRole: 'In your chat app',
        authorizes: 'OpenClaw',
        setup: standardSetup('OpenClaw'),
        connectMessage: CONNECT_MESSAGE,
    },
    {
        slug: 'nanoclaw',
        name: 'nanoclaw',
        tagline: 'Your agent in its own container',
        logo: IconBox,
        headline: 'Give nanoclaw a social media seat.',
        intro: "Connect PostSensei's MCP to nanoclaw and your agent plans, writes and schedules your posts from its own container.",
        about: 'nanoclaw runs your AI agent in its own container and pairs it with your chat app. Connected to PostSensei, it can plan and schedule posts on every network you connect.',
        chatName: 'nanoclaw',
        chatRole: 'In its own container',
        authorizes: 'nanoclaw',
        setup: [
            {
                title: 'Set up nanoclaw',
                body: 'Run nanoclaw.sh, pair your chat app, then send nanoclaw PostSensei’s MCP URL.',
            },
            SIGN_IN_STEP('nanoclaw'),
            ASK_STEP('nanoclaw'),
        ],
        connectMessage: CONNECT_MESSAGE,
    },
    {
        slug: 'paperclip',
        name: 'Paperclip',
        tagline: 'A team of agents with approvals',
        logo: IconPaperclip,
        headline: 'A social media agent in your Paperclip org.',
        intro: 'Connect PostSensei to Paperclip and the agent you put in charge of marketing plans, writes and schedules your posts, with approvals before anything goes out.',
        about: 'Paperclip runs a team of AI agents, each with a role, and asks for your approval along the way. Connected to PostSensei, your marketing agent can plan and schedule posts.',
        chatName: 'CMO',
        chatRole: 'Marketing, in your Paperclip org',
        authorizes: 'Paperclip',
        setup: standardSetup('Paperclip'),
        connectMessage: CONNECT_MESSAGE,
    },
    {
        slug: 'grok-bot',
        name: 'Grok Bot',
        tagline: 'Always-on agents with a computer',
        logo: Grok,
        logoClass: 'text-foreground [&_path]:fill-current',
        headline: 'Post to social media from Grok Bot.',
        intro: "Connect PostSensei's MCP to Grok Bot and your always-on agent plans, writes and schedules your posts, then reports on what worked.",
        about: 'Grok Bot runs always-on AI agents that have a computer of their own. Connected to PostSensei, one of them can run your posting calendar.',
        chatName: 'Growth Marketer',
        chatRole: 'Always on',
        authorizes: 'Grok Bot',
        setup: standardSetup('Grok Bot'),
        connectMessage: CONNECT_MESSAGE,
    },
    {
        slug: 'hermes-agent',
        name: 'Hermes Agent',
        tagline: 'The agent that grows with you',
        logo: NousresearchHermes,
        headline: 'Post to social media from Hermes Agent.',
        intro: "Connect PostSensei's MCP to Hermes Agent and it plans, writes and schedules your posts, learning more about you as it goes.",
        about: 'Hermes Agent is an AI agent that grows with you. Connected to PostSensei, it can plan your calendar and save what it learns about you to your Brand Brain, unverified until you confirm it.',
        chatName: 'Hermes',
        chatRole: 'Grows with you',
        authorizes: 'Hermes Agent',
        setup: standardSetup('Hermes Agent'),
        connectMessage: CONNECT_MESSAGE,
    },
    {
        slug: 'dots',
        name: 'Dots',
        tagline: "OpenAI's always-on agent",
        logo: Openai,
        logoClass: 'text-foreground [&_path]:fill-current',
        headline: 'Publish to social media from OpenAI Dots.',
        intro: 'Connect PostSensei to your dot through ChatGPT and it plans, writes and schedules your posts, in your voice.',
        about: "Dots is OpenAI's always-on agent, set up through ChatGPT. Once PostSensei is added there, your dot can plan and schedule posts on every network you connect.",
        chatName: 'Your dot',
        chatRole: 'Always on, through ChatGPT',
        authorizes: 'ChatGPT',
        setup: [
            {
                title: 'Connect your networks',
                body: 'Connect your social accounts in PostSensei and check each channel’s time zone before you brief your dot.',
            },
            {
                title: 'Add PostSensei in ChatGPT',
                body: "In developer mode, add PostSensei's MCP URL as a remote app and sign in. A workspace admin may need to turn the app on.",
            },
            {
                title: 'Test a draft',
                body: 'Check the PostSensei tools your dot can use, then ask for a draft before you let it schedule.',
            },
        ],
        connectMessage: null,
    },
    {
        slug: 'agentes-chat',
        name: 'agentes.chat',
        tagline: 'Your team and AI agents in one chat',
        logo: IconMessages,
        headline: 'Post to social media from agentes.chat.',
        intro: "Connect PostSensei to agentes.chat and the agents in your team's channels plan, write and schedule your posts.",
        about: 'agentes.chat puts your team and its AI agents in one chat. Once PostSensei is connected, any agent with access can plan and schedule posts from a channel.',
        chatName: 'Lia',
        chatRole: '#marketing',
        authorizes: 'agentes.chat',
        setup: [
            {
                title: 'Connect your networks',
                body: 'Connect your social accounts in PostSensei and check each channel’s time zone.',
            },
            {
                title: 'Add PostSensei as a connector',
                body: 'In agentes.chat, open Settings, then Connectors, pick PostSensei, sign in, choose the workspace and authorize.',
            },
            {
                title: 'Mention an agent',
                body: 'Give each agent access to PostSensei, then mention it with @ in any channel.',
            },
        ],
        connectMessage: null,
    },
    {
        slug: 'openbot',
        name: 'OpenBot',
        tagline: 'A team of AI agents on your computer',
        logo: IconRobot,
        headline: 'Post to social media from OpenBot.',
        intro: "Connect PostSensei's MCP to OpenBot and your agents plan, write and schedule your posts, right from your computer.",
        about: 'OpenBot runs a team of AI agents on your computer. Add PostSensei as an MCP server and any of them can plan and schedule your posts.',
        chatName: 'Nova',
        chatRole: 'Social media',
        authorizes: 'OpenBot',
        setup: [
            {
                title: 'Add PostSensei as an MCP server',
                body: 'In OpenBot, open Settings, then MCP, then Connect a custom MCP. Pick Streamable HTTP, name it PostSensei and paste the MCP URL.',
            },
            SIGN_IN_STEP('OpenBot'),
            {
                title: 'Ask your agent',
                body: "Ask from any agent's chat. It calls PostSensei for you.",
            },
        ],
        connectMessage: null,
    },
];

/** The slug of `ANY_AGENT`, the MCP page's stand-in for whichever agent the visitor uses. */
export const ANY_AGENT_SLUG = 'any-agent';

/**
 * Any AI agent or chat app, for the MCP page at `/mcp`: the same sections and setup as an agent
 * page, written for "your AI agent". The authorize mock shows Claude, the app most visitors use.
 */
export const ANY_AGENT: MarketingAgent = {
    slug: ANY_AGENT_SLUG,
    name: 'your AI agent',
    sentenceName: 'Your AI agent',
    tagline: 'Claude, ChatGPT or any MCP app',
    logo: IconRobot,
    headline: 'An MCP server for your whole social media.',
    intro: "Connect PostSensei's MCP to Claude, ChatGPT or any AI agent, and it plans, writes, schedules and reports on your posts, in your voice. One URL and a sign-in, no code.",
    about: 'MCP (Model Context Protocol) is the open standard AI apps use to call other apps. PostSensei runs an MCP server, so any AI that supports it can use your PostSensei workspace.',
    chatName: 'Claude',
    chatRole: 'Connected over MCP',
    authorizes: 'Claude',
    setup: [
        {
            title: 'Add the MCP URL',
            body: "Paste PostSensei's MCP URL where your AI adds connectors or MCP servers. In Claude: Settings, Connectors, Add custom connector.",
        },
        {
            title: 'Sign in to PostSensei',
            body: 'Your AI opens PostSensei in your browser. Pick the workspace it will work in and authorize it.',
        },
        {
            title: 'Ask for anything',
            body: "Ask about last month's numbers, your calendar or next week's posts. Your AI calls PostSensei for you.",
        },
    ],
    connectMessage: null,
};

/** The MCP page's questions: what MCP is, which apps work, what it needs and how safe it is. */
export const MCP_FAQ: FaqEntry[] = [
    {
        question: 'What is MCP?',
        answer: ANY_AGENT.about,
    },
    {
        question: 'Why does the MCP URL show this page?',
        answer: "Because you opened it in a browser. The URL is meant for your AI: paste it into Claude, ChatGPT or your agent's MCP settings, and the AI talks to it directly.",
    },
    {
        question: 'Which AI apps can connect?',
        answer: 'Claude (web, desktop and Claude Code), ChatGPT, Cursor, and any agent or app that supports remote MCP servers with OAuth sign-in, such as Muse and OpenClaw.',
    },
    {
        question: 'Do I need a PostSensei plan?',
        answer: 'Yes. Your AI works while your account has a plan or a trial, and PostSensei starts with 7 days free. If the plan ends, your AI is told a subscription is required until you subscribe again.',
    },
    {
        question: 'Will my AI post without asking me?',
        answer: 'Only if you ask it to. Every post lands in your PostSensei calendar, where you can review it first, and posts from members who need approval wait until someone approves them.',
    },
    {
        question: 'Is it safe to connect?',
        answer: 'Your AI signs in through PostSensei with OAuth, never with your password, and only reaches the one workspace you pick. You can disconnect it at any time from Settings, MCP.',
    },
    {
        question: 'Which networks can it post to?',
        answer: 'LinkedIn, X, Threads, Instagram, Facebook, TikTok, YouTube, Bluesky, Mastodon, Pinterest, Telegram and Discord.',
        answerFor: networksAnswer,
    },
];

export const findAgent = (slug: string): MarketingAgent => {
    const agent = MARKETING_AGENTS.find((item) => item.slug === slug);

    if (agent === undefined) {
        throw new Error(`Unknown agent page: ${slug}`);
    }

    return agent;
};

/** The other agents, for the links at the end of a page. */
export const otherAgents = (slug: MarketingAgent['slug']): MarketingAgent[] =>
    MARKETING_AGENTS.filter((item) => item.slug !== slug);

export const connectMessage = (
    agent: MarketingAgent,
    mcpUrl: string,
): string | null => {
    if (agent.connectMessage === null) {
        return null;
    }

    return agent.connectMessage.replace('{url}', mcpUrl);
};

/** One example of what to ask, with the answer shown as a mock of the app. */
export interface AgentPromptSection {
    heading: (agent: MarketingAgent) => string;
    prompt: string;
    body: (agent: MarketingAgent) => string;
}

/** The agent's name at the start of a sentence. */
export const sentenceName = (agent: MarketingAgent): string => {
    if (agent.sentenceName === undefined) {
        return agent.name;
    }

    return agent.sentenceName;
};

export type AgentSectionKey = 'insights' | 'plan' | 'voice' | 'approvals';

export const AGENT_SECTIONS: Record<AgentSectionKey, AgentPromptSection> = {
    insights: {
        heading: (agent) =>
            `Ask ${agent.name} what's working, and get your own numbers back.`,
        prompt: 'How did last month go on LinkedIn and X? What should I do more of?',
        body: (agent) =>
            `${sentenceName(agent)} reads your PostSensei insights: followers, reach, engagement and your top posts, compared with the month before. The answer comes from your numbers, not a guess.`,
    },
    plan: {
        heading: () =>
            'Turn the answer into next week, built on what worked on each network.',
        prompt: 'Plan next week around my three best posts of the last 30 days and put them in the free slots of my queue.',
        body: (agent) =>
            `${sentenceName(agent)} finds the free slots in each channel's queue and fills the week. Every post lands in your PostSensei calendar, where you can move it, edit it or take it out.`,
    },
    voice: {
        heading: () => 'One idea, written for each network, in your voice.',
        prompt: 'Turn this customer quote into a LinkedIn post, an X thread and a Threads post.',
        body: (agent) =>
            `Before it writes a word, ${agent.name} reads your Brand Brain and each network's playbook. It writes from your own stories and facts, within each network's formats and limits.`,
    },
    approvals: {
        heading: () => 'Need a teammate to approve before anything goes out?',
        prompt: 'Which posts are waiting for my approval this week? Approve the launch teaser.',
        body: (agent) =>
            `Posts from members who need approval wait in PostSensei's Approvals tab, with notes on each one. ${sentenceName(agent)} can list them and approve or reject them for you, and an approved post goes out on its own.`,
    },
};

export interface AgentTopPost {
    platform: PlatformValue;
    text: string;
    reactions: string;
}

/** Sample top posts for the insights mock, written as a user's own. */
export const AGENT_TOP_POSTS: AgentTopPost[] = [
    {
        platform: Platform.LinkedIn,
        text: 'What one customer call taught me about onboarding',
        reactions: '1.9K',
    },
    {
        platform: Platform.Bluesky,
        text: '18 months of building in public, in 6 posts',
        reactions: '1.2K',
    },
    {
        platform: Platform.Threads,
        text: 'Post less, say more',
        reactions: '864',
    },
];

export interface AgentApproval {
    platform: PlatformValue;
    text: string;
    when: string;
    author: string;
    notes: number;
}

/** Sample posts waiting for approval, for the approvals mock. */
export const AGENT_APPROVALS: AgentApproval[] = [
    {
        platform: Platform.LinkedIn,
        text: 'Launch week: three days to go. Here is what we are shipping.',
        when: 'Tomorrow, 09:00',
        author: 'Emily Davis',
        notes: 3,
    },
    {
        platform: Platform.Threads,
        text: 'Five mistakes I see in every founder bio, and how to fix each one.',
        when: 'Friday, 14:30',
        author: 'Emily Davis',
        notes: 1,
    },
];

export interface AgentAsk {
    title: string;
    body: (agent: MarketingAgent) => string;
    icon: Component;
}

export const AGENT_ASKS: AgentAsk[] = [
    {
        title: 'Bring back what worked',
        body: (agent) =>
            `${sentenceName(agent)} brings a post that did well back in another format, and repeats it on the days you pick, on other networks too.`,
        icon: IconRotateClockwise,
    },
    {
        title: 'Repurpose on autopilot',
        body: (agent) =>
            `${sentenceName(agent)} sets PostSensei to send each new Instagram or Facebook reel to your other channels, from then on.`,
        icon: IconRepeat,
    },
    {
        title: 'Keep the ideas coming',
        body: (agent) =>
            `${sentenceName(agent)} saves ideas to your Ideas board, so your next plan starts almost done.`,
        icon: IconBulb,
    },
    {
        title: 'Learn more about you',
        body: (agent) =>
            `${sentenceName(agent)} adds the stories and results you mention to your Brand Brain, unverified until you confirm them.`,
        icon: IconBrain,
    },
];

export const AGENT_REPEAT_PROMPT =
    'Repeat this tip every Monday at 9am for the next 8 weeks, in another format.';

export const agentFaq = (agent: MarketingAgent): FaqEntry[] => [
    { question: `What is ${agent.name}?`, answer: agent.about },
    {
        question: `How does ${agent.name} connect to PostSensei?`,
        answer: `Through MCP, the open standard AI agents use to call apps. You give ${agent.name} PostSensei's MCP URL, sign in and pick a workspace. ${agent.name} only reaches that workspace.`,
    },
    {
        question: `Will ${agent.name} post without asking me?`,
        answer: `Only if you ask it to. Every post lands in your PostSensei calendar, where you can review it first, and posts from members who need approval wait until someone approves them.`,
    },
    {
        question: 'Will the posts sound like me?',
        answer: `${agent.name} reads your Brand Brain before it writes: your voice, the words you never use, and your own stories and facts. Entries you mark private are never sent to it.`,
    },
    {
        question: 'Which networks can it post to?',
        answer: 'LinkedIn, X, Threads, Instagram, Facebook, TikTok, YouTube, Bluesky, Mastodon, Pinterest, Telegram and Discord.',
        answerFor: networksAnswer,
    },
    {
        question: 'What does it cost?',
        answer: `PostSensei starts with 7 days free, then follows the plan you pick on the pricing page. ${agent.name} is a separate product, with its own pricing.`,
    },
];
