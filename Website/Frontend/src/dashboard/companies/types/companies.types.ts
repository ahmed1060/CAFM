import type { SiteType } from "@/dashboard/sites/types/sites.types";

export interface CompanyFiltersType {
  search_key: string;
  type: string;
  industry: string;
}
export interface CompanyStatsType {
  total_companies: string;
  total_sites: string;
  industries: string;
  active_users: string;
}

export interface CompanyType {
  id: number;
  name: string;
  type: number;
  industry: number;
  headquarters: string;
  contact_email: string;
  contact_phone: string;
  admin_id?: number | null;
  enable_multi_site_management: boolean;
  require_sla_configuration: boolean;
  enable_procurement_integration: boolean;
  max_sites: number;
  procurement_email: string | null;
  backoffice_email: string | null;
  max_assets: number;
  max_users: number;
  sites_count: number;
  assets_count: number;
  users_count: number;
  created_at: string;
  updated_at: string;
  notification_settings: NotificationSettingsType;
  two_factor_required: boolean;
  lock_late_ppm_assignment: boolean;
  sites?: SiteType[];
}
export interface NotificationSettingsType {
  email: boolean;
  push: boolean;
  sla_breach_alerts: boolean;
  daily_summary: boolean;
  weekly_report: boolean;
}
