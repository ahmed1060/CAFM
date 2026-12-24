import { describe, expect, it } from "vitest";
import { approvalNeedsNewEnd, holdNeedsDecision } from "./ppmHold";

describe("PPM hold decisions (CC-23)", () => {
  it("offers approve and reject until someone decides, on a spare part too", () => {
    expect(holdNeedsDecision({ decision: null })).toBe(true);
    expect(holdNeedsDecision({ decision: "approved" })).toBe(false);
  });

  it("asks for a new end when there is none or it has passed", () => {
    const now = new Date("2026-12-24T10:00:00Z");
    expect(approvalNeedsNewEnd({ expected_until: null }, now)).toBe(true);
    expect(approvalNeedsNewEnd({ expected_until: "2026-12-24T09:59:00Z" }, now)).toBe(true);
    expect(approvalNeedsNewEnd({ expected_until: "2026-12-24T11:00:00Z" }, now)).toBe(false);
  });
});
