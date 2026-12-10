# Running Phase 1 with Codex

This guide is for the owner (Arafa / Ahmed Hossam). It explains how to connect Codex so that, when you ask it to start Phase 1, it has everything agreed in the review.

What Codex will read: `AGENTS.md` at the repository root, which Codex loads automatically. It sends Codex to `docs/v2/DECISIONS.md`, `docs/v2/PHASE-1.md`, `docs/v2/PHASE-1-LOG.md`, `docs/v2/test-baseline.md` and the findings in `docs/review/`.

## 1. Branches (once)

The branch model and merge order are in `docs/v2/BRANCHING.md`: Phase 1 (`v2-phase1`, you with Codex) merges into `main` **first**, and Phase 2 (Moez's `v7-industrial`) merges **after**.

1. **Done 10 Dec:** the review branch was merged into `main` ([ahmed1060/CAFM#1](https://github.com/ahmed1060/CAFM/pull/1)).
2. **Done 10 Dec:** `v2-phase1` was created from that `main`. In Codex, every task runs on **`v2-phase1`**, and each task's pull request goes into `v2-phase1`.
3. Ask Moez to merge that `main` into `v7-industrial`, so both branches start from the same plan, roles and tests.
4. During Phase 1, merge `main` into `v2-phase1` whenever `main` changes, and never merge `v7-industrial` into it. At the end, open a pull request `v2-phase1` → `main` for Moez to review.

## 2. The Codex environment

### Codex cloud

**Setup script.** Paste this into the environment's **Setup script** box. It runs as root with internet access before each new container, so everything is installed here. It was rehearsed on a fresh checkout of `v2-phase1` on 10 Dec (Ubuntu 24.04): it finished in about 2 minutes, left the working tree unchanged, and the backend suite then gave the expected baseline (122 tests, 16 failures, 7 errors, 1 skipped).

```bash
set -e
export DEBIAN_FRONTEND=noninteractive
apt-get update

# PHP 8.2 (production runs 8.2) with the extensions the app needs
if ! php -v 2>/dev/null | grep -q "PHP 8.2"; then
  apt-get install -y software-properties-common
  add-apt-repository -y ppa:ondrej/php
  apt-get update
  apt-get install -y php8.2-cli php8.2-mysql php8.2-mbstring php8.2-xml php8.2-curl php8.2-zip php8.2-gd php8.2-intl php8.2-bcmath php8.2-imagick php8.2-redis
  update-alternatives --set php /usr/bin/php8.2
  ln -sf /usr/bin/php8.2 /usr/local/bin/php
fi
php -v | grep -q "PHP 8.2" || { echo "ERROR: php is not 8.2"; exit 1; }
command -v composer >/dev/null || (curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer)

# MySQL 8.0 and the test database
apt-get install -y mysql-server
service mysql start
mysql -e "CREATE DATABASE IF NOT EXISTS tameer_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER IF NOT EXISTS 'cafm'@'127.0.0.1' IDENTIFIED BY 'cafm'; GRANT ALL ON tameer_test.* TO 'cafm'@'127.0.0.1'; FLUSH PRIVILEGES;"

# Backend
cd Website/Backend
# composer.lock pins two nette releases withdrawn upstream (DEP-04, fixed in P1-01).
# If they can't be downloaded, install the next patch releases and leave composer.lock unchanged.
composer install --no-interaction --no-scripts || { composer update nette/utils nette/schema --no-interaction --no-scripts; git checkout -- composer.lock; }
# Horizon's files are gitignored but registered in config (BE-01, fixed in P1-01): use Horizon's own stubs locally.
[ -f app/Providers/HorizonServiceProvider.php ] || cp vendor/laravel/horizon/stubs/HorizonServiceProvider.stub app/Providers/HorizonServiceProvider.php
[ -f config/horizon.php ] || cp vendor/laravel/horizon/config/horizon.php config/horizon.php
php artisan package:discover
[ -f .env ] || cp .env.example .env
php artisan key:generate --force

# Frontend
cd ../Frontend
npm ci
```

**Maintenance script.** If the environment has a **Maintenance script** box (it runs when a cached container is reused), put this in it:

```bash
service mysql start
```

**Environment variables** (not secrets; secrets aren't available while the agent works). `phpunit.xml` uses root with an empty password, and environment variables override it:

```text
DB_USERNAME=cafm
DB_PASSWORD=cafm
```

**Agent internet access:** turn it **On** with the **common dependencies** allowlist, and allow only `GET`, `HEAD` and `OPTIONS` requests. Most tasks don't need it, but some do: P1-15 updates packages, and P1-36 adds Vitest. If a task fails to download something, add the domain named in the error.

**Notes:**
- **PHP version:** if the environment settings let you choose a PHP version, choose **8.2**. The script stops with "ERROR: php is not 8.2" if it can't make `php` point to 8.2.
- **Two known problems the script works around until P1-01 fixes them:** Horizon's files are missing from git (BE-01), so the script copies Horizon's own stubs (both paths are gitignored); and `composer.lock` pins two withdrawn `nette` releases (DEP-04), so if they can't be downloaded, the script installs the next patch releases without changing `composer.lock`.
- **MySQL in a new task:** if MySQL isn't running when a task starts, the agent runs `service mysql start` (also written in `AGENTS.md`).
- **Flutter:** Codex cloud has no Flutter SDK. For mobile tasks, Codex changes the code, notes "Flutter tests not run" in the log, and the change is checked at the stage's dev-server test (or you run `flutter analyze` and `flutter test` yourself).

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

## 3. Step by step in Codex (first time)

Codex cloud is at **chatgpt.com/codex** and needs a ChatGPT plan that includes Codex. Button names may differ slightly from these steps.

1. **Connect GitHub.** Open Codex and choose to connect GitHub. On GitHub, install the Codex connector app and give it access to **`ahmed1060/CAFM`** only.
2. **Create the environment.** Open Codex **Settings → Environments → Create environment**:
   - repository: `ahmed1060/CAFM`; name: `CAFM v2`
   - **Setup script:** the script from section 2
   - **Maintenance script** (if offered): `service mysql start`
   - **Environment variables:** `DB_USERNAME=cafm` and `DB_PASSWORD=cafm`
   - **Agent internet access:** On, common dependencies, `GET`/`HEAD`/`OPTIONS` only
   - PHP version **8.2** and Node **22**, if the settings offer a choice
   - Save.
3. **Start the first task.** On the Codex home page, choose the `CAFM v2` environment and the branch **`v2-phase1`**, paste the first prompt from section 4, and press **Code** (not Ask).
4. **Check the setup.** Open the task's logs. The setup script runs first and must end without errors. If it stops, send the error to Claude or fix the script in the environment settings and start the task again.
5. **Review the result.** When Codex finishes, read its summary, the diff and the test output. The backend suite must show no failure that isn't in `docs/v2/test-baseline.md`. If Codex asks a question, answer it in the same task, and also write the answer in `docs/v2/DECISIONS.md`.
6. **Create the pull request.** Press **Create PR**. On GitHub, check that the base branch is **`v2-phase1`** (change it if not), review and **merge it**.
7. **Start the next task only after merging.** Every Codex task starts from `v2-phase1` as it is on GitHub, so an unmerged pull request is invisible to the next task. Start a new task on `v2-phase1` with the "next task" prompt from section 4.
8. **At the end of a stage,** Codex writes "Stage N ready for the dev-server test" and stops. Deploy and test as described in section 2 ("Testing on the development server"). Record problems in `PHASE-1-LOG.md`, or "Stage N passed" when everything passes, by editing the file on GitHub and committing directly to `v2-phase1`. Then use the matching prompt from section 4.

Before the first task:

- [ ] Optional: give Codex the live copies of `HorizonServiceProvider.php` and `config/horizon.php` taken on 29 Nov (P1-01). Otherwise it uses Horizon's stubs, with access for super admins only.
- [ ] Keep `docs/v2/DECISIONS.md` as the place where new decisions are written.

## 4. What to type in Codex

Codex reads `AGENTS.md` by itself in every task, so after the first task the prompts can be short. **Do one Phase 1 task per Codex task.**

**First task:**

```text
You are implementing Phase 1 of the CAFM V2 plan on branch v2-phase1.
Read AGENTS.md completely, then docs/v2/DECISIONS.md, docs/v2/PHASE-1.md, docs/v2/PHASE-1-LOG.md and docs/v2/test-baseline.md.
In this Codex task, do only task P1-00 (decision P7: develop and test in this cloud environment; you never deploy anything), following the working loop in AGENTS.md, then stop and summarise.
Read every finding a task closes in docs/review/ before changing code, add the tests first, keep the backend suite free of new failures against docs/v2/test-baseline.md, and add the task's manual checks to docs/v2/DEV-SERVER-TEST.md.
Never touch servers, production, the vendor's repository or the v7-industrial branch (Moez's Phase 2 branch). Never re-decide anything in docs/v2/DECISIONS.md.
Stop and write your question in docs/v2/PHASE-1-LOG.md under "Questions for the owner" whenever AGENTS.md says to stop and ask.
```

**Next task** (after merging the previous pull request):

```text
Do the next open Phase 1 task from docs/v2/PHASE-1.md (the lowest-numbered one whose dependencies are done), following AGENTS.md. Do only that one task in this Codex task. If it is the last task of its stage, also do the stage gate and stop.
```

**A specific task:**

```text
Do task P1-xx from docs/v2/PHASE-1.md, following AGENTS.md. Do only that task.
```

**After a stage test found problems** (written in the log):

```text
Fix the Stage N problems recorded under "Dev-server test results" in docs/v2/PHASE-1-LOG.md, following AGENTS.md: one commit per problem, each with a test. Then update the "Fixed in" column.
```

**After a stage passed** (written in the log):

```text
Stage N passed (it is in docs/v2/PHASE-1-LOG.md under "Stage sign-off"). Do the first open task of Stage N+1, following AGENTS.md. Do only that one task.
```

**To check progress** (use **Ask**, not Code):

```text
Summarise docs/v2/PHASE-1-LOG.md: tasks done, task in progress, open questions for me, stage sign-offs and the current test baseline.
```
