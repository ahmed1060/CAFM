# Phase 1 development-server testing

The owner runs these checks at each stage gate and records the results in `PHASE-1-LOG.md`. Codex runs automated checks in its Cloud environment.

## Every deploy

The Stage 0 gate will fill in this checklist.

## Stage 0

### Deploy notes

- P1-00 changes the PHPUnit bootstrap only. This task requires no deploy step or production configuration change.

### Checks

- P1-00 has no web or mobile check because it changes only the backend test setup.
- Optional manual check for the developer in Codex Cloud. From `Website/Backend`, run `php vendor/bin/phpunit --filter TestDatabaseGuardTest` using the environment's PHP runtime. Both cases should pass. They verify that attempts to select `tameer` abort before Laravel can run migrations.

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
