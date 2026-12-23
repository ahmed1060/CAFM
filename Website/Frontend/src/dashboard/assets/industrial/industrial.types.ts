// V7 / CAFM Industrial (S1): asset domain (facility / industrial), machine -> unit -> component,
// production lines. Values match the backend enums (AssetDomainEnum, IndustrialLevelEnum).

export const ASSET_DOMAIN = { FACILITY: 1, INDUSTRIAL: 2 } as const;
export const INDUSTRIAL_LEVEL = { MACHINE: 1, UNIT: 2, COMPONENT: 3 } as const;
export const CRITICALITY_OPTIONS = ["A", "B", "C"] as const;

export interface TranslatedName {
  en: string;
  ar: string;
}

export interface IndustrialAssetBrief {
  id: number;
  serial_number: string;
  name: TranslatedName;
  industrial_level: number | null;
}

export interface ProductionLineBrief {
  id: number;
  name: TranslatedName;
  code: string | null;
}

export interface ProductionLineType extends ProductionLineBrief {
  site_id: number;
  sort_order: number;
  machines_count?: number;
  created_at: string;
  updated_at: string;
}

/** Fields the asset API returns for every asset since S1. */
export interface IndustrialAssetFields {
  asset_domain: number;
  asset_domain_label: string | null;
  industrial_level: number | null;
  industrial_level_label: string | null;
  parent_id: number | null;
  parent?: IndustrialAssetBrief | null;
  machine?: IndustrialAssetBrief | null;
  production_line_id: number | null;
  production_line?: ProductionLineBrief | null;
  line_area: string | null;
  line_position: number | null;
  criticality: string | null;
  /** The plant's own Asset ID (Industrial only), unique at the site. */
  asset_code?: string | null;
  children?: IndustrialAssetBrief[];
}
