# Phase 1 test baseline

The backend suite runs on **MySQL 8** only. Rule: a Phase 1 change must not add a test to this list. When a change fixes one, remove its row and say so in `PHASE-1-LOG.md`.

## Status: expected, to confirm in P1-00

This list comes from the first full MySQL run, made by Moez on 9 Dec 2026 on branch `v7-industrial` before any V7 change (`docs/v7/test-baseline.md` there): 122 tests, 17 failures, 7 errors, 1 skipped, with the PHP `imagick` extension installed. Since then, `test_bulk_delete_open_ppms` was fixed on the review branch (10 Dec), so it isn't listed: **16 failures, 7 errors, 1 skipped expected.**

**P1-00 re-runs the suite on the `v2-phase1` branch and replaces this section with the real result** (date, PHP and MySQL versions, counts).

Known causes so far:

- **`imagick`:** asset creation renders a QR code through it. Without the extension, 2 more tests error (`AssetSerialNumberGenerationTest`).
- **Locale:** several failures compare English text and get Arabic, because of the locale default (BE-06, fixed in P1-25).
- **`ExampleTest`:** no built Vite manifest (TEST-01, fixed in P1-02).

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
