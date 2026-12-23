import { describe, expect, it } from "vitest";
import { dueDaysFor, lastDueDay } from "./dueDays";

describe("dueDaysFor", () => {
  it("suggests about a tenth of the cycle, one day at least", () => {
    expect([1, 2, 3, 4, 5].map((f) => dueDaysFor(f).suggested)).toEqual([1, 1, 3, 9, 36]);
  });

  it("never allows more days than the cycle", () => {
    expect([1, 2, 3, 4, 5].map((f) => dueDaysFor(f).max)).toEqual([1, 7, 30, 90, 365]);
  });

  it("follows the calendar limit of a machine plan", () => {
    expect(dueDaysFor(3, { every: 6 })).toEqual({ max: 180, suggested: 18 });
    expect(dueDaysFor(1, { every: 3 })).toEqual({ max: 3, suggested: 1 });
  });

  it("takes a machine that never stops for running hours", () => {
    expect(dueDaysFor(3, { hours: 3000 })).toEqual({ max: 365, suggested: 12 });
    expect(dueDaysFor(3, { hours: "120" })).toEqual({ max: 365, suggested: 1 });
  });

  it("uses the shorter of the two for whichever first", () => {
    expect(dueDaysFor(3, { hours: 3000, every: 6 })).toEqual({ max: 180, suggested: 12 });
    expect(dueDaysFor(3, { hours: 3000, every: 1 })).toEqual({ max: 30, suggested: 3 });
  });

  it("never suggests more than a yearly plan gets", () => {
    expect(dueDaysFor(5, { every: 20 })).toEqual({ max: 7300, suggested: 36 });
    expect(dueDaysFor(3, { hours: 40000 })).toEqual({ max: 365, suggested: 36 });
  });

  it("reads the frequency as text too", () => {
    expect(dueDaysFor("3")).toEqual({ max: 30, suggested: 3 });
  });
});

describe("lastDueDay", () => {
  it("shows the last day on time, not the minute after it", () => {
    expect(lastDueDay("2026-12-24 00:01:00")).toBe("23/12/2026");
    expect(lastDueDay("2027-01-01 00:01:00", "YYYY-MM-DD")).toBe("2026-12-31");
  });

  it("keeps the day of a deadline that a hold moved into the day", () => {
    expect(lastDueDay("2026-12-24 15:30:00")).toBe("24/12/2026");
  });

  it("shows dashes when there is no deadline", () => {
    expect(lastDueDay(null)).toBe("- - -");
    expect(lastDueDay(undefined)).toBe("- - -");
  });
});
