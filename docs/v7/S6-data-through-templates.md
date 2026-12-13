# S6: Plant data through the system's templates: design for review

Status: **draft, waiting for Moez's answers to Q1–Q6.** Two parts: (1) the system's Excel templates learn the S1 and S4 fields (code, on this branch); (2) the plant's data is filled into those templates from the System Data Pack and loaded in the usual order (data, **never in the repository**: the filled files stay on the owner's machine, and loading happens on the local copy first).

## Goal and how we check it

Done when:

- The **asset** template carries the industrial fields and a starting counter reading, and its import applies the same rules as the asset screens (S1). A row that breaks a rule is reported with its row number; the other rows still load.
- The **PPM plan** template carries the trigger (running hours, calendar every N) and each machine's last done date and hours.
- An old template file (without the new columns) still imports exactly as before.
- The plant's machines, units and components, its checklists, tasks and PPM plans load through the templates on the local copy with zero errors, in the order categories → assets → checklists → maintenance tasks → PPM plans, and the line dashboard (S5) shows them.
- Tests cover the new columns; no existing test gets worse.

## What the templates do today (read 2026-12-13)

| Template | Columns | Notes |
|---|---|---|
| Assets | A–M: serial, name EN/AR, category, maker, model, location, dates, status, service | Site from the upload form. **Creates through `AssetService` directly, so the S1 rules (`IndustrialAssetGuard`) are not applied** |
| Checklists | A–G: name EN/AR, category, frequency, duration, safety notes, asset | A checklist takes a category **or** an asset |
| Maintenance tasks | A–G: checklist, name EN/AR, description, required, order, group | Arabic name required |
| PPM plans | A–J: number, name EN/AR, frequency, status, start date, asset serial, checklist IDs, service, assign due days | One asset per row |

## Proposed changes to the templates

**Assets: 9 columns added after M** (a file without them loads as today; facility rows leave them empty):

| Col | Header | Rule |
|---|---|---|
| N | Asset Domain (Facility / Industrial) | Drop-down; empty = Facility |
| O | Level (Machine / Unit / Component) | Industrial only |
| P | Parent serial number | A unit's machine, a component's machine or unit: in the same file or already in the system |
| Q | Production line code | A line of the upload's site (lines are made on the site page first) |
| R | Line area | Machines only |
| S | Line position | Machines only |
| T | Criticality (A / B / C) | Industrial only |
| U | Counter reading (h) | Optional: recorded as an *Imported* reading (S4) |
| V | Counter reading date | With U; empty = the upload day |

The import runs in **two passes**, so the order of rows doesn't matter: first every row is created, then parents are linked and the S1 rules are checked; a row whose parent can't be found or that breaks a rule is reported and left out.

**PPM plans: 4 columns added after J**: K Every (running hours), L Calendar limit: every N (× the Frequency in D), M Last done date, N Last done hours (both for the row's asset). Empty K and L = a classic plan, as today.

Checklists and maintenance tasks: no new columns.

## Questions for Moez

| # | Question | Recommendation |
|---|---|---|
| **Q1** | **Asset template columns and import rules** | As above: 9 columns at the end; two passes; the S1 rules applied per row; lines by code, created on the site page first |
| **Q2** | **PPM plan template columns** | As above: hours interval, calendar every N, and the machine's last done date and hours on the same row |
| **Q3** | **How the plant's maintenance tasks become checklists and plans** | **One checklist and one plan per machine and interval** (for example "Can Seamer · 500 h or 1 month"), with all the tasks of that machine and interval as its tasks; the unit or assembly goes at the start of the task name. The checklist is for that machine (asset, not category), so each plan carries exactly its machine's tasks |
| **Q4** | **Which tasks are loaded** | Every timed task: running hours, calendar, or both, **including the daily and every-8-hours checks** (the Operation PPMs of the deck). Checks "before production" become checklists without a plan (to print or attach later); tasks on condition, by message, by counter cycles, first time only, or "see the maker's document" are not loaded and stay listed in the Data Pack for review with the plant |
| **Q5** | **Arabic names** (checklists, tasks and plans need one; the manuals are English) | Short Arabic names, written in simple words, for checklists, plans and tasks; the English text and inspection criteria go in the task description. Moez or Arafa checks a sample before loading |
| **Q6** | **Where it is loaded** | **The local copy only, now**: the plant's site there is emptied and loaded again through the templates (the assets loaded earlier went in through the API, not the templates). The VM or a demo server only when Moez says so. Starting counters stay empty until the plant gives them (none in the Data Pack); for a demo they are typed through the readings round |

## Not in S6

- An industrial category tree for the machines (the category stays optional; machines are found by domain, level and line).
- Spare parts and critical spares from the Data Pack (no stock yet: Phase 3 warehouse).
- Loading on the live system.
