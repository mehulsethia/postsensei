import { importAll } from '@/importAll';
import { readAll, readerFor } from '@/readers/index';
import { readFeatures } from '@/settings';
import type {
    CapturedPost,
    ExtensionMessage,
    Reader,
    SaveResponse,
} from '@/types';

/**
 * Runs on LinkedIn, X, Instagram and Threads. Answers the popup's "Import saved posts on this
 * page" and, once the user turns them on in the settings, adds a "Save" button to each post and
 * runs Import all. It only reads what is already on the page, and only when the user clicks.
 */
const BUTTON_CLASS = 'postsensei-save';
const MARKED = 'data-postsensei';

const reader: Reader | null = readerFor(location.hostname);
const features = { saveButtons: false, importAll: false };

const send = async (posts: CapturedPost[]): Promise<SaveResponse> => {
    const message: ExtensionMessage = { kind: 'save', posts };

    try {
        return (await chrome.runtime.sendMessage(message)) as SaveResponse;
    } catch {
        return {
            ok: false,
            error: 'The extension was updated. Reload this page and try again.',
        };
    }
};

const resultLabel = (response: SaveResponse): string => {
    if (!response.ok) {
        return 'Not saved';
    }

    if (response.created > 0) {
        return 'Saved';
    }

    if (response.updated > 0) {
        return 'Updated';
    }

    return 'Already saved';
};

const saveOne = async (
    button: HTMLButtonElement,
    element: Element,
    currentReader: Reader,
): Promise<void> => {
    const post = currentReader.readPost(element);

    if (post === null) {
        button.textContent = 'Not saved';
        button.title = "Couldn't find this post's link.";

        return;
    }

    button.disabled = true;
    button.textContent = 'Saving…';

    const response = await send([post]);

    button.textContent = resultLabel(response);
    button.disabled = response.ok;

    if (!response.ok) {
        button.title = response.error;
    }
};

const ensurePositioned = (element: HTMLElement): void => {
    if (getComputedStyle(element).position === 'static') {
        element.style.position = 'relative';
    }
};

const addButton = (element: Element, currentReader: Reader): void => {
    if (element.hasAttribute(MARKED)) {
        return;
    }

    element.setAttribute(MARKED, '');
    ensurePositioned(element as HTMLElement);

    const button = document.createElement('button');

    button.type = 'button';
    button.className = BUTTON_CLASS;
    button.textContent = 'Save';
    button.title = 'Save to PostSensei';
    button.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();
        void saveOne(button, element, currentReader);
    });

    element.appendChild(button);
};

/** Takes every Save button off the page, when the user turns them off. */
const undecorate = (): void => {
    document
        .querySelectorAll(`.${BUTTON_CLASS}`)
        .forEach((button) => button.remove());
    document
        .querySelectorAll(`[${MARKED}]`)
        .forEach((element) => element.removeAttribute(MARKED));
};

const decorate = (): void => {
    if (reader === null) {
        return;
    }

    if (!features.saveButtons) {
        return;
    }

    for (const element of reader.postElements(document)) {
        addButton(element, reader);
    }
};

const importPage = async (): Promise<SaveResponse> => {
    if (reader === null) {
        return {
            ok: false,
            error: 'PostSensei reads LinkedIn, X, Instagram and Threads.',
        };
    }

    return send(readAll(reader, document));
};

chrome.runtime.onMessage.addListener((message, _sender, sendResponse) => {
    const kind = (message as Partial<ExtensionMessage>).kind;

    if (kind === 'import') {
        void importPage().then(sendResponse);

        return true;
    }

    if (kind === 'import-all') {
        if (reader === null) {
            sendResponse({
                ok: false,
                error: 'PostSensei reads LinkedIn, X, Instagram and Threads.',
            });

            return false;
        }

        if (!features.importAll) {
            sendResponse({
                ok: false,
                error: 'Turn on Import all in the extension settings first.',
            });

            return false;
        }

        // Runs on the page after the popup closes; the panel on the page shows progress.
        void importAll(reader, send);
        sendResponse({
            ok: true,
            created: 0,
            duplicates: 0,
            updated: 0,
            held: 0,
        });

        return false;
    }

    if (kind === 'count') {
        sendResponse(reader === null ? 0 : readAll(reader, document).length);

        return false;
    }

    return false;
});

let scheduled = false;

/** Posts load as the user scrolls; new ones get a button on the next frame. */
const observer = new MutationObserver(() => {
    if (scheduled) {
        return;
    }

    scheduled = true;
    requestAnimationFrame(() => {
        scheduled = false;
        decorate();
    });
});

/** Follows the settings while the page stays open: turning Save buttons off takes them away. */
chrome.storage.onChanged.addListener((changes, areaName) => {
    if (areaName !== 'local') {
        return;
    }

    if ('importAll' in changes) {
        features.importAll = changes.importAll.newValue === true;
    }

    if ('saveButtons' in changes) {
        features.saveButtons = changes.saveButtons.newValue === true;

        if (features.saveButtons) {
            decorate();
        } else {
            undecorate();
        }
    }
});

void readFeatures().then((stored) => {
    features.saveButtons = stored.saveButtons;
    features.importAll = stored.importAll;
    decorate();
    observer.observe(document.body, { childList: true, subtree: true });
});
