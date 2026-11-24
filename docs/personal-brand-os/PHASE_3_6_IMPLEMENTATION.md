# Phases 3 and 6: Claude through MCP, and carousels

Built November 24, 2026 on `feat/personal-brand-os-design`, after the founder approved the [revised plan](IMPLEMENTATION_PLAN.md). Nothing is pushed. Video (Phase 7) waits on the founder's brief.

## Phase 3: Claude writes with your Brand Brain

The founder's Claude subscription does the writing; the app is Claude's memory and hands (decision 018). The app makes no model call of its own in these flows, so nothing is billed beyond the subscription.

### What Claude can do

| MCP tool or prompt | What it does | Who may use it |
| --- | --- | --- |
| `list-brands-tool` | Lists the workspace's Brand Brains. | Every member |
| `get-brand-context-tool` | Returns the Brand Brain for a topic: identity, voice, words to use and avoid, exclusions and corrections, the chosen pillar, matching stories, facts and opinions, and writing samples. With a platform, adds that network's playbook and limit. | Every member (`generateBrandDrafts`) |
| `add-brand-entry-tool` | Saves something the user said into the Brand Brain. Biography, stories, facts and achievements are always saved **unverified**, so drafts only use them after the user confirms them in Create > Brand Brain. Marked "Added from an AI conversation (MCP)". | Workspace admins (`manageBrandBrain`) |
| `get-platform-playbook-tool` | How a native post is shaped on LinkedIn, Threads or X, with the character limit. | Every member |
| Prompt `write-post` | Walks Claude through context → draft → revisions → `create-post-tool` as a draft. | Every member |
| Prompt `repurpose-post` | Rewrites one post natively for other networks and saves each as a draft. `targets` is comma-separated (`threads, x`). | Every member |

The existing TryPost tools (`create-post-tool`, `get-post-tool`, `list-social-accounts-tool`, …) save and read drafts as before; approvals and scheduling are unchanged. The prompts tell Claude never to schedule or publish unless asked.

### Privacy

The Intelligence service exports context through a new ability, `context.export` (granted for `generateBrandDrafts`), at `POST /v1/brands/:id/context`. It uses the same assembly as generation, so:

- private entries never leave, and neither do the terms of private exclusions;
- unconfirmed biography, stories, facts and achievements are left out until confirmed;
- every body passes through secret redaction;
- the response lists the exact entry versions it contains (`references`).

**Fixed along the way:** context assembly collected "words to use" from private entries too, so a private "words to use" entry could reach a model during generation. It now only reads entries that may be sent (covered by `tests/context-export.test.ts`).

### Connecting Claude (local)

The MCP endpoint is `http://personal-brand-os.test/mcp/trypost`, signed in with OAuth in your browser (it answers 401 with the sign-in metadata, checked). Keep `./dev start` running so the Intelligence service is up, and `INTELLIGENCE_ENABLED=true` in `.env`.

- **Claude Code:** `claude mcp add --transport http personal-brand-os http://personal-brand-os.test/mcp/trypost`, then run `/mcp` in Claude Code, pick `personal-brand-os` and authenticate. The browser opens the app's consent page; sign in with your local account and approve.
- **Claude Desktop:** Settings → Developer → Edit Config, then add the entry below and restart Claude Desktop. It uses `mcp-remote`, a third-party npm bridge that `npx` downloads on first run, because Desktop's own connectors go through Anthropic's servers and cannot reach a `.test` address.

```json
{
  "mcpServers": {
    "personal-brand-os": {
      "command": "npx",
      "args": ["-y", "mcp-remote", "http://personal-brand-os.test/mcp/trypost", "--allow-http"]
    }
  }
}
```

ChatGPT and claude.ai on the web need a public HTTPS URL; that is out of scope while the app is local only.

## Phase 6: carousels

Create > Carousels (and `create-carousel-tool` for Claude) turns any text into a designed carousel.

- **Templates** (`carousel_templates`, one row per workspace template): a layout (Bold, Minimal, Editorial), a size (portrait 4:5 at 1080×1350 or square 1080×1080), background, text and accent colors, a font (Helvetica Neue, Georgia, Avenir Next, Menlo) and the author line (name, handle, slide numbers, "Swipe" on the cover). Every member who may post can add, edit and delete them.
- **Slides:** 2 to 15, each a heading (160 characters) and an optional body (900). A blank line starts a paragraph, `- ` or `1. ` lines become lists, `**words**` are highlighted in the layout's accent style. Pasted text splits into one slide per paragraph, its short first line as the heading. Slides can be edited, reordered, added and removed, with a live preview.
- **Output:** a PDF (LinkedIn shows a PDF document as a swipeable carousel) or one PNG per slide (Instagram, Threads; X takes at most four images). The files become temporary uploads and open in the composer with the pasted text as the caption, unsaved; download links stay on the page.
- **Claude:** `list-carousel-templates-tool` and `create-carousel-tool`. Claude writes the slides; with `post_id` the files attach to that draft (PDF for LinkedIn, images elsewhere, refused when the network takes neither), without it they come back as uploads `attach-media-from-upload-tool` accepts.

### How it renders (decision 016)

`CarouselDocument` builds one HTML document: every slide at its exact pixel size, one printed page per slide. `CarouselRenderer` runs headless Chrome on that local file twice at most: `--print-to-pdf` for the PDF, and one tall `--screenshot` that Imagick cuts into PNGs. Measured locally: 4 slides in 2 to 7 seconds per layout including both outputs, 15 slides as images in 4.2 seconds.

Safety: the document's Content-Security-Policy is `default-src 'none'`, so Chrome and the preview iframe (`sandbox=""`) load and run nothing. All slide text is escaped before the only markup (`<strong>`, lists, line breaks) is added (`CarouselText`). Colors are accepted only as `#RRGGBB`, at validation and again when read, because they are written into CSS. Chrome runs with a throwaway profile in a temporary folder that is deleted after each render.

Settings: `CAROUSEL_CHROME_BINARY` (Google Chrome by default; Chromium or `chrome-headless-shell` also work) and `CAROUSEL_RENDER_TIMEOUT` (60 seconds).

## Files

| Area | Files |
| --- | --- |
| Service | `src/context/export.ts`, `src/contracts/v1.ts` (`context.export`, `brandContextRequest`), `src/context/assemble.ts`, `contracts/v1.json`, `contracts/fixtures/brand_context.json`, `tests/context-export.test.ts` |
| Brand Brain MCP | `app/Mcp/Tools/BrandBrain/*`, `app/Mcp/Prompts/*`, `app/Mcp/Concerns/UsesBrandBrain.php`, `app/Enums/Intelligence/Playbook.php`, `resources/views/prompts/playbooks/*`, `resources/views/prompts/mcp/*`, `IntelligenceClient::brandContext()`, `Ability::ContextExport`, `EntryKind::isFactual()` |
| Carousels | `app/Enums/Carousel/*`, `app/Support/Carousel/*`, `app/Services/Carousel/CarouselRenderer.php`, `app/Actions/Carousel/*`, `app/Models/CarouselTemplate.php`, `CarouselTemplatePolicy`, the `carousel_templates` migration and factory, four controllers and four FormRequests, `config/carousels.php`, `resources/views/carousels/*`, `app/Mcp/Tools/Carousel/*` |
| UI | `pages/create/Carousels.vue`, `components/create/carousels/*`, `lib/carousel.ts`, `types/carousel.ts`, the Carousels tab in `CreateTabs.vue` |
| Tests | `tests/Feature/Mcp/BrandBrainToolTest.php`, `tests/Feature/Mcp/CarouselToolTest.php`, `tests/Feature/Carousel/CarouselTest.php`, `tests/Browser/CreateCarouselsTest.php`, additions to `IntelligenceClientTest`, `ToolAnnotationsTest` and `McpAuthorizationParityTest` |

## Limitations

- **Claude's sign-in has not been tried end to end.** The endpoint, its 401 and its OAuth metadata were checked over HTTP; completing the browser consent needs you.
- **Context ranking is lexical.** A topic worded differently from your entries matches less; add terms to entries or say more in the topic.
- **The preview iframe and the PDF use the fonts of the machine that renders.** Another computer without Helvetica Neue, Avenir Next or Menlo falls back to its own sans, serif or mono font.
- **Avatars are initials on the accent color.** A photo is not supported yet.
- **LinkedIn shows a document title** above the carousel: the post's `meta.document_title` when set, else the PDF's file name (`carousel-<first heading>.pdf`). Set a title in the composer's LinkedIn settings for a cleaner one.
