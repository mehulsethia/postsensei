<!--
DRAFT. Keep this list true: only providers PostSensei Cloud actually uses. Fill in the [bracketed]
choices once hosting, email and payments are decided, and remove any row you do not turn on.
-->

# Subprocessors

Last updated: 4 December 2026

These providers process personal data so PostSensei can run, each under terms at least as protective as our [data processing agreement](/legal/dpa). We update this page before a new provider starts; section 7 of the DPA explains how to object.

## Infrastructure

| Provider | Purpose | Location |
| --- | --- | --- |
| [Hosting provider] | Runs the app, database, queues and AI service | [Region] |
| Cloudflare | DNS, network protection, and media storage (R2) | Global |

## AI

The AI features try these providers in order and move to the next when one is unavailable.

| Provider | Purpose | Location |
| --- | --- | --- |
| Experiential Labs | AI gateway: drafts, Remix, writing help, alt text and captions | [Location] |
| OpenAI | The same features, when the gateway is unavailable | United States |
| Anthropic | Writing help, when the providers above are unavailable | United States |

## Payments, email and support

| Provider | Purpose | Location |
| --- | --- | --- |
| [Dodo Payments] | Merchant of record: subscriptions, payments and tax | [Location] |
| [Email provider] | Account and notification emails | [Location] |
| [Crisp — only if turned on] | Support chat | European Union |

## Monitoring and analytics

| Provider | Purpose | Location |
| --- | --- | --- |
| [Laravel Nightwatch — only if turned on] | Error and performance monitoring | [Location] |
| [PostHog — only if turned on] | Product analytics, with form inputs masked | [United States / European Union] |

## Integrations you turn on

These receive data only when you use them: Google (Sign in with Google, Google Drive, Google Photos), GitHub (sign-in), Canva (design import), Unsplash and Giphy (stock media).

## Not subprocessors

- **Networks you connect** (LinkedIn, Meta, X, TikTok, YouTube, Pinterest, Bluesky, Mastodon servers, Discord, Telegram, Google Business Profile) receive data because you publish to them, under their own terms.
- **AI apps you connect** through MCP (such as Claude or ChatGPT) receive data at your request, under your agreement with their provider.

## Contact

[privacy@postsensei.app]
