import { describe, expect, it } from "vitest";
import {
  defaultSlaAccess,
  defaultSlaErrors,
  defaultSlaFormRows,
  defaultSlaPayload,
} from "./defaultSla";

const high = {
  priority: 2,
  response_time_during_minutes: 30,
  resolution_time_during_minutes: 240,
  response_time_after_minutes: 60,
  resolution_time_after_minutes: 480,
};

// P1-29: the company default SLA starts empty, and an empty priority means "No SLA".
describe("company default SLA form", () => {
  it("shows every priority switched off when the company has no default", () => {
    const rows = defaultSlaFormRows([]);
    expect(rows.map((row) => row.priority)).toEqual([1, 2, 3, 4]);
    expect(rows.every((row) => !row.enabled)).toBe(true);
    expect(defaultSlaPayload(rows)).toEqual({ slas: [] });
  });

  it("reads the saved priorities and sends them back unchanged", () => {
    const rows = defaultSlaFormRows([high]);
    expect(rows[1].enabled).toBe(true);
    expect(rows[1].values.resolution_time_during_minutes).toBe("240");
    expect(rows[0].enabled).toBe(false);
    expect(defaultSlaPayload(rows)).toEqual({ slas: [high] });
  });

  it("leaves out a priority that was switched off, so the server clears it", () => {
    const rows = defaultSlaFormRows([high]);
    rows[1].enabled = false;
    expect(defaultSlaPayload(rows).slas).toEqual([]);
  });

  it("asks for whole minutes of at least 1 on switched-on priorities only", () => {
    const rows = defaultSlaFormRows([]);
    rows[0].enabled = true;
    rows[0].values = {
      response_time_during_minutes: "15",
      resolution_time_during_minutes: "0",
      response_time_after_minutes: "",
      resolution_time_after_minutes: "2.5",
    };
    expect(defaultSlaErrors(rows)).toEqual({
      "1.resolution_time_during_minutes": "min_one",
      "1.response_time_after_minutes": "min_one",
      "1.resolution_time_after_minutes": "min_one",
    });
  });
});

describe("who sees the company default SLA", () => {
  it("lets the super admin and company admins change it and site managers read it", () => {
    expect(defaultSlaAccess("super_admin")).toBe("edit");
    expect(defaultSlaAccess("admin")).toBe("edit");
    expect(defaultSlaAccess("site_manager")).toBe("view");
    expect(defaultSlaAccess("supervisor")).toBeNull();
    expect(defaultSlaAccess("technician")).toBeNull();
    expect(defaultSlaAccess("client_user")).toBeNull();
    expect(defaultSlaAccess(undefined)).toBeNull();
  });
});
