import type { BaseSelectOptionsType } from "@/core/components/ui/form/BaseSelect";
import { useQuery } from "@tanstack/react-query";
import sitesApi from "../api/sites.api";
import { localizedName } from "@/dashboard/requests/hooks/departmentOptionsQuery";

export interface SiteDepartmentOffering {
  id: number;
  name: { en?: string; ar?: string };
  code?: string | null;
  active: boolean;
  offered: boolean;
}

/** The company's departments with whether this site offers each one (P1-31, D1). */
export function useGetSiteDepartments(siteId?: string | number) {
  return useQuery<SiteDepartmentOffering[]>({
    queryKey: ["site-departments", String(siteId)],
    queryFn: async () => {
      const res = await sitesApi.get<{ data: { data: SiteDepartmentOffering[] } }>(`/${siteId}/departments`);
      return res.data.data;
    },
    enabled: !!siteId,
  });
}

export interface SlaDepartmentRef {
  id: number;
  name?: { en?: string; ar?: string } | string;
}

/**
 * Departments an SLA at this site can be set for: the active ones the site offers. A department
 * an existing SLA already uses stays in the list so it can still be shown and edited.
 */
export function slaDepartmentOptions(
  offerings: SiteDepartmentOffering[] | undefined,
  language: string,
  current?: SlaDepartmentRef | null,
): BaseSelectOptionsType[] {
  const options = (offerings ?? [])
    .filter((d) => d.offered && d.active)
    .map((d) => ({ label: localizedName(d.name, language), value: String(d.id) }));
  if (current && !options.some((o) => o.value === String(current.id))) {
    const known = offerings?.find((d) => d.id === current.id);
    options.push({
      label: localizedName(known?.name ?? current.name, language) || `#${current.id}`,
      value: String(current.id),
    });
  }
  return options;
}
