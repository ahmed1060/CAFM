# S4: Running-hours PPM: design for review

Status: **done 2026-12-13.** Moez approved Q1–Q5 as recommended (2026-12-13); built as designed (see `WORKLOG.md`). Phase 3 item "operating-hours PPM", brought forward for the V7 visit. Depends on Phase 1 tasks P1-26 (generator and numbering), P1-32 (PPM departments) and P1-18 (who executes); `docs/v2/BRANCHING.md` says: keep the hours logic in its own class beside the generator, and merge P1-26 and P1-32 in before finishing it. Phase 1 is at P1-09 (Stage 1) today, so the parts that touch those tasks are built simply now and marked `V7-TEMP`.

## Goal and how we check it

A machine's PPM falls due by its **running hours**, by the **calendar**, or by **whichever comes first**, counted **per machine** from when that PPM was last done on it. Readings of each machine's hour counter are recorded and kept.

Done when, with tests:

- A plan can say "every 500 running hours", "every 6 months" or "every 500 hours or 1 month, whichever first".
- Each machine on the plan has its own due point (hours and/or date); a reading that reaches it creates the PPM work order for that machine, and so does the daily run when the date is reached.
- Finishing the PPM records the reading and starts the next count for that machine only.
- A reading lower than the last one is refused, except a "meter replaced" reading, which keeps the hours still to run.
- Facility plans and today's generator are not changed: their tests and behaviour stay as they are.
- No existing test gets worse.

## What the code has today (read 2026-12-13)

| Part | Today |
|---|---|
| `ppm_plans` | `frequency` (Daily, Weekly, Monthly, Quarterly, Yearly), `start_date`, `next_due`, `last_completed`: **one due date per plan** |
| `asset_ppm_plan` | Only links an asset to a plan: no per-asset due |
| `ppm:generate-work-orders` (daily 01:00) | Takes active plans with `next_due <= today`, makes one work order per asset, moves `next_due` forward by the frequency **whether or not the work was done** |
| Finishing a PPM (`completeOpenPpm`, web and mobile) | Closes the work order and writes the plan's `last_completed`; no reading |
| Hours, meters, readings | **None** |

The old generator only picks plans that have a `next_due`; a plan scheduled per machine has none, so the old generator never touches it. That is how the two live side by side without editing the generator.

## What plant manuals ask for

Machine manuals state most intervals as "every N operating hours, or at the latest after a period" (8 h or 1 day, 120 h or 1 week, 500 h or 1 month, 3,000 h or 6 months…); some by running hours only; a few by calendar only. Their calendar limits include 3 days, 4 and 6 months, 2, 3, 5 and 20 years, which today's five frequencies can't express. Checks before production, on condition, by counter cycles and first-time-only tasks are not timed PPM and are handled in S6.

## Proposed model (additive)

**Plans** (`ppm_plans`, 2 new columns). A plan with either one set is a **machine-schedule plan**; with both empty it is a classic plan, exactly as today.

| Column | Type | Notes |
|---|---|---|
| `hours_interval` | int unsigned, nullable | Every N running hours |
| `calendar_every` | smallint unsigned, nullable | Every N × `frequency` (the existing column becomes the unit: 6 × Monthly = 6 months, 3 × Daily = 3 days, 5 × Yearly = 5 years) |

The trigger shown on screen comes from these: hours only = **Running hours**; calendar only = **Calendar**; both = **Whichever first**. A machine-schedule plan has no `next_due`; for an hours-only plan `frequency` is still stored (the column is required) and not used.

**Per machine on a plan** (`asset_ppm_plan`, 4 new columns):

| Column | Type | Notes |
|---|---|---|
| `last_done_at` | date, nullable | When this PPM was last done on this machine |
| `last_done_hours` | decimal(12,1), nullable | The counter then |
| `due_hours` | decimal(12,1), nullable | `last_done_hours + hours_interval` |
| `due_date` | date, nullable | `last_done_at + calendar_every × frequency` |

**Readings** (new table `asset_meter_readings`): `asset_id` (the machine), `reading` decimal(12,1), `read_at`, `source` (1 entered, 2 at PPM finish, 3 imported, 4 meter replaced), `work_order_id` (nullable), `recorded_by`, `note`. A unit or component has no counter of its own: it uses its machine's.

**The hours class** (`App\Services\Industrial\RunningHoursSchedule`, beside the generator, not inside it): after every reading, and in a daily run (`ppm:generate-running-hours`, 01:15), it creates the work order for each machine whose `due_hours` or `due_date` is reached, **one open work order per plan and machine at a time**; the work order carries its checklists' tasks as today. On finishing, the counter resets for that machine. **V7-TEMP(P1-26):** numbering and creation as the generator does today; **V7-TEMP(P1-32):** the work order's department as today.

**Endpoints:** `GET/POST /assets/{id}/meter-readings`, `POST /meter-readings/round` (several machines at once, for S5's line round); the plan endpoints take `hours_interval` and `calendar_every`; the asset's PPM list shows each plan's due hours and date.

## Questions for Moez (answered: all as recommended)

| # | Question | Recommendation |
|---|---|---|
| **Q1** | **Where does the count start?** | **From when the PPM was last done on that machine** (its reading and date at finishing). This is how the manuals mean "every 500 operating hours". The other way, a fixed series (500, 1,000, 1,500 h whenever the work was done), lets a late job shorten the next interval |
| **Q2** | **Who records readings, and how?** | Staff (super admin, admin, site manager, supervisor) and technicians at the machine's site, on the web: one machine at a time, and a **line round** (S5: every machine of a line on one screen). Also at PPM finish (Q4), and from Excel (S6). A new permission `asset_meters.record`, added by migration to those five roles, so it can be changed on the Roles screen. Readings from the HMI or sensors come later |
| **Q3** | **When is the work order created?** | As soon as a reading reaches the due hours, and in the daily run for the date limit; whichever comes first. **One open work order per plan and machine**: no new one while the last is not finished. The screens (S5) also show "due soon" (90% of the interval) and an estimated due date from the machine's average hours a day; for display only |
| **Q4** | **The reading when a PPM is finished** | On the web, **Finish PPM** asks for the current counter for a machine-schedule plan (filled with the last reading; required). The mobile app doesn't send one yet: until Arafa adds the field, the next count starts from the last reading on record, and the machine's history shows that no reading came with that finish (V7-TEMP, mobile handoff in WORKLOG) |
| **Q5** | **Calendar limits and the starting point** | Industrial plans get "every N days / weeks / months / years" (`calendar_every` × the existing frequency), which covers every interval in the manuals; **facility plans stay exactly as today**. For a machine already running, the template gives its **last done date and hours** per plan (from the plant's records); if empty, the count starts at its first reading and that day |

## Not in S4

- Counters by cycles or cans: hours only for now.
- Condition-based tasks, checks before production, first-time-only tasks: mapped in S6.
- Reading the counter from the HMI, Krones' Connected Line or sensors: later, after the client confirms what its machines can export.

## As built (2026-12-13)

- `RunningHoursSchedule` holds every rule; `PpmPlanScheduleObserver` keeps a machine-schedule plan's `next_due` empty and works the due points out again when its intervals change; the S2 work-order observer (V7-TEMP(P1-25)) starts the next count when a PPM is closed.
- A machine newly added to a plan starts its count lazily: at its next reading, the daily run, or when its readings are opened.
- **Since 2026-12-23:** a machine PPM is made only for a site that is Active or Under maintenance and not archived, as the classic generator does (P1-27). The count goes on meanwhile, so what is due is made by the first run or reading after the site works again. The order is made by `WorkOrderService::createPpm()`, so it gets the "created" history row and the system log entry too.
- A work order needs a creator: like the classic generator, nothing is created on a database with no user.
- A reading may not be dated before the machine's last one.
- `GET /assets/{id}/meter-readings` returns each plan's due hours and date, hours left, and its open PPM, for S5's screens.
- Web: Finish PPM asks for the counter when the plan has an hours interval (filled with the last reading, required) and records it before finishing. Readings screens, the line round and the plan form's trigger are S5.
