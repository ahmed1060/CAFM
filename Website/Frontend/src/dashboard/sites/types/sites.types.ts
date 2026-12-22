import type { CompanyType } from "@/dashboard/companies/types/companies.types";

export interface SiteType {
  id: number;
  company_id: number;
  name: {
    ar: string;
    en: string;
  };
  client_name: {
    ar: string;
    en: string;
  };
  site_type: number;
  // Site domain (Dec 22): 1 Facility, 2 Industrial, 3 Both
  site_domain?: number;
  status: number;
  address: {
    ar: string;
    en: string;
  };
  site_code: string;
  city: string;
  country: string;
  latitude: number | null;
  longitude: number | null;
  qr_scan_radius_meters?: number | null;
  // V7 / CAFM Industrial (S2, decision M2)
  require_machine_scan?: boolean;
  site_manager_id: number | null;
  contract_type: number;
  working_hours_type: number;
  working_hours_start: string;
  working_hours_end: string;
  created_at: string;
  updated_at: string;
  company?: CompanyType;
  manager?: {
    id: number;
    full_name: string;
    email: string;
    phone: string;
    name: string;
  } | null;
  active_assets_count: number;
  zones_count: number;
  assets_count: number;
  users_count: number;
  building_count: number;
  open_requests_count: number;
  overdue_ppm_count: number;
}

export interface SitesFiltersType {
  search_key?: string;
  search?: string;
  company_id?: string;
  status?: string;
  site_type?: string;
  page?: number;
  per_page?: number;
}


// floor type
type Lang = "en" | "ar";
type Translation = Record<Lang, string>;

interface Building {
  id: number;
  site_id: number;
  name: Translation;
  description: Translation;
  created_at: string;
  updated_at: string;
}
export interface FloorType {
  id: number;
  building_id: number;
  /** From the floor list once the backend counts it (PERF-FE-03, asked of Track A). */
  units_count?: number;
  name: Translation;

  description: Translation;

  building: Building;

  created_at: string;
  updated_at: string;
}

export interface UnitType {
  id: number;
  floor_id: number;
  name: Translation;
  description: Translation;
  floor?: FloorType;
  created_at: string;
  updated_at: string;
}
export interface VirtualUnitType{
id: string;
name: Translation;
description: Translation;
}