# Warehouse (step 5.1): design for review

Status: **approved by Moez, 2026-12-25, with the recommendation on each of Q1 to Q6. Nothing is built yet.** Building starts after Laravel 12 (step 4.5), as `docs/STEPS.md` says.

## Goal and how we check it

The stock number of a part is right because every change to it has a record: who, when, how many, and why.

Done when, with tests:

- Issuing a part to a work order takes it out of the site's stock in the same step, and two people issuing the last piece at the same moment cannot both succeed.
- The stock of a part always equals the sum of its movements.
- A part that is approved for one work order is not promised to another.
- Parts at or under their minimum are on a reorder list, and the keeper is told once, not every day.
- Nothing changes for Facility work orders: they keep free text and no stock (Moez, 23 Dec).

## What the system has today (read 2026-12-25)

| Piece | State |
|---|---|
| Catalog of parts per company (`spare_parts`), places on machines (`asset_spare_parts`), suppliers | Built, with import, web and app screens |
| Stock per part **per site** (`spare_part_stocks`: on hand, minimum; empty = unknown) | Built. The number is typed over; no record of the change, and nothing takes from it |
| Parts on a work order (`work_order_parts`): requested → approved → issued → used | Built. Issue changes the status only. It carries `spare_part_id` for Industrial |
| Who issues | The approvers (`work_order_parts.approve`), marked `V7-TEMP(store-keeper)` |

So the warehouse is mostly one new table and one service. The rest exists.

## Proposed model (additive)

**New table `spare_part_movements`**: one row per change, never edited and never deleted. A mistake is corrected with a new row.

| Column | Notes |
|---|---|
| `spare_part_id`, `site_id` | Which stock |
| `type` | receive, issue, return, count, transfer in, transfer out |
| `quantity` | Plus or minus |
| `balance_after` | The stock after this row, so a history reads without adding up |
| `work_order_part_id` | For issue and return |
| `reference` | Purchase order or delivery note, on receive |
| `reason` | Required for a count that changes the number |
| `created_by`, `created_at` | Who and when |

**`spare_part_stocks`** gains `reserved` (approved and not issued yet) and `location` (shelf or bin, free text). *Available* = on hand − reserved.

**How each step moves the stock**

| Step on the work order | Stock |
|---|---|
| Approve | Reserves the quantity. When there is not enough, the approver sees it and may still approve: the part goes on the reorder list |
| Issue | Takes the quantity out and ends the reservation. Refused when there is not enough on hand |
| Use, with less than was issued | The rest is offered as a return; the keeper confirms it came back |
| Reject or cancel | Ends the reservation, when there was one |

The keeper's own steps: **receive**, **count** (type what is on the shelf; the difference becomes a movement), and later **transfer** between two sites.

A part whose stock is **unknown** can be issued without touching a number, as today, until its first count. This way the module can be switched on before every part is counted.

**One service** (`StockService`) makes every change, inside a transaction with the stock row locked. The stock box on the machine's form and the parts file then go through it as a *count*, so no change is left without a record.

**Screens (web):** a "Warehouse" page per site with the stock list, *Receive*, *Count*, *To issue* (approved parts waiting), *Reorder* (available at or under the minimum, with the supplier and lead time, and an export), and each part's history. **App:** the technician sees "available / not available" next to the part. The keeper works on the web.

## Not in this step

Purchase orders with their own approval, prices and stock value, barcode labels, stock for Facility.

## Decisions (Moez, 2026-12-25)

| # | Question | Decision |
|---|---|---|
| **Q1** | **Who is the warehouse keeper?** | A new role, **Store Keeper**, tied to its site(s), on the web. It holds three new permissions: see stock, receive and issue, count. On a site with no keeper, you give the same permissions to the supervisor on the Roles screen; no code change |
| **Q2** | **May the person who approves also issue?** | Yes where there is no keeper. Where there is one, the approver loses the issue step: the two signatures are the point |
| **Q3** | **One store per site, or several?** | One per site, with a shelf location. Several stores in one site can be added later without changing the movements |
| **Q4** | **Issue more than the stock shows?** | No. The keeper counts first, with a reason, then issues. Otherwise the number stops meaning anything |
| **Q5** | **Who is told about a reorder?** | The keeper and the site manager, once when the part falls to its minimum, and again only after it was refilled |
| **Q6** | **Who may correct a count?** | The keeper, with a reason. No limit to start with; later, a change over a limit can wait for the site manager |

## Needed from the client

The stock on hand and the minimum of each part, and the suppliers with their lead times: already asked for in the information request. The module can be built and tested without them.

## Work, in order

1. Movements, reservation and the service, with the current screens going through it.
2. The Store Keeper role and permissions; `V7-TEMP(store-keeper)` is removed.
3. The Warehouse page, the reorder list and its notification.
4. The app's "available" mark.
5. Transfer between sites, when there is a second site with stock.
