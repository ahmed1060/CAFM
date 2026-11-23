# Mobile App (Flutter — tameer_client)

## Summary

`Mobile App/tameer_client` is a single Flutter app (about 28.5k hand-written Dart lines, 45 routed pages, 7 blocs) that serves five roles (client, technician, supervisor, site manager, admin). It uses bloc, injectable/get_it, retrofit/dio, auto_route and Hive for a technician offline queue. The layering (core / domain / features) is mostly followed, and l10n is better than average. The security and integration basics are not. TLS certificate validation is turned off for every build. The bearer token, which never expires, is stored in plaintext SharedPreferences. Any HTTP 422 validation error is treated as "unauthorized" and sends the user to the login screen. Account deletion calls the wrong HTTP method. The 2FA step the web app enforces is skipped on mobile. Queued offline technician work can be silently erased. Push notifications are only partly wired up (no token refresh or unregister, empty titles, duplicates, taps do nothing). Several screens ship as mocks or stubs: the whole admin role, the Support tab and parts of Security settings. The only test is the default counter template, and it would fail.

**Overall health: Needs work** (1 Critical, 5 High, 16 Medium, 12 Low).

## Strengths

- The layout is clean and predictable: `core/{di,network,routes,theme,utils}`, `domain/{entities,gateways,respositories}` and `features/*`. Widgets never call Dio or retrofit directly; all HTTP goes through `RemoteGateway`, then a repository, then a bloc (the only exception is `requests_page.dart:29`, which builds a bloc from a repository).
- Localization is solid. `app_en.arb` and `app_ar.arb` have 357 keys each with full parity, `flutter_localizations` is wired in, Arabic Android strings exist (`android/app/src/main/res/values-ar/strings.xml`), and hard-coded UI text is mostly limited to the admin mock screens.
- The technician offline mode is a thoughtful design. It keeps snapshot caches, an optimistic local patch, a single-flight flush (`technician_work_orders_repository.dart:233-245`) and a connectivity-triggered sync coordinator. It needs hardening (MOB-06, MOB-18).
- Android basics are sane. No cleartext traffic is enabled, only the launcher activity is exported, release builds do not fall back to the debug keystore, `key.properties`/`*.jks` are git-ignored, and code generation is used consistently (retrofit, json_serializable, injectable, auto_route).
- Blocs created in pages are mostly owned through `BlocProvider(create: …)`, so they are closed on dispose. Equatable states have correct `props`.

## Findings

### MOB-01 TLS certificate validation is disabled globally in all builds
- **Severity:** Critical
- **Location:** `Mobile App/tameer_client/lib/main.dart:40-46`, `Mobile App/tameer_client/lib/main.dart:62`
- **Problem:** `MyHttpOverrides` sets `badCertificateCallback` to always return `true`, and it is installed as `HttpOverrides.global` with no debug or flavor guard. Dio's default `IOHttpClientAdapter` (and the `http`-based image cache) build their `HttpClient` through `HttpOverrides`, so every HTTPS call to `https://api.hemaiah.app` accepts any certificate.
- **Evidence:**
  ```dart
  class MyHttpOverrides extends HttpOverrides {
    HttpClient createHttpClient(SecurityContext? context) {
      return super.createHttpClient(context)
        ..badCertificateCallback =
            (X509Certificate cert, String host, int port) => true;
  ...
  HttpOverrides.global = MyHttpOverrides();   // main.dart:62, unconditional
  ```
- **Impact:** Anyone on the same Wi-Fi network, or any proxy or captive portal, can MITM the app with a self-signed certificate. They can read login passwords and bearer tokens (MOB-02 tokens never expire) and change work-order data in transit.
- **Fix:** Delete `MyHttpOverrides` and the `HttpOverrides.global` line. If a dev server with a self-signed certificate is needed, enable the override only under `kDebugMode` and only for a specific dev host. Optionally add certificate or SPKI pinning for the production host later.
- **Effort:** S

### MOB-02 Non-expiring bearer token and user profile stored in plaintext SharedPreferences, included in Android backups
- **Severity:** High
- **Location:** `Mobile App/tameer_client/lib/domain/gateways/local/local_gateway.dart:63-64` (token), `:73-74` (refresh token), `:120-122` (user JSON). Related: `:56-58` (an unused `FlutterSecureStorage` instance), `Mobile App/tameer_client/android/app/src/main/AndroidManifest.xml:8-11` (no `android:allowBackup`/`dataExtractionRules`), `Website/Backend/config/sanctum.php:49` (`'expiration' => null`).
- **Problem:** The Sanctum bearer token is written to SharedPreferences, which is a plaintext XML or plist file. A `FlutterSecureStorage` instance is created but never used. Android Auto Backup is on by default, so the prefs file, token included, goes into Google Drive backups and device-to-device transfers. Backend tokens never expire.
- **Evidence:**
  ```dart
  final storage = const FlutterSecureStorage(aOptions: AndroidOptions(encryptedSharedPreferences: true)); // never used
  @override
  void storeToken(String token) async {
    await _sharedPreferences.setString(TOKEN_KEY, token);
  }
  ```
- **Impact:** Anyone who gets the token from a backup, a rooted device or a forensic image has permanent API access as that user until the session is manually revoked.
- **Fix:** Store the token (and ideally the user JSON) in `flutter_secure_storage`, which uses Keychain or Keystore. Migrate once on startup (read the pref, write it to secure storage, delete the pref). Add `android:allowBackup="false"` or `dataExtractionRules`/`fullBackupContent` rules that exclude prefs. Ask the backend to set a Sanctum expiration.
- **Effort:** S–M

### MOB-03 HTTP 422 validation errors are treated as "unauthorized" and kick the user to the login screen; server error messages are discarded
- **Severity:** High
- **Location:** `Mobile App/tameer_client/lib/core/utils/response_extension.dart:49-53` (also `:64-65` for 400, and `:35-73` overall). `Mobile App/tameer_client/lib/features/general_components/alert_messages.dart:34-36`. Example trigger: `Mobile App/tameer_client/lib/features/auth/change_password/change_password_page.dart:176` together with `Website/Backend/app/Http/Controllers/Website/Auth/AuthController.php:135`. `showError` is called from 30 places (e.g. `add_request_page.dart:393`, `create_incident_page.dart:114`, `site_page.dart:169`, `assign_task_page.dart:132`).
- **Problem:** `handleAppException` maps 422 to `UnauthorizedException`. `AlertMessages.showError` shows "unauthorized" for that exception and then calls `router.replaceAll([LoginRoute()])`. Laravel returns 422 for every FormRequest validation failure, and the change-password endpoint returns 422 for a wrong current password. A 400 becomes `UnKnownException`. In every mapped case the server's `message`/`errors` body is thrown away.
- **Evidence:**
  ```dart
  case 401:
    throw UnauthorizedException();
  case 422:
    throw UnauthorizedException();
  ...
  case UnauthorizedException:
    _showAlert(AppLocalizations.of(_context)!.unauthorized_exception);
    _context.router.replaceAll([LoginRoute()]);
  ```
- **Impact:** A typo in the current password, or any server-side validation error when creating a request, incident, signup or assignment, shows a misleading "unauthorized" dialog and throws the user out to the login screen. The token is not cleared, so the session is left in an inconsistent state. Users never see the real validation message.
- **Fix:** Add a `ValidationException(message, Map<String, List<String>> errors)` for 422 (and parse the body for 400, 403, 409 and 429 as well). Redirect to login only on 401, and clear the session when you do. Show the server `message` when one is present.
- **Effort:** S–M

### MOB-04 In-app account deletion is broken (HTTP method mismatch)
- **Severity:** High
- **Location:** `Mobile App/tameer_client/lib/domain/gateways/remote/remote_gateway.dart:55-56` and `Website/Backend/routes/api/v1/api.php:104`
- **Problem:** The app sends `POST /api/v1/auth/delete-account`, but the backend only defines `Route::delete('/delete-account', …)`. Laravel answers 405, which falls through to `HttpException` and then a generic "something went wrong" dialog.
- **Evidence:**
  ```dart
  @POST("${AppConstants.prefix}/auth/delete-account")
  Future<HttpResponse<GeneralResponse>> deleteAccount();
  ```
  ```php
  Route::delete('/delete-account', [AuthController::class, 'deleteAccount']);
  ```
- **Impact:** Users cannot delete their accounts, even though the UI offers it (`profile_page.dart:85-87`, `technician_profile_page.dart:123-125`). This breaks App Store Guideline 5.1.1(v) and GDPR-style deletion expectations.
- **Fix:** Change the annotation to `@DELETE(...)`, regenerate `remote_gateway.g.dart`, and add a contract test or smoke check for this endpoint.
- **Effort:** S

### MOB-05 The mobile login skips the 2FA step that the web app enforces
- **Severity:** High
- **Location:** `Mobile App/tameer_client/lib/domain/entities/auth/login_response.dart:7-12` (no `two_factor_required` field). `Mobile App/tameer_client/lib/features/auth/bloc/auth_bloc.dart:57-68`. Backend: `Website/Backend/app/Services/AuthService.php:97-115` (a full token is issued and `two_factor_required` returned). Web: `Website/Frontend/src/dashboard/auth/components/LoginForm.tsx:14,25`. Security settings: `Mobile App/tameer_client/lib/features/auth/security_settings/security_settings_page.dart:111-113` (2FA switch `onChanged: (val) {}`).
- **Problem:** For roles that require 2FA (supervisor, site manager, admin), the backend sends an OTP and returns `two_factor_required: true` along with a usable token. The web client gates on that flag. The mobile client ignores it, stores the token and opens the dashboard. The `/auth/2fa/send` and `/auth/2fa/verify` endpoints are never called. No backend middleware checks `two_factor_verified_at`; there is no such middleware in `app/Http`.
- **Evidence:**
  ```dart
  class LoginResponse { final User? user; final String? token; final String? message; }
  ...
  if (loginData.token != null && loginData.user != null && loginData.user?.status == UserStatusEnum.active) {
    await _authRepository.storeToken(loginData.token!);
  ```
- **Impact:** Anyone with a manager's or supervisor's password can bypass the organization's 2FA control simply by logging in through the mobile app.
- **Fix:** Parse `two_factor_required`. When it is true, go to an OTP screen that calls `/auth/2fa/verify` before saving the token or opening `MainRoute`. Ask the backend team to enforce `two_factor_verified_at` server-side as well (cross-reference the backend review).
- **Effort:** M

### MOB-06 Queued offline technician work can be silently lost
- **Severity:** High
- **Location:** `Mobile App/tameer_client/lib/domain/gateways/remote/header_interceptor.dart:58,92` (any 401 calls `TechnicianOfflineStore.clearAll()`). `Mobile App/tameer_client/lib/domain/respositories/auth_repo.dart:85-88` (logout clears it). `Mobile App/tameer_client/lib/domain/respositories/technician_work_orders_repository.dart:246-264` (flush overwrites the queue) and `:343-344` (every failure is swallowed). `Mobile App/tameer_client/lib/domain/gateways/local/technician_offline_store.dart:186-191`.
- **Problem:** The pending-mutation queue (completions, checklist ticks, holds, incidents, scans) lives in the same Hive box that is wiped whenever any request returns 401, and on logout. Neither path tries to sync first or warns the user. `_replayOneMutation` returns `false` for every error, permanent 4xx errors and missing photo files included (`:219`), so a bad operation is retried forever and never shown to the user. `_runFlushInternal` reads a snapshot of the queue, replays it, then overwrites the stored queue with the leftovers. An operation enqueued while a long flush is running (connectivity drops in the middle of a photo upload) is therefore overwritten and lost.
- **Evidence:**
  ```dart
  if (refreshToken.isEmpty) {               // always empty, see MOB-23
    await getIt<TechnicianOfflineStore>().clearAll();
    await localGateway.clearCache();
  ...
  var remaining = [..._offlineStore.readPendingOperations()];
  ... await _offlineStore.overwritePendingOperations(next);   // drops ops added meanwhile
  ...
  } catch (_) { return false; }
  ```
- **Impact:** A technician's offline completions, photos, holds and incidents can disappear after a revoked session, a logout or a flaky network. The office never sees the work, and the technician believes it was synced ("Queued — will sync when online.").
- **Fix:** Keep the pending queue in a separate box keyed by user ID and never clear it on 401. On logout, attempt a flush and block or warn if operations remain. Make enqueue and flush atomic: remove each operation by its `id` after success instead of overwriting the whole list. Classify errors (network vs 4xx), move permanent failures to a "needs attention" list shown to the technician, and copy photos into app documents storage at enqueue time.
- **Effort:** M

### MOB-07 Logout is incomplete: it needs the network, keeps user state and keeps the device subscribed to pushes
- **Severity:** Medium
- **Location:** `Mobile App/tameer_client/lib/features/auth/bloc/auth_bloc.dart:94-105`. `Website/Backend/app/Services/AuthService.php:440-447` (logout does not remove device tokens). `Mobile App/tameer_client/lib/core/services/firebase/app_notification.dart:17` (`subscribeToTopic('general')`, never unsubscribed).
- **Problem:** `clearCache()` runs only after `logoutUser()` succeeds. Offline, or with a revoked token, logout fails with an error and the user stays logged in on the device. On success, `AuthBloc.user` is not reset (only `_deleteAccount` sets `user = null`). The app never calls `DELETE /auth/device-tokens`, and the backend logout only deletes the Sanctum token, so the device keeps receiving push notifications for the logged-out user. Local notifications are not cancelled.
- **Evidence:**
  ```dart
  emit(AuthLoadingState());
  final results = await _authRepository.logoutUser();
  await _authRepository.clearCache();   // never reached if the call throws
  emit(LogoutLoadedState());
  ```
- **Impact:** On shared technician devices, the next person sees the previous user's work-order notifications. Users cannot sign out while offline.
- **Fix:** Use try/finally: always clear local state and secure storage and reset `user`, and treat the server call as best-effort. Call `DELETE /auth/device-tokens` with the current FCM token (or `FirebaseMessaging.deleteToken()`), unsubscribe from topics and call `AppNotifications().cancelAll()`.
- **Effort:** S

### MOB-08 The FCM token is registered only as a login header, with no refresh handling
- **Severity:** Medium
- **Location:** `Mobile App/tameer_client/lib/features/auth/bloc/auth_bloc.dart:55-56`. `Mobile App/tameer_client/lib/domain/gateways/remote/header_interceptor.dart:31`. `Mobile App/tameer_client/lib/main.dart:89` (the token is only debug-printed). Backend: `AuthController.php:63,77-84` reads `X-FCM-Token` on login only. The endpoint `POST /auth/device-tokens` (`api.php:110`) is never called by the app.
- **Problem:** The token is fetched and sent once, at login. There is no `FirebaseMessaging.instance.onTokenRefresh` listener. Users who stay logged in across a token rotation, a reinstall restore or an app update never re-register. The `X-Platform` and `X-Device-Name` headers the backend reads are never sent.
- **Impact:** Push notifications silently stop for long-lived sessions, which is the normal case because tokens never expire.
- **Fix:** After login and on every app start while authenticated, call `POST /auth/device-tokens` with the token, platform and device name. Subscribe to `onTokenRefresh` and re-POST. Remove the per-request `X-FCM-Token` header.
- **Effort:** S

### MOB-09 Push notification display bugs: empty titles, duplicates, and taps that do nothing
- **Severity:** Medium
- **Location:** `Mobile App/tameer_client/lib/core/services/firebase/app_notification.dart:125-130` (title). `:139-151` and `:155-166` (empty tap handlers). `Mobile App/tameer_client/lib/core/services/firebase/fcm_service.dart:12-23,37-41`. `Mobile App/tameer_client/lib/main.dart:27-36`. Payload shape: `Website/Backend/app/Services/FirebaseService.php:37-48`.
- **Problem:** (a) `getNotificationContent` passes `type ?? title` as the title. `type` defaults to `""` (not null) when the key is missing, and the backend never sends `type`, so every locally shown notification has an empty title. It also passes `type` as the deep link and ignores `deepLink`. (b) The backend sends both `notification` and `data`. On iOS in the foreground, `setForegroundNotificationPresentationOptions(alert: true)` shows the system banner and `onMessage` also shows a local notification. On Android in the background, the system tray shows the `notification` block and the background handler shows another local notification. Both cases produce duplicates. (c) `notificationTap`/`notificationTapBackground` are empty (all of their code is commented out), and there is no `getInitialMessage`/`onMessageOpenedApp`, so tapping a push only opens the app.
- **Evidence:**
  ```dart
  String? type = data.containsKey("type") ? data["type"] : "";
  ...
  return AppNotificationContent(type ?? title, body, type ?? "", image ?? "");
  ```
- **Impact:** Users get confusing duplicate or untitled alerts and cannot jump to the related work order.
- **Fix:** Use `data['title']`. Show a local notification only for data-only messages (or turn off iOS foreground presentation). Implement tap routing through a global router key and `getInitialMessage`/`onMessageOpenedApp`. Have the backend add `type` and `id` to `data`.
- **Effort:** M

### MOB-10 Response bodies, including the login token, and FCM payloads are printed in release builds
- **Severity:** Medium
- **Location:** `Mobile App/tameer_client/lib/domain/gateways/remote/header_interceptor.dart:47` (unguarded). Other examples: `lib/core/utils/response_extension.dart:10`, `lib/main.dart:29,32,89`, `lib/core/services/firebase/fcm_service.dart:14,17,42`, `lib/domain/respositories/request_repo.dart:142-143,158-159`. In total there are 26 `print(` calls and 2 `debugPrint(` calls in `lib/`, most of them unguarded.
- **Problem:** `HeaderInterceptor.onResponse` prints `response.toString()` for every API response, including `/auth/login`, whose body contains the bearer token and the user profile. `print` and `debugPrint` are not stripped in release: on Android the output goes to logcat and on iOS to the system log. The FCM token is also printed.
- **Evidence:**
  ```dart
  @override
  void onResponse(Response response, ResponseInterceptorHandler handler) {
    super.onResponse(response, handler);
    print(response.toString());
  }
  ```
- **Impact:** Tokens and personal data end up in device logs, bug reports and `adb logcat` captures.
- **Fix:** Remove these prints and send all logging through `AppLogger`, whose logger 2.x DevelopmentFilter is debug-only. Keep Dio's `LogInterceptor` out of release builds explicitly. Enable the `avoid_print` lint as an error.
- **Effort:** S

### MOB-11 The language choice is never saved and Accept-Language always uses the device locale
- **Severity:** Medium
- **Location:** `Mobile App/tameer_client/lib/domain/gateways/remote/header_interceptor.dart:32`. `Mobile App/tameer_client/lib/core/di/injection_container.config.dart:54` (`AppBloc` is a factory). `Mobile App/tameer_client/lib/features/app/bloc/app_bloc.dart:11-13`. `Mobile App/tameer_client/lib/domain/gateways/local/local_gateway.dart:113-117` (`getSavedLanguage` is never called, and nothing writes `LANGUAGE_CODE`).
- **Problem:** `AppBloc` is `@injectable` (factory), so `getIt<AppBloc>()` in the interceptor builds a new bloc on every request. That bloc's state is always `AppConstants.getSystemLocale()`, not the user's choice, and it is never closed (one leaked StreamController per request). The language picker (`profile_page.dart:129,138`, `technician_profile_page.dart:150,159`) only changes the in-memory root bloc; nothing persists the choice.
- **Evidence:**
  ```dart
  "Accept-Language": getIt<AppBloc>().state.locale.languageCode,
  ...
  @injectable
  class AppBloc extends Bloc<AppEvent, AppState> {
    AppBloc() : super(AppState(locale: AppConstants.getSystemLocale())) {
  ```
- **Impact:** A user who picks English on an Arabic phone gets an English UI but Arabic server messages, and the app reverts to the device language on every restart.
- **Fix:** Make `AppBloc` a `@lazySingleton` (or keep the locale in `LocalGateway`). Persist the locale on `ChangeLanguageEvent`, initialize from `getSavedLanguage()`, and have the interceptor read the saved value.
- **Effort:** S

### MOB-12 One shared "god" AuthBloc for auth, profile, notifications and security causes cross-talk between tabs
- **Severity:** Medium
- **Location:** `Mobile App/tameer_client/lib/features/auth/bloc/auth_bloc.dart:31-46` (12 unrelated event types). Listeners: `lib/features/profile/technician_profile_page.dart:63-78`, `lib/features/notifications/notifications_page.dart:75-91`, `lib/features/notifications/notification_count_widget.dart:21,50-54`. Extra instance: `lib/features/splash/pages/splash_page.dart:26` (`getIt<AuthBloc>()`, never closed).
- **Problem:** Notification list and count, profile, security overview, login, logout and delete account all emit `AuthLoadingState`, `AuthFailedWithException` and so on through one root bloc. `AutoTabsScaffold` keeps visited tabs alive, so every alive tab's `BlocListener` reacts to every state. One failure shows several stacked error dialogs, and a notification-count refresh shows the loading overlay on the Profile page. A `BlocBuilder` with `buildWhen` can also miss its data if another event's state replaces it first.
- **Impact:** Flickering overlays, duplicate dialogs and hard-to-reproduce UI bugs.
- **Fix:** Split the bloc into `AuthBloc` (session), `ProfileBloc`, `NotificationsBloc` and `SecurityBloc`. Keep the session user in a dedicated `SessionCubit` or repository singleton.
- **Effort:** M

### MOB-13 Data is fetched inside build(), and controllers are leaked
- **Severity:** Medium
- **Location:** `Mobile App/tameer_client/lib/features/Roles/supervisor/tasks/tasks_page.dart:42`, `Mobile App/tameer_client/lib/features/requests/category_page.dart:32`, `Mobile App/tameer_client/lib/features/notifications/notifications_page.dart:30`, `Mobile App/tameer_client/lib/features/requests/components/requests_list_widget.dart:22-31`. Undisposed controllers: `lib/features/auth/change_password/change_password_page.dart:24-26`, `lib/features/auth/login/login_body.dart:35-36`, `lib/features/Roles/technician/orders/details/order_details_page.dart:330-331`.
- **Problem:** Network events are dispatched from `build()`, so every rebuild (keyboard, MediaQuery, parent rebuild, filter `setState`) triggers a new API call and loading overlay. `RequestsListWidget.build` also creates a new `ScrollController` and listener on every build (it shadows a field that is never disposed either) and re-fetches page 1, which resets pagination.
- **Evidence:**
  ```dart
  Widget build(BuildContext context) {
    context.read<RequestListBloc>().add(FetchItems());
    final scrollController = ScrollController();
    scrollController.addListener(() { ... add(LoadMoreItems()); });
  ```
- **Impact:** Redundant traffic, flicker, pagination resets and memory leaks.
- **Fix:** Dispatch in `initState` (or when a filter changes), create controllers once and dispose them in `dispose()`. Enable `use_build_context_synchronously` and the related lints.
- **Effort:** S

### MOB-14 Pagination is broken or missing on list screens
- **Severity:** Medium
- **Location:** `Mobile App/tameer_client/lib/features/requests/bloc/list/request_list_bloc.dart:44` (uses `total` as `totalPages`), `:22-25` together with `request_list_state.dart:42` (ClearFilter cannot reset `status`). `Mobile App/tameer_client/lib/features/Roles/supervisor/tasks/tasks_page.dart:42` (always page 1, 30 items). `Mobile App/tameer_client/lib/domain/gateways/remote/remote_gateway.dart:127-130,249-250` (no page parameter for technician orders or notifications).
- **Problem:** `totalPages` is set from `metaData.total`, which is the item count, not `last_page`, so load-more keeps requesting empty pages. `copyWith(status: null)` keeps the old status (`status ?? this.status`), so "clear filter" does nothing. The supervisor task list shows at most 30 tasks, with no paging.
- **Impact:** Supervisors with more than 30 tasks cannot see the rest, list requests are wasted, and the filter UX is broken.
- **Fix:** Use `metaData.lastPage`. Add a sentinel or `ValueGetter` for nullable fields in `copyWith`. Implement paging for tasks, orders and notifications.
- **Effort:** S–M

### MOB-15 Placeholder and mock screens ship to real users
- **Severity:** Medium
- **Location:** The admin role uses hard-coded data with no bloc or API: `Mobile App/tameer_client/lib/features/Roles/admin/home/admin_home_page.dart:68-80`, `lib/features/Roles/admin/user_management/user_management_page.dart:40-63`, and also `analytics/admin_analytics_page.dart`, `site_management/site_management_page.dart` and `settings/settings_page.dart` (5 pages). The Support tab is empty: `lib/features/support/support_page.dart:14-20` (a main tab for clients and for unknown roles, `main_page.dart:53,89`). In Security settings, the 2FA switch does nothing (`security_settings_page.dart:111-113`), the email and phone rows do nothing (`:148,155`) and "Revoke" is plain text with no handler (`:191-194`).
- **Problem:** Users with the `admin` role see fabricated metrics ("Total Users 342", "Sites 12") and fake users. The Support tab is a blank `Container()`. Security settings advertise actions that do nothing.
- **Evidence:**
  ```dart
  _HeaderStatCard(icon: Icons.people_outline, label: 'Total Users', value: '342'),
  ...
  body: Container(),   // SupportPage
  ```
- **Impact:** Misleading operational data, a loss of trust, and a likely store-review rejection (Guideline 2.1 for incomplete features).
- **Fix:** Hide the admin role screens behind a "use the web dashboard" message until they are backed by real APIs. Implement or remove the Support tab. Wire up "Revoke" (`DELETE /auth/sessions`) and 2FA, or remove the controls.
- **Effort:** M (hide or remove) / L (implement)

### MOB-16 Error states leave blank screens with no retry and no pull-to-refresh
- **Severity:** Medium
- **Location:** 23 builders fall back to `return const SizedBox.shrink();` for every state that is not "loaded" (e.g. `lib/features/Roles/supervisor/tasks/tasks_page.dart:67`, `lib/features/notifications/notifications_page.dart:58`, `lib/features/auth/security_settings/security_settings_page.dart:68`, `lib/features/Roles/technician/orders/details/order_details_page.dart:80`). Only `lib/features/requests/components/requests_list_widget.dart` has a `RefreshIndicator` and a Retry button, and even there an exception (as opposed to `error`) is never rendered, so a network failure shows "no orders found".
- **Problem:** After an error dialog is dismissed, the page body stays empty and there is no way to retry short of leaving the screen. List screens also lack empty states.
- **Impact:** Poor offline and flaky-network UX, which matters most for field technicians.
- **Fix:** Create one shared `AsyncView(loading/error(retry)/empty/data)` widget and use it in all builders. Add `RefreshIndicator` to list and dashboard tabs.
- **Effort:** M

### MOB-17 No environment separation: production URL and Firebase project are hard-coded
- **Severity:** Medium
- **Location:** `Mobile App/tameer_client/lib/core/utils/app_constants.dart:9` (`baseUrl = 'https://api.hemaiah.app'`), `Mobile App/tameer_client/.firebaserc` (only a `prod` alias), `Mobile App/tameer_client/firebase.json`, `Mobile App/tameer_client/lib/firebase_options.dart:52-66`. There are no flavors and no `String.fromEnvironment`/`--dart-define` (grep found none).
- **Problem:** Every build, debug and QA included, talks to the production API and the production FCM project. The stale `AppConstants.appVersion = '1.0.0'` (`app_constants.dart:6`) does not match pubspec `1.1.2+10`.
- **Impact:** Testing pollutes production data and pushes, and there is no safe staging path.
- **Fix:** Add `--dart-define-from-file=env/{dev,prod}.json` (or Android/iOS flavors) for the base URL, plus separate Firebase options per flavor. Read the version from `package_info_plus`.
- **Effort:** M

### MOB-18 Offline QR scans are replayed using the GPS position at sync time
- **Severity:** Medium
- **Location:** `Mobile App/tameer_client/lib/domain/respositories/technician_work_orders_repository.dart:654-660` (only `assetId` is queued), `:337-338` (replay). `Mobile App/tameer_client/lib/domain/respositories/request_repo.dart:210-221` (the location is read at send time). Backend radius check: `Website/Backend/app/Services/AssetService.php:303-316`.
- **Problem:** An offline scan queues only the asset ID. During sync, `scanQrcode` calls `getLocation()` at that moment, so the backend's site-radius check uses wherever the technician happens to be when connectivity returns.
- **Impact:** Scans fail validation, which is then retried forever (MOB-06), or pass falsely. Location proof for asset visits is unreliable.
- **Fix:** Capture latitude, longitude and the scan timestamp at enqueue time and replay them. Have the backend accept a `scanned_at` value.
- **Effort:** S

### MOB-19 Login outcomes do not match the backend responses (inactive account, site not set)
- **Severity:** Medium
- **Location:** `Mobile App/tameer_client/lib/features/auth/bloc/auth_bloc.dart:59-75`, `Mobile App/tameer_client/lib/features/auth/login/login_body.dart:180-196`, `Website/Backend/app/Http/Controllers/Website/Auth/AuthController.php:66-74`
- **Problem:** The app expects a 200 response with `user.status == inactive` in order to route to `ApprovalRoute`. The backend instead returns 403 ("account not active", "site inactive") or 422 ("site not set") with no user. A 403 shows the generic "forbidden" dialog. A 422 is mapped to `UnauthorizedException` (MOB-03), which the login page displays as "wrong credentials".
- **Impact:** Newly registered (pending) users never see the approval screen, and users without a site are told their password is wrong.
- **Fix:** Agree a response contract (e.g. 403 plus a `reason` code) and map each reason to the right screen.
- **Effort:** S

### MOB-20 Photos are uploaded at full resolution and read entirely into memory
- **Severity:** Medium
- **Location:** `Mobile App/tameer_client/lib/features/requests/add/component/add_photos_widget.dart:25,35`, `Mobile App/tameer_client/lib/domain/respositories/request_repo.dart:151-157` (and `:130-140`)
- **Problem:** `pickImage` is called without `imageQuality`, `maxWidth` or `maxHeight`, and uploads use `file.readAsBytes()` followed by `MultipartFile.fromBytes`. Typical 4–12 MB camera photos are loaded on the UI isolate and sent over cellular connections.
- **Impact:** Slow uploads and timeouts at the fixed 30 s `sendTimeout` (`injection_container.dart:34`), memory spikes and data costs for technicians.
- **Fix:** Use `pickImage(imageQuality: 70, maxWidth: 1920)` and `MultipartFile.fromFile(path)` (streamed). Raise `sendTimeout` for uploads.
- **Effort:** S

### MOB-21 The only test is the default counter template, and it fails
- **Severity:** Medium
- **Location:** `Mobile App/tameer_client/test/widget_test.dart:13-29`
- **Problem:** `pumpWidget(MyApp())` throws immediately, because `MyApp`'s field initializer calls `getIt<AppRouter>()` before DI, Firebase or Hive are set up (`main.dart:81`). Even if it didn't throw, the app has no counter or `Icons.add`. There are no unit tests for blocs, repositories, the offline queue, error mapping or JSON models.
- **Impact:** `flutter test` and CI are red. Regressions in critical logic (MOB-03, MOB-06, MOB-14) go undetected.
- **Fix:** Delete the template test. Add `bloc_test` and `mocktail` tests for `AuthBloc`, `OrdersBloc` and `TechnicianWorkOrdersRepositoryImpl` (offline queue), plus `response_extension` mapping and JSON round-trip tests. Add one smoke widget test with DI mocked.
- **Effort:** M (initial suite)

### MOB-22 Android Gradle configuration fails for every build variant without `key.properties`
- **Severity:** Medium
- **Location:** `Mobile App/tameer_client/android/app/build.gradle.kts:48-55`
- **Problem:** `keystoreProperties["keyAlias"] as String` runs eagerly while the `android {}` block is configured. When `key.properties` is absent, which it is in every fresh clone or CI runner because it is git-ignored, the cast of `null` throws and even `flutter run` in debug fails. There is no debug-key fallback, which is good for releases, but the guard is missing.
- **Evidence:**
  ```kotlin
  create("release") {
      keyAlias = keystoreProperties["keyAlias"] as String
      storeFile = file(keystoreProperties["storeFile"] as String)
  ```
- **Impact:** New developers and CI cannot build at all.
- **Fix:** Wrap the block in `if (keystorePropertiesFile.exists()) { … }` and set `signingConfig` for release only when it exists. Fail the build only for `assembleRelease`/`bundleRelease`.
- **Effort:** S

### MOB-23 Dead token-refresh code with latent bugs
- **Severity:** Low
- **Location:** `Mobile App/tameer_client/lib/domain/gateways/remote/header_interceptor.dart:63-98`. `Mobile App/tameer_client/lib/core/di/injection_container.dart:38-44` (`refreshDio` has no `baseUrl`). `Mobile App/tameer_client/lib/features/auth/bloc/auth_bloc.dart:63-65` (refresh-token storage is commented out).
- **Problem:** The refresh token is never stored and the backend has no `/api/auth/refresh-token` route (Sanctum). The refresh branch is therefore unreachable, but it is also wrong: it posts a relative URL on a Dio with no base URL, queued requests return without ever calling `handler` (they would hang forever), retried responses from `dio.fetch(req)` are discarded, and the original request still receives the 401 through `handler.next(err)`.
- **Impact:** None today. It becomes a hang-the-app bug if someone re-enables refresh tokens.
- **Fix:** Delete the branch. On 401: clear the session (not the offline queue), then emit a global "session expired" event that the router listens to.
- **Effort:** S

### MOB-24 Unused, unmaintained and outdated dependencies; debug tooling in release
- **Severity:** Low
- **Location:** `Mobile App/tameer_client/pubspec.yaml:15-77`, `Mobile App/tameer_client/pubspec.lock`
- **Problem:**
  - Grep finds zero imports of `shimmer`, `permission_handler`, `flutter_svg`, `dartz`, `provider` and `local_auth`. `flutter_secure_storage` is imported but unused (MOB-02). `geocoding` is reachable only through `AuthBloc.getLocation`, which is never called (`location_repository.dart:51-55`).
  - `hive 2.2.3`/`hive_flutter 1.1.0` have been unmaintained since 2022; `hive_ce` is the community fork. `dartz` is unmaintained. `awesome_dialog` 3.3.0 is barely maintained.
  - These are a major version or more behind: `connectivity_plus 5.0.2` (current majors return `List<ConnectivityResult>`), `flutter_bloc 8.1.6`/`bloc 8.1.4`, `get_it 7.7.0` and `flutter_lints 3.0.2`. Versions are judged from the lock file; check `flutter pub outdated`.
  - `chucker_flutter` (an HTTP inspector) is a main dependency. Its interceptor and navigator observer are registered unconditionally (`injection_container.dart:46`, `main.dart:71-76,116`). This relies on the library's `showOnRelease=false` default (not verifiable offline).
  - `logger` uses deprecated `v`/`wtf` (`app_logger.dart:42,67`).
  - `assets/fonts/` is listed as an asset folder (`pubspec.yaml:102`), which ships all 8 Cairo weights in addition to the 5 declared fonts.
  - The SDK constraint `^3.9.2` is fine.
- **Impact:** Larger app, more attack surface and harder upgrades.
- **Fix:** Remove the unused packages, migrate Hive to `hive_ce`, upgrade bloc, get_it, connectivity_plus and lints in one pass, and gate Chucker behind `kDebugMode` or move it to a dev flavor.
- **Effort:** S–M

### MOB-25 Android hardening: no code shrinking, unused permissions
- **Severity:** Low
- **Location:** `Mobile App/tameer_client/android/app/build.gradle.kts:60-61`, `Mobile App/tameer_client/android/app/src/main/AndroidManifest.xml:5,7`, `Mobile App/tameer_client/android/app/src/main/kotlin/com/tameer/client/MainActivity.kt:5`
- **Problem:** `isMinifyEnabled = false` and `isShrinkResources = false` for release. `USE_BIOMETRIC` is declared even though `local_auth` is unused. If biometrics are added later, `MainActivity` must extend `FlutterFragmentActivity` and iOS needs `NSFaceIDUsageDescription`. `READ_EXTERNAL_STORAGE` is declared without `maxSdkVersion` even though `image_picker` needs no storage permission. `applicationId com.tameer.client` and SDK levels come from Flutter defaults, which is fine.
- **Fix:** Enable R8 with Flutter's ProGuard defaults, remove the unused permissions, and consider `--obfuscate --split-debug-info`.
- **Effort:** S

### MOB-26 iOS configuration gaps
- **Severity:** Low
- **Location:** `Mobile App/tameer_client/ios/Runner/Info.plist:34-38,62-63,68-73`, `Mobile App/tameer_client/ios/Podfile:3`, `Mobile App/tameer_client/ios/Runner.xcodeproj/project.pbxproj:477`
- **Problem:**
  - `UIBackgroundModes` is empty. `remote-notification` is needed for background data-message handling.
  - `NSLocationAlwaysAndWhenInUseUsageDescription` claims background tracking the app never does.
  - `NSPhotoLibraryUsageDescription` ("Need gallery access") is too vague for App Review.
  - `CFBundleLocalizations` does not list `ar`, so system UI stays in English.
  - Landscape orientations are enabled for phone layouts designed for portrait.
  - The Podfile platform is 15.0 while `IPHONEOS_DEPLOYMENT_TARGET` is 13.0.
  - `NSCameraUsageDescription` is present; GoogleService-Info.plist is absent, but `firebase_options.dart` covers iOS, which is fine.
- **Fix:** Correct the plist keys and strings and align the deployment targets.
- **Effort:** S

### MOB-27 Architecture: layering leaks, naming errors and duplication
- **Severity:** Low
- **Location:**
  - The domain layer depends on Flutter and features: `lib/domain/gateways/remote/header_interceptor.dart:3` (imports `AppBloc`), `lib/domain/entities/orders/order_check_list.dart:56` and `lib/domain/entities/tasks/tasks_response.dart:93` (`BuildContext` in entities), `lib/domain/gateways/remote/remote_gateway.dart:1` (unused `auto_route` import).
  - A bloc depends on a UI file: `lib/features/requests/bloc/request_bloc.dart:16,126-165` (imports `category_page.dart`; icons and colors hard-coded in the bloc instead of the `service-types` API).
  - Names: the `domain/respositories/` folder, the capitalised `features/Roles/`, `supervisro_analytics_page.dart` (which generates `SupervisroAnalyticsRoute`), `assets_categories_reponse.dart`, `manager_analytices_response.dart`, the `TowFactor` class, `NotFoundedException`, `getDateOrThrowException`, `wissixGateway` (`injection_container.dart:57`, which looks copied from another project), and stale `lib/features/app/presentation/...` path comments.
  - Unused `core/error/failures.dart`.
  - Duplication across role folders: `_StatusBadge` ×4, `MonthlyStatsCard` in `profile/technician_profile_page.dart:281` and `Roles/technician/stats/technician_stats_page.dart:100`, `HeaderWidget` in `general_components/header_widget.dart` and `Roles/client/home/components/header_widget.dart`, and two profile pages with copy-pasted language and delete-account flows. Three analytics pages (admin, manager, supervisor) share structure. Roughly 10–15% of feature code is duplicated.
  - Largest hand-written files: `Roles/manager/reports/report_widget.dart` (927), `domain/respositories/technician_work_orders_repository.dart` (674), `Roles/supervisor/home/supervisor_home_page.dart` (647), `core/utils/enums.dart` (602), `Roles/technician/scan/scan_splash_page.dart` (582), `requests/details/request_details_page.dart` (495).
- **Fix:** Rename the folders and files (with `build_runner` regeneration), move shared widgets into `general_components`, move localized-name helpers out of entities, and split the files over 500 lines.
- **Effort:** M

### MOB-28 Loose lint configuration and analyzer-level issues
- **Severity:** Low
- **Location:** `Mobile App/tameer_client/analysis_options.yaml:10-24` (stock `flutter_lints` 3, no custom rules). Examples: `lib/features/requests/add/component/add_photos_widget.dart:27,37` (`context` used after `await` with no `mounted` check), `lib/domain/gateways/local/local_gateway.dart:63,73,143` (a `void … async` override of a `FutureOr` interface, so callers' `await` does not wait for the write), and 26 `print(` calls. `lib/l10n/l10n.yaml` is in the wrong place: Flutter reads `l10n.yaml` from the project root, and this file names `s.dart`, which does not match the committed `app_localizations.dart`, so ARB edits are not regenerated by `flutter pub get`.
- **Fix:** Adopt `very_good_analysis` or enable `avoid_print`, `use_build_context_synchronously`, `unawaited_futures`, `strict-casts` and `strict-raw-types`. Move `l10n.yaml` to the root with the correct output file name.
- **Effort:** S–M

### MOB-29 Localization, RTL and accessibility gaps
- **Severity:** Low
- **Location:**
  - Hard-coded strings: `lib/features/support/support_page.dart:18`, `lib/features/Roles/manager/reports/report_widget.dart:306-315`, `lib/features/Roles/technician/orders/details/order_details_page.dart:338`, and all admin pages (about 36 label literals).
  - RTL: 7 instances of `EdgeInsets.only(left|right)`, e.g. `lib/features/Roles/technician/orders/orders_page.dart:81` and `lib/features/Roles/admin/home/admin_home_page.dart:171`; 6 instances of `Alignment.centerLeft/Right`-style alignment; zero `EdgeInsetsDirectional`.
  - Accessibility: there is 1 `Semantics`/`semanticLabel`/`tooltip` usage in the whole app, and `lib/core/utils/responsive.dart:65-73` caps the text scale at 1.0 on tablets.
- **Fix:** Use directional insets and alignment, add semantics labels and tooltips to icon buttons, and allow text scales above 1.0 (clamp to about 1.3 if layouts need it).
- **Effort:** M

### MOB-30 Permission prompts at launch, before any context
- **Severity:** Low
- **Location:** `Mobile App/tameer_client/lib/features/splash/pages/splash_page.dart:291-303`, `Mobile App/tameer_client/lib/main.dart:86-94`, `Mobile App/tameer_client/lib/core/services/firebase/fcm_service.dart:27-43`
- **Problem:** The splash screen asks every user, every role and logged-out users included, for location, which only technician QR scans need. Notification permission is requested from `MyApp.build`. `FcmService().init(context)` is not awaited inside the `try`, so its async errors are not caught. It also registers `onMessage` listeners from inside `build`.
- **Fix:** Request location just before scanning. Request notification permission after login, with a rationale. Move FCM initialization to `main()` or a service started once.
- **Effort:** S

### MOB-31 Data-at-rest and configuration hygiene
- **Severity:** Low
- **Location:** `Mobile App/tameer_client/lib/main.dart:57` (Hive box opened without `HiveAesCipher`; it holds work orders, site and asset data and queued payloads). `Mobile App/tameer_client/android/app/google-services.json:18` and `Mobile App/tameer_client/lib/firebase_options.dart:53,61` (Firebase API keys, redacted; tracked in git). `Mobile App/tameer_client/lib/features/auth/login/login_body.dart:28-33` (commented-out test-account emails and a shared default password, redacted).
- **Problem:** The offline cache is unencrypted. Firebase client keys are public by design, but they should be restricted in Google Cloud to the app's package or bundle and SHA. The test-account hints reveal account names and a default password.
- **Fix:** Encrypt the Hive box with a key from secure storage, restrict the Firebase API keys, and remove the commented credentials. Also rotate that password if it is used anywhere real.
- **Effort:** S

### MOB-32 Miscellaneous correctness issues
- **Severity:** Low
- **Location:** `Mobile App/tameer_client/lib/features/auth/login/login_body.dart:166` (the email regex `[\w-]{2,4}$` rejects TLDs longer than 4 characters and `+` aliases). `Mobile App/tameer_client/lib/features/Roles/technician/scan/scan_splash_page.dart:115` (`capture.barcodes.first` throws on an empty list). `Mobile App/tameer_client/lib/main.dart:49-78` (no `FlutterError.onError` or `PlatformDispatcher.onError` and no crash reporting). `Mobile App/tameer_client/lib/core/services/firebase/app_notification.dart:84-87` (`FilePathAndroidBitmap` is given what is presumably an image URL).
- **Fix:** Use a looser email check (`^[^@\s]+@[^@\s]+\.[^@\s]+$`), guard `barcodes.isEmpty`, add Crashlytics or Sentry with a zone guard, and download images before `BigPictureStyle`.
- **Effort:** S

### MOB-33 No route guards
- **Severity:** Low
- **Location:** `Mobile App/tameer_client/lib/core/routes/app_router.dart:58-132`, `Mobile App/tameer_client/lib/features/main/main_page.dart:47-91`
- **Problem:** Roles are separated only by which tabs `MainPage` shows. Every route (e.g. `/admin_users`, `/assign_task`) is registered globally with no `AutoRouteGuard` for authentication or role. Deep links are not enabled (no intent filters or associated domains), so this is not reachable externally today, and the backend remains the real authorization boundary.
- **Fix:** Add an `AuthGuard` and a `RoleGuard` before enabling deep links or notification-tap routing (MOB-09).
- **Effort:** S

### MOB-34 The README is the Flutter template
- **Severity:** Low
- **Location:** `Mobile App/tameer_client/README.md:1-16`
- **Problem:** It says "A new Flutter project." There are no setup steps (Flutter version ≥3.35, `key.properties`, `build_runner`, l10n generation, environments, Firebase).
- **Fix:** Document the setup, code generation, the flavor or define usage, the release signing process and the roles and test accounts (kept outside the repo).
- **Effort:** S

## Needs confirmation

- **Chucker in release:** whether `ChuckerDioInterceptor` records anything in release depends on the library default `ChuckerFlutter.showOnRelease = false`. The pub cache is not available, so this could not be verified. If it does record, request and response bodies (tokens) would be stored on the device and shown in a notification.
- **Background notification on Android:** `AppNotifications().showNotificationData` runs in the background isolate without `flutterLocalNotificationsPlugin.initialize()` (`main.dart:27-36`). Whether it throws or uses the stored default icon depends on the plugin version. Either way, a notification message is already shown by the system tray (MOB-09).
- **iOS release push:** `Runner.entitlements` has `aps-environment = development`. Xcode normally rewrites this from the distribution profile at export time; confirm on an App Store/TestFlight build that pushes arrive.
- **Upload contract:** `uploadFiles` sends a list under the part name `file` (`remote_gateway.dart:119-123`). The method is currently unused, so whether the backend expects `files[]` was not checked.
- **Server-side 2FA:** whether the backend should reject tokens with `two_factor_verified_at = null` is a backend decision. Grep found no middleware that does this (see MOB-05).

## Commands run

| Command | Result |
|---|---|
| `find lib -name "*.dart" -exec wc -l {} + \| sort -rn` | 247 Dart files, 38,020 lines (about 28.5k hand-written); largest files listed in MOB-27 |
| `git ls-files "Mobile App/tameer_client"` | `google-services.json` and `lib/firebase_options.dart` tracked; no `key.properties` or keystores |
| `cat pubspec.yaml analysis_options.yaml test/widget_test.dart README.md` | Stock lints; template counter test; template README |
| `cat lib/main.dart lib/core/di/*.dart lib/domain/gateways/**` | Found global `badCertificateCallback => true`, plaintext token storage, interceptor issues |
| `grep -rn "print(\|debugPrint(" lib` | 26 `print`, 2 `debugPrint`, most unguarded |
| Per-dependency import grep (`package:<name>`) | 0 imports for shimmer, permission_handler, flutter_svg, dartz, provider, local_auth |
| Python script parsing `pubspec.lock` | Direct-dependency versions (hive 2.2.3, connectivity_plus 5.0.2, flutter_bloc 8.1.6, get_it 7.7.0, flutter_lints 3.0.2) |
| Python ARB key comparison | en and ar both have 357 keys, full parity |
| `grep` of backend `routes/api/v1/api.php` for each app endpoint | All app endpoints exist except the method mismatch on `delete-account` (DELETE vs app POST); no refresh-token route |
| Read backend `AuthController`/`AuthService`/`DeviceTokenService`/`FirebaseService` | FCM token taken only from the login header; logout keeps device tokens; push payload has only title/body; 2FA flag returned with a full token |
| `grep -rn "getIt<.*Bloc>()"` plus BlocProvider/close check | 24 page-level blocs, all closed through `BlocProvider(create:)` except the splash `AuthBloc` |
| Multiline grep for `bloc.add(` in `build()` | Found in tasks_page, category_page (plus notifications_page and requests_list_widget by reading) |
| Controller create vs `dispose()` count per file | Leaks in change_password_page, login_body, requests_list_widget |
| RTL, semantics and hard-coded string greps | 7 `EdgeInsets.only(left/right)`, 0 directional, 1 semantics usage, hard-coded strings mostly in admin pages |
| `cat android/app/build.gradle.kts AndroidManifest.xml ios/Runner/Info.plist` and `project.pbxproj` grep | No allowBackup or minify; signing hard-fails without `key.properties`; iOS plist gaps |
| `ls ~/.pub-cache; which flutter dart` | Not available; static review only |
