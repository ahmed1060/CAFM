import i18n from "@/core/lib/i18n";
// V7 / CAFM Industrial (S1): the industrial part of the asset form, shared by the
// Register Asset modal and the Edit Asset page so the two stay the same.
import * as z from "zod";
import {
  ASSET_DOMAIN,
  INDUSTRIAL_LEVEL,
  type IndustrialAssetFields,
} from "./industrial.types";

/** Form fields (all strings, as the selects and inputs give them). */
export const industrialShape = {
  asset_domain: z.string().optional(),
  industrial_level: z.string().optional(),
  parent_id: z.string().optional(),
  production_line_id: z.string().optional(),
  line_area: z.string().optional(),
  line_position: z.string().optional(),
  criticality: z.string().optional(),
  asset_code: z.string().max(100).optional(),
};

/** Step-one fields to validate before "Next". */
export const INDUSTRIAL_STEP_FIELDS = [
  "asset_domain",
  "industrial_level",
  "parent_id",
  "production_line_id",
  "line_area",
  "line_position",
  "criticality",
  "asset_code",
] as const;

type IndustrialValues = {
  asset_domain?: string;
  industrial_level?: string;
  parent_id?: string;
  production_line_id?: string;
  line_area?: string;
  line_position?: string;
  criticality?: string;
  asset_code?: string;
};

const isIndustrial = (v: IndustrialValues) =>
  v.asset_domain === String(ASSET_DOMAIN.INDUSTRIAL);

/** The same rules the backend applies, so the user sees them before saving. */
export function refineIndustrial(v: IndustrialValues, ctx: z.RefinementCtx) {
  if (!isIndustrial(v)) return;

  if (!v.industrial_level) {
    ctx.addIssue({
      code: "custom",
      path: ["industrial_level"],
      message: i18n.t("assets:industrial.errors.level"),
    });
    return;
  }

  const level = Number(v.industrial_level);
  if (level !== INDUSTRIAL_LEVEL.MACHINE && !v.parent_id) {
    ctx.addIssue({
      code: "custom",
      path: ["parent_id"],
      message:
        level === INDUSTRIAL_LEVEL.UNIT
          ? i18n.t("assets:industrial.errors.machine")
          : i18n.t("assets:industrial.errors.parent"),
    });
  }

  if (level === INDUSTRIAL_LEVEL.MACHINE && v.line_position) {
    const n = Number(v.line_position);
    if (!Number.isInteger(n) || n < 1) {
      ctx.addIssue({
        code: "custom",
        path: ["line_position"],
        message: i18n.t("assets:industrial.errors.position"),
      });
    }
  }
}

const str = (v: unknown) => (v === null || v === undefined ? "" : String(v));

/** Form values from an asset (edit) or the defaults (new asset: facility). */
export function industrialDefaults(asset?: Partial<IndustrialAssetFields> | null) {
  const level = asset?.industrial_level ?? null;
  const isMachine = level === INDUSTRIAL_LEVEL.MACHINE;
  return {
    asset_domain: str(asset?.asset_domain ?? ASSET_DOMAIN.FACILITY),
    industrial_level: str(level),
    parent_id: str(asset?.parent_id),
    production_line_id: isMachine ? str(asset?.production_line_id) : "",
    line_area: isMachine ? str(asset?.line_area) : "",
    line_position: isMachine ? str(asset?.line_position) : "",
    criticality: str(asset?.criticality),
    asset_code: str(asset?.asset_code),
  };
}

const num = (v?: string) => (v ? Number(v) : null);

/**
 * Replaces the industrial form strings with what the API expects. A facility asset
 * sends only asset_domain (the backend clears the rest); a unit or component never
 * sends the line fields (it takes them from its machine).
 */
export function withIndustrialPayload<T extends IndustrialValues>(values: T) {
  const {
    asset_domain,
    industrial_level,
    parent_id,
    production_line_id,
    line_area,
    line_position,
    criticality,
    asset_code,
    ...rest
  } = values;

  if (!isIndustrial({ asset_domain })) {
    return { ...rest, asset_domain: ASSET_DOMAIN.FACILITY };
  }

  const level = Number(industrial_level);
  const isMachine = level === INDUSTRIAL_LEVEL.MACHINE;

  return {
    ...rest,
    asset_domain: ASSET_DOMAIN.INDUSTRIAL,
    industrial_level: level,
    parent_id: isMachine ? null : num(parent_id),
    criticality: criticality || null,
    // Empty: the server keeps the Asset ID it has, or takes the serial number for a new asset.
    ...(asset_code?.trim() ? { asset_code: asset_code.trim() } : {}),
    ...(isMachine
      ? {
          production_line_id: num(production_line_id),
          line_area: line_area || null,
          line_position: num(line_position),
        }
      : {}),
  };
}
