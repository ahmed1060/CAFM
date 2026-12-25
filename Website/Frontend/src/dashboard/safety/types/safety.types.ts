import type { SiteType } from "@/dashboard/sites/types/sites.types";

export interface LocalizedString {
  en: string;
  ar: string;
}

export interface TaskType {
  id: number;
  work_permit_id: number;
  work_type: number;
  name: {
    ar: string;
    en: string;
  };
  description?: string;
  required: boolean;
  order: number;
  created_at: string;
  updated_at: string;
}
export interface WorkPermitType {
  id: number;
  checklist_number: string;
  name: string;
  description?: string;
  category: string;
  category_id: number;
  work_type?: number | null;
  work_type_label?: string | null;
  tasks: TaskType[];
  mandatory: boolean;
  total_completions: number;
  updated_at: string;
  created_by?: string;
  linked_asset_categories?: {
    id: number;
    name: LocalizedString;
  }[];
  site?: SiteType;
  linked_ppms_count: number;
  linked_ppms: LinkedPPM[];
  asset_category_id: number;
  assets_count: number;
  assets: {
    id: number;
    name: LocalizedString;
    assets_number: string;
  }[];
}
export interface LinkedPPM {
  id: number;
  plan_number: string;
  name: LocalizedString;
}

export interface WorkPermitFiltersType {
  search_key: string;
  category: number | string;
  work_type: number | string;
  site_id?: string;
}

export interface WorkPermitStatsType {
  total_checklists: number;
  mandatory: number;
  total_completions: number;
  linked_assets: number;
}
export interface IncidentReportSummary {
  total: number;
  by_status: Record<string, number>;
  by_severity: Record<string, number>;
  by_classification: Record<string, number>;
}

export interface IncidentFiltersType {
  search_key: string;
  severity: string;
  status: string;
  classification: string;
  site_id?: string;
}

export interface UserType {
  id: number;
  employee_id: string;
  current_site_id: null;
  current_site: null;
  department_id: number;
  company_id?: number;
  first_name: string;
  middle_name: null;
  last_name: string;
  full_name: string;
  email: string;
  phone: string;
  status: number;
  created_at: string;
  updated_at: string;
}
export interface IncidentType {
  id: number;
  incident_number: string;
  title: string;
  type: string;
  classification: number;
  severity: number;
  status: number;
  site_id: number;
  site: SiteType;
  description: string;
  specific_location: string;
  // IC-12: optional links. A machine is always an Industrial asset.
  asset_id?: number | null;
  asset?: { id: number; serial_number: string; name: { en: string; ar?: string } } | null;
  building_id?: number | null;
  building?: { id: number; name: { en: string; ar?: string } } | null;
  floor_id?: number | null;
  floor?: { id: number; name: { en: string; ar?: string } } | null;
  injured_affected_persons: string[];
  witnesses: string[];
  immediate_actions_taken: string;
  contributing_factors: string[];
  additional_comments: string;
  violation: string | null;
  escalation_required: boolean | null;
  occurred_at: string;
  reported_by_id: number;
  reported_by: UserType;
  media: any[];
  created_at: string;
  updated_at: string;
}
export interface WorkPermitTableProps {
  items: WorkPermitType[];
  isLoading: boolean;
  total: number;
  page: number;
  pageSize: number;
  tableHeadingSlot?: React.ReactNode;
  onPageChange: (page: number) => void;
  onPageSizeChange: (pageSize: string) => void;
  onSearch: (value: string) => void;
}

export interface WorkPermitFiltersProps {
  count: number;
  total: number;
  onFiltersChange: (filters: WorkPermitFiltersType) => void;
}

export interface TaskValue {
  name: {
    en: string;
    ar: string;
  };
  description: string;
  required: boolean;
  order: number;
  /**
   * An existing task's id and work type, carried through the form so a save updates the task
   * instead of recreating it without its work type (P1-23, FRM-12). `task_id`, not `id`:
   * useFieldArray uses `id` for its own keys.
   */
  task_id?: number;
  work_type?: number;
}

export interface WorkPermitFormValues {
  name: string;
  description: string;
  category: number | string;
  work_type: number | string;
  site: number | string;
  mandatory: boolean;
  asset_category_id: number | string;
  tasks: TaskValue[];
}

export interface WorkPermitFormProps {
  id?: string | number;
  onSuccess?: () => void;
  formId?: string;
}

export interface IncidentTableProps {
  items: IncidentType[];
  isLoading: boolean;
  total: number;
  page: number;
  pageSize: number;
  tableHeadingSlot?: React.ReactNode;
  onPageChange: (page: number) => void;
  onPageSizeChange: (pageSize: string) => void;
  onSearch: (value: string) => void;
}

export interface IncidentStatsType {
  total: number;
  critical: number;
  investigating: number;
  resolved: number;
  this_month: number;
}

export interface IncidentFormValues {
  title: string;
  type: string;
  classification_id: string;
  severity: string;
  status?: string;
  description: string;
  site_id: string;
  asset_id: string;
  building_id: string;
  floor_id: string;
  specific_location: string;
  date: string;
  time: string;
  injured_affected_persons: string[];
  witnesses: string[];
  immediate_actions_taken: string;
  contributing_factors: string[];
  additional_comments: string;
  media: string[];
}
