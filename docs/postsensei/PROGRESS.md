# Progress

Last updated December 2, 2026. The founder accepted Phases 0 and 1 and authorized Phase 2. Phase 1 is committed locally as `3d689bf0`, Phase 2 as `ab6af653`, and the design pass as `0f8a5f1` on `feat/postsensei-design`. Nothing is pushed. The product vision was widened to the full PostSensei (Eden + Founder OS + TryPost); see [Vision](PRODUCT_VISION.md).

| Milestone | Status |
| --- | --- |
| 0.1 License and repository identity | Verified at the exact commit. AGPL-3.0-only. Release and proprietary licensing decisions remain open. |
| 0.2–0.4 Code, workflows and features | Source traces cover the main web, REST, MCP, provider, queue, data and analytics paths. See [current architecture](CURRENT_ARCHITECTURE.md) and [inventory](EXISTING_FEATURES.md). |
| 0.5–0.6 Provider and reference review | Main external integrations and six Composio toolkits documented. Compared sampled sibling commits and public product evidence. Live grants and the Black Friday offer are unverified. |
| 0.7 Local readiness | Locked installs, Artisan startup and Vite build succeeded in a temporary checkout. Focused tests passed 418/418 with Herd PHP 8.4 and Imagick. PHP 8.5 without Imagick produced 51 failures. See [exact test results](LOCAL_SETUP.md). PHP 8.5 extension compatibility, browser and full asynchronous runtime remain Phase 1 checks. |
| 0.8–0.10 Gaps, architecture and phases | Gap matrix, data boundaries, gateway, autonomy policy, migration and exit criteria prepared. |

Recent changes are documentation, shared agent entry points and a scoped ignore exception for the documentation directory. Phase 1 carries forward those records. [Founder handoff](USER_HANDOFF.md)

## Landing page makeover (December 8, 2026)

The founder asked for the landing page to stop looking like TryPost's while keeping the colours and the Helvetica font. The plan is `landing-redesign/PLAN.md` (and its PDF); the founder approved the structure and deferred the font change. Copy is unchanged except the new section headings.

- **Header** (`LandingHeader`, shared by every marketing page): full-width bar, see-through at the top, solid with a hairline once scrolled; lime underline on hover; ink "Start for $0".
- **Hero**: left-aligned with a lime highlighter under "on autopilot", the rotating agent name kept; the floating network tiles and the tinted rounded panel are gone. The demo sits below, tilted back and flattening as it scrolls in (`composables/landing/useScrollProgress.ts`).
- **Orbit** (`LandingNetworks`, replaces the marquee): PostSensei at the centre, agents on an inner ring, networks on an outer ring turning the other way, a lime spoke to a live network every few seconds; still under reduced motion.
- **How it works** (`LandingStory`, replaces `LandingBrandBrain`, `LandingCreate` and `LandingPublish`, removed): six steps on a rail with a pinned stage that swaps mocks with parallax; stacked on phones. `LandingAccordion` became a rail list (same test ids).
- **New `LandingDetails`** grid (threads and polls, LinkedIn comment, approvals, inbox, queue, media library, workspaces, channel time zones, own AI key), **audiences** as an editorial list, **Your AI** full-bleed with a terminal, **FAQ** with a pinned heading, **closing band** full-width lime, outlined wordmark. Section labels via `LandingEyebrow`.
- Pricing, networks (index and each network) and AI agents (index and each agent) follow the same look: a shared left-aligned hero on a dot field (`LandingPageHero`), hairline grids instead of rounded cards, `LandingFeature` as text beside a framed stage that rises in on scroll (no more alternating sides), full-bleed ink bands for "Your AI" and "Connect", and the agent demo in a tilt frame (`LandingTiltFrame`). Every test id is kept.
- The MCP page (`McpServer.vue`) follows too: the URL in an ink terminal card, the connecting apps as a tile grid beside it, the demo in the tilt frame, and hairline grids below. `McpPageTest` passes.
- Verified: LandingPageTest, NetworkPagesTest, AgentPagesTest, CookieConsentTest (browser) and the pricing, network and agent feature tests, 59 passed (443 assertions); vue-tsc, ESLint, Prettier and the build clean; no horizontal overflow at 390 px.
- Validation (guarded test environment): Landing, Network, Agent and Cookie consent browser tests 25 passed, after `LandingPageTest`'s feature-point test moved from `#publish` to `@landing-story-stage`. `vue-tsc`, ESLint and Prettier clean; build passes. Checked by hand at 1440px and 390px.

## New logo (December 7, 2026)

- The founder's logo (a "P" with a paper plane on lime) replaces the drawn mark everywhere: `AppLogo.vue` shows `public/images/logo-mark.png`, a 256px crop (51 KB) of the source art; the docs and legal pages use the same image; `favicon.png` (192px), `favicon.ico` (16/32/48) and `apple-touch-icon.png` are cut from it; `favicon.svg` is gone; the email header `images/emails/logo-header.png` was rebuilt at the same size. The source art lives in `design/brand/` (gitignored and dockerignored, 50 MB). `ConnectConfirmationTest` now looks for the logo's `img`.
- December 8, 2026: the founder's new art (the same "P" and plane, smooth instead of textured) replaces it. `logo-mark.png`, `favicon.png`, `favicon.ico`, `apple-touch-icon.png` and the email header's mark are cut from `design/brand/postsensei-logo-v2.png`. The MCP server icon and the README use `images/logo-mark.png`; the old `images/postsensei`, `images/trypost`, `icon.png` and `logo-dark/light.png` are deleted.

## Extension subscription message, store notes, Nightwatch (December 7, 2026)

- The extension now explains a `402` (no active subscription) and links to billing (`extensions/chrome/src/api.ts`), covered by a new Playwright test. `npm run extension:test`: 18 passed (with `PLAYWRIGHT_BROWSERS_PATH` set to the project cache).
- The extension stays open source (DECISIONS.md 036). Chrome Web Store steps, privacy answers and reviewer instructions are in User Handoff.
- Nightwatch is live on the Oracle server: token, `LOG_CHANNEL=stack`, `LOG_STACK=single,nightwatch`; the agent listens on 127.0.0.1:2407 (version 1.30.6). `.env` backed up to `.env.bak-nightwatch`. Not committed or deployed yet: the extension change and these docs.

## Cookie consent, notes caret, commit and deploy (December 7, 2026)

- **Cookie consent banner** (`CookieConsentBanner.vue`, `lib/cookieConsent.ts`, `lib/tagManager.ts`): PostHog starts and Google Tag Manager loads only once their category is granted; Accept all, Reject all, or per category; kept in the `postsensei_consent` cookie for 180 days; Cookie settings in the landing footer and the account menu. The GTM snippet and its noscript iframe left the Blade layout (`partials/consent.blade.php` now only names the container and the cookie policy URL). Copy in `lang/*/cookie_consent.php` (17 locales), button budgets in the single-line fixture, cookie policy updated. Decision 035.
- **Notes caret**: not a user-facing bug. With real keystrokes typed the instant the panel opens, 8 of 8 runs kept the text in order; only Playwright's `fill` (select-all plus insert in one step) raced ProseMirror while the notes loaded, which the test already waits out.
- `brandBrainBrowserUser()` and `fakeBrandBrainForBrowser()` moved to `tests/Pest.php`, so `CreateRemixTest` also passes when run alone.

Validation: `tests/Browser/CookieConsentTest.php` 5 passed; cookie consent, single-line copy, legal pages, help menu and localization parity feature tests 129 passed; `vue-tsc` and ESLint clean.

## Email through Resend, and founder emails (December 6, 2026)

- Production sends email through Resend (`resend/resend-php`, `MAIL_MAILER=resend`, `RESEND_API_KEY`) from `hello@postsensei.app`; the domain is verified in Resend (Tokyo region, Cloudflare records). Before this, `MAIL_MAILER=log` meant no email reached anyone: verification, password reset and invites now arrive. Incoming mail to `@postsensei.app` is forwarded to the founder's Gmail by Cloudflare Email Routing (the Namecheap forwarding records were removed). DMARC is `p=none`.
- Every email uses the brand palette (lime buttons, ink text, olive accents: `maizzle/tailwind.config.js`).
- Telegram and YouTube are live; Pinterest and Discord stay coming soon (Pinterest and Discord's team both need a business email or a Stripe country).
- **Founder emails** (decision 031): welcome (10 minutes after signup), check-in (days 3 to 7, asking for a channel or a first post), trial ending (2 days before; the card trial says when and how much it charges, the no-card trial asks to subscribe) and stopped posting (14 quiet days after posting, once per quiet spell). Sent by `lifecycle-emails:send` every 15 minutes (`SendLifecycleEmails`), to account owners only, at most one a day except the trial reminder, recorded in `lifecycle_emails`. From "Mehul from PostSensei", replies to `hello@`. English only; copy in `maizzle/templates/founder-*.html`. A one-click unsubscribe (signed `emails/unsubscribe/{user}`, RFC 8058 header) turns off the new "Tips from the founder" switch in notification settings (16 locales). Off unless `LIFECYCLE_EMAILS_ENABLED=true`.
- Tests: lifecycle (16), notification preferences, mail rendering and morph map, 79 passed. Pint, ESLint, types and the build are clean.

## Translations, deletion of Brand Brain data, legal pages, test fixes (December 6, 2026)

- **Brand Brain, Remix and Carousels in every locale** (decision 034): 444 strings moved to `lang/<locale>/brand_brain.php`, `remix.php` and `carousels.php` in all 17 locales, including entry kinds, goals, lengths, the 12 frameworks (steps and uses), carousel layouts, sizes and presets, server messages (Remix and thread import errors, flashes, the closing slide, the import notice) and the service errors people meet. The enums keep English labels for the contract, MCP and prompts. Carousel "Swipe" hints follow the user's language.
- **Deleting a workspace deletes its Brand Brain** (privacy policy promise): `PurgeWorkspace` queues `PurgeIntelligenceWorkspace`, which calls the service's new `DELETE /v1/workspace` (ability `workspace.purge`); migration 0004 lets the append-only entry history be deleted only inside that purge. Server backups keep 14 days, inside the 90 the policy states.
- **Legal pages filled**: Kaizen Ventures (sole proprietorship of Mehul Sethia, Kolkata), Indian law and Kolkata courts, hello@postsensei.app for every contact, the founder as DPDP grievance officer, no refunds for partial periods (as TryPost), TryPost's retention (account data and media within 30 days, scheduled posts at once, backups within 90 days), Oracle Cloud Mumbai, Resend, Dodo Payments, Crisp, Nightwatch, PostHog, Google Tag Manager, and AI providers chosen by each workspace. A lawyer's review is still advised. The session cookie is now `postsensei-session` (everyone signs in once more after deploy).
- **Tests fixed**: `CreateRemixTest` (Create tabs include Saved), `InsightsFiltersTourTest` (signing out goes to the landing page and signing in reopens the last page), `PostNotesTest` (typed before the notes panel finished opening, whose focus moved the caret). The guarded test command now also unsets `INTELLIGENCE_ENABLED`, `CRISP_WEBSITE_ID` and AI keys; running the Intelligence service tests against `postsensei_test` while a Laravel suite runs dropped the Laravel tables mid-run twice, so run them apart.
- **Server wiring**: PostHog's browser keys reach the image build from the server `.env`; the container runs the Nightwatch agent when `NIGHTWATCH_ENABLED=true` and a token is set.

Validation: Intelligence, Remix, Carousel, AI, Saved, workspace, localization parity, single-line copy and legal pages feature tests pass; browser tests for Brand Brain, Remix, Carousels, Create, settings sidebar, sidebar menu, notes (28) and the Insights tour pass; Intelligence service 142 (4 new purge tests).

**Full suites on all of today's changes** (fresh snapshot, nothing else on the test database): Unit + Feature 12,253 passed, 1 todo, 2 failed, both the documented `SyncOwnedMediaConcurrencyTest` CREATEDB exclusion; Browser 1,497 passed, 1 failed, `MediaEditorTest` (thumbnail slider set before the video's length was read, so it clamped to 0), fixed by waiting for the slider's range and passing on reruns. Follow-up: a note typed in the instant the notes panel opens can lose its caret position when the panel takes focus.

## Full test run, workspace AI keys, Crisp (December 6, 2026)

**Full suites** (guarded test environment, at `d43ead04`, real AI and OAuth keys unset): Unit + Feature 12,219 passed, 1 todo, 2 failed, both the documented `SyncOwnedMediaConcurrencyTest` exclusion (the test role cannot `CREATEDB`). Browser suite: see below.

**Workspace AI keys** (decision 032): Settings > AI lets admins add an OpenAI, Anthropic, Google Gemini or OpenRouter key, checked with the provider before saving and stored encrypted; one key is in use per workspace. Every in-app AI feature (writing assistant, alt text, ideas, Remix screenshots, repurpose shortening) runs on it through `WorkspaceAi::run()`, and Brand Brain drafts and Remix angles send it to the Intelligence service (`X-AI-Credential`). Without a key, Cloud refuses in-app AI and points to MCP; self-hosted falls back to its own keys. Refused keys, spent balances, rate limits, missing models and outages each get their own prompt (`AiKeyProblemDialog`), a refused or spent key is recorded and every admin is emailed once (`AiKeyProblemMail`). Copy in all 17 locales.

**Crisp** (decision 033): loaded when `CRISP_WEBSITE_ID` is set; bubble on public pages, hidden in the app and opened from **Chat support** in the user menu; signing out resets the conversation.

Validation: new `WorkspaceAiKeyTest` 17; AI, Intelligence, Remix, Repurpose, Mail, Create, localization parity, single-line copy and help menu 867; Unit 2,197; Intelligence service 138 (new: key header, routes at zero cost, refused key, missing model, spent quota, `max_tokens` for Gemini, JSON inside a code fence). Pint, Prettier, ESLint, `vue-tsc` and the service typecheck clean. Not tested against the real providers: each provider's live error bodies were matched from their documentation.

Next: Brand Brain, Remix and Carousels move to all locales (founder decision December 6, 2026, replacing decision 017's English-only rule for them).

## Coming-soon networks (December 5, 2026)

- Networks are released one by one. A network whose `*_ENABLED` flag is false on Cloud is "Coming soon" (`Platform::comingSoon()`, shared as the `comingSoonPlatforms` once prop; never on a self-hosted install). Turning the flag on releases it everywhere at once.
- In the app, the connect grid shows each one as a dashed card with a translated "Coming soon" badge (`channels.coming_soon`, 16 locales) that cannot be picked.
- On the marketing pages, a "Coming soon" pill appears in the networks menu, on the networks page and its cards, in the footer and in the network page's hero (with a note). The network FAQ answers, the composer and inbox lines, the analytics count and the Instagram repurpose list are built from the list (`useComingSoon()`, `answerFor` / `bodyFor`). Sample mocks use only live networks.
- Google Business Profile is retired on Cloud (founder decision December 5, 2026): `GOOGLE_BUSINESS_ENABLED=false`, never listed as coming soon, no network page (`/channels/google-business-profile` is 404) and gone from every marketing list. Its backend code stays.
- Static copy to restore when the network ships: the LinkedIn page's tagline, title, intro and first-comment lines (now profile only, until `linkedin-page` is on).
- Production `.env` must set `X_ENABLED`, `TIKTOK_ENABLED`, `YOUTUBE_ENABLED`, `PINTEREST_ENABLED`, `TELEGRAM_ENABLED`, `DISCORD_ENABLED` and `GOOGLE_BUSINESS_ENABLED` to `false` (`LINKEDIN_PAGE_ENABLED` already is). LinkedIn, Threads, Instagram, Facebook, Bluesky and Mastodon stay live (the last two need no app credentials).
- Tests: Feature (networks, agents, single-line copy, localization parity, Unit) 2312 passed; Browser (networks, connect dialog, agents, landing) 34 passed. Lint, types, Pint and the build are clean.

## Social network pages (December 5, 2026)

Modelled on TryPost's `/channels` pages and rewritten for PostSensei (English only). `/channels` groups the 13 networks with their formats, then one post per network, analytics and an FAQ; `/channels/{network}` is one template: hero with formats and a scheduled-post preview, the network's own features (settings mock, points), analytics (only the 9 networks with a collector, listing the metrics that collector reads), posting times, Repurpose (not on X or Google Business Profile, as on TryPost), a "let your AI run it" band linking to the agent pages, an FAQ and the other networks. Slugs are `App\Enums\Landing\NetworkPage` (`networks.index` / `networks.show` at `/channels`, no clash with the app's `channels/{account}/…` routes); copy is `resources/js/lib/networks.ts`. Formats, limits and media counts were checked against `ContentType` and `Platform`. The header gained a "Social Networks" menu; the landing's section links now show from `xl` so the header no longer wraps at 1024px. The footer's Channels column links the pages instead of the docs. LinkedIn copy names Company Pages, which need `LINKEDIN_PAGE_ENABLED` (off locally until LinkedIn approves the Community Management API).

Validation (guarded test environment): `NetworkPagesTest` feature 17 and browser 2, with the agent, landing and pricing tests passing. `vue-tsc`, ESLint, Prettier and Pint clean; build passes. The full suites were not run.

## AI agent pages (December 5, 2026)

Modelled on TryPost's `/agents` pages and rewritten for PostSensei (English only, like the landing page). `/agents` lists nine agents (Muse, OpenClaw, nanoclaw, Paperclip, Grok Bot, Hermes Agent, Dots, agentes.chat, OpenBot) with a search; `/agents/{agent}` is one template per agent: the hero with the landing's desktop demo speaking as that agent, four "what to ask" sections (insights, filling the queue, versions per network from the Brand Brain, approvals), the setup steps with the real MCP URL to copy, what you can ask, an FAQ and links to the other agents. Slugs are `App\Enums\Landing\AgentPage` (unknown slug 404s); copy is `resources/js/lib/agents.ts`. The header has an "AI Agents" menu and the footer's AI Agents column links each page. Every promise maps to an existing MCP tool; an agent cannot send a post to a named approver, so that section is about an approver's agent approving instead. What each agent is and how it is set up comes from TryPost's pages and was not checked against the agents' own docs. The landing hero's Google link moved into `useGoogleSignup`, and `LandingAgentDemo` takes an `agents` prop.

Validation (guarded test environment): `AgentPagesTest` feature 13 (every page, 404, landing off, enum and copy lists equal) and browser 3 (menu to page, search and empty state, settings-form agents show the URL), with `PricingPageTest` and `LandingPageTest` passing. `vue-tsc`, ESLint, Prettier and Pint clean; build passes. The full suites were not run.

## AI through the Experiential Labs gateway, with paid fallback (December 2, 2026)

Free tokens first, paid APIs after (decision 025). App AI features try the Experiential Labs gateway (`gpt-6-luna`), then OpenAI, then Claude, moving on at a 429, 402 or 503; the agents' `#[Temperature]` was removed because OpenAI and Claude refuse it. Brand Brain Generate now calls real models through a new OpenAI-compatible adapter in the Intelligence service, gateway first and OpenAI after, with per-attempt provider records. `./dev status` no longer reports a running service as unreachable.

Validation: a live Generate on the demo brand ran on `explabs / gpt-6-luna` with an actual cost of $0.00; live agent calls succeeded on the gateway, OpenAI and Claude, and a simulated `free_limit_reached` moved the shortener to OpenAI. Laravel: `tests/Feature/Ai`, `Repurpose`, the idea tests and `Intelligence` passed (307 and 106), including a new failover test that fails without the change. Service: typecheck clean, 119 tests passed (11 new: adapter and failover, the failover ones checked to fail without the change). Pint clean. Full suites not rerun.

## First test payment: fixes (December 5, 2026)

The founder's first test checkout failed and Processing never stopped waiting. Three causes, three fixes:
- **No trial:** the founder signed in rather than following a Start for $0 link, so no offer was claimed and checkout charged the full price. `DEFAULT_OFFER` (`ft7d` in production) is now claimed at the Welcome plan step for any owner without an offer (`ClaimDefaultOffer`), so the plan step shows 7 days free and checkout sends the trial.
- **Card refused:** Dodo priced the founder in INR (adaptive currency, ₹1,837); INR subscriptions need an RBI mandate (UPI, RuPay), so Dodo refused the test Visa ("This payment method can't be used here"). Checkout now sends `billing_currency: USD` and `allow_currency_selection: false`.
- **Processing hung:** a failed return now shows "Your payment didn't go through" with Try again (16 locales).

Validation: new tests for each (default trial claimed and beaten by a claimed offer, former customer excluded; USD and no picker in the session; failed return in feature and browser tests), each failing before its change; billing, Welcome, offer and checkout tests 271, billing browser tests 14 (the billing page tests still used the Stripe fake and are now on Dodo's), copy tests 83, `vue-tsc`, ESLint, Prettier, Pint clean.

## Footer, Start for $0, hero logos, MCP check (December 5, 2026)

- **Footer** in TryPost's layout (`lib/footer.ts`): Features, Channels with network icons, AI Agents, MCP, Resources with Account, Company. Pages not built yet show as text until they exist; open source stays a footer line and a Source code link.
- **Start for $0**: the navbar button, and every sign-up link and Google sign-up on the marketing pages, carry `?offer=ft7d` (`SIGNUP_OFFER`): 7 days free with a card at Dodo checkout, nothing charged before day 8. The `ft7d` row (trial 7, card required, first subscription only) is in the production database. Pricing says so in its cards and FAQ.
- **Hero logos**: OpenClaw drew nothing (the package's `openclaw` file has only a gradient; `openclaw-moltbot-clawdbot` is used) and Grok drew white on white (now follows the text color). A browser test checks each of the 8 names paints a visible logo; it failed on both before the fix.
- **Status page**: dropped by the founder.
- **MCP check (production)**: OAuth discovery, dynamic client registration, the authorize redirect to login and the 401 challenge all correct through Cloudflare; Cloudflare does not block AI user agents; the server reaches OpenAI's egress list; the MCP and parity suites pass (2,067). MCP answers 402 for an account without app access, so an account needs a subscription or the trial before Claude or ChatGPT can use it.

## Pricing page, rotating hero, Dodo test mode live (December 4, 2026)

- **Pricing** (`/pricing`, `PricingController`, `pages/Pricing.vue`, copy in `lib/pricing.ts`): two plans with every feature in both, a monthly/yearly toggle (2 months free), what every plan includes and a pricing FAQ; linked from the landing header and footer, whose section links now go to the landing page from any page. English only like the landing page; every line is true today (no trial, chat support or testimonials).
- **Hero**: the headline now cycles on its own clock through AI agents, Claude, ChatGPT, OpenClaw, Paperclip, Cursor, Gemini and Grok (`HERO_AGENTS`); reduced motion keeps "AI agents". The demo below still alternates Claude and ChatGPT.
- **Dodo test mode on postsensei.app**: test key, webhook secret and the four products on the server; plans seeded with their product ids; `SELF_HOSTED=false`, so sign-up is open behind the plan step. A checkout started on the server created the Dodo customer and returned a `test.checkout.dodopayments.com` session. The Workspaces yearly product is $999 in Dodo against $990 in the app.

Validation: pricing feature tests 2, landing browser tests 6 (headline cycles, pricing toggle), `vue-tsc`, ESLint, Prettier and Pint clean, build clean. Not yet done: a paid test checkout and its webhook (needs a test card in the browser).

## Billing on Dodo Payments (December 4, 2026)

Stripe and Laravel Cashier are replaced by Dodo Payments (decision 030): checkout on the Welcome plan step and Subscribe now, plan changes, the customer portal, cards, discounts and paid charges on the billing page, invoice PDFs, cancellation on account delete, and signed webhooks that keep a local subscription, the plan, offers, the first payment and the PostHog billing events in step. Offer rules are unchanged; the 7-day trial is now exactly 7 days. Copy that named Stripe now says "Manage billing" and "the billing portal" in all 16 locales, with a new plan-change error. Rate limits are also counted per route now (see below), and the Google sign-in keys are live.

Validation: new tests for the webhook (signature, stale timestamps, replay, re-read on a late delivery, plan set and cleared, grace period, trial, offer redemption, first payment, every PostHog event, the return page syncing only its own customer's subscription), checkout (customer once, metadata, offers, trials, yearly, plan other than Socials), plan change (proration, discount dropped on yearly, refused charge), cancellation, cards, discounts (including yen), invoices and their paging; the 15 test files of Stripe-only classes were removed with them and the one-time October backfill's migration test, which reads Stripe columns that no longer exist; the billing-adjacent tests were converted. Full Feature and Unit suites: 12,164 passed; the two `SyncOwnedMediaConcurrencyTest` cases need a test database user allowed to create databases (local environment, unrelated), and one carousel test failed on a render folder an earlier interrupted run left behind, passing after it was removed. The guarded command needs `memory_limit=3G` for the whole suite at once. `vue-tsc`, ESLint, Prettier and Pint clean. Not yet run against Dodo itself: it needs the test-mode key, products and webhook secret.

## Rate limits counted per route (December 4, 2026)

The founder's first password change on the live site got a 429. Laravel keys a plain `throttle:<max>,<minutes>` by user (or IP) alone, so every such route shared one counter: a few tour, survey and MCP card requests after sign-in used up the password route's six a minute. `App\Http\Middleware\ThrottleRequestsPerRoute` replaces the `throttle` alias and adds the route to the key; named limiters (`throttle:mcp-oauth`) are unchanged. Validation: a new test (six tour requests, then a password change) failed with the same 429 before the change, plus one that the password route still stops at six; all 1,712 tests touching rate limits, auth and tours passed; Pint clean. Deployed, with Google sign-in turned on in production (the redirect sends `https://postsensei.app/auth/google/callback`).

## Hosting on Oracle Cloud (December 4, 2026)

PostSensei Cloud is deployed on the founder's Oracle Cloud Always Free tenancy (decision 029). The assistant VM was resized to 1 OCPU / 10 GB (its user services came back on their own, `Linger=yes`), and a new `postsensei` VM (3 OCPUs, 14 GB, 100 GB, Ubuntu 24.04 ARM, 130.210.69.99) runs the Compose stack in `deploy/oracle`: the app image built on PHP 8.4 with Chromium, the Intelligence service in its own image, PostgreSQL 18 and Redis 8, behind Cloudflare Tunnel once the domain moves. Production secrets were generated fresh and live only on the server. Carousels now accept `CAROUSEL_CHROME_NO_SANDBOX` for the container; `.dockerignore` no longer lets nested `.env` files into the image. The founder's owner account exists; open sign-up stays off (`SELF_HOSTED=true`) until billing.

Validation on the server: every container healthy; `/up`, `/`, `/legal/terms`, `/login` and the docs host answer 200; Horizon, Reverb and the scheduler running; the Intelligence service ready with its own role and its 3 migrations; the Passport key loads; a real carousel rendered by Chromium (2 PNGs at 1080 × 1350 and a PDF); the first nightly dump written. Locally: carousel tests 75 (the new sandbox test failed before the change), Pint clean. Live the same day through Cloudflare Tunnel (`postsensei.app` and `docs.postsensei.app` to `http://app:80`): pages, built assets and docs answer over HTTPS with secure cookies; the founder's sign-in works; the Reverb websocket upgrades (101) through Cloudflare; the session records the visitor's real IP, so `TRUSTED_PROXIES` works through the tunnel. Not yet checked: OAuth connects and publishing (the developer portals still point at `postsensei.test`).

## Legal pages (December 4, 2026)

PostSensei had no legal pages of its own (TryPost's live on its website). Five drafts are now served on the app's own host at `/legal/<page>` (`LegalController`, Markdown in `resources/legal`, the docs styling, listed in `config/legal.php`, off with `LEGAL_PAGES_ENABLED=false` for other installs), with the two Chrome extension pages moved there from the docs site; modelled on the structure of TryPost's pages and rewritten for PostSensei: terms of service, privacy policy, cookie policy, data processing agreement and subprocessors. They add what TryPost's lack: AGPL-3.0 instead of FSL, the AI features and providers (gateway, OpenAI, Anthropic, no training), connected AI apps through MCP, Brand Brain, Saved and Remix (other people's posts), the Inbox (commenters' data), Google's Limited Use statement and YouTube API terms, network data deletion, Dodo Payments as merchant of record, and India's DPDP Act. `LEGAL_TERMS_URL` and `LEGAL_PRIVACY_URL` point login and register at them, and the extension pages link to them. Every company detail, the hosting region, providers not chosen yet, retention periods, refund policy and governing law are [bracketed]. Validation: `LegalPagesTest` (every page on the app host for guests and members, index, unknown page, turned off, not on the docs host; it failed before the route existed), docs and legal-link tests passed; the guarded test command now unsets the two legal URLs.

## Google sign-in (December 4, 2026)

Google sign-in and sign-up were already built (inherited `GoogleController`, `google-auth` Socialite driver, the buttons on login, register and the landing page, connect and disconnect under Profile > Login) and only needed `GOOGLE_AUTH_ENABLED=true` and a client. One gap fixed: on a self-hosted install, Google and GitHub sign-up asked for an invite even where `LOCAL_REGISTRATION_ENABLED` opens the email form locally; `PreservesInvite::resolveInviteForRegistration()` now follows the same rule as `EnsureRegistrationEnabled`. Validation: a new test for both providers (failed before the change), and the auth suites (181) passed. Pint clean. The full suites were not rerun.

Founder action: create the Google OAuth client and fill the `.env` keys (see User Handoff).

## Open source release and landing page (December 4, 2026)

PostSensei goes open source under AGPL-3.0 (decision 028). Guests on `/` now see a landing page (Brand Brain, Create, Publish, your AI, open source, FAQ) linking the public source code; signed-in users still go to Home. `NOTICE` records the modification. The MCP icon is the PostSensei mark, the Welcome software step shows competitors by initial, sessions use Tabler icons, emails no longer load Google Fonts, and the README describes PostSensei.

Secret scan before going public: gitleaks over all 1,113 commits found 13 matches, all test fixtures or placeholders; none of the real values in the local `.env` files appears anywhere in history.

Validation: landing feature and browser tests 5, MCP server icon 2, Welcome and sessions browser tests and the software enum 33, mail rendering 89; `vue-tsc`, ESLint, Prettier, Pint and the build clean. The full suites were not rerun.

Redesign the same day (founder feedback: the first version read as generic): the landing page now shows the product working, in the brand's lime and ink.
- **Hero demo.** The user's AI (Claude or ChatGPT, switching each pass) plans a week in PostSensei: the request types out, the Brand Brain and playbook reads tick off, and each scheduled post lands on the calendar.
- **Feature sections.** Each feature has a live mock of the app (Brand Brain, the composer, Saved and Remix, carousels, the calendar, insights) beside an accordion that advances on its own and drives the mock.
- **Around them.** A drifting row of the 13 networks, audience cards, a dark band listing the MCP tools and the AI apps that connect, a repository card with the measured language mix, and a closing call to action.
- **Motion.** The demos play only while on screen, and visitors who prefer reduced motion see the final frame. The landing tints are tokens in `app.css` (`--landing-*`).
- **Shared sign-in query.** `useSocialSignupQuery` now holds the language, zone, week start and clock that Google and GitHub sign-in send, for the auth pages and the landing page.

Validation: landing browser tests 4 (the demo reaches "Week scheduled.", a point drives its mock), home 3, signup preferences 17; `vue-tsc`, ESLint, Prettier and the build clean; checked at 1440px and 390px with no horizontal overflow.

## Create > Saved and the Chrome extension (December 3, 2026)

Posts liked on LinkedIn, X, Instagram and Threads can be saved to **Create > Saved** with a Chrome extension (a Save button on each post, or import a Saved or Bookmarks page) or by pasting a link, then remixed or kept as ideas (decision 027). Claude reads them with `list-saved-items-tool`. Reddit was dropped by the founder.

Validation (guarded test environment): Saved, Remix, API and MCP tests 120 + 54, MCP authorization parity, annotations and pagination 606, docs 16, Create Saved browser 3 (the text-as-text test fails when the card renders HTML). Extension: 9 Playwright tests (readers on fixtures of each network, and the built extension saving and importing against a faked app). The readers were also run on live logged-out pages of Threads, X and Instagram, which caught a date and a quoted post leaking into Threads text and X's new layout, both fixed test-first. LinkedIn was checked on fixtures only. Pint, Prettier, `vue-tsc` and the build clean. The full suites were not rerun.

The guarded test command now also unsets `FILESYSTEM_DISK` and `R2_*`, since local `.env` uses Cloudflare R2 for media (public media for Meta publishing).

Founder actions: create an API key, load `extensions/chrome/dist` unpacked in Chrome, and connect it in the extension's settings.

Follow-up the same day: saving a post again changes it only when its text, author or images changed (image links compared without their signed query), and the API, popup and panel report new, updated and unchanged. For account safety, Save buttons and Import all are opt-in behind warnings, and the extension sends at most 100 posts per network a day (decision 027). Drafts of the extension's privacy policy and terms are on the docs site under Legal. Validation: Saved, API and MCP tests 36, docs 16, extension 17 (Playwright: opt-ins off by default and followed live, Import all refused when off, the limit holding posts back, refusing at 100, a new day resetting it, Import all stopping at the limit without scrolling, and the settings page). The full suites were not rerun.

Follow-up: **View original** on a saved post opens the network's official embed in a dialog (X, LinkedIn, Instagram, Threads, YouTube; `SavedEmbed`, hosts in `trypost.saved.embeds`), so reels play and images show as they are without being copied; the frame loads only when opened. TikTok's embed player stayed blank in testing and is left out. Each embed format was checked in Chrome against real posts. Validation: Saved unit and feature 56, Create Saved browser 4. The full suites were not rerun.

Follow-up: to keep storage small, a saved post now copies only its card's image (the first, when the post leads with one) as a JPEG at most 600 px wide, about 50 KB instead of up to four full images. Items saved before keep their copies. Validation: Saved, API, MCP and Remix tests 101. The full suites were not rerun.

Founder actions before releasing the extension: fill in the bracketed details of the two legal pages and have a lawyer review them, set the public app address (`SITE_URL`) in `extensions/chrome/src/links.ts`, and use the privacy policy URL in the Chrome Web Store listing.

## Create > Remix and content frameworks (December 2, 2026)

Founder-requested (decision 026). **Frameworks:** twelve content frameworks in the Intelligence contract and `App\Enums\Intelligence\Framework`, in Brand Brain Generate, Remix and Claude (`list-content-frameworks-tool`, `write-post`'s `framework`). **Remix:** paste a link (X, Bluesky, Mastodon, YouTube, TikTok, own Threads, public LinkedIn, Facebook, Instagram, Pinterest and web pages), paste text or add a screenshot; see the post with its media; draft it as the same idea in your voice, your own take, or an AI-suggested angle with why the source works; open the draft in the composer with the media you tick. Service: `draft.generate` 2.0.0 (source, mode, take, angle, framework, copy check) and `angles.suggest` 1.0.0, sharing a new `recordAndRun` ledger path; draft history lists drafts only. Claude gets `read-source-post-tool`.

Validation: service typecheck clean, 130 tests. Laravel: Remix 32 (readers per network with faked responses, media import incl. WebP→JPEG and non-image refusal, screenshot agent, angles and drafts, validation, permissions), MCP and authorization parity 1,116, MCP Remix 5, Intelligence client 18, docs 16, browser 9 (paste → angles → draft → composer, tab order, Brand Brain unchanged). Live on the demo brand, free model, $0.00: a real X post read; angles with frameworks; a PAS draft built on a take; a real Bluesky 2400 × 2400 WebP imported as JPEG and a Bluesky video's poster. Pint, Prettier, ESLint and `vue-tsc` clean. Full suites not rerun. TikTok's oEmbed did not answer from this machine, so only its faked path is verified.

## LinkedIn connect and channel avatars (December 2, 2026)

LinkedIn profile connection works: the connect asked for company-page scopes the founder's LinkedIn app does not have (Community Management API), so LinkedIn returned `unauthorized_scope_error`; `LINKEDIN_PAGE_ENABLED=false` in `.env` until that product is approved. Channel avatars were saved on the private local disk but linked with plain `/storage` URLs, which that disk refuses without a signature: a new `filesystems.avatars` disk (`AVATARS_DISK`, default the default disk, `public` locally) now holds them, used by `uploadFromUrl`, `SocialAccount::avatar_url`, `Post::display_avatar` and the carousel avatar copy. `AgentProviderResolutionTest` now asserts agents take providers only from the failover chain. The guarded test command unsets these local-only overrides. Social, Carousel, AI and the Unit suite passed (2,940), plus a new avatar disk test checked to fail without the change.

## Phase 1 complete

Herd PHP 8.4.25 with Imagick and HEIC is the accepted interim runtime. The actual checkout has isolated local and test databases, Redis namespaces, local keys, log mail, Horizon, the scheduler and Reverb. The local publishing fixture passed inherited approval and scheduling, survived a worker stop and restart, and showed Published in Herd with private media. The Phase 0 file set passed 419 tests with its new local signup guard, with additional worker, media and browser checks passing. See [Phase 1 validation](PHASE_1_VALIDATION.md) for the tests, browser evidence and receipt reconciliation.

Phase 1 was reviewed, checked for secrets, revalidated (433 focused feature tests and 5 composer approval browser tests passed) and committed locally.

## Phase 2 implemented and committed, awaiting review

| Milestone | Status |
| --- | --- |
| 2.1 Inspection and plan | Done. Existing `laravel/ai` (4 stateless features, no brand context, no metering) and MCP tools were reviewed. The composer's `openPostComposer({ draft })` is reused for the handoff. |
| 2.2 Database | Done. Backups first, then the role `postsensei_intel` and the schema `intelligence` in dev and test, with separation verified both ways. Three migrations. |
| 2.3 Service and contract | Done. Fastify service, strict TypeScript, contract v1 with exported JSON Schema and golden fixtures, single-use HS256 assertions with one ability each. |
| 2.4 Brand Brain | Done. Several brands per workspace, 16 entry kinds, append-only versions with provenance, corrections, archive and restore, enforced by a DB trigger. |
| 2.5 AI Gateway | Done (fixture provider only). Versioned prompts, schema and rule validation, retries, attempt ledger, estimated and actual cost kept apart, monthly and per-minute budgets under a lock, redaction, request IDs. |
| 2.6 Workflow and UI | Done. Create > Brand Brain (Brain, Generate, History, Usage), generation, review, then the existing composer. English only (decision 010). |
| 2.7 Validation | 101 Node tests and 58 Laravel Intelligence tests passed. Unit suite 2,207 passed. Feature suite 9,815 passed with 2 documented environment exclusions (`SyncOwnedMediaConcurrencyTest` needs `CREATEDB`); the Phase 1 regression in `XPublisherTest` was fixed in `15efde9b` (guard kept, test schedules its post). 46 affected browser tests passed. Live end-to-end run on Herd. |

Blockers and open items: choosing a real provider (data policy, budget), entering real Brand Brain content, and the limitations listed in [Phase 2 validation](PHASE_2_VALIDATION.md#limitations). [Implementation](PHASE_2_IMPLEMENTATION.md)

## Design pass (decision 015)

The app is branded PostSensei: cream, ink and lime tokens in `resources/css/app.css`, an original "P" logo and favicons, and a brand panel on the auth screens in place of TryPost's testimonials. Founder OS is a visual reference only; its name is not used. Remaining "TryPost" strings (emails, other in-app copy, docs links) are a later pass.

Validation (November 24, 2026, guarded test environment from [Local setup](LOCAL_SETUP.md)): 23 changed browser tests passed (AuthBrandPanel, AuthTitles, AuthLanguageSwitcher, SidebarMenu, ComposerPreview). 402 feature tests passed (LocalizationParity, SingleLineCopy, Auth, Mail, MastodonController, Intelligence, LocalPublishingFixture). Pint, Prettier, ESLint and `vue-tsc` are clean. The full suites were not rerun.

## Phases 3 and 6 implemented, awaiting review

The founder replaced the roadmap on November 24, 2026 ([plan](IMPLEMENTATION_PLAN.md)): AI runs in their own Claude subscription through MCP (decision 018), carousels render with headless Chrome (decision 016), and PostSensei features stay English only (decision 017). Uncommitted on `feat/postsensei-design`. [Write-up](PHASE_3_6_IMPLEMENTATION.md)

| Milestone | Status |
| --- | --- |
| 3 · Claude through MCP | Done. Brand context export (`context.export`), four Brand Brain tools, two prompts, LinkedIn, Threads and X playbooks. Fixed a leak of private "words to use" into generation. Context export checked live against the demo brand; the MCP endpoint answers 401 with OAuth metadata. Claude's browser sign-in is the founder's step. |
| 6 · Carousels | Done. Templates, three layouts, two sizes, text to slides, live preview, PDF and PNG output, composer handoff, `create-carousel-tool`. Rendered with the real Chrome locally (4 slides per layout, and 15 slides). |
| 7 · Video | Waiting on the founder's brief. |

Validation (November 24, 2026, guarded test environment): service 108 tests and typecheck passed; Unit suite 2,207 passed; MCP, Intelligence, Carousel, Parity, Auth, localization and single-line copy features 2,282 passed (1 todo) after adding the new tools to the MCP authorization parity dataset (465 cases passed); 36 affected browser tests passed (Create Carousels, Brand Brain draft, Create shell, Create templates, sidebar). Pint, Prettier, ESLint and `vue-tsc` are clean. Full Feature suite: 9,885 passed, 1 todo, 3 failed. Two are the documented `SyncOwnedMediaConcurrencyTest` environment exclusion (the test role cannot `CREATEDB`). The third, `DesignSystemTest`, pinned TryPost's violet tokens and had failed since the committed design pass (`0f8a5f1`, not caught then because only focused suites ran); it now asserts the decision 015 tokens and passes.

## Milestone 8 implemented, awaiting real-channel testing

Home, the Queue view, the media library, Insights > What works, the Inbox, and a product docs site on `docs.postsensei.test`. The G2 reviews panel and TryPost's help links are gone. Uncommitted on `feat/postsensei-design`. [Write-up](MILESTONE_8_IMPLEMENTATION.md)

Validation (November 24, 2026, guarded test environment): Unit suite 2,207 passed; Feature suite 9,954 passed, 1 todo, with the 2 documented `SyncOwnedMediaConcurrencyTest` exclusions (CREATEDB), after updating 6 tests that pinned the old connect scopes, the old Help menu and TryPost docs links. New tests: Home 6, Queue 3, media library 8, What works 10, Inbox 14, docs 16. Browser: 70 affected tests passed in the final run (sidebar, Welcome plan, publish views, Create, carousels, Brand Brain, auth, MCP settings, insights share, channel docs links), including 5 new ones for the milestone pages. Pint, Prettier, ESLint and `vue-tsc` are clean. Network reads and replies are tested against faked responses only.

## Thread to carousel implemented, awaiting review

Create > Carousels now opens with **Import a thread**: paste a link to any post of an X thread (or of a thread on your connected Threads channel) and each post becomes a slide, with a closing slide crediting the author. A "Name on the slides" choice signs them with the author (the default for someone else's thread) or your template, and the composer caption links the original. Claude gets the same through `import-thread-tool`, and `create-carousel-tool` takes `author_name` / `author_handle`. X is read through FxEmbed for free (decision 023, proposed). Uncommitted on `feat/postsensei-design`.

Files: `ThreadUrl`, `ImportedThread`, `ThreadSlides` (`app/Support/Carousel`), `ThreadSource`, `XThreadReader` and `ThreadsThreadReader` (`app/Services/Carousel`), `ImportThread`, `ThreadImportException`, `CarouselImportController` with `ImportCarouselThreadRequest` (`app.create.carousels.import`), `ImportThreadTool`, `CarouselThreadImport.vue`, an author override on render (`CarouselDesign::withAuthor()`), `X_THREAD_READER_API`.

Validation (November 25, 2026, guarded test environment): `CarouselImportTest` 33, Carousel and MCP carousel tools 55 with docs 62, MCP authorization parity, tool annotations and pagination 494, Create Carousels browser 5 (2 new). Pint, Prettier, ESLint and `vue-tsc` clean. A live read of a real 33-post X thread through FxEmbed worked; Threads was tested against faked Graph responses only. The full suites were not rerun.

Limitations: a Threads link must belong to a connected Threads channel and be among its 500 most recent posts (other people's Threads posts cannot be read); threads longer than 14 posts keep the first 14 and say so; videos are left out.

### Follow-up (November 25, 2026): story size, photos, downloads, black and white presets

- **Story 9:16** (`Size::Story`, 1080 × 1920) for templates, plus a page-level **Size** picker (`size` on render and on `create-carousel-tool`) that overrides any design. A real 15-slide story rendered with Chrome in 10.5 s.
- **Photos on slides:** `slides.*.image_id` names a workspace upload or library image; `CarouselPhotos` scales it to 1400 px, strips metadata and embeds it as a data URI (cached 30 minutes). **Add photo** uploads through `app.create.carousels.photos.store`. Imported X and Threads posts bring their first photo (Threads carousel posts: their first image).
- **Downloads:** **Download PDF** and **Download images (ZIP)** render and download without the composer (`app.create.carousels.download`, only the workspace's own carousel files).
- **Built-in presets:** "Black, white text" and "White, black text" (`App\Enums\Carousel\Preset`, Minimal layout) next to the templates; `preset` on render and on `create-carousel-tool`.
- `import-thread-tool` is now marked not read-only (it stores photo uploads).
- Validation: Carousel and MCP carousel features 75, browser 7, MCP and parity suites 595, and after the preset change parity, annotations, docs and morph map passed again. Pint, Prettier, ESLint and `vue-tsc` clean.

### Follow-up (November 26, 2026): tweet-style slides with the author's profile photo

- **Tweet layout** (`Layout::Tweet`, `carousels/layouts/tweet*.blade.php`): each slide drawn as a post on X (profile photo, name, verified badge, @handle, then the text as one post). Offered as two presets, "Tweet, black" and "Tweet, white" (`tweet_dark`, `tweet_light`), and in the template dialog's layouts.
- **Profile photo:** importing an X thread copies the author's FxEmbed `avatar_url` at 400 × 400 (pbs.twimg.com only) into an upload, and reads `verification.verified`; a Threads import copies the connected channel's stored avatar. The theme carries `author_avatar_id` and `author_verified`; `CarouselPhotos::withAvatar()` embeds the photo as a data URI (never from a request), so every layout's author line shows it instead of initials. Render, preview and `create-carousel-tool` take `author_avatar_id` (workspace images only) and `author_verified`; `import-thread-tool` returns them.
- Validation: Carousel features, MCP carousel tools and tool annotations 184 (9 new), Create Carousels browser, MCP authorization parity and docs 508. Pint, Prettier, ESLint and `vue-tsc` clean. Rendered both presets with the real Chrome from a live import of the founder's X thread.
- Limitation: without an import, presets sign with the user's name and initials; the X channel's avatar is not used as a fallback.

## Renamed to PostSensei (November 28, 2026)

Everything the user sees is named PostSensei: the logo wordmark, all 16 locales, emails (Maizzle rebuilt, new header logo), the product docs, MCP descriptions, user agents and download filenames (decision 024). The local host, databases, roles, Redis and cache prefixes, docs folder and branch were renamed on November 30, with backups in `~/Backups/postsensei`. Verified with 1,397 feature and unit tests (1 todo), 50 browser tests and 108 Intelligence tests; the full suite was not run. `./dev status` can report the Intelligence service as not reachable while `/ready` answers 200. A trademark check on "Sensei" is pending before launch.

## Next

Phase 4 (past posts into the Brand Brain) awaits approval. Milestone 8 needs the founder's channels reconnected and the Meta comment permissions added before real testing. Phase 7 (video) waits on the founder's brief. A real API provider (decision 006) is only needed for unattended background work.
