# API Contract Consistency (Backend ↔ Web ↔ Mobile)

## Summary

The backend exposes one versioned route set (`/api/v1`, 271 method+URI pairs, or 252 handlers once `apiResource` PUT/PATCH twins are merged). Web and mobile share it; `/api/v2` is an empty placeholder. The web dashboard calls **157** distinct endpoints and the Flutter app calls **48**. Only 24 are used by both, and **75** backend handlers are called by neither client. Paths line up well: only 4 client calls point at routes that don't exist or use the wrong method. Three of those are dead web code. The fourth is mobile **delete-account**, which sends POST to a DELETE-only route. The larger problems are in behaviour and payloads:
- On mobile, supervisors assign corrective work orders through a PPM-only endpoint.
- On mobile, every 422 response becomes "Unauthorized" and sends the user back to the login screen.
- Mobile incident reports are saved with a numeric id as their title and type.
- The web realtime client caches the auth token from page load, so realtime stops working after an in-app login.
- Arabic validation messages are untranslated and arrive as raw keys.

Responses come in several shapes (resource `{data}`, raw arrays, `{message}`, 200 with `success:false`), with five pagination shapes and three representations of translatable fields. The generated OpenAPI docs are close to current: only 3 routes are missing. **Overall health: Needs work.** I found 24 issues: 1 Critical, 7 High, 13 Medium and 3 Low.

## Strengths

- **One route file, explicit prefixing.** `routes/api.php` mounts `v1`/`v2`, and the auth/license/current-site middleware tiers are grouped clearly (`Website/Backend/routes/api/v1/api.php:97,123`). Static paths are declared before `{id}` routes to avoid binding collisions (`api.php:329`).
- **Uniform web HTTP layer.** `HttpClient` (`Website/Frontend/src/core/api/HttpClient.ts`) builds every URL as `/{version}/{resource}{path}`. Calls are easy to inventory, and almost all of them hit existing routes.
- **Web TypeScript types closely mirror the Laravel Resources.** `SiteType`, `IncidentType`, `CompanyType` and `PPMPlanType` match their Resources key-for-key; `CorrectiveRequestType` differs by 2 keys.
- **Crash-tolerant Dart models.** Every field in `lib/domain/entities` is nullable, and numeric fields use `(json[x] as num?)?.toInt()`. No case was found where a missing field would crash parsing.
- **Purpose-built mobile endpoints.** `supervisor/*`, `manager/*`, `mobile/incidents` and `work-orders/my-assigned*` match their Dart entities field-for-field. Examples: `SupervisorWorkOrderTaskResource` ↔ `tasks_response.dart`, and `scanQr` ↔ `scan_qrcode_response.dart`.
- **Most translatable fields use one shape.** 70 places return `{en, ar}` through `getTranslations()`, and both clients have a `Name{ar,en}` helper.
- **Maintained docs pipeline.** `composer docs:api` runs `scripts/generate-api-docs.php`. The OpenAPI spec covers 268 of 271 routes, and `public/api-docs/openapi.json` is byte-identical to `docs/api/openapi.json`. The README documents headers, pagination, errors and uploads.
- **Upload field names match where they matter.** Web upload-multiple sends `files[]`, mobile upload sends `file`, all imports send `file`, and those are exactly the names the backend validates.

## Findings

### API-01 Mobile supervisors assign corrective work orders through a PPM-only endpoint
- **Severity:** Critical
- **Location:** backend `Website/Backend/routes/api/v1/api.php:321`, `Website/Backend/app/Http/Controllers/Dashboard/WorkOrders/WorkOrderController.php:407-410`, `Website/Backend/app/Http/Controllers/Dashboard/Supervisor/SupervisorHomeController.php:56-63` ↔ client `Mobile App/tameer_client/lib/domain/gateways/remote/remote_gateway.dart:214-218`, `Mobile App/tameer_client/lib/features/Roles/supervisor/tasks/tasks_page.dart:173`, `Mobile App/tameer_client/lib/features/Roles/supervisor/home/supervisor_home_page.dart:564`
- **Problem:**
  - The supervisor "unassigned tasks" and "tasks" lists include **all** work-order types; there is no `work_order_type` filter.
  - Corrective requests are created as SUBMITTED with no assignee, so they appear in these lists.
  - The mobile app sends every assignment to `POST work-orders/{id}/assign`. That handler rejects anything that isn't PPM.
  - Corrective assignment lives at `POST corrective-work-orders/{id}/assign` (`api.php:302`), which the mobile app never calls.
- **Evidence:**
  ```php
  // WorkOrderController::assign
  if ($workOrder->work_order_type !== WorkOrderTypeEnum::PPM) {
      return $this->showMessage('This endpoint is only for PPM work orders', 400);
  ```
  ```dart
  @POST("${AppConstants.prefix}/work-orders/{id}/assign")   // used for every task
  if (task.status == 1) context.router.push(AssignTaskRoute(taskId: task.id??0));
  case 400: throw UnKnownException();   // response_extension.dart:64-65
  ```
- **Impact:** A supervisor on mobile cannot assign a technician to any client-submitted corrective request. They see a generic "unknown error" dialog every time. Dispatching corrective requests is a core supervisor job.
- **Fix:** Send `work_order_type` in the supervisor task payloads (the list resource already has it). On mobile, route to `corrective-work-orders/{id}/assign` when the type is 2. Alternatively, have the backend dispatch `work-orders/{id}/assign` by type.
- **Effort:** S

### API-02 Mobile treats every 422 as "Unauthorized" and sends the user to the login screen
- **Severity:** High
- **Location:** backend `Website/Backend/app/Http/Middleware/EnsureCurrentSiteSet.php:31-35`, `Website/Backend/app/Http/Controllers/Website/Auth/AuthController.php:134-136`, plus Laravel FormRequest validation (86 FormRequests) ↔ client `Mobile App/tameer_client/lib/core/utils/response_extension.dart:52-53`, `Mobile App/tameer_client/lib/features/general_components/alert_messages.dart:34-37`
- **Problem:** The backend uses 422 for validation and business-rule failures, with a body of `{message, errors}`. The mobile client maps 422 to `UnauthorizedException` and discards the body. `AlertMessages.showError` then shows "unauthorized" and calls `router.replaceAll([LoginRoute()])`. More than 25 screens route failures through `showError`, including add request, complete order, incident, change password and assign. Other statuses (400, 403, 404, 409) also lose the server `message`.
- **Evidence:**
  ```dart
  case 422:
    throw UnauthorizedException();
  case UnauthorizedException:
    _showAlert(AppLocalizations.of(_context)!.unauthorized_exception);
    _context.router.replaceAll([LoginRoute()]);
  ```
  ```php
  return $this->showMessage('Current password is incorrect.', 422);
  ```
- **Impact:** All of the following knock the user to the login screen with a misleading "unauthorized" message:
  - typing the wrong current password
  - a too-large photo
  - a missing maintenance category
  - a user with no current site
  - an expired PPM assignment window

  Any unsaved form input is lost.
- **Fix:** Add a `ValidationException(message, errors)` for 422 and keep `UnauthorizedException` for 401 only. Show `response.data['message']` (and the first `errors` entry) for all 4xx responses. Navigate to login only on 401.
- **Effort:** S

### API-03 Mobile delete-account uses POST; backend only accepts DELETE
- **Severity:** High
- **Location:** backend `Website/Backend/routes/api/v1/api.php:104` ↔ client `Mobile App/tameer_client/lib/domain/gateways/remote/remote_gateway.dart:55-56`, `Mobile App/tameer_client/lib/features/profile/profile_page.dart:87`
- **Problem:** The route is registered as `DELETE auth/delete-account` and no POST alias exists. Laravel returns 405, which the mobile app maps to a generic `HttpException`.
- **Evidence:**
  ```php
  Route::delete('/delete-account', [AuthController::class, 'deleteAccount']);
  ```
  ```dart
  @POST("${AppConstants.prefix}/auth/delete-account")
  Future<HttpResponse<GeneralResponse>> deleteAccount();
  ```
- **Impact:** In-app account deletion always fails with "something went wrong". This also puts App Store and Play Store review at risk, because both require working in-app account deletion.
- **Fix:** Change the Retrofit annotation to `@DELETE` and regenerate `remote_gateway.g.dart`. For apps already installed, temporarily add `Route::post('/delete-account', …)` as an alias.
- **Effort:** S

### API-04 Mobile incident type sends a classification id, which the backend stores as free-text title and type
- **Severity:** High
- **Location:** backend `Website/Backend/app/Http/Controllers/Dashboard/Incidents/IncidentController.php:144-150,172-191`, `Website/Backend/app/Http/Requests/Mobile/Incidents/StoreMobileIncidentRequest.php:28` ↔ client `Mobile App/tameer_client/lib/features/Roles/technician/incidents/create_incident_page.dart:27-40,396-401`
- **Problem:** The mobile picker lists `IncidentClassificationEnum` values and sends `incident_type: "<id>"` (for example "5"). The backend treats `incident_type` as a label such as "Near Miss":
  - It stores the value as both `title` and `type`.
  - It derives `classification` by keyword match (`near miss`, `environment`, `property`, `equipment`). A digit never matches, so the result always defaults to PERSONNEL.
- **Evidence:**
  ```dart
  incidentType: selectedIncidentType?.id.toString(),
  ```
  ```php
  $type = $validated['incident_type'];
  'title' => $type, 'type' => $type,
  'classification' => $this->resolveMobileClassification($type),
  // "Safety Incident" (and any unknown) defaults to personnel.
  ```
- **Impact:** Every incident reported from mobile shows up on the dashboard titled "5" (or similar), with type "5" and classification Personnel, whatever the technician chose. Safety reporting data is wrong.
- **Fix:** Agree on one contract: either send `classification` (int) plus a label, or send the label string from `IncidentTypeEnum`. Validate with `Rule::in(...)`, and stop keyword-matching free text.
- **Effort:** S

### API-05 Inactive and no-site logins return message-only errors, but mobile expects a 200 with `user.status`
- **Severity:** High
- **Location:** backend `Website/Backend/app/Http/Controllers/Website/Auth/AuthController.php:66-73`, `Website/Backend/app/Services/AuthService.php:58-66` ↔ client `Mobile App/tameer_client/lib/features/auth/bloc/auth_bloc.dart:58-74`, `Mobile App/tameer_client/lib/features/auth/login/login_body.dart:181-188`
- **Problem:** The service returns the user with a null token for inactive accounts. The controller then turns that into `403 {message}` (or `422` for "site not set") and drops the user. Mobile branches to `LoginInActiveState`, its "account under review" screen, only when it receives a 200 with `user.status == inactive`. That code path is unreachable.
- **Evidence:**
  ```php
  'site_not_set' => $this->showMessage('Current site not set. Please select a site.', 422),
  default => $this->showMessage('Your account is not active. ...', 403),
  ```
  ```dart
  if (loginData.user?.status == UserStatusEnum.inactive && loginData.user != null) {
    emit(LoginInActiveState(loginData.user!));
  ```
- **Impact:**
  - Newly registered users awaiting approval get a generic "forbidden" dialog instead of the approval screen.
  - Users without a site get the "wrong email/password" message, because 422 maps to Unauthorized and `login_body` special-cases it.
- **Fix:** Return a machine-readable reason, for example `{message, code: "account_inactive", user}` with 403. Map that code on mobile.
- **Effort:** S

### API-06 The 2FA flag is advisory only: mobile ignores it and the server never enforces it
- **Severity:** High
- **Location:** backend `Website/Backend/app/Services/AuthService.php:106,115`, `Website/Backend/app/Http/Controllers/Website/Auth/AuthController.php:86-91` (no middleware reads `two_factor_verified_at`; it is read only at `AuthController.php:264` for display) ↔ client `Mobile App/tameer_client/lib/domain/entities/auth/login_response.dart:7-12`, `Mobile App/tameer_client/lib/features/auth/bloc/auth_bloc.dart:58-67`
- **Problem:**
  - Login issues a full-ability Sanctum token before 2FA and only returns `two_factor_required: true`.
  - The web app gates navigation on the client side.
  - `LoginResponse` on mobile has no `two_factor_required` field, so the app stores the token and proceeds.
  - Supervisors and site managers, the roles that are not exempt, use the mobile app.
- **Evidence:**
  ```php
  $token = $user->createToken('auth-token', [...])->plainTextToken;
  return [..., 'token' => $token, 'two_factor_required' => $twoFactorRequired];
  ```
  ```dart
  class LoginResponse { final User? user; final String? token; final String? message; }
  ```
- **Impact:** A company that turns on "2FA required" is not protected. Logging in through the mobile app, or calling the API directly with the token, skips the second factor entirely.
- **Fix:** Either issue a restricted-ability token until `2fa/verify` succeeds, or add middleware that returns 403 `{code:"two_factor_required"}` while `two_factor_verified_at` is null. Then add the OTP step to mobile. A security review should also look at this.
- **Effort:** M

### API-07 Arabic validation messages come back as raw keys; locale negotiation is fragile
- **Severity:** High
- **Location:** backend `Website/Backend/lang/ar/` (no `validation.php`; only `lang/en/validation.php` exists), `Website/Backend/app/Http/Middleware/ApiLanguage.php:19-24`, `Website/Backend/config/app.php:127` ↔ client `Website/Frontend/src/core/api/API.ts:19-21,44-49`, `Website/Frontend/src/core/lib/i18n.ts:6-9`, `Website/Frontend/src/core/components/ui/LanguageSwitcher.tsx:42-45`
- **Problem:**
  - With `Accept-Language: ar`, both the locale and the fallback locale are `ar`. There is no `ar/validation.php`, so Laravel returns the untranslated key (for example `validation.required`) as the 422 `message`. 73 of the 86 FormRequests rely on the default messages.
  - The web app toasts `error.response.data.message` verbatim.
  - The web also sends `i18n.language`, which comes from the browser (for example `en-US`, or `fr`). It is only normalised to `en` once the Sidebar's `LanguageSwitcher` mounts. Any value other than exactly `en`/`ar` silently falls back to **Arabic** on the server.
- **Evidence:**
  ```php
  if (! in_array($language, ['ar', 'en'])) { $language = config('app.fallback_locale', 'ar'); }
  // config/app.php:127  'fallback_locale' => 'ar'
  ```
  ```ts
  config.headers["accept-language"] = i18n.language;
  description: error.response.data.message,
  ```
- **Impact:** Arabic-language dashboard users see untranslated keys such as "validation.required (and 2 more errors)" on every form error. On the login page, users with a non-`en`/`ar` browser locale get Arabic server responses while the UI is in English.
- **Fix:**
  - Add `lang/ar/validation.php` (and `auth.php`; `__('auth.unauthorized')` is also missing).
  - Set `fallback_locale` to `en`, or parse `Accept-Language` with `$request->getPreferredLanguage(['en','ar'])`.
  - On the web, set `supportedLngs: ['en','ar']` and `load: 'languageOnly'` in i18next.
- **Effort:** S

### API-08 The web Echo client captures the token at page load, so realtime breaks after an in-app login
- **Severity:** High
- **Location:** backend `Website/Backend/app/Providers/BroadcastServiceProvider.php:15-17` (`auth:sanctum` on `/broadcasting/auth`), `Website/Backend/routes/channels.php:17-37` ↔ client `Website/Frontend/src/core/websocket/echoClient.ts:4,17-21`, `Website/Frontend/src/core/hooks/useUserNotification.ts:8`, `Website/Frontend/src/core/hooks/useImportStatus.tsx:10`, `Website/Frontend/src/dashboard/auth/components/LoginForm.tsx:22-31`
- **Problem:**
  - `createEcho()` reads `localStorage.token` once, at module evaluation. Both hooks call it at the top level of modules that are imported eagerly through `core/routes/index.tsx:17`.
  - Login is an SPA `navigate()`, not a reload, so private-channel auth keeps sending `Bearer null`.
  - After logout followed by a login as another user, the auth header still carries the previous user's token.
- **Evidence:**
  ```ts
  const token = localStorage.getItem("token");          // echoClient.ts:4
  auth: { headers: { Authorization: `Bearer ${token}` } } // echoClient.ts:17-21
  const echo = createEcho();                              // module scope, both hooks
  ```
  ```php
  Broadcast::routes(['middleware' => ['api', 'auth:sanctum', 'license']]);
  ```
- **Impact:** After a normal login, realtime notification toasts and import-progress or import-error dialogs don't appear until the user refreshes the page.
- **Fix:** Create or recreate Echo after login (and disconnect it on logout). Alternatively, use Echo's `authorizer` or a header getter that reads the token on each request.
- **Effort:** S

### API-09 No single response envelope; responses come in several shapes
- **Severity:** Medium
- **Location:** backend `Website/Backend/app/Traits/ResponseApiTrait.php:31-39,50-53,63-66`, `Website/Backend/app/Http/Controllers/Website/Auth/AuthController.php:86-91,229-237`, `Website/Backend/app/Http/Controllers/Dashboard/Assets/AssetController.php:715-724` ↔ client `Website/Frontend/src/core/hooks/useAsyncExport.ts:85-104`, `Website/Frontend/src/core/types/types.ts:1-4`, `Mobile App/tameer_client/lib/domain/entities/general_response.dart:4-10`
- **Problem:** Controllers mix four styles:
  - Resources, giving `{data, links?, meta?}` (about 168 call sites).
  - `responseData()`, giving a raw array with no `data` key (83 call sites). Examples are login `{user, token, …}`, profile `{data, technician_dashboard}` and every stats endpoint.
  - `showMessage()`, giving `{message}` (189 call sites).
  - `response()->json` (15 call sites).

  There are also these deviations:
  - `scan-qr` returns HTTP **200 with `success:false`** for validation, authorization and server errors.
  - `responseResource()` ignores its `$status` argument, so 25 intended `201` responses go out as 200.
  - Mobile `GeneralResponse.success` is only ever set by 2 endpoints.
- **Evidence:**
  ```php
  public function responseResource(object $resource, array $additional = null, $status = 200)
  { ... return $resource->response()->setStatusCode(200); }
  return $this->responseData(['success' => false, 'near' => false, 'message' => $msg, ...], 200);
  ```
  ```ts
  if (data.export_batch ...) ... if (data.data?.export_batch ...) ... if (data.data && ...) ... if (data.status || data.uuid)
  ```
- **Impact:** Each client has to know each endpoint's shape. The web already guesses between four export shapes. Error handling based on status code misses `scan-qr` failures, and `201` can never be relied on.
- **Fix:** Standardise on `{data, message?, meta?, links?}` for success and `{message, errors?, code?}` for errors. Fix `responseResource` to honour `$status`. Return a real 4xx from `scan-qr`, or document it as the one exception.
- **Effort:** M

### API-10 Five pagination shapes, and pagination switches on only when `?page` is sent
- **Severity:** Medium
- **Location:** backend `Website/Backend/app/QueryBuilders/BaseQueryBuilder.php:57`, `Website/Backend/app/Http/Controllers/Dashboard/Supervisor/SupervisorHomeController.php:231-239,284`, `Website/Backend/app/Support/AssignableTechnicianList.php:88-95`, `Website/Backend/app/Http/Controllers/Dashboard/Users/UserController.php:132-134` ↔ client `Mobile App/tameer_client/lib/domain/entities/tasks/tasks_response.dart:14`, `Mobile App/tameer_client/lib/domain/entities/requests/requests_response.dart:10`, `Mobile App/tameer_client/lib/domain/gateways/remote/remote_gateway.dart:127-130,249-250`, `Website/Frontend/src/core/types/types.ts:5-12`
- **Problem:** The shapes are:
  1. Laravel paginator `{data, links, meta{current_page,…}}`, returned only when `page` is present.
  2. A full unpaginated `{data}` when `page` is absent.
  3. `{data, pagination{current_page,last_page,per_page,total}}` from the supervisor endpoints.
  4. `{technicians, meta{total,current_page,per_page}}` with no `last_page`, from the assignable-technician lists.
  5. `{data, meta{total}}` from users without `page`.

  Mobile calls `notifications` and `work-orders/my-assigned` without `page`, so it always downloads the whole history.
- **Evidence:**
  ```php
  return request('page') ? $this->paginate(request('per_page')) : $this->get();
  'pagination' => ['current_page' => ..., 'last_page' => ..., 'per_page' => ..., 'total' => ...],
  ```
  ```dart
  @JsonKey(name: 'meta') final MetaData? metaData;      // requests
  final Pagination? pagination;                          // tasks / members
  ```
- **Impact:** Each list needs its own parser. Payloads for long-lived technicians and notification history grow without bound, which slows mobile screens over time.
- **Fix:** Always paginate list endpoints, with a default and maximum `per_page`. Use the Laravel `meta` shape everywhere, including supervisor and technician lists. Make mobile request pages.
- **Effort:** M

### API-11 The mobile request list reads `maintenance_category`, which the list resource never returns
- **Severity:** Medium
- **Location:** backend `Website/Backend/app/Http/Resources/Dashboard/CorrectiveWorkOrderListResource.php:21-57` (used by `index` and by `stats.latest_work_orders`) ↔ client `Mobile App/tameer_client/lib/domain/entities/requests/request_order.dart:19-20,70`, `Mobile App/tameer_client/lib/features/requests/components/request_card.dart:72-77`
- **Problem:** The mobile `RequestOrder` entity is modelled on the detail resource. The list endpoints use the lightweight resource, which omits `maintenance_category`, `work_order_type`, `site`, `building` and `sub_location`, and returns `site_name` and `building_name` instead.
- **Evidence:**
  ```php
  'service_type' => $this->service_type, 'service_type_label' => ..., 'description' => ...  // no maintenance_category
  ```
  ```dart
  if (requestOrder.maintenanceCategory != null) { text = "...${requestOrder.serviceType?.getName(context)} • ${requestOrder.maintenanceCategory?.getName(context)}"; }
  ```
- **Impact:** On the client home and request list cards, the maintenance category (for example "Electrical") never shows; cards display only the service type.
- **Fix:** Add `maintenance_category` (and, optionally, its label) to `CorrectiveWorkOrderListResource`, or give mobile a separate list model.
- **Effort:** S

### API-12 Web error interceptor: crashes without a response, shows blank toasts for blob errors, never uses `errors`
- **Severity:** Medium
- **Location:** backend `Website/Backend/app/Http/Controllers/Dashboard/Exports/ExportBatchController.php:42-44`, `Website/Backend/app/Models/ExportBatch.php:62-64` ↔ client `Website/Frontend/src/core/api/API.ts:44-49`, `Website/Frontend/src/dashboard/assets/api/assets.api.ts:9-20` (same pattern in 7 other `*.api.ts` files), `Website/Frontend/src/core/hooks/useAsyncExport.ts:398-409`
- **Problem:**
  1. The interceptor reads `error.response.data.message` before checking that `error.response` exists. A network failure, timeout, CORS error or cancellation throws a `TypeError` inside the interceptor, so no toast appears.
  2. Template, export and QR downloads use `responseType: "blob"`. The JSON error body (409, 404, 500) arrives as a Blob, so the toast description is empty.
  3. The 422 `errors` map is never read anywhere in `src/`, so field errors are never attached to form inputs.
  4. Export failures put the reason in `export_batch.error_message`, but the web reads `batch.error`, so the real reason is never shown.
- **Evidence:**
  ```ts
  function onRejected(error) {
    toaster.create({ title: "Error", description: error.response.data.message, type: "error" });
  ```
  ```php
  return response()->json(['message' => 'Export file is not ready.'], 409);
  $payload['export_batch']['error_message'] = $this->error_message;
  ```
- **Impact:** Users get blank or missing error toasts. Validation feedback is a single summary sentence, and failed exports show only a generic "Export failed".
- **Fix:** Guard with `error.response?.data`. For blob responses, parse the JSON with `await data.text()`. Map `errors` into react-hook-form's `setError`. Read `error_message`.
- **Effort:** S

### API-13 Enum values are duplicated by hand in each client and have drifted
- **Severity:** Medium
- **Location:** backend `Website/Backend/app/Enums/ContractTypeEnum.php:7-10`, `Website/Backend/app/Enums/WorkingHoursTypeEnum.php:7-8`, `Website/Backend/app/Enums/UserRoleEnum.php:7-15`, `Website/Backend/app/Enums/SiteStatusEnum.php:10` ↔ client `Website/Frontend/src/dashboard/sites/utils/sites.constants.ts:26-38`, `Website/Frontend/src/dashboard/companies/pages/CompanyDetails.tsx:277-279`, `Mobile App/tameer_client/lib/core/utils/enums.dart:237-242,332-335,394-418`
- **Problem:** There is no enum or label endpoint. Each client hardcodes ids and labels:
  - The web constant `contractTypeOptions` reads 1=Basic, 2=Standard, 3=Premium, 4=Extended, 5=24/7. The backend has 1=STANDARD, 2=PREMIUM, 3=BASIC, 4=CUSTOM.
  - `workingHoursTypeOptions` has a value 3 ("Flexible") that the backend doesn't accept. Note that `AddSiteForm.tsx:122-137` has its own *correct* copy.
  - Mobile has no `super_admin` role and no `PENDING_ONBOARDING` (4) site status.
  - Mobile `WorkOrderStatusEnum.fromId` falls back to `submitted` for unknown values.
  - The backend labels in `labels()` (for example status 1 = "Submitted" in `WorkOrderStatusEnum`) differ from those in `CorrectiveWorkOrderListResource` ("Pending Assignment").
- **Evidence:**
  ```php
  public const STANDARD_SUPPORT = 1; public const PREMIUM_SUPPORT = 2; public const BASIC_SUPPORT = 3; public const CUSTOM = 4;
  ```
  ```ts
  { label: "Basic Support", value: "1" }, { label: "Standard Support", value: "2" }, ... { label: "24/7 Critical Support", value: "5" }
  const contract = contractTypeOptions.find((c) => String(c.value) === String(site.contract_type));
  ```
- **Impact:** Company Details mislabels every site's contract type; a "Standard" contract shows as "Basic". Each new enum value has to be added in three places, and labels already disagree between endpoints.
- **Fix:** Expose `GET /v1/meta/enums`, built from each enum's `all()` and `labels()`, or generate TS and Dart constants from the PHP enums. Delete the stale `contractTypeOptions` and `workingHoursTypeOptions`.
- **Effort:** M

### API-14 Translatable fields come in three shapes
- **Severity:** Medium
- **Location:** backend `Website/Backend/app/Http/Resources/Dashboard/FloorResource.php:20` vs `Website/Backend/app/Http/Resources/Dashboard/CorrectiveWorkOrderResource.php:40`, `Website/Backend/app/Http/Resources/Website/UserResource.php:78`, `Website/Backend/app/Http/Controllers/Dashboard/WorkOrders/WorkOrderController.php:208`, `Website/Backend/app/Http/Controllers/Dashboard/Assets/AssetController.php:612` ↔ client `Mobile App/tameer_client/lib/domain/entities/requests/request_order.dart:161-190`, `Mobile App/tameer_client/lib/domain/entities/auth/login_response.dart:62-64`
- **Problem:**
  - About 70 places return `{en, ar}` through `getTranslations()`.
  - Others use the magic accessor and return a single string in the *request* locale. Examples are `floor.name` inside the corrective detail and `current_site.name` in the user payload.
  - 9 places force English: technician performance `asset_name` and scan-QR `asset_info.type`, among others.

  As a result, the same model field arrives as an object from one endpoint and a string from another. Mobile carries two models for "floor" (`FloorOrder.name: String?` and `Floor.name: Name?`).
- **Evidence:**
  ```php
  'name' => $this->getTranslations('name'),                                    // FloorResource
  'floor' => ... ['id' => $this->floor->id, 'name' => $this->floor->name]      // CorrectiveWorkOrderResource
  'asset_name' => $workOrder->asset?->getTranslation('name', 'en', false)
  ```
- **Impact:** Arabic users see English asset names on the technician performance and scan screens. A future reuse of the wrong Dart model would crash on `as String?` against a Map. Client code has to know, endpoint by endpoint, which shape it gets.
- **Fix:** Pick one rule, for example "translatable fields are always `{en, ar}`", and apply it everywhere, including nested arrays. Remove the forced `'en'`.
- **Effort:** M

### API-15 Realtime and push payloads differ from REST, and the clients read keys that are never sent
- **Severity:** Medium
- **Location:** backend `Website/Backend/app/Events/UserNotificationCreated.php:53-54`, `Website/Backend/app/Http/Resources/Dashboard/NotificationResource.php:41-42`, `Website/Backend/app/Models/ImportBatch.php:43-70`, `Website/Backend/app/Services/FirebaseService.php:37-49` ↔ client `Website/Frontend/src/core/hooks/useUserNotification.ts:21-26`, `Website/Frontend/src/core/hooks/useImportStatus.tsx:29`, `Mobile App/tameer_client/lib/core/services/firebase/app_notification.dart:125-130`, `Mobile App/tameer_client/lib/core/services/firebase/fcm_service.dart:12-16`
- **Problem:**
  - REST returns notification `title` and `content` as `{en, ar}`. The broadcast `UserNotificationCreated` sends `$n->title`, a single string in the *sender's* request locale.
  - The web reads `title_i18n`, `content_i18n` and `message_i18n`, none of which exist.
  - FCM `data` carries only `title` and `body`. Mobile `getNotificationContent` builds the title from `type`, which defaults to `""` when absent, so the title is always blank.
  - FCM carries no `reference_id`, `reference_kind` or deep link, so tapping a push cannot open the work order.

  Channel names (`App.Models.User.{id}`, `import-batches.{id}`) and event aliases (`.UserNotificationCreated`, `.ImportBatchUpdated`) do match.
- **Evidence:**
  ```php
  'title' => $n->title, 'content' => $n->content,           // broadcast: locale string
  'data' => ['title' => $title, 'body' => $body],            // FCM
  ```
  ```dart
  String? type = data.containsKey("type") ? data["type"] : "";
  return AppNotificationContent(type ?? title, body, type ?? "", image ?? "");   // title := ""
  ```
- **Impact:**
  - Foreground pushes on Android and iOS show an empty title; iOS may also show a duplicate system alert.
  - Web realtime toasts appear in whichever language the triggering user had.
  - Push notifications can't deep-link.
- **Fix:** Broadcast the same `NotificationResource` shape. Fix the mobile title bug (`type.isNotEmpty ? type : title`). Add `reference_kind` and `reference_id` to the FCM `data`.
- **Effort:** S

### API-16 Timestamps have no timezone, and formats are mixed
- **Severity:** Medium
- **Location:** backend `Website/Backend/config/app.php:101` (`Africa/Cairo` default), `Website/Backend/app/Http/Resources/Dashboard/CorrectiveWorkOrderResource.php:52-60`, `Website/Backend/app/Models/ExportBatch.php:53-55`, `Website/Backend/app/Http/Resources/Dashboard/SystemLogResource.php:40` ↔ client `Mobile App/tameer_client/lib/core/utils/time_date_helpers.dart:10-14`, `Mobile App/tameer_client/lib/core/utils/app_constants.dart:30`, `Website/Frontend/src/dashboard/sites/components/overview/SiteInformation.tsx:22`
- **Problem:** The backend serialises timestamps in several formats:
  - 93 call sites use `toDateTimeString()` (`Y-m-d H:i:s` in server-local time, no offset).
  - 21 use `toIso8601String()` (with an offset).
  - Scan-QR uses `format('F j, Y')`.
  - Raw model serialisation uses ISO with a Z suffix.

  Both clients parse naive strings as device-local time, and mobile hard-codes an assumption that the server is in Cairo.
- **Evidence:**
  ```php
  'target_resolution_at' => $this->target_resolution_at?->toDateTimeString(),
  'started_at' => $this->started_at?->toIso8601String(),          // ExportBatch
  ```
  ```dart
  static String timeZone = AppConstants.AFRICA_CAIRO_ZONE;
  ```
- **Impact:** SLA due times and created and closed times shift by the zone difference for users outside the server's zone (for example KSA, UTC+3, against Cairo, UTC+2). The bug is subtle and hard to spot.
- **Fix:** Emit ISO-8601 with an offset (or UTC with Z) everywhere, for example via a shared `serializeDate`/helper. Clients then convert to local time.
- **Effort:** M

### API-17 No mobile-safe versioning or rollout path
- **Severity:** Medium
- **Location:** backend `Website/Backend/routes/api.php:16-22`, `Website/Backend/routes/api/v2/api.php:1-5`, `Website/Backend/routes/api/v1/api.php:129-133,255,298-299,306-307` ↔ client `Mobile App/tameer_client/lib/core/utils/app_constants.dart:9-10`, `Mobile App/tameer_client/lib/domain/gateways/remote/header_interceptor.dart:28-33`
- **Problem:**
  - Web and mobile share one `v1` route set.
  - Mobile-only routes (`mobile/*`, `supervisor/*`, `manager/*`) are mixed into it.
  - There are duplicate alias routes: `work-orders/{id}/set-on-hold` and `corrective-work-orders/{id}/set-on-hold` hit the same handler.
  - `v2` is empty.
  - The app sends no version or build header, and there is no minimum-version or force-update check. `package_info_plus` is a dependency but is not used for this.
- **Evidence:**
  ```php
  Route::prefix('v1')->group(fn () => require __DIR__ . '/api/v1/api.php');
  Route::prefix('v2')->group(fn () => require __DIR__ . '/api/v2/api.php');   // v2/api.php is empty
  ```
  ```dart
  static const String prefix = "/api/v1";
  ```
- **Impact:** Any breaking change in a payload the web needs (for example the API-01 or API-03 fixes) has to stay backward-compatible indefinitely. The only alternative is breaking installed apps, with no way to force them to upgrade.
- **Fix:**
  - Send `X-App-Version` and `X-Platform` from the app.
  - Add a `GET /v1/app/config` with `min_supported_version` and force-update UI.
  - Keep breaking mobile changes behind `v2` or additive fields.
  - Remove the duplicate alias routes after mobile migrates.
- **Effort:** M

### API-18 Device-token lifecycle: endpoints unused and tokens not cleaned up
- **Severity:** Medium
- **Location:** backend `Website/Backend/routes/api/v1/api.php:110-111`, `Website/Backend/app/Http/Controllers/Website/Auth/AuthController.php:76-84`, `Website/Backend/app/Services/AuthService.php:440-447` ↔ client `Mobile App/tameer_client/lib/domain/gateways/remote/header_interceptor.dart:31`, `Mobile App/tameer_client/lib/features/auth/bloc/auth_bloc.dart:55-57`
- **Problem:**
  - The token is registered only through the `X-FCM-Token` header at login. `X-Platform` and `X-Device-Name` are never sent.
  - Mobile never calls `POST`/`DELETE auth/device-tokens`, and has no `onTokenRefresh` handling.
  - `logout` deletes only the Sanctum token, not the device token.
- **Evidence:**
  ```php
  public function logout(User $user): void { $token = $user->currentAccessToken(); if ($token) { $token->delete(); } }
  ```
  ```dart
  "X-FCM-Token": localGateway.getFCMToken(),   // only path that registers a token
  ```
- **Impact:** A logged-out device keeps receiving the previous user's work-order push notifications until someone else logs in on it. When FCM rotates a token, pushes stop until the user logs in again.
- **Fix:** Call `DELETE auth/device-tokens` on logout, and/or remove the token server-side in `logout`. Call `POST auth/device-tokens` on `onTokenRefresh`, sending platform and device name.
- **Effort:** S

### API-19 Mixed snake_case and camelCase keys in work-order payloads
- **Severity:** Medium
- **Location:** backend `Website/Backend/app/Http/Resources/Dashboard/CorrectiveWorkOrderResource.php:42-47,67`, `Website/Backend/app/Http/Resources/Dashboard/CorrectiveWorkOrderListResource.php:44-53`, `Website/Backend/app/Http/Resources/Dashboard/WorkOrderAssignmentResource.php:22-23` ↔ client `Mobile App/tameer_client/lib/domain/entities/requests/request_order.g.dart:30-38`, `Website/Frontend/src/dashboard/requests/types/requests.types.ts:107-112`
- **Problem:** The same object carries `created_by` (an id) next to `createdBy` (an object), and likewise `reported_by`/`reportedBy` and `assigned_to`/`assignedTo`. Further camelCase keys are `sparePartsRequests`, `assignedToUser`, `assignedByUser`, `changedByUser` and `requestedByUser`. That is about 10 keys in 5 resources; everything else is snake_case. Both clients have copied the inconsistency.
- **Evidence:**
  ```php
  'created_by' => $this->created_by, ... 'createdBy' => UserResource::make($this->whenLoaded('createdBy')),
  ```
  ```dart
  createdBy: json['createdBy'] == null ? null : CreatedBy.fromJson(json['createdBy'] as Map<String, dynamic>),
  ```
- **Impact:** Field names are hard to predict. Renaming them later becomes a breaking mobile change (see API-17).
- **Fix:** Add snake_case aliases (`created_by_user`, and so on) and deprecate the camelCase keys in a versioned release.
- **Effort:** S

### API-20 Public registration accepts any role, including `super_admin`
- **Severity:** Medium
- **Location:** backend `Website/Backend/app/Http/Requests/Website/Auth/RegisterRequest.php:33`, `Website/Backend/app/Services/AuthService.php:349-352` ↔ client `Mobile App/tameer_client/lib/core/utils/enums.dart:256`
- **Problem:** Mobile offers only `technician` and `client_user` at signup. The unauthenticated `POST auth/register` validates `role` against `UserRoleEnum::all()` and assigns it.
- **Evidence:**
  ```php
  'role' => ['sometimes', 'string', 'in:' . implode(',', UserRoleEnum::all())],
  if (isset($data['role'])) { $user->assignRole($data['role']); }
  ```
  ```dart
  static List<UserRoleEnum> signupRoles = [technician, clientUser];
  ```
- **Impact:** Anyone can register as `super_admin` or `admin`. The account starts INACTIVE, so an administrator who bulk-activates pending users would grant full privileges. A security review should confirm this.
- **Fix:** Restrict the rule to `Rule::in([TECHNICIAN, CLIENT_USER])`.
- **Effort:** S

### API-21 Public, unauthenticated debug routes in the production API
- **Severity:** Medium
- **Location:** backend `Website/Backend/routes/api/v1/api.php:59-81,84-90` ↔ client: none (no client calls them)
- **Problem:** `GET /api/v1/test-notification-mail` sits outside any auth group. Each request sends a real notification and email to `User::first()`. `GET /api/v1/test-reverb` broadcasts a test event. Unlike `web.php:63-66`, neither route is restricted to the `local` environment. Both are also listed in the OpenAPI spec.
- **Evidence:**
  ```php
  Route::get('/test-notification-mail', function () { $user = User::first(); ... event(new NotificationEvent(... sendEmail: true)); });
  Route::get('test-reverb', function () { ... event(new TestReverbEvent($user->id, ...)); });
  ```
- **Impact:** An anonymous caller can spam the first user (usually the super admin) with notifications and emails, only limited by the 60/min guest rate limit.
- **Fix:** Delete these routes, or wrap them in `if (app()->environment('local'))` plus auth.
- **Effort:** S

### API-22 Dead client code targeting missing or mismatched endpoints
- **Severity:** Low
- **Location:** backend `Website/Backend/routes/api/v1/api.php:140-142,319`, `Website/Backend/app/Http/Controllers/Website/General/Media/MediaController.php:36-44`, `Website/Backend/app/Http/Resources/Dashboard/AssetResource.php:24` ↔ client `Website/Frontend/src/dashboard/companies/api/companies.api.ts:16-25`, `Website/Frontend/src/dashboard/ppms/hooks/ppmsMutations.ts:38-48`, `Mobile App/tameer_client/lib/domain/gateways/remote/header_interceptor.dart:70-76`, `Mobile App/tameer_client/lib/domain/gateways/remote/remote_gateway.dart:119-123`, `Mobile App/tameer_client/lib/domain/entities/orders/order.dart:79-81`
- **Problem:** None of these is reachable from the UI today, but each would fail if wired up:
  - The web calls `GET companies/template` and `POST companies/import`, which don't exist. The only caller, `ImportCompaniesModal`, is never rendered.
  - The web hook `useUpdateOpenPPM` sends `PUT work-orders/{id}/work-orders/{taskId}`; the real route is `…/tasks/{taskId}`. The hook is unused.
  - Mobile token refresh calls `/api/auth/refresh-token`. That route doesn't exist, has no `v1`, and its Dio instance has no `baseUrl`; storing the refresh token is commented out.
  - Mobile `uploadFiles` sends part `file` and reads `path`, while the backend expects `files[]` and returns `paths`. It has no callers.
  - Mobile `Asset.serial_number` is mapped from `site_code`, but the backend sends `serial_number`.
- **Evidence:**
  ```ts
  openWorkOrdersApi.put(`/${id}/work-orders/${data.taskId}`, data)
  ```
  ```dart
  @JsonKey(name: 'site_code') final String? serial_number;   // Asset
  ```
- **Impact:** None today, but anyone who wires these up later will get failures.
- **Fix:** Delete the dead code or correct the paths and keys.
- **Effort:** S

### API-23 Backend endpoints not used by either client (75 of 252 handlers)
- **Severity:** Low
- **Location:** backend `Website/Backend/routes/api/v1/api.php` (various) ↔ clients: none
- **Problem:** 75 handlers have no caller in web or mobile; the count merges apiResource PUT/PATCH twins and covers about 30% of the API. Examples:
  - the `zones` apiResource, the `work-permit-tasks` CRUD, template and import, and the `asset-media` CRUD plus bulk
  - `settings/client-info|notification-settings|security` (the web uses `PUT companies/{id}` instead)
  - `PATCH me` (switch current site)
  - `auth/verify-reset-otp` and `auth/reset-password`: mobile calls only `forgot-password`, so the reset flow can't be completed in-app
  - `mobile/dashboard/stats` and `mobile/reports` ("mobile-only", but not called by the app)
  - `system-logs`, `users/technicians`, `users/{id}/assign-sites`, `incidents/contributing-factors`, `corrective-work-orders/{id}/spare-parts-requests`
- **Evidence:** Diff of the parsed route inventory against client call sites. The full list is in the Commands run section.
- **Impact:** Extra code to secure and maintain. Some of these look like intended features that were never finished in the clients, notably password reset and current-site switching.
- **Fix:** Triage each one: delete it, document it as admin/API-only, or add the missing client flow.
- **Effort:** M

### API-24 Docs drift, and a GET endpoint with side effects
- **Severity:** Low
- **Location:** backend `Website/Backend/docs/api/openapi.json`, `Website/Backend/docs/api/README.md`, `Website/Backend/app/Models/WorkOrder.php:588,614-621`, `Website/Backend/app/Http/Controllers/Dashboard/Notifications/NotificationController.php` (`show`), `Website/Backend/postman/*.json` ↔ client `Website/Frontend/src/dashboard/ppms/hooks/ppmsQueries.ts:71`, `Mobile App/tameer_client/lib/domain/gateways/remote/remote_gateway.dart:255-256`
- **Problem:**
  - OpenAPI is missing `GET open-ppms/technicians`, `GET open-ppms/{id}/technicians` (which the web uses) and `GET corrective-work-orders/{id}/technicians`. The spec was generated before these routes were added, and the generator needs `vendor/` to run.
  - The README documents `sla_performance.response/resolution`, but the code returns `response_time/resolution_time`.
  - The README error table omits 400, 405 and 409, and the `scan-qr` 200-with-`success:false` convention.
  - The Postman collections cover only 14 endpoints. Those are accurate. `PPM_WORK_ORDER_ASSIGNMENT_API_EXAMPLES.md` is hand-written but still matches current routes.
  - `GET notifications/{id}` marks the notification as read. Mobile uses it as `markNotificationAsRead`, and the web calls it from a mutation, so a prefetch or retry silently changes state.
- **Evidence:**
  ```php
  return ['response_time' => [...], 'resolution_time' => [...]];   // WorkOrder::slaPerformance
  ```
  ```dart
  @GET("${AppConstants.prefix}/notifications/{id}")
  Future<HttpResponse<GeneralResponse>> markNotificationAsRead(@Path("id") int id);
  ```
- **Impact:** Minor confusion for integrators, plus unintended read-marking.
- **Fix:**
  - Run `composer docs:api` in CI and fail on a diff.
  - Fix the README keys.
  - Add `PATCH notifications/{id}/read` and make `show` side-effect-free.
- **Effort:** S

## Needs confirmation

- **Production timezone (API-16).** `APP_TIMEZONE` may be overridden in the production `.env`, which I did not read. The size of the offset depends on that value and on where users are.
- **Validation fallback (API-07).** This rests on Laravel 10's translator not consulting the framework's English files when both the locale and the fallback are `ar`. I couldn't confirm it at runtime because `vendor/` isn't installed.
- **Edit User company field.** `Website/Frontend/src/dashboard/users/pages/EditUser.tsx:37` prefills `company_id` from `userData.data.company_id`. The Dashboard `UserResource` doesn't return `company_id` (only `current_site.company`), so the company select starts empty. The cost may be limited; check whether editing an `admin` user fails the "company_id required for admin" rule in `UpdateUserRequest.php:52`.
- **Hard-coded asset category parent.** Mobile requests `asset-categories?level=sub_category&parent_id=1` (`remote_gateway.dart:224`). This assumes category id 1 is the right parent in every tenant database.
- **Web OTP gating.** `LoginForm.tsx:14,25` reads `two_factor_required` from pre-login auth state inside `onSuccess`, so the value is stale. A protected-route guard may correct this, but I didn't trace it; it is related to API-06.
- **Corrective `priority` validation.** `StoreCorrectiveWorkOrderRequest.php:43` validates `priority` as `['required','integer']` with no `Rule::in(WorkOrderPriorityEnum::all())`. The clients send 1–4, but the server accepts any integer.

## Commands run

- `php artisan route:list --json`: failed, because `vendor/autoload.php` is missing. I parsed the route files instead.
- Python parser over `routes/api/v1/api.php`: 271 method+URI routes (252 handlers after merging PUT/PATCH); `v2/api.php` is empty.
- `grep -rn "super(" Website/Frontend/src`: 30 `HttpClient` resource bases.
- `grep -rnoE "<x>Api.(get|post|put|patch|delete)(…)"` plus a check for multi-line generic calls: 157 distinct web endpoints.
- Read `remote_gateway.dart` (Retrofit): 48 distinct mobile endpoints, plus the refresh-token call in `header_interceptor.dart`.
- Python diff of client calls against routes: 4 missing or wrong-method client calls; 75 unused backend handlers; 24 endpoints shared by both clients.
- Python diff of `docs/api/openapi.json` paths against routes: 268 of 271 covered; 3 technicians routes missing.
- `cmp docs/api/openapi.json public/api-docs/openapi.json`: identical.
- Python listing of the Postman collections: 14 requests, all matching current routes.
- Python diff of TS interface keys against Resource keys (7 types): at most 5 key gaps per type.
- Grep of backend enum constants against `enums.dart` and the TS constants: drift found in ContractType, WorkingHoursType, roles and site status.
- Grep counts: `responseData(` 83, `showMessage(` 189, Resource returns 168, `response()->json(` 15, `toDateTimeString` 93, `toIso8601String` 21, `getTranslations(` 70, forced `'en'` 9.
- `ls Website/Backend/lang/{en,ar}`: `validation.php` exists only under `en`.
- Grep for `two_factor_verified_at`: no enforcement middleware.
- Grep of `app/Events` and `routes/channels.php` against the web Echo hooks: channel and event names match; the payload `*_i18n` keys are absent.
- Unused backend handlers (75), grouped:
  - **Auth:** auth/verify-reset-otp, auth/reset-password, DELETE auth/delete-account (mobile uses POST), DELETE auth/sessions, POST/DELETE auth/device-tokens, PATCH me.
  - **Debug:** test-notification-mail, test-reverb.
  - **Reports and batches:** reports/dashboard/cards/{key}/details, mobile/dashboard/stats, mobile/reports, import-batches/{uuid} (the web uses the websocket instead).
  - **Settings, sites, zones:** settings/client-info, settings/notification-settings, settings/security, sites/{id}/assign-manager, GET site-service-slas/{id}, the zones resource (5).
  - **Buildings, floors, units, departments:** GET buildings/{id}, GET floors, GET floors/{id}, GET units, GET units/{id}, GET departments/{id}.
  - **Users:** users/technicians, users/bulk-activate, users/{id}/assign-sites, users/{id}/assign-departments, DELETE users/{u}/sites/{s}.
  - **Supervisor and system:** supervisor/profile, supervisor/dashboard, system-logs (2).
  - **Reference data:** GET asset-categories/{id}, company-industries.
  - **PPM and technicians:** ppm-plans/{id}/technicians, open-ppms/technicians.
  - **Incidents:** incidents/contributing-factors, incidents/{id}/media.
  - **Checklists and maintenance tasks:** checklists/filter-assets, the maintenance-tasks CRUD (5).
  - **Work permits:** work-permits/{id}/attach-assets, sync-assets, DELETE work-permits/{id}/assets/{assetId}, work-permit-tasks (template, import and CRUD: 7).
  - **Corrective work orders:** corrective-work-orders/{id}/technicians, PUT/PATCH and DELETE corrective-work-orders/{id}, corrective-work-orders/{id}/set-on-progress, corrective-work-orders/{id}/spare-parts-requests (GET and POST).
  - **Work-order tasks:** DELETE work-orders/{id}/tasks/{taskId}.
  - **Assets:** assets/{id}/ppm-plans, the asset-media CRUD (5), asset-media/bulk, assets/{id}/media.
