import { describe, expect, it } from "vitest";
import type { DepartmentsTypes } from "@/dashboard/users/types/users.types";
import { groupDepartments } from "./departmentGroups";

const department = (id: number, company_id: number, en: string, ar: string, code: string | null = null) =>
  ({ id, company_id, code, name: { en, ar } }) as DepartmentsTypes;

const all = [
  department(1, 2, "Maintenance", "الصيانة", "MNT"),
  department(2, 1, "Security", "الأمن"),
  department(3, 1, "House Keeping", "النظافة", "HK"),
];
const companyName = (id?: number | null) => ({ 1: "Alpha", 2: "Beta" })[id ?? 0];
const ids = (groups: ReturnType<typeof groupDepartments>) =>
  groups.map((group) => [group.companyId, group.departments.map((row) => row.id)]);

describe("groupDepartments", () => {
  it("groups by company, companies and departments by name", () => {
    expect(ids(groupDepartments(all, { companyName }))).toEqual([[1, [3, 2]], [2, [1]]]);
  });

  it("keeps one company when it is chosen", () => {
    expect(ids(groupDepartments(all, { companyId: "2", companyName }))).toEqual([[2, [1]]]);
  });

  it("searches both names and the code, and leaves out empty companies", () => {
    expect(ids(groupDepartments(all, { search: "النظافة", companyName }))).toEqual([[1, [3]]]);
    expect(ids(groupDepartments(all, { search: " mnt ", companyName }))).toEqual([[2, [1]]]);
    expect(groupDepartments(all, { search: "lift", companyName })).toEqual([]);
  });

  it("is empty while the list loads", () => {
    expect(groupDepartments(undefined, { companyName })).toEqual([]);
  });
});
