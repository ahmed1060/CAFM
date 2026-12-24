// V7 / CAFM Industrial (S2): machines for the request form, for every role that can create or
// edit a request (GET /api/v1/assets/options; no asset-view permission needed). Only machines at
// the user's site come back; the super admin passes the site.
import { useQuery } from "@tanstack/react-query";
import Axios from "@/core/api/API";
import type { TranslatedName } from "./industrial.types";

export interface AssetOption {
  id: number;
  serial_number: string;
  name: TranslatedName;
  asset_domain: number;
  industrial_level: number | null;
  machine: { id: number; serial_number: string; name: TranslatedName } | null;
  /** Industrial only: the machine's work that is In progress or On hold, for the form's warning. */
  open_work_order?: {
    id: number;
    wo_number: string | null;
    status: number;
    work_order_type: number;
  } | null;
}

/** `purpose: "incident"` lists Industrial machines only, the ones an incident can name (IC-12). */
export function useGetAssetOptions(
  siteId?: string | number | null,
  enabled = true,
  purpose?: "incident",
) {
  return useQuery<{
    // site_domain (Dec 22): 1 Facility, 2 Industrial, 3 Both
    // industrial_only (IC-11, 24 Dec): the list holds Industrial machines only (a client user).
    data: {
      data: AssetOption[];
      meta?: { require_machine_scan?: boolean; site_domain?: number; industrial_only?: boolean };
    };
  }>({
    enabled,
    queryKey: ["asset-options", String(siteId ?? ""), ...(purpose ? [purpose] : [])],
    queryFn: () =>
      Axios.get("/v1/assets/options", {
        params: {
          limit: 500,
          ...(siteId ? { site_id: siteId } : {}),
          ...(purpose ? { for: purpose } : {}),
        },
      }),
  });
}

/** "Name ⟶ serial", with the machine for a unit or component. */
export function assetOptionLabel(a: AssetOption, lang: "en" | "ar") {
  const name = (n?: TranslatedName) => n?.[lang] || n?.en || "";
  const own = `${name(a.name)} ⟶ ${a.serial_number}`;
  return a.machine ? `${own} (${name(a.machine.name)})` : own;
}
