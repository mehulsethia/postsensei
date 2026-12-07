import type { Page } from '@inertiajs/core';

import { blank, filled } from '@/lib/helpers';
import type { Auth, User } from '@/types';

/**
 * Crisp support chat (`partials/crisp.blade.php` loads it when
 * `CRISP_WEBSITE_ID` is set). Public pages show the chat bubble; inside the
 * app it stays hidden, so it never covers the composer or the calendar, and
 * "Chat support" in the user menu opens it. Closing the chat hides it again.
 * Signing out resets the Crisp session, so the next visitor on this browser
 * never sees the previous user's conversation.
 */

let signedInUserId: string | null = null;
let listensForClose = false;

const crisp = (): Window['$crisp'] => window.$crisp;

const userOf = (page: Page): User | null => {
    const auth = page.props.auth as Auth | undefined;

    if (!auth || blank(auth.user)) {
        return null;
    }

    return auth.user;
};

const hideWhenClosed = (): void => {
    const chat = crisp();

    if (!chat || listensForClose) {
        return;
    }

    listensForClose = true;

    chat.push([
        'on',
        'chat:closed',
        () => {
            if (filled(signedInUserId)) {
                crisp()?.push(['do', 'chat:hide']);
            }
        },
    ]);
};

const chatIsOpen = (): boolean => {
    const chat = crisp();

    if (!chat?.is) {
        return false;
    }

    return chat.is('chat:opened');
};

export const syncSupportChat = (page: Page): void => {
    const chat = crisp();

    if (!chat) {
        return;
    }

    hideWhenClosed();

    const user = userOf(page);

    if (user === null) {
        if (filled(signedInUserId)) {
            chat.push(['do', 'session:reset']);
        }

        signedInUserId = null;
        chat.push(['do', 'chat:show']);

        return;
    }

    signedInUserId = user.id;

    if (!chatIsOpen()) {
        chat.push(['do', 'chat:hide']);
    }
};

/** Ends the Crisp conversation on this browser when the user signs out. */
export const resetSupportChat = (): void => {
    signedInUserId = null;
    crisp()?.push(['do', 'session:reset']);
};

export const openSupportChat = (user: User): void => {
    const chat = crisp();

    if (!chat) {
        return;
    }

    chat.push(['set', 'user:email', [user.email]]);
    chat.push(['set', 'user:nickname', [user.name]]);
    chat.push(['do', 'chat:show']);
    chat.push(['do', 'chat:open']);
};

export const supportChatAvailable = (): boolean => {
    return filled(crisp());
};
