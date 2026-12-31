type Value = string | string[] | null;

export interface ActivityChange {
  field: string;
  label: string;
  from: Value;
  to: Value;
}

export interface ActivityLine {
  id: number;
  action: string;
  title: string;
  description: string | null;
  subject: {
    type: string | null;
    type_label: string | null;
    id: number | null;
    name: string | null;
  };
  changes: ActivityChange[];
  performed_by: { id: number | null; name: string; email: string | null; is_system: boolean };
  metadata: Record<string, unknown> | null;
  site_name: { en?: string; ar?: string } | string | null;
  company_name: string | null;
  ip_address: string | null;
  created_at: string;
}

/** Records whose page shows its own history; the names are the server's. */
export type LoggedRecord = "Asset" | "PpmPlan" | "User" | "Site" | "Role";

export interface ActivityFilters {
  search: string;
  area: string;
  actor_id: string;
  company_id: string;
  site_id: string;
  start_date: string;
  end_date: string;
  with_notifications: string;
}

export const NO_FILTERS: ActivityFilters = {
  search: "",
  area: "",
  actor_id: "",
  company_id: "",
  site_id: "",
  start_date: "",
  end_date: "",
  with_notifications: "",
};

/** The same names as the server's AuditAreas. */
export const AREAS = [
  "sign_in",
  "users",
  "clients",
  "settings",
  "assets",
  "work_orders",
  "ppm",
  "safety",
  "imports",
  "exports",
] as const;
