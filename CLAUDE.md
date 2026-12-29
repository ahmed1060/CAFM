# CLAUDE.md

Instructions for Claude Code sessions in this repository. The full agent rules are in **`AGENTS.md`**; read it first. They apply to every agent.

## Which branch are you on?

| Branch | Work | Task list and log |
|---|---|---|
| `v2` | Phase 1 (Arafa) | `docs/v2/PHASE-1.md`, `docs/v2/PHASE-1-LOG.md` |
| `v7-industrial` (Moez's Phase 2 branch) | Phase 2 and the industrial module (Moez) | `docs/v7/WORKLOG.md` and the plan in it |
| `main` | Stable base, reviewed pull requests only | — |

## Always

- **Who holds the work:** `docs/HANDOVER.md`. While its first table says Arafa with Codex, start nothing without Moez's word; when Moez is back, read section 11 first.
- **Where we are and what comes next:** `docs/STEPS.md`. Read it first; work on nothing that has no step there.
- **Decisions:** `docs/v2/DECISIONS.md` is settled. Don't re-decide anything in it; ask the owner instead.
- **Branches and merge order:** `docs/v2/BRANCHING.md`.
  - Phase 1 merges into `main` first; the Phase 2 branch merges after, once it has brought in `main` with Phase 1.
  - On the Phase 2 branch, check the "Where Phase 2 depends on Phase 1" table before building on code that Phase 1 changes.
- **Production:** never touch servers, the live database, Cloudflare, Firebase or the vendor's repository. No client data in the repository.
- **Tests:** run them on MySQL 8 before every push. A change must not add a failure to its branch's baseline (`docs/v2/test-baseline.md` on `v2`, `docs/v7/test-baseline.md` on the Phase 2 branch).
- **Permissions** change only through migrations, using the P1-03 helper once it exists, never by re-running the role seeder.
- **Code conventions:** `Website/Backend/.cursor/rules.md`.
