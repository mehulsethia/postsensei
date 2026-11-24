# Reference research

Public product statements describe vendors' advertised outcomes. Local source observations describe the sampled commits. These were read-only reviews with no trial login, remote pull, copying or network publishing.

| Product | Verified evidence | Inference, proposed adaptation or unknown |
| --- | --- | --- |
| Founder OS | Public page offers a content system around voice/positioning, call mining, idea selection, repurposing, sales intelligence and a feedback loop. It markets installation, playbooks and workshops across social platforms. [Founder OS](https://www.founderos.com/) | Its workflow suggests starting with structured positioning, original evidence and recognizable voice before automating volume. Exact private templates, software architecture, offering contents and current Black Friday pricing could not be verified. The provided offer URL was inaccessible. |
| Eden | Public site shows a research catalog, creator and breakout views, saved library and boards, highlight import, custom AI, content scheduling, email and digital storefront. [Eden](https://eden.so/) | Give research and content provenance a shared library. Actual dataset access methods, indexing coverage, API contracts and unattended approval safeguards were unverified. |
| TryPost | Public site describes composer, publishing, analytics, team approvals and MCP/REST. Local implementation evidence is indexed in this audit. [TryPost](https://trypost.it/en) | Keep the existing distribution platform while testing a distinct editorial workflow. |
| Postiz | Public site advertises network scheduling and agent integrations. Sampled local Node/TypeScript source includes Next.js frontend, NestJS API, Prisma/PostgreSQL, Redis and Temporal workers. [Postiz](https://postiz.com/) | Reuse design ideas for typed provider discovery and durable per-step execution. Operating Temporal and its supporting infrastructure locally would raise resource and support costs. |
| Mixpost | Public commercial site advertises broad platform coverage, self-hosting, cloud, API and MCP. The sampled MIT package is a Laravel/JavaScript Vue Inertia package with a narrower provider list. [Mixpost](https://mixpost.app/) | Learn from compact provider contracts and scheduling boundaries. Commercial edition APIs, MCP and tenant features are separate from capabilities established by this checkout. |

## Targeted sibling comparison

| Concern | Postiz `c06abc3d` | Mixpost `df57648b` |
| --- | --- | --- |
| Identity and tenancy | `apps/backend/src/services/auth/auth.service.ts` and Prisma `Organization`, `UserOrganization`, `Integration` model tenant and auth boundaries. | `src/Http/Middleware/Auth.php` and `routes/web.php` rely on Laravel host authentication. The sampled Lite schema does not establish the commercial workspace model. |
| Provider contracts | `libraries/nestjs-libraries/src/integrations/integration.manager.ts` registers providers, with `social/linkedin.provider.ts` and `social/threads.provider.ts` as relevant examples. | `src/Contracts/SocialProvider.php`, `src/Abstracts/SocialProvider.php` and `src/SocialProviderManager.php` define the registry and provider implementation shape. Sampled adapters cover Meta Pages, Mastodon and Twitter. |
| Schedule and delivery | `libraries/nestjs-libraries/src/database/prisma/posts/posts.service.ts` and `temporal/` connect post persistence with workflows. Compose provisions worker infrastructure. | `src/Schedule.php` scans each minute. `src/Actions/PublishPost.php` dispatches batches of `AccountPublishPostJob` instances. |
| Analytics | `apps/backend/src/api/routes/analytics.controller.ts` and platform provider code expose organization and channel analytics. Exact network coverage remains account-dependent. | `src/Schedule.php` schedules follower, post and metric import. Provider jobs deliver network-specific stats. |
| Media | `libraries/nestjs-libraries/src/upload/` includes local and Cloudflare storage. | `src/Models/Media.php`, media controllers and conversions implement the library, input transforms and previews. |
| Agents and extensibility | `libraries/nestjs-libraries/src/chat/start.mcp.ts` and `mcp.relay.service.ts` are explicit tool integration examples. | The local route and source inventory contains no equivalent MCP server. The vendor markets MCP for its broader product. |
| Deployment and license | `docker-compose.yaml` uses PostgreSQL, Redis, Temporal, a separate Temporal database and Elasticsearch in the sampled topology. Root AGPL v3. | Composer package installs into a Laravel host. Root MIT. Preserve attribution on covered reuse and check specific edition terms. |

[License decisions](LICENSE_AUDIT.md) govern any future reuse. Replace neither the editor nor the queue on the strength of competitor feature lists.
