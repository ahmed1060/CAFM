import type { TechnicianUnavailableType } from "@/core/components/ui/Alerts/TechnicianUnavailable";
import type { AssetsType } from "@/dashboard/assets/types/assets.types";
import type { UserType } from "@/dashboard/safety/types/safety.types";
import type { SiteType } from "@/dashboard/sites/types/sites.types";

export interface BuildingType {
  id: number;
  site_id: number;
  /** From the building list (withCount): no per-row floors query is needed (PERF-FE-03). */
  floors_count?: number;
  name: {
    ar: string;
    en: string;
  };
  description: {
    ar: string;
    en: string;
  };
  created_at: string;
  updated_at: string;
}
export interface FloorType {
  id: number;
  name: string;
}
export interface StatusHistoryType {
  id: number;
  work_order_id: number;
  status: number;
  changed_by: number;
  comments: string | null;
  changedByUser: UserType;
  created_at: string;
}

export interface RequestMediaType {
  id: number;
  file_url: string;
}

export interface TimeTrackingType {
  total_minutes: number;
  active_sla_minutes: number;
  frozen_minutes: number;
}

// P1-29: every field is null when the request has no SLA target; met is null until there is a result.
export interface SLAMetricsType {
  expected_minutes: number | null;
  actual_minutes: number | null;
  variance_minutes: number | null;
  met: boolean | null;
}

export interface SLAPerformanceType {
  response_time: SLAMetricsType;
  resolution_time: SLAMetricsType;
}

export interface AssignmentType {
  id: number;
  work_order_id: number;
  assigned_to: number;
  assigned_by: number;
  remarks: string | null;
  on_hold_comments: string | null;
  assignedToUser: UserType;
  assignedByUser: UserType;
  created_at: string;
  updated_at: string;
}
export interface SparePartsRequests {
  id: number;
  work_order_id: number;
  part_name: string;
  quantity: number;
  reason: string;
  estimated_delivery: string;
  requested_by: number;
  requested_at: string;
  requestedByUser: UserType;
  created_at: string;
  updated_at: string;
}
export interface CorrectiveRequestType {
  id: number;
  work_order_type: number;
  wo_number: string;
  service_type: number;
  maintenance_category: number | null;
  // Contract C3 (P1-31): the department is the type, with an optional category.
  department?: { id: number; name: string | { en?: string; ar?: string }; code?: string; class?: "soft" | "hard" } | null;
  // The list sends the department's name on its own.
  department_name?: { en?: string; ar?: string } | null;
  department_category?: { id: number; name: string | { en?: string; ar?: string } } | null;
  priority: number;
  status: number;
  description: string;
  sub_location: string;
  location: string;
  site_id: number;
  building_id: number;
  unit_name: { ar: string; en: string };
  floor_id: number;
  unit_id?: number;
  unit: UnitType;
  site: SiteType;
  site_name: {
    ar: string;
    en: string;
  };
  building: BuildingType;
  floor: FloorType;
  created_by: number;
  reported_by: number;
  assigned_to: number;
  createdBy: UserType;
  reportedBy: UserType;
  assignedTo: UserType;
  technician_unavailable?: TechnicianUnavailableType | null;
  asset_id: number | null;
  asset: AssetsType | null;
  external_request_id: number | null;
  external_source: string | null;
  target_response_at: string;
  target_resolution_at: string;
  responded_at: string;
  started_at: string;
  completed_at: string;
  closed_at: string;
  on_hold_reason: string | null;
  on_hold_started_at: string | null;
  sla_frozen_minutes: number;
  active_sla_minutes: number;
  time_tracking: TimeTrackingType;
  sla_performance: SLAPerformanceType;
  sparePartsRequests: SparePartsRequests[];
  assignment: AssignmentType | null;
  status_history: StatusHistoryType[];
  media: RequestMediaType[];
  created_at: string;
  updated_at: string;
  system_logs: SystemLogType[];
}

interface UnitType {
  id: number;
  name: {
    ar: string;
    en: string;
  };
}

export interface SystemLogType {
  id: number;
  work_order_id: number;
  action_label: string;
  description: string;
  actor: {
    id: number;
    name: string;
  };
  created_at: string;
  title: string;
  role: string;
  performed_by: {
    name: string;
    role: string;
  };
}

export interface CorrectiveRequestFiltersType {
  status?: number;
  search_key?: string;
}

export interface PriorityOption {
  id: number;
  value: number;
  title: string;
  color: string;
}
export type CreateWorkOrderInputs = {
  site_id: number;
  building_id: number | undefined;
  floor_id: number | undefined;
  unit_id?: number | undefined;
  sub_location: string;
  // The department is the request's type, its category optional (P1-31, contract C3): the
  // fixed Soft/Hard type and maintenance-category lists are gone.
  department_id: number;
  department_category_id?: number | null;
  priority: number;
  description: string;
  asset_id: number | null;
  // V7 / CAFM Industrial (S2, decision M2): why the machine was picked, not scanned
  machine_note?: string;
  // Site domain (Dec 22): on a Both site with no asset, the user picks Facility or Industrial
  request_domain?: number;
  external_request_id: number | string | null;
  external_source: string | null;
  photos?: string[];
};
