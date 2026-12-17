import { describe, expect, it } from "vitest";
import { categoryChanges, departmentFormValues, departmentPayload } from "./departmentForm";

// The department form sends the fields the API takes, and categories go to their own endpoints.
describe("department form", () => {
  it("reads an existing department and its categories", () => {
    const values = departmentFormValues(
      { id: 3, company_id: 7, name: { en: "Mechanical", ar: "ميكانيكا" }, code: "MEC", service_class: 2, active: false },
      [{ id: 9, name: { en: "HVAC", ar: "تكييف" }, active: false }],
    );

    expect(values).toMatchObject({ company_id: "7", name: "Mechanical", code: "MEC", service_class: "2", active: false });
    expect(values.categories).toEqual([{ category_id: 9, en: "HVAC", ar: "تكييف", active: false }]);
  });

  it("starts a new department active with no code or class", () => {
    expect(departmentFormValues()).toEqual({
      company_id: "",
      name: "",
      name_ar: "",
      code: "",
      service_class: "",
      active: true,
      categories: [],
    });
  });

  it("sends the API's field names, null for an empty code or class", () => {
    const base = { ...departmentFormValues(), name: " Cleaning ", name_ar: "نظافة", company_id: "4" };

    expect(departmentPayload({ ...base, code: " CLN ", service_class: "1" })).toEqual({
      name: { en: "Cleaning", ar: "نظافة" },
      code: "CLN",
      service_class: 1,
      active: true,
    });
    expect(departmentPayload({ ...base, code: "  " })).toMatchObject({ code: null, service_class: null });
  });

  it("sends company_id only when asked, for a super admin adding a department", () => {
    const values = { ...departmentFormValues(), name: "A", name_ar: "ا", company_id: "4" };

    expect(departmentPayload(values, { withCompany: true }).company_id).toBe(4);
    expect(departmentPayload(values)).not.toHaveProperty("company_id");
    expect(departmentPayload({ ...values, company_id: "" }, { withCompany: true })).not.toHaveProperty("company_id");
  });

  it("creates new rows, updates changed ones, removes missing ones and skips empty rows", () => {
    const original = [
      { id: 1, name: { en: "Deep", ar: "عميق" }, active: true },
      { id: 2, name: { en: "Daily", ar: "يومي" }, active: true },
      { id: 3, name: { en: "Old", ar: "قديم" }, active: true },
    ];

    const changes = categoryChanges(original, [
      { category_id: 1, en: "Deep", ar: "عميق", active: true },
      { category_id: 2, en: "Daily ", ar: "يومي", active: false },
      { en: "Windows", ar: "شبابيك", active: true },
      { en: " ", ar: "", active: true },
    ]);

    expect(changes).toEqual({
      create: [{ name: { en: "Windows", ar: "شبابيك" }, active: true }],
      update: [{ id: 2, payload: { name: { en: "Daily", ar: "يومي" }, active: false } }],
      remove: [3],
    });
  });
});
