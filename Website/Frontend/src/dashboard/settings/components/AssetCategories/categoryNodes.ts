import type { BaseAssetCategory } from "../../types/settings.types";

/** 1 category, 2 sub category, 3 type: the three levels of the asset category tree. */
export type CategoryLevel = 1 | 2 | 3;

export interface CategoryNode {
  item: BaseAssetCategory;
  level: CategoryLevel;
  children: CategoryNode[];
}

/** The tree from the three flat lists the API gives, one per level. */
export function buildCategoryTree(
  categories: BaseAssetCategory[] = [],
  subcategories: BaseAssetCategory[] = [],
  types: BaseAssetCategory[] = [],
): CategoryNode[] {
  const childrenOf = (list: BaseAssetCategory[], parentId: number) =>
    list.filter((child) => Number(child.parent_id) === Number(parentId));

  return categories.map((category) => ({
    item: category,
    level: 1,
    children: childrenOf(subcategories, category.id).map((sub) => ({
      item: sub,
      level: 2,
      children: childrenOf(types, sub.id).map((type) => ({ item: type, level: 3, children: [] })),
    })),
  }));
}

export function matchesName(name: { en?: string; ar?: string } | null | undefined, search: string): boolean {
  const wanted = search.trim().toLowerCase();
  return [name?.en, name?.ar].some((text) => text?.toLowerCase().includes(wanted));
}

/**
 * The branches that hold the searched name, in either language. A match keeps everything under
 * it; a parent stays when something under it matches.
 */
export function searchCategoryTree(nodes: CategoryNode[], search: string): CategoryNode[] {
  if (search.trim() === "") return nodes;
  return nodes.flatMap((node) => {
    if (matchesName(node.item.name, search)) return [node];
    const children = searchCategoryTree(node.children, search);
    return children.length > 0 ? [{ ...node, children }] : [];
  });
}
