# PostSensei Chrome extension

Saves posts you like on LinkedIn, X, Instagram and Threads to **Create > Saved** in PostSensei, where you can remix them in your voice or keep them as ideas (DECISIONS.md 027).

## Install (unpacked)

1. Build it: `npm run extension:build` (writes `extensions/chrome/dist`).
2. In Chrome, open `chrome://extensions`, turn on **Developer mode**, click **Load unpacked** and pick `extensions/chrome/dist`.
3. In PostSensei, create a key under **Settings > API keys**.
4. The extension's settings open on first use (or right-click the toolbar icon > **Options**). Enter your PostSensei URL (for example `https://postsensei.test`) and the key, then **Save and test**. Chrome asks once to let the extension reach that address.

After changing the code, run the build again and click the reload icon on the extension's card in `chrome://extensions`.

## Use

- **One post:** turn on **Save buttons on posts** in the settings (read its warning first), then hover a post and click **Save** in its corner.
- **A whole page:** open your Saved posts (LinkedIn), Bookmarks (`x.com/i/history` or `x.com/i/bookmarks`), Saved (Instagram, Threads) or any feed, click the toolbar icon and pick **Import saved posts on this page** (what is loaded now) or **Import all** (turned on in the settings behind its warning; scrolls the page at a person's pace, with random 1.5 to 3 second pauses, until nothing new loads; Stop on the on-page panel). A post saved again is updated only when it changed, never duplicated.
- **Daily limit:** at most 100 posts per network a day leave the extension (`DAILY_LIMIT` in `src/dailyLimit.ts`, counted per browser day in the service worker). Past it, posts are held until tomorrow and Import all stops.

## How it behaves

- It acts only when you click. It never reads pages in the background or calls the networks' own data feeds. Import all scrolls only the page you started it on, only while its panel shows, and stops when you click Stop.
- Posts are found by their permalinks (`/feed/update/urn:li:…`, `/status/…`, `/post/…`, `/p/…`), which outlive redesigns; class names only refine the text.
- Everything it reads is sent to `POST /api/saved-items` on your PostSensei with your API key, and nowhere else. The key stays in this browser's extension storage.
- Images are copied to PostSensei's storage when saved, because network image links expire.

## Before publishing

- Point `DOCS_URL` in `src/links.ts` at the public docs, and use `/legal/extension-privacy` there as the store listing's privacy policy URL.
- Fill in the bracketed details of `resources/docs/legal/extension-privacy.md` and `extension-terms.md`, and have them reviewed.

## Develop

- TypeScript in `src/`, one reader per network in `src/readers/`. The project has its own `tsconfig.json` and is outside the app's ESLint.
- `npm run extension:test` type-checks it and runs the readers against saved pages in `tests/fixtures` and the built extension in Chromium (Playwright). When a network changes its markup, save a page of the new markup as a fixture, see the test fail, then fix the reader.
