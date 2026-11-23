# Frontend (React)

## Summary

`Website/Frontend` is a React 19 + Vite 7 SPA. It has 426 TS/TSX files and about 48k lines. The code is organised into feature folders, React Query holds all server state, and nearly every page route is lazy-loaded. The structure is sound, but several correctness problems affect users today:

- **Build:** the production build and the type-check both fail on a case-sensitive (Linux) file system.
- **Real-time:** the Echo/Reverb client is created at import time with a `null` token, so notifications and import updates stop working after every fresh login until the page is reloaded.
- **Cache leak:** logout does not clear the React Query cache, so the next user on the same tab can see the previous user's data.
- **Permissions:** four permission names used by routes, tabs and sections do not exist in the backend, so those screens are unreachable for everyone, including super admin.

Error handling is thin. No route has an error boundary, only 2 pages render query errors, the axios interceptor crashes on network errors, and Laravel 422 errors are never mapped to form fields. 2FA is enforced only by SPA routing: the API issues a full-ability token before the OTP check (Critical; the fix is in the backend). Performance is acceptable thanks to route splitting, but every page, including `/login`, loads about 1.67 MB raw / about 490 KB gzip of JS. The cause is a `manualChunks` rule that forces almost every dependency into one 1.35 MB vendor chunk. Accessibility needs work: key widgets are mouse-only (technician picker, hierarchy rows, notification items), about 36 icon-only buttons have no name, primary buttons reach only 3.74:1 contrast, and `<html lang>` never switches to Arabic.

**Ratings:** Code quality: **Needs work** · Performance: **Fair** · Accessibility: **Needs work**

## Strengths

- **Routes are code-split.** About 50 page routes use `React.lazy` + `Suspense` (e.g. `Website/Frontend/src/dashboard/sites/routes/sites_routes.tsx:4-16`). Recharts is isolated in a lazily loaded `vendor-visuals` chunk. React Query devtools are not shipped in production: no devtools code was found in `dist`.
- **Server state lives only in React Query.** Redux holds no server data. Each feature has its own `api/` + `hooks/` (`*Queries.ts` / `*Mutations.ts`) built on a shared `HttpClient`, and mutations consistently invalidate by key prefix.
- **Form basics are solid.** 170 of 181 inputs sit inside Chakra `Field.Root`/`BaseField`, so labels are programmatically associated. 44 of 46 submit buttons use `loading`/`disabled`, which prevents double submits. Most deletes go through `BaseConfirm` or `Delete*Dialog` on top of Chakra `Dialog`, which traps and restores focus.
- **No obvious XSS sinks.** There is no `dangerouslySetInnerHTML`/`innerHTML`, no open redirect after login, and only 5 `console.error` calls.
- **TypeScript and list handling.** `strict: true` with zero `@ts-ignore`. The React Compiler is enabled. List endpoints are paginated, and `VirtualizedList` (`@tanstack/react-virtual`) is used for long lists in 9 places.

## Findings — Code quality

### FE-01 2FA is enforced only by SPA routing; the API accepts the pre-OTP token
- **Severity:** Critical (cross-cutting; the fix belongs in the backend, which the backend reviewer may also report)
- **Location:** `Website/Frontend/src/dashboard/auth/hooks/auth.hooks.ts:16` (token stored immediately at login), `Website/Frontend/src/core/routes/ProtectedRoutes.tsx:40-42` (the only gate), `Website/Frontend/src/dashboard/auth/components/OTPForm.tsx:107-116` (client flips `two_factor_verified` itself); backend: `Website/Backend/app/Services/AuthService.php:100-110`, `Website/Backend/routes/api/v1/api.php:97,123`, `Website/Backend/app/Http/Kernel.php:56-70`
- **Problem:** Login always returns a full-ability Sanctum token, even when 2FA is required. No middleware checks `two_factor_verified_at`: the route groups use only `auth:sanctum`, `license` and `current.site`. The `<Navigate to="/verify-2fa">` in the SPA is the only enforcement.
- **Evidence:**
  ```php
  // AuthService.php:100-110
  'two_factor_verified_at' => $twoFactorRequired ? null : now(),
  ...
  $token = $user->createToken('auth-token', [ValidateLicenseKey::LICENSED_ABILITY])->plainTextToken;
  if ($twoFactorRequired) { $this->sendTwoFactorCode($user); }
  ```
  ```ts
  // ProtectedRoutes.tsx:40
  if (shouldVerify2FA && location.pathname !== "/verify-2fa") return <Navigate to="/verify-2fa" replace />;
  ```
- **Impact:** Anyone with a stolen password can call `/api/v1/*` directly with the token from the login response. Company-level "2FA required" gives no protection.
- **Fix:** Backend: issue a limited token (e.g. ability `2fa:pending`) and add an `EnsureTwoFactorVerified` middleware to every group except `/auth/2fa/*`, `/auth/logout` and `/auth/profile`. Frontend: after OTP success, call `invalidateQueries(["user"])` instead of hand-patching the cache. Have the interceptor send a `403 two_factor_required` response to `/verify-2fa`.
- **Effort:** M

### FE-02 Production build and type-check fail on Linux (import-path casing) and duplicate "(2)" files
- **Severity:** High (Critical if CI or deploys run on Linux)
- **Location:** `Website/Frontend/src/core/components/ui/provider.tsx:5`, `Website/Frontend/src/core/Theme/recipes/index.ts:1`, `Website/Frontend/src/core/layouts/MainLayout.tsx:3`, `Website/Frontend/src/core/hooks/useSidebarItems.tsx:16`; six byte-identical copies such as `Website/Frontend/src/core/Theme/recipes/index (2).ts`, `Website/Frontend/src/core/Theme/theme (2).ts`, `Website/Frontend/src/core/components/layout/Sidebar/Sidebar (2).tsx`
- **Problem:** The imports use `@/core/theme/...` and `layout/sidebar/...`, but the folders on disk are `Theme/` and `Sidebar/`. This only resolves on case-insensitive file systems (macOS/Windows). The `(2)` copies are included by `"include": ["src"]` and fail too.
- **Evidence:**
  ```
  $ npx tsc -b
  src/core/Theme/recipes/index (2).ts(1,30): error TS2307: Cannot find module '@/core/theme/recipes/buttonRecipe'
  src/core/components/ui/provider.tsx(5,19): error TS2307: Cannot find module '@/core/theme/theme'
  src/core/layouts/MainLayout.tsx(3,21): error TS2307: Cannot find module '../components/layout/sidebar/Sidebar'
  $ npx vite build
  [vite]: Rollup failed to resolve import "@/core/theme/theme" from ".../src/core/components/ui/provider.tsx"
  ```
- **Impact:** `npm run build` (`tsc -b && vite build`) fails in any Linux CI, Docker image or hosting build. The frontend has no CI at all (the only pipeline is `Website/Backend/bitbucket-pipelines.yml`), so this went unnoticed. In a scratch copy with the casing fixed, tsc still failed on `index (2).ts`.
- **Fix:** Correct the four import paths, or `git mv` the folders to lowercase. Delete the six `(2)` files. Add a Linux CI job running `npm ci && npm run lint && npm run build`.
- **Effort:** S

### FE-03 Logout leaves the React Query cache populated, so the next user sees the previous user's data
- **Severity:** High
- **Location:** `Website/Frontend/src/dashboard/auth/hooks/auth.hooks.ts:24-38`; called from `Website/Frontend/src/core/components/layout/Sidebar/Sidebar.tsx:157` and `Website/Frontend/src/dashboard/auth/pages/OTPPage.tsx:38`; defaults in `Website/Frontend/src/main.tsx:24-27`
- **Problem:** Logout removes only the `["user"]` query and navigates client-side, with no reload. Every other cached query stays. `staleTime` is 2 minutes and `gcTime` is 15 minutes, and query keys contain no user, company or site.
- **Evidence:**
  ```ts
  onSuccess: () => {
    localStorage.removeItem("token");
    queryClient.setQueryData(["user"], null);
    queryClient.removeQueries({ queryKey: ["user"] });
  },
  ```
- **Impact:** On shared workstations (control rooms, front desks), user B logging in on the same tab immediately sees user A's lists, details and dashboard figures, which may belong to another tenant. Within the 2-minute stale window nothing is refetched at all. The token also stays in storage if the logout request fails (no `onSettled`).
- **Fix:** In `onSettled` (and in the 401 handler), call `localStorage.removeItem("token")`, `queryClient.clear()` and disconnect Echo (see FE-04). Optionally prefix query keys with `user.id`/`current_site_id`.
- **Effort:** S

### FE-04 Real-time (Echo/Reverb) is broken after login, opens duplicate sockets, and never leaves channels
- **Severity:** High
- **Location:** `Website/Frontend/src/core/websocket/echoClient.ts:3-23`, `Website/Frontend/src/core/hooks/useUserNotification.ts:8,17,35`, `Website/Frontend/src/core/hooks/useImportStatus.tsx:10,23,79`; unused duplicate `Website/Frontend/src/dashboard/auth/hooks/acho.ts`
- **Problem:** `createEcho()` runs at module scope in two modules. Both are imported eagerly through `ProtectedRoutes` when the app starts, including on `/login`. Each reads the token once, so it is `null` before login, and the auth header is fixed at construction. After an SPA login, every `/broadcasting/auth` call is sent with `Bearer null`. Two Pusher connections are opened, even for anonymous visitors. Cleanup only calls `stopListening`: `echo.leave()` and `disconnect()` are never called, including on logout. The host and app key are hardcoded (values redacted) instead of read from `VITE_*`.
- **Evidence:**
  ```ts
  // echoClient.ts
  const token = localStorage.getItem("token");          // read once
  return new Echo({ broadcaster: "reverb", key: "<redacted>", wsHost: "<redacted>", ...
    auth: { headers: { Authorization: `Bearer ${token}` } } });
  // useUserNotification.ts:8 and useImportStatus.tsx:10
  const echo = createEcho();
  ```
- **Impact:** After every normal login, notification toasts, unread-badge refreshes and import-status updates silently stop until a full reload. Private-channel subscriptions survive logout. Dev and staging builds connect to the production socket host.
- **Fix:** Create one Echo instance in a provider after authentication, using `authorizer` or `auth.headers` read lazily from the current token. Call `echo.leave(channel)` in effect cleanup and `echo.disconnect()` on logout. Read `VITE_REVERB_HOST/KEY/PORT`. Delete `acho.ts`.
- **Effort:** M

### FE-05 Routes, menus and sections use permission names the backend does not have
- **Severity:** High
- **Location:** `Website/Frontend/src/dashboard/sites/routes/sites_routes.tsx:122` (`work_permits.view`), `:131` (`incidents.view`); `Website/Frontend/src/dashboard/sites/pages/siteDetails/SiteDetails.tsx:56` (`work_permits.view`); `Website/Frontend/src/dashboard/settings/pages/GeneralSettengs.tsx:23` (`settings.company_info`; the backend has `settings.client_info`); `Website/Frontend/src/core/routes/DynamicRootRedirect.tsx:19` (`view_details`), `:15-16` (`users.view_details` used for `/open-ppms` and `/ppms`)
- **Problem:** I compared the 71 distinct permission strings in the frontend with `Website/Backend/app/Enums/PermissionEnum.php` plus the super-admin extras in `Website/Backend/app/Http/Resources/Website/UserResource.php:24-30`. Four exist nowhere: `work_permits.view`, `incidents.view`, `settings.company_info`, `view_details`. The checks are also inconsistent with each other. The Sites index route requires `companies.view_details` (`sites_routes.tsx:41`), the sidebar shows Sites for `sites.view_list` (`useSidebarItems.tsx:53`), and the root redirect uses `sites.view_details` (`DynamicRootRedirect.tsx:13`).
- **Evidence:**
  ```ts
  { path: "safety",    element: <WorkPermit />, permission: "work_permits.view" },   // sites_routes.tsx:122
  { path: "incidents", element: <Incidents />,  permission: "incidents.view" },      // sites_routes.tsx:131
  <PermissionGuard permission="settings.company_info"><CompanyInformation /></PermissionGuard>
  ```
- **Impact:** For every user, including super admin: `/sites/:id/safety` and `/sites/:id/incidents` show 404, the Site → Safety tab is hidden, and the Company Information card never renders. With custom roles, menu items can lead to a 404.
- **Fix:** Generate a typed `permissions.ts` from the backend enum (or expose it through an endpoint) and type `permission` as that union. Drive routes, sidebar and redirect from one map. Add a test asserting every frontend permission string exists in the backend list.
- **Effort:** S–M

### FE-06 No route error boundaries, and query errors are almost never rendered
- **Severity:** High
- **Location:** `Website/Frontend/src/core/routes/index.tsx:44-72` (no `errorElement`; searching for `errorElement|ErrorBoundary` gives 0 results); lazy routes such as `Website/Frontend/src/dashboard/sites/routes/sites_routes.tsx:4-16`; `Website/Frontend/src/core/components/ui/tables/BaseTable.tsx:483`
- **Problem:** Any render exception, or a failed lazy-chunk fetch, falls through to React Router's default "Unexpected Application Error!" screen. Lazy chunks fail after a redeploy, when old hashed files are gone. That screen replaces the whole app, sidebar included. `isError` appears 0 times in `.tsx` files, and only `PPMDetails.tsx:57` and `ChecklistView.tsx:54` read `error`.
- **Evidence:**
  ```tsx
  {items.length === 0 && !isLoading && <BaseEmptyState />}   // BaseTable.tsx:483 – also shown when the query failed
  ```
- **Impact:** Users get a dead, unstyled English error page with no way to recover after deployments or on a single unexpected `null`. Failed list queries look like "no data".
- **Fix:** Add an `errorElement: <RouteError/>` to the root and `MainLayout` routes, with a reload button when the error is a chunk-load failure. Wrap `lazy()` in a helper that retries the import or reloads once. Add an `isError` branch with a Retry action to `BaseTable` and the detail pages.
- **Effort:** M

### FE-07 Axios interceptor crashes on network errors, spams toasts, and lacks timeouts and cancellation
- **Severity:** Medium
- **Location:** `Website/Frontend/src/core/api/API.ts:5-7,33-62`; `Website/Frontend/src/core/api/HttpClient.ts:14-28`; `Website/Frontend/src/main.tsx:25`
- **Problem:**
  - `error.response.data.message` is read before any null check, so network, CORS and timeout errors throw a `TypeError` inside the handler.
  - Every failure shows a toast, including each React Query retry (`retry: 1`, so 2 identical toasts) and 422 responses.
  - Every non-GET response with a `message` field shows a global success toast.
  - Toast titles "Success" and "Error" are hardcoded in English.
  - A 401 triggers a hard reload to `/login` with no return URL, and 403 is not handled separately.
  - There is no `timeout`, and `signal` is never passed (0 uses), so search requests race.
  - `baseURL` becomes `"undefined/api/"` if `VITE_BASE_URL` is unset.
- **Evidence:**
  ```ts
  function onRejected(error) {
    toaster.create({ title: "Error", description: error.response.data.message, type: "error" });
    if (error.response && error.response.status === 401) {
      localStorage.removeItem("token");
      window.location.href = "/login";
  ```
- **Impact:** No feedback when offline or when the backend is down. Callers receive a `TypeError` instead of an `AxiosError`. Errors show up as duplicate, untranslated toasts. Stale search responses can overwrite newer ones.
- **Fix:** Guard with `error.response?.`. Normalise errors into `{status, message, fieldErrors}`. Toast only for unhandled errors, with a toast `id` to dedupe and messages through `i18n.t`. Pass `signal` from `queryFn` through `HttpClient`. Set `timeout` and add a typed `src/vite-env.d.ts`.
- **Effort:** M

### FE-08 API layer types are wrong, and TypeScript escape hatches are widespread
- **Severity:** Medium
- **Location:** `Website/Frontend/src/core/api/HttpClient.ts:14-28`, `Website/Frontend/src/dashboard/auth/api/auth.api.ts:24-27`, `Website/Frontend/src/dashboard/auth/types/auth.types.ts:17`, `Website/Frontend/src/dashboard/auth/context/AuthProvider.tsx:31,36-37`, `Website/Frontend/src/dashboard/sites/hooks/sitesMutations.ts:16`
- **Problem:** `HttpClient` methods declare `Promise<R>` but actually return `AxiosResponse<any>`, so every response type is hand-shaped around the axios wrapper. The result is `data?.data?.data` chains (21 files) and hacks such as `User.data?: User`, which `me()` relies on even though it claims to return `User`. Measured with the TypeScript AST:
  - 211 `any` keywords in 72 files. The most are in `UsersStep.tsx` (14), `ppmsMutations.ts` (13), `PPMPlanForm.tsx` (12) and `sitesMutations.ts` (12).
  - 181 `as` casts (33 of them `as any`) in 110 files.
  - 62 non-null `!` assertions.
  - 0 `@ts-ignore`.

  `eslint.config.js:20-23` turns off `no-explicit-any` and `no-unused-vars`. Mutation inputs are typed `data: any`.
- **Evidence:**
  ```ts
  get<R>(path = "", params?): Promise<R> { return Axios.get(this.baseUrl(path), { params }); } // really AxiosResponse<any>
  async me(): Promise<User> { const res = await this.get<UserResponse>("/profile"); return res.data; } // actually {data: User}
  ```
- **Impact:** The compiler cannot catch API-shape mismatches. Refactors are risky, and runtime `undefined` access is common, which feeds FE-06.
- **Fix:** Unwrap in one place, e.g. `async get<R>(p, params, signal) { const { data } = await Axios.get<R>(...); return data; }` with `ApiResponse<T> = { data: T; meta?: MetaType; message?: string }`. Type mutation payloads, re-enable `no-explicit-any` as a warning, and consider `noUncheckedIndexedAccess`.
- **Effort:** L (M if done incrementally per feature)

### FE-09 Forms: Laravel 422 errors never reach fields, validation is inconsistent, and private RHF APIs are used
- **Severity:** Medium
- **Location:**
  - `setError(` has 0 uses and no code reads `response.data.errors`.
  - `zodResolver` appears in only 6 of the 64 `useForm` files (e.g. `Website/Frontend/src/dashboard/sites/pages/EditSite.tsx`). The rest use inline `register` rules, 24 of them with English literals (e.g. `Website/Frontend/src/dashboard/auth/components/LoginForm.tsx:55,65`), or no validation at all (e.g. `Website/Frontend/src/dashboard/users/pages/AddUser.tsx`).
  - `Website/Frontend/src/dashboard/users/components/CompanyAndSiteAssignment.tsx:174,245` writes to `control._formValues`.
  - A Redux flag plus a global `form="base-form"` id: `Website/Frontend/src/core/components/layout/pages/PageHeader.tsx:24,47`, `Website/Frontend/src/dashboard/companies/components/EditCompanyForm.tsx:87-97,102`.
- **Problem:** Server-side validation surfaces only as one toast with Laravel's first message. Writing to `_formValues` bypasses re-render, dirty state and validation. Several forms share the DOM id `base-form` (`RegisterNewAssetModal.tsx:215`, `EditAsset.tsx:176`, `BaseSteps.tsx:104`).
- **Evidence:**
  ```ts
  control._formValues.current_site_id = newIds[0];   // CompanyAndSiteAssignment.tsx:174
  ```
- **Impact:** Users cannot tell which field failed, especially screen-reader users (the toast auto-dismisses). The primary-site value can be submitted without being validated or shown.
- **Fix:** Add `applyServerErrors(err, setError)` to map `errors: {"a.b": [msg]}` onto fields and call it in mutation `onError`. Standardise on zod schemas with i18n messages. Use `setValue("current_site_id", v, { shouldValidate: true, shouldDirty: true })`. Pass `formId` and `isPending` as props instead of using Redux.
- **Effort:** M

### FE-10 Lint fails (51 errors, 33 warnings), including real bugs
- **Severity:** Medium
- **Location:** `Website/Frontend/src/dashboard/sites/components/Buildings_Floors/BuildingRow.tsx:28-29`, `.../FloorRow.tsx:28-29`, `Website/Frontend/src/dashboard/users/components/UsersFilters.tsx:170`, `Website/Frontend/src/dashboard/assets/pages/Assets.tsx:43,61`, `Website/Frontend/src/dashboard/ppms/pages/ChecklistView.tsx:58`
- **Problem:**
  - **Conditional hooks:** `useIsMutating(a) > 0 || useIsMutating(b) > 0` calls the second hook only sometimes. This is latent today because no mutation uses `delete-building`/`delete-floor` keys, so `isDeleting` is dead code that is always false. Adding the key would crash with "Rendered fewer hooks".
  - **Constant expression:** `[Number(x) ?? ""]` always yields `[0]` when the filter is empty.
  - **set-state-in-effect (27 errors):** URL→state syncing causes extra renders and flicker.
  - **preserve-manual-memoization:** the React Compiler bails out of `ChecklistView`.
- **Evidence (`npx eslint . -f json`):**
  - 27 react-hooks/set-state-in-effect
  - 27 react-hooks/exhaustive-deps (warnings)
  - 8 no-non-null-asserted-optional-chain
  - 7 react-refresh/only-export-components
  - 6 react-hooks/incompatible-library (warnings)
  - 3 no-empty-object-type
  - 2 react-hooks/rules-of-hooks
  - 2 no-unused-expressions
  - 1 preserve-manual-memoization
  - 1 no-constant-binary-expression
- **Impact:** Lint cannot gate merges, and the latent hook crash and broken filter values remain.
- **Fix:** Compute `isDeleting` from a single `useIsMutating({ predicate })`. Read filters directly from `useSearchParams` instead of mirroring them into state. Fix the error-level rules and run lint in CI.
- **Effort:** M

### FE-11 The optimistic "mark as read" for notifications is broken
- **Severity:** Medium
- **Location:** `Website/Frontend/src/core/components/layout/Notifications/hooks/notificationMutation.ts:12-15,29-63`; real key at `.../hooks/notificationQueries.ts:27`
- **Problem:**
  - It reads and writes the exact key `["notifications"]`, but the queries use `["notifications", page, per_page, is_read]`.
  - The map sets `read_at: null`, which changes nothing.
  - `onError`'s first argument is the error, not the context, so an `Error` object gets written into the cache.
  - "Mark as read" is sent as a GET.
  - Mark-all does not invalidate the unread count.
- **Evidence:**
  ```ts
  queryClient.setQueryData(["notifications"], (old: any) => ...
     n.id == +id && n.read_at === null ? { ...n, read_at: null } : n,
  onError: (context) => { if (context) queryClient.setQueryData(["notifications"], context); },
  ```
- **Impact:** There is no optimistic feedback, the cache gets polluted, and the unread badge stays stale (made worse by FE-04).
- **Fix:** Use `setQueriesData({ queryKey: ["notifications"] }, …)` with `read_at: new Date().toISOString()` and a proper `onError(err, vars, ctx)`. Invalidate `unread-notifications-count` in both mutations. Ask the backend for `PATCH /notifications/{id}/read`.
- **Effort:** S

### FE-12 i18n gaps: hardcoded strings, locale detection, date and number formatting
- **Severity:** Medium
- **Location:**
  - Hardcoded strings (about 215 in 69 files) in `Website/Frontend/src/dashboard/auth/pages/OTPPage.tsx`, `.../settings/components/NotificationSettings.tsx`, `.../sites/components/overview/SLAModal.tsx`, `Website/Frontend/src/core/components/layout/Sidebar/Sidebar.tsx:160`, `Website/Frontend/src/core/components/layout/Notifications/NotificationsPanel.tsx:261-277`.
  - English-only page titles in `Website/Frontend/src/core/layouts/MainLayout.tsx:7-31`.
  - Detection setup in `Website/Frontend/src/core/lib/i18n.ts:6-9` and `Website/Frontend/src/core/components/ui/LanguageSwitcher.tsx:42-45`.
  - Dates in `Website/Frontend/src/dashboard/reports/dashboard/components/DateRangeFilter.tsx:66`.
- **Problem:** An AST scan found 115 JSX text nodes, 100 literal `label`/`placeholder`/`title`/`aria-label` attributes and 13 toast titles that do not go through `t()`. Other issues:
  - i18n has no `supportedLngs` or `load: 'languageOnly'` setting.
  - `LanguageSwitcher` forces any regional code, such as `ar-SA`, to **English**.
  - Dates use 20 `moment().format()` calls with at least 3 fixed formats (`CompanyDetails.tsx:225` "DD MMM YYYY", `LoginInformation.tsx:28` "DD/MM/YYYY", `AssetsTable.tsx:213` "YYYY-MM-DD").
  - `moment.locale(i18n.language)` has no effect because `moment/locale/ar` is never imported.
  - There are 11 `toLocale*String()` calls without a locale argument (e.g. `WorkPermitTable.tsx:143`) and `core/utils/main.constants.ts:1` formats the same way.
- **Evidence:**
  ```ts
  if (i18n.language.includes("-")) { i18n.changeLanguage("en"); }   // LanguageSwitcher.tsx:43-45
  ```
- **Impact:** Arabic users see mixed-language screens, are switched to English on first visit, and see inconsistent, non-localised dates.
- **Fix:** Initialise with `supportedLngs: ["en","ar"], nonExplicitSupportedLngs: true, load: "languageOnly"`. Add central `formatDate`/`formatNumber` helpers using `Intl.*` with `i18n.language`. Add `eslint-plugin-i18next` (`no-literal-string`). Translate page titles.
- **Effort:** M

### FE-13 Bearer token is stored in localStorage and the query cache is exposed on `window`
- **Severity:** Medium
- **Location:** `Website/Frontend/src/dashboard/auth/hooks/auth.hooks.ts:16,45`, `Website/Frontend/src/core/api/API.ts:14`, `Website/Frontend/src/core/websocket/echoClient.ts:4`, `Website/Frontend/src/main.tsx:37`
- **Problem:** The long-lived Sanctum token sits in `localStorage`. `window.__TANSTACK_QUERY_CLIENT__ = queryClient` is set in production builds, which exposes all cached tenant data to any script on the page.
- **Evidence:** `localStorage.setItem("token", data.data.token);` and `window.__TANSTACK_QUERY_CLIENT__ = queryClient;`
- **Impact:** Any XSS, compromised dependency or malicious extension can steal the token and read cached data. The lack of `innerHTML` sinks lowers the likelihood but not the impact.
- **Fix:** Prefer Sanctum SPA cookie auth (HttpOnly, SameSite, CSRF). Otherwise use short-lived tokens with server-side expiry. Set the global only under `import.meta.env.DEV`. Add a CSP.
- **Effort:** M–L

### FE-14 Module boundaries, dead code and duplication
- **Severity:** Medium
- **Location:**
  - API calls that cross features: `Website/Frontend/src/dashboard/sites/hooks/sitesMutations.ts:2-6` (imports buildings/floors/units APIs from `requests`).
  - Shared core code that depends on features: `Website/Frontend/src/core/components/ui/form/BaseMultipleImageUpload.tsx` (depends on `dashboard/media`).
  - Duplicated import modals: `Website/Frontend/src/dashboard/assets/components/ImportAssetsModal.tsx`, `.../ppms/components/ImportPpmPlansModal.tsx`.
  - A folder named like a file: `Website/Frontend/src/dashboard/settings/components/Departments.tsx/`.
- **Problem:**
  - **Cross-feature imports:** there are 143 imports between dashboard features. The largest flows are sites→ppms 13, sites→users 12, sites→requests 11 and settings→auth 8.
  - **Core depends on features:** `core/` imports from `dashboard/` 12 times outside the route registry (the auth context, media hooks).
  - **Dead code:** 24 files are unreachable from `main.tsx`. They include the 6 `(2)` copies, `App.tsx`, `dashboard/auth/hooks/acho.ts`, `dashboard/users/components/SolidTopBar.tsx` (a forked copy of the core one) and `ImportCompaniesModal.tsx`.
  - **Copy-pasted import modals:** seven `Import*Modal` components of 150–200 lines each (about 1.3k lines in total) differ only in hook names, while `core/components/ui/import/BaseImportDialog.tsx` already exists.
  - **Very large files:**

    | File | Lines |
    | --- | --- |
    | `PPMPlanForm.tsx` | 1,132 |
    | `IncidentForm.tsx` | 661 |
    | `SiteSettings.tsx` | 574 |
    | `AssignRolePermissionsPage.tsx` | 528 |
    | `WorkPermitForm.tsx` | 516 |
    | `SiteHierarchy.tsx` | 512 |
    | `MaintenanceTasksSection.tsx` | 510 |
    | `BaseTable.tsx` | 509 |
    | `ChecklistView.tsx` | 507 |
    | `CorrectiveRequests.tsx` | 488 |
- **Evidence:** `diff ImportAssetsModal.tsx ImportPpmPlansModal.tsx` shows about 20 changed lines out of 197.
- **Impact:** Fixes must be repeated in many places, the copies drift apart, features are hard to delete or reuse, and the oversized components are hard to review.
- **Fix:** Move the location APIs (buildings/floors/units) into a `locations` module. Move shared types and hooks into `core/` or `shared/`. Write one generic `<EntityImportModal resource="assets" …/>`. Delete the unreachable files and split `PPMPlanForm` into sections. Optionally enforce boundaries with `eslint-plugin-boundaries`.
- **Effort:** L

### FE-15 Routing and guard details
- **Severity:** Low
- **Location:** `Website/Frontend/src/core/routes/ProtectedRoutes.tsx:7,22-24,44`; `Website/Frontend/src/dashboard/auth/components/LoginForm.tsx:14,25-29`; `Website/Frontend/src/dashboard/auth/components/OTPForm.tsx:118`; `Website/Frontend/src/core/components/ui/NotFound.tsx:86`; `Website/Frontend/src/core/routes/DynamicRootRedirect.tsx:34`
- **Problem:**
  - Only the leaf route's `permission` is checked, so parent permissions are ignored (e.g. `settings.view`, and `companies.view_list` on `sites/:id`). The `routes` prop is typed `any[]`.
  - Login reads `two_factor_required` from a closure captured before login, so it is always false, and always navigates to `/dashboard`. The OTP form does the same. Users without `dashboard.home.view` land on a 404 instead of going through `DynamicRootRedirect`.
  - NotFound's "Go home" sends users with zero permissions back to `/notfound` in a loop.
- **Evidence:** `navigate("/dashboard", { replace: true });` (`LoginForm.tsx:28`, `OTPForm.tsx:118`)
- **Impact:** Confusing 404s for custom roles, and permission checks are less strict than the route tree implies (the API still enforces them).
- **Fix:** Check every matched route's permission (`matchedRoutes.every(...)`). Navigate to `/` after authentication. Type the route objects.
- **Effort:** S

### FE-16 The Redux store is vestigial
- **Severity:** Low
- **Location:** `Website/Frontend/src/core/store/store.ts:4-8`, `Website/Frontend/src/core/store/slices/saveChangesSlice.ts:3-13`, `Website/Frontend/src/core/components/layout/pages/PageHeader.tsx:24`
- **Problem:** The whole store is one boolean, `saveChanges.isSubmitting`, set by one form (`EditCompanyForm.tsx:87-97`) to drive `PageHeader`'s Save spinner. It is never reset if the user navigates away mid-request. No server state is duplicated in Redux, which is good.
- **Evidence:** `reducer: { saveChanges: saveChangesSlice }`
- **Impact:** Extra dependencies and concepts for one flag, plus the risk of a stale spinner.
- **Fix:** Pass `isPending` as a prop (or use `useIsMutating({ mutationKey })`) and drop `@reduxjs/toolkit`/`react-redux`.
- **Effort:** S

### FE-17 Small logic bugs
- **Severity:** Low
- **Location:** `Website/Frontend/src/core/components/layout/Sidebar/Sidebar.tsx:108,146-148`; `Website/Frontend/src/dashboard/sites/hooks/sitesMutations.ts:52-55`; `Website/Frontend/src/core/components/ui/tables/BaseTable.tsx:82`; `Website/Frontend/src/core/hooks/useImportFiles.ts:1-40`; console logging at `Website/Frontend/src/dashboard/sites/onboarding/components/steps/UsersStep.tsx:111`, `.../safety/components/createWorkPermit/WorkPermitForm.tsx:163`, `.../ppms/components/PPMChecklistForm.tsx:141,149,155`
- **Problem:**
  - The Sidebar renders `"undefined Panel"` while loading, and throws if `role` is null (`role.split` is not optional-chained).
  - The display name shows only the first name because of operator precedence.
  - The SLA delete hook's `onError` repeats `onSuccess`, removing the cached SLA even when the delete failed.
  - A single module-level `let timeout` is shared by every `BaseTable`, so typing in one table cancels another table's pending search.
  - `useImportFiles.ts` exports `useExportFiles`, and its filename parsing ignores `filename*=`.
  - Five `console.error` calls dump validation errors.
- **Evidence:** `userData?.first_name || "" + " " + userData?.middle_name || ""`
- **Impact:** Minor display glitches and cache inconsistency.
- **Fix:** Use template literals with `filter(Boolean).join(" ")`. Keep a per-instance debounce in a `useRef`. Delete the error-branch cache removal. Rename the hook.
- **Effort:** S

### FE-18 Tooling and config hygiene
- **Severity:** Low
- **Location:** `Website/Frontend/eslint.config.js:20-23`, `Website/Frontend/src/core/api/API.ts:9,18`, `Website/Frontend/README.md`, `Website/Frontend/bundle-analysis.html`, `Website/Frontend/index.html:5`
- **Problem:**
  - Key lint rules are disabled and there is no type-aware linting.
  - There is no `.env.example` and no `src/vite-env.d.ts` for `VITE_BASE_URL`.
  - A commented-out `VITE_LICENSE_KEY` header suggests someone planned to ship a license key in client code, but every `VITE_*` value is public.
  - The README is the unmodified Vite template.
  - `bundle-analysis.html` (1.6 MB) is committed and stale: its chunk hashes differ from the current build, and the visualizer is not wired into `vite.config.ts`.
  - The favicon is a PNG declared as `type="image/svg+xml"`.
- **Evidence:** `// config.headers["X-License-Key"] = licenseKey;` (`API.ts:18`)
- **Impact:** New developers get no setup guidance, artifacts go stale, and a secret could leak into the bundle.
- **Fix:** Add `.env.example` and a typed env file, enable `recommendedTypeChecked`, write a real README, gitignore the analysis HTML (or generate it with `ANALYZE=1`), and fix the favicon type.
- **Effort:** S

## Findings — Performance

### PERF-FE-01 Every page loads about 490 KB gzip of JS because of the catch-all `vendor-main` chunk
- **Severity:** Medium (High for mobile or low-bandwidth users)
- **Location:** `Website/Frontend/vite.config.ts:14-30`
- **Problem:** `manualChunks` sends every `node_modules` module that is not recharts or react-icons into one `vendor-main` chunk, which `index.html` preloads. That defeats per-route splitting of libraries. The `id.includes("recharts")` test also misses recharts' own dependencies, so about 236 KB (pre-minification) of chart-only code (d3-*, victory-vendor, decimal.js-light, es-toolkit) loads eagerly even though recharts itself is lazy.
- **Evidence (production build of a case-fixed scratch copy):**

  | Chunk | Raw | Gzip | Loading |
  | --- | --- | --- | --- |
  | `index-*.js` | 254.6 kB | 72.7 kB | eager |
  | `vendor-main-*.js` | 1,353.7 kB | 404.9 kB | eager (modulepreload) |
  | `vendor-icons-*.js` | 58.3 kB | 12.4 kB | eager (modulepreload) |
  | `vendor-visuals-*.js` | 276.8 kB | 72.8 kB | lazy |

  The three eager chunks total about 1.67 MB raw and about 490 KB gzip on every page, `/login` included. Vite warns "Some chunks are larger than 500 kB".

  `vendor-main` composition before minification:

  | Package | Size |
  | --- | --- |
  | react-dom | 548 KB |
  | @chakra-ui/react | 414 KB |
  | react-router | 207 KB |
  | moment | 153 KB |
  | zod | 151 KB |
  | pusher-js | 143 KB |
  | react-hook-form | 104 KB |
  | axios | 101 KB |
  | recharts-only dependencies | about 236 KB |
- **Impact:** Slower first load and time-to-interactive, especially on phones. Any dependency bump invalidates the cached 1.35 MB chunk.
- **Fix:** Drop the catch-all `return "vendor-main"` so Rollup can split per dynamic import, or pin only React and Chakra core. Match `/node_modules\/(recharts|d3-|victory-vendor|decimal\.js-light|es-toolkit|@chakra-ui\/charts)/` into `vendor-visuals`. Load pusher/echo only after login. Replace moment (see PERF-FE-04). Add a size budget, e.g. `build.chunkSizeWarningLimit` checked in CI.
- **Effort:** S–M

### PERF-FE-02 Four static page imports pull about 226 KB of feature code into the entry chunk
- **Severity:** Medium
- **Location:** `Website/Frontend/src/dashboard/sites/routes/sites_routes.tsx:18` (`Buildings_Floors`), `Website/Frontend/src/dashboard/ppms/routes/ppms_route.tsx:3` (`AddPPMChecklist`), `Website/Frontend/src/dashboard/requests/routes/requestes_routes.tsx:3-4` (`CreateWorkOrder`, `ReAssign`)
- **Problem:** These pages are imported eagerly while their siblings use `lazy()`.
- **Evidence:** Visualizer attribution of the 509 KB (pre-minification) entry chunk:
  - `sites/Buildings_Floors` (SiteHierarchy, AddUnits, AddFloors, Edit*Dialog): 133.9 KB
  - ppms checklist form: 59.8 KB
  - CreateWorkOrder/ReAssign: 32.3 KB

  That is about 44% of the entry chunk, and part of the 85.8 KB of hooks and API code also comes in eagerly with them.
- **Impact:** Every user downloads and parses these screens on first load.
- **Fix:** Wrap them in `lazy()` + `Suspense` like the other routes.
- **Effort:** S

### PERF-FE-03 N+1 requests in the site building/floor hierarchy
- **Severity:** Medium
- **Location:** `Website/Frontend/src/dashboard/sites/components/Buildings_Floors/BuildingRow.tsx:32`, `.../FloorRow.tsx:32`, `.../SiteHierarchy.tsx:66-69`
- **Problem:** Each visible building row fetches all its floors just to show a count, and each floor row fetches all its units to show counts and occupancy.
- **Evidence:** `const { data: floorsResponse } = useGetFloors(building.id, { enabled: !isDeleting });` → `floors.length`
- **Impact:** A page of N buildings fires 1 + N requests, plus one per floor when expanded. This slows sites with many buildings and loads the API.
- **Fix:** Have the backend return `floors_count`, `units_count` and occupancy (`withCount`) in the list responses, and drop the per-row queries.
- **Effort:** S (frontend) + S (backend)

### PERF-FE-04 Unused and heavy dependencies; devtools packages in `dependencies`
- **Severity:** Low
- **Location:** `Website/Frontend/package.json` (dependencies), `Website/Frontend/src/main.tsx:13,50`, `Website/Frontend/src/dashboard/assets/components/assetDetails/RecentMaintenanceHistory.tsx:21`
- **Problem:**
  - Five packages in `dependencies` are imported nowhere in `src` or `vite.config.ts`: `@tanstack/devtools-vite`, `@tanstack/preact-devtools`, `@tanstack/react-devtools`, `framer-motion` and `@chakra-ui/icons` (a Chakra v2 package with peer `@chakra-ui/react >=2`). They are not in the bundle: a grep of `dist` for devtools strings returns 0 matches. They do add install weight and supply-chain surface.
  - `ReactQueryDevtools` is mounted unconditionally, but the package index resolves to `() => null` when `NODE_ENV !== "development"` (`node_modules/@tanstack/react-query-devtools/build/modern/index.js:6-8`), so it is not shipped.
  - Both `react-router` and `react-router-dom` are listed, and 25 files import `-dom`. In v7 that is only a re-export, so it adds 0 bytes, but it is inconsistent.
  - Heavier than needed: moment (153 KB pre-min, 35 KB gzip) is used for about 20 `format()` calls. zod v4 (151 KB) is used by 6 forms. Icons come from 16 react-icons families.
- **Evidence:** `npm ls framer-motion @chakra-ui/icons @tanstack/devtools-vite …` lists them as top-level installs, and searching `src` for each package name returns no matches.
- **Impact:** Larger installs and bundle, and confusion about what is actually used.
- **Fix:** Remove the unused packages and move any build-only tools to `devDependencies`. Lazy-import the devtools behind `import.meta.env.DEV`. Standardise on `react-router`. Replace moment with `Intl`/dayjs, consider `zod/mini`, and pick one icon set.
- **Effort:** S

### PERF-FE-05 Oversized images
- **Severity:** Low
- **Location:** `Website/Frontend/public/images/auth/login-hero-building.jpg` (used at `Website/Frontend/src/dashboard/auth/pages/LoginPage.tsx:34`, `OTPPage.tsx:70`), `Website/Frontend/src/assets/logo.png` (`Sidebar.tsx:97`, `index.html:5`), `Website/Frontend/src/assets/BG_Card_layer.png` (`Website/Frontend/src/core/components/ui/cards/InfoCard.tsx:2`)
- **Problem:**
  - The login hero is a 2200×1539 JPEG of 470 KB, with no responsive or WebP variant.
  - The logo is 875×875, 58 KB, but rendered at 50×50 and also used as the favicon.
  - The card background is 1120×955, 334 KB.
- **Evidence:** `file` output: `JPEG … 2200x1539`, `PNG … 875 x 875`, `PNG … 1120 x 955`.
- **Impact:** About 860 KB of images, mostly on the first screens users see.
- **Fix:** Resize and compress, use AVIF/WebP with `image-set()`, and add a small favicon.
- **Effort:** S

### PERF-FE-06 Polling and refetch patterns
- **Severity:** Low
- **Location:** `Website/Frontend/src/core/hooks/useAsyncExport.ts:109-110,328-346`, `Website/Frontend/src/core/components/layout/Notifications/NotificationsPanel.tsx:30,42`, `Website/Frontend/src/main.tsx:24-28`
- **Problem:**
  - Export status is polled every 2 s, including in the background (`refetchIntervalInBackground: true`), for up to 30 minutes, even though Reverb is available.
  - Notifications "load more" raises `per_page` and refetches the whole list.
  - Two websocket connections are open at all times (FE-04).
  - Global `staleTime` is 2 min with `refetchOnWindowFocus: false`, and live invalidation covers only notifications and imports. Work-order and PPM status can therefore look stale.
- **Evidence:** `pollIntervalMs = 2000, maxPollDurationMs = 1800000`
- **Impact:** Unnecessary requests and stale operational data.
- **Fix:** Push export progress over Reverb, or stop polling while the tab is hidden. Use `useInfiniteQuery` for notifications. Broadcast work-order changes and invalidate the matching keys.
- **Effort:** S–M

## Findings — Accessibility & UX

### A11Y-01 Core custom widgets are mouse-only
- **Severity:** High
- **Location:** `Website/Frontend/src/dashboard/requests/components/TechnicianGrid.tsx:58-63` (used by `CorrectiveAssign.tsx` and `PPMAssign.tsx`); `Website/Frontend/src/dashboard/sites/components/Buildings_Floors/BuildingRow.tsx:38`, `FloorRow.tsx:38`, `SiteHierarchy.tsx:277`; `Website/Frontend/src/dashboard/settings/components/AssetCategoriesHierarchy/CategoryRow.tsx:36`, `SubcategoryRow.tsx:34`; `Website/Frontend/src/core/components/layout/Notifications/NotificationsPanel.tsx:160`; `Website/Frontend/src/core/components/ui/LanguageSwitcher.tsx:108-116`; `Website/Frontend/src/dashboard/auth/components/OTPForm.tsx:199-207`
- **Problem:** About 22 `Box`/`VStack`/`HStack`/`Text`/`Badge`/`Icon` elements have `onClick` but no `role`, `tabIndex` or key handlers. `tabIndex`, `onKeyDown` and `role` together appear only 16 times in all of `src`.
- **Evidence:**
  ```tsx
  <VStack align="stretch" cursor="pointer" onClick={onClick} ...>   // TechnicianCard
  <Text as="span" color="brand.500" cursor="pointer" onClick={handleResend}>Resend Code</Text>
  ```
- **Impact:** Keyboard and switch users cannot assign technicians to work orders or PPMs, select buildings or floors, expand categories, open notifications, change language or resend an OTP. This fails WCAG 2.1.1 and blocks core workflows.
- **Fix:**
  - Technician selection: Chakra `RadioCard`/`CheckboxCard` (`core/components/ui/cards/BaseRadioCard.tsx` already exists).
  - Expandable rows: `Collapsible.Trigger`.
  - Language: `Menu` or `Select`.
  - Notification items: `<Button variant="ghost">` or `chakra.button`.
- **Effort:** M

### A11Y-02 Icon-only buttons have no accessible name, and links wrap buttons
- **Severity:** High
- **Location:**
  - Table row actions: `Website/Frontend/src/dashboard/assets/components/AssetsTable.tsx:242,249,255`, plus `Companies.tsx`, `UsersTable.tsx`, `WorkPermitTable.tsx`, `IncidentTable.tsx`, `ChecklistTable.tsx` (3 each) and `Sites.tsx` (4).
  - Mobile menu open/close: `Website/Frontend/src/core/components/layout/Sidebar/Sidebar.tsx:75-85,113-119`.
  - Back button: `Website/Frontend/src/core/components/layout/pages/SolidTopBar.tsx:46`.
  - Bell button: `Website/Frontend/src/core/components/layout/Notifications/NotificationsPanel.tsx:79`.
  - Remove-tag buttons: `BaseSelector.tsx:116`, `BaseTagInput.tsx:59`.
- **Problem:** An AST scan found about 36 `<Button>` elements in 18 files whose only child is an icon and that have no `aria-label`. Separately, 24 `<Link><Button>` nestings exist (e.g. `Companies.tsx:170,178`, `CompanyDetails.tsx:113`), which puts interactive content inside interactive content and creates two tab stops per action.
- **Evidence:**
  ```tsx
  <Link to={`/assets/${item.id}`}><Button variant="outline" size="sm"><LuEye /></Button></Link>
  ```
- **Impact:** Screen readers announce "button" for every view, edit and delete action in every list. The unread count on the bell is read as a bare number.
- **Fix:** Use `<IconButton aria-label={t("actions.view")}>` with a `Tooltip`, and `<Button asChild><Link to=…/></Button>`. Give the bell `aria-label={t("notifications.title")}` with the count.
- **Effort:** S–M

### A11Y-03 Primary button and accent text colours fail WCAG AA contrast
- **Severity:** Medium
- **Location:** `Website/Frontend/src/core/Theme/recipes/buttonRecipe.ts:7,13-14`, `Website/Frontend/src/core/Theme/colors.ts:8-9`, `Website/Frontend/src/core/Theme/slotRecipes/sidebarRecipe.ts:53-57`
- **Problem:** The button recipe makes every solid button white on `brand.600`.
- **Evidence:** Computed WCAG contrast ratios:

  | Pair | Ratio | Where it is used |
  | --- | --- | --- |
  | white on `brand.600` #0D9488 | 3.74:1 | all primary buttons |
  | `brand.500` #14B8A6 text on white | 2.49:1 | 15 uses, e.g. `OTPForm.tsx:201` |
  | `gray.400` #a1a1aa on white | 2.56:1 | 24 uses |
  | `blue.600` on `blue.100` | 4.24:1 | active sidebar item |

  For comparison, `gray.500` on white is 4.83:1 (passes).
- **Impact:** Low-vision users struggle with every primary action and with the active navigation item (WCAG 1.4.3 needs 4.5:1 for 14–16px text).
- **Fix:** Use `colorPalette.700` (#0F766E) for the solid background, which gives 5.47:1 with white, and `brand.700` for text. Replace `gray.400` text with at least `gray.500`. Use `blue.700` on `blue.100` (7.63:1).
- **Effort:** S

### A11Y-04 Mobile navigation and the language dropdown are not accessible
- **Severity:** Medium
- **Location:** `Website/Frontend/src/core/Theme/slotRecipes/sidebarRecipe.ts:17-26`, `Website/Frontend/src/core/components/layout/Sidebar/Sidebar.tsx:61-90`, `Website/Frontend/src/core/components/ui/LanguageSwitcher.tsx:34-41,62-127`
- **Problem:**
  - The closed off-canvas sidebar is only moved with `transform`. Its links, language switcher and logout stay in the tab order and accessibility tree while invisible.
  - Opening it does not move or trap focus, Escape does nothing, and there is no `aria-expanded`/`aria-controls`.
  - The toggle stays at `left="10px"` in RTL.
  - `LanguageSwitcher` is a hand-rolled dropdown. The trigger has no `aria-expanded`/`aria-haspopup`, the options are non-focusable divs, and there is no Escape or arrow-key handling.
  - Switching language fades `body` to opacity 0.
- **Evidence:** `"@media screen and (max-width: 1024px)": { transform: "translateX(-100%)" }, "&.open": { transform: "translateX(0)" }`
- **Impact:** On tablets and phones, keyboard and screen-reader users tab through invisible links and cannot operate the language picker.
- **Fix:** Use Chakra `Drawer` for the mobile navigation (focus trap and restore, Esc) and `Menu` or `Select` for language. Add `inert` or `visibility: hidden` when closed.
- **Effort:** S–M

### A11Y-05 Arabic/RTL support is incomplete
- **Severity:** Medium
- **Location:** `Website/Frontend/index.html:2`, `Website/Frontend/src/core/components/ui/LanguageSwitcher.tsx:22-27,46-48`, `Website/Frontend/src/index.css:1-3`, `Website/Frontend/src/core/components/layout/pages/SolidTopBar.tsx:33-35,44`, `Website/Frontend/src/dashboard/users/components/SolidTopBar.tsx:32,36`, `Website/Frontend/src/core/components/ui/cards/InfoCard.tsx:41`, `Website/Frontend/src/core/components/layout/MainContent.tsx:11-12`
- **Problem:**
  - `<html lang="en">` is never updated; `documentElement.lang` is never set anywhere.
  - `dir` is set only when the Sidebar mounts, so the login and OTP pages never get it.
  - Chakra `LocaleProvider` is never used, so Ark/Zag widgets keep LTR keyboard and positioning logic.
  - `.rtl * { direction: rtl }` forces RTL on every element and overrides `dir="ltr"` on emails, phone numbers and codes.
  - Several headers apply `row-reverse` when Arabic is active although `dir=rtl` already flips `row`. This double reversal renders those headers in LTR order.
  - The 10 back-arrow icons are not mirrored.
  - Physical spacing props (28) outnumber logical ones (6).
  - `SolidTopBar` reads the module-level `i18n` object, so it does not re-render when the language changes.
- **Evidence:** `flexDirection={i18n.language === "ar" ? "row-reverse" : "row"}` (inside a `dir="rtl"` document)
- **Impact:** Screen readers pronounce Arabic with English rules (WCAG 3.1.1). Layout, keyboard direction and mixed LTR content are wrong in Arabic.
- **Fix:** On `languageChanged`, set `document.documentElement.lang` and `dir`. Wrap the app in `<LocaleProvider locale={lng === "ar" ? "ar-SA" : "en-US"}>`. Remove the `.rtl *` rule and the manual reversals. Use `ms`/`me`/`ps`/`pe`/`insetStart` and mirror directional icons under `[dir=rtl]`.
- **Effort:** M

### A11Y-06 Missing landmarks and headings
- **Severity:** Medium
- **Location:** `Website/Frontend/src/core/components/layout/Sidebar/Sidebar.tsx:86-90`, `Website/Frontend/src/core/components/layout/MainContent.tsx:9-17`, `Website/Frontend/src/core/components/layout/pages/Topbar.tsx:13`, `Website/Frontend/src/core/components/layout/pages/SolidTopBar.tsx:55`, `Website/Frontend/src/core/layouts/MainLayout.tsx:7-48`
- **Problem:**
  - The sidebar is not a `<nav>`/`<aside>` and the content area is not a `<main>`. Only 2 `as="nav"` exist in all of `src`, and there is no skip link.
  - `TopBar` (used by 34 pages) and `SolidTopBar` render the page title as `<Text>`. Chakra `Heading` defaults to `h2`, and `as="h1"` appears 0 times.
  - Document titles are English-only, and SPA navigation is not announced.
- **Evidence:** `<Text fontSize="3xl" fontWeight="bold">{title}</Text>` (`Topbar.tsx:13`)
- **Impact:** Screen-reader users cannot jump by landmark or heading (WCAG 1.3.1, 2.4.1, 2.4.6).
- **Fix:** Add `<Box as="nav" aria-label=…>` and `<Box as="main" id="main">`, a skip link, and `Heading as="h1"` in `TopBar`. Translate `document.title`.
- **Effort:** S

### A11Y-07 Feedback relies on transient toasts; one destructive action has no confirmation
- **Severity:** Medium
- **Location:** `Website/Frontend/src/core/api/API.ts:33-54`, `Website/Frontend/src/core/components/ui/tables/BaseTable.tsx:483`, `Website/Frontend/src/dashboard/ppms/components/openPPMsView/SpareParts.tsx:268-280`
- **Problem:** Query failures (FE-06) and server validation errors (FE-09) are communicated only through auto-dismissing toasts, which are duplicated on retry (FE-07). There is no inline, persistent error near the content or field. Deleting a spare-part row on an open PPM fires the DELETE immediately, with no confirmation or undo. Most other deletes are properly confirmed.
- **Evidence:** `onClick={() => { setActiveKey(row.key); removeRow(row); }}` (`SpareParts.tsx:275-278`)
- **Impact:** WCAG 3.3.1 (error identification) is not met, users miss errors, and accidental deletions can happen.
- **Fix:** Add inline `Alert` + Retry for failed queries, field-level errors, toasts deduped by `id`, and confirmation or undo for spare-part deletes.
- **Effort:** M

### A11Y-08 Form labelling gaps
- **Severity:** Low
- **Location:** `Website/Frontend/src/core/components/ui/tables/BaseTable.tsx:340-352`, `Website/Frontend/src/dashboard/auth/components/OTPForm.tsx:147-177`, `Website/Frontend/src/dashboard/ppms/components/openPPMsView/SpareParts.tsx:294,318,350`, `Website/Frontend/src/dashboard/auth/components/LoginForm.tsx:52-66`, `Website/Frontend/src/core/components/layout/Sidebar/Sidebar.tsx:97`, `Website/Frontend/src/core/components/layout/UserInfo/userInfo.tsx:16`
- **Problem:**
  - The `BaseTable` search box, used by 20 list pages, has only a placeholder as its label.
  - The six OTP inputs share one `Field.Root`. Chakra's `Input` is Ark's `Field.Input` (`node_modules/@chakra-ui/react/dist/esm/components/input/input.js:8`), so they receive the same control `id` and have no per-digit label.
  - The SpareParts inputs are labelled by `<Text>` rather than a `<label>`.
  - The login inputs lack `autoComplete="email"`/`"current-password"`.
  - The logo `Image` and the `Avatar.Image` have no `alt`.

  Otherwise labelling is good: 170 of 181 inputs are associated through `Field.Root`.
- **Evidence:** `<Input … placeholder={searchPlaceholder || … t("filters.search")} onInput={handleSearchChange} />`
- **Impact:** Some controls are unnamed or ambiguous for assistive technology, and password managers fill fields less reliably.
- **Fix:** Add `aria-label` to the search box. Use Chakra `PinInput` (per-digit labels) for the OTP. Wrap the spare-part fields in `BaseField`. Add `autoComplete`, `alt="Tameer"` and `alt=""`.
- **Effort:** S

### A11Y-09 Focus-style, responsive and motion details
- **Severity:** Low
- **Location:** `Website/Frontend/src/index.css:4-8`, `Website/Frontend/src/dashboard/reports/analytics/components/charts/SiteComparison.tsx:59,75`, `Website/Frontend/src/dashboard/assets/components/assetDetails/AssetImagesSection.tsx:116`, `Website/Frontend/src/dashboard/requests/components/CorrectiveDetails/AfterImagesSection.tsx:137`, `Website/Frontend/src/dashboard/auth/pages/LoginPage.tsx:16`, `Website/Frontend/src/dashboard/auth/pages/OTPPage.tsx:25`, `Website/Frontend/src/core/components/layout/Notifications/NotificationsPanel.tsx:100`
- **Problem:**
  - `svg, g, path:focus { outline: none !important; }` is a selector list, so it strips outlines from every `svg`/`g`, which hides focus on focusable chart elements. There are more `outline: none` overrides in the files above.
  - `minW="360px"` on the login and OTP panels causes horizontal scroll below 360px width.
  - The pulsing badge, floating 404 and fly-in animations ignore `prefers-reduced-motion`.
- **Evidence:** `index.css:4-8` as quoted.
- **Impact:** Keyboard users lose focus visibility in charts and images, and very small or zoomed viewports scroll sideways.
- **Fix:** Scope the outline rule to `:focus:not(:focus-visible)`. Use `minW={{ base: "auto", md: "360px" }}`. Wrap the animations in `@media (prefers-reduced-motion: no-preference)`.
- **Effort:** S

## Needs confirmation

- **Where the frontend is built and deployed.** If any build or deploy step runs on Linux (Docker, hosting build, future CI), FE-02 is Critical, because the app cannot be built at all. Developers on macOS or Windows will not see it.
- **SPA fallback for missing locale files.** Without `supportedLngs`, i18next-http-backend requests region files such as `/locales/en-US/translation.json`, which do not exist. If the host serves `index.html` for unknown paths, that returns 200 HTML instead of a 404, causing JSON parse errors and wasted requests at startup. Check the production server configuration.
- **Reverb behaviour after logout.** Does Reverb keep delivering events on a private channel after the Sanctum token behind it is revoked? The frontend never calls `leave()`, so the earlier user's channel subscription persists in the tab after logout (FE-04).
- **Custom-role impact of the sites permission mismatch.** All seeded roles have both `companies.view_*` and `sites.view_*`. The Sites menu → 404 problem (FE-05, second part) therefore appears only if an admin removes `companies.view_details` while keeping `sites.view_list` through `AssignRolePermissionsPage`. The four nonexistent permission names break for everyone regardless.
- **Pagination labelling.** `BasePagination` (`Website/Frontend/src/core/components/ui/tables/BasePagination.tsx:18-39`) passes icon-only `IconButton`s through `Pagination.PrevTrigger asChild` / `Pagination.Items`. Ark normally injects `aria-label`s there, so I excluded these from A11Y-02. Check in the browser's accessibility tree.

## Commands run

| Command | Result |
| --- | --- |
| `npm ci --no-audit --no-fund` (in `Website/Frontend`) | Added 456 packages; exit 0. |
| `npm run lint` | Exit 1. 84 problems (51 errors, 33 warnings); rule breakdown from `npx eslint . -f json` is in FE-10. |
| `npx tsc -p tsconfig.app.json --noEmit` | Exit 2. 5 × TS2307, all case-mismatched imports (`@/core/theme/...`, `layout/sidebar/...`), 2 of them in `index (2).ts` / `index.ts`. |
| `npx tsc -b` | Exit 2, same 5 errors. tsbuildinfo goes to `node_modules/.tmp` (gitignored). |
| `npx vite build` (in the repo) | Failed: "Rollup failed to resolve import "@/core/theme/theme" from src/core/components/ui/provider.tsx". |
| Scratch build: copied `src`, `public` and configs to the scratchpad, symlinked `node_modules`, rewrote the 4 case-mismatched imports in the copy only, then `npx vite build` | Built in 28.9 s. 93 JS chunks, 2,818,875 B raw (about 837 KB gzip -9 combined). Eager: `index` 254,629 B (72.7 KB gz), `vendor-main` 1,353,697 B (404.9 KB gz), `vendor-icons` 58,268 B (12.4 KB gz). Lazy: `vendor-visuals` 276,845 B (72.8 KB gz). Largest route chunks: OnboardingPage 49.8 kB, Sites 38.6 kB, CorrectiveDetails 30.6 kB, PlatformAnalytics 30.3 kB. CSS 631 B. Vite ">500 kB chunk" warning. |
| `npx tsc -p tsconfig.app.json --noEmit` on the scratch copy | Only error left: `src/core/Theme/recipes/index (2).ts` (the duplicate file). |
| Scratch build with `rollup-plugin-visualizer` (`template: "raw-data"`) | Per-package and per-module composition of `vendor-main` and the entry chunk (PERF-FE-01/02). |
| `grep` of `dist/assets/*.js` for `ReactQueryDevtools`, `tanstack-query-devtools`, `preact`, `solid-js` | 0 matches; devtools not shipped. |
| `npm ls framer-motion @chakra-ui/icons @tanstack/devtools-vite @tanstack/preact-devtools @tanstack/react-devtools moment` + `grep -rn` in `src` | First five installed but never imported. |
| TypeScript-compiler-API scripts (scratchpad) | Counts of `any`, `as` and `!`; icon-only buttons, clickable non-buttons, unlabelled inputs and submit-button guards; hardcoded strings; files unreachable from `main.tsx`; cross-feature imports. |
| Grep of the backend `PermissionEnum.php`, `UserResource.php`, `RolePermissionSeeder.php`, `AuthService.php`, `routes/api/v1/api.php`, `Kernel.php` | Permission cross-check (FE-05) and 2FA enforcement check (FE-01). |
| Node one-off computing WCAG contrast ratios from theme tokens | Ratios in A11Y-03. |
| `git status --short` (repo root) | Clean; nothing in the repo was modified. |
