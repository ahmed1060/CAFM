import { useQuery } from "@tanstack/react-query";
import { useTranslation } from "react-i18next";
import type { DepartmentsTypes } from "../types/users.types";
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
