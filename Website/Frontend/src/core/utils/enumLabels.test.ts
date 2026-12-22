import { describe, expect, it, vi } from "vitest";

// P1-42 (CLS-11): option labels follow the language, by id, with the English label as fallback.
vi.mock("@/core/lib/i18n", async () => {
  const { i18nStub } = await import("@/test/i18nStub");
  return { default: await i18nStub("ar", { enums: { site_type: { "1": "مول" } } }) };
});

const { enumLabel, labelled } = await import("./enumLabels");

describe("enum labels", () => {
  it("reads the label by id and falls back to English", () => {
    expect(enumLabel("site_type", 1, "Mall")).toBe("مول");
    expect(enumLabel("site_type", 2, "Hospital")).toBe("Hospital");
  });

  it("keeps the rest of each option and reads the label when used", () => {
    const options = labelled("site_type", [{ label: "Mall", value: "1", color: "blue" }]);

    expect(options[0].label).toBe("مول");
    expect(options[0]).toMatchObject({ value: "1", color: "blue" });
    expect({ ...options[0] }.label).toBe("مول");
  });
});
