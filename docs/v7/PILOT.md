# Pilot machine (step 5.2)

Status: **machine chosen by Moez, 2026-12-25: the can seamer of the canning line.** Rehearsed on a local copy the same day. Not on the development server yet, and nothing at the plant.

## Goal and how we check it

One machine runs the whole cycle with the plant's own people: a counter reading, the PPM opens by itself, the technician does it and finishes it, the count starts again. When it works, the other machines follow the same way.

Done when, over four weeks:

- Every PPM of the machine opened at its hours or its date, whichever came first, and only once.
- Every finished PPM has a counter reading.
- Nobody kept a second list on paper or in Excel.

## Why this machine

A manageable number of tasks, and most of them are "hours or a period, whichever first", which is the part of the system that is new. The filler has more than twice the tasks; the compressor's are mostly by date. The development plan names it as the first candidate too.

## What is loaded (local copy)

7 plans with 25 tasks, all active, with a department and a "Due within (days)":

| Plan | Tasks | Due within |
|---|---|---|
| 1 day | 4 | 1 day |
| 8 h or 1 day | 4 | 1 day |
| 120 h or 1 week | 6 | 1 day |
| 500 h or 1 month | 6 | 2 days |
| 3,000 h or 6 months | 1 | 12 days |
| 6,000 h or 1 year | 3 | 25 days |
| 30,000 h or 5 years | 1 | 36 days |

The other 11 tasks of the manual have no period: 4 are "before starting production", 7 are "as required". They get no plan (S6, Q4).

## The pilot decisions

| Decision | State |
|---|---|
| The machine | **Can seamer** (Moez, 25 Dec 2026) |
| Which counter | The machine's **operating hours**: the manual counts every interval in them. The plant confirms where it reads them |
| Where a count starts, and starts again | Built (S4, Q1 and Q5): from the last time the PPM was done; after that, from each finish |
| Time to do the work after it is due | Built: "Due within (days)" on each plan, as in the table above |
| Several limits missed | Built: one open PPM per plan and machine, never a second one |
| Who enters and corrects readings | Built (S4, Q2): staff and the site's technicians enter them; only staff record a replaced counter |
| How machine data is read | By hand for the pilot. Reading the machine directly comes later, when the plant says what it can export |
| Job permits and their approver | Not part of the pilot. The plant's own permit goes on as it is |

**The 500 h check of the pneumatic system.** The manual disagrees with itself on the period, not on the hours: the heading of its section says 3 months; the table of activities and the task's own card say one month, as the other 500 h sections do. **Decided by Moez, 25 Dec 2026: one month**, the stricter one; the plant is asked to confirm it. Nothing changes in the data: the check is already in the "500 h or 1 month" plan. Every other Krones machine with a 500 h pneumatic check has it at one month too. The plans at "500 h or 3 months" on other machines hold other tasks and stay as they are.

## Rehearsal, 2026-12-25 (local copy, 14 checks, all passed)

The first reading starts the counts and opens nothing; the 8 h PPM opens at 8 h; more readings and the daily run make no second one; an idle machine gets its PPM by date; 120 h reached before the week opens one PPM, and the week passing adds none; a finish starts the count from the reading given; a lower reading is refused.

**Learned:** a count with no "last done" starts from the plan's **start date**. With an old start date, the short PPMs open on the first day. So on the day the pilot starts, give each plan its last done date and hours, or set the start date to that day.

## Before it starts

| From the plant | Why |
|---|---|
| The counter's reading today, and where it is read | The count |
| When each of the 7 PPMs was last done, date and hours | Otherwise every count starts on day one |
| Hours the machine runs a day, and who takes the reading | At three shifts, the 8 h check needs a reading every shift |
| The technicians' names, and one supervisor | Accounts and assignment |
| Stock of the parts this machine uses most | The parts screen; the warehouse comes later (5.1) |

| From us | When |
|---|---|
| Phase 1 closed and one version on the development server | Steps 2 and 3 |
| The machine loaded there and the same rehearsal run again, web and phone | After step 3 |
| The machine's QR label printed | Before the visit |
