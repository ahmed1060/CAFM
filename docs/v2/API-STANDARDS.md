# API standards: what we have, and the proposal (step 4.3)

**Status: approved by Moez, 26 Dec 2026, as recommended below (decision D22).** Steps A, B and D are built: on
`facility-industrial` with PR 182, and here on 30 Dec 2026 (row 12 of `GENERAL-FEATURES.md`). C and E, the app's part (A7 in
`docs/WORK-SPLIT.md`), are built since 31 Dec 2026. F is left.
Closes API-09, API-10, API-16 and API-17 of `docs/review/06-api-contract.md`.

## How it was measured

(On the Industrial code, so a few addresses below, the parts catalog and the production lines, are not in this version.)

26 Dec 2026, on `v7-industrial`, on a laptop: every read address of `/api/v1` except downloads (116 addresses) was
called as each role, 2,212 calls. Replies that write data were counted in the code, not called.

## What the replies looked like before the change

### Success

| Shape | Addresses | Examples |
|---|---|---|
| `{data, …}`: what we want | most lists and single records | sites, assets, buildings, checklists |
| No `data`: the values stand alone, or under a name of their own | 29 | every `stats` address, home and analytics screens, technicians lists |

Of the 29, at least 12 are read by the mobile app: `supervisor/home`, `supervisor/task-details`, `supervisor/analytics`,
`manager/home`, `manager/analytics`, `corrective-work-orders/stats`, `reports/analytics`, `reports/dashboard`,
`notifications/unread-count`, `work-orders/my-assigned/stats`, `work-orders/my-assigned/performance`,
`auth/security-overview`.

### Errors

Already one shape: `{message}`, with `errors` for a form, and `code` where the app must act on it. Two exceptions:

- `assets/scan-qr` answers **200** with `success: false` when the scan failed.
- `checklists/filter-assets` answers **500** every time it has something to return. No screen uses it.

### Pages of a list

| Shape | Addresses |
|---|---|
| `meta: {current_page, last_page, per_page, total, …}`: what we want | 27 |
| `pagination: {current_page, last_page, per_page, total}` | 5: `supervisor/tasks`, `supervisor/members`, `parts-catalog`, `assets/{id}/spare-parts`, `work-orders/{id}/part-options` |
| `meta` without `last_page` | 4: the technicians lists |

A list called without `page` returns the first 100 rows and `meta.total` (since Phase 1). Short lists that feed a
drop-down (roles, permissions, service types, categories, production lines) return all their rows with no `meta`.

### Dates and times

| Written as | Where |
|---|---|
| `2026-12-23 11:36:20`, no time zone | most fields (150 places in the code) |
| `2026-12-23T11:39:53+02:00` | the newer screens (51 places) |
| `2026-12-23T14:49:51.000000Z` | one field, `last_active_at` |
| "2 days ago", always in English | recent activity in `manager/home`, `reports/dashboard`, `users/{id}` |

The same field comes in two or three of these: `created_at`, `occurred_at`, `read_at`, `target_resolution_at`.
A phone or a browser outside Egypt shows a time without a zone wrongly.

### Versions

The app sends `X-Client: mobile` but not its version. The server can't tell an old build, or ask for an update.

## The proposal

1. **Success:** `{data, message?, meta?}`. `data` is always there.
2. **Error:** `{message, errors?, code?}` with a real 4xx or 5xx status.
3. **Lists:** `meta` with at least `current_page`, `last_page`, `per_page`, `total`; at most 100 rows a page, as now.
   Short drop-down lists stay whole, without `meta`.
4. **A moment in time:** ISO 8601 with the offset, `2026-12-23T11:39:53+02:00`. A day stays `2026-12-23`. No written
   dates: the screen writes "2 days ago" in its own language.
5. **Versions:** we stay on `/api/v1`; no `/api/v2`. The app sends `X-App-Version`. The server keeps the lowest version
   it accepts and answers an older one with `426` and `code: app_update_required`; the app shows an update screen.

### How old builds keep working

The web is released together with the server, so its addresses can change in one step. The phone can't, so:

- **Add, don't move.** An address the app reads gets `data` *beside* its old fields, and `meta` beside `pagination`.
- The old fields go only when the lowest accepted version is a build that reads the new ones.
- A changed date format is tried on the oldest build in use before it is merged.
- A build that sends no version counts as old.

## Order of work

| Step | What | Touches the app? |
|---|---|---|
| A | One helper for the reply and one for dates; a test that calls every read address and fails on a new shape | No |
| B | The addresses only the web reads: `data`, `meta`, ISO dates | No |
| C | The app sends its version and has the update screen; the server's lowest version is set to "any" | Yes |
| D | The addresses the app reads: new fields beside the old | No (old and new builds both work) |
| E | The app reads the new fields; `scan-qr` gets a real status | Yes |
| F | Raise the lowest version, then remove the old fields | No |

## As built (26 Dec 2026): A, B and D

For whoever writes the next address:

| To send | Use |
|---|---|
| A record or a list | A resource, as before: it makes `data` and `meta` |
| Values that stood alone (a `stats`, a home screen) | `$this->responseWithData([...])`: `data`, and the old fields beside it until step F |
| The page of a list that no resource makes | `PageMeta::of($paginator)` in `meta` |
| A moment in time | `ApiTime::of($date)`, never `toDateTimeString()` or `diffForHumans()` |
| A day | `toDateString()` |

**Who gets the new times.** The web (`X-Client: web`, `core/api/API.ts`) and every app build that sends its version
(`X-App-Version`) get every time as ISO 8601 with its offset. Older builds keep the old texts, because some of their
screens show them as they arrive. At step F the header check in `App\Support\ApiTime` goes, with its old forms.

**On the web,** `core/utils/dateTime.ts` writes a time for people: `formatDateTime`, `timeAgo` ("2 days ago", now in Arabic
too) and `serverClock`, for a time that people type and the form sends back (an incident).

**The guard.** `tests/Feature/Api/ReplyShapeTest.php` calls every read address of `/api/v1`, new ones included, and fails on a
reply without `data`, a page without the four `meta` fields, an old time, or a 500.

**How it was checked.** The 2,212 calls again, before and after, on a copy of the local plant data. Without the web's
header, every old field has its old value and the new fields stand beside them. With it, about 13,800 times changed
form, none changed its hour, and no other value changed; no time in the old form is left.

**Notifications.** Those sent live carry the old time form (no request, so no header); the web reads both.

## As built (31 Dec 2026): C and E

- **Version.** The app sends `X-App-Version` (`1.2.9`). `LOWEST_APP_VERSION` in the server's `.env` is the oldest it accepts;
  empty, as now, accepts any. An older app, one that sends no version, or a first build that doesn't even send `X-Client`
  (known by its `Dart/` user agent) gets `426` with `code: app_update_required`, sign-in included. Signed picture links are
  let through: the app's picture loader sends no headers.
- **In the app.** `AppUpdate` turns the whole app into the update screen on that answer. Changes made offline wait on the phone.
- **Reading.** `valuesOf(json)` takes the values from `data` and the page from `meta`, and the old places when they are missing.
- **`assets/scan-qr`.** A caller that reads the standard gets a real status (422, 403, ...) and `{message}` when the scan failed,
  and days as `2026-12-30`. Older builds still get 200 with `success: false` and the dates in words.

**Step F, later:** set `LOWEST_APP_VERSION` to the first build with this change, wait until nobody is refused, then remove the
old fields, the old forms in `ApiTime` and the 200 in `AssetController::scanRefused`.

## Decided (Moez, 26 Dec 2026: as recommended)

| # | Question | Recommended |
|---|---|---|
| 1 | Stay on `/api/v1` and add beside the old, or open `/api/v2`? | **Stay on v1.** Two versions mean two copies of 270 addresses to keep right |
| 2 | Do old builds get blocked? | **Yes, but only at step F**, with a message in Arabic and English and a link to the update |
| 3 | When? | **A to D right after Laravel 12; E and F with the first app build of the release**, so the users change app once |
