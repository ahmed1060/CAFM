import type { SiteType } from "@/dashboard/sites/types/sites.types";

export interface UsersType {
  id: number;
  employee_id: number | null;
  current_site_id: number;
  current_site: Site | null;
  company_id?: number;
  department_id: number | number[];
  department_ids?: number[];
  departments?: DepartmentsTypes[];
  department?: DepartmentsTypes;
  department_name: LocalizedText | string;
  first_name: string;
  middle_name: string | null;
  last_name: string;
  full_name: string;
  email: string;
  phone: string | null;
  status: number;
  /** Where the user may work (IC-23). */
  web_access: boolean;
  mobile_access: boolean;
  role: string;
  permissions: string[];
  site: SiteType | null;
  sites: SiteType[];
  created_at: string;
  updated_at: string;
  last_login: string;
  recent_activity: RecentActivity[];
  performance: UserStats;
  active_corrective_work_orders: number;
  corrective_completion_rate: number;
  active_ppm_work_orders: number;
  ppm_completion_rate: number;
}

export interface RecentActivity {
  id: number;
  action: string;
  title: string;
  detail: string | null;
  created_at: string;
}

export interface UserStats {
  completed_tickets: number | string;
  active_tickets: number | string;
  overdue_tickets: number | string;
  avg_response_time_hours: number | string;
  avg_response_time: string;
}
interface Site {
  id: number;
  name: string;
  created_at?: string;
  company?: Company;
}
export interface Company {
  id: number;
  name: string;
  type: number;
  industry: number;
  headquarters: string;
  contact_email: string;
  contact_phone: string;
  enable_multi_site_management: boolean;
  require_sla_configuration: boolean;
  enable_procurement_integration: boolean;
  max_sites: number;
  max_assets: number;
  max_users: number;
  sites_count: number;
  assets_count: number;
  users_count: number;
  created_at: string;
  updated_at: string;
}
export interface UsersStatsType {
  total_users: number;
  active: number;
  site_managers: number;
  supervisors: number;
  technicians: number;
  clients: number;
}

export interface UsersFiltersTypes {
  search_key?: string;
  role?: string;
  status?: string | number;
  site_id?: string;
  page: number;
  per_page: number;
}

export interface DepartmentCategoryType {
  id: number;
  name: LocalizedText;
  active?: boolean;
  sort_order?: number;
}

export interface DepartmentsTypes {
  id: number;
  name: LocalizedText;
  users_count?: number;
  // P1-30: the company the department belongs to.
  company_id?: number;
  // Department settings (P1-31): code, Soft (1) or Hard (2) service class, active flag.
  code?: string | null;
  service_class?: 1 | 2 | null;
  active?: boolean;
  categories?: DepartmentCategoryType[];
  /** The sites that offer it (P1-31, D1a); in the list only. */
  site_ids?: number[];
}
export interface LocalizedText {
  ar: string;
  en: string;
}

export interface CreateUserPayload {
  site_id?: number;
  site_ids?: number[];
  company_id?: number;
  department_id: number | number[];
  department_ids?: number[];
  first_name: string;
  middle_name?: string | null;
  last_name: string;
  email: string;
  phone: string;
  password: string;
  role: string;
  active: boolean;
  web_access?: boolean;
  mobile_access?: boolean;
}

export interface UpdateUserPayload {
  user_id: number;
  current_site_id?: number;
  site_ids?: number[];
  company_id?: number;
  department_id?: number | number[];
  department_ids?: number[];
  first_name?: string;
  middle_name?: string | null;
  last_name?: string;
  email?: string;
  phone?: string | number | null;
  password?: string;
  password_confirmation?: string;
  role?: string;
  active?: boolean;
  status?: number;
  web_access?: boolean;
  mobile_access?: boolean;
}

export interface UpdateUserStatusPayload {
  user_id: number;
  status: number;
}
export interface UsersStatsTypes {
  total_users: number;
  active: number;
  site_managers: number;
  supervisors: number;
  technicians: number;
  clients: number;
}

/** What one person may do: what their role gives, and what was added for them alone (step 5.4). */
export interface UserRights {
  user_id: number;
  full_name: string;
  role: string;
  role_permissions: string[];
  extra_permissions: string[];
}
