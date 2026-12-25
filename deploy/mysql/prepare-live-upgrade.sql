-- Prepares the live database for the V2 upgrade. Run it once, after the backup and before the
-- release (docs/v2/RELEASE-MANUAL.md, step 3b). Found on a copy of the live data on 25 Dec 2026.
--
-- 1. The live `migrations` table lists only the vendor's last changes. The tables of the older
--    migrations are all there, but without their rows `migrate` starts from the first file and
--    stops at "Table 'users' already exists". Their names are added here; nothing is run.
-- 2. A few old rows point at sites, floors or users that no longer exist. MySQL refuses to rebuild
--    the foreign keys (2026_12_15_130100) while they are there. Nothing in the app can open them.
--    A building, floor, unit or zone that a work order still names is left alone.
--
-- Safe to run again. On any other database (a new one, or the development server's) step 1 does
-- nothing, because the names are already there.

-- 1 ------------------------------------------------------------------------------------------------

INSERT INTO migrations (migration, batch)
SELECT legacy.migration, 1
FROM (
    SELECT '2014_10_12_000000_create_users_table' AS migration
    UNION ALL SELECT '2014_10_12_100000_create_password_reset_tokens_table'
    UNION ALL SELECT '2019_08_19_000000_create_failed_jobs_table'
    UNION ALL SELECT '2019_12_14_000001_create_personal_access_tokens_table'
    UNION ALL SELECT '2026_02_09_082709_create_permission_tables'
    UNION ALL SELECT '2026_02_09_082724_create_sites_table'
    UNION ALL SELECT '2026_02_09_082735_add_site_fields_to_users_table'
    UNION ALL SELECT '2026_02_09_130255_split_users_name_to_first_middle_last'
    UNION ALL SELECT '2026_02_09_132649_create_departments_table'
    UNION ALL SELECT '2026_02_09_135054_create_zones_table'
    UNION ALL SELECT '2026_02_09_135104_create_buildings_table'
    UNION ALL SELECT '2026_02_09_140200_create_asset_categories_table'
    UNION ALL SELECT '2026_02_09_140201_create_assets_table'
    UNION ALL SELECT '2026_02_09_140202_create_asset_media_table'
    UNION ALL SELECT '2026_02_10_000000_add_level_to_asset_categories_table'
    UNION ALL SELECT '2026_02_10_000000_add_site_id_to_zones_table'
    UNION ALL SELECT '2026_02_10_000000_create_site_sla_configs_table'
    UNION ALL SELECT '2026_02_10_010000_add_site_id_to_asset_categories_table'
    UNION ALL SELECT '2026_02_11_000000_drop_site_id_from_asset_categories_table'
    UNION ALL SELECT '2026_02_11_081432_create_companies_table'
    UNION ALL SELECT '2026_02_11_081939_add_company_id_to_sites_table'
    UNION ALL SELECT '2026_02_11_082004_create_site_memberships_table'
    UNION ALL SELECT '2026_02_11_110000_create_ppm_plans_table'
    UNION ALL SELECT '2026_02_11_110100_create_asset_ppm_plan_table'
    UNION ALL SELECT '2026_02_11_120000_create_checklists_table'
    UNION ALL SELECT '2026_02_11_120100_create_maintenance_tasks_table'
    UNION ALL SELECT '2026_02_11_135811_create_incidents_table'
    UNION ALL SELECT '2026_02_11_140000_create_work_permits_table'
    UNION ALL SELECT '2026_02_11_140100_create_asset_work_permit_table'
    UNION ALL SELECT '2026_02_11_140200_create_work_permit_tasks_table'
    UNION ALL SELECT '2026_02_12_090000_create_site_service_slas_table'
    UNION ALL SELECT '2026_02_12_100000_create_floors_table'
    UNION ALL SELECT '2026_02_12_100100_create_work_orders_table'
    UNION ALL SELECT '2026_02_12_100200_create_work_order_assignments_table'
    UNION ALL SELECT '2026_02_12_100300_create_work_order_media_table'
    UNION ALL SELECT '2026_02_12_120000_remove_subscription_enabled_from_work_orders_table'
    UNION ALL SELECT '2026_02_12_140000_add_current_site_id_to_users_table'
    UNION ALL SELECT '2026_02_13_100000_add_ppm_fields_to_work_orders_table'
    UNION ALL SELECT '2026_02_13_100001_add_index_to_ppm_plans_table'
    UNION ALL SELECT '2026_02_13_110000_drop_open_ppms_table'
    UNION ALL SELECT '2026_02_13_120000_add_work_order_type_to_work_orders_table'
    UNION ALL SELECT '2026_02_13_130000_add_work_type_to_work_permit_tasks_table'
    UNION ALL SELECT '2026_02_13_140000_add_site_and_people_fields_to_incidents_table'
    UNION ALL SELECT '2026_02_13_140001_create_incident_media_table'
    UNION ALL SELECT '2026_02_13_150000_add_contributing_factors_and_comments_to_incidents_table'
    UNION ALL SELECT '2026_02_13_160000_create_work_order_maintenance_tasks_table'
    UNION ALL SELECT '2026_02_15_150000_drop_site_id_from_users_table'
    UNION ALL SELECT '2026_02_16_145120_make_building_id_nullable_in_work_orders_table'
    UNION ALL SELECT '2026_02_17_090401_simplify_work_order_media_table_remove_unnecessary_fields'
    UNION ALL SELECT '2026_02_17_110739_add_on_hold_comments_to_work_order_assignments_table'
    UNION ALL SELECT '2026_02_17_111004_create_work_order_spare_parts_requests_table'
    UNION ALL SELECT '2026_02_17_113001_add_sla_freeze_fields_to_work_orders_table'
    UNION ALL SELECT '2026_02_17_120000_fix_work_orders_ppm_unique_constraint'
    UNION ALL SELECT '2026_02_17_130000_add_indexes_to_work_order_maintenance_tasks_table'
    UNION ALL SELECT '2026_02_17_130514_create_work_order_status_history_table'
    UNION ALL SELECT '2026_02_17_133955_refactor_work_order_assignments_to_single_record'
    UNION ALL SELECT '2026_02_17_140000_add_site_id_to_ppm_plans_table'
    UNION ALL SELECT '2026_02_18_000000_add_employee_id_to_users_table'
    UNION ALL SELECT '2026_02_18_100000_add_violation_and_escalation_required_to_incidents_table'
    UNION ALL SELECT '2026_02_24_000000_add_site_code_to_sites_table'
    UNION ALL SELECT '2026_02_24_000001_add_code_to_asset_categories_table'
    UNION ALL SELECT '2026_02_24_120000_add_fields_to_site_memberships_table'
    UNION ALL SELECT '2026_02_24_130000_migrate_current_site_to_site_memberships'
    UNION ALL SELECT '2026_02_24_140000_drop_current_site_id_from_users_table'
    UNION ALL SELECT '2026_02_25_100000_add_current_site_id_to_users_table'
    UNION ALL SELECT '2026_02_25_add_fcm_token_to_users_table'
    UNION ALL SELECT '2026_02_25_create_fcm_tokens_table'
    UNION ALL SELECT '2026_02_26_084910_make_media_type_nullable_on_asset_media_table'
    UNION ALL SELECT '2026_02_26_084911_make_file_name_nullable_on_asset_media_table'
    UNION ALL SELECT '2026_02_26_090000_create_device_tokens_table'
    UNION ALL SELECT '2026_02_26_091000_create_notifications_table'
    UNION ALL SELECT '2026_03_09_204233_create_jobs_table'
    UNION ALL SELECT '2026_03_10_120000_add_description_and_required_tools_to_ppm_checklists_table'
    UNION ALL SELECT '2026_03_29_130000_add_soft_deletes_to_models_tables'
    UNION ALL SELECT '2026_03_29_140000_create_ppm_plan_checklist_pivot_and_drop_ppm_plan_id_from_checklists'
    UNION ALL SELECT '2026_03_31_120000_add_description_to_ppm_plans_table'
    UNION ALL SELECT '2026_04_02_120000_add_created_by_to_work_permits_table'
    UNION ALL SELECT '2026_04_02_120000_create_import_batches_table'
    UNION ALL SELECT '2026_04_02_120000_create_system_logs_table'
    UNION ALL SELECT '2026_04_06_120000_add_estimated_duration_to_ppm_plans_table'
    UNION ALL SELECT '2026_04_06_180000_drop_extra_columns_from_incident_media_table'
    UNION ALL SELECT '2026_04_09_000001_add_reference_kind_to_notifications_table'
    UNION ALL SELECT '2026_04_09_120000_set_sites_default_status_to_pending_onboarding'
    UNION ALL SELECT '2026_04_15_000001_add_procurement_email_to_companies_table'
    UNION ALL SELECT '2026_04_15_000002_add_notification_settings_to_companies_table'
    UNION ALL SELECT '2026_04_15_000003_add_notification_settings_to_sites_table'
    UNION ALL SELECT '2026_04_15_000004_add_admin_id_to_companies_table'
    UNION ALL SELECT '2026_04_15_000005_add_two_factor_required_to_companies_table'
    UNION ALL SELECT '2026_04_15_000006_add_two_factor_fields_to_users_table'
    UNION ALL SELECT '2026_04_16_000001_add_backoffice_email_to_companies_table'
    UNION ALL SELECT '2026_04_28_000000_add_password_reset_otp_to_users_table'
) AS legacy
WHERE EXISTS (SELECT 1 FROM (SELECT migration FROM migrations) AS vendor
              WHERE vendor.migration = '2026_10_24_040000_add_asset_category_id_to_work_permits_table')
  AND NOT EXISTS (SELECT 1 FROM (SELECT migration FROM migrations) AS known WHERE known.migration = legacy.migration);

-- 2 ------------------------------------------------------------------------------------------------

UPDATE work_orders SET floor_id = NULL
WHERE floor_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM floors WHERE floors.id = work_orders.floor_id);

UPDATE system_logs SET site_id = NULL
WHERE site_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM sites WHERE sites.id = system_logs.site_id);

DELETE FROM notifications
WHERE NOT EXISTS (SELECT 1 FROM users WHERE users.id = notifications.user_id);

DELETE FROM units
WHERE NOT EXISTS (SELECT 1 FROM sites WHERE sites.id = units.site_id)
  AND NOT EXISTS (SELECT 1 FROM work_orders WHERE work_orders.unit_id = units.id);

UPDATE units SET floor_id = NULL
WHERE floor_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM floors WHERE floors.id = units.floor_id);

DELETE FROM zones
WHERE NOT EXISTS (SELECT 1 FROM sites WHERE sites.id = zones.site_id);

DELETE floors FROM floors
JOIN buildings ON buildings.id = floors.building_id
WHERE NOT EXISTS (SELECT 1 FROM sites WHERE sites.id = buildings.site_id)
  AND NOT EXISTS (SELECT 1 FROM units WHERE units.floor_id = floors.id)
  AND NOT EXISTS (SELECT 1 FROM work_orders WHERE work_orders.floor_id = floors.id);

DELETE FROM buildings
WHERE NOT EXISTS (SELECT 1 FROM sites WHERE sites.id = buildings.site_id)
  AND NOT EXISTS (SELECT 1 FROM floors WHERE floors.building_id = buildings.id)
  AND NOT EXISTS (SELECT 1 FROM units WHERE units.building_id = buildings.id)
  AND NOT EXISTS (SELECT 1 FROM zones WHERE zones.building_id = buildings.id)
  AND NOT EXISTS (SELECT 1 FROM work_orders WHERE work_orders.building_id = buildings.id);

-- Every count must be 0. If one is not, stop and look at the rows before the release.
SELECT 'buildings with no site' AS problem, COUNT(*) AS rows_left
FROM buildings WHERE NOT EXISTS (SELECT 1 FROM sites WHERE sites.id = buildings.site_id)
UNION ALL
SELECT 'floors with no building', COUNT(*)
FROM floors WHERE NOT EXISTS (SELECT 1 FROM buildings WHERE buildings.id = floors.building_id)
UNION ALL
SELECT 'work orders with no site', COUNT(*)
FROM work_orders WHERE NOT EXISTS (SELECT 1 FROM sites WHERE sites.id = work_orders.site_id)
UNION ALL
SELECT 'assets with no site', COUNT(*)
FROM assets WHERE NOT EXISTS (SELECT 1 FROM sites WHERE sites.id = assets.site_id)
UNION ALL
SELECT 'sites with no company', COUNT(*)
FROM sites WHERE company_id IS NOT NULL AND NOT EXISTS (SELECT 1 FROM companies WHERE companies.id = sites.company_id);
