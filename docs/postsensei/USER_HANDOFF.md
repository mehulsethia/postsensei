# Founder handoff

## Local app

Your personal local account was created directly (November 24, 2026) because the password you chose is shorter than the app's 12-character rule. Change it to a 12+ character password in Settings > Profile.


The project is linked to Herd as `postsensei.test`, with PHP 8.4.25 selected for the site. Start Horizon, scheduling and Reverb with `./dev start` from the project directory. Press Ctrl-C in that terminal to stop those processes. Use the sign-up page to choose your own local account credentials and use the same credentials on the login page. Use the logged verification message if the app prompts you to verify your email. [Local setup](LOCAL_SETUP.md)

The fixture command takes a workspace ID instead of asking for a social account. Add one from your own terminal using the local setup guide. Existing native connectors remain available for a separately authorized integration milestone.

| When | Founder action |
| --- | --- |
| Going public | Make `mehulsethia/postsensei` public on GitHub (Settings > General > Danger Zone > Change visibility) after reviewing the landing page. The history is scanned and clean (decision 028). Set `SOURCE_CODE_URL` if the repository moves. |
| TryPost content cleanup | Once the replacements are checked, approve deleting `public/images/trypost`, `public/images/github`, the unused images (`icon.png`, `logo-*.png`, `emails/`, `branding/image-styles`, `integrations`, `competitors`, `browsers`, `os`), `resources/changelog`, `releases/` and `.claude/release-assets/changelog-covers`. |
| Phase 1 review | Review the verification report, including real worker results and any remaining limitations. Approve the next scope explicitly. |
| PHP upgrade | If desired, approve installing a Herd PHP 8.5 build. Confirm Imagick/HEIC under CLI and FPM and repeat the focused checks before switching the reference runtime. |
| Phase 2 review | Review [Phase 2 validation](PHASE_2_VALIDATION.md) and try the workflow (below). Enter your real brand facts, stories, samples, pillars and exclusions in Create > Brand Brain; mark anything you never want sent to an AI model as Private. |
| Connect Claude | Follow [Connecting Claude](PHASE_3_6_IMPLEMENTATION.md#connecting-claude-local), then try the `write-post` prompt. Writing runs in your Claude subscription; the app makes no paid model call. |
| Phases 3 and 6 review | Try Claude with your Brand Brain and Create > Carousels. Approve Phase 4 (past posts) and send the video brief for Phase 7. |
| Finish the rename | Reopen the editor from the new checkout folder, then remove the temporary link left at the old path. Update the GitHub repository description. |
| Platform pilot | Authorize reads and connections for specific test identities. Threads requires a Meta app. LinkedIn scopes and personal analytics depend on the account. Authorize external publishing separately. |
| Before customer use | Approve branding and asset rights, source delivery, deployment region, data retention, backup/restore ownership, support and spending. Keep the development repository private until explicitly approved. |

## Try the Brand Brain (Phase 2)

1. Run `./dev start`. It now also starts the Intelligence service; `./dev status` shows `Intelligence service: ready`.
2. Open **Create > Brand Brain**, create a brand, and add entries in each section. Entries you mark *Private* never reach a model; unconfirmed facts and stories stay out of drafts until you confirm them.
3. Open **Generate**, pick a goal, a pillar and a topic, and generate. The draft shows the exact entry versions it used, its prompt version and its (synthetic) cost.
4. Edit the text, press **Open in composer**, pick a channel and **Save draft**. Approvals and scheduling work as before.
5. **History** shows every change and recent drafts; **Usage** shows this month's usage and, for admins, the budget.

A synthetic demo account exists for comparison: `phase2-demo@example.test` with the brand "Mehul Sethia (demo)" and the simulated LinkedIn channel. Its password is not recorded in the repository; set a new one with `herd php artisan tinker --execute 'App\Models\User::where("email", "phase2-demo@example.test")->first()->update(["password" => "NEW-PASSWORD-HERE"]);'` if you want to sign in as it.

## Try Claude and carousels (Phases 3 and 6)

1. Run `./dev start` (the Intelligence service must be up for the Brand Brain tools).
2. Connect Claude Code or Claude Desktop as described in [Connecting Claude](PHASE_3_6_IMPLEMENTATION.md#connecting-claude-local) and approve the sign-in in your browser.
3. In Claude, use the `write-post` prompt (or ask "write a LinkedIn post about … in my voice"). Claude reads your Brand Brain, drafts, revises with you and saves a draft. Anything new you tell it about yourself can be saved with your OK; stories and facts wait for your confirmation in Create > Brand Brain.
4. Ask Claude to repurpose a post for Threads and X, or to "turn this into a carousel for LinkedIn".
5. In the app, open **Create > Carousels**: make a template with your colors and name, paste a post, split it into slides, edit, and press **Create & open in composer**.

## Try Home, Queue, Media, What works and the Inbox (milestone 8)

1. The app now opens on **Home**. Connect your channels first: the runway, winners and best times fill in from your posts and their numbers.
2. **Publish > Queue** shows every channel's next posts and free times on one timeline; click a free time to write for it.
3. **Create > Media** keeps your files; click one to start a post with it.
4. **Insights > What works** shows which openings, formats, labels, hashtags and days do best, once your networks share numbers.
5. **Inbox:** reconnect Threads, Instagram, Facebook and Mastodon so they grant access to comments, and add the comment permissions to your Meta app (see [Milestone 8](MILESTONE_8_IMPLEMENTATION.md#founder-actions-before-real-testing)). Decide whether to turn on X (`INBOX_X_ENABLED`), which X bills per read.
6. **Docs:** [docs.postsensei.test](http://docs.postsensei.test), also under **Help center** in your user menu.


## Turn on Google sign-in

1. In Google Cloud Console, open APIs & Services > OAuth consent screen: user type External, app name PostSensei, your support email, scopes `openid`, `email`, `profile` only (no verification needed for these).
2. Credentials > Create credentials > OAuth client ID > Web application. Authorized JavaScript origins: `https://postsensei.app`. Authorized redirect URIs: `https://postsensei.app/auth/google/callback`. Google refuses `.test` addresses, so try Google sign-in locally only through a public tunnel (`herd share`) added as an extra redirect URI. Leave "Use this client for an AI-powered agent" unchecked.
3. In `.env`: `GOOGLE_AUTH_ENABLED=true`, `GOOGLE_CLIENT_ID=…`, `GOOGLE_CLIENT_SECRET=…`, `GOOGLE_AUTH_CALLBACK="${APP_URL}/auth/google/callback"`. The same client also serves YouTube connect; add `https://postsensei.app/accounts/youtube/callback` to its redirect URIs if you use that.
4. Run `herd php artisan config:clear`. While in Testing mode, add your Google accounts as test users or publish the consent screen.

## Finish the legal pages

The drafts are at `https://postsensei.app/legal` (terms, privacy, cookies, dpa, subprocessors and the two Chrome extension pages; files in `resources/legal`). Fill in every [bracketed] detail (company, address, contact emails, hosting region, email and payment providers, retention periods, refund policy, governing law), delete the rows for analytics or support chat you do not turn on, and have a lawyer review them. Then use the privacy URL on the Google consent screen and in every network's developer app.

## Put postsensei.app online (Oracle server is running)

1. Cloudflare: add `postsensei.app` (free plan) and change the nameservers at Namecheap to Cloudflare's two.
2. Zero Trust > Networks > Tunnels > Create a tunnel (Cloudflared) named `postsensei`; add public hostnames `postsensei.app` and `docs.postsensei.app`, both to service `HTTP` `app:80`. Copy the token.
3. Put the token on the server: `ssh -i ~/.ssh/postsensei_deploy ubuntu@130.210.69.99`, add `CLOUDFLARE_TUNNEL_TOKEN="…"` to `/opt/postsensei/.env`, then `cd /opt/postsensei && docker compose --profile tunnel up -d cloudflared`.
4. Sign in with the password in `~/postsensei-first-login.txt`, change it, delete the file.
5. Copy `/opt/postsensei/.env` into your password manager: losing `APP_KEY` or the Passport keys disconnects every channel and AI app.
6. Rotate the OpenAI and Anthropic keys and update them in both `.env` files on the server.
7. Later: a private R2 bucket for off-site backups and one for media, an email provider, and the new redirect URLs in every developer portal.

## Turn on billing (Dodo Payments, test mode first)

1. Dodo dashboard (test mode) > Products: create four subscription products, tax category SaaS, USD: Socials monthly $19, Socials yearly $190, Workspaces monthly $99, Workspaces yearly $990. Copy their ids (pdt_…).
2. Developer > API Keys: create a key (dodo_test_…).
3. Developer > Webhooks: add `https://postsensei.app/dodo/webhook` with the subscription and payment events, and copy its secret (whsec_…).
4. Discounts (optional): codes `FM1` ($18 off one cycle) and `BF26` (50% for 3 cycles), no dates or limits; the app's offers decide who gets them.
5. Enable the customer portal in the dashboard.
6. Send me the go-ahead once the key, secret and product ids are on the server (`/opt/postsensei/.env`: `DODO_PAYMENTS_API_KEY`, `DODO_PAYMENTS_WEBHOOK_KEY`, `DODO_PAYMENTS_API_URL=https://test.dodopayments.com`, and `DODO_SOCIALS_MONTHLY_PRODUCT` and the other three); I seed the plans, set `SELF_HOSTED=false` to open sign-up behind the plan step, and run a test checkout end to end.

## Turn on workspace AI keys and Crisp on the server

1. In `/opt/postsensei/.env` add `AI_WORKSPACE_KEYS_REQUIRED=true` (the server runs with `SELF_HOSTED=false`, so it is already the default; setting it makes it explicit) and `CRISP_WEBSITE_ID=ee380dd6-c1d7-4988-9d1c-16f265e2f574`.
2. Deploy this version (migration `create_workspace_ai_keys_table`), restart the app and the Intelligence service.
3. Add your own key in Settings > AI for your workspace; your server keys stop serving customers.
4. In Crisp, add `postsensei.app` as the website domain and set your availability; replies come to the Crisp inbox and app.

## Publish the Chrome extension (Chrome Web Store)

The extension works only for accounts with an active subscription or trial: the API refuses any other key (`402`), and the extension then says the subscription isn't active and links to billing. Brave, Edge, Opera, Vivaldi and Arc install it from the Chrome Web Store too.

1. Register at the Chrome Web Store developer dashboard (one-time $5 fee) with the account you want as publisher.
2. Build it: `npm run extension:build`, then zip the contents of `extensions/chrome/dist` (the files, not the folder).
3. New item > upload the zip. Listing: category Productivity; short description from `manifest.json`; at least one 1280x800 screenshot (a Save button on LinkedIn, the popup's import); a 128x128 icon.
4. **Say it needs a paid account**, first line of the description: "Requires a PostSensei subscription (postsensei.app). Save posts from LinkedIn, X, Instagram and Threads to your PostSensei workspace."
5. Privacy tab:
   - Single purpose: "Save posts the user chooses from LinkedIn, X, Instagram and Threads to their PostSensei workspace."
   - Permission justifications: `storage` keeps the PostSensei URL, API key and daily count; the network host permissions let the Save button and Import read the posts on the page the user is viewing; the optional host permission is asked only to reach a self-hosted PostSensei address.
   - Remote code: none. Data use: the posts the user saves (website content) and the API key (authentication), sent only to the user's PostSensei; not sold, not used for ads or credit.
   - Privacy policy URL: `https://postsensei.app/legal/extension-privacy`.
6. **Reviewer instructions** (Test instructions field): give a test login with an active subscription (create one for the reviewer, never your own), and the steps: sign in at postsensei.app, Settings > Workspace > API keys > create a key, open the extension's settings, paste `https://postsensei.app` and the key, Save; open linkedin.com or x.com, click Save on a post; see it in Create > Saved. Keep that account's subscription active while the review runs, or the extension will show the "subscription isn't active" message to the reviewer.
7. Submit. Reviews usually take a few days; every update needs a new version number in `manifest.json`.

## Turn on PostHog, Nightwatch and Google Tag Manager

The cookie consent banner is built: once `GTM_ID` or the PostHog keys are set, visitors are asked first, and neither loads until they allow it. Expect fewer PostHog visitors and ad conversions than before, since only people who accept are counted. Inside Tag Manager, the `cookie_consent` dataLayer event carries `analytics_consent` and `marketing_consent` if a tag needs them.

1. **PostHog**: create a project at posthog.com (choose the EU or US cloud; EU suits European users). Copy the project API key. In `/opt/postsensei/.env`: `POSTHOG_ENABLED=true`, `POSTHOG_API_KEY=phc_…`, `POSTHOG_HOST=https://eu.i.posthog.com` (or the US host). Redeploy, since the browser key is built into the app.
2. **Nightwatch**: done (December 7, 2026). The server's `.env` has `NIGHTWATCH_ENABLED=true`, the token, `LOG_CHANNEL=stack` and `LOG_STACK=single,nightwatch`, and the agent runs in the app container. Left for you in the Nightwatch dashboard: pick sampling (requests 100% while traffic is small), turn on exception alerts to your email, and regenerate the token once, since it was pasted in a chat (put the new one in `.env` and recreate `app`).
3. **Google Tag Manager**: create a container for postsensei.app at tagmanager.google.com and copy its id (`GTM-XXXXXXX`). In `.env`: `GTM_ID=GTM-XXXXXXX`. Restart `app`. Add your Google Ads or GA4 tags inside Tag Manager, not in the code.
4. Update the subprocessor regions on the legal page if you pick the EU PostHog cloud (it now says United States).

## Apply for ChatGPT plan usage ("Sign in with ChatGPT")

OpenAI lets Plus and Pro users spend their plan in approved partner apps (announced at DevDay 2026). To apply:
1. Sign in to platform.openai.com with the account that owns your API organization, and complete the organization verification if it is not done.
2. Fill in OpenAI's "Sign in with ChatGPT" interest form for developers (linked from OpenAI's Sign in with ChatGPT announcement and developer docs). Describe PostSensei as a hosted social media app whose users want to write posts on their own ChatGPT plan, and link postsensei.app, the privacy policy and the terms.
3. Once approved, OpenAI shares the integration docs and client credentials; send them over and the sign-in can be added next to the workspace AI keys.

