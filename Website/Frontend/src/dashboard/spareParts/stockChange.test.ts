import { describe, expect, it } from "vitest";
import type { PartStock } from "./spareParts.hooks";
import { needsReason, stockChange, stockDraftOf } from "./stockChange";

const stock = (values: Partial<PartStock> = {}): PartStock => ({
  quantity_on_hand: 5, reserved: 0, available: 5, min_stock: 2, location: "A-1", below_min: false, is_test_data: false, ...values,
});

describe("stockChange", () => {
  it("sends nothing when nothing changed", () => {
    expect(stockChange(stock(), stockDraftOf(stock()))).toEqual({});
  });

  it("sends a new minimum without the number on hand", () => {
    expect(stockChange(stock(), { ...stockDraftOf(stock()), min: "3" })).toEqual({ min_stock: 3 });
  });

  it("sends the count with its reason, and an empty one as unknown", () => {
    expect(stockChange(stock(), { ...stockDraftOf(stock()), on_hand: "4", reason: " Broken " })).toEqual({ quantity_on_hand: 4, reason: "Broken" });
    expect(stockChange(stock(), { ...stockDraftOf(stock()), on_hand: "" }).quantity_on_hand).toBeNull();
  });

  it("empties the shelf", () => {
    expect(stockChange(stock(), { ...stockDraftOf(stock()), location: " " })).toEqual({ location: null });
  });
});

describe("needsReason", () => {
  it("asks only when a known number changes", () => {
    expect(needsReason(stock(), "5")).toBe(false);
    expect(needsReason(stock(), "4")).toBe(true);
    expect(needsReason(stock(), "")).toBe(true);
    expect(needsReason(stock({ quantity_on_hand: null }), "4")).toBe(false);
  });
});
