import { describe, expect, it } from "vitest";
import { slaDepartmentOptions, type SiteDepartmentOffering } from "./siteDepartmentsQuery";

const offerings: SiteDepartmentOffering[] = [
  { id: 1, name: { en: "Maintenance", ar: "الصيانة" }, active: true, offered: true },
  { id: 2, name: { en: "Cleaning", ar: "النظافة" }, active: true, offered: false },
  { id: 3, name: { en: "Security", ar: "الأمن" }, active: false, offered: true },
];

describe("slaDepartmentOptions", () => {
  it("lists only the active departments the site offers", () => {
    expect(slaDepartmentOptions(offerings, "en")).toEqual([{ label: "Maintenance", value: "1" }]);
  });

  it("keeps the department an existing SLA uses, even if it is no longer offered", () => {
    const options = slaDepartmentOptions(offerings, "ar", { id: 2 });
    expect(options).toEqual([
      { label: "الصيانة", value: "1" },
      { label: "النظافة", value: "2" },
    ]);
  });

  it("names an SLA's department from the SLA when the site list doesn't have it", () => {
    const options = slaDepartmentOptions([], "en", { id: 9, name: { en: "Old dept" } });
    expect(options).toEqual([{ label: "Old dept", value: "9" }]);
  });

  it("returns nothing before the site's departments load", () => {
    expect(slaDepartmentOptions(undefined, "en")).toEqual([]);
  });
});
