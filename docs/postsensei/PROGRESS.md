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

## AI through the Experiential Labs gateway, with paid fallback (December 2, 2026)

Free tokens first, paid APIs after (decision 025). App AI features try the Experiential Labs gateway (`gpt-6-luna`), then OpenAI, then Claude, moving on at a 429, 402 or 503; the agents' `#[Temperature]` was removed because OpenAI and Claude refuse it. Brand Brain Generate now calls real models through a new OpenAI-compatible adapter in the Intelligence service, gateway first and OpenAI after, with per-attempt provider records. `./dev status` no longer reports a running service as unreachable.

Validation: a live Generate on the demo brand ran on `explabs / gpt-6-luna` with an actual cost of $0.00; live agent calls succeeded on the gateway, OpenAI and Claude, and a simulated `free_limit_reached` moved the shortener to OpenAI. Laravel: `tests/Feature/Ai`, `Repurpose`, the idea tests and `Intelligence` passed (307 and 106), including a new failover test that fails without the change. Service: typecheck clean, 119 tests passed (11 new: adapter and failover, the failover ones checked to fail without the change). Pint clean. Full suites not rerun.

## Create > Saved and the Chrome extension (December 3, 2026)

Posts liked on LinkedIn, X, Instagram and Threads can be saved to **Create > Saved** with a Chrome extension (a Save button on each post, or import a Saved or Bookmarks page) or by pasting a link, then remixed or kept as ideas (decision 027). Claude reads them with `list-saved-items-tool`. Reddit was dropped by the founder.

Validation (guarded test environment): Saved, Remix, API and MCP tests 120 + 54, MCP authorization parity, annotations and pagination 606, docs 16, Create Saved browser 3 (the text-as-text test fails when the card renders HTML). Extension: 9 Playwright tests (readers on fixtures of each network, and the built extension saving and importing against a faked app). The readers were also run on live logged-out pages of Threads, X and Instagram, which caught a date and a quoted post leaking into Threads text and X's new layout, both fixed test-first. LinkedIn was checked on fixtures only. Pint, Prettier, `vue-tsc` and the build clean. The full suites were not rerun.

The guarded test command now also unsets `FILESYSTEM_DISK` and `R2_*`, since local `.env` uses Cloudflare R2 for media (public media for Meta publishing).

Founder actions: create an API key, load `extensions/chrome/dist` unpacked in Chrome, and connect it in the extension's settings.

Follow-up the same day: saving a post again changes it only when its text, author or images changed (image links compared without their signed query), and the API, popup and panel report new, updated and unchanged. For account safety, Save buttons and Import all are opt-in behind warnings, and the extension sends at most 100 posts per network a day (decision 027). Drafts of the extension's privacy policy and terms are on the docs site under Legal. Validation: Saved, API and MCP tests 36, docs 16, extension 17 (Playwright: opt-ins off by default and followed live, Import all refused when off, the limit holding posts back, refusing at 100, a new day resetting it, Import all stopping at the limit without scrolling, and the settings page). The full suites were not rerun.

Follow-up: **View original** on a saved post opens the network's official embed in a dialog (X, LinkedIn, Instagram, Threads, YouTube; `SavedEmbed`, hosts in `trypost.saved.embeds`), so reels play and images show as they are without being copied; the frame loads only when opened. TikTok's embed player stayed blank in testing and is left out. Each embed format was checked in Chrome against real posts. Validation: Saved unit and feature 56, Create Saved browser 4. The full suites were not rerun.

Follow-up: to keep storage small, a saved post now copies only its card's image (the first, when the post leads with one) as a JPEG at most 600 px wide, about 50 KB instead of up to four full images. Items saved before keep their copies. Validation: Saved, API, MCP and Remix tests 101. The full suites were not rerun.

Founder actions before releasing the extension: fill in the bracketed details of the two legal pages and have a lawyer review them, set the public docs address in `extensions/chrome/src/links.ts`, and use the privacy policy URL in the Chrome Web Store listing.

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
