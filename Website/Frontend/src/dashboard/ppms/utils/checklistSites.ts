// P1-33: a checklist is offered at one or more compounds (sites).

export interface ChecklistSiteRef {
  id: number;
  name: { en?: string | null; ar?: string | null } | null;
}

/** The checklist's compound names, in the reader's language. */
export function checklistSiteNames(
  sites: ChecklistSiteRef[] | null | undefined,
  lang: "en" | "ar",
): string[] {
  return (sites ?? [])
    .map((site) => site.name?.[lang] || site.name?.en || site.name?.ar || `#${site.id}`)
    .filter(Boolean);
}

/** A short list for a table cell: the first names, then "+N" for the rest. */
export function checklistSitesLabel(
  sites: ChecklistSiteRef[] | null | undefined,
  lang: "en" | "ar",
  max = 2,
): string {
  const names = checklistSiteNames(sites, lang);
  if (names.length === 0) return "";
  const shown = names.slice(0, max).join(", ");
  const rest = names.length - max;
  return rest > 0 ? `${shown} +${rest}` : shown;
}

/**
 * The site_ids to send with a checklist. An asset checklist follows its
 * asset's compound, so it sends none; nor does a user who can't list
 * compounds, or a new checklist with none picked (the server then uses the
 * user's current compound).
 */
export function checklistSiteIdsPayload(values: {
  site_ids?: (string | number)[] | null;
  asset_id?: number | string | null;
  canPickSites: boolean;
}): number[] | undefined {
  const hasAsset =
    values.asset_id !== null &&
    values.asset_id !== undefined &&
    values.asset_id !== "" &&
    Number(values.asset_id) !== 0;
  if (hasAsset || !values.canPickSites) return undefined;

  const ids = (values.site_ids ?? [])
    .map(Number)
    .filter((id) => Number.isInteger(id) && id > 0);
  return ids.length > 0 ? Array.from(new Set(ids)) : undefined;
}
