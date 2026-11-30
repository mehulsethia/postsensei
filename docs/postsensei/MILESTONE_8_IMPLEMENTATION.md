# Milestone 8: workspace experience and product docs

Built November 24, 2026 on `feat/postsensei-design`, after the founder approved Home, Queue, Media, Insights and Inbox (UX inspired by Mixpost; all code is our own, since Mixpost's Pro edition is proprietary). Thorough testing waits for the founder's real channels. Nothing is pushed. [Plan](IMPLEMENTATION_PLAN.md)

## Sidebar

```
Home        Create (Ideas · Templates · Feeds · Carousels · Media · Brand Brain)
Publish     (List · Calendar · Board · Queue)
Inbox       Insights (→ What works)        Repurpose
```

The user menu's Help submenu is gone (every link went to TryPost); a single **Help center** item opens our docs. **What's New** is its own item below it, shown while the changelog is enabled.

## Home (`app.dashboard`, `/home`)

The app now opens here (`/` redirects to it). `BuildHomePageProps` builds:

- **Attention:** pending approvals (all for an approver, the member's own otherwise), failed posts, channels to reconnect, Inbox messages awaiting a reply.
- **Runway:** posts scheduled or pending per day for the next 14 days, in the user's time zone.
- **Today and tomorrow.**
- **This week, Reuse a winner, Best time** as deferred props: the first two reuse `BuildWorkspaceAnalyticsReport` (7 and 90 days), and `FindBestPostingTimes` ranks the user's own posts by weekday and hour once 8 or more have numbers, else the main network's recommended windows.

## Queue (`app.posts.queue`, `/schedule/queue`)

A fourth Publish view (`PUBLISH_VIEWS`, the view switch and the remembered view know it). `BuildSharedQueue` merges every channel's upcoming posts and free posting times into one timeline: posts of one post group at the same instant share a row, free times of several channels at one instant are one slot, and a free slot opens the composer at that time with those channels. 14 days, extendable by 14 to 60; channel filter.

## Media library (`app.create.media.*`, Create > Media)

- Files are `medias` rows in the new `library` collection (`Media::COLLECTION_LIBRARY`), owned by the workspace. Neither the temporary-upload pruning nor `AdoptWorkspaceLibrary` (which only touches the legacy `assets` collection) can reach them.
- New `media_folders` table and `medias.media_folder_id` / `favorited_at`. Deleting a folder keeps its files.
- **Use in a post** copies the file into a temporary upload (`CopyLibraryMediaToUpload`): posts keep owning their own copies (spec 7.2). The item carries `source: library` and `source_meta.library_asset_id` (new `Source::Library`), which survive the post's copy, so `LibraryUsage` can show Scheduled, Published or In a draft per file.

## Insights → What works (`app.insights.what-works`)

`BuildWhatWorks` reads the workspace's published posts with numbers (30, 90 or 365 days) and groups them by opening (`HookStyle`: question, how/why/what, number, contrarian, story, statement), format, label (the pillars), length, hashtag (`Hashtags::extract()`) and weekday, each with its lift over the overall average; groups of one post are never winners. Findings come as sentences. Claude reads the same report through `get-what-works-tool`. LinkedIn personal profiles have no numbers, so they never appear.

## Inbox (`app.inbox.*`)

- `inbox_messages`: one row per comment, reply or mention, unique per channel and network id, with the post it answers, the author, a local `Triage` guess (intent: question, complaint, praise, comment; sentiment), status (open, resolved), read and reply state. `reply_context` keeps what the network needs to answer (Bluesky refs, Mastodon handle).
- `inbox:sync` runs every 15 minutes and queues `SyncInboxForAccount` per channel the Inbox can read; **Check now** queues them at once. Each sync reads only messages after the newest one stored (one minute of overlap) on posts of the last 14 days (`config/inbox.php`).
- Networks (`App\Services\Inbox\Networks`): Threads (`/{media}/replies`, reply by container and publish), Instagram both ways and Facebook Pages (`/{post}/comments`, reply on the comment), Mastodon (mention notifications, reply status mentioning the author), Bluesky (reply, mention and quote notifications, reply record with root and parent), X (conversation search, off unless `INBOX_X_ENABLED`: X bills every read). LinkedIn, TikTok, YouTube, Pinterest, Discord, Telegram and Google Business offer no usable comment access.
- **Permissions:** a new `GatedFeature::Inbox` in each network's permission map, marked as an optional read, so a channel connected before it is left out of the Inbox (listed under "Not in the Inbox") without app-wide reconnect warnings. New default scopes: `threads_read_replies`, `instagram_business_manage_comments`, `instagram_manage_comments`, `pages_read_user_content`, `pages_manage_engagement`, `read:notifications`.
- **Replying publishes in public at once,** so it requires `publishDirectly`: members who need approval read but never reply. Reply errors from the network are shown to the user, never retried silently.
- MCP: `list-inbox-messages-tool` and `reply-to-inbox-message-tool` (destructive, open world). The Home attention bar and the sidebar badge (`inboxAwaiting` shared prop) count messages awaiting a reply.

## Docs site (`docs.postsensei.test`)

Herd routes every subdomain of the site to the app, so `routes/docs.php` (registered before every other web route) serves the docs on `config('docs.url')` with its own Blade layout. Pages are Markdown in `resources/docs`, ordered by `config/docs.navigation`. The media rules page is generated from `ContentType` (`App\Support\Docs\MediaLimits`), so it cannot drift from what the app enforces. Every "learn more" link of the app points here (`VITE_DOCS_URL`). The docs describe PostSensei only.

## Other changes in this round

- The Welcome plan step's G2 reviews panel, its components, data, photos and `auth.reviews` translations are removed; two browser tests that only covered it were deleted and two others lost their review assertions (founder approval November 24, 2026).
- The sign-in and sign-up legal links show only when the install sets `LEGAL_TERMS_URL` and `LEGAL_PRIVACY_URL`; the defaults no longer point at TryPost's pages.

## Founder actions before real testing

- **Reconnect** Threads, Instagram, Facebook and Mastodon channels so they grant the comment scopes.
- **Meta app:** the comment scopes (`threads_read_replies`, `instagram_business_manage_comments`, `instagram_manage_comments`, `pages_read_user_content`, `pages_manage_engagement`) must be added to the Meta app, and for anyone other than the app's own testers they need Meta's app review.
- Decide whether to turn on X in the Inbox (`INBOX_X_ENABLED`), given X's per-request pricing.

## Limitations

- Network replies and comments are tested against faked API responses only; the exact fields each network returns are from their documentation, to be confirmed on real accounts.
- Triage is a keyword guess, English-centric.
- What works needs numbers from the networks; until channels are connected and analytics has run, it shows its empty state.
- Library uploads go through a single form post (20 files); very large videos are better added in the composer, which uploads in chunks.
