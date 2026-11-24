# License audit

The exact TryPost starting revision declares **AGPL-3.0-only** in [composer.json](../../composer.json), includes the full text in [LICENSE.md](../../LICENSE.md), and states the distribution and network conditions in [README.md](../../README.md). The bare filename `LICENSE` is absent. The license blob at the revision is `0c97efd25b5974b974ed9a8a18207bc4f55bb338`. The root npm manifest is private and carries no competing license declaration. A targeted first-party source search found no repository-wide SPDX header convention. Existing notices and third-party asset origins still matter. [GNU AGPL v3](https://www.gnu.org/licenses/agpl-3.0.en.html)

Git history shows `a6517f4b` introduced the file on January 18, 2026 and `229862fcae656ddaa1ae5c9a693ea9bdc4d1fe2f` changed the license, Composer metadata and README on May 4, 2026. Its parent declares Functional Source License 1.1 with a future MIT grant and expressly restricts competing commercial social scheduling services at that earlier revision. There were no tracked root `LICENSE`, `COPYING` or `NOTICE` changes in the examined history. Commit `229862fc` is an ancestor of the audited revision. Use the license attached to the exact revision when reviewing older cherry-picks or external artifacts.

| Use | Implication for this revision |
| --- | --- |
| Local development | AGPL §2 permits running and private modification. Keep license and attribution in source and preserve access to the matching history. |
| Private repository | A private working repo can coexist with compliance. Conveying a covered copy to others and making a modified version available for remote interaction create separate duties. Review access for contractors and hosting agents under §2. |
| Derivative software | When conveying covered modified source, include applicable notices, modification dates and the license. Conveyed object code requires Corresponding Source under §6, including appropriate build and install materials. |
| Commercial SaaS and managed hosting | Charging is permitted. For a modified network service, prominently offer interacting users the Corresponding Source of the running covered version at no charge under §13. Map each deploy artifact to its source offer. |
| Self-hosted distribution | Preserve notices and available source for the delivered release, including containers. Review any required installation information and UI notices under §§5–6. |
| Proprietary services | Evaluate actual coupling, dependencies, deployment and derivative-work questions with counsel before making a closed-source commitment. A separate process or HTTP boundary gives operational separation by itself. |
| Sibling code | Postiz local revision `c06abc3d` has AGPL v3 text and package metadata. Mixpost local revision `df57648b` is MIT with Dima Botezatu / Inovector attribution. Check file-level provenance, dependency compatibility and edition terms before any specific reuse. |

Local foundation work under AGPL has a documented path. Closed-source commercialization, the scope of any separate service and use of inherited logos, trademarks, site assets, media or templates require a release decision and rights review. Keep the inherited license intact. A separate grant from the rightsholders or independently developed code are options if commercial requirements conflict with the AGPL path. [GNU license FAQ](https://www.gnu.org/licenses/gpl-faq.html)

## Approved release direction

The founder selected AGPL-compatible development with potential paid managed hosting and self-hosted distribution. Before first customer use, inventory inherited logos in `public/images/trypost`, screenshots in `public/images/github`, Google-hosted fonts, Maizzle email assets and localization references to TryPost. Confirm what can ship under the intended Personal Brand OS identity. Preserve upstream attribution and applicable notices, and map exact release images to the corresponding source and build instructions. Provide an accessible source offer to users who interact with the covered modified network service. Get explicit founder approval before changing the private development repository's visibility.
