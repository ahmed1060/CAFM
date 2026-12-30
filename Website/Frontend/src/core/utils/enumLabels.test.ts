import { beforeEach, describe, expect, it, vi } from "vitest";

// P1-42 (CLS-11): option labels follow the language, by id, with the English label as fallback.
vi.mock("@/core/lib/i18n", async () => {
  const { i18nStub } = await import("@/test/i18nStub");
  return { default: await i18nStub("ar", { enums: { site_type: { "1": "مول" } } }) };
});

const { enumLabel, labelled } = await import("./enumLabels");
const { setEnumCatalog } = await import("./enumCatalog");

const value = (id: string | number, en: string, ar: string) => ({ id, name: { en, ar } });

beforeEach(() => setEnumCatalog({}));

describe("enum labels", () => {
  it("reads the label by id and falls back to English", () => {
    expect(enumLabel("site_type", 1, "Mall")).toBe("مول");
    expect(enumLabel("site_type", 2, "Hospital")).toBe("Hospital");
    expect(enumLabel("site_type", null, "—")).toBe("—");
  });

  it("keeps the rest of each option and reads the label when used", () => {
    const options = labelled("site_type", [{ label: "Mall", value: "1", color: "blue" }]);

    expect(options[0].label).toBe("مول");
    expect(options[0]).toMatchObject({ value: "1", color: "blue" });
    expect({ ...options[0] }.label).toBe("مول");
  });

  // CLS-12 (IC-15): the server's list fills in what this build doesn't know.
  it("uses the server's name for a value the app has no translation for", () => {
    setEnumCatalog({ site_type: [value(1, "Shopping centre", "مركز تسوق"), value(8, "Airport", "مطار")] });

    expect(enumLabel("site_type", 8, "Unknown")).toBe("مطار");
    expect(enumLabel("site_type", 1, "Mall")).toBe("مول");
  });

  it("adds values only the server knows to the same list, once", () => {
    const options = labelled("site_type", [{ label: "Mall", value: "1", color: "blue" }]);
    const sameList = options;

    setEnumCatalog({ site_type: [value(1, "Mall", "مول"), value(8, "Airport", "مطار")] });
    setEnumCatalog({ site_type: [value(1, "Mall", "مول"), value(8, "Airport", "مطار")] });

    expect(sameList).toHaveLength(2);
    expect(sameList[1]).toMatchObject({ value: "8", label: "مطار", color: "gray" });
  });

  it("leaves out what the list leaves out, and gives new values what the screen needs", () => {
    const options = labelled("work_order_status", [{ status: "Submitted", value: 1, icon: "dot" }], "status", {
      leaveOut: [3],
      extra: { icon: "circle" },
    });

    setEnumCatalog({ work_order_status: [value(3, "Responding", "استجابة"), value(20, "Archived", "مؤرشف")] });

    expect(options.map((option) => option.value)).toEqual([1, 20]);
    expect(options[1]).toMatchObject({ status: "مؤرشف", icon: "circle" });
  });
});
