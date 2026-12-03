import { isConfigured, readFeatures, readSettings } from '@/settings';
import { describeSave } from '@/summary';
import type { SaveResponse } from '@/types';

/** The toolbar popup: imports what the current page shows, or sends the user to the settings. */
const element = <T extends HTMLElement>(id: string): T =>
    document.getElementById(id) as T;

const status = element<HTMLParagraphElement>('status');
const result = element<HTMLParagraphElement>('result');
const importButton = element<HTMLButtonElement>('import');
const importAllButton = element<HTMLButtonElement>('import-all');
const importAllHint = element<HTMLParagraphElement>('import-all-off');

const show = (
    target: HTMLElement,
    text: string,
    tone: 'error' | 'success' | '',
): void => {
    target.textContent = text;
    target.className = tone;
};

const summary = (response: SaveResponse): string => {
    if (!response.ok) {
        return response.error;
    }

    return `Saved: ${describeSave(response)}.`;
};

const activeTabId = async (): Promise<number | null> => {
    const [tab] = await chrome.tabs.query({
        active: true,
        currentWindow: true,
    });

    if (tab === undefined || tab.id === undefined) {
        return null;
    }

    return tab.id;
};

const countPosts = async (tabId: number): Promise<number | null> => {
    try {
        return (await chrome.tabs.sendMessage(tabId, {
            kind: 'count',
        })) as number;
    } catch {
        return null;
    }
};

const runImport = async (): Promise<void> => {
    const tabId = await activeTabId();

    if (tabId === null) {
        return;
    }

    importButton.disabled = true;
    show(result, 'Saving…', '');

    try {
        const response = (await chrome.tabs.sendMessage(tabId, {
            kind: 'import',
        })) as SaveResponse;

        show(result, summary(response), response.ok ? 'success' : 'error');
    } catch {
        show(result, 'Reload this page, then try again.', 'error');
    } finally {
        importButton.disabled = false;
    }
};

/** Starts Import all on the page, which shows its own progress; the popup then closes. */
const runImportAll = async (): Promise<void> => {
    const tabId = await activeTabId();

    if (tabId === null) {
        return;
    }

    try {
        const response = (await chrome.tabs.sendMessage(tabId, {
            kind: 'import-all',
        })) as SaveResponse;

        if (!response.ok) {
            show(result, response.error, 'error');

            return;
        }

        window.close();
    } catch {
        show(result, 'Reload this page, then try again.', 'error');
    }
};

const start = async (): Promise<void> => {
    const settings = await readSettings();

    element<HTMLAnchorElement>('open-settings').addEventListener(
        'click',
        (event) => {
            event.preventDefault();
            void chrome.runtime.openOptionsPage();
        },
    );
    element<HTMLAnchorElement>('open-saved').addEventListener(
        'click',
        (event) => {
            event.preventDefault();
            void chrome.tabs.create({ url: `${settings.appUrl}/create/saved` });
        },
    );
    importAllButton.addEventListener('click', () => {
        void runImportAll();
    });
    importButton.addEventListener('click', () => {
        void runImport();
    });

    if (!isConfigured(settings)) {
        show(status, 'Connect the extension to PostSensei first.', 'error');
        void chrome.runtime.openOptionsPage();

        return;
    }

    const tabId = await activeTabId();
    const count = tabId === null ? null : await countPosts(tabId);

    if (count === null) {
        show(
            status,
            'Open LinkedIn, X, Instagram or Threads to save posts.',
            '',
        );

        return;
    }

    const features = await readFeatures();

    show(status, `${count} posts on this page.`, '');
    importButton.disabled = count === 0;
    importAllButton.disabled = !features.importAll;
    importAllHint.hidden = features.importAll;
};

void start();
