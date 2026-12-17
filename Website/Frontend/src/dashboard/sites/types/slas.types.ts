export interface SLAType {
  id: number;
  site_id: number;
  /** P1-31 (D1): an SLA is set per department of the site's company. */
  department_id: number | null;
  department?: { id: number; name: { en?: string; ar?: string }; code?: string | null } | null;
  /** History for app versions already installed; the web uses department_id. */
  service_type?: number | null;
  priority: number;
  response_time_during_minutes: number;
  resolution_time_during_minutes: number;
  response_time_after_minutes: number;
  resolution_time_after_minutes: number;
  created_at: string;
  updated_at: string;
}
