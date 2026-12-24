export interface SiteCategoryOffering {
  id: number;
  parent_id: number | null;
  level: number;
  name: { en?: string; ar?: string };
  code?: string | null;
  offered: boolean;
}

export type TickState = "all" | "some" | "none";

/** The rows right under a parent (null = the top categories). */
export function childrenOf(rows: SiteCategoryOffering[], parentId: number | null): SiteCategoryOffering[] {
  return rows.filter((row) => row.parent_id === parentId);
}

/** The row itself and everything under it. */
export function branchIds(rows: SiteCategoryOffering[], id: number): number[] {
  return [id, ...childrenOf(rows, id).flatMap((child) => branchIds(rows, child.id))];
}

/**
 * Ticking a row ticks what is under it and the rows above it. Unticking takes off the row and
 * what is under it, and leaves the rows above it.
 */
export function toggleBranch(rows: SiteCategoryOffering[], selected: number[], id: number, on: boolean): number[] {
  const branch = branchIds(rows, id);
  if (!on) return selected.filter((value) => !branch.includes(value));

  const parents: number[] = [];
  let parentId = rows.find((row) => row.id === id)?.parent_id ?? null;
  while (parentId !== null && !parents.includes(parentId)) {
    parents.push(parentId);
    const current = parentId;
    parentId = rows.find((row) => row.id === current)?.parent_id ?? null;
  }
  return [...new Set([...selected, ...parents, ...branch])];
}

/** "some": the row is ticked but something under it is not. */
export function tickState(rows: SiteCategoryOffering[], selected: number[], id: number): TickState {
  if (!selected.includes(id)) return "none";
  return branchIds(rows, id).every((value) => selected.includes(value)) ? "all" : "some";
}
