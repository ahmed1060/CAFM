import type { PPMPlanType } from "@/dashboard/ppms/types/ppms.types";
import type { SiteType } from "@/dashboard/sites/types/sites.types";
import type { IndustrialAssetFields } from "../industrial/industrial.types";

export interface AssetsFiltersType {
  serial_number?: string;
  status?: string | number;
  category_id?: string;
  sub_category_id?: string;
  type_id?: string;
  site_id?: string;
  company_id?: string;
  technician?: string;
  asset_domain?: string;
  production_line_id?: string;
  page?: number;
  per_page?: number;
  search_key?: string;
}

export interface AssetsStatsType {
  critical: number;
  offline: number;
  operational: number;
  total: number;
  under_maintenance: number;
}

export interface CategoryType {
  id: number;
  parent_id: number;
  level: number;
  name: {
    ar: string;
    en: string;
  };
  code: string;
  created_at: string;
  updated_at: string;
}

export interface CategoryHierarchyType {
  category: {
    id: number;
    name: {
      ar: string;
      en: string;
    };
  };
  sub_category: {
    id: number;
    name: {
      ar: string;
      en: string;
    };
  };
  type: {
    id: number;
    name: {
      ar: string;
      en: string;
    };
  };
}

export interface AssetsMedia {
  id: number;
  asset_id: number;
  media_type: string;
  file_url: string;
  file_name: string;
  file_size: number;
  uploaded_by: number;
  uploaded_at: string;
  uploader: {
    id: number;
    site_id: number;
    department_id: number;
    first_name: string;
    middle_name: string;
    last_name: string;
    full_name: string;
    email: string;
    phone: string;
    status: number;
    created_at: string;
    updated_at: string;
  };
  created_at: string;
  updated_at: string;
}
interface SparePartsType {
  id: number;
  part_name: string;
  quantity: number;
  po_number: string;
  date_added: string;
}
export interface RecentMaintenanceHistoryType {
  id: number;
  wo_number: string;
  status: number;
  status_label: string;
  work_order_type: number;
  work_order_type_label: string;
  occurred_at: string;
  completed_at: string;
  closed_at: string;
  created_at: string;
  technician_name: string | null;
  description: string;
  spare_parts: SparePartsType[];
}

export interface AssetHealthStatsType {
  total_maintenance_events: number;
  avg_response_time_hours: number;
  avg_response_time: string;
  days_since_last_issue: number | null;
}

// V7 / CAFM Industrial (S1): asset domain, level, parent, line (see industrial/industrial.types.ts)
export interface AssetsType extends Partial<IndustrialAssetFields> {
  id: number;
  serial_number: string;
  name: {
    ar: string;
    en: string;
  };
  category_id: number;
  manufacturer: string;
  model: string;
  site_id: number;
  location_details: string;
  qr_code_url: string;
  installation_date: string;
  warranty_expiry: string;
  last_maintenance_date: string;
  next_maintenance_date: string;
  specifications: {
    head_m: number;
    motor_kw: number;
    capacity_m3_h: number;
  };
  notes: string;
  status: number;
  site: SiteType;
  category_hierarchy: CategoryHierarchyType;
  media: AssetsMedia[];
  created_at: string;
  updated_at: string;
  ppm_plans: PPMPlanType[];
  maintenance_log: RecentMaintenanceHistoryType[];
  asset_health?: AssetHealthStatsType;
}
