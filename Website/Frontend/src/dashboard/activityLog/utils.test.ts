import { describe, expect, it } from "vitest";
import type { TFunction } from "i18next";
import type { ActivityLine } from "./types";
import { performer, permissionsInWords, siteName, summary } from "./utils";

const t = ((key: string) => key) as unknown as TFunction;
const line = (over: Partial<ActivityLine>): ActivityLine => ({
  id: 1,
  action: "updated",
  title: "Changed",
  description: null,
  subject: { type: "User", type_label: "User", id: 1, name: "Someone" },
  changes: [],
  performed_by: { id: 2, name: "An Admin", email: null, is_system: false },
  metadata: null,
  site_name: null,
  company_name: null,
  ip_address: null,
  created_at: "2026-12-31T09:00:00+02:00",
  ...over,
});
const change = (label: string, from: string | string[] | null, to: string | string[] | null) => ({ field: label, label, from, to });
const more = (count: number) => `(+${count})`;

describe("a line of the activity log", () => {
  it("names the person, or the system with its job", () => {
    const system = { id: null, name: "System", email: null, is_system: true };
    expect(performer(line({}), t)).toBe("An Admin");
    expect(performer(line({ performed_by: system }), t)).toBe("system");
    expect(performer(line({ performed_by: system, metadata: { source: "NightlyJob" } }), t)).toBe("system (NightlyJob)");
  });

  it("calls a permission what the Roles page calls it", () => {
    const names: Record<string, string> = { "permission_groups.users": "Users", "permission_names.users.view_list": "View list" };
    const tRoles = ((key: string, { defaultValue }: { defaultValue: string }) => names[key] ?? defaultValue) as unknown as TFunction<"roles">;
    const change = { field: "permissions", label: "Permissions", from: ["users.view_list", "brand.new"], to: null };
    expect(permissionsInWords(line({ changes: [change] }), tRoles).changes[0].from).toEqual(["Users: View list", "brand: brand.new"]);
    expect(permissionsInWords(line({ changes: [{ ...change, field: "sites" }] }), tRoles).changes[0].from).toEqual(change.from);
  });

  it("says the first change and how many more there are", () => {
    expect(summary(line({ changes: [change("Priority", "Low", "High")] }), more)).toBe("Priority: Low → High");
    expect(summary(line({ changes: [change("Role", ["Admin"], null), change("Phone", null, "1")] }), more)).toBe("Role: Admin → — (+1)");
    expect(summary(line({ changes: [change("الأولوية", "منخفضة", "عالية")] }), more)).toBe("الأولوية: منخفضة ← عالية");
    expect(summary(line({ changes: [change("Name", null, "New site")] }), more)).toBe("Name: New site");
    expect(summary(line({}), more)).toBe("");
  });

  it("names the site in the reader's language", () => {
    expect(siteName(line({ site_name: { en: "Mall", ar: "المول" } }), "ar")).toBe("المول");
    expect(siteName(line({ site_name: { en: "Mall" } }), "ar")).toBe("Mall");
    expect(siteName(line({}), "en")).toBeNull();
  });
});
