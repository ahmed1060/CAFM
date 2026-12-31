# Audit log (step 5.3, decision P8): scope and what was built

The scope was written on 26 Dec 2026 and its six decisions were taken by Moez the same day. Built on `facility-version` from 31 Dec 2026, before the warehouse (P18), then taken into `facility-industrial`.

| Part | State |
|---|---|
| 1 One way to write a line, saved with the change, never edited, the coverage check | Built |
| 2 Sign-in, users, roles, permissions | Built |
| 3 The other areas | Built. Stock, catalog and meter readings are in Industrial only and get theirs there |
| 4 The screen, the filters, the Excel export, the permission | Built |
| 5 History on the records, the three cards, the alerts, the retention | Built |

## For whoever builds the next feature

- **A new model:** add `use Audited;`. That's all: adding, changing, deleting and changing its links each leave a line. `AuditCoverageTest` fails for a model with neither the trait nor a written reason.
- **A change with a better name than "Changed"** (closed, approved): write it with `SystemLogService::recordForSubject` and leave the event out of `auditedEvents()`.
- **A mass update** (`Model::query()->update([...])`) fires no model events. Update each record, or write one line for all.
- **Every backend test checks this.** `Tests\Concerns\ChecksAuditLog` fails any test whose request changed a table and left no line. Its short lists of exceptions carry their reasons.
- **A new field** reads well on the screen after it has a word in `lang/{en,ar}/audit.php` (`fields`) and, if it holds a number, an entry in `AuditReader` (which record or which list it means). Without them the screen shows the field's name in plain English.
- **Passwords, codes, tokens and keys** are left out by name in `AuditTrail`. A password change leaves a line that says only that it changed.
- **A page that shows one record** can show its history with one line: `<RecordHistory record="Asset" id={id} />`.
- **Old lines:** `system-logs:archive` runs on the first of each month and moves lines older than `AUDIT_KEEP_MONTHS` (12) to `AUDIT_ARCHIVE_PATH` (`storage/app/audit-archive`), one compressed file with one line of JSON a row. Nothing deletes these files, and the nightly backup of the uploads takes them too. To read one: `zcat file | grep …`.
- **Alerts** are in `AuditAlerts`: the three of decision A4, to the other super admins. Think twice before adding a fourth.
- A background job acts for the person whose request started it. A scheduled one is "System", with its name.

## Goal and how we check it

Anyone with the right to ask can find out **who** did **what**, **when**, **where**, and **what it was before**, for every change in the system, without a developer.

Done when, with tests:

- Every address of the API that changes something (164 on 26 Dec 2026) leaves a line in the log, or is on a short written list of exceptions with the reason. A test calls them all, so a new feature that forgets its line fails the build.
- A line and its change are saved together: neither can exist without the other.
- No line can be edited or deleted from the system.
- Passwords, codes, tokens and keys never reach the log.
- A user sees only the lines of the companies and sites they may open.
- An admin finds "who changed this user's role last month" on a screen in under a minute, and can export the answer.

## What the system has today (read 2026-12-26)

There is a good base, `system_logs`: the action, the record, who, the values before and after, the site, the company, the IP address, the device and the time.

| Area | Logged today |
|---|---|
| Work orders, corrective and PPM: every step, hold, SLA, tasks, photos, parts | **Yes** |
| Assets: added, changed, deleted, imported | **Yes** |
| Sites: archived, restored, deleted, imported, Industrial settings | **Yes** |
| Stock of spare parts | **Yes**, in its own table that is never edited (`spare_part_movements`, IC-17) |
| Sign in, wrong password, sign out, password changed or reset, two-step code | **No** |
| Users: added, changed, suspended, deleted, role, sites and departments given | **No** |
| Permissions of a role | **No** |
| Companies, and a site's own details | **No** |
| Departments, categories, buildings, floors, units, zones, lines | **No** |
| PPM plans, checklists and their tasks | **No** |
| SLA rules, settings | **No** |
| Incidents, work permits | **No** |
| Parts catalog, suppliers, meter readings | **No** (a reading keeps who and when on itself) |

Other findings:

1. **There is no screen.** The API has a list (`GET /system-logs`), and nothing on the web or the app calls it.
2. **Whoever gets the right to see it sees every company.** Only the super admin has `view system logs` to start with, but it is on the Roles screen like any other permission, and the list doesn't look at the reader's company or sites. Tried on a local copy, 26 Dec: an admin given the permission got another company's line. **Until this is fixed (part 1 below), don't give that permission to any role.**
3. **A line can be lost.** It is written by a background job after the change. If the job fails, the change stays and its line doesn't.
4. **Lines can be changed or deleted** by code; nothing stops it.
5. **Notifications fill it.** On the local copy they are the most frequent line (22 of 73). They aren't changes anyone made.

## What we build

Everything stays on `system_logs`. No second log.

**1. One way to write a line.** A small piece added to a model (`Audited`) writes a line when a record is added, changed or deleted, with the values before and after of the fields that changed. A new module gets its log by adding one line to its model. The work order lines stay as they are: they say more than "changed".

**2. Sign-in and access.** Signed in, failed sign-in, signed out, password changed or reset, signed out everywhere, account deleted, user suspended or activated, role changed, sites or departments given or taken, permissions of a role changed (which were added, which removed).

**3. Saved with the change.** The line is written in the same database transaction, not by a job. The cost is one small insert per change.

**4. Never edited.** The model refuses an update or a delete, as the stock history does. Only the retention job (decision A3) removes old lines, and it logs that it did.

**5. The screen: "Activity log".** On the web. Filters: person, area, action, record, site, company, dates. A row opens the values before and after, with the names people know ("Priority: Low → High"), not column names and numbers. English and Arabic. Export to Excel, and the export itself leaves a line.

**6. History on the record.** A "History" part on the pages of an asset, a PPM plan, a user, a site and a role, reading the same log. This answers most questions where they come up.

**7. The three "Recent activity" cards** (P8) keep their places and their scope, and read the same names. Notifications are left out of them.

**8. Alerts for the few things that can't wait** (decision A4).

## Not in this step

- The "Audit Trail" card on the corrective request stays as it is (owner, 15 Dec).
- Who only **looked** at a record. Exports are logged, because data leaves the system with them.
- Watching the servers (disk, memory, uptime). Failed background jobs already raise an alert.
- Lines for changes made before this step: they were never recorded and can't be made up. **So the log starts on the day this is released.**

## Decisions (Moez, 26 Dec 2026)

| # | Question | Recommendation |
|---|---|---|
| **A1** | Who sees the log? | A permission on the Roles screen. Super admin to start with; you give it to an admin or a site manager when you want. They see only their own company and sites. Sign-in lines stay with the super admin. **Decided by Moez, 26 Dec 2026: the super admin only** |
| **A2** | Do notifications stay in the log? | They stay stored, because the work order's card shows them, and are hidden on the new screen unless asked for. **Agreed by Moez, 26 Dec 2026** |
| **A3** | How long do we keep lines? | Two years in the system, then moved to a file kept with the backups. To be checked against what clients' contracts ask for. **Decided by Moez, 26 Dec 2026: one year in the system, as long as nothing is ever deleted.** So older lines move to a file that is kept for good, outside the backups that are overwritten, and a line leaves the table only after its file was written and read back. The period is a setting |
| **A4** | What raises an alert? | Three things, to the super admin: a role's permissions changed, someone was made super admin or admin, and an account was locked after wrong passwords. More alerts than that stop being read. **Agreed by Moez, 26 Dec 2026** |
| **A5** | Does a client see their own log? | Not now. The data allows it later with a permission. **Agreed by Moez, 26 Dec 2026** |
| **A6** | Do background changes get a line? | Yes, as "System", with the name of the job (for example a hold that ended by itself). **Agreed by Moez, 26 Dec 2026** |

## Work, in order

Each is its own pull request with its tests.

1. The list shows only the reader's companies and sites. Lines saved with the change, never edited, and the test that calls every address (it starts with a list of what is missing, and the list gets shorter).
2. Sign-in, users, roles and permissions: the part an auditor asks about first.
3. The other areas in the table above.
4. The screen, the filters, the export and the permission.
5. History on the records, the three cards, the alerts, the retention.

**Going back.** Parts 1 to 3 only add lines. Parts 4 and 5 are screens. The one change to the table is an index or two for the filters.
