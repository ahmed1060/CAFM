import type { DepartmentsTypes } from "../types/users.types";

interface Workplace {
  role?: string;
  companyId?: number | null;
  siteIds?: number[];
}

/**
 * The departments a user can be given: the active ones offered at one of their sites, or, for a
 * company admin, the active ones of their company. None until the site or company is chosen.
 */
export function departmentsForUser(
  departments: DepartmentsTypes[] | undefined,
  { role, companyId, siteIds = [] }: Workplace,
): DepartmentsTypes[] {
  const active = (departments ?? []).filter((d) => d.active !== false);
  if (role === "admin") {
    return companyId ? active.filter((d) => d.company_id === Number(companyId)) : [];
  }
  const sites = siteIds.map(Number);
  return active.filter((d) => d.site_ids?.some((id) => sites.includes(id)));
}

/** The chosen departments that still fit after the site, company or role changed. */
export function keepFittingDepartments(
  chosen: number[] | undefined,
  departments: DepartmentsTypes[] | undefined,
  workplace: Workplace,
): number[] {
  // Not loaded yet: nothing to compare with, the server checks again on save.
  if (!departments) return chosen ?? [];
  const allowed = new Set(departmentsForUser(departments, workplace).map((d) => d.id));
  return (chosen ?? []).filter((id) => allowed.has(Number(id)));
}
