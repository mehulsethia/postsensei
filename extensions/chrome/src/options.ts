import { testConnection } from '@/api';
import { PRIVACY_URL, TERMS_URL } from '@/links';
import {
    normalizeAppUrl,
    originPattern,
    readFeatures,
    readSettings,
    writeFeature,
    writeSettings,
} from '@/settings';
import type { Features } from '@/types';

/**
 * Settings: the PostSensei URL and an API key, checked against the app before they are kept, and
 * the page tools (Save buttons, Import all), each saved as soon as its box is ticked.
 */
const form = document.getElementById('settings') as HTMLFormElement;
const appUrlInput = document.getElementById('app-url') as HTMLInputElement;
const apiKeyInput = document.getElementById('api-key') as HTMLInputElement;
const result = document.getElementById('result') as HTMLParagraphElement;

const show = (text: string, tone: 'error' | 'success'): void => {
    result.textContent = text;
    result.className = tone;
};

const save = async (): Promise<void> => {
    const appUrl = normalizeAppUrl(appUrlInput.value);
    const apiKey = apiKeyInput.value.trim();

    if (appUrl === null) {
        show(
            'Enter the full PostSensei address, starting with https://.',
            'error',
        );

        return;
    }

    if (apiKey === '') {
        show(
            'Paste an API key from PostSensei > Settings > API keys.',
            'error',
        );

        return;
    }

    // Chrome asks the user once to let the extension reach this address.
    const granted = await chrome.permissions.request({
        origins: [originPattern(appUrl)],
    });

    if (!granted) {
        show(`The extension needs permission to reach ${appUrl}.`, 'error');

        return;
    }

    const connection = await testConnection({ appUrl, apiKey });

    if (!connection.ok) {
        show(connection.error, 'error');

        return;
    }

    await writeSettings({ appUrl, apiKey });
    show(
        `Connected to ${connection.workspace}. Save posts from LinkedIn, X, Instagram or Threads.`,
        'success',
    );
};

const FEATURE_INPUTS: Record<keyof Features, string> = {
    saveButtons: 'save-buttons',
    importAll: 'import-all',
};

const bindFeatures = async (): Promise<void> => {
    const features = await readFeatures();

    for (const feature of Object.keys(FEATURE_INPUTS) as (keyof Features)[]) {
        const input = document.getElementById(
            FEATURE_INPUTS[feature],
        ) as HTMLInputElement;

        input.checked = features[feature];
        input.addEventListener('change', () => {
            void writeFeature(feature, input.checked);
        });
    }
};

const bindLegalLinks = (): void => {
    (document.getElementById('privacy-link') as HTMLAnchorElement).href =
        PRIVACY_URL;
    (document.getElementById('terms-link') as HTMLAnchorElement).href =
        TERMS_URL;
};

const start = async (): Promise<void> => {
    const settings = await readSettings();

    appUrlInput.value = settings.appUrl;
    apiKeyInput.value = settings.apiKey;
    bindLegalLinks();
    await bindFeatures();
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        void save();
    });
};

void start();
