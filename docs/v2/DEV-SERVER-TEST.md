# Phase 1 development-server testing

The owner runs these checks at each stage gate and records the results in `PHASE-1-LOG.md`. Codex runs automated checks in its Cloud environment.

## Every deploy

The Stage 0 gate will fill in this checklist.

## Stage 0

### Deploy notes

- P1-00 changes the PHPUnit bootstrap only. This task requires no deploy step or production configuration change.
- P1-01 tracks the Horizon provider and default configuration. Use the release's `composer.lock` when installing dependencies. The dashboard requires a super-admin Laravel web session in every environment.
- P1-02 makes the Linux web build a pull-request check. Build the Stage 0 web bundle with Node.js 22 from `Website/Frontend` using `npm ci`, `npx tsc -b` and `npm run build`.

### Checks

- P1-00 has no web or mobile check because it changes only the backend test setup.
- Optional manual check for the developer in Codex Cloud. From `Website/Backend`, run `php vendor/bin/phpunit --filter TestDatabaseGuardTest` using the environment's PHP runtime. Both cases should pass. They verify that attempts to select `tameer` abort before Laravel can run migrations.
- P1-01, developer on the development server. From the deployed `Website/Backend`, run `php artisan about`. It should display application information without a provider or dependency error.
- P1-01, signed-out user in a private browser window. Open `https://<dev-api-host>/horizon` (or the configured Horizon path). Expect HTTP 403. If Laravel web sessions are available, repeat with a company admin and a super admin. Expect HTTP 403 for the company admin and the dashboard for the super admin. `HorizonAuthorizationTest` exercises all three cases in Cloud.
- P1-02, company admin on the web app. Sign in to the Linux-built release and open a section from the sidebar. Expect the dashboard theme and sidebar to render and the selected section to load.

## Stage 1

### Deploy notes

### Checks

## Stage 2

### Deploy notes

### Checks

## Stage 3

### Deploy notes

### Checks

## Stage 4

### Deploy notes

### Checks

## Stage 5

### Deploy notes

### Checks

## Stage 6

### Deploy notes

### Checks

## Stage 7

### Deploy notes

### Checks
