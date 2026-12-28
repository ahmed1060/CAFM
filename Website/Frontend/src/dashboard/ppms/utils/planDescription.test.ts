import { describe, expect, it } from "vitest";
import { planDescription } from "./planDescription";

describe("planDescription", () => {
  it("sends an empty description as none", () => {
    expect(planDescription({ en: "", ar: "" })).toBeNull();
    expect(planDescription({ en: " ", ar: "" })).toBeNull();
    expect(planDescription(null)).toBeNull();
    expect(planDescription(undefined)).toBeNull();
  });

  it("keeps a description as typed", () => {
    expect(planDescription({ en: "Filters", ar: "فلاتر" })).toEqual({ en: "Filters", ar: "فلاتر" });
    expect(planDescription({ en: "Filters", ar: "" })).toEqual({ en: "Filters", ar: "" });
  });
});
