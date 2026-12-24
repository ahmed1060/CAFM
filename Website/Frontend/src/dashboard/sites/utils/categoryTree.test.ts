import { describe, expect, it } from "vitest";
import { branchIds, tickState, toggleBranch, type SiteCategoryOffering } from "./categoryTree";

const row = (id: number, parent_id: number | null, level: number): SiteCategoryOffering => ({
  id,
  parent_id,
  level,
  name: { en: `C${id}` },
  offered: true,
});

// 1 > (2 > 3, 4) and 5 on its own
const rows = [row(1, null, 1), row(5, null, 1), row(2, 1, 2), row(4, 1, 2), row(3, 2, 3)];

describe("categoryTree", () => {
  it("finds everything under a row", () => {
    expect(branchIds(rows, 1).sort()).toEqual([1, 2, 3, 4]);
    expect(branchIds(rows, 3)).toEqual([3]);
  });

  it("ticks what is above and under a row", () => {
    expect(toggleBranch(rows, [5], 2, true).sort()).toEqual([1, 2, 3, 5]);
  });

  it("unticks what is under a row and leaves what is above it", () => {
    expect(toggleBranch(rows, [1, 2, 3, 4, 5], 2, false)).toEqual([1, 4, 5]);
  });

  it("shows a partly used category as such", () => {
    expect(tickState(rows, [1, 2, 3, 4], 1)).toBe("all");
    expect(tickState(rows, [1, 4], 1)).toBe("some");
    expect(tickState(rows, [5], 1)).toBe("none");
  });
});
