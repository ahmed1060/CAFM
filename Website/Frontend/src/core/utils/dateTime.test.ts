import { describe, expect, it } from "vitest";
import { formatDateTime, serverClock, timeAgo } from "./dateTime";

describe("formatDateTime", () => {
  it("writes the server's time one way", () => {
    expect(formatDateTime("2026-12-30 12:44:38")).toBe("2026-12-30 12:44");
    expect(formatDateTime("2026-12-30T12:44:38")).toBe("2026-12-30 12:44");
    expect(formatDateTime("2026-12-23T11:39:53+02:00")).toMatch(/^2026-12-23 \d\d:39$/);
  });

  it("leaves what is already words, and a day without an hour", () => {
    expect(formatDateTime("3 days ago")).toBe("3 days ago");
    expect(formatDateTime("20 Dec 2026")).toBe("20 Dec 2026");
    expect(formatDateTime("2026-12-30")).toBe("2026-12-30");
  });

  it("shows a missing time as empty", () => {
    expect(formatDateTime(null)).toBe("- - -");
    expect(formatDateTime("")).toBe("- - -");
  });
});

describe("serverClock", () => {
  it("keeps the hour an incident was reported with, in any browser", () => {
    expect(serverClock("2026-12-23T01:05:00+02:00")).toEqual({ date: "2026-12-23", time: "01:05" });
    expect(serverClock("2026-07-23T01:05:00+03:00")).toEqual({ date: "2026-07-23", time: "01:05" });
    expect(serverClock(undefined)).toEqual({ date: "", time: "" });
  });
});

describe("timeAgo", () => {
  const now = new Date("2026-12-30T12:00:00").getTime();

  it("counts in the language of the screen", () => {
    expect(timeAgo("2026-12-28 12:00:00", "en", now)).toBe("2 days ago");
    expect(timeAgo("2026-12-30 11:55:00", "en", now)).toBe("5 minutes ago");
    expect(timeAgo("2026-12-28 12:00:00", "ar", now)).toContain("قبل");
    // 2 days and 21 hours: three days back on the calendar, so not "the day before yesterday".
    expect(timeAgo("2026-12-27T15:00:00", "ar", now)).not.toContain("أمس");
    expect(timeAgo("2026-12-30T11:59:59", "en", now)).toBe("1 second ago");
    expect(timeAgo(null, "en", now)).toBe("- - -");
  });
});
