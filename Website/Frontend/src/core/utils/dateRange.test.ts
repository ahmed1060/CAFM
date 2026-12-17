import { describe, expect, it } from "vitest";
import { isRangeTooLong } from "./dateRange";

describe("isRangeTooLong (P1-39, server cap of 24 months)", () => {
  it("accepts exactly 24 months", () => {
    expect(isRangeTooLong("2024-01-15", "2026-01-15")).toBe(false);
  });

  it("refuses one day past 24 months", () => {
    expect(isRangeTooLong("2024-01-15", "2026-01-16")).toBe(true);
  });

  it("accepts a short range", () => {
    expect(isRangeTooLong("2026-12-01", "2026-12-17")).toBe(false);
  });

  it("says nothing while a date is missing", () => {
    expect(isRangeTooLong("", "2026-12-17")).toBe(false);
    expect(isRangeTooLong("2026-12-01", "")).toBe(false);
  });
});
