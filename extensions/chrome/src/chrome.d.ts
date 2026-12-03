/**
 * The few Chrome extension APIs this extension uses, declared by hand so the project needs no
 * `@types/chrome` dependency (AGENTS.md: no new dependencies without approval).
 */
declare namespace chrome {
    namespace runtime {
        interface MessageSender {
            tab?: { id?: number; url?: string };
        }

        const onMessage: {
            addListener: (
                callback: (
                    message: unknown,
                    sender: MessageSender,
                    sendResponse: (response: unknown) => void,
                ) => boolean | void,
            ) => void;
        };

        const lastError: { message?: string } | undefined;

        const sendMessage: (message: unknown) => Promise<unknown>;
        const openOptionsPage: () => Promise<void>;
        const getURL: (path: string) => string;
    }

    namespace storage {
        const onChanged: {
            addListener: (
                callback: (
                    changes: Record<string, { newValue?: unknown }>,
                    areaName: string,
                ) => void,
            ) => void;
        };

        const local: {
            get: (keys: string[]) => Promise<Record<string, unknown>>;
            set: (items: Record<string, unknown>) => Promise<void>;
        };
    }

    namespace permissions {
        const request: (permissions: { origins: string[] }) => Promise<boolean>;
        const contains: (permissions: {
            origins: string[];
        }) => Promise<boolean>;
    }

    namespace tabs {
        interface Tab {
            id?: number;
            url?: string;
        }

        const query: (query: {
            active: boolean;
            currentWindow: boolean;
        }) => Promise<Tab[]>;
        const sendMessage: (
            tabId: number,
            message: unknown,
        ) => Promise<unknown>;
        const create: (properties: { url: string }) => Promise<Tab>;
    }
}
