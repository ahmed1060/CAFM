# S5: Web screens for machines and running hours

Status: **done 2026-12-13.** No open questions: the screens follow decisions already taken in S1–S4. The choices made while building them are listed below so they can be changed.

## What was built

| Screen | Where | Who | What it shows / does |
|---|---|---|---|
| **Running hours** card | Asset details, industrial assets only (under the industrial card) | Everyone who sees the asset; recording needs `asset_meters.record` | The counter now, last read, average hours a day (last 30 days); **Record reading** (staff may tick "the counter was replaced", with a reason); every machine-schedule plan of the machine and its units and components: interval, last done, next due (hours and/or date), a progress bar coloured OK / Due soon / Due, hours left and an estimated date, the open PPM; the last readings (5, "show all" up to 50). A unit or component shows its machine's counter, with a link to the machine |
| **Line dashboard** | `/production-lines/:id`, linked from the site's Production lines card and from the machine's Line value | `assets.view_list` | Totals (machines, PPM due, due soon, under maintenance, open PPMs, open requests); the machines in line order with status, counter, the most urgent PPM (progress, hours left, estimated date) and open work |
| **Readings round** | Button on the line dashboard | `asset_meters.record` | An input on every machine; one Save for all; each machine's result on its row (saved, or the reason it was refused, such as a reading lower than the last); empty rows are skipped |
| **PPM trigger** | PPM plan form, Schedule card | As the plan form | Calendar (one date for the plan, as before) / Running hours / Calendar per machine / Whichever first; hours interval; calendar limit "every N" in the unit of the frequency chosen above |

## Backend added for the screens

- `GET /production-lines/{id}/status` (`LineStatusController`, `assets.view_list` or `asset_meters.record`, site checked): the line, its machines with counter, average hours a day, most urgent PPM and open work counts, and the totals.
- Each plan row (`RunningHoursSchedule::describe()`, used by the line and by `GET /assets/{id}/meter-readings`) now carries `progress` (1 or more = due), `state` (`due`, `due_soon` from 90%, `ok`, `not_started`) and `estimated_due_date` (by hours at the last 30 days' pace, never after the calendar limit; display only).
- A count that starts from a reading takes that reading's date as "last done" when the plan has no start date (S4 Q5).
- The plan form sends its Start Date as `next_due`; on a machine-schedule plan the observer stores it as `start_date` and keeps `next_due` empty.

## Choices made (can be changed)

- "Due soon" is 90% of the interval (hours or calendar, whichever is further along).
- The estimated date uses the last 30 days of readings and needs two readings a day apart; otherwise only the calendar date shows.
- The line dashboard lists every asset on the line (machines carry the line; units and components count under their machine).
- No sidebar entry: lines are reached from the site and from the machine. A sidebar item can be added if the plant team wants one.

## Not in S5

- The mobile screens (Arafa: S2 and S4 mobile parts in `WORKLOG.md`).
- Choosing a unit or component for a spare part in the web form (S3 note).
- Speed: the line endpoint runs about 190 queries for 23 machines (0.3 s on the local copy); worth batching if lines grow.
