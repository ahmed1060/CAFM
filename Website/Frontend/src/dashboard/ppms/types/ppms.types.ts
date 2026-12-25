import type { TechnicianUnavailableType } from "@/core/components/ui/Alerts/TechnicianUnavailable";
import type { AssetsType } from "@/dashboard/assets/types/assets.types";

export interface PPMPlanType {
  id: number;
  plan_number: string;
  name: {
    ar: string;
    en: string;
  };
  service_class?: number | null;
  service_class_label?: string | null;
  description?: {
    ar: string;
    en: string;
  };
  frequency: number;
  status: number;
  /** V7: counted per machine, by running hours or every N x the frequency. */
  hours_interval?: number | null;
  calendar_every?: number | null;
  next_due: string;
  last_completed: string;
  assign_due_days?: number | null;
  site_id: number;
  site?: {
    id: number;
    name: {
      ar: string;
      en: string;
    };
    client_name?: {
      ar: string;
      en: string;
    };
  };
  assets: AssetsType[];
  start_date?: string;
  estimated_duration?: number;
  checklists: {
    id: number;
    name: {
      ar: string;
      en: string;
    };
    tasks_count: number;
    duration?: string;
    category?: {
      id: number;
      name: {
        ar: string;
        en: string;
      };
    };
  }[];
  checklists_count: number;
  completion?: {
    completed_tasks: number;
    total_tasks: number;
    percentage: number;
  };
  created_at: string;
  updated_at: string;
  /** Who made the plan and who last changed it (Track A P1-26); null on older plans. */
  created_by?: { id: number; name: string } | null;
  updated_by?: { id: number; name: string } | null;
}

export interface PPMsStatsType {
  pending: number;
  assigned: number;
  in_progress: number;
  completed: number;
  overdue: number;
}

export interface PPMPlansStatsType {
  total: number;
  active: number;
  overdue: number;
  due_this_week: number;
  avg_completion: number;
}

export interface OpenPPMsFiltersType {
  search_key: string;
  status: string | number;
  frequency: string;
  site_id: string;
  // P1-32 (contract C4): open PPMs filter by the department of their plan.
  department_id?: string;
  service_class?: string;
  spare_part_class?: string;
  start_date?: string;
  end_date?: string;
}
export interface OpenPPMType {
  id: number;
  ppm_number: string;
  ppm_name: {
    ar: string;
    en: string;
  };
  asset: {
    id: number;
    name: {
      ar: string;
      en: string;
    };
    location_details: string;
  };
  frequency: string;
  opened_date: string;
  due_by_date: string;
  schedule_status?: "open" | "overdue" | "expired" | "completed" | null;
  site: {
    id: number;
    name: {
      ar: string;
      en: string;
    };
  };
  // P1-32 (contract C4): the department of the plan, and its category.
  department?: {
    id: number;
    name: { ar?: string; en?: string } | string;
    code?: string;
    class?: "soft" | "hard";
  } | null;
  department_category?: {
    id: number;
    name: { ar?: string; en?: string } | string;
  } | null;
  assigned_to_user: {
    id: number;
    full_name: string;
  } | null;
  technician_unavailable?: TechnicianUnavailableType | null;
  status: string;
  schedule: {
    opened_date: string;
    due_by_date: string;
    assignment_expires_at: string;
    is_overdue: boolean;
    is_assignment_expired: boolean;
    can_assign: boolean;
    schedule_status: string;
    system_logs: [];
  };
}

export interface ChecklistStatsType {
  total_templates: number;
  daily_checks: number;
  weekly_monthly: number;
  quarterly_plus: number;
}

export interface ChecklistFiltersType {
  search_key: string;
  category_id: string;
  asset_id: string;
}

/** How often a PPM plan that uses the checklist runs; hours and "every" are set on machine plans. */
export interface ChecklistScheduleType {
  frequency: number;
  hours_interval: number | null;
  calendar_every: number | null;
}

export interface ChecklistType {
  id: number;
  ppm_plan_id: number | null;
  /** P1-33: the first of the checklist's compounds. */
  site_id?: number | null;
  site_ids?: number[];
  sites?: { id: number; name: { en: string; ar: string } }[];
  category_id: number;
  sub_category_id: number | null;
  asset_id: number | null;
  name: {
    ar: string;
    en: string;
  };
  // CLS-06: read only, from the PPM plans that use the checklist.
  frequencies?: number[];
  frequency?: number | null;
  schedules?: ChecklistScheduleType[];
  duration: string;
  safety_notes: string;
  description: string;
  required_tools: string[];
  category: {
    id: number;
    parent_id: number | null;
    level: number;
    name: {
      ar: string;
      en: string;
    };
    code: string;
    created_at: string;
    updated_at: string;
  };
  asset_type: any | null;
  maintenance_tasks: any[];
  maintenance_tasks_count: number;
  tasks_count: number;
  created_at: string;
  updated_at: string;
  asset: AssetTypes;
}
interface AssetTypes {
  id: number;
  serial_number: string;
  name: {
    en: string;
    ar: string;
  };
  location_details: string;
}

export type PpmHoldReason = "spare_part" | "other";

export type PpmHoldState =
  | "waiting_for_approval"
  | "frozen"
  | "time_passed"
  | "ended";

/** A PPM hold as the API sends it (current_hold). */
export interface PpmHoldType {
  id: number;
  reason: PpmHoldReason;
  reason_label: { en: string; ar: string };
  remarks: string | null;
  state: PpmHoldState;
  needs_approval: boolean;
  decision: "approved" | "rejected" | null;
  decision_note: string | null;
  decided_at: string | null;
  decided_by: number | null;
  requested_by: number | null;
  expected_until: string | null;
  frozen_since: string | null;
  lapsed_at: string | null;
  extension_until: string | null;
  extension_requested_by: number | null;
  stopped_minutes: number;
  created_at: string | null;
}

export interface OpenPPMDetailsType {
  id: number;
  wo_number: string;
  status: number;
  description: string;
  ppm_due_date: string;

  is_overdue: boolean;
  asset: AssetTypes;

  ppm_plan: {
    id: number;
    plan_number: string;
    name: {
      en: string;
      ar: string;
    };
    frequency: number;
    status: number;
    next_due: string;
    assign_due_days?: number | null;
    last_completed: string | null;
    site_id: number;
    checklists_count: number;
    created_at: string;
    updated_at: string;
  };

  site: {
    id: number;
    name: {
      en: string;
      ar: string;
    };
    city: string;
    country: string;
  };

  assigned_to_user: {
    id: number;
    full_name: string;
    email: string;
    phone: string;
  };

  checklist_progress: {
    total_items: number;
    completed_items: number;
    required_items: number;
    required_completed: number;
  };
  checklists: {
    id: number;
    name: {
      en: string;
      ar: string;
    };
    category: {
      id: number;
      name: {
        en: string;
        ar: string;
      };
    };
    asset_type: {
      id: number;
      name: {
        en: string;
        ar: string;
      };
    } | null;
    maintenance_tasks: WorkOrderTasksType[];
    frequency: number;
    duration: number;
    tasks_count: number;
    created_at: string;
    updated_at: string;
  }[];
  schedule: {
    opened_date: string;
    due_by_date: string;
    assignment_expires_at: string;
    is_overdue: boolean;
    is_assignment_expired: boolean;
    can_assign: boolean;
    schedule_status: string;
    system_logs: [];
  };

  /** The open hold, if any (CC-23). */
  current_hold?: PpmHoldType | null;
  technician_unavailable?: TechnicianUnavailableType | null;
  /** The user may approve or reject holds and more hold time. */
  can_decide_hold?: boolean;
  /** Minutes the due date and SLA were pushed by holds so far. */
  ppm_due_shift_minutes?: number;

  /** Present when the work order includes recorded spare parts */
  spare_parts?: OpenPPMSparePartType[];
  task_groups?: OpenPPMTaskGroupType[];
  tasks?: WorkOrderTasksType[];
}

export interface OpenPPMTaskGroupType {
  id: number | string;
  name: {
    ar: string;
    en: string;
  } | string;
  order?: number;
  tasks?: WorkOrderTasksType[];
  maintenance_tasks?: WorkOrderTasksType[];
}

export interface OpenPPMSparePartType {
  id: number;
  part_name: string;
  quantity: number;
  po_number: string | null;
  date_added: string;
}

export interface OpenPPMSparePartPayload {
  part_name: string;
  quantity: number;
  po_number?: string | null;
}

export type PPMContextType = {
  ppmDetails: OpenPPMDetailsType | undefined;
  isLoadingPPM: boolean;
  progress: number;
  setProgress?: React.Dispatch<React.SetStateAction<number>>;
  completedTasks: Record<number, boolean>;
  toggleTask: (id: number) => void;
  stats: {
    total_items: number;
    required_items: number;
    completed_items: number;
    required_completed: number;
  };
  workOrders: WorkOrderTasksType[];
};

export interface WorkOrderTasksType {
  id: number;
  checklist_id: number;
  name: {
    ar: string;
    en: string;
  };
  description: string;
  required: boolean;
  order: number;
  completed?: number | boolean;
  completed_at?: string | null;
  completed_by?: number | null;
  /** The person who ticked the task; empty on tasks ticked before that was kept. */
  completed_by_user?: { first_name?: string | null; last_name?: string | null } | null;
  notes?: string | null;
  task_group_id?: number | null;
  task_group?: {
    id: number | string;
    name: {
      ar: string;
      en: string;
    } | string;
    order?: number;
  } | null;

  created_at: string;
  updated_at: string;
}

export interface ChecklistTaskFormValues {
  id?: number | string;
  name: { en: string; ar: string };
  description: string;
  required: boolean;
  task_group_id?: number | string | null;
  task_group?: {
    id: number | string;
    name: { en: string; ar: string };
    order?: number;
  } | null;
}

export interface ChecklistFormValues {
  name: { en: string; ar: string };
  description: string;
  duration: number;
  asset_assignment_type: "category" | "specific";
  category_id: number | undefined | null | string;
  sub_category_id: number | undefined | null;
  asset_type_id: number | undefined | null;
  asset_id: number | undefined | null;
  /** P1-33: the compounds a category checklist is offered at. */
  site_ids: string[];
  tasks: ChecklistTaskFormValues[];
  required_tools: string[];
  safety_notes: string;
}
export interface ChecklistFiltersProps {
  count: number;
  total: number;
  onFiltersChange: (filters: ChecklistFiltersType) => void;
}
