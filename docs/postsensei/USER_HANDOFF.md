# Founder handoff

## Local app

Your personal local account was created directly (November 24, 2026) because the password you chose is shorter than the app's 12-character rule. Change it to a 12+ character password in Settings > Profile.


The project is linked to Herd as `postsensei.test`, with PHP 8.4.25 selected for the site. Start Horizon, scheduling and Reverb with `./dev start` from the project directory. Press Ctrl-C in that terminal to stop those processes. Use the sign-up page to choose your own local account credentials and use the same credentials on the login page. Use the logged verification message if the app prompts you to verify your email. [Local setup](LOCAL_SETUP.md)

The fixture command takes a workspace ID instead of asking for a social account. Add one from your own terminal using the local setup guide. Existing native connectors remain available for a separately authorized integration milestone.

| When | Founder action |
| --- | --- |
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

