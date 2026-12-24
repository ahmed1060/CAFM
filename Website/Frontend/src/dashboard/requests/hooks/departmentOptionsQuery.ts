import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import departmentApi from "@/dashboard/users/api/departments.api";

type LocalizedName = string | { en?: string; ar?: string };

export interface DepartmentOption {
  id: number;
  name: LocalizedName;
  code?: string;
  /** 1 Soft (services), 2 Hard (works on assets), null not set. The API sends a number. */
  service_class?: 1 | 2 | null;
  categories?: { id: number; name: LocalizedName }[];
}

/** Whether a request to this department offers the asset picker: any department but a Soft one. */
export function worksOnAssetsFor(department?: Pick<DepartmentOption, "service_class"> | null): boolean {
  return !!department && department.service_class !== 1;
}

export function localizedName(name: LocalizedName | undefined, language: string): string {
  if (!name) return "";
  if (typeof name === "string") return name;
  return name[language as "en" | "ar"] || name.en || name.ar || "";
}

/**
 * The departments a request can go to: active, of the user's company, offered at the user's
 * site (P1-19, contract C2). Every role that can create a request may call it; `/departments`
 * needs departments.view_list. With a siteId: the departments of that site.
 */
export function useGetDepartmentOptions(siteId?: number, enabled = true) {
  const { i18n } = useTranslation();
  return useQuery<DepartmentOption[]>({
    queryKey: ["departments", "options", i18n.language, siteId ?? null],
    enabled,
    queryFn: async () => {
      const res = await departmentApi.get<{ data: { data: DepartmentOption[] } }>(
        "/options",
        siteId ? { site_id: siteId } : undefined,
      );
      return res.data.data;
    },
  });
}
