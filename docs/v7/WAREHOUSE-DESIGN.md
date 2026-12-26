# Warehouse (step 5.1): design for review

Status: **approved by Moez, 2026-12-25, with the recommendation on each of Q1 to Q6.** Parts 1 to 3 of the work below are built (2026-12-26); parts 4 and 5 are not.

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

## As built: what differs from the design above (part 1, 2026-12-26)

| Point | The design | Built, and why |
|---|---|---|
| Reserved | A column on `spare_part_stocks` | Read from the approved parts of open work orders each time. Closing or deleting a work order then frees its parts by itself, and the number can't drift |
| Who comes first | Not said | Parts are kept in the order they were approved. A request bigger than what is there doesn't hold up a smaller one |
| Reject after approval | Not said | Allowed for a catalog part until it is issued; it frees what was kept. A Facility part is still rejected only before approval |
| Part fitted without a request | Not said | Takes from the stock too, and is refused when what is there is kept for others |
| Return | The rest of a used part | Also a part that was issued and not used at all. Confirmed once; allowed after the work order is closed |
| Receive on unknown stock | Not said | Refused: count first, or the sum would start from a guess |
| The parts file, uploaded again | A count | Changes the stock on hand only until the part has its first receive, issue or return at that site. After that an old file can't put issued parts back; the row says so |

## As built: part 2, the Store Keeper and the Warehouse page (2026-12-26)

The page came forward from part 3: without it the keeper has nowhere to issue from, and the approver would already have lost that step.

| Point | The design | Built, and why |
|---|---|---|
| The permissions | See stock, receive and issue, count | `warehouse.view`, `warehouse.move` (receive, issue, take back), `warehouse.count` (count, minimum, shelf). The site manager gets `warehouse.view` (Q5). A role that managed the parts catalog keeps all three |
| "A site with a keeper" (Q2) | Not said how it is known | The site has an **active** user with the role Store Keeper who may still move stock. Then only the keeper, or the super admin, issues and takes back. A keeper switched off gives the step back to the approver, so no work order waits for someone who left |
| A site with no keeper | The approver issues | The approver, or anyone given `warehouse.move` |
| The keeper's sign-in | On the web | Web only, no mobile app. They see the Warehouse page and their own settings, nothing else |
| Where the stock is changed | Not said | On the Warehouse page. The parts catalog shows it and no longer changes it. The machine's form sets the number only for who may count; the parts file still sets a first stock |
| The order of *To issue* | Not said | First approved, first in the list, as the parts are kept |

## As built: part 3, the reorder list (2026-12-26)

| Point | The design | Built, and why |
|---|---|---|
| What is on it | Available at or under the minimum | The same, and any part approved for more than there is, with or without a minimum. A minimum of 0 asks for nothing. A part never counted is not on it: its number is not known |
| The file | An export | Excel: the numbers, the missing quantity, the preferred supplier with their part number and lead time, and the other suppliers |
| "Once" (Q5) | When the part falls to its minimum | Looked at every hour: one notice per site with all its new parts, so a parts file or a busy day is one notice, not hundreds. A part is news again only after it was above its minimum at one of those looks |
| Who is told | The keeper and the site manager | The active users of the site who can see the warehouse (`warehouse.view`), without the super admins. A site with nobody to tell keeps its news until someone is there |

Parts that were already ordered stay on the list until they are received: the system has no purchase orders (see "Not in this step").

**Left until the app's next build (part 4):** the machine form of the installed app always sends the stock it was opened with. Saved after someone issued a part, it writes the old number back, as a count in the person's name. The web sends the number only when it was changed.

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

1. Movements, reservation and the service, with the current screens going through it. **Built 2026-12-26.**
2. The Store Keeper role and permissions, and the Warehouse page: stock, to issue, returns. `V7-TEMP(store-keeper)` is removed. **Built 2026-12-26.**
3. The reorder list on that page, its file and its notification. **Built 2026-12-26.**
4. The app's "available" mark.
5. Transfer between sites, when there is a second site with stock.
