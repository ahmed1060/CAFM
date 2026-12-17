# Phase 1 test baseline

The backend suite runs on **MySQL 8** only. Rule: a Phase 1 change must not add a test to this list. When a change fixes one, remove its row and say so in `PHASE-1-LOG.md`.

## Status: no rows left (end merge, 17 Dec 2026)

The Phase 1 end merge brought P1-24's language default from `phase1-moez`, so `UserShowRecentActivityTest` passes and its row is removed. The suite must now pass with no failures.

## Earlier status: one row left (P1-36, 17 Dec 2026)

P1-36 cleared 21 of the 22 rows. The full suite on MySQL 8.0 and PHP 8.3 now runs **461 tests, 2329 assertions, 1 failure, no errors and nothing skipped**.

How the 21 were cleared:

- **Fixed in the app (4 rows, 2 bugs):** create endpoints ignored the status they asked for and answered 200; they now answer **201** (`UnitTest` ×2, `CorrectiveWorkOrderDepartmentScopeTest`). The dashboard card details lost `links` and `meta` when paged (`DashboardCardsTest` details).
- **Tests behind later Phase 1 rules (16 rows):** they now give staff a department of their own company (P1-19, P1-29, P1-30), use `syncWithoutDetaching` for site memberships that the user model already adds, read the split card keys and the right asset status, read translated notification titles, build the open-PPM workbook directly because the export streams it, and set `created_at` the way the model allows. The skipped unique-cycle test now runs and checks the real index.
- **Already passing (1 row):** `test_command_links_only_matching_checklist_tasks_per_asset`.

### The row left, and why

`UserShowRecentActivityTest` compares English text and gets Arabic. The fix is the language default (P1-24, BE-06), which was done on the Track B branch `phase1-moez` (commit 183ee4b) because it touches the language files. It passes once that branch is merged into `v2-phase1`. Remove the row then.

### Earlier runs

On 10 Dec 2026, P1-01 (in Codex Cloud) ran the full suite from a fresh checkout with the updated lockfile and no Vite manifest. On PHP 8.2.36 and MySQL 8.0.46, the suite ran **125 tests, 477 assertions, 15 failures, 7 errors and 1 skipped**. The JUnit report matched every row below. `Feature\ExampleTest` now passes without a Vite manifest, and the new Horizon authorization test passed.

P1-00 ran the full suite on the Cloud workspace's isolated `tameer_test` database using **PHP 8.2.36** with `imagick` 3.7.0, **MySQL 8.0.46**, PHPUnit 10.5.63, the installed lockfile dependencies and local Horizon stubs. The existing Vite manifest was temporarily set aside for both runs to match the original baseline conditions.

Before the guard, the suite ran **122 tests, 468 assertions, 16 failures, 7 errors and 1 skipped**. With the guard and its two regression cases, it ran **124 tests, 474 assertions, 16 failures, 7 errors and 1 skipped**. Both JUnit reports matched the original baseline.

Causes noted before P1-36:

- **`imagick`:** asset creation renders a QR code through it. Without the extension, 2 more tests error (`AssetSerialNumberGenerationTest`).
- **Locale:** failures that compare English text and get Arabic (BE-06, P1-24 on `phase1-moez`).

| Result | Class | Test |
|---|---|---|
