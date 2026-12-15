# Phase 1, Track B: work log

Log for Track B on branch `phase1-moez` (the rules are in `docs/v2/PHASE-1-TRACK-B.md`). Same fields as `PHASE-1-LOG.md`. Arafa copies these entries into `PHASE-1-LOG.md` at the end merge, ticks the tasks in `PHASE-1.md` and the finding IDs listed under "Closes".

## Who is on what

| Task | Who | Since |
|---|---|---|
| P1-15 | Claude (for Moez), in review | 2026-12-15 |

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
| 2026-12-15 | Claude (for Moez) | P1-15 | **Backend:** ran the task's `composer update phpoffice/phpspreadsheet laravel/framework league/commonmark symfony/* phpseclib/phpseclib guzzlehttp/* --with-all-dependencies` within the current constraints, plus `paragonie/sodium_compat` (2.5.0 → 2.6.4, a patch for an Ed25519 key-check advisory with no severity, which the CI gate would otherwise stop on). Composer 2.9+ refuses to resolve to any version with an advisory, and every Laravel 10 release has one, so the update ran with `COMPOSER_NO_SECURITY_BLOCKING=1` (that also skips Composer's cooldown: PhpSpreadsheet 5.13.0 is from 2026-12-14). Laravel 10.50.0 → 10.50.5, PhpSpreadsheet 5.4.0 → 5.13.0, Symfony 6.4.3x → 6.4.5x, Guzzle 7.10 → 7.18, psr7 2.8 → 2.13.7, phpseclib 3.0.49 → 3.0.59, commonmark 2.8 → 2.10.12. `composer audit --locked`: 120 advisories in 17 packages (2 critical, 30 high) → 38 in 3 packages (0 critical, 3 high). **The 3 High left** are all `laravel/framework` with no 10.x fix (fixed in 12.x/13.x only; the Laravel 12 upgrade is Phase 2, `PHASE-1.md` "Not in Phase 1"): PKSA-273f-gxck-7gpy (DoS via a crafted JSON body), PKSA-7567-ypy7-f3yn (numeric validation with an extreme exponent), PKSA-mdq4-51ck-6kdq (CRLF in the default `email` rule). They are listed with this reason in `composer.json` `config.audit.ignore`. Also left: 28 medium and 4 low in `laravel/framework` (same reason), 2 in `nesbot/carbon` (no fixed release yet), 1 in `laravel/pint` (dev only; updating Pint changes `pint --test`, P1-42). **CI:** `composer audit --locked --ignore-severity=low --ignore-severity=medium` is now a failing step (fails on any High or Critical not in the ignore list; checked locally: removing one ignore entry makes it exit 1); the full audit stays as a report-only step. `ci.yml` also runs on pull requests into `phase1-moez`. **Frontend:** removed `@tanstack/devtools-vite`, `@tanstack/preact-devtools` and `@tanstack/react-devtools` (no references in `src/` or `vite.config.ts`; they carried the 2 criticals); moved `@tanstack/react-query-devtools` to `devDependencies` (its production build is a no-op; the build always installs dev packages because `vite` is one); `npm audit fix` (runtime, then the in-range dev fixes). axios 1.13.5 → 1.22.0, React Router 7.13.0 → 7.18.7, zod 4.3.6 → 4.6.7, i18next 25.8.5 → 25.10.10, vite 7.3.1 → 7.3.8. `npm audit`: 33 (3 critical, 19 high) → 9 (0 critical, 0 high); runtime only (`--omit=dev`): 26 (2 critical, 15 high) → 2: `i18next` moderate and `i18next-http-backend` low, both fixed only in a new major (27 / 4), left for a later task. The newer typings needed three type-only fixes: `HttpClient` methods cast to `Promise<R>` (axios 1.22's `AxiosResponseResult`; runtime unchanged), `NavItem.linkProps` omits React Router's new `mask` prop (clashes with Chakra's `mask` style prop), `useAsyncExport` reads `content-type` as a string. | `Website/Backend/composer.json`, `composer.lock`, `Website/Frontend/package.json`, `package-lock.json`, `src/core/api/HttpClient.ts`, `src/core/components/layout/Sidebar/Sidebar.tsx`, `src/core/hooks/useAsyncExport.ts`, `.github/workflows/ci.yml`, `docs/v2/DEV-SERVER-TEST-B.md`, this log | No new test: dependency updates only. The checks are the full backend suite, the audit gate (passes; fails when an ignore entry is removed), `npx tsc -b` (7 errors after the update, 0 after the type fixes), `npm run build`, ESLint. | Local, Windows, PHP 8.2.36 with imagick, MySQL 8.0.46: 233 tests, 997 assertions, 16 F / 7 E / 1 S. The 23 baseline results match; one extra, `DevSeedingTest::test_super_admin_gets_a_unique_temporary_password_printed_only_on_creation`, fails on Windows only (console output ends lines with `\r\n`, the test's `^…$` pattern doesn't match) and fails the same way on the old lock. The PR's CI on Linux is the reference. Locally `compare-baseline.php` lists every baseline result as new because the Windows checkout of `test-baseline.md` has CRLF line endings; on Linux it reads them. `composer install` needs `--ignore-platform-req=ext-pcntl --ignore-platform-req=ext-posix` on Windows (Horizon). ESLint 51 errors, 33 warnings, as before; the three changed files are clean. `tsc -b` and `npm run build` pass. | — | SEC-10 (the in-place patch half; the Laravel upgrade stays Phase 2), DEP-02, DEP-03 (DEP-06's devtools part) | `npm audit --omit=dev --audit-level=high` as a CI step was suggested in DEP-03 but isn't in the P1-15 task: not added. The two i18next majors, `@chakra-ui/icons` and the `react-router-dom` shim (DEP-06) are left. At the end merge, Track A's suite runs on this lock for the first time (`PHASE-1-TRACK-B.md` section 4). |
