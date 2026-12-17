import type { DepartmentCategoryType, DepartmentsTypes } from "@/dashboard/users/types/users.types";

// The department form sends what the API takes (P1-30, P1-31): name, code, Soft/Hard class and
// the active flag, plus company_id when a super admin adds one. Categories have their own
// endpoints, so the form works out which to add, change and remove.

export interface DepartmentCategoryRow {
  /** Set for a category that already exists; new rows have none. */
  category_id?: number;
  en: string;
  ar: string;
  active: boolean;
}

export interface DepartmentFormValues {
  company_id: string;
  name: string;
  name_ar: string;
  code: string;
  /** "1" Soft, "2" Hard, "" not set. */
  service_class: "" | "1" | "2";
  active: boolean;
  categories: DepartmentCategoryRow[];
}

export interface DepartmentPayload {
  company_id?: number;
  name: { en: string; ar: string };
  code: string | null;
  service_class: 1 | 2 | null;
  active: boolean;
}

export interface CategoryPayload {
  name: { en: string; ar: string };
  active: boolean;
}

export interface CategoryChanges {
  create: CategoryPayload[];
  update: { id: number; payload: CategoryPayload }[];
  remove: number[];
}

export function categoryRows(categories?: DepartmentCategoryType[] | null): DepartmentCategoryRow[] {
  return (categories ?? []).map((category) => ({
    category_id: category.id,
    en: category.name?.en ?? "",
    ar: category.name?.ar ?? "",
    active: category.active ?? true,
  }));
}

export function departmentFormValues(
  department?: DepartmentsTypes | null,
  categories?: DepartmentCategoryType[] | null,
): DepartmentFormValues {
  return {
    company_id: department?.company_id != null ? String(department.company_id) : "",
    name: department?.name?.en ?? "",
    name_ar: department?.name?.ar ?? "",
    code: department?.code ?? "",
    service_class: department?.service_class === 1 ? "1" : department?.service_class === 2 ? "2" : "",
    active: department?.active ?? true,
    categories: categoryRows(categories ?? department?.categories),
  };
}

export function departmentPayload(values: DepartmentFormValues, options: { withCompany?: boolean } = {}): DepartmentPayload {
  const code = values.code.trim();
  return {
    ...(options.withCompany && values.company_id ? { company_id: Number(values.company_id) } : {}),
    name: { en: values.name.trim(), ar: values.name_ar.trim() },
    code: code === "" ? null : code,
    service_class: values.service_class === "1" ? 1 : values.service_class === "2" ? 2 : null,
    active: values.active,
  };
}

function isBlank(row: DepartmentCategoryRow): boolean {
  return row.en.trim() === "" && row.ar.trim() === "";
}

/**
 * What to send to the category endpoints: new rows are created, changed rows updated, and
 * categories missing from the rows removed. Empty new rows are skipped.
 */
export function categoryChanges(original: DepartmentCategoryType[], rows: DepartmentCategoryRow[]): CategoryChanges {
  const byId = new Map(original.map((category) => [category.id, category]));
  const kept = new Set<number>();
  const changes: CategoryChanges = { create: [], update: [], remove: [] };

  for (const row of rows) {
    const payload: CategoryPayload = { name: { en: row.en.trim(), ar: row.ar.trim() }, active: row.active };
    const existing = row.category_id != null ? byId.get(row.category_id) : undefined;
    if (!existing) {
      if (!isBlank(row)) changes.create.push(payload);
      continue;
    }
    kept.add(existing.id);
    const same =
      (existing.name?.en ?? "") === payload.name.en &&
      (existing.name?.ar ?? "") === payload.name.ar &&
      (existing.active ?? true) === payload.active;
    if (!same) changes.update.push({ id: existing.id, payload });
  }

  for (const category of original) {
    if (!kept.has(category.id)) changes.remove.push(category.id);
  }
  return changes;
}
