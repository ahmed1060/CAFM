import { useMemo } from "react";
import { useUserQuery } from "@/dashboard/auth/hooks/auth.hooks";
import { useGetCompanies } from "@/dashboard/companies/hooks/companiesQueries";

/**
 * Only the super admin works across companies, so only they see which company a department
 * belongs to and pick one when adding (P1-30). Everyone else adds to their own company.
 */
export function useDepartmentCompanies() {
  const { data: me } = useUserQuery();
  const role = (me as { data?: { role?: string } } | undefined)?.data?.role;
  const isSuperAdmin = role === "super_admin";

  const { data: companies, isFetching } = useGetCompanies({ per_page: 100 }, { enabled: isSuperAdmin });
  const companyOptions = useMemo(
    () =>
      (companies?.data?.data ?? []).map((company) => ({
        label: company.name,
        value: String(company.id),
      })),
    [companies],
  );
  const companyName = (id?: number | null) =>
    companyOptions.find((option) => option.value === String(id))?.label;

  return { isSuperAdmin, companyOptions, companyName, loadingCompanies: isFetching };
}
