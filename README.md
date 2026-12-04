<p align="center">
  <img src="public/images/postsensei/icon.png" alt="PostSensei" width="72">
</p>

<h1 align="center">PostSensei</h1>

<p align="center">Post like yourself, everywhere.</p>

<p align="center">
  <a href="LICENSE.md"><img src="https://img.shields.io/badge/license-AGPL--3.0-d4f53c?style=flat-square&labelColor=161616" alt="License: AGPL-3.0"></a>
</p>

PostSensei learns your voice, your stories and your facts, then writes, schedules and publishes with you, or with the AI you already use, across LinkedIn, X, Threads, Instagram and nine more networks.

## What it does

- **Brand Brain.** Your identity, voice, stories, facts, rules and best posts in one place. Every draft starts there. Facts your AI picks up stay unverified until you confirm them, and private entries are never sent to an AI.
- **Create.**
    - **Remix:** paste a post you liked and get your own take on it.
    - **Saved:** keep posts from other networks, with the Chrome extension or a link.
    - **Carousels:** a PDF for LinkedIn, images for Instagram, Threads and X.
    - **Ideas:** a board for what to post next.
    - **Twelve content frameworks:** AIDA, PAS, Before-After-Bridge and more.
- **Publish.**
    - Calendar and queue.
    - Threads, polls and a first comment on LinkedIn.
    - Approvals for teams.
    - Repurpose: new reels, videos and stories go out to your other channels on their own.
    - Inbox, to answer comments and replies.
    - What works: insights per network.
- **Your AI.** Connect Claude, ChatGPT or any app that speaks MCP. It reads your Brand Brain and each network's playbook, then writes and schedules for you.

**Networks:** LinkedIn, X, Threads, Instagram, Facebook, TikTok, YouTube, Bluesky, Mastodon, Pinterest, Telegram, Discord and Google Business Profile.

## Run it

PostSensei is a Laravel and Inertia (Vue) app with PostgreSQL, Redis, Horizon, Reverb and a small Node service (`services/intelligence`).

- **Local development:** [docs/postsensei/LOCAL_SETUP.md](docs/postsensei/LOCAL_SETUP.md)
- **Architecture, decisions and progress:** [docs/postsensei](docs/postsensei/README.md)
- **Chrome extension:** [extensions/chrome](extensions/chrome/README.md)

## License

PostSensei is open source under the [GNU Affero General Public License v3.0](LICENSE.md) (AGPL-3.0-only). See [NOTICE](NOTICE) for where the code comes from and what changed.

You can use, modify, self-host and redistribute it, including commercially. If you run a modified version as a network service, you must offer its source code to its users (AGPL section 13). The app's landing page links to the source through `SOURCE_CODE_URL`.
