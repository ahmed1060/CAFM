/**
 * The categories a form may list for the chosen site (CC-27). `offered` is null while no site is
 * chosen, and then every category is listed. The value already picked stays in the list, so a
 * saved record still shows its own category.
 */
export function categoriesForSite<T extends { id: number | string }>(
  list: T[] | undefined,
  offered: Set<number> | null,
  currentId?: string | number | null,
): T[] {
  if (!list) return [];
  if (offered === null) return list;
  return list.filter((category) => offered.has(Number(category.id)) || String(category.id) === String(currentId ?? ""));
}

/** The picked category is not one the chosen site uses. */
export function notUsedAtSite(offered: Set<number> | null, currentId?: string | number | null): boolean {
  if (offered === null || currentId === undefined || currentId === null || currentId === "") return false;
  return !offered.has(Number(currentId));
}
