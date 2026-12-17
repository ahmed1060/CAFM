import type { DepartmentsTypes } from "@/dashboard/users/types/users.types";

// Department settings (P1-31 client half, contract C3): code, Soft/Hard class, active flag,
// categories and the sites that offer the department, on top of the name.

export type DepartmentClass = "soft" | "hard";

export interface DepartmentFormValues {
  name: string;
  name_ar: string;
  code: string;
  class: DepartmentClass;
  is_active: boolean;
  /** `category_id` for existing categories; new ones have none. */
  categories: { category_id?: number; en: string; ar: string }[];
  site_ids: number[];
}

export function departmentFormValues(department?: DepartmentsTypes | null): DepartmentFormValues {
  return {
    name: department?.name?.en ?? "",
    name_ar: department?.name?.ar ?? "",
    code: department?.code ?? "",
    class: department?.class ?? "hard",
    is_active: department?.is_active ?? true,
    categories:
      department?.categories?.map((category) => ({
        category_id: category.id,
        en: typeof category.name === "string" ? category.name : (category.name?.en ?? ""),
        ar: typeof category.name === "string" ? "" : (category.name?.ar ?? ""),
      })) ?? [],
    site_ids: department?.site_ids ?? department?.sites?.map((site) => site.id) ?? [],
  };
}

export function departmentPayload(values: DepartmentFormValues) {
  return {
    name: { en: values.name, ar: values.name_ar },
    code: values.code.trim(),
    class: values.class,
    is_active: values.is_active,
    categories: values.categories
      .filter((category) => category.en.trim() || category.ar.trim())
      .map((category) => ({
        ...(category.category_id != null ? { id: category.category_id } : {}),
        name: { en: category.en.trim(), ar: category.ar.trim() },
      })),
    site_ids: values.site_ids,
  };
}
