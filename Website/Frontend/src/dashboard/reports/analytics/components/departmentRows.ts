import { localizedName } from "@/dashboard/requests/hooks/departmentOptionsQuery";
import type { DepartmentPerformanceItem } from "../types/analytics.types";

export interface DepartmentPerformanceRow {
  id: number;
  department: string;
  total: number;
  avg_time: string;
  completed: number;
  sla: number;
}

export function formatMinutes(minutes: number) {
  if (!minutes) return "-";
  if (minutes < 60) return `${minutes}m`;
  const hours = Math.floor(minutes / 60);
  const mins = minutes % 60;
  return mins ? `${hours}h ${mins}m` : `${hours}h`;
}

/** Rows for the department performance table, named in the reader's language. */
export function departmentRows(
  items: DepartmentPerformanceItem[] | undefined,
  language: string,
): DepartmentPerformanceRow[] {
  return (items ?? []).map((item) => ({
    id: item.department_id,
    department:
      (Array.isArray(item.name) ? "" : localizedName(item.name, language)) ||
      item.label ||
      `#${item.department_id}`,
    total: item.total_requests,
    completed: item.completed_count,
    avg_time: formatMinutes(item.avg_resolution_minutes),
    sla: item.sla_compliance_percent,
  }));
}
