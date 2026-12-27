import { describe, expect, it } from "vitest";
import type { DepartmentsTypes } from "../types/users.types";
import { departmentsForUser, keepFittingDepartments } from "./departmentsForUser";

const department = (id: number, company_id: number, site_ids: number[], active = true): DepartmentsTypes => ({
  id,
  company_id,
  site_ids,
  active,
  name: { en: `D${id}`, ar: `D${id}` },
});

// Company 1 has sites 10 and 11, company 2 has site 20. Department 3 is offered at site 11 only.
const all = [
  department(1, 1, [10, 11]),
  department(2, 1, [10, 11], false),
  department(3, 1, [11]),
  department(4, 2, [20]),
];
const ids = (list: DepartmentsTypes[]) => list.map((d) => d.id);

describe("departmentsForUser", () => {
  it("lists the active departments the selected site offers", () => {
    expect(ids(departmentsForUser(all, { role: "technician", siteIds: [10] }))).toEqual([1]);
  });

  it("lists what any of several sites offers", () => {
    expect(ids(departmentsForUser(all, { role: "supervisor", siteIds: [10, 11] }))).toEqual([1, 3]);
  });

  it("is empty until a site is chosen", () => {
    expect(departmentsForUser(all, { role: "technician", siteIds: [] })).toEqual([]);
    expect(departmentsForUser(undefined, { role: "technician", siteIds: [10] })).toEqual([]);
  });

  it("lists the company's departments for a company admin", () => {
    expect(ids(departmentsForUser(all, { role: "admin", companyId: 1, siteIds: [20] }))).toEqual([1, 3]);
    expect(departmentsForUser(all, { role: "admin" })).toEqual([]);
  });
});

describe("keepFittingDepartments", () => {
  it("drops the ones the new site does not offer", () => {
    expect(keepFittingDepartments([1, 3], all, { role: "technician", siteIds: [10] })).toEqual([1]);
    expect(keepFittingDepartments([1, 3], all, { role: "technician", siteIds: [20] })).toEqual([]);
  });

  it("keeps the choice while the list is still loading", () => {
    expect(keepFittingDepartments([1], undefined, { role: "technician", siteIds: [20] })).toEqual([1]);
  });
});
