import { describe, expect, it } from "vitest";
import { buildCategoryTree, searchCategoryTree } from "./categoryNodes";

const row = (id: number, en: string, ar: string, parent_id: number | null = null) => ({ id, parent_id, name: { en, ar } });

const tree = buildCategoryTree(
  [row(1, "HVAC", "تكييف"), row(2, "Electrical", "كهرباء")],
  [row(11, "Chillers", "مبردات", 1), row(12, "Fans", "مراوح", 1), row(21, "Panels", "لوحات", 2)],
  [row(111, "Screw chiller", "مبرد لولبي", 11), row(211, "Main panel", "لوحة رئيسية", 21)],
);

describe("buildCategoryTree", () => {
  it("puts each row under its parent", () => {
    expect(tree.map((node) => node.item.id)).toEqual([1, 2]);
    expect(tree[0].children.map((node) => node.item.id)).toEqual([11, 12]);
    expect(tree[0].children[0].children.map((node) => [node.item.id, node.level])).toEqual([[111, 3]]);
  });

  it("is empty while the lists load", () => {
    expect(buildCategoryTree()).toEqual([]);
  });
});

describe("searchCategoryTree", () => {
  it("keeps the parents of a match and drops the rest", () => {
    const found = searchCategoryTree(tree, "main");
    expect(found.map((node) => node.item.id)).toEqual([2]);
    expect(found[0].children[0].children[0].item.id).toBe(211);
  });

  it("keeps everything under a match, in Arabic too", () => {
    const found = searchCategoryTree(tree, "تكييف");
    expect(found).toHaveLength(1);
    expect(found[0].children).toHaveLength(2);
  });

  it("gives the whole tree for an empty search and nothing for an unknown name", () => {
    expect(searchCategoryTree(tree, "  ")).toBe(tree);
    expect(searchCategoryTree(tree, "lift")).toEqual([]);
  });
});
