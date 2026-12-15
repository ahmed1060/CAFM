# Phase 1, Track B: work log

Log for Track B on branch `phase1-moez` (the rules are in `docs/v2/PHASE-1-TRACK-B.md`). Same fields as `PHASE-1-LOG.md`. Arafa copies these entries into `PHASE-1-LOG.md` at the end merge, ticks the tasks in `PHASE-1.md` and the finding IDs listed under "Closes".

## Who is on what

| Task | Who | Since |
|---|---|---|
| P1-15 | Claude (for Moez), in review (PR #21) | 2026-12-15 |

## Directions from the owner and Arafa

| Date | From | Direction |
|---|---|---|
| 2026-12-15 | Arafa | Self-registration has been removed from the server. Track B doesn't build on the signup screens (web or mobile) and doesn't change them; Track A removes them after the merge. |
| 2026-12-15 | Arafa | Prefer package versions released a week or more before the update, unless a newer one closes a published advisory. Composer's advisory blocking stays on; Laravel 10 advisories go into `audit.ignore` one by one, each saying it is removed at the Laravel upgrade. |

## Asks for Track A

| Date | Task | Ask | Answer |
|---|---|---|---|

## Questions for the owner

| Date | Task | Question | Answer |
|---|---|---|---|

## Baseline changes

Changes to `docs/v2/test-baseline.md` that Arafa applies at the end merge.

| Date | Task | Test | Change |
|---|---|---|---|

## Log

| Date | Who | Task | What | Files | Tests | Suite vs baseline | V7 overlap | Closes | Left |
|---|---|---|---|---|---|---|---|---|---|
| 2026-12-15 | Claude (for Moez) | P1-15 | **Backend:** ran the task's `composer update phpoffice/phpspreadsheet laravel/framework league/commonmark symfony/* phpseclib/phpseclib guzzlehttp/* --with-all-dependencies` within the current constraints, plus `paragonie/sodium_compat` (2.5.0 → 2.6.4, a patch for an Ed25519 key-check advisory with no severity, which the CI gate would otherwise stop on). Laravel 10.50.0 → 10.50.5, PhpSpreadsheet 5.4.0 → 5.12.0, Symfony 6.4.3x → 6.4.5x, Guzzle 7.10 → 7.18, psr7 2.8 → 2.13.7, phpseclib 3.0.49 → 3.0.59, commonmark 2.8 → 2.10.12. **PhpSpreadsheet 5.12.0, not 5.13.0** (Arafa's review): 5.12.0 is from 2026-11-22 and every published PhpSpreadsheet advisory affects 5.9.0 or older, so 5.13.0 (2026-12-14) closes none. **Composer's advisory blocking stays on** (Arafa's review). Composer 2.9+ refuses to resolve to a version with an advisory, and every Laravel 10 release has some, so each advisory that affects the locked Laravel 10 is listed one by one in `composer.json` `config.audit.ignore` (35 entries), with its severity, CVE, title and "Remove when we upgrade to Laravel 12 (Phase 2)". The 2 `nesbot/carbon` advisories are listed the same way: Laravel 10 requires Carbon 2 and they are fixed only in Carbon 3.15.2. With these 37 entries the task's update command resolves with blocking on (checked with `--dry-run`); without the Carbon entries it stops on Carbon. `composer audit --locked`: 120 advisories in 17 packages (2 critical, 30 high) → 38 (0 critical, 3 high), 37 of them listed; the 3 High are `laravel/framework` with no 10.x fix (fixed in 12.x/13.x only; the Laravel 12 upgrade is Phase 2, `PHASE-1.md` "Not in Phase 1"): PKSA-273f-gxck-7gpy (DoS via a crafted JSON body), PKSA-7567-ypy7-f3yn (numeric validation with an extreme exponent), PKSA-mdq4-51ck-6kdq (CRLF in the default `email` rule). Not listed: 1 medium in `laravel/pint` (dev only; updating Pint changes `pint --test`, P1-42). `audit.ignore` still works in Composer 2.11, which calls it deprecated in favour of `policy.advisories.ignore-id`. **CI:** `composer audit --locked --ignore-severity=low --ignore-severity=medium` is now a failing step (fails on any High or Critical not in the ignore list; checked locally: removing one High entry from the list makes it exit 1); the full audit stays as a report-only step. `ci.yml` also runs on pull requests into `phase1-moez`. **Frontend:** removed `@tanstack/devtools-vite`, `@tanstack/preact-devtools` and `@tanstack/react-devtools` (no references in `src/` or `vite.config.ts`; they carried the 2 criticals); moved `@tanstack/react-query-devtools` to `devDependencies` (its production build is a no-op; the build always installs dev packages because `vite` is one); `npm audit fix` (runtime, then the in-range dev fixes). axios 1.13.5 → 1.22.0, React Router 7.13.0 → 7.18.7, zod 4.3.6 → 4.6.7, i18next 25.8.5 → 25.10.10, vite 7.3.1 → 7.3.8. `npm audit`: 33 (3 critical, 19 high) → 9 (0 critical, 0 high); runtime only (`--omit=dev`): 26 (2 critical, 15 high) → 2: `i18next` moderate and `i18next-http-backend` low, both fixed only in a new major (27 / 4), left for a later task. The newer typings needed three type-only fixes: `HttpClient` methods cast to `Promise<R>` (axios 1.22's `AxiosResponseResult`; runtime unchanged), `NavItem.linkProps` omits React Router's new `mask` prop (clashes with Chakra's `mask` style prop), `useAsyncExport` reads `content-type` as a string. | `Website/Backend/composer.json`, `composer.lock`, `Website/Frontend/package.json`, `package-lock.json`, `src/core/api/HttpClient.ts`, `src/core/components/layout/Sidebar/Sidebar.tsx`, `src/core/hooks/useAsyncExport.ts`, `.github/workflows/ci.yml`, `docs/v2/DEV-SERVER-TEST-B.md`, this log | No new test: dependency updates only. The checks are the full backend suite, the audit gate (passes; fails when an ignore entry is removed), `npx tsc -b` (7 errors after the update, 0 after the type fixes), `npm run build`, ESLint. | Local, Windows, PHP 8.2.36 with imagick, MySQL 8.0.46: 233 tests, 997 assertions, 16 F / 7 E / 1 S. The 23 baseline results match; one extra, `DevSeedingTest::test_super_admin_gets_a_unique_temporary_password_printed_only_on_creation`, fails on Windows only (console output ends lines with `\r\n`, the test's `^…$` pattern doesn't match) and fails the same way on the old lock. The PR's CI on Linux is the reference. Locally `compare-baseline.php` lists every baseline result as new because the Windows checkout of `test-baseline.md` has CRLF line endings; on Linux it reads them. `composer install` needs `--ignore-platform-req=ext-pcntl --ignore-platform-req=ext-posix` on Windows (Horizon). ESLint 51 errors, 33 warnings, as before; the three changed files are clean. `tsc -b` and `npm run build` pass. | — | SEC-10 (the in-place patch half; the Laravel upgrade stays Phase 2), DEP-02, DEP-03 (DEP-06's devtools part) | `npm audit --omit=dev --audit-level=high` as a CI step was suggested in DEP-03 but isn't in the P1-15 task: not added. The two i18next majors, `@chakra-ui/icons` and the `react-router-dom` shim (DEP-06) are left. At the end merge, Track A's suite runs on this lock for the first time (`PHASE-1-TRACK-B.md` section 4). |
