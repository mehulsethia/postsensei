import type { AiProviderName, Config } from '../../config.ts';
import type { Provider } from '../types.ts';
import { createFixtureProvider } from './fixture.ts';
import { createOpenAiCompatibleProvider } from './openai-compatible.ts';

const providerFor = (name: AiProviderName, gateway: Config['gateway']): Provider => {
    if (name === 'fixture') {
        return createFixtureProvider();
    }

    return createOpenAiCompatibleProvider({ name, baseUrl: gateway.urls[name], apiKey: gateway.keys[name] });
};

/** The configured providers, in failover order (INTELLIGENCE_AI_PROVIDER). */
export const providersFrom = (gateway: Config['gateway']): [Provider, ...Provider[]] => {
    const [first, ...rest] = gateway.providers;

    if (first === undefined) {
        throw new Error('At least one AI provider must be configured.');
    }

    return [providerFor(first, gateway), ...rest.map((name) => providerFor(name, gateway))];
};
