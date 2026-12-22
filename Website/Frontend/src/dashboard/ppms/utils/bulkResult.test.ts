import { describe, expect, it } from "vitest";
import { bulkFailureCounts } from "./bulkResult";

// P1-32: the bulk endpoint lists the orders it skipped; the app says why.
describe("bulkFailureCounts", () => {
  it("counts each reason, in a fixed order", () => {
    expect(
      bulkFailureCounts([
        { id: 1, reason: "invalid_technician" },
        { id: 2, reason: "forbidden" },
        { id: 3, reason: "invalid_technician" },
      ]),
    ).toEqual([
      { reason: "forbidden", count: 1 },
      { reason: "invalid_technician", count: 2 },
    ]);
  });

  it("counts a reason it doesn't know as an error", () => {
    expect(bulkFailureCounts([{ id: 1, reason: "something_new" }])).toEqual([
      { reason: "error", count: 1 },
    ]);
  });

  it("returns nothing when nothing failed", () => {
    expect(bulkFailureCounts([])).toEqual([]);
    expect(bulkFailureCounts(undefined)).toEqual([]);
    expect(bulkFailureCounts(null)).toEqual([]);
  });
});
