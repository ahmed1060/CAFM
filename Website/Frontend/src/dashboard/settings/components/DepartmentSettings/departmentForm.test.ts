import { describe, expect, it } from "vitest";
import { departmentFormValues, departmentPayload } from "./departmentForm";

// P1-31 (contract C3): department settings send code, class, flag, categories and sites.
describe("department form", () => {
  it("reads an existing department", () => {
    const values = departmentFormValues({
      id: 3,
      name: { en: "Mechanical", ar: "ميكانيكا" },
      code: "MEC",
      class: "hard",
      is_active: false,
      categories: [{ id: 9, name: { en: "HVAC", ar: "تكييف" } }],
      sites: [{ id: 2 }],
    });

    expect(values).toMatchObject({ name: "Mechanical", code: "MEC", is_active: false, site_ids: [2] });
    expect(values.categories).toEqual([{ category_id: 9, en: "HVAC", ar: "تكييف" }]);
  });

  it("sends kept categories with their id, new ones without, and drops empty rows", () => {
    const payload = departmentPayload({
      ...departmentFormValues(),
      name: "Cleaning",
      name_ar: "نظافة",
      code: " CLN ",
      class: "soft",
      categories: [
        { category_id: 9, en: "Deep", ar: "عميق" },
        { en: "Daily", ar: "" },
        { en: " ", ar: "" },
      ],
      site_ids: [1, 2],
    });

    expect(payload.code).toBe("CLN");
    expect(payload.categories).toEqual([
      { id: 9, name: { en: "Deep", ar: "عميق" } },
      { name: { en: "Daily", ar: "" } },
    ]);
    expect(payload).toMatchObject({ class: "soft", site_ids: [1, 2], name: { en: "Cleaning", ar: "نظافة" } });
  });
});
