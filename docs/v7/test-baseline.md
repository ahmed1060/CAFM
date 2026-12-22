# Test baseline before any V7 change

Run on 2026-12-09, branch `v7-industrial` at its first commit (no application code changed), PHP 8.2.36 on Windows, MySQL 8.0.46. First full run of the backend tests on MySQL.

**Result: 122 tests, 460 assertions, 17 failures, 9 errors, 1 skipped.** With imagick installed: 17 failures, 7 errors. **After merging `main` (2026-12-13), with S1's 16 tests: 138 tests, 16 failures, 7 errors, 1 skipped.** **After S3 (2026-12-13), with 43 industrial tests: 165 tests, 16 failures, 7 errors, 1 skipped** (the same list; `OpenPpmSparePartFilterTest` now seeds its parts in `work_order_parts`, and its export test still fails as before). **After S4 (2026-12-13), with 51 industrial tests: 173 tests, 16 failures, 7 errors, 1 skipped** (the same list). **After S5: 175 tests, same 16 failures and 7 errors.** **After S6: 180 tests, same 16 failures and 7 errors.** **After merging v2 (Phase 1) in, branch `claude/merge-v2-into-v7` (2026-12-22), PHP 8.3 on Linux, MySQL 8.0.46: 604 tests, 3045 assertions, all pass.** Every test in the list below now passes, mostly from Phase 1's fixes. The table is kept as the record of the old baseline. From this merge on, the rule is **no failure at all**. Branches cut from it on 2026-12-22, also with no failure: `claude/runtime-checklist` 608, `claude/site-domain` 613, `claude/mobile-access` 620.

These 24 are not caused by the V7 work (27 at first; 2 went away once imagick was installed, and 1 when `main` was merged in on 2026-12-13: `OpenPpmBulkActionTest::test_bulk_delete_open_ppms`, fixed on `main` by granting the delete permission in the test). Rule: a V7 change must not add a test to this list. When a V7 change fixes one, remove it here and say so in the log.

Known causes found so far:

- ~~`AssetSerialNumberGenerationTest` (2 errors)~~: asset creation renders a QR code through the **imagick** PHP extension. Fixed by installing imagick locally (2026-12-09), no code change; removed from the list below.
- Several failures compare English text and get Arabic (`UserShowRecentActivityTest`, `NotificationFlowTest`): the locale default, see BE-06.
- `ExampleTest`: no built Vite manifest (TEST-01).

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
| failure | `Feature\ExampleTest` | `test_the_application_returns_a_successful_response` |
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
