import type { InboxMessage } from '@/types/inbox';

/** The intent badge colors: a question and a complaint ask for the user first. */
export const intentClass = (message: InboxMessage): string => {
    if (message.intent === 'complaint') {
        return 'bg-critical text-foreground';
    }

    if (message.intent === 'question') {
        return 'bg-primary-subtle text-primary-text';
    }

    if (message.intent === 'praise') {
        return 'bg-success-subtle text-success-text';
    }

    return 'bg-muted text-muted-foreground';
};

export const sentimentDotClass = (message: InboxMessage): string => {
    if (message.sentiment === 'negative') {
        return 'bg-destructive';
    }

    if (message.sentiment === 'positive') {
        return 'bg-success';
    }

    return 'bg-border-strong';
};

export const authorLabel = (message: InboxMessage): string => {
    if (message.author_name !== null) {
        return message.author_name;
    }

    if (message.author_handle !== null) {
        return message.author_handle;
    }

    return 'Someone';
};
