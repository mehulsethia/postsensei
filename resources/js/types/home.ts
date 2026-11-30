export interface HomeAttention {
    pending_approvals: number;
    failed: number;
    reconnect: number;
    inbox: number | null;
}

export interface HomeRunwayDay {
    date: string;
    posts: number;
}

export interface HomeRunway {
    days: HomeRunwayDay[];
    filled: number;
    total: number;
}

export interface HomePost {
    id: string;
    scheduled_at: string;
    status: string;
    excerpt: string;
    platform: string | null;
    account_name: string | null;
    account_avatar: string | null;
}

export interface HomeComparison {
    value: number | null;
    previous: number | null;
    change: number | null;
}

export interface HomeTopPost {
    id: string;
    post_id: string | null;
    platform: string;
    name: string | null;
    avatar_url: string | null;
    excerpt: string | null;
    permalink: string | null;
    published_at: string | null;
    reactions: number | null;
    comments: number | null;
}

export interface HomeWeek {
    posts: HomeComparison | null;
    followers: number | null;
    engagement_rate: HomeComparison | null;
    best: HomeTopPost | null;
}

export interface HomeBestTimes {
    source: 'history' | 'recommended';
    slots: { weekday: number; hour: number }[];
}

export interface HomePageProps {
    attention: HomeAttention;
    runway: HomeRunway;
    upcoming: { today: HomePost[]; tomorrow: HomePost[] };
    week?: HomeWeek;
    winners?: HomeTopPost[];
    bestTimes?: HomeBestTimes;
    canApprove: boolean;
}
