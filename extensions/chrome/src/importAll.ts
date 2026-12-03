import { DAILY_LIMIT, limitReachedMessage, remainingToday } from '@/dailyLimit';
import { readAll } from '@/readers/index';
import { describeSave } from '@/summary';
import type { CapturedPost, Reader, SaveResponse } from '@/types';

/**
 * Import all: saves every post on a Saved or Bookmarks page by scrolling it the way a person
 * would, started by a click and stoppable from a panel on the page. Each round saves the posts
 * not sent yet, then loads more (LinkedIn's "Show more results" button, else one screen of
 * scrolling) and waits a random 1.5 to 3 seconds. It stops when nothing new loads for a few
 * rounds, at `MAX_POSTS`, when today's limit for the network is reached (it does not start
 * scrolling at all once it is), or when the user clicks Stop. Turned on in the settings only.
 */
export const MAX_POSTS = DAILY_LIMIT;
export const IDLE_ROUNDS = 3;
const MIN_WAIT_MS = 1500;
const MAX_WAIT_MS = 3000;
const LOAD_MORE = /^(show more results|show more|load more)$/i;
const PANEL_ID = 'postsensei-import-panel';

type Send = (posts: CapturedPost[]) => Promise<SaveResponse>;

interface Run {
    stopped: boolean;
}

let current: Run | null = null;

const wait = (milliseconds: number): Promise<void> =>
    new Promise((resolve) => setTimeout(resolve, milliseconds));

const humanPause = (): Promise<void> =>
    wait(MIN_WAIT_MS + Math.random() * (MAX_WAIT_MS - MIN_WAIT_MS));

const panel = (): {
    status: HTMLParagraphElement;
    stop: HTMLButtonElement;
    root: HTMLDivElement;
} => {
    document.getElementById(PANEL_ID)?.remove();

    const root = document.createElement('div');
    const status = document.createElement('p');
    const stop = document.createElement('button');

    root.id = PANEL_ID;
    stop.type = 'button';
    stop.textContent = 'Stop';
    root.append(status, stop);
    document.body.appendChild(root);

    return { status, stop, root };
};

/** A visible "Show more results" button, which LinkedIn's Saved page uses instead of endless scrolling. */
const loadMoreButton = (): HTMLButtonElement | null => {
    const buttons = [...document.querySelectorAll('button')].filter((button) =>
        LOAD_MORE.test((button.textContent ?? '').trim()),
    );
    const visible = buttons.find(
        (button) => button.offsetParent !== null && !button.disabled,
    );

    if (visible === undefined) {
        return null;
    }

    return visible;
};

const loadMore = (): void => {
    const button = loadMoreButton();

    if (button !== null) {
        button.click();

        return;
    }

    window.scrollBy({
        top: Math.round(window.innerHeight * 0.85),
        behavior: 'smooth',
    });
};

export const isImporting = (): boolean => current !== null;

export const importAll = async (
    reader: Reader,
    send: Send,
): Promise<SaveResponse> => {
    if (current !== null) {
        return { ok: false, error: 'Already importing this page.' };
    }

    if ((await remainingToday(reader.network)) === 0) {
        const view = panel();
        const error = limitReachedMessage(reader.network);

        view.status.textContent = `PostSensei: ${error}`;
        view.stop.textContent = 'Close';
        view.stop.addEventListener('click', () => view.root.remove());

        return { ok: false, error };
    }

    const run: Run = { stopped: false };
    const view = panel();
    const sent = new Set<string>();
    let saved = 0;
    let duplicates = 0;
    let updated = 0;
    let held = 0;
    let idle = 0;

    current = run;
    view.stop.addEventListener('click', () => {
        run.stopped = true;
    });

    try {
        while (!run.stopped && idle < IDLE_ROUNDS && sent.size < MAX_POSTS) {
            view.status.textContent = `PostSensei: importing… ${describeSave({ created: saved, updated, duplicates, held })}`;

            const fresh = readAll(reader, document)
                .filter((post) => !sent.has(post.url))
                .slice(0, MAX_POSTS - sent.size);

            if (fresh.length === 0) {
                idle++;
            } else {
                idle = 0;

                // Today's limit ran out after the last batch: hold the rest, stop scrolling.
                if ((await remainingToday(reader.network)) === 0) {
                    held += fresh.length;

                    break;
                }

                fresh.forEach((post) => sent.add(post.url));

                const response = await send(fresh);

                if (!response.ok) {
                    view.status.textContent = `PostSensei: stopped. ${response.error}`;

                    return response;
                }

                saved += response.created;
                duplicates += response.duplicates;
                updated += response.updated;
                held += response.held;

                // Today's limit is reached: scrolling on would only read posts it cannot save.
                if (held > 0) {
                    break;
                }
            }

            loadMore();
            await humanPause();
        }

        view.status.textContent = `PostSensei: done. ${describeSave({ created: saved, updated, duplicates, held })}.`;
        view.stop.textContent = 'Close';
        view.stop.addEventListener('click', () => view.root.remove());

        return { ok: true, created: saved, duplicates, updated, held };
    } finally {
        current = null;
    }
};
