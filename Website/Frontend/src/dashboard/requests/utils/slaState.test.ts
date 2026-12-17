import { describe, expect, it } from "vitest";
import { slaMinutes, slaState } from "./slaState";

// P1-29: no SLA target shows "No SLA", never a red "Not met".
describe("request SLA state", () => {
  it("is No SLA when the request has no target", () => {
    expect(slaState(undefined)).toBe("no_sla");
    expect(
      slaState({ expected_minutes: null, actual_minutes: 40, variance_minutes: null, met: null }),
    ).toBe("no_sla");
  });

  it("is Pending while there is a target but no result yet", () => {
    expect(
      slaState({ expected_minutes: 60, actual_minutes: null, variance_minutes: null, met: null }),
    ).toBe("pending");
  });

  it("is Met or Missed once there is a result", () => {
    expect(
      slaState({ expected_minutes: 60, actual_minutes: 45, variance_minutes: -15, met: true }),
    ).toBe("met");
    expect(
      slaState({ expected_minutes: 60, actual_minutes: 75, variance_minutes: 15, met: false }),
    ).toBe("missed");
  });

  it("shows a dash in place of a missing number", () => {
    expect(slaMinutes(null, "min")).toBe("—");
    expect(slaMinutes(0, "min")).toBe("0 min");
  });
});
