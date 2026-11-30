import type { SocialAccountStatusValue } from '@/types/social-account-status';

export interface InboxMessage {
    id: string;
    platform: string;
    channel: { id: string; name: string | null; avatar_url: string | null };
    post_id: string | null;
    post_excerpt: string | null;
    permalink: string | null;
    author_name: string | null;
    author_handle: string | null;
    author_avatar_url: string | null;
    text: string;
    intent: 'question' | 'complaint' | 'praise' | 'comment';
    intent_label: string;
    sentiment: 'positive' | 'neutral' | 'negative';
    status: 'open' | 'resolved';
    received_at: string;
    read: boolean;
    replied_at: string | null;
    reply_text: string | null;
}

export interface InboxChannel {
    id: string;
    platform: string;
    display_label: string;
    username: string | null;
    avatar_url: string | null;
    status: SocialAccountStatusValue;
    unavailable: string | null;
}

export interface InboxPageProps {
    messages: { data: InboxMessage[] };
    selected: InboxMessage | null;
    counts: { open: number; awaiting: number };
    channels: InboxChannel[];
    filters: {
        status: string | null;
        intent: string | null;
        channel: string | null;
    };
    canReply: boolean;
}
