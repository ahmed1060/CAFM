import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import departmentApi from "@/dashboard/users/api/departments.api";

type LocalizedName = string | { en?: string; ar?: string };

export interface DepartmentOption {
  id: number;
  name: LocalizedName;
  categories?: { id: number; name: LocalizedName }[];
}

/**
 * The departments a request can go to: active, of the user's company, offered at the user's
 * site (P1-19, contract C2). Every role that can create a request may call it; `/departments`
 * needs departments.view_list.
 */
export function useGetDepartmentOptions() {
  const { i18n } = useTranslation();
  return useQuery<DepartmentOption[]>({
    queryKey: ["departments", "options", i18n.language],
    queryFn: async () => {
      const res = await departmentApi.get<{ data: { data: DepartmentOption[] } }>("/options");
      return res.data.data;
    },
  });
}
