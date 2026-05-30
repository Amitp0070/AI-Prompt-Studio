# Project docs

Working documents that travel with the codebase. Anything in here is checked into git so all contributors share the same source of truth.

## What lives here

| File | Purpose |
|---|---|
| [development-plan.md](development-plan.md) | Architectural review + phased development plan (Phase 0 through Phase 6). Section 10 is the line-by-line execution checklist. Updated as work progresses. |

## Convention

Every planning document (architectural review, refactor proposal, migration plan, RFC) lives in this folder as a Markdown file. Plans are checked in **before** the implementing commits land, so the rationale stays with the code.

Naming:
- `kebab-case-name.md`
- Lead with the *what*, not the *who* (`auth-migration.md`, not `breeze-install.md`)
- Long-lived plans live at the root of `docs/`; throwaway investigation notes can live under `docs/scratch/`
