import type { DepartmentsTypes } from "@/dashboard/users/types/users.types";

export interface LocalizedString {
  ar: string;
  en: string;
}

export interface BaseAssetCategory {
  id: number;
  /** The row it is under; none for a category. */
  parent_id?: number | null;
  name: LocalizedString;
  sub_categories_count?: number;
  types_count?: number;
}

export type TypeItem = BaseAssetCategory;

export interface SubCategory extends BaseAssetCategory {
  types?: TypeItem[];
}

export interface Category extends BaseAssetCategory {
  subcategories?: SubCategory[];
}
export interface AddCategory {
  id: number;
  name: LocalizedString;
  subcategories: SubCategory[];
}
export interface EditDepartmentProps {
  isOpen: boolean;
  setIsOpen: (open: boolean) => void;
  department: DepartmentsTypes | null;
}
