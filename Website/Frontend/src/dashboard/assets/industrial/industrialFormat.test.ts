import { describe, expect, it } from "vitest";
import type { TFunction } from "i18next";
import { formatDate, hoursText } from "./industrialFormat";

const t = ((key: string, values: { value: string }) => `${key}:${values.value}`) as unknown as TFunction;

describe("how the machine screens write a date and hours", () => {
  it("writes a date like every other screen, on the day the server gave", () => {
    expect(formatDate("2026-12-04")).toBe("2026-12-04");
    expect(formatDate(null)).toBe("—");
  });

  it("writes hours in the language of the screen", () => {
    expect(hoursText(t, 10009)).toBe("industrial.schedule.every_hours:10,009");
  });
});
