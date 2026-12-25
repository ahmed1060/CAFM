# Shared tables: who owns each one (INT-20)

Step 1.5 of `docs/STEPS.md`. Checked in the code of `v7-industrial` on 25 Dec 2026. **The recommendation is for Moez to accept or change; nothing here is decided yet.**

Most of INT-20 was already closed in Phase 1. Departments, spare parts, stock and suppliers each belong to a company. These tables still have no company:

| Table | What it holds | Who can change it today | A row in use | Recommendation |
|---|---|---|---|---|
| `asset_categories` | Category, sub category, type | Super admin only | Can't be deleted (P1-33) | **Keep one shared tree.** Each site already ticks the categories it uses (D19, CC-27), so a company sees only its own |
| `checklist_task_groups` | The groups that tasks are listed under | Super admin only; an import by anyone else must use an existing group | Can't be deleted (added 25 Dec 2026) | **Keep one shared list** |
| `roles`, `permissions` | The seven roles and what each may do | Whoever has "assign permissions"; the super admin role can't be changed | Roles are fixed | **Keep shared.** One role means the same in every company |
| `companies` | The companies themselves | By permission, each admin only their own | Refused while a site is live (P1-27) | No change |
| `number_sequences`, `migrations`, `jobs`, `failed_jobs`, `job_batches`, `password_reset_tokens` | The system's own | Nobody | - | No change |

Every other table without a company belongs to a row that has one (a task to its checklist, a floor to its building, a photo to its work order).

**Why not a company column on the categories.** It would give each company its own tree, so reports across companies would no longer add up, and the 77 category ticks per site already in use would have to be rebuilt. If a client asks for a category of its own, the super admin adds it and ticks it for that client's sites only.
