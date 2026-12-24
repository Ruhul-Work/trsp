# TRSP Team Tasks

The user decides which work goes to Codex or Claude Code, whether to divide tasks, and whether one worker handles the whole sequence. This file keeps work ready and records status; it does not assign future work automatically.

## Current checkpoint

Author followed by Publisher was assigned to Codex and is implemented. PHP 8.3.28 and 8.4.15 each passed 75 tests / 544 assertions. Browser/role QA remains open. See [requirements](docs/TRSP_MODULE_REQUIREMENTS.md) and [work log](TRSP_WORK_LOG.md).

Current assignment: the user requested an old/current Order workflow comparison and gap list only. Codex is inspecting routes, controllers, services, models and views; application files remain read-only. Findings will be consolidated in MODULE_REQUIREMENTS and ROADMAP before implementation is discussed.

## Ready work, in suggested order

| Order | Task | Status / boundary |
| --- | --- | --- |
| 1 | Browser and staff-role checks for completed Book Management/catalog masters | Ready for user assignment: product/preview/tag forms, stock report, review moderation, edition navigation, taxonomy, Author/Publisher and Books shortcuts. |
| 2 | Choose the next old/current module comparison | User decision pending. Use MODULE_REQUIREMENTS for coverage/gaps; do not start a new module automatically. |
| Later | Reference presentation/SEO flags and uniform taxonomy soft deletion | Scope decision pending; preserve current homepage configuration/schema. |
| Later | Best Selling/additional reports, gateway/courier, frontend redesign and mobile API | Deferred according to existing user decisions. |

## Completed implementation

| Work | Status |
| --- | --- |
| Stock Report / manual refresh | Implemented; browser/order regression remains |
| Book Reviews / moderation and layout | Implemented; browser/role QA remains |
| Child Books through Edition Linking | Implemented; browser navigation QA remains |
| Tags / catalog fields and manual stock | Implemented; remaining form/order QA is recorded in requirements |
| Edition/Subject Books shortcuts | Implemented by Claude Code; existing tests retained |
| Category/Subcategory/Child Category corrections and Books shortcuts | Implemented; existing product mappings preserved |
| Author/Publisher comparison and corrections | Implemented by Codex; relations, safe images, protected deletion and Books shortcuts verified |
| Dashboard refresh | Implementation recorded by Claude Code; browser QA remains |

## Working rules

- After the user's assignment, record the active worker and exact files before editing. Avoid simultaneous edits to shared routes/controllers, tests or planning files.
- Inspect the current diff and preserve other workers' changes. Prefer task-specific tests.
- Run PHP suites, Blade compilation and cache-changing commands serially in this shared Windows checkout.
- Record verification/remaining work when finishing. Implementation status does not imply visual/full business QA passed.
- This list is a coordination record, not a live worker monitor or automatic file lock.
- Keep detailed evidence in WORK_LOG and behavior/gaps in MODULE_REQUIREMENTS.
