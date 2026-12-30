import { describe, expect, it } from "vitest";
import { formatDateTime, timeAgo } from "./dateTime";

describe("formatDateTime", () => {
  it("writes the server's time one way", () => {
    expect(formatDateTime("2026-12-30 12:44:38")).toBe("2026-12-30 12:44");
    expect(formatDateTime("2026-12-30T12:44:38")).toBe("2026-12-30 12:44");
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

describe("timeAgo", () => {
  const now = new Date("2026-12-30T12:00:00").getTime();

  it("counts in the language of the screen", () => {
    expect(timeAgo("2026-12-28 12:00:00", "en", now)).toBe("2 days ago");
    expect(timeAgo("2026-12-30 11:55:00", "en", now)).toBe("5 minutes ago");
    expect(timeAgo("2026-12-28 12:00:00", "ar", now)).toContain("قبل");
    expect(timeAgo(null, "en", now)).toBe("- - -");
  });
});
