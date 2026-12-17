import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import type { DepartmentCategoryType, DepartmentsTypes } from "../types/users.types";
import type { GeneralResponseType } from "@/core/types/types";
import departmentApi from "../api/departments.api";

export function useGetDepartments(options= {}) {
  const { i18n } = useTranslation();
  return useQuery<DepartmentsTypes[]>({
    queryKey: ["departments", i18n.language],
    queryFn: async () => {
      const res = await departmentApi.get<{
        data: GeneralResponseType<DepartmentsTypes[]>;
      }>("");
      return res.data.data;
    },
    ...options,
  });
}

/** A department's categories, inactive ones included, for the settings form (P1-31). */
export function useGetDepartmentCategories(id?: number | null, options: { enabled?: boolean } = {}) {
  return useQuery<DepartmentCategoryType[]>({
    queryKey: ["department-categories", id],
    queryFn: async () => {
      const res = await departmentApi.get<{ data: { data: DepartmentCategoryType[] } }>(`/${id}/categories`);
      return res.data.data;
    },
    enabled: !!id && (options.enabled ?? true),
  });
}
