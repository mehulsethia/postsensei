import type { SocialAccountStatusValue } from '@/types/social-account-status';

export interface SharedQueueChannel {
    id: string;
    platform: string;
    name: string;
    display_label: string;
    username: string | null;
    avatar_url: string | null;
    status: SocialAccountStatusValue;
}

export interface SharedQueuePostRow {
    kind: 'post';
    at: string;
    post_id: string;
    status: string;
    excerpt: string;
    channels: SharedQueueChannel[];
}

export interface SharedQueueSlotRow {
    kind: 'slot';
    at: string;
    channels: SharedQueueChannel[];
}

export type SharedQueueRow = SharedQueuePostRow | SharedQueueSlotRow;

export interface SharedQueuePageProps {
    days: { date: string; rows: SharedQueueRow[] }[];
    channels: SharedQueueChannel[];
    until: string;
    days_shown: number;
    max_days: number;
    selected_channels: string[];
}
