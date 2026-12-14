# Hemaiah API

Reference for the dashboard and mobile clients. Every operation under `/api/v1` is described in the OpenAPI document, including the permission it checks and the fields it accepts.

## Open the docs

Serve the application, then open `/api-docs/` on that host.

```bash
php artisan serve
```

Then open `http://127.0.0.1:8000/api-docs/`. If Apache or Laragon already serves this app's `public` directory, use that host instead, for example `http://localhost/api-docs/`.

Authorize with the token from login. Swagger keeps it in the browser and sends `Authorization: Bearer {token}` on **Try it out**.

| File | What it is |
| --- | --- |
| [openapi.json](openapi.json) | OpenAPI 3.0 specification. This is the source of truth. |
| [endpoints.md](endpoints.md) | One-page index of method, path, auth, and permission. |
| `public/api-docs/` | The same specification, served to Swagger UI. |

`/api/v2` is reserved and has no operations.

## Regenerate

After a route, permission, or validation rule changes:

```bash
composer docs:api
```

That rewrites `docs/api/openapi.json`, `docs/api/endpoints.md`, and `public/api-docs/openapi.json`.

## Call the API

Send JSON, and set the language explicitly. `Accept-Language` must be `en` or `ar`. Any other value falls back to `ar`.

```http
Accept: application/json
Accept-Language: en
Authorization: Bearer {token}
```

### Sign in

```bash
curl -X POST http://127.0.0.1:8000/api/v1/auth/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"user@example.com","password":"ChangeMe123"}'
```

```json
{
  "user": { "id": 1, "email": "user@example.com" },
  "token": "1|plain-text-token",
  "two_factor_required": false,
  "message": "Login successful"
}
```

Send `X-FCM-Token` (and optionally `X-Platform` and `X-Device-Name`) on the request that completes sign-in to register the device for push notifications.

When `two_factor_required` is true, login emails a verification code and returns a pending token. Send it as the bearer token to `POST /api/v1/auth/2fa/verify` with `{ "code": "123456" }`. Use `POST /api/v1/auth/2fa/send` only to request another code. Verification returns a new `token`, `user` and `two_factor_required: false`. Save the new token for authenticated requests. The pending token expires after 15 minutes, is revoked at verification, and receives HTTP 403 on protected endpoints. Five unsuccessful attempts within 15 minutes trigger HTTP 429 on further verification attempts. The code expires after 10 minutes.

### Password reset

1. `POST /api/v1/auth/forgot-password` with `{ "email": "..." }`. The response is always the same, so it does not reveal whether the email exists.
2. `POST /api/v1/auth/verify-reset-otp` with `email` and `otp`. The response includes a `reset_token` (about 15 minutes).
3. `POST /api/v1/auth/reset-password` with `email`, `reset_token`, `password`, and `password_confirmation`.

### Registration

`GET /api/v1/auth/sites` returns the sites a person can pick. `POST /api/v1/auth/register` creates a `client_user` account that stays under review until an approver activates it. The server ignores `role` if an older client sends it. Registration does not return a token.

### Current site

Site-scoped lists and creates require `current_site_id` for site managers, supervisors, technicians, and client users. Super admin and company admin skip that check.

```bash
curl -X PATCH http://127.0.0.1:8000/api/v1/me \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"current_site_id": 1}'
```

No current site returns `422`. An inactive site returns `403`. A site manager can still work while their site is pending onboarding.

## Roles and permissions

Roles: `super_admin`, `admin` (company admin), `site_manager`, `supervisor`, `technician`, `client_user`.

Super admin bypasses permission checks. Everyone else needs the permission named on the operation, such as `assets.register` or `corrective_requests.assign`. Operations with no permission in the reference are still authenticated. They enforce the current-site rule, and some check the caller's role inside the action. Buildings, floors, units, zones, and departments are in that group.

## Lists

List endpoints that use the shared query builder return the full collection in `data` unless you send `page`. With `page`, the body also includes `links` and `meta` (`current_page`, `per_page`, `total`, and the rest). `per_page` applies only when `page` is set. Many lists default to 15.

`search_key` searches that resource's searchable columns. Other query parameters documented on the operation are exact-match filters (`status`, `site_id`, foreign keys, and so on). A `site_id` filter is allowed only when the caller can access that site.

```json
{
  "data": [],
  "links": { "first": "...", "last": "...", "prev": null, "next": null },
  "meta": { "current_page": 1, "per_page": 15, "total": 0 }
}
```

## Writes and files

Create and update bodies are JSON. Translatable text is an object:

```json
{ "name": { "en": "Pump room", "ar": "غرفة المضخة" } }
```

Upload a file before you attach it to a record:

- `POST /api/v1/media/upload` with `multipart/form-data` field `file` (max 20 MB) returns `{ "path": "..." }`
- `POST /api/v1/media/upload-multiple` accepts `files[]`

Spreadsheet imports take `multipart/form-data` with an `.xlsx` or `.xls` file. Download the matching `template` route first. Imports and exports are queued. Poll `GET /api/v1/import-batches/{uuid}` or `GET /api/v1/exports/{uuid}`, then download a finished export from `GET /api/v1/exports/{uuid}/download`.

## Errors

| Status | When |
| --- | --- |
| 401 | Missing or invalid token |
| 403 | The token is valid, but the permission or the site is not |
| 404 | Unknown id, or the row is outside the caller's site scope |
| 422 | A field failed validation, or a state rule rejected the action |
| 429 | Rate limit. Signed-in clients default to 1000 requests per minute. Guests default to 60 per minute per IP. |

Validation:

```json
{
  "message": "The email field is required.",
  "errors": { "email": ["The email field is required."] }
}
```

Other failures are `{ "message": "..." }`.

## Corrective work order SLA

Targets are stored on the work order as `target_response_at` and `target_resolution_at`. They are set at creation from `site_service_slas` using site, service type, and priority.

**On hold** freezes the SLA. The hold is added to `sla_frozen_minutes`, and both targets move forward by the same duration. The stored timestamps are the real due dates, including pauses.

`CorrectiveWorkOrderResource` returns:

- `time_tracking.total_minutes` — from `created_at` to `completed_at`, `closed_at`, or now
- `time_tracking.frozen_minutes` — stored frozen minutes, plus the open hold if the order is on hold now
- `time_tracking.active_sla_minutes` — total minus frozen
- `sla_performance.response` and `sla_performance.resolution` — `expected_minutes`, `actual_minutes`, `variance_minutes`, and `met` (`variance_minutes` less than or equal to 0)

Response SLA is measured from creation to `responded_at` and is not reduced by later holds.

## Realtime

In-app notifications are also broadcast with Laravel Reverb. Channel names and the Echo subscription are in [docs/reverb.md](../reverb.md).
