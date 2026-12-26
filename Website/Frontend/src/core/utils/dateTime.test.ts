import { describe, expect, it } from "vitest";
import { formatDateTime, serverClock, timeAgo } from "./dateTime";

describe("times from the API", () => {
  it("writes a moment, whichever form it came in", () => {
    expect(formatDateTime("2026-12-23T11:39:53+02:00")).toMatch(/^2026-12-23 \d\d:39$/);
    expect(formatDateTime("2026-12-23 11:39:53")).toBe("2026-12-23 11:39");
    expect(formatDateTime(null)).toBe("- - -");
    expect(formatDateTime(undefined)).toBe("- - -");
  });

  it("keeps the hour an incident was reported with, in any browser", () => {
    expect(serverClock("2026-12-23T01:05:00+02:00")).toEqual({ date: "2026-12-23", time: "01:05" });
    expect(serverClock("2026-07-23T01:05:00+03:00")).toEqual({ date: "2026-07-23", time: "01:05" });
    expect(serverClock(undefined)).toEqual({ date: "", time: "" });
  });

  it("says how long ago, in the language of the screen", () => {
    const now = Date.parse("2026-12-26T12:00:00+02:00");
    expect(timeAgo("2026-12-24T12:00:00+02:00", "en", now)).toBe("2 days ago");
    expect(timeAgo("2026-12-26T11:15:00+02:00", "en", now)).toBe("45 minutes ago");
    expect(timeAgo("2026-12-26T11:59:59+02:00", "en", now)).toBe("1 second ago");
    expect(timeAgo("2026-12-24T12:00:00+02:00", "ar", now)).toMatch(/[\u0600-\u06FF]/);
    // 2 days and 21 hours: three days back on the calendar, so not "the day before yesterday".
    expect(timeAgo("2026-12-23T14:47:00+02:00", "ar", now)).not.toContain("أمس");
    expect(timeAgo("2026-12-25T09:00:00+02:00", "en", now)).toBe("1 day ago");
    expect(timeAgo(null, "en", now)).toBe("- - -");
  });
});
