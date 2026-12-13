# Running Phase 1 with Codex

This guide is for the owner (Arafa / Ahmed Hossam). It explains how to connect Codex so that, when you ask it to start Phase 1, it has everything agreed in the review.

What Codex will read: `AGENTS.md` at the repository root, which Codex loads automatically. It sends Codex to `docs/v2/DECISIONS.md`, `docs/v2/PHASE-1.md`, `docs/v2/PHASE-1-LOG.md`, `docs/v2/test-baseline.md` and the findings in `docs/review/`.

## 1. Branches (once)

The branch model and merge order are in `docs/v2/BRANCHING.md`: Phase 1 (`v2-phase1`, you with Codex) merges into `main` **first**, and Phase 2 (Moez's `v7-industrial`) merges **after**.

1. Open a pull request from `claude/serene-clarke-kgbolo` into `main` and merge it. It merges cleanly with today's `main` (checked 10 Dec). It contains the review documents, `AGENTS.md`, `docs/v2/`, the final report, and three small code changes:
   - the seeded role lists aligned with production (`app/Enums/PermissionEnum.php`)
   - two tests adjusted to match (`UserListingTest`, `OpenPpmBulkActionTest`)
2. Create `v2-phase1` from that `main` and push it. In Codex, connect the repository and choose **`v2-phase1`** as the branch. Each task's pull request goes into `v2-phase1`.
3. Ask Moez to merge that `main` into `v7-industrial`, so both branches start from the same plan, roles and tests.
4. During Phase 1, merge `main` into `v2-phase1` whenever `main` changes, and never merge `v7-industrial` into it. At the end, open a pull request `v2-phase1` → `main` for Moez to review.

## 2. The Codex environment

### Codex cloud

Set this as the environment's **setup script**. It runs with internet access, while the agent phase may run without it, so everything is installed here. Run as root, and adjust package names if your Codex image differs. Check the result with `php -v`, `composer -V`, `mysql --version` and `node -v`.

```bash
set -e
apt-get update
if ! php -v 2>/dev/null | grep -q "PHP 8.2"; then
  apt-get install -y software-properties-common
  add-apt-repository -y ppa:ondrej/php
  apt-get update
  apt-get install -y php8.2-cli php8.2-mysql php8.2-mbstring php8.2-xml php8.2-curl php8.2-zip php8.2-gd php8.2-intl php8.2-bcmath php8.2-imagick php8.2-redis
fi
command -v composer >/dev/null || (curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer)
apt-get install -y mysql-server
service mysql start
mysql -e "CREATE DATABASE IF NOT EXISTS tameer_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER IF NOT EXISTS 'cafm'@'127.0.0.1' IDENTIFIED BY 'cafm'; GRANT ALL ON tameer_test.* TO 'cafm'@'127.0.0.1'; FLUSH PRIVILEGES;"
cd Website/Backend
composer install --no-interaction
cp -n .env.example .env
php artisan key:generate
cd ../Frontend
npm ci
```

Set these **environment variables** in the Codex environment. `phpunit.xml` uses root with an empty password, and environment variables override it:

```text
DB_USERNAME=cafm
DB_PASSWORD=cafm
```

**Notes:**
- **MySQL in a new task:** if MySQL isn't running when a task starts, the agent runs `service mysql start` (this is also written in `AGENTS.md`).
- **Horizon files:** if `app/Providers/HorizonServiceProvider.php` is missing, the app can't boot until task P1-01 commits it. For P1-00, Codex may copy Horizon's stubs locally without committing them: `vendor/laravel/horizon/stubs/HorizonServiceProvider.stub` and `vendor/laravel/horizon/config/horizon.php`.
- **Flutter:** mobile tasks need the Flutter SDK. If the environment has none, Codex makes the code change, notes "Flutter tests not run" in the log, and you run `flutter analyze` and `flutter test` locally.

### Testing on the development server (end of each stage)

Phase 1 is developed and tested in Codex cloud (decision P7), and Codex runs the automated tests on every task. Phase 1 has eight stages, and **each one ends with a gate** where you test on the development server:

1. Codex finishes the stage, completes that stage's section of `docs/v2/DEV-SERVER-TEST.md` (deploy notes and checks), writes "Stage N ready for the dev-server test" in `PHASE-1-LOG.md`, and stops.
2. You run "Every deploy" (backup first, deploy `v2-phase1`, migrations, cache and worker restarts, web build, rollback plan), then the stage's deploy notes, its checks and the smoke test per role.
3. You record problems under "Dev-server test results" in the log, and Codex fixes them as `Stage N fix: ...`, each with a test.
4. When everything passes, you write "Stage N passed" under "Stage sign-off", and Codex moves on to the next stage.

Stage 4 (departments) changes existing data, so its backup matters most. At the end, P1-43 runs a full regression and rehearses the whole upgrade from your first backup. The mobile app's internal build (debug, or `--dart-define=TAMEER_INTERNAL_ANDROID=true`) already points to the development server.

**Optional, to run tests on your own computer:** MySQL in Docker is one command. Then run `DB_PORT=3307 DB_PASSWORD=root php vendor/bin/phpunit` from `Website/Backend` (needs PHP 8.2 with `imagick`).

```bash
docker run -d --name cafm-mysql -e MYSQL_ROOT_PASSWORD=root -e MYSQL_DATABASE=tameer_test -p 127.0.0.1:3307:3306 mysql:8.0.46
```

## 3. Before the first task (owner)

- [ ] Branch set up (step 1).
- [ ] Optional: give Codex the live copies of `HorizonServiceProvider.php` and `config/horizon.php` taken on 29 Nov (P1-01). Otherwise it uses Horizon's stubs, with access for super admins only.
- [ ] Keep `docs/v2/DECISIONS.md` as the place where new decisions are written. When you answer one of Codex's questions, add the answer there.

## 4. What to type in Codex

**To start Phase 1** (first message, in a Codex cloud task on `v2-phase1`):

```text
You are implementing Phase 1 of the CAFM V2 plan on branch v2-phase1.
Read AGENTS.md completely, then docs/v2/DECISIONS.md, docs/v2/PHASE-1.md, docs/v2/PHASE-1-LOG.md and docs/v2/test-baseline.md.
Follow the working loop in AGENTS.md. Start with task P1-00 (decision P7: develop and test in this cloud environment; you never deploy anything), then continue in order (P1-01, P1-02, ...), one task per pull request into v2-phase1.
For each task, read every finding it closes in docs/review/ before changing code, add the tests first, keep the backend suite free of new failures against docs/v2/test-baseline.md, and add the task's manual checks to docs/v2/DEV-SERVER-TEST.md.
Never touch servers, production, the vendor's repository or the v7-industrial branch (Moez's Phase 2 branch). Never re-decide anything in docs/v2/DECISIONS.md.
Follow docs/v2/BRANCHING.md: merge main into v2-phase1 when main changes, never merge v7-industrial into it, and don't merge into main before the Phase 1 exit gate.
At the end of each stage, do its stage gate from docs/v2/PHASE-1.md and stop until I write "Stage N passed" in docs/v2/PHASE-1-LOG.md.
Stop and write your question in docs/v2/PHASE-1-LOG.md under "Questions for the owner" whenever AGENTS.md says to stop and ask.
```

**For a single task later:**

```text
Do task P1-xx from docs/v2/PHASE-1.md, following AGENTS.md. Update docs/v2/PHASE-1-LOG.md and tick the closed findings when done.
```

**To check progress:**

```text
Summarise docs/v2/PHASE-1-LOG.md: tasks done, task in progress, open questions for me, and the current test baseline.
```
