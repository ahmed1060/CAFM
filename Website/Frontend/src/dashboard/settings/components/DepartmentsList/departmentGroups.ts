import type { DepartmentsTypes } from "@/dashboard/users/types/users.types";
import { matchesName } from "../AssetCategories/categoryNodes";

export interface DepartmentGroup {
  companyId: number | null;
  departments: DepartmentsTypes[];
}

/** Departments under their company, both by name; a search looks in the names and the code. */
export function groupDepartments(
  departments: DepartmentsTypes[] | undefined,
  { search = "", companyId, companyName }: {
    search?: string;
    companyId?: string;
    companyName: (id?: number | null) => string | undefined;
  },
): DepartmentGroup[] {
  const wanted = search.trim().toLowerCase();
  const groups = new Map<number | null, DepartmentsTypes[]>();

  for (const department of departments ?? []) {
    if (companyId && String(department.company_id) !== companyId) continue;
    if (wanted && !matchesName(department.name, wanted) && !department.code?.toLowerCase().includes(wanted)) continue;
    const key = department.company_id ?? null;
    groups.set(key, [...(groups.get(key) ?? []), department]);
  }

  return [...groups]
    .map(([id, rows]) => ({
      companyId: id,
      departments: rows.sort((a, b) => (a.name?.en ?? "").localeCompare(b.name?.en ?? "")),
    }))
    .sort((a, b) => (companyName(a.companyId) ?? "").localeCompare(companyName(b.companyId) ?? ""));
}
