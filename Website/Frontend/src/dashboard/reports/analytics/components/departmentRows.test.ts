import { describe, expect, it } from "vitest";
import { departmentRows, formatMinutes } from "./departmentRows";

describe("departmentRows", () => {
  it("names each department in the reader's language and keeps its figures", () => {
    const rows = departmentRows(
      [
        {
          department_id: 3,
          label: "Maintenance",
          name: { en: "Maintenance", ar: "الصيانة" },
          total_requests: 12,
          completed_count: 9,
          avg_resolution_minutes: 95,
          sla_compliance_percent: 88,
        },
      ],
      "ar",
    );
    expect(rows).toEqual([
      { id: 3, department: "الصيانة", total: 12, completed: 9, avg_time: "1h 35m", sla: 88 },
    ]);
  });

  it("falls back to the label, then the id, when a name is missing", () => {
    const base = { total_requests: 1, completed_count: 0, avg_resolution_minutes: 0, sla_compliance_percent: 0 };
    const rows = departmentRows(
      [
        { department_id: 4, label: "Cleaning", name: [], ...base },
        { department_id: 5, label: "", name: [], ...base },
      ],
      "en",
    );
    expect(rows.map((r) => r.department)).toEqual(["Cleaning", "#5"]);
    expect(rows[0].avg_time).toBe("-");
  });

  it("returns no rows when the report has none", () => {
    expect(departmentRows(undefined, "en")).toEqual([]);
  });

  it("formats minutes", () => {
    expect(formatMinutes(45)).toBe("45m");
    expect(formatMinutes(120)).toBe("2h");
  });
});
