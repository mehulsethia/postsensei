import { blank, filled } from '@/lib/helpers';
import type {
    HomeAttention,
    HomeComparison,
    HomeRunwayDay,
    HomeWeek,
} from '@/types/home';

export interface AttentionItem {
    key: string;
    label: string;
    href: string;
}

/** The verb form that agrees with a count. */
const verb = (count: number, one: string, many: string): string => {
    if (count === 1) {
        return one;
    }

    return many;
};

const plural = (count: number, one: string, many: string): string => {
    if (count === 1) {
        return `1 ${one}`;
    }

    return `${count} ${many}`;
};

/**
 * What needs the user, in the order it matters: posts waiting on them, posts
 * that failed, channels to reconnect, messages to answer. Empty counts are
 * left out, so an empty list means all is well.
 */
export const attentionItems = (
    attention: HomeAttention,
    links: {
        approvals: string;
        failed: string;
        channels: string;
        inbox: string;
    },
): AttentionItem[] => {
    const items: AttentionItem[] = [];

    if (attention.pending_approvals > 0) {
        items.push({
            key: 'approvals',
            label: `${plural(attention.pending_approvals, 'post is', 'posts are')} waiting for approval`,
            href: links.approvals,
        });
    }

    if (attention.failed > 0) {
        items.push({
            key: 'failed',
            label: `${plural(attention.failed, 'post', 'posts')} failed to publish`,
            href: links.failed,
        });
    }

    if (attention.reconnect > 0) {
        items.push({
            key: 'reconnect',
            label: `${plural(attention.reconnect, 'channel needs', 'channels need')} reconnecting`,
            href: links.channels,
        });
    }

    if (attention.inbox !== null && attention.inbox > 0) {
        items.push({
            key: 'inbox',
            label: `${plural(attention.inbox, 'message is', 'messages are')} waiting for a reply`,
            href: links.inbox,
        });
    }

    return items;
};

/** A runway bar's height in percent of the tallest day; an empty day keeps a sliver. */
export const runwayBarHeight = (
    day: HomeRunwayDay,
    days: HomeRunwayDay[],
): number => {
    const tallest = Math.max(1, ...days.map((entry) => entry.posts));

    if (day.posts === 0) {
        return 4;
    }

    return Math.max(18, Math.round((day.posts / tallest) * 100));
};

export const runwayHeadline = (filled: number, days: number): string => {
    if (filled === days) {
        return `Every day of the next ${days} has a post waiting.`;
    }

    if (filled === 0) {
        return `Nothing is scheduled for the next ${days} days.`;
    }

    return `${plural(filled, 'day', 'days')} of the next ${days} ${verb(filled, 'has', 'have')} a post waiting.`;
};

const comparisonWords = (comparison: HomeComparison | null): string => {
    if (comparison === null || comparison.value === null) {
        return '';
    }

    if (
        comparison.previous === null ||
        comparison.previous === comparison.value
    ) {
        return '';
    }

    const difference = comparison.value - comparison.previous;

    if (difference > 0) {
        return ` ${difference} more than the week before.`;
    }

    return ` ${-difference} fewer than the week before.`;
};

const publishedCount = (week: HomeWeek): number => {
    if (week.posts === null || week.posts.value === null) {
        return 0;
    }

    return week.posts.value;
};

const growthVerb = (change: number): string => {
    if (change > 0) {
        return 'grew';
    }

    return 'shrank';
};

/** The week in a sentence or two, from the analytics the networks share. */
export const weekSummary = (week: HomeWeek): string => {
    const published = publishedCount(week);
    const parts = [
        `You published ${plural(published, 'post', 'posts')} in the last 7 days.${comparisonWords(week.posts)}`,
    ];

    if (week.followers !== null && week.followers !== 0) {
        parts.push(
            `Your audience ${growthVerb(week.followers)} by ${plural(Math.abs(week.followers), 'follower', 'followers')}.`,
        );
    }

    if (week.engagement_rate !== null && filled(week.engagement_rate.value)) {
        parts.push(`Engagement rate: ${week.engagement_rate.value}%.`);
    }

    return parts.join(' ');
};

export const hasPosts = (list: unknown[]): boolean => !blank(list);
