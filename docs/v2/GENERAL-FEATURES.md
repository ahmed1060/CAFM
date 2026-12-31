# General features for the Facility version

**Moez chose on 28 Dec 2026: all of them, the warehouse too (decision P11).** These were built on `v7-industrial` or on top of it, but they are not about machines. `facility-version` doesn't have them until they are moved.

**How the effort was measured (28 Dec 2026):** each pull request was put on `v2` in memory with `git merge-tree`. "Clashes" is the number of code files (documents left out) that have to be settled by hand, with nothing else moved before it. Several of them come from the same earlier piece, so the count falls when they move in the order below.

| # | Feature | From | Clashes | Recommended | Choice |
|---|---|---|---:|---|---|
| 1 | A corrective request from the app, by permission | PR 170 | — | Yes | Asked for on 28 Dec: PR 180. **Done** |
| 2 | Laravel 13 instead of 10, which has had no security support since February 2025 | PR 134 | 3 | Yes, first: rows 5, 12, 13 and 15 to 17 were built on it | Yes, 28 Dec. **Done, tried on the development server on 30 Dec** (PR 204) |
| 3 | Arabic on every web screen, codes in Arabic digits | PR 122, 128, 132 | 25 | Yes | Yes, 28 Dec. **Done, tried on the development server on 30 Dec** (PR 206) |
| 4 | Use by keyboard and screen reader, and the rest of right-to-left | PR 123 | 16 | Yes | Yes, 28 Dec. **Done, tried on the development server on 31 Dec** (PR 214) |
| 5 | The look of every screen, and buttons only for who may use them | PR 140 | 28 | Yes | Yes, 28 Dec. **Done, tried on the development server on 31 Dec** (PR 214) |
| 6 | A page whose record is missing says so | PR 167 | 4 | Yes | Yes, 28 Dec. **Done, tried on the development server on 31 Dec** (PR 214) |
| 7 | Importing the same file twice adds nothing | PR 120, 125 | 16 | Yes | Yes, 28 Dec. **Done, tried on the development server on 31 Dec** (PR 224) |
| 8 | An incident has one type, which sets its classification (the link to a machine stays Industrial) | PR 113 | 14 | Yes, with 9 | Yes, 28 Dec. **Done, tried on the development server on 31 Dec** (PR 224) |
| 9 | Every role can report an incident | PR 150 | 2 | Yes | Yes, 28 Dec. **Done, tried on the development server on 31 Dec** (PR 224) |
| 10 | The type of a work permit; the checklist shows the plan's frequency | PR 114 | 6 | Yes | Yes, 28 Dec. **Done, tried on the development server on 31 Dec** (PR 224) |
| 11 | One list of statuses and types from the server | PR 115 | 18 | Yes, before 12 | Yes, 28 Dec. **Done, tried on the development server on 31 Dec** (PR 224) |
| 12 | One shape for the server's replies, times with their zone | PR 136 | 17 | Yes | Yes, 28 Dec. **Done, tried on the development server on 31 Dec** (PR 224) |
| 13 | What each permission does, beside its name; the wide permissions split | PR 141, 142 | 24 | Yes | Yes, 28 Dec. **Done, tried on the development server on 31 Dec** (PR 224) |
| 14 | Who may use the app, by role, and tabs by permission | 22 Dec, IC-10 | — | Yes: 15 needs it | Yes, 28 Dec. **Done, tried on the development server on 31 Dec** (PR 226) |
| 15 | Web, Mobile or both, on each user | PR 171 | 11 | Yes | Yes, 28 Dec. **Done, tried on the development server on 31 Dec** (PR 226) |
| 16 | App: refusals while offline, clearer messages, the last English texts | PR 144, 165 | 11 | Yes | Yes, 28 Dec. **Done, tried on the development server on 31 Dec** (PR 226) |
| 17 | The reason for a refusal in Arabic | PR 166 | 0 | Yes | Yes, 28 Dec. **Done, tried on the development server on 31 Dec** (PR 226) |
| 18 | One list of spare parts on a work order: requested, approved, issued, used | S3, IC-7 | — | Yes: it isn't tied to a machine | Yes, 28 Dec. **Done, tried on the development server on 31 Dec** (PR 226) |
| 19 | Parts catalog, stock, warehouse and the store keeper | 23 Dec, PR 137–139 | 63 | No: made for a machine's parts | **Stays in Industrial only** (P19, 31 Dec) |

Pull requests that share a row are added up, so a file in two of them counts twice. 14 and 18 were not made as one pull request, so they were not measured.

**Row 19 (the warehouse)** was made for a machine's parts, so its links to machines are left out when it moves.

**Stays Industrial:** machines, units and components, production lines and their dashboard, criticality, running-hours PPM, counter readings, the machine on a request and its scan.

**How each one moves:** its own branch from `facility-version`, its own tests and CI, tried on the development server, then `facility-version` is merged into `facility-industrial`.
