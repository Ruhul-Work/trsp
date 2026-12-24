# TRSP / The Royal Scientific Publication

This repository contains a legacy Laravel ecommerce/admin panel that is being adapted for TRSP.

## Primary Work Area

- Main application: `core/`
- Focus first on `core/routes`, `core/app`, `core/resources/views`, `core/database`, and `core/public`
- Ignore unrelated folders like `blog/`, `backup/`, `tmp/`, `documentation/`, and generated/vendor content unless the user explicitly asks for them

## Stack

- Laravel 13
- PHP 8.3 or 8.4
- Blade templates
- Vite for frontend assets
- Existing custom helpers are autoloaded from `core/app/Helpers/helper.php` and `core/app/Helpers/theme.php`

## Confirmed Ecommerce Scope And Local Reference

- This is an ecommerce administration panel, not a purchase/procurement or warehouse inventory system. Purchase is to stay hidden; preserve legacy records/code unless removal is explicitly requested.
- Products may receive manually entered stock. Opening/manual stock must be recorded in the existing `stocks` ledger; manual sales and ecommerce orders deduct through that same ledger. Keep displayed product stock consistent with recorded movements.
- An external POS stock-sync integration is not part of the confirmed scope. Do not assume it is required from earlier discussion.
- `refarence/trsp/` is an ignored, local-only reference project. Inspect its Book Management fields/flow when relevant and available; adapt to this project's existing structure instead of copying the application or running its integrations. Do not edit or add the reference project to Git.

## Confirmed Ecommerce Scope And Local Reference

- This is an ecommerce administration panel, not a purchase/procurement or warehouse inventory system. Purchase is to stay hidden; preserve legacy records/code unless removal is explicitly requested.
- Products may receive manually entered stock. Opening/manual stock must be recorded in the existing `stocks` ledger; manual sales and ecommerce orders deduct through that same ledger. Keep displayed product stock consistent with recorded movements.
- An external POS stock-sync integration is not part of the confirmed scope. Do not assume it is required from earlier discussion.
- `refarence/trsp/` is an ignored, local-only reference project. Inspect its Book Management fields/flow when relevant and available; adapt to this project's existing structure instead of copying the application or running its integrations. Do not edit or add the reference project to Git.

## How To Work

1. Inspect the relevant files before editing.
2. Make the smallest safe change that solves the request.
3. Keep the existing project structure and UI patterns unless a redesign is explicitly requested.
4. Prefer step-by-step changes over broad refactors.
5. Verify the result when possible with focused checks or tests.

## Code Style And Safety

- Use `apply_patch` for manual edits.
- Do not overwrite or revert user changes that are unrelated to the task.
- Avoid touching `vendor`, cache, backup, or generated files unless necessary.
- Keep changes localized to the feature or bug being worked on.
- Follow the current Laravel naming and folder conventions already used in this codebase.
- Read and follow `documentation/planning/TRSP_CODING_RULES.md` before writing code: readable and debuggable code, no minified code, MVC, existing DataTable/helper/view patterns, no shortcuts.

## For New Features

- Find the route first, then the controller/service/model/view chain.
- Reuse existing services, models, and Blade partials where possible.
- Add migrations only when the database structure must change.
- For ecommerce work, check checkout, cart, order, payment, product, category, and admin panel flows before changing anything.

## Planning Files

- Module decisions: `documentation/planning/TRSP_MODULE_DECISIONS.md`
- Feature backlog: `documentation/planning/TRSP_FEATURE_BACKLOG.md`
- Work log: `documentation/planning/TRSP_WORK_LOG.md`
- Coding rules: `documentation/planning/TRSP_CODING_RULES.md`
- Project plan docs: `documentation/planning/docs/`
- Main project plan: `documentation/planning/docs/TRSP_PROJECT_PLAN.md`
- Module requirements: `documentation/planning/docs/TRSP_MODULE_REQUIREMENTS.md`
- Roadmap: `documentation/planning/docs/TRSP_ROADMAP.md`
- Dependency map: `documentation/planning/docs/TRSP_DEPENDENCY_MAP.md`
- Existing panel inventory: `documentation/planning/docs/TRSP_EXISTING_PANEL_INVENTORY.md`
- Database master plan: `documentation/planning/docs/TRSP_DATABASE_MASTER_PLAN.md`
- Before starting broad module work, record the decision/status in the relevant planning file.

## Planning Workflow

- Old TRSP in `refarence/trsp/` is the functional baseline. Compare and adapt modules one at a time using current project conventions. The approved immediate order is Stock Report/manual-refresh correction, Book Reviews moderation/wiring repair, then Child Books alignment with existing Edition Linking. Discuss the next module sequence after these items. Frontend reconciliation with a new design and a mobile-app ecommerce API are later phases. Keep business services reusable across callers.

- Update `documentation/planning/TRSP_DAILY_WORK_LOG.md` once at the end of the day when the user asks. Keep necessary planning documents and the technical `TRSP_WORK_LOG.md` current after individual tasks.

- Treat planning docs as living documents. They can change module-by-module while development is ongoing.
- This panel is already in use, so keep confirmed existing modules such as user management unless the user says otherwise.
- Before changing a module, read the project plan, module requirements, roadmap, coding rules and team task list. Consult schema, inventory, dependency or historical decision documents when the task needs their specific details.
- If a requested change affects related modules, update the docs and explain the impact before implementation.
- Prefer suggesting the safer or cleaner option when a requested change may create problems later.

## Working Style For Codex

### Shared work with Claude Code

- The user decides assignments and whether work is split. Maintain documentation/planning/TRSP_TEAM_TASKS.md as an ordered task/status list; do not preassign work to Codex or Claude Code. Record the user's current assignment and affected files before editing.
- Separate module work and task-specific tests where practical. Treat shared routes, controllers and planning docs as overlapping files requiring an explicit handoff.
- Preserve other workers' changes. Record checks and remaining work after completion. Continue only work already assigned by the user; do not infer reassignment from another worker's availability.
- Keep routine scope/status in PROJECT_PLAN/ROADMAP, behavior and comparison gaps in MODULE_REQUIREMENTS, evidence in WORK_LOG, and work order in TEAM_TASKS. Do not create standalone documentation for individual corrections. Daily summaries remain once at day end on request.

- Act like a senior developer: be cautious, explicit, and consistent.
- Prefer incremental progress with clear checkpoints.
- When a change has tradeoffs, call them out before committing to the path.
- Keep the codebase maintainable for future agents and human developers.
