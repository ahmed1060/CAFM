<?php

namespace App\Enums;

/**
 * Spatie permission names (guard: web). Aligned with the permissions matrix (all roles).
 */
class PermissionEnum
{
    public const DASHBOARD_HOME_VIEW = 'dashboard.home.view';
    public const DASHBOARD_HOME_FILTER_COMPANY = 'dashboard.home.filter_company';
    public const DASHBOARD_HOME_FILTER_SITE = 'dashboard.home.filter_site';

    public const ANALYTICS_VIEW = 'analytics.view';
    public const ANALYTICS_FILTER_COMPANY = 'analytics.filter_company';
    public const ANALYTICS_FILTER_SITE = 'analytics.filter_site';

    public const COMPANIES_VIEW_LIST = 'companies.view_list';

    /** Also needs companies.view_list. */
    public const COMPANIES_EXPORT = 'companies.export';

    public const COMPANIES_VIEW_DETAILS = 'companies.view_details';

    public const COMPANIES_CREATE = 'companies.create';

    public const COMPANIES_EDIT = 'companies.edit';

    public const COMPANIES_DELETE = 'companies.delete';

    public const COMPANIES_CONFIGURE_SETTINGS = 'companies.configure_settings';

    public const COMPANIES_TOGGLE_2FA = 'companies.toggle_2fa';

    public const SITES_VIEW_LIST = 'sites.view_list';

    public const SITES_VIEW_DETAILS = 'sites.view_details';

    public const SITES_CREATE = 'sites.create';

    public const SITES_EDIT = 'sites.edit';

    /** The site's own SLA times. On its own: sites.edit no longer opens it. */
    public const SITES_EDIT_SLA = 'sites.edit_sla';

    /** Deletes buildings, floors, units and zones. Also needs sites.edit. */
    public const SITES_DELETE_LOCATIONS = 'sites.delete_locations';

    public const SITES_DELETE = 'sites.delete';

    public const SITES_EXPORT = 'sites.export';

    public const SITES_IMPORT_BULK = 'sites.import_bulk';

    public const SITES_DOWNLOAD_TEMPLATE = 'sites.download_template';

    public const SITES_DEACTIVATE = 'sites.deactivate';

    public const SITES_ASSIGN_MANAGER = 'sites.assign_manager';

    public const ASSETS_VIEW_LIST = 'assets.view_list';

    public const ASSETS_VIEW_DETAILS = 'assets.view_details';

    public const ASSETS_REGISTER = 'assets.register';

    public const ASSETS_EDIT = 'assets.edit';

    /** Production lines. On its own: assets.edit no longer opens it. */
    public const ASSETS_MANAGE_LINES = 'assets.manage_lines';

    public const ASSETS_DELETE = 'assets.delete';

    public const ASSETS_IMPORT_BULK = 'assets.import_bulk';

    public const ASSETS_EXPORT = 'assets.export';

    public const ASSETS_GENERATE_QR = 'assets.generate_qr';

    public const ASSETS_UPDATE_SERIAL = 'assets.update_serial';

    public const ASSETS_SCAN_QR = 'assets.scan_qr';

    /** V7 S4: record a machine's running-hours reading (migration 2026_12_13_120300). */
    public const ASSET_METERS_RECORD = 'asset_meters.record';

    public const PPM_VIEW_LIST = 'ppm.view_list';

    /** Plans and open PPMs, with ppm.view_list; checklists, with ppm.create_plan. */
    public const PPM_EXPORT = 'ppm.export';

    public const PPM_VIEW_DETAILS = 'ppm.view_details';

    public const PPM_CREATE_PLAN = 'ppm.create_plan';

    /** CC-23: approve or reject a PPM hold and its extension. */
    public const PPM_HOLDS_DECIDE = 'ppm_holds.decide';

    public const CORRECTIVE_VIEW_LIST = 'corrective_requests.view_list';

    public const CORRECTIVE_VIEW_DETAILS = 'corrective_requests.view_details';

    public const CORRECTIVE_CREATE = 'corrective_requests.create';

    public const CORRECTIVE_EDIT = 'corrective_requests.edit';

    public const CORRECTIVE_DELETE = 'corrective_requests.delete';

    public const CORRECTIVE_ASSIGN = 'corrective_requests.assign';

    public const CORRECTIVE_CHANGE_PRIORITY = 'corrective_requests.change_priority';

    public const CORRECTIVE_CHANGE_STATUS = 'corrective_requests.change_status';

    public const CORRECTIVE_SET_ON_PROGRESS = 'corrective_requests.set_on_progress';

    public const CORRECTIVE_CLOSE = 'corrective_requests.close';

    public const CORRECTIVE_REOPEN = 'corrective_requests.reopen';

    public const CORRECTIVE_COMMENT = 'corrective_requests.comment';

    public const CORRECTIVE_UPLOAD_ATTACHMENT = 'corrective_requests.upload_attachment';

    public const WORK_ORDERS_VIEW = 'work_orders.view';

    public const WORK_ORDERS_CREATE = 'work_orders.create';

    public const WORK_ORDERS_EDIT = 'work_orders.edit';

    /** V7 S3: approve, reject and issue spare parts on a work order (migration 2026_12_13_110200). */
    public const WORK_ORDER_PARTS_APPROVE = 'work_order_parts.approve';

    /** V7 parts catalog (owner, Dec 23): a machine's parts list, the catalog, its import and suppliers. */
    public const SPARE_PARTS_MANAGE = 'spare_parts.manage';

    /** Takes a part off a machine's list or a supplier off a part. Also needs spare_parts.manage. */
    public const SPARE_PARTS_DELETE = 'spare_parts.delete';

    /** Warehouse (step 5.1, Q1; migration 2026_12_26_110000): the stock of a site, its history and what waits at the counter. */
    public const WAREHOUSE_VIEW = 'warehouse.view';

    /** Receive new parts, issue to a work order and take back. Who may do the last two also depends on the site: StoreKeepers. */
    public const WAREHOUSE_MOVE = 'warehouse.move';

    /** Count the shelf, and set a part's minimum and shelf. */
    public const WAREHOUSE_COUNT = 'warehouse.count';

    public const WORK_ORDERS_DELETE = 'work_orders.delete';

    public const WORK_ORDERS_ASSIGN = 'work_orders.assign';

    public const WORK_ORDERS_CLOSE_INCIDENT = 'work_orders.close_incident';

    /** P1-18 (D6): respond, start, hold, resume, complete, tick tasks, log parts, on correctives and PPMs. */
    public const WORK_ORDERS_EXECUTE = 'work_orders.execute';

    /** CC-24: take a work order or PPM out of hold (resume). Not the technician's. */
    public const WORK_ORDERS_RESUME = 'work_orders.resume';

    /** P1-18 (D6b): act for the assignee; a reason is required and logged. */
    public const WORK_ORDERS_ACT_ON_BEHALF = 'work_orders.act_on_behalf';

    public const INCIDENTS_VIEW_LIST = 'incidents.view_list';

    /** Also needs incidents.view_list. */
    public const INCIDENTS_EXPORT = 'incidents.export';

    public const INCIDENTS_VIEW_DETAILS = 'incidents.view_details';

    public const INCIDENTS_CREATE = 'incidents.create';

    public const INCIDENTS_EDIT = 'incidents.edit';

    public const INCIDENTS_DELETE = 'incidents.delete';

    public const INCIDENTS_IMPORT_BULK = 'incidents.import_bulk';

    public const WORK_PERMITS_VIEW_LIST = 'work_permits.view_list';

    /** Also needs work_permits.view_list. */
    public const WORK_PERMITS_EXPORT = 'work_permits.export';

    public const WORK_PERMITS_VIEW_DETAILS = 'work_permits.view_details';

    public const WORK_PERMITS_CREATE = 'work_permits.create';

    public const WORK_PERMITS_EDIT = 'work_permits.edit';

    public const WORK_PERMITS_DELETE = 'work_permits.delete';

    public const WORK_PERMITS_IMPORT_BULK = 'work_permits.import_bulk';

    public const WORK_PERMITS_ATTACH_ASSETS = 'work_permits.attach_assets';

    public const WORK_PERMITS_DETACH_ASSETS = 'work_permits.detach_assets';

    public const WORK_PERMITS_SYNC_ASSETS = 'work_permits.sync_assets';

    public const WORK_PERMIT_TASKS_VIEW_LIST = 'work_permit_tasks.view_list';

    public const WORK_PERMIT_TASKS_VIEW_DETAILS = 'work_permit_tasks.view_details';

    public const WORK_PERMIT_TASKS_CREATE = 'work_permit_tasks.create';

    public const WORK_PERMIT_TASKS_EDIT = 'work_permit_tasks.edit';

    public const WORK_PERMIT_TASKS_DELETE = 'work_permit_tasks.delete';

    public const WORK_PERMIT_TASKS_IMPORT_BULK = 'work_permit_tasks.import_bulk';

    public const DEPARTMENTS_VIEW_LIST = 'departments.view_list';

    public const DEPARTMENTS_VIEW_DETAILS = 'departments.view_details';

    public const DEPARTMENTS_CREATE = 'departments.create';

    public const DEPARTMENTS_EDIT = 'departments.edit';

    public const DEPARTMENTS_DELETE = 'departments.delete';

    public const USERS_VIEW_LIST = 'users.view_list';

    public const USERS_VIEW_DETAILS = 'users.view_details';

    public const USERS_CREATE = 'users.create';

    public const USERS_EDIT = 'users.edit';

    public const USERS_DELETE = 'users.delete';

    public const USERS_ASSIGN_TO_SITE = 'users.assign_to_site';

    public const USERS_CHANGE_ROLE = 'users.change_role';

    public const USERS_SUSPEND = 'users.suspend';

    public const USERS_ACTIVATE = 'users.activate';

    public const ROLES_VIEW_PERMISSIONS = 'roles.view_permissions';

    public const ROLES_ASSIGN_PERMISSIONS = 'roles.assign_permissions';

    public const SETTINGS_VIEW = 'settings.view';

    /** Frontend page: Settings → General Settings tab. */
    public const SETTINGS_GENERAL = 'settings.general';

    /** Frontend page: Settings → Asset Categories and Checklist Task Groups tabs. */
    public const SETTINGS_CONFIGURATION = 'settings.configuration';

    /** The asset categories, sub-categories and types. One tree for every client and site. */
    public const SETTINGS_MANAGE_CATEGORIES = 'settings.manage_categories';

    /** The groups that checklist tasks are put in. One list for every client and site. */
    public const SETTINGS_MANAGE_TASK_GROUPS = 'settings.manage_task_groups';

    public const SETTINGS_CLIENT_INFO = 'settings.client_info';

    public const SETTINGS_NOTIFICATION = 'settings.notification';

    public const SETTINGS_SECURITY = 'settings.security';

    /** Frontend card: Settings → General → Default SLA (a company's SLA for sites with none of their own). */
    public const DEFAULT_SLA_VIEW = 'default_sla.view';

    public const DEFAULT_SLA_EDIT = 'default_sla.edit';

    /**
     * Owner decision (Dec 22): may this role sign in to and use the mobile app? A switch on the
     * Roles screen; every role has it unless an admin turns it off (EnsurePlatformAccess).
     */
    public const MOBILE_ACCESS = 'mobile.access';

    /**
     * Owner decision (Dec 22, "صلاحية لكل هوم"): one switch per mobile home, so a role calls only
     * the home it was given. Supervisor home (and its team, tasks and analytics screens).
     */
    public const MOBILE_SUPERVISOR_HOME = 'mobile.supervisor_home';

    /** Site manager home and its analytics screen on the mobile app. */
    public const MOBILE_SITE_MANAGER_HOME = 'mobile.site_manager_home';

    /**
     * Names that nothing asks for: the Roles screen does not offer them, because ticking one changes
     * nothing. The roles keep them. A name leaves this list when the code starts to ask for it.
     *
     * @return list<string>
     */
    public static function withoutEffect(): array
    {
        return [
            self::DASHBOARD_HOME_FILTER_COMPANY,
            self::DASHBOARD_HOME_FILTER_SITE,
            self::ANALYTICS_FILTER_COMPANY,
            self::ANALYTICS_FILTER_SITE,
            self::ASSETS_GENERATE_QR,
            self::CORRECTIVE_SET_ON_PROGRESS,
            self::CORRECTIVE_COMMENT,
            self::CORRECTIVE_UPLOAD_ATTACHMENT,
            self::WORK_ORDERS_CREATE,
            self::WORK_ORDERS_CLOSE_INCIDENT,
        ];
    }

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::MOBILE_ACCESS,
            self::MOBILE_SUPERVISOR_HOME,
            self::MOBILE_SITE_MANAGER_HOME,
            self::DASHBOARD_HOME_VIEW,
            self::DASHBOARD_HOME_FILTER_COMPANY,
            self::DASHBOARD_HOME_FILTER_SITE,
            self::ANALYTICS_VIEW,
            self::ANALYTICS_FILTER_COMPANY,
            self::ANALYTICS_FILTER_SITE,
            self::COMPANIES_VIEW_LIST,
            self::COMPANIES_EXPORT,
            self::COMPANIES_VIEW_DETAILS,
            self::COMPANIES_CREATE,
            self::COMPANIES_EDIT,
            self::COMPANIES_DELETE,
            self::COMPANIES_CONFIGURE_SETTINGS,
            self::COMPANIES_TOGGLE_2FA,
            self::SITES_VIEW_LIST,
            self::SITES_VIEW_DETAILS,
            self::SITES_CREATE,
            self::SITES_EDIT,
            self::SITES_EDIT_SLA,
            self::SITES_DELETE_LOCATIONS,
            self::SITES_DELETE,
            self::SITES_EXPORT,
            self::SITES_IMPORT_BULK,
            self::SITES_DOWNLOAD_TEMPLATE,
            self::SITES_DEACTIVATE,
            self::SITES_ASSIGN_MANAGER,
            self::ASSETS_VIEW_LIST,
            self::ASSETS_VIEW_DETAILS,
            self::ASSETS_REGISTER,
            self::ASSETS_EDIT,
            self::ASSETS_MANAGE_LINES,
            self::ASSETS_DELETE,
            self::ASSETS_IMPORT_BULK,
            self::ASSETS_EXPORT,
            self::ASSETS_GENERATE_QR,
            self::ASSETS_UPDATE_SERIAL,
            self::ASSETS_SCAN_QR,
            self::PPM_VIEW_LIST,
            self::PPM_EXPORT,
            self::PPM_VIEW_DETAILS,
            self::PPM_CREATE_PLAN,
            self::PPM_HOLDS_DECIDE,
            self::CORRECTIVE_VIEW_LIST,
            self::CORRECTIVE_VIEW_DETAILS,
            self::CORRECTIVE_CREATE,
            self::CORRECTIVE_EDIT,
            self::CORRECTIVE_DELETE,
            self::CORRECTIVE_ASSIGN,
            self::CORRECTIVE_CHANGE_PRIORITY,
            self::CORRECTIVE_CHANGE_STATUS,
            self::CORRECTIVE_SET_ON_PROGRESS,
            self::CORRECTIVE_CLOSE,
            self::CORRECTIVE_REOPEN,
            self::CORRECTIVE_COMMENT,
            self::CORRECTIVE_UPLOAD_ATTACHMENT,
            self::WORK_ORDERS_VIEW,
            self::WORK_ORDERS_CREATE,
            self::WORK_ORDERS_EDIT,
            self::ASSET_METERS_RECORD,
            self::WORK_ORDER_PARTS_APPROVE,
            self::SPARE_PARTS_MANAGE,
            self::SPARE_PARTS_DELETE,
            self::WAREHOUSE_VIEW,
            self::WAREHOUSE_MOVE,
            self::WAREHOUSE_COUNT,
            self::WORK_ORDERS_DELETE,
            self::WORK_ORDERS_ASSIGN,
            self::WORK_ORDERS_CLOSE_INCIDENT,
            self::WORK_ORDERS_EXECUTE,
            self::WORK_ORDERS_RESUME,
            self::WORK_ORDERS_ACT_ON_BEHALF,
            self::INCIDENTS_VIEW_LIST,
            self::INCIDENTS_EXPORT,
            self::INCIDENTS_VIEW_DETAILS,
            self::INCIDENTS_CREATE,
            self::INCIDENTS_EDIT,
            self::INCIDENTS_DELETE,
            self::INCIDENTS_IMPORT_BULK,
            self::WORK_PERMITS_VIEW_LIST,
            self::WORK_PERMITS_EXPORT,
            self::WORK_PERMITS_VIEW_DETAILS,
            self::WORK_PERMITS_CREATE,
            self::WORK_PERMITS_EDIT,
            self::WORK_PERMITS_DELETE,
            self::WORK_PERMITS_IMPORT_BULK,
            self::WORK_PERMITS_ATTACH_ASSETS,
            self::WORK_PERMITS_DETACH_ASSETS,
            self::WORK_PERMITS_SYNC_ASSETS,
            self::WORK_PERMIT_TASKS_VIEW_LIST,
            self::WORK_PERMIT_TASKS_VIEW_DETAILS,
            self::WORK_PERMIT_TASKS_CREATE,
            self::WORK_PERMIT_TASKS_EDIT,
            self::WORK_PERMIT_TASKS_DELETE,
            self::WORK_PERMIT_TASKS_IMPORT_BULK,
            self::DEPARTMENTS_VIEW_LIST,
            self::DEPARTMENTS_VIEW_DETAILS,
            self::DEPARTMENTS_CREATE,
            self::DEPARTMENTS_EDIT,
            self::DEPARTMENTS_DELETE,
            self::USERS_VIEW_LIST,
            self::USERS_VIEW_DETAILS,
            self::USERS_CREATE,
            self::USERS_EDIT,
            self::USERS_DELETE,
            self::USERS_ASSIGN_TO_SITE,
            self::USERS_CHANGE_ROLE,
            self::USERS_SUSPEND,
            self::USERS_ACTIVATE,
            self::ROLES_VIEW_PERMISSIONS,
            self::ROLES_ASSIGN_PERMISSIONS,
            self::SETTINGS_VIEW,
            self::SETTINGS_GENERAL,
            self::SETTINGS_CONFIGURATION,
            self::SETTINGS_MANAGE_CATEGORIES,
            self::SETTINGS_MANAGE_TASK_GROUPS,
            self::SETTINGS_CLIENT_INFO,
            self::SETTINGS_NOTIFICATION,
            self::SETTINGS_SECURITY,
            self::DEFAULT_SLA_VIEW,
            self::DEFAULT_SLA_EDIT,
        ];
    }

    /**
     * Admin role (company admin). Matches the production Roles screen (2026-11-26): correctives, work orders,
     * incidents, work permits and settings; read-only assets, PPM, sites and departments; no company, site,
     * department or user management (super admin only).
     *
     * @return list<string>
     */
    public static function forAdminRole(): array
    {
        return [
            self::MOBILE_ACCESS,
            self::DASHBOARD_HOME_VIEW,
            self::ANALYTICS_VIEW,
            self::SITES_VIEW_LIST,
            self::ASSETS_VIEW_LIST,
            self::ASSETS_VIEW_DETAILS,
            self::ASSETS_EXPORT,
            self::PPM_VIEW_LIST,
            self::PPM_EXPORT,
            self::PPM_VIEW_DETAILS,
            self::CORRECTIVE_VIEW_LIST,
            self::CORRECTIVE_VIEW_DETAILS,
            self::CORRECTIVE_CREATE,
            self::CORRECTIVE_EDIT,
            self::CORRECTIVE_ASSIGN,
            self::CORRECTIVE_CHANGE_PRIORITY,
            self::CORRECTIVE_CHANGE_STATUS,
            self::CORRECTIVE_SET_ON_PROGRESS,
            self::CORRECTIVE_CLOSE,
            self::CORRECTIVE_REOPEN,
            self::CORRECTIVE_COMMENT,
            self::CORRECTIVE_UPLOAD_ATTACHMENT,
            self::WORK_ORDERS_VIEW,
            self::WORK_ORDERS_CREATE,
            self::WORK_ORDERS_EDIT,
            self::ASSET_METERS_RECORD,
            self::WORK_ORDER_PARTS_APPROVE,
            self::WORK_ORDERS_ASSIGN,
            self::WORK_ORDERS_CLOSE_INCIDENT,
            self::WORK_ORDERS_EXECUTE,
            self::WORK_ORDERS_ACT_ON_BEHALF,
            self::INCIDENTS_VIEW_LIST,
            self::INCIDENTS_EXPORT,
            self::INCIDENTS_VIEW_DETAILS,
            self::INCIDENTS_CREATE,
            self::INCIDENTS_EDIT,
            self::INCIDENTS_IMPORT_BULK,
            self::WORK_PERMITS_VIEW_LIST,
            self::WORK_PERMITS_EXPORT,
            self::WORK_PERMITS_VIEW_DETAILS,
            self::WORK_PERMITS_CREATE,
            self::WORK_PERMITS_EDIT,
            self::WORK_PERMITS_IMPORT_BULK,
            self::WORK_PERMITS_ATTACH_ASSETS,
            self::WORK_PERMITS_SYNC_ASSETS,
            self::WORK_PERMIT_TASKS_VIEW_LIST,
            self::WORK_PERMIT_TASKS_VIEW_DETAILS,
            self::WORK_PERMIT_TASKS_CREATE,
            self::WORK_PERMIT_TASKS_EDIT,
            self::WORK_PERMIT_TASKS_IMPORT_BULK,
            self::DEPARTMENTS_VIEW_LIST,
            // P1-30 (D2): company admins manage their own company's departments.
            self::DEPARTMENTS_VIEW_DETAILS,
            self::DEPARTMENTS_CREATE,
            self::DEPARTMENTS_EDIT,
            self::DEPARTMENTS_DELETE,
            self::SETTINGS_VIEW,
            self::SETTINGS_GENERAL,
            self::SETTINGS_CLIENT_INFO,
            self::SETTINGS_NOTIFICATION,
            self::SETTINGS_SECURITY,
            self::DEFAULT_SLA_VIEW,
            self::DEFAULT_SLA_EDIT,
        ];
    }

    /**
     * Site manager role. Matches the production Roles screen (2026-11-26).
     *
     * @return list<string>
     */
    public static function forSiteManagerRole(): array
    {
        return [
            self::MOBILE_ACCESS,
            self::MOBILE_SITE_MANAGER_HOME,
            self::DASHBOARD_HOME_VIEW,
            self::ANALYTICS_VIEW,
            // Owner, 7 Dec 2026: they pick their own site when they send a request.
            self::SITES_VIEW_LIST,
            self::ASSETS_VIEW_LIST,
            self::ASSETS_VIEW_DETAILS,
            self::ASSETS_EDIT,
            self::ASSETS_MANAGE_LINES,
            self::ASSETS_EXPORT,
            self::ASSETS_GENERATE_QR,
            self::ASSETS_SCAN_QR,
            self::PPM_VIEW_LIST,
            self::PPM_EXPORT,
            self::PPM_VIEW_DETAILS,
            self::CORRECTIVE_VIEW_LIST,
            self::CORRECTIVE_VIEW_DETAILS,
            self::CORRECTIVE_CREATE,
            self::CORRECTIVE_EDIT,
            self::CORRECTIVE_ASSIGN,
            self::CORRECTIVE_CHANGE_PRIORITY,
            self::CORRECTIVE_CHANGE_STATUS,
            self::CORRECTIVE_SET_ON_PROGRESS,
            self::CORRECTIVE_CLOSE,
            self::CORRECTIVE_REOPEN,
            self::CORRECTIVE_COMMENT,
            self::CORRECTIVE_UPLOAD_ATTACHMENT,
            self::WORK_ORDERS_VIEW,
            self::WORK_ORDERS_CREATE,
            self::WORK_ORDERS_EDIT,
            self::ASSET_METERS_RECORD,
            self::WORK_ORDER_PARTS_APPROVE,
            // Warehouse Q5: they are told when a part must be reordered.
            self::WAREHOUSE_VIEW,
            self::WORK_ORDERS_ASSIGN,
            self::WORK_ORDERS_CLOSE_INCIDENT,
            self::WORK_ORDERS_EXECUTE,
            self::WORK_ORDERS_ACT_ON_BEHALF,
            self::INCIDENTS_VIEW_LIST,
            self::INCIDENTS_EXPORT,
            self::INCIDENTS_VIEW_DETAILS,
            self::INCIDENTS_CREATE,
            self::INCIDENTS_EDIT,
            self::INCIDENTS_IMPORT_BULK,
            self::WORK_PERMITS_VIEW_LIST,
            self::WORK_PERMITS_EXPORT,
            self::WORK_PERMITS_VIEW_DETAILS,
            self::WORK_PERMITS_CREATE,
            self::WORK_PERMITS_EDIT,
            self::WORK_PERMITS_IMPORT_BULK,
            self::WORK_PERMITS_ATTACH_ASSETS,
            self::WORK_PERMITS_DETACH_ASSETS,
            self::WORK_PERMITS_SYNC_ASSETS,
            self::WORK_PERMIT_TASKS_VIEW_LIST,
            self::WORK_PERMIT_TASKS_VIEW_DETAILS,
            self::WORK_PERMIT_TASKS_CREATE,
            self::WORK_PERMIT_TASKS_EDIT,
            self::WORK_PERMIT_TASKS_IMPORT_BULK,
            self::DEPARTMENTS_VIEW_LIST,
            self::DEPARTMENTS_VIEW_DETAILS,
            self::SETTINGS_VIEW,
            self::SETTINGS_GENERAL,
            self::SETTINGS_NOTIFICATION,
            self::SETTINGS_SECURITY,
            self::DEFAULT_SLA_VIEW,
        ];
    }

    /**
     * Client user role (requester). Matches the production Roles screen (2026-11-26), except
     * work_orders.edit, removed on the owner's decision (2026-11-29): requesters must not complete,
     * hold or resume PPMs, tick PPM tasks or edit work-order spare parts.
     *
     * @return list<string>
     */
    public static function forClientUserRole(): array
    {
        return [
            self::MOBILE_ACCESS,
            self::DASHBOARD_HOME_VIEW,
            self::ANALYTICS_VIEW,
            // Owner, 7 Dec 2026: they pick their own site when they send a request.
            self::SITES_VIEW_LIST,
            self::CORRECTIVE_VIEW_LIST,
            self::CORRECTIVE_VIEW_DETAILS,
            self::CORRECTIVE_CREATE,
            self::CORRECTIVE_CHANGE_PRIORITY,
            self::CORRECTIVE_COMMENT,
            self::CORRECTIVE_UPLOAD_ATTACHMENT,
            self::WORK_ORDERS_VIEW,
            self::WORK_ORDERS_CREATE,
            self::INCIDENTS_VIEW_LIST,
            self::INCIDENTS_EXPORT,
            self::INCIDENTS_VIEW_DETAILS,
            self::INCIDENTS_CREATE,
            self::INCIDENTS_EDIT,
            self::WORK_PERMITS_VIEW_LIST,
            self::WORK_PERMITS_EXPORT,
            self::WORK_PERMITS_VIEW_DETAILS,
            self::WORK_PERMIT_TASKS_VIEW_LIST,
            self::WORK_PERMIT_TASKS_VIEW_DETAILS,
            self::WORK_PERMIT_TASKS_CREATE,
            self::WORK_PERMIT_TASKS_EDIT,
            self::SETTINGS_VIEW,
            self::SETTINGS_GENERAL,
            self::SETTINGS_CLIENT_INFO,
            self::SETTINGS_NOTIFICATION,
            self::SETTINGS_SECURITY,
        ];
    }

    /**
     * Store Keeper role (warehouse, step 5.1, Q1 of Dec 25): the stock of their site(s) and their own
     * settings, nothing else. They work on the web, so no mobile.access.
     *
     * @return list<string>
     */
    public static function forStoreKeeperRole(): array
    {
        return [
            self::WAREHOUSE_VIEW,
            self::WAREHOUSE_MOVE,
            self::WAREHOUSE_COUNT,
            // IC-21: every role can report an incident; the web's form is on the incident list.
            self::INCIDENTS_VIEW_LIST,
            self::INCIDENTS_VIEW_DETAILS,
            self::INCIDENTS_CREATE,
            self::SETTINGS_VIEW,
            self::SETTINGS_GENERAL,
            self::SETTINGS_NOTIFICATION,
            self::SETTINGS_SECURITY,
        ];
    }

    /**
     * Technician role. Matches the production Roles screen (2026-11-26).
     *
     * @return list<string>
     */
    public static function forTechnicianRole(): array
    {
        return [
            self::MOBILE_ACCESS,
            self::ANALYTICS_VIEW,
            self::COMPANIES_VIEW_LIST,
            self::COMPANIES_VIEW_DETAILS,
            self::ASSETS_VIEW_LIST,
            self::ASSETS_VIEW_DETAILS,
            self::ASSETS_SCAN_QR,
            self::PPM_VIEW_LIST,
            self::PPM_VIEW_DETAILS,
            self::CORRECTIVE_VIEW_LIST,
            self::CORRECTIVE_VIEW_DETAILS,
            self::CORRECTIVE_EDIT,
            self::CORRECTIVE_CHANGE_STATUS,
            self::CORRECTIVE_SET_ON_PROGRESS,
            self::CORRECTIVE_COMMENT,
            self::CORRECTIVE_UPLOAD_ATTACHMENT,
            self::WORK_ORDERS_VIEW,
            self::WORK_ORDERS_EDIT,
            self::ASSET_METERS_RECORD,
            self::WORK_ORDERS_EXECUTE,
            // IC-21: every role can report an incident.
            self::INCIDENTS_CREATE,
            self::WORK_PERMITS_VIEW_LIST,
            self::WORK_PERMITS_VIEW_DETAILS,
            self::WORK_PERMIT_TASKS_VIEW_LIST,
            self::WORK_PERMIT_TASKS_VIEW_DETAILS,
            self::SETTINGS_VIEW,
            self::SETTINGS_GENERAL,
            self::SETTINGS_NOTIFICATION,
            self::SETTINGS_SECURITY,
        ];
    }

    /**
     * Supervisor role. Matches the production Roles screen (2026-11-26).
     *
     * @return list<string>
     */
    public static function forSupervisorRole(): array
    {
        return [
            self::MOBILE_ACCESS,
            self::MOBILE_SUPERVISOR_HOME,
            self::DASHBOARD_HOME_VIEW,
            self::DASHBOARD_HOME_FILTER_SITE,
            self::ANALYTICS_VIEW,
            self::ANALYTICS_FILTER_SITE,
            self::SITES_VIEW_LIST,
            self::SITES_VIEW_DETAILS,
            self::ASSETS_VIEW_LIST,
            self::ASSETS_VIEW_DETAILS,
            self::ASSETS_REGISTER,
            self::ASSETS_EDIT,
            self::ASSETS_MANAGE_LINES,
            self::ASSETS_EXPORT,
            self::ASSETS_GENERATE_QR,
            self::ASSETS_SCAN_QR,
            self::PPM_VIEW_LIST,
            self::PPM_EXPORT,
            self::PPM_VIEW_DETAILS,
            self::PPM_CREATE_PLAN,
            self::PPM_HOLDS_DECIDE,
            self::CORRECTIVE_VIEW_LIST,
            self::CORRECTIVE_VIEW_DETAILS,
            self::CORRECTIVE_CREATE,
            self::CORRECTIVE_EDIT,
            self::CORRECTIVE_ASSIGN,
            self::CORRECTIVE_CHANGE_PRIORITY,
            self::CORRECTIVE_CHANGE_STATUS,
            self::CORRECTIVE_SET_ON_PROGRESS,
            self::CORRECTIVE_CLOSE,
            self::CORRECTIVE_REOPEN,
            self::CORRECTIVE_COMMENT,
            self::CORRECTIVE_UPLOAD_ATTACHMENT,
            self::WORK_ORDERS_VIEW,
            self::WORK_ORDERS_CREATE,
            self::WORK_ORDERS_EDIT,
            self::ASSET_METERS_RECORD,
            self::WORK_ORDER_PARTS_APPROVE,
            self::WORK_ORDERS_ASSIGN,
            self::WORK_ORDERS_CLOSE_INCIDENT,
            self::WORK_ORDERS_EXECUTE,
            self::WORK_ORDERS_RESUME,
            self::WORK_ORDERS_ACT_ON_BEHALF,
            self::INCIDENTS_VIEW_LIST,
            self::INCIDENTS_EXPORT,
            self::INCIDENTS_VIEW_DETAILS,
            self::INCIDENTS_CREATE,
            self::INCIDENTS_EDIT,
            self::WORK_PERMITS_VIEW_LIST,
            self::WORK_PERMITS_EXPORT,
            self::WORK_PERMITS_VIEW_DETAILS,
            self::WORK_PERMITS_CREATE,
            self::WORK_PERMITS_EDIT,
            self::WORK_PERMITS_ATTACH_ASSETS,
            self::WORK_PERMITS_DETACH_ASSETS,
            self::WORK_PERMITS_SYNC_ASSETS,
            self::WORK_PERMIT_TASKS_VIEW_LIST,
            self::WORK_PERMIT_TASKS_VIEW_DETAILS,
            self::WORK_PERMIT_TASKS_CREATE,
            self::WORK_PERMIT_TASKS_EDIT,
            self::WORK_PERMIT_TASKS_IMPORT_BULK,
            self::DEPARTMENTS_VIEW_LIST,
            self::DEPARTMENTS_VIEW_DETAILS,
            self::SETTINGS_VIEW,
            self::SETTINGS_GENERAL,
            self::SETTINGS_NOTIFICATION,
            self::SETTINGS_SECURITY,
        ];
    }
}
