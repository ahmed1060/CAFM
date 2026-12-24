import { describe, expect, it } from "vitest";
import { categoriesForSite, notUsedAtSite } from "./siteCategories";

const list = [{ id: 1 }, { id: 2 }, { id: 3 }];

describe("categoriesForSite", () => {
  it("lists everything while no site is chosen", () => {
    expect(categoriesForSite(list, null)).toEqual(list);
  });

  it("lists only what the site uses", () => {
    expect(categoriesForSite(list, new Set([1, 3]))).toEqual([{ id: 1 }, { id: 3 }]);
  });

  it("keeps the category that is already picked", () => {
    expect(categoriesForSite(list, new Set([1]), "2")).toEqual([{ id: 1 }, { id: 2 }]);
  });

  it("returns nothing before the categories load", () => {
    expect(categoriesForSite(undefined, new Set([1]))).toEqual([]);
  });
});

describe("notUsedAtSite", () => {
  it("is true only for a picked category the site does not use", () => {
    expect(notUsedAtSite(new Set([1]), "2")).toBe(true);
    expect(notUsedAtSite(new Set([1]), 1)).toBe(false);
    expect(notUsedAtSite(new Set([1]), "")).toBe(false);
    expect(notUsedAtSite(null, "2")).toBe(false);
  });
});
