export interface DashboardResponse {
  permissions: Permissions;
  kpis: KPIs;
  charts: Charts;
  recent_activity: RecentActivity[];
  filters: Filters;
}

export interface Permissions {
  can_view: boolean;
  can_filter_company: boolean;
  can_filter_site: boolean;
}

export interface KPIs {
  open_ppms_pending: number;
  open_corrective_pending: number;
  completed_this_month: number;
  sla_breaches: number;
  active_assets: number;
  active_users: number;
}

export interface Charts {
  sla_compliance_trend: SLAComplianceTrend[];
  source: SourceChart;
  urgency: UrgencyChart;
}

export interface SLAComplianceTrend {
  month: string;
  percent: number;
  total: number;
  compliant: number;
}

export interface SourceChart {
  ppm: ChartItem;
  cm: ChartItem;
}

export interface UrgencyChart {
  "1": ChartItem;
  "2": ChartItem;
  "3": ChartItem;
  "4": ChartItem;
}

export interface ChartItem {
  label: string;
  count: number;
  percentage: number;
}

export interface RecentActivity {
  id: number;
  action: string;
  title: string;
  detail: string | null;
  created_at: string;
}

export interface Filters {
  available_companies: Company[];
  available_sites: Site[];
  applied: AppliedFilters;
}

export interface Company {
  id: number;
  name: string;
}

export interface Site {
  id: number;
  name: {
    ar: string;
    en: string;
  };
  company_id: number;
}

export interface AppliedFilters {
  company_id: number | null;
  site_id: number | null;
}

export interface DashboardFiltersParams {
  company_id?: number;
  site_id?: number;
  date_preset?: string;
  start_date?: string;
  end_date?: string;
}
