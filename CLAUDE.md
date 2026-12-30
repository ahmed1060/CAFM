# CLAUDE.md

Instructions for Claude Code sessions in this repository. The full agent rules are in **`AGENTS.md`**; read it first. They apply to every agent.

## Which branch are you on?

| Branch | Work | Task list and log |
|---|---|---|
| `facility-version` | Facility and general features | `docs/v2/GENERAL-FEATURES.md` |
| `facility-industrial` | Industrial module | `docs/v7/WORKLOG.md` and the plan in it |
| `dev` | Development-server integration | `docs/STEPS.md` |
| `myclicx-version`, `main` | Closed | — |
| `production` | Live release, with Arafa and Moez | `docs/v2/RELEASE-MANUAL.md` |

## Always

- **Who holds the work:** `docs/HANDOVER.md`. Its first table says who. Read section 11 first.
- **Where we are and what comes next:** `docs/STEPS.md`. Read it first; work on nothing that has no step there.
- **What changed since the delivered code:** `docs/CHANGES-SINCE-HANDOVER.md`. A change people would notice gets its row in the same pull request; the file says how.
- **Decisions:** `docs/v2/DECISIONS.md` is settled. Don't re-decide anything in it; ask the owner instead.
- **Branches and merge order:** `docs/v2/BRANCHING.md`.
  - General changes go into `facility-version` first, then into `facility-industrial`. Bring one version at a time into `dev` to test it.
  - On the Phase 2 branch, check the "Where Phase 2 depends on Phase 1" table before building on code that Phase 1 changes.
- **Production:** never touch servers, the live database, Cloudflare, Firebase or the vendor's repository. No client data in the repository.
- **Tests:** run them on MySQL 8 before every push. A change must not add a failure to its branch's baseline (`docs/v2/test-baseline.md` on `facility-version`, `docs/v7/test-baseline.md` on `facility-industrial`).
- **Permissions** change only through migrations, using the P1-03 helper once it exists, never by re-running the role seeder.
- **Code conventions:** `Website/Backend/.cursor/rules.md`.
