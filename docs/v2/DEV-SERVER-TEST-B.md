# Phase 1, Track B: development-server checks

Manual checks and deploy notes for Track B work on `phase1-moez`, under the same stage headings as `DEV-SERVER-TEST.md`. They run at the gate after `phase1-moez` is merged into `v2-phase1` (`PHASE-1-TRACK-B.md`, section 4). Arafa copies them into `DEV-SERVER-TEST.md` at the end merge. Use placeholders such as `<dev-api-host>`, never real hosts, IPs or passwords.

## Stage 1

### Deploy notes

- P1-15 updates `Website/Backend/composer.lock` (Laravel 10.50.5, PhpSpreadsheet 5.13.0, Symfony 6.4.5x, Guzzle 7.18, phpseclib 3.0.59, league/commonmark 2.10.12 and their dependencies) and `Website/Frontend/package-lock.json` (axios 1.22, React Router 7.18.7, zod 4.6.7, vite 7.3.8). Install from the lock files as in "Every deploy": `composer install --no-dev --no-interaction` and `npm ci`, then rebuild the caches and restart the workers and Reverb. No migration, no new environment variable.

### Checks

- P1-15, super admin on web. Sign in, open the dashboard and move through the sidebar items. Expect every link to open its page. Open a list with an export (for example Open PPMs), export it and expect the Excel file to download and open.
- P1-15, admin on web. Import one filled template (for example the asset template with two test rows). Expect the import to finish with the same result as before the deploy. This exercises the updated PhpSpreadsheet.
- P1-15, any role on web. Edit and save a record (for example a test asset). Expect the success message and the saved values on reopening, and an error message when a required field is left empty. This exercises the updated axios.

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
