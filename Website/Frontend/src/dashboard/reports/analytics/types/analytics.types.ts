import type { IconType } from "react-icons/lib";

export interface CardItems {
  mainColor: string;
  valueSign: string;
  icon: IconType;
  value: number;
  description: string;
  period: string;
  trendIcon: IconType;
  trendValue: number | string;
  trendSign: string;
}

export interface PriorityTypes {
  color: string;
  name: string;
  value: number;
}

export interface AnalyticsResponse {
  permissions: AnalyticsPermissions;
  filters: AnalyticsFilters;
  kpis: AnalyticsKpis;
  monthly_performance_trends: MonthlyPerformanceTrend[];
  site_comparison: SiteComparisonItem[];
  priority_distribution: PriorityDistributionItem[];
  resolution_time_distribution: ResolutionTimeDistributionItem[];
  service_type_performance: ServiceTypePerformanceItem[];
  /** P1-31 (D1): performance per department; replaces the service-type table on the web. */
  department_performance?: DepartmentPerformanceItem[];
  top_technician_performance: TopTechnicianPerformanceItem[];
}

export interface AnalyticsPermissions {
  can_view: boolean;
  can_filter_company: boolean;
  can_filter_site: boolean;
}

export interface AnalyticsFilters {
  available_companies: AnalyticsCompany[];
  available_sites: AnalyticsSite[];
  available_departments?: AnalyticsDepartment[];
  applied: AnalyticsAppliedFilters;
}

export interface AnalyticsCompany {
  id: number;
  name: string;
}

export interface AnalyticsDepartment {
  id: number;
  name: {
    ar: string;
    en: string;
  } | string;
}

export interface AnalyticsSite {
  id: number;
  name: {
    ar: string;
    en: string;
  };
  company_id: number;
}

export interface AnalyticsAppliedFilters {
  company_id: number | null;
  site_id: number | null;
  department_id?: number | null;
  work_order_type?: number | null;
  start_date: string;
  end_date: string;
}

export interface AnalyticsKpis {
  total_requests: number;
  completion_rate: number;
  avg_response_time_minutes: number;
  sla_compliance_percent: number;
  /** P1-29: completed work with no SLA target; it is left out of sla_compliance_percent. */
  no_sla_count?: number;
}

export interface MonthlyPerformanceTrend {
  month: string;
  ppm_count: number;
  cm_count: number;
  completed_count: number;
}

export interface SiteComparisonItem {
  site_id: number;
  site_name: {
    ar: string;
    en: string;
  };
  total_requests: number;
  completed_count: number;
}

export interface PriorityDistributionItem {
  priority: number;
  label: string;
  percent: number;
  count: number;
}

export interface ResolutionTimeDistributionItem {
  bucket: string;
  from_minutes: number;
  to_minutes: number | null;
  count: number;
}

export interface ServiceTypePerformanceItem {
  service_type: number;
  label: string;
  total_requests: number;
  completed_count: number;
  avg_resolution_minutes: number;
  sla_compliance_percent: number;
}

export interface DepartmentPerformanceItem {
  department_id: number;
  label: string;
  name: { en?: string; ar?: string } | [];
  total_requests: number;
  completed_count: number;
  avg_resolution_minutes: number;
  sla_compliance_percent: number;
}

export interface TopTechnicianPerformanceItem {
  technician_id: number;
  full_name: string;
  completed_count: number;
  avg_resolution_minutes: number;
  sla_compliance_percent: number;
}
