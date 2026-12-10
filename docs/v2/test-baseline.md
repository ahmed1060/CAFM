# Phase 1 test baseline

The backend suite runs on **MySQL 8** only. Rule: a Phase 1 change must not add a test to this list. When a change fixes one, remove its row and say so in `PHASE-1-LOG.md`.

## Status: confirmed on 10 Dec 2026 (P1-01 in Codex Cloud)

P1-01 ran the full suite from a fresh checkout with the updated lockfile and no Vite manifest. On PHP 8.2.36 and MySQL 8.0.46, the suite ran **125 tests, 477 assertions, 15 failures, 7 errors and 1 skipped**. The JUnit report matched every row below. `Feature\ExampleTest` now passes without a Vite manifest, and the new Horizon authorization test passed.

P1-00 ran the full suite on the Cloud workspace's isolated `tameer_test` database using **PHP 8.2.36** with `imagick` 3.7.0, **MySQL 8.0.46**, PHPUnit 10.5.63, the installed lockfile dependencies and local Horizon stubs. The existing Vite manifest was temporarily set aside for both runs to match the original baseline conditions.

Before the guard, the suite ran **122 tests, 468 assertions, 16 failures, 7 errors and 1 skipped**. With the guard and its two regression cases, it ran **124 tests, 474 assertions, 16 failures, 7 errors and 1 skipped**. Both JUnit reports matched the original baseline.

Known causes so far:

- **`imagick`:** asset creation renders a QR code through it. Without the extension, 2 more tests error (`AssetSerialNumberGenerationTest`).
- **Locale:** several failures compare English text and get Arabic, because of the locale default (BE-06, scheduled for P1-24).

| Result | Class | Test |
|---|---|---|
| failure | `Feature\Dashboard\CorrectiveWorkOrderDepartmentScopeTest` | `test_store_accepts_department_id` |
| failure | `Feature\Dashboard\CorrectiveWorkOrderLocationSearchTest` | `test_index_filters_by_building_and_unit` |
| failure | `Feature\Dashboard\CorrectiveWorkOrderLocationSearchTest` | `test_index_searches_by_unit_building_site_location_key` |
| failure | `Feature\Dashboard\CorrectiveWorkOrderLocationSearchTest` | `test_index_searches_flexible_location_separators_and_partial_terms` |
| failure | `Feature\Dashboard\CorrectiveWorkOrderLocationSearchTest` | `test_index_location_search_is_case_insensitive` |
| failure | `Feature\Dashboard\DashboardCardsTest` | `test_dashboard_cards_return_expected_soft_hard_and_kpi_counts` |
| failure | `Feature\Dashboard\DashboardCardsTest` | `test_dashboard_cards_support_custom_date_override` |
| failure | `Feature\Dashboard\DashboardCardsTest` | `test_dashboard_card_details_split_soft_and_hard_and_keep_nullable_keys` |
| error | `Feature\Dashboard\HomeDashboardTest` | `test_site_manager_can_filter_between_enrolled_sites` |
| failure | `Feature\Dashboard\OpenPpmSparePartFilterTest` | `test_export_with_spare_parts_includes_spare_parts_sheet` |
| failure | `Feature\Dashboard\UnitTest` | `test_can_create_unit_on_floor` |
| failure | `Feature\Dashboard\UnitTest` | `test_can_create_building_level_unit_without_floor` |
| failure | `Feature\Dashboard\UserListingTest` | `test_index_includes_work_order_performance_stats_per_user` |
| skipped | `Feature\GeneratePpmWorkOrdersCommandTest` | `test_ppm_cycle_unique_constraint_prevents_duplicates` |
| failure | `Feature\GeneratePpmWorkOrdersCommandTest` | `test_command_links_only_matching_checklist_tasks_per_asset` |
| error | `Feature\Imports\ImportBatchTest` | `test_import_batch_show_forbidden_for_other_user` |
| error | `Feature\Mobile\MobileDashboardStatsTest` | `test_supervisor_aggregates_across_assigned_sites` |
| error | `Feature\Mobile\MobileReportsTest` | `test_reports_index_returns_catalog_and_static_recent_reports` |
| error | `Feature\Mobile\MobileReportsTest` | `test_monthly_operations_default_range_works_and_is_scoped` |
| error | `Feature\Mobile\MobileReportsTest` | `test_date_validation_requires_both_dates` |
| failure | `Feature\Notifications\NotificationFlowTest` | `test_notification_event_creates_database_notification` |
| error | `Feature\SystemLogs\SystemLogTest` | `test_system_logs_index_forbidden_without_permission` |
| failure | `Feature\Users\UserShowRecentActivityTest` | `test_show_user_includes_recent_activity_from_system_logs` |
